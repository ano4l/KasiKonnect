<?php
require_once __DIR__ . '/includes/supabase-auth.php';
supabaseSignOut($_SESSION['supabase_access_token'] ?? null);
logoutUser();
// Start a new session so we can set flash
session_start();
$_SESSION['flash_success'] = 'You have been logged out.';
header('Location: ' . BASE_URL . '/login.php');
exit;
