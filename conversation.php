<?php
$pageTitle = 'Conversation';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$userId = currentUserId();

if (isset($_GET['listing_id']) && isset($_GET['user_id'])) {
    $listingId = (int)$_GET['listing_id'];
    $otherUserId = (int)$_GET['user_id'];

    if ($otherUserId === $userId) {
        flashError('You cannot message yourself.');
        header('Location: ' . BASE_URL . '/inbox.php');
        exit;
    }

    $stmt = $db->prepare(
        'SELECT id FROM conversations
         WHERE listing_id = ?
           AND ((user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?))'
    );
    $stmt->execute([$listingId, $userId, $otherUserId, $otherUserId, $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $convId = $existing['id'];
    } else {
        $stmt = $db->prepare('INSERT INTO conversations (listing_id, user1_id, user2_id) VALUES (?, ?, ?)');
        $stmt->execute([$listingId, $userId, $otherUserId]);
        $convId = (int)$db->lastInsertId();
    }

    header('Location: ' . BASE_URL . '/conversation.php?id=' . $convId);
    exit;
}

$convId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT c.*, l.title AS listing_title FROM conversations c LEFT JOIN listings l ON l.id = c.listing_id WHERE c.id = ?');
$stmt->execute([$convId]);
$conv = $stmt->fetch();

if (!$conv || ((int)$conv['user1_id'] !== $userId && (int)$conv['user2_id'] !== $userId)) {
    flashError('Conversation not found.');
    header('Location: ' . BASE_URL . '/inbox.php');
    exit;
}

$otherUserId = ((int)$conv['user1_id'] === $userId) ? (int)$conv['user2_id'] : (int)$conv['user1_id'];
$stmtU = $db->prepare('SELECT id, username, full_name FROM users WHERE id = ?');
$stmtU->execute([$otherUserId]);
$otherUser = $stmtU->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verifyCsrf()) {
        $body = trim($_POST['body'] ?? '');
        if ($body !== '') {
            $stmt = $db->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)');
            $stmt->execute([$convId, $userId, $body]);
            $db->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = ?')->execute([$convId]);
        }
    }
    header('Location: ' . BASE_URL . '/conversation.php?id=' . $convId);
    exit;
}

$db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0')
   ->execute([$convId, $userId]);

$stmtMsg = $db->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY created_at ASC');
$stmtMsg->execute([$convId]);
$messages = $stmtMsg->fetchAll();

$pageTitle = 'Chat with ' . ($otherUser['full_name'] ?: $otherUser['username']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="conversation-shell">
    <div class="page-header">
        <div>
            <div class="eyebrow"><?= uiIcon('message-circle') ?><span>Conversation</span></div>
            <h1 class="conversation-title"><?= e($otherUser['full_name'] ?: $otherUser['username']) ?></h1>
            <?php if ($conv['listing_title']): ?>
                <div class="text-muted conversation-subtitle">
                    Re: <a href="<?= BASE_URL ?>/listing.php?id=<?= $conv['listing_id'] ?>"><?= e($conv['listing_title']) ?></a>
                </div>
            <?php endif; ?>
        </div>
        <a href="<?= BASE_URL ?>/inbox.php" class="btn btn-sm btn-outline"><?= uiIcon('arrow-left') ?><span>Back</span></a>
    </div>

    <div class="msg-thread">
        <?php if (empty($messages)): ?>
            <p class="text-muted text-center">No messages yet. Start the conversation.</p>
        <?php endif; ?>
        <?php foreach ($messages as $msg): ?>
            <div class="msg-bubble <?= (int)$msg['sender_id'] === $userId ? 'msg-mine' : 'msg-theirs' ?>">
                <?= nl2br(e($msg['body'])) ?>
                <div class="msg-time"><?= date('d M, H:i', strtotime($msg['created_at'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="POST" class="message-compose">
        <?= csrfField() ?>
        <input type="text" name="body" class="form-control" placeholder="Type a message..."
               required autofocus autocomplete="off">
        <button type="submit" class="btn btn-primary"><?= uiIcon('send') ?><span>Send</span></button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
