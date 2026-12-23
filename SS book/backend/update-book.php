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
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Invalid form session. Please try again.');
}

$bookId = (int)($_POST['book_id'] ?? 0);
if ($bookId <= 0) {
    redirect_with_flash('../frontend/my-listings.php', 'error', 'Invalid book selection.');
}

$stmt = mysqli_prepare($conn, 'SELECT id, user_id, image_path FROM books WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $bookId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$existing = $res ? mysqli_fetch_assoc($res) : null;

if (!$existing || (int)$existing['user_id'] !== $user['id']) {
    redirect_with_flash('../frontend/my-listings.php', 'error', 'You do not have permission to edit this listing.');
}

$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$isbn = trim($_POST['isbn'] ?? '');
$category = trim($_POST['category'] ?? 'General / Other');
$priceRaw = trim($_POST['price'] ?? '');
$bulkPriceRaw = trim($_POST['bulk_price'] ?? '');
$condition = trim($_POST['condition'] ?? '');
$description = trim($_POST['description'] ?? '');
$status = trim($_POST['status'] ?? 'available');

if ($title === '' || $isbn === '' || $priceRaw === '' || $condition === '') {
    redirect_with_flash('../frontend/edit-book.php?id=' . $bookId, 'error', 'Please fill in all required fields.');
}

if (!is_numeric($priceRaw) || (float)$priceRaw <= 0) {
    redirect_with_flash('../frontend/edit-book.php?id=' . $bookId, 'error', 'Price must be greater than zero.');
}

$price = number_format((float)$priceRaw, 2, '.', '');
$bulkPrice = null;
if ($bulkPriceRaw !== '') {
    if (!is_numeric($bulkPriceRaw) || (float)$bulkPriceRaw <= 0) {
        redirect_with_flash('../frontend/edit-book.php?id=' . $bookId, 'error', 'Bulk price must be greater than zero.');
    }
    $bulkPrice = number_format((float)$bulkPriceRaw, 2, '.', '');
}

if ($author === '') {
    $author = 'Unknown Author';
}
if (!in_array($category, book_categories(), true)) {
    $category = 'General / Other';
}
if (!in_array($condition, book_conditions(), true)) {
    $condition = 'Good';
}
if (!in_array($status, ['available', 'sold'], true)) {
    $status = 'available';
}

$imagePath = (string)$existing['image_path'];
[$newImagePath, $uploadError] = handle_book_image_upload('book_image');
if ($uploadError !== null) {
    redirect_with_flash('../frontend/edit-book.php?id=' . $bookId, 'error', $uploadError);
}
if ($newImagePath !== '') {
    $oldFile = resolve_book_image($imagePath);
    if ($oldFile !== null) {
        @unlink(__DIR__ . '/../uploads/' . basename($oldFile));
    }
    $imagePath = $newImagePath;
}

$updateStmt = mysqli_prepare(
    $conn,
    'UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, price = ?, bulk_price = ?, condition_type = ?, description = ?, image_path = ?, status = ? WHERE id = ? AND user_id = ?'
);
mysqli_stmt_bind_param(
    $updateStmt,
    'ssssssssssii',
    $title,
    $author,
    $isbn,
    $category,
    $price,
    $bulkPrice,
    $condition,
    $description,
    $imagePath,
    $status,
    $bookId,
    $user['id']
);

if (!mysqli_stmt_execute($updateStmt)) {
    redirect_with_flash('../frontend/edit-book.php?id=' . $bookId, 'error', 'Failed to update listing.');
}

redirect_with_flash('../frontend/book-detail.php?id=' . $bookId, 'success', 'Listing updated successfully.');
