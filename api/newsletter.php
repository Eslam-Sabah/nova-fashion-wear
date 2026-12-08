<?php
/**
 * NØVA Fashion Wear — Newsletter Subscription API
 * File: api/newsletter.php
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$email = trim($_POST['email'] ?? '');
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flashMessage('success', 'Thank you for subscribing to the NØVA Inner Circle. Use code NOVA10 for 10% off.');
} else {
    flashMessage('error', 'Please enter a valid email address.');
}

$referrer = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/index.php');
header('Location: ' . $referrer);
exit;
