<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();

// Gather stats
$stats = [];
$stats['users']      = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['listings']   = (int)$db->query("SELECT COUNT(*) FROM listings WHERE status = 'active'")->fetchColumn();
$stats['offers']     = (int)$db->query("SELECT COUNT(*) FROM offers WHERE status = 'PENDING'")->fetchColumn();
$stats['bookings']   = (int)$db->query("SELECT COUNT(*) FROM bookings WHERE status = 'PENDING'")->fetchColumn();
$stats['disputes']   = (int)$db->query("SELECT COUNT(*) FROM disputes WHERE status = 'open'")->fetchColumn();
$stats['messages']   = (int)$db->query("SELECT COUNT(*) FROM messages")->fetchColumn();

// Recent activity
$recentListings = $db->query(
    "SELECT l.*, u.username FROM listings l INNER JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC LIMIT 5"
)->fetchAll();

$recentDisputes = $db->query(
    "SELECT d.*, u.username AS reporter FROM disputes d INNER JOIN users u ON u.id = d.reporter_id ORDER BY d.created_at DESC LIMIT 5"
)->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<section class="admin-hero">
    <div>
        <span class="eyebrow"><?= uiIcon('shield') ?><span>Admin</span></span>
        <h1 class="section-title">Dashboard</h1>
        <p>Live platform overview for listings, offers, bookings, disputes, and member activity.</p>
    </div>
    <div class="admin-hero-actions">
        <a class="btn btn-outline" href="<?= BASE_URL ?>/"><?= uiIcon('store') ?><span>Back to marketplace</span></a>
    </div>
</section>

<!-- Stats -->
<div class="stat-cards admin-stat-cards">
    <div class="stat-card">
        <span class="stat-icon"><?= uiIcon('users') ?></span>
        <div class="stat-value"><?= $stats['users'] ?></div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= uiIcon('layout-grid') ?></span>
        <div class="stat-value"><?= $stats['listings'] ?></div>
        <div class="stat-label">Active Listings</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= uiIcon('hand-coins') ?></span>
        <div class="stat-value"><?= $stats['offers'] ?></div>
        <div class="stat-label">Pending Offers</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= uiIcon('calendar') ?></span>
        <div class="stat-value"><?= $stats['bookings'] ?></div>
        <div class="stat-label">Pending Bookings</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-icon-danger"><?= uiIcon('message-circle') ?></span>
        <div class="stat-value stat-value-danger"><?= $stats['disputes'] ?></div>
        <div class="stat-label">Open Disputes</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon"><?= uiIcon('inbox') ?></span>
        <div class="stat-value"><?= $stats['messages'] ?></div>
        <div class="stat-label">Total Messages</div>
    </div>
</div>

<div class="admin-dashboard-grid">
    <!-- Recent Listings -->
    <section class="admin-panel">
        <div class="admin-panel-header">
            <div>
                <span class="eyebrow"><?= uiIcon('layout-grid') ?><span>Listings</span></span>
                <h2 class="section-title">Recent Listings</h2>
            </div>
            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/listings.php"><span>Manage</span><?= uiIcon('arrow-right') ?></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Title</th><th>User</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($recentListings as $l): ?>
                    <tr>
                        <td><?= e($l['title']) ?></td>
                        <td><?= e($l['username']) ?></td>
                        <td><?= listingTypeBadge($l['listing_type']) ?></td>
                        <td><?= statusBadge($l['status']) ?></td>
                        <td><?= timeAgo($l['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Open Disputes -->
    <section class="admin-panel">
        <div class="admin-panel-header">
            <div>
                <span class="eyebrow"><?= uiIcon('message-circle') ?><span>Trust queue</span></span>
                <h2 class="section-title">Recent Disputes</h2>
            </div>
            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/disputes.php"><span>Review</span><?= uiIcon('arrow-right') ?></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Subject</th><th>Reporter</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php if (empty($recentDisputes)): ?>
                    <tr><td colspan="5" class="text-muted">No disputes.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentDisputes as $d): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/admin/disputes.php?id=<?= $d['id'] ?>"><?= e(mb_strimwidth($d['subject'], 0, 40, '...')) ?></a></td>
                        <td><?= e($d['reporter']) ?></td>
                        <td><?= ucfirst(e($d['dispute_type'])) ?></td>
                        <td><?= statusBadge($d['status']) ?></td>
                        <td><?= timeAgo($d['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
