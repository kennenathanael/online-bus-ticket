<?php
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$action = $_GET['action'] ?? '';

// ---- PROCESS PAYMENT (simulation) ----
if ($action === 'process' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid token');

    $bookingId = intval($_POST['booking_id'] ?? 0);
    $method    = clean($_POST['method'] ?? 'card');
    $userId    = $_SESSION['user_id'];

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();

    if (!$booking) jsonResponse(false, 'Booking not found or already paid');

    // Simulate payment processing (always succeeds in this demo)
    $payRef   = generatePaymentRef();
    $transId  = 'TXN' . strtoupper(substr(md5(uniqid()), 0, 12));

    $db->beginTransaction();
    try {
        // Record payment
        $db->prepare("INSERT INTO payments (booking_id, payment_ref, amount, method, status, transaction_id, paid_at) VALUES (?,?,?,?,'success',?,NOW())")
           ->execute([$bookingId, $payRef, $booking['total_amount'], $method, $transId]);

        // Confirm booking
        $db->prepare("UPDATE bookings SET status='confirmed' WHERE id=?")->execute([$bookingId]);

        // Generate ticket
        $ticketNum = generateTicketNumber();
        $qrData    = QR_API . urlencode($ticketNum . '|' . $booking['booking_ref']);

        $db->prepare("INSERT INTO tickets (booking_id, ticket_number, qr_code) VALUES (?,?,?)")
           ->execute([$bookingId, $ticketNum, $qrData]);

        $ticketId = $db->lastInsertId();
        $db->commit();

        jsonResponse(true, 'Payment successful! Ticket generated.', [
            'payment_ref'   => $payRef,
            'ticket_id'     => $ticketId,
            'ticket_number' => $ticketNum,
            'booking_ref'   => $booking['booking_ref'],
            'redirect'      => SITE_URL . '/ticket.php?id=' . $ticketId
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Payment recording failed: ' . $e->getMessage());
    }
}

// ---- GET PAYMENT DETAILS ----
if ($action === 'details') {
    $bookingId = intval($_GET['booking_id'] ?? 0);
    $db = getDB();
    $stmt = $db->prepare("SELECT p.*, b.booking_ref, b.total_amount, b.passenger_name FROM payments p JOIN bookings b ON p.booking_id = b.id WHERE p.booking_id = ? AND b.user_id = ?");
    $stmt->execute([$bookingId, $_SESSION['user_id']]);
    $payment = $stmt->fetch();
    jsonResponse(true, 'Payment details', ['payment' => $payment]);
}
