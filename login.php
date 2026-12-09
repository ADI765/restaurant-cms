<?php
/**
 * login.php — Customer Sign In (strictly decoupled from admin/login.php)
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/settings.php';

if (is_customer_logged_in()) {
    header('Location: index.php');
    exit;
}

$h        = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$settings = get_site_settings($conn);

$allowed_redirects = [
    'index'  => 'index.php',
    'menu'   => 'menu.php',
    'cart'   => 'cart.php',
    'orders' => 'orders.php',
];
$redirect_key = $_GET['redirect'] ?? $_POST['redirect'] ?? 'index';
if (!isset($allowed_redirects[$redirect_key])) {
    $redirect_key = 'index';
}
$redirect = $allowed_redirects[$redirect_key];

$email = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('customer_login')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } else {
            $stmt = $conn->prepare('SELECT id, full_name, email, password_hash FROM customers WHERE email = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $res  = $stmt->get_result();
                $cust = $res->fetch_assoc();
                $stmt->close();

                if ($cust && !empty($cust['password_hash']) && password_verify($password, $cust['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['customer_id']    = (int) $cust['id'];
                    $_SESSION['customer_name']  = $cust['full_name'];
                    $_SESSION['customer_email'] = $cust['email'];

                    header('Location: ' . $redirect);
                    exit;
                } else {
                    $error = 'Invalid email or password.';
                }
            } else {
                $error = 'Unable to sign in right now. Please try again.';
            }
        }
    }
}

$pageTitle = 'Sign In — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="pt-28 pb-16 min-h-[80vh] flex items-center justify-center px-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow-card border border-outline-variant/40 overflow-hidden">
    <div class="bg-primary-container px-8 py-6 text-center">
      <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center mx-auto mb-2">
        <span class="material-symbols-outlined text-white text-2xl icon-filled">person</span>
      </div>
      <h1 class="text-xl font-extrabold text-white">Customer Sign In</h1>
      <p class="text-xs text-white/80 mt-1">Sign in to place orders and track your deliveries</p>
    </div>

    <div class="p-8">
      <?php if ($error !== ''): ?>
        <div class="flex items-center gap-2.5 p-3.5 rounded-xl bg-error-container border border-error/30 mb-5" role="alert">
          <span class="material-symbols-outlined text-on-error-container text-lg icon-filled">error</span>
          <p class="text-sm font-medium text-on-error-container"><?= $h($error) ?></p>
        </div>
      <?php endif; ?>

      <a href="google-login.php<?= $redirect_key !== 'index' ? '?redirect=' . urlencode($redirect_key) : '' ?>"
         class="w-full flex items-center justify-center gap-3 bg-white border border-outline-variant text-on-surface font-semibold text-sm py-3 px-4 rounded-full hover:bg-surface-container-low transition-all shadow-sm mb-5">
        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google" class="w-5 h-5">
        <span>Continue with Google</span>
      </a>

      <div class="relative flex items-center justify-center mb-5">
        <div class="border-t border-surface-container w-full"></div>
        <span class="bg-white px-3 text-xs font-bold uppercase text-on-surface-variant">or</span>
        <div class="border-t border-surface-container w-full"></div>
      </div>

      <form method="POST" action="login.php" class="space-y-4">
        <?= csrf_field('customer_login') ?>
        <input type="hidden" name="redirect" value="<?= $h($redirect_key) ?>">

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="email">
            Email Address
          </label>
          <input id="email" type="email" name="email" value="<?= $h($email) ?>" required autofocus
                 placeholder="you@example.com"
                 class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="password">
            Password
          </label>
          <input id="password" type="password" name="password" required
                 placeholder="Enter your password"
                 class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
        </div>

        <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
          <span class="material-symbols-outlined text-lg icon-filled">login</span>
          Sign In
        </button>
      </form>

      <div class="mt-6 pt-5 border-t border-surface-container text-center text-sm text-on-surface-variant">
        New here?
        <a href="register.php<?= $redirect_key !== 'index' ? '?redirect=' . urlencode($redirect_key) : '' ?>"
           class="font-bold text-primary-container hover:underline">
          Create a Customer Account
        </a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>