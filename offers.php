<?php
$pageTitle = 'Offers';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db     = getDB();
$userId = currentUserId();

$stmtRec = $db->prepare(
    'SELECT o.*, l.title AS listing_title, u.username AS buyer_name
     FROM offers o
     INNER JOIN listings l ON l.id = o.listing_id
     INNER JOIN users u ON u.id = o.buyer_id
     WHERE o.seller_id = ?
     ORDER BY o.created_at DESC'
);
$stmtRec->execute([$userId]);
$received = $stmtRec->fetchAll();

$stmtSent = $db->prepare(
    'SELECT o.*, l.title AS listing_title, u.username AS seller_name
     FROM offers o
     INNER JOIN listings l ON l.id = o.listing_id
     INNER JOIN users u ON u.id = o.seller_id
     WHERE o.buyer_id = ?
     ORDER BY o.created_at DESC'
);
$stmtSent->execute([$userId]);
$sent = $stmtSent->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="mb-2">Offers</h1>

<h2 class="section-title">Offers Received</h2>
<?php if (empty($received)): ?>
    <p class="text-muted mb-2">No offers received yet.</p>
<?php else: ?>
    <div class="table-wrap mb-3">
        <table class="table">
            <thead>
                <tr><th>Listing</th><th>From</th><th>Type</th><th>Offer</th><th>Status</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($received as $o): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $o['listing_id'] ?>"><?= e($o['listing_title']) ?></a></td>
                    <td><a href="<?= BASE_URL ?>/profile.php?id=<?= $o['buyer_id'] ?>"><?= e($o['buyer_name']) ?></a></td>
                    <td><?= $o['offer_type'] === 'PRICE_OFFER' ? 'Price' : 'Swap' ?></td>
                    <td>
                        <?php if ($o['offer_type'] === 'PRICE_OFFER'): ?>
                            <?= formatPrice($o['offer_amount']) ?>
                        <?php else: ?>
                            <?= e(mb_strimwidth($o['swap_description'] ?? '', 0, 60, '...')) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= statusBadge($o['status']) ?></td>
                    <td><?= timeAgo($o['created_at']) ?></td>
                    <td>
                        <?php if ($o['status'] === 'PENDING'): ?>
                            <?= csrfForm(BASE_URL . '/offer-action.php', ['id' => $o['id'], 'action' => 'accept'], 'Accept', 'btn btn-sm btn-success') ?>
                            <?= csrfForm(BASE_URL . '/offer-action.php', ['id' => $o['id'], 'action' => 'reject'], 'Reject', 'btn btn-sm btn-danger') ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2 class="section-title">Offers Sent</h2>
<?php if (empty($sent)): ?>
    <p class="text-muted">You haven't made any offers yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Listing</th><th>To</th><th>Type</th><th>Offer</th><th>Status</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($sent as $o): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $o['listing_id'] ?>"><?= e($o['listing_title']) ?></a></td>
                    <td><?= e($o['seller_name']) ?></td>
                    <td><?= $o['offer_type'] === 'PRICE_OFFER' ? 'Price' : 'Swap' ?></td>
                    <td>
                        <?php if ($o['offer_type'] === 'PRICE_OFFER'): ?>
                            <?= formatPrice($o['offer_amount']) ?>
                        <?php else: ?>
                            <?= e(mb_strimwidth($o['swap_description'] ?? '', 0, 60, '...')) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= statusBadge($o['status']) ?></td>
                    <td><?= timeAgo($o['created_at']) ?></td>
                    <td>
                        <?php if ($o['status'] === 'PENDING'): ?>
                            <?= csrfForm(BASE_URL . '/offer-action.php', ['id' => $o['id'], 'action' => 'cancel'], 'Cancel', 'btn btn-sm btn-outline', 'Cancel this offer?') ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
