<?php
/**
 * admin/items.php — Manage menu items (list + add + edit)
 * Stitch: PFC Food Items Management design
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php'; // session guard
require_once __DIR__ . '/../config/db.php';           // $conn
require_once __DIR__ . '/../includes/csrf.php';         // CSRF protection

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

$upload_dir = __DIR__ . '/../uploads/';
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

/* ----------------------------------------------------------------
 * FLASH MESSAGE (supports POST-Redirect-GET ?msg= and in-page errors)
 * ---------------------------------------------------------------- */
$flash = null;

if (isset($_GET['msg'])) {
  if ($_GET['msg'] === 'added') {
    $flash = ['type' => 'success', 'msg' => 'Menu item added successfully.'];
  } elseif ($_GET['msg'] === 'updated') {
    $flash = ['type' => 'success', 'msg' => 'Menu item updated successfully.'];
  } elseif ($_GET['msg'] === 'deleted') {
    $flash = ['type' => 'success', 'msg' => 'Menu item deleted successfully.'];
  } elseif ($_GET['msg'] === 'error') {
    $flash = ['type' => 'error', 'msg' => 'Could not complete that menu item action.'];
  }
}

/* ----------------------------------------------------------------
 * EDIT MODE — pre-load item into the form via ?edit=<id>
 * ---------------------------------------------------------------- */
$edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_item = [
  'title' => '',
  'category_id' => 0,
  'description' => '',
  'price' => '',
  'image_path' => '',
  'is_available' => 1,
];

if ($edit_id > 0) {
  $edt = $conn->prepare(
    'SELECT id, category_id, title, description, price, image_path, is_available
         FROM menu_items
         WHERE id = ?
         LIMIT 1'
  );
  if ($edt) {
    $edt->bind_param('i', $edit_id);
    $edt->execute();
    $result = $edt->get_result();
    $row = $result->fetch_assoc();
    $edt->close();

    if ($row) {
      $edit_item = [
        'title' => $row['title'],
        'category_id' => (int) $row['category_id'],
        'description' => $row['description'] ?? '',
        'price' => $row['price'],
        'image_path' => $row['image_path'] ?? '',
        'is_available' => (int) $row['is_available'],
      ];
    } else {
      $edit_id = 0;
      $flash = ['type' => 'error', 'msg' => 'Menu item not found.'];
    }
  }
}

