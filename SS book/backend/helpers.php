<?php

declare(strict_types=1);

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    start_app_session();
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    start_app_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    start_app_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'fullname' => (string)($_SESSION['user_name'] ?? 'Student'),
        'email' => (string)($_SESSION['user_email'] ?? ''),
        'department' => (string)($_SESSION['user_dept'] ?? 'General / Other'),
    ];
}

function require_auth(string $redirectTo = '../frontend/login.php'): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Please sign in to continue.');
        $next = $_SERVER['REQUEST_URI'] ?? '';
        $separator = str_contains($redirectTo, '?') ? '&' : '?';
        $target = $next !== '' ? $redirectTo . $separator . 'next=' . urlencode($next) : $redirectTo;
        header('Location: ' . $target);
        exit;
    }
    return $user;
}

function redirect_with_flash(string $url, string $type, string $message): never
{
    set_flash($type, $message);
    header('Location: ' . $url);
    exit;
}

function book_categories(): array
{
    return [
        'Computer Science (CSE)',
        'Electronics (ECE)',
        'Mechanical (ME)',
        'Civil Engineering',
        'General / Other',
    ];
}

function book_conditions(): array
{
    return [
        'Brand New',
        'Like New',
        'Good',
        'Used / Fair',
    ];
}

function condition_badge_class(string $condition): string
{
    return match ($condition) {
        'Brand New' => 'badge-new',
        'Like New' => 'badge-likenew',
        'Good' => 'badge-good',
        default => 'badge-fair',
    };
}

/**
 * Returns the relative frontend URL for a book image if the file actually exists on disk.
 */
function resolve_book_image(?string $imagePath): ?string
{
    $imagePath = trim((string)$imagePath);
    if ($imagePath === '') {
        return null;
    }

    // Stored paths are typically ../uploads/book_xxx.jpg relative to frontend/
    $normalized = str_replace('\\', '/', $imagePath);
    if (str_starts_with($normalized, '../uploads/')) {
        $file = __DIR__ . '/../uploads/' . basename($normalized);
        if (is_file($file)) {
            return '../uploads/' . basename($normalized);
        }
        return null;
    }

    $candidate = __DIR__ . '/../uploads/' . basename($normalized);
    if (is_file($candidate)) {
        return '../uploads/' . basename($normalized);
    }

    return null;
}

/**
 * Validates and moves an uploaded cover image into project/uploads/.
 * Returns [string $relativePath, ?string $error].
 */
function handle_book_image_upload(string $fieldName = 'book_image'): array
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['', null];
    }

    $upload = $_FILES[$fieldName];
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        return ['', 'Image upload failed. Please try again.'];
    }

    if ($upload['size'] > 5 * 1024 * 1024) {
        return ['', 'Book cover image must be smaller than 5 MB.'];
    }

    $imageInfo = @getimagesize($upload['tmp_name']);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageInfo === false || !isset($allowedTypes[$imageInfo['mime']])) {
        return ['', 'Please upload a valid JPG, PNG, or WebP image.'];
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['', 'Could not create the uploads directory.'];
    }

    $fileName = 'book_' . bin2hex(random_bytes(12)) . '.' . $allowedTypes[$imageInfo['mime']];
    $destination = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
        return ['', 'Could not save the uploaded image file.'];
    }

    return ['../uploads/' . $fileName, null];
}

function format_inr(mixed $amount): string
{
    return '₹' . number_format((float)$amount, 0);
}

/**
 * Returns an associative map [book_id => true] for the logged-in user's wishlist.
 */
function get_user_wishlist_ids(mysqli $conn, ?array $user): array
{
    if ($user === null) {
        return [];
    }
    $ids = [];
    $stmt = mysqli_prepare($conn, 'SELECT book_id FROM wishlist WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $ids[(int)$row['book_id']] = true;
        }
    }
    return $ids;
}
