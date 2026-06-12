<?php
$pageTitle = 'Disputes';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('view_disputes');

$db = getDB();

$viewId = (int)($_GET['id'] ?? 0);
if ($viewId > 0) {
    $stmt = $db->prepare(
        'SELECT d.*, reporter.username AS reporter_name, reported.username AS reported_name,
                l.title AS listing_title, resolver.username AS resolver_name
         FROM disputes d
         INNER JOIN users reporter ON reporter.id = d.reporter_id
         LEFT JOIN users reported ON reported.id = d.reported_user_id
         LEFT JOIN listings l ON l.id = d.listing_id
         LEFT JOIN users resolver ON resolver.id = d.resolved_by
         WHERE d.id = ?'
    );
    $stmt->execute([$viewId]);
    $dispute = $stmt->fetch();

    if (!$dispute) {
        flashError('Dispute not found.');
        header('Location: ' . BASE_URL . '/admin/disputes.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf() && hasPermission('resolve_disputes')) {
        $newStatus = $_POST['status'] ?? '';
        $adminNotes = trim($_POST['admin_notes'] ?? '');

        if (in_array($newStatus, ['open', 'under_review', 'resolved', 'closed'], true)) {
            $resolvedBy = in_array($newStatus, ['resolved', 'closed'], true) ? currentUserId() : null;
            $db->prepare('UPDATE disputes SET status = ?, admin_notes = ?, resolved_by = ? WHERE id = ?')
               ->execute([$newStatus, $adminNotes ?: null, $resolvedBy, $viewId]);
            flashSuccess('Dispute updated.');
            header('Location: ' . BASE_URL . '/admin/disputes.php?id=' . $viewId);
            exit;
        }
    }

    require_once __DIR__ . '/../includes/admin-header.php';
    ?>

    <div class="page-header">
        <h1>Dispute #<?= $dispute['id'] ?></h1>
        <a href="<?= BASE_URL ?>/admin/disputes.php" class="btn btn-sm btn-outline">All Disputes</a>
    </div>

    <div class="admin-detail-grid">
        <div>
            <div class="summary-card mb-2">
                <h3><?= e($dispute['subject']) ?></h3>
                <div class="text-muted mb-1">
                    Type: <strong><?= ucfirst(e($dispute['dispute_type'])) ?></strong> /
                    Status: <?= statusBadge($dispute['status']) ?> /
                    Filed <?= timeAgo($dispute['created_at']) ?>
                </div>
                <p><?= nl2br(e($dispute['description'])) ?></p>
            </div>

            <?php if ($dispute['admin_notes']): ?>
                <div class="summary-card mb-2">
                    <h4>Admin Notes</h4>
                    <p><?= nl2br(e($dispute['admin_notes'])) ?></p>
                    <?php if ($dispute['resolver_name']): ?>
                        <p class="text-muted">Resolved by: <?= e($dispute['resolver_name']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <div class="summary-card mb-2">
                <h4>Details</h4>
                <p><strong>Reporter:</strong> <a href="<?= BASE_URL ?>/profile.php?id=<?= $dispute['reporter_id'] ?>"><?= e($dispute['reporter_name']) ?></a></p>
                <?php if ($dispute['reported_name']): ?>
                    <p><strong>Reported User:</strong> <a href="<?= BASE_URL ?>/profile.php?id=<?= $dispute['reported_user_id'] ?>"><?= e($dispute['reported_name']) ?></a></p>
                <?php endif; ?>
                <?php if ($dispute['listing_title']): ?>
                    <p><strong>Listing:</strong> <a href="<?= BASE_URL ?>/listing.php?id=<?= $dispute['listing_id'] ?>"><?= e($dispute['listing_title']) ?></a></p>
                <?php endif; ?>
                <?php if ($dispute['booking_id']): ?>
                    <p><strong>Booking ID:</strong> <?= $dispute['booking_id'] ?></p>
                <?php endif; ?>
                <?php if ($dispute['offer_id']): ?>
                    <p><strong>Offer ID:</strong> <?= $dispute['offer_id'] ?></p>
                <?php endif; ?>
            </div>

            <?php if (hasPermission('resolve_disputes')): ?>
                <div class="summary-card">
                    <h4>Update Dispute</h4>
                    <form method="POST">
                        <?= csrfField() ?>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <?php foreach (['open', 'under_review', 'resolved', 'closed'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $dispute['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Admin Notes</label>
                            <textarea name="admin_notes" class="form-control" rows="3"><?= e($dispute['admin_notes'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Update</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    require_once __DIR__ . '/../includes/admin-footer.php';
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$where = ['1=1'];
$params = [];

if ($statusFilter !== '') {
    $where[] = 'd.status = ?';
    $params[] = $statusFilter;
}

$whereSQL = implode(' AND ', $where);
$page = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $db->prepare("SELECT COUNT(*) FROM disputes d WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, 20, $page);

$stmt = $db->prepare(
    "SELECT d.*, u.username AS reporter_name
     FROM disputes d
     INNER JOIN users u ON u.id = d.reporter_id
     WHERE $whereSQL
     ORDER BY d.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$disputes = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <h1>Disputes & Reports</h1>
    <form method="GET" class="d-flex gap-1">
        <select name="status" class="form-control filter-select-sm" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (['open', 'under_review', 'resolved', 'closed'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Subject</th><th>Type</th><th>Reporter</th><th>Status</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($disputes)): ?>
            <tr><td colspan="7" class="text-muted">No disputes.</td></tr>
        <?php endif; ?>
        <?php foreach ($disputes as $d): ?>
            <tr>
                <td><?= $d['id'] ?></td>
                <td><?= e(mb_strimwidth($d['subject'], 0, 50, '...')) ?></td>
                <td><?= ucfirst(e($d['dispute_type'])) ?></td>
                <td><?= e($d['reporter_name']) ?></td>
                <td><?= statusBadge($d['status']) ?></td>
                <td><?= date('d M Y', strtotime($d['created_at'])) ?></td>
                <td><a href="?id=<?= $d['id'] ?>" class="btn btn-sm btn-primary"><span>View</span><?= uiIcon('arrow-right') ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$cp = $_GET;
unset($cp['page']);
echo paginationLinks($pag, 'disputes.php?' . http_build_query($cp));
require_once __DIR__ . '/../includes/admin-footer.php';
?>