/* ----------------------------------------------------------------
 * HANDLE POST — Add or Edit a menu item (POST-Redirect-GET)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $is_ajax = (($_POST['ajax'] ?? '') === '1');
  if (!verify_csrf('admin_items')) {
    if ($is_ajax) {
      header('Content-Type: application/json', true, 403);
      echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
      exit;
    }
    $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
  } elseif (($_POST['action'] ?? '') === 'toggle_availability') {
    $toggle_id = intval($_POST['item_id'] ?? 0);
    $new_avail = ((int) ($_POST['is_available'] ?? 0) === 1) ? 1 : 0;

    if ($toggle_id <= 0) {
      if ($is_ajax) {
        header('Content-Type: application/json', true, 400);
        echo json_encode(['ok' => false, 'message' => 'Invalid menu item ID.']);
        exit;
      }
      header('Location: items.php?msg=error');
      exit;
    }

    try {
      $tog = $conn->prepare('UPDATE menu_items SET is_available = ? WHERE id = ?');
      if (!$tog) {
        throw new RuntimeException('Prepare failed');
      }
      $tog->bind_param('ii', $new_avail, $toggle_id);
      $tog->execute();
      $tog->close();

      if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode([
          'ok'           => true,
          'item_id'      => $toggle_id,
          'is_available' => $new_avail,
          'message'      => $new_avail === 1 ? 'Dish marked Available.' : 'Dish marked Not Available.',
        ]);
        exit;
      }

      header('Location: items.php?msg=updated');
      exit;
    } catch (Throwable $e) {
      error_log('admin/items.php toggle_availability error: ' . $e->getMessage());
      if ($is_ajax) {
        header('Content-Type: application/json', true, 500);
        echo json_encode(['ok' => false, 'message' => 'Could not update availability.']);
        exit;
      }
      header('Location: items.php?msg=error');
      exit;
    }
  } else {
    $item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
    $category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price_input = trim($_POST['price'] ?? '');
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $existing_img = basename(trim($_POST['existing_image'] ?? ''));

    // Preserve submitted values if validation fails
    $edit_id = $item_id;
    $edit_item = [
      'title' => $title,
      'category_id' => $category_id,
      'description' => $description,
      'price' => $price_input,
      'image_path' => $existing_img,
      'is_available' => $is_available,
    ];

    $error_msg = '';
    if ($category_id <= 0) {
      $error_msg = 'Please select a valid category.';
    } elseif ($title === '') {
      $error_msg = 'Dish title is required.';
    } elseif (strlen($title) > 150) {
      $error_msg = 'Dish title must be 150 characters or fewer.';
    } elseif ($price_input === '' || !is_numeric($price_input) || (float) $price_input <= 0) {
      $error_msg = 'Please enter a valid price greater than ₹0.';
    }

    $price = round((float) $price_input, 2);
    $new_filename = $existing_img;
    $uploaded_new_file = false;

    if ($error_msg === '' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
      if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error_msg = 'Image upload failed (error code ' . (int) $_FILES['image']['error'] . ').';
      } else {
        $original_name = $_FILES['image']['name'];
        $tmp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_extensions, true)) {
          $error_msg = 'Invalid image type. Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.';
        } else {
          $detected_mime = '';
          if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
              $detected_mime = (string) finfo_file($finfo, $tmp_name);
              finfo_close($finfo);
            }
          } elseif (function_exists('getimagesize')) {
            $img_info = @getimagesize($tmp_name);
            $detected_mime = $img_info['mime'] ?? '';
          }

          if ($detected_mime !== '' && !in_array($detected_mime, $allowed_mime_types, true)) {
            $error_msg = 'Uploaded file is not a valid JPG, PNG, GIF, or WEBP image.';
          } else {
            if (!is_dir($upload_dir)) {
              mkdir($upload_dir, 0755, true);
            }

            $new_filename = 'dish_' . uniqid('', true) . '.' . $ext;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($tmp_name, $destination)) {
              $uploaded_new_file = true;
            } else {
              $error_msg = 'Could not save the uploaded image to the uploads folder.';
            }
          }
        }
      }
    }

    if ($error_msg === '') {
      $image_db_value = ($new_filename !== '') ? $new_filename : '';

      try {
        if ($item_id > 0) {
          $upd = $conn->prepare(
            'UPDATE menu_items
                     SET category_id = ?, title = ?, description = ?, price = ?, image_path = ?, is_available = ?
                     WHERE id = ?'
          );
          $upd->bind_param(
            'issdsii',
            $category_id,
            $title,
            $description,
            $price,
            $image_db_value,
            $is_available,
            $item_id
          );
          $upd->execute();
          $upd->close();

          // Delete old image file if a replacement was uploaded
          if ($uploaded_new_file && $existing_img !== '' && $existing_img !== $new_filename) {
            $old_file = $upload_dir . $existing_img;
            if (is_file($old_file)) {
              unlink($old_file);
            }
          }

          header('Location: items.php?msg=updated');
          exit;
        } else {
          $ins = $conn->prepare(
            'INSERT INTO menu_items (category_id, title, description, price, image_path, is_available)
                     VALUES (?, ?, ?, ?, ?, ?)'
          );
          $ins->bind_param(
            'issdsi',
            $category_id,
            $title,
            $description,
            $price,
            $image_db_value,
            $is_available
          );
          $ins->execute();
          $ins->close();

          header('Location: items.php?msg=added');
          exit;
        }
      } catch (mysqli_sql_exception $e) {
        if ($uploaded_new_file && $new_filename !== '' && is_file($upload_dir . $new_filename)) {
          unlink($upload_dir . $new_filename);
        }
        $flash = ['type' => 'error', 'msg' => 'Database error: ' . $e->getMessage()];
      }
    } else {
      $flash = ['type' => 'error', 'msg' => $error_msg];
    }
  }
}

/* ----------------------------------------------------------------
 * FETCH CATEGORIES — for dropdown & filtering
 * ---------------------------------------------------------------- */
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
if ($cat_stmt) {
  $cat_stmt->execute();
  $cat_result = $cat_stmt->get_result();
  while ($row = $cat_result->fetch_assoc()) {
    $categories[] = $row;
  }
  $cat_stmt->close();
}

/* ----------------------------------------------------------------
 * FETCH ALL MENU ITEMS (JOIN categories) — for table & KPI stats
 * ---------------------------------------------------------------- */
