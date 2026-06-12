<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    $hideSiteFooter = true;
    $mainContainerClass = 'container-plain';
    require_once __DIR__ . '/includes/header.php';
    ?>

    <section class="public-cta">
        <div class="public-cta-panel">
            <aside class="public-visual" aria-label="KasiKonnect marketplace preview">
                <div class="public-visual-top">
                    <span class="eyebrow">Campus network</span>
                    <span class="visual-status"><?= uiIcon('shield') ?> Member access</span>
                </div>
                <div class="public-visual-copy">
                    <h2>Buy, swap, and book with students nearby.</h2>
                    <p>Listings, barter proposals, service bookings, offers, and admin controls stay inside one focused campus marketplace.</p>
                </div>
                <div class="public-preview-grid" aria-hidden="true">
                    <span><strong>Marketplace</strong><em>Browse trusted listings</em></span>
                    <span><strong>Bartering</strong><em>Trade items without cash</em></span>
                    <span><strong>Services</strong><em>Book student skills</em></span>
                </div>
            </aside>

            <div class="public-copy">
                <span class="eyebrow">Student-only C2C marketplace</span>
                <h1>KasiKonnect</h1>
                <p>Start with an account, then move straight into buying, selling, swapping, booking services, or moderating the marketplace.</p>
                <div class="public-flow">
                    <a href="<?= BASE_URL ?>/register.php">
                        <?= uiIcon('user-plus') ?>
                        <strong>Create account</strong>
                        <span>Register and open the student marketplace.</span>
                    </a>
                    <a href="<?= BASE_URL ?>/login.php">
                        <?= uiIcon('log-in') ?>
                        <strong>Sign in</strong>
                        <span>Return to listings, offers, bookings, and admin tools.</span>
                    </a>
                </div>
                <div class="public-cta-actions">
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary"><?= uiIcon('user-plus') ?><span>Create your account</span></a>
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline"><?= uiIcon('log-in') ?><span>Sign in</span></a>
                </div>
            </div>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$db = getDB();

$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$typeCounts = ['SALE' => 0, 'SWAP' => 0, 'TIME_SERVICE' => 0];
foreach ($db->query("SELECT listing_type, COUNT(*) AS total FROM listings WHERE status = 'active' GROUP BY listing_type")->fetchAll() as $row) {
    $typeCounts[$row['listing_type']] = (int)$row['total'];
}
$activeTotal = array_sum($typeCounts);

