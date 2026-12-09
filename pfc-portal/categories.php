<?php
/**
 * admin/categories.php — Manage categories (list + add + edit)
 * Stitch: PFC Categories Management design
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 */
require_once __DIR__ . '/../includes/auth_check.php'; // session guard
require_once __DIR__ . '/../config/db.php';           // $conn
require_once __DIR__ . '/../includes/csrf.php';         // CSRF protection

$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

/* ----------------------------------------------------------------
 * FLASH MESSAGE (supports POST-Redirect-GET ?msg= and in-page errors)
 * ---------------------------------------------------------------- */
$flash = null;

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flash = ['type' => 'success', 'msg' => 'Category added successfully.'];
    } elseif ($_GET['msg'] === 'updated') {
        $flash = ['type' => 'success', 'msg' => 'Category updated successfully.'];
    } elseif ($_GET['msg'] === 'deleted') {
        $flash = ['type' => 'success', 'msg' => 'Category deleted successfully.'];
    } elseif ($_GET['msg'] === 'error') {
        $flash = ['type' => 'error', 'msg' => 'Could not complete that category action.'];
    }
}

/* ----------------------------------------------------------------
 * EDIT MODE — pre-load a category into the form via ?edit=<id>
 * ---------------------------------------------------------------- */
$edit_id   = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$edit_name = '';

if ($edit_id > 0) {
    $edt = $conn->prepare('SELECT id, name FROM categories WHERE id = ? LIMIT 1');
    if ($edt) {
        $edt->bind_param('i', $edit_id);
        $edt->execute();
        $edt_result = $edt->get_result();
        $edt_row    = $edt_result->fetch_assoc();
        $edt->close();

        if ($edt_row) {
            $edit_name = $edt_row['name'];
        } else {
            $edit_id = 0;
            $flash   = ['type' => 'error', 'msg' => 'Category not found.'];
        }
    }
}

/* ----------------------------------------------------------------
 * HANDLE POST — Add or Edit a category (POST-Redirect-GET)
 * ---------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('admin_categories')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
    } else {
    $posted_id   = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
    $posted_name = trim($_POST['name'] ?? '');

    if ($posted_name === '') {
        $flash     = ['type' => 'error', 'msg' => 'Category name cannot be empty.'];
        $edit_id   = $posted_id;
        $edit_name = $posted_name;
    } elseif (strlen($posted_name) > 100) {
        $flash     = ['type' => 'error', 'msg' => 'Category name must be 100 characters or fewer.'];
        $edit_id   = $posted_id;
        $edit_name = $posted_name;
    } else {
        try {
            if ($posted_id > 0) {
                $upd = $conn->prepare('UPDATE categories SET name = ? WHERE id = ?');
                $upd->bind_param('si', $posted_name, $posted_id);
                $upd->execute();
                $upd->close();

                header('Location: categories.php?msg=updated');
                exit;
            } else {
                $ins = $conn->prepare('INSERT INTO categories (name) VALUES (?)');
                $ins->bind_param('s', $posted_name);
                $ins->execute();
                $ins->close();

                header('Location: categories.php?msg=added');
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {
                $flash = ['type' => 'error', 'msg' => 'A category with that name already exists.'];
            } else {
                $flash = ['type' => 'error', 'msg' => 'Database error: ' . $e->getMessage()];
            }
            $edit_id   = $posted_id;
            $edit_name = $posted_name;
        }
    }
    }
}

/* ----------------------------------------------------------------
 * FETCH ALL CATEGORIES with item count for the table
 * ---------------------------------------------------------------- */
$categories = [];
$sel = $conn->prepare(
    "SELECT c.id, c.name, COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name ASC"
);
if ($sel) {
    $sel->execute();
    $result = $sel->get_result();
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    $sel->close();
}

$total_items_count = array_sum(array_column($categories, 'item_count'));

