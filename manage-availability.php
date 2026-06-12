<?php
$pageTitle = 'Manage Availability';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$listingId = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM listings WHERE id = ? AND user_id = ? AND listing_type = ?');
$stmt->execute([$listingId, currentUserId(), 'TIME_SERVICE']);
$listing = $stmt->fetch();

if (!$listing) {
    flashError('TimeBox listing not found or not yours.');
    header('Location: ' . BASE_URL . '/my-listings.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_slot'])) {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $date = $_POST['available_date'] ?? '';
        $start = $_POST['start_time'] ?? '';
        $end = $_POST['end_time'] ?? '';

        if (empty($date) || empty($start) || empty($end)) {
            $errors[] = 'All fields are required.';
        } elseif ($date < date('Y-m-d')) {
            $errors[] = 'Date cannot be in the past.';
        } elseif ($start >= $end) {
            $errors[] = 'End time must be after start time.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO service_availability (listing_id, available_date, start_time, end_time) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$listingId, $date, $start, $end]);
            flashSuccess('Availability slot added.');
            header('Location: ' . BASE_URL . '/manage-availability.php?listing_id=' . $listingId);
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_slot'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/manage-availability.php?listing_id=' . $listingId);
        exit;
    }

    $slotId = (int)$_POST['delete_slot'];
    $db->prepare('DELETE FROM service_availability WHERE id = ? AND listing_id = ? AND is_booked = 0')
       ->execute([$slotId, $listingId]);
    flashSuccess('Slot removed.');
    header('Location: ' . BASE_URL . '/manage-availability.php?listing_id=' . $listingId);
    exit;
}

$stmtSlots = $db->prepare(
    'SELECT sa.*, b.id AS booking_id, b.status AS booking_status, b.buyer_id AS booking_buyer_id, u.username AS booked_by
     FROM service_availability sa
     LEFT JOIN bookings b ON b.availability_id = sa.id AND b.status != ?
     LEFT JOIN users u ON u.id = b.buyer_id
     WHERE sa.listing_id = ?
     ORDER BY sa.available_date ASC, sa.start_time ASC'
);
$stmtSlots->execute(['CANCELLED', $listingId]);
$slots = $stmtSlots->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell form-shell-wide">
    <div class="page-header">
        <div>
            <div class="eyebrow"><?= uiIcon('calendar') ?><span>TimeBox control</span></div>
            <h1>Manage Availability</h1>
            <p class="text-muted"><?= e($listing['title']) ?> / <?= $listing['service_duration_minutes'] ?> min sessions @ <?= formatPrice($listing['service_price']) ?></p>
        </div>
        <a href="<?= BASE_URL ?>/listing.php?id=<?= $listingId ?>" class="btn btn-sm btn-outline"><span>View Listing</span><?= uiIcon('arrow-right') ?></a>
    </div>

    <?php if (!empty($errors)): ?>
        <ul class="form-error-list">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="form-panel mb-3">
        <h3 class="mb-1">Add Availability Slot</h3>
        <form method="POST" class="form-row form-row-end">
            <?= csrfField() ?>
            <input type="hidden" name="listing_id" value="<?= $listingId ?>">
            <div class="form-group">
                <label for="available_date">Date</label>
                <input type="date" id="available_date" name="available_date" class="form-control"
                       min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time</label>
                <input type="time" id="start_time" name="start_time" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="end_time">End Time</label>
                <input type="time" id="end_time" name="end_time" class="form-control" required>
            </div>
            <div class="form-group">
                <button type="submit" name="add_slot" value="1" class="btn btn-primary"><?= uiIcon('plus') ?><span>Add Slot</span></button>
            </div>
        </form>
    </div>

    <h3 class="section-title">Current Slots</h3>
    <?php if (empty($slots)): ?>
        <div class="empty-state">
            <h2>No slots yet</h2>
            <p>Add availability above so buyers can book this service.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Time</th><th>Status</th><th>Booked By</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($slots as $slot): ?>
                    <tr>
                        <td><?= date('D, d M Y', strtotime($slot['available_date'])) ?></td>
                        <td><?= date('H:i', strtotime($slot['start_time'])) ?> to <?= date('H:i', strtotime($slot['end_time'])) ?></td>
                        <td>
                            <?php if ($slot['is_booked']): ?>
                                <span class="badge badge-confirmed">Booked</span>
                                <?php if ($slot['booking_status']): ?>
                                    <?= statusBadge($slot['booking_status']) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-active">Available</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($slot['booked_by']): ?>
                                <a href="<?= BASE_URL ?>/profile.php?id=<?= $slot['booking_buyer_id'] ?>"><?= e($slot['booked_by']) ?></a>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$slot['is_booked']): ?>
                                <?= csrfForm(BASE_URL . '/manage-availability.php', ['listing_id' => $listingId, 'delete_slot' => $slot['id']], 'Remove', 'btn btn-sm btn-danger', 'Remove this slot?') ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
