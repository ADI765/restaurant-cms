<?php
/**
 * includes/category_fab.php — Floating bottom-right category quick-jump menu.
 * Rendered only on public customer pages (never in admin/).
 */
if (!isset($conn) || !($conn instanceof mysqli)) {
    return;
}

$fabPage   = basename($_SERVER['PHP_SELF'] ?? '');
$fabAllow  = ['index.php', 'menu.php', 'about.php', 'contact.php', 'cart.php', 'orders.php'];
if (!in_array($fabPage, $fabAllow, true)) {
    return;
}

$fabCategories = [];
$fabStmt       = $conn->prepare('SELECT id, name FROM categories ORDER BY name ASC');
if ($fabStmt) {
    $fabStmt->execute();
    $fabRes = $fabStmt->get_result();
    while ($row = $fabRes->fetch_assoc()) {
        $fabCategories[] = $row;
    }
    $fabStmt->close();
}

$fabActiveCat = ($fabPage === 'menu.php' && isset($_GET['category'])) ? (int) $_GET['category'] : 0;
$fabH         = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<!-- ===== FLOATING CATEGORY QUICK-MENU WIDGET ===== -->
<div id="categoryFabRoot" class="z-40">
  <!-- Popup Panel -->
  <div id="categoryFabPanel"
       class="hidden fixed bottom-20 right-4 sm:bottom-24 sm:right-6 z-40 w-64 sm:w-72 max-h-[60vh] flex flex-col bg-white rounded-2xl shadow-card border border-outline-variant/60 overflow-hidden"
       role="dialog" aria-label="Quick category menu">
    <div class="px-4 py-3 bg-canvas border-b border-outline-variant/40 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-primary-container text-lg icon-filled">restaurant_menu</span>
        <span class="text-sm font-extrabold text-on-surface">Browse Categories</span>
      </div>
      <button type="button" id="categoryFabClose"
              class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container"
              aria-label="Close category menu">
        <span class="material-symbols-outlined text-lg">close</span>
      </button>
    </div>

    <div class="overflow-y-auto p-2 space-y-1">
      <a href="menu.php"
         class="flex items-center justify-between px-3.5 py-2.5 min-h-[44px] rounded-xl text-sm font-bold transition-colors <?= ($fabPage === 'menu.php' && $fabActiveCat === 0) ? 'bg-primary-container text-white' : 'text-on-surface hover:bg-surface-container' ?>">
        <span>All Menu / Full Menu</span>
        <span class="material-symbols-outlined text-base">arrow_forward</span>
      </a>

      <?php foreach ($fabCategories as $fc):
        $fcId       = (int) $fc['id'];
        $isSelected = ($fabActiveCat === $fcId);
      ?>
      <a href="menu.php?category=<?= $fcId ?>"
         class="flex items-center justify-between px-3.5 py-2 min-h-[44px] rounded-xl text-sm font-medium transition-colors <?= $isSelected ? 'bg-secondary-container text-on-secondary-container font-bold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' ?>">
        <span class="truncate pr-2"><?= $fabH($fc['name']) ?></span>
        <span class="material-symbols-outlined text-sm opacity-60">chevron_right</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Floating Trigger Button -->
  <button type="button" id="categoryFabBtn"
          class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 inline-flex items-center gap-2 px-4 py-3 min-h-[44px] rounded-full bg-primary-container text-white text-xs sm:text-sm font-bold shadow-lg hover:bg-primary transition-all"
          aria-expanded="false" aria-controls="categoryFabPanel">
    <span class="material-symbols-outlined text-lg icon-filled">menu_book</span>
    <span>Menu</span>
  </button>
</div>

<script>
(function () {
  const root  = document.getElementById('categoryFabRoot');
  const btn   = document.getElementById('categoryFabBtn');
  const panel = document.getElementById('categoryFabPanel');
  const close = document.getElementById('categoryFabClose');
  if (!root || !btn || !panel) return;

  function setOpen(open) {
    panel.classList.toggle('hidden', !open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(panel.classList.contains('hidden'));
  });

  if (close) {
    close.addEventListener('click', function () {
      setOpen(false);
    });
  }

  document.addEventListener('click', function (e) {
    if (!panel.classList.contains('hidden') && !root.contains(e.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
      setOpen(false);
    }
  });
})();
</script>
