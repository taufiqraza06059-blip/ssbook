<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/index.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/index.php', 'error', 'Invalid form session.');
}

$bookId = (int)($_POST['book_id'] ?? 0);
$redirect = trim($_POST['redirect'] ?? ('../frontend/book-detail.php?id=' . $bookId));
if (!str_starts_with($redirect, '../frontend/') && !str_starts_with($redirect, '/')) {
    $redirect = '../frontend/book-detail.php?id=' . $bookId;
}

if ($bookId <= 0) {
    redirect_with_flash($redirect, 'error', 'Invalid book selected.');
}

$check = mysqli_prepare($conn, 'SELECT id FROM wishlist WHERE user_id = ? AND book_id = ? LIMIT 1');
mysqli_stmt_bind_param($check, 'ii', $user['id'], $bookId);
mysqli_stmt_execute($check);
$res = mysqli_stmt_get_result($check);

if ($res && mysqli_num_rows($res) > 0) {
    $del = mysqli_prepare($conn, 'DELETE FROM wishlist WHERE user_id = ? AND book_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $user['id'], $bookId);
    mysqli_stmt_execute($del);
    redirect_with_flash($redirect, 'success', 'Removed from your saved wishlist.');
}

$bookExists = mysqli_prepare($conn, 'SELECT id FROM books WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($bookExists, 'i', $bookId);
mysqli_stmt_execute($bookExists);
$bookRes = mysqli_stmt_get_result($bookExists);
if (!$bookRes || mysqli_num_rows($bookRes) === 0) {
    redirect_with_flash('../frontend/index.php', 'error', 'Book not found.');
}

$ins = mysqli_prepare($conn, 'INSERT INTO wishlist (user_id, book_id) VALUES (?, ?)');
mysqli_stmt_bind_param($ins, 'ii', $user['id'], $bookId);
mysqli_stmt_execute($ins);
redirect_with_flash($redirect, 'success', 'Saved to your wishlist!');
