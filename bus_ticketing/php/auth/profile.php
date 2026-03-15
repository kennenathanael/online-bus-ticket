<?php
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$action = $_GET['action'] ?? 'get';
$userId = $_SESSION['user_id'];
$db     = getDB();

if ($action === 'get') {
    $stmt = $db->prepare("SELECT id, full_name, email, phone, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    jsonResponse(true, 'Profile', ['user' => $user]);
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid token');
    $name  = clean($_POST['full_name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    if (!$name || !$phone) jsonResponse(false, 'Name and phone are required');
    $db->prepare("UPDATE users SET full_name=?, phone=? WHERE id=?")->execute([$name, $phone, $userId]);
    $_SESSION['user_name'] = $name;
    jsonResponse(true, 'Profile updated successfully');
}

if ($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid token');
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($new !== $confirm) jsonResponse(false, 'Passwords do not match');
    if (strlen($new) < 8)  jsonResponse(false, 'Password must be at least 8 characters');

    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!password_verify($current, $user['password'])) jsonResponse(false, 'Current password is incorrect');

    $hashed = password_hash($new, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $userId]);
    jsonResponse(true, 'Password changed successfully');
}
