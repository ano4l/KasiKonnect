<?php
$pageTitle = 'Browse Listings';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();

$q         = trim($_GET['q'] ?? '');
$type      = $_GET['type'] ?? '';
$category  = (int)($_GET['category'] ?? 0);
$condition = $_GET['condition'] ?? '';
$location  = trim($_GET['location'] ?? '');
$priceMin  = $_GET['price_min'] ?? '';
$priceMax  = $_GET['price_max'] ?? '';
$sort      = $_GET['sort'] ?? 'newest';
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 12;

$where  = ['l.status = ?'];
$params = ['active'];

if ($q !== '') {
    $where[]  = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($type !== '' && in_array($type, ['SALE','SWAP','TIME_SERVICE'], true)) {
    $where[]  = 'l.listing_type = ?';
    $params[] = $type;
}
if ($category > 0) {
    $where[]  = 'l.category_id = ?';
    $params[] = $category;
}
if ($condition !== '' && in_array($condition, ['new','used','good','fair'], true)) {
    $where[]  = 'l.item_condition = ?';
    $params[] = $condition;
}
if ($location !== '') {
    $where[]  = 'l.location_area LIKE ?';
    $params[] = "%$location%";
}
if (is_numeric($priceMin) && $priceMin >= 0) {
    $where[]  = '(l.price >= ? OR l.service_price >= ?)';
    $params[] = $priceMin;
    $params[] = $priceMin;
}
if (is_numeric($priceMax) && $priceMax > 0) {
    $where[]  = '(l.price <= ? OR l.service_price <= ?)';
    $params[] = $priceMax;
    $params[] = $priceMax;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM listings l WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag   = paginate($total, $perPage, $page);

$orderSQL = match($sort) {
    'price_asc'  => 'COALESCE(l.price, l.service_price) ASC',
    'price_desc' => 'COALESCE(l.price, l.service_price) DESC',
    'oldest'     => 'l.created_at ASC',
    default      => 'l.created_at DESC',
};

$sql = "SELECT l.*, u.username,
               (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
        FROM listings l
        INNER JOIN users u ON u.id = l.user_id
        WHERE $whereSQL
        ORDER BY $orderSQL
        LIMIT {$pag['per_page']} OFFSET {$pag['offset']}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$currentParams = $_GET;
unset($currentParams['page']);
$baseUrl = 'browse.php?' . http_build_query($currentParams);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow"><?= uiIcon('list-filter') ?><span>Marketplace feed</span></span>
        <h1><?= $q ? 'Results for "' . e($q) . '"' : 'Best listings' ?></h1>
    </div>
    <span class="meta-chip"><?= uiIcon('package') ?><?= $total ?> result<?= $total !== 1 ? 's' : '' ?></span>
</div>

<form id="filter-form" method="GET" action="browse.php" class="filter-bar">
    <div class="form-group filter-search-field">
        <label for="q">Search</label>
        <input type="text" id="q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Keywords">
    </div>
    <div class="form-group">
        <label for="type">Type</label>
        <select id="type" name="type" class="form-control">
            <option value="">All</option>
            <option value="SALE" <?= $type==='SALE'?'selected':'' ?>>Sale</option>
            <option value="SWAP" <?= $type==='SWAP'?'selected':'' ?>>Swap</option>
            <option value="TIME_SERVICE" <?= $type==='TIME_SERVICE'?'selected':'' ?>>Service</option>
        </select>
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category" class="form-control">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category==(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="location">Area</label>
        <input type="text" id="location" name="location" class="form-control" value="<?= e($location) ?>" placeholder="Location">
    </div>
    <div class="form-group">
        <label for="sort">Sort</label>
        <select id="sort" name="sort" class="form-control">
            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
            <option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest</option>
            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Price up</option>
            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price down</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm"><?= uiIcon('search') ?><span>Search</span></button>
</form>

<?php if (empty($listings)): ?>
    <p class="text-muted text-center mt-3">No listings found. Try adjusting your filters.</p>
<?php else: ?>
    <div class="listing-grid">
        <?php foreach ($listings as $item): ?>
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
                        <span class="meta-chip"><?= uiIcon('map-pin') ?><?= e($item['location_area'] ?: 'SA') ?></span>
                        <span class="meta-chip"><?= uiIcon('clock') ?><?= timeAgo($item['created_at']) ?></span>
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
    <?= paginationLinks($pag, $baseUrl) ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
