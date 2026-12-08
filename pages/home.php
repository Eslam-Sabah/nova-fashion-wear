<?php
/**
 * NØVA Fashion Wear — Homepage
 * File: pages/home.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Home — Be Different';

// Fetch Featured Products from DB
$featuredProducts = [];
$categories = [];
try {
    $db = Database::getInstance();
    $featuredProducts = $db->fetchAll(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
           FROM products p
           JOIN categories c ON c.id = p.category_id
          WHERE p.is_active = 1 AND p.is_featured = 1
          ORDER BY p.id DESC
          LIMIT 8'
    );
    
    // If no featured flag set, just fetch latest 8
    if (empty($featuredProducts)) {
        $featuredProducts = $db->fetchAll(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.is_active = 1
              ORDER BY p.id DESC
              LIMIT 8'
        );
    }

    $categories = $db->fetchAll(
        'SELECT c.*, COUNT(p.id) AS product_count 
           FROM categories c 
      LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
          WHERE c.is_active = 1 
       GROUP BY c.id 
       ORDER BY c.sort_order ASC 
          LIMIT 6'
    );
} catch (\Throwable $e) {
    error_log('[NOVA HOME] DB Query error: ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
     HERO SECTION
============================================================ -->
<section class="nova-hero position-relative d-flex align-items-center text-center overflow-hidden" 
         style="min-height: 90vh; background: radial-gradient(circle at center, #1c1c1c 0%, #080808 85%); border-bottom: 1px solid #1f1f1f;">
    <div class="position-absolute w-100 h-100 top-0 start-0" style="opacity: 0.05; background-image: radial-gradient(#D6A33C 1px, transparent 1px); background-size: 32px 32px;"></div>
    
    <div class="container position-relative py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <span class="badge rounded-pill px-3 py-2 text-uppercase mb-3" 
                      style="background: rgba(214, 163, 60, 0.12); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.3); letter-spacing: 2px;">
                    Autunno / Inverno 2026 Collection
                </span>

                <h1 class="display-2 fw-bold text-white mb-3" style="font-family: 'Cinzel', serif; letter-spacing: 4px;">
                    NØ<span style="color: #D6A33C;">VA</span> FASHION WEAR
                </h1>

                <p class="fs-4 text-muted mb-4 font-monospace" style="color: #C5C7CB !important; letter-spacing: 6px; text-transform: uppercase;">
                    — Be Different —
                </p>

                <p class="lead text-secondary mx-auto mb-5" style="max-width: 650px; font-size: 1.15rem; line-height: 1.8;">
                    Elegance sculpted in monochrome and gold. Premium streetwear and contemporary tailoring designed for the bold individual who refuses to conform.
                </p>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>/shop.php" class="btn btn-lg px-5 py-3 fw-semibold text-uppercase" 
                       style="background-color: #D6A33C; color: #080808; letter-spacing: 2px; border: none; box-shadow: 0 4px 20px rgba(214, 163, 60, 0.35);">
                        Explore Shop <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                    <a href="#featured-collection" class="btn btn-lg px-4 py-3 fw-semibold text-uppercase" 
                       style="background: transparent; color: #F5F1E9; border: 1px solid #333333; letter-spacing: 1.5px;">
                        New Arrivals
                    </a>
                </div>

                <!-- Trust Badges -->
                <div class="row pt-5 mt-4 border-top border-secondary border-opacity-25 text-center g-4">
                    <div class="col-4">
                        <div class="text-white fw-bold fs-5 font-monospace">100%</div>
                        <div class="text-muted small text-uppercase" style="letter-spacing: 1px;">Luxury Fabrics</div>
                    </div>
                    <div class="col-4">
                        <div class="text-white fw-bold fs-5 font-monospace">FREE</div>
                        <div class="text-muted small text-uppercase" style="letter-spacing: 1px;">Express Shipping</div>
                    </div>
                    <div class="col-4">
                        <div class="text-white fw-bold fs-5 font-monospace">30 DAYS</div>
                        <div class="text-muted small text-uppercase" style="letter-spacing: 1px;">Effortless Return</div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     FEATURED CATEGORIES
============================================================ -->
<section class="py-5" style="background-color: #0b0b0b;">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase small fw-semibold" style="color: #D6A33C; letter-spacing: 2px;">Curated Selections</span>
            <h2 class="text-white mt-1" style="font-family: 'Cinzel', serif; letter-spacing: 2px;">Shop By Category</h2>
            <div class="mx-auto mt-2" style="width: 60px; height: 2px; background: #D6A33C;"></div>
        </div>

        <div class="row g-4">
            <?php 
            $catPlaceholders = [
                'mens-tops' => 'https://images.unsplash.com/photo-1617137984095-74e4e5e3613f?w=600&auto=format&fit=crop&q=80',
                'mens-bottoms' => 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?w=600&auto=format&fit=crop&q=80',
                'womens-tops' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=600&auto=format&fit=crop&q=80',
                'womens-bottoms' => 'https://images.unsplash.com/photo-1509631179647-0177331693ae?w=600&auto=format&fit=crop&q=80',
                'outerwear' => 'https://images.unsplash.com/photo-1544441893-675973e31985?w=600&auto=format&fit=crop&q=80',
                'accessories' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80',
            ];

            if (!empty($categories)):
                foreach ($categories as $cat): 
                    $catImg = !empty($cat['image']) ? UPLOADS_URL . '/categories/' . $cat['image'] : ($catPlaceholders[$cat['slug']] ?? 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=600&auto=format&fit=crop&q=80');
            ?>
                <div class="col-md-4 col-sm-6">
                    <a href="<?= BASE_URL ?>/category.php?slug=<?= urlencode($cat['slug']) ?>" class="text-decoration-none group">
                        <div class="position-relative overflow-hidden rounded border border-secondary border-opacity-25 shadow-sm" style="height: 320px; background-color: #141414;">
                            <img src="<?= htmlspecialchars($catImg) ?>" alt="<?= htmlspecialchars($cat['name']) ?>" class="w-100 h-100 object-fit-cover transition-transform" style="transition: transform 0.6s ease; filter: brightness(0.75);">
                            
                            <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-end p-4" style="background: linear-gradient(to top, rgba(8,8,8,0.9) 0%, rgba(8,8,8,0.2) 60%, transparent 100%);">
                                <span class="badge align-self-start mb-2 px-2 py-1 text-uppercase" style="background: rgba(214, 163, 60, 0.2); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.4); font-size: 0.7rem;">
                                    <?= (int)($cat['product_count'] ?? 0) ?> Items
                                </span>
                                <h4 class="text-white mb-1" style="font-family: 'Cinzel', serif; letter-spacing: 1px;">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </h4>
                                <span class="text-muted small text-uppercase" style="letter-spacing: 1px;">
                                    Discover Collection <i class="fas fa-chevron-right ms-1 text-warning"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; else: ?>
                <div class="col-12 text-center text-muted py-4">No categories found. Run database seed to populate.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     FEATURED PRODUCTS SECTION
============================================================ -->
<section id="featured-collection" class="py-5" style="background-color: #080808;">
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-5">
            <div>
                <span class="text-uppercase small fw-semibold" style="color: #D6A33C; letter-spacing: 2px;">Handcrafted Essentials</span>
                <h2 class="text-white mt-1 mb-0" style="font-family: 'Cinzel', serif; letter-spacing: 2px;">Featured Products</h2>
            </div>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline-warning text-uppercase small px-4 py-2 mt-3 mt-sm-0" style="border-color: #D6A33C; color: #D6A33C; letter-spacing: 1px;">
                View All Catalog <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php 
            if (!empty($featuredProducts)):
                foreach ($featuredProducts as $prod): 
                    $imgUrl = getProductImageUrl($prod['primary_image'] ?? '', $prod['slug'] ?? '');
            ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card h-100 border-secondary border-opacity-25 rounded overflow-hidden" style="background-color: #121212;">
                        
                        <!-- Badges & Image -->
                        <div class="position-relative overflow-hidden" style="height: 320px; background-color: #181818;">
                            <?php if (!empty($prod['sale_price'])): ?>
                                <span class="badge position-absolute top-0 start-0 m-2 px-2 py-1 text-uppercase" style="background: #dc3545; color: #fff; font-size: 0.7rem; z-index: 2;">
                                    Sale
                                </span>
                            <?php elseif ($prod['is_featured']): ?>
                                <span class="badge position-absolute top-0 start-0 m-2 px-2 py-1 text-uppercase" style="background: #D6A33C; color: #080808; font-size: 0.7rem; z-index: 2;">
                                    Featured
                                </span>
                            <?php endif; ?>

                            <!-- Wishlist Toggle -->
                            <button class="btn btn-sm position-absolute top-0 end-0 m-2 rounded-circle d-flex align-items-center justify-content-center btn-wishlist-toggle" 
                                    data-product-id="<?= $prod['id'] ?>" 
                                    style="width: 34px; height: 34px; background: rgba(8,8,8,0.7); border: 1px solid #333; color: #C5C7CB; z-index: 2;"
                                    title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>

                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($imgUrl) ?>" 
                                     alt="<?= htmlspecialchars($prod['name']) ?>" 
                                     class="w-100 h-100 object-fit-cover" 
                                     style="transition: transform 0.5s ease;"
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80';">
                            </a>
                        </div>

                        <!-- Card Body -->
                        <div class="card-body p-3 d-flex flex-column">
                            <span class="text-muted small text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">
                                <?= htmlspecialchars($prod['category_name']) ?>
                            </span>

                            <h5 class="card-title mb-2 fs-6">
                                <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="text-white text-decoration-none">
                                    <?= htmlspecialchars($prod['name']) ?>
                                </a>
                            </h5>

                            <!-- Prices -->
                            <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if (!empty($prod['sale_price'])): ?>
                                        <span class="fw-bold fs-5" style="color: #D6A33C;"><?= formatPrice($prod['sale_price']) ?></span>
                                        <span class="text-muted text-decoration-line-through small ms-1"><?= formatPrice($prod['base_price']) ?></span>
                                    <?php else: ?>
                                        <span class="fw-bold fs-5 text-white"><?= formatPrice($prod['base_price']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="btn btn-sm px-3 fw-semibold text-uppercase btn-view" style="background-color: #D6A33C; color: #080808; border: 1px solid #D6A33C; font-weight: 700;">
                                    View <i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="col-12 text-center text-muted py-5">
                    No products found. Please run the database setup script to seed catalog data.
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     EDITORIAL PROMO / BRAND STORY
============================================================ -->
<section class="py-5 text-white position-relative overflow-hidden" style="background: linear-gradient(135deg, #111111 0%, #1a150c 100%); border-top: 1px solid #222; border-bottom: 1px solid #222;">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="text-uppercase small fw-semibold" style="color: #D6A33C; letter-spacing: 2px;">The Philosophy</span>
                <h2 class="display-5 fw-bold text-white mb-4" style="font-family: 'Cinzel', serif;">
                    Designed For Those Who Wear The Difference.
                </h2>
                <p class="text-secondary lead fs-6 mb-4" style="line-height: 1.8;">
                    NØVA is not merely a label; it is a declaration. Born from an uncompromising desire to break away from fast fashion homogeneity, we craft timeless statement garments built on bespoke fits, durable architectural lines, and heavyweight textiles.
                </p>
                <div class="d-flex gap-4 mb-4">
                    <div>
                        <div class="fs-4 fw-bold" style="color: #D6A33C;">2026</div>
                        <div class="text-muted small text-uppercase">Collection Premier</div>
                    </div>
                    <div class="vr bg-secondary"></div>
                    <div>
                        <div class="fs-4 fw-bold text-white">Ethical</div>
                        <div class="text-muted small text-uppercase">Conscious Sourcing</div>
                    </div>
                    <div class="vr bg-secondary"></div>
                    <div>
                        <div class="fs-4 fw-bold text-white">Limited</div>
                        <div class="text-muted small text-uppercase">Seasonal Batches</div>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/shop.php" class="btn px-4 py-2 text-uppercase fw-semibold" style="background: #D6A33C; color: #080808; letter-spacing: 1px;">
                    Explore Brand Vision
                </a>
            </div>
            
            <div class="col-lg-6">
                <div class="position-relative p-3 rounded" style="border: 1px solid rgba(214, 163, 60, 0.3); background: rgba(0,0,0,0.4);">
                    <img src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=800&auto=format&fit=crop&q=80" alt="NØVA Fashion Identity" class="img-fluid rounded shadow-lg w-100" style="filter: contrast(1.1) grayscale(20%);">
                    <div class="position-absolute bottom-0 end-0 m-4 p-3 rounded text-end" style="background: rgba(8,8,8,0.85); border: 1px solid #333; backdrop-filter: blur(5px);">
                        <div class="text-warning small text-uppercase letter-spacing-1">Signature Cut</div>
                        <div class="text-white fw-bold">Oversized Structured Silhouette</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     NEWSLETTER SECTION
============================================================ -->
<section class="py-5 text-center" style="background-color: #080808;">
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <i class="far fa-envelope-open fa-2x mb-3" style="color: #D6A33C;"></i>
                <h3 class="text-white mb-2" style="font-family: 'Cinzel', serif; letter-spacing: 2px;">Join The Inner Circle</h3>
                <p class="text-muted small mb-4">Be the first to access private drops, seasonal lookbooks, and 10% off your inaugural order with code <strong>NOVA10</strong>.</p>
                
                <form class="d-flex gap-2" action="<?= BASE_URL ?>/api/newsletter.php" method="POST">
                    <?= csrfField() ?>
                    <input type="email" name="email" class="form-control bg-dark text-white border-secondary px-3 py-2" placeholder="Enter your email" required>
                    <button type="submit" class="btn fw-semibold text-uppercase px-4 text-nowrap" style="background: #D6A33C; color: #080808; letter-spacing: 1px;">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
