<?php
require_once __DIR__ . '/../config/helpers.php';
requireAdmin();

$action = $_GET['action'] ?? 'dashboard';

// ---- DASHBOARD STATS ----
if ($action === 'stats') {
    $db = getDB();
    $stats = [];
    $stats['total_bookings']  = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $stats['confirmed']       = $db->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn();
    $stats['pending']         = $db->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
    $stats['cancelled']       = $db->query("SELECT COUNT(*) FROM bookings WHERE status='cancelled'")->fetchColumn();
    $stats['total_users']     = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
    $stats['total_revenue']   = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn();
    $stats['today_bookings']  = $db->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at)=CURDATE()")->fetchColumn();
    $stats['today_revenue']   = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(paid_at)=CURDATE() AND status='success'")->fetchColumn();
    $stats['total_routes']    = $db->query("SELECT COUNT(*) FROM routes WHERE is_active=1")->fetchColumn();
    $stats['total_buses']     = $db->query("SELECT COUNT(*) FROM buses WHERE is_active=1")->fetchColumn();

    // Monthly revenue (last 6 months)
    $monthly = $db->query("SELECT DATE_FORMAT(paid_at,'%b %Y') as month, SUM(amount) as revenue FROM payments WHERE status='success' AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(paid_at,'%Y-%m') ORDER BY paid_at")->fetchAll();
    $stats['monthly_revenue'] = $monthly;

    jsonResponse(true, 'Stats', ['stats' => $stats]);
}

// ---- MANAGE BUSES ----
if ($action === 'buses') {
    $db = getDB();
    $buses = $db->query("SELECT * FROM buses ORDER BY created_at DESC")->fetchAll();
    jsonResponse(true, 'Buses', ['buses' => $buses]);
}

if ($action === 'add_bus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("INSERT INTO buses (bus_number, bus_name, type, total_seats, amenities) VALUES (?,?,?,?,?)")
       ->execute([clean($_POST['bus_number']), clean($_POST['bus_name']), clean($_POST['type']), intval($_POST['total_seats']), clean($_POST['amenities'])]);
    jsonResponse(true, 'Bus added successfully');
}

if ($action === 'edit_bus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("UPDATE buses SET bus_number=?, bus_name=?, type=?, total_seats=?, amenities=?, is_active=? WHERE id=?")
       ->execute([clean($_POST['bus_number']), clean($_POST['bus_name']), clean($_POST['type']), intval($_POST['total_seats']), clean($_POST['amenities']), intval($_POST['is_active']), intval($_POST['id'])]);
    jsonResponse(true, 'Bus updated');
}

if ($action === 'delete_bus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("DELETE FROM buses WHERE id=?")->execute([intval($_POST['id'])]);
    jsonResponse(true, 'Bus deleted');
}

// ---- MANAGE ROUTES ----
if ($action === 'routes') {
    $db = getDB();
    $routes = $db->query("SELECT * FROM routes ORDER BY origin, destination")->fetchAll();
    jsonResponse(true, 'Routes', ['routes' => $routes]);
}

if ($action === 'add_route' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("INSERT INTO routes (origin, destination, distance_km, duration_hours, base_price) VALUES (?,?,?,?,?)")
       ->execute([clean($_POST['origin']), clean($_POST['destination']), floatval($_POST['distance_km']), floatval($_POST['duration_hours']), floatval($_POST['base_price'])]);
    jsonResponse(true, 'Route added');
}

if ($action === 'edit_route' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("UPDATE routes SET origin=?, destination=?, distance_km=?, duration_hours=?, base_price=?, is_active=? WHERE id=?")
       ->execute([clean($_POST['origin']), clean($_POST['destination']), floatval($_POST['distance_km']), floatval($_POST['duration_hours']), floatval($_POST['base_price']), intval($_POST['is_active']), intval($_POST['id'])]);
    jsonResponse(true, 'Route updated');
}

