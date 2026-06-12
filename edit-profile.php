<?php
$pageTitle = 'Edit Profile';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db = getDB();
$user = currentUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $location = trim($_POST['location_area'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($email !== $user['email']) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email address.';
            } else {
                $stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
                $stmt->execute([$email, $user['id']]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email already in use.';
                }
            }
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'UPDATE users SET full_name = ?, phone = ?, location_area = ?, bio = ?, email = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $phone, $location, $bio, $email, $user['id']]);
            flashSuccess('Profile updated.');
            header('Location: ' . BASE_URL . '/profile.php');
            exit;
        }

        $user['full_name'] = $fullName;
        $user['phone'] = $phone;
        $user['location_area'] = $location;
        $user['bio'] = $bio;
        $user['email'] = $email;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="form-shell">
    <div class="form-panel">
        <div class="eyebrow">Account settings</div>
        <h1>Edit Profile</h1>
        <p class="lead">Keep your contact details and neighbourhood profile ready for buyers, swappers, and service clients.</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>

            <div class="field-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                           value="<?= e($user['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= e($user['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           value="<?= e($user['phone'] ?? '') ?>" placeholder="e.g. 072 123 4567">
                </div>
                <div class="form-group">
                    <label for="location_area">Location / Area</label>
                    <input type="text" id="location_area" name="location_area" class="form-control"
                           value="<?= e($user['location_area'] ?? '') ?>" placeholder="e.g. Soweto, Johannesburg">
                </div>
            </div>

            <div class="form-group">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" class="form-control" rows="3"
                          placeholder="Tell buyers a bit about yourself..."><?= e($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-1">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="<?= BASE_URL ?>/profile.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
