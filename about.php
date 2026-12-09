<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/settings.php';

$h         = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$settings  = get_site_settings($conn);
$pageTitle = 'About Us — ' . $settings['restaurant_name'];

$reviewFlash = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    $stars      = (int) ($_POST['stars'] ?? 0);
    $quote      = trim($_POST['quote'] ?? '');
    $authorName = !empty($_SESSION['customer_name'])
        ? trim((string) $_SESSION['customer_name'])
        : (trim($_POST['author_name'] ?? '') ?: 'Guest');
    $photoPath  = null;

    if ($stars < 1 || $stars > 5) {
        $reviewFlash = ['type' => 'error', 'msg' => 'Please select a star rating (1 to 5).'];
    } else {
        if (!empty($_FILES['review_photo']['name']) && $_FILES['review_photo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo   = finfo_open(FILEINFO_MIME_TYPE);
            $mime    = finfo_file($finfo, $_FILES['review_photo']['tmp_name']);
            finfo_close($finfo);

            if (isset($allowed[$mime]) && $_FILES['review_photo']['size'] <= 5 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/uploads/reviews';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = 'rev_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                if (move_uploaded_file($_FILES['review_photo']['tmp_name'], $uploadDir . '/' . $filename)) {
                    $photoPath = 'uploads/reviews/' . $filename;
                }
            } else {
                $reviewFlash = ['type' => 'error', 'msg' => 'Photo must be JPG, PNG, or WEBP under 5 MB.'];
            }
        }

        if ($reviewFlash === null) {
            $stmt = $conn->prepare(
                'INSERT INTO customer_reviews (author_name, stars, quote, photo_path) VALUES (?, ?, ?, ?)'
            );
            if ($stmt) {
                $stmt->bind_param('siss', $authorName, $stars, $quote, $photoPath);
                $stmt->execute();
                $stmt->close();
                header('Location: about.php?reviewed=1#reviews-section');
                exit;
            }
        }
    }
}

$userReviews = [];
$urRes = $conn->query('SELECT author_name, stars, quote, photo_path, created_at FROM customer_reviews ORDER BY id DESC LIMIT 12');
if ($urRes) {
    while ($row = $urRes->fetch_assoc()) {
        $userReviews[] = $row;
    }
}

$googleRating   = '3.8';
$googleCount    = '132';
$mapsListingUrl = 'https://www.google.com/maps/place/PASHUPATI+FOOD+COURT+AND+RESTAURANT+%26+CINEMA+HALL/@24.917115,84.1505721,17z/data=!4m6!3m5!1s0x398daf007af5a24f:0xae4df60b4264ef8e!8m2!3d24.9171102!4d84.153147!16s%2Fg%2F11vwzrq3yj?entry=ttu&g_ep=EgoyMDI2MTEyMy4wIKXMDSoASAFQAw%3D%3D';

$reviews = [
    [
        'author' => 'suraj Kumar',
        'stars'  => 5,
        'quote'  => 'The food is very tasty 😋 and the atmosphere is also good,
Excellent 👌 taste',
        'url'    => 'https://share.google/YQzJlR6cMW5Nnyes9',
    ],
    [
        'author' => 'AJAY KUMAR',
        'stars'  => 5,
        'quote'  => 'Best quality of food and good service
',
        'url'    => 'https://maps.app.goo.gl/pLyMReQafFwyQGix7',
    ],
    [
        'author' => 'MD SHAMIM ANSARI',
        'stars'  => 5,
        'quote'  => 'Food is best and atmosphere is also great...and there is also a cinema hall..great place to hangout
',
        'url'    => 'https://maps.app.goo.gl/qffpwjBFPft7g66K8',
    ],
    [
        'author' => 'Nidhish Raj',
        'stars'  => 5,
        'quote'  => 'Best restaurant in town lovely atmosphere,friendly staff, tasty food, minimal price according to the quality of food,must visit ♥️
',
        'url'    => 'https://maps.app.goo.gl/7Ew9KGHkwvDRMQhYA',
    ],
    [
        'author' => 'Rahul Raj',
        'stars'  => 5,
        'quote'  => 'Food is best and atmosphere is so homely
',
        'url'    => 'https://maps.app.goo.gl/KwZKb4MT2XUB8Kin7',
    ],
];

