<?php
/**
 * NØVA Admin — Entry Point
 * Checks for admin role, redirects accordingly.
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php?redirect=admin');
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php?error=unauthorized');
    exit;
}

header('Location: dashboard.php');
exit;
