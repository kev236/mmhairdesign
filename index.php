<?php
require __DIR__ . '/inc/bootstrap.php';

$lang = current_lang();
$cats = db()->query('SELECT * FROM categories WHERE active = 1 ORDER BY sort, id')->fetchAll();
$svcRows = db()->query('SELECT s.* FROM services s JOIN categories c ON c.id = s.category_id WHERE s.active = 1 AND c.active = 1 ORDER BY s.sort, s.id')->fetchAll();
$services = [];
foreach ($svcRows as $s) $services[$s['category_id']][] = $s;
$gallery = db()->query('SELECT * FROM gallery WHERE visible = 1 ORDER BY sort, id')->fetchAll();
$reviews = db()->query('SELECT * FROM reviews WHERE visible = 1 ORDER BY sort, id')->fetchAll();
$hours = hours_all();
$closures = closures_upcoming();

$name = setting('salon_name', 'MM hair design');
$phone = setting('phone');
$phoneHref = 'tel:' . preg_replace('/[^\d+]/', '', $phone);
$wa = preg_replace('/\D/', '', setting('whatsapp'));
$waHref = $wa ? 'https://wa.me/' . $wa : '';
$email = setting('email');
$mailHref = 'mailto:' . $email . '?subject=' . rawurlencode(t('mail_subject'));
$heroImg = setting('hero_image') ?: ($gallery[0]['file'] ?? '');
$aboutImg = setting('about_image');
$beforeImg = setting('before_image');
$afterImg = setting('after_image');
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('accent')) ? setting('accent') : '#c6a45a';
$mapQ = rawurlencode(setting('map_query') ?: setting('address'));
$googleReview = setting('google_review_url');
$showBadge = setting('show_open_badge', '1') === '1';
$status = $showBadge ? open_status($lang) : null;
$heroLines = lines(t('hero_title')) ?: [$name];
$marquee = lines(t('marquee_list'));
$stats = array_values(array_filter(array_map(fn($l) => array_map('trim', explode('|', $l, 2)), lines(t('about_stats'))), fn($p) => count($p) === 2));
$fonts = site_fonts();
$share = share_image();
$ogLocales = ['nl' => 'nl_NL', 'en' => 'en_GB', 'pl' => 'pl_PL'];

$badge = fn(string $cls = '') => $showBadge
    ? '<p class="open-badge ' . $cls . ($status && $status['open'] ? ' is-open' : '') . '" data-open-badge' . ($status ? '' : ' hidden') . '><span class="dot" aria-hidden="true"></span><span class="txt">' . e($status['text'] ?? '') . '</span></p>'
    : '';

// Structured data for Google (local business with opening hours)
$dayCodes = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'HairSalon',
    'name' => $name,
    'url' => site_url() . '/',
    'telephone' => $phone,
    'email' => $email,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => setting('address'), 'addressCountry' => 'NL'],
    'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram')])),
    'openingHoursSpecification' => array_values(array_map(fn($h) => [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => $dayCodes[(int)$h['day']], 'opens' => $h['open'], 'closes' => $h['close'],
    ], array_filter($hours, fn($h) => !(int)$h['closed']))),
];
if ($share) $ld['image'] = $share['url'];

// Data for the live "open now" badge (recalculated in the browser, so cached pages stay correct)
$openData = [
    'hours' => array_map(fn($h) => ['o' => $h['open'], 'c' => $h['close'], 'x' => (int)$h['closed']], $hours),
    'closures' => array_map(fn($c) => [$c['date_from'], $c['date_to']], $closures),
    't' => ['now' => t('open_now'), 'later' => t('open_later'), 'tomorrow' => t('open_tomorrow'), 'day' => t('open_on_day')],
    'days' => array_combine(range(1, 7), array_map(fn($d) => day_name($d), range(1, 7))),
    'months' => month_names($lang),
    'lang' => $lang,
];

$nav = [['#services', t('nav_services')], ['#portfolio', t('nav_gallery')], ['#about', t('nav_about')], ['#contact', t('nav_contact')]];
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="utf-8">
<script>document.documentElement.classList.add('js')</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(t('meta_title')) ?></title>
<meta name="description" content="<?= e(t('meta_description')) ?>">
<meta name="theme-color" content="#111111">
<?php if (is_preview()): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="canonical" href="<?= e(page_url($lang)) ?>">
<?php foreach (LANGS as $code => $_): ?>
<link rel="alternate" hreflang="<?= $code ?>" href="<?= e(page_url($code)) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(site_url() . '/') ?>">

