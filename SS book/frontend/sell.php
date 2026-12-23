<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';
require_auth('login.php');

$pageTitle = 'Sell a Book - SSBook';
$activePage = 'sell';

require_once __DIR__ . '/partials/header.php';
?>

<main class="container" style="max-width: 620px;">
    <div class="box-card">
        <h2 style="margin: 0 0 6px 0; color: var(--primary); text-align: center;">List a Used Book</h2>
        <p style="margin: 0 0 22px 0; text-align: center; font-size: 13px; color: var(--muted);">
            Fill out the textbook details below to publish to the campus feed.
        </p>

        <form action="../backend/add-book.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>

            <div class="form-row">
                <div class="form-group">
                    <label>ISBN Identifier *</label>
                    <input type="text" name="isbn" required placeholder="e.g., 9780133970777">
                </div>
                <div class="form-group">
                    <label>Category / Department *</label>
                    <select name="category" required>
                        <?php foreach (book_categories() as $cat): ?>
                            <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Book Title *</label>
                <input type="text" name="title" required placeholder="e.g., Core Java Fundamentals">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Author Name</label>
                    <input type="text" name="author" placeholder="e.g., Cay S. Horstmann">
                </div>
                <div class="form-group">
                    <label>Condition *</label>
                    <select name="condition" required>
                        <?php foreach (book_conditions() as $cond): ?>
                            <option value="<?php echo e($cond); ?>"><?php echo e($cond); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Price (₹) *</label>
                    <input type="number" name="price" step="1" min="1" required placeholder="299">
                </div>
                <div class="form-group">
                    <label>Bulk / Kit Price (₹) (Optional)</label>
                    <input type="number" name="bulk_price" step="1" min="1" placeholder="250">
                </div>
            </div>

            <div class="form-group">
                <label>Book Cover Image (JPG, PNG, WebP — max 5 MB)</label>
                <input type="file" name="book_image" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" placeholder="Mention edition, highlights, missing pages, or pickup location..."></textarea>
            </div>

            <button type="submit" class="btn-primary">Verify & Publish Listing</button>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
