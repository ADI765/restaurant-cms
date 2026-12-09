<?php
/**
 * includes/auth_check.php — Session / auth guard
 *
 * Checks $_SESSION['admin_id'] and $_SESSION['admin_username'].
 * Redirects unauthenticated requests to login.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_username'])) {
    header('Location: login.php');
    exit;
}