<!-- Link preview (WhatsApp, Facebook, Instagram, LinkedIn, iMessage…) -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:title" content="<?= e(t('meta_title')) ?>">
<meta property="og:description" content="<?= e(t('meta_description')) ?>">
<meta property="og:url" content="<?= e(page_url($lang)) ?>">
<meta property="og:locale" content="<?= $ogLocales[$lang] ?>">
<?php if ($share): ?>
<meta property="og:image" content="<?= e($share['url']) ?>">
<?php if ($share['w']): ?>
<meta property="og:image:width" content="<?= $share['w'] ?>">
<meta property="og:image:height" content="<?= $share['h'] ?>">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e($name) ?>">
<meta name="twitter:image" content="<?= e($share['url']) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">

<link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
<link rel="icon" href="assets/images/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">
<link rel="manifest" href="site.webmanifest">
<?php if ($fonts['css']): ?>
<style><?= $fonts['css'] ?></style>
<?php endif; ?>
<?php if ($fonts['google']): /* only for fonts not (yet) on our own server – see assets/fonts/README.txt */ ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= e($fonts['google']) ?>" rel="stylesheet">
<?php endif; ?>
<?php if ($heroImg): ?><link rel="preload" as="image" href="<?= e(media_url($heroImg)) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<style>:root{--gold:<?= $accent ?>}</style>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body data-track="<?= is_preview() ? '0' : '1' ?>">

<a class="skip" href="#main">Skip to content</a>

<?php if (setting('announcement_on') === '1' && t('announcement') !== ''): ?>
<div class="announce"><?= e(t('announcement')) ?></div>
<?php endif; ?>

<header class="site-header" id="top">
  <div class="header-inner">
    <nav class="nav-left" aria-label="Main">
      <?php foreach ($nav as [$href, $label]): ?><a href="<?= $href ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="brand" href="#top" aria-label="<?= e($name) ?>">
      <span class="brand-mark">MM</span><span class="brand-word">hair design</span>
    </a>
    <div class="nav-right">
      <nav class="langs" aria-label="Language / Taal / Język">
        <?php foreach (LANGS as $code => $label): ?>
          <a href="<?= e(lang_url($code)) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" title="<?= ['pl' => 'Polski', 'nl' => 'Nederlands', 'en' => 'English'][$code] ?>" <?= $code === $lang ? 'aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
      </nav>
      <a class="btn btn-gold btn-small" href="#book"><?= e(t('btn_book')) ?></a>
      <button class="menu-toggle" aria-expanded="false" aria-controls="mobile-menu">
        <span></span><span></span><span class="sr"><?= e(t('menu_open')) ?></span>
      </button>
    </div>
  </div>
  <nav class="mobile-menu" id="mobile-menu" aria-label="Mobile">
    <?php foreach ($nav as [$href, $label]): ?><a href="<?= $href ?>"><?= e($label) ?></a><?php endforeach; ?>
    <div class="langs">
      <?php foreach (LANGS as $code => $label): ?>
        <a href="<?= e(lang_url($code)) ?>" hreflang="<?= $code ?>" <?= $code === $lang ? 'aria-current="true"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <div class="mm-actions">
      <?php if ($waHref): ?><a class="btn btn-gold" href="<?= e($waHref) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <?php if ($phone): ?><a class="btn btn-line" href="<?= e($phoneHref) ?>"><?= e(t('btn_call')) ?></a><?php endif; ?>
    </div>
  </nav>
</header>

<main id="main">

<!-- HERO -->
<section class="hero">
  <?php if ($heroImg): ?>
    <img class="hero-img" src="<?= e(media_url($heroImg)) ?>" alt="" fetchpriority="high">
  <?php endif; ?>
  <div class="hero-shade" aria-hidden="true"></div>
  <span class="hero-mark" aria-hidden="true">MM</span>
  <div class="hero-content">
    <p class="eyebrow on-dark h-in" style="--d:1"><?= e(t('hero_eyebrow')) ?></p>
    <h1 class="h-in" style="--d:2">
      <?php foreach ($heroLines as $i => $line): ?><span class="<?= $i === count($heroLines) - 1 && count($heroLines) > 1 ? 'gold' : '' ?>"><?= e($line) ?></span><?php endforeach; ?>
    </h1>
    <p class="hero-sub h-in" style="--d:3"><?= nl(t('hero_subtitle')) ?></p>
    <div class="actions h-in" style="--d:4">
      <a class="btn btn-gold" href="#book"><?= e(t('btn_book')) ?> <span aria-hidden="true">→</span></a>
      <a class="btn btn-line" href="#portfolio"><?= e(t('btn_services')) ?></a>
    </div>
    <div class="hero-chips h-in" style="--d:5">
      <?= $badge('on-dark') ?>
      <?php foreach (lines(t('hero_chips')) as $chip): ?><span><?= e($chip) ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<!-- MARQUEE -->
