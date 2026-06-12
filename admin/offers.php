<?php
$pageTitle = 'View Offers';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('view_offers');

$db = getDB();

$statusFilter = $_GET['status'] ?? '';
$where  = ['1=1'];
$params = [];

if ($statusFilter !== '') {
    $where[]  = 'o.status = ?';
    $params[] = $statusFilter;
}

$whereSQL = implode(' AND ', $where);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;

$countStmt = $db->prepare("SELECT COUNT(*) FROM offers o WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag   = paginate($total, $perPage, $page);

$stmt = $db->prepare(
    "SELECT o.*, l.title AS listing_title, buyer.username AS buyer_name, seller.username AS seller_name
     FROM offers o
     INNER JOIN listings l ON l.id = o.listing_id
     INNER JOIN users buyer ON buyer.id = o.buyer_id
     INNER JOIN users seller ON seller.id = o.seller_id
     WHERE $whereSQL
     ORDER BY o.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$offers = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <h1>All Offers</h1>
    <form method="GET" class="d-flex gap-1">
        <select name="status" class="form-control filter-select-md" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (['PENDING','ACCEPTED','REJECTED','CANCELLED'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Listing</th><th>Buyer</th><th>Seller</th><th>Type</th><th>Offer</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
        <?php if (empty($offers)): ?>
            <tr><td colspan="8" class="text-muted">No offers found.</td></tr>
        <?php endif; ?>
        <?php foreach ($offers as $o): ?>
            <tr>
                <td><?= $o['id'] ?></td>
                <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $o['listing_id'] ?>"><?= e(mb_strimwidth($o['listing_title'], 0, 30, '...')) ?></a></td>
                <td><?= e($o['buyer_name']) ?></td>
                <td><?= e($o['seller_name']) ?></td>
                <td><?= $o['offer_type'] === 'PRICE_OFFER' ? 'Price' : 'Swap' ?></td>
                <td><?= $o['offer_amount'] ? formatPrice($o['offer_amount']) : e(mb_strimwidth($o['swap_description'] ?? '-', 0, 30, '...')) ?></td>
                <td><?= statusBadge($o['status']) ?></td>
                <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$cp = $_GET; unset($cp['page']);
echo paginationLinks($pag, 'offers.php?' . http_build_query($cp));
require_once __DIR__ . '/../includes/admin-footer.php';
?>