// ---- MANAGE SCHEDULES ----
if ($action === 'schedules') {
    $db = getDB();
    $schedules = $db->query("SELECT s.*, r.origin, r.destination, b.bus_name, b.bus_number, s.available_seats FROM schedules s JOIN routes r ON s.route_id = r.id JOIN buses b ON s.bus_id = b.id ORDER BY s.departure_time DESC LIMIT 100")->fetchAll();
    jsonResponse(true, 'Schedules', ['schedules' => $schedules]);
}

if ($action === 'add_schedule' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $busId = intval($_POST['bus_id']);
    $stmt  = $db->prepare("SELECT total_seats FROM buses WHERE id=?");
    $stmt->execute([$busId]);
    $bus   = $stmt->fetch();
    $db->prepare("INSERT INTO schedules (bus_id, route_id, departure_time, arrival_time, price, available_seats) VALUES (?,?,?,?,?,?)")
       ->execute([$busId, intval($_POST['route_id']), clean($_POST['departure_time']), clean($_POST['arrival_time']), floatval($_POST['price']), $bus['total_seats']]);
    jsonResponse(true, 'Schedule added');
}

// ---- MANAGE BOOKINGS ----
if ($action === 'bookings') {
    $db = getDB();
    $page   = intval($_GET['page'] ?? 1);
    $search = clean($_GET['search'] ?? '');
    $status = clean($_GET['status'] ?? '');
    $offset = ($page - 1) * 20;

    $where = "WHERE 1=1";
    $params = [];
    if ($search) { $where .= " AND (b.booking_ref LIKE ? OR b.passenger_name LIKE ? OR b.passenger_email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
    if ($status) { $where .= " AND b.status = ?"; $params[] = $status; }

    $total = $db->prepare("SELECT COUNT(*) FROM bookings b $where");
    $total->execute($params);
    $count = $total->fetchColumn();

    $stmt = $db->prepare("SELECT b.*, r.origin, r.destination, u.full_name as user_name, s.departure_time, GROUP_CONCAT(bse.seat_number) as seats
                          FROM bookings b
                          JOIN schedules s ON b.schedule_id = s.id
                          JOIN routes r ON s.route_id = r.id
                          JOIN users u ON b.user_id = u.id
                          LEFT JOIN booking_seats bse ON bse.booking_id = b.id
                          $where GROUP BY b.id ORDER BY b.created_at DESC LIMIT 20 OFFSET $offset");
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
    jsonResponse(true, 'Bookings', ['bookings' => $bookings, 'total' => $count, 'page' => $page]);
}

// ---- MANAGE USERS ----
if ($action === 'users') {
    $db    = getDB();
    $users = $db->query("SELECT id, full_name, email, phone, role, is_verified, created_at, (SELECT COUNT(*) FROM bookings WHERE user_id=users.id) as booking_count FROM users ORDER BY created_at DESC")->fetchAll();
    jsonResponse(true, 'Users', ['users' => $users]);
}

if ($action === 'toggle_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $db->prepare("UPDATE users SET role = IF(role='admin','user','admin') WHERE id=? AND id != 1")->execute([intval($_POST['id'])]);
    jsonResponse(true, 'User role updated');
}

// ---- REVENUE REPORT ----
if ($action === 'revenue_report') {
    $db = getDB();
    $from = clean($_GET['from'] ?? date('Y-m-01'));
    $to   = clean($_GET['to']   ?? date('Y-m-d'));

    $report = $db->prepare("SELECT DATE(p.paid_at) as date, COUNT(*) as transactions, SUM(p.amount) as revenue, p.method FROM payments p WHERE DATE(p.paid_at) BETWEEN ? AND ? AND p.status='success' GROUP BY DATE(p.paid_at), p.method ORDER BY date");
    $report->execute([$from, $to]);
    jsonResponse(true, 'Report', ['report' => $report->fetchAll()]);
}
