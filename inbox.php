<?php
$pageTitle = 'Inbox';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$userId = currentUserId();

$stmt = $db->prepare(
    'SELECT c.*,
            CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END AS other_user_id,
            l.title AS listing_title,
            (SELECT body FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message,
            (SELECT created_at FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_message_at,
            (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND is_read = 0 AND sender_id != ?) AS unread_count
     FROM conversations c
     LEFT JOIN listings l ON l.id = c.listing_id
     WHERE c.user1_id = ? OR c.user2_id = ?
     ORDER BY last_message_at DESC'
);
$stmt->execute([$userId, $userId, $userId, $userId]);
$conversations = $stmt->fetchAll();

$otherUserIds = array_unique(array_column($conversations, 'other_user_id'));
$users = [];
if (!empty($otherUserIds)) {
    $placeholders = implode(',', array_fill(0, count($otherUserIds), '?'));
    $stmtU = $db->prepare("SELECT id, username, full_name FROM users WHERE id IN ($placeholders)");
    $stmtU->execute($otherUserIds);
    foreach ($stmtU->fetchAll() as $u) {
        $users[$u['id']] = $u;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <div class="eyebrow"><?= uiIcon('inbox') ?><span>Messages</span></div>
        <h1>Inbox</h1>
    </div>
</div>

<?php if (empty($conversations)): ?>
    <div class="empty-state">
        <h2>No conversations yet</h2>
        <p>Start by messaging a seller from a listing page.</p>
    </div>
<?php else: ?>
    <div class="message-panel">
        <ul class="inbox-list">
            <?php foreach ($conversations as $conv): ?>
                <?php
                    $other = $users[$conv['other_user_id']] ?? ['username' => 'Unknown', 'full_name' => ''];
                    $isUnread = $conv['unread_count'] > 0;
                ?>
                <a href="<?= BASE_URL ?>/conversation.php?id=<?= $conv['id'] ?>" class="inbox-link">
                    <li class="inbox-item <?= $isUnread ? 'unread' : '' ?>">
                        <div class="profile-avatar inbox-avatar">
                            <?= strtoupper(substr($other['username'], 0, 1)) ?>
                        </div>
                        <div class="inbox-content">
                            <div class="d-flex justify-between items-center">
                                <strong><?= e($other['full_name'] ?: $other['username']) ?></strong>
                                <span class="text-muted inbox-time">
                                    <?= $conv['last_message_at'] ? timeAgo($conv['last_message_at']) : '' ?>
                                </span>
                            </div>
                            <?php if ($conv['listing_title']): ?>
                                <div class="inbox-listing">Re: <?= e($conv['listing_title']) ?></div>
                            <?php endif; ?>
                            <div class="text-muted inbox-preview">
                                <?= e(mb_strimwidth($conv['last_message'] ?? 'No messages yet', 0, 80, '...')) ?>
                            </div>
                        </div>
                        <?php if ($isUnread): ?>
                            <span class="badge-count"><?= $conv['unread_count'] ?></span>
                        <?php endif; ?>
                    </li>
                </a>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
