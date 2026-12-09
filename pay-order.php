<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/config/razorpay.php';

if (!is_customer_logged_in()) {
    header('Location: login.php?redirect=orders');
    exit;
}

$h          = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$settings   = get_site_settings($conn);
$customerId = (int) $_SESSION['customer_id'];
$orderId    = max(0, (int) ($_GET['order_id'] ?? 0));

$order = null;
if ($orderId > 0) {
    $stmt = $conn->prepare(
        'SELECT id, customer_name, customer_email, total_amount, status, payment_status
         FROM orders WHERE id = ? AND customer_id = ? LIMIT 1'
    );
    if ($stmt) {
        $stmt->bind_param('ii', $orderId, $customerId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if (!$order) {
    header('Location: orders.php');
    exit;
}

$pageTitle = 'Pay for Order #' . (int) $order['id'] . ' — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">
<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="pt-28 pb-16 min-h-[75vh] flex items-center justify-center px-4">
  <div class="w-full max-w-lg bg-white rounded-2xl shadow-card border border-outline-variant/40 p-8 space-y-6">
    <div>
      <span class="text-xs font-bold uppercase tracking-wider text-primary-container">Order Created</span>
      <h1 class="text-2xl font-extrabold text-on-surface mt-1">Order #<?= (int) $order['id'] ?></h1>
      <p class="text-sm text-on-surface-variant mt-1">
        Status: <strong class="text-on-surface"><?= $h($order['status']) ?></strong> &middot;
        Payment: <strong class="text-on-surface"><?= $h($order['payment_status'] ?? 'pending') ?></strong>
      </p>
    </div>

    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30 flex items-center justify-between">
      <span class="text-sm font-semibold text-on-surface-variant">Total Payable</span>
      <span class="text-xl font-extrabold text-primary-container">&#x20B9;<?= number_format((float) $order['total_amount'], 2) ?></span>
    </div>

    <?php if (RAZORPAY_SIMULATE_MODE): ?>
      <p class="text-xs text-on-surface-variant bg-surface-container-low p-3 rounded-xl">
        Test/simulation mode is active until the client adds live Razorpay keys in <code>config/razorpay.php</code>.
      </p>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row gap-3">
      <button type="button"
              onclick="startCheckoutPayment(<?= (int) $order['id'] ?>, <?= json_encode((float) $order['total_amount']) ?>)"
              class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
        <span class="material-symbols-outlined text-lg icon-filled">payments</span>
        Pay Online Now
      </button>
      <a href="orders.php"
         class="inline-flex items-center justify-center px-5 py-3.5 rounded-full border border-outline-variant text-sm font-bold text-on-surface hover:bg-surface-container-low">
        View Orders
      </a>
    </div>
  </div>
</main>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
async function startCheckoutPayment(localOrderId, totalAmount) {
  const fd = new FormData();
  fd.append('local_order_id', localOrderId);
  fd.append('total_amount', totalAmount);

  const res  = await fetch('create-razorpay-order.php', { method: 'POST', body: fd });
  const data = await res.json();

  if (!data.order_id) {
    alert(data.error || 'Could not start checkout.');
    return;
  }

  async function finalizePayment(rpOrderId, rpPaymentId, rpSignature) {
    const vfd = new FormData();
    vfd.append('local_order_id', localOrderId);
    vfd.append('razorpay_order_id', rpOrderId);
    vfd.append('razorpay_payment_id', rpPaymentId);
    vfd.append('razorpay_signature', rpSignature);

    const vRes  = await fetch('verify-payment.php', { method: 'POST', body: vfd });
    const vJson = await vRes.json();

    if (vJson.success) {
      window.location.href = 'orders.php?payment=success';
    } else {
      alert(vJson.error || 'Verification failed.');
    }
  }

  if (data.simulated) {
    await finalizePayment(data.order_id, 'pay_sim_' + Date.now(), 'simulated_sig');
    return;
  }

  const rzp = new Razorpay({
    key: data.key,
    amount: data.amount,
    currency: data.currency,
    name: <?= json_encode($settings['restaurant_name']) ?>,
    description: 'Order #' + localOrderId,
    order_id: data.order_id,
    handler: function (response) {
      finalizePayment(response.razorpay_order_id, response.razorpay_payment_id, response.razorpay_signature);
    },
    prefill: {
      name: <?= json_encode($order['customer_name'] ?? '') ?>,
      email: <?= json_encode($order['customer_email'] ?? '') ?>
    },
    theme: { color: '#ea580c' }
  });

  rzp.open();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>