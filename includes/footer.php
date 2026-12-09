<?php
/**
 * Shared public footer — dynamically populated from site_settings when $conn is available.
 * Zero links to admin/.
 */
require_once __DIR__ . '/settings.php';
$footerSettings = isset($conn) && $conn instanceof mysqli ? get_site_settings($conn) : [
    'restaurant_name' => 'PFC Restaurant',
    'tagline'         => 'Freshly crafted food delivered fast. Quality you can taste, speed you can count on.',
    'contact_address' => '14 Food Court Avenue, University Road, Sector 12',
    'contact_phone'   => '+91 98765 43210',
    'contact_email'   => 'hello@pfcrestaurant.example',
    'hours_weekday'   => '10:30 AM – 10:30 PM',
    'hours_saturday'  => '11:00 AM – 11:00 PM',
    'hours_sunday'    => '12:00 PM – 10:00 PM',
];
$fh = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!-- ===== PUBLIC FOOTER ===== -->
<footer class="bg-[#1C1B1B] text-[#E5E2E1] mt-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-24">

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-10 border-b border-[#313030]">

      <!-- Brand column -->
      <div class="lg:col-span-1">
        <div class="flex items-center gap-2 mb-4">
          <div class="w-9 h-9 bg-[#E50914] rounded-xl flex items-center justify-center">
            <span class="material-symbols-outlined text-white text-lg" style="font-variation-settings:'FILL' 1">local_fire_department</span>
          </div>
          <span class="text-xl font-extrabold tracking-tight text-white"><?= $fh($footerSettings['restaurant_name']) ?></span>
        </div>
        <p class="text-sm text-[#A09898] leading-relaxed mb-5">
          <?= $fh($footerSettings['tagline']) ?>
        </p>
      </div>

      <!-- Quick Links -->
      <div>
        <h3 class="text-xs font-bold uppercase tracking-widest text-[#A09898] mb-4">Quick Links</h3>
        <ul class="space-y-2.5">
          <li><a href="index.php" class="text-sm text-[#E5E2E1] hover:text-[#FFC400] transition-colors">Home</a></li>
          <li><a href="menu.php" class="text-sm text-[#E5E2E1] hover:text-[#FFC400] transition-colors">Our Menu</a></li>
          <li><a href="cart.php" class="text-sm text-[#E5E2E1] hover:text-[#FFC400] transition-colors">Shopping Cart</a></li>
          <li><a href="about.php" class="text-sm text-[#E5E2E1] hover:text-[#FFC400] transition-colors">About Us</a></li>
          <li><a href="contact.php" class="text-sm text-[#E5E2E1] hover:text-[#FFC400] transition-colors">Contact Us</a></li>
        </ul>
      </div>

      <!-- Contact Info -->
      <div>
        <h3 class="text-xs font-bold uppercase tracking-widest text-[#A09898] mb-4">Contact</h3>
        <ul class="space-y-3">
          <li class="flex items-start gap-2.5">
            <span class="material-symbols-outlined text-[#E50914] text-base mt-0.5">location_on</span>
            <span class="text-sm text-[#A09898]"><?= $fh($footerSettings['contact_address']) ?></span>
          </li>
          <li class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[#E50914] text-base">phone</span>
            <span class="text-sm text-[#A09898]"><?= $fh($footerSettings['contact_phone']) ?></span>
          </li>
          <li class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[#E50914] text-base">mail</span>
            <span class="text-sm text-[#A09898]"><?= $fh($footerSettings['contact_email']) ?></span>
          </li>
        </ul>
      </div>

      <!-- Hours -->
      <div>
        <h3 class="text-xs font-bold uppercase tracking-widest text-[#A09898] mb-4">Hours</h3>
        <ul class="space-y-2">
          <li class="flex justify-between text-sm gap-2">
            <span class="text-[#A09898]">Mon – Fri</span>
            <span class="text-[#E5E2E1] font-medium"><?= $fh($footerSettings['hours_weekday']) ?></span>
          </li>
          <li class="flex justify-between text-sm gap-2">
            <span class="text-[#A09898]">Saturday</span>
            <span class="text-[#E5E2E1] font-medium"><?= $fh($footerSettings['hours_saturday']) ?></span>
          </li>
          <li class="flex justify-between text-sm gap-2">
            <span class="text-[#A09898]">Sunday</span>
            <span class="text-[#E5E2E1] font-medium"><?= $fh($footerSettings['hours_sunday']) ?></span>
          </li>
        </ul>
        <div class="mt-4 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#2A2A2A] border border-[#313030]">
          <span class="w-2 h-2 rounded-full bg-[#FFC400] animate-pulse"></span>
          <span class="text-xs font-medium text-[#FFC400]">Open Now</span>
        </div>
      </div>
    </div>

    <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
      <p class="text-xs text-[#6B6B6B]">
        &copy; <?= date('Y') ?> <?= $fh($footerSettings['restaurant_name']) ?>. All rights reserved.
      </p>
      <div class="flex items-center gap-4">
        <a href="login.php" class="text-xs text-[#6B6B6B] hover:text-[#A09898] transition-colors">Customer Sign In</a>
        <a href="register.php" class="text-xs text-[#6B6B6B] hover:text-[#A09898] transition-colors">Create Account</a>
      </div>
    </div>
  </div>
</footer>
<?php require_once __DIR__ . '/category_fab.php'; ?>
