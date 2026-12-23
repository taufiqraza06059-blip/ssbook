<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';

if ($currentUser !== null) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Login - SSBook Marketplace';
$activePage = 'login';

require_once __DIR__ . '/partials/header.php';

$next = trim($_GET['next'] ?? '');
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-title">Sign In to SSBook</div>
        <p class="auth-subtitle">Access campus textbook inventory, wishlist, and listings</p>

        <form action="../backend/login.php" method="POST">
            <?php echo csrf_field(); ?>
            <?php if ($next !== ''): ?>
                <input type="hidden" name="next" value="<?php echo e($next); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="name@domain.com">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>

            <button type="submit" class="submit-btn" style="margin-top: 8px;">Authenticate & Enter</button>
        </form>

        <p class="auth-footer-link">
            New to SSBook? <a href="register.php">Create an account</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
