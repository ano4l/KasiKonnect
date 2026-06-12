<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$errors = [];
$oldLogin = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $oldLogin = $_POST['login'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = loginUser($oldLogin, $password);
        if ($result['success']) {
            flashSuccess('Welcome back, ' . e($result['user']['username']) . '!');
            header('Location: ' . BASE_URL . '/');
            exit;
        }
        $errors = $result['errors'];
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
                <span class="eyebrow">KasiKonnect</span>
                <h2>Sign in before you trade.</h2>
            </div>
            <p>Marketplace access, bartering, offers, bookings, profile tools, and admin dashboards stay behind authenticated accounts.</p>
        </aside>

        <section class="auth-form">
            <h1>Sign In</h1>
            <p class="lead">Use your account email and password.</p>

        <?php if (!empty($errors)): ?>
            <ul class="form-error-list">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="login">Email</label>
                <input type="text" id="login" name="login" class="form-control" value="<?= e($oldLogin) ?>" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= uiIcon('key-round') ?><span>Sign In</span></button>
        </form>

            <div class="auth-divider">or</div>
            <div class="auth-actions">
                <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>/supabase-oauth-start.php?provider=google"><?= uiIcon('sparkles') ?><span>Login with Google</span></a>
                <form method="POST" action="<?= BASE_URL ?>/supabase-magic-link.php" class="auth-magic-form" data-magic-form data-email-source="#login">
                    <?= csrfField() ?>
                    <input type="hidden" name="email" value="">
                    <input type="hidden" name="return_to" value="<?= BASE_URL ?>/">
                    <button type="submit" class="btn btn-soft btn-block"><?= uiIcon('mail') ?><span>Continue with magic link</span></button>
                </form>
            </div>

            <p class="auth-switch">No account yet? <a href="<?= BASE_URL ?>/register.php">Register</a></p>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
