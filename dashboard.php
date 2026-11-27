<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$user = currentUser();
$userId = (int) $user['id'];

$pageTitle = 'Student Dashboard — ReClaim';
$activePage = 'dashboard.php';

// Fetch dashboard statistics for the logged-in user
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_reported,
        COALESCE(SUM(CASE WHEN type = 'lost' THEN 1 ELSE 0 END), 0) AS lost_count,
        COALESCE(SUM(CASE WHEN type = 'found' THEN 1 ELSE 0 END), 0) AS found_count
     FROM items
     WHERE user_id = ?"
);
$statsStmt->execute([$userId]);
$itemStats = $statsStmt->fetch() ?: [
    'total_reported' => 0,
    'lost_count'     => 0,
    'found_count'    => 0,
];

$pendingClaimsStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM claims WHERE user_id = ? AND status = 'pending'"
);
$pendingClaimsStmt->execute([$userId]);
$pendingClaimsCount = (int) $pendingClaimsStmt->fetchColumn();

// Fetch user's reported items
$myItemsStmt = $pdo->prepare(
    'SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC, id DESC'
);
$myItemsStmt->execute([$userId]);
$myItems = $myItemsStmt->fetchAll();

// Fetch user's submitted claims
$myClaimsStmt = $pdo->prepare(
    "SELECT c.*, i.title AS item_title, i.type AS item_type, i.category AS item_category, i.location AS item_location
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC, c.id DESC"
);
$myClaimsStmt->execute([$userId]);
$myClaims = $myClaimsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <span class="section-kicker">Student Portal</span>
                <h1>Welcome back, <?= e($user['name']) ?></h1>
                <p class="page-subtitle">Track your lost and found submissions and monitor the status of your ownership claims.</p>
            </div>
            <div class="dashboard-actions">
                <a href="report.php" class="btn btn-primary">
                    <i class="fa-solid fa-circle-plus"></i> Report an Item
                </a>
                <a href="browse.php" class="btn btn-outline">
                    <i class="fa-solid fa-magnifying-glass"></i> Browse Items
                </a>
            </div>
        </div>

        <!-- KPI Stats Grid -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon kpi-blue"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div>
                    <span class="kpi-label">Total Items Reported</span>
                    <strong class="kpi-value"><?= (int) $itemStats['total_reported'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-amber"><i class="fa-solid fa-circle-question"></i></div>
                <div>
                    <span class="kpi-label">Lost Items Count</span>
                    <strong class="kpi-value"><?= (int) $itemStats['lost_count'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-green"><i class="fa-solid fa-hand-holding-hand"></i></div>
                <div>
                    <span class="kpi-label">Found Items Count</span>
                    <strong class="kpi-value"><?= (int) $itemStats['found_count'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-indigo"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div>
                    <span class="kpi-label">Pending Claims</span>
                    <strong class="kpi-value"><?= $pendingClaimsCount ?></strong>
                </div>
            </div>
        </div>

        <!-- My Reported Items -->
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h2><i class="fa-solid fa-list-check"></i> My Reported Items</h2>
                    <p>Items you reported stay <strong>Pending</strong> until verified by an administrator.</p>
                </div>
                <a href="report.php" class="btn btn-soft btn-sm">
                    <i class="fa-solid fa-plus"></i> New Report
                </a>
            </div>

            <?php if (empty($myItems)): ?>
                <div class="empty-state compact">
                    <i class="fa-solid fa-folder-open"></i>
                    <h3>No items reported yet</h3>
                    <p>Lost or found something on campus? Submit your first report now.</p>
                    <a href="report.php" class="btn btn-primary btn-sm">Report an Item</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="table-item-cell">
                                            <img src="<?= e(getItemImageUrl($item['image'])) ?>" alt="<?= e($item['title']) ?>" class="table-thumb">
                                            <div>
                                                <a href="item.php?id=<?= (int) $item['id'] ?>" class="table-item-title">
                                                    <?= e($item['title']) ?>
                                                </a>
                                                <span class="table-subtext">Reported <?= e(formatDate($item['created_at'])) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= renderBadge($item['type']) ?></td>
                                    <td><?= e($item['category']) ?></td>
                                    <td><?= e($item['location']) ?></td>
                                    <td><?= e(formatDate($item['item_date'])) ?></td>
                                    <td><?= renderBadge($item['status']) ?></td>
                                    <td>
                                        <a href="item.php?id=<?= (int) $item['id'] ?>" class="btn btn-soft btn-xs">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- My Submitted Claims -->
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h2><i class="fa-solid fa-hand-holding-heart"></i> My Submitted Claims</h2>
                    <p>Track administrator decisions on items you have claimed.</p>
                </div>
                <a href="claim.php" class="btn btn-soft btn-sm">Open Claims Page</a>
            </div>

            <?php if (empty($myClaims)): ?>
                <div class="empty-state compact">
                    <i class="fa-regular fa-clipboard"></i>
                    <h3>No claims submitted yet</h3>
                    <p>Browse verified listings and submit an ownership claim if you recognize your item.</p>
                    <a href="browse.php" class="btn btn-outline btn-sm">Browse Items</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Claimed Item</th>
                                <th>Type</th>
                                <th>Proof / Explanation</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myClaims as $claim): ?>
                                <tr>
                                    <td>
                                        <a href="item.php?id=<?= (int) $claim['item_id'] ?>" class="table-item-title">
                                            <?= e($claim['item_title']) ?>
                                        </a>
                                        <span class="table-subtext"><?= e($claim['item_location']) ?></span>
                                    </td>
                                    <td><?= renderBadge($claim['item_type']) ?></td>
                                    <td class="claim-message-cell"><?= e(truncateText($claim['message'], 90)) ?></td>
                                    <td><?= e(formatDate($claim['created_at'])) ?></td>
                                    <td><?= renderBadge($claim['status']) ?></td>
                                    <td>
                                        <a href="item.php?id=<?= (int) $claim['item_id'] ?>" class="btn btn-soft btn-xs">
                                            View Item
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
