<?php
/**
 * admin/orders.php — Admin Orders Management
 * Stitch: PFC Orders Management design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

$allowed_statuses = ['Pending', 'Preparing', 'Out for Delivery', 'Completed', 'Cancelled'];
$flash = null;

if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $flash = ['type' => 'success', 'msg' => 'Order status updated successfully.'];
}

/* ----------------------------------------------------------------
 * HANDLE POST — Update Order Status
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('admin_orders')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
    } else {
        $order_id   = max(0, (int) ($_POST['order_id'] ?? 0));
        $new_status = trim($_POST['status'] ?? '');

        if ($order_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
            $flash = ['type' => 'error', 'msg' => 'Invalid order ID or status.'];
        } else {
            $upd = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
            if ($upd) {
                $upd->bind_param('si', $new_status, $order_id);
                $upd->execute();
                $upd->close();
                header('Location: orders.php?msg=updated');
                exit;
            }
            $flash = ['type' => 'error', 'msg' => 'Could not update order status.'];
        }
    }
}

/* ----------------------------------------------------------------
 * FILTERS & FETCH ORDERS
 * ---------------------------------------------------------------- */
$filter_status = trim($_GET['status'] ?? '');
if ($filter_status !== '' && !in_array($filter_status, $allowed_statuses, true)) {
    $filter_status = '';
}
$search_q = trim($_GET['q'] ?? '');

$sql        = "SELECT id, customer_name, customer_email, customer_phone, delivery_address, order_notes, subtotal, delivery_fee, total_amount, status, created_at FROM orders";
$conditions = [];
$params     = [];
$types      = '';

if ($filter_status !== '') {
    $conditions[] = "status = ?";
    $params[]     = $filter_status;
    $types       .= 's';
}
if ($search_q !== '') {
    $conditions[] = "(CAST(id AS CHAR) = ? OR customer_name LIKE ? OR customer_email LIKE ?)";
    $like         = '%' . $search_q . '%';
    $params[]     = $search_q;
    $params[]     = $like;
    $params[]     = $like;
    $types       .= 'sss';
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}
$sql .= " ORDER BY created_at DESC";

$orders = [];
$stmt   = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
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
    $itype        = str_repeat('i', count($ids));
    $oi           = $conn->prepare("SELECT order_id, item_title, unit_price, quantity, line_total FROM order_items WHERE order_id IN ($placeholders)");
    if ($oi) {
        $oi->bind_param($itype, ...$ids);
        $oi->execute();
        $res = $oi->get_result();
        while ($item = $res->fetch_assoc()) {
            $orders[(int) $item['order_id']]['items'][] = $item;
        }
        $oi->close();
    }
}

/* KPI summary across all orders */
$kpi = ['total' => 0, 'pending' => 0, 'active' => 0, 'revenue' => 0.0];
$kres = $conn->query("SELECT status, total_amount FROM orders");
if ($kres) {
    while ($r = $kres->fetch_assoc()) {
        $kpi['total']++;
        if ($r['status'] === 'Pending') {
            $kpi['pending']++;
        }
        if (in_array($r['status'], ['Preparing', 'Out for Delivery'], true)) {
            $kpi['active']++;
        }
        if ($r['status'] !== 'Cancelled') {
            $kpi['revenue'] += (float) $r['total_amount'];
        }
    }
    $kres->free();
}

$status_styles = [
    'Pending'          => 'bg-secondary-fixed/40 text-on-secondary-fixed-variant',
    'Preparing'        => 'bg-primary-fixed/40 text-on-primary-fixed-variant',
    'Out for Delivery' => 'bg-secondary-container text-on-secondary-container',
    'Completed'        => 'bg-emerald-100 text-emerald-800',
    'Cancelled'        => 'bg-error-container text-on-error-container',
];

