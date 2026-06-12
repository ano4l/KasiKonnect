<?php
$pageTitle = 'Report / Dispute';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();

$listingId = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
$userId = (int)($_GET['user_id'] ?? $_POST['reported_user_id'] ?? 0);
$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$offerId = (int)($_GET['offer_id'] ?? $_POST['offer_id'] ?? 0);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $disputeType = $_POST['dispute_type'] ?? '';
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $reportedUserId = (int)($_POST['reported_user_id'] ?? 0);
        $listingId = (int)($_POST['listing_id'] ?? 0);
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $offerId = (int)($_POST['offer_id'] ?? 0);

        if (!in_array($disputeType, ['listing', 'user', 'transaction', 'booking'], true)) {
            $errors[] = 'Select a dispute type.';
        }
        if ($subject === '') {
            $errors[] = 'Subject is required.';
        }
        if ($description === '') {
            $errors[] = 'Description is required.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO disputes (reporter_id, reported_user_id, listing_id, booking_id, offer_id, dispute_type, subject, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                currentUserId(),
                $reportedUserId ?: null,
                $listingId ?: null,
                $bookingId ?: null,
                $offerId ?: null,
                $disputeType,
                $subject,
                $description,
            ]);

            flashSuccess('Report submitted. An admin will review it shortly.');
            header('Location: ' . BASE_URL . '/');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <div class="eyebrow">Safety centre</div>
        <h1>Report a Problem</h1>
        <p class="lead">Use this form to report a listing, user, transaction, or booking for admin review.</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="dispute_type">Report Type</label>
                <select id="dispute_type" name="dispute_type" class="form-control" required>
                    <option value="">Select</option>
                    <option value="listing" <?= $listingId ? 'selected' : '' ?>>Report a Listing</option>
                    <option value="user" <?= $userId ? 'selected' : '' ?>>Report a User</option>
                    <option value="transaction" <?= $offerId ? 'selected' : '' ?>>Dispute a Transaction</option>
                    <option value="booking" <?= $bookingId ? 'selected' : '' ?>>Dispute a Booking</option>
                </select>
            </div>

            <div class="field-grid">
                <div class="form-group">
                    <label for="listing_id">Listing ID (if applicable)</label>
                    <input type="number" id="listing_id" name="listing_id" class="form-control" value="<?= $listingId ?: '' ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="reported_user_id">User ID (if reporting a user)</label>
                    <input type="number" id="reported_user_id" name="reported_user_id" class="form-control" value="<?= $userId ?: '' ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="booking_id">Booking ID (if applicable)</label>
                    <input type="number" id="booking_id" name="booking_id" class="form-control" value="<?= $bookingId ?: '' ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="offer_id">Offer ID (if applicable)</label>
                    <input type="number" id="offer_id" name="offer_id" class="form-control" value="<?= $offerId ?: '' ?>" min="0">
                </div>
            </div>

            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control" required maxlength="200"
                       placeholder="Brief summary of the issue">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" required rows="5"
                          placeholder="Describe the problem in detail..."></textarea>
            </div>

            <button type="submit" class="btn btn-danger btn-block">Submit Report</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
