<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Administrator Dashboard — ReClaim';
$activePage = 'admin.php';

// Handle Admin POST Actions (Approve / Reject / Delete items & claims)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Security token expired. Please refresh and try again.');
        redirect('admin.php');
    }

    $action = $_POST['action'] ?? '';
    $targetId = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT);

    if ($targetId && $targetId > 0) {
        if ($action === 'approve_item' || $action === 'reject_item') {
            $newStatus = $action === 'approve_item' ? 'approved' : 'rejected';
            $stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $targetId]);
            setFlash('success', 'Item report #' . $targetId . ' marked as ' . ucfirst($newStatus) . '.');
            redirect('admin.php#reports');
        }

        if ($action === 'delete_item') {
            $findStmt = $pdo->prepare('SELECT image FROM items WHERE id = ? LIMIT 1');
            $findStmt->execute([$targetId]);
            $row = $findStmt->fetch();

            $delStmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
            $delStmt->execute([$targetId]);

            if ($row && !empty($row['image'])) {
                $imgPath = __DIR__ . '/uploads/' . basename($row['image']);
                if (is_file($imgPath)) {
                    @unlink($imgPath);
                }
            }

            setFlash('info', 'Item report #' . $targetId . ' has been deleted.');
            redirect('admin.php#reports');
        }

        if ($action === 'approve_claim' || $action === 'reject_claim') {
            $newStatus = $action === 'approve_claim' ? 'approved' : 'rejected';
            $stmt = $pdo->prepare('UPDATE claims SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $targetId]);
            setFlash('success', 'Claim #' . $targetId . ' marked as ' . ucfirst($newStatus) . '.');
            redirect('admin.php#claims');
        }
    }

    setFlash('error', 'Invalid action requested.');
    redirect('admin.php');
}

// Fetch Admin KPI Metrics
$metrics = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM items) AS total_items,
        (SELECT COUNT(*) FROM items WHERE status = 'pending') AS pending_reports,
        (SELECT COUNT(*) FROM items WHERE status = 'approved') AS approved_reports,
        (SELECT COUNT(*) FROM claims WHERE status = 'pending') AS pending_claims"
)->fetch();

// Item Status Filter
$itemStatusFilter = $_GET['item_status'] ?? 'all';
if (!in_array($itemStatusFilter, ['all', 'pending', 'approved', 'rejected'], true)) {
    $itemStatusFilter = 'all';
}

$itemsSql = "SELECT i.*, u.name AS reporter_name, u.email AS reporter_email
             FROM items i
             INNER JOIN users u ON u.id = i.user_id";
$itemsParams = [];
if ($itemStatusFilter !== 'all') {
    $itemsSql .= ' WHERE i.status = ?';
    $itemsParams[] = $itemStatusFilter;
}
$itemsSql .= " ORDER BY CASE WHEN i.status = 'pending' THEN 0 ELSE 1 END, i.created_at DESC, i.id DESC";

$itemsStmt = $pdo->prepare($itemsSql);
$itemsStmt->execute($itemsParams);
$allItems = $itemsStmt->fetchAll();

// Fetch All Claims
$claimsStmt = $pdo->query(
    "SELECT c.*, i.title AS item_title, i.type AS item_type, i.location AS item_location,
            u.name AS claimant_name, u.email AS claimant_email
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     INNER JOIN users u ON u.id = c.user_id
     ORDER BY CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END, c.created_at DESC, c.id DESC"
);
$allClaims = $claimsStmt->fetchAll();

