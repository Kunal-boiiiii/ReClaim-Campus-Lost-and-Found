<?php
/**
 * Session & Role-Based Authorization Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently authenticated.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id']);
}

/**
 * Check if the authenticated user has the administrator role.
 */
function isAdmin(): bool
{
    return isLoggedIn() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

/**
 * Return the authenticated user array or null.
 */
function currentUser(): ?array
{
    return isLoggedIn() ? $_SESSION['user'] : null;
}

/**
 * Require an authenticated user for private pages.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Require administrator privileges for admin pages.
 */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'Access denied. Administrator privileges are required.');
        redirect('dashboard.php');
    }
}

/**
 * Redirect already logged-in users away from login/register pages.
 */
function redirectIfLoggedIn(): void
{
    if (isLoggedIn()) {
        redirect(isAdmin() ? 'admin.php' : 'dashboard.php');
    }
}
