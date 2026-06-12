<?php
$pageTitle = 'Manage Categories';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
requirePermission('manage_categories');

$db     = getDB();
$errors = [];

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        if (empty($name)) $errors[] = 'Name is required.';
        if (empty($slug)) $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

        if (empty($errors)) {
            $stmt = $db->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
            $stmt->execute([$name, $slug, $desc ?: null]);
            flashSuccess('Category created.');
            header('Location: ' . BASE_URL . '/admin/categories.php');
            exit;
        }
    }
}

// Handle edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    if (verifyCsrf()) {
        $catId = (int)$_POST['cat_id'];
        $name  = trim($_POST['name'] ?? '');
        $slug  = trim($_POST['slug'] ?? '');
        $desc  = trim($_POST['description'] ?? '');

        if (!empty($name)) {
            $db->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?')
               ->execute([$name, $slug, $desc ?: null, $catId]);
            flashSuccess('Category updated.');
        }
    }
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if (!verifyCsrf()) {
        flashError('Invalid form submission.');
        header('Location: ' . BASE_URL . '/admin/categories.php');
        exit;
    }

    $catId = (int)$_POST['delete'];
    // Unset category from listings first
    $db->prepare('UPDATE listings SET category_id = NULL WHERE category_id = ?')->execute([$catId]);
    $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$catId]);
    flashSuccess('Category deleted.');
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

$categories = $db->query(
    'SELECT c.*, (SELECT COUNT(*) FROM listings WHERE category_id = c.id) AS listing_count
     FROM categories c ORDER BY c.name'
)->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<h1 class="mb-2">Manage Categories</h1>

<!-- Create form -->
<div class="card admin-form-card">
    <h3 class="mb-1">Add Category</h3>
    <?php if (!empty($errors)): ?>
        <ul class="form-error-list">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="POST" class="form-row form-row-end">
        <?= csrfField() ?>
        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Slug</label>
            <input type="text" name="slug" class="form-control" placeholder="auto-generated">
        </div>
        <div class="form-group form-group-wide">
            <label>Description</label>
            <input type="text" name="description" class="form-control">
        </div>
        <div class="form-group">
            <button type="submit" name="create" value="1" class="btn btn-primary">Add</button>
        </div>
    </form>
</div>

<!-- List -->
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Description</th><th>Listings</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= $cat['id'] ?></td>
                <td>
                    <form method="POST" class="inline-edit-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                        <input type="text" name="name" value="<?= e($cat['name']) ?>" class="form-control table-input-sm">
                        <input type="hidden" name="slug" value="<?= e($cat['slug']) ?>">
                        <input type="hidden" name="description" value="<?= e($cat['description'] ?? '') ?>">
                        <button type="submit" name="edit" value="1" class="btn btn-sm btn-outline" title="Save">Save</button>
                    </form>
                </td>
                <td><?= e($cat['slug']) ?></td>
                <td><?= e($cat['description'] ?? '') ?></td>
                <td><?= $cat['listing_count'] ?></td>
                <td>
                    <?= csrfForm(BASE_URL . '/admin/categories.php', ['delete' => $cat['id']], 'Delete', 'btn btn-sm btn-danger', 'Delete this category? Listings will become uncategorised.') ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
