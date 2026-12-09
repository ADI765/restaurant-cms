<?php
/**
 * admin/delete.php — Delete a menu item or category (POST + CSRF only)
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$type = $_POST['type'] ?? $_GET['type'] ?? 'item';
$redirectBase = ($type === 'category') ? 'categories.php' : 'items.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . $redirectBase . '?msg=error');
    exit;
}

if (!verify_csrf('admin_delete')) {
    error_log('admin/delete.php: CSRF verification failed');
    header('Location: ' . $redirectBase . '?msg=error');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0 || !in_array($type, ['category', 'item'], true)) {
    header('Location: ' . $redirectBase . '?msg=error');
    exit;
}

try {
    if ($type === 'category') {
        $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
        if (!$stmt) {
            error_log('admin/delete.php category prepare failed: ' . $conn->error);
            header('Location: categories.php?msg=error');
            exit;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        header('Location: categories.php?msg=' . ($affected > 0 ? 'deleted' : 'error'));
        exit;
    }

    // $type === 'item'
    $image_path = '';
    $sel = $conn->prepare('SELECT image_path FROM menu_items WHERE id = ? LIMIT 1');
    if ($sel) {
        $sel->bind_param('i', $id);
        $sel->execute();
        $sel->bind_result($image_path);
        $sel->fetch();
        $sel->close();
    }

    $del = $conn->prepare('DELETE FROM menu_items WHERE id = ?');
    if (!$del) {
        error_log('admin/delete.php item prepare failed: ' . $conn->error);
        header('Location: items.php?msg=error');
        exit;
    }
    $del->bind_param('i', $id);
    $del->execute();
    $affected = $del->affected_rows;
    $del->close();

    if ($affected > 0 && !empty($image_path)) {
        $safe_name = basename((string) $image_path);
        $file_path = __DIR__ . '/../uploads/' . $safe_name;
        if ($safe_name !== '' && is_file($file_path)) {
            @unlink($file_path);
        }
    }

    header('Location: items.php?msg=' . ($affected > 0 ? 'deleted' : 'error'));
    exit;
} catch (Throwable $e) {
    error_log('admin/delete.php error: ' . $e->getMessage());
    header('Location: ' . $redirectBase . '?msg=error');
    exit;
}
