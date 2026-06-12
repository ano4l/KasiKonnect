<?php
$pageTitle = 'Continue with Magic Link';
require_once __DIR__ . '/includes/supabase-auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!verifyCsrf()) {
    flashError('Invalid form submission.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$email = (string)($_POST['email'] ?? '');
$returnTo = (string)($_POST['return_to'] ?? BASE_URL . '/');

$response = supabaseRequestMagicLink($email, $returnTo);
if (!$response['success']) {
    flashError($response['error'] ?: 'Unable to send a Supabase magic link.');
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

flashSuccess('Check your email for the KasiKonnect sign-in link.');
header('Location: ' . BASE_URL . '/login.php');
exit;
