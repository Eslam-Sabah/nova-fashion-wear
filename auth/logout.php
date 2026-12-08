<?php
/**
 * NØVA Fashion Wear — User Logout
 * File: auth/logout.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

logoutUser();
flashMessage('info', 'You have been signed out successfully.');
redirect(BASE_URL . '/index.php');
