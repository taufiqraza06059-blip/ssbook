<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

$flash = get_flash();
$pageTitle = $pageTitle ?? 'SSBook Marketplace';
$activePage = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">
        <span class="brand-badge">SS</span>
        <span>SSBook Marketplace</span>
    </a>

    <div class="nav-links">
        <a href="index.php" class="<?php echo $activePage === 'home' ? 'active' : ''; ?>">Home</a>
        <a href="search.php" class="<?php echo $activePage === 'search' ? 'active' : ''; ?>">Search</a>
        <a href="sell.php" class="<?php echo $activePage === 'sell' ? 'active' : ''; ?>">+ Sell Book</a>
        <?php if ($currentUser !== null): ?>
            <a href="my-listings.php" class="<?php echo $activePage === 'listings' ? 'active' : ''; ?>">My Listings</a>
            <a href="profile.php" class="<?php echo $activePage === 'profile' ? 'active' : ''; ?>">Profile</a>
            <a href="about.php" class="<?php echo $activePage === 'about' ? 'active' : ''; ?>">About</a>
            <a href="../backend/logout.php" class="nav-logout">Logout</a>
        <?php else: ?>
            <a href="about.php" class="<?php echo $activePage === 'about' ? 'active' : ''; ?>">About</a>
            <a href="login.php" class="<?php echo $activePage === 'login' ? 'active' : ''; ?>">Login</a>
            <a href="register.php" class="nav-cta <?php echo $activePage === 'register' ? 'active' : ''; ?>">Register</a>
        <?php endif; ?>
    </div>
</nav>

<?php if ($flash !== null): ?>
    <div class="container">
        <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'error' : 'success'; ?>">
            <?php echo e($flash['message']); ?>
        </div>
    </div>
<?php endif; ?>
