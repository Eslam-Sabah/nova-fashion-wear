<?php
/**
 * NØVA Admin — Customers List
 * File: admin/customers/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Handle toggle active/block
if (isset($_GET['toggle_status'])) {
    $uid = (int)$_GET['toggle_status'];
    $stmt = $db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = :id');
    $stmt->execute([':id' => $uid]);
    header('Location: index.php?msg=status_updated'); exit;
}

$search = trim($_GET['search'] ?? '');
$where = ["r.name = 'customer'"];
$params = [];

if (!empty($search)) {
    $where[] = '(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)';
    $params[':search'] = "%{$search}%";
}

$whereSql = implode(' AND ', $where);

$customers = $db->prepare("
    SELECT u.*,
           COUNT(o.id) AS total_orders,
           COALESCE(SUM(o.total_amount), 0) AS total_spent
      FROM users u
      JOIN roles r ON r.id = u.role_id
 LEFT JOIN orders o ON o.user_id = u.id AND o.status != 'cancelled'
     WHERE {$whereSql}
  GROUP BY u.id
  ORDER BY u.id DESC
");
$customers->execute($params);
$list = $customers->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Customers';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Customers', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-subtitle">View and manage registered client accounts.</p>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'status_updated'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Customer account status changed.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Search Bar -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <form method="GET" action="index.php" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100"><i class="fas fa-search me-1"></i> Search</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-md-2">
                    <a href="index.php" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Orders Placed</th>
                        <th>Total Spent</th>
                        <th>Joined Date</th>
                        <th>Account Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No customers found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($list as $c): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        <a href="view.php?id=<?= $c['id'] ?>" class="text-decoration-none text-dark">
                                            <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?>
                                        </a>
                                    </div>
                                    <div class="small text-muted"><?= htmlspecialchars($c['email']) ?></div>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= (int)$c['total_orders'] ?> orders</span>
                                </td>
                                <td class="fw-bold" style="color: #D6A33C;"><?= formatPrice($c['total_spent']) ?></td>
                                <td class="small text-muted"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                <td>
                                    <?php if ($c['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Blocked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-dark me-1" title="View details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="index.php?toggle_status=<?= $c['id'] ?>" class="btn btn-sm <?= $c['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $c['is_active'] ? 'Block User' : 'Activate User' ?>" onclick="return confirm('Toggle status for this account?')">
                                        <i class="fas <?= $c['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>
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

<?php include_once '../includes/admin_footer.php'; ?>
