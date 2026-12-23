<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';
$user = require_auth('login.php');

$pageTitle = 'My Listings - SSBook';
$activePage = 'listings';

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/book-card.php';

$stmt = mysqli_prepare($conn, 'SELECT * FROM books WHERE user_id = ? ORDER BY id DESC');
mysqli_stmt_bind_param($stmt, 'i', $user['id']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$myBooks = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];

$reqStmt = mysqli_prepare(
    $conn,
    'SELECT o.*, b.title AS book_title, u.fullname AS buyer_name, u.email AS buyer_email
     FROM orders o
     INNER JOIN books b ON o.book_id = b.id
     INNER JOIN users u ON o.buyer_id = u.id
     WHERE o.seller_id = ?
     ORDER BY o.id DESC'
);
mysqli_stmt_bind_param($reqStmt, 'i', $user['id']);
mysqli_stmt_execute($reqStmt);
$reqRes = mysqli_stmt_get_result($reqStmt);
$incomingRequests = $reqRes ? mysqli_fetch_all($reqRes, MYSQLI_ASSOC) : [];
?>

<main class="container">
    <div class="box-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="color: var(--primary); margin: 0 0 4px 0; font-size: 20px;">My Book Listings</h2>
            <p style="color: var(--muted); margin: 0; font-size: 13px;">
                Manage textbooks you have posted for sale (<?php echo count($myBooks); ?> total).
            </p>
        </div>
        <a href="sell.php" class="btn-sm btn-indigo" style="padding: 10px 16px;">+ Add New Book</a>
    </div>

    <?php if (count($myBooks) === 0): ?>
        <div class="empty-placeholder">
            <p style="margin: 0 0 12px 0;">You haven't listed any books yet.</p>
            <a href="sell.php" class="btn-sm btn-indigo">+ List Your First Book</a>
        </div>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($myBooks as $book): ?>
                <?php render_book_card($book, [], $currentUser, true); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="box-card" style="margin-top: 28px;">
        <h3 style="margin: 0 0 12px 0; color: var(--primary); font-size: 18px;">Incoming Buy Requests</h3>
        <?php if (count($incomingRequests) === 0): ?>
            <p style="margin: 0; color: var(--muted); font-size: 13px;">No buyer requests received yet.</p>
        <?php else: ?>
            <?php foreach ($incomingRequests as $req): ?>
                <div class="list-item" style="flex-wrap: wrap;">
                    <div>
                        <strong><?php echo e($req['book_title']); ?></strong>
                        <span class="status-pill status-<?php echo e($req['status']); ?>" style="margin-left: 8px;">
                            <?php echo e($req['status']); ?>
                        </span>
                        <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">
                            Buyer: <?php echo e($req['buyer_name']); ?> (<?php echo e($req['buyer_email']); ?>) —
                            Offer: <strong><?php echo format_inr($req['offered_price']); ?></strong> (<?php echo e($req['quantity_type']); ?>)
                        </div>
                        <?php if (!empty($req['message'])): ?>
                            <div style="font-size: 12px; color: #334155; margin-top: 4px;">
                                "<?php echo e($req['message']); ?>"
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($req['status'] === 'pending'): ?>
                        <div style="display: flex; gap: 6px;">
                            <form action="../backend/order.php" method="POST" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?php echo (int)$req['id']; ?>">
                                <input type="hidden" name="status" value="accepted">
                                <input type="hidden" name="redirect" value="../frontend/my-listings.php">
                                <button type="submit" class="btn-sm btn-success">Accept & Mark Sold</button>
                            </form>
                            <form action="../backend/order.php" method="POST" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?php echo (int)$req['id']; ?>">
                                <input type="hidden" name="status" value="declined">
                                <input type="hidden" name="redirect" value="../frontend/my-listings.php">
                                <button type="submit" class="btn-sm btn-danger">Decline</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
