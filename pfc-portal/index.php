<?php
/**
 * admin/login.php — PFC Admin Sign In
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// If already logged in, go to dashboard
if (!empty($_SESSION['admin_id'])) {
  header('Location: dashboard.php');
  exit;
}

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $remember = !empty($_POST['remember_me']);

  if ($username === '' || $password === '') {
    $err = 'Please enter both username and password.';
  } else {
    $stmt = $conn->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    if ($stmt) {
      $stmt->bind_param('s', $username);
      $stmt->execute();
      $admin = $stmt->get_result()->fetch_assoc();
      $stmt->close();

      if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        if ($remember) {
          $params = session_get_cookie_params();
          setcookie(
            session_name(),
            session_id(),
            time() + (7 * 24 * 60 * 60),
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
          );
        }

        header('Location: index.php');
        exit;
      } else {
        $err = 'Invalid username or password.';
      }
    } else {
      $err = 'Login service unavailable. Please try again.';
    }
  }
}

$pageTitle = 'Sign In — PFC Admin';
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
        <h2 class="text-xl font-extrabold text-on-surface">Sign In</h2>
        <p class="text-xs text-on-surface-variant mt-1">Manage categories, menu items, and more.</p>
      </div>

      <?php if ($err !== ''): ?>
        <div
          class="flex items-center gap-2.5 p-3.5 rounded-2xl bg-error-container border border-error/20 text-on-error-container text-xs font-semibold"
          role="alert">
          <span class="material-symbols-outlined text-lg icon-filled">error</span>
          <span><?= $h($err) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="index.php" class="space-y-4">
        <div>
          <label for="username"
            class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">Username</label>
          <div class="relative">
            <span
              class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">person</span>
            <input id="username" type="text" name="username" required autocomplete="username" placeholder="username"
              class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label for="password"
              class="block text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Password</label>
            <a href="forgot-password.php" class="text-[11px] font-bold text-primary-container hover:underline">Forgot
              Password?</a>
          </div>
          <div class="relative">
            <span
              class="material-symbols-outlined text-lg text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2">lock</span>
            <input id="password" type="password" name="password" required autocomplete="current-password"
              placeholder="••••••••"
              class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low border border-outline-variant/60 text-sm focus:outline-none focus:border-primary-container">
          </div>
        </div>

        <label class="inline-flex items-center gap-2 text-xs text-on-surface-variant cursor-pointer select-none">
          <!--   <input type="checkbox" name="remember_me" value="1" class="rounded border-outline-variant text-primary-container focus:ring-primary-container">
         <span>Remember me for 7 days</span> -->
        </label>

        <button type="submit"
          class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
          <span class="material-symbols-outlined text-lg">login</span>
          Sign In
        </button>
      </form>
    </div>
  </div>

</body>

</html>