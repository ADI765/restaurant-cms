<?php
/**
 * admin/dashboard.php — Admin dashboard
 * Stitch: PFC Admin Dashboard design
 * Stack: Plain PHP 8 + MySQLi  |  No frameworks
 * ALL PHP logic preserved verbatim from original.
 */
require_once __DIR__ . '/../includes/auth_check.php'; // guards session
require_once __DIR__ . '/../config/db.php';          // $conn
require_once __DIR__ . '/../includes/csrf.php';        // CSRF protection

/* ── Helper ── */
function fetch_count(mysqli $conn, string $sql): int
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) return 0;
    $stmt->execute(); $stmt->bind_result($count); $stmt->fetch(); $stmt->close();
    return (int)$count;
}

/* ── KPI Stats ── */
$total_categories  = fetch_count($conn, "SELECT COUNT(*) FROM categories");
$total_items       = fetch_count($conn, "SELECT COUNT(*) FROM menu_items");
$available_items   = fetch_count($conn, "SELECT COUNT(*) FROM menu_items WHERE is_available = 1");
$unavailable_items = $total_items - $available_items;

$admin_username = htmlspecialchars((string)($_SESSION['admin_username'] ?? 'Admin'), ENT_QUOTES, 'UTF-8');
$availability_pct = $total_items > 0 ? round(($available_items / $total_items) * 100) : 0;

/* ── Items by category (real data for chart) ── */
$cat_chart_data = [];
$chart_stmt = $conn->prepare(
    "SELECT c.name, COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category_id = c.id
     GROUP BY c.id, c.name ORDER BY item_count DESC LIMIT 8"
);
if ($chart_stmt) {
    $chart_stmt->execute();
    $chart_result = $chart_stmt->get_result();
    while ($row = $chart_result->fetch_assoc()) $cat_chart_data[] = $row;
    $chart_stmt->close();
}
$chart_max = !empty($cat_chart_data) ? max(array_column($cat_chart_data, 'item_count')) : 1;

/* ── Recent items (last 5 added) ── */
$recent_items = [];
$rec_stmt = $conn->prepare(
    "SELECT m.id, m.title, m.price, m.is_available, c.name AS category_name
     FROM menu_items m LEFT JOIN categories c ON c.id = m.category_id
     ORDER BY m.id DESC LIMIT 5"
);
if ($rec_stmt) {
    $rec_stmt->execute();
    $rec_result = $rec_stmt->get_result();
    while ($row = $rec_result->fetch_assoc()) $recent_items[] = $row;
    $rec_stmt->close();
}

