<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/init.php';

if ($currentUser !== null) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Register - SSBook Marketplace';
$activePage = 'register';

require_once __DIR__ . '/partials/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-title">Create Account</div>
        <p class="auth-subtitle">Join campus marketplace to buy & sell textbooks</p>

        <form action="../backend/register.php" method="POST">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="fullname" required placeholder="e.g., Md Taufeeq Raza">
            </div>

            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="name@domain.com">
            </div>

            <div class="form-group">
                <label>Department</label>
                <select name="department">
                    <?php foreach (book_categories() as $cat): ?>
                        <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Password * (min 6 characters)</label>
                <input type="password" name="password" minlength="6" required placeholder="••••••••">
            </div>

            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" minlength="6" required placeholder="••••••••">
            </div>

            <button type="submit" class="submit-btn" style="margin-top: 8px;">Register & Sign In</button>
        </form>

        <p class="auth-footer-link">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
