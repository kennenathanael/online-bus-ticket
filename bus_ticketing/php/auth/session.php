<?php
// Returns current session state as JSON (used by frontend JS)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Generate CSRF if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

echo json_encode([
    'logged_in'  => isset($_SESSION['user_id']),
    'user_id'    => $_SESSION['user_id'] ?? null,
    'name'       => $_SESSION['user_name'] ?? null,
    'role'       => $_SESSION['role'] ?? null,
    'csrf_token' => $_SESSION['csrf_token'],
]);
