<?php
/**
 * NØVA Admin — HTML Head + Top Navbar
 * Variables expected:
 *   $pageTitle   — page title (e.g. "Dashboard")
 *   $breadcrumbs — array of ['label' => '...', 'url' => '...'] (last item = current)
 */
$pageTitle   = $pageTitle   ?? 'Admin Panel';
$breadcrumbs = $breadcrumbs ?? [];

$adminName   = 'Admin';
$adminInitials = 'AD';
if (isset($_SESSION['user_first_name'])) {
    $adminName     = htmlspecialchars($_SESSION['user_first_name'] . ' ' . ($_SESSION['user_last_name'] ?? ''));
    $adminInitials = strtoupper(substr($_SESSION['user_first_name'], 0, 1) . substr($_SESSION['user_last_name'] ?? '', 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — NØVA Admin</title>
    <meta name="robots" content="noindex, nofollow">

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?= (defined('BASE_URL') ? BASE_URL : '') ?>/admin/assets/css/admin.css">

    <script>
        (function() {
            const savedTheme = localStorage.getItem('nova_admin_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    <style>
        body { font-family: 'Inter', 'Segoe UI', sans-serif; }
    </style>
</head>
<body>

<div class="admin-wrapper">

<?php include_once __DIR__ . '/admin_sidebar.php'; ?>

<div class="admin-main" id="adminMain">

    <!-- Top Navbar -->
    <header class="admin-topbar">

        <!-- Sidebar Toggle -->
        <button class="topbar-toggle" id="sidebarToggle" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Breadcrumb -->
        <div class="topbar-breadcrumb d-none d-md-flex align-items-center gap-2">
            <a href="/admin/dashboard.php" style="color:var(--text-muted);text-decoration:none;">
                <i class="fas fa-home"></i>
            </a>
            <?php foreach ($breadcrumbs as $i => $crumb): ?>
                <i class="fas fa-chevron-right" style="font-size:10px;color:var(--border-color)"></i>
                <?php if ($i === array_key_last($breadcrumbs)): ?>
                    <span class="current-page"><?= htmlspecialchars($crumb['label']) ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($crumb['url']) ?>" style="color:var(--text-muted);text-decoration:none;">
                        <?= htmlspecialchars($crumb['label']) ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="topbar-actions ms-auto">

            <!-- Dark / Light Mode Toggle -->
            <button class="topbar-btn" id="adminThemeToggle" title="Toggle Dark / Light Mode" aria-label="Toggle Dark / Light Mode">
                <i class="fas fa-moon theme-moon-icon"></i>
                <i class="fas fa-sun theme-sun-icon d-none" style="color: var(--gold);"></i>
            </button>

            <!-- Search -->
            <a href="#" class="topbar-btn" title="Search">
                <i class="fas fa-search"></i>
            </a>

            <!-- Notifications -->
            <div class="dropdown">
                <button class="topbar-btn" data-bs-toggle="dropdown" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notif-badge">3</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow" style="width:300px;border-radius:12px;border:1px solid var(--border-color);">
                    <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);font-weight:700;font-size:13px;">
                        Notifications <span class="badge bg-danger ms-1">3</span>
                    </div>
                    <a href="/admin/orders/index.php" class="dropdown-item d-flex gap-10 py-2 px-3" style="border-bottom:1px solid var(--border-color);">
                        <div class="stat-icon blue" style="width:36px;height:36px;border-radius:8px;font-size:14px;flex-shrink:0;">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div>
                            <div style="font-size:12px;font-weight:600;">2 new orders received</div>
                            <div style="font-size:11px;color:var(--text-muted);">5 minutes ago</div>
                        </div>
                    </a>
                    <a href="/admin/inventory/index.php" class="dropdown-item d-flex gap-10 py-2 px-3" style="border-bottom:1px solid var(--border-color);">
                        <div class="stat-icon red" style="width:36px;height:36px;border-radius:8px;font-size:14px;flex-shrink:0;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <div style="font-size:12px;font-weight:600;">5 products low on stock</div>
                            <div style="font-size:11px;color:var(--text-muted);">1 hour ago</div>
                        </div>
                    </a>
                    <a href="/admin/customers/index.php" class="dropdown-item d-flex gap-10 py-2 px-3">
                        <div class="stat-icon green" style="width:36px;height:36px;border-radius:8px;font-size:14px;flex-shrink:0;">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <div style="font-size:12px;font-weight:600;">1 new customer registered</div>
                            <div style="font-size:11px;color:var(--text-muted);">3 hours ago</div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="topbar-divider"></div>

            <!-- Profile Dropdown -->
            <div class="dropdown">
                <div class="topbar-profile" data-bs-toggle="dropdown">
                    <div class="topbar-avatar"><?= $adminInitials ?></div>
                    <div class="d-none d-sm-block">
                        <div class="topbar-name"><?= $adminName ?></div>
                        <div class="topbar-role">Administrator</div>
                    </div>
                    <i class="fas fa-chevron-down" style="font-size:11px;color:var(--text-muted);margin-left:4px;"></i>
                </div>
                <div class="dropdown-menu dropdown-menu-end shadow" style="border-radius:12px;border:1px solid var(--border-color);min-width:180px;">
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="/admin/settings.php">
                        <i class="fas fa-user-circle" style="color:var(--gold);width:18px;"></i> My Profile
                    </a>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="/admin/settings.php">
                        <i class="fas fa-cog" style="color:var(--gold);width:18px;"></i> Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="/auth/logout.php"
                       onclick="return confirm('Log out of admin panel?')">
                        <i class="fas fa-sign-out-alt" style="width:18px;"></i> Logout
                    </a>
                </div>
            </div>

        </div>
    </header>

    <!-- Page Content starts here — admin_footer.php closes it -->
    <main class="admin-content">
