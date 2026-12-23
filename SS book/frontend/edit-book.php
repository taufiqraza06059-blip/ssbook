<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';
$user = require_auth('login.php');

$bookId = (int)($_GET['id'] ?? 0);
if ($bookId <= 0) {
    redirect_with_flash('my-listings.php', 'error', 'Invalid book ID.');
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM books WHERE id = ? AND user_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'ii', $bookId, $user['id']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$book = $res ? mysqli_fetch_assoc($res) : null;

if (!$book) {
    redirect_with_flash('my-listings.php', 'error', 'Listing not found or you do not have permission to edit it.');
}

$pageTitle = 'Edit Book - SSBook';
$activePage = 'listings';

require_once __DIR__ . '/partials/header.php';
?>

<main class="container" style="max-width: 620px;">
    <div style="margin-bottom: 12px;">
        <a href="my-listings.php" style="color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 600;">← Back to My Listings</a>
    </div>

    <div class="box-card">
        <h2 style="margin: 0 0 18px 0; color: var(--primary); text-align: center;">Edit Book Listing</h2>

        <form action="../backend/update-book.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">

            <div class="form-row">
                <div class="form-group">
                    <label>ISBN Identifier *</label>
                    <input type="text" name="isbn" required value="<?php echo e($book['isbn']); ?>">
                </div>
                <div class="form-group">
                    <label>Category / Department *</label>
                    <select name="category" required>
                        <?php foreach (book_categories() as $cat): ?>
                            <option value="<?php echo e($cat); ?>" <?php echo ($book['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                                <?php echo e($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Book Title *</label>
                <input type="text" name="title" required value="<?php echo e($book['title']); ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Author Name</label>
                    <input type="text" name="author" value="<?php echo e($book['author'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Condition *</label>
                    <select name="condition" required>
                        <?php foreach (book_conditions() as $cond): ?>
                            <option value="<?php echo e($cond); ?>" <?php echo ($book['condition_type'] ?? '') === $cond ? 'selected' : ''; ?>>
                                <?php echo e($cond); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Price (₹) *</label>
                    <input type="number" name="price" step="0.01" min="1" required value="<?php echo e($book['price']); ?>">
                </div>
                <div class="form-group">
                    <label>Bulk Price (₹) (Optional)</label>
                    <input type="number" name="bulk_price" step="0.01" min="1" value="<?php echo e($book['bulk_price'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Listing Status</label>
                    <select name="status">
                        <option value="available" <?php echo ($book['status'] ?? 'available') === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="sold" <?php echo ($book['status'] ?? '') === 'sold' ? 'selected' : ''; ?>>Sold</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Replace Cover Image (Optional)</label>
                    <input type="file" name="book_image" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"><?php echo e($book['description'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn-primary">Save Changes</button>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
