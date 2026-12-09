<?php
/**
 * Admin sidebar — responsive slide-over drawer on mobile (< lg), fixed w-64 on desktop (lg+).
 * Expects $activePage to be set before including this file.
 */
$activePage = $activePage ?? '';

if (!function_exists('sidebarLink')) {
    function sidebarLink(string $page, string $label, string $icon, string $href, string $active): string {
        $isActive   = $page === $active;
        $baseClass  = 'flex items-center px-4 py-2.5 min-h-[44px] rounded-full font-medium text-sm gap-3 transition-all';
        $stateClass = $isActive
            ? 'bg-[#e50914] text-white shadow-sm'
            : 'text-[#5e3f3b] hover:bg-[#ebe7e7] hover:text-[#1c1b1b]';
        return <<<HTML
        <a class="$baseClass $stateClass" href="$href">
            <span class="material-symbols-outlined text-[20px]">$icon</span>
            $label
        </a>
        HTML;
    }
}
?>

<!-- Mobile Drawer Backdrop -->
<div id="adminSidebarBackdrop"
     class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden transition-opacity"
     aria-hidden="true"></div>

<!-- ===== ADMIN SIDEBAR ===== -->
<aside id="adminSidebar"
       class="fixed left-0 top-0 h-full w-64 bg-white z-50 flex flex-col pt-6 pb-6 shadow-[0_1px_8px_rgba(0,0,0,0.08)] transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out">

  <!-- Logo + Mobile Close -->
  <div class="px-6 mb-6 flex items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0">
     <img src="/favicon.png"
     alt="Pashupati Food Court Admin Logo"
     class="h-8 w-8 object-contain rounded-lg">
      <div class="min-w-0">
        <span class="font-extrabold text-[#1c1b1b] text-base tracking-tight block truncate">PFC Admin</span>
        <p class="text-[10px] text-[#5e3f3b] font-medium -mt-0.5">Management Panel</p>
      </div>
    </div>
    <button type="button" id="adminSidebarClose"
            class="lg:hidden w-9 h-9 rounded-full flex items-center justify-center text-[#5e3f3b] hover:bg-[#f0edec]"
            aria-label="Close sidebar">
      <span class="material-symbols-outlined text-xl">close</span>
    </button>
  </div>

  <!-- Nav Items -->
  <nav class="flex-1 px-4 space-y-1 overflow-y-auto" aria-label="Admin navigation">
    <?= sidebarLink('dashboard',  'Dashboard',  'dashboard',    'dashboard.php',  $activePage) ?>
    <?= sidebarLink('items',      'Food Items', 'fastfood',     'items.php',      $activePage) ?>
    <?= sidebarLink('categories', 'Categories', 'category',     'categories.php', $activePage) ?>
    <?= sidebarLink('inventory',  'Inventory',  'inventory_2',  'inventory.php',  $activePage) ?>
    <?= sidebarLink('orders',     'Orders',     'receipt_long', 'orders.php',     $activePage) ?>
    <?= sidebarLink('settings',   'Settings',   'settings',     'settings.php',   $activePage) ?>
  </nav>

  <!-- Logged-in user info + Logout -->
  <div class="px-4 pt-4 border-t border-[#f0edec] mt-2">
    <div class="flex items-center gap-3 px-2 mb-3">
      <div class="w-8 h-8 rounded-full bg-[#E50914] flex items-center justify-center flex-shrink-0">
        <span class="material-symbols-outlined text-white text-[16px]" style="font-variation-settings:'FILL' 1">person</span>
      </div>
      <div class="min-w-0">
        <p class="text-sm font-semibold text-[#1c1b1b] truncate">
          <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p class="text-xs text-[#5e3f3b]">Administrator</p>
      </div>
    </div>
    <a href="logout.php"
       class="flex items-center gap-3 px-4 py-2.5 min-h-[44px] rounded-full text-[#5e3f3b] hover:bg-[#ffdad6] hover:text-[#93000a] transition-all font-medium text-sm">
      <span class="material-symbols-outlined text-[20px]">logout</span>
      Logout
    </a>
  </div>
</aside>
