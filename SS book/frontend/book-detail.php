<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';

$bookId = (int)($_GET['id'] ?? 0);
if ($bookId <= 0) {
    redirect_with_flash('index.php', 'error', 'Invalid book ID.');
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT b.*, u.fullname AS seller_name, u.email AS seller_email, u.department AS seller_dept
     FROM books b
     LEFT JOIN users u ON b.user_id = u.id
     WHERE b.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $bookId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$book = $res ? mysqli_fetch_assoc($res) : null;

if (!$book) {
    redirect_with_flash('index.php', 'error', 'Book listing not found.');
}

$pageTitle = $book['title'] . ' - SSBook';
$activePage = '';

require_once __DIR__ . '/partials/header.php';

$imgUrl = resolve_book_image($book['image_path'] ?? '');
$isOwner = $currentUser !== null && $book['user_id'] !== null && (int)$book['user_id'] === $currentUser['id'];
$isSold = ($book['status'] ?? 'available') === 'sold';
$wishlistedIds = get_user_wishlist_ids($conn, $currentUser);
$isSaved = isset($wishlistedIds[$bookId]);
$hasBulk = !empty($book['bulk_price']) && (float)$book['bulk_price'] > 0;

$existingOrder = null;
if ($currentUser !== null && !$isOwner) {
    $ordStmt = mysqli_prepare(
        $conn,
        'SELECT status, created_at FROM orders WHERE book_id = ? AND buyer_id = ? ORDER BY id DESC LIMIT 1'
    );
    mysqli_stmt_bind_param($ordStmt, 'ii', $bookId, $currentUser['id']);
    mysqli_stmt_execute($ordStmt);
    $ordRes = mysqli_stmt_get_result($ordStmt);
    $existingOrder = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
}
?>

<main class="container">
    <div style="margin-bottom: 12px;">
        <a href="index.php" style="color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 600;">← Back to Inventory</a>
    </div>

    <div class="box-card detail-layout">
        <div class="detail-cover">
            <?php if ($imgUrl !== null): ?>
                <img src="<?php echo e($imgUrl); ?>" alt="<?php echo e($book['title']); ?>">
            <?php else: ?>
                <div class="book-cover-fallback" style="padding: 32px;">
                    <span class="cover-cat"><?php echo e($book['category'] ?? 'General / Other'); ?></span>
                    <strong style="font-size: 20px;"><?php echo e($book['title']); ?></strong>
                    <span style="font-size: 13px; color: var(--muted);">No cover image uploaded</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <span class="badge <?php echo e(condition_badge_class($book['condition_type'] ?? 'Good')); ?>">
                    Condition: <?php echo e($book['condition_type']); ?>
                </span>
                <span class="badge" style="background: #f1f5f9; color: #334155;">
                    <?php echo e($book['category'] ?? 'General / Other'); ?>
                </span>
                <span class="status-pill status-<?php echo $isSold ? 'sold' : 'available'; ?>">
                    <?php echo $isSold ? 'Sold' : 'Available'; ?>
                </span>
            </div>

            <h1 style="margin: 12px 0 6px 0; font-size: 26px;"><?php echo e($book['title']); ?></h1>
            <p style="margin: 0 0 14px 0; color: var(--muted); font-size: 14px;">
                Author: <strong><?php echo e($book['author'] ?: 'Unknown Author'); ?></strong> &nbsp;|&nbsp;
                ISBN: <strong><?php echo e($book['isbn']); ?></strong>
            </p>

            <hr style="border: 0; border-top: 1px solid var(--border); margin: 16px 0;">

            <div style="font-size: 30px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">
                <?php echo format_inr($book['price']); ?>
            </div>
            <?php if ($hasBulk): ?>
                <p style="font-size: 13px; color: #dc2626; font-weight: 600; margin: 0 0 18px 0;">
                    Bulk Option: <?php echo format_inr($book['bulk_price']); ?> when bought with semester kit
                </p>
            <?php else: ?>
                <p style="font-size: 12px; color: var(--muted); margin: 0 0 18px 0;">Single copy listing</p>
            <?php endif; ?>

            <h4 style="margin: 0 0 6px 0; font-size: 14px; color: #334155;">Description</h4>
            <p style="margin: 0 0 22px 0; font-size: 14px; color: #475569;">
                <?php
                $desc = trim((string)($book['description'] ?? ''));
                echo $desc !== '' ? nl2br(e($desc)) : 'No additional seller description provided.';
                ?>
            </p>

            <div class="seller-box">
                <h4 style="margin: 0 0 6px 0; color: var(--primary); font-size: 14px;">Seller Information</h4>
                <?php if (!empty($book['seller_name'])): ?>
                    <p style="margin: 0; font-size: 13px;">
                        Listed by: <strong><?php echo e($book['seller_name']); ?></strong>
                        (<?php echo e($book['seller_dept'] ?: 'Campus Student'); ?>)
                    </p>
                    <p style="margin: 4px 0 0 0; font-size: 13px; color: var(--muted);">
                        Contact: <?php echo e($book['seller_email']); ?>
                    </p>
                <?php else: ?>
                    <p style="margin: 0; font-size: 13px; color: var(--muted);">Campus Verified Listing</p>
                <?php endif; ?>
            </div>

            <?php if ($isOwner): ?>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="edit-book.php?id=<?php echo $bookId; ?>" class="btn-sm btn-indigo" style="padding: 10px 16px;">Edit Listing</a>
                    <form action="../backend/book-action.php" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                        <input type="hidden" name="action" value="toggle_status">
                        <button type="submit" class="btn-sm btn-secondary" style="padding: 10px 16px;">
                            <?php echo $isSold ? 'Relist as Available' : 'Mark as Sold'; ?>
                        </button>
                    </form>
                    <form action="../backend/book-action.php" method="POST" class="inline-form" onsubmit="return confirm('Delete this listing permanently?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn-sm btn-danger" style="padding: 10px 16px;">Delete Listing</button>
                    </form>
                </div>
            <?php elseif ($currentUser !== null): ?>
                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 16px; flex-wrap: wrap;">
                    <form action="../backend/wishlist.php" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                        <input type="hidden" name="redirect" value="../frontend/book-detail.php?id=<?php echo $bookId; ?>">
                        <button type="submit" class="btn-sm btn-outline" style="padding: 9px 14px;">
                            <?php echo $isSaved ? '♥ Saved in Wishlist (Remove)' : '♡ Save to Wishlist'; ?>
                        </button>
                    </form>

                    <?php if ($existingOrder !== null): ?>
                        <span class="status-pill status-<?php echo e($existingOrder['status']); ?>">
                            Request Status: <?php echo e($existingOrder['status']); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (!$isSold && ($existingOrder === null || $existingOrder['status'] !== 'pending')): ?>
                    <form action="../backend/order.php" method="POST" class="seller-box" style="background: #eef2ff; border-color: #c7d2fe;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                        <h4 style="margin: 0 0 10px 0; color: var(--primary);">Request to Buy This Book</h4>

                        <?php if ($hasBulk): ?>
                            <div class="form-group">
                                <label>Purchase Option</label>
                                <select name="quantity_type">
                                    <option value="single">Single Copy — <?php echo format_inr($book['price']); ?></option>
                                    <option value="bulk">Bulk / Semester Kit — <?php echo format_inr($book['bulk_price']); ?></option>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="quantity_type" value="single">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Message to Seller (Optional)</label>
                            <textarea name="message" rows="2" placeholder="Hi, I'd like to buy this book. When can we meet on campus?"></textarea>
                        </div>

                        <button type="submit" class="btn-primary">Send Buy Request</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php?next=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn-primary" style="display: inline-block; text-align: center; text-decoration: none;">
                    Sign In to Buy or Save to Wishlist
                </a>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
