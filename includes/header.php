<?php
/**
 * Shared Page Header & Responsive Navigation Bar
 */
$pageTitle = $pageTitle ?? 'ReClaim — Campus Lost & Found';
$activePage = $activePage ?? basename($_SERVER['PHP_SELF']);
$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container navbar">
        <a href="index.php" class="brand" aria-label="ReClaim Home">
            <img src="images/logo.svg" alt="ReClaim Logo" class="brand-logo">
            <div class="brand-text">
                <span class="brand-name">ReClaim</span>
                <span class="brand-tag">Campus Lost &amp; Found</span>
            </div>
        </a>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="navMenu">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="nav-menu" id="navMenu">
            <ul class="nav-links">
                <li>
                    <a href="index.php" class="nav-link <?= $activePage === 'index.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-house"></i> Home
                    </a>
                </li>
                <li>
                    <a href="browse.php" class="nav-link <?= $activePage === 'browse.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-magnifying-glass"></i> Browse Items
                    </a>
                </li>
                <li>
                    <a href="report.php" class="nav-link <?= $activePage === 'report.php' ? 'active' : '' ?>">
                        <i class="fa-solid fa-circle-plus"></i> Report Item
                    </a>
                </li>
                <?php if ($user): ?>
                    <li>
                        <a href="dashboard.php" class="nav-link <?= $activePage === 'dashboard.php' ? 'active' : '' ?>">
                            <i class="fa-solid fa-gauge-high"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="claim.php" class="nav-link <?= $activePage === 'claim.php' ? 'active' : '' ?>">
                            <i class="fa-solid fa-hand-holding-heart"></i> My Claims
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                        <li>
                            <a href="admin.php" class="nav-link nav-link-admin <?= $activePage === 'admin.php' ? 'active' : '' ?>">
                                <i class="fa-solid fa-shield-halved"></i> Admin Panel
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="nav-actions">
                <?php if ($user): ?>
                    <div class="user-chip" title="<?= e($user['email']) ?>">
                        <span class="user-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                        <span class="user-meta">
                            <span class="user-name"><?= e($user['name']) ?></span>
                            <span class="user-role"><?= e(ucfirst($user['role'])) ?></span>
                        </span>
                    </div>
                    <a href="logout.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-ghost btn-sm">Login</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container flash-container">
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert" data-auto-dismiss="true">
            <div class="alert-content">
                <?php
                $iconClass = 'fa-circle-info';
                if ($flash['type'] === 'success') {
                    $iconClass = 'fa-circle-check';
                } elseif ($flash['type'] === 'error') {
                    $iconClass = 'fa-circle-exclamation';
                } elseif ($flash['type'] === 'warning') {
                    $iconClass = 'fa-triangle-exclamation';
                }
                ?>
                <i class="fa-solid <?= $iconClass ?>"></i>
                <span><?= e($flash['message']) ?></span>
            </div>
            <button type="button" class="alert-close" aria-label="Dismiss notification">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main class="site-main">