$activePage = 'categories';
$pageTitle  = 'Categories Management';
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

      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-4 sm:mb-7 mt-3 sm:mt-6">
        <div class="min-w-0">
          <div class="flex items-center gap-2 mb-1">
            <span class="text-[10px] sm:text-xs font-bold text-primary-container uppercase tracking-wider">Catalog Architecture</span>
            <span class="inline-block w-1.5 h-1.5 rounded-full bg-secondary-container"></span>
            <span class="text-[10px] sm:text-xs text-on-surface-variant font-medium">Live Menu</span>
          </div>
          <h1 class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-on-surface tracking-tight">Categories Management</h1>
          <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Organize food menu hierarchy and catalog structure.</p>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
          <button type="button"
                  onclick="document.getElementById('name').focus(); document.getElementById('category-form-card').scrollIntoView({behavior: 'smooth'});"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-2.5 rounded-full bg-primary-container text-on-primary-container font-bold text-xs sm:text-sm hover:bg-primary transition-all shadow-sm">
            <span class="material-symbols-outlined text-base sm:text-lg">add</span>
            Add Category
          </button>
        </div>
      </div>

      <!-- Flash Message Banner -->
      <?php if ($flash !== null): ?>
        <div class="flex items-center gap-3 p-4 rounded-2xl mb-6 shadow-sm <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error/30 text-on-error-container' ?>"
             role="alert" aria-live="polite">
          <span class="material-symbols-outlined text-xl flex-shrink-0" style="font-variation-settings:'FILL' 1">
            <?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?>
          </span>
          <p class="text-sm font-semibold"><?= $h($flash['msg']) ?></p>
        </div>
      <?php endif; ?>

      <!-- KPI Summary Ribbon -->
      <div class="grid grid-cols-2 gap-2.5 sm:gap-5 mb-5 sm:mb-8">

        <!-- KPI 1: Total Categories -->
        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Categories</span>
            <span class="text-lg sm:text-2xl font-extrabold text-on-surface"><?= count($categories) ?></span>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-surface-container flex items-center justify-center text-primary-container flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-xl" style="font-variation-settings:'FILL' 1">category</span>
          </div>
        </div>

        <!-- KPI 2: Total Items Assigned -->
        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant block truncate">Dishes</span>
            <span class="text-lg sm:text-2xl font-extrabold text-primary-container"><?= $total_items_count ?></span>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-primary-fixed/30 flex items-center justify-center text-primary-container flex-shrink-0">
            <span class="material-symbols-outlined text-lg sm:text-xl" style="font-variation-settings:'FILL' 1">lunch_dining</span>
          </div>
        </div>

      </div>

      <!-- Main Two-Column Layout (List + Form) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-8 items-start">

        <!-- LEFT COLUMN: Categories Table (8 cols) -->
        <div class="lg:col-span-7 xl:col-span-8 min-w-0 space-y-4">

          <div class="bg-white rounded-2xl shadow-sm border border-outline-variant/40 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-surface-container">
              <div class="flex items-center gap-3">
                <h2 class="text-base font-extrabold text-on-surface">Categories List</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-xs font-bold text-on-surface-variant">
                  <?= count($categories) ?> total
                </span>
              </div>
            </div>

            <?php if (empty($categories)): ?>
              <div class="py-16 text-center">
                <span class="material-symbols-outlined text-5xl text-on-surface-variant mb-3 block">category</span>
                <p class="text-base font-bold text-on-surface">No categories found</p>
                <p class="text-xs text-on-surface-variant mt-1">Use the form to add your first category.</p>
              </div>
            <?php else: ?>
              <!-- Mobile Card List (zero horizontal scroll) -->
              <div class="md:hidden divide-y divide-surface-container">
                <?php foreach ($categories as $index => $cat): ?>
                <div class="p-3.5 flex items-center justify-between gap-3 <?= $edit_id === (int)$cat['id'] ? 'bg-secondary-fixed/20' : '' ?>">
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="font-mono text-[11px] font-bold text-on-surface-variant"><?= sprintf('%02d', $index + 1) ?></span>
                      <span class="text-sm font-bold text-on-surface truncate"><?= $h($cat['name']) ?></span>
                    </div>
                    <div class="mt-1">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-container text-[11px] font-semibold text-on-surface">
                        <?= (int)$cat['item_count'] ?> <?= (int)$cat['item_count'] === 1 ? 'item' : 'items' ?>
                      </span>
                    </div>
                  </div>
                  <div class="flex items-center gap-1 flex-shrink-0">
                    <a href="categories.php?edit=<?= (int)$cat['id'] ?>" class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant" title="Edit Category">
                      <span class="material-symbols-outlined text-lg">edit</span>
                    </a>
                    <form method="POST" action="delete.php" class="inline"
                          onsubmit="return confirm('Delete category &ldquo;<?= addslashes($cat['name']) ?>&rdquo;?');">
                      <?= csrf_field('admin_delete') ?>
                      <input type="hidden" name="type" value="category">
                      <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                      <button type="submit" class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" title="Delete Category">
                        <span class="material-symbols-outlined text-lg">delete</span>
                      </button>
                    </form>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>

              <!-- Desktop Table -->
              <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left">
                  <thead class="bg-surface-container-low text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                    <tr>
                      <th class="py-3.5 pl-6 pr-3 w-16">#</th>
                      <th class="py-3.5 px-4">Category Name</th>
                      <th class="py-3.5 px-4">Dishes</th>
                      <th class="py-3.5 pr-6 pl-4 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-surface-container text-sm">
                    <?php foreach ($categories as $index => $cat): ?>
                    <tr class="hover:bg-surface-container-low/50 transition-colors <?= $edit_id === (int)$cat['id'] ? 'bg-secondary-fixed/20' : '' ?>">
                      <td class="py-4 pl-6 pr-3 font-mono text-xs text-on-surface-variant font-bold">
                        <?= sprintf('%02d', $index + 1) ?>
                      </td>
                      <td class="py-4 px-4 font-bold text-on-surface">
                        <div class="flex items-center gap-2">
                          <span><?= $h($cat['name']) ?></span>
                          <?php if ($edit_id === (int)$cat['id']): ?>
                            <span class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container text-[10px] font-bold">Editing</span>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td class="py-4 px-4">
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface">
                          <span class="material-symbols-outlined text-xs text-primary-container">restaurant</span>
                          <?= (int)$cat['item_count'] ?> <?= (int)$cat['item_count'] === 1 ? 'item' : 'items' ?>
                        </span>
                      </td>
                      <td class="py-4 pr-6 pl-4 text-right">
                        <div class="flex items-center justify-end gap-1">
                          <a href="categories.php?edit=<?= (int)$cat['id'] ?>"
                             class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant hover:text-primary-container transition-colors"
                             title="Edit Category">
                            <span class="material-symbols-outlined text-lg">edit</span>
                          </a>
                          <form method="POST" action="delete.php" class="inline"
                                onsubmit="return confirm('Delete category &ldquo;<?= addslashes($cat['name']) ?>&rdquo;? Note: Items under this category may be affected.');">
                            <?= csrf_field('admin_delete') ?>
                            <input type="hidden" name="type" value="category">
                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                            <button type="submit"
                                    class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error transition-colors"
                                    title="Delete Category">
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

        <!-- RIGHT COLUMN: Add / Edit Form Card (4-5 cols) -->
        <div class="lg:col-span-5 xl:col-span-4" id="category-form-card">
          <div class="bg-white rounded-2xl p-6 sm:p-7 shadow-sm border border-outline-variant/40 sticky top-24">

            <div class="flex items-center justify-between mb-5 pb-4 border-b border-surface-container">
              <div>
                <span class="text-xs font-bold text-primary-container uppercase tracking-wider">
                  <?= $edit_id > 0 ? 'Update Mode' : 'New Entry' ?>
                </span>
                <h2 class="text-lg font-extrabold text-on-surface mt-0.5">
                  <?= $edit_id > 0 ? 'Edit Category' : 'Add Category' ?>
                </h2>
              </div>
              <?php if ($edit_id > 0): ?>
                <a href="categories.php"
                   class="text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors flex items-center gap-1">
                  <span class="material-symbols-outlined text-sm">close</span>
                  Cancel
                </a>
              <?php endif; ?>
            </div>

            <form method="POST" action="categories.php" aria-label="Category form" class="space-y-5">
              <?= csrf_field('admin_categories') ?>
              <?php if ($edit_id > 0): ?>
                <input type="hidden" name="category_id" value="<?= (int) $edit_id ?>">
              <?php endif; ?>

              <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="name">
                  Category Name <span class="text-primary-container">*</span>
                </label>
                <div class="relative">
                  <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg pointer-events-none">category</span>
                  <input id="name"
                         class="w-full pl-10 pr-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                         type="text"
                         name="name"
                         value="<?= $h($edit_name) ?>"
                         placeholder="e.g. Burgers, Beverages, Desserts"
                         maxlength="100"
                         required
                         autofocus>
                </div>
                <p class="text-[11px] text-on-surface-variant mt-1.5">Max 100 characters. Must be unique.</p>
              </div>

              <div class="pt-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-primary-container text-on-primary-container font-bold text-sm hover:bg-primary transition-all shadow-md hover:-translate-y-0.5 active:translate-y-0">
                  <span class="material-symbols-outlined text-lg">
                    <?= $edit_id > 0 ? 'check' : 'add' ?>
                  </span>
                  <?= $edit_id > 0 ? 'Update Category' : 'Save Category' ?>
                </button>
              </div>
            </form>

            <div class="mt-6 pt-5 border-t border-surface-container">
              <a href="items.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors">
                <span class="material-symbols-outlined text-base">arrow_forward</span>
                Manage food items in these categories
              </a>
            </div>

          </div>
        </div>

      </div>

    </div>
  </main>
</div>

</body>
</html>
