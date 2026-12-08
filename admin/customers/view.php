<?php
/**
 * NØVA Admin — View Customer Details
 * File: admin/customers/view.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$customerId = (int)($_GET['id'] ?? 0);

$userStmt = $db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$userStmt->execute([':id' => $customerId]);
$customer = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header('Location: index.php'); exit;
}

// Addresses
$addrStmt = $db->prepare('SELECT * FROM addresses WHERE user_id = :id ORDER BY is_default DESC, id DESC');
$addrStmt->execute([':id' => $customerId]);
$addresses = $addrStmt->fetchAll(PDO::FETCH_ASSOC);

// Orders
$ordStmt = $db->prepare('SELECT * FROM orders WHERE user_id = :id ORDER BY id DESC');
$ordStmt->execute([':id' => $customerId]);
$orders = $ordStmt->fetchAll(PDO::FETCH_ASSOC);

$totalSpent = 0;
foreach ($orders as $o) {
    if ($o['status'] !== 'cancelled') {
        $totalSpent += (float)$o['total_amount'];
    }
}

$pageTitle = 'Customer: ' . $customer['first_name'] . ' ' . $customer['last_name'];
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Customers', 'url' => 'index.php'],
    ['label' => $customer['first_name'] . ' ' . $customer['last_name'], 'url' => 'view.php?id=' . $customerId]
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title"><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
        <p class="page-subtitle">Customer profile, delivery locations, and complete purchase history.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Customers
    </a>
</div>

<div class="row g-4">
    
    <!-- LEFT: Customer Profile & Addresses -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Personal Profile</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-dark text-warning d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 55px; height: 55px;">
                        <?= strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></div>
                        <span class="badge <?= $customer['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                            <?= $customer['is_active'] ? 'Active Client' : 'Blocked' ?>
                        </span>
                    </div>
                </div>

                <div class="small mb-2">
                    <strong class="text-muted d-block">Email:</strong>
                    <?= htmlspecialchars($customer['email']) ?>
                </div>
                <div class="small mb-2">
                    <strong class="text-muted d-block">Phone:</strong>
                    <?= htmlspecialchars($customer['phone'] ?? 'Not provided') ?>
                </div>
                <div class="small mb-2">
                    <strong class="text-muted d-block">Registered Since:</strong>
                    <?= date('F j, Y', strtotime($customer['created_at'])) ?>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Total Spent:</span>
                    <strong class="text-dark" style="color: #D6A33C !important;"><?= formatPrice($totalSpent) ?></strong>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Saved Addresses (<?= count($addresses) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($addresses)): ?>
                    <p class="text-muted small mb-0">No shipping addresses saved.</p>
                <?php else: ?>
                    <?php foreach ($addresses as $a): ?>
                        <div class="p-2 border rounded mb-2 small">
                            <strong class="text-warning"><?= htmlspecialchars($a['label']) ?></strong>
                            <div><?= htmlspecialchars($a['full_name']) ?></div>
                            <div class="text-muted"><?= htmlspecialchars($a['address_line1']) ?></div>
                            <div class="text-muted"><?= htmlspecialchars($a['city'] . ', ' . $a['state'] . ' ' . $a['postal_code']) ?></div>
                            <div class="text-muted"><?= htmlspecialchars($a['country']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RIGHT: Order History -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Order History (<?= count($orders) ?>)</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">This customer has placed no orders yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <td class="font-monospace fw-bold">
                                            <a href="../orders/view.php?id=<?= $o['id'] ?>" class="text-dark text-decoration-none">
                                                <?= htmlspecialchars($o['order_number']) ?>
                                            </a>
                                        </td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                                        <td class="fw-bold"><?= formatPrice($o['total_amount']) ?></td>
                                        <td class="small text-uppercase"><?= htmlspecialchars($o['payment_method']) ?></td>
                                        <td>
                                            <span class="badge bg-secondary text-uppercase"><?= $o['status'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="../orders/view.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-dark">
                                                View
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

</div>

<?php include_once '../includes/admin_footer.php'; ?>
