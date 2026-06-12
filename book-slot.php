<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$slotId = (int)($_GET['slot_id'] ?? $_POST['slot_id'] ?? 0);

$stmt = $db->prepare(
    'SELECT sa.*, l.title, l.user_id AS seller_id, l.service_duration_minutes, l.service_price
     FROM service_availability sa
     INNER JOIN listings l ON l.id = sa.listing_id
     WHERE sa.id = ? AND sa.is_booked = 0 AND l.status = ?'
);
$stmt->execute([$slotId, 'active']);
$slot = $stmt->fetch();

if (!$slot) {
    flashError('Slot not available.');
    header('Location: ' . BASE_URL . '/browse.php?type=TIME_SERVICE');
    exit;
}

if ((int)$slot['seller_id'] === currentUserId()) {
    flashError('You cannot book your own service.');
    header('Location: ' . BASE_URL . '/listing.php?id=' . $slot['listing_id']);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $notes = trim($_POST['notes'] ?? '');

        $start = new DateTime($slot['start_time']);
        $end = new DateTime($slot['end_time']);
        $durationMin = ($end->getTimestamp() - $start->getTimestamp()) / 60;

        $db->beginTransaction();
        $claim = $db->prepare('UPDATE service_availability SET is_booked = 1 WHERE id = ? AND is_booked = 0');
        $claim->execute([$slotId]);

        if ($claim->rowCount() !== 1) {
            $db->rollBack();
            $errors[] = 'Slot was just booked by someone else.';
        } else {
            $stmt = $db->prepare(
                'INSERT INTO bookings (availability_id, listing_id, buyer_id, seller_id, booking_date, start_time, end_time, duration_minutes, total_price, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $slotId,
                $slot['listing_id'],
                currentUserId(),
                $slot['seller_id'],
                $slot['available_date'],
                $slot['start_time'],
                $slot['end_time'],
                $durationMin,
                $slot['service_price'],
                $notes ?: null,
            ]);

            $db->commit();

            flashSuccess('Booking submitted! Waiting for seller confirmation.');
            header('Location: ' . BASE_URL . '/my-bookings.php');
            exit;
        }
    }
}

$pageTitle = 'Book Slot';
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <div class="eyebrow">Service booking</div>
        <h1>Confirm Booking</h1>
        <p class="lead">Review the slot details before sending the provider your booking request.</p>

        <div class="summary-card mb-2">
            <h3><?= e($slot['title']) ?></h3>
            <p><strong>Date:</strong> <?= date('l, d M Y', strtotime($slot['available_date'])) ?></p>
            <p><strong>Time:</strong> <?= date('H:i', strtotime($slot['start_time'])) ?> to <?= date('H:i', strtotime($slot['end_time'])) ?></p>
            <p><strong>Duration:</strong> <?= $slot['service_duration_minutes'] ?> minutes</p>
            <p><strong>Price:</strong> <?= formatPrice($slot['service_price']) ?></p>
        </div>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="slot_id" value="<?= $slotId ?>">

            <div class="form-group">
                <label for="notes">Notes for the service provider (optional)</label>
                <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Any special requests..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Confirm Booking</button>
            <a href="<?= BASE_URL ?>/listing.php?id=<?= $slot['listing_id'] ?>" class="btn btn-outline btn-block mt-1">Cancel</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
