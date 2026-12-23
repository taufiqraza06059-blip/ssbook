<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/profile.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/profile.php', 'error', 'Invalid form session.');
}

$fullname = trim($_POST['fullname'] ?? '');
$department = trim($_POST['department'] ?? 'General / Other');
$phone = trim($_POST['phone'] ?? '');

if ($fullname === '') {
    redirect_with_flash('../frontend/profile.php', 'error', 'Full name cannot be empty.');
}

if (!in_array($department, book_categories(), true)) {
    $department = 'General / Other';
}

$stmt = mysqli_prepare($conn, 'UPDATE users SET fullname = ?, department = ?, phone = ? WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'sssi', $fullname, $department, $phone, $user['id']);
mysqli_stmt_execute($stmt);

$_SESSION['user_name'] = $fullname;
$_SESSION['user_dept'] = $department;

redirect_with_flash('../frontend/profile.php', 'success', 'Profile updated.');