// Fetch Registered Users with report & claim counts
$usersStmt = $pdo->query(
    "SELECT u.id, u.name, u.email, u.role, u.created_at,
            (SELECT COUNT(*) FROM items i WHERE i.user_id = u.id) AS items_count,
            (SELECT COUNT(*) FROM claims c WHERE c.user_id = u.id) AS claims_count
     FROM users u
     ORDER BY u.created_at DESC, u.id DESC"
);
$allUsers = $usersStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <span class="section-kicker">Administration Console</span>
                <h1>Admin Control Panel</h1>
                <p class="page-subtitle">Moderate item reports, verify student ownership claims, and oversee registered campus accounts.</p>
            </div>
            <div class="dashboard-actions">
                <a href="browse.php" class="btn btn-outline">
                    <i class="fa-solid fa-eye"></i> Public Directory
                </a>
                <a href="report.php" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i> Add Listing
                </a>
            </div>
        </div>

        <!-- 5 Admin KPI Cards -->
        <div class="kpi-grid kpi-grid-5">
            <div class="kpi-card">
                <div class="kpi-icon kpi-blue"><i class="fa-solid fa-users"></i></div>
                <div>
                    <span class="kpi-label">Registered Users</span>
                    <strong class="kpi-value"><?= (int) $metrics['total_users'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-indigo"><i class="fa-solid fa-layer-group"></i></div>
                <div>
                    <span class="kpi-label">Total Reported Items</span>
                    <strong class="kpi-value"><?= (int) $metrics['total_items'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-amber"><i class="fa-solid fa-hourglass-half"></i></div>
                <div>
                    <span class="kpi-label">Pending Reports</span>
                    <strong class="kpi-value"><?= (int) $metrics['pending_reports'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-green"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <span class="kpi-label">Approved Reports</span>
                    <strong class="kpi-value"><?= (int) $metrics['approved_reports'] ?></strong>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon kpi-rose"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div>
                    <span class="kpi-label">Pending Claims</span>
                    <strong class="kpi-value"><?= (int) $metrics['pending_claims'] ?></strong>
                </div>
            </div>
        </div>

        <!-- Admin Tab Navigation -->
        <div class="admin-tabs" role="tablist">
            <button type="button" class="admin-tab active" data-tab-target="reports">
                <i class="fa-solid fa-boxes-stacked"></i> Manage Reports
                <span class="tab-count"><?= count($allItems) ?></span>
            </button>
            <button type="button" class="admin-tab" data-tab-target="claims">
                <i class="fa-solid fa-hand-holding-heart"></i> Manage Claims
                <span class="tab-count"><?= count($allClaims) ?></span>
            </button>
            <button type="button" class="admin-tab" data-tab-target="users">
                <i class="fa-solid fa-users"></i> Registered Users
                <span class="tab-count"><?= count($allUsers) ?></span>
            </button>
        </div>

        <!-- Tab 1: Item Reports Management -->
        <div class="panel admin-tab-panel active" id="tab-reports">
            <div class="panel-header">
                <div>
                    <h2>Item Reports Moderation</h2>
                    <p>Approve legitimate student reports to publish them on Browse Items, or reject spam/invalid entries.</p>
                </div>
                <div class="status-pills">
                    <a href="admin.php?item_status=all#reports" class="pill-btn <?= $itemStatusFilter === 'all' ? 'active' : '' ?>">All</a>
                    <a href="admin.php?item_status=pending#reports" class="pill-btn <?= $itemStatusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
                    <a href="admin.php?item_status=approved#reports" class="pill-btn <?= $itemStatusFilter === 'approved' ? 'active' : '' ?>">Approved</a>
                    <a href="admin.php?item_status=rejected#reports" class="pill-btn <?= $itemStatusFilter === 'rejected' ? 'active' : '' ?>">Rejected</a>
                </div>
            </div>

            <?php if (empty($allItems)): ?>
                <div class="empty-state compact">
                    <i class="fa-solid fa-inbox"></i>
                    <h3>No item reports in this view</h3>
                    <p>Switch filter tabs above to view other reports.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Reporter</th>
                                <th>Location &amp; Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="table-item-cell">
                                            <img src="<?= e(getItemImageUrl($item['image'])) ?>" alt="<?= e($item['title']) ?>" class="table-thumb">
                                            <div>
                                                <a href="item.php?id=<?= (int) $item['id'] ?>" class="table-item-title">
                                                    <?= e($item['title']) ?>
                                                </a>
                                                <span class="table-subtext"><?= e(truncateText($item['description'], 60)) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= renderBadge($item['type']) ?></td>
                                    <td><?= e($item['category']) ?></td>
                                    <td>
                                        <strong><?= e($item['reporter_name']) ?></strong>
                                        <span class="table-subtext"><?= e($item['reporter_email']) ?></span>
                                    </td>
                                    <td>
                                        <span><?= e($item['location']) ?></span>
                                        <span class="table-subtext"><?= e(formatDate($item['item_date'])) ?></span>
                                    </td>
                                    <td><?= renderBadge($item['status']) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($item['status'] !== 'approved'): ?>
                                                <form action="admin.php" method="POST" class="inline-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="approve_item">
                                                    <input type="hidden" name="target_id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="btn btn-success btn-xs" title="Approve Item">
                                                        <i class="fa-solid fa-check"></i> Approve
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($item['status'] !== 'rejected'): ?>
                                                <form action="admin.php" method="POST" class="inline-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="reject_item">
                                                    <input type="hidden" name="target_id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="btn btn-warning btn-xs" title="Reject Item">
                                                        <i class="fa-solid fa-xmark"></i> Reject
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form action="admin.php" method="POST" class="inline-form" onsubmit="return confirm('Delete this item report permanently?');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete_item">
                                                <input type="hidden" name="target_id" value="<?= (int) $item['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-xs" title="Delete Item">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab 2: Claims Management -->
        <div class="panel admin-tab-panel" id="tab-claims">
            <div class="panel-header">
                <div>
                    <h2>Submitted Ownership Claims</h2>
                    <p>Verify student explanations against item descriptions and approve or reject claims.</p>
                </div>
            </div>

            <?php if (empty($allClaims)): ?>
                <div class="empty-state compact">
                    <i class="fa-regular fa-clipboard"></i>
                    <h3>No claims submitted yet</h3>
                    <p>Student claims will appear here for review.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Claimant</th>
                                <th>Ownership Explanation</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Decision</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allClaims as $claim): ?>
                                <tr>
                                    <td>
                                        <a href="item.php?id=<?= (int) $claim['item_id'] ?>" class="table-item-title">
                                            <?= e($claim['item_title']) ?>
                                        </a>
                                        <div style="margin-top:4px;">
                                            <?= renderBadge($claim['item_type']) ?>
                                            <span class="table-subtext" style="display:inline;margin-left:6px;"><?= e($claim['item_location']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= e($claim['claimant_name']) ?></strong>
                                        <span class="table-subtext"><?= e($claim['claimant_email']) ?></span>
                                    </td>
                                    <td class="claim-message-cell"><?= e($claim['message']) ?></td>
                                    <td><?= e(formatDate($claim['created_at'])) ?></td>
                                    <td><?= renderBadge($claim['status']) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($claim['status'] !== 'approved'): ?>
                                                <form action="admin.php" method="POST" class="inline-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="approve_claim">
                                                    <input type="hidden" name="target_id" value="<?= (int) $claim['id'] ?>">
                                                    <button type="submit" class="btn btn-success btn-xs">
                                                        <i class="fa-solid fa-check"></i> Approve
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($claim['status'] !== 'rejected'): ?>
                                                <form action="admin.php" method="POST" class="inline-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="reject_claim">
                                                    <input type="hidden" name="target_id" value="<?= (int) $claim['id'] ?>">
                                                    <button type="submit" class="btn btn-warning btn-xs">
                                                        <i class="fa-solid fa-xmark"></i> Reject
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab 3: Registered Users -->
        <div class="panel admin-tab-panel" id="tab-users">
            <div class="panel-header">
                <div>
                    <h2>Registered Campus Users</h2>
                    <p>Overview of all students and administrators using ReClaim.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>College Email</th>
                            <th>Role</th>
                            <th>Items Reported</th>
                            <th>Claims Submitted</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allUsers as $u): ?>
                            <tr>
                                <td>#<?= (int) $u['id'] ?></td>
                                <td><strong><?= e($u['name']) ?></strong></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= renderBadge($u['role']) ?></td>
                                <td><?= (int) $u['items_count'] ?></td>
                                <td><?= (int) $u['claims_count'] ?></td>
                                <td><?= e(formatDate($u['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