$stmt = $db->prepare(
    'SELECT l.*, u.username, u.location_area AS user_location,
            (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     WHERE l.status = ?
     ORDER BY l.created_at DESC
     LIMIT 12'
);
$stmt->execute(['active']);
$latest = $stmt->fetchAll();

$stmt = $db->prepare(
    'SELECT l.*, u.username,
            (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     WHERE l.status = ? AND l.listing_type = ?
     ORDER BY l.created_at DESC
     LIMIT 4'
);
$stmt->execute(['active', 'TIME_SERVICE']);
$timeServices = $stmt->fetchAll();
$categoryPreview = array_slice($categories, 0, 8);

require_once __DIR__ . '/includes/header.php';
?>

<section class="market-shell">
    <div class="market-hero-panel">
        <span class="eyebrow">Campus marketplace</span>
        <h1>Buy, swap, and book in one clean feed.</h1>
        <form action="<?= BASE_URL ?>/browse.php" method="GET" class="market-search">
            <span class="search-prefix"><?= uiIcon('search') ?></span>
            <input type="text" name="q" placeholder="Search campus deals, swaps, services" aria-label="Search marketplace">
            <button type="submit" class="btn btn-primary"><?= uiIcon('search') ?><span>Search</span></button>
        </form>
        <div class="market-stat-row">
            <a href="<?= BASE_URL ?>/browse.php"><span class="stat-icon"><?= uiIcon('package') ?></span><strong><?= $activeTotal ?></strong><span>Active</span></a>
            <a href="<?= BASE_URL ?>/browse.php?type=SALE"><span class="stat-icon"><?= uiIcon('tag') ?></span><strong><?= $typeCounts['SALE'] ?></strong><span>For sale</span></a>
            <a href="<?= BASE_URL ?>/bartering.php"><span class="stat-icon"><?= uiIcon('repeat-2') ?></span><strong><?= $typeCounts['SWAP'] ?></strong><span>Swaps</span></a>
            <a href="<?= BASE_URL ?>/browse.php?type=TIME_SERVICE"><span class="stat-icon"><?= uiIcon('calendar') ?></span><strong><?= $typeCounts['TIME_SERVICE'] ?></strong><span>Services</span></a>
        </div>
    </div>

    <aside class="market-action-panel">
        <div>
            <span class="eyebrow">Quick actions</span>
            <h2>Start from the mode you need.</h2>
        </div>
        <a href="<?= BASE_URL ?>/create-listing.php" class="market-action-card">
            <?= uiIcon('plus', 'icon action-icon') ?>
            <strong>Create listing</strong>
            <span>Sell, swap, or publish a service.</span>
        </a>
        <a href="<?= BASE_URL ?>/bartering.php" class="market-action-card is-accent">
            <?= uiIcon('repeat-2', 'icon action-icon') ?>
            <strong>Barter board</strong>
            <span>Trade items without cash.</span>
        </a>
        <a href="<?= BASE_URL ?>/offers.php" class="market-action-card">
            <?= uiIcon('hand-coins', 'icon action-icon') ?>
            <strong>Offers</strong>
            <span>Track proposals and replies.</span>
        </a>
    </aside>
</section>

<div class="market-workspace">
    <aside class="market-sidebar">
        <section class="side-block">
            <h2>Categories</h2>
            <div class="side-chip-list">
                <a href="<?= BASE_URL ?>/browse.php" class="cat-pill active"><?= uiIcon('layout-grid') ?><span>All Categories</span></a>
                <?php foreach ($categoryPreview as $cat): ?>
                    <a href="<?= BASE_URL ?>/browse.php?category=<?= $cat['id'] ?>" class="cat-pill"><?= e($cat['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="side-block">
            <h2>Trade modes</h2>
            <a href="<?= BASE_URL ?>/browse.php?type=SALE" class="side-link"><?= uiIcon('tag') ?><span>For sale</span><strong><?= $typeCounts['SALE'] ?></strong></a>
            <a href="<?= BASE_URL ?>/bartering.php" class="side-link"><?= uiIcon('repeat-2') ?><span>Bartering</span><strong><?= $typeCounts['SWAP'] ?></strong></a>
            <a href="<?= BASE_URL ?>/browse.php?type=TIME_SERVICE" class="side-link"><?= uiIcon('calendar') ?><span>Services</span><strong><?= $typeCounts['TIME_SERVICE'] ?></strong></a>
        </section>
    </aside>

    <section class="market-feed">
        <div class="page-header page-header-compact">
            <div>
                <span class="eyebrow">Fresh picks</span>
                <h2 class="section-title">Best listings</h2>
            </div>
            <a href="<?= BASE_URL ?>/browse.php" class="btn btn-sm btn-outline"><span>View all</span><?= uiIcon('arrow-right') ?></a>
        </div>

<?php if (empty($latest)): ?>
        <p class="text-muted text-center">No listings yet. <a href="<?= BASE_URL ?>/create-listing.php">Be the first to list.</a></p>
<?php else: ?>
        <div class="listing-grid market-grid">
        <?php foreach ($latest as $item): ?>
            <a href="<?= BASE_URL ?>/listing.php?id=<?= $item['id'] ?>" class="card">
                <?php if ($item['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" class="card-img">
                <?php else: ?>
                    <div class="card-img img-placeholder">Image</div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="card-title"><?= e($item['title']) ?></div>
                    <div class="card-meta">
                        <?= listingTypeBadge($item['listing_type']) ?>
                        <span class="meta-chip"><?= e($item['location_area'] ?: $item['user_location'] ?: 'SA') ?></span>
                        <span class="meta-chip"><?= timeAgo($item['created_at']) ?></span>
                    </div>
                    <?php if ($item['listing_type'] === 'SALE'): ?>
                        <div class="card-price"><?= formatPrice($item['price']) ?></div>
                    <?php elseif ($item['listing_type'] === 'TIME_SERVICE'): ?>
                        <div class="card-price"><?= formatPrice($item['service_price']) ?>/session</div>
                    <?php else: ?>
                        <div class="card-price">Swap</div>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
        </div>
<?php endif; ?>

<?php if (!empty($timeServices)): ?>
        <div class="page-header page-header-compact mt-3">
            <div>
                <span class="eyebrow">Bookable</span>
                <h2 class="section-title">Campus services</h2>
            </div>
            <a href="<?= BASE_URL ?>/browse.php?type=TIME_SERVICE" class="btn btn-sm btn-outline"><span>View all</span><?= uiIcon('arrow-right') ?></a>
        </div>
        <div class="listing-grid service-strip">
        <?php foreach ($timeServices as $svc): ?>
            <a href="<?= BASE_URL ?>/listing.php?id=<?= $svc['id'] ?>" class="card">
                <?php if ($svc['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($svc['image']) ?>" alt="<?= e($svc['title']) ?>" class="card-img">
                <?php else: ?>
                    <div class="card-img img-placeholder">Service</div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="card-title"><?= e($svc['title']) ?></div>
                    <div class="card-meta">
                        <span class="meta-chip"><?= $svc['service_duration_minutes'] ?> min</span>
                        <span class="meta-chip">by <?= e($svc['username']) ?></span>
                    </div>
                    <div class="card-price"><?= formatPrice($svc['service_price']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
        </div>
<?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
