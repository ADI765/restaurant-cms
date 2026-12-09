<?php
/**
 * admin/settings.php — Restaurant Profile, Hours, Contact & Order Settings
 * Stitch: PFC Admin Settings design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/settings.php';

$h     = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$flash = null;

if (isset($_GET['msg']) && $_GET['msg'] === 'saved') {
    $flash = ['type' => 'success', 'msg' => 'Restaurant settings saved and published to the storefront.'];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('admin_settings')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
    } else {
        $payload = [
            'restaurant_name'         => trim($_POST['restaurant_name'] ?? 'PFC Restaurant'),
            'tagline'                 => trim($_POST['tagline'] ?? ''),
            'contact_address'         => trim($_POST['contact_address'] ?? ''),
            'contact_phone'           => trim($_POST['contact_phone'] ?? ''),
            'contact_email'           => trim($_POST['contact_email'] ?? ''),
            'hours_weekday'           => trim($_POST['hours_weekday'] ?? ''),
            'hours_saturday'          => trim($_POST['hours_saturday'] ?? ''),
            'hours_sunday'            => trim($_POST['hours_sunday'] ?? ''),
            'orders_enabled'          => isset($_POST['orders_enabled']) ? '1' : '0',
            'delivery_fee'            => number_format(max(0, (float) ($_POST['delivery_fee'] ?? 0)), 2, '.', ''),
            'free_delivery_threshold' => number_format(max(0, (float) ($_POST['free_delivery_threshold'] ?? 0)), 2, '.', ''),
            'min_order_amount'        => number_format(max(0, (float) ($_POST['min_order_amount'] ?? 0)), 2, '.', ''),
        ];

        if ($payload['restaurant_name'] === '') {
            $flash = ['type' => 'error', 'msg' => 'Restaurant name cannot be empty.'];
        } elseif ($payload['contact_email'] !== '' && !filter_var($payload['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $flash = ['type' => 'error', 'msg' => 'Please enter a valid contact email address.'];
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            if ($stmt) {
                foreach ($payload as $k => $v) {
                    $stmt->bind_param('ss', $k, $v);
                    $stmt->execute();
                }
                $stmt->close();
                header('Location: settings.php?msg=saved');
                exit;
            }
            $flash = ['type' => 'error', 'msg' => 'Failed to save settings.'];
        }
    }
}

$settings   = get_site_settings($conn);
$activePage = 'settings';
$pageTitle  = 'Admin Settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface overflow-x-hidden">

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

<div class="lg:pl-64 min-w-0 overflow-x-hidden">
  <?php require_once __DIR__ . '/../includes/admin_header.php'; ?>

  <main class="pt-14 lg:pt-16 px-3 sm:px-6 lg:px-8 pb-8 bg-surface min-h-screen min-w-0">
    <div class="max-w-5xl mx-auto min-w-0">

      <div class="mb-4 sm:mb-7 mt-3 sm:mt-6">
        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-primary-container">Store Configuration</span>
        <h1 class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-on-surface mt-0.5">Restaurant Settings</h1>
        <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Changes here immediately update your public storefront and checkout rules.</p>
      </div>

      <?php if ($flash !== null): ?>
        <div class="flex items-center gap-3 p-4 rounded-2xl mb-6 <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>" role="alert">
          <span class="material-symbols-outlined text-xl icon-filled"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
          <p class="text-sm font-semibold"><?= $h($flash['msg']) ?></p>
        </div>
      <?php endif; ?>

      <form method="POST" action="settings.php" class="space-y-6">
        <?= csrf_field('admin_settings') ?>

        <!-- Restaurant Profile -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-outline-variant/40 space-y-5">
          <h2 class="text-lg font-extrabold text-on-surface pb-3 border-b border-surface-container">Restaurant Profile</h2>

          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="restaurant_name">Restaurant Name *</label>
            <input id="restaurant_name" type="text" name="restaurant_name" value="<?= $h($settings['restaurant_name']) ?>" required maxlength="100"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
          </div>

          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="tagline">Storefront Tagline</label>
            <textarea id="tagline" name="tagline" rows="2" maxlength="300"
                      class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container resize-none"><?= $h($settings['tagline']) ?></textarea>
          </div>
        </section>

        <!-- Contact & Location -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-outline-variant/40 space-y-5">
          <h2 class="text-lg font-extrabold text-on-surface pb-3 border-b border-surface-container">Contact &amp; Location</h2>

          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact_address">Street Address</label>
            <input id="contact_address" type="text" name="contact_address" value="<?= $h($settings['contact_address']) ?>" maxlength="250"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact_phone">Phone Number</label>
              <input id="contact_phone" type="text" name="contact_phone" value="<?= $h($settings['contact_phone']) ?>" maxlength="50"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact_email">Contact Email</label>
              <input id="contact_email" type="email" name="contact_email" value="<?= $h($settings['contact_email']) ?>" maxlength="150"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
          </div>
        </section>

        <!-- Opening Hours -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-outline-variant/40 space-y-5">
          <h2 class="text-lg font-extrabold text-on-surface pb-3 border-b border-surface-container">Opening Hours</h2>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="hours_weekday">Mon – Fri</label>
              <input id="hours_weekday" type="text" name="hours_weekday" value="<?= $h($settings['hours_weekday']) ?>" maxlength="80"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="hours_saturday">Saturday</label>
              <input id="hours_saturday" type="text" name="hours_saturday" value="<?= $h($settings['hours_saturday']) ?>" maxlength="80"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="hours_sunday">Sunday</label>
              <input id="hours_sunday" type="text" name="hours_sunday" value="<?= $h($settings['hours_sunday']) ?>" maxlength="80"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
          </div>
        </section>

        <!-- Ordering & Delivery Rules -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-outline-variant/40 space-y-5">
          <h2 class="text-lg font-extrabold text-on-surface pb-3 border-b border-surface-container">Ordering &amp; Delivery Settings</h2>

          <label class="flex items-center gap-3 cursor-pointer select-none">
            <input type="checkbox" name="orders_enabled" value="1" class="w-4 h-4 accent-[#E50914]"
                   <?= ($settings['orders_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
            <span class="text-sm font-bold text-on-surface">Accept Online Orders</span>
          </label>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="delivery_fee">Delivery Fee (&#x20B9;)</label>
              <input id="delivery_fee" type="number" step="0.01" min="0" name="delivery_fee" value="<?= $h($settings['delivery_fee']) ?>"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="free_delivery_threshold">Free Delivery Above (&#x20B9;)</label>
              <input id="free_delivery_threshold" type="number" step="0.01" min="0" name="free_delivery_threshold" value="<?= $h($settings['free_delivery_threshold']) ?>"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="min_order_amount">Min Order Amount (&#x20B9;)</label>
              <input id="min_order_amount" type="number" step="0.01" min="0" name="min_order_amount" value="<?= $h($settings['min_order_amount']) ?>"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
            </div>
          </div>
        </section>

        <div class="flex justify-end">
          <button type="submit"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
            <span class="material-symbols-outlined text-lg icon-filled">save</span>
            Save Settings
          </button>
        </div>
      </form>

    </div>
  </main>
</div>

</body>
</html>
