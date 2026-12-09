<?php
/**
 * admin/inventory.php — Admin-Only Kitchen Raw Stock & Inventory Management
 * Stitch: Matches Food Items Management UI
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php'; // strict admin guard
require_once __DIR__ . '/../config/db.php';           // $conn
require_once __DIR__ . '/../includes/csrf.php';         // CSRF protection

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

/* ----------------------------------------------------------------
 * FLASH MESSAGE (POST-Redirect-GET)
 * ---------------------------------------------------------------- */
$flash = null;
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flash = ['type' => 'success', 'msg' => 'Inventory item added successfully.'];
    } elseif ($_GET['msg'] === 'updated') {
        $flash = ['type' => 'success', 'msg' => 'Inventory item updated successfully.'];
    } elseif ($_GET['msg'] === 'adjusted') {
        $flash = ['type' => 'success', 'msg' => 'Stock quantity adjusted.'];
    } elseif ($_GET['msg'] === 'deleted') {
        $flash = ['type' => 'success', 'msg' => 'Inventory item deleted.'];
    } elseif ($_GET['msg'] === 'error') {
        $flash = ['type' => 'error', 'msg' => 'Could not complete that inventory action.'];
    }
}

/* ----------------------------------------------------------------
 * EDIT MODE — pre-load via ?edit=<id>
 * ---------------------------------------------------------------- */
$edit_id   = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_item = [
    'item_name'     => '',
    'category'      => 'Grains',
    'quantity'      => '0.00',
    'unit'          => 'kg',
    'reorder_level' => '5.00',
];

if ($edit_id > 0) {
    $edt = $conn->prepare('SELECT id, item_name, category, quantity, unit, reorder_level FROM inventory WHERE id = ? LIMIT 1');
    if ($edt) {
        $edt->bind_param('i', $edit_id);
        $edt->execute();
        $row = $edt->get_result()->fetch_assoc();
        $edt->close();

        if ($row) {
            $edit_item = [
                'item_name'     => $row['item_name'],
                'category'      => $row['category'] ?? 'General',
                'quantity'      => $row['quantity'],
                'unit'          => $row['unit'],
                'reorder_level' => $row['reorder_level'],
            ];
        } else {
            $edit_id = 0;
            $flash   = ['type' => 'error', 'msg' => 'Inventory item not found.'];
        }
    }
}

