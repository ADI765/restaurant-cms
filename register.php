<?php
/**
 * register.php — Customer Account Registration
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

$full_name = '';
$email     = '';
$phone     = '';
$address   = '';
$error     = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('customer_register')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $full_name        = trim($_POST['full_name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $address          = trim($_POST['address'] ?? '');
        $password         = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($full_name === '' || strlen($full_name) > 100) {
            $error = 'Please enter your full name (max 100 characters).';
        } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = 'Please enter a valid email address.';
        } elseif ($phone === '' || strlen($phone) > 30) {
            $error = 'Please enter a valid phone number.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Check duplicate email
            $chk = $conn->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
            $chk->bind_param('s', $email);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'An account with this email already exists.';
                $chk->close();
            } else {
                $chk->close();
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $conn->prepare('INSERT INTO customers (full_name, email, phone, address, password_hash) VALUES (?, ?, ?, ?, ?)');
                if ($ins) {
                    $ins->bind_param('sssss', $full_name, $email, $phone, $address, $hash);
                    if ($ins->execute()) {
                        $new_id = (int) $ins->insert_id;
                        $ins->close();

                        session_regenerate_id(true);
                        $_SESSION['customer_id']    = $new_id;
                        $_SESSION['customer_name']  = $full_name;
                        $_SESSION['customer_email'] = $email;

                        header('Location: ' . $redirect);
                        exit;
                    }
                    $ins->close();
                }
                $error = 'Could not create your account right now. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create Account — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="pt-28 pb-16 min-h-[80vh] flex items-center justify-center px-4">
  <div class="w-full max-w-lg bg-white rounded-2xl shadow-card border border-outline-variant/40 overflow-hidden">
    <div class="bg-secondary-container px-8 py-6 text-center">
      <h1 class="text-xl font-extrabold text-on-secondary-container">Create Customer Account</h1>
      <p class="text-xs text-on-secondary-container/80 mt-1">Order faster and track every meal from our kitchen</p>
    </div>

    <div class="p-8">
      <?php if ($error !== ''): ?>
        <div class="flex items-center gap-2.5 p-3.5 rounded-xl bg-error-container border border-error/30 mb-5" role="alert">
          <span class="material-symbols-outlined text-on-error-container text-lg icon-filled">error</span>
          <p class="text-sm font-medium text-on-error-container"><?= $h($error) ?></p>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php" class="space-y-4">
        <?= csrf_field('customer_register') ?>
        <input type="hidden" name="redirect" value="<?= $h($redirect_key) ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="full_name">
              Full Name <span class="text-primary-container">*</span>
            </label>
            <input id="full_name" type="text" name="full_name" value="<?= $h($full_name) ?>" required maxlength="100"
                   placeholder="e.g. Priya Sharma"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
          </div>

          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="phone">
              Phone Number <span class="text-primary-container">*</span>
            </label>
            <input id="phone" type="text" name="phone" value="<?= $h($phone) ?>" required maxlength="30"
                   placeholder="+91 98765 43210"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="email">
            Email Address <span class="text-primary-container">*</span>
          </label>
          <input id="email" type="email" name="email" value="<?= $h($email) ?>" required maxlength="150"
                 placeholder="you@example.com"
                 class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="address">
            Default Delivery Address
          </label>
          <textarea id="address" name="address" rows="2" maxlength="500"
                    placeholder="House/Flat No, Street, Landmark"
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 resize-none"><?= $h($address) ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="password">
              Password <span class="text-primary-container">*</span>
            </label>
            <input id="password" type="password" name="password" required minlength="6"
                   placeholder="Min 6 characters"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
          </div>

          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="confirm_password">
              Confirm Password <span class="text-primary-container">*</span>
            </label>
            <input id="confirm_password" type="password" name="confirm_password" required minlength="6"
                   placeholder="Repeat password"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
          </div>
        </div>

        <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md mt-2">
          <span class="material-symbols-outlined text-lg icon-filled">person_add</span>
          Create Account
        </button>
      </form>

      <div class="mt-6 pt-5 border-t border-surface-container text-center text-sm text-on-surface-variant">
        Already have an account?
        <a href="login.php<?= $redirect_key !== 'index' ? '?redirect=' . urlencode($redirect_key) : '' ?>"
           class="font-bold text-primary-container hover:underline">
          Sign In
        </a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
