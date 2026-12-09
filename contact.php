<?php
/**
 * contact.php — PFC Contact Page
 * No Stitch equivalent — design system applied manually.
 * Stack: Plain PHP 8 | No frameworks
 *
 * ALL PHP logic preserved verbatim from original.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/settings.php';

$h        = fn(string $str): string => htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
$settings = get_site_settings($conn);

$name    = '';
$email   = '';
$subject = '';
$message = '';
$flash   = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf('contact')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid security token. Please refresh and try again.'];
    } else {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $errors = [];
    if ($name === '')                                        $errors[] = 'Please enter your name.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($message === '' || strlen($message) < 5)            $errors[] = 'Please enter a message (at least 5 characters).';

    if (empty($errors)) {
        $flash = ['type' => 'success', 'msg' => 'Thank you, ' . $name . '! Your inquiry has been received. Our team will get back to you at ' . $email . ' soon.'];
        $name = $email = $subject = $message = '';
    } else {
        $flash = ['type' => 'error', 'msg' => implode(' ', $errors)];
    }
    }
}

$pageTitle = 'Contact Us — ' . $settings['restaurant_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="bg-surface font-sans text-on-surface">

<?php require_once __DIR__ . '/includes/nav.php'; ?>

<!-- ======================================================
     HERO
     ====================================================== -->
<section class="pt-28 pb-12 bg-canvas">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-secondary-container/30 border border-secondary-container mb-5">
      <span class="material-symbols-outlined text-on-secondary-container text-sm">mail</span>
      <span class="text-xs font-bold text-on-secondary-container uppercase tracking-widest">Get In Touch</span>
    </div>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-on-surface tracking-tight mb-3">
      Visit &amp; Contact <span class="text-primary-container">PFC</span>
    </h1>
    <p class="text-on-surface-variant text-base sm:text-lg leading-relaxed">
      Questions, bulk party orders, or feedback? We&rsquo;d love to hear from you.
    </p>
  </div>
</section>

<!-- ======================================================
     CONTACT LAYOUT
     ====================================================== -->
<main class="py-12 bg-surface" id="main-content" role="main">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">

      <!-- LEFT: Restaurant Info (2 cols) -->
      <section class="lg:col-span-2 space-y-5" aria-labelledby="info-heading">

        <div class="bg-white rounded-2xl p-7 shadow-sm border border-outline-variant/40">
          <h2 class="text-lg font-extrabold text-on-surface mb-5" id="info-heading">Restaurant Info</h2>

          <div class="space-y-5">
            <?php foreach ([
              ['location_on', 'Address', $settings['contact_address']],
              ['schedule',    'Hours',   'Mon–Fri: ' . $settings['hours_weekday'] . ' · Sat: ' . $settings['hours_saturday']],
              ['phone',       'Phone',   $settings['contact_phone']],
              ['mail',        'Email',   $settings['contact_email']],
            ] as [$icon, $label, $value]): ?>
            <div class="flex items-start gap-3.5">
              <div class="w-9 h-9 rounded-full bg-primary-fixed/30 flex items-center justify-center flex-shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-primary-container text-lg" style="font-variation-settings:'FILL' 1"><?= $icon ?></span>
              </div>
              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-on-surface-variant"><?= $label ?></p>
                <p class="text-sm text-on-surface font-medium mt-0.5"><?= $h($value) ?></p>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Quick action cards -->
        <div class="bg-secondary-container rounded-2xl p-6 shadow-sm text-center">
          <div class="text-3xl mb-3">🍔</div>
          <h3 class="font-bold text-on-secondary-container text-sm mb-2">Hungry Right Now?</h3>
          <p class="text-xs text-on-secondary-container/80 mb-4">Browse our full menu and find your next favourite dish.</p>
          <a href="menu.php"
             class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-on-secondary-container text-secondary-container text-sm font-bold hover:opacity-90 transition-all">
            <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1">restaurant_menu</span>
            See Menu
          </a>
        </div>

      </section>

      <!-- RIGHT: Contact Form (3 cols) -->
      <section class="lg:col-span-3 bg-white rounded-2xl p-7 sm:p-9 shadow-sm border border-outline-variant/40" aria-labelledby="form-heading">
        <h2 class="text-lg font-extrabold text-on-surface mb-6" id="form-heading">Send an Inquiry or Feedback</h2>

        <!-- Flash message -->
        <?php if ($flash !== null): ?>
          <div class="flex items-start gap-3 p-4 rounded-xl mb-6 <?= $flash['type'] === 'success' ? 'bg-secondary-fixed/30 border border-secondary-container text-on-secondary-container' : 'bg-error-container border border-error text-on-error-container' ?>"
               role="alert" aria-live="polite">
            <span class="material-symbols-outlined text-xl flex-shrink-0" style="font-variation-settings:'FILL' 1">
              <?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?>
            </span>
            <p class="text-sm font-medium"><?= $h($flash['msg']) ?></p>
          </div>
        <?php endif; ?>

        <form method="POST" action="contact.php" novalidate aria-label="Contact inquiry form" class="space-y-5">
          <?= csrf_field('contact') ?>

          <!-- Name + Email row -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact-name">
                Your Name <span class="text-primary-container">*</span>
              </label>
              <input id="contact-name"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                     type="text" name="name" value="<?= $h($name) ?>"
                     placeholder="e.g. Adarsh Sharma" maxlength="100" required>
            </div>

            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact-email">
                Email Address <span class="text-primary-container">*</span>
              </label>
              <input id="contact-email"
                     class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                     type="email" name="email" value="<?= $h($email) ?>"
                     placeholder="you@example.com" maxlength="120" required>
            </div>

          </div>

          <!-- Subject -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact-subject">
              Subject
            </label>
            <input id="contact-subject"
                   class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all"
                   type="text" name="subject" value="<?= $h($subject) ?>"
                   placeholder="e.g. Party Combo Inquiry / Feedback" maxlength="150">
          </div>

          <!-- Message -->
          <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5" for="contact-message">
              Message <span class="text-primary-container">*</span>
            </label>
            <textarea id="contact-message"
                      class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all resize-none"
                      name="message" rows="5"
                      placeholder="Write your message here…"
                      maxlength="1000" required><?= $h($message) ?></textarea>
          </div>

          <!-- Submit -->
          <button type="submit"
                  class="w-full inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-primary-container text-on-primary-container text-sm font-bold hover:bg-primary transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0">
            <span class="material-symbols-outlined text-lg" style="font-variation-settings:'FILL' 1">send</span>
            Send Message
          </button>

        </form>
      </section>

    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
