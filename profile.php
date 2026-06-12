<?php
$pageTitle = 'Profile';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();

$viewUserId = isset($_GET['id']) ? (int)$_GET['id'] : currentUserId();
if (!$viewUserId) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$viewUserId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    flashError('User not found.');
    header('Location: ' . BASE_URL . '/');
    exit;
}

$isOwnProfile = (isLoggedIn() && currentUserId() === (int)$profileUser['id']);

$stmt = $db->prepare(
    'SELECT l.*, (SELECT file_path FROM listing_images WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
     FROM listings l WHERE l.user_id = ? AND l.status = ? ORDER BY l.created_at DESC LIMIT 12'
);
$stmt->execute([$viewUserId, 'active']);
$listings = $stmt->fetchAll();

$roles = getUserRoles($viewUserId);

$pageTitle = $profileUser['username'] . "'s Profile";
require_once __DIR__ . '/includes/header.php';
?>

<section class="profile-hero">
    <div class="profile-avatar"><?= strtoupper(substr($profileUser['username'], 0, 1)) ?></div>
    <div>
        <div class="eyebrow"><?= uiIcon('circle-user-round') ?><span>Community profile</span></div>
        <h1><?= e($profileUser['full_name'] ?: $profileUser['username']) ?></h1>
        <div class="listing-meta">
            <span><?= uiIcon('user') ?>@<?= e($profileUser['username']) ?></span>
            <span><?= uiIcon('calendar') ?>Joined <?= date('M Y', strtotime($profileUser['created_at'])) ?></span>
            <?php if ($profileUser['location_area']): ?>
                <span><?= uiIcon('map-pin') ?><?= e($profileUser['location_area']) ?></span>
            <?php endif; ?>
            <?php if ($profileUser['phone'] && $isOwnProfile): ?>
                <span><?= e($profileUser['phone']) ?> <?= $profileUser['phone_verified'] ? 'verified' : 'unverified' ?></span>
            <?php endif; ?>
            <?php if ($isOwnProfile): ?>
                <span><?= e($profileUser['email']) ?> <?= $profileUser['email_verified'] ? 'verified' : 'unverified' ?></span>
            <?php endif; ?>
            <?php foreach ($roles as $role): ?>
                <span><?= e(ucwords(strtolower(str_replace('_', ' ', $role)))) ?></span>
            <?php endforeach; ?>
        </div>
        <?php if ($profileUser['bio']): ?>
            <p class="lead"><?= nl2br(e($profileUser['bio'])) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($isOwnProfile): ?>
        <a href="<?= BASE_URL ?>/edit-profile.php" class="btn btn-outline btn-sm"><?= uiIcon('settings') ?><span>Edit Profile</span></a>
    <?php endif; ?>
</section>

<h2 class="section-title"><?= $isOwnProfile ? 'My' : e($profileUser['username']) . "'s" ?> Listings</h2>

<?php if (empty($listings)): ?>
    <div class="empty-state">
        <h2>No active listings yet</h2>
        <p>Listings from this profile will appear here.</p>
    </div>
<?php else: ?>
    <div class="listing-grid">
        <?php foreach ($listings as $item): ?>
            <a href="<?= BASE_URL ?>/listing.php?id=<?= $item['id'] ?>" class="card">
                <?php if ($item['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($item['image']) ?>" alt="" class="card-img">
                <?php else: ?>
                    <div class="card-img img-placeholder">No image</div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="card-title"><?= e($item['title']) ?></div>
                    <div class="card-meta">
                        <?= listingTypeBadge($item['listing_type']) ?>
                        <span class="meta-chip"><?= uiIcon('map-pin') ?><?= e($item['location_area'] ?: 'SA') ?></span>
                    </div>
                    <?php if ($item['listing_type'] === 'SALE'): ?>
                        <div class="card-price"><?= formatPrice($item['price']) ?></div>
                    <?php elseif ($item['listing_type'] === 'TIME_SERVICE'): ?>
                        <div class="card-price"><?= formatPrice($item['service_price']) ?>/session</div>
                    <?php else: ?>
                        <div class="card-price card-price-swap">Swap</div>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
