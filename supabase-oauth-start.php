<?php
$pageTitle = 'Continue with Google';
require_once __DIR__ . '/includes/supabase-auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$provider = $_GET['provider'] ?? 'google';
$returnTo = $_GET['return_to'] ?? BASE_URL . '/';

try {
    $authUrl = supabaseOAuthStartUrl($provider, $returnTo);
    header('Location: ' . $authUrl);
    exit;
} catch (Throwable $e) {
    flashError($e->getMessage());
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
