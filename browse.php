<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Browse Lost & Found Items — ReClaim';
$activePage = 'browse.php';

$search = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all';
if (!in_array($type, ['all', 'lost', 'found'], true)) {
    $type = 'all';
}
$category = $_GET['category'] ?? 'all';
if ($category !== 'all' && !in_array($category, getCategories(), true)) {
    $category = 'all';
}
$sort = $_GET['sort'] ?? 'newest';
if (!in_array($sort, ['newest', 'oldest'], true)) {
    $sort = 'newest';
}

$conditions = ["i.status = 'approved'"];
$params = [];

if ($search !== '') {
    $conditions[] = '(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($type !== 'all') {
    $conditions[] = 'i.type = ?';
    $params[] = $type;
}

if ($category !== 'all') {
    $conditions[] = 'i.category = ?';
    $params[] = $category;
}

$orderBy = $sort === 'oldest' ? 'i.item_date ASC, i.id ASC' : 'i.created_at DESC, i.id DESC';

$sql = 'SELECT i.*, u.name AS reporter_name
        FROM items i
        INNER JOIN users u ON u.id = i.user_id
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY ' . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="page-header-row">
            <div>
                <span class="section-kicker">Verified Campus Directory</span>
                <h1>Browse Lost &amp; Found Items</h1>
                <p class="page-subtitle">All listings below have been verified and approved by campus administrators.</p>
            </div>
            <a href="report.php" class="btn btn-primary">
                <i class="fa-solid fa-circle-plus"></i> Report an Item
            </a>
        </div>

        <!-- Search & Filters -->
        <form action="browse.php" method="GET" class="filter-bar">
            <div class="filter-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="Search item name, description, or campus location..."
                    aria-label="Search items"
                >
            </div>

            <div class="filter-selects">
                <select name="type" aria-label="Filter by Lost or Found">
                    <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All Types (Lost &amp; Found)</option>
                    <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost Only</option>
                    <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found Only</option>
                </select>

                <select name="category" aria-label="Filter by Category">
                    <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>All Categories</option>
                    <?php foreach (getCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= e($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="sort" aria-label="Sort items">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                </select>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter"></i> Apply
                </button>
                <?php if ($search !== '' || $type !== 'all' || $category !== 'all' || $sort !== 'newest'): ?>
                    <a href="browse.php" class="btn btn-ghost">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="results-bar">
            <span>Showing <strong><?= count($items) ?></strong> <?= count($items) === 1 ? 'item' : 'items' ?></span>
            <?php if ($category !== 'all' || $type !== 'all' || $search !== ''): ?>
                <div class="active-filters">
                    <?php if ($type !== 'all'): ?>
                        <span class="filter-chip">Type: <?= e(ucfirst($type)) ?></span>
                    <?php endif; ?>
                    <?php if ($category !== 'all'): ?>
                        <span class="filter-chip">Category: <?= e($category) ?></span>
                    <?php endif; ?>
                    <?php if ($search !== ''): ?>
                        <span class="filter-chip">Search: "<?= e($search) ?>"</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($items)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>No Matching Items Found</h3>
                <p>Try adjusting your search keywords or clearing active filters.</p>
                <a href="browse.php" class="btn btn-outline">Show All Approved Items</a>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                    <?php include __DIR__ . '/includes/item_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
