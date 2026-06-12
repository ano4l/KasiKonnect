<?php
$pageTitle = 'Make Offer';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$listingId = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
$offerType = $_GET['type'] ?? $_POST['offer_type'] ?? 'PRICE_OFFER';

$stmt = $db->prepare('SELECT l.*, u.username FROM listings l INNER JOIN users u ON u.id = l.user_id WHERE l.id = ? AND l.status = ?');
$stmt->execute([$listingId, 'active']);
$listing = $stmt->fetch();

if (!$listing) {
    flashError('Listing not found or not active.');
    header('Location: ' . BASE_URL . '/browse.php');
    exit;
}
if ((int)$listing['user_id'] === currentUserId()) {
    flashError('You cannot make an offer on your own listing.');
    header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $offerType = $_POST['offer_type'] ?? 'PRICE_OFFER';
        $amount = $_POST['offer_amount'] ?? null;
        $swapDesc = trim($_POST['swap_description'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($offerType === 'PRICE_OFFER') {
            if (!is_numeric($amount) || $amount <= 0) {
                $errors[] = 'Enter a valid offer amount.';
            }
        } elseif ($offerType === 'SWAP_OFFER') {
            if ($swapDesc === '') {
                $errors[] = 'Describe what you are offering to swap.';
            }
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO offers (listing_id, buyer_id, seller_id, offer_type, offer_amount, swap_description, message)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $listingId,
                currentUserId(),
                $listing['user_id'],
                $offerType,
                $offerType === 'PRICE_OFFER' ? $amount : null,
                $offerType === 'SWAP_OFFER' ? $swapDesc : null,
                $message ?: null,
            ]);

            flashSuccess('Offer submitted! The seller will be notified.');
            header('Location: ' . BASE_URL . '/listing.php?id=' . $listingId);
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <div class="eyebrow">Offer desk</div>
        <h1><?= $offerType === 'SWAP_OFFER' ? 'Propose a Swap' : 'Make an Offer' ?></h1>
        <p class="lead">
            For: <strong><a href="<?= BASE_URL ?>/listing.php?id=<?= $listing['id'] ?>"><?= e($listing['title']) ?></a></strong>
            by <?= e($listing['username']) ?>
            <?php if ($listing['price']): ?> / Listed at <?= formatPrice($listing['price']) ?><?php endif; ?>
        </p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>
            <input type="hidden" name="listing_id" value="<?= $listingId ?>">
            <input type="hidden" name="offer_type" value="<?= e($offerType) ?>">

            <?php if ($offerType === 'PRICE_OFFER'): ?>
                <div class="form-group">
                    <label for="offer_amount">Your Offer (ZAR)</label>
                    <input type="number" id="offer_amount" name="offer_amount" class="form-control"
                           required min="1" step="0.01" data-positive placeholder="0.00">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="swap_description">What are you offering to swap?</label>
                    <textarea id="swap_description" name="swap_description" class="form-control" required rows="3"
                              placeholder="Describe the item or items you are offering..."></textarea>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="message">Message to Seller (optional)</label>
                <textarea id="message" name="message" class="form-control" rows="2"
                          placeholder="Add a note..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Submit Offer</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
