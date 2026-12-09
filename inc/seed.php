<?php
declare(strict_types=1);

/**
 * Default settings and texts. Safe to run on an existing database: only adds what is missing,
 * so new texts/settings from a website update appear automatically without touching edited ones.
 */
function seed_defaults(PDO $pdo): void
{
    $settings = [
        'salon_name'        => 'MM hair design',
        'email'             => 'info@MMhairdesign.com',
        'phone'             => '+31 6 29608467',
        'whatsapp'          => '+31629608467',
        'address'           => 'Oosterhout',
        'map_query'         => 'Oosterhout, Nederland',
        'facebook'          => 'https://www.facebook.com/share/18McXih9Ut/',
        'instagram'         => 'https://www.instagram.com/mullermlocek',
        'instagram_handle'  => '@mullermlocek',
        'google_review_url' => '',
        'show_open_badge'   => '1',
        'announcement_on'   => '0',
        'hero_image'        => '',
        'about_image'       => 'assets/images/about.jpg',
        'share_image'       => '',
        'before_image'      => '',
        'after_image'       => '',
        'accent'            => '#c6a45a',
        'setup_checklist'   => '1',
    ];
    $st = $pdo->prepare('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT DO NOTHING');
    foreach ($settings as $k => $v) $st->execute([$k, $v]);

    $schema = require __DIR__ . '/text_schema.php';
    $st = $pdo->prepare('INSERT INTO texts(key, lang, value) VALUES(?, ?, ?) ON CONFLICT DO NOTHING');
    foreach ($schema as $key => [, , , $nl, $en, $pl]) {
        $st->execute([$key, 'nl', $nl]);
        $st->execute([$key, 'en', $en]);
        $st->execute([$key, 'pl', $pl]);
    }
}

