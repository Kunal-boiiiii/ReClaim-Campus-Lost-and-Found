<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'ReClaim — Campus Lost & Found Management System';
$activePage = 'index.php';

// Fetch live campus statistics from MySQL
$statsStmt = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM items WHERE status = 'approved') AS approved_items,
        (SELECT COUNT(*) FROM claims WHERE status = 'approved') AS resolved_claims,
        (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_students"
);
$campusStats = $statsStmt->fetch() ?: [
    'approved_items' => 0,
    'resolved_claims' => 0,
    'total_students' => 0,
];

// Fetch category counts for approved items
$catCountsStmt = $pdo->query(
    "SELECT category, COUNT(*) AS total
     FROM items
     WHERE status = 'approved'
     GROUP BY category"
);
$categoryCounts = [];
foreach ($catCountsStmt->fetchAll() as $row) {
    $categoryCounts[$row['category']] = (int) $row['total'];
}

// Fetch latest 6 approved items
$recentStmt = $pdo->query(
    "SELECT i.*, u.name AS reporter_name
     FROM items i
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.status = 'approved'
     ORDER BY i.created_at DESC, i.id DESC
     LIMIT 6"
);
$recentItems = $recentStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="hero-pill">
                <i class="fa-solid fa-sparkles"></i> Trusted Campus Lost &amp; Found Portal
            </span>
            <h1 class="hero-title">Lost Something? Let's ReClaim It.</h1>
            <p class="hero-subtitle">
                Report misplaced belongings, list found items across campus, and verify ownership claims securely through one unified student and administration portal.
            </p>

            <form action="browse.php" method="GET" class="hero-search">
                <div class="hero-search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="text"
                        name="q"
                        placeholder="Search by item name, location, or description (e.g. MacBook charger, ID card)..."
                        aria-label="Search reported items"
                    >
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <div class="hero-cta">
                <a href="browse.php" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-compass"></i> Browse Items
                </a>
                <a href="report.php" class="btn btn-outline btn-lg">
                    <i class="fa-solid fa-plus"></i> Report an Item
                </a>
            </div>

            <div class="hero-metrics">
                <div class="hero-metric">
                    <strong><?= (int) $campusStats['approved_items'] ?>+</strong>
                    <span>Verified Listings</span>
                </div>
                <div class="hero-metric">
                    <strong><?= (int) $campusStats['resolved_claims'] ?></strong>
                    <span>Claims Approved</span>
                </div>
                <div class="hero-metric">
                    <strong><?= (int) $campusStats['total_students'] ?>+</strong>
                    <span>Active Students</span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <img src="images/hero-illustration.svg" alt="ReClaim campus lost and found dashboard preview">
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Browse by Category</span>
                <h2>Find Items Faster</h2>
            </div>
            <a href="browse.php" class="section-link">
                View all items <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="categories-grid">
            <?php foreach (getCategories() as $category): ?>
                <?php $catCount = $categoryCounts[$category] ?? 0; ?>
                <a href="browse.php?category=<?= urlencode($category) ?>" class="category-card">
                    <div class="category-icon">
                        <i class="<?= e(getCategoryIcon($category)) ?>"></i>
                    </div>
                    <div class="category-info">
                        <h3><?= e($category) ?></h3>
                        <p><?= e(getCategorySubtitle($category)) ?></p>
                    </div>
                    <span class="category-count"><?= $catCount ?> <?= $catCount === 1 ? 'item' : 'items' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Recently Reported Items Section -->
<section class="section section-tinted">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Latest Campus Updates</span>
                <h2>Recently Reported Items</h2>
            </div>
            <a href="browse.php" class="btn btn-outline btn-sm">
                Explore All <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <?php if (empty($recentItems)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-box-open"></i>
                <h3>No Approved Items Yet</h3>
                <p>Be the first to report a lost or found item on campus.</p>
                <a href="report.php" class="btn btn-primary">Report an Item</a>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($recentItems as $item): ?>
                    <?php include __DIR__ . '/includes/item_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works Section -->
<section class="section">
    <div class="container">
        <div class="section-header centered">
            <div>
                <span class="section-kicker">Simple &amp; Secure Process</span>
                <h2>How ReClaim Works</h2>
                <p class="section-subtitle">Three transparent steps from reporting a misplaced item to verified campus recovery.</p>
            </div>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">01</div>
                <div class="step-icon"><i class="fa-solid fa-file-pen"></i></div>
                <h3>Report Lost or Found</h3>
                <p>Log in with your student account and submit details, campus location, date, and an optional photo of the item.</p>
            </div>

            <div class="step-card">
                <div class="step-number">02</div>
                <div class="step-icon"><i class="fa-solid fa-shield-check"></i></div>
                <h3>Admin Verification</h3>
                <p>Campus administrators review each submission to ensure accuracy and prevent spam before publishing it publicly.</p>
            </div>

            <div class="step-card">
                <div class="step-number">03</div>
                <div class="step-icon"><i class="fa-solid fa-handshake"></i></div>
                <h3>Submit Claim &amp; Recover</h3>
                <p>Spot your item? Submit an ownership proof message. Once approved by an admin, coordinate safe handover on campus.</p>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="section cta-section">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>Found an unattended item on campus?</h2>
                <p>Help a fellow student out by listing it on ReClaim in under 60 seconds.</p>
            </div>
            <div class="cta-actions">
                <a href="report.php" class="btn btn-white btn-lg">
                    <i class="fa-solid fa-circle-plus"></i> Report Found Item
                </a>
                <a href="register.php" class="btn btn-outline-white btn-lg">Create Account</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
