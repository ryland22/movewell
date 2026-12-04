<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$now = date('Y-m-d H:i:s');
$upcoming = [];
$past = [];
$courses = [];

if ($pdo = db()) {
    try {
        $q = $pdo->prepare('SELECT * FROM workshops WHERE is_published = 1 AND starts_at >= ? ORDER BY starts_at ASC LIMIT 3');
        $q->execute([$now]);
        $upcoming = $q->fetchAll();

        $q = $pdo->prepare('SELECT * FROM workshops WHERE is_published = 1 AND starts_at < ? ORDER BY starts_at DESC LIMIT 5');
        $q->execute([$now]);
        $past = $q->fetchAll();

        $courses = $pdo->query("SELECT * FROM courses WHERE status <> 'draft' ORDER BY sort_order, id LIMIT 3")->fetchAll();
    } catch (PDOException $e) {
        error_log('Homepage query failed: ' . $e->getMessage());
    }
}

// Shown until real courses are added in the database.
if (!$courses) {
    $courses = [
        ['title' => 'Return to Strength', 'summary' => 'Ease back in with a simple, steady plan.', 'price_cents' => null],
        ['title' => 'Design Your Own Workout', 'summary' => 'Build a plan that fits you.', 'price_cents' => null],
        ['title' => 'Moving After Injury', 'summary' => 'Careful progressions to rebuild trust in your body.', 'price_cents' => null],
    ];
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$logo = '<svg width="40" height="40" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#C9BCEE"/><path d="M9 28 L14.5 14 L20 23 L25.5 14 L31 28" fill="none" stroke="#2E2550" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

function signup_form(string $id, string $buttonText, bool $showLabel, ?array $flash): void
{ ?>
  <form action="subscribe.php" method="post" class="signup js-subscribe" novalidate>
    <?= csrf_field() ?>
    <label for="<?= e($id) ?>" class="<?= $showLabel ? '' : 'sr-only' ?>">Email address</label>
    <div class="hp" aria-hidden="true"><label for="<?= e($id) ?>-web">Website</label><input id="<?= e($id) ?>-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
    <div class="signup-row">
      <input id="<?= e($id) ?>" name="email" type="email" required autocomplete="email" placeholder="you@example.com" class="field">
      <button type="submit" class="btn"><?= e($buttonText) ?></button>
    </div>
    <p class="form-msg <?= $flash ? ($flash['ok'] ? 'ok' : 'err') : '' ?>" role="status" aria-live="polite"><?= $flash ? e($flash['message']) : '' ?></p>
  </form>
<?php }
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Movewell with Nicole | Gentle fitness for your next chapter</title>
<meta name="description" content="Weekly guidance from Nicole for women getting back into exercise, after time away or an injury. Workshops, courses and a free newsletter.">
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>

<div class="top">
  <header class="wrap site-header">
    <a href="index.php" class="brand" aria-label="Movewell home"><?= $logo ?>Movewell</a>
    <nav class="nav" aria-label="Main">
      <a href="#workshops">Workshops</a>
      <a href="#courses">Courses</a>
      <a href="#about">About</a>
      <a href="#join" class="btn">Join the newsletter</a>
    </nav>
  </header>

  <section id="join" class="wrap hero">
    <div class="hero-copy">
      <p class="eyebrow">Weekly notes from Nicole</p>
      <h1>Feel strong, steady and <span class="mark">like yourself</span> again.</h1>
      <p class="lede muted">Whether it's been a while, your body is changing with age, or you're healing from an injury, Nicole's newsletter offers gentle, practical guidance to help you move with confidence.</p>
      <?php signup_form('email', 'Join the newsletter', true, $flash); ?>
      <p class="form-note muted">Free, once a week. Unsubscribe anytime.</p>
    </div>
    <div class="hero-photo has-img">
      <img src="assets/img/hero-nicole.jpg" width="1000" height="1334" alt="Nicole smiling and holding a pair of dumbbells in the studio, beside a pelvic health physical therapist holding a pelvis model" fetchpriority="high">
    </div>
  </section>
</div>

<div class="ribbon">
  <div class="wrap">
    <span>Returning to exercise</span><span aria-hidden="true">·</span><span>Design your own workout</span><span aria-hidden="true">·</span><span>Moving after injury</span><span aria-hidden="true">·</span><span>Small-group workshops</span>
  </div>
</div>

<section class="wrap section" style="display:flex;flex-direction:column;gap:40px">
  <h2 style="max-width:18ch">Start wherever you are.</h2>
  <div class="grid-3">
    <div class="card peach"><span class="num">01</span><h3>Getting back into it</h3><p class="muted">Been away for months or years? Ease back in with simple routines that fit your life.</p></div>
    <div class="card mint"><span class="num">02</span><h3>As your body changes</h3><p class="muted">As you age and your body changes, build strength, balance and bone health at a pace that feels right.</p></div>
    <div class="card"><span class="num">03</span><h3>Healing from injury</h3><p class="muted">Careful, steady progress so you can trust your body and enjoy moving again.</p></div>
  </div>
</section>

<section id="workshops" class="workshops">
  <div class="wrap section" style="display:flex;flex-direction:column;gap:32px">
    <h2>Upcoming workshops</h2>
    <div class="stack">
      <?php if (!$upcoming): ?>
        <div class="empty"><p class="muted">New workshop dates are coming soon. Join the newsletter to hear about them first.</p></div>
      <?php endif; ?>
      <?php foreach ($upcoming as $w): $t = strtotime($w['starts_at']); ?>
        <article class="workshop">
          <div class="date"><span class="mon"><?= e(date('M', $t)) ?></span><span class="day"><?= e(date('j', $t)) ?></span></div>
          <div class="info">
            <h3><?= e($w['title']) ?></h3>
            <p class="meta muted"><?= e(implode(' · ', array_filter([$w['summary'], date('g:i a', $t), $w['location'], money($w['price_cents'] !== null ? (int)$w['price_cents'] : null)]))) ?></p>
          </div>
          <a href="<?= e($w['booking_url'] ?: '#join') ?>" class="btn">Reserve a spot</a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="wrap section" style="display:flex;flex-direction:column;gap:32px">
  <div class="row-between">
    <h2>Past workshops</h2>
    <a class="ig" href="https://www.instagram.com/movewell.nicole"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"/></svg>@movewell.nicole</a>
  </div>
  <div class="gallery">
    <?php if ($past): $styles = count($past) >= 3 ? ['tall', 'peach', 'mint', '', 'lav'] : ['', 'peach']; ?>
      <?php foreach ($past as $i => $w): ?>
        <div class="tile <?= $styles[$i % 5] ?>"<?= $w['image_path'] ? ' style="background:url(' . e($w['image_path']) . ') center/cover"' : '' ?>><?= e($w['title']) ?> · <?= e(date('F Y', strtotime($w['starts_at']))) ?></div>
      <?php endforeach; ?>
    <?php else: ?>
      <figure class="tile tall has-img"><img src="assets/img/workshop-form-coaching.jpg" width="800" height="1200" loading="lazy" alt="Nicole guiding a client's arm position during a hands-on form check"><figcaption>Hands-on form checks</figcaption></figure>
      <figure class="tile has-img"><img src="assets/img/workshop-group.jpg" width="1200" height="900" loading="lazy" alt="Nicole and a smiling group of women standing arm in arm after a workshop" style="object-position:center 35%"><figcaption>Small groups, big smiles</figcaption></figure>
      <figure class="tile has-img"><img src="assets/img/workshop-warm-up.jpg" width="1000" height="1000" loading="lazy" alt="Nicole demonstrating a lunge with arms raised overhead" style="object-position:center 5%"><figcaption>Gentle, guided sessions</figcaption></figure>
      <figure class="tile has-img"><img src="assets/img/workshop-band-press.jpg" width="1000" height="1000" loading="lazy" alt="Nicole lying on the floor demonstrating a resistance band chest press" style="object-position:center 40%"><figcaption>See more on Instagram</figcaption></figure>
      <figure class="tile has-img"><img src="assets/img/workshop-jump.jpg" width="1000" height="1000" loading="lazy" alt="Nicole demonstrating a jump with her arms reaching forward" style="object-position:center 12%"><figcaption>Workout videos coming to <a href="https://www.youtube.com/@movewell.nicole" style="color:inherit">YouTube</a></figcaption></figure>
    <?php endif; ?>
  </div>
</section>

<section id="courses" class="courses">
  <div class="wrap section">
    <div class="copy">
      <span class="badge">Coming soon</span>
      <h2>Learn with Nicole, at home.</h2>
      <p class="muted" style="font-size:19px">Online programs you can follow at your own pace, whenever suits you. Newsletter readers hear first and get early-access pricing.</p>
      <a href="#join" class="btn" style="align-self:flex-start">Join the waitlist</a>
    </div>
    <div class="course-grid">
      <?php foreach ($courses as $c): ?>
        <div class="course"><strong><?= e($c['title']) ?></strong><span class="muted"><?= e(trim(($c['summary'] ?? '') . ($c['price_cents'] !== null ? ' · ' . money((int)$c['price_cents']) : ''))) ?></span></div>
      <?php endforeach; ?>
      <div class="course"><strong>Members area</strong><span class="muted">Your courses in one place</span></div>
    </div>
  </div>
</section>

<section id="about" class="wrap section about">
  <div class="portrait has-img"><img src="assets/img/nicole-portrait.jpg" width="880" height="1100" loading="lazy" alt="Headshot of Nicole smiling in her studio, her hair in a long braid"></div>
  <div class="copy">
    <h2>Meet Nicole</h2>
    <p class="muted" style="font-size:19px">Hi, I'm Nicole—a certified personal trainer dedicated to helping women feel strong, steady, and at home in their bodies again.</p>
    <p class="muted" style="font-size:19px">Whether you are returning to movement after time away, navigating how your body changes with age, or rebuilding strength after an injury, my goal is to bridge the gap between physical therapy and confident, everyday fitness. I collaborate closely with local specialists—including leading training sessions alongside pelvic health physical therapists at Oasis Pelvic Health in Bethesda—to ensure every exercise supports core stability, bone health, and joint-friendly progression.</p>
    <p class="muted" style="font-size:19px">I spent several years in Thailand coaching U.S. expats through major life transitions, helping busy adults build sustainable, realistic fitness routines from scratch. I am back in the U.S. and today, through small-group workshops and self-paced online programs, I focus on practical, judgment-free coaching with attentive form cues so you can trust your body and enjoy moving again.</p>
  </div>
</section>

<section class="cta">
  <div class="wrap">
    <h2>A little encouragement, every week.</h2>
    <?php signup_form('email2', 'Subscribe', false, null); ?>
  </div>
</section>

<footer class="site-footer">
  <div class="wrap">
    <span class="brand" style="font-size:20px"><?= $logo ?>Movewell</span>
    <nav aria-label="Footer">
      <a href="#workshops">Workshops</a>
      <a href="#courses">Courses</a>
      <a href="https://www.instagram.com/movewell.nicole">Instagram</a>
      <a href="https://www.youtube.com/@movewell.nicole">YouTube</a>
    </nav>
    <span>© <?= date('Y') ?> Movewell</span>
  </div>
</footer>

<script src="assets/js/main.js" defer></script>
</body>
</html>