/** Fills a fresh database with the content of the current mmhairdesign.nl site. */
function seed(PDO $pdo): void
{
    $pdo->beginTransaction();
    seed_defaults($pdo);

    // ---------- Service categories & treatments ----------
    // Treatments and prices taken from the old mmhairdesign.nl (window.MM_SERVICES, December 2026).
    // Each treatment: [[nl, en, pl], price]
    $cats = [
        [
            ['Haar & verzorging', 'Hair & care', 'Włosy i pielęgnacja'],
            ['Voor Haar', 'For Her', 'Dla Niej'],
            ['Kleuring, styling, behandelingen en afwerking.', 'Colouring, styling, treatments and finishing.', 'Koloryzacja, stylizacja, zabiegi i wykończenie.'],
            [
                [['Knippen', 'Haircut', 'Strzyżenie'], '€35–50'],
                [['Pony', 'Fringe', 'Grzywka'], '€10'],
                [['Achterkant bijwerken', 'Back trim', 'Podcięcie tyłu'], '€18'],
                [['Klassieke kleuring', 'Classic colouring', 'Koloryzacja klasyczna'], '€90–140'],
                [['Egale kleur (highlights)', 'Solid colour (highlights)', 'Kolor jednolity (refleksy)'], '€120–150'],
                [['Egale kleur (highlights, volledig blond + toner)', 'Solid colour (highlights, full blonde + toner)', 'Kolor jednolity (refleksy, blond globalny + toner)'], '€110–150'],
                [['Balayage / ombre / sombre', 'Balayage / ombre / sombre', 'Balayage / ombre / sombre'], '€120–180'],
                [['Air touch', 'Air touch', 'Air touch'], '€160–250'],
                [['Ontkleuren + kleur', 'Bleaching + colour', 'Dekoloryzacja + kolor'], '€125–240'],
                [['Metamorfose', 'Makeover', 'Metamorfoza'], '€200–280'],
                [['Tonen', 'Toning', 'Tonowanie'], '€60–70'],
                [['Permanent', 'Perm', 'Trwała ondulacja'], '€100–200'],
                [['Ampul (lamellair water)', 'Ampoule (lamellar water)', 'Ampułka (woda lamelarna)'], '€10'],
                [['Plex-herstel', 'Plex treatment', 'Zabieg regenerujący Plex'], '€50–60'],
                [['Haarlaminatie', 'Hair lamination', 'Laminacja włosów'], '€60–80'],
                [['Botox-behandeling', 'Hair botox', 'Botoks na włosy'], '€110–160'],
                [['Keratine stijlen', 'Keratin straightening', 'Keratynowe prostowanie'], '€100–160'],
            ],
        ],
        [
            ['Precieze kniptechnieken', 'Precision cuts', 'Precyzyjne cięcia'],
            ['Voor Hem', 'For Him', 'Dla Niego'],
            ['Knippen, baard, cover en styling.', 'Haircuts, beard, cover and styling.', 'Strzyżenie, broda, cover i stylizacja.'],
            [
                [['Knippen', 'Haircut', 'Strzyżenie'], '€18'],
                [['Baard', 'Beard', 'Broda'], '€10'],
                [['Cover (grijs camoufleren)', 'Cover (grey blending)', 'Cover (tuszowanie siwizny)'], '€25'],
                [['Cover + knippen', 'Cover + haircut', 'Cover + strzyżenie'], '€40'],
            ],
        ],
        [
            ['Zachte verzorging', 'Gentle care', 'Delikatna opieka'],
            ['Kinderen', 'Children', 'Dzieci'],
            ['Comfortabele, vriendelijke en kindgerichte knipbeurten.', 'Comfortable, friendly and child-appropriate haircuts.', 'Komfortowe, przyjazne i dostosowane do dzieci strzyżenie.'],
            [
                [['Knippen (t/m 12 jaar)', 'Haircut (up to 12)', 'Strzyżenie (do 12 lat)'], '€15'],
            ],
        ],
    ];
    $insCat = $pdo->prepare('INSERT INTO categories(sort, eyebrow_nl, eyebrow_en, eyebrow_pl, title_nl, title_en, title_pl, descr_nl, descr_en, descr_pl) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $insSvc = $pdo->prepare('INSERT INTO services(category_id, sort, name_nl, name_en, name_pl, price) VALUES(?,?,?,?,?,?)');
    foreach ($cats as $i => [$eyebrow, $title, $descr, $services]) {
        $insCat->execute([$i, ...$eyebrow, ...$title, ...$descr]);
        $cid = db_last_id($pdo, 'categories');
        foreach ($services as $j => [$name, $price]) {
            $insSvc->execute([$cid, $j, ...$name, $price]);
        }
    }

    // ---------- Gallery: the photos already on the live site (keep the uploads/ folder) ----------
    $existing = [
        'img_69b977d63a6117.52959983.jpg', 'img_69b977e0886880.27738847.jpg', 'img_69b977e5710b25.67710796.jpg',
        'img_69b977efb736c7.20417594.jpg', 'img_69b977f9286fd9.55621851.jpg', 'img_69b978009806e8.26778605.jpg',
        'img_69b978091e0aa1.30617574.jpg', 'img_69b9780f45ab33.28055285.jpg', 'img_69b9781563da22.87072215.jpg',
        'img_69b9781b3adbc6.57833535.jpg', 'img_69b97821a3e331.17774617.jpg', 'img_69b9782697e794.45353013.jpg',
        'img_69b9782d167ec8.70170397.jpg', 'img_69b978337f8ac0.84249782.jpg', 'img_69b9783c8c8a00.40265806.jpg',
        'img_69b97843562b50.49496422.jpg', 'img_69b978493a72e0.73617959.jpg', 'img_69b99da5caee50.02670211.jpg',
    ];
    $st = $pdo->prepare('INSERT INTO gallery(file, alt, sort) VALUES(?, ?, ?)');
    foreach ($existing as $i => $f) {
        $st->execute([UPLOAD_URL . '/' . $f, 'MM hair design – haarstyling ' . ($i + 1), $i]);
    }

    // ---------- Opening hours (placeholder – check under Admin → Opening hours) ----------
    $st = $pdo->prepare('INSERT INTO hours(day, open, close, closed) VALUES(?,?,?,?) ON CONFLICT DO NOTHING');
    $hours = [1 => ['09:00', '17:00', 1], 2 => ['09:00', '18:00', 0], 3 => ['09:00', '18:00', 0],
              4 => ['09:00', '20:00', 0], 5 => ['09:00', '18:00', 0], 6 => ['09:00', '16:00', 0], 7 => ['10:00', '16:00', 1]];
    foreach ($hours as $d => [$o, $c, $x]) $st->execute([$d, $o, $c, $x]);

    $pdo->commit();
}
