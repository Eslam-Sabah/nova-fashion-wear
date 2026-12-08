<?php
/**
 * NØVA Fashion Wear — Checkout Page
 * File: pages/checkout.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Secure Checkout — NØVA Fashion Wear';

$db = Database::getInstance();
$user = getCurrentUser();
$userId = $user['id'] ?? null;

// Resolve cart items
$cartId = null;
$cartItems = [];
$subtotal = 0.0;

try {
    if ($userId) {
        $cart = $db->fetchOne('SELECT id FROM carts WHERE user_id = :uid LIMIT 1', [':uid' => $userId]);
        if ($cart) $cartId = (int)$cart['id'];
    } else {
        $cart = $db->fetchOne('SELECT id FROM carts WHERE session_id = :sid AND user_id IS NULL LIMIT 1', [':sid' => session_id()]);
        if ($cart) $cartId = (int)$cart['id'];
    }

    if ($cartId) {
        $cartItems = $db->fetchAll(
            'SELECT ci.id AS item_id, ci.quantity, ci.product_variant_id,
                    pv.id AS variant_id, pv.sku,
                    p.id AS product_id, p.name AS product_name, p.slug AS product_slug,
                    COALESCE(p.sale_price, p.base_price) + pv.additional_price AS unit_price,
                    s.name AS size, c.name AS color,
                    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image
               FROM cart_items ci
               JOIN product_variants pv ON pv.id = ci.product_variant_id
               JOIN products p ON p.id = pv.product_id
               JOIN sizes s ON s.id = pv.size_id
               JOIN colors c ON c.id = pv.color_id
              WHERE ci.cart_id = :cid',
            [':cid' => $cartId]
        );

        foreach ($cartItems as $item) {
            $subtotal += (float)$item['unit_price'] * (int)$item['quantity'];
        }
    }
} catch (\Throwable $e) {}

$orderPlaced = null;
$error = '';

// Shipping and Discounts
$shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD || $subtotal == 0) ? 0.00 : STANDARD_SHIPPING_COST;
$couponDiscount = 0.00;
$couponId = null;
if (!empty($_SESSION['applied_coupon'])) {
    $coupon = $_SESSION['applied_coupon'];
    $couponId = $coupon['id'];
    if ($coupon['type'] === 'percentage') {
        $couponDiscount = round(($subtotal * (float)$coupon['value']) / 100, 2);
    } else {
        $couponDiscount = min($subtotal, (float)$coupon['value']);
    }
}
$total = max(0, $subtotal - $couponDiscount + $shipping);

// If cart is empty and not just placed
if (empty($cartItems) && $_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['success'])) {
    redirect(BASE_URL . '/cart.php');
}

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName     = trim($_POST['first_name'] ?? '');
    $lastName      = trim($_POST['last_name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $address1      = trim($_POST['address_line1'] ?? '');
    $address2      = trim($_POST['address_line2'] ?? '');
    $city          = trim($_POST['city'] ?? '');
    $state         = trim($_POST['state'] ?? '');
    $postalCode    = trim($_POST['postal_code'] ?? '');
    $country       = trim($_POST['country'] ?? 'United States');
    $paymentMethod = trim($_POST['payment_method'] ?? 'cod');
    $notes         = trim($_POST['notes'] ?? '');

    if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || empty($address1) || empty($city)) {
        $error = 'Please fill out all required contact and shipping fields.';
    } elseif (empty($cartItems)) {
        $error = 'Your cart is empty. Please add items before checking out.';
    } else {
        try {
            $db->getConnection()->beginTransaction();

            $orderNumber = generateOrderNumber();
            $shippingAddressJson = json_encode([
                'full_name'     => $firstName . ' ' . $lastName,
                'email'         => $email,
                'phone'         => $phone,
                'address_line1' => $address1,
                'address_line2' => $address2,
                'city'          => $city,
                'state'         => $state,
                'country'       => $country,
                'postal_code'   => $postalCode
            ]);

            // If user not logged in, see if email exists or create guest user if needed or leave user_id null
            $orderUserId = $userId;
            if (!$orderUserId) {
                $userByEmail = $db->fetchOne('SELECT id FROM users WHERE email = :email LIMIT 1', [':email' => $email]);
                if ($userByEmail) {
                    $orderUserId = (int)$userByEmail['id'];
                } else {
                    // Seed guest user
                    $custRole = $db->fetchOne('SELECT id FROM roles WHERE name = :r LIMIT 1', [':r' => 'customer']);
                    $tempPass = password_hash(bin2hex(random_bytes(6)), PASSWORD_BCRYPT);
                    $db->query(
                        'INSERT INTO users (role_id, first_name, last_name, email, password, phone) 
                         VALUES (:rid, :fn, :ln, :em, :pw, :ph)',
                        [
                            ':rid' => $custRole['id'] ?? 2,
                            ':fn'  => $firstName,
                            ':ln'  => $lastName,
                            ':em'  => $email,
                            ':pw'  => $tempPass,
                            ':ph'  => $phone
                        ]
                    );
                    $orderUserId = (int)$db->lastInsertId();
                }
            }

            // Insert order
            $db->query(
                'INSERT INTO orders (user_id, order_number, status, subtotal, discount_amount, shipping_amount, total_amount, coupon_id, shipping_address, payment_method, payment_status, notes)
                 VALUES (:uid, :num, :status, :subtotal, :discount, :shipping, :total, :coupon_id, :addr, :pm, :pstatus, :notes)',
                [
                    ':uid'       => $orderUserId,
                    ':num'       => $orderNumber,
                    ':status'    => 'pending',
                    ':subtotal'  => $subtotal,
                    ':discount'  => $couponDiscount,
                    ':shipping'  => $shipping,
                    ':total'     => $total,
                    ':coupon_id' => $couponId,
                    ':addr'      => $shippingAddressJson,
                    ':pm'        => $paymentMethod,
                    ':pstatus'   => ($paymentMethod === 'card' || $paymentMethod === 'wallet') ? 'paid' : 'pending',
                    ':notes'     => $notes ?: null
                ]
            );
            $orderId = (int)$db->lastInsertId();

            // Insert order items & update inventory
            foreach ($cartItems as $ci) {
                $itemTotal = (float)$ci['unit_price'] * (int)$ci['quantity'];
                $db->query(
                    'INSERT INTO order_items (order_id, product_variant_id, product_name, size_name, color_name, quantity, unit_price, total_price)
                     VALUES (:oid, :pvid, :pname, :sz, :col, :qty, :up, :tp)',
                    [
                        ':oid'   => $orderId,
                        ':pvid'  => $ci['product_variant_id'],
                        ':pname' => $ci['product_name'],
                        ':sz'    => $ci['size'],
                        ':col'   => $ci['color'],
                        ':qty'   => $ci['quantity'],
                        ':up'    => $ci['unit_price'],
                        ':tp'    => $itemTotal
                    ]
                );

                // Deduct stock
                $db->query(
                    'UPDATE product_variants SET stock_quantity = GREATEST(0, stock_quantity - :qty) WHERE id = :pvid',
                    [':qty' => $ci['quantity'], ':pvid' => $ci['product_variant_id']]
                );
            }

            // Record payment
            $db->query(
                'INSERT INTO payments (order_id, transaction_id, method, amount, status, payment_date)
                 VALUES (:oid, :txid, :m, :amt, :st, :pd)',
                [
                    ':oid'  => $orderId,
                    ':txid' => 'TXN-' . strtoupper(bin2hex(random_bytes(4))),
                    ':m'    => $paymentMethod,
                    ':amt'  => $total,
                    ':st'   => ($paymentMethod === 'card' || $paymentMethod === 'wallet') ? 'completed' : 'pending',
                    ':pd'   => date('Y-m-d H:i:s')
                ]
            );

            // Record coupon usage
            if ($couponId) {
                $db->query(
                    'UPDATE coupons SET uses_count = uses_count + 1 WHERE id = :cid',
                    [':cid' => $couponId]
                );
            }

            // Clear Cart
            $db->query('DELETE FROM cart_items WHERE cart_id = :cid', [':cid' => $cartId]);
            unset($_SESSION['applied_coupon']);

            $db->getConnection()->commit();

            // Redirect to success view
            header('Location: ' . BASE_URL . '/checkout.php?success=1&order=' . urlencode($orderNumber));
            exit;

        } catch (\Throwable $e) {
            $db->getConnection()->rollBack();
            error_log('[NOVA CHECKOUT ERROR] ' . $e->getMessage());
            $error = 'Failed to process order. ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 85vh;">
    
    <!-- CHECKOUT SUCCESS VIEW -->
    <?php if (isset($_GET['success']) && !empty($_GET['order'])): 
        $successOrderNumber = sanitize($_GET['order']);
    ?>
        <div class="row justify-content-center py-5">
            <div class="col-md-8 col-lg-6 text-center">
                <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 p-md-5 shadow-lg">
                    <div class="mb-4">
                        <i class="fas fa-circle-check fa-4x text-success"></i>
                    </div>
                    <h2 class="text-white mb-2" style="font-family: 'Cinzel', serif;">Order Confirmed!</h2>
                    <p class="text-muted small mb-4">Thank you for your patronage. Your bespoke NØVA items are now being prepared.</p>
                    
                    <div class="p-3 rounded border border-secondary mb-4 text-start" style="background: #111;">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Order Number:</span>
                            <span class="text-warning fw-bold font-monospace"><?= htmlspecialchars($successOrderNumber) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">Status:</span>
                            <span class="badge bg-warning text-dark text-uppercase">Pending Fulfillment</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="<?= BASE_URL ?>/orders.php?order=<?= urlencode($successOrderNumber) ?>" class="btn btn-outline-warning text-uppercase px-4">
                            Track Order Status
                        </a>
                        <a href="<?= BASE_URL ?>/shop.php" class="btn px-4 text-uppercase fw-semibold" style="background: #D6A33C; color: #080808;">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <!-- NORMAL CHECKOUT FORM -->
    <?php else: ?>

        <div class="mb-4 pb-2 border-bottom border-secondary border-opacity-25">
            <h1 class="h2 text-white mb-1" style="font-family: 'Cinzel', serif;">Checkout</h1>
            <p class="text-muted small mb-0">Provide your shipping details and select your preferred payment gateway.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/checkout.php">
            <div class="row g-4">
                
                <!-- CHECKOUT FIELDS (Left 7 cols) -->
                <div class="col-lg-7">
                    
                    <!-- 1. Customer Information -->
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6" style="letter-spacing: 1px;">
                            <span class="badge bg-warning text-dark me-2">1</span> Contact Details
                        </h5>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">First Name *</label>
                                <input type="text" name="first_name" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">Last Name *</label>
                                <input type="text" name="last_name" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">Email Address *</label>
                                <input type="email" name="email" class="form-control bg-dark text-white border-secondary" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">Phone Number *</label>
                                <input type="tel" name="phone" class="form-control bg-dark text-white border-secondary" placeholder="+1 (555) 000-0000" required>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Shipping Address -->
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6" style="letter-spacing: 1px;">
                            <span class="badge bg-warning text-dark me-2">2</span> Shipping Address
                        </h5>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label text-muted small text-uppercase">Street Address *</label>
                                <input type="text" name="address_line1" class="form-control bg-dark text-white border-secondary" placeholder="House number and street name" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-muted small text-uppercase">Apartment / Suite (Optional)</label>
                                <input type="text" name="address_line2" class="form-control bg-dark text-white border-secondary" placeholder="Apartment, suite, unit, etc.">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">City *</label>
                                <input type="text" name="city" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">State / Province</label>
                                <input type="text" name="state" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">Postal / ZIP Code</label>
                                <input type="text" name="postal_code" class="form-control bg-dark text-white border-secondary">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small text-uppercase">Country *</label>
                                <select name="country" class="form-select bg-dark text-white border-secondary">
                                    <option value="United States">United States</option>
                                    <option value="United Kingdom">United Kingdom</option>
                                    <option value="Canada">Canada</option>
                                    <option value="France">France</option>
                                    <option value="Germany">Germany</option>
                                    <option value="United Arab Emirates">United Arab Emirates</option>
                                    <option value="Saudi Arabia">Saudi Arabia</option>
                                    <option value="Egypt">Egypt</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-muted small text-uppercase">Order Notes (Optional)</label>
                                <textarea name="notes" rows="2" class="form-control bg-dark text-white border-secondary" placeholder="Special notes for delivery..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Payment Method -->
                    <div class="card bg-dark text-white border-secondary border-opacity-25 p-4 mb-4">
                        <h5 class="text-white mb-3 text-uppercase fs-6" style="letter-spacing: 1px;">
                            <span class="badge bg-warning text-dark me-2">3</span> Payment Method
                        </h5>

                        <div class="d-flex flex-column gap-3">
                            <!-- Option 1: COD -->
                            <div class="form-check p-3 rounded border border-secondary border-opacity-50" style="background: #141414;">
                                <input class="form-check-input" type="radio" name="payment_method" id="pay_cod" value="cod" checked>
                                <label class="form-check-label d-flex justify-content-between align-items-center w-100 cursor-pointer" for="pay_cod">
                                    <span>
                                        <strong class="text-white d-block">Cash on Delivery (COD)</strong>
                                        <small class="text-muted">Pay securely in cash upon physical receipt of order.</small>
                                    </span>
                                    <i class="fas fa-hand-holding-dollar fa-2x text-warning"></i>
                                </label>
                            </div>

                            <!-- Option 2: Card -->
                            <div class="form-check p-3 rounded border border-secondary border-opacity-50" style="background: #141414;">
                                <input class="form-check-input" type="radio" name="payment_method" id="pay_card" value="card">
                                <label class="form-check-label d-flex justify-content-between align-items-center w-100 cursor-pointer" for="pay_card">
                                    <span>
                                        <strong class="text-white d-block">Credit / Debit Card</strong>
                                        <small class="text-muted">Visa, MasterCard, American Express via gateway.</small>
                                    </span>
                                    <i class="far fa-credit-card fa-2x text-warning"></i>
                                </label>
                            </div>

                            <!-- Option 3: Wallet -->
                            <div class="form-check p-3 rounded border border-secondary border-opacity-50" style="background: #141414;">
                                <input class="form-check-input" type="radio" name="payment_method" id="pay_wallet" value="wallet">
                                <label class="form-check-label d-flex justify-content-between align-items-center w-100 cursor-pointer" for="pay_wallet">
                                    <span>
                                        <strong class="text-white d-block">Digital Wallet</strong>
                                        <small class="text-muted">Apple Pay, Google Pay, PayPal instantaneous checkout.</small>
                                    </span>
                                    <i class="fas fa-wallet fa-2x text-warning"></i>
                                </label>
                            </div>
                        </div>

                    </div>

                </div>

                <!-- ORDER SUMMARY (Right 5 cols) -->
                <div class="col-lg-5">
                    <div class="p-4 rounded border border-secondary border-opacity-25 position-sticky" style="top: 90px; background-color: #121212;">
                        <h5 class="text-white mb-3 text-uppercase fs-6" style="letter-spacing: 1px;">Your Order</h5>

                        <!-- Items list -->
                        <div class="mb-3 pb-3 border-bottom border-secondary border-opacity-25" style="max-height: 280px; overflow-y: auto;">
                            <?php foreach ($cartItems as $item): 
                                $imgUrl = getProductImageUrl($item['image'] ?? '', $item['product_slug'] ?? '');
                            ?>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= htmlspecialchars($imgUrl) ?>" class="rounded border border-secondary object-fit-cover" style="width: 48px; height: 55px;">
                                        <div>
                                            <div class="text-white small fw-semibold"><?= htmlspecialchars($item['product_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                <?= htmlspecialchars($item['size']) ?> / <?= htmlspecialchars($item['color']) ?> × <?= $item['quantity'] ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-white small fw-bold">
                                        <?= formatPrice((float)$item['unit_price'] * (int)$item['quantity']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Price Breakdown -->
                        <div class="d-flex justify-content-between text-muted small mb-2">
                            <span>Subtotal</span>
                            <span class="text-white"><?= formatPrice($subtotal) ?></span>
                        </div>

                        <?php if ($couponDiscount > 0): ?>
                            <div class="d-flex justify-content-between text-success small mb-2">
                                <span>Discount</span>
                                <span>-<?= formatPrice($couponDiscount) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between text-muted small mb-3 pb-3 border-bottom border-secondary border-opacity-25">
                            <span>Delivery</span>
                            <span class="text-white">
                                <?= $shipping == 0 ? '<span class="text-success text-uppercase">Free</span>' : formatPrice($shipping) ?>
                            </span>
                        </div>

                        <div class="d-flex justify-content-between text-white fs-5 fw-bold mb-4">
                            <span>Total Due</span>
                            <span style="color: #D6A33C;"><?= formatPrice($total) ?></span>
                        </div>

                        <button type="submit" class="btn w-100 py-3 fw-semibold text-uppercase text-center text-dark" style="background-color: #D6A33C; letter-spacing: 1px; border: none;">
                            Place Order <i class="fas fa-arrow-right ms-2"></i>
                        </button>

                    </div>
                </div>

            </div>
        </form>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
