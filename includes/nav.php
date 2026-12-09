<?php
/**
 * Shared public navigation bar — unified across all public pages.
 * Strictly decoupled from admin/ (zero links to admin/login.php).
 * Displays live cart count and customer auth state in the top-right corner.
 */
require_once __DIR__ . '/customer_auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount   = cart_item_count();
$custLogged  = is_customer_logged_in();
$dbConn      = (isset($conn) && $conn instanceof mysqli) ? $conn : null;
$custName    = htmlspecialchars(current_customer_name($dbConn), ENT_QUOTES, 'UTF-8');

if (!function_exists('navActive')) {
    function navActive(string $page, string $current): string {
        return $page === $current ? 'nav-link-active' : 'text-[#1C1C1C] hover:text-primary-container';
    }
}
?>
<!-- ===== UNIFIED PUBLIC NAVBAR ===== -->
<header id="site-header" class="fixed top-0 left-0 right-0 z-50 bg-white shadow-nav">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      <!-- Logo -->
      <a href="index.php" class="flex items-center gap-2 flex-shrink-0">
        <img src="favicon.png"
             alt="Pashupati Food Court Logo"
             class="h-9 w-auto object-contain rounded-lg">
        <span class="text-xl font-extrabold tracking-tight text-[#1C1C1C]">PFC</span>
      </a>

      <!-- Desktop Nav Links -->
      <nav class="hidden md:flex items-center gap-7" aria-label="Main navigation">
        <a href="index.php" class="text-sm font-medium <?= navActive('index.php', $currentPage) ?>">Home</a>
        <a href="menu.php" class="text-sm font-medium <?= navActive('menu.php', $currentPage) ?>">Menu</a>
        <a href="about.php" class="text-sm font-medium <?= navActive('about.php', $currentPage) ?>">About Us</a>
        <a href="contact.php" class="text-sm font-medium <?= navActive('contact.php', $currentPage) ?>">Contact</a>
      </nav>

      <!-- Top-Right: Search + Live Cart + Customer Auth State -->
      <div class="flex items-center gap-2 sm:gap-2.5">

        <!-- Search button (desktop) -->
        <a href="menu.php"
           class="hidden md:flex w-9 h-9 items-center justify-center rounded-pill text-[#6B6B6B] hover:text-primary-container hover:bg-canvas"
           title="Search menu" aria-label="Search menu">
          <span class="material-symbols-outlined text-xl">search</span>
        </a>

        <?php if ($custLogged): ?>
        <!-- Live Cart Button -->
        <a href="cart.php"
           class="relative flex w-9 h-9 items-center justify-center rounded-pill text-[#1C1C1C] hover:text-primary-container hover:bg-canvas"
           title="View Cart" aria-label="View Cart">
          <span class="material-symbols-outlined text-xl">shopping_bag</span>
          <span id="navCartBadge"
                class="<?= $cartCount > 0 ? '' : 'hidden ' ?>absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-primary-container text-white text-[10px] font-extrabold flex items-center justify-center">
            <?= $cartCount ?>
          </span>
        </a>
        <?php endif; ?>

        <!-- Top-Right Customer Auth -->
        <?php if ($custLogged): ?>
          <div class="hidden sm:flex items-center gap-1.5">
            <a href="orders.php"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-pill text-xs font-bold transition-colors <?= $currentPage === 'orders.php' ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' ?>"
               title="View My Orders">
              <span class="material-symbols-outlined text-base text-primary-container icon-filled">person</span>
              <span class="max-w-[120px] truncate"><?= $custName ?></span>
              <span class="text-[10px] opacity-75">&middot; Orders</span>
            </a>
            <a href="logout.php"
               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-pill text-xs font-semibold text-on-surface-variant hover:bg-error-container hover:text-error"
               title="Sign Out" aria-label="Sign Out">
              <span class="material-symbols-outlined text-base">logout</span>
            </a>
          </div>
        <?php else: ?>
          <a href="login.php"
             class="inline-flex items-center gap-1.5 bg-primary-container text-white text-xs sm:text-sm font-semibold px-3.5 sm:px-4 py-2 rounded-pill hover:bg-primary">
            <span class="material-symbols-outlined text-base icon-filled">person</span>
            <span>Sign In</span>
          </a>
        <?php endif; ?>

        <!-- Mobile hamburger -->
        <button id="mobile-menu-btn"
                class="flex md:hidden w-9 h-9 items-center justify-center rounded-pill hover:bg-canvas"
                aria-label="Open menu">
          <span class="material-symbols-outlined text-xl">menu</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Mobile Dropdown -->
  <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-gray-100 shadow-sm">
    <div class="px-4 py-4 space-y-1">
      <a href="index.php" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-medium <?= navActive('index.php', $currentPage) ?>">
        <span class="material-symbols-outlined text-base">home</span> Home
      </a>
      <a href="menu.php" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-medium <?= navActive('menu.php', $currentPage) ?>">
        <span class="material-symbols-outlined text-base">restaurant_menu</span> Menu
      </a>
      <?php if ($custLogged): ?>
      <a href="cart.php" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium <?= navActive('cart.php', $currentPage) ?>">
        <span class="flex items-center gap-2"><span class="material-symbols-outlined text-base">shopping_bag</span> Cart</span>
        <span id="mobileNavCartBadge"
              class="<?= $cartCount > 0 ? '' : 'hidden ' ?>px-2 py-0.5 rounded-full bg-primary-container text-white text-xs font-bold"><?= $cartCount ?></span>
      </a>
      <?php endif; ?>
      <a href="about.php" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-medium <?= navActive('about.php', $currentPage) ?>">
        <span class="material-symbols-outlined text-base">info</span> About Us
      </a>
      <a href="contact.php" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-medium <?= navActive('contact.php', $currentPage) ?>">
        <span class="material-symbols-outlined text-base">mail</span> Contact
      </a>
      <div class="pt-3 border-t border-gray-100 space-y-2">
        <?php if ($custLogged): ?>
          <div class="px-3 py-1.5 text-xs font-bold text-on-surface-variant">
            Signed in as <span class="text-on-surface"><?= $custName ?></span>
          </div>
          <a href="orders.php" class="flex items-center justify-center gap-2 w-full bg-secondary-container text-on-secondary-container text-sm font-bold px-4 py-2.5 rounded-pill">
            <span class="material-symbols-outlined text-base icon-filled">receipt_long</span> My Orders
          </a>
          <a href="logout.php" class="flex items-center justify-center gap-2 w-full bg-surface-container text-on-surface text-sm font-semibold px-4 py-2.5 rounded-pill">
            Sign Out
          </a>
        <?php else: ?>
          <a href="login.php" class="flex items-center justify-center gap-2 w-full bg-primary-container text-white text-sm font-semibold px-4 py-2.5 rounded-pill hover:bg-primary">
            <span class="material-symbols-outlined text-base icon-filled">person</span> Sign In
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

<script>
  document.getElementById('mobile-menu-btn').addEventListener('click', function() {
    const menu = document.getElementById('mobile-menu');
    menu.classList.toggle('hidden');
    const icon = this.querySelector('.material-symbols-outlined');
    icon.textContent = menu.classList.contains('hidden') ? 'menu' : 'close';
  });
</script>