<?php
$pageTitle = 'Listing';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT l.*, u.username, u.full_name AS seller_name, u.location_area AS seller_location, c.name AS category_name
     FROM listings l
     INNER JOIN users u ON u.id = l.user_id
     LEFT JOIN categories c ON c.id = l.category_id
     WHERE l.id = ?'
);
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing) {
    flashError('Listing not found.');
    header('Location: ' . BASE_URL . '/browse.php');
    exit;
}

$images  = getListingImages($id);
$isOwner = isLoggedIn() && currentUserId() === (int)$listing['user_id'];

$slots = [];
if ($listing['listing_type'] === 'TIME_SERVICE') {
    $stmt = $db->prepare(
        'SELECT * FROM service_availability
         WHERE listing_id = ? AND is_booked = 0 AND available_date >= CURDATE()
         ORDER BY available_date, start_time'
    );
    $stmt->execute([$id]);
    $slots = $stmt->fetchAll();
}

$pageTitle = $listing['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="listing-detail">
    <div class="listing-gallery">
        <?php if (!empty($images)): ?>
            <div class="listing-gallery-main">
                <img id="gallery-main" src="<?= BASE_URL ?>/<?= e($images[0]['file_path']) ?>" alt="<?= e($listing['title']) ?>">
            </div>
            <?php if (count($images) > 1): ?>
                <div class="listing-gallery-thumbs mt-1">
                    <?php foreach ($images as $i => $img): ?>
                        <img src="<?= BASE_URL ?>/<?= e($img['file_path']) ?>"
                             data-full="<?= BASE_URL ?>/<?= e($img['file_path']) ?>"
                             class="<?= $i === 0 ? 'active' : '' ?>" alt="">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="img-placeholder listing-placeholder"><?= uiIcon('image') ?><span>Image</span></div>
        <?php endif; ?>
    </div>

    <div class="listing-info">
        <div class="mb-1"><?= listingTypeBadge($listing['listing_type']) ?> <?= statusBadge($listing['status']) ?></div>
        <h1><?= e($listing['title']) ?></h1>

        <?php if ($listing['listing_type'] === 'SALE'): ?>
            <div class="listing-price"><?= formatPrice($listing['price']) ?></div>
        <?php elseif ($listing['listing_type'] === 'TIME_SERVICE'): ?>
            <div class="listing-price"><?= formatPrice($listing['service_price']) ?> / <?= $listing['service_duration_minutes'] ?> min</div>
        <?php else: ?>
            <div class="listing-price">Swap Wanted</div>
        <?php endif; ?>

        <div class="listing-meta">
            <span><?= uiIcon('map-pin') ?><?= e($listing['location_area'] ?: 'South Africa') ?></span>
            <?php if ($listing['category_name']): ?><span><?= uiIcon('layers') ?><?= e($listing['category_name']) ?></span><?php endif; ?>
            <?php if ($listing['item_condition']): ?><span><?= uiIcon('sparkles') ?><?= ucfirst(e($listing['item_condition'])) ?></span><?php endif; ?>
            <span><?= uiIcon('clock') ?><?= timeAgo($listing['created_at']) ?></span>
        </div>

        <div class="listing-desc"><?= nl2br(e($listing['description'])) ?></div>

        <?php if ($listing['listing_type'] === 'SWAP' && $listing['swap_wanted_text']): ?>
            <div class="info-tile">
                <strong>Looking for:</strong><br>
                <?= nl2br(e($listing['swap_wanted_text'])) ?>
            </div>
        <?php endif; ?>

        <div class="info-tile">
            <strong><?= uiIcon('user') ?>Seller:</strong>
            <a href="<?= BASE_URL ?>/profile.php?id=<?= $listing['user_id'] ?>"><?= e($listing['seller_name'] ?: $listing['username']) ?></a>
            <?php if ($listing['seller_location']): ?>
                <span class="text-muted"><?= uiIcon('map-pin') ?><?= e($listing['seller_location']) ?></span>
            <?php endif; ?>
        </div>

        <div class="listing-actions">
            <?php if (!$isOwner && isLoggedIn() && $listing['status'] === 'active'): ?>
                <?php if ($listing['listing_type'] === 'SALE'): ?>
                    <a href="<?= BASE_URL ?>/make-offer.php?listing_id=<?= $listing['id'] ?>&type=PRICE_OFFER" class="btn btn-primary"><?= uiIcon('hand-coins') ?><span>Make Offer</span></a>
                <?php elseif ($listing['listing_type'] === 'SWAP'): ?>
                    <a href="<?= BASE_URL ?>/make-offer.php?listing_id=<?= $listing['id'] ?>&type=SWAP_OFFER" class="btn btn-primary"><?= uiIcon('repeat-2') ?><span>Propose Swap</span></a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/conversation.php?listing_id=<?= $listing['id'] ?>&user_id=<?= $listing['user_id'] ?>" class="btn btn-outline"><?= uiIcon('message-circle') ?><span>Message Seller</span></a>
                <a href="<?= BASE_URL ?>/report.php?listing_id=<?= $listing['id'] ?>" class="btn btn-sm btn-outline"><?= uiIcon('shield-alert') ?><span>Report</span></a>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <a href="<?= BASE_URL ?>/edit-listing.php?id=<?= $listing['id'] ?>" class="btn btn-outline"><?= uiIcon('settings') ?><span>Edit</span></a>
                <?= csrfForm(BASE_URL . '/delete-listing.php', ['id' => $listing['id']], 'Delete', 'btn btn-danger btn-sm', 'Delete this listing?') ?>
                <?php if ($listing['listing_type'] === 'TIME_SERVICE'): ?>
                    <a href="<?= BASE_URL ?>/manage-availability.php?listing_id=<?= $listing['id'] ?>" class="btn btn-accent"><?= uiIcon('calendar') ?><span>Manage Slots</span></a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary"><?= uiIcon('log-in') ?><span>Log in to contact seller</span></a>
            <?php endif; ?>
        </div>

        <?php if ($listing['listing_type'] === 'TIME_SERVICE' && !empty($slots) && !$isOwner && isLoggedIn()): ?>
            <h3 class="section-title mt-2">Available Time Slots</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Date</th><th>Time</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td><?= date('D, d M Y', strtotime($slot['available_date'])) ?></td>
                            <td><?= date('H:i', strtotime($slot['start_time'])) ?>-<?= date('H:i', strtotime($slot['end_time'])) ?></td>
                            <td><a href="<?= BASE_URL ?>/book-slot.php?slot_id=<?= $slot['id'] ?>" class="btn btn-sm btn-primary"><?= uiIcon('calendar') ?><span>Book</span></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($listing['listing_type'] === 'TIME_SERVICE' && empty($slots) && !$isOwner): ?>
            <p class="text-muted mt-2">No available time slots at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