$galleryPhotos = [
    'assets/gallery/Photo1.jpeg',
    'assets/gallery/Photo2.jpeg',
    'assets/gallery/Photo3.jpeg',
    'assets/gallery/Photo4.jpeg',
    'assets/gallery/Photo5.jpeg',
    'assets/gallery/Photo6.jpeg',
    'assets/gallery/Photo7.jpeg',
    'assets/gallery/Photo8.jpeg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">
<?php require_once __DIR__ . '/includes/nav.php'; ?>

<main class="pt-28 pb-16 max-w-6xl mx-auto px-4 space-y-12">
  <section class="bg-white rounded-2xl shadow-card border border-outline-variant/40 p-8 md:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
    <div class="space-y-3 max-w-2xl">
      <span class="inline-block text-xs font-bold uppercase tracking-wider text-primary-container">About Us</span>
      <h1 class="text-3xl font-extrabold text-on-surface"><?= $h($settings['restaurant_name']) ?></h1>
      <p class="text-sm text-on-surface-variant leading-relaxed">
        <?= $h($settings['about_text'] ?? 'Freshly prepared meals, fast service, and a welcoming dining experience for every guest.') ?>
      </p>
    </div>

    <div class="bg-surface-container-low rounded-2xl p-6 border border-outline-variant/30 min-w-[240px] text-center">
      <div class="text-3xl font-extrabold text-on-surface"><?= $h($googleRating) ?> ★</div>
      <div class="text-xs text-on-surface-variant mt-1">Google Maps Rating (<?= $h($googleCount) ?> reviews)</div>
      <a href="<?= $h($mapsListingUrl) ?>" target="_blank" rel="noopener noreferrer"
         class="mt-4 inline-flex items-center justify-center px-4 py-2 rounded-full bg-primary-container text-white text-xs font-bold hover:bg-primary transition-all">
        View on Google Maps
      </a>
    </div>
  </section>

  <section class="space-y-6">
    <div>
      <h2 class="text-2xl font-extrabold text-on-surface">Restaurant Gallery</h2>
      <p class="text-sm text-on-surface-variant">A closer look inside Pashupati Food Court, our dishes, and the dining space.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($galleryPhotos as $photo): ?>
        <div class="bg-white rounded-2xl shadow-card border border-outline-variant/40 overflow-hidden group aspect-[4/3]">
          <img src="<?= $h($photo) ?>"
               alt="Pashupati Food Court"
               loading="lazy"
               class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Compact Share Experience Box -->
  <section id="reviews-section" class="bg-white rounded-2xl shadow-card border border-outline-variant/40 p-6 max-w-2xl mx-auto">
    <h2 class="text-lg font-extrabold text-on-surface mb-1">Rate Your Experience</h2>
    <p class="text-xs text-on-surface-variant mb-4">Pick a star rating. Description and photo are optional.</p>

    <?php if (isset($_GET['reviewed'])): ?>
      <div class="mb-4 p-3 rounded-xl bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container text-xs font-semibold">
        Thank you! Your review has been added.
      </div>
    <?php elseif ($reviewFlash !== null): ?>
      <div class="mb-4 p-3 rounded-xl bg-error-container border border-error/30 text-on-error-container text-xs font-semibold">
        <?= $h($reviewFlash['msg']) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="about.php#reviews-section" enctype="multipart/form-data" class="space-y-3">
      <input type="hidden" name="action" value="add_review">

      <div class="flex items-center gap-2">
        <span class="text-xs font-bold text-on-surface">Rating *:</span>
        <div class="flex flex-row-reverse justify-end gap-1 text-2xl">
          <?php for ($s = 5; $s >= 1; $s--): ?>
            <input type="radio" id="star<?= $s ?>" name="stars" value="<?= $s ?>" required class="peer hidden">
            <label for="star<?= $s ?>"
                   class="cursor-pointer text-gray-300 peer-checked:text-amber-500 hover:text-amber-400 peer-hover:text-amber-400 transition-colors">★</label>
          <?php endfor; ?>
        </div>
      </div>

      <?php if (empty($_SESSION['customer_name'])): ?>
        <input type="text" name="author_name" maxlength="100" placeholder="Your name (optional)"
               class="w-full px-3.5 py-2 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container">
      <?php endif; ?>

      <textarea name="quote" rows="2" maxlength="500" placeholder="Write a short review (optional)..."
                class="w-full px-3.5 py-2 rounded-xl border border-outline-variant text-sm focus:outline-none focus:border-primary-container resize-none"></textarea>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface-container-low border border-outline-variant/60 text-xs font-bold text-on-surface cursor-pointer hover:bg-surface-container">
          <span class="material-symbols-outlined text-base text-primary-container">photo_camera</span>
          <span id="photoLabel">Add Photo (Optional)</span>
          <input type="file" name="review_photo" accept="image/*" capture="environment" class="hidden"
                 onchange="document.getElementById('photoLabel').textContent = this.files[0] ? this.files[0].name : 'Add Photo (Optional)';">
        </label>

        <button type="submit"
                class="px-5 py-2 rounded-full bg-primary-container text-white text-xs font-bold hover:bg-primary transition-all shadow-sm">
          Submit Review
        </button>
      </div>
    </form>
  </section>

  <?php if (!empty($userReviews)): ?>
  <section class="space-y-4">
    <h2 class="text-xl font-extrabold text-on-surface">Customer Photos &amp; Reviews</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($userReviews as $ur): ?>
        <?php $urStars = max(1, min(5, (int) $ur['stars'])); ?>
        <article class="bg-white rounded-2xl shadow-card border border-outline-variant/40 overflow-hidden flex flex-col">
          <?php if (!empty($ur['photo_path'])): ?>
            <div class="aspect-[4/3] w-full bg-surface-container-low overflow-hidden">
              <img src="<?= $h($ur['photo_path']) ?>" alt="Customer photo" loading="lazy" class="w-full h-full object-cover">
            </div>
          <?php endif; ?>
          <div class="p-5 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold text-sm text-on-surface"><?= $h($ur['author_name']) ?></span>
              <span class="text-sm font-bold text-amber-500"><?= str_repeat('★', $urStars) . str_repeat('☆', 5 - $urStars) ?></span>
            </div>
            <?php if (!empty($ur['quote'])): ?>
              <p class="text-sm text-on-surface-variant leading-relaxed">“<?= $h($ur['quote']) ?>”</p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="space-y-6">
    <div>
      <h2 class="text-2xl font-extrabold text-on-surface">Google Maps Reviews</h2>
      <p class="text-sm text-on-surface-variant">Real ratings and feedback from customers on Google Maps.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($reviews as $rev): ?>
        <?php $starCount = max(1, min(5, (int) $rev['stars'])); ?>
        <article class="bg-white rounded-2xl shadow-card border border-outline-variant/40 p-6 flex flex-col justify-between gap-4">
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold text-sm text-on-surface"><?= $h($rev['author']) ?></span>
              <span class="text-sm font-bold text-amber-500" aria-label="<?= $starCount ?> out of 5 stars">
                <?= str_repeat('★', $starCount) . str_repeat('☆', 5 - $starCount) ?>
              </span>
            </div>
            <p class="text-sm text-on-surface-variant leading-relaxed">“<?= $h($rev['quote']) ?>”</p>
          </div>
          <a href="<?= $h($rev['url']) ?>" target="_blank" rel="noopener noreferrer"
             class="text-xs font-bold text-primary-container hover:underline">
            Open on Google Maps →
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>