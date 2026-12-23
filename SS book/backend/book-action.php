<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/my-listings.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Invalid form session.');
}

$bookId = (int)($_POST['book_id'] ?? 0);
$action = trim($_POST['action'] ?? '');

if ($bookId <= 0) {
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Invalid book specified.');
}

$stmt = mysqli_prepare($conn, 'SELECT id, user_id, status, image_path, title FROM books WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $bookId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$book = $res ? mysqli_fetch_assoc($res) : null;

if (!$book || (int)$book['user_id'] !== $user['id']) {
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Permission denied for this listing.');
}

if ($action === 'toggle_status') {
    $newStatus = ($book['status'] === 'sold') ? 'available' : 'sold';
    $up = mysqli_prepare($conn, 'UPDATE books SET status = ? WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($up, 'sii', $newStatus, $bookId, $user['id']);
    mysqli_stmt_execute($up);
    $label = $newStatus === 'sold' ? 'marked as Sold' : 'relisted as Available';
    redirect_with_flash('../frontend/my-listings.php', 'success', '"' . $book['title'] . '" has been ' . $label . '.');
}

if ($action === 'delete') {
    $del = mysqli_prepare($conn, 'DELETE FROM books WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $bookId, $user['id']);
    if (mysqli_stmt_execute($del)) {
        $oldFile = resolve_book_image($book['image_path']);
        if ($oldFile !== null) {
            @unlink(__DIR__ . '/../uploads/' . basename($oldFile));
        }
        redirect_with_flash('../frontend/my-listings.php', 'success', 'Listing "' . $book['title'] . '" removed.');
    }
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Could not delete listing.');
}

redirect_with_flash('../frontend/my-listings.php', 'error', 'Unsupported action.');
