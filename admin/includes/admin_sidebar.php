<?php
/**
 * NØVA Admin — Sidebar Include
 * Usage: include this file after starting a session and setting $pageTitle
 */

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

function isActive(string $page, string $dir = ''): string {
    global $currentPage, $currentDir;
    if ($dir && $dir === $currentDir) return ' active';
    if (!$dir && $page === $currentPage) return ' active';
    return '';
}

function navLink(string $href, string $icon, string $label, string $tooltip, string $page = '', string $dir = ''): string {
    $active = isActive($page, $dir);
    return <<<HTML
    <a href="{$href}" class="nav-link{$active}" data-tooltip="{$tooltip}">
        <i class="{$icon}"></i>
        <span class="nav-label">{$label}</span>
    </a>
HTML;
}
$adminBase = (defined('BASE_URL') ? BASE_URL : '') . '/admin';
$authBase  = (defined('BASE_URL') ? BASE_URL : '') . '/auth';
?>
<aside class="admin-sidebar" id="adminSidebar">

    <!-- Logo -->
    <a class="sidebar-logo" href="<?= $adminBase ?>/dashboard.php">
        <div class="sidebar-logo-icon">N</div>
        <div>
            <div class="logo-text">NØVA</div>
            <div class="logo-sub">Fashion Wear</div>
        </div>
    </a>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <div class="nav-section-title">Main</div>

        <?= navLink($adminBase . '/dashboard.php',   'fas fa-tachometer-alt', 'Dashboard',   'Dashboard',  'dashboard') ?>
        <?= navLink($adminBase . '/orders/index.php', 'fas fa-shopping-bag',  'Orders',      'Orders',     'index', 'orders') ?>

        <div class="nav-section-title">Catalog</div>

        <?= navLink($adminBase . '/products/index.php',    'fas fa-box-open',   'Products',   'Products',   'index', 'products') ?>
        <?= navLink($adminBase . '/categories/index.php',  'fas fa-tags',       'Categories', 'Categories', 'index', 'categories') ?>
        <?= navLink($adminBase . '/inventory/index.php',   'fas fa-warehouse',  'Inventory',  'Inventory',  'index', 'inventory') ?>

        <div class="nav-section-title">Commerce</div>

        <?= navLink($adminBase . '/customers/index.php',   'fas fa-users',      'Customers',  'Customers',  'index', 'customers') ?>
        <?= navLink($adminBase . '/coupons/index.php',     'fas fa-ticket-alt', 'Coupons',    'Coupons',    'index', 'coupons') ?>
        <?= navLink($adminBase . '/reports/index.php',     'fas fa-chart-line', 'Reports',    'Reports',    'index', 'reports') ?>

        <div class="nav-section-title">System</div>

        <?= navLink($adminBase . '/dashboard.php', 'fas fa-cog', 'Settings', 'Settings', 'settings') ?>

    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">
        <a href="<?= $authBase ?>/logout.php" class="nav-link" onclick="return confirm('Log out of admin panel?')">
            <i class="fas fa-sign-out-alt"></i>
            <span class="nav-label">Logout</span>
        </a>
    </div>

</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
