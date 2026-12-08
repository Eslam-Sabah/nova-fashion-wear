<?php
/**
 * NØVA Admin — View Order Details
 * File: admin/orders/view.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$orderId = (int)($_GET['id'] ?? 0);

// Status Update Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['status'];
    $allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($newStatus, $allowed, true)) {
        $stmt = $db->prepare('UPDATE orders SET status = :st, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':st' => $newStatus, ':id' => $orderId]);
        header('Location: view.php?id=' . $orderId . '&msg=updated'); exit;
    }
}

// Fetch Order
$orderStmt = $db->prepare('
    SELECT o.*, u.first_name, u.last_name, u.email, u.phone AS user_phone,
           c.code AS coupon_code, c.value AS coupon_value
      FROM orders o
 LEFT JOIN users u ON u.id = o.user_id
 LEFT JOIN coupons c ON c.id = o.coupon_id
     WHERE o.id = :id LIMIT 1
');
$orderStmt->execute([':id' => $orderId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: index.php'); exit;
}

// Order Items
$itemsStmt = $db->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $orderId]);
$items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

// Payment details
$payStmt = $db->prepare('SELECT * FROM payments WHERE order_id = :id LIMIT 1');
$payStmt->execute([':id' => $orderId]);
$payment = $payStmt->fetch(PDO::FETCH_ASSOC);

$shippingAddress = !empty($order['shipping_address']) ? json_decode($order['shipping_address'], true) : [];

$pageTitle = 'Order ' . $order['order_number'];
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Orders', 'url' => 'index.php'],
    ['label' => $order['order_number'], 'url' => 'view.php?id=' . $orderId]
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="page-title mb-0"><?= htmlspecialchars($order['order_number']) ?></h1>
            <span class="badge bg-dark text-uppercase"><?= $order['status'] ?></span>
        </div>
        <p class="page-subtitle">Placed on <?= date('F j, Y \a\t g:i A', strtotime($order['created_at'])) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Orders List
        </a>
        <button onclick="window.print()" class="btn btn-outline-dark">
            <i class="fas fa-print me-1"></i> Print Invoice
        </button>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Order status updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    
    <!-- LEFT COLUMN: Order Items & Payment -->
    <div class="col-lg-8">
        
        <!-- Items Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Ordered Products</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Variant</th>
                                <th>Unit Price</th>
                                <th>Qty</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($it['product_name']) ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($it['size_name']) ?> / <?= htmlspecialchars($it['color_name']) ?></td>
                                    <td><?= formatPrice($it['unit_price']) ?></td>
                                    <td><?= $it['quantity'] ?></td>
                                    <td class="text-end fw-bold"><?= formatPrice($it['total_price']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-top">
                            <tr>
                                <td colspan="4" class="text-end text-muted">Subtotal:</td>
                                <td class="text-end"><?= formatPrice($order['subtotal']) ?></td>
                            </tr>
                            <?php if ($order['discount_amount'] > 0): ?>
                                <tr>
                                    <td colspan="4" class="text-end text-success">Discount:</td>
                                    <td class="text-end text-success">-<?= formatPrice($order['discount_amount']) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td colspan="4" class="text-end text-muted">Shipping:</td>
                                <td class="text-end"><?= formatPrice($order['shipping_amount']) ?></td>
                            </tr>
                            <tr class="table-light fs-5 fw-bold">
                                <td colspan="4" class="text-end text-dark">Total Amount:</td>
                                <td class="text-end" style="color: #D6A33C;"><?= formatPrice($order['total_amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Payment Details -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Payment Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="small text-muted">Payment Method</div>
                        <div class="fw-semibold text-uppercase"><?= htmlspecialchars($order['payment_method']) ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div class="small text-muted">Payment Status</div>
                        <div class="fw-semibold text-capitalize text-<?= $order['payment_status'] === 'paid' || $order['payment_status'] === 'completed' ? 'success' : 'warning' ?>">
                            <?= htmlspecialchars($order['payment_status']) ?>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="small text-muted">Transaction ID</div>
                        <div class="font-monospace small"><?= htmlspecialchars($payment['transaction_id'] ?? 'N/A') ?></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- RIGHT COLUMN: Customer, Shipping, Status Update -->
    <div class="col-lg-4">
        
        <!-- Status Update Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Update Order Status</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="view.php?id=<?= $orderId ?>">
                    <input type="hidden" name="update_status" value="1">
                    <div class="mb-3">
                        <label class="form-label small text-muted">Change Status</label>
                        <select name="status" class="form-select">
                            <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 fw-semibold">Update Status</button>
                </form>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Customer Details</h5>
            </div>
            <div class="card-body">
                <div class="fw-bold mb-1">
                    <?= htmlspecialchars(($order['first_name'] ?? 'Guest') . ' ' . ($order['last_name'] ?? '')) ?>
                </div>
                <div class="text-muted small mb-1"><i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($order['email'] ?? $shippingAddress['email'] ?? 'N/A') ?></div>
                <div class="text-muted small"><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($shippingAddress['phone'] ?? $order['user_phone'] ?? 'N/A') ?></div>
            </div>
        </div>

        <!-- Shipping Address -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fs-6 fw-bold">Shipping Destination</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($shippingAddress)): ?>
                    <div class="fw-semibold mb-1"><?= htmlspecialchars($shippingAddress['full_name'] ?? '') ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($shippingAddress['address_line1'] ?? '') ?></div>
                    <?php if (!empty($shippingAddress['address_line2'])): ?>
                        <div class="small text-muted"><?= htmlspecialchars($shippingAddress['address_line2']) ?></div>
                    <?php endif; ?>
                    <div class="small text-muted"><?= htmlspecialchars(($shippingAddress['city'] ?? '') . ', ' . ($shippingAddress['state'] ?? '') . ' ' . ($shippingAddress['postal_code'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($shippingAddress['country'] ?? '') ?></div>
                <?php else: ?>
                    <div class="text-muted small">No address information recorded.</div>
                <?php endif; ?>

                <?php if (!empty($order['notes'])): ?>
                    <hr>
                    <div class="small text-muted fw-bold">Customer Notes:</div>
                    <div class="small fst-italic"><?= nl2br(htmlspecialchars($order['notes'])) ?></div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<?php include_once '../includes/admin_footer.php'; ?>
