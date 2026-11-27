<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$user = currentUser();
$userId = (int) $user['id'];

// Handle claim submission POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Your session token expired. Please try submitting your claim again.');
        redirect('browse.php');
    }

    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $message = trim($_POST['message'] ?? '');

    if (!$itemId || $itemId <= 0) {
        setFlash('error', 'Invalid item selected for claim.');
        redirect('browse.php');
    }

    if (mb_strlen($message) < 10 || mb_strlen($message) > 1500) {
        setFlash('error', 'Please enter a claim explanation between 10 and 1500 characters.');
        redirect('item.php?id=' . $itemId);
    }

    $itemStmt = $pdo->prepare('SELECT id, user_id, title, status FROM items WHERE id = ? LIMIT 1');
    $itemStmt->execute([$itemId]);
    $item = $itemStmt->fetch();

    if (!$item || $item['status'] !== 'approved') {
        setFlash('error', 'Claims can only be submitted for approved items.');
        redirect('browse.php');
    }

    if ((int) $item['user_id'] === $userId) {
        setFlash('error', 'You cannot claim an item that you reported yourself.');
        redirect('item.php?id=' . $itemId);
    }

    // Prevent duplicate claims for the same item by the same user
    $dupStmt = $pdo->prepare('SELECT id FROM claims WHERE item_id = ? AND user_id = ? LIMIT 1');
    $dupStmt->execute([$itemId, $userId]);
    if ($dupStmt->fetch()) {
        setFlash('warning', 'You have already submitted a claim for this item.');
        redirect('item.php?id=' . $itemId);
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO claims (item_id, user_id, message, status) VALUES (?, ?, ?, ?)'
    );
    $insertStmt->execute([$itemId, $userId, $message, 'pending']);

    setFlash('success', 'Your ownership claim for "' . $item['title'] . '" has been submitted and is pending administrator review.');
    redirect('claim.php');
}

$pageTitle = 'My Claims — ReClaim';
$activePage = 'claim.php';

$claimsStmt = $pdo->prepare(
    "SELECT c.*, i.title AS item_title, i.type AS item_type, i.category AS item_category,
            i.location AS item_location, i.image AS item_image, u.name AS reporter_name
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     INNER JOIN users u ON u.id = i.user_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC, c.id DESC"
);
$claimsStmt->execute([$userId]);
$myClaims = $claimsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="page-header-row">
            <div>
                <span class="section-kicker">Ownership Verification</span>
                <h1>My Submitted Claims</h1>
                <p class="page-subtitle">Review your submitted claims and check whether an administrator has approved or rejected them.</p>
            </div>
            <a href="browse.php" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Browse More Items
            </a>
        </div>

        <div class="panel">
            <?php if (empty($myClaims)): ?>
                <div class="empty-state compact">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                    <h3>No Claims Submitted Yet</h3>
                    <p>When you recognize a lost or found item on ReClaim, open its details page to submit an ownership claim.</p>
                    <a href="browse.php" class="btn btn-primary btn-sm">Browse Approved Items</a>
                </div>
            <?php else: ?>
                <div class="claims-list">
                    <?php foreach ($myClaims as $claim): ?>
                        <div class="claim-row-card">
                            <img src="<?= e(getItemImageUrl($claim['item_image'])) ?>" alt="<?= e($claim['item_title']) ?>" class="claim-thumb">
                            <div class="claim-row-body">
                                <div class="claim-row-top">
                                    <div>
                                        <div class="claim-badges-line">
                                            <?= renderBadge($claim['item_type']) ?>
                                            <?= renderBadge($claim['status']) ?>
                                            <span class="category-pill small"><?= e($claim['item_category']) ?></span>
                                        </div>
                                        <h3>
                                            <a href="item.php?id=<?= (int) $claim['item_id'] ?>">
                                                <?= e($claim['item_title']) ?>
                                            </a>
                                        </h3>
                                    </div>
                                    <span class="meta-text">Submitted <?= e(formatDate($claim['created_at'])) ?></span>
                                </div>

                                <p class="claim-proof-box">
                                    <strong>Your Claim Explanation:</strong> <?= e($claim['message']) ?>
                                </p>

                                <div class="claim-row-footer">
                                    <span class="meta-text">
                                        <i class="fa-solid fa-location-dot"></i> <?= e($claim['item_location']) ?>
                                        &nbsp;&bull;&nbsp;
                                        <i class="fa-regular fa-user"></i> Listed by <?= e($claim['reporter_name']) ?>
                                    </span>
                                    <a href="item.php?id=<?= (int) $claim['item_id'] ?>" class="btn btn-soft btn-xs">
                                        View Item Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
