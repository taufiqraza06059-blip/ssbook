<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/login.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/login.php', 'error', 'Invalid form session. Please try again.');
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$next = trim($_POST['next'] ?? '');

if ($email === '' || $password === '') {
    redirect_with_flash('../frontend/login.php', 'error', 'Please enter both email and password.');
}

$stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, password, department FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;

if (!$user) {
    redirect_with_flash('../frontend/login.php', 'error', 'Invalid email or password.');
}

$storedPassword = (string)$user['password'];
$valid = password_verify($password, $storedPassword);

// Support legacy plain-text passwords and transparently upgrade them to bcrypt.
if (!$valid && hash_equals($storedPassword, $password)) {
    $valid = true;
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $upgradeStmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE id = ?');
    mysqli_stmt_bind_param($upgradeStmt, 'si', $newHash, $user['id']);
    mysqli_stmt_execute($upgradeStmt);
}

if (!$valid) {
    redirect_with_flash('../frontend/login.php', 'error', 'Invalid email or password.');
}

start_app_session();
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['user_name'] = (string)$user['fullname'];
$_SESSION['user_email'] = (string)$user['email'];
$_SESSION['user_dept'] = (string)($user['department'] ?: 'Computer Science (CSE)');

// Prevent open redirects by only allowing safe local paths
$destination = '../frontend/index.php';
if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
    $destination = $next;
}

redirect_with_flash($destination, 'success', 'Signed in as ' . $user['fullname'] . '.');
