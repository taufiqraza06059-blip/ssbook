<?php

declare(strict_types=1);

/**
 * Renders a reusable book card.
 * Expects $book (array), $wishlistedIds (array<int, bool>), $currentUser (?array), $showOwnerControls (bool).
 */
function render_book_card(
    array $book,
    array $wishlistedIds = [],
    ?array $currentUser = null,
    bool $showOwnerControls = false
): void {
    $bookId = (int)$book['id'];
    $imgUrl = resolve_book_image($book['image_path'] ?? '');
    $isSold = ($book['status'] ?? 'available') === 'sold';
    $isSaved = isset($wishlistedIds[$bookId]);
    $category = $book['category'] ?? 'General / Other';
    $author = $book['author'] ?? 'Unknown Author';
    $condition = $book['condition_type'] ?? 'Good';
    $badgeClass = condition_badge_class($condition);
    $redirectBack = $_SERVER['REQUEST_URI'] ?? '../frontend/index.php';
    ?>
    <article class="book-card <?php echo $isSold ? 'book-card-sold' : ''; ?>">
        <a href="book-detail.php?id=<?php echo $bookId; ?>" class="book-cover-link">
            <div class="book-cover">
                <?php if ($imgUrl !== null): ?>
                    <img src="<?php echo e($imgUrl); ?>" alt="<?php echo e($book['title']); ?>">
                <?php else: ?>
                    <div class="book-cover-fallback">
                        <span class="cover-cat"><?php echo e($category); ?></span>
                        <strong><?php echo e($book['title']); ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($isSold): ?>
                    <span class="sold-ribbon">SOLD</span>
                <?php endif; ?>
            </div>
        </a>

        <div class="book-card-body">
            <div class="card-badges">
                <span class="badge <?php echo e($badgeClass); ?>"><?php echo e($condition); ?></span>
                <?php if ($currentUser !== null && !$showOwnerControls): ?>
                    <form action="../backend/wishlist.php" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                        <input type="hidden" name="redirect" value="<?php echo e($redirectBack); ?>">
                        <button type="submit" class="wish-btn <?php echo $isSaved ? 'saved' : ''; ?>" title="<?php echo $isSaved ? 'Remove from wishlist' : 'Save to wishlist'; ?>">
                            <?php echo $isSaved ? '♥ Saved' : '♡ Save'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <h4 class="book-title">
                <a href="book-detail.php?id=<?php echo $bookId; ?>"><?php echo e($book['title']); ?></a>
            </h4>
            <p class="book-meta">By <?php echo e($author); ?></p>
            <p class="book-isbn">ISBN: <?php echo e($book['isbn']); ?></p>

            <div class="book-card-footer">
                <div>
                    <span class="price"><?php echo format_inr($book['price']); ?></span>
                    <?php if (!empty($book['bulk_price']) && (float)$book['bulk_price'] > 0): ?>
                        <div class="bulk-tag">Bulk: <?php echo format_inr($book['bulk_price']); ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($showOwnerControls): ?>
                    <div class="owner-actions">
                        <a href="edit-book.php?id=<?php echo $bookId; ?>" class="btn-sm btn-outline">Edit</a>
                        <form action="../backend/book-action.php" method="POST" class="inline-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="book_id" value="<?php echo $bookId; ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <button type="submit" class="btn-sm btn-secondary">
                                <?php echo $isSold ? 'Relist' : 'Mark Sold'; ?>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="book-detail.php?id=<?php echo $bookId; ?>" class="btn-sm btn-indigo">View</a>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}
