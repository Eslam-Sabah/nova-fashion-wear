<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// ── Filters ───────────────────────────────────────────────────
$search   = trim($_GET['search'] ?? '');
$catFilter = (int)($_GET['category'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 15;
$offset   = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(p.name LIKE :search OR p.slug LIKE :search)';
    $params[':search'] = "%{$search}%";
}
if ($catFilter > 0) {
    $where[]  = 'p.category_id = :cat';
    $params[':cat'] = $catFilter;
}

$whereSQL = implode(' AND ', $where);

$totalRows = $db->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSQL}");
$totalRows->execute($params);
$totalCount = (int)$totalRows->fetchColumn();
$totalPages = max(1, ceil($totalCount / $perPage));

$stmt = $db->prepare("
    SELECT p.*, c.name AS category_name,
           (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image,
           (SELECT COALESCE(SUM(pv.stock_quantity),0) FROM product_variants pv WHERE pv.product_id = p.id) AS total_stock
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE {$whereSQL}
    ORDER BY p.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Flash
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$pageTitle   = 'Products';
$breadcrumbs = [['label' => 'Products', 'url' => 'index.php']];
include '../includes/admin_header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Products</h1>
        <p class="page-subtitle"><?= number_format($totalCount) ?> product<?= $totalCount !== 1 ? 's' : '' ?> total</p>
    </div>
    <a href="add.php" class="btn-gold"><i class="fas fa-plus"></i> Add New Product</a>
</div>

<?php if ($success): ?>
    <div class="alert-admin alert-success" data-auto-dismiss="4000"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert-admin alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Search & Filter -->
<div class="search-filter-row">
    <form method="GET" action="" class="d-flex gap-2 flex-wrap flex-grow-1">
        <div class="search-box flex-grow-1">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="form-control" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="category" class="form-select" style="max-width:200px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-gold">Filter</button>
        <?php if ($search || $catFilter): ?>
            <a href="index.php" class="btn-outline-gold">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Products Table -->
<div class="admin-card">
    <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px;">ID</th>
                    <th style="width:60px;">Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <h5>No products found</h5>
                                <p>Try adjusting your search or <a href="add.php" style="color:var(--gold);">add a new product</a>.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td style="color:var(--text-muted);font-size:12px;">#<?= $product['id'] ?></td>
                        <td>
                            <?php if ($product['primary_image']): ?>
                                <img src="/<?= htmlspecialchars($product['primary_image']) ?>" alt="" class="product-thumb">
                            <?php else: ?>
                                <div class="product-thumb-placeholder"><i class="fas fa-image"></i></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($product['name']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($product['slug']) ?></div>
                        </td>
                        <td style="font-size:13px;"><?= htmlspecialchars($product['category_name'] ?? '—') ?></td>
                        <td>
                            <div style="font-weight:700;">$<?= number_format($product['base_price'], 2) ?></div>
                            <?php if ($product['sale_price']): ?>
                                <div style="font-size:11px;color:var(--success);">Sale: $<?= number_format($product['sale_price'], 2) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="<?= $product['total_stock'] < 5 ? 'stock-critical' : ($product['total_stock'] < 10 ? 'stock-low' : 'stock-ok') ?>">
                                <?= (int)$product['total_stock'] ?> units
                            </span>
                        </td>
                        <td>
                            <?php if ($product['is_featured']): ?>
                                <span class="badge-status badge-featured">Featured</span>
                            <?php else: ?>
                                <span style="color:var(--text-muted);font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <label class="form-switch-gold" title="Toggle Active Status">
                                <input type="checkbox" class="product-status-toggle"
                                       data-product-id="<?= $product['id'] ?>"
                                       <?= $product['is_active'] ? 'checked' : '' ?>>
                                <span style="font-size:12px;"><?= $product['is_active'] ? 'Active' : 'Inactive' ?></span>
                            </label>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <a href="edit.php?id=<?= $product['id'] ?>" class="btn-sm-action btn-sm-edit" title="Edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="delete.php?id=<?= $product['id'] ?>" class="btn-sm-action btn-sm-delete"
                                   data-confirm="Delete '<?= htmlspecialchars(addslashes($product['name'])) ?>'? This cannot be undone.">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="admin-pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= $catFilter ?>" class="page-link"><i class="fas fa-chevron-left"></i></a>
        <?php endif; ?>
        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&category=<?= $catFilter ?>"
               class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= $catFilter ?>" class="page-link"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/admin_footer.php'; ?>
