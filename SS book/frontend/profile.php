<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';
$user = require_auth('login.php');

$pageTitle = 'My Account - SSBook';
$activePage = 'profile';

require_once __DIR__ . '/partials/header.php';

$userStmt = mysqli_prepare($conn, 'SELECT id, fullname, email, department, phone FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($userStmt, 'i', $user['id']);
mysqli_stmt_execute($userStmt);
$userRes = mysqli_stmt_get_result($userStmt);
$profile = ($userRes ? mysqli_fetch_assoc($userRes) : null) ?: $user;

$wishStmt = mysqli_prepare(
    $conn,
    'SELECT b.* FROM wishlist w INNER JOIN books b ON w.book_id = b.id WHERE w.user_id = ? ORDER BY w.id DESC'
);
mysqli_stmt_bind_param($wishStmt, 'i', $user['id']);
mysqli_stmt_execute($wishStmt);
$wishRes = mysqli_stmt_get_result($wishStmt);
$wishlistBooks = $wishRes ? mysqli_fetch_all($wishRes, MYSQLI_ASSOC) : [];

$myBooksStmt = mysqli_prepare($conn, 'SELECT id, title, price, status FROM books WHERE user_id = ? ORDER BY id DESC');
mysqli_stmt_bind_param($myBooksStmt, 'i', $user['id']);
mysqli_stmt_execute($myBooksStmt);
$myBooksRes = mysqli_stmt_get_result($myBooksStmt);
$myBooks = $myBooksRes ? mysqli_fetch_all($myBooksRes, MYSQLI_ASSOC) : [];

$sentStmt = mysqli_prepare(
    $conn,
    'SELECT o.*, b.title AS book_title
     FROM orders o
     INNER JOIN books b ON o.book_id = b.id
     WHERE o.buyer_id = ?
     ORDER BY o.id DESC'
);
mysqli_stmt_bind_param($sentStmt, 'i', $user['id']);
mysqli_stmt_execute($sentStmt);
$sentRes = mysqli_stmt_get_result($sentStmt);
$sentRequests = $sentRes ? mysqli_fetch_all($sentRes, MYSQLI_ASSOC) : [];

$initials = strtoupper(substr((string)$profile['fullname'], 0, 1));
?>

<main class="container">
    <div class="box-card" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 18px;">
            <div style="width: 60px; height: 60px; background: var(--primary-light); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: var(--primary); font-size: 22px;">
                <?php echo e($initials); ?>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 20px;"><?php echo e($profile['fullname']); ?></h2>
                <p style="margin: 3px 0 0 0; font-size: 13px; color: var(--muted);">
                    <?php echo e($profile['email']); ?> &bull; <?php echo e($profile['department'] ?? 'General / Other'); ?>
                </p>
            </div>
        </div>
        <a href="sell.php" class="btn-sm btn-indigo" style="padding: 10px 16px;">+ Sell a Book</a>
    </div>

    <div class="profile-grid">
        <div class="box-card">
            <h3 style="margin: 0 0 12px 0; font-size: 16px; color: var(--primary);">Account Details</h3>
            <form action="../backend/update-profile.php" method="POST">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" required value="<?php echo e($profile['fullname']); ?>">
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select name="department">
                        <?php foreach (book_categories() as $cat): ?>
                            <option value="<?php echo e($cat); ?>" <?php echo ($profile['department'] ?? '') === $cat ? 'selected' : ''; ?>>
                                <?php echo e($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Phone / Campus Contact (Optional)</label>
                    <input type="text" name="phone" value="<?php echo e($profile['phone'] ?? ''); ?>" placeholder="+91 ...">
                </div>
                <button type="submit" class="btn-primary">Update Profile</button>
            </form>
        </div>

        <div class="box-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h3 style="margin: 0; font-size: 16px; color: var(--primary);">My Saved Wishlist (<?php echo count($wishlistBooks); ?>)</h3>
            </div>
            <?php if (count($wishlistBooks) === 0): ?>
                <div class="empty-placeholder" style="padding: 25px;">
                    Your wishlist is empty. Save books while browsing to find them quickly here.
                </div>
            <?php else: ?>
                <?php foreach ($wishlistBooks as $wb): ?>
                    <div class="list-item">
                        <div>
                            <a href="book-detail.php?id=<?php echo (int)$wb['id']; ?>" style="font-weight: 700; color: var(--text); text-decoration: none;">
                                <?php echo e($wb['title']); ?>
                            </a>
                            <div style="font-size: 12px; color: var(--muted);">
                                <?php echo format_inr($wb['price']); ?> &bull; <?php echo e($wb['condition_type']); ?>
                            </div>
                        </div>
                        <form action="../backend/wishlist.php" method="POST" class="inline-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="book_id" value="<?php echo (int)$wb['id']; ?>">
                            <input type="hidden" name="redirect" value="../frontend/profile.php">
                            <button type="submit" class="btn-sm btn-danger">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile-grid">
        <div class="box-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h3 style="margin: 0; font-size: 16px; color: var(--primary);">My Book Listings (<?php echo count($myBooks); ?>)</h3>
                <a href="my-listings.php" class="btn-sm btn-outline">Manage All</a>
            </div>
            <?php if (count($myBooks) === 0): ?>
                <div class="empty-placeholder" style="padding: 25px;">
                    You haven't listed any items yet.
                </div>
            <?php else: ?>
                <?php foreach (array_slice($myBooks, 0, 5) as $mb): ?>
                    <div class="list-item">
                        <div>
                            <a href="book-detail.php?id=<?php echo (int)$mb['id']; ?>" style="font-weight: 700; color: var(--text); text-decoration: none;">
                                <?php echo e($mb['title']); ?>
                            </a>
                            <div style="font-size: 12px; color: var(--muted);"><?php echo format_inr($mb['price']); ?></div>
                        </div>
                        <span class="status-pill status-<?php echo e($mb['status']); ?>"><?php echo e($mb['status']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="box-card">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; color: var(--primary);">My Buy Requests (<?php echo count($sentRequests); ?>)</h3>
            <?php if (count($sentRequests) === 0): ?>
                <div class="empty-placeholder" style="padding: 25px;">
                    You haven't requested to buy any books yet.
                </div>
            <?php else: ?>
                <?php foreach ($sentRequests as $sr): ?>
                    <div class="list-item">
                        <div>
                            <a href="book-detail.php?id=<?php echo (int)$sr['book_id']; ?>" style="font-weight: 700; color: var(--text); text-decoration: none;">
                                <?php echo e($sr['book_title']); ?>
                            </a>
                            <div style="font-size: 12px; color: var(--muted);">
                                Offered: <?php echo format_inr($sr['offered_price']); ?> (<?php echo e($sr['quantity_type']); ?>)
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="status-pill status-<?php echo e($sr['status']); ?>"><?php echo e($sr['status']); ?></span>
                            <?php if ($sr['status'] === 'pending'): ?>
                                <form action="../backend/order.php" method="POST" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?php echo (int)$sr['id']; ?>">
                                    <input type="hidden" name="status" value="cancelled">
                                    <input type="hidden" name="redirect" value="../frontend/profile.php">
                                    <button type="submit" class="btn-sm btn-secondary">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
