<?php
/**
 * NØVA Admin — Add Coupon
 * File: admin/coupons/add.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code       = strtoupper(trim($_POST['code'] ?? ''));
    $type       = $_POST['type'] ?? 'percentage';
    $value      = (float)($_POST['value'] ?? 0);
    $minAmount  = (float)($_POST['min_order_amount'] ?? 0);
    $maxUses    = !empty($_POST['max_uses']) ? (int)$_POST['max_uses'] : null;
    $expiresAt  = !empty($_POST['expires_at']) ? $_POST['expires_at'] . ' 23:59:59' : null;
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    if (empty($code)) {
        $error = 'Coupon code is required.';
    } elseif ($value <= 0) {
        $error = 'Discount value must be greater than zero.';
    } else {
        try {
            $stmt = $db->prepare('
                INSERT INTO coupons (code, type, value, min_order_amount, max_uses, is_active, expires_at)
                VALUES (:code, :type, :val, :min, :max, :active, :exp)
            ');
            $stmt->execute([
                ':code'   => $code,
                ':type'   => $type,
                ':val'    => $value,
                ':min'    => $minAmount,
                ':max'    => $maxUses,
                ':active' => $isActive,
                ':exp'    => $expiresAt
            ]);
            header('Location: index.php'); exit;
        } catch (\Throwable $e) {
            $error = 'Failed to create coupon. Code might already exist.';
        }
    }
}

$pageTitle = 'Add Coupon';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Coupons', 'url' => 'index.php'],
    ['label' => 'Add', 'url' => 'add.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Create Coupon</h1>
        <p class="page-subtitle">Configure promotional discount codes.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Coupons
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 700px;">
    <div class="card-body p-4">
        <form method="POST" action="add.php">
            <div class="mb-3">
                <label class="form-label fw-semibold">Coupon Code *</label>
                <input type="text" name="code" class="form-control font-monospace text-uppercase" placeholder="e.g. SUMMER25" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Discount Type</label>
                    <select name="type" class="form-select">
                        <option value="percentage">Percentage Discount (%)</option>
                        <option value="fixed">Fixed Amount Discount ($)</option>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Discount Value *</label>
                    <input type="number" step="0.01" name="value" class="form-control" placeholder="e.g. 15 for 15% or $15" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Minimum Order Amount ($)</label>
                    <input type="number" step="0.01" name="min_order_amount" class="form-control" value="0.00">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Maximum Uses (Empty for Unlimited)</label>
                    <input type="number" name="max_uses" class="form-control" placeholder="Unlimited">
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Expiration Date (Optional)</label>
                    <input type="date" name="expires_at" class="form-control">
                </div>
                <div class="col-sm-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                        <label class="form-check-label fw-semibold" for="isActive">Active & Redeemable</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary px-4 fw-semibold" style="background-color: #D6A33C; border-color: #D6A33C; color: #080808;">
                Save Coupon
            </button>
        </form>
    </div>
</div>

<?php include_once '../includes/admin_footer.php'; ?>
