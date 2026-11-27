<?php
/**
 * Shared Utility Functions for ReClaim
 */

/**
 * Escape output for HTML to prevent XSS attacks.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return the supported campus item categories.
 */
function getCategories(): array
{
    return [
        'Electronics',
        'Books & Notes',
        'Accessories',
        'Clothing',
        'ID Cards',
        'Other',
    ];
}

/**
 * Map each category to a Font Awesome icon class.
 */
function getCategoryIcon(string $category): string
{
    $icons = [
        'Electronics'   => 'fa-solid fa-laptop',
        'Books & Notes' => 'fa-solid fa-book-open',
        'Accessories'   => 'fa-solid fa-glasses',
        'Clothing'      => 'fa-solid fa-shirt',
        'ID Cards'      => 'fa-solid fa-id-card',
        'Other'         => 'fa-solid fa-box-open',
    ];

    return $icons[$category] ?? 'fa-solid fa-tag';
}

/**
 * Map category to a brief helpful subtitle for landing page cards.
 */
function getCategorySubtitle(string $category): string
{
    $descriptions = [
        'Electronics'   => 'Laptops, earbuds, chargers, phones & calculators',
        'Books & Notes' => 'Textbooks, lab manuals, notebooks & folders',
        'Accessories'   => 'Watches, glasses, keys, wallets & water bottles',
        'Clothing'      => 'Hoodies, jackets, caps, bags & umbrellas',
        'ID Cards'      => 'Student IDs, library cards & bus passes',
        'Other'         => 'Sports gear, instruments & miscellaneous items',
    ];

    return $descriptions[$category] ?? 'Campus belongings';
}

/**
 * Render a styled status or type badge.
 */
function renderBadge(string $value): string
{
    $normalized = strtolower(trim($value));
    $allowed = ['pending', 'approved', 'rejected', 'lost', 'found', 'student', 'admin'];
    $class = in_array($normalized, $allowed, true) ? $normalized : 'default';

    $labels = [
        'pending'  => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'lost'     => 'Lost',
        'found'    => 'Found',
        'student'  => 'Student',
        'admin'    => 'Admin',
    ];

    $label = $labels[$normalized] ?? ucfirst($value);
    return '<span class="badge badge-' . e($class) . '">' . e($label) . '</span>';
}

/**
 * Format a database date or timestamp for display.
 */
function formatDate(?string $date): string
{
    if (empty($date)) {
        return 'N/A';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return e($date);
    }
    return date('M d, Y', $timestamp);
}

/**
 * Truncate text cleanly for item cards.
 */
function truncateText(string $text, int $limit = 95): string
{
    $text = trim($text);
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 3)) . '...';
}

/**
 * Return the relative web path for an item image or fallback SVG.
 */
function getItemImageUrl(?string $imageName): string
{
    if (!empty($imageName)) {
        $safeName = basename($imageName);
        $diskPath = __DIR__ . '/../uploads/' . $safeName;
        if (is_file($diskPath)) {
            return 'uploads/' . rawurlencode($safeName);
        }
    }
    return 'images/placeholder-item.svg';
}

/**
 * Set a one-time flash notification in the session.
 */
function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function getFlash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate or return the session CSRF token.
 */
function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Validate a submitted CSRF token.
 */
function verifyCsrf(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect safely to an internal page and stop execution.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}
