<?php
/**
 * NØVA Fashion Wear — Category Landing Page
 * File: pages/category.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    redirect(BASE_URL . '/shop.php');
}

$db = Database::getInstance();
$category = null;
try {
    $category = $db->fetchOne(
        'SELECT * FROM categories WHERE slug = :slug AND is_active = 1 LIMIT 1',
        [':slug' => $slug]
    );
} catch (\Throwable $e) {}

if (!$category) {
    redirect(BASE_URL . '/shop.php');
}

// Redirect to shop with preset category
header('Location: ' . BASE_URL . '/shop.php?category=' . urlencode($slug));
exit;
