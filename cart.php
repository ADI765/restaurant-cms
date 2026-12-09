<?php
/**
 * cart.php — Session-backed Shopping Cart & Checkout
 * Stitch: PFC Cart / Mobile Cart design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 *
 * Security:
 *   - CSRF token verified on every POST
 *   - Strict integer casting on IDs and quantities
 *   - Server-side price, subtotal, delivery fee, and total calculation from DB
 *   - Customer checkout requires customer login (decoupled from admin)
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/settings.php';

$h        = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$settings = get_site_settings($conn);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$orders_enabled          = ($settings['orders_enabled'] ?? '1') === '1';
$configured_delivery_fee = max(0.0, (float) ($settings['delivery_fee'] ?? 40.00));
$free_threshold          = max(0.0, (float) ($settings['free_delivery_threshold'] ?? 499.00));
$min_order_amount        = max(0.0, (float) ($settings['min_order_amount'] ?? 99.00));

$flash = null;
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flash = ['type' => 'success', 'msg' => 'Dish added to your cart.'];
    } elseif ($_GET['msg'] === 'updated') {
        $flash = ['type' => 'success', 'msg' => 'Cart updated.'];
    } elseif ($_GET['msg'] === 'removed') {
        $flash = ['type' => 'success', 'msg' => 'Item removed from cart.'];
    } elseif ($_GET['msg'] === 'cleared') {
        $flash = ['type' => 'success', 'msg' => 'Cart cleared.'];
    } elseif ($_GET['msg'] === 'unavailable') {
        $flash = ['type' => 'error', 'msg' => 'That dish is currently unavailable and cannot be added to your cart.'];
    }
}

/* ----------------------------------------------------------------
 * HANDLE POST ACTIONS (Add / Update / Remove / Clear / Checkout)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $is_ajax = (($_POST['ajax'] ?? '') === '1');
    if (!verify_csrf('cart')) {
        if ($is_ajax) {
            header('Content-Type: application/json', true, 403);
            echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
            exit;
        }
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please try again.'];
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $item_id   = max(0, (int) ($_POST['menu_item_id'] ?? 0));
            $qty       = max(1, min(50, (int) ($_POST['quantity'] ?? 1)));
            $from_menu = (($_POST['return_to'] ?? '') === 'menu');
            $added_ok  = false;

            if ($item_id > 0 && $orders_enabled) {
                $chk = $conn->prepare('SELECT id FROM menu_items WHERE id = ? AND is_available = 1 LIMIT 1');
                $chk->bind_param('i', $item_id);
                $chk->execute();
                $chk->store_result();
                if ($chk->num_rows > 0) {
                    $current = (int) ($_SESSION['cart'][$item_id] ?? 0);
                    $_SESSION['cart'][$item_id] = min(50, $current + $qty);
                    $added_ok = true;
                }
                $chk->close();
            }
            if ($is_ajax) {
                if ($added_ok) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'ok'         => true,
                        'item_id'    => $item_id,
                        'quantity'   => (int) ($_SESSION['cart'][$item_id] ?? 0),
                        'cart_count' => cart_item_count(),
                        'message'    => 'Added to your cart!',
                    ]);
                } else {
                    header('Content-Type: application/json', true, 400);
                    echo json_encode([
                        'ok'         => false,
                        'cart_count' => cart_item_count(),
                        'message'    => !$orders_enabled ? 'Online ordering is currently paused.' : 'This dish is currently unavailable.',
                    ]);
                }
                exit;
            }
            if ($added_ok) {
                header('Location: ' . ($from_menu ? 'menu.php?added=1' : 'cart.php?msg=added'));
            } else {
                header('Location: ' . ($from_menu ? 'menu.php?unavailable=1' : 'cart.php?msg=unavailable'));
            }
            exit;
        }

        if ($action === 'update') {
            $item_id = max(0, (int) ($_POST['menu_item_id'] ?? 0));
            $qty     = (int) ($_POST['quantity'] ?? 0);
            if ($item_id > 0) {
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$item_id]);
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'ok'         => true,
                            'item_id'    => $item_id,
                            'quantity'   => 0,
                            'cart_count' => cart_item_count(),
                            'message'    => 'Removed from cart.',
                        ]);
                        exit;
                    }
                    header('Location: cart.php?msg=removed');
                    exit;
                } else {
                    $new_qty = min(50, $qty);
                    $_SESSION['cart'][$item_id] = $new_qty;
                    if ($is_ajax) {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'ok'         => true,
                            'item_id'    => $item_id,
                            'quantity'   => $new_qty,
                            'cart_count' => cart_item_count(),
                            'message'    => 'Cart updated (' . $new_qty . ').',
                        ]);
                        exit;
                    }
                    header('Location: cart.php?msg=updated');
                    exit;
                }
            }
        }

        if ($action === 'remove') {
            $item_id = max(0, (int) ($_POST['menu_item_id'] ?? 0));
            unset($_SESSION['cart'][$item_id]);
            header('Location: cart.php?msg=removed');
            exit;
        }

        if ($action === 'clear') {
            $_SESSION['cart'] = [];
            header('Location: cart.php?msg=cleared');
            exit;
        }

        if ($action === 'checkout') {
            if (!$orders_enabled) {
                $flash = ['type' => 'error', 'msg' => 'Online ordering is currently paused by the restaurant.'];
            } elseif (!is_customer_logged_in()) {
                header('Location: login.php?redirect=cart');
                exit;
            } elseif (empty($_SESSION['cart'])) {
                $flash = ['type' => 'error', 'msg' => 'Your cart is empty.'];
            } else {
                $customer_id      = (int) $_SESSION['customer_id'];
                $customer_name    = trim($_POST['customer_name'] ?? '');
                $customer_phone   = trim($_POST['customer_phone'] ?? '');
                $delivery_address = trim($_POST['delivery_address'] ?? '');
                $order_notes      = trim($_POST['order_notes'] ?? '');
                $customer_email   = (string) $_SESSION['customer_email'];

                if ($customer_name === '' || strlen($customer_name) > 100) {
                    $flash = ['type' => 'error', 'msg' => 'Please enter a valid recipient name.'];
                } elseif ($customer_phone === '' || strlen($customer_phone) > 30) {
                    $flash = ['type' => 'error', 'msg' => 'Please enter a valid contact phone number.'];
                } elseif ($delivery_address === '' || strlen($delivery_address) > 500) {
                    $flash = ['type' => 'error', 'msg' => 'Please enter your delivery address.'];
                } else {
                    $ids          = array_map('intval', array_keys($_SESSION['cart']));
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $types        = str_repeat('i', count($ids));
                    $stmt         = $conn->prepare(
                        "SELECT id, title, price, is_available FROM menu_items WHERE id IN ($placeholders)"
                    );
                    $stmt->bind_param($types, ...$ids);
                    $stmt->execute();
                    $res = $stmt->get_result();

                    $db_items = [];
                    while ($row = $res->fetch_assoc()) {
                        $db_items[(int) $row['id']] = $row;
                    }
                    $stmt->close();

                    $line_items         = [];
                    $unavailable_titles = [];
                    $subtotal           = 0.0;
                    foreach ($_SESSION['cart'] as $cid => $qty) {
                        $cid = (int) $cid;
                        $qty = max(1, min(50, (int) $qty));
                        if (!isset($db_items[$cid])) {
                            $unavailable_titles[] = 'Item #' . $cid;
                            continue;
                        }
                        if ((int) $db_items[$cid]['is_available'] !== 1) {
                            $unavailable_titles[] = $db_items[$cid]['title'];
                            continue;
                        }
                        $unit_price = round((float) $db_items[$cid]['price'], 2);
                        $line_total = round($unit_price * $qty, 2);
                        $subtotal  += $line_total;
                        $line_items[] = [
                            'menu_item_id' => $cid,
                            'title'        => $db_items[$cid]['title'],
                            'unit_price'   => $unit_price,
                            'quantity'     => $qty,
                            'line_total'   => $line_total,
                        ];
                    }
                    $subtotal = round($subtotal, 2);

                    if (!empty($unavailable_titles)) {
                        $flash = [
                            'type' => 'error',
                            'msg'  => 'One or more items in your cart are currently unavailable (' . implode(', ', $unavailable_titles) . '). Please remove them to proceed.',
                        ];
                    } elseif (empty($line_items)) {
                        $flash = ['type' => 'error', 'msg' => 'No available items in your cart.'];
                    } elseif ($subtotal < $min_order_amount) {
                        $flash = ['type' => 'error', 'msg' => 'Minimum order amount is ₹' . number_format($min_order_amount, 2) . '.'];
                    } else {
                        $delivery_fee = ($free_threshold > 0 && $subtotal >= $free_threshold) ? 0.00 : $configured_delivery_fee;
                        $total_amount = round($subtotal + $delivery_fee, 2);

                        $conn->begin_transaction();
                        try {
                            $payment_status = 'pending';
                            $ord = $conn->prepare(
                                'INSERT INTO orders (customer_id, customer_name, customer_email, customer_phone, delivery_address, order_notes, subtotal, delivery_fee, total_amount, payment_status, status)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending")'
                            );
                            $ord->bind_param(
                                'isssssddds',
                                $customer_id,
                                $customer_name,
                                $customer_email,
                                $customer_phone,
                                $delivery_address,
                                $order_notes,
                                $subtotal,
                                $delivery_fee,
                                $total_amount,
                                $payment_status
                            );
                            $ord->execute();
                            $order_id = (int) $ord->insert_id;
                            $ord->close();

                            $oi = $conn->prepare(
                                'INSERT INTO order_items (order_id, menu_item_id, item_title, unit_price, quantity, line_total)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );
                            foreach ($line_items as $li) {
                                $oi->bind_param(
                                    'iisdid',
                                    $order_id,
                                    $li['menu_item_id'],
                                    $li['title'],
                                    $li['unit_price'],
                                    $li['quantity'],
                                    $li['line_total']
                                );
                                $oi->execute();
                            }
                            $oi->close();

                            $conn->commit();
                            $_SESSION['cart'] = [];
                            header('Location: pay-order.php?order_id=' . $order_id);
                            exit;
                        } catch (Throwable $e) {
                            $conn->rollback();
                            $flash = ['type' => 'error', 'msg' => 'Could not place order. Please try again.'];
                        }
                    }
                }
            }
        }
    }
}

/* ----------------------------------------------------------------
 * HYDRATE CART ITEMS FROM DB FOR DISPLAY
 * ---------------------------------------------------------------- */
