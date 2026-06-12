<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('manage_users');

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }

    $uid    = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($uid !== currentUserId()) { // Can't suspend yourself
        if ($action === 'suspend') {
            $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute(['suspended', $uid]);
            flashSuccess('User suspended.');
        } elseif ($action === 'activate') {
            $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute(['active', $uid]);
            flashSuccess('User activated.');
        }
    } else {
        flashError('You cannot change your own status.');
    }
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Fetch all users
$search = trim($_GET['q'] ?? '');
$where  = '';
$params = [];
if ($search !== '') {
    $where  = 'WHERE username LIKE ? OR email LIKE ? OR full_name LIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$countStmt = $db->prepare("SELECT COUNT(*) FROM users $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag   = paginate($total, $perPage, $page);

$stmt = $db->prepare(
    "SELECT u.*,
            GROUP_CONCAT(r.name SEPARATOR ', ') AS role_names
     FROM users u
     LEFT JOIN user_roles ur ON ur.user_id = u.id
     LEFT JOIN roles r ON r.id = ur.role_id
     $where
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <h1>Manage Users</h1>
    <form method="GET" class="d-flex gap-1">
        <input type="text" name="q" class="form-control filter-search-input" value="<?= e($search) ?>" placeholder="Search users...">
        <button type="submit" class="btn btn-sm btn-primary"><?= uiIcon('search') ?><span>Search</span></button>
    </form>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Roles</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><a href="<?= BASE_URL ?>/profile.php?id=<?= $u['id'] ?>"><?= e($u['username']) ?></a></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['full_name'] ?? '') ?></td>
                <td><?= e($u['role_names'] ?: 'user') ?></td>
                <td><?= statusBadge($u['status']) ?></td>
                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <?php if ((int)$u['id'] !== currentUserId()): ?>
                        <?php if ($u['status'] === 'active'): ?>
                            <?= csrfForm(BASE_URL . '/admin/users.php', ['action' => 'suspend', 'id' => $u['id']], 'Suspend', 'btn btn-sm btn-danger', 'Suspend this user?') ?>
                        <?php else: ?>
                            <?= csrfForm(BASE_URL . '/admin/users.php', ['action' => 'activate', 'id' => $u['id']], 'Activate', 'btn btn-sm btn-success') ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <em class="text-muted">You</em>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$currentParams = $_GET;
unset($currentParams['page']);
echo paginationLinks($pag, 'users.php?' . http_build_query($currentParams));
?>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
