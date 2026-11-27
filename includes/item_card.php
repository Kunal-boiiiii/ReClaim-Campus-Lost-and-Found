<?php
/**
 * Reusable Item Card Partial
 * Expects $item array from items JOIN users.
 */
?>
<article class="item-card">
    <a href="item.php?id=<?= (int) $item['id'] ?>" class="item-card-media">
        <img src="<?= e(getItemImageUrl($item['image'] ?? null)) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
        <div class="item-card-badges">
            <?= renderBadge($item['type']) ?>
        </div>
    </a>
    <div class="item-card-body">
        <div class="item-card-meta-top">
            <span class="category-pill">
                <i class="<?= e(getCategoryIcon($item['category'])) ?>"></i>
                <?= e($item['category']) ?>
            </span>
            <span class="item-date-text">
                <i class="fa-regular fa-calendar"></i>
                <?= e(formatDate($item['item_date'])) ?>
            </span>
        </div>

        <h3 class="item-card-title">
            <a href="item.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a>
        </h3>

        <p class="item-card-desc"><?= e(truncateText($item['description'], 95)) ?></p>

        <div class="item-card-footer">
            <span class="item-location" title="<?= e($item['location']) ?>">
                <i class="fa-solid fa-location-dot"></i>
                <?= e(truncateText($item['location'], 30)) ?>
            </span>
            <a href="item.php?id=<?= (int) $item['id'] ?>" class="btn btn-soft btn-xs">
                View Details <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</article>
