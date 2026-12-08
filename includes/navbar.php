<?php
/**
 * NØVA Fashion Wear — Responsive Navbar
 * File: includes/navbar.php
 *
 * Requires: config/config.php loaded (BASE_URL, ASSETS_URL, helper functions)
 */
$cartCount = getCartCount();
$user      = getCurrentUser();

// Build categories dropdown from DB (cached for performance)
$categories = [];
try {
    $db         = Database::getInstance();
    $categories = $db->fetchAll(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 AND parent_id IS NULL ORDER BY sort_order ASC'
    );
} catch (\Throwable $e) {
    $categories = [];
}
?>
<!-- ============================================================
     TOP ANNOUNCEMENT BAR
============================================================ -->
<div class="nova-top-bar py-1 text-center position-relative d-flex align-items-center justify-content-center" id="novaTopBar" style="background: linear-gradient(90deg, #121216 0%, #1a1710 50%, #121216 100%); border-bottom: 1px solid rgba(214, 163, 60, 0.25); font-size: 0.8rem; z-index: 1031;">
    <div class="container d-flex align-items-center justify-content-center gap-3">
        <span class="text-white">
            <i class="fas fa-sparkles text-warning me-1"></i> 
            عرض خاص: كود الخصم <strong class="badge bg-warning text-dark px-2 py-1 mx-1" style="font-weight: 800; letter-spacing: 1px;">NOVA20</strong> يمنحك خصم 20% فوراً!
            <span class="d-none d-md-inline ms-2 text-secondary">| 🚚 شحن مجاني لجميع الطلبات فوق $150</span>
        </span>
        <button type="button" class="btn btn-sm text-secondary p-0 ms-2" onclick="document.getElementById('novaTopBar').style.display='none';" aria-label="Close" title="إغلاق" style="line-height: 1;">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<!-- ============================================================
     NAVBAR
