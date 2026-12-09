<?php
/**
 * orders.php — Customer Order History & Live Status Tracker
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/settings.php';

require_customer_login('login.php?redirect=orders');

$h           = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$settings    = get_site_settings($conn);
$customer_id = (int) $_SESSION['customer_id'];
$placed_id   = isset($_GET['placed']) ? (int) $_GET['placed'] : 0;
$payment_msg = $_GET['payment'] ?? '';

$orders = [];
$stmt   = $conn->prepare(
    'SELECT id, customer_name, customer_phone, delivery_address, order_notes, subtotal, delivery_fee, total_amount, status, payment_status, razorpay_payment_id, created_at
     FROM orders
     WHERE customer_id = ?
     ORDER BY created_at DESC'
);
if ($stmt) {
    $stmt->bind_param('i', $customer_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $row['items'] = [];
        $orders[(int) $row['id']] = $row;
    }
    $stmt->close();
}

if (!empty($orders)) {
    $ids          = array_keys($orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types        = str_repeat('i', count($ids));
    $oi           = $conn->prepare("SELECT order_id, item_title, unit_price, quantity, line_total FROM order_items WHERE order_id IN ($placeholders)");
    if ($oi) {
        $oi->bind_param($types, ...$ids);
        $oi->execute();
        $res = $oi->get_result();
        while ($item = $res->fetch_assoc()) {
            $orders[(int) $item['order_id']]['items'][] = $item;
        }
        $oi->close();
    }
}

$status_styles = [
    'Pending'          => 'bg-secondary-fixed/40 text-on-secondary-fixed-variant',
    'Preparing'        => 'bg-primary-fixed/40 text-on-primary-fixed-variant',
    'Out for Delivery' => 'bg-secondary-container text-on-secondary-container',
    'Completed'        => 'bg-emerald-100 text-emerald-800',
    'Cancelled'        => 'bg-error-container text-on-error-container',
];

$pageTitle = 'My Orders — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<section class="pt-28 pb-10 bg-canvas">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Customer Portal</span>
      <h1 class="text-3xl font-extrabold text-on-surface mt-1">My Orders</h1>
      <p class="text-sm text-on-surface-variant mt-1">Signed in as <?= $h($_SESSION['customer_name'] ?? '') ?></p>
    </div>
    <a href="menu.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary-container text-white text-sm font-bold hover:bg-primary">
      <span class="material-symbols-outlined text-base icon-filled">restaurant_menu</span>
      Order More Food
    </a>
  </div>
</section>

<main class="py-10 bg-surface min-h-[55vh]">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    <?php if ($placed_id > 0): ?>
      <div class="flex items-center gap-3 p-4 rounded-2xl bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container" role="alert">
        <span class="material-symbols-outlined text-xl icon-filled">check_circle</span>
        <p class="text-sm font-semibold">Order #<?= $placed_id ?> placed successfully! Our kitchen has received your order.</p>
      </div>
    <?php endif; ?>

    <?php if ($payment_msg === 'success'): ?>
      <div class="flex items-center gap-3 p-4 rounded-2xl bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container" role="alert">
        <span class="material-symbols-outlined text-xl icon-filled">check_circle</span>
        <p class="text-sm font-semibold">Payment confirmed for your order. Our kitchen has received it.</p>
      </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
      <div class="bg-white rounded-2xl p-12 text-center shadow-sm border border-outline-variant/40">
        <span class="material-symbols-outlined text-5xl text-on-surface-variant mb-3 block">receipt_long</span>
        <h2 class="text-lg font-extrabold text-on-surface mb-1">No orders yet</h2>
        <p class="text-sm text-on-surface-variant mb-6">Explore our menu and place your first order!</p>
        <a href="menu.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-primary-container text-white text-sm font-bold hover:bg-primary">
          Browse Menu
        </a>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $order):
        $badgeClass   = $status_styles[$order['status']] ?? 'bg-surface-container text-on-surface';
        $payStatus    = strtolower((string) ($order['payment_status'] ?? 'pending'));
        $payClass     = match ($payStatus) {
            'paid'           => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'simulated_paid' => 'bg-amber-100 text-amber-900 border-amber-300',
            default          => 'bg-surface-container-low text-on-surface-variant border-outline-variant',
        };
        $payLabel     = match ($payStatus) {
            'paid'           => 'Paid',
            'simulated_paid' => 'Simulated Paid',
            default          => 'Payment Pending',
        };
        $payRef       = trim((string) ($order['razorpay_payment_id'] ?? ''));
      ?>
      <article class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant/40">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-surface-container">
          <div>
            <div class="flex flex-wrap items-center gap-2.5">
              <span class="text-base font-extrabold text-on-surface">Order #<?= (int) $order['id'] ?></span>
              <span class="px-3 py-0.5 rounded-full text-xs font-bold <?= $badgeClass ?>">
                <?= $h($order['status']) ?>
              </span>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border <?= $payClass ?>">
                <?= $h($payLabel) ?>
              </span>
              <?php if ($payStatus === 'pending'): ?>
                <a href="pay-order.php?order_id=<?= (int) $order['id'] ?>"
                   class="text-xs font-bold text-primary-container hover:underline">
                  Pay Now &rarr;
                </a>
              <?php endif; ?>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
              Placed on <?= $h(date('M j, Y · g:i A', strtotime($order['created_at']))) ?>
              <?php if ($payRef !== ''): ?>
                &middot; Ref: <code><?= $h($payRef) ?></code>
              <?php endif; ?>
            </p>
          </div>
          <div class="text-left sm:text-right">
            <div class="text-xs text-on-surface-variant">Total</div>
            <div class="text-xl font-extrabold text-primary-container">&#x20B9;<?= number_format((float) $order['total_amount'], 2) ?></div>
          </div>
        </div>

        <div class="py-4 space-y-2">
          <?php foreach ($order['items'] as $li): ?>
          <div class="flex items-center justify-between text-sm">
            <span class="text-on-surface">
              <strong class="font-bold"><?= (int) $li['quantity'] ?>&times;</strong>
              <?= $h($li['item_title']) ?>
            </span>
            <span class="font-semibold text-on-surface-variant">&#x20B9;<?= number_format((float) $li['line_total'], 2) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="pt-3 border-t border-surface-container text-xs text-on-surface-variant flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <span><strong>Deliver to:</strong> <?= $h($order['delivery_address']) ?> (<?= $h($order['customer_phone']) ?>)</span>
          <span>Subtotal: &#x20B9;<?= number_format((float) $order['subtotal'], 2) ?> &middot; Delivery: &#x20B9;<?= number_format((float) $order['delivery_fee'], 2) ?></span>
        </div>
      </article>
      <?php endforeach; ?>
    <?php endif; ?>

  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>