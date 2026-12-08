<?php
/**
 * NØVA Fashion Wear — Products Search & Filter API
 * File: api/products.php
 *
 * GET parameters:
 *   q           — keyword search (name, description)
 *   category    — category slug or id
 *   min_price   — minimum base price
 *   max_price   — maximum base price
 *   size        — size name (e.g. M) or id
 *   color       — color name or id
 *   sort        — newest | price_asc | price_desc | name_asc | featured
 *   page        — page number (default 1)
 *   per_page    — results per page (default 12, max 48)
 *   sale        — 1 to show only sale items
 *   featured    — 1 to show only featured items
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Only GET requests are accepted.'], 405);
}

$db = Database::getInstance();

// ----------------------------------------------------------------
// Quick View Single Product Endpoint
// ----------------------------------------------------------------
if (!empty($_GET['quick_view_id']) || (!empty($_GET['action']) && $_GET['action'] === 'quick_view' && !empty($_GET['id']))) {
    $qvId = (int)($_GET['quick_view_id'] ?? $_GET['id']);
    try {
        $product = $db->fetch(
            'SELECT p.*, c.name as category_name, c.slug as category_slug
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.id = :id AND p.is_active = 1',
            [':id' => $qvId]
        );
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found.'], 404);
        }
        $images = $db->fetchAll(
            'SELECT image_path, alt_text, is_primary FROM product_images WHERE product_id = :id ORDER BY sort_order ASC',
            [':id' => $qvId]
        );
        $variants = $db->fetchAll(
            'SELECT pv.*, s.name as size_name, c.name as color_name, c.hex_code 
               FROM product_variants pv
          LEFT JOIN sizes s ON s.id = pv.size_id
          LEFT JOIN colors c ON c.id = pv.color_id
              WHERE pv.product_id = :id AND pv.stock_quantity > 0',
            [':id' => $qvId]
        );
        $primaryImg = !empty($images[0]['image_path']) ? getProductImageUrl($images[0]['image_path'], $product['slug']) : getProductImageUrl('', $product['slug']);
        
        jsonResponse([
            'success' => true,
            'product' => [
                'id' => $product['id'],
                'name' => $product['name'],
                'slug' => $product['slug'],
                'category_name' => $product['category_name'],
                'base_price_fmt' => formatPrice($product['base_price']),
                'sale_price_fmt' => !empty($product['sale_price']) ? formatPrice($product['sale_price']) : null,
                'price_fmt' => !empty($product['sale_price']) ? formatPrice($product['sale_price']) : formatPrice($product['base_price']),
                'description' => $product['short_description'] ?: $product['description'],
                'image_url' => $primaryImg,
                'product_url' => BASE_URL . '/product.php?slug=' . urlencode($product['slug']),
                'sizes' => array_values(array_unique(array_filter(array_column($variants, 'size_name')))),
            ]
        ]);
    } catch (\Throwable $e) {
        jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
    }
}

// ----------------------------------------------------------------
// Parse & Sanitize Input
// ----------------------------------------------------------------
$keyword    = trim($_GET['q']          ?? '');
$catInput   = trim($_GET['category']   ?? '');
$minPrice   = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice   = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sizeInput  = trim($_GET['size']       ?? '');
$colorInput = trim($_GET['color']      ?? '');
$sort       = trim($_GET['sort']       ?? 'newest');
$page       = max(1, (int)($_GET['page']     ?? 1));
$perPage    = min(48, max(1, (int)($_GET['per_page'] ?? DEFAULT_PER_PAGE)));
$saleOnly   = !empty($_GET['sale']);
$featOnly   = !empty($_GET['featured']);

// ----------------------------------------------------------------
// Build Dynamic WHERE & JOIN Clauses
// ----------------------------------------------------------------
$whereClauses = ['p.is_active = 1'];
$params       = [];

// Keyword search
if ($keyword !== '') {
    $whereClauses[] = '(p.name LIKE :kw OR p.short_description LIKE :kw OR p.description LIKE :kw)';
    $params[':kw']  = '%' . $keyword . '%';
}

// Category filter (by slug or numeric id)
if ($catInput !== '') {
    if (is_numeric($catInput)) {
        $whereClauses[]    = 'p.category_id = :cat_id';
        $params[':cat_id'] = (int)$catInput;
    } else {
        $whereClauses[]      = 'cat.slug = :cat_slug';
        $params[':cat_slug'] = $catInput;
    }
}

// Price filters (against effective price: sale_price if set, else base_price)
if ($minPrice !== null) {
    $whereClauses[]       = 'COALESCE(p.sale_price, p.base_price) >= :min_price';
    $params[':min_price'] = $minPrice;
}
if ($maxPrice !== null) {
    $whereClauses[]       = 'COALESCE(p.sale_price, p.base_price) <= :max_price';
    $params[':max_price'] = $maxPrice;
}

// Size filter — requires joining product_variants & sizes
$joinVariants = false;
if ($sizeInput !== '') {
    $joinVariants = true;
    if (is_numeric($sizeInput)) {
        $whereClauses[]      = 'pv.size_id = :size_id';
        $params[':size_id']  = (int)$sizeInput;
    } else {
        $whereClauses[]      = 's.name = :size_name';
        $params[':size_name'] = $sizeInput;
    }
}

// Color filter — also requires variants join
if ($colorInput !== '') {
    $joinVariants = true;
    if (is_numeric($colorInput)) {
        $whereClauses[]       = 'pv.color_id = :color_id';
        $params[':color_id']  = (int)$colorInput;
    } else {
        $whereClauses[]        = 'col.name = :color_name';
        $params[':color_name'] = $colorInput;
    }
}

// Sale only
if ($saleOnly) {
    $whereClauses[] = 'p.sale_price IS NOT NULL';
}

// Featured only
if ($featOnly) {
    $whereClauses[] = 'p.is_featured = 1';
}

// ----------------------------------------------------------------
// Sort
// ----------------------------------------------------------------
$sortClause = match($sort) {
    'price_asc'  => 'ORDER BY effective_price ASC',
    'price_desc' => 'ORDER BY effective_price DESC',
    'name_asc'   => 'ORDER BY p.name ASC',
    'featured'   => 'ORDER BY p.is_featured DESC, p.created_at DESC',
    default      => 'ORDER BY p.created_at DESC', // newest
};

// ----------------------------------------------------------------
// Build SQL
// ----------------------------------------------------------------
$variantJoin = '';
if ($joinVariants) {
    $variantJoin = '
        JOIN product_variants pv ON pv.product_id = p.id AND pv.is_active = 1
        JOIN sizes s             ON s.id = pv.size_id
        JOIN colors col          ON col.id = pv.color_id';
}

$whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);

$baseQuery = "
    SELECT DISTINCT
        p.id,
        p.name,
        p.slug,
        p.short_description,
        p.base_price,
        p.sale_price,
        COALESCE(p.sale_price, p.base_price) AS effective_price,
        p.is_featured,
        p.created_at,
        cat.id   AS category_id,
        cat.name AS category_name,
        cat.slug AS category_slug,
        pi.image_path,
        pi.alt_text,
        ROUND(((p.base_price - COALESCE(p.sale_price, p.base_price)) / p.base_price) * 100) AS discount_pct
    FROM products p
    JOIN categories cat ON cat.id = p.category_id
    {$variantJoin}
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
    {$whereSQL}
";

// Count total (without pagination)
try {
    $countRow = $db->fetchOne(
        "SELECT COUNT(DISTINCT p.id) AS total FROM products p
         JOIN categories cat ON cat.id = p.category_id
         {$variantJoin}
         {$whereSQL}",
        $params
    );
    $total = (int)($countRow['total'] ?? 0);
} catch (\Throwable $e) {
    error_log('[NOVA Products API] Count error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Failed to count products.'], 500);
}

$pagination = paginate($total, $page, $perPage);
$offset     = $pagination['offset'];

// Fetch page
try {
    $products = $db->fetchAll(
        $baseQuery . " {$sortClause} LIMIT :limit OFFSET :offset",
        array_merge($params, [':limit' => $perPage, ':offset' => $offset])
    );
} catch (\Throwable $e) {
    error_log('[NOVA Products API] Fetch error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Failed to fetch products.'], 500);
}

// Format prices and build URLs
foreach ($products as &$p) {
    $p['base_price']      = (float)$p['base_price'];
    $p['sale_price']      = $p['sale_price'] !== null ? (float)$p['sale_price'] : null;
    $p['effective_price'] = (float)$p['effective_price'];
    $p['discount_pct']    = $p['sale_price'] !== null ? (int)$p['discount_pct'] : 0;
    $p['price_fmt']       = formatPrice($p['effective_price']);
    $p['base_price_fmt']  = formatPrice($p['base_price']);
    $p['product_url']     = BASE_URL . '/product.php?slug=' . urlencode($p['slug']);
    $p['image_url']       = !empty($p['image_path'])
        ? UPLOADS_URL . '/' . ltrim($p['image_path'], '/')
        : ASSETS_URL . '/img/placeholder-product.jpg';
}
unset($p);

// ----------------------------------------------------------------
// Fetch Available Filters (for sidebar rendering)
// ----------------------------------------------------------------
try {
    $availableSizes  = $db->fetchAll('SELECT id, name FROM sizes ORDER BY sort_order ASC');
    $availableColors = $db->fetchAll('SELECT id, name, hex_code FROM colors ORDER BY name ASC');
    $availableCats   = $db->fetchAll(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 AND parent_id IS NULL ORDER BY sort_order ASC'
    );
} catch (\Throwable $e) {
    $availableSizes = $availableColors = $availableCats = [];
}

jsonResponse([
    'success'    => true,
    'query'      => [
        'q'         => $keyword,
        'category'  => $catInput,
        'min_price' => $minPrice,
        'max_price' => $maxPrice,
        'size'      => $sizeInput,
        'color'     => $colorInput,
        'sort'      => $sort,
        'sale'      => $saleOnly,
        'featured'  => $featOnly,
    ],
    'pagination' => $pagination,
    'products'   => $products,
    'filters'    => [
        'categories' => $availableCats,
        'sizes'      => $availableSizes,
        'colors'     => $availableColors,
    ],
]);
