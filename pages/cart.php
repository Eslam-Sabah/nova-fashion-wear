<?php
/**
 * NØVA Fashion Wear — Shopping Cart
 * File: pages/cart.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Shopping Cart — NØVA Fashion Wear';

$db = Database::getInstance();
$cartItems = [];
$subtotal = 0.0;

// Resolve cart
try {
    $cartId = null;
    if (isLoggedIn()) {
        $cart = $db->fetchOne('SELECT id FROM carts WHERE user_id = :uid LIMIT 1', [':uid' => (int)$_SESSION['user_id']]);
        if ($cart) $cartId = (int)$cart['id'];
    } else {
        $cart = $db->fetchOne('SELECT id FROM carts WHERE session_id = :sid AND user_id IS NULL LIMIT 1', [':sid' => session_id()]);
        if ($cart) $cartId = (int)$cart['id'];
    }

    if ($cartId) {
        $cartItems = $db->fetchAll(
            'SELECT ci.id AS item_id, ci.quantity,
                    pv.id AS variant_id, pv.sku, pv.stock_quantity,
                    p.id AS product_id, p.name AS product_name, p.slug AS product_slug,
                    COALESCE(p.sale_price, p.base_price) + pv.additional_price AS unit_price,
                    s.name AS size, c.name AS color, c.hex_code AS color_hex,
                    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image
               FROM cart_items ci
               JOIN product_variants pv ON pv.id = ci.product_variant_id
               JOIN products p ON p.id = pv.product_id
               JOIN sizes s ON s.id = pv.size_id
               JOIN colors c ON c.id = pv.color_id
              WHERE ci.cart_id = :cid
              ORDER BY ci.id DESC',
            [':cid' => $cartId]
        );

        foreach ($cartItems as $item) {
            $subtotal += (float)$item['unit_price'] * (int)$item['quantity'];
        }
    }
} catch (\Throwable $e) {
    error_log('[NOVA CART PAGE] ' . $e->getMessage());
}

// Shipping calculation
$shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD || $subtotal == 0) ? 0.00 : STANDARD_SHIPPING_COST;

// Coupon calculation
$couponDiscount = 0.00;
$couponCode = '';
if (!empty($_SESSION['applied_coupon'])) {
    $coupon = $_SESSION['applied_coupon'];
    $couponCode = $coupon['code'];
    if ($coupon['type'] === 'percentage') {
        $couponDiscount = round(($subtotal * (float)$coupon['value']) / 100, 2);
    } else {
        $couponDiscount = min($subtotal, (float)$coupon['value']);
    }
}

$total = max(0, $subtotal - $couponDiscount + $shipping);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4 py-md-5" style="background-color: #080808; min-height: 80vh;">
    
    <div class="mb-4 pb-2 border-bottom border-secondary border-opacity-25">
        <h1 class="h2 text-white mb-1" style="font-family: 'Cinzel', serif;">Shopping Bag</h1>
        <p class="text-muted small mb-0">Review your selected items before proceeding to secure checkout.</p>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="text-center py-5 rounded border border-secondary border-opacity-25 my-4" style="background-color: #101010;">
            <i class="fas fa-bag-shopping fa-4x text-muted mb-3" style="color: #333 !important;"></i>
            <h3 class="text-white mb-2" style="font-family: 'Cinzel', serif;">Your Shopping Bag Is Empty</h3>
            <p class="text-muted mb-4">Discover our latest collections and find something extraordinary.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn px-4 py-2 text-uppercase fw-semibold" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px;">
                Start Shopping <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            
            <!-- CART ITEMS (Left 8 cols) -->
            <div class="col-lg-8">
                <div class="card bg-dark text-white border-secondary border-opacity-25 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-muted small text-uppercase" style="border-bottom-color: #2a2a2a;">
                                    <th scope="col" style="min-width: 260px;">Product</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Quantity</th>
                                    <th scope="col">Total</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): 
                                    $itemTotal = (float)$item['unit_price'] * (int)$item['quantity'];
                                    $imgUrl = getProductImageUrl($item['image'] ?? '', $item['product_slug'] ?? '');
                                ?>
                                    <tr style="border-bottom-color: #1e1e1e;">
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="rounded border border-secondary object-fit-cover" style="width: 65px; height: 75px;">
                                                <div>
                                                    <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($item['product_slug']) ?>" class="text-white text-decoration-none fw-semibold">
                                                        <?= htmlspecialchars($item['product_name']) ?>
                                                    </a>
                                                    <div class="small text-muted mt-1">
                                                        <span>Size: <strong class="text-secondary"><?= htmlspecialchars($item['size']) ?></strong></span>
                                                        <span class="mx-1">•</span>
                                                        <span>Color: <strong class="text-secondary"><?= htmlspecialchars($item['color']) ?></strong></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= formatPrice($item['unit_price']) ?></td>
                                        <td>
                                            <div class="input-group input-group-sm" style="width: 105px;">
                                                <button class="btn btn-outline-secondary text-white btn-qty-change" data-item-id="<?= $item['item_id'] ?>" data-action="decrease">-</button>
                                                <input type="text" class="form-control text-center bg-dark text-white border-secondary p-0" value="<?= $item['quantity'] ?>" readonly>
                                                <button class="btn btn-outline-secondary text-white btn-qty-change" data-item-id="<?= $item['item_id'] ?>" data-action="increase">+</button>
                                            </div>
                                        </td>
                                        <td class="fw-bold" style="color: #D6A33C;"><?= formatPrice($itemTotal) ?></td>
                                        <td class="text-end">
                                            <button class="btn btn-link text-danger p-0 btn-remove-item" data-item-id="<?= $item['item_id'] ?>" title="Remove item">
                                                <i class="far fa-trash-can fa-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <a href="<?= BASE_URL ?>/shop.php" class="text-muted text-decoration-none small">
                        <i class="fas fa-arrow-left me-1"></i> Continue Shopping
                    </a>
                </div>
            </div>

            <!-- ORDER SUMMARY (Right 4 cols) -->
            <div class="col-lg-4">
                <div class="p-4 rounded border border-secondary border-opacity-25" style="background-color: #121212;">
                    <h5 class="text-white mb-3 text-uppercase fs-6" style="letter-spacing: 1px;">Order Summary</h5>

                    <!-- Coupon Code Input -->
                    <div class="mb-3 pb-3 border-bottom border-secondary border-opacity-25">
                        <label class="form-label text-muted small text-uppercase">Discount Coupon</label>
                        <form id="couponForm" class="d-flex gap-2">
                            <input type="text" id="couponCodeInput" class="form-control form-control-sm bg-dark text-white border-secondary text-uppercase" placeholder="e.g. NOVA10" value="<?= htmlspecialchars($couponCode) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-warning text-uppercase px-3">Apply</button>
                        </form>
                        <div id="couponMessage" class="small mt-2"></div>
                    </div>

                    <!-- Totals breakdown -->
                    <div class="d-flex justify-content-between text-muted small mb-2">
                        <span>Subtotal</span>
                        <span class="text-white"><?= formatPrice($subtotal) ?></span>
                    </div>

                    <?php if ($couponDiscount > 0): ?>
                        <div class="d-flex justify-content-between text-success small mb-2">
                            <span>Coupon Discount (<?= htmlspecialchars($couponCode) ?>)</span>
                            <span>-<?= formatPrice($couponDiscount) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between text-muted small mb-3 pb-3 border-bottom border-secondary border-opacity-25">
                        <span>Shipping</span>
                        <span class="text-white">
                            <?= $shipping == 0 ? '<span class="text-success text-uppercase">Free</span>' : formatPrice($shipping) ?>
                        </span>
                    </div>

                    <div class="d-flex justify-content-between text-white fs-5 fw-bold mb-4">
                        <span>Estimated Total</span>
                        <span style="color: #D6A33C;"><?= formatPrice($total) ?></span>
                    </div>

                    <a href="<?= BASE_URL ?>/checkout.php" class="btn w-100 py-3 fw-semibold text-uppercase text-center d-block text-decoration-none" style="background-color: #D6A33C; color: #080808; letter-spacing: 1px;">
                        Proceed to Checkout <i class="fas fa-lock ms-2"></i>
                    </a>

                    <div class="text-center mt-3 text-muted" style="font-size: 0.75rem;">
                        <i class="fas fa-shield-alt text-warning me-1"></i> 256-Bit SSL Encrypted Checkout
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Remove item
    document.querySelectorAll('.btn-remove-item').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm('Remove this item from your shopping bag?')) return;
            const itemId = this.dataset.itemId;
            const fd = new FormData();
            fd.append('action', 'remove');
            fd.append('cart_item_id', itemId);

            fetch('<?= BASE_URL ?>/api/cart.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    if (res.success) location.reload();
                    else alert(res.message);
                });
        });
    });

    // Update quantity
    document.querySelectorAll('.btn-qty-change').forEach(btn => {
        btn.addEventListener('click', function () {
            const itemId = this.dataset.itemId;
            const action = this.dataset.action;
            const input = this.parentElement.querySelector('input');
            let qty = parseInt(input.value, 10);
            
            if (action === 'increase') qty++;
            else if (action === 'decrease' && qty > 1) qty--;
            else return;

            const fd = new FormData();
            fd.append('action', 'update');
            fd.append('cart_item_id', itemId);
            fd.append('quantity', qty);

            fetch('<?= BASE_URL ?>/api/cart.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    if (res.success) location.reload();
                    else alert(res.message);
                });
        });
    });

    // Apply Coupon
    const couponForm = document.getElementById('couponForm');
    if (couponForm) {
        couponForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const code = document.getElementById('couponCodeInput').value.trim();
            const msgEl = document.getElementById('couponMessage');
            if (!code) return;

            const fd = new FormData();
            fd.append('code', code);
            fd.append('subtotal', '<?= $subtotal ?>');

            fetch('<?= BASE_URL ?>/api/coupon.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        msgEl.className = 'small mt-2 text-success';
                        msgEl.textContent = res.message;
                        setTimeout(() => location.reload(), 800);
                    } else {
                        msgEl.className = 'small mt-2 text-danger';
                        msgEl.textContent = res.message;
                    }
                });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
