<?php
/**
 * admin/forgot-password.php — Reset Admin Password using Recovery Key
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$msg = '';
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $recoveryKey = trim($_POST['recovery_key'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($username === '' || $recoveryKey === '' || $newPass === '') {
        $err = 'All fields are required.';
    } elseif ($newPass !== $confirmPass) {
        $err = 'New passwords do not match.';
    } elseif (strlen($newPass) < 6) {
        $err = 'Password must be at least 6 characters.';
    } else {
        $stmt = $conn->prepare('SELECT id, recovery_key_hash FROM users WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$admin || empty($admin['recovery_key_hash']) || !password_verify($recoveryKey, $admin['recovery_key_hash'])) {
                $err = 'Invalid username or recovery key.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                if ($upd) {
                    $upd->bind_param('si', $newHash, $admin['id']);
                    $upd->execute();
                    $upd->close();
                    $msg = 'Password reset! You can now sign in with your new password.';
                } else {
                    $err = 'Could not update password. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Reset Password — PFC Admin';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>

<body class="min-h-screen bg-canvas font-sans text-on-surface flex flex-col items-center justify-center px-4 py-10">

    <!-- Back link -->
    <a href="../index.php"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-on-surface-variant hover:text-on-surface mb-6 transition-colors">
        <span class="material-symbols-outlined text-base">arrow_back</span>
        Back to Restaurant
    </a>

    <!-- Card -->
    <div class="w-full max-w-md bg-white rounded-3xl shadow-card border border-outline-variant/40 overflow-hidden">

        <!-- Red Header -->
        <div class="bg-primary-container text-white px-8 py-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-white p-1.5 mx-auto mb-3 shadow-sm flex items-center justify-center">
                <img src="../favicon.png" alt="PFC Logo" class="w-full h-full object-contain rounded-xl">
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight">PFC Admin</h1>
            <p class="text-xs text-white/85 mt-0.5">Management Panel</p>
        </div>

        <!-- Form Body -->
        <div class="p-8 space-y-5">
            <div>
                <h2 class="text-xl font-extrabold text-on-surface">Reset Password</h2>
                <p class="text-xs text-on-surface-variant mt-1">Enter your admin username and recovery key to set a new
                    password.</p>
            </div>

            <?php if ($err !== ''): ?>
                <div class="flex items-center gap-2.5 p-3.5 rounded-2xl bg-error-container border border-error/20 text-on-error-container text-xs font-semibold"
                    role="alert">
                    <span class="material-symbols-outlined text-lg icon-filled">error</span>
                    <span>
                        <?= $h($err) ?>
                    </span>
                </div>
            <?php elseif ($msg !== ''): ?>
                <div class="flex items-center gap-2.5 p-3.5 rounded-2xl bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container text-xs font-semibold"
                    role="status">
                    <span class="material-symbols-outlined text-lg icon-filled">check_circle</span>
                    <span>
                        <?= $h($msg) ?>
                    </span>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot-password.php" class="space-y-4">
                <div>
                    <label for="username"
                        class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">Username</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">person</span>
                        <input id="username" type="text" name="username" required autocomplete="username"
                            placeholder="admin"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>

                <div>
                    <label for="recovery_key"
                        class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">Recovery
                        Key</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">vpn_key</span>
                        <input id="recovery_key" type="password" name="recovery_key" required
                            placeholder="Enter your secret recovery key"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>

                <div>
                    <label for="new_password"
                        class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">New
                        Password</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">lock</span>
                        <input id="new_password" type="password" name="new_password" required minlength="6"
                            autocomplete="new-password" placeholder="At least 6 characters"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>

                <div>
                    <label for="confirm_password"
                        class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">Confirm
                        New Password</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">lock_reset</span>
                        <input id="confirm_password" type="password" name="confirm_password" required minlength="6"
                            autocomplete="new-password" placeholder="Re-enter new password"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
                    </div>
                </div>

                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
                    <span class="material-symbols-outlined text-lg">key</span>
                    Reset Password
                </button>
            </form>

            <div class="pt-2 text-center">
                <a href="index.php" class="text-xs font-bold text-primary-container hover:underline">
                    ← Back to Sign In
                </a>
            </div>
        </div>
    </div>

</body>

</html>