<?php
/**
 * includes/customer_auth.php — Customer session helpers (strictly isolated from admin_*).
 *
 * Customer session keys:
 *   $_SESSION['customer_id']
 *   $_SESSION['customer_name']
 *   $_SESSION['customer_email']
 *
 * Admin session keys (never read or written here):
 *   $_SESSION['admin_id']
 *   $_SESSION['admin_username']
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_customer_logged_in(): bool
{
    return !empty($_SESSION['customer_id']) && !empty($_SESSION['customer_email']);
}

function current_customer_name(?mysqli $conn = null): string
{
    if (!is_customer_logged_in()) {
        return '';
    }
    $name = trim((string) ($_SESSION['customer_name'] ?? ''));
    if ($name !== '') {
        return $name;
    }
    if ($conn instanceof mysqli) {
        $cid  = (int) $_SESSION['customer_id'];
        $stmt = $conn->prepare('SELECT full_name FROM customers WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $cid);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($res && !empty($res['full_name'])) {
                $_SESSION['customer_name'] = $res['full_name'];
                return (string) $res['full_name'];
            }
        }
    }
    return 'Customer';
}

function require_customer_login(string $redirect = 'login.php'): void
{
    if (!is_customer_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function cart_item_count(): int
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count += max(0, (int) $qty);
    }
    return $count;
}
