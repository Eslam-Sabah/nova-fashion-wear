<?php
/**
 * NØVA Fashion Wear — Shop / Catalog Page
 * File: pages/shop.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Shop Collection — NØVA Fashion Wear';

// Filter inputs
$categorySlug = trim($_GET['category'] ?? '');
$searchQuery  = trim($_GET['q'] ?? '');
$sortOption   = trim($_GET['sort'] ?? 'newest');
$minPrice     = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice     = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 1000;
$selectedSize = trim($_GET['size'] ?? '');
$selectedColor= trim($_GET['color'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 12;

$db = Database::getInstance();

// Fetch categories for sidebar
$allCategories = [];
$allSizes      = [];
$allColors     = [];
try {
    $allCategories = $db->fetchAll(
        'SELECT c.*, COUNT(p.id) as product_count 
           FROM categories c 
      LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
          WHERE c.is_active = 1 
       GROUP BY c.id 
       ORDER BY c.sort_order ASC'
    );
    $allSizes  = $db->fetchAll('SELECT * FROM sizes ORDER BY sort_order ASC');
    $allColors = $db->fetchAll('SELECT * FROM colors ORDER BY name ASC');
} catch (\Throwable $e) {}

// Build Products Query
$where = ['p.is_active = 1'];
$params = [];

if (!empty($categorySlug)) {
    $where[] = 'c.slug = :category_slug';
    $params[':category_slug'] = $categorySlug;
}

if (!empty($searchQuery)) {
    $where[] = '(p.name LIKE :search OR p.description LIKE :search_desc OR p.short_description LIKE :search_sdesc)';
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search_desc'] = '%' . $searchQuery . '%';
    $params[':search_sdesc'] = '%' . $searchQuery . '%';
}

if ($minPrice > 0) {
    $where[] = 'COALESCE(p.sale_price, p.base_price) >= :min_price';
    $params[':min_price'] = $minPrice;
}

if ($maxPrice < 1000) {
    $where[] = 'COALESCE(p.sale_price, p.base_price) <= :max_price';
    $params[':max_price'] = $maxPrice;
}

if (!empty($selectedSize)) {
    $where[] = 'EXISTS (SELECT 1 FROM product_variants pv JOIN sizes s ON s.id = pv.size_id WHERE pv.product_id = p.id AND s.name = :size AND pv.stock_quantity > 0)';
    $params[':size'] = $selectedSize;
}

if (!empty($selectedColor)) {
    $where[] = 'EXISTS (SELECT 1 FROM product_variants pv JOIN colors col ON col.id = pv.color_id WHERE pv.product_id = p.id AND col.name = :color AND pv.stock_quantity > 0)';
    $params[':color'] = $selectedColor;
}

$whereSql = implode(' AND ', $where);

// Sorting
$orderBy = match ($sortOption) {
    'price_asc'  => 'COALESCE(p.sale_price, p.base_price) ASC',
    'price_desc' => 'COALESCE(p.sale_price, p.base_price) DESC',
    'popular'    => 'p.is_featured DESC, p.id DESC',
    default      => 'p.id DESC',
};

// Count total
$totalProducts = 0;
try {
    $countStmt = $db->query(
        "SELECT COUNT(DISTINCT p.id) as total 
           FROM products p 
           JOIN categories c ON c.id = p.category_id 
          WHERE {$whereSql}",
        $params
    );
    $totalProducts = (int)$countStmt->fetchColumn();
} catch (\Throwable $e) {}

$pagination = paginate($totalProducts, $page, $perPage);

// Fetch products
$products = [];
try {
    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                   (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
              FROM products p
              JOIN categories c ON c.id = p.category_id
             WHERE {$whereSql}
          ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$pagination['offset']}";

    $products = $db->fetchAll($sql, $params);
} catch (\Throwable $e) {
    error_log('[NOVA SHOP] Query error: ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid py-4 px-lg-5" style="background-color: #080808; min-height: 85vh;">
    
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary border-opacity-25">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-muted text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item text-white active" aria-current="page">Shop</li>
                    <?php if (!empty($categorySlug)): ?>
                        <li class="breadcrumb-item text-warning active"><?= htmlspecialchars(ucwords(str_replace('-', ' ', $categorySlug))) ?></li>
                    <?php endif; ?>
                </ol>
            </nav>
            <h1 class="h3 text-white mb-0" style="font-family: 'Cinzel', serif;">
                <?= !empty($categorySlug) ? htmlspecialchars(ucwords(str_replace('-', ' ', $categorySlug))) : 'All Collections' ?>
                <span class="text-muted fs-6 fw-normal ms-2">(<?= $totalProducts ?> Items)</span>
            </h1>
        </div>

        <!-- Sort dropdown -->
        <div class="d-flex align-items-center gap-2 mt-3 mt-md-0">
            <label for="sortSelect" class="text-muted small text-nowrap mb-0">Sort By:</label>
            <form method="GET" action="<?= BASE_URL ?>/shop.php" class="d-inline" id="sortForm">
                <?php if (!empty($categorySlug)): ?><input type="hidden" name="category" value="<?= htmlspecialchars($categorySlug) ?>"><?php endif; ?>
                <?php if (!empty($searchQuery)): ?><input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                <?php if (!empty($selectedSize)): ?><input type="hidden" name="size" value="<?= htmlspecialchars($selectedSize) ?>"><?php endif; ?>
                <?php if (!empty($selectedColor)): ?><input type="hidden" name="color" value="<?= htmlspecialchars($selectedColor) ?>"><?php endif; ?>
                
                <select name="sort" id="sortSelect" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="document.getElementById('sortForm').submit();">
                    <option value="newest" <?= $sortOption === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                    <option value="popular" <?= $sortOption === 'popular' ? 'selected' : '' ?>>Popularity</option>
                    <option value="price_asc" <?= $sortOption === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sortOption === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
            </form>
        </div>
    </div>

    <div class="row g-4">
        
        <!-- SIDEBAR FILTERS (Left 3 cols) -->
        <div class="col-lg-3 col-md-4">
            <div class="p-3 rounded border border-secondary border-opacity-25" style="background-color: #111111;">
                
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                    <h5 class="text-white mb-0 fs-6 text-uppercase" style="letter-spacing: 1px;"><i class="fas fa-sliders me-2 text-warning"></i> Filters</h5>
                    <?php if (!empty($categorySlug) || !empty($searchQuery) || !empty($selectedSize) || !empty($selectedColor) || $minPrice > 0 || $maxPrice < 1000): ?>
                        <a href="<?= BASE_URL ?>/shop.php" class="small text-decoration-none" style="color: #D6A33C;">Reset All</a>
                    <?php endif; ?>
                </div>

                <form method="GET" action="<?= BASE_URL ?>/shop.php">
                    <?php if (!empty($sortOption)): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sortOption) ?>"><?php endif; ?>

                    <!-- Search Input -->
                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase">Keyword</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="q" class="form-control bg-dark text-white border-secondary" placeholder="Search..." value="<?= htmlspecialchars($searchQuery) ?>">
                            <button class="btn btn-secondary" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>

                    <!-- Categories list -->
                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase mb-2">Category</label>
                        <div class="list-group list-group-flush bg-transparent">
                            <a href="<?= BASE_URL ?>/shop.php?<?= http_build_query(array_merge($_GET, ['category' => ''])) ?>" 
                               class="list-group-item list-group-item-action bg-transparent px-0 py-1 d-flex justify-content-between align-items-center small <?= empty($categorySlug) ? 'text-warning fw-bold' : 'text-secondary' ?>">
                               <span>All Categories</span>
                               <span class="badge bg-dark text-muted"><?= $totalProducts ?></span>
                            </a>
                            <?php foreach ($allCategories as $cat): ?>
                                <a href="<?= BASE_URL ?>/shop.php?<?= http_build_query(array_merge($_GET, ['category' => $cat['slug'], 'page' => 1])) ?>" 
                                   class="list-group-item list-group-item-action bg-transparent px-0 py-1 d-flex justify-content-between align-items-center small <?= $categorySlug === $cat['slug'] ? 'text-warning fw-bold' : 'text-secondary' ?>">
                                   <span><?= htmlspecialchars($cat['name']) ?></span>
                                   <span class="badge bg-dark text-muted"><?= $cat['product_count'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Sizes -->
                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase mb-2">Size</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($allSizes as $sz): 
                                $isActive = $selectedSize === $sz['name'];
                                $url = BASE_URL . '/shop.php?' . http_build_query(array_merge($_GET, ['size' => $isActive ? '' : $sz['name'], 'page' => 1]));
                            ?>
                                <a href="<?= $url ?>" 
                                   class="btn btn-sm text-decoration-none px-3 py-1 border <?= $isActive ? 'btn-warning text-dark border-warning' : 'btn-dark text-white border-secondary' ?>">
                                    <?= htmlspecialchars($sz['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Colors -->
                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase mb-2">Color</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($allColors as $col): 
                                $isActive = $selectedColor === $col['name'];
                                $url = BASE_URL . '/shop.php?' . http_build_query(array_merge($_GET, ['color' => $isActive ? '' : $col['name'], 'page' => 1]));
                            ?>
                                <a href="<?= $url ?>" 
                                   class="d-inline-flex align-items-center justify-content-center rounded-circle border <?= $isActive ? 'border-warning shadow' : 'border-secondary' ?>"
                                   style="width: 28px; height: 28px; background-color: <?= htmlspecialchars($col['hex_code']) ?>;"
                                   title="<?= htmlspecialchars($col['name']) ?>">
                                    <?php if ($isActive): ?>
                                        <i class="fas fa-check text-<?= in_array(strtolower($col['name']), ['white', 'beige']) ? 'dark' : 'white' ?>" style="font-size: 0.7rem;"></i>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn w-100 btn-sm text-uppercase fw-semibold py-2" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px;">
                        Apply Filters
                    </button>
                </form>

            </div>
        </div>

        <!-- PRODUCTS GRID (Right 9 cols) -->
        <div class="col-lg-9 col-md-8">
            
            <?php if (empty($products)): ?>
                <div class="text-center py-5 rounded border border-secondary border-opacity-25" style="background: #101010;">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h4 class="text-white">No products found</h4>
                    <p class="text-muted small">Try relaxing your filter criteria or searching with another term.</p>
                    <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline-warning btn-sm text-uppercase mt-2">Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php 
                    foreach ($products as $prod): 
                        $imgUrl = getProductImageUrl($prod['primary_image'] ?? '', $prod['slug'] ?? '');
                    ?>
                        <div class="col-xl-4 col-sm-6">
                            <div class="card h-100 border-secondary border-opacity-25 rounded overflow-hidden" style="background-color: #121212;">
                                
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

                                <div class="card-body p-3 d-flex flex-column">
                                    <span class="text-muted small text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 1px;">
                                        <?= htmlspecialchars($prod['category_name']) ?>
                                    </span>

                                    <h5 class="card-title mb-2 fs-6">
                                        <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($prod['slug']) ?>" class="text-white text-decoration-none">
                                            <?= htmlspecialchars($prod['name']) ?>
                                        </a>
                                    </h5>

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
                                            View
                                        </a>
                                    </div>

                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($pagination['totalPages'] > 1): ?>
                    <nav class="mt-5" aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagination['hasPrev']): ?>
                                <li class="page-item">
                                    <a class="page-link bg-dark text-white border-secondary" href="<?= BASE_URL ?>/shop.php?<?= http_build_query(array_merge($_GET, ['page' => $pagination['prevPage']])) ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $pagination['totalPages']; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link <?= $i === $page ? 'border-warning text-dark' : 'bg-dark text-white border-secondary' ?>" 
                                       style="<?= $i === $page ? 'background-color: #D6A33C;' : '' ?>"
                                       href="<?= BASE_URL ?>/shop.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($pagination['hasNext']): ?>
                                <li class="page-item">
                                    <a class="page-link bg-dark text-white border-secondary" href="<?= BASE_URL ?>/shop.php?<?= http_build_query(array_merge($_GET, ['page' => $pagination['nextPage']])) ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
