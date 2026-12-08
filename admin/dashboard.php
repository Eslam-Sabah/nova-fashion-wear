<?php
session_start();
require_once '../config/database.php';
require_once '../config/helpers.php';

// Auth check
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php?redirect=admin');
    exit;
}

$db  = Database::getInstance()->getConnection();

// ── Stats ──────────────────────────────────────────────────────
$totalSales = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalOrders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalCustomers = $db->query("SELECT COUNT(*) FROM users WHERE role_id = (SELECT id FROM roles WHERE name='customer')")->fetchColumn();
$totalProducts = $db->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

// Month-over-month change simulation
$lastMonthSales = $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled' AND MONTH(created_at) = MONTH(NOW())-1")->fetchColumn();
$salesChange = $lastMonthSales > 0 ? round((($totalSales - $lastMonthSales) / $lastMonthSales) * 100, 1) : 100;

// ── Sales last 7 days ──────────────────────────────────────────
$salesChartData = $db->query("
    SELECT DATE(created_at) AS day, COALESCE(SUM(total_amount),0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status != 'cancelled'
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);

$chartLabels  = [];
$chartRevenue = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $label = date('D', strtotime($date));
    $chartLabels[] = $label;
    $found = array_filter($salesChartData, fn($r) => $r['day'] === $date);
    $chartRevenue[] = $found ? (float)array_values($found)[0]['revenue'] : 0;
}

// ── Orders by status ──────────────────────────────────────────
$ordersByStatus = $db->query("
    SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = array_column($ordersByStatus, 'status');
$statusCounts = array_column($ordersByStatus, 'cnt');

// ── Recent orders ─────────────────────────────────────────────
$recentOrders = $db->query("
    SELECT o.id, o.order_number, o.status, o.payment_status, o.total_amount, o.created_at,
           u.first_name, u.last_name, u.email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// ── Low stock ─────────────────────────────────────────────────
$lowStock = $db->query("
    SELECT pv.id, p.name AS product_name, s.name AS size, c.name AS color,
           pv.sku, pv.stock_quantity
    FROM product_variants pv
    JOIN products p ON p.id = pv.product_id
    JOIN sizes s ON s.id = pv.size_id
    JOIN colors c ON c.id = pv.color_id
    WHERE pv.stock_quantity < 10
    ORDER BY pv.stock_quantity ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle   = 'Dashboard';
$breadcrumbs = [['label' => 'Dashboard', 'url' => 'dashboard.php']];
include 'includes/admin_header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['user_first_name'] ?? 'Admin') ?>! Here's what's happening today.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="reports/index.php" class="btn-outline-gold"><i class="fas fa-chart-line"></i> Reports</a>
        <a href="products/add.php" class="btn-gold"><i class="fas fa-plus"></i> Add Product</a>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-info">
            <div class="stat-label">Total Sales</div>
            <div class="stat-value">$<?= number_format($totalSales, 2) ?></div>
            <div class="stat-change <?= $salesChange >= 0 ? 'up' : 'down' ?>">
                <i class="fas fa-arrow-<?= $salesChange >= 0 ? 'up' : 'down' ?>"></i>
                <?= abs($salesChange) ?>% vs last month
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-info">
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= number_format($totalOrders) ?></div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> 8.2% this week</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-label">Total Customers</div>
            <div class="stat-value"><?= number_format($totalCustomers) ?></div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> 12 new this week</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-box-open"></i></div>
        <div class="stat-info">
            <div class="stat-label">Active Products</div>
            <div class="stat-value"><?= number_format($totalProducts) ?></div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> 3 added this month</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5 class="admin-card-title"><i class="fas fa-chart-bar"></i> Sales — Last 7 Days</h5>
                <span style="font-size:12px;color:var(--text-muted);">Revenue in USD</span>
            </div>
            <div class="admin-card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5 class="admin-card-title"><i class="fas fa-chart-pie"></i> Orders by Status</h5>
            </div>
            <div class="admin-card-body">
                <div class="chart-container" style="height:220px;">
                    <canvas id="ordersStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="admin-card mb-4">
    <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fas fa-bolt"></i> Quick Actions</h5>
    </div>
    <div class="admin-card-body">
        <div class="quick-actions">
            <a href="products/add.php" class="quick-action-btn">
                <i class="fas fa-plus-circle"></i>
                <span>Add Product</span>
            </a>
            <a href="orders/index.php" class="quick-action-btn">
                <i class="fas fa-shopping-bag"></i>
                <span>View Orders</span>
            </a>
            <a href="reports/index.php" class="quick-action-btn">
                <i class="fas fa-file-alt"></i>
                <span>Generate Report</span>
            </a>
            <a href="coupons/add.php" class="quick-action-btn">
                <i class="fas fa-ticket-alt"></i>
                <span>Add Coupon</span>
            </a>
            <a href="inventory/index.php" class="quick-action-btn">
                <i class="fas fa-warehouse"></i>
                <span>Inventory</span>
            </a>
            <a href="customers/index.php" class="quick-action-btn">
                <i class="fas fa-users"></i>
                <span>Customers</span>
            </a>
        </div>
    </div>
</div>

<!-- Recent Orders + Low Stock -->
<div class="row g-4">
    <div class="col-xl-7">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5 class="admin-card-title"><i class="fas fa-clock"></i> Recent Orders</h5>
                <a href="orders/index.php" class="btn-outline-gold btn-sm" style="font-size:12px;padding:6px 12px;">View All</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="6" class="text-center py-4" style="color:var(--text-muted);">No orders yet</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><span class="order-number"><?= htmlspecialchars($order['order_number']) ?></span></td>
                                <td>
                                    <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($order['email']) ?></div>
                                </td>
                                <td><strong>$<?= number_format($order['total_amount'], 2) ?></strong></td>
                                <td>
                                    <span class="badge-status badge-<?= $order['status'] ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td style="color:var(--text-muted);font-size:12px;"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <a href="orders/view.php?id=<?= $order['id'] ?>" class="btn-sm-action btn-sm-view">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5 class="admin-card-title"><i class="fas fa-exclamation-triangle" style="color:#ffc107;"></i> Low Stock Alert</h5>
                <a href="inventory/index.php" class="btn-outline-gold btn-sm" style="font-size:12px;padding:6px 12px;">Manage</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Variant</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStock)): ?>
                            <tr><td colspan="4" class="text-center py-4" style="color:var(--success);">
                                <i class="fas fa-check-circle"></i> All products have sufficient stock
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($lowStock as $item): ?>
                            <tr>
                                <td style="font-weight:600;font-size:12px;max-width:120px;">
                                    <?= htmlspecialchars($item['product_name']) ?>
                                </td>
                                <td style="font-size:11px;color:var(--text-muted);">
                                    <?= htmlspecialchars($item['size']) ?> / <?= htmlspecialchars($item['color']) ?>
                                </td>
                                <td>
                                    <span class="<?= $item['stock_quantity'] < 5 ? 'stock-critical' : 'stock-low' ?>">
                                        <?= (int)$item['stock_quantity'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="inventory/index.php?search=<?= urlencode($item['sku']) ?>" class="btn-sm-action btn-sm-gold">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart Init -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    initSalesChart('salesChart',
        <?= json_encode($chartLabels) ?>,
        <?= json_encode($chartRevenue) ?>
    );
    initOrdersPieChart('ordersStatusChart',
        <?= json_encode(array_map('ucfirst', $statusLabels)) ?>,
        <?= json_encode($statusCounts) ?>
    );
});
</script>

<?php include 'includes/admin_footer.php'; ?>
