<?php
/**
 * index.php — PFC Homepage (Marketing Landing)
 * Stitch: PFC Home design
 * Stack: Plain PHP 8 + MySQLi | No frameworks
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';

$h = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');

/* ── Fetch categories for carousel ── */
$categories = [];
$cat_stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
if ($cat_stmt) {
  $cat_stmt->execute();
  $cat_result = $cat_stmt->get_result();
  while ($row = $cat_result->fetch_assoc())
    $categories[] = $row;
  $cat_stmt->close();
}

/* ── Fetch top 4 items (Popular Dishes — available first, unavailable still visible) ── */
$popular = [];
$pop_stmt = $conn->prepare(
  "SELECT m.id, m.title, m.description, m.price, m.image_path, m.is_available, c.name AS category_name
     FROM menu_items m JOIN categories c ON c.id = m.category_id
     ORDER BY m.is_available DESC, m.id DESC LIMIT 4"
);
if ($pop_stmt) {
  $pop_stmt->execute();
  $pop_result = $pop_stmt->get_result();
  while ($row = $pop_result->fetch_assoc())
    $popular[] = $row;
  $pop_stmt->close();
}

/* ── Fetch live reviews from about.php submissions + merge Google Maps reviews ── */
$combinedReviews = [];

$urRes = $conn->query("SELECT author_name, stars, quote, photo_path FROM customer_reviews ORDER BY id DESC LIMIT 12");
if ($urRes) {
  while ($ur = $urRes->fetch_assoc()) {
    $photoFile = !empty($ur['photo_path']) ? basename((string) $ur['photo_path']) : '';
    $hasPhoto = $photoFile !== '' && is_file(__DIR__ . '/uploads/reviews/' . $photoFile);

    $combinedReviews[] = [
      'author' => (string) ($ur['author_name'] ?: 'Guest'),
      'stars' => max(1, min(5, (int) ($ur['stars'] ?? 5))),
      'quote' => trim((string) ($ur['quote'] ?? '')),
      'photo_url' => $hasPhoto ? 'uploads/reviews/' . $photoFile : '',
      'source' => 'Customer Review',
      'url' => 'about.php#reviews-section',
    ];
  }
}

$aboutGoogleReviews = [
  [
    'author' => 'suraj Kumar',
    'stars' => 5,
    'quote' => "The food is very tasty 😋 and the atmosphere is also good,\nExcellent 👌 taste",
    'photo_url' => '',
    'source' => 'Google Maps',
    'url' => 'https://share.google/YQzJlR6cMW5Nnyes9',
  ],
  [
    'author' => 'AJAY KUMAR',
    'stars' => 5,
    'quote' => "Best quality of food and good service",
    'photo_url' => '',
    'source' => 'Google Maps',
    'url' => 'https://maps.app.goo.gl/pLyMReQafFwyQGix7',
  ],
  [
    'author' => 'MD SHAMIM ANSARI',
    'stars' => 5,
    'quote' => "Food is best and atmosphere is also great...and there is also a cinema hall..great place to hangout",
    'photo_url' => '',
    'source' => 'Google Maps',
    'url' => 'https://maps.app.goo.gl/qffpwjBFPft7g66K8',
  ],
  [
    'author' => 'Nidhish Raj',
    'stars' => 5,
    'quote' => "Best restaurant in town lovely atmosphere,friendly staff, tasty food, minimal price according to the quality of food,must visit ♥️",
    'photo_url' => '',
    'source' => 'Google Maps',
    'url' => 'https://maps.app.goo.gl/7Ew9KGHkwvDRMQhYA',
  ],
  [
    'author' => 'Rahul Raj',
    'stars' => 5,
    'quote' => "Food is best and atmosphere is so homely",
    'photo_url' => '',
    'source' => 'Google Maps',
    'url' => 'https://maps.app.goo.gl/KwZKb4MT2XUB8Kin7',
  ],
];

foreach ($aboutGoogleReviews as $gr) {
  $combinedReviews[] = $gr;
}