<?php if ($marquee): ?>
<div class="marquee" aria-hidden="true">
  <div class="marquee-track">
    <?php for ($k = 0; $k < 2; $k++): ?>
      <div class="marquee-group">
        <?php foreach ($marquee as $word): ?><span><?= e($word) ?></span><i>✦</i><?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>
<?php endif; ?>

<!-- INTRO -->
<section class="intro">
  <div class="wrap narrow center">
    <p class="eyebrow rv"><?= e(t('intro_eyebrow')) ?></p>
    <p class="statement rv" style="--d:1"><?= e(t('intro_title')) ?></p>
    <p class="muted rv" style="--d:2"><?= nl(t('intro_text')) ?></p>
  </div>
</section>

<!-- SERVICES -->
<section class="services" id="services">
  <div class="wrap">
    <header class="section-head split-head">
      <div>
        <p class="eyebrow rv"><?= e(t('services_eyebrow')) ?></p>
        <h2 class="rv" style="--d:1"><?= e(t('services_title')) ?></h2>
      </div>
      <p class="muted rv" style="--d:2"><?= nl(t('services_subtitle')) ?></p>
    </header>

    <div class="cat-cards" role="tablist">
      <?php foreach ($cats as $i => $c): $from = lowest_price($services[$c['id']] ?? []); ?>
      <button class="cat-card rv" style="--d:<?= $i ?>" role="tab" id="tab-<?= $c['id'] ?>" aria-controls="panel-<?= $c['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>">
        <span class="cc-no">0<?= $i + 1 ?></span>
        <span class="cc-eyebrow"><?= e(tl($c, 'eyebrow')) ?></span>
        <span class="cc-title"><?= e(tl($c, 'title')) ?></span>
        <span class="cc-desc"><?= e(tl($c, 'descr')) ?></span>
        <span class="cc-foot">
          <span class="cc-price"><?= $from ? e(fill(t('price_from'), ['price' => $from])) : '' ?></span>
          <span class="cc-link"><?= e(t('view_prices')) ?> <span aria-hidden="true">→</span></span>
        </span>
      </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($cats as $i => $c): ?>
    <div class="price-panel" role="tabpanel" id="panel-<?= $c['id'] ?>" aria-labelledby="tab-<?= $c['id'] ?>" <?= $i ? 'hidden' : '' ?>>
      <h3 class="pp-title"><?= e(tl($c, 'title')) ?></h3>
      <ul class="price-list">
        <?php foreach ($services[$c['id']] ?? [] as $s): ?>
        <li>
          <div class="pl-name">
            <span><?= e(tl($s, 'name')) ?></span>
            <?php if (tl($s, 'note') !== ''): ?><small><?= e(tl($s, 'note')) ?></small><?php endif; ?>
          </div>
          <span class="pl-dots" aria-hidden="true"></span>
          <div class="pl-meta">
            <?php if ($s['duration']): ?><small><?= (int)$s['duration'] ?> <?= e(t('minutes')) ?></small><?php endif; ?>
            <strong class="<?= $s['price'] === '' ? 'on-request' : '' ?>"><?= e($s['price'] !== '' ? $s['price'] : t('price_on_request')) ?></strong>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endforeach; ?>

    <?php if (t('services_note') !== ''): ?><p class="note center"><?= nl(t('services_note')) ?></p><?php endif; ?>
  </div>
</section>

<!-- BEFORE / AFTER -->
<?php if ($beforeImg && $afterImg): ?>
<section class="ba-section" id="transformation">
  <div class="wrap">
    <header class="section-head center">
      <p class="eyebrow rv"><?= e(t('ba_eyebrow')) ?></p>
      <h2 class="rv italic" style="--d:1"><?= e(t('ba_title')) ?></h2>
      <p class="muted rv" style="--d:2"><?= nl(t('ba_text')) ?></p>
    </header>
    <div class="ba rv" style="--p:50%">
      <img src="<?= e(media_url($beforeImg)) ?>" alt="<?= e(t('ba_before')) ?>" loading="lazy">
      <img class="ba-after" src="<?= e(media_url($afterImg)) ?>" alt="<?= e(t('ba_after')) ?>" loading="lazy">
      <span class="ba-line" aria-hidden="true"><span class="ba-knob">⇔</span></span>
      <span class="ba-label l"><?= e(t('ba_before')) ?></span>
      <span class="ba-label r"><?= e(t('ba_after')) ?></span>
      <input class="ba-range" type="range" min="0" max="100" value="50" aria-label="<?= e(t('ba_before') . ' / ' . t('ba_after')) ?>">
    </div>
    <?php if (t('ba_caption') !== ''): ?><p class="note center"><?= e(t('ba_caption')) ?></p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- PORTFOLIO -->
