<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/register.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/register.php', 'error', 'Invalid form session. Please try again.');
}

$fullname = trim($_POST['fullname'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$department = trim($_POST['department'] ?? 'Computer Science (CSE)');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($fullname === '' || $email === '' || $password === '') {
    redirect_with_flash('../frontend/register.php', 'error', 'Please fill in all required fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_flash('../frontend/register.php', 'error', 'Please enter a valid email address.');
}

if (strlen($password) < 6) {
    redirect_with_flash('../frontend/register.php', 'error', 'Password must be at least 6 characters.');
}

if ($confirmPassword !== '' && $password !== $confirmPassword) {
    redirect_with_flash('../frontend/register.php', 'error', 'Passwords do not match.');
}

if (!in_array($department, book_categories(), true)) {
    $department = 'General / Other';
}

$checkStmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($checkStmt, 's', $email);
mysqli_stmt_execute($checkStmt);
$existing = mysqli_stmt_get_result($checkStmt);

if ($existing && mysqli_num_rows($existing) > 0) {
    redirect_with_flash('../frontend/register.php', 'error', 'An account with this email already exists. Please sign in.');
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$insertStmt = mysqli_prepare(
    $conn,
    'INSERT INTO users (fullname, email, password, department, phone) VALUES (?, ?, ?, ?, ?)'
);
mysqli_stmt_bind_param($insertStmt, 'sssss', $fullname, $email, $hashedPassword, $department, $phone);

if (!mysqli_stmt_execute($insertStmt)) {
    redirect_with_flash('../frontend/register.php', 'error', 'Registration failed. Please try again.');
}

$userId = (int)mysqli_insert_id($conn);
start_app_session();
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $fullname;
$_SESSION['user_email'] = $email;
$_SESSION['user_dept'] = $department;

redirect_with_flash('../frontend/index.php', 'success', 'Welcome to SSBook, ' . $fullname . '!');
