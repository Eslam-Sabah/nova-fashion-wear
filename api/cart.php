<?php
/**
 * NØVA Fashion Wear — Cart API
 * File: api/cart.php
 *
 * Accepts JSON or POST body with 'action' parameter.
 * Actions: get | add | update | remove | clear
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

// Only allow POST (except 'get' which allows GET too)
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD']);

// Parse JSON body if Content-Type is application/json
$body = [];
if ($requestMethod === 'POST') {
    $rawInput = file_get_contents('php://input');
    if ($rawInput && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        $body = json_decode($rawInput, true) ?? [];
    } else {
        $body = $_POST;
    }
}

$action = strtolower(trim($body['action'] ?? $_GET['action'] ?? 'get'));

// CSRF check on mutating actions
if (in_array($action, ['add', 'update', 'remove', 'clear'], true)) {
    // Accept token from JSON body, POST field, or X-CSRF-Token header
    $csrfToken = $body['_csrf_token']
        ?? $_POST['_csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (!empty($csrfToken) && !verifyCsrf($csrfToken)) {
        jsonResponse(['success' => false, 'message' => 'Invalid or expired security token.'], 403);
    }
}

// ----------------------------------------------------------------
// Cart Resolution
// ----------------------------------------------------------------
// A cart can be identified by user_id (logged in) or session_id (guest).
// We always sync guest cart to DB cart on login (handled in auth/login.php).

$db = Database::getInstance();

/**
 * Resolve or create the cart row for the current visitor.
 * Returns the cart id.
 */
function resolveCart(Database $db): int
{
    if (isLoggedIn()) {
        $uid  = (int)$_SESSION['user_id'];
        $cart = $db->fetchOne('SELECT id FROM carts WHERE user_id = :uid', [':uid' => $uid]);
        if ($cart) {
            return (int)$cart['id'];
        }
        $db->query(
            'INSERT INTO carts (user_id, session_id) VALUES (:uid, :sid)',
            [':uid' => $uid, ':sid' => session_id()]
        );
        return (int)$db->lastInsertId();
    }

    // Guest cart: keyed on session_id
    $sid  = session_id();
    $cart = $db->fetchOne('SELECT id FROM carts WHERE session_id = :sid AND user_id IS NULL', [':sid' => $sid]);
    if ($cart) {
        return (int)$cart['id'];
    }
    $db->query(
        'INSERT INTO carts (user_id, session_id) VALUES (NULL, :sid)',
        [':sid' => $sid]
    );
    return (int)$db->lastInsertId();
}

/**
 * Build a full cart detail array for the response.
 */
function buildCartData(Database $db, int $cartId): array
{
    $items = $db->fetchAll(
        'SELECT ci.id,
                ci.quantity,
                pv.id               AS variant_id,
                pv.sku,
                pv.stock_quantity,
                p.id                AS product_id,
                p.name              AS product_name,
                p.slug              AS product_slug,
                COALESCE(p.sale_price, p.base_price) + pv.additional_price AS unit_price,
                s.name              AS size,
                c.name              AS color,
                c.hex_code,
                pi.image_path
           FROM cart_items ci
           JOIN product_variants pv ON pv.id = ci.product_variant_id
           JOIN products p          ON p.id  = pv.product_id
           JOIN sizes s             ON s.id  = pv.size_id
           JOIN colors c            ON c.id  = pv.color_id
           LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
          WHERE ci.cart_id = :cid
          ORDER BY ci.created_at ASC',
        [':cid' => $cartId]
    );

    $subtotal  = 0.0;
    $itemCount = 0;
    foreach ($items as &$item) {
        $item['unit_price']  = (float)$item['unit_price'];
        $item['line_total']  = round($item['unit_price'] * $item['quantity'], 2);
        $item['image_url']   = !empty($item['image_path'])
            ? UPLOADS_URL . '/' . ltrim($item['image_path'], '/')
            : ASSETS_URL . '/img/placeholder-product.jpg';
        $item['product_url'] = BASE_URL . '/product.php?slug=' . urlencode($item['product_slug']);
        $subtotal   += $item['line_total'];
        $itemCount  += (int)$item['quantity'];
    }
    unset($item);

    $shipping = $subtotal >= FREE_SHIPPING_THRESHOLD ? 0.0 : ($subtotal > 0 ? STANDARD_SHIPPING_COST : 0.0);
    $total    = round($subtotal + $shipping, 2);

    return [
        'cart_id'           => $cartId,
        'items'             => $items,
        'item_count'        => $itemCount,
        'subtotal'          => round($subtotal, 2),
        'subtotal_fmt'      => formatPrice($subtotal),
        'shipping'          => $shipping,
        'shipping_fmt'      => $shipping === 0.0 ? 'FREE' : formatPrice($shipping),
        'total'             => $total,
        'total_fmt'         => formatPrice($total),
        'free_shipping_min' => FREE_SHIPPING_THRESHOLD,
        'until_free_ship'   => max(0, round(FREE_SHIPPING_THRESHOLD - $subtotal, 2)),
    ];
}

