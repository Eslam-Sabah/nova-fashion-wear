<?php
/**
 * NØVA Fashion Wear — Product Detail Page
 * File: pages/product.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug) && isset($_GET['id'])) {
    // Lookup by ID fallback
    $id = (int)$_GET['id'];
} else {
    $id = null;
}

$db = Database::getInstance();
$product = null;

try {
    if ($id) {
        $product = $db->fetchOne(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug 
               FROM products p 
               JOIN categories c ON c.id = p.category_id 
              WHERE p.id = :id AND p.is_active = 1 LIMIT 1',
            [':id' => $id]
        );
    } else {
        $product = $db->fetchOne(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug 
               FROM products p 
               JOIN categories c ON c.id = p.category_id 
              WHERE p.slug = :slug AND p.is_active = 1 LIMIT 1',
            [':slug' => $slug]
        );
    }
} catch (\Throwable $e) {}

if (!$product) {
    redirect(BASE_URL . '/shop.php');
}

$productId = $product['id'];

// Fetch images
$images = [];
// Fetch variants (sizes and colors with stock)
$variants = [];
// Fetch reviews
$reviews = [];
// Related products
$related = [];

try {
    $images = $db->fetchAll(
        'SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, sort_order ASC',
        [':pid' => $productId]
    );

    $variants = $db->fetchAll(
        'SELECT pv.*, s.name AS size_name, s.sort_order, col.name AS color_name, col.hex_code 
           FROM product_variants pv
           JOIN sizes s ON s.id = pv.size_id
           JOIN colors col ON col.id = pv.color_id
          WHERE pv.product_id = :pid AND pv.is_active = 1 AND pv.stock_quantity > 0
          ORDER BY s.sort_order ASC, col.name ASC',
        [':pid' => $productId]
    );

    $reviews = $db->fetchAll(
        'SELECT r.*, u.first_name, u.last_name 
           FROM reviews r
           JOIN users u ON u.id = r.user_id
          WHERE r.product_id = :pid
          ORDER BY r.id DESC',
        [':pid' => $productId]
    );

    $related = $db->fetchAll(
        'SELECT p.*, c.name AS category_name,
                (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
           FROM products p
           JOIN categories c ON c.id = p.category_id
          WHERE p.category_id = :cid AND p.id != :pid AND p.is_active = 1
          LIMIT 4',
        [':cid' => $product['category_id'], ':pid' => $productId]
    );
} catch (\Throwable $e) {}

// Unique sizes & colors available
$availableSizes = [];
$availableColors = [];
$totalStock = 0;
foreach ($variants as $v) {
    $availableSizes[$v['size_id']] = ['id' => $v['size_id'], 'name' => $v['size_name']];
    $availableColors[$v['color_id']] = ['id' => $v['color_id'], 'name' => $v['color_name'], 'hex' => $v['hex_code']];
    $totalStock += (int)$v['stock_quantity'];
}

$pageTitle = htmlspecialchars($product['name']) . ' — NØVA Fashion Wear';
$mainImg = !empty($images) ? getProductImageUrl($images[0]['image_path'], $product['slug']) : getProductImageUrl('', $product['slug']);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 85vh;">
    
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/shop.php" class="text-muted text-decoration-none">Shop</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/category.php?slug=<?= urlencode($product['category_slug']) ?>" class="text-muted text-decoration-none"><?= htmlspecialchars($product['category_name']) ?></a></li>
            <li class="breadcrumb-item text-white active" aria-current="page"><?= htmlspecialchars($product['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-5">
        
        <!-- PRODUCT IMAGES (Left 6 cols) -->
        <div class="col-lg-6">
            <div class="position-relative rounded overflow-hidden border border-secondary border-opacity-25 mb-3" style="background: #141414; max-height: 580px;">
                <img id="mainProductImage" 
                     src="<?= htmlspecialchars($mainImg) ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>" 
                     class="w-100 h-100 object-fit-cover" 
                     style="min-height: 480px; max-height: 580px;"
                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80';">
                
                <?php if (!empty($product['sale_price'])): ?>
                    <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 text-uppercase fs-6" style="background: #dc3545; color: #fff;">
                        SALE
                    </span>
                <?php endif; ?>
            </div>

            <!-- Thumbnail carousel / strip -->
            <?php if (count($images) > 1): ?>
                <div class="d-flex gap-2 overflow-x-auto pb-2">
                    <?php foreach ($images as $idx => $img): 
                        $thumbUrl = getProductImageUrl($img['image_path'], $product['slug']);
                    ?>
                        <img src="<?= htmlspecialchars($thumbUrl) ?>" 
                             alt="Thumbnail" 
                             class="rounded border <?= $idx === 0 ? 'border-warning' : 'border-secondary' ?> object-fit-cover cursor-pointer product-thumb"
                             style="width: 80px; height: 80px; cursor: pointer; transition: 0.3s;"
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80';"
                             onclick="document.getElementById('mainProductImage').src = this.src; document.querySelectorAll('.product-thumb').forEach(el => el.classList.remove('border-warning')); this.classList.add('border-warning');">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- PRODUCT DETAILS & ORDER FORM (Right 6 cols) -->
        <div class="col-lg-6 text-white">
            <span class="badge text-uppercase mb-2 px-2 py-1" style="background: rgba(214, 163, 60, 0.15); color: #D6A33C; border: 1px solid rgba(214, 163, 60, 0.4);">
                <?= htmlspecialchars($product['category_name']) ?>
            </span>

            <h1 class="display-6 fw-bold mb-2" style="font-family: 'Cinzel', serif; letter-spacing: 1px;">
                <?= htmlspecialchars($product['name']) ?>
            </h1>

            <!-- Price -->
            <div class="d-flex align-items-center gap-3 mb-3">
                <?php if (!empty($product['sale_price'])): ?>
                    <span class="fs-2 fw-bold" style="color: #D6A33C;"><?= formatPrice($product['sale_price']) ?></span>
                    <span class="fs-4 text-muted text-decoration-line-through"><?= formatPrice($product['base_price']) ?></span>
                    <span class="badge bg-danger text-uppercase">Save <?= round((1 - ($product['sale_price'] / $product['base_price'])) * 100) ?>%</span>
                <?php else: ?>
                    <span class="fs-2 fw-bold text-white"><?= formatPrice($product['base_price']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Stock status -->
            <div class="mb-4">
                <?php if ($totalStock > 10): ?>
                    <span class="text-success small fw-semibold"><i class="fas fa-check-circle me-1"></i> In Stock (Ready to dispatch)</span>
                <?php elseif ($totalStock > 0): ?>
                    <span class="text-warning small fw-semibold"><i class="fas fa-triangle-exclamation me-1"></i> Low Stock — Only <?= $totalStock ?> left!</span>
                <?php else: ?>
                    <span class="text-danger small fw-semibold"><i class="fas fa-circle-xmark me-1"></i> Out of Stock</span>
                <?php endif; ?>
            </div>

            <!-- Short description -->
            <?php if (!empty($product['short_description'])): ?>
                <p class="text-secondary mb-4" style="line-height: 1.8;">
                    <?= nl2br(htmlspecialchars($product['short_description'])) ?>
                </p>
            <?php endif; ?>

            <hr class="border-secondary border-opacity-25 my-4">

            <!-- Order / Add to cart form -->
            <form id="addToCartForm" class="mb-4">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                <!-- Variants selection -->
                <script>
                    const productVariants = <?= json_encode($variants) ?>;
                </script>

                <!-- Sizes -->
                <?php if (!empty($availableSizes)): ?>
                    <div class="mb-3">
                        <label class="form-label text-muted small text-uppercase fw-semibold d-flex justify-content-between">
                            <span>Select Size</span>
                            <a href="#sizeGuideModal" data-bs-toggle="modal" class="text-decoration-none" style="color: #D6A33C; font-size: 0.75rem;">Size Guide</a>
                        </label>
                        <div class="d-flex flex-wrap gap-2" id="sizeSelectorGroup">
                            <?php foreach ($availableSizes as $sz): ?>
                                <input type="radio" class="btn-check" name="size_id" id="size_<?= $sz['id'] ?>" value="<?= $sz['id'] ?>" required>
                                <label class="btn btn-outline-secondary px-3 py-2 text-white border-secondary" for="size_<?= $sz['id'] ?>">
                                    <?= htmlspecialchars($sz['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Colors -->
                <?php if (!empty($availableColors)): ?>
                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase fw-semibold">Select Color</label>
                        <div class="d-flex flex-wrap gap-2" id="colorSelectorGroup">
                            <?php foreach ($availableColors as $col): ?>
                                <input type="radio" class="btn-check" name="color_id" id="color_<?= $col['id'] ?>" value="<?= $col['id'] ?>" required>
                                <label class="btn p-1 rounded-circle border border-2 border-secondary d-flex align-items-center justify-content-center" 
                                       for="color_<?= $col['id'] ?>" 
                                       style="width: 38px; height: 38px; background-color: <?= htmlspecialchars($col['hex']) ?>;"
                                       title="<?= htmlspecialchars($col['name']) ?>">
                                    <span class="visually-hidden"><?= htmlspecialchars($col['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quantity & Add to Cart row -->
                <div class="row g-3 align-items-center mb-4">
                    <div class="col-auto">
                        <label class="form-label text-muted small text-uppercase fw-semibold d-block">Quantity</label>
                        <div class="input-group" style="width: 130px;">
                            <button class="btn btn-outline-secondary text-white" type="button" onclick="let q = document.getElementById('cartQuantity'); if (q.value > 1) q.value--;">-</button>
                            <input type="number" id="cartQuantity" name="quantity" class="form-control text-center bg-dark text-white border-secondary" value="1" min="1" max="99">
                            <button class="btn btn-outline-secondary text-white" type="button" onclick="let q = document.getElementById('cartQuantity'); q.value++;">+</button>
                        </div>
                    </div>

                    <div class="col">
                        <label class="form-label text-muted small text-uppercase fw-semibold d-block">&nbsp;</label>
                        <button type="button" id="btnAddToCart" class="btn w-100 py-2 fw-semibold text-uppercase" 
                                style="background-color: #D6A33C; color: #080808; letter-spacing: 1px; border: none; height: 42px;">
                            <i class="fas fa-bag-shopping me-2"></i> Add To Cart
                        </button>
                    </div>

                    <div class="col-auto">
                        <label class="form-label text-muted small text-uppercase fw-semibold d-block">&nbsp;</label>
                        <button type="button" class="btn btn-outline-secondary rounded d-flex align-items-center justify-content-center btn-wishlist-toggle" 
                                data-product-id="<?= $product['id'] ?>" 
                                style="width: 42px; height: 42px; color: #C5C7CB;"
                                title="Wishlist">
                            <i class="far fa-heart fa-lg"></i>
                        </button>
                    </div>
                </div>
            </form>

            <div class="p-3 rounded border border-secondary border-opacity-25 small text-muted" style="background-color: #111111;">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="fas fa-truck text-warning"></i> Free worldwide express delivery on orders over $150.
                </div>
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-shield-halved text-warning"></i> Authentic NØVA piece with guaranteed serial certificate.
                </div>
            </div>

        </div>
    </div>

    <!-- TABS: Description, Specifications, Reviews -->
    <div class="mt-5 pt-4 border-top border-secondary border-opacity-25">
        <ul class="nav nav-tabs border-secondary border-opacity-25 mb-4" id="productTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active bg-transparent text-white border-0 border-bottom border-warning border-2 fw-semibold text-uppercase px-4 py-2" 
                        id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc-tab-pane" type="button" role="tab">
                    Description
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link bg-transparent text-muted border-0 fw-semibold text-uppercase px-4 py-2" 
                        id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews-tab-pane" type="button" role="tab">
                    Customer Reviews (<?= count($reviews) ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="productTabContent">
            <!-- Tab 1: Description -->
            <div class="tab-pane fade show active text-secondary" id="desc-tab-pane" role="tabpanel" tabindex="0">
                <div class="row">
                    <div class="col-lg-8" style="line-height: 1.8;">
                        <?= !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'No detailed description available.' ?>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Reviews -->
            <div class="tab-pane fade text-secondary" id="reviews-tab-pane" role="tabpanel" tabindex="0">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <?php if (empty($reviews)): ?>
                            <p class="text-muted">No reviews yet for this product. Be the first to review it!</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div class="p-3 mb-3 rounded border border-secondary border-opacity-25" style="background: #111;">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div class="fw-semibold text-white"><?= htmlspecialchars($rev['first_name'] . ' ' . substr($rev['last_name'], 0, 1) . '.') ?></div>
                                        <div class="text-warning">
                                            <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($rev['title'])): ?>
                                        <div class="text-white small fw-bold mb-1"><?= htmlspecialchars($rev['title']) ?></div>
                                    <?php endif; ?>
                                    <p class="small text-muted mb-0"><?= nl2br(htmlspecialchars($rev['body'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RELATED PRODUCTS -->
    <?php if (!empty($related)): ?>
        <div class="mt-5 pt-5 border-top border-secondary border-opacity-25">
            <h3 class="text-white mb-4" style="font-family: 'Cinzel', serif;">You May Also Appreciate</h3>
            <div class="row g-4">
                <?php foreach ($related as $rel): 
                    $relImg = getProductImageUrl($rel['primary_image'] ?? '', $rel['slug'] ?? '');
                ?>
                    <div class="col-lg-3 col-sm-6">
                        <div class="card h-100 border-secondary border-opacity-25 rounded overflow-hidden" style="background-color: #121212;">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($rel['slug']) ?>" class="d-block" style="height: 280px;">
                                <img src="<?= htmlspecialchars($relImg) ?>" alt="<?= htmlspecialchars($rel['name']) ?>" class="w-100 h-100 object-fit-cover">
                            </a>
                            <div class="card-body p-3">
                                <h6 class="card-title mb-1">
                                    <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($rel['slug']) ?>" class="text-white text-decoration-none">
                                        <?= htmlspecialchars($rel['name']) ?>
                                    </a>
                                </h6>
                                <div class="text-warning fw-semibold"><?= formatPrice($rel['base_price']) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- Modal: Size Guide -->
<div class="modal fade" id="sizeGuideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title font-monospace" style="color: #D6A33C;">NØVA Standard Size Chart (Inches)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <table class="table table-dark table-sm table-bordered text-center mb-0">
                    <thead>
                        <tr class="table-secondary text-dark">
                            <th>Size</th><th>Chest</th><th>Waist</th><th>Hips</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>XS</td><td>34-36</td><td>28-30</td><td>34-36</td></tr>
                        <tr><td>S</td><td>36-38</td><td>30-32</td><td>36-38</td></tr>
                        <tr><td>M</td><td>38-40</td><td>32-34</td><td>38-40</td></tr>
                        <tr><td>L</td><td>40-42</td><td>34-36</td><td>40-42</td></tr>
                        <tr><td>XL</td><td>42-45</td><td>36-39</td><td>42-45</td></tr>
                        <tr><td>XXL</td><td>45-48</td><td>39-42</td><td>45-48</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnAddToCart');
    if (btn) {
        btn.addEventListener('click', function () {
            const sizeChecked = document.querySelector('input[name="size_id"]:checked');
            const colorChecked = document.querySelector('input[name="color_id"]:checked');
            
            const sizeRadios = document.querySelectorAll('input[name="size_id"]');
            const colorRadios = document.querySelectorAll('input[name="color_id"]');

            if (sizeRadios.length > 0 && !sizeChecked) {
                alert('Please select a size first.');
                return;
            }
            if (colorRadios.length > 0 && !colorChecked) {
                alert('Please select a color first.');
                return;
            }

            const sizeId = sizeChecked ? sizeChecked.value : null;
            const colorId = colorChecked ? colorChecked.value : null;
            const quantity = parseInt(document.getElementById('cartQuantity').value, 10) || 1;

            // Find matching variant
            let matchedVariant = null;
            if (typeof productVariants !== 'undefined') {
                matchedVariant = productVariants.find(v => {
                    const matchSize = (!sizeId || v.size_id == sizeId);
                    const matchColor = (!colorId || v.color_id == colorId);
                    return matchSize && matchColor;
                });
            }

            if (!matchedVariant && productVariants.length > 0) {
                alert('This size and color combination is currently unavailable. Please choose another combination.');
                return;
            }

            const variantId = matchedVariant ? matchedVariant.id : (productVariants[0] ? productVariants[0].id : null);

            // POST to API
            const payload = new FormData();
            payload.append('action', 'add');
            payload.append('product_variant_id', variantId);
            payload.append('quantity', quantity);

            fetch('<?= BASE_URL ?>/api/cart.php', {
                method: 'POST',
                body: payload
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Item successfully added to your shopping cart!');
                    window.location.href = '<?= BASE_URL ?>/cart.php';
                } else {
                    alert(data.message || 'Could not add item to cart.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred while adding to cart.');
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