<?php if ($gallery): ?>
<section class="portfolio" id="portfolio">
  <div class="wrap">
    <header class="section-head split-head">
      <div>
        <p class="eyebrow rv"><?= e(t('gallery_eyebrow')) ?></p>
        <h2 class="rv" style="--d:1"><?= e(t('gallery_title')) ?></h2>
      </div>
      <p class="muted rv" style="--d:2"><?= nl(t('gallery_subtitle')) ?></p>
    </header>
  </div>
  <div class="strip" id="strip" tabindex="0" aria-label="<?= e(t('gallery_title')) ?>">
    <div class="strip-track">
      <?php foreach ($gallery as $i => $g): ?>
      <a class="strip-item" href="<?= e(media_url($g['file'])) ?>" data-index="<?= $i ?>">
        <img src="<?= e(media_url($g['thumb'] ?: $g['file'])) ?>" alt="<?= e($g['alt']) ?>" loading="lazy" decoding="async">
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if (setting('instagram')): ?>
  <p class="center strip-follow"><a class="link-arrow" href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener"><?= e(t('gallery_follow')) ?> <?= e(setting('instagram_handle')) ?></a></p>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- ABOUT -->
<section class="about" id="about">
  <div class="wrap about-grid">
    <div class="about-copy">
      <p class="eyebrow rv"><?= e(t('about_eyebrow')) ?></p>
      <h2 class="rv" style="--d:1"><?= e(t('about_title')) ?></h2>
      <p class="lead rv" style="--d:2"><?= nl(t('about_lead')) ?></p>
      <?php if (t('about_quote') !== ''): ?>
        <blockquote class="pull rv" style="--d:3"><?= nl(t('about_quote')) ?></blockquote>
      <?php endif; ?>
      <?php $offer = lines(t('about_offer_list')); if ($offer): ?>
        <h3 class="offer-title rv"><?= e(t('about_offer_title')) ?></h3>
        <ul class="offer rv"><?php foreach ($offer as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if ($stats): ?>
        <dl class="about-stats rv">
          <?php foreach ($stats as [$num, $label]): ?><div><dt><?= e($num) ?></dt><dd><?= e($label) ?></dd></div><?php endforeach; ?>
        </dl>
      <?php endif; ?>
    </div>
    <?php if ($aboutImg): ?>
    <figure class="about-img rv" style="--d:1"><img src="<?= e(media_url($aboutImg)) ?>" alt="<?= e($name) ?>" loading="lazy"></figure>
    <?php endif; ?>
  </div>
</section>

<!-- WHY -->
<section class="why">
  <div class="wrap">
    <h2 class="rv center"><?= e(t('pillars_title')) ?></h2>
    <div class="pillars">
      <?php for ($p = 1; $p <= 3; $p++): if (t("pillar{$p}_title") === '') continue; ?>
      <article class="pillar rv" style="--d:<?= $p - 1 ?>">
        <span class="pillar-no">0<?= $p ?></span>
        <h3><?= e(t("pillar{$p}_title")) ?></h3>
        <p><?= nl(t("pillar{$p}_text")) ?></p>
      </article>
      <?php endfor; ?>
    </div>
  </div>
</section>

<!-- REVIEWS -->
<?php if ($reviews): ?>
<section class="reviews" id="reviews">
  <div class="wrap">
    <header class="section-head center">
      <p class="eyebrow rv"><?= e(t('reviews_eyebrow')) ?></p>
      <h2 class="rv" style="--d:1"><?= e(t('reviews_title')) ?></h2>
    </header>
    <div class="review-grid">
      <?php foreach ($reviews as $i => $r): $stars = max(0, min(5, (int)$r['rating'])); ?>
      <figure class="review rv" style="--d:<?= $i % 3 ?>">
        <?php if ($stars): ?><div class="stars" role="img" aria-label="<?= $stars ?>/5"><?= str_repeat('★', $stars) ?><span><?= str_repeat('★', 5 - $stars) ?></span></div><?php endif; ?>
        <blockquote><?= nl($r['text']) ?></blockquote>
        <figcaption><b><?= e($r['name']) ?></b><?php if ($r['source']): ?> <span><?= e($r['source']) ?></span><?php endif; ?></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php if ($googleReview): ?>
      <p class="center reviews-cta"><a class="btn btn-dark-line" href="<?= e($googleReview) ?>" target="_blank" rel="noopener" data-track="review"><?= e(t('reviews_cta')) ?></a></p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- CALL TO ACTION -->
<section class="cta" id="book">
  <div class="wrap center">
    <h2 class="rv"><?= e(t('cta_title')) ?></h2>
    <p class="rv" style="--d:1"><?= nl(t('cta_text')) ?></p>
    <div class="actions center rv" style="--d:2">
      <?php if ($waHref): ?><a class="btn btn-ink" href="<?= e($waHref) ?>" target="_blank" rel="noopener"><?= e(t('btn_whatsapp')) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
      <?php if ($phone): ?><a class="btn btn-ink-line" href="<?= e($phoneHref) ?>"><?= e(t('btn_call')) ?></a><?php endif; ?>
      <?php if ($email): ?><a class="btn btn-ink-line" href="<?= e($mailHref) ?>"><?= e(t('btn_email')) ?></a><?php endif; ?>
    </div>
    <?php if (t('cta_note') !== ''): ?><p class="cta-note rv" style="--d:3"><?= e(t('cta_note')) ?></p><?php endif; ?>
  </div>
</section>

<!-- CONTACT -->
<section class="contact" id="contact">
  <div class="wrap contact-grid">
    <div class="rv">
      <p class="eyebrow on-dark"><?= e(t('booking_eyebrow')) ?></p>
      <h2><?= e(t('booking_title')) ?></h2>
      <p class="muted"><?= nl(t('booking_text')) ?></p>
      <ul class="channels">
        <?php if ($phone): ?>
        <li><a href="<?= e($phoneHref) ?>"><span class="ch-label"><?= e(t('label_phone')) ?></span><span class="ch-value"><?= e($phone) ?></span><span class="ch-cta"><?= e(t('btn_call')) ?></span></a></li>
        <?php endif; ?>
        <?php if ($waHref): ?>
        <li><a href="<?= e($waHref) ?>" target="_blank" rel="noopener"><span class="ch-label">WhatsApp</span><span class="ch-value"><?= e($phone ?: '+' . $wa) ?></span><span class="ch-cta"><?= e(t('btn_whatsapp')) ?></span></a></li>
        <?php endif; ?>
        <?php if ($email): ?>
        <li><a href="<?= e($mailHref) ?>"><span class="ch-label"><?= e(t('label_email')) ?></span><span class="ch-value"><?= e($email) ?></span><span class="ch-cta"><?= e(t('btn_email')) ?></span></a></li>
        <?php endif; ?>
        <?php if (setting('instagram')): ?>
        <li><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener"><span class="ch-label">Instagram</span><span class="ch-value"><?= e(setting('instagram_handle') ?: 'Instagram') ?></span><span class="ch-cta"><?= e(t('btn_dm')) ?></span></a></li>
        <?php endif; ?>
        <?php if (setting('facebook')): ?>
        <li><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener"><span class="ch-label">Facebook</span><span class="ch-value"><?= e($name) ?></span><span class="ch-cta"><?= e(t('btn_dm')) ?></span></a></li>
        <?php endif; ?>
      </ul>
      <?php if (t('booking_tip') !== ''): ?><p class="small muted tip"><?= nl(t('booking_tip')) ?></p><?php endif; ?>
    </div>

    <div class="rv" style="--d:1">
      <p class="eyebrow on-dark"><?= e(t('contact_eyebrow')) ?></p>
      <h2><?= e(t('contact_title')) ?></h2>
      <?php if (setting('address')): ?>
      <p class="address"><?= nl(setting('address')) ?><?php if ($mapQ): ?><br><a class="small" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($mapQ) ?>" target="_blank" rel="noopener"><?= e(t('btn_route')) ?> →</a><?php endif; ?></p>
      <?php endif; ?>

      <h3 class="hours-title"><?= e(t('hours_title')) ?></h3>
      <?= $badge() ?>
      <table class="hours">
        <?php foreach ($hours as $d => $h): ?>
        <tr data-day="<?= $d ?>">
          <th><?= e(day_name($d)) ?></th>
          <td><?= (int)$h['closed'] ? e(t('hours_closed')) : e($h['open'] . ' – ' . $h['close']) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <?php if (t('hours_note') !== ''): ?><p class="small muted"><?= e(t('hours_note')) ?></p><?php endif; ?>

      <?php if ($closures): ?>
      <div class="closures">
        <strong><?= e(t('closure_title')) ?></strong>
        <ul>
          <?php foreach ($closures as $c): ?>
          <li><?= e(format_date($c['date_from'])) ?><?= $c['date_to'] !== $c['date_from'] ? ' – ' . e(format_date($c['date_to'])) : '' ?><?= $c['reason'] ? ' · ' . e($c['reason']) : '' ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($mapQ): ?>
  <div class="wrap">
    <div class="map rv" id="map" data-src="https://www.google.com/maps?q=<?= e($mapQ) ?>&amp;output=embed">
      <div class="map-placeholder">
        <button class="btn btn-line" type="button" id="loadMap"><?= e(t('map_load')) ?></button>
        <a class="link-arrow" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($mapQ) ?>" target="_blank" rel="noopener"><?= e(t('btn_route')) ?></a>
        <small><?= e(t('map_privacy')) ?></small>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>

</main>

<footer class="site-footer">
  <div class="wrap footer-grid">
    <div class="f-brand">
      <a class="brand" href="#top"><span class="brand-mark">MM</span><span class="brand-word">hair design</span></a>
      <p><?= e(t('footer_text')) ?></p>
      <div class="f-social">
        <?php if (setting('instagram')): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
        <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
      </div>
    </div>
    <div>
      <h4><?= e(t('nav_services')) ?></h4>
      <ul><?php foreach ($cats as $c): ?><li><a href="#services" data-cat="<?= $c['id'] ?>"><?= e(tl($c, 'title')) ?></a></li><?php endforeach; ?></ul>
    </div>
    <div>
      <h4><?= e(t('footer_menu')) ?></h4>
      <ul><?php foreach ($nav as [$href, $label]): ?><li><a href="<?= $href ?>"><?= e($label) ?></a></li><?php endforeach; ?></ul>
    </div>
    <div>
      <h4><?= e(t('footer_visit')) ?></h4>
      <ul class="f-visit">
        <?php if (setting('address')): ?><li><?= nl(setting('address')) ?></li><?php endif; ?>
        <?php foreach ($hours as $d => $h): if ((int)$h['closed']) continue; ?>
          <li><?= e(mb_substr(day_name($d), 0, 2)) ?> <?= e($h['open'] . '–' . $h['close']) ?></li>
        <?php endforeach; ?>
        <?php if ($phone): ?><li><a href="<?= e($phoneHref) ?>"><?= e($phone) ?></a></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© <?= date('Y') ?> <?= e($name) ?></span>
    <span><?= e(t('hours_note')) ?></span>
  </div>
</footer>

<div class="sticky-book">
  <?php if ($waHref): ?><a class="sb-main" href="<?= e($waHref) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 3.5A11 11 0 0 0 3.2 17.1L2 22l5-1.2A11 11 0 0 0 20.5 3.5ZM12 20a8 8 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20Zm4.4-6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.8.9c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.2-2.8c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.7-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.7.3 2.8 2.8 0 0 0-.9 2.1 5 5 0 0 0 1 2.6 11.3 11.3 0 0 0 4.4 3.9c1.6.7 2.3.8 3.1.6.5-.1 1.4-.6 1.6-1.2.2-.6.2-1.1.1-1.2l-.4-.3Z" fill="currentColor"/></svg> WhatsApp</a><?php endif; ?>
  <?php if ($phone): ?><a class="<?= $waHref ? 'sb-alt' : 'sb-main' ?>" href="<?= e($phoneHref) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2Z" fill="currentColor"/></svg> <?= e(t('btn_call')) ?></a><?php endif; ?>
</div>

<div class="lightbox" id="lightbox" hidden role="dialog" aria-modal="true" aria-label="<?= e(t('gallery_title')) ?>">
  <button class="lb-close" aria-label="Close">×</button>
  <button class="lb-prev" aria-label="Previous">‹</button>
  <img alt="">
  <button class="lb-next" aria-label="Next">›</button>
  <span class="lb-count"></span>
</div>

<script>window.MMHD = <?= json_encode(['open' => $showBadge ? $openData : null], JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= asset('assets/js/site.js') ?>" defer></script>
</body>
</html>
