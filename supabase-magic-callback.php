<?php
$pageTitle = 'Magic Link Callback';
require_once __DIR__ . '/includes/supabase-auth.php';

$stored = $_SESSION['supabase_magic_state'] ?? null;
$state = (string)($_GET['state'] ?? '');
$code = (string)($_GET['code'] ?? '');
$tokenHash = (string)($_GET['token_hash'] ?? $_GET['token'] ?? '');
$type = (string)($_GET['type'] ?? 'email');
$authError = (string)($_GET['error_description'] ?? $_GET['error'] ?? '');

if ($authError !== '') {
    unset($_SESSION['supabase_magic_state']);
    flashError('Supabase magic link failed: ' . $authError);
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

try {
    $returnTo = BASE_URL . '/';
    $response = null;

    if ($code !== '') {
        if (!$stored || !is_array($stored) || !hash_equals((string)($stored['state'] ?? ''), $state)) {
            throw new RuntimeException('Magic link session expired. Please request a new link.');
        }
        if (($stored['created_at'] ?? 0) < (time() - 3600)) {
            throw new RuntimeException('Magic link expired. Please request a new link.');
        }

        $returnTo = (string)($stored['return_to'] ?? BASE_URL . '/');
        $response = supabaseExchangeCodeForSession($code, (string)$stored['code_verifier']);
    } elseif ($tokenHash !== '') {
        if ($state !== '' && $stored && is_array($stored) && !hash_equals((string)($stored['state'] ?? ''), $state)) {
            throw new RuntimeException('Magic link session expired. Please request a new link.');
        }
        $returnTo = is_array($stored) ? (string)($stored['return_to'] ?? BASE_URL . '/') : BASE_URL . '/';
        $response = supabaseVerifyOtpTokenHash($tokenHash, $type);
    } else {
        throw new RuntimeException('Magic link callback did not include a Supabase code.');
    }

    unset($_SESSION['supabase_magic_state']);

    if (!$response || !$response['success']) {
        throw new RuntimeException($response['error'] ?? 'Unable to verify the Supabase magic link.');
    }

    $sessionData = $response['data'];
    $supabaseUser = supabaseProviderUser($sessionData);
    if (!$supabaseUser) {
        throw new RuntimeException('Supabase did not return a user profile.');
    }

    $localUser = supabaseFindOrCreateLocalUser($supabaseUser);
    supabaseLoginLocalUser($localUser, $sessionData, $supabaseUser);

    flashSuccess('Signed in with magic link.');
    header('Location: ' . supabaseSafeReturnTo($returnTo));
    exit;
} catch (Throwable $e) {
    unset($_SESSION['supabase_magic_state']);
    flashError($e->getMessage());
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
