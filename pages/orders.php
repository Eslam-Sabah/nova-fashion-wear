<?php
/**
 * NØVA Fashion Wear — Orders Tracking & History
 * File: pages/orders.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Track Orders — NØVA Fashion Wear';

$db = Database::getInstance();
$user = getCurrentUser();
$userId = $user['id'] ?? null;

$trackedOrder = null;
$trackError = '';

// Track specific order search
$searchOrderNum = trim($_GET['order'] ?? $_POST['order_number'] ?? '');
if (!empty($searchOrderNum)) {
    try {
        $trackedOrder = $db->fetchOne(
            'SELECT o.*, u.first_name, u.last_name, u.email 
               FROM orders o 
          LEFT JOIN users u ON u.id = o.user_id 
              WHERE o.order_number = :num LIMIT 1',
            [':num' => $searchOrderNum]
        );

        if ($trackedOrder) {
            $trackedOrder['items'] = $db->fetchAll(
                'SELECT * FROM order_items WHERE order_id = :oid',
                [':oid' => $trackedOrder['id']]
            );
        } else {
            $trackError = 'No order found with number: ' . htmlspecialchars($searchOrderNum);
        }
    } catch (\Throwable $e) {}
}

// User's past orders
$userOrders = [];
if ($userId) {
    try {
        $userOrders = $db->fetchAll(
            'SELECT o.*, COUNT(oi.id) as items_count 
               FROM orders o 
          LEFT JOIN order_items oi ON oi.order_id = o.id 
              WHERE o.user_id = :uid 
           GROUP BY o.id 
           ORDER BY o.id DESC',
            [':uid' => $userId]
        );
    } catch (\Throwable $e) {}
}

function getStatusBadge(string $status): string {
    return match ($status) {
        'pending'    => '<span class="badge bg-warning text-dark text-uppercase">Pending</span>',
        'confirmed'  => '<span class="badge bg-info text-dark text-uppercase">Confirmed</span>',
        'processing' => '<span class="badge bg-primary text-uppercase">Processing</span>',
        'shipped'    => '<span class="badge bg-secondary text-uppercase">Shipped</span>',
        'delivered'  => '<span class="badge bg-success text-uppercase">Delivered</span>',
        'cancelled'  => '<span class="badge bg-danger text-uppercase">Cancelled</span>',
        default      => '<span class="badge bg-dark text-uppercase">' . htmlspecialchars($status) . '</span>',
    };
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 80vh;">
    
    <div class="mb-4 pb-2 border-bottom border-secondary border-opacity-25">
        <h1 class="h2 text-white mb-1" style="font-family: 'Cinzel', serif;">Order Management</h1>
        <p class="text-muted small mb-0">Track live order fulfillment status and review order history.</p>
    </div>

    <!-- Quick Track Search Bar -->
    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-5">
        <h5 class="text-white mb-2 fs-6 text-uppercase" style="letter-spacing: 1px;"><i class="fas fa-truck-fast me-2 text-warning"></i> Track Any Order</h5>
        <p class="text-muted small mb-3">Enter your unique order number (e.g. ORD-20261120-XXXXX) provided at checkout.</p>
        
        <form method="GET" action="<?= BASE_URL ?>/orders.php" class="row g-2 align-items-center">
            <div class="col-md-8 col-sm-9">
                <input type="text" name="order" class="form-control bg-dark text-white border-secondary text-uppercase" placeholder="ORD-20261120-XXXXX" value="<?= htmlspecialchars($searchOrderNum) ?>" required>
            </div>
            <div class="col-md-4 col-sm-3">
                <button type="submit" class="btn w-100 text-uppercase fw-semibold" style="background-color: #D6A33C; color: #080808;">
                    Track Order
                </button>
            </div>
        </form>

        <?php if (!empty($trackError)): ?>
            <div class="alert alert-danger mt-3 py-2 small mb-0"><?= $trackError ?></div>
        <?php endif; ?>
    </div>

    <!-- TRACKED ORDER DETAIL VIEW -->
    <?php if ($trackedOrder): ?>
        <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-5 shadow-lg">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary">
                <div>
                    <span class="text-muted small text-uppercase">Tracking Order</span>
                    <h3 class="text-warning font-monospace mb-0"><?= htmlspecialchars($trackedOrder['order_number']) ?></h3>
                </div>
                <div class="mt-2 mt-sm-0 text-sm-end">
                    <div class="mb-1"><?= getStatusBadge($trackedOrder['status']) ?></div>
                    <small class="text-muted">Placed on <?= date('M d, Y H:i', strtotime($trackedOrder['created_at'])) ?></small>
                </div>
            </div>

            <!-- Status Stepper Visual -->
            <?php 
            $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
            $currentIdx = array_search($trackedOrder['status'], $statuses);
            if ($currentIdx === false && $trackedOrder['status'] === 'cancelled') $currentIdx = -1;
            ?>
            <div class="row text-center mb-4 g-2">
                <?php foreach ($statuses as $idx => $st): 
                    $isPassed = $currentIdx !== -1 && $idx <= $currentIdx;
                ?>
                    <div class="col">
                        <div class="p-2 rounded border <?= $isPassed ? 'border-warning bg-warning bg-opacity-10 text-warning' : 'border-secondary text-muted' ?>">
                            <i class="fas <?= $isPassed ? 'fa-check-circle' : 'fa-circle' ?> mb-1"></i>
                            <div class="small text-uppercase fw-bold" style="font-size: 0.7rem;"><?= ucfirst($st) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Items table -->
            <h6 class="text-white text-uppercase small mb-3">Garments In This Order:</h6>
            <div class="table-responsive mb-3">
                <table class="table table-dark table-sm align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>Item</th><th>Variant</th><th>Qty</th><th class="text-end">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trackedOrder['items'] as $item): ?>
                            <tr>
                                <td class="text-white"><?= htmlspecialchars($item['product_name']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($item['size_name']) ?> / <?= htmlspecialchars($item['color_name']) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td class="text-end text-warning"><?= formatPrice($item['total_price']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end text-muted small">Total:</td>
                            <td class="text-end text-white fw-bold fs-6"><?= formatPrice($trackedOrder['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- USER ORDER HISTORY TABLE -->
    <?php if ($userId): ?>
        <h4 class="text-white mb-3" style="font-family: 'Cinzel', serif;">Your Previous Orders</h4>
        <?php if (empty($userOrders)): ?>
            <p class="text-muted small">You haven't placed any orders yet.</p>
        <?php else: ?>
            <div class="card bg-dark text-white border-secondary border-opacity-25 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-muted small text-uppercase" style="border-bottom-color: #2a2a2a;">
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userOrders as $ord): ?>
                                <tr style="border-bottom-color: #1e1e1e;">
                                    <td class="font-monospace text-warning"><?= htmlspecialchars($ord['order_number']) ?></td>
                                    <td class="small text-muted"><?= date('M d, Y', strtotime($ord['created_at'])) ?></td>
                                    <td><?= $ord['items_count'] ?> item(s)</td>
                                    <td class="fw-semibold"><?= formatPrice($ord['total_amount']) ?></td>
                                    <td class="small text-uppercase text-secondary"><?= htmlspecialchars($ord['payment_method']) ?> (<?= $ord['payment_status'] ?>)</td>
                                    <td><?= getStatusBadge($ord['status']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>/orders.php?order=<?= urlencode($ord['order_number']) ?>" class="btn btn-sm btn-outline-warning text-uppercase" style="font-size: 0.75rem;">
                                            Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