/* ----------------------------------------------------------------
 * HANDLE POST ACTIONS (Save / Adjust / Delete)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('admin_inventory')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
    } else {
        $action = $_POST['action'] ?? 'save';

        if ($action === 'adjust') {
            $item_id = (int) ($_POST['item_id'] ?? 0);
            $delta   = (float) ($_POST['delta'] ?? 0);

            if ($item_id <= 0 || $delta == 0.0 || abs($delta) > 10000) {
                header('Location: inventory.php?msg=error');
                exit;
            }

            $adj = $conn->prepare('UPDATE inventory SET quantity = GREATEST(0, ROUND(quantity + ?, 2)) WHERE id = ?');
            if ($adj) {
                $adj->bind_param('di', $delta, $item_id);
                $adj->execute();
                $adj->close();
                header('Location: inventory.php?msg=adjusted');
                exit;
            }
            header('Location: inventory.php?msg=error');
            exit;
        }

        if ($action === 'delete') {
            $item_id = (int) ($_POST['item_id'] ?? 0);
            if ($item_id <= 0) {
                header('Location: inventory.php?msg=error');
                exit;
            }

            $del = $conn->prepare('DELETE FROM inventory WHERE id = ?');
            if ($del) {
                $del->bind_param('i', $item_id);
                $del->execute();
                $affected = $del->affected_rows;
                $del->close();
                header('Location: inventory.php?msg=' . ($affected > 0 ? 'deleted' : 'error'));
                exit;
            }
            header('Location: inventory.php?msg=error');
            exit;
        }

        // Default: Add or Update inventory item
        $item_id       = (int) ($_POST['item_id'] ?? 0);
        $item_name     = trim($_POST['item_name'] ?? '');
        $category      = trim($_POST['category'] ?? 'General');
        $qty_input     = trim($_POST['quantity'] ?? '');
        $unit          = trim($_POST['unit'] ?? 'kg');
        $reorder_input = trim($_POST['reorder_level'] ?? '');

        $edit_id   = $item_id;
        $edit_item = [
            'item_name'     => $item_name,
            'category'      => $category,
            'quantity'      => $qty_input,
            'unit'          => $unit,
            'reorder_level' => $reorder_input,
        ];

        $error_msg = '';
        if ($item_name === '' || strlen($item_name) > 120) {
            $error_msg = 'Item name is required (120 characters or fewer).';
        } elseif ($category === '' || strlen($category) > 60) {
            $error_msg = 'Category is required (60 characters or fewer).';
        } elseif ($unit === '' || strlen($unit) > 30) {
            $error_msg = 'Unit is required (e.g., kg, litres, pieces).';
        } elseif ($qty_input === '' || !is_numeric($qty_input) || (float) $qty_input < 0) {
            $error_msg = 'Quantity must be a valid number 0 or greater.';
        } elseif ($reorder_input === '' || !is_numeric($reorder_input) || (float) $reorder_input < 0) {
            $error_msg = 'Reorder level must be a valid number 0 or greater.';
        }

        if ($error_msg === '') {
            $quantity      = round((float) $qty_input, 2);
            $reorder_level = round((float) $reorder_input, 2);

            try {
                if ($item_id > 0) {
                    $upd = $conn->prepare(
                        'UPDATE inventory SET item_name = ?, category = ?, quantity = ?, unit = ?, reorder_level = ? WHERE id = ?'
                    );
                    $upd->bind_param('ssdsdi', $item_name, $category, $quantity, $unit, $reorder_level, $item_id);
                    $upd->execute();
                    $upd->close();
                    header('Location: inventory.php?msg=updated');
                    exit;
                } else {
                    $ins = $conn->prepare(
                        'INSERT INTO inventory (item_name, category, quantity, unit, reorder_level) VALUES (?, ?, ?, ?, ?)'
                    );
                    $ins->bind_param('ssdsd', $item_name, $category, $quantity, $unit, $reorder_level);
                    $ins->execute();
                    $ins->close();
                    header('Location: inventory.php?msg=added');
                    exit;
                }
            } catch (Throwable $e) {
                error_log('admin/inventory.php save error: ' . $e->getMessage());
                $flash = ['type' => 'error', 'msg' => 'Database error while saving inventory item.'];
            }
        } else {
            $flash = ['type' => 'error', 'msg' => $error_msg];
        }
    }
}

/* ----------------------------------------------------------------
 * FETCH KPI TOTALS & DISTINCT CATEGORIES (unfiltered)
 * ---------------------------------------------------------------- */
$all_categories = [];
$total_count    = 0;
$healthy_count  = 0;
$low_count      = 0;

$kpi_res = $conn->query('SELECT category, quantity, reorder_level FROM inventory');
if ($kpi_res) {
    while ($kr = $kpi_res->fetch_assoc()) {
        $total_count++;
        $cat = trim((string) ($kr['category'] ?? 'General'));
        if ($cat !== '' && !in_array($cat, $all_categories, true)) {
            $all_categories[] = $cat;
        }
        if ((float) $kr['quantity'] <= (float) $kr['reorder_level']) {
            $low_count++;
        } else {
            $healthy_count++;
        }
    }
    $kpi_res->free();
    sort($all_categories);
}

/* ----------------------------------------------------------------
 * FETCH FILTERED INVENTORY ITEMS
 * ---------------------------------------------------------------- */
$filter_cat   = trim($_GET['filter_cat'] ?? '');
$stock_status = trim($_GET['stock_status'] ?? '');
$search_q     = trim($_GET['q'] ?? '');

$sql        = 'SELECT id, item_name, category, quantity, unit, reorder_level, updated_at FROM inventory';
$conditions = [];
$params     = [];
$types      = '';

if ($filter_cat !== '') {
    $conditions[] = 'category = ?';
    $params[]     = $filter_cat;
    $types       .= 's';
}
if ($stock_status === 'low') {
    $conditions[] = 'quantity <= reorder_level';
} elseif ($stock_status === 'ok') {
    $conditions[] = 'quantity > reorder_level';
}
if ($search_q !== '') {
    $like         = '%' . $search_q . '%';
    $conditions[] = '(item_name LIKE ? OR category LIKE ?)';
    $params[]     = $like;
    $params[]     = $like;
    $types       .= 'ss';
}

