<?php
/**
 * admin/logout.php — Admin logout (only clears admin_* session keys; decoupled from customer_*).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['admin_id'], $_SESSION['admin_username']);
session_regenerate_id(true);

header('Location: login.php');
exit;