function getCategoryIcon(string $name): string
{
  $n = strtolower(trim($name));
  return match (true) {
    str_contains($n, 'beverage'), str_contains($n, 'shake'), str_contains($n, 'drink') => 'local_cafe',
    str_contains($n, 'biryani'), str_contains($n, 'rice') => 'rice_bowl',
    str_contains($n, 'chicken'), str_contains($n, 'mutton'), str_contains($n, 'kebab'), str_contains($n, 'tandoori') => 'kebab_dining',
    str_contains($n, 'china'), str_contains($n, 'chinese'), str_contains($n, 'starter'), str_contains($n, 'roll'), str_contains($n, 'momo') => 'ramen_dining',
    str_contains($n, 'pizza'), str_contains($n, 'fast food') => 'local_pizza',
    str_contains($n, 'ice cream'), str_contains($n, 'dessert') => 'icecream',
    str_contains($n, 'soup'), str_contains($n, 'dal') => 'soup_kitchen',
    str_contains($n, 'salad'), str_contains($n, 'seasonal'), str_contains($n, 'veg'), str_contains($n, 'mushroom'), str_contains($n, 'paneer') => 'eco',
    str_contains($n, 'egg') => 'egg',
    str_contains($n, 'continental') => 'dinner_dining',
    str_contains($n, 'south indian') => 'breakfast_dining',
    str_contains($n, 'snack'), str_contains($n, 'raita') => 'tapas',
    default => 'restaurant_menu',
  };
}

$pageTitle = 'PFC — Fresh Food Delivered Fast';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once __DIR__ . '/includes/head.php'; ?>
  <style>
    .no-scrollbar::-webkit-scrollbar {
      display: none;
    }

    .no-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
  </style>
</head>

