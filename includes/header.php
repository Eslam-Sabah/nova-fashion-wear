<?php
/**
 * NØVA Fashion Wear — HTML <head> partial
 * File: includes/header.php
 *
 * Usage:
 *   $pageTitle = 'Shop'; // optional — defaults to APP_NAME
 *   require_once 'includes/header.php';
 */
$pageTitle    = isset($pageTitle) ? sanitize($pageTitle) . ' | ' . APP_NAME : APP_NAME . ' — ' . APP_SLOGAN;
$pageDesc     = $pageDesc    ?? 'NØVA Fashion Wear — premium clothing and accessories crafted for those who wear the difference.';
$pageKeywords = $pageKeywords ?? 'fashion, clothing, luxury wear, mens fashion, womens fashion, NØVA';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- SEO Meta -->
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords"    content="<?= htmlspecialchars($pageKeywords, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author"      content="NØVA Fashion Wear">
    <meta name="robots"      content="index, follow">

    <!-- Open Graph -->
    <meta property="og:type"        content="website">
    <meta property="og:title"       content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url"         content="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image"       content="<?= ASSETS_URL ?>/img/og-cover.jpg">
    <meta property="og:site_name"   content="NØVA Fashion Wear">

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:title"       content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image"       content="<?= ASSETS_URL ?>/img/og-cover.jpg">

    <!-- Favicon -->
    <link rel="icon"             type="image/x-icon"   href="<?= ASSETS_URL ?>/img/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180"       href="<?= ASSETS_URL ?>/img/apple-touch-icon.png">

    <!-- Google Fonts: Cinzel (brand headings) + Inter (body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS CDN -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- Font Awesome 6 Free CDN -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
          integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6Q=="
          crossorigin="anonymous"
          referrerpolicy="no-referrer">

    <!-- NØVA Custom Stylesheet -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/nova.css">

    <!-- Anti-flicker Theme Script -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('nova_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    <?php if (isset($extraCss)): ?>
        <!-- Page-specific CSS -->
        <?= $extraCss ?>
    <?php endif; ?>
</head>
<body>
