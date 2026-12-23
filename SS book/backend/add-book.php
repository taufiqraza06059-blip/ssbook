<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/sell.php');
    exit;
}

if (!verify_csrf()) {
    redirect_with_flash('../frontend/sell.php', 'error', 'Invalid form session. Please try again.');
}

$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$isbn = trim($_POST['isbn'] ?? '');
$category = trim($_POST['category'] ?? 'General / Other');
$priceRaw = trim($_POST['price'] ?? '');
$bulkPriceRaw = trim($_POST['bulk_price'] ?? '');
$condition = trim($_POST['condition'] ?? '');
$description = trim($_POST['description'] ?? '');

if ($title === '' || $isbn === '' || $priceRaw === '' || $condition === '') {
    redirect_with_flash('../frontend/sell.php', 'error', 'Please complete all required book fields.');
}

if (!is_numeric($priceRaw) || (float)$priceRaw <= 0) {
    redirect_with_flash('../frontend/sell.php', 'error', 'Please enter a valid positive price.');
}

$price = number_format((float)$priceRaw, 2, '.', '');
$bulkPrice = null;
if ($bulkPriceRaw !== '') {
    if (!is_numeric($bulkPriceRaw) || (float)$bulkPriceRaw <= 0) {
        redirect_with_flash('../frontend/sell.php', 'error', 'Bulk price must be a positive amount.');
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

[$imagePath, $uploadError] = handle_book_image_upload('book_image');
if ($uploadError !== null) {
    redirect_with_flash('../frontend/sell.php', 'error', $uploadError);
}

$userId = $user['id'];
$status = 'available';

$stmt = mysqli_prepare(
    $conn,
    'INSERT INTO books (user_id, title, author, isbn, category, price, bulk_price, condition_type, description, image_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
mysqli_stmt_bind_param(
    $stmt,
    'issssssssss',
    $userId,
    $title,
    $author,
    $isbn,
    $category,
    $price,
    $bulkPrice,
    $condition,
    $description,
    $imagePath,
    $status
);

if (!mysqli_stmt_execute($stmt)) {
    redirect_with_flash('../frontend/sell.php', 'error', 'Failed to publish book listing.');
}

$newId = (int)mysqli_insert_id($conn);
redirect_with_flash('../frontend/book-detail.php?id=' . $newId, 'success', 'Your book "' . $title . '" is now listed!');
