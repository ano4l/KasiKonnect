<?php
$pageTitle = 'My Bookings';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db     = getDB();
$userId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['booking_id'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/my-bookings.php');
        exit;
    }

    $bookingId = (int)$_POST['booking_id'];
    $action    = $_POST['action'];

    $stmtB = $db->prepare('SELECT * FROM bookings WHERE id = ?');
    $stmtB->execute([$bookingId]);
    $booking = $stmtB->fetch();

    if ($booking) {
        $allowed = false;
        if ($action === 'confirm' && (int)$booking['seller_id'] === $userId && $booking['status'] === 'PENDING') {
            $db->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute(['CONFIRMED', $bookingId]);
            $allowed = true;
        } elseif ($action === 'complete' && (int)$booking['seller_id'] === $userId && $booking['status'] === 'CONFIRMED') {
            $db->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute(['COMPLETED', $bookingId]);
            $allowed = true;
        } elseif ($action === 'cancel' && ((int)$booking['buyer_id'] === $userId || (int)$booking['seller_id'] === $userId)
                  && in_array($booking['status'], ['PENDING', 'CONFIRMED'], true)) {
            $db->beginTransaction();
            $db->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute(['CANCELLED', $bookingId]);
            $db->prepare('UPDATE service_availability SET is_booked = 0 WHERE id = ?')->execute([$booking['availability_id']]);
            $db->commit();
            $allowed = true;
        }

        $allowed ? flashSuccess('Booking updated.') : flashError('Invalid action.');
    }

    header('Location: ' . BASE_URL . '/my-bookings.php');
    exit;
}

$stmtBuyer = $db->prepare(
    'SELECT b.*, l.title AS listing_title, u.username AS seller_name
     FROM bookings b
     INNER JOIN listings l ON l.id = b.listing_id
     INNER JOIN users u ON u.id = b.seller_id
     WHERE b.buyer_id = ?
     ORDER BY b.booking_date DESC, b.start_time DESC'
);
$stmtBuyer->execute([$userId]);
$asClient = $stmtBuyer->fetchAll();

$stmtSeller = $db->prepare(
    'SELECT b.*, l.title AS listing_title, u.username AS buyer_name
     FROM bookings b
     INNER JOIN listings l ON l.id = b.listing_id
     INNER JOIN users u ON u.id = b.buyer_id
     WHERE b.seller_id = ?
     ORDER BY b.booking_date DESC, b.start_time DESC'
);
$stmtSeller->execute([$userId]);
$asProvider = $stmtSeller->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="mb-2">My Bookings</h1>

<h2 class="section-title">My Booked Services</h2>
<?php if (empty($asClient)): ?>
    <p class="text-muted mb-3">No bookings yet. <a href="<?= BASE_URL ?>/browse.php?type=TIME_SERVICE">Browse services</a></p>
<?php else: ?>
    <div class="table-wrap mb-3">
        <table class="table">
            <thead><tr><th>Service</th><th>Provider</th><th>Date</th><th>Time</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($asClient as $b): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $b['listing_id'] ?>"><?= e($b['listing_title']) ?></a></td>
                    <td><?= e($b['seller_name']) ?></td>
                    <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
                    <td><?= date('H:i', strtotime($b['start_time'])) ?>-<?= date('H:i', strtotime($b['end_time'])) ?></td>
                    <td><?= formatPrice($b['total_price']) ?></td>
                    <td><?= statusBadge($b['status']) ?></td>
                    <td>
                        <?php if (in_array($b['status'], ['PENDING','CONFIRMED'], true)): ?>
                            <?= csrfForm(BASE_URL . '/my-bookings.php', ['action' => 'cancel', 'booking_id' => $b['id']], 'Cancel', 'btn btn-sm btn-outline', 'Cancel booking?') ?>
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

<h2 class="section-title">Bookings for My Services</h2>
<?php if (empty($asProvider)): ?>
    <p class="text-muted">No one has booked your services yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Service</th><th>Client</th><th>Date</th><th>Time</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($asProvider as $b): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/listing.php?id=<?= $b['listing_id'] ?>"><?= e($b['listing_title']) ?></a></td>
                    <td><a href="<?= BASE_URL ?>/profile.php?id=<?= $b['buyer_id'] ?>"><?= e($b['buyer_name']) ?></a></td>
                    <td><?= date('d M Y', strtotime($b['booking_date'])) ?></td>
                    <td><?= date('H:i', strtotime($b['start_time'])) ?>-<?= date('H:i', strtotime($b['end_time'])) ?></td>
                    <td><?= formatPrice($b['total_price']) ?></td>
                    <td><?= statusBadge($b['status']) ?></td>
                    <td>
                        <?php if ($b['status'] === 'PENDING'): ?>
                            <?= csrfForm(BASE_URL . '/my-bookings.php', ['action' => 'confirm', 'booking_id' => $b['id']], 'Confirm', 'btn btn-sm btn-success') ?>
                            <?= csrfForm(BASE_URL . '/my-bookings.php', ['action' => 'cancel', 'booking_id' => $b['id']], 'Cancel', 'btn btn-sm btn-outline', 'Cancel booking?') ?>
                        <?php elseif ($b['status'] === 'CONFIRMED'): ?>
                            <?= csrfForm(BASE_URL . '/my-bookings.php', ['action' => 'complete', 'booking_id' => $b['id']], 'Complete', 'btn btn-sm btn-primary') ?>
                            <?= csrfForm(BASE_URL . '/my-bookings.php', ['action' => 'cancel', 'booking_id' => $b['id']], 'Cancel', 'btn btn-sm btn-outline', 'Cancel booking?') ?>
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