<body class="bg-surface font-sans text-on-surface">

  <?php require_once __DIR__ . '/includes/nav.php'; ?>

  <!-- ======================================================
     HERO SECTION
     ====================================================== -->
  <section class="relative min-h-[85vh] flex items-center justify-center overflow-hidden bg-canvas pt-16">

    <!-- Background blobs -->
    <div class="absolute top-0 right-0 w-96 h-96 rounded-full bg-primary-container/10 blur-3xl pointer-events-none">
    </div>
    <div class="absolute bottom-0 left-0 w-72 h-72 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none">
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28 text-center">

      <!-- Eyebrow pill -->
      <div
        class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-secondary-container/30 border border-secondary-container mb-6">
        <span class="w-2 h-2 rounded-full bg-secondary-fixed-dim animate-pulse"></span>
        <span class="text-xs font-bold text-on-secondary-container uppercase tracking-widest">Now Delivering Fresh
          Meals</span>
      </div>

      <!-- Headline -->
      <h1
        class="text-4xl sm:text-5xl lg:text-[64px] font-extrabold text-on-surface leading-tight lg:leading-[1.1] tracking-tight mb-6">
        Freshly Crafted Food,<br>
        <span class="text-primary-container">Delivered Fast</span>
      </h1>

      <!-- CTA Buttons -->
      <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
        <a href="menu.php"
          class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-primary-container text-on-primary-container font-bold text-base hover:bg-primary transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">
          <span class="material-symbols-outlined text-xl"
            style="font-variation-settings:'FILL' 1">restaurant_menu</span>
          Browse Our Menu
        </a>
        <a href="about.php"
          class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-white text-on-surface font-bold text-base border border-outline-variant hover:bg-surface-container-low transition-all">
          About Us
          <span class="material-symbols-outlined text-xl">arrow_forward</span>
        </a>
      </div>

      <!-- Stats bar -->
      <div class="mt-16 flex flex-wrap items-center justify-center gap-4 max-w-2xl mx-auto">
        <?php foreach ([
          ['200+', 'Menu Items'],
          ['1200+', 'Happy Customers'],
          ['3.8/5', 'Customer Rating'],
        ] as [$num, $lbl]): ?>
          <div class="bg-white rounded-2xl px-6 py-5 shadow-sm text-center min-w-[150px]">
            <div class="text-2xl font-extrabold text-primary-container"><?= $num ?></div>
            <div class="text-xs text-on-surface-variant font-medium mt-1"><?= $lbl ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ======================================================
     CATEGORIES CAROUSEL
     ====================================================== -->
  <?php if (!empty($categories)): ?>
    <section class="py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between mb-8">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-primary-container">What We Serve</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Browse by Category</h2>
          </div>
          <a href="menu.php"
            class="hidden sm:flex items-center gap-1 text-sm font-semibold text-primary-container hover:text-primary transition-colors">
            View all <span class="material-symbols-outlined text-base">chevron_right</span>
          </a>
        </div>
        <div class="flex flex-wrap gap-3">
          <?php foreach ($categories as $cat): ?>
            <a href="menu.php?category=<?= (int) $cat['id'] ?>"
              class="flex items-center gap-2.5 px-5 py-3 rounded-full bg-surface-container hover:bg-secondary-container/30 hover:text-on-secondary-container border border-outline-variant transition-all group font-medium text-sm">
              <span class="material-symbols-outlined text-lg text-primary-container">
                <?= $h(getCategoryIcon((string) $cat['name'])) ?>
              </span>
              <?= $h($cat['name']) ?>
              <span
                class="material-symbols-outlined text-sm text-on-surface-variant group-hover:text-on-secondary-container transition-colors">arrow_forward</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>


  <!-- ======================================================
     POPULAR DISHES (real DB data)
     ====================================================== -->
  <?php if (!empty($popular)): ?>
    <section class="py-16 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between mb-8">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-primary-container">From Our Kitchen</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">Popular Dishes</h2>
          </div>
          <a href="menu.php"
            class="hidden sm:flex items-center gap-1 text-sm font-semibold text-primary-container hover:text-primary transition-colors">
            Full Menu <span class="material-symbols-outlined text-base">chevron_right</span>
          </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <?php foreach ($popular as $item):
            $img_file = !empty($item['image_path']) ? basename((string) $item['image_path']) : '';
            $has_img = $img_file !== '' && is_file(__DIR__ . '/uploads/' . $img_file);
            $is_avail = ((int) ($item['is_available'] ?? 1) === 1);
            ?>
            <article
              class="bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm transition-all group <?= $is_avail ? 'hover:shadow-card hover:-translate-y-1' : 'opacity-75' ?>">
              <!-- Image -->
              <div class="relative h-44 bg-surface-container overflow-hidden">
                <?php if ($has_img): ?>
                  <img src="<?= $h('uploads/' . $img_file) ?>" alt="<?= $h($item['title']) ?>" loading="lazy"
                    class="w-full h-full object-cover transition-transform duration-300 <?= $is_avail ? 'group-hover:scale-105' : 'grayscale' ?>">
                <?php else: ?>
                  <div class="w-full h-full flex items-center justify-center <?= $is_avail ? '' : 'opacity-60' ?>">
                    <span class="text-6xl">🍽</span>
                  </div>
                <?php endif; ?>
                <!-- Category badge -->
                <span
                  class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-white/90 text-xs font-bold text-on-surface backdrop-blur-sm">
                  <?= $h($item['category_name']) ?>
                </span>
                <?php if (!$is_avail): ?>
                  <span
                    class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container text-[11px] font-bold">
                    Currently Unavailable
                  </span>
                <?php endif; ?>
              </div>

              <!-- Body -->
              <div class="p-4">
                <h3 class="font-bold text-on-surface text-sm leading-tight mb-1 line-clamp-1"><?= $h($item['title']) ?></h3>
                <?php if (!empty($item['description'])): ?>
                  <p class="text-xs text-on-surface-variant mb-3 line-clamp-2"><?= $h($item['description']) ?></p>
                <?php endif; ?>
                <div class="flex items-center justify-between mt-auto">
                  <span
                    class="text-base font-extrabold <?= $is_avail ? 'text-primary-container' : 'text-on-surface-variant' ?>">
                    &#x20B9;<?= $h(number_format((float) $item['price'], 2)) ?>
                  </span>
                  <a href="menu.php"
                    class="text-xs font-bold text-on-surface-variant hover:text-primary-container transition-colors flex items-center gap-0.5">
                    <?= $is_avail ? 'View' : 'Details' ?> <span
                      class="material-symbols-outlined text-sm">arrow_forward</span>
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ======================================================
     TESTIMONIALS (Live About Us Reviews + Google Maps, Horizontal Swipe)
     ====================================================== -->
  <section class="py-16 bg-canvas">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div class="text-center sm:text-left">
          <span class="text-xs font-bold uppercase tracking-widest text-primary-container">Reviews</span>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">What Our Customers Say</h2>
          <p class="text-xs text-on-surface-variant mt-1">Swipe horizontally to browse reviews &middot; <a
              href="about.php#reviews-section" class="font-bold text-primary-container hover:underline">Add your
              review</a></p>
        </div>
        <div class="flex items-center justify-center gap-2">
          <button type="button" onclick="scrollReviews(-1)"
            class="w-9 h-9 rounded-full bg-white border border-outline-variant flex items-center justify-center text-on-surface hover:bg-surface-container-low"
            aria-label="Scroll reviews left">
            <span class="material-symbols-outlined text-lg">chevron_left</span>
          </button>
          <button type="button" onclick="scrollReviews(1)"
            class="w-9 h-9 rounded-full bg-white border border-outline-variant flex items-center justify-center text-on-surface hover:bg-surface-container-low"
            aria-label="Scroll reviews right">
            <span class="material-symbols-outlined text-lg">chevron_right</span>
          </button>
        </div>
      </div>

      <div id="homeReviewsTrack"
        class="flex overflow-x-auto snap-x snap-mandatory gap-5 pb-3 scroll-smooth no-scrollbar touch-pan-x">
        <?php foreach ($combinedReviews as $rev):
          $starCount = max(1, min(5, (int) ($rev['stars'] ?? 5)));
          $isExternal = str_starts_with((string) ($rev['url'] ?? ''), 'http');
          ?>
          <article
            class="snap-start flex-shrink-0 w-[85%] sm:w-[46%] lg:w-[31%] bg-white rounded-2xl shadow-sm border border-outline-variant overflow-hidden flex flex-col justify-between">
            <div>
              <?php if (!empty($rev['photo_url'])): ?>
                <div class="aspect-[16/10] w-full bg-surface-container-low overflow-hidden">
                  <img src="<?= $h($rev['photo_url']) ?>" alt="Customer photo" loading="lazy"
                    class="w-full h-full object-cover">
                </div>
              <?php endif; ?>

              <div class="p-6 space-y-3">
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-0.5 text-amber-500 text-sm font-bold"
                    aria-label="<?= $starCount ?> out of 5 stars">
                    <?= str_repeat('★', $starCount) . str_repeat('☆', 5 - $starCount) ?>
                  </div>
                  <span
                    class="text-[11px] font-semibold text-on-surface-variant"><?= $h($rev['source'] ?? 'Review') ?></span>
                </div>

                <?php if (!empty($rev['quote'])): ?>
                  <p class="text-sm text-on-surface-variant leading-relaxed">&ldquo;<?= $h($rev['quote']) ?>&rdquo;</p>
                <?php else: ?>
                  <p class="text-sm italic text-on-surface-variant/80">Rated <?= $starCount ?> out of 5 stars.</p>
                <?php endif; ?>
              </div>
            </div>

            <div class="px-6 pb-5 pt-2 flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 rounded-full bg-secondary-container flex items-center justify-center flex-shrink-0">
                  <span
                    class="text-xs font-bold text-on-secondary-container"><?= $h(mb_strtoupper(mb_substr((string) $rev['author'], 0, 1))) ?></span>
                </div>
                <span class="text-sm font-semibold text-on-surface truncate"><?= $h($rev['author']) ?></span>
              </div>
              <a href="<?= $h($rev['url']) ?>" <?= $isExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                class="text-xs font-bold text-primary-container hover:underline flex-shrink-0">
                <?= $isExternal ? 'Maps →' : 'About →' ?>
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ======================================================
     GOLDEN CTA BANNER
     ====================================================== -->
  <section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="relative overflow-hidden rounded-3xl bg-secondary-container p-10 sm:p-14 text-center">
        <div
          class="absolute -top-10 -left-10 w-40 h-40 rounded-full bg-secondary-fixed-dim/30 blur-2xl pointer-events-none">
        </div>
        <div
          class="absolute -bottom-10 -right-10 w-40 h-40 rounded-full bg-secondary-fixed-dim/30 blur-2xl pointer-events-none">
        </div>
        <span class="text-xs font-bold uppercase tracking-widest text-on-secondary-container/70">Ready to Order?</span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-on-secondary-container mt-2 mb-4">
          Great Food, Every Single Time
        </h2>
        <p class="text-on-secondary-container/80 text-base mb-8 max-w-lg mx-auto">
          Browse our full menu and discover your new favourite dish today.
        </p>
        <a href="menu.php"
          class="inline-flex items-center gap-2 px-8 py-4 rounded-full bg-on-secondary-container text-secondary-container font-bold text-base hover:opacity-90 transition-all shadow-lg">
          <span class="material-symbols-outlined text-xl"
            style="font-variation-settings:'FILL' 1">restaurant_menu</span>
          Explore the Full Menu
        </a>
      </div>
    </div>
  </section>

  <script>
    function scrollReviews(dir) {
      const track = document.getElementById('homeReviewsTrack');
      if (!track) return;
      const card = track.querySelector('article');
      const step = card ? (card.offsetWidth + 20) : 340;
      track.scrollBy({ left: dir * step, behavior: 'smooth' });
    }
  </script>

  <?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>

</html>