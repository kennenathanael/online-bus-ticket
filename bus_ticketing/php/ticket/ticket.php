<?php
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$action = $_GET['action'] ?? 'view';

function getTicketData($ticketId, $userId) {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT t.*, b.booking_ref, b.passenger_name, b.passenger_email, b.passenger_phone,
               b.passenger_age, b.passenger_gender, b.num_seats, b.total_amount, b.status as booking_status,
               s.departure_time, s.arrival_time, s.price,
               r.origin, r.destination, r.distance_km, r.duration_hours,
               bs.bus_name, bs.bus_number, bs.type as bus_type, bs.amenities,
               p.payment_ref, p.method as payment_method,
               GROUP_CONCAT(bse.seat_number ORDER BY bse.seat_number SEPARATOR ', ') as seats
        FROM tickets t
        JOIN bookings b ON t.booking_id = b.id
        JOIN schedules s ON b.schedule_id = s.id
        JOIN routes r ON s.route_id = r.id
        JOIN buses bs ON s.bus_id = bs.id
        LEFT JOIN payments p ON p.booking_id = b.id
        LEFT JOIN booking_seats bse ON bse.booking_id = b.id
        WHERE t.id = ? AND b.user_id = ?
        GROUP BY t.id
    ");
    $stmt->execute([$ticketId, $userId]);
    return $stmt->fetch();
}

// ---- VIEW TICKET ----
if ($action === 'view') {
    $ticketId = intval($_GET['id'] ?? 0);
    $ticket   = getTicketData($ticketId, $_SESSION['user_id']);
    if (!$ticket) jsonResponse(false, 'Ticket not found');
    jsonResponse(true, 'Ticket data', ['ticket' => $ticket]);
}

// ---- DOWNLOAD TICKET AS HTML (printable) ----
if ($action === 'download') {
    $ticketId = intval($_GET['id'] ?? 0);
    $ticket   = getTicketData($ticketId, $_SESSION['user_id']);
    if (!$ticket) { http_response_code(404); exit('Ticket not found'); }

    // Serve printable HTML
    header('Content-Type: text/html; charset=UTF-8');
    echo generateTicketHTML($ticket);
    exit;
}

function generateTicketHTML($t) {
    $qrUrl  = QR_API . urlencode($t['ticket_number'] . '|' . $t['booking_ref']);
    $depTime = formatDateTime($t['departure_time']);
    $arrTime = formatDateTime($t['arrival_time']);
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ticket {$t['ticket_number']} - BusGo</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Segoe UI',Arial,sans-serif; background:#f0f4f8; display:flex; justify-content:center; align-items:center; min-height:100vh; padding:20px; }
  .page { max-width:720px; width:100%; }
  .ticket { background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 8px 40px rgba(0,0,0,.12); }
  .ticket-header { background:linear-gradient(135deg,#1a56db 0%,#0e3899 100%); color:#fff; padding:28px 32px; display:flex; justify-content:space-between; align-items:center; }
  .brand { font-size:26px; font-weight:800; letter-spacing:-0.5px; }
  .brand span { color:#93c5fd; }
  .ticket-status { background:#22c55e; color:#fff; padding:6px 16px; border-radius:20px; font-size:13px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
  .divider { height:2px; background:repeating-linear-gradient(90deg,#e2e8f0 0,#e2e8f0 10px,transparent 10px,transparent 20px); }
  .ticket-body { padding:32px; }
  .route-row { display:flex; align-items:center; justify-content:center; gap:20px; margin-bottom:28px; }
  .city { text-align:center; }
  .city-name { font-size:28px; font-weight:800; color:#111; }
  .city-sub  { font-size:13px; color:#64748b; margin-top:2px; }
  .route-line { flex:1; display:flex; align-items:center; gap:8px; }
  .route-line hr { flex:1; border:none; border-top:2px dashed #cbd5e1; }
  .bus-icon { width:40px; height:40px; background:#eff6ff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px; border:2px solid #bfdbfe; }
  .info-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:28px; }
  .info-card { background:#f8fafc; border-radius:10px; padding:16px; border:1px solid #e2e8f0; }
  .info-label { font-size:11px; text-transform:uppercase; letter-spacing:.8px; color:#94a3b8; font-weight:600; margin-bottom:5px; }
  .info-value { font-size:15px; font-weight:700; color:#1e293b; }
  .info-value.big { font-size:20px; color:#1a56db; }
  .passenger-section { display:grid; grid-template-columns:1fr auto; gap:28px; align-items:start; margin-bottom:24px; padding:20px; background:#f8fafc; border-radius:12px; border:1px solid #e2e8f0; }
  .pass-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .qr-section { text-align:center; }
  .qr-section img { width:120px; height:120px; border-radius:8px; border:2px solid #e2e8f0; }
  .qr-label { font-size:11px; color:#64748b; margin-top:6px; }
  .ticket-footer { background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; display:flex; justify-content:space-between; align-items:center; }
  .ticket-num { font-size:13px; color:#64748b; }
  .ticket-num strong { color:#1e293b; font-family:monospace; font-size:16px; }
  .price-tag { font-size:20px; font-weight:800; color:#1a56db; }
  .amenities { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
  .badge { background:#eff6ff; color:#1d4ed8; border-radius:20px; padding:3px 10px; font-size:12px; font-weight:600; }
  .notice { font-size:12px; color:#64748b; border-top:1px solid #e2e8f0; padding-top:16px; margin-top:16px; line-height:1.6; }
  .print-btn { background:#1a56db; color:#fff; border:none; padding:12px 28px; border-radius:8px; font-size:15px; font-weight:600; cursor:pointer; border-radius:8px; }
  @media print { body{background:#fff} .print-btn{display:none} .ticket{box-shadow:none} }
</style>
</head>
<body>
<div class="page">
<div style="text-align:right;margin-bottom:12px">
  <button class="print-btn" onclick="window.print()">&#128424; Print / Save PDF</button>
</div>
<div class="ticket">
  <div class="ticket-header">
    <div class="brand">Bus<span>Go</span> <span style="font-size:14px;font-weight:400;opacity:.8">e-Ticket</span></div>
    <div class="ticket-status">&#10003; Confirmed</div>
  </div>

  <div class="ticket-body">
    <div class="route-row">
      <div class="city">
        <div class="city-name">{$t['origin']}</div>
        <div class="city-sub">{$t['departure_time']}</div>
      </div>
      <div class="route-line">
        <hr>
        <div class="bus-icon">🚌</div>
        <hr>
      </div>
      <div class="city">
        <div class="city-name">{$t['destination']}</div>
        <div class="city-sub">{$t['arrival_time']}</div>
      </div>
    </div>

    <div class="info-grid">
      <div class="info-card">
        <div class="info-label">Departure</div>
        <div class="info-value">{$depTime}</div>
      </div>
      <div class="info-card">
        <div class="info-label">Arrival</div>
        <div class="info-value">{$arrTime}</div>
      </div>
      <div class="info-card">
        <div class="info-label">Seat(s)</div>
        <div class="info-value big">{$t['seats']}</div>
      </div>
      <div class="info-card">
        <div class="info-label">Bus</div>
        <div class="info-value">{$t['bus_name']}</div>
      </div>
      <div class="info-card">
        <div class="info-label">Bus number</div>
        <div class="info-value">{$t['bus_number']}</div>
      </div>
      <div class="info-card">
        <div class="info-label">Class</div>
        <div class="info-value">{$t['bus_type']}</div>
      </div>
    </div>

    <div class="passenger-section">
      <div>
        <div class="info-label" style="margin-bottom:12px">Passenger details</div>
        <div class="pass-grid">
          <div class="info-card">
            <div class="info-label">Full name</div>
            <div class="info-value">{$t['passenger_name']}</div>
          </div>
          <div class="info-card">
            <div class="info-label">Phone</div>
            <div class="info-value">{$t['passenger_phone']}</div>
          </div>
          <div class="info-card">
            <div class="info-label">Email</div>
            <div class="info-value" style="font-size:13px">{$t['passenger_email']}</div>
          </div>
          <div class="info-card">
            <div class="info-label">Booking ref</div>
            <div class="info-value" style="font-family:monospace">{$t['booking_ref']}</div>
          </div>
        </div>
        <div class="amenities">
HTML;
    // Add amenity badges
    if ($t['amenities']) {
        foreach (explode(',', $t['amenities']) as $a) {
            echo "<span class='badge'>" . trim($a) . "</span>";
        }
    }
    return $GLOBALS['html'] ?? '' . <<<HTML

        </div>
      </div>
      <div class="qr-section">
        <img src="{$qrUrl}" alt="QR Code">
        <div class="qr-label">Scan at boarding</div>
      </div>
    </div>

    <div class="notice">
      <strong>Important:</strong> Please arrive 30 minutes before departure. Present this ticket (printed or digital) + valid ID. 
      This ticket is non-transferable. Cancellations made 24h+ before departure qualify for 80% refund.
    </div>
  </div>

  <div class="ticket-footer">
    <div class="ticket-num">Ticket No. <strong>{$t['ticket_number']}</strong></div>
    <div class="price-tag">{$t['total_amount']} FCFA</div>
  </div>
</div>
</div>
</body>
</html>
HTML;
}