$cart_items      = [];
$has_unavailable = false;
$subtotal        = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids          = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types        = str_repeat('i', count($ids));
    $stmt         = $conn->prepare(
        "SELECT m.id, m.title, m.price, m.image_path, m.is_available, c.name AS category_name
         FROM menu_items m
         LEFT JOIN categories c ON c.id = m.category_id
         WHERE m.id IN ($placeholders)"
    );
    if ($stmt) {
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $id       = (int) $row['id'];
            $qty      = max(1, min(50, (int) ($_SESSION['cart'][$id] ?? 1)));
            $is_avail = ((int) $row['is_available'] === 1);
            if (!$is_avail) {
                $has_unavailable = true;
            }
            $line_total = $is_avail ? round((float) $row['price'] * $qty, 2) : 0.0;
            $subtotal  += $line_total;
            $row['qty']        = $qty;
            $row['line_total'] = $line_total;
            $row['is_avail']   = $is_avail;
            $cart_items[]      = $row;
        }
        $stmt->close();
    }
}

$subtotal     = round($subtotal, 2);
$delivery_fee = (!empty($cart_items) && !($free_threshold > 0 && $subtotal >= $free_threshold)) ? $configured_delivery_fee : 0.00;
$total_amount = round($subtotal + $delivery_fee, 2);

