<?php
/**
 * NØVA Fashion Wear — Wishlist API
 * File: api/wishlist.php
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Please sign in to save items to your wishlist.', 'require_login' => true], 401);
}

$db = Database::getInstance();
$userId = (int)$_SESSION['user_id'];
$productId = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

if ($productId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid product.'], 400);
}

try {
    // Ensure wishlist exists for user
    $wishlist = $db->fetchOne('SELECT id FROM wishlists WHERE user_id = :uid LIMIT 1', [':uid' => $userId]);
    if (!$wishlist) {
        $db->query('INSERT INTO wishlists (user_id) VALUES (:uid)', [':uid' => $userId]);
        $wishlistId = (int)$db->lastInsertId();
    } else {
        $wishlistId = (int)$wishlist['id'];
    }

    // Check if product is already in wishlist
    $exists = $db->fetchOne(
        'SELECT id FROM wishlist_items WHERE wishlist_id = :wid AND product_id = :pid LIMIT 1',
        [':wid' => $wishlistId, ':pid' => $productId]
    );

    $isAdded = false;
    if ($exists) {
        // Remove
        $db->query('DELETE FROM wishlist_items WHERE wishlist_id = :wid AND product_id = :pid', [':wid' => $wishlistId, ':pid' => $productId]);
        $isAdded = false;
        $message = 'Removed from your wishlist.';
    } else {
        // Add
        $db->query('INSERT INTO wishlist_items (wishlist_id, product_id) VALUES (:wid, :pid)', [':wid' => $wishlistId, ':pid' => $productId]);
        $isAdded = true;
        $message = 'Added to your wishlist!';
    }

    // Total wishlist count
    $count = (int)$db->fetchOne('SELECT COUNT(*) as c FROM wishlist_items WHERE wishlist_id = :wid', [':wid' => $wishlistId])['c'];

    jsonResponse([
        'success'   => true,
        'message'   => $message,
        'is_added'  => $isAdded,
        'count'     => $count
    ]);
} catch (\Throwable $e) {
    jsonResponse(['success' => false, 'message' => 'Failed to update wishlist.'], 500);
}
