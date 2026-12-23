<?php

declare(strict_types=1);

$pageTitle = 'About - SSBook Marketplace';
$activePage = 'about';

require_once __DIR__ . '/partials/header.php';
?>

<main class="container">
    <div class="box-card">
        <h1 style="margin: 0 0 10px 0; color: var(--primary); font-size: 26px;">About SSBook Marketplace</h1>
        <p style="margin: 0; color: var(--muted); font-size: 15px;">
            SSBook is a peer-to-peer campus textbook marketplace built so students can pass on semester books at fair prices and find the exact editions they need without paying full retail cost.
        </p>
    </div>

    <div class="profile-grid">
        <div class="box-card">
            <h3 style="margin: 0 0 10px 0; color: var(--primary);">For Buyers</h3>
            <ul style="margin: 0; padding-left: 18px; color: #475569; font-size: 14px;">
                <li>Search textbooks by title, author, ISBN, department, or condition.</li>
                <li>Save interesting listings to your Wishlist from any card or detail page.</li>
                <li>Send direct buy requests (including optional bulk semester-kit pricing) to student sellers.</li>
            </ul>
        </div>

        <div class="box-card">
            <h3 style="margin: 0 0 10px 0; color: var(--primary);">For Sellers</h3>
            <ul style="margin: 0; padding-left: 18px; color: #475569; font-size: 14px;">
                <li>Publish a listing in seconds with ISBN, cover photo, condition, and optional bulk price.</li>
                <li>Review incoming purchase requests in <strong>My Listings</strong> and accept or decline with one click.</li>
                <li>Update prices, mark books as sold, or remove listings anytime.</li>
            </ul>
        </div>
    </div>

    <div class="box-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <h3 style="margin: 0 0 4px 0;">Ready to get started?</h3>
            <p style="margin: 0; color: var(--muted); font-size: 13px;">Browse available textbooks or list your own from last semester.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="search.php" class="btn-sm btn-outline" style="padding: 10px 16px;">Browse Books</a>
            <a href="sell.php" class="btn-sm btn-indigo" style="padding: 10px 16px;">+ Sell a Book</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
