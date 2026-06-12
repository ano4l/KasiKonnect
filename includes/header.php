<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$_currentUser = currentUser();
$_unread      = isLoggedIn() ? unreadMessageCount() : 0;
$_currentPage = basename($_SERVER['SCRIPT_NAME']);
$_navClass = function (array $pages) use ($_currentPage): string {
    return in_array($_currentPage, $pages, true) ? 'active' : '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? SITE_NAME) ?> - KasiKonnect</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=20260612-design-language">
</head>
<body>

<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?= BASE_URL ?>/" class="navbar-brand">
            <span class="brand-icon">K</span> KasiKonnect
        </a>

        <?php if (isLoggedIn()): ?>
            <form class="nav-search" action="<?= BASE_URL ?>/browse.php" method="GET">
                <span class="search-prefix"><?= uiIcon('search') ?></span>
                <input type="search" name="q" placeholder="Search campus deals" aria-label="Search campus deals">
            </form>
        <?php endif; ?>

        <?php if (isLoggedIn()): ?>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="navLinks">
                <span></span><span></span>
            </button>
        <?php endif; ?>

        <nav class="nav-links <?= isLoggedIn() ? 'app-nav' : 'public-nav' ?>" id="navLinks">
            <?php if (isLoggedIn()): ?>
                <div class="nav-primary">
                    <a href="<?= BASE_URL ?>/" class="<?= $_navClass(['index.php']) ?>"><?= uiIcon('store') ?><span>Marketplace</span></a>
                    <a href="<?= BASE_URL ?>/browse.php" class="<?= $_navClass(['browse.php', 'listing.php']) ?>"><?= uiIcon('layout-grid') ?><span>Listings</span></a>
                    <a href="<?= BASE_URL ?>/bartering.php" class="<?= $_navClass(['bartering.php']) ?>"><?= uiIcon('repeat-2') ?><span>Bartering</span></a>
                    <a href="<?= BASE_URL ?>/create-listing.php" class="<?= $_navClass(['create-listing.php', 'edit-listing.php']) ?>"><?= uiIcon('plus') ?><span>Create</span></a>
                    <a href="<?= BASE_URL ?>/offers.php" class="<?= $_navClass(['offers.php', 'make-offer.php']) ?>"><?= uiIcon('hand-coins') ?><span>Offers</span></a>
                    <a href="<?= BASE_URL ?>/inbox.php" class="<?= $_navClass(['inbox.php', 'conversation.php']) ?>">
                        <?= uiIcon('inbox') ?><span>Inbox</span><?php if ($_unread > 0): ?><span class="badge-count"><?= $_unread ?></span><?php endif; ?>
                    </a>
                </div>
                <div class="nav-user">
                    <a href="<?= BASE_URL ?>/profile.php" class="nav-avatar" title="<?= e($_currentUser['username']) ?>">
                        <?= uiIcon('circle-user-round') ?>
                        <?= e($_currentUser['username']) ?>
                    </a>
                    <?php if (hasPermission('view_admin_dashboard')): ?>
                        <a href="<?= BASE_URL ?>/admin/" class="btn btn-sm btn-accent"><?= uiIcon('shield') ?><span>Admin</span></a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline"><?= uiIcon('log-out') ?><span>Logout</span></a>
                </div>
            <?php else: ?>
                <div class="nav-primary public-actions">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-sm btn-outline <?= $_navClass(['login.php']) ?>"><?= uiIcon('log-in') ?><span>Sign in</span></a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-sm btn-primary <?= $_navClass(['register.php']) ?>"><?= uiIcon('user-plus') ?><span>Register</span></a>
                </div>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main-content">
    <div class="container <?= e($mainContainerClass ?? '') ?>">
        <?= renderFlash() ?>