if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY (quantity <= reorder_level) DESC, category ASC, item_name ASC';

$items = [];
$stmt  = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();
}

$preset_categories = ['Grains', 'Vegetables', 'Dairy', 'Spices & Pantry', 'Meat & Poultry', 'Beverages', 'Packaging', 'General'];
$preset_units      = ['kg', 'g', 'litres', 'ml', 'pieces', 'packs', 'boxes', 'dozen'];

$activePage = 'inventory';
$pageTitle  = 'Kitchen Inventory';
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

      <!-- Top Title Area -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-4 sm:mb-7 mt-3 sm:mt-6">
        <div class="min-w-0">
          <div class="flex items-center gap-2 mb-1">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-primary-container">Back-of-House Stock</span>
            <span class="inline-block w-1.5 h-1.5 rounded-full bg-secondary-container"></span>
            <span class="text-[10px] sm:text-xs text-on-surface-variant font-medium">Admin Only</span>
          </div>
          <h1 class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-on-surface tracking-tight">Kitchen Inventory</h1>
          <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Track raw kitchen ingredients and low-stock alerts.</p>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
          <button type="button"
                  onclick="document.getElementById('inv-form-section').scrollIntoView({behavior: 'smooth'}); document.getElementById('item_name').focus();"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-2.5 rounded-full bg-primary-container text-on-primary-container font-bold text-xs sm:text-sm hover:bg-primary transition-all shadow-sm">
            <span class="material-symbols-outlined text-base sm:text-lg">add</span>
            Add Stock Item
          </button>
        </div>
      </div>

      <!-- Flash Message Banner -->
      <?php if ($flash !== null): ?>
        <div class="flex items-center gap-3 p-3.5 sm:p-4 rounded-xl sm:rounded-2xl mb-5 shadow-sm <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>"
             role="alert" aria-live="polite">
          <span class="material-symbols-outlined text-lg sm:text-xl flex-shrink-0 icon-filled">
            <?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?>
          </span>
          <p class="text-xs sm:text-sm font-semibold"><?= $h($flash['msg']) ?></p>
        </div>
      <?php endif; ?>

      <!-- Summary KPI Ribbon -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 lg:gap-5 mb-5 sm:mb-7">

        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Stock Items</span>
            <div class="text-lg sm:text-2xl font-extrabold text-on-surface mt-0.5"><?= $total_count ?></div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-surface-container flex items-center justify-center text-on-surface flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-2xl icon-filled">inventory_2</span>
          </div>
        </div>

        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Healthy</span>
            <div class="text-lg sm:text-2xl font-extrabold text-secondary mt-0.5"><?= $healthy_count ?></div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-secondary-fixed/30 flex items-center justify-center text-on-secondary-container flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-2xl icon-filled">check_circle</span>
          </div>
        </div>

        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Restock Alert</span>
            <div class="text-lg sm:text-2xl font-extrabold text-error mt-0.5"><?= $low_count ?></div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-error-container flex items-center justify-center text-error flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-2xl icon-filled">warning</span>
          </div>
        </div>

        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Categories</span>
            <div class="text-lg sm:text-2xl font-extrabold text-primary-container mt-0.5"><?= count($all_categories) ?></div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-primary-fixed/30 flex items-center justify-center text-primary-container flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-2xl icon-filled">category</span>
          </div>
        </div>

      </div>

      <!-- Filter & Search Bar -->
      <div class="bg-white rounded-2xl p-4 shadow-sm border border-outline-variant/40 mb-6">
        <form method="GET" action="inventory.php" class="flex flex-col sm:flex-row items-center gap-3 w-full">
          <div class="relative w-full sm:w-80">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg pointer-events-none">search</span>
            <input class="w-full pl-10 pr-4 py-2.5 rounded-full bg-surface-container-low text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:ring-2 focus:ring-primary-container/20"
                   type="text" name="q" value="<?= $h($search_q) ?>" placeholder="Search raw materials…">
          </div>

          <div class="relative w-full sm:w-48">
            <select name="filter_cat" onchange="this.form.submit()"
                    class="w-full pl-4 pr-10 py-2.5 rounded-full bg-surface-container-low text-sm font-medium focus:outline-none cursor-pointer appearance-none">
              <option value="">All Categories</option>
              <?php foreach ($all_categories as $cat): ?>
                <option value="<?= $h($cat) ?>" <?= $filter_cat === $cat ? 'selected' : '' ?>><?= $h($cat) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">expand_more</span>
          </div>

          <div class="relative w-full sm:w-44">
            <select name="stock_status" onchange="this.form.submit()"
                    class="w-full pl-4 pr-10 py-2.5 rounded-full bg-surface-container-low text-sm font-medium focus:outline-none cursor-pointer appearance-none">
              <option value="">All Stock Levels</option>
              <option value="low" <?= $stock_status === 'low' ? 'selected' : '' ?>>Low / Out of Stock</option>
              <option value="ok" <?= $stock_status === 'ok' ? 'selected' : '' ?>>Healthy Stock</option>
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">expand_more</span>
          </div>

          <button type="submit" class="px-5 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-sm font-semibold">Filter</button>

          <?php if ($search_q !== '' || $filter_cat !== '' || $stock_status !== ''): ?>
            <a href="inventory.php" class="text-xs font-bold text-primary-container hover:underline">Clear</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Main Two-Column Layout -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 lg:gap-8 items-start">

        <!-- LEFT: Stock Table (8 cols) -->
        <div class="xl:col-span-8 min-w-0">
          <div class="bg-white rounded-2xl shadow-sm border border-outline-variant/40 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-surface-container">
              <div class="flex items-center gap-3">
                <h2 class="text-base font-extrabold text-on-surface">Raw Kitchen Stock</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-xs font-bold text-on-surface-variant">
                  <?= count($items) ?> shown
                </span>
              </div>
            </div>

            <?php if (empty($items)): ?>
              <div class="py-16 text-center">
                <span class="material-symbols-outlined text-5xl text-on-surface-variant mb-3 block">inventory_2</span>
                <p class="text-base font-bold text-on-surface">No stock items match your filter</p>
                <p class="text-xs text-on-surface-variant mt-1">Use the form to add raw ingredients or packaging supplies.</p>
              </div>
            <?php else: ?>
              <!-- Mobile Card List (zero horizontal scroll) -->
              <div class="md:hidden divide-y divide-surface-container">
                <?php foreach ($items as $item):
                  $qty     = (float) $item['quantity'];
                  $reorder = (float) $item['reorder_level'];
                  $isOut   = $qty <= 0;
                  $isLow   = !$isOut && $qty <= $reorder;
                ?>
                <div class="p-3.5 space-y-2.5 <?= $edit_id === (int) $item['id'] ? 'bg-secondary-fixed/20' : '' ?>">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="text-sm font-bold text-on-surface truncate"><?= $h($item['item_name']) ?></div>
                      <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span class="px-2 py-0.5 rounded-full bg-surface-container text-[11px] font-semibold text-on-surface">
                          <?= $h($item['category'] ?? 'General') ?>
                        </span>
                        <?php if ($isOut): ?>
                          <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-[11px] font-bold">Out of Stock</span>
                        <?php elseif ($isLow): ?>
                          <span class="px-2 py-0.5 rounded-full bg-error-container/70 text-on-error-container text-[11px] font-bold">Low Stock</span>
                        <?php else: ?>
                          <span class="px-2 py-0.5 rounded-full bg-secondary-fixed/30 text-on-secondary-fixed-variant text-[11px] font-semibold">In Stock</span>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                      <a href="inventory.php?edit=<?= (int) $item['id'] ?>" class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant" title="Edit">
                        <span class="material-symbols-outlined text-lg">edit</span>
                      </a>
                      <form method="POST" action="inventory.php" class="inline"
                            onsubmit="return confirm('Delete &ldquo;<?= addslashes($item['item_name']) ?>&rdquo; from inventory?');">
                        <?= csrf_field('admin_inventory') ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" title="Delete">
                          <span class="material-symbols-outlined text-lg">delete</span>
                        </button>
                      </form>
                    </div>
                  </div>
                  <div class="flex items-center justify-between pt-1">
                    <span class="text-[11px] text-on-surface-variant">Reorder &le; <?= number_format($reorder, 2) ?> <?= $h($item['unit']) ?></span>
                    <div class="flex items-center gap-1.5">
                      <form method="POST" action="inventory.php" class="inline">
                        <?= csrf_field('admin_inventory') ?>
                        <input type="hidden" name="action" value="adjust">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <input type="hidden" name="delta" value="-1">
                        <button type="submit" class="w-8 h-8 rounded-full bg-surface-container font-bold text-xs flex items-center justify-center">-</button>
                      </form>
                      <span class="text-xs font-extrabold text-on-surface min-w-[65px] text-center"><?= number_format($qty, 2) ?> <?= $h($item['unit']) ?></span>
                      <form method="POST" action="inventory.php" class="inline">
                        <?= csrf_field('admin_inventory') ?>
                        <input type="hidden" name="action" value="adjust">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <input type="hidden" name="delta" value="1">
                        <button type="submit" class="w-8 h-8 rounded-full bg-surface-container font-bold text-xs flex items-center justify-center">+</button>
                      </form>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>

              <!-- Desktop Table -->
              <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left">
                  <thead class="bg-surface-container-low text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                      <th class="py-3.5 pl-6 pr-3">Item</th>
                      <th class="py-3.5 px-4">Category</th>
                      <th class="py-3.5 px-4">Current Stock</th>
                      <th class="py-3.5 px-4">Status</th>
                      <th class="py-3.5 pr-6 pl-4 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-surface-container text-sm">
                    <?php foreach ($items as $item):
                      $qty     = (float) $item['quantity'];
                      $reorder = (float) $item['reorder_level'];
                      $isOut   = $qty <= 0;
                      $isLow   = !$isOut && $qty <= $reorder;
                    ?>
                    <tr class="hover:bg-surface-container-low/50 transition-colors <?= $edit_id === (int) $item['id'] ? 'bg-secondary-fixed/20' : '' ?>">

                      <td class="py-4 pl-6 pr-3">
                        <div class="font-bold text-on-surface"><?= $h($item['item_name']) ?></div>
                        <div class="text-[11px] text-on-surface-variant mt-0.5">
                          Reorder at &le; <?= number_format($reorder, 2) ?> <?= $h($item['unit']) ?>
                        </div>
                      </td>

                      <td class="py-4 px-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface">
                          <?= $h($item['category'] ?? 'General') ?>
                        </span>
                      </td>

                      <td class="py-4 px-4 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                          <form method="POST" action="inventory.php" class="inline">
                            <?= csrf_field('admin_inventory') ?>
                            <input type="hidden" name="action" value="adjust">
                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="delta" value="-1">
                            <button type="submit" title="Decrease by 1"
                                    class="w-7 h-7 rounded-full bg-surface-container hover:bg-surface-container-high font-bold text-xs flex items-center justify-center">-</button>
                          </form>
                          <span class="font-extrabold text-on-surface min-w-[70px] text-center">
                            <?= number_format($qty, 2) ?> <?= $h($item['unit']) ?>
                          </span>
                          <form method="POST" action="inventory.php" class="inline">
                            <?= csrf_field('admin_inventory') ?>
                            <input type="hidden" name="action" value="adjust">
                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="delta" value="1">
                            <button type="submit" title="Increase by 1"
                                    class="w-7 h-7 rounded-full bg-surface-container hover:bg-surface-container-high font-bold text-xs flex items-center justify-center">+</button>
                          </form>
                        </div>
                      </td>

                      <td class="py-4 px-4 whitespace-nowrap">
                        <?php if ($isOut): ?>
                          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-error"></span>Out of Stock
                          </span>
                        <?php elseif ($isLow): ?>
                          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container/70 text-on-error-container text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-error"></span>Low Stock
                          </span>
                        <?php else: ?>
                          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-fixed/30 text-on-secondary-fixed-variant text-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed-dim"></span>In Stock
                          </span>
                        <?php endif; ?>
                      </td>

                      <td class="py-4 pr-6 pl-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1">
                          <a href="inventory.php?edit=<?= (int) $item['id'] ?>"
                             class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant hover:text-primary-container transition-colors"
                             title="Edit Stock Item">
                            <span class="material-symbols-outlined text-lg">edit</span>
                          </a>
                          <form method="POST" action="inventory.php" class="inline"
                                onsubmit="return confirm('Delete &ldquo;<?= addslashes($item['item_name']) ?>&rdquo; from inventory?');">
                            <?= csrf_field('admin_inventory') ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                            <button type="submit"
                                    class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error transition-colors"
                                    title="Delete Stock Item">
                              <span class="material-symbols-outlined text-lg">delete</span>
                            </button>
                          </form>
                        </div>
                      </td>

                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- RIGHT: Add / Edit Stock Form (4 cols) -->
        <div class="xl:col-span-4" id="inv-form-section">
          <div class="bg-white rounded-2xl p-6 sm:p-7 shadow-sm border border-outline-variant/40 sticky top-24">

            <div class="flex items-center justify-between mb-5 pb-4 border-b border-surface-container">
              <div>
                <span class="text-xs font-bold text-primary-container uppercase tracking-wider">
                  <?= $edit_id > 0 ? 'Update Stock' : 'New Raw Material' ?>
                </span>
                <h2 class="text-lg font-extrabold text-on-surface mt-0.5">
                  <?= $edit_id > 0 ? 'Edit Stock Item' : 'Add Stock Item' ?>
                </h2>
              </div>
              <?php if ($edit_id > 0): ?>
                <a href="inventory.php"
                   class="text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors flex items-center gap-1">
                  <span class="material-symbols-outlined text-sm">close</span>Cancel
                </a>
              <?php endif; ?>
            </div>

            <form method="POST" action="inventory.php" class="space-y-4">
              <?= csrf_field('admin_inventory') ?>
              <input type="hidden" name="action" value="save">
              <?php if ($edit_id > 0): ?>
                <input type="hidden" name="item_id" value="<?= (int) $edit_id ?>">
              <?php endif; ?>

              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="item_name">
                  Item Name <span class="text-primary-container">*</span>
                </label>
                <input id="item_name" type="text" name="item_name" value="<?= $h($edit_item['item_name']) ?>"
                       placeholder="e.g. Basmati Rice, Cooking Oil" maxlength="120" required
                       class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
              </div>

              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="category">
                  Storage Category <span class="text-primary-container">*</span>
                </label>
                <input id="category" type="text" name="category" list="inv-categories" value="<?= $h($edit_item['category']) ?>"
                       maxlength="60" required
                       class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
                <datalist id="inv-categories">
                  <?php foreach (array_unique(array_merge($preset_categories, $all_categories)) as $pc): ?>
                    <option value="<?= $h($pc) ?>">
                  <?php endforeach; ?>
                </datalist>
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="quantity">
                    Quantity <span class="text-primary-container">*</span>
                  </label>
                  <input id="quantity" type="number" step="0.01" min="0" name="quantity" value="<?= $h((string) $edit_item['quantity']) ?>" required
                         class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
                </div>

                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="unit">
                    Unit <span class="text-primary-container">*</span>
                  </label>
                  <input id="unit" type="text" name="unit" list="inv-units" value="<?= $h($edit_item['unit']) ?>" maxlength="30" required
                         class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
                  <datalist id="inv-units">
                    <?php foreach ($preset_units as $pu): ?>
                      <option value="<?= $h($pu) ?>">
                    <?php endforeach; ?>
                  </datalist>
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="reorder_level">
                  Reorder Alert Threshold <span class="text-primary-container">*</span>
                </label>
                <input id="reorder_level" type="number" step="0.01" min="0" name="reorder_level" value="<?= $h((string) $edit_item['reorder_level']) ?>" required
                       class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20">
                <p class="text-[11px] text-on-surface-variant mt-1">Flags as Low Stock when quantity &le; threshold.</p>
              </div>

              <div class="pt-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-primary-container text-on-primary-container font-bold text-sm hover:bg-primary transition-all shadow-md">
                  <span class="material-symbols-outlined text-lg"><?= $edit_id > 0 ? 'check' : 'add' ?></span>
                  <?= $edit_id > 0 ? 'Update Stock Item' : 'Save Stock Item' ?>
                </button>
              </div>
            </form>

          </div>
        </div>

      </div>
    </div>
  </main>
</div>

</body>
</html>
