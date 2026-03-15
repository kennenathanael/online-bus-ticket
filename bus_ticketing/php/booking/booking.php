<?php
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$action = $_GET['action'] ?? '';

// ---- SEARCH SCHEDULES ----
if ($action === 'search') {
    $origin      = clean($_GET['origin'] ?? '');
    $destination = clean($_GET['destination'] ?? '');
    $date        = clean($_GET['date'] ?? '');
    $passengers  = intval($_GET['passengers'] ?? 1);

    if (empty($origin) || empty($destination) || empty($date)) {
        jsonResponse(false, 'Please fill all search fields');
    }

    $db = getDB();
    $sql = "SELECT s.*, r.origin, r.destination, r.distance_km, r.duration_hours,
                   b.bus_name, b.bus_number, b.type as bus_type, b.amenities,
                   (SELECT COUNT(*) FROM seats se WHERE se.schedule_id = s.id AND se.status = 'available') as free_seats
            FROM schedules s
            JOIN routes r ON s.route_id = r.id
            JOIN buses b ON s.bus_id = b.id
            WHERE r.origin LIKE ? AND r.destination LIKE ?
              AND DATE(s.departure_time) = ?
              AND s.available_seats >= ?
              AND s.status = 'scheduled'
            ORDER BY s.departure_time ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute(["%$origin%", "%$destination%", $date, $passengers]);
    $schedules = $stmt->fetchAll();

    jsonResponse(true, 'Schedules found', ['schedules' => $schedules, 'count' => count($schedules)]);
}

// ---- GET SEATS FOR A SCHEDULE ----
if ($action === 'seats') {
    $scheduleId = intval($_GET['schedule_id'] ?? 0);
    $db = getDB();

    // Ensure seats exist for this schedule
    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM seats WHERE schedule_id = ?");
    $stmt->execute([$scheduleId]);
    $count = $stmt->fetch()['cnt'];

    if ($count == 0) {
        // Auto-generate seats for this schedule
        $stmt2 = $db->prepare("SELECT b.total_seats FROM schedules s JOIN buses b ON s.bus_id = b.id WHERE s.id = ?");
        $stmt2->execute([$scheduleId]);
        $bus = $stmt2->fetch();
        if ($bus) {
            $insert = $db->prepare("INSERT INTO seats (schedule_id, seat_number, status) VALUES (?,?,?)");
            for ($i = 1; $i <= $bus['total_seats']; $i++) {
                $insert->execute([$scheduleId, str_pad($i, 2, '0', STR_PAD_LEFT), 'available']);
            }
        }
    }

    // Release expired locks
    $db->prepare("UPDATE seats SET status='available', locked_until=NULL, locked_by=NULL WHERE status='locked' AND locked_until < NOW()")->execute();

    $stmt = $db->prepare("SELECT id, seat_number, status FROM seats WHERE schedule_id = ? ORDER BY CAST(seat_number AS UNSIGNED)");
    $stmt->execute([$scheduleId]);
    $seats = $stmt->fetchAll();

    jsonResponse(true, 'Seats loaded', ['seats' => $seats]);
}

// ---- LOCK SEATS (temporary hold, 10 min) ----
if ($action === 'lock' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $data       = json_decode(file_get_contents('php://input'), true);
    $seatIds    = $data['seat_ids'] ?? [];
    $scheduleId = intval($data['schedule_id'] ?? 0);
    $userId     = $_SESSION['user_id'];

    if (empty($seatIds)) jsonResponse(false, 'No seats selected');

    $db = getDB();
    // Check all seats still available
    $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
    $params = array_merge($seatIds, [$scheduleId]);
    $stmt = $db->prepare("SELECT id FROM seats WHERE id IN ($placeholders) AND schedule_id = ? AND status = 'available'");
    $stmt->execute($params);
    if ($stmt->rowCount() !== count($seatIds)) {
        jsonResponse(false, 'One or more seats were taken. Please refresh.');
    }

    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $update  = $db->prepare("UPDATE seats SET status='locked', locked_until=?, locked_by=? WHERE id=? AND schedule_id=?");
    foreach ($seatIds as $sid) {
        $update->execute([$expires, $userId, $sid, $scheduleId]);
    }

    jsonResponse(true, 'Seats locked for 10 minutes', ['expires' => $expires]);
}

// ---- CREATE BOOKING ----
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid token');

    $scheduleId = intval($_POST['schedule_id'] ?? 0);
    $seatIds    = json_decode($_POST['seat_ids'] ?? '[]', true);
    $userId     = $_SESSION['user_id'];

    $name   = clean($_POST['passenger_name'] ?? '');
    $email  = sanitizeEmail($_POST['passenger_email'] ?? '');
    $phone  = clean($_POST['passenger_phone'] ?? '');
    $age    = intval($_POST['passenger_age'] ?? 0);
    $gender = clean($_POST['passenger_gender'] ?? '');
    $idType = clean($_POST['id_type'] ?? '');
    $idNum  = clean($_POST['id_number'] ?? '');

    if (!$scheduleId || empty($seatIds) || !$name || !$email || !$phone) {
        jsonResponse(false, 'Missing required booking fields');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT s.price, s.available_seats FROM schedules s WHERE s.id = ?");
    $stmt->execute([$scheduleId]);
    $schedule = $stmt->fetch();
    if (!$schedule) jsonResponse(false, 'Schedule not found');

    $total     = $schedule['price'] * count($seatIds);
    $bookingRef = generateBookingRef();

    $db->beginTransaction();
    try {
        // Insert booking
        $stmt = $db->prepare("INSERT INTO bookings (booking_ref, user_id, schedule_id, passenger_name, passenger_email, passenger_phone, passenger_age, passenger_gender, id_type, id_number, num_seats, total_amount, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'pending')");
        $stmt->execute([$bookingRef, $userId, $scheduleId, $name, $email, $phone, $age, $gender, $idType, $idNum, count($seatIds), $total]);
        $bookingId = $db->lastInsertId();

        // Link seats
        $stmtSeat = $db->prepare("SELECT seat_number FROM seats WHERE id = ?");
        $insBS    = $db->prepare("INSERT INTO booking_seats (booking_id, seat_id, seat_number) VALUES (?,?,?)");
        $updSeat  = $db->prepare("UPDATE seats SET status='booked', locked_until=NULL, locked_by=NULL WHERE id=? AND locked_by=?");

        foreach ($seatIds as $sid) {
            $stmtSeat->execute([$sid]);
            $seatRow = $stmtSeat->fetch();
            $insBS->execute([$bookingId, $sid, $seatRow['seat_number']]);
            $updSeat->execute([$sid, $userId]);
        }

        // Reduce available seats
        $db->prepare("UPDATE schedules SET available_seats = available_seats - ? WHERE id = ?")->execute([count($seatIds), $scheduleId]);

        $db->commit();
        jsonResponse(true, 'Booking created', ['booking_id' => $bookingId, 'booking_ref' => $bookingRef, 'total' => $total]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Booking failed: ' . $e->getMessage());
    }
}

// ---- CANCEL BOOKING ----
if ($action === 'cancel' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = intval($_POST['booking_id'] ?? 0);
    $userId    = $_SESSION['user_id'];
    $reason    = clean($_POST['reason'] ?? '');

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();

    if (!$booking) jsonResponse(false, 'Booking not found');
    if ($booking['status'] === 'cancelled') jsonResponse(false, 'Already cancelled');

    $db->beginTransaction();
    try {
        $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$bookingId]);

        // Free seats
        $db->prepare("UPDATE seats s JOIN booking_seats bs ON bs.seat_id = s.id SET s.status='available' WHERE bs.booking_id=?")->execute([$bookingId]);

        // Restore available seats count
        $db->prepare("UPDATE schedules SET available_seats = available_seats + ? WHERE id = ?")->execute([$booking['num_seats'], $booking['schedule_id']]);

        // Refund = 80% if > 24h before departure
        $stmt2   = $db->prepare("SELECT departure_time FROM schedules WHERE id=?");
        $stmt2->execute([$booking['schedule_id']]);
        $sched   = $stmt2->fetch();
        $hoursLeft = (strtotime($sched['departure_time']) - time()) / 3600;
        $refund  = $hoursLeft > 24 ? $booking['total_amount'] * 0.80 : 0;

        $db->prepare("INSERT INTO cancellations (booking_id, cancelled_by, reason, refund_amount, refund_status) VALUES (?,?,?,?,?)")
           ->execute([$bookingId, $userId, $reason, $refund, $refund > 0 ? 'pending' : 'none']);

        $db->commit();
        jsonResponse(true, 'Booking cancelled' . ($refund > 0 ? ". Refund of " . formatMoney($refund) . " will be processed within 3–5 days." : ""), ['refund' => $refund]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Cancellation failed');
    }
}

// ---- MY BOOKINGS ----
if ($action === 'my_bookings') {
    $userId = $_SESSION['user_id'];
    $db     = getDB();
    $stmt   = $db->prepare("SELECT b.*, s.departure_time, s.arrival_time, s.price,
                                    r.origin, r.destination, bs2.bus_name, bs2.bus_number,
                                    t.ticket_number, t.pdf_path,
                                    GROUP_CONCAT(bse.seat_number ORDER BY bse.seat_number) as seats
                             FROM bookings b
                             JOIN schedules s ON b.schedule_id = s.id
                             JOIN routes r ON s.route_id = r.id
                             JOIN buses bs2 ON s.bus_id = bs2.id
                             LEFT JOIN tickets t ON t.booking_id = b.id
                             LEFT JOIN booking_seats bse ON bse.booking_id = b.id
                             WHERE b.user_id = ?
                             GROUP BY b.id
                             ORDER BY b.created_at DESC");
    $stmt->execute([$userId]);
    $bookings = $stmt->fetchAll();
    jsonResponse(true, 'Bookings', ['bookings' => $bookings]);
}
