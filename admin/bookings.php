<?php
$pageTitle = 'View Bookings';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('view_bookings');

$db = getDB();

$statusFilter = $_GET['status'] ?? '';
$where = ['1=1'];
$params = [];

if ($statusFilter !== '') {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}

$whereSQL = implode(' AND ', $where);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$countStmt = $db->prepare("SELECT COUNT(*) FROM bookings b WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, $perPage, $page);

$stmt = $db->prepare(
    "SELECT b.*, l.title AS listing_title, buyer.username AS buyer_name, seller.username AS seller_name
     FROM bookings b
     INNER JOIN listings l ON l.id = b.listing_id
     INNER JOIN users buyer ON buyer.id = b.buyer_id
     INNER JOIN users seller ON seller.id = b.seller_id
     WHERE $whereSQL
     ORDER BY b.booking_date DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <h1>All Bookings</h1>
    <form method="GET" class="d-flex gap-1">
        <select name="status" class="form-control filter-select-sm" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (['PENDING', 'CONFIRMED', 'COMPLETED', 'CANCELLED'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Service</th><th>Client</th><th>Provider</th><th>Date</th><th>Time</th><th>Duration</th><th>Price</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if (empty($bookings)): ?>
            <tr><td colspan="9" class="text-muted">No bookings found.</td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= $b['id'] ?></td>
                <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $b['listing_id'] ?>"><?= e(mb_strimwidth($b['listing_title'], 0, 30, '...')) ?></a></td>
                <td><?= e($b['buyer_name']) ?></td>
                <td><?= e($b['seller_name']) ?></td>
                <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
                <td><?= date('H:i', strtotime($b['start_time'])) ?> to <?= date('H:i', strtotime($b['end_time'])) ?></td>
                <td><?= $b['duration_minutes'] ?> min</td>
                <td><?= formatPrice($b['total_price']) ?></td>
                <td><?= statusBadge($b['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$cp = $_GET;
unset($cp['page']);
echo paginationLinks($pag, 'bookings.php?' . http_build_query($cp));
require_once __DIR__ . '/../includes/admin-footer.php';
?>
