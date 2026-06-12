<?php
$pageTitle = 'Bartering';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$errors = [];
$old = [
    'title' => '',
    'description' => '',
    'category_id' => '',
    'item_condition' => '',
    'swap_wanted_text' => '',
    'location_area' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        flashError('Please log in before posting a barter.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        foreach ($old as $key => &$value) {
            $value = trim($_POST[$key] ?? '');
        }
        unset($value);

        if ($old['title'] === '') $errors[] = 'Give your barter a clear title.';
        if ($old['description'] === '') $errors[] = 'Describe what you are offering.';
        if ($old['swap_wanted_text'] === '') $errors[] = 'Describe what you want in exchange.';
        if ($old['item_condition'] !== '' && !in_array($old['item_condition'], ['new', 'used', 'good', 'fair'], true)) {
            $errors[] = 'Choose a valid condition.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO listings
                    (user_id, category_id, title, description, listing_type, item_condition, swap_wanted_text, location_area)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                currentUserId(),
                $old['category_id'] ?: null,
                $old['title'],
                $old['description'],
                'SWAP',
                $old['item_condition'] ?: null,
                $old['swap_wanted_text'],
                $old['location_area'] ?: null,
            ]);
            $listingId = (int)$db->lastInsertId();

            if (!empty($_FILES['images']['name'][0])) {
                $files = $_FILES['images'];
                $count = min(count($files['name']), MAX_IMAGES_PER_LISTING);
                for ($i = 0; $i < $count; $i++) {
                    $file = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    $result = uploadListingImage($file);
                    if ($result['success']) {
                        $stmtImg = $db->prepare(
                            'INSERT INTO listing_images (listing_id, file_path, is_primary, sort_order) VALUES (?, ?, ?, ?)'
                        );
                        $stmtImg->execute([$listingId, $result['path'], ($i === 0 ? 1 : 0), $i]);
                    }
                }
            }

            flashSuccess('Barter posted. Other students can now propose swaps.');
            header('Location: ' . BASE_URL . '/bartering.php');
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$location = trim($_GET['location'] ?? '');

$where = ['l.status = ?', 'l.listing_type = ?'];
$params = ['active', 'SWAP'];

if ($q !== '') {
    $where[] = '(l.title LIKE ? OR l.description LIKE ? OR l.swap_wanted_text LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($category > 0) {
    $where[] = 'l.category_id = ?';
    $params[] = $category;
}
if ($location !== '') {
    $where[] = 'l.location_area LIKE ?';
    $params[] = "%$location%";
}