$filter_category = isset($_GET['filter_cat']) ? (int) $_GET['filter_cat'] : 0;
$search_query = trim($_GET['q'] ?? '');

$sql = "SELECT m.id, m.category_id, m.title, m.description, m.price, m.image_path, m.is_available,
               c.name AS category_name
        FROM   menu_items m
        LEFT JOIN categories c ON c.id = m.category_id";

$conditions = [];
$params = [];
$types = '';

if ($filter_category > 0) {
  $conditions[] = "m.category_id = ?";
  $params[] = $filter_category;
  $types .= 'i';
}
if ($search_query !== '') {
  $conditions[] = "(m.title LIKE ? OR m.description LIKE ?)";
  $like = '%' . $search_query . '%';
  $params[] = $like;
  $params[] = $like;
  $types .= 'ss';
}

if (!empty($conditions)) {
  $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY c.name ASC, m.title ASC";

$items = [];
$itm_stmt = $conn->prepare($sql);
if ($itm_stmt) {
  if (!empty($params)) {
    $itm_stmt->bind_param($types, ...$params);
  }
  $itm_stmt->execute();
  $itm_result = $itm_stmt->get_result();
  while ($row = $itm_result->fetch_assoc()) {
    $items[] = $row;
  }
  $itm_stmt->close();
}

// KPI Counts
$total_count = count($items);
$available_count = 0;
foreach ($items as $item) {
  if ((int) $item['is_available'] === 1) {
    $available_count++;
  }
}
$unavailable_count = $total_count - $available_count;

$activePage = 'items';
$pageTitle = 'Food Items Management';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>

<body class="bg-surface font-sans text-on-surface overflow-x-hidden">

  <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- ======================================================
     PAGE CONTENT (offset by sidebar w-64)
     ====================================================== -->
  <div class="lg:pl-64 min-w-0 overflow-x-hidden">

    <?php require_once __DIR__ . '/../includes/admin_header.php'; ?>

    <main class="pt-14 lg:pt-16 px-3 sm:px-6 lg:px-8 pb-8 bg-surface min-h-screen min-w-0">
      <div class="max-w-7xl mx-auto min-w-0">

        <!-- Top Title Area -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-4 sm:mb-7 mt-3 sm:mt-6">
          <div class="min-w-0">
            <div class="flex items-center gap-2 mb-1">
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-primary-container">Catalog Operations</span>
              <span class="inline-block w-1.5 h-1.5 rounded-full bg-secondary-container"></span>
              <span class="text-[10px] sm:text-xs text-on-surface-variant font-medium">Live Sync</span>
            </div>
            <h1 class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-on-surface tracking-tight">Food Items Management</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Manage dishes, pricing, images, and availability.</p>
          </div>

          <div class="flex items-center gap-2 w-full sm:w-auto">
            <button type="button"
              onclick="document.getElementById('dish-form-section').scrollIntoView({behavior: 'smooth'}); document.getElementById('title').focus();"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-2.5 rounded-full bg-primary-container text-on-primary-container font-bold text-xs sm:text-sm hover:bg-primary transition-all shadow-sm">
              <span class="material-symbols-outlined text-base sm:text-lg">add</span>
              Add Food Item
            </button>
          </div>
        </div>

        <!-- Flash Message Banner -->
        <?php if ($flash !== null): ?>
          <div
            class="flex items-center gap-3 p-4 rounded-2xl mb-6 shadow-sm <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>"
            role="alert" aria-live="polite">
            <span class="material-symbols-outlined text-xl flex-shrink-0" style="font-variation-settings:'FILL' 1">
              <?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?>
            </span>
            <p class="text-sm font-semibold"><?= $h($flash['msg']) ?></p>
          </div>
        <?php endif; ?>

        <!-- Summary KPI Ribbon -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 lg:gap-5 mb-5 sm:mb-7">

          <!-- Card 1: Total Dishes -->
          <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Total Dishes</span>
              <div class="text-lg sm:text-2xl font-extrabold text-on-surface mt-0.5"><?= $total_count ?></div>
            </div>
            <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-surface-container flex items-center justify-center text-on-surface flex-shrink-0">
              <span class="material-symbols-outlined text-lg sm:text-2xl" style="font-variation-settings:'FILL' 1">restaurant_menu</span>
            </div>
          </div>

          <!-- Card 2: Available -->
          <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Available</span>
              <div id="kpiAvailableCount" class="text-lg sm:text-2xl font-extrabold text-secondary mt-0.5"><?= $available_count ?></div>
            </div>
            <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-secondary-fixed/30 flex items-center justify-center text-on-secondary-container flex-shrink-0">
              <span class="material-symbols-outlined text-lg sm:text-2xl" style="font-variation-settings:'FILL' 1">check_circle</span>
            </div>
          </div>

          <!-- Card 3: Unavailable -->
          <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Unavailable</span>
              <div id="kpiUnavailableCount" class="text-lg sm:text-2xl font-extrabold text-error mt-0.5"><?= $unavailable_count ?></div>
            </div>
            <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-error-container flex items-center justify-center text-error flex-shrink-0">
              <span class="material-symbols-outlined text-lg sm:text-2xl" style="font-variation-settings:'FILL' 1">inventory_2</span>
            </div>
          </div>

          <!-- Card 4: Categories Count -->
          <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Categories</span>
              <div class="text-lg sm:text-2xl font-extrabold text-primary-container mt-0.5"><?= count($categories) ?></div>
            </div>
            <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-primary-fixed/30 flex items-center justify-center text-primary-container flex-shrink-0">
              <span class="material-symbols-outlined text-lg sm:text-2xl" style="font-variation-settings:'FILL' 1">category</span>
            </div>
          </div>

        </div>

        <!-- Filter & Search Bar -->
        <div
          class="bg-white rounded-2xl p-4 shadow-sm border border-outline-variant/40 mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
          <form method="GET" action="items.php" class="flex flex-col sm:flex-row items-center gap-3 w-full">
            <div class="relative w-full sm:w-80">
              <span
                class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg pointer-events-none">search</span>
              <input id="adminItemSearch"
                class="w-full pl-10 pr-9 py-2.5 rounded-full bg-surface-container-low text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:ring-2 focus:ring-primary-container/20"
                type="text" name="q" value="<?= $h($search_query) ?>"
                placeholder="Search dishes by name or category…" autocomplete="off">
              <button type="button" id="clearLiveSearch"
                class="<?= $search_query === '' ? 'hidden ' : '' ?>absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary-container"
                title="Clear search" aria-label="Clear search">
                <span class="material-symbols-outlined text-lg">close</span>
              </button>
            </div>

            <div class="relative w-full sm:w-56">
              <select name="filter_cat" onchange="this.form.submit()"
                class="w-full pl-4 pr-10 py-2.5 rounded-full bg-surface-container-low text-sm text-on-surface font-medium focus:outline-none focus:ring-2 focus:ring-primary-container/20 cursor-pointer appearance-none">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>" <?= $filter_category === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= $h($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <span
                class="material-symbols-outlined pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">expand_more</span>
            </div>

            <button type="submit"
              class="px-5 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold text-sm transition-colors">
              Filter
            </button>

            <?php if ($search_query !== '' || $filter_category > 0): ?>
              <a href="items.php" class="text-xs font-bold text-primary-container hover:underline">Clear filters</a>
            <?php endif; ?>
          </form>
        </div>

        <!-- Main Two-Column Layout (Items Table + Add/Edit Form) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 lg:gap-8 items-start">

          <!-- LEFT: Items Table (7-8 cols) -->
          <div class="xl:col-span-8 min-w-0 space-y-4">

            <div class="bg-white rounded-2xl shadow-sm border border-outline-variant/40 overflow-hidden">
              <div class="flex items-center justify-between px-6 py-4 border-b border-surface-container">
                <div class="flex items-center gap-3">
                  <h2 class="text-base font-extrabold text-on-surface">Menu Items Catalog</h2>
                  <span id="itemsShownCount"
                    class="px-2.5 py-0.5 rounded-full bg-surface-container text-xs font-bold text-on-surface-variant">
                    <?= count($items) ?> shown
                  </span>
                </div>
                <span id="liveToast" class="hidden text-xs font-bold px-3 py-1 rounded-full"></span>
              </div>

              <?php if (empty($items)): ?>
                <div class="py-16 text-center">
                  <span
                    class="material-symbols-outlined text-5xl text-on-surface-variant mb-3 block">restaurant_menu</span>
                  <p class="text-base font-bold text-on-surface">No dishes found</p>
                  <p class="text-xs text-on-surface-variant mt-1">Use the form to add a new dish to the menu.</p>
                </div>
              <?php else: ?>
                <!-- Mobile Card List (zero horizontal scroll) -->
                <div class="md:hidden divide-y divide-surface-container">
                  <?php foreach ($items as $item):
                    $img_file = !empty($item['image_path']) ? basename((string) $item['image_path']) : '';
                    $has_img  = $img_file !== '' && is_file($upload_dir . $img_file);
                  ?>
                    <div class="item-row mobile-item-row p-3.5 space-y-2.5 <?= $edit_id === (int) $item['id'] ? 'bg-secondary-fixed/20' : '' ?>"
                         data-title="<?= $h(strtolower($item['title'])) ?>"
                         data-category="<?= $h(strtolower($item['category_name'] ?? '')) ?>">
                      <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                          <div class="w-11 h-11 rounded-xl bg-surface-container overflow-hidden flex-shrink-0 flex items-center justify-center">
                            <?php if ($has_img): ?>
                              <img src="../uploads/<?= $h($img_file) ?>" alt="<?= $h($item['title']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                              <span class="text-lg">🍽</span>
                            <?php endif; ?>
                          </div>
                          <div class="min-w-0">
                            <div class="text-sm font-bold text-on-surface truncate"><?= $h($item['title']) ?></div>
                            <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                              <span class="px-2 py-0.5 rounded-full bg-surface-container text-[11px] font-semibold text-on-surface">
                                <?= $h($item['category_name'] ?? 'Uncategorized') ?>
                              </span>
                              <span class="text-xs font-extrabold text-primary-container">
                                &#x20B9;<?= number_format((float) $item['price'], 2) ?>
                              </span>
                            </div>
                          </div>
                        </div>
                        <div class="flex items-center gap-0.5 flex-shrink-0">
                          <a href="items.php?edit=<?= (int) $item['id'] ?>" class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant" title="Edit Item">
                            <span class="material-symbols-outlined text-lg">edit</span>
                          </a>
                          <form method="POST" action="delete.php" class="inline"
                                onsubmit="return confirm('Delete &ldquo;<?= addslashes($item['title']) ?>&rdquo;? This cannot be undone.');">
                            <?= csrf_field('admin_delete') ?>
                            <input type="hidden" name="type" value="item">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button type="submit" class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" title="Delete Item">
                              <span class="material-symbols-outlined text-lg">delete</span>
                            </button>
                          </form>
                        </div>
                      </div>

                      <div class="flex items-center justify-between pt-0.5">
                        <form method="POST" action="items.php" class="availability-toggle-form inline" data-item-id="<?= (int) $item['id'] ?>">
                          <?= csrf_field('admin_items') ?>
                          <input type="hidden" name="action" value="toggle_availability">
                          <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                          <input type="hidden" name="is_available" value="<?= (int) $item['is_available'] === 1 ? '0' : '1' ?>">
                          <button type="submit"
                            class="availability-btn inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer <?= (int) $item['is_available'] === 1 ? 'bg-secondary-fixed/30 text-on-secondary-fixed-variant' : 'bg-error-container text-on-error-container' ?>">
                            <span class="availability-dot w-1.5 h-1.5 rounded-full <?= (int) $item['is_available'] === 1 ? 'bg-secondary-fixed-dim' : 'bg-error' ?>"></span>
                            <span class="availability-label"><?= (int) $item['is_available'] === 1 ? 'Available' : 'Not Available' ?></span>
                            <span class="material-symbols-outlined text-[13px] opacity-70">sync_alt</span>
                          </button>
                        </form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  <div id="liveSearchEmptyMobile" class="hidden py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-on-surface-variant mb-1 block">search_off</span>
                    <p class="text-sm font-bold text-on-surface">No dishes match your search</p>
                  </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                  <table class="w-full text-left">
                    <thead
                      class="bg-surface-container-low text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                      <tr>
                        <th class="py-3.5 pl-6 pr-3">Dish</th>
                        <th class="py-3.5 px-4">Category</th>
                        <th class="py-3.5 px-4">Price</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 pr-6 pl-4 text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container text-sm">
                      <?php foreach ($items as $item):
                        $img_file = !empty($item['image_path']) ? basename((string) $item['image_path']) : '';
                        $has_img = $img_file !== '' && is_file($upload_dir . $img_file);
                        ?>
                        <tr
                          class="item-row desktop-item-row hover:bg-surface-container-low/50 transition-colors <?= $edit_id === (int) $item['id'] ? 'bg-secondary-fixed/20' : '' ?>"
                          data-title="<?= $h(strtolower($item['title'])) ?>"
                          data-category="<?= $h(strtolower($item['category_name'] ?? '')) ?>">

                          <!-- Dish info with image -->
                          <td class="py-4 pl-6 pr-3">
                            <div class="flex items-center gap-3">
                              <div
                                class="w-12 h-12 rounded-xl bg-surface-container overflow-hidden flex-shrink-0 flex items-center justify-center">
                                <?php if ($has_img): ?>
                                  <img src="../uploads/<?= $h($img_file) ?>" alt="<?= $h($item['title']) ?>"
                                    class="w-full h-full object-cover">
                                <?php else: ?>
                                  <span class="text-xl">🍽</span>
                                <?php endif; ?>
                              </div>
                              <div class="min-w-0">
                                <div class="font-bold text-on-surface truncate max-w-xs"><?= $h($item['title']) ?></div>
                                <?php if (!empty($item['description'])): ?>
                                  <p class="text-xs text-on-surface-variant truncate max-w-xs mt-0.5">
                                    <?= $h($item['description']) ?>
                                  </p>
                                <?php endif; ?>
                              </div>
                            </div>
                          </td>

                          <!-- Category -->
                          <td class="py-4 px-4 whitespace-nowrap">
                            <span
                              class="px-2.5 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface">
                              <?= $h($item['category_name'] ?? 'Uncategorized') ?>
                            </span>
                          </td>

                          <!-- Price -->
                          <td class="py-4 px-4 whitespace-nowrap font-extrabold text-on-surface">
                            &#x20B9;<?= number_format((float) $item['price'], 2) ?>
                          </td>

                          <!-- Status (Quick Toggle) -->
                          <td class="py-4 px-4 whitespace-nowrap">
                            <form method="POST" action="items.php" class="availability-toggle-form inline"
                              data-item-id="<?= (int) $item['id'] ?>">
                              <?= csrf_field('admin_items') ?>
                              <input type="hidden" name="action" value="toggle_availability">
                              <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                              <input type="hidden" name="is_available"
                                value="<?= (int) $item['is_available'] === 1 ? '0' : '1' ?>">
                              <button type="submit"
                                title="Click to switch availability"
                                class="availability-btn inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer <?= (int) $item['is_available'] === 1 ? 'bg-secondary-fixed/30 text-on-secondary-fixed-variant hover:bg-secondary-fixed/50' : 'bg-error-container text-on-error-container hover:bg-error-container/80' ?>">
                                <span class="availability-dot w-1.5 h-1.5 rounded-full <?= (int) $item['is_available'] === 1 ? 'bg-secondary-fixed-dim' : 'bg-error' ?>"></span>
                                <span class="availability-label"><?= (int) $item['is_available'] === 1 ? 'Available' : 'Not Available' ?></span>
                                <span class="material-symbols-outlined text-[13px] opacity-70">sync_alt</span>
                              </button>
                            </form>
                          </td>

                          <!-- Actions -->
                          <td class="py-4 pr-6 pl-4 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1">
                              <a href="items.php?edit=<?= (int) $item['id'] ?>"
                                class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant hover:text-primary-container transition-colors"
                                title="Edit Item">
                                <span class="material-symbols-outlined text-lg">edit</span>
                              </a>
                              <form method="POST" action="delete.php" class="inline"
                                onsubmit="return confirm('Delete &ldquo;<?= addslashes($item['title']) ?>&rdquo;? This cannot be undone.');">
                                <?= csrf_field('admin_delete') ?>
                                <input type="hidden" name="type" value="item">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit"
                                  class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error transition-colors"
                                  title="Delete Item">
                                  <span class="material-symbols-outlined text-lg">delete</span>
                                </button>
                              </form>
                            </div>
                          </td>

                        </tr>
                      <?php endforeach; ?>
                      <tr id="liveSearchEmptyRow" class="hidden">
                        <td colspan="5" class="py-12 text-center">
                          <span class="material-symbols-outlined text-4xl text-on-surface-variant mb-2 block">search_off</span>
                          <p class="text-sm font-bold text-on-surface">No dishes match your search</p>
                          <p class="text-xs text-on-surface-variant mt-1">Try a different keyword or clear the search box.</p>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>

          </div>

          <!-- RIGHT: Add / Edit Form (4-5 cols) -->
          <div class="xl:col-span-4" id="dish-form-section">
            <div class="bg-white rounded-2xl p-6 sm:p-7 shadow-sm border border-outline-variant/40 sticky top-24">

              <div class="flex items-center justify-between mb-5 pb-4 border-b border-surface-container">
                <div>
                  <span class="text-xs font-bold text-primary-container uppercase tracking-wider">
                    <?= $edit_id > 0 ? 'Edit Dish' : 'New Dish' ?>
                  </span>
                  <h2 class="text-lg font-extrabold text-on-surface mt-0.5">
                    <?= $edit_id > 0 ? 'Update Food Item' : 'Add Food Item' ?>
                  </h2>
                </div>
                <?php if ($edit_id > 0): ?>
                  <a href="items.php"
                    class="text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">close</span>
                    Cancel
                  </a>
                <?php endif; ?>
              </div>

              <form method="POST" action="items.php" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field('admin_items') ?>
                <?php if ($edit_id > 0): ?>
                  <input type="hidden" name="item_id" value="<?= (int) $edit_id ?>">
                  <input type="hidden" name="existing_image" value="<?= $h($edit_item['image_path']) ?>">
                <?php endif; ?>

                <!-- Category -->
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5"
                    for="category_id">
                    Category <span class="text-primary-container">*</span>
                  </label>
                  <div class="relative">
                    <select id="category_id" name="category_id" required
                      class="w-full pl-4 pr-10 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 appearance-none">
                      <option value="">Select Category</option>
                      <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $edit_item['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                          <?= $h($cat['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <span
                      class="material-symbols-outlined pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">expand_more</span>
                  </div>
                </div>

                <!-- Title -->
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5"
                    for="title">
                    Dish Title <span class="text-primary-container">*</span>
                  </label>
                  <input id="title"
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                    type="text" name="title" value="<?= $h($edit_item['title']) ?>"
                    placeholder="e.g. Double Cheesy Burger" maxlength="150" required>
                </div>

                <!-- Price -->
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5"
                    for="price">
                    Price (&#x20B9;) <span class="text-primary-container">*</span>
                  </label>
                  <input id="price"
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                    type="number" step="0.01" min="0.01" name="price" value="<?= $h((string) $edit_item['price']) ?>"
                    placeholder="0.00" required>
                </div>

                <!-- Description -->
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5"
                    for="description">
                    Description
                  </label>
                  <textarea id="description"
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all resize-none"
                    name="description" rows="3"
                    placeholder="Short description of ingredients or flavours…"><?= $h($edit_item['description']) ?></textarea>
                </div>

                <!-- Image Upload -->
                <div>
                  <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5"
                    for="image">
                    Dish Photo
                  </label>
                  <?php if (!empty($edit_item['image_path']) && is_file($upload_dir . basename($edit_item['image_path']))): ?>
                    <div class="flex items-center gap-3 mb-2 p-2 rounded-xl bg-surface-container-low">
                      <img src="../uploads/<?= $h(basename($edit_item['image_path'])) ?>" alt="Current image"
                        class="w-12 h-12 rounded-lg object-cover">
                      <div class="text-xs text-on-surface-variant">
                        <span class="font-bold text-on-surface block">Current Image</span>
                        Upload new file below to replace it
                      </div>
                    </div>
                  <?php endif; ?>
                  <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
                    class="w-full text-xs text-on-surface-variant file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-surface-container file:text-on-surface hover:file:bg-surface-container-high cursor-pointer">
                  <p class="text-[11px] text-on-surface-variant mt-1">Accepted: JPG, PNG, GIF, WEBP</p>
                </div>

                <!-- Availability Checkbox -->
                <div class="pt-2">
                  <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="is_available" value="1"
                      class="w-4 h-4 rounded accent-[#E50914] cursor-pointer" <?= (int) $edit_item['is_available'] === 1 ? 'checked' : '' ?>>
                    <span class="text-sm font-semibold text-on-surface">Available on Menu</span>
                  </label>
                  <p class="text-[11px] text-on-surface-variant ml-6 mt-0.5">Uncheck to temporarily hide from customer
                    menu</p>
                </div>

                <!-- Submit Button -->
                <div class="pt-3">
                  <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-primary-container text-on-primary-container font-bold text-sm hover:bg-primary transition-all shadow-md hover:-translate-y-0.5 active:translate-y-0">
                    <span class="material-symbols-outlined text-lg">
                      <?= $edit_id > 0 ? 'check' : 'add' ?>
                    </span>
                    <?= $edit_id > 0 ? 'Update Food Item' : 'Save Food Item' ?>
                  </button>
                </div>

              </form>

            </div>
          </div>

        </div>

      </div>
    </main>
  </div>

<script>
(function () {
  // 1. Instant Live Search (1+ characters)
  const searchInput = document.getElementById('adminItemSearch');
  const clearBtn    = document.getElementById('clearLiveSearch');
  const rows        = Array.from(document.querySelectorAll('.item-row'));
  const emptyRow    = document.getElementById('liveSearchEmptyRow');
  const emptyMobile = document.getElementById('liveSearchEmptyMobile');
  const shownBadge  = document.getElementById('itemsShownCount');

  function applyLiveFilter() {
    if (!searchInput) return;
    const q = searchInput.value.trim().toLowerCase();
    if (clearBtn) {
      clearBtn.classList.toggle('hidden', q === '');
    }

    let visible = 0;
    rows.forEach((row) => {
      const title = row.dataset.title || '';
      const cat   = row.dataset.category || '';
      const match = q === '' || title.includes(q) || cat.includes(q);
      row.classList.toggle('hidden', !match);
      if (match && row.classList.contains('desktop-item-row')) visible++;
    });

    if (emptyRow) {
      emptyRow.classList.toggle('hidden', visible > 0 || rows.length === 0);
    }
    if (emptyMobile) {
      emptyMobile.classList.toggle('hidden', visible > 0 || rows.length === 0);
    }
    if (shownBadge) {
      shownBadge.textContent = visible + ' shown';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyLiveFilter);
  }
  if (clearBtn && searchInput) {
    clearBtn.addEventListener('click', function () {
      searchInput.value = '';
      applyLiveFilter();
      searchInput.focus();
    });
  }

  // 2. Quick Available / Not Available AJAX Toggle
  const toastEl   = document.getElementById('liveToast');
  const availEl   = document.getElementById('kpiAvailableCount');
  const unavailEl = document.getElementById('kpiUnavailableCount');
  let toastTimer  = null;

  function showToast(msg, ok) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.className = 'text-xs font-bold px-3 py-1 rounded-full ' +
      (ok ? 'bg-secondary-fixed/40 text-on-secondary-fixed-variant' : 'bg-error-container text-on-error-container');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.add('hidden'), 2600);
  }

  document.querySelectorAll('.availability-toggle-form').forEach((form) => {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const btn      = form.querySelector('.availability-btn');
      const dot      = form.querySelector('.availability-dot');
      const label    = form.querySelector('.availability-label');
      const nextInput = form.querySelector('input[name="is_available"]');

      const fd = new FormData(form);
      fd.set('ajax', '1');

      if (btn) btn.disabled = true;
      try {
        const res  = await fetch('items.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.message || 'Update failed.', false);
          return;
        }

        const isAvail = Number(data.is_available) === 1;
        document.querySelectorAll('.availability-toggle-form[data-item-id="' + data.item_id + '"]').forEach((targetForm) => {
          const tBtn   = targetForm.querySelector('.availability-btn');
          const tDot   = targetForm.querySelector('.availability-dot');
          const tLabel = targetForm.querySelector('.availability-label');
          const tInput = targetForm.querySelector('input[name="is_available"]');
          if (tInput) tInput.value = isAvail ? '0' : '1';
          if (tLabel) tLabel.textContent = isAvail ? 'Available' : 'Not Available';
          if (tDot) {
            tDot.className = 'availability-dot w-1.5 h-1.5 rounded-full ' + (isAvail ? 'bg-secondary-fixed-dim' : 'bg-error');
          }
          if (tBtn) {
            tBtn.className = 'availability-btn inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer ' +
              (isAvail ? 'bg-secondary-fixed/30 text-on-secondary-fixed-variant hover:bg-secondary-fixed/50' : 'bg-error-container text-on-error-container hover:bg-error-container/80');
          }
        });

        if (availEl && unavailEl) {
          const curA = parseInt(availEl.textContent, 10) || 0;
          const curU = parseInt(unavailEl.textContent, 10) || 0;
          availEl.textContent   = isAvail ? curA + 1 : Math.max(0, curA - 1);
          unavailEl.textContent = isAvail ? Math.max(0, curU - 1) : curU + 1;
        }

        showToast(data.message, true);
      } catch (err) {
        showToast('Network error while updating.', false);
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  });
})();
</script>
</body>

</html>