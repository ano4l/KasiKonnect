<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    flashError('Invalid form submission.');
    header('Location: ' . BASE_URL . '/offers.php');
    exit;
}

$db     = getDB();
$id     = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

$stmt = $db->prepare('SELECT * FROM offers WHERE id = ?');
$stmt->execute([$id]);
$offer = $stmt->fetch();

if (!$offer) {
    flashError('Offer not found.');
    header('Location: ' . BASE_URL . '/offers.php');
    exit;
}

$userId = currentUserId();

try {
    $db->beginTransaction();

    if ($action === 'accept' && (int)$offer['seller_id'] === $userId && $offer['status'] === 'PENDING') {
        $db->prepare('UPDATE offers SET status = ? WHERE id = ?')->execute(['ACCEPTED', $id]);
        $type = $offer['offer_type'] === 'SWAP_OFFER' ? 'swapped' : 'sold';
        $db->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute([$type, $offer['listing_id']]);
        $db->prepare('UPDATE offers SET status = ? WHERE listing_id = ? AND id != ? AND status = ?')
           ->execute(['REJECTED', $offer['listing_id'], $id, 'PENDING']);
        flashSuccess('Offer accepted.');
    } elseif ($action === 'reject' && (int)$offer['seller_id'] === $userId && $offer['status'] === 'PENDING') {
        $db->prepare('UPDATE offers SET status = ? WHERE id = ?')->execute(['REJECTED', $id]);
        flashSuccess('Offer rejected.');
    } elseif ($action === 'cancel' && (int)$offer['buyer_id'] === $userId && $offer['status'] === 'PENDING') {
        $db->prepare('UPDATE offers SET status = ? WHERE id = ?')->execute(['CANCELLED', $id]);
        flashSuccess('Offer cancelled.');
    } else {
        flashError('Invalid action.');
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    flashError('Could not update offer.');
}

header('Location: ' . BASE_URL . '/offers.php');
exit;