$activePage = 'orders';
$pageTitle  = 'Orders Management';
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
    <div class="max-w-7xl mx-auto min-w-0">

      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3 mb-4 sm:mb-7 mt-3 sm:mt-6">
        <div>
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-primary-container">Fulfillment</span>
          <h1 class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-on-surface mt-0.5">Orders Management</h1>
          <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Inspect incoming orders and update delivery status.</p>
        </div>
      </div>

      <?php if ($flash !== null): ?>
        <div class="flex items-center gap-3 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl mb-5 <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>" role="alert">
          <span class="material-symbols-outlined text-lg sm:text-xl icon-filled"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
          <p class="text-xs sm:text-sm font-semibold"><?= $h($flash['msg']) ?></p>
        </div>
      <?php endif; ?>

      <!-- KPI Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 lg:gap-5 mb-5 sm:mb-7">
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40">
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant">Total Orders</span>
          <div class="text-lg sm:text-2xl font-extrabold text-on-surface mt-0.5"><?= $kpi['total'] ?></div>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40">
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant">Pending</span>
          <div class="text-lg sm:text-2xl font-extrabold text-secondary mt-0.5"><?= $kpi['pending'] ?></div>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40">
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant">In Progress</span>
          <div class="text-lg sm:text-2xl font-extrabold text-primary-container mt-0.5"><?= $kpi['active'] ?></div>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40">
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant">Revenue</span>
          <div class="text-lg sm:text-2xl font-extrabold text-on-surface mt-0.5 truncate">&#x20B9;<?= number_format($kpi['revenue'], 2) ?></div>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="bg-white rounded-2xl p-4 shadow-sm border border-outline-variant/40 mb-6">
        <form method="GET" action="orders.php" class="flex flex-col sm:flex-row items-center gap-3">
          <div class="relative w-full sm:w-80">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">search</span>
            <input type="text" name="q" value="<?= $h($search_q) ?>" placeholder="Search by order #, name, or email…"
                   class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low text-sm focus:outline-none">
          </div>
          <select name="status" onchange="this.form.submit()"
                  class="w-full sm:w-52 px-4 py-2.5 rounded-full bg-surface-container-low text-sm font-medium focus:outline-none">
            <option value="">All Statuses</option>
            <?php foreach ($allowed_statuses as $st): ?>
              <option value="<?= $h($st) ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= $h($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="px-5 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-sm font-semibold">Filter</button>
          <?php if ($filter_status !== '' || $search_q !== ''): ?>
            <a href="orders.php" class="text-xs font-bold text-primary-container hover:underline">Clear</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Orders List -->
      <?php if (empty($orders)): ?>
        <div class="bg-white rounded-2xl p-14 text-center shadow-sm border border-outline-variant/40">
          <span class="material-symbols-outlined text-5xl text-on-surface-variant mb-3 block">receipt_long</span>
          <p class="text-base font-bold text-on-surface">No orders found</p>
          <p class="text-xs text-on-surface-variant mt-1">Customer orders placed from the storefront will appear here.</p>
        </div>
      <?php else: ?>
        <div class="space-y-4">
          <?php foreach ($orders as $order):
            $badgeClass = $status_styles[$order['status']] ?? 'bg-surface-container text-on-surface';
          ?>
          <div class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant/40">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-surface-container">
              <div>
                <div class="flex items-center gap-3 flex-wrap">
                  <span class="text-lg font-extrabold text-on-surface">Order #<?= (int) $order['id'] ?></span>
                  <span class="px-3 py-0.5 rounded-full text-xs font-bold <?= $badgeClass ?>"><?= $h($order['status']) ?></span>
                  <span class="text-xs text-on-surface-variant"><?= $h(date('M j, Y · g:i A', strtotime($order['created_at']))) ?></span>
                </div>
                <p class="text-sm font-semibold text-on-surface mt-1">
                  <?= $h($order['customer_name']) ?>
                  <span class="text-xs font-normal text-on-surface-variant">
                    &middot; <?= $h($order['customer_email']) ?> &middot; <?= $h($order['customer_phone']) ?>
                  </span>
                </p>
                <p class="text-xs text-on-surface-variant mt-0.5">
                  <strong>Address:</strong> <?= $h($order['delivery_address']) ?>
                  <?php if (!empty($order['order_notes'])): ?>
                    &middot; <strong>Notes:</strong> <?= $h($order['order_notes']) ?>
                  <?php endif; ?>
                </p>
              </div>

              <!-- Status Update Form -->
              <form method="POST" action="orders.php" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full lg:w-auto flex-shrink-0">
                <?= csrf_field('admin_orders') ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <select name="status"
                        class="flex-1 sm:flex-initial min-h-[42px] px-4 py-2 rounded-full border border-outline-variant bg-surface-container-lowest text-sm font-semibold focus:outline-none focus:border-primary-container">
                  <?php foreach ($allowed_statuses as $st): ?>
                    <option value="<?= $h($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= $h($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="min-h-[42px] px-5 py-2 rounded-full bg-primary-container text-white text-sm font-bold hover:bg-primary transition-colors">
                  Update
                </button>
              </form>
            </div>

            <!-- Item Breakdown -->
            <div class="pt-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
              <div class="lg:col-span-8 space-y-1.5">
                <?php foreach ($order['items'] as $li): ?>
                <div class="flex items-center justify-between text-sm">
                  <span><strong><?= (int) $li['quantity'] ?>&times;</strong> <?= $h($li['item_title']) ?> <span class="text-xs text-on-surface-variant">(@ &#x20B9;<?= number_format((float) $li['unit_price'], 2) ?>)</span></span>
                  <span class="font-semibold">&#x20B9;<?= number_format((float) $li['line_total'], 2) ?></span>
                </div>
                <?php endforeach; ?>
              </div>
              <div class="lg:col-span-4 text-left lg:text-right border-t lg:border-t-0 pt-3 lg:pt-0 border-surface-container">
                <div class="text-xs text-on-surface-variant">Subtotal &#x20B9;<?= number_format((float) $order['subtotal'], 2) ?> + Delivery &#x20B9;<?= number_format((float) $order['delivery_fee'], 2) ?></div>
                <div class="text-lg font-extrabold text-primary-container">Total: &#x20B9;<?= number_format((float) $order['total_amount'], 2) ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

</body>
</html>
