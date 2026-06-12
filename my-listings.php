<?php
$pageTitle = 'My Listings';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$stmt = $db->prepare(
    'SELECT l.*,
            (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
     FROM listings l
     WHERE l.user_id = ? AND l.status != ?
     ORDER BY l.created_at DESC'
);
$stmt->execute([currentUserId(), 'removed']);
$listings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>My Listings</h1>
    <a href="<?= BASE_URL ?>/create-listing.php" class="btn btn-primary">Create Listing</a>
</div>

<?php if (empty($listings)): ?>
    <p class="text-muted text-center">You haven't created any listings yet.</p>
<?php else: ?>
    <div class="listing-grid">
        <?php foreach ($listings as $item): ?>
            <div class="card">
                <a href="<?= BASE_URL ?>/listing.php?id=<?= $item['id'] ?>">
                    <?php if ($item['image']): ?>
                        <img src="<?= BASE_URL ?>/<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" class="card-img">
                    <?php else: ?>
                        <div class="card-img img-placeholder">Image</div>
                    <?php endif; ?>
                </a>
                <div class="card-body">
                    <div class="card-title"><?= e($item['title']) ?></div>
                    <div class="card-meta">
                        <?= listingTypeBadge($item['listing_type']) ?>
                        <?= statusBadge($item['status']) ?>
                        <span class="meta-chip"><?= timeAgo($item['created_at']) ?></span>
                    </div>
                    <?php if ($item['listing_type'] === 'SALE'): ?>
                        <div class="card-price"><?= formatPrice($item['price']) ?></div>
                    <?php elseif ($item['listing_type'] === 'TIME_SERVICE'): ?>
                        <div class="card-price"><?= formatPrice($item['service_price']) ?></div>
                    <?php else: ?>
                        <div class="card-price">Swap</div>
                    <?php endif; ?>
                    <div class="d-flex gap-1 mt-1 flex-wrap">
                        <a href="<?= BASE_URL ?>/edit-listing.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <?php if ($item['listing_type'] === 'TIME_SERVICE'): ?>
                            <a href="<?= BASE_URL ?>/manage-availability.php?listing_id=<?= $item['id'] ?>" class="btn btn-sm btn-accent">Slots</a>
                        <?php endif; ?>
                        <?= csrfForm(BASE_URL . '/delete-listing.php', ['id' => $item['id']], 'Delete', 'btn btn-sm btn-danger', 'Delete this listing?') ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
