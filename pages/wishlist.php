<?php
/**
 * NØVA Fashion Wear — Wishlist
 * File: pages/wishlist.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'My Wishlist — NØVA Fashion Wear';

if (!isLoggedIn()) {
    redirect(BASE_URL . '/auth/login.php?redirect=wishlist.php');
}

$user = getCurrentUser();
$userId = (int)$user['id'];
$db = Database::getInstance();

$items = [];
try {
    $wishlist = $db->fetchOne('SELECT id FROM wishlists WHERE user_id = :uid LIMIT 1', [':uid' => $userId]);
    if ($wishlist) {
        $items = $db->fetchAll(
            'SELECT p.*, c.name AS category_name,
                    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
               FROM wishlist_items wi
               JOIN products p ON p.id = wi.product_id
               JOIN categories c ON c.id = p.category_id
              WHERE wi.wishlist_id = :wid
              ORDER BY wi.id DESC',
            [':wid' => $wishlist['id']]
        );
    }
} catch (\Throwable $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 80vh;">
    
    <div class="mb-4 pb-2 border-bottom border-secondary border-opacity-25">
        <h1 class="h2 text-white mb-1" style="font-family: 'Cinzel', serif;">My Wishlist</h1>
        <p class="text-muted small mb-0">Your saved archive of bespoke NØVA pieces.</p>
    </div>

    <?php if (empty($items)): ?>
        <div class="text-center py-5 rounded border border-secondary border-opacity-25 my-4" style="background-color: #101010;">
            <i class="far fa-heart fa-4x text-muted mb-3" style="color: #333 !important;"></i>
            <h3 class="text-white mb-2" style="font-family: 'Cinzel', serif;">Your Wishlist Is Empty</h3>
            <p class="text-muted mb-4">You haven't saved any garments yet. Explore our current season drops.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn px-4 py-2 text-uppercase fw-semibold" style="background-color: #D6A33C; color: #080808;">
                Explore Catalog
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php 
            foreach ($items as $prod): 
                $imgUrl = getProductImageUrl($prod['primary_image'] ?? '', $prod['slug'] ?? '');
            ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 border-secondary border-opacity-25 rounded overflow-hidden" style="background-color: #121212;">
                        <div class="position-relative overflow-hidden" style="height: 300px; background-color: #181818;">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" class="w-100 h-100 object-fit-cover">
                            </a>
                            <button class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 rounded-circle btn-wishlist-toggle" data-product-id="<?= $prod['id'] ?>" title="Remove">
                                <i class="fas fa-trash-can"></i>
                            </button>
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <span class="text-muted small text-uppercase mb-1"><?= htmlspecialchars($prod['category_name']) ?></span>
                            <h6 class="card-title mb-2">
                                <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="text-white text-decoration-none">
                                    <?= htmlspecialchars($prod['name']) ?>
                                </a>
                            </h6>
                            <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                                <span class="fw-bold" style="color: #D6A33C;"><?= formatPrice($prod['sale_price'] ?? $prod['base_price']) ?></span>
                                <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="btn btn-sm text-uppercase" style="background: rgba(214,163,60,0.15); color: #D6A33C; border: 1px solid rgba(214,163,60,0.3);">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
