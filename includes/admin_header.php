<?php
/**
 * Admin top header bar — full-width on mobile, offset by lg:left-64 on desktop.
 * Includes mobile hamburger drawer trigger.
 * Pass $pageTitle before including this file.
 */
$pageTitle = $pageTitle ?? 'Admin';
?>

<!-- ===== ADMIN HEADER ===== -->
<header class="fixed top-0 left-0 lg:left-64 right-0 h-14 lg:h-16 bg-[#fcf9f8]/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.05)] z-30 px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-3">

  <!-- Left: Mobile Hamburger + Page title -->
  <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
    <button type="button" id="adminSidebarOpen"
            class="lg:hidden w-9 h-9 rounded-full bg-white flex items-center justify-center text-[#1c1b1b] shadow-sm hover:bg-[#ebe7e7] flex-shrink-0"
            aria-label="Open admin menu" aria-controls="adminSidebar" aria-expanded="false">
      <span class="material-symbols-outlined text-lg">menu</span>
    </button>
    <div class="min-w-0">
      <h1 class="text-sm sm:text-base font-bold text-[#1c1b1b] leading-tight truncate"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="hidden sm:block text-xs text-[#5e3f3b] truncate">PFC Restaurant &rsaquo; <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
  </div>

  <!-- Right: quick search + avatar -->
  <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">

    <a href="items.php"
       class="hidden md:flex items-center gap-2 pl-3 pr-5 py-2 rounded-full bg-white text-[#5e3f3b] text-sm shadow-sm hover:shadow-md transition-shadow w-56">
      <span class="material-symbols-outlined text-[18px]">search</span>
      <span class="text-xs text-[#5e3f3b]">Search items...</span>
    </a>

    <div class="flex items-center gap-2">
      <div class="w-9 h-9 rounded-full bg-[#E50914] flex items-center justify-center flex-shrink-0">
        <span class="material-symbols-outlined text-white text-[16px]" style="font-variation-settings:'FILL' 1">person</span>
      </div>
      <span class="hidden sm:block text-sm font-semibold text-[#1c1b1b]">
        <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
      </span>
    </div>
  </div>
</header>

<script>
(function () {
  const sidebar  = document.getElementById('adminSidebar');
  const backdrop = document.getElementById('adminSidebarBackdrop');
  const openBtn  = document.getElementById('adminSidebarOpen');
  const closeBtn = document.getElementById('adminSidebarClose');
  if (!sidebar || !backdrop || !openBtn) return;

  function openDrawer() {
    sidebar.classList.remove('-translate-x-full');
    backdrop.classList.remove('hidden');
    openBtn.setAttribute('aria-expanded', 'true');
  }

  function closeDrawer() {
    sidebar.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
    openBtn.setAttribute('aria-expanded', 'false');
  }

  openBtn.addEventListener('click', openDrawer);
  backdrop.addEventListener('click', closeDrawer);
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDrawer();
  });
})();
</script>