============================================================ -->
<nav class="navbar navbar-expand-lg nova-navbar sticky-top" id="novaNavbar">
    <div class="container">

        <!-- Brand Logo -->
        <a class="navbar-brand nova-logo-text" href="<?= BASE_URL ?>/index.php">
            NØ<span class="nova-gold">VA</span>
        </a>

        <!-- Mobile Right-Side Icons (visible on xs/sm before toggler) -->
        <div class="d-flex d-lg-none align-items-center gap-2 ms-auto me-2">
            <!-- Theme Toggle Mobile -->
            <button class="btn btn-sm btn-theme-toggle p-2 rounded-circle" type="button" aria-label="Toggle Mode" title="تغيير مظهر الشاشة / Toggle Mode" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #D6A33C; background: rgba(214, 163, 60, 0.15);">
                <i class="fas fa-sun text-warning store-theme-sun fa-lg"></i>
                <i class="fas fa-moon text-info store-theme-moon d-none fa-lg"></i>
            </button>

            <!-- Cart -->
            <a href="<?= BASE_URL ?>/cart.php" class="nova-icon-btn position-relative" aria-label="Cart">
                <i class="fas fa-bag-shopping fa-lg"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="nova-badge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Hamburger Toggler -->
        <button class="navbar-toggler border-0 text-white"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#novaNavCollapse"
                aria-controls="novaNavCollapse"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <i class="fas fa-bars fa-lg"></i>
        </button>

        <!-- Collapsible Nav -->
        <div class="collapse navbar-collapse" id="novaNavCollapse">

            <!-- Primary Nav Links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'nova-nav-active' : '' ?>"
                       href="<?= BASE_URL ?>/index.php">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/shop.php">Shop</a>
                </li>

                <!-- Categories Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle"
                       href="#"
                       id="categoriesDropdown"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">
                        Categories
                    </a>
                    <ul class="dropdown-menu nova-dropdown" aria-labelledby="categoriesDropdown">
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <a class="dropdown-item nova-dropdown-item"
                                   href="<?= BASE_URL ?>/shop.php?category=<?= urlencode($cat['slug']) ?>">
                                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($categories)): ?>
                            <li><span class="dropdown-item text-muted">No categories found</span></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li>
                            <a class="dropdown-item nova-dropdown-item nova-gold fw-semibold"
                               href="<?= BASE_URL ?>/shop.php">
                                <i class="fas fa-th me-1"></i> View All
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/shop.php?featured=1">New Arrivals</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/shop.php?sale=1">
                        Sale <span class="badge nova-badge-sale ms-1">SALE</span>
                    </a>
                </li>

            </ul>

            <!-- Search Bar with Live Instant Autocomplete -->
            <form class="d-flex me-3 nova-search-form position-relative"
                  action="<?= BASE_URL ?>/shop.php"
                  method="GET"
                  role="search">
                <div class="input-group">
                    <input class="form-control nova-search-input"
                           type="search"
                           name="q"
                           id="globalSearchInput"
                           placeholder="Search products…"
                           aria-label="Search"
                           autocomplete="off"
                           value="<?= htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn nova-search-btn" type="submit" aria-label="Submit search">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <!-- Live Search Results Dropdown -->
                <div id="liveSearchResults" class="position-absolute start-0 end-0 rounded shadow-lg overflow-hidden d-none" 
                     style="top: 100%; margin-top: 6px; z-index: 1050; max-height: 380px; overflow-y: auto;">
                </div>
            </form>

            <!-- Right-Side Icon Buttons (desktop only) -->
            <div class="d-none d-lg-flex align-items-center gap-2">

                <!-- Prominent Theme Toggle Desktop -->
                <button class="btn btn-sm btn-theme-toggle d-flex align-items-center gap-2 px-3 py-1 rounded-pill" 
                        type="button" 
                        aria-label="Toggle Mode" 
                        title="تغيير مظهر الشاشة / Toggle Mode"
                        style="border: 2px solid #D6A33C; background: rgba(214, 163, 60, 0.15); color: #D6A33C; font-weight: 700; font-size: 0.8rem; box-shadow: 0 0 10px rgba(214, 163, 60, 0.25);">
                    <i class="fas fa-sun text-warning store-theme-sun fa-lg"></i>
                    <i class="fas fa-moon text-info store-theme-moon d-none fa-lg"></i>
                    <span class="store-theme-text fw-bold">الوضع الفاتح</span>
                </button>

                <!-- Wishlist -->
                <a href="<?= BASE_URL ?>/account/wishlist.php"
                   class="nova-icon-btn"
                   aria-label="Wishlist"
                   title="My Wishlist">
                    <i class="far fa-heart fa-lg"></i>
                </a>

                <!-- Cart -->
                <a href="<?= BASE_URL ?>/cart.php"
                   class="nova-icon-btn position-relative"
                   aria-label="Shopping cart"
                   title="Shopping Cart">
                    <i class="fas fa-bag-shopping fa-lg"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="nova-badge" id="cartBadge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                    <?php else: ?>
                        <span class="nova-badge d-none" id="cartBadge">0</span>
                    <?php endif; ?>
                </a>

                <!-- User Dropdown -->
                <?php if ($user): ?>
                    <div class="dropdown">
                        <button class="nova-icon-btn dropdown-toggle d-flex align-items-center gap-2"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-label="My account">
                            <?php if (!empty($user['avatar'])): ?>
                                <img src="<?= UPLOADS_URL . '/' . htmlspecialchars($user['avatar'], ENT_QUOTES) ?>"
                                     class="rounded-circle nova-avatar-sm"
                                     width="28" height="28"
                                     alt="<?= htmlspecialchars($user['first_name'], ENT_QUOTES) ?>">
                            <?php else: ?>
                                <i class="fas fa-user-circle fa-lg"></i>
                            <?php endif; ?>
                            <span class="nova-username d-none d-xl-inline">
                                <?= htmlspecialchars($user['first_name'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end nova-dropdown">
                            <li>
                                <span class="dropdown-item-text text-muted small">
                                    <?= htmlspecialchars($user['first_name'] . ' ' . ($user['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider border-secondary"></li>
                            <li>
                                <a class="dropdown-item nova-dropdown-item" href="<?= BASE_URL ?>/account/dashboard.php">
                                    <i class="fas fa-gauge-high me-2"></i> Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item nova-dropdown-item" href="<?= BASE_URL ?>/account/orders.php">
                                    <i class="fas fa-box me-2"></i> My Orders
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item nova-dropdown-item" href="<?= BASE_URL ?>/account/wishlist.php">
                                    <i class="far fa-heart me-2"></i> Wishlist
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item nova-dropdown-item" href="<?= BASE_URL ?>/account/profile.php">
                                    <i class="fas fa-user-pen me-2"></i> Profile
                                </a>
                            </li>
                            <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider border-secondary"></li>
                                <li>
                                    <a class="dropdown-item nova-dropdown-item nova-gold" href="<?= BASE_URL ?>/admin/dashboard.php">
                                        <i class="fas fa-shield-halved me-2"></i> Admin Panel
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider border-secondary"></li>
                            <li>
                                <a class="dropdown-item nova-dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                                    <i class="fas fa-right-from-bracket me-2"></i> Sign Out
                                </a>
                            </li>
                        </ul>
                    </div>

                <?php else: ?>
                    <!-- Guest: Show login / register buttons -->
                    <a href="<?= BASE_URL ?>/auth/login.php"
                       class="btn btn-sm nova-btn-outline-gold ms-1">
                        Sign In
                    </a>
                    <a href="<?= BASE_URL ?>/auth/register.php"
                       class="btn btn-sm nova-btn-gold ms-1">
                        Register
                    </a>
                <?php endif; ?>

            </div><!-- /d-none d-lg-flex -->

            <!-- Mobile-only user links (shown inside collapsed menu) -->
            <div class="d-lg-none mt-3 pt-3 border-top border-secondary">
                <?php if ($user): ?>
                    <div class="mb-2 small text-muted">
                        Signed in as <strong class="text-white"><?= htmlspecialchars($user['first_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <a href="<?= BASE_URL ?>/account/dashboard.php" class="btn btn-sm nova-btn-outline-gold w-100 mb-2">My Account</a>
                    <a href="<?= BASE_URL ?>/auth/logout.php"       class="btn btn-sm btn-outline-danger w-100">Sign Out</a>
                <?php else: ?>
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL ?>/auth/login.php"    class="btn btn-sm nova-btn-outline-gold flex-fill">Sign In</a>
                        <a href="<?= BASE_URL ?>/auth/register.php"  class="btn btn-sm nova-btn-gold flex-fill">Register</a>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /#novaNavCollapse -->
    </div><!-- /.container -->
</nav>

<!-- Flash messages rendered below navbar -->
<?php
$flashHtml = renderFlashMessages();
if ($flashHtml): ?>
<div class="container mt-3" id="flashContainer">
    <?= $flashHtml ?>
</div>
<?php endif; ?>