$whereSql = implode(' AND ', $where);
$stmt = $db->prepare(
    "SELECT l.*, u.username, u.full_name AS seller_name, c.name AS category_name,
            (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image,
            (SELECT COUNT(*) FROM offers o WHERE o.listing_id = l.id AND o.offer_type = 'SWAP_OFFER') AS swap_offer_count
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     LEFT JOIN categories c ON c.id = l.category_id
     WHERE $whereSql
     ORDER BY l.created_at DESC
     LIMIT 24"
);
$stmt->execute($params);
$swaps = $stmt->fetchAll();

$totalSwaps = (int)$db->query("SELECT COUNT(*) FROM listings WHERE status = 'active' AND listing_type = 'SWAP'")->fetchColumn();
$mySwaps = 0;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM listings WHERE status = 'active' AND listing_type = 'SWAP' AND user_id = ?");
    $stmt->execute([currentUserId()]);
    $mySwaps = (int)$stmt->fetchColumn();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="barter-shell">
    <div class="barter-hero">
        <div>
            <span class="eyebrow">Bartering board</span>
            <h1>Swap useful things without cash.</h1>
            <p>Textbooks, calculators, gear, small appliances, and campus essentials from nearby students.</p>
            <form method="GET" action="bartering.php" class="barter-search">
                <span class="search-prefix"><?= uiIcon('search') ?></span>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search swaps, wants, categories or areas">
                <button class="btn btn-primary" type="submit"><?= uiIcon('search') ?><span>Search swaps</span></button>
            </form>
        </div>
        <div class="barter-stats">
            <div><span><?= uiIcon('repeat-2') ?>Open swaps</span><strong><?= $totalSwaps ?></strong></div>
            <div><span><?= uiIcon('user') ?>Your swaps</span><strong><?= $mySwaps ?></strong></div>
            <div><span><?= uiIcon('hand-coins') ?>Mode</span><strong>Swap</strong></div>
        </div>
    </div>

    <div class="barter-layout">
        <aside class="barter-panel">
            <div class="panel-headline">
                <span class="eyebrow">Post barter</span>
                <h2><?= isLoggedIn() ? 'Create a swap' : 'Login to swap' ?></h2>
                <p><?= isLoggedIn() ? 'A focused item-for-item exchange post for nearby students.' : 'Open swap requests from students nearby.' ?></p>
            </div>

            <?php if (!empty($errors)): ?>
                <ul class="form-error-list">
                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (isLoggedIn()): ?>
                <form method="POST" enctype="multipart/form-data" data-validate class="barter-form">
                    <?= csrfField() ?>
                    <label>Title
                        <input class="form-control" name="title" required maxlength="200" value="<?= e($old['title']) ?>" placeholder="Textbook bundle for graphing calculator">
                    </label>
                    <label>What you are offering
                        <textarea class="form-control" name="description" required rows="3" placeholder="Describe the item, condition and what is included."><?= e($old['description']) ?></textarea>
                    </label>
                    <label>What you want
                        <textarea class="form-control" name="swap_wanted_text" required rows="3" placeholder="Example: Looking for a calculator, lab coat, headphones or mini fridge."><?= e($old['swap_wanted_text']) ?></textarea>
                    </label>
                    <div class="field-grid">
                        <label>Category
                            <select class="form-control" name="category_id">
                                <option value="">Any category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $old['category_id']==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Condition
                            <select class="form-control" name="item_condition">
                                <option value="">Choose</option>
                                <?php foreach (['new','used','good','fair'] as $condition): ?>
                                    <option value="<?= $condition ?>" <?= $old['item_condition']===$condition?'selected':'' ?>><?= ucfirst($condition) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label>Area
                        <input class="form-control" name="location_area" value="<?= e($old['location_area']) ?>" placeholder="Campus or suburb">
                    </label>
                    <label>Photos
                        <input class="form-control" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                    </label>
                    <button class="btn btn-primary btn-block" type="submit"><?= uiIcon('plus') ?><span>Post barter</span></button>
                </form>
            <?php else: ?>
                <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/login.php"><?= uiIcon('log-in') ?><span>Login to post a barter</span></a>
                <a class="btn btn-outline btn-block mt-1" href="<?= BASE_URL ?>/register.php"><?= uiIcon('user-plus') ?><span>Create account</span></a>
            <?php endif; ?>
        </aside>

        <section class="barter-board">
            <form method="GET" action="bartering.php" class="barter-filter-row">
                <select name="category" class="form-control">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="location" class="form-control" value="<?= e($location) ?>" placeholder="Area">
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                <button class="btn btn-primary" type="submit"><?= uiIcon('sliders-horizontal') ?><span>Filter</span></button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/bartering.php"><?= uiIcon('refresh-cw') ?><span>Reset</span></a>
            </form>

            <?php if (empty($swaps)): ?>
                <div class="empty-state">
                    <h2>No barter posts yet</h2>
                    <p>New swap posts will appear here as students add them.</p>
                </div>
            <?php else: ?>
                <div class="barter-grid">
                    <?php foreach ($swaps as $swap): ?>
                        <?php $isOwner = isLoggedIn() && currentUserId() === (int)$swap['user_id']; ?>
                        <article class="barter-card">
                            <a href="<?= BASE_URL ?>/listing.php?id=<?= $swap['id'] ?>" class="barter-image">
                                <?php if ($swap['image']): ?>
                                    <img src="<?= BASE_URL ?>/<?= e($swap['image']) ?>" alt="<?= e($swap['title']) ?>">
                                <?php else: ?>
                                    <span><?= e($swap['category_name'] ?: 'Swap') ?></span>
                                <?php endif; ?>
                                <em><?= uiIcon('repeat-2') ?>Swap</em>
                            </a>
                            <div class="barter-card-body">
                                <div class="barter-card-top">
                                    <span><?= e($swap['category_name'] ?: 'Campus trade') ?></span>
                                    <span><?= uiIcon('hand-coins') ?><?= (int)$swap['swap_offer_count'] ?> offer<?= (int)$swap['swap_offer_count'] === 1 ? '' : 's' ?></span>
                                </div>
                                <h3><a href="<?= BASE_URL ?>/listing.php?id=<?= $swap['id'] ?>"><?= e($swap['title']) ?></a></h3>
                                <p><?= e($swap['description']) ?></p>
                                <div class="swap-wants">
                                    <strong>Wants</strong>
                                    <span><?= e($swap['swap_wanted_text']) ?></span>
                                </div>
                                <div class="barter-meta">
                                    <span><?= uiIcon('map-pin') ?><?= e($swap['location_area'] ?: 'South Africa') ?></span>
                                    <span><?= uiIcon('user') ?><?= e($swap['seller_name'] ?: $swap['username']) ?></span>
                                    <span><?= uiIcon('clock') ?><?= timeAgo($swap['created_at']) ?></span>
                                </div>
                                <div class="barter-actions">
                                    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/listing.php?id=<?= $swap['id'] ?>"><span>View</span><?= uiIcon('arrow-right') ?></a>
                                    <?php if (isLoggedIn() && !$isOwner): ?>
                                        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/make-offer.php?listing_id=<?= $swap['id'] ?>&type=SWAP_OFFER"><?= uiIcon('repeat-2') ?><span>Propose swap</span></a>
                                    <?php elseif (!isLoggedIn()): ?>
                                        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/login.php"><?= uiIcon('log-in') ?><span>Login to propose</span></a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/edit-listing.php?id=<?= $swap['id'] ?>"><?= uiIcon('settings') ?><span>Edit</span></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
