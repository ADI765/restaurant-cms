<?php
/**
 * includes/csrf.php — CSRF token generation & validation helper.
 * Separate tokens for storefront/customer vs admin forms or unified session token.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(string $scope = 'default'): string
{
    if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    if (empty($_SESSION['csrf_tokens'][$scope])) {
        $_SESSION['csrf_tokens'][$scope] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_tokens'][$scope];
}

function csrf_field(string $scope = 'default'): string
{
    $token = htmlspecialchars(csrf_token($scope), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verify_csrf(string $scope = 'default'): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    $stored    = $_SESSION['csrf_tokens'][$scope] ?? '';
    if (!is_string($submitted) || !is_string($stored) || $submitted === '' || $stored === '') {
        return false;
    }
    return hash_equals($stored, $submitted);
}
