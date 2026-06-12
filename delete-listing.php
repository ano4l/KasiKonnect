<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    flashError('Invalid form submission.');
    header('Location: ' . BASE_URL . '/my-listings.php');
    exit;
}

$db = getDB();
$id = (int)($_POST['id'] ?? 0);

$stmt = $db->prepare('SELECT id FROM listings WHERE id = ? AND user_id = ?');
$stmt->execute([$id, currentUserId()]);

if (!$stmt->fetch()) {
    flashError('Listing not found or not yours.');
} else {
    $db->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute(['removed', $id]);
    flashSuccess('Listing deleted.');
}

header('Location: ' . BASE_URL . '/my-listings.php');
exit;
