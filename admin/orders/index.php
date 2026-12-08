<?php
/**
 * NØVA Admin — Orders List
 * File: admin/orders/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Handle Status Update via POST or GET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['status'];
    $allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($newStatus, $allowed, true)) {
        $stmt = $db->prepare('UPDATE orders SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $newStatus, ':id' => $orderId]);
        header('Location: index.php?msg=updated'); exit;
    }
}

$statusFilter = trim($_GET['status'] ?? '');
$search       = trim($_GET['search'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 15;
$offset       = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

if (!empty($statusFilter)) {
    $where[] = 'o.status = :status';
    $params[':status'] = $statusFilter;
}

if (!empty($search)) {
    $where[] = '(o.order_number LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search)';
    $params[':search'] = "%{$search}%";
}

$whereSql = implode(' AND ', $where);

// Total count
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE {$whereSql}");
$countStmt->execute($params);
$totalOrders = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalOrders / $perPage);

// Fetch orders
$ordersStmt = $db->prepare("
    SELECT o.*, u.first_name, u.last_name, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS items_count
      FROM orders o
 LEFT JOIN users u ON u.id = o.user_id
     WHERE {$whereSql}
  ORDER BY o.id DESC
     LIMIT {$perPage} OFFSET {$offset}
");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

function statusBadge(string $status): string {
    return match ($status) {
        'pending'    => '<span class="badge bg-warning text-dark">Pending</span>',
        'confirmed'  => '<span class="badge bg-info text-dark">Confirmed</span>',
        'processing' => '<span class="badge bg-primary">Processing</span>',
        'shipped'    => '<span class="badge bg-secondary">Shipped</span>',
        'delivered'  => '<span class="badge bg-success">Delivered</span>',
        'cancelled'  => '<span class="badge bg-danger">Cancelled</span>',
        default      => '<span class="badge bg-dark">' . htmlspecialchars($status) . '</span>',
    };
}

$pageTitle = 'Orders';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Orders', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">Track and fulfill customer orders.</p>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Order status updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Tabs -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link <?= empty($statusFilter) ? 'active' : '' ?>" href="index.php">All Orders</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'pending' ? 'active' : '' ?>" href="index.php?status=pending">Pending</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'processing' ? 'active' : '' ?>" href="index.php?status=processing">Processing</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'shipped' ? 'active' : '' ?>" href="index.php?status=shipped">Shipped</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'delivered' ? 'active' : '' ?>" href="index.php?status=delivered">Delivered</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'cancelled' ? 'active' : '' ?>" href="index.php?status=cancelled">Cancelled</a>
    </li>
</ul>

<!-- Search Bar -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <form method="GET" action="index.php" class="row g-2">
            <?php if (!empty($statusFilter)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>"><?php endif; ?>
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by Order # or Customer..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100"><i class="fas fa-search me-1"></i> Filter</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-md-2">
                    <a href="index.php<?= !empty($statusFilter) ? '?status=' . $statusFilter : '' ?>" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No orders found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td class="font-monospace fw-bold">
                                    <a href="view.php?id=<?= $o['id'] ?>" class="text-decoration-none text-dark">
                                        <?= htmlspecialchars($o['order_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        <?= htmlspecialchars(($o['first_name'] ?? 'Guest') . ' ' . ($o['last_name'] ?? '')) ?>
                                    </div>
                                    <div class="small text-muted"><?= htmlspecialchars($o['email'] ?? '') ?></div>
                                </td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($o['created_at'])) ?></td>
                                <td><?= (int)$o['items_count'] ?> item(s)</td>
                                <td class="fw-bold text-dark"><?= formatPrice($o['total_amount']) ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.7rem;">
                                        <?= htmlspecialchars($o['payment_method']) ?>
                                    </span>
                                    <span class="small d-block text-<?= $o['payment_status'] === 'paid' || $o['payment_status'] === 'completed' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($o['payment_status']) ?>
                                    </span>
                                </td>
                                <td><?= statusBadge($o['status']) ?></td>
                                <td class="text-end">
                                    <a href="view.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-dark me-1" title="View details">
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

<?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="index.php?page=<?= $p ?><?= !empty($statusFilter) ? '&status='.$statusFilter : '' ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php include_once '../includes/admin_footer.php'; ?>