// ----------------------------------------------------------------
// Action Router
// ----------------------------------------------------------------
try {
    switch ($action) {

        // ---- GET CART ----
        case 'get': {
            if ($requestMethod !== 'GET' && $requestMethod !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            }
            $cartId = resolveCart($db);
            jsonResponse(['success' => true, 'cart' => buildCartData($db, $cartId)]);
        }

        // ---- ADD TO CART ----
        case 'add': {
            if ($requestMethod !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            }

            $variantId = (int)($body['variant_id'] ?? 0);
            $quantity  = max(1, (int)($body['quantity'] ?? 1));

            if ($variantId <= 0) {
                jsonResponse(['success' => false, 'message' => 'Invalid product variant.'], 422);
            }

            // Validate variant exists and is active
            $variant = $db->fetchOne(
                'SELECT id, stock_quantity, is_active FROM product_variants WHERE id = :id LIMIT 1',
                [':id' => $variantId]
            );
            if (!$variant || !$variant['is_active']) {
                jsonResponse(['success' => false, 'message' => 'Product variant not found or unavailable.'], 404);
            }
            if ($variant['stock_quantity'] < $quantity) {
                jsonResponse([
                    'success' => false,
                    'message' => "Only {$variant['stock_quantity']} item(s) available in stock.",
                ], 422);
            }

            $cartId = resolveCart($db);

            // Check if item already in cart
            $existing = $db->fetchOne(
                'SELECT id, quantity FROM cart_items WHERE cart_id = :cid AND product_variant_id = :vid',
                [':cid' => $cartId, ':vid' => $variantId]
            );

            if ($existing) {
                $newQty = $existing['quantity'] + $quantity;
                if ($newQty > $variant['stock_quantity']) {
                    $newQty = $variant['stock_quantity'];
                }
                $db->query(
                    'UPDATE cart_items SET quantity = :qty WHERE id = :id',
                    [':qty' => $newQty, ':id' => $existing['id']]
                );
            } else {
                $db->query(
                    'INSERT INTO cart_items (cart_id, product_variant_id, quantity) VALUES (:cid, :vid, :qty)',
                    [':cid' => $cartId, ':vid' => $variantId, ':qty' => $quantity]
                );
            }

            jsonResponse([
                'success' => true,
                'message' => 'Item added to cart.',
                'cart'    => buildCartData($db, $cartId),
            ]);
        }

        // ---- UPDATE QUANTITY ----
        case 'update': {
            if ($requestMethod !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            }

            $itemId   = (int)($body['item_id'] ?? 0);
            $quantity = (int)($body['quantity'] ?? 0);

            if ($itemId <= 0) {
                jsonResponse(['success' => false, 'message' => 'Invalid cart item.'], 422);
            }

            $cartId = resolveCart($db);

            // Verify the item belongs to this cart
            $item = $db->fetchOne(
                'SELECT ci.id, pv.stock_quantity FROM cart_items ci
                 JOIN product_variants pv ON pv.id = ci.product_variant_id
                 WHERE ci.id = :iid AND ci.cart_id = :cid',
                [':iid' => $itemId, ':cid' => $cartId]
            );

            if (!$item) {
                jsonResponse(['success' => false, 'message' => 'Cart item not found.'], 404);
            }

            if ($quantity <= 0) {
                // Remove the item
                $db->query('DELETE FROM cart_items WHERE id = :id', [':id' => $itemId]);
            } else {
                $quantity = min($quantity, $item['stock_quantity']);
                $db->query(
                    'UPDATE cart_items SET quantity = :qty WHERE id = :id',
                    [':qty' => $quantity, ':id' => $itemId]
                );
            }

            jsonResponse([
                'success' => true,
                'message' => $quantity <= 0 ? 'Item removed from cart.' : 'Cart updated.',
                'cart'    => buildCartData($db, $cartId),
            ]);
        }

        // ---- REMOVE ITEM ----
        case 'remove': {
            if ($requestMethod !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            }

            $itemId = (int)($body['item_id'] ?? 0);
            if ($itemId <= 0) {
                jsonResponse(['success' => false, 'message' => 'Invalid cart item.'], 422);
            }

            $cartId = resolveCart($db);
            $db->query(
                'DELETE FROM cart_items WHERE id = :id AND cart_id = :cid',
                [':id' => $itemId, ':cid' => $cartId]
            );

            jsonResponse([
                'success' => true,
                'message' => 'Item removed from cart.',
                'cart'    => buildCartData($db, $cartId),
            ]);
        }

        // ---- CLEAR CART ----
        case 'clear': {
            if ($requestMethod !== 'POST') {
                jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
            }

            $cartId = resolveCart($db);
            $db->query('DELETE FROM cart_items WHERE cart_id = :cid', [':cid' => $cartId]);

            jsonResponse([
                'success' => true,
                'message' => 'Cart cleared.',
                'cart'    => buildCartData($db, $cartId),
            ]);
        }

        default:
            jsonResponse(['success' => false, 'message' => "Unknown action '{$action}'."], 400);
    }

} catch (\Throwable $e) {
    error_log('[NOVA Cart API] ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An unexpected error occurred. Please try again.'], 500);
}
