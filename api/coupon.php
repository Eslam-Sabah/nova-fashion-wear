<?php
/**
 * NØVA Fashion Wear — Coupon Validation API
 * File: api/coupon.php
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$code = strtoupper(trim($_POST['code'] ?? ''));
$subtotal = (float)($_POST['subtotal'] ?? 0);

if (empty($code)) {
    jsonResponse(['success' => false, 'message' => 'Please enter a coupon code.'], 400);
}

$db = Database::getInstance();
try {
    $coupon = $db->fetchOne(
        'SELECT * FROM coupons WHERE UPPER(code) = :code AND is_active = 1 LIMIT 1',
        [':code' => $code]
    );

    if (!$coupon) {
        jsonResponse(['success' => false, 'message' => 'Invalid or inactive coupon code.'], 404);
    }

    if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at']) < time()) {
        jsonResponse(['success' => false, 'message' => 'This coupon has expired.'], 400);
    }

    if ($coupon['max_uses'] !== null && $coupon['uses_count'] >= $coupon['max_uses']) {
        jsonResponse(['success' => false, 'message' => 'Coupon usage limit reached.'], 400);
    }

    if ($subtotal < (float)$coupon['min_order_amount']) {
        jsonResponse([
            'success' => false,
            'message' => 'This coupon requires a minimum subtotal of ' . formatPrice($coupon['min_order_amount']) . '.'
        ], 400);
    }

    $discount = 0;
    if ($coupon['type'] === 'percentage') {
        $discount = round(($subtotal * (float)$coupon['value']) / 100, 2);
    } else {
        $discount = min($subtotal, (float)$coupon['value']);
    }

    // Save coupon in session
    $_SESSION['applied_coupon'] = [
        'id'       => $coupon['id'],
        'code'     => $coupon['code'],
        'type'     => $coupon['type'],
        'value'    => (float)$coupon['value'],
        'discount' => $discount,
    ];

    jsonResponse([
        'success'         => true,
        'message'         => 'Coupon applied successfully!',
        'code'            => $coupon['code'],
        'discount_amount' => $discount,
        'discount_formatted' => formatPrice($discount)
    ]);
} catch (\Throwable $e) {
    jsonResponse(['success' => false, 'message' => 'Error applying coupon.'], 500);
}
