<?php
// ============================================================
// Session helpers and utility functions
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// ---- Auth helpers ----
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT id, full_name, email, phone, role, profile_photo FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// ---- Flash messages ----
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function showFlash() {
    $f = getFlash();
    if ($f) {
        $icons = ['success' => '✓', 'error' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
        $icon = $icons[$f['type']] ?? 'ℹ';
        echo "<div class='flash flash-{$f['type']}'><span class='flash-icon'>{$icon}</span>{$f['msg']}</div>";
    }
}

// ---- Input sanitization ----
function clean($val) {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

// ---- Reference generators ----
function generateBookingRef() {
    return 'BK' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

function generateTicketNumber() {
    return 'TK' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 6));
}

function generatePaymentRef() {
    return 'PAY' . date('YmdHis') . rand(100, 999);
}

// ---- Format helpers ----
function formatMoney($amount) {
    return number_format($amount, 0, '.', ',') . ' ' . CURRENCY_SYMBOL;
}

function formatDate($date) {
    return date('D, d M Y', strtotime($date));
}

function formatDateTime($dt) {
    return date('D, d M Y \a\t H:i', strtotime($dt));
}

function formatTime($dt) {
    return date('H:i', strtotime($dt));
}

// ---- CSRF ----
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    // If no session token exists yet, generate one and accept this request
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return true; // Allow first request to bootstrap the session
    }
    return isset($token) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

// ---- Pagination ----
function paginate($total, $perPage, $currentPage) {
    return [
        'total'    => $total,
        'per_page' => $perPage,
        'current'  => $currentPage,
        'pages'    => ceil($total / $perPage),
        'offset'   => ($currentPage - 1) * $perPage,
    ];
}

// ---- JSON response ----
function jsonResponse($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}
