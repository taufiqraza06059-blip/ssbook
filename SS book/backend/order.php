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

$action = trim($_POST['action'] ?? 'create');

if ($action === 'create') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    $quantityType = ($_POST['quantity_type'] ?? 'single') === 'bulk' ? 'bulk' : 'single';
    $message = trim($_POST['message'] ?? '');

    if ($bookId <= 0) {
        redirect_with_flash('../frontend/index.php', 'error', 'Invalid book.');
    }

    $stmt = mysqli_prepare($conn, 'SELECT id, user_id, title, price, bulk_price, status FROM books WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $bookId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $book = $res ? mysqli_fetch_assoc($res) : null;

    if (!$book) {
        redirect_with_flash('../frontend/index.php', 'error', 'Book not found.');
    }

    if ($book['status'] === 'sold') {
        redirect_with_flash('../frontend/book-detail.php?id=' . $bookId, 'error', 'This book has already been sold.');
    }

    if ($book['user_id'] !== null && (int)$book['user_id'] === $user['id']) {
        redirect_with_flash('../frontend/book-detail.php?id=' . $bookId, 'error', 'You cannot request to buy your own listing.');
    }

    $offeredPrice = $book['price'];
    if ($quantityType === 'bulk' && $book['bulk_price'] !== null && (float)$book['bulk_price'] > 0) {
        $offeredPrice = $book['bulk_price'];
    } else {
        $quantityType = 'single';
    }

    $dupStmt = mysqli_prepare(
        $conn,
        "SELECT id FROM orders WHERE book_id = ? AND buyer_id = ? AND status = 'pending' LIMIT 1"
    );
    mysqli_stmt_bind_param($dupStmt, 'ii', $bookId, $user['id']);
    mysqli_stmt_execute($dupStmt);
    $dupRes = mysqli_stmt_get_result($dupStmt);
    if ($dupRes && mysqli_num_rows($dupRes) > 0) {
        redirect_with_flash('../frontend/book-detail.php?id=' . $bookId, 'error', 'You already have a pending request for this book.');
    }

    $sellerId = $book['user_id'] !== null ? (int)$book['user_id'] : null;
    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO orders (book_id, buyer_id, seller_id, quantity_type, offered_price, message, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $status = 'pending';
    mysqli_stmt_bind_param($ins, 'iiissss', $bookId, $user['id'], $sellerId, $quantityType, $offeredPrice, $message, $status);
    mysqli_stmt_execute($ins);

    redirect_with_flash('../frontend/book-detail.php?id=' . $bookId, 'success', 'Purchase request sent! Track its status in your Profile.');
}

if ($action === 'update_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $redirect = trim($_POST['redirect'] ?? '../frontend/profile.php');
    if (!str_starts_with($redirect, '../frontend/')) {
        $redirect = '../frontend/profile.php';
    }

    $stmt = mysqli_prepare($conn, 'SELECT id, book_id, buyer_id, seller_id, status FROM orders WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $order = $res ? mysqli_fetch_assoc($res) : null;

    if (!$order) {
        redirect_with_flash($redirect, 'error', 'Request not found.');
    }

    $isSeller = $order['seller_id'] !== null && (int)$order['seller_id'] === $user['id'];
    $isBuyer = (int)$order['buyer_id'] === $user['id'];

    if ($isSeller && in_array($newStatus, ['accepted', 'declined'], true)) {
        $up = mysqli_prepare($conn, 'UPDATE orders SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($up, 'si', $newStatus, $orderId);
        mysqli_stmt_execute($up);

        if ($newStatus === 'accepted') {
            $markSold = mysqli_prepare($conn, "UPDATE books SET status = 'sold' WHERE id = ?");
            mysqli_stmt_bind_param($markSold, 'i', $order['book_id']);
            mysqli_stmt_execute($markSold);
        }

        redirect_with_flash($redirect, 'success', 'Request ' . $newStatus . '.');
    }

    if ($isBuyer && $newStatus === 'cancelled' && $order['status'] === 'pending') {
        $up = mysqli_prepare($conn, "UPDATE orders SET status = 'cancelled' WHERE id = ?");
        mysqli_stmt_bind_param($up, 'i', $orderId);
        mysqli_stmt_execute($up);
        redirect_with_flash($redirect, 'success', 'Purchase request cancelled.');
    }

    redirect_with_flash($redirect, 'error', 'You are not allowed to update this request.');
}

redirect_with_flash('../frontend/profile.php', 'error', 'Unsupported order action.');
