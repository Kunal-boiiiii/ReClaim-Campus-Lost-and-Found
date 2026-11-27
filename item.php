<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user = currentUser();

$item = null;
if ($itemId && $itemId > 0) {
    $stmt = $pdo->prepare(
        'SELECT i.*, u.name AS reporter_name, u.email AS reporter_email
         FROM items i
         INNER JOIN users u ON u.id = i.user_id
         WHERE i.id = ?
         LIMIT 1'
    );
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
}

$canView = false;
if ($item) {
    $isOwner = $user && ((int) $item['user_id'] === (int) $user['id']);
    $canView = ($item['status'] === 'approved') || $isOwner || isAdmin();
}

if (!$item || !$canView) {
    $pageTitle = 'Item Not Available — ReClaim';
    $activePage = 'browse.php';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="page-section">
        <div class="container narrow-container">
            <div class="empty-state">
                <i class="fa-solid fa-circle-exclamation"></i>
                <h3>Item Not Found or Pending Approval</h3>
                <p>This listing may have been removed or is still awaiting administrator verification.</p>
                <a href="browse.php" class="btn btn-primary">Back to Browse Items</a>
            </div>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$isOwner = $user && ((int) $item['user_id'] === (int) $user['id']);
$existingClaim = null;
if ($user && !$isOwner) {
    $claimCheck = $pdo->prepare('SELECT * FROM claims WHERE item_id = ? AND user_id = ? LIMIT 1');
    $claimCheck->execute([(int) $item['id'], (int) $user['id']]);
    $existingClaim = $claimCheck->fetch();
}

$claimCountStmt = $pdo->prepare('SELECT COUNT(*) FROM claims WHERE item_id = ?');
$claimCountStmt->execute([(int) $item['id']]);
$totalClaimsOnItem = (int) $claimCountStmt->fetchColumn();

$pageTitle = e($item['title']) . ' — ReClaim';
$activePage = 'browse.php';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="browse.php"><i class="fa-solid fa-arrow-left"></i> Back to Browse Items</a>
        </div>

        <div class="item-detail-grid">
            <!-- Left Column: Image + Description -->
            <div class="item-detail-main">
                <div class="panel item-media-panel">
                    <div class="item-detail-image-wrap">
                        <img src="<?= e(getItemImageUrl($item['image'])) ?>" alt="<?= e($item['title']) ?>">
                        <div class="item-detail-badges">
                            <?= renderBadge($item['type']) ?>
                            <?php if ($item['status'] !== 'approved' || $isOwner || isAdmin()): ?>
                                <?= renderBadge($item['status']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="item-meta-pills">
                        <span class="category-pill">
                            <i class="<?= e(getCategoryIcon($item['category'])) ?>"></i>
                            <?= e($item['category']) ?>
                        </span>
                        <span class="meta-text">
                            <i class="fa-regular fa-clock"></i>
                            Reported on <?= e(formatDate($item['created_at'])) ?>
                        </span>
                    </div>

                    <h1 class="item-detail-title"><?= e($item['title']) ?></h1>

                    <div class="detail-info-grid">
                        <div class="detail-info-box">
                            <i class="fa-solid fa-location-dot"></i>
                            <div>
                                <small>Campus Location</small>
                                <strong><?= e($item['location']) ?></strong>
                            </div>
                        </div>

                        <div class="detail-info-box">
                            <i class="fa-regular fa-calendar-days"></i>
                            <div>
                                <small>Date <?= $item['type'] === 'lost' ? 'Lost' : 'Found' ?></small>
                                <strong><?= e(formatDate($item['item_date'])) ?></strong>
                            </div>
                        </div>

                        <div class="detail-info-box">
                            <i class="fa-regular fa-user"></i>
                            <div>
                                <small>Reported By</small>
                                <strong><?= e($item['reporter_name']) ?></strong>
                            </div>
                        </div>

                        <div class="detail-info-box">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                            <div>
                                <small>Total Claims</small>
                                <strong><?= $totalClaimsOnItem ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="item-description-block">
                        <h3>Description</h3>
                        <p><?= nl2br(e($item['description'])) ?></p>
                    </div>
                </div>
            </div>

            <!-- Right Column: Claim Box -->
            <aside class="item-detail-sidebar">
                <div class="panel claim-panel">
                    <h2><i class="fa-solid fa-shield-check"></i> Claim This Item</h2>

                    <?php if ($item['status'] !== 'approved'): ?>
                        <div class="alert alert-warning">
                            <div class="alert-content">
                                <i class="fa-solid fa-clock"></i>
                                <span>This listing is currently <strong><?= e(ucfirst($item['status'])) ?></strong>. Claims can only be submitted on administrator-approved items.</span>
                            </div>
                        </div>
                    <?php elseif (!$user): ?>
                        <p class="claim-help-text">
                            Recognize this item? Sign in with your student account to submit an ownership verification claim.
                        </p>
                        <a href="login.php" class="btn btn-primary btn-block">
                            <i class="fa-solid fa-right-to-bracket"></i> Login to Submit Claim
                        </a>
                        <a href="register.php" class="btn btn-outline btn-block" style="margin-top:10px;">
                            Create Student Account
                        </a>
                    <?php elseif ($isOwner): ?>
                        <div class="alert alert-info">
                            <div class="alert-content">
                                <i class="fa-solid fa-user-check"></i>
                                <span>You reported this item. Users cannot submit a claim on their own reported items.</span>
                            </div>
                        </div>
                        <a href="dashboard.php" class="btn btn-outline btn-block">Go to My Dashboard</a>
                    <?php elseif ($existingClaim): ?>
                        <div class="existing-claim-box">
                            <div class="existing-claim-header">
                                <span>Your Claim Status</span>
                                <?= renderBadge($existingClaim['status']) ?>
                            </div>
                            <p class="existing-claim-msg">"<?= e($existingClaim['message']) ?>"</p>
                            <small>Submitted on <?= e(formatDate($existingClaim['created_at'])) ?></small>
                        </div>
                        <a href="claim.php" class="btn btn-soft btn-block" style="margin-top:14px;">
                            View All My Claims
                        </a>
                    <?php else: ?>
                        <p class="claim-help-text">
                            Explain specific identifying details (serial number, contents, unique marks, or when/where you lost it) so an administrator can verify ownership.
                        </p>

                        <form action="claim.php" method="POST" class="form-stack">
                            <?= csrfField() ?>
                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">

                            <div class="form-group">
                                <label for="claim_message">Ownership Explanation <span class="required">*</span></label>
                                <textarea
                                    id="claim_message"
                                    name="message"
                                    rows="5"
                                    placeholder="Provide clear proof explaining why this item belongs to you..."
                                    required
                                    minlength="10"
                                    maxlength="1500"
                                ></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fa-solid fa-paper-plane"></i> Submit Ownership Claim
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="panel safety-panel">
                    <h3><i class="fa-solid fa-circle-info"></i> Safe Recovery Guidelines</h3>
                    <ul>
                        <li>All claims are reviewed by a campus administrator.</li>
                        <li>Be ready to show your College ID card at handover.</li>
                        <li>Meet at the Student Affairs / Security Desk on campus.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