/* Pre-fill customer profile if logged in */
$prefill_name    = $_SESSION['customer_name'] ?? '';
$prefill_phone   = '';
$prefill_address = '';
if (is_customer_logged_in()) {
    $cid = (int) $_SESSION['customer_id'];
    $cst = $conn->prepare('SELECT full_name, phone, address FROM customers WHERE id = ? LIMIT 1');
    if ($cst) {
        $cst->bind_param('i', $cid);
        $cst->execute();
        $crow = $cst->get_result()->fetch_assoc();
        $cst->close();
        if ($crow) {
            $prefill_name    = $crow['full_name'];
            $prefill_phone   = $crow['phone'] ?? '';
            $prefill_address = $crow['address'] ?? '';
        }
    }
}

$pageTitle = 'Your Cart — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<section class="pt-28 pb-10 bg-canvas">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Checkout</span>
      <h1 class="text-3xl sm:text-4xl font-extrabold text-on-surface mt-1">Your Cart</h1>
    </div>
    <a href="menu.php" class="inline-flex items-center gap-1.5 text-sm font-bold text-primary-container hover:underline">
      <span class="material-symbols-outlined text-base">arrow_back</span>
      Continue Browsing Menu
    </a>
  </div>
</section>

<main class="py-10 bg-surface min-h-[55vh]">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <?php if ($flash !== null): ?>
      <div class="flex items-center gap-3 p-4 rounded-2xl mb-6 <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>" role="alert">
        <span class="material-symbols-outlined text-xl icon-filled"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
        <p class="text-sm font-semibold"><?= $h($flash['msg']) ?></p>
      </div>
    <?php endif; ?>

    <?php if (!$orders_enabled): ?>
      <div class="p-4 rounded-2xl mb-6 bg-error-container border border-error/30 text-on-error-container flex items-center gap-3">
        <span class="material-symbols-outlined icon-filled">pause_circle</span>
        <p class="text-sm font-semibold">Online ordering is currently paused. Please check back soon or call <?= $h($settings['contact_phone']) ?>.</p>
      </div>
    <?php endif; ?>

    <?php if ($has_unavailable && $flash === null): ?>
      <div class="flex items-center gap-3 p-4 rounded-2xl mb-6 bg-error-container border border-error/30 text-on-error-container" role="alert">
        <span class="material-symbols-outlined text-xl icon-filled">warning</span>
        <p class="text-sm font-semibold">One or more items in your cart are currently unavailable. Please remove them to proceed with checkout.</p>
      </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
      <div class="bg-white rounded-2xl p-12 text-center shadow-sm border border-outline-variant/40 max-w-xl mx-auto">
        <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center mx-auto mb-5">
          <span class="material-symbols-outlined text-4xl text-on-surface-variant">shopping_bag</span>
        </div>
        <h2 class="text-xl font-extrabold text-on-surface mb-2">Your cart is empty</h2>
        <p class="text-sm text-on-surface-variant mb-6">Add freshly prepared dishes from our menu to start your order.</p>
        <a href="menu.php"
           class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md">
          <span class="material-symbols-outlined text-lg icon-filled">restaurant_menu</span>
          Browse Menu
        </a>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT: Cart Items (7 cols) -->
        <div class="lg:col-span-7 space-y-4">
          <div class="flex items-center justify-between px-1">
            <h2 class="text-lg font-extrabold text-on-surface"><?= count($cart_items) ?> <?= count($cart_items) === 1 ? 'Item' : 'Items' ?></h2>
            <form method="POST" action="cart.php">
              <?= csrf_field('cart') ?>
              <input type="hidden" name="action" value="clear">
              <button type="submit" class="text-xs font-bold text-error hover:underline">Clear Cart</button>
            </form>
          </div>

          <?php foreach ($cart_items as $item):
            $img_file = !empty($item['image_path']) ? basename((string)$item['image_path']) : '';
            $has_img  = $img_file !== '' && is_file(__DIR__ . '/uploads/' . $img_file);
            $is_avail = $item['is_avail'] ?? true;
          ?>
          <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= $is_avail ? 'border-outline-variant/40' : 'border-error/50 bg-error-container/10 opacity-85' ?>">
            <div class="flex items-center gap-4 min-w-0">
              <div class="w-20 h-20 rounded-xl bg-surface-container overflow-hidden flex-shrink-0 flex items-center justify-center">
                <?php if ($has_img): ?>
                  <img src="uploads/<?= $h($img_file) ?>" alt="<?= $h($item['title']) ?>" class="w-full h-full object-cover <?= $is_avail ? '' : 'grayscale' ?>">
                <?php else: ?>
                  <span class="text-3xl">🍽</span>
                <?php endif; ?>
              </div>
              <div class="min-w-0">
                <span class="text-[11px] font-bold uppercase tracking-wider text-primary-container"><?= $h($item['category_name'] ?? 'Dish') ?></span>
                <h3 class="font-bold text-on-surface text-base truncate"><?= $h($item['title']) ?></h3>
                <?php if ($is_avail): ?>
                  <p class="text-xs text-on-surface-variant mt-0.5">&#x20B9;<?= number_format((float)$item['price'], 2) ?> each</p>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1 mt-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container text-[11px] font-bold">
                    Currently Unavailable &mdash; Remove to checkout
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-4">
              <!-- Quantity stepper -->
              <form method="POST" action="cart.php" class="flex items-center gap-1.5 bg-surface-container-low rounded-full p-1">
                <?= csrf_field('cart') ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="menu_item_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" name="quantity" value="<?= (int)$item['qty'] - 1 ?>"
                        class="w-7 h-7 rounded-full bg-white flex items-center justify-center text-on-surface hover:bg-surface-container-high font-bold text-sm shadow-sm">-</button>
                <span class="w-7 text-center text-sm font-bold"><?= (int)$item['qty'] ?></span>
                <button type="submit" name="quantity" value="<?= (int)$item['qty'] + 1 ?>"
                        class="w-7 h-7 rounded-full bg-white flex items-center justify-center text-on-surface hover:bg-surface-container-high font-bold text-sm shadow-sm">+</button>
              </form>

              <div class="text-right min-w-[75px]">
                <div class="text-base font-extrabold text-on-surface">&#x20B9;<?= number_format((float)$item['line_total'], 2) ?></div>
              </div>

              <form method="POST" action="cart.php">
                <?= csrf_field('cart') ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="menu_item_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="p-2 rounded-full text-on-surface-variant hover:bg-error-container hover:text-error transition-colors" title="Remove">
                  <span class="material-symbols-outlined text-lg">delete</span>
                </button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- RIGHT: Order Summary & Checkout (5 cols) -->
        <div class="lg:col-span-5">
          <div class="bg-white rounded-2xl p-6 sm:p-7 shadow-sm border border-outline-variant/40 sticky top-24">
            <h2 class="text-lg font-extrabold text-on-surface mb-4 pb-3 border-b border-surface-container">Order Summary</h2>

            <div class="space-y-2.5 text-sm mb-5">
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Subtotal</span>
                <span class="font-bold">&#x20B9;<?= number_format($subtotal, 2) ?></span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Delivery Fee</span>
                <span class="font-bold">
                  <?= $delivery_fee == 0.0 ? '<span class="text-secondary">FREE</span>' : '&#x20B9;' . number_format($delivery_fee, 2) ?>
                </span>
              </div>
              <?php if ($free_threshold > 0 && $subtotal < $free_threshold): ?>
                <p class="text-[11px] text-on-surface-variant">
                  Add &#x20B9;<?= number_format($free_threshold - $subtotal, 2) ?> more for free delivery!
                </p>
              <?php endif; ?>
              <div class="flex justify-between pt-3 border-t border-surface-container text-base">
                <span class="font-extrabold">Total</span>
                <span class="font-extrabold text-primary-container">&#x20B9;<?= number_format($total_amount, 2) ?></span>
              </div>
            </div>

            <?php if (!is_customer_logged_in()): ?>
              <div class="p-4 rounded-xl bg-secondary-fixed/30 border border-secondary-container text-center space-y-3">
                <p class="text-sm font-semibold text-on-secondary-container">Sign in with your customer account to complete checkout.</p>
                <div class="flex flex-col sm:flex-row gap-2 justify-center">
                  <a href="login.php?redirect=cart"
                     class="px-5 py-2.5 rounded-full bg-primary-container text-white text-sm font-bold hover:bg-primary">
                    Sign In
                  </a>
                  <a href="register.php?redirect=cart"
                     class="px-5 py-2.5 rounded-full bg-white text-on-surface border border-outline-variant text-sm font-bold hover:bg-surface-container-low">
                    Register
                  </a>
                </div>
              </div>
            <?php else: ?>
              <form method="POST" action="cart.php" class="space-y-3.5 pt-2 border-t border-surface-container">
                <?= csrf_field('cart') ?>
                <input type="hidden" name="action" value="checkout">

                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1" for="customer_name">Recipient Name *</label>
                  <input id="customer_name" type="text" name="customer_name" value="<?= $h($prefill_name) ?>" required maxlength="100"
                         class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
                </div>

                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1" for="customer_phone">Phone Number *</label>
                  <input id="customer_phone" type="text" name="customer_phone" value="<?= $h($prefill_phone) ?>" required maxlength="30"
                         class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
                </div>

                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant" for="delivery_address">Delivery Address *</label>
                    <button type="button" id="locateBtn" onclick="fetchCurrentLocation()"
                            class="inline-flex items-center gap-1 text-xs font-bold text-primary-container hover:underline">
                      <span class="material-symbols-outlined text-sm">my_location</span>
                      <span id="locateBtnText">Use Current Location</span>
                    </button>
                  </div>
                  <textarea id="delivery_address" name="delivery_address" rows="2" required maxlength="500"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container resize-none"><?= $h($prefill_address) ?></textarea>
                  <p id="locateStatus" class="text-[11px] text-on-surface-variant mt-1 hidden"></p>
                </div>

                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1" for="order_notes">Order Notes (optional)</label>
                  <input id="order_notes" type="text" name="order_notes" maxlength="250" placeholder="Extra napkins, spice level, etc."
                         class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
                </div>

                <button type="submit" <?= (!$orders_enabled || $has_unavailable) ? 'disabled' : '' ?>
                        class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-primary-container text-white font-bold text-sm hover:bg-primary transition-all shadow-md disabled:opacity-50 disabled:cursor-not-allowed">
                  <span class="material-symbols-outlined text-lg icon-filled">shopping_cart_checkout</span>
                  Place Order (&#x20B9;<?= number_format($total_amount, 2) ?>)
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>

      </div>
    <?php endif; ?>
  </div>
</main>

<script>
async function fetchCurrentLocation() {
  const btnText = document.getElementById('locateBtnText');
  const statusEl = document.getElementById('locateStatus');
  const addressBox = document.getElementById('delivery_address');

  if (!navigator.geolocation) {
    statusEl.textContent = 'Location is not supported by your browser. Please type your address.';
    statusEl.classList.remove('hidden');
    return;
  }

  btnText.textContent = 'Locating...';
  statusEl.classList.add('hidden');

  navigator.geolocation.getCurrentPosition(
    async (position) => {
      const { latitude, longitude } = position.coords;
      try {
        const res = await fetch(
          `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(latitude)}&lon=${encodeURIComponent(longitude)}`,
          { headers: { 'Accept': 'application/json' } }
        );
        if (!res.ok) throw new Error('Geocoding failed');
        const data = await res.json();

        if (data && data.display_name) {
          addressBox.value = data.display_name;
          statusEl.textContent = 'Location detected. You can add house/flat number if needed.';
        } else {
          addressBox.value = `${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
          statusEl.textContent = 'Coordinates added. Please add landmarks or house number.';
        }
        statusEl.classList.remove('hidden');
      } catch (err) {
        statusEl.textContent = 'Could not fetch street name. Please type your address manually.';
        statusEl.classList.remove('hidden');
      } finally {
        btnText.textContent = 'Use Current Location';
      }
    },
    (error) => {
      btnText.textContent = 'Use Current Location';
      statusEl.textContent = error.code === 1
        ? 'Location permission denied. Please allow location access or type your address.'
        : 'Unable to get your location. Please type your address manually.';
      statusEl.classList.remove('hidden');
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  );
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>