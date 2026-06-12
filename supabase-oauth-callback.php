<?php
$pageTitle = 'OAuth Callback';
require_once __DIR__ . '/includes/supabase-auth.php';

$stored = $_SESSION['supabase_oauth_state'] ?? null;
$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';
$oauthError = $_GET['error_description'] ?? $_GET['error'] ?? '';

if ($oauthError !== '') {
    unset($_SESSION['supabase_oauth_state']);
    flashError('Supabase OAuth failed: ' . $oauthError);
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!$stored || !is_array($stored) || !hash_equals((string)($stored['state'] ?? ''), (string)$state)) {
    unset($_SESSION['supabase_oauth_state']);
    flashError('OAuth session expired. Please try signing in again.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (($stored['created_at'] ?? 0) < (time() - 600)) {
    unset($_SESSION['supabase_oauth_state']);
    flashError('OAuth session expired. Please try signing in again.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($code === '') {
    unset($_SESSION['supabase_oauth_state']);
    flashError('OAuth callback did not include an authorization code.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

try {
    $response = supabaseExchangeCodeForSession($code, (string)$stored['code_verifier']);
    unset($_SESSION['supabase_oauth_state']);

    if (!$response['success']) {
        throw new RuntimeException($response['error'] ?: 'Unable to exchange Supabase OAuth code.');
    }

    $sessionData = $response['data'];
    $supabaseUser = supabaseProviderUser($sessionData);
    if (!$supabaseUser) {
        throw new RuntimeException('Supabase did not return a user profile.');
    }

    $localUser = supabaseFindOrCreateLocalUser($supabaseUser);
    supabaseLoginLocalUser($localUser, $sessionData, $supabaseUser);

    flashSuccess('Signed in with Google.');
    header('Location: ' . supabaseSafeReturnTo((string)($stored['return_to'] ?? BASE_URL . '/')));
    exit;
} catch (Throwable $e) {
    unset($_SESSION['supabase_oauth_state']);
    flashError($e->getMessage());
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
