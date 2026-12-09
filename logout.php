<?php
/**
 * logout.php — Customer logout (only clears customer_* session keys; never touches admin_*).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset(
    $_SESSION['customer_id'],
    $_SESSION['customer_name'],
    $_SESSION['customer_email'],
    $_SESSION['cart']
);
session_regenerate_id(true);

header('Location: index.php');
exit;