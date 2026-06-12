<?php
$pageTitle = 'Roles & Permissions';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('manage_roles');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_role'])) {
    if (verifyCsrf()) {
        $targetUserId = (int)$_POST['user_id'];
        $roleId       = (int)$_POST['role_id'];

        $check = $db->prepare('SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = ?');
        $check->execute([$targetUserId, $roleId]);
        if (!$check->fetch()) {
            $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$targetUserId, $roleId]);
            flashSuccess('Role assigned.');
        } else {
            flashError('User already has this role.');
        }
    }
    header('Location: ' . BASE_URL . '/admin/roles.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_role'], $_POST['user_id'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/admin/roles.php');
        exit;
    }

    $targetUserId = (int)$_POST['user_id'];
    $roleId       = (int)$_POST['remove_role'];

    if ($targetUserId === currentUserId()) {
        $roleStmt = $db->prepare('SELECT name FROM roles WHERE id = ?');
        $roleStmt->execute([$roleId]);
        if ($roleStmt->fetchColumn() === 'admin') {
            flashError('You cannot remove your own admin role.');
            header('Location: ' . BASE_URL . '/admin/roles.php');
            exit;
        }
    }

    $db->prepare('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?')->execute([$targetUserId, $roleId]);
    flashSuccess('Role removed.');
    header('Location: ' . BASE_URL . '/admin/roles.php');
    exit;
}

$roles       = $db->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$permissions = $db->query('SELECT * FROM permissions ORDER BY name')->fetchAll();

$rolePerms = [];
$stmt = $db->query('SELECT rp.role_id, p.name FROM role_permissions rp INNER JOIN permissions p ON p.id = rp.permission_id');
foreach ($stmt->fetchAll() as $rp) {
    $rolePerms[$rp['role_id']][] = $rp['name'];
}

$userRoles = $db->query(
    'SELECT u.id, u.username, u.email,
            GROUP_CONCAT(r.name SEPARATOR ", ") AS role_names,
            GROUP_CONCAT(CONCAT(r.id, ":", r.name) SEPARATOR "|") AS role_data
     FROM users u
     LEFT JOIN user_roles ur ON ur.user_id = u.id
     LEFT JOIN roles r ON r.id = ur.role_id
     GROUP BY u.id
     ORDER BY u.username'
)->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<h1 class="mb-2">Roles & Permissions</h1>

<h2 class="section-title">Defined Roles</h2>
<div class="table-wrap mb-3">
    <table class="table">
        <thead><tr><th>Role</th><th>Description</th><th>Permissions</th></tr></thead>
        <tbody>
        <?php foreach ($roles as $role): ?>
            <tr>
                <td><strong><?= e($role['name']) ?></strong></td>
                <td><?= e($role['description'] ?? '') ?></td>
                <td>
                    <?php
                    $perms = $rolePerms[$role['id']] ?? [];
                    foreach ($perms as $p) {
                        echo '<span class="badge badge-active badge-inline">' . e($p) . '</span>';
                    }
                    if (empty($perms)) echo '<span class="text-muted">None</span>';
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 class="section-title">Assign Role to User</h2>
<div class="card admin-form-card">
    <form method="POST" class="form-row form-row-end">
        <?= csrfField() ?>
        <div class="form-group">
            <label>User</label>
            <select name="user_id" class="form-control" required>
                <option value="">Select User</option>
                <?php foreach ($userRoles as $ur): ?>
                    <option value="<?= $ur['id'] ?>"><?= e($ur['username']) ?> (<?= e($ur['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role_id" class="form-control" required>
                <option value="">Select Role</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" name="assign_role" value="1" class="btn btn-primary">Assign</button>
        </div>
    </form>
</div>

<h2 class="section-title">User Role Assignments</h2>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>User</th><th>Email</th><th>Roles</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($userRoles as $ur): ?>
            <tr>
                <td><?= e($ur['username']) ?></td>
                <td><?= e($ur['email']) ?></td>
                <td><?= e($ur['role_names'] ?: 'None') ?></td>
                <td>
                    <?php
                    if ($ur['role_data']) {
                        $pairs = explode('|', $ur['role_data']);
                        foreach ($pairs as $pair) {
                            [$rid, $rname] = explode(':', $pair, 2);
                            echo csrfForm(
                                BASE_URL . '/admin/roles.php',
                                ['remove_role' => (int)$rid, 'user_id' => $ur['id']],
                                'Remove ' . $rname,
                                'btn btn-sm btn-outline',
                                'Remove ' . $rname . ' role from ' . $ur['username'] . '?'
                            );
                        }
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
