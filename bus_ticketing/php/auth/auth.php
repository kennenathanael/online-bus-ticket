<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/helpers.php';

$action = $_GET['action'] ?? 'login';

// ---- LOGOUT ----
if ($action === 'logout') {
    session_destroy();
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

// ---- REGISTER ----
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        jsonResponse(false, 'Invalid security token');
    }

    $name   = clean($_POST['full_name'] ?? '');
    $email  = sanitizeEmail($_POST['email'] ?? '');
    $phone  = clean($_POST['phone'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $pass2  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($pass)) {
        jsonResponse(false, 'All fields are required');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Invalid email address');
    }
    if (strlen($pass) < 8) {
        jsonResponse(false, 'Password must be at least 8 characters');
    }
    if ($pass !== $pass2) {
        jsonResponse(false, 'Passwords do not match');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already registered');
    }

    $hashed = password_hash($pass, PASSWORD_DEFAULT);
    $token  = bin2hex(random_bytes(32));

    $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, verification_token, is_verified) VALUES (?,?,?,?,?,1)");
    $stmt->execute([$name, $email, $phone, $hashed, $token]);
    $userId = $db->lastInsertId();

    $_SESSION['user_id']   = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['role']      = 'user';

    jsonResponse(true, 'Registration successful! Welcome aboard.', ['redirect' => SITE_URL . '/index.php']);
}

// ---- LOGIN ----
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        jsonResponse(false, 'Invalid security token');
    }

    $email = sanitizeEmail($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (empty($email) || empty($pass)) {
        jsonResponse(false, 'Email and password are required');
    }

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        jsonResponse(false, 'Invalid email or password');
    }

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];

    $redirect = $_GET['redirect'] ?? ($user['role'] === 'admin' ? SITE_URL . '/admin/dashboard.php' : SITE_URL . '/index.php');
    jsonResponse(true, 'Login successful', ['redirect' => $redirect]);
}

// ---- FORGOT PASSWORD ----
if ($action === 'forgot' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeEmail($_POST['email'] ?? '');
    $db    = getDB();
    $stmt  = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user  = $stmt->fetch();

    if ($user) {
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $db->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE id=?")->execute([$token, $expires, $user['id']]);
        // In production, send email with reset link
    }
    jsonResponse(true, 'If that email exists, a reset link has been sent');
}

// ---- RESET PASSWORD ----
if ($action === 'reset' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = clean($_POST['token'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';

    if ($pass !== $pass2 || strlen($pass) < 8) {
        jsonResponse(false, 'Passwords do not match or too short');
    }

    $db   = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'Invalid or expired reset token');
    }

    $hashed = password_hash($pass, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?")->execute([$hashed, $user['id']]);
    jsonResponse(true, 'Password reset successfully. Please login.');
}
