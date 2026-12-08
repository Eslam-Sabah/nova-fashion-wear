<?php
/**
 * NØVA Fashion Wear — Orders API
 * File: api/orders.php
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$db = Database::getInstance();

if ($method === 'GET') {
    $orderNumber = trim($_GET['order_number'] ?? '');
    if (empty($orderNumber)) {
        jsonResponse(['success' => false, 'message' => 'Order number is required.'], 400);
    }

    try {
        $order = $db->fetchOne(
            'SELECT o.*, u.email, u.first_name, u.last_name 
               FROM orders o 
          LEFT JOIN users u ON u.id = o.user_id 
              WHERE o.order_number = :num LIMIT 1',
            [':num' => $orderNumber]
        );

        if (!$order) {
            jsonResponse(['success' => false, 'message' => 'Order not found.'], 404);
        }

        // Check permission if logged in or allow tracking
        $items = $db->fetchAll(
            'SELECT * FROM order_items WHERE order_id = :oid',
            [':oid' => $order['id']]
        );

        jsonResponse([
            'success' => true,
            'order' => [
                'order_number'    => $order['order_number'],
                'status'          => $order['status'],
                'total_amount'    => (float)$order['total_amount'],
                'subtotal'        => (float)$order['subtotal'],
                'shipping_amount' => (float)$order['shipping_amount'],
                'discount_amount' => (float)$order['discount_amount'],
                'payment_method'  => $order['payment_method'],
                'payment_status'  => $order['payment_status'],
                'created_at'      => $order['created_at'],
                'items'           => $items,
            ]
        ]);
    } catch (\Throwable $e) {
        jsonResponse(['success' => false, 'message' => 'Failed to fetch order details.'], 500);
    }
}

if ($method === 'POST') {
    // Cancel order action
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel') {
        requireLogin();
        $orderId = (int)($_POST['order_id'] ?? 0);
        $user = getCurrentUser();

        $order = $db->fetchOne(
            'SELECT id, status FROM orders WHERE id = :id AND user_id = :uid',
            [':id' => $orderId, ':uid' => $user['id']]
        );

        if (!$order) {
            jsonResponse(['success' => false, 'message' => 'Order not found.'], 404);
        }

        if ($order['status'] !== 'pending') {
            jsonResponse(['success' => false, 'message' => 'Only pending orders can be cancelled.'], 400);
        }

        $db->query("UPDATE orders SET status = 'cancelled' WHERE id = :id", [':id' => $orderId]);
        jsonResponse(['success' => true, 'message' => 'Order has been cancelled successfully.']);
    }

    jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
}
