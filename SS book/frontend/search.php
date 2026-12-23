<?php

declare(strict_types=1);

$pageTitle = 'Search Books - SSBook';
$activePage = 'search';

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/book-card.php';

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$condition = trim($_GET['condition'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');

$where = ["status = 'available'"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(title LIKE ? OR author LIKE ? OR isbn LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($category !== '' && in_array($category, book_categories(), true)) {
    $where[] = 'category = ?';
    $params[] = $category;
    $types .= 's';
}

if ($condition !== '' && in_array($condition, book_conditions(), true)) {
    $where[] = 'condition_type = ?';
    $params[] = $condition;
    $types .= 's';
}

if ($maxPrice !== '' && is_numeric($maxPrice) && (float)$maxPrice > 0) {
    $where[] = 'price <= ?';
    $params[] = (float)$maxPrice;
    $types .= 'd';
}

$orderBy = match ($sort) {
    'price_asc' => 'price ASC, id DESC',
    'price_desc' => 'price DESC, id DESC',
    default => 'id DESC',
};

$sql = 'SELECT * FROM books WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy;
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$books = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];

$wishlistedIds = get_user_wishlist_ids($conn, $currentUser);
?>

<main class="container">
    <div class="box-card">
        <h2 style="margin: 0 0 14px 0; color: var(--primary); font-size: 20px;">Search Campus Inventory</h2>

        <form method="GET" action="search.php">
            <div class="filter-controls" style="gap: 10px;">
                <input
                    type="text"
                    name="q"
                    value="<?php echo e($q); ?>"
                    placeholder="Search by title, author, or ISBN..."
                    style="flex: 2; min-width: 220px;"
                >

                <select name="category" style="flex: 1; min-width: 170px;">
                    <option value="">All Categories</option>
                    <?php foreach (book_categories() as $cat): ?>
                        <option value="<?php echo e($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo e($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="condition" style="min-width: 140px;">
                    <option value="">Any Condition</option>
                    <?php foreach (book_conditions() as $cond): ?>
                        <option value="<?php echo e($cond); ?>" <?php echo $condition === $cond ? 'selected' : ''; ?>>
                            <?php echo e($cond); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input
                    type="number"
                    name="max_price"
                    value="<?php echo e($maxPrice); ?>"
                    placeholder="Max ₹"
                    min="1"
                    style="width: 105px;"
                >

                <select name="sort">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                    <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price ↑</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price ↓</option>
                </select>

                <button type="submit" class="btn-sm btn-indigo" style="padding: 9px 18px;">Search</button>
                <a href="search.php" class="btn-sm btn-secondary">Clear</a>
            </div>
        </form>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
        <h3 style="margin: 0; font-size: 16px;">Search Results</h3>
        <span style="font-size: 13px; color: var(--muted);"><?php echo count($books); ?> book(s) found</span>
    </div>

    <?php if (count($books) === 0): ?>
        <div class="empty-placeholder">
            No matching books found. Try clearing filters or searching by a shorter keyword.
        </div>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($books as $book): ?>
                <?php render_book_card($book, $wishlistedIds, $currentUser, false); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