$activePage = 'dashboard';
$pageTitle  = 'Dashboard';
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

      <!-- Page header -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-4 sm:mb-7 mt-3 sm:mt-6">
        <div class="min-w-0">
          <span class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-primary-container">Overview</span>
          <h1 class="text-lg sm:text-2xl font-extrabold text-on-surface mt-0.5">Dashboard</h1>
          <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Welcome back, <?= $admin_username ?>.</p>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
          <a href="items.php"
             class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-2.5 rounded-full bg-primary-container text-on-primary-container text-xs sm:text-sm font-bold hover:bg-primary transition-all shadow-sm">
            <span class="material-symbols-outlined text-base sm:text-lg">add</span>
            Add Food Item
          </a>
        </div>
      </div>

      <!-- ══ KPI Cards ══ -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 lg:gap-6 mb-5 sm:mb-8">

        <?php foreach ([
          ['Total Categories',   $total_categories,  'category',          'surface-container-high',  'on-surface-variant'],
          ['Total Menu Items',   $total_items,        'restaurant_menu',   'primary-fixed/20',        'primary-container'],
          ['Available Dishes',   $available_items,    'check_circle',      'secondary-fixed/30',      'on-secondary-fixed-variant'],
          ['Unavailable',        $unavailable_items,  'cancel',            'error-container',         'error'],
        ] as [$label, $value, $icon, $iconBg, $iconColor]): ?>
        <div class="relative overflow-hidden bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-sm border border-outline-variant/40 group min-w-0">
          <div class="flex items-center justify-between mb-2 sm:mb-3">
            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-<?= $iconBg ?> flex items-center justify-center">
              <span class="material-symbols-outlined text-<?= $iconColor ?> text-base sm:text-xl" style="font-variation-settings:'FILL' 1"><?= $icon ?></span>
            </div>
            <div class="text-lg sm:text-2xl font-extrabold text-on-surface"><?= $value ?></div>
          </div>
          <div class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-on-surface-variant truncate"><?= $label ?></div>
        </div>
        <?php endforeach; ?>

      </div>

      <!-- ══ Items by Category Bar Chart (full width) ══ -->
      <div class="bg-white rounded-xl sm:rounded-2xl p-4 sm:p-6 shadow-sm border border-outline-variant/40">
        <div class="flex items-center justify-between mb-4 sm:mb-6">
          <div>
            <h2 class="text-sm sm:text-base font-extrabold text-on-surface">Items by Category</h2>
            <p class="text-xs text-on-surface-variant mt-0.5">Distribution of menu items across categories</p>
          </div>
          <span class="px-2.5 sm:px-3 py-1 rounded-full bg-surface-container text-xs font-bold text-on-surface-variant">
            <?= $total_items ?> total
          </span>
        </div>

        <?php if (empty($cat_chart_data)): ?>
          <div class="flex flex-col items-center justify-center py-10 text-center">
            <span class="material-symbols-outlined text-4xl text-on-surface-variant mb-3">bar_chart</span>
            <p class="text-sm text-on-surface-variant">No category data yet.</p>
            <a href="categories.php" class="mt-3 text-xs font-semibold text-primary-container hover:underline">Add categories →</a>
          </div>
        <?php else: ?>
          <div class="space-y-2.5 sm:space-y-3">
            <?php foreach ($cat_chart_data as $i => $bar):
              $pct = $chart_max > 0 ? round(($bar['item_count'] / $chart_max) * 100) : 0;
              $colors = ['bg-primary-container','bg-secondary-container','bg-primary-fixed','bg-secondary-fixed','bg-tertiary-fixed','bg-surface-container-high','bg-primary-fixed-dim','bg-secondary-fixed-dim'];
              $clr = $colors[$i % count($colors)];
            ?>
            <div class="flex items-center gap-2 sm:gap-3">
              <div class="w-24 sm:w-32 flex-shrink-0 text-xs font-semibold text-on-surface truncate"><?= htmlspecialchars($bar['name'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="flex-1 bg-surface-container-low rounded-full h-6 sm:h-7 overflow-hidden">
                <div class="<?= $clr ?> h-6 sm:h-7 rounded-full flex items-center pl-2.5 transition-all"
                     style="width: <?= max(8, $pct) ?>%">
                  <span class="text-[11px] sm:text-xs font-bold text-on-surface/80 whitespace-nowrap"><?= (int)$bar['item_count'] ?></span>
                </div>
              </div>
              <div class="w-7 text-right text-xs font-bold text-on-surface-variant"><?= (int)$bar['item_count'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- ══ Recent Menu Items table ══ -->
      <div class="mt-6 bg-white rounded-2xl shadow-sm border border-outline-variant/40 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-surface-container">
          <h2 class="text-base font-extrabold text-on-surface">Recent Menu Items</h2>
          <a href="items.php" class="text-xs font-bold text-primary-container hover:text-primary transition-colors flex items-center gap-0.5">
            View all <span class="material-symbols-outlined text-sm">chevron_right</span>
          </a>
        </div>

        <?php if (empty($recent_items)): ?>
          <div class="py-12 text-center">
            <span class="material-symbols-outlined text-4xl text-on-surface-variant mb-2 block">restaurant_menu</span>
            <p class="text-sm text-on-surface-variant">No items yet.</p>
            <a href="items.php" class="mt-3 inline-block text-xs font-semibold text-primary-container hover:underline">Add your first dish →</a>
          </div>
        <?php else: ?>
          <!-- Mobile Card List (zero horizontal scroll) -->
          <div class="md:hidden divide-y divide-surface-container">
            <?php foreach ($recent_items as $item): ?>
            <div class="p-3.5 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="text-sm font-bold text-on-surface truncate"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="flex items-center gap-2 mt-1 flex-wrap">
                  <span class="px-2 py-0.5 rounded-full bg-surface-container text-[11px] font-medium text-on-surface">
                    <?= htmlspecialchars($item['category_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <span class="text-xs font-extrabold text-primary-container">&#x20B9;<?= number_format((float)$item['price'], 2) ?></span>
                  <span class="text-[11px] font-semibold <?= $item['is_available'] ? 'text-secondary' : 'text-error' ?>">
                    <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
                  </span>
                </div>
              </div>
              <div class="flex items-center gap-1 flex-shrink-0">
                <a href="items.php?edit=<?= (int)$item['id'] ?>" class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant" title="Edit">
                  <span class="material-symbols-outlined text-lg">edit</span>
                </a>
                <form method="POST" action="delete.php" class="inline" onsubmit="return confirm('Delete this item?')">
                  <?= csrf_field('admin_delete') ?>
                  <input type="hidden" name="type" value="item">
                  <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                  <button type="submit" class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" title="Delete">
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
                  <th class="py-3 pl-6 pr-4">Item</th>
                  <th class="py-3 px-4">Category</th>
                  <th class="py-3 px-4">Price</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 pr-6 pl-4 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-surface-container text-sm">
                <?php foreach ($recent_items as $item): ?>
                <tr class="hover:bg-surface-container-low/40 transition-colors">
                  <td class="py-3.5 pl-6 pr-4 font-semibold text-on-surface max-w-[200px] truncate">
                    <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                  </td>
                  <td class="py-3.5 px-4">
                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface text-xs font-medium">
                      <?= htmlspecialchars($item['category_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td class="py-3.5 px-4 font-bold text-on-surface">&#x20B9;<?= number_format((float)$item['price'], 2) ?></td>
                  <td class="py-3.5 px-4">
                    <?php if ($item['is_available']): ?>
                      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-fixed/30 text-on-secondary-fixed-variant text-xs font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary-fixed-dim"></span>Available
                      </span>
                    <?php else: ?>
                      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container text-xs font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span>Unavailable
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3.5 pr-6 pl-4 text-right">
                    <div class="flex items-center justify-end gap-1">
                      <a href="items.php?edit=<?= (int)$item['id'] ?>"
                         class="p-1.5 rounded-full hover:bg-surface-container text-on-surface-variant hover:text-primary-container transition-colors" title="Edit">
                        <span class="material-symbols-outlined text-lg">edit</span>
                      </a>
                      <form method="POST" action="delete.php" class="inline" onsubmit="return confirm('Delete this item?')">
                        <?= csrf_field('admin_delete') ?>
                        <input type="hidden" name="type" value="item">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button type="submit"
                                class="p-1.5 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error transition-colors" title="Delete">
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

      <!-- ══ Quick Actions ══ -->
      <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ([
          ['items.php',              'add',           'Add Food Item',     'Upload a new dish to the menu',     'primary-container', 'on-primary-container'],
          ['categories.php',         'category',      'Manage Categories', 'Add or edit menu categories',       'secondary-container','on-secondary-container'],
          ['items.php',              'restaurant_menu','All Menu Items',   'View and manage all dishes',         'surface-container', 'on-surface-variant'],
          ['../index.php',           'open_in_new',   'View Public Site',  'See the menu as customers see it',  'surface-container', 'on-surface-variant'],
        ] as [$href, $icon, $label, $sub, $bg, $fg]): ?>
        <a href="<?= $href ?>" <?= str_starts_with($href, '..') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
           class="flex items-center gap-4 p-5 rounded-2xl bg-white border border-outline-variant/40 shadow-sm hover:shadow-card hover:-translate-y-0.5 transition-all group">
          <div class="w-10 h-10 rounded-full bg-<?= $bg ?> flex items-center justify-center flex-shrink-0">
            <span class="material-symbols-outlined text-<?= $fg ?> text-xl" style="font-variation-settings:'FILL' 1"><?= $icon ?></span>
          </div>
          <div class="min-w-0">
            <div class="text-sm font-bold text-on-surface group-hover:text-primary-container transition-colors truncate"><?= $label ?></div>
            <div class="text-xs text-on-surface-variant truncate"><?= $sub ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

    </div><!-- /.max-w-7xl -->
  </main>
</div><!-- /.pl-64 -->

</body>
</html>
