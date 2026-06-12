<?php
$pageTitle = 'Manage Listings';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('manage_listings');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/admin/listings.php');
        exit;
    }

    $lid = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($action === 'remove') {
        $db->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute(['removed', $lid]);
        flashSuccess('Listing removed.');
    } elseif ($action === 'activate') {
        $db->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute(['active', $lid]);
        flashSuccess('Listing activated.');
    }
    header('Location: ' . BASE_URL . '/admin/listings.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($statusFilter !== '') {
    $where[] = 'l.status = ?';
    $params[] = $statusFilter;
}
if ($typeFilter !== '') {
    $where[] = 'l.listing_type = ?';
    $params[] = $typeFilter;
}

$whereSQL = implode(' AND ', $where);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$countStmt = $db->prepare("SELECT COUNT(*) FROM listings l WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, $perPage, $page);

$stmt = $db->prepare(
    "SELECT l.*, u.username
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     WHERE $whereSQL
     ORDER BY l.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$listings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <h1>Manage Listings</h1>
</div>

<form method="GET" class="filter-bar">
    <div class="form-group form-group-wide">
        <label>Search</label>
        <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search...">
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="">All</option>
            <?php foreach (['active', 'sold', 'swapped', 'closed', 'removed'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Type</label>
        <select name="type" class="form-control">
            <option value="">All</option>
            <option value="SALE" <?= $typeFilter === 'SALE' ? 'selected' : '' ?>>Sale</option>
            <option value="SWAP" <?= $typeFilter === 'SWAP' ? 'selected' : '' ?>>Swap</option>
            <option value="TIME_SERVICE" <?= $typeFilter === 'TIME_SERVICE' ? 'selected' : '' ?>>TimeBox</option>
        </select>
    </div>
    <button type="submit" class="btn btn-sm btn-primary"><?= uiIcon('sliders-horizontal') ?><span>Filter</span></button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Title</th><th>Seller</th><th>Type</th><th>Price</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($listings as $l): ?>
            <tr>
                <td><?= $l['id'] ?></td>
                <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $l['id'] ?>"><?= e(mb_strimwidth($l['title'], 0, 40, '...')) ?></a></td>
                <td><a href="<?= BASE_URL ?>/profile.php?id=<?= $l['user_id'] ?>"><?= e($l['username']) ?></a></td>
                <td><?= listingTypeBadge($l['listing_type']) ?></td>
                <td><?= $l['price'] ? formatPrice($l['price']) : ($l['service_price'] ? formatPrice($l['service_price']) : 'N/A') ?></td>
                <td><?= statusBadge($l['status']) ?></td>
                <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
                <td>
                    <?php if ($l['status'] === 'active'): ?>
                        <?= csrfForm(BASE_URL . '/admin/listings.php', ['action' => 'remove', 'id' => $l['id']], 'Remove', 'btn btn-sm btn-danger', 'Remove this listing?') ?>
                    <?php elseif ($l['status'] === 'removed'): ?>
                        <?= csrfForm(BASE_URL . '/admin/listings.php', ['action' => 'activate', 'id' => $l['id']], 'Restore', 'btn btn-sm btn-success') ?>
                    <?php else: ?>N/A<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$cp = $_GET;
unset($cp['page']);
echo paginationLinks($pag, 'listings.php?' . http_build_query($cp));
require_once __DIR__ . '/../includes/admin-footer.php';
?>
