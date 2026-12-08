<?php
/**
 * NØVA Admin — Coupons Management
 * File: admin/coupons/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Delete coupon
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $db->prepare('DELETE FROM coupons WHERE id = :id');
    $stmt->execute([':id' => $delId]);
    header('Location: index.php?msg=deleted'); exit;
}

$coupons = $db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Coupons';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Coupons', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Discount Coupons</h1>
        <p class="page-subtitle">Create promotional campaign discount vouchers.</p>
    </div>
    <a href="add.php" class="btn btn-primary" style="background-color: #D6A33C; border-color: #D6A33C; color: #080808; font-weight: 600;">
        <i class="fas fa-plus me-1"></i> Add Coupon
    </a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Coupon removed successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Discount Value</th>
                        <th>Min Order</th>
                        <th>Redemptions</th>
                        <th>Expiration</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No coupons configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($coupons as $c): 
                            $isExpired = !empty($c['expires_at']) && strtotime($c['expires_at']) < time();
                        ?>
                            <tr>
                                <td class="font-monospace fw-bold fs-6 text-dark"><?= htmlspecialchars($c['code']) ?></td>
                                <td class="small text-uppercase"><?= $c['type'] === 'percentage' ? 'Percentage (%)' : 'Fixed ($)' ?></td>
                                <td class="fw-bold" style="color: #D6A33C;">
                                    <?= $c['type'] === 'percentage' ? (float)$c['value'] . '%' : formatPrice($c['value']) ?>
                                </td>
                                <td><?= formatPrice($c['min_order_amount']) ?></td>
                                <td>
                                    <?= (int)$c['uses_count'] ?> / <?= $c['max_uses'] !== null ? (int)$c['max_uses'] : '∞' ?>
                                </td>
                                <td class="small <?= $isExpired ? 'text-danger fw-bold' : 'text-muted' ?>">
                                    <?= !empty($c['expires_at']) ? date('M d, Y', strtotime($c['expires_at'])) : 'Never expires' ?>
                                    <?= $isExpired ? '(Expired)' : '' ?>
                                </td>
                                <td>
                                    <?php if ($c['is_active'] && !$isExpired): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif ($isExpired): ?>
                                        <span class="badge bg-danger">Expired</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="index.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this coupon code?')" title="Delete">
                                        <i class="fas fa-trash"></i>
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
