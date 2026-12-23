<?php

declare(strict_types=1);

$pageTitle = 'Marketplace Dashboard - SSBook';
$activePage = 'home';

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/book-card.php';

$selectedCategory = trim($_GET['category'] ?? '');
$selectedCondition = trim($_GET['condition'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');

$where = ["status = 'available'"];
$params = [];
$types = '';

if ($selectedCategory !== '' && in_array($selectedCategory, book_categories(), true)) {
    $where[] = 'category = ?';
    $params[] = $selectedCategory;
    $types .= 's';
}

if ($selectedCondition !== '' && in_array($selectedCondition, book_conditions(), true)) {
    $where[] = 'condition_type = ?';
    $params[] = $selectedCondition;
    $types .= 's';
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
$result = mysqli_stmt_get_result($stmt);
$books = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

$statsRes = mysqli_query(
    $conn,
    "SELECT
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_count,
        COUNT(*) AS total_count
     FROM books"
);
$stats = $statsRes ? mysqli_fetch_assoc($statsRes) : ['available_count' => 0, 'total_count' => 0];
$usersRes = mysqli_query($conn, 'SELECT COUNT(*) AS user_count FROM users');
$usersStats = $usersRes ? mysqli_fetch_assoc($usersRes) : ['user_count' => 0];

$wishlistedIds = get_user_wishlist_ids($conn, $currentUser);
?>

<main class="container">
    <section class="hero-banner">
        <div class="hero-text">
            <h1>Buy & Sell Campus Textbooks Easily</h1>
            <p>Find affordable engineering and semester textbooks from fellow students on campus.</p>
            <form class="hero-search" action="search.php" method="GET">
                <input type="text" name="q" placeholder="Search by title, author, or ISBN..." aria-label="Search books">
                <button type="submit">Search</button>
            </form>
        </div>
        <div class="hero-actions">
            <a href="sell.php" class="btn-hero-white">+ Sell a Book</a>
            <a href="search.php" class="btn-hero-ghost">Browse All Books</a>
        </div>
    </section>

    <section class="stats-row">
        <div class="stat-tile">
            <strong><?php echo (int)($stats['available_count'] ?? 0); ?></strong>
            <span>Available Books</span>
        </div>
        <div class="stat-tile">
            <strong><?php echo (int)($usersStats['user_count'] ?? 0); ?></strong>
            <span>Campus Members</span>
        </div>
        <div class="stat-tile">
            <strong><?php echo count(book_categories()); ?></strong>
            <span>Departments</span>
        </div>
    </section>

    <div class="box-card filter-bar">
        <div>
            <h3 style="margin: 0; font-size: 17px;">Available Inventory Feed</h3>
            <span style="font-size: 12px; color: var(--muted);">Showing <?php echo count($books); ?> listing(s)</span>
        </div>

        <form method="GET" action="index.php" class="filter-controls">
            <select name="category" onchange="this.form.submit()" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach (book_categories() as $cat): ?>
                    <option value="<?php echo e($cat); ?>" <?php echo $selectedCategory === $cat ? 'selected' : ''; ?>>
                        <?php echo e($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="condition" onchange="this.form.submit()" aria-label="Filter by condition">
                <option value="">Any Condition</option>
                <?php foreach (book_conditions() as $cond): ?>
                    <option value="<?php echo e($cond); ?>" <?php echo $selectedCondition === $cond ? 'selected' : ''; ?>>
                        <?php echo e($cond); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sort" onchange="this.form.submit()" aria-label="Sort books">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
            </select>

            <?php if ($selectedCategory !== '' || $selectedCondition !== '' || $sort !== 'newest'): ?>
                <a href="index.php" class="btn-sm btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (count($books) === 0): ?>
        <div class="empty-placeholder">
            <p style="margin: 0 0 12px 0;">No available books match this filter yet.</p>
            <a href="sell.php" class="btn-sm btn-indigo">+ List the First Book</a>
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
