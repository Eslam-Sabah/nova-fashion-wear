<?php
/**
 * NØVA Admin — Inventory Management
 * File: admin/inventory/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Quick Stock Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $variantId = (int)$_POST['variant_id'];
    $newStock  = max(0, (int)$_POST['stock_quantity']);

    $stmt = $db->prepare('UPDATE product_variants SET stock_quantity = :stock WHERE id = :id');
    $stmt->execute([':stock' => $newStock, ':id' => $variantId]);
    header('Location: index.php?msg=stock_updated'); exit;
}

$filter = trim($_GET['filter'] ?? 'all');
$search = trim($_GET['search'] ?? '');

$where = ['p.is_active = 1'];
$params = [];

if ($filter === 'low') {
    $where[] = 'pv.stock_quantity > 0 AND pv.stock_quantity < 10';
} elseif ($filter === 'out') {
    $where[] = 'pv.stock_quantity = 0';
}

if (!empty($search)) {
    $where[] = '(p.name LIKE :search OR pv.sku LIKE :search OR s.name LIKE :search OR c.name LIKE :search)';
    $params[':search'] = "%{$search}%";
}

$whereSql = implode(' AND ', $where);

$inventory = $db->prepare("
    SELECT pv.*, p.name AS product_name, p.slug AS product_slug, cat.name AS category_name,
           s.name AS size_name, c.name AS color_name, c.hex_code AS color_hex
      FROM product_variants pv
      JOIN products p ON p.id = pv.product_id
      JOIN categories cat ON cat.id = p.category_id
      JOIN sizes s ON s.id = pv.size_id
      JOIN colors c ON c.id = pv.color_id
     WHERE {$whereSql}
  ORDER BY pv.stock_quantity ASC, p.name ASC
");
$inventory->execute($params);
$items = $inventory->fetchAll(PDO::FETCH_ASSOC);

// Counters
$totalLow = $db->query("SELECT COUNT(*) FROM product_variants WHERE stock_quantity > 0 AND stock_quantity < 10")->fetchColumn();
$totalOut = $db->query("SELECT COUNT(*) FROM product_variants WHERE stock_quantity = 0")->fetchColumn();

$pageTitle = 'Inventory';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Inventory', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Inventory & Stock Control</h1>
        <p class="page-subtitle">Monitor stock quantities, reorder points, and SKU variants.</p>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'stock_updated'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Stock level updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Quick Filters -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="index.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm p-3 <?= $filter === 'all' ? 'border-start border-4 border-dark bg-white' : 'bg-light' ?>">
                <div class="small text-muted text-uppercase fw-bold">All Variants</div>
                <div class="fs-4 fw-bold text-dark"><?= count($items) ?> in view</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="index.php?filter=low" class="text-decoration-none">
            <div class="card border-0 shadow-sm p-3 <?= $filter === 'low' ? 'border-start border-4 border-warning bg-white' : 'bg-light' ?>">
                <div class="small text-warning text-uppercase fw-bold">Low Stock Warning (<10)</div>
                <div class="fs-4 fw-bold text-dark"><?= $totalLow ?> Variants</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="index.php?filter=out" class="text-decoration-none">
            <div class="card border-0 shadow-sm p-3 <?= $filter === 'out' ? 'border-start border-4 border-danger bg-white' : 'bg-light' ?>">
                <div class="small text-danger text-uppercase fw-bold">Out of Stock (0)</div>
                <div class="fs-4 fw-bold text-dark"><?= $totalOut ?> Variants</div>
            </div>
        </a>
    </div>
</div>

<!-- Search -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <form method="GET" action="index.php" class="row g-2">
            <?php if (!empty($filter)): ?><input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"><?php endif; ?>
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search product, SKU, size, color..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100"><i class="fas fa-search me-1"></i> Filter</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-md-2">
                    <a href="index.php?filter=<?= $filter ?>" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Inventory Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Size</th>
                        <th>Color</th>
                        <th>Stock Level</th>
                        <th class="text-end" style="width: 220px;">Quick Stock Update</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No inventory records match your criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): 
                            $stock = (int)$it['stock_quantity'];
                            $badgeClass = $stock === 0 ? 'bg-danger' : ($stock < 10 ? 'bg-warning text-dark' : 'bg-success');
                        ?>
                            <tr>
                                <td class="font-monospace small fw-bold"><?= htmlspecialchars($it['sku']) ?></td>
                                <td class="fw-semibold">
                                    <a href="../products/edit.php?id=<?= $it['product_id'] ?>" class="text-dark text-decoration-none">
                                        <?= htmlspecialchars($it['product_name']) ?>
                                    </a>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($it['category_name']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($it['size_name']) ?></span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="rounded-circle d-inline-block border" style="width: 14px; height: 14px; background-color: <?= htmlspecialchars($it['color_hex']) ?>;"></span>
                                        <span class="small"><?= htmlspecialchars($it['color_name']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $badgeClass ?> px-2 py-1">
                                        <?= $stock ?> units <?= $stock === 0 ? '(Out)' : ($stock < 10 ? '(Low)' : '') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="index.php" class="d-inline-flex gap-1 justify-content-end">
                                        <input type="hidden" name="update_stock" value="1">
                                        <input type="hidden" name="variant_id" value="<?= $it['id'] ?>">
                                        <input type="number" name="stock_quantity" class="form-control form-control-sm text-center" style="width: 80px;" value="<?= $stock ?>" min="0">
                                        <button type="submit" class="btn btn-sm btn-outline-dark" title="Save Stock">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../includes/admin_footer.php'; ?>
