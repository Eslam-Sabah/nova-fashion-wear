<?php
/**
 * NØVA Admin — Reports & Analytics
 * File: admin/reports/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Overall stats
$grossSales = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$avgOrderVal = $totalOrders > 0 ? ($grossSales / $totalOrders) : 0;
$totalCustomers = (int)$db->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'customer'")->fetchColumn();

// Best-Selling Products
$bestSellers = $db->query("
    SELECT oi.product_name, oi.size_name, oi.color_name,
           SUM(oi.quantity) AS total_units_sold,
           SUM(oi.total_price) AS total_revenue
      FROM order_items oi
      JOIN orders o ON o.id = oi.order_id
     WHERE o.status != 'cancelled'
  GROUP BY oi.product_name, oi.size_name, oi.color_name
  ORDER BY total_units_sold DESC
     LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

// Sales by Category
$catSales = $db->query("
    SELECT c.name AS category_name,
           COUNT(DISTINCT o.id) AS orders_count,
           SUM(oi.quantity) AS units_sold,
           COALESCE(SUM(oi.total_price), 0) AS total_revenue
      FROM categories c
      JOIN products p ON p.category_id = c.id
      JOIN order_items oi ON oi.product_name = p.name
      JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled'
  GROUP BY c.id
  ORDER BY total_revenue DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Daily sales recent
$recentDays = $db->query("
    SELECT DATE(created_at) AS order_date,
           COUNT(*) AS total_orders,
           SUM(total_amount) AS revenue
      FROM orders
     WHERE status != 'cancelled'
  GROUP BY DATE(created_at)
  ORDER BY order_date DESC
     LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Sales Reports';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Reports', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Sales Analytics & Reports</h1>
        <p class="page-subtitle">Detailed financial figures, top products, and revenue breakdowns.</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-dark">
        <i class="fas fa-print me-1"></i> Print Report
    </button>
</div>

<!-- Key Performance Indicators Row -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm p-4">
            <span class="text-muted small text-uppercase fw-bold">Total Gross Revenue</span>
            <div class="fs-3 fw-bold mt-2" style="color: #D6A33C;"><?= formatPrice($grossSales) ?></div>
            <span class="small text-success mt-1"><i class="fas fa-arrow-trend-up me-1"></i> Live tracking</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm p-4">
            <span class="text-muted small text-uppercase fw-bold">Successful Orders</span>
            <div class="fs-3 fw-bold mt-2 text-dark"><?= $totalOrders ?></div>
            <span class="small text-muted mt-1">Excludes cancellations</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm p-4">
            <span class="text-muted small text-uppercase fw-bold">Average Order Value</span>
            <div class="fs-3 fw-bold mt-2 text-dark"><?= formatPrice($avgOrderVal) ?></div>
            <span class="small text-muted mt-1">Per transaction</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm p-4">
            <span class="text-muted small text-uppercase fw-bold">Client Base</span>
            <div class="fs-3 fw-bold mt-2 text-dark"><?= $totalCustomers ?></div>
            <span class="small text-muted mt-1">Registered members</span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    
    <!-- Top Selling Products -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Best-Selling Garments</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Variant</th>
                                <th>Units Sold</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bestSellers)): ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">No sales recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bestSellers as $bs): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($bs['product_name']) ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($bs['size_name']) ?> / <?= htmlspecialchars($bs['color_name']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= (int)$bs['total_units_sold'] ?> units</span></td>
                                        <td class="text-end fw-bold" style="color: #D6A33C;"><?= formatPrice($bs['total_revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Distribution -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Revenue by Category</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Units</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($catSales)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">No category sales data yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($catSales as $cs): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($cs['category_name']) ?></td>
                                        <td><?= (int)$cs['units_sold'] ?></td>
                                        <td class="text-end fw-bold" style="color: #D6A33C;"><?= formatPrice($cs['total_revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Recent Daily History -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="card-title mb-0 fs-6 fw-bold">Daily Sales Performance</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Orders Count</th>
                        <th>Gross Revenue</th>
                        <th class="text-end">Avg. per Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentDays)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No recent daily activity found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentDays as $day): 
                            $dayAvg = $day['total_orders'] > 0 ? ((float)$day['revenue'] / $day['total_orders']) : 0;
                        ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= date('l, F j, Y', strtotime($day['order_date'])) ?></td>
                                <td><?= (int)$day['total_orders'] ?> orders</td>
                                <td class="fw-bold" style="color: #D6A33C;"><?= formatPrice($day['revenue']) ?></td>
                                <td class="text-end small text-muted"><?= formatPrice($dayAvg) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../includes/admin_footer.php'; ?>
