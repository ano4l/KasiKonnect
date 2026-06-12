<?php
$pageTitle = 'Register';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$errors = [];
$old = ['username' => '', 'email' => '', 'full_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $old['username']  = $_POST['username'] ?? '';
        $old['email']     = $_POST['email'] ?? '';
        $old['full_name'] = $_POST['full_name'] ?? '';
        $password         = $_POST['password'] ?? '';
        $confirm          = $_POST['confirm_password'] ?? '';

        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $result = registerUser($old['username'], $old['email'], $password, $old['full_name']);
            if ($result['success']) {
                loginUser($old['username'], $password);
                flashSuccess('Welcome to ' . SITE_NAME . '. Your account has been created.');
                header('Location: ' . BASE_URL . '/');
                exit;
            }
            $errors = $result['errors'];
        }
    }
}

$hideSiteFooter = true;
$mainContainerClass = 'container-plain';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
    <div class="auth-card">
        <aside class="auth-media">
            <div>
                <span class="eyebrow">Student-only access</span>
                <h2>Create your marketplace account.</h2>
            </div>
            <p>Register once, then access listings, swaps, offers, service bookings, profile tools, and dashboards.</p>
        </aside>

        <section class="auth-form">
        <h1>Create account</h1>
        <p class="lead">Join KasiKonnect to buy, sell, barter, and book services.</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>

            <div class="field-grid">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= e($old['username']) ?>" required minlength="3" maxlength="50">
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
            </div>

            <div class="field-grid">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required data-minlength="6">
                    <div class="form-hint">At least 6 characters</div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= uiIcon('user-plus') ?><span>Register</span></button>
        </form>

            <div class="auth-divider">or</div>
            <div class="auth-actions">
                <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>/supabase-oauth-start.php?provider=google"><?= uiIcon('sparkles') ?><span>Continue with Google</span></a>
                <form method="POST" action="<?= BASE_URL ?>/supabase-magic-link.php" class="auth-magic-form" data-magic-form data-email-source="#email">
                    <?= csrfField() ?>
                    <input type="hidden" name="email" value="">
                    <input type="hidden" name="return_to" value="<?= BASE_URL ?>/">
                    <button type="submit" class="btn btn-soft btn-block"><?= uiIcon('mail') ?><span>Continue with magic link</span></button>
                </form>
            </div>

        <p class="auth-switch">Already registered? <a href="<?= BASE_URL ?>/login.php">Sign in</a></p>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
