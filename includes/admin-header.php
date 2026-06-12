<?php
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/functions.php';
}
$_currentUser = currentUser();
$currentPage  = basename($_SERVER['SCRIPT_NAME'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> - KasiKonnect Admin</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=20260612-design-language">
</head>
<body>

<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?= BASE_URL ?>/admin/" class="navbar-brand">
            <span class="brand-icon">K</span> KasiKonnect Admin
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="navLinks">
            <span></span><span></span>
        </button>
        <nav class="nav-links app-nav admin-top-nav" id="navLinks">
            <div class="nav-primary">
                <a href="<?= BASE_URL ?>/"><?= uiIcon('store') ?><span>Back to Site</span></a>
            </div>
            <div class="nav-user">
                <a href="<?= BASE_URL ?>/profile.php" class="nav-avatar"><?= uiIcon('circle-user-round') ?><span><?= e($_currentUser['username']) ?></span></a>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline"><?= uiIcon('log-out') ?><span>Logout</span></a>
            </div>
        </nav>
    </div>
</header>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-title">Navigation</div>
        <a href="<?= BASE_URL ?>/admin/" class="<?= $currentPage === 'index' ? 'active' : '' ?>"><?= uiIcon('layout-dashboard') ?><span>Dashboard</span></a>
        <a href="<?= BASE_URL ?>/admin/users.php" class="<?= $currentPage === 'users' ? 'active' : '' ?>"><?= uiIcon('users') ?><span>Users</span></a>
        <a href="<?= BASE_URL ?>/admin/listings.php" class="<?= $currentPage === 'listings' ? 'active' : '' ?>"><?= uiIcon('layout-grid') ?><span>Listings</span></a>
        <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $currentPage === 'categories' ? 'active' : '' ?>"><?= uiIcon('layers') ?><span>Categories</span></a>

        <div class="sidebar-title">Activity</div>
        <a href="<?= BASE_URL ?>/admin/offers.php" class="<?= $currentPage === 'offers' ? 'active' : '' ?>"><?= uiIcon('hand-coins') ?><span>Offers</span></a>
        <a href="<?= BASE_URL ?>/admin/bookings.php" class="<?= $currentPage === 'bookings' ? 'active' : '' ?>"><?= uiIcon('calendar') ?><span>Bookings</span></a>
        <a href="<?= BASE_URL ?>/admin/disputes.php" class="<?= $currentPage === 'disputes' ? 'active' : '' ?>"><?= uiIcon('message-circle') ?><span>Disputes</span></a>

        <div class="sidebar-title">Access Control</div>
        <a href="<?= BASE_URL ?>/admin/roles.php" class="<?= $currentPage === 'roles' ? 'active' : '' ?>"><?= uiIcon('shield') ?><span>Roles & Permissions</span></a>
    </aside>

    <div class="admin-main">
        <?= renderFlash() ?>
