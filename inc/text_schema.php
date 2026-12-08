<?php
/**
 * Every editable text on the website.
 * key => [group, label shown in admin, type (line|area), nl, en, pl]
 * The nl/en/pl values are the defaults used when the database is first created
 * (and added automatically after an update, without touching texts you edited).
 */
return [
    // ---------- SEO ----------
    'meta_title' => ['SEO', 'Browser tab / Google title', 'line',
        'MM hair design | Luxe kapsalon in Oosterhout',
        'MM hair design | Luxury hair salon in Oosterhout',
        'MM hair design | Luksusowy salon fryzjerski w Oosterhout'],
    'meta_description' => ['SEO', 'Google description', 'area',
        'Luxe haarstyling, kleuring en behandelingen bij MM hair design in Oosterhout. Persoonlijke aanpak, natuurlijke producten. Maak eenvoudig een afspraak via telefoon, WhatsApp of e-mail.',
        'Luxury hair styling, colouring and treatments at MM hair design in Oosterhout. Personal approach, natural products. Book easily by phone, WhatsApp or email.',
        'Luksusowa stylizacja, koloryzacja i zabiegi w MM hair design w Oosterhout. Indywidualne podejście, naturalne produkty. Umów wizytę telefonicznie, przez WhatsApp lub e-mail.'],

    // ---------- Navigation & buttons ----------
    'nav_services' => ['Menu & buttons', 'Menu: services', 'line', 'Diensten', 'Services', 'Usługi'],
    'nav_gallery'  => ['Menu & buttons', 'Menu: portfolio', 'line', 'Portfolio', 'Portfolio', 'Portfolio'],
    'nav_about'    => ['Menu & buttons', 'Menu: about', 'line', 'Over mij', 'About', 'O mnie'],
    'nav_contact'  => ['Menu & buttons', 'Menu: contact', 'line', 'Contact', 'Contact', 'Kontakt'],
    'btn_book'     => ['Menu & buttons', 'Button: book', 'line', 'Afspraak maken', 'Book appointment', 'Umów wizytę'],
    'btn_services' => ['Menu & buttons', 'Button: view work', 'line', 'Bekijk mijn werk', 'View my work', 'Zobacz moje prace'],
    'menu_open'    => ['Menu & buttons', 'Mobile menu (screen readers)', 'line', 'Menu openen', 'Open menu', 'Otwórz menu'],

    // ---------- Hero ----------
    'hero_eyebrow'  => ['Hero (top of page)', 'Small line above title', 'line', 'Kapsalon · Oosterhout', 'Hair salon · Oosterhout', 'Salon fryzjerski · Oosterhout'],
    'hero_title'    => ['Hero (top of page)', 'Main title (each line on a new line; the last line is shown in gold)', 'area',
        "Jouw haar.\nJouw verhaal.\nMijn vak.",
        "Your hair.\nYour story.\nMy craft.",
        "Twoje włosy.\nTwoja historia.\nMoja pasja."],
    'hero_subtitle' => ['Hero (top of page)', 'Subtitle', 'area',
        'Professionele haarbehandelingen afgestemd op jouw persoonlijkheid.',
        'Professional hair services tailored to your personality.',
        'Profesjonalne usługi fryzjerskie dopasowane do Twojej osobowości.'],
    'hero_chips'    => ['Hero (top of page)', 'Small facts under the buttons (one per line)', 'area',
        "Persoonlijke aanpak\nNatuurlijke producten\nUitsluitend op afspraak",
        "Personal approach\nNatural products\nBy appointment only",
        "Indywidualne podejście\nNaturalne produkty\nTylko po umówieniu"],

    // ---------- Marquee ----------
    'marquee_list' => ['Scrolling strip', 'Words in the moving strip under the top photo (one per line)', 'area',
        "Knippen\nKleuren\nBalayage\nHighlights\nOntkleuren\nTransformaties\nVerzorging\nFeestkapsels",
        "Cuts\nColour\nBalayage\nHighlights\nBleaching\nTransformations\nHair care\nOccasion styling",
        "Strzyżenie\nKoloryzacja\nBalayage\nPasemka\nDekoloryzacja\nMetamorfozy\nPielęgnacja\nUpięcia"],

    // ---------- Intro ----------
    'intro_eyebrow' => ['Intro', 'Small line', 'line', 'Luxe salonervaring', 'Luxury salon experience', 'Luksusowe doświadczenie salonu'],
    'intro_title'   => ['Intro', 'Title', 'line',
        'Modern haar, subtiele elegantie, individuele aanpak.',
        'Modern hair, subtle elegance, individual approach.',
        'Nowoczesne włosy, subtelna elegancja, indywidualne podejście.'],
    'intro_text'    => ['Intro', 'Text', 'area',
        'MM hair design biedt een persoonlijke benadering voor elke klant. Ik nodig je uit om zelf de magie van mijn kapsalon te ervaren.',
        'MM hair design offers an individual approach to every client. I invite you to personally experience the magic of my hair salon.',
        'MM hair design oferuje indywidualne podejście do każdego klienta. Zapraszam Cię do osobistego doświadczenia magii mojego salonu fryzjerskiego.'],

    // ---------- Services ----------
    'services_eyebrow'  => ['Services', 'Small line', 'line', 'Behandelingen & prijzen', 'Treatments & prices', 'Zabiegi i ceny'],
    'services_title'    => ['Services', 'Title', 'line', 'Mijn Diensten', 'My Services', 'Moje Usługi'],
    'services_subtitle' => ['Services', 'Subtitle', 'area',
        'Van precieze knipbeurten tot complete kleurtransformaties – elke behandeling met aandacht en vakmanschap. Kies een categorie voor alle prijzen.',
        'From precise cuts to complete colour transformations – every treatment with care and craftsmanship. Choose a category to see all prices.',
        'Od precyzyjnych cięć po pełne metamorfozy koloru – każdy zabieg z uwagą i profesjonalizmem. Wybierz kategorię, aby zobaczyć ceny.'],
    'price_from'        => ['Services', 'Price label on cards ({price})', 'line', 'Vanaf {price}', 'From {price}', 'Od {price}'],
    'view_prices'       => ['Services', 'Link on cards: view prices', 'line', 'Bekijk prijzen', 'View prices', 'Zobacz ceny'],
    'price_on_request'  => ['Services', 'Shown when a price is empty', 'line', 'Op aanvraag', 'On request', 'Na zapytanie'],
    'minutes'           => ['Services', 'Minutes abbreviation', 'line', 'min', 'min', 'min'],
    'services_note'     => ['Services', 'Note under the price list', 'area',
        'Prijzen zijn indicatief en afhankelijk van haarlengte en -dikte. Je krijgt altijd vooraf een persoonlijk advies.',
        'Prices are indicative and depend on hair length and thickness. You always get personal advice beforehand.',
        'Ceny są orientacyjne i zależą od długości oraz gęstości włosów. Zawsze otrzymasz wcześniej indywidualną konsultację.'],

    // ---------- Before / after ----------
    'ba_eyebrow' => ['Before & after', 'Small line', 'line', 'Voor & na', 'Before & after', 'Przed i po'],
    'ba_title'   => ['Before & after', 'Title', 'line', 'De transformatie', 'The transformation', 'Metamorfoza'],
    'ba_text'    => ['Before & after', 'Text (the section appears once both photos are chosen under Settings)', 'area',
        'Sleep over de foto om het verschil te zien.',
        'Drag across the photo to see the difference.',
        'Przesuń po zdjęciu, aby zobaczyć różnicę.'],
    'ba_caption' => ['Before & after', 'Caption under the photo (optional)', 'line', '', '', ''],
    'ba_before'  => ['Before & after', 'Label: before', 'line', 'Voor', 'Before', 'Przed'],
    'ba_after'   => ['Before & after', 'Label: after', 'line', 'Na', 'After', 'Po'],

    // ---------- Portfolio ----------
    'gallery_eyebrow'  => ['Portfolio', 'Small line', 'line', 'Portfolio', 'Portfolio', 'Portfolio'],
    'gallery_title'    => ['Portfolio', 'Title', 'line', 'Mijn Werk', 'My Work', 'Moje Prace'],
    'gallery_subtitle' => ['Portfolio', 'Subtitle', 'area', 'Bekijk mijn nieuwste werk – tik op een foto om hem groot te zien.', 'See my latest work – tap a photo to view it large.', 'Zobacz moje najnowsze realizacje – kliknij zdjęcie, aby je powiększyć.'],
    'gallery_follow'   => ['Portfolio', 'Instagram link text', 'line', 'Volg mij op Instagram', 'Follow me on Instagram', 'Obserwuj mnie na Instagramie'],

    // ---------- About ----------
    'about_eyebrow' => ['About', 'Small line', 'line', 'Over mij', 'About me', 'O mnie'],
    'about_title'   => ['About', 'Title', 'line', 'Jouw Haar, Mijn Passie!', 'Your Hair, My Passion!', 'Twoje Włosy, Moja Pasja!'],
    'about_lead'    => ['About', 'Opening text', 'area',
        'Droom je van een transformatie? Wil je je elke dag zelfverzekerd en bijzonder voelen? Laat mij jouw hoogste verwachtingen overtreffen!',
        'Do you dream of a transformation? Do you want to feel confident and unique every day? Let me meet your highest expectations!',
        'Czy marzysz o metamorfozie? Chcesz poczuć się pewnie i wyjątkowo każdego dnia? Pozwól, abym spełniła Twoje najśmielsze oczekiwania!'],
    'about_quote'   => ['About', 'Quote (shown large, in italics)', 'area',
        'Ik kies voor kwaliteit boven kwantiteit. Jouw tevredenheid is mijn prioriteit.',
        'I focus on quality, not quantity. Your satisfaction is my priority.',
        'Stawiam na jakość, nie ilość. Twoja satysfakcja jest dla mnie najważniejsza.'],
    'about_offer_title' => ['About', 'Title above the list', 'line', 'Ik bied:', 'I offer:', 'Wykonuję:'],
    'about_offer_list'  => ['About', 'List (one item per line)', 'area',
        "Klassieke kleuring\nMeerkleurige kleuring\nOntkleuring\nTransformaties\nHaarverzorging en herstel",
        "Classic colouring\nMulti-tone colouring\nBleaching\nTransformations\nHair care & regeneration",
        "Koloryzację klasyczną\nKoloryzację wielotonową\nDekoloryzację\nMetamorfozy\nPielęgnację i regenerację włosów"],
    'about_stats'   => ['About', 'Key figures (optional, one per line as "number | label", e.g. "10+ | jaar ervaring")', 'area', '', '', ''],
    'pillars_title' => ['About', 'Title above the three points', 'line', 'Waarom MM hair design', 'Why MM hair design', 'Dlaczego MM hair design'],
    'pillar1_title' => ['About', 'Point 1 – title', 'line', 'Persoonlijke aanpak', 'Personal approach', 'Indywidualne podejście'],
    'pillar1_text'  => ['About', 'Point 1 – text', 'area',
        'Ik behandel elke klant individueel. Ik geef je mijn volledige aandacht en zorg voor elk detail van je kapsel.',
        'I treat every client individually. I dedicate my full attention to you and take care of every detail of your hairstyle.',
        'Podchodzę indywidualnie do każdego klienta. Poświęcam Ci pełną uwagę i dbam o każdy detal Twojej fryzury.'],
    'pillar2_title' => ['About', 'Point 2 – title', 'line', 'Individuele styling', 'Individual styling', 'Indywidualne stylizacje'],
    'pillar2_text'  => ['About', 'Point 2 – text', 'area',
        'Ik creëer kapsels die passen bij jouw persoonlijkheid en levensstijl — van klassiek tot gedurfd.',
        'I create hairstyles tailored to your personality and lifestyle — from classic looks to bold transformations.',
        'Tworzę fryzury dopasowane do Twojego charakteru i stylu życia — od klasycznych po odważne metamorfozy.'],
    'pillar3_title' => ['About', 'Point 3 – title', 'line', 'Natuurlijke producten', 'Natural products', 'Naturalne produkty'],
    'pillar3_text'  => ['About', 'Point 3 – text', 'area',
        'Ik werk uitsluitend met producten van de hoogste kwaliteit en zorg voor zowel jouw haar als het milieu. Ik volg regelmatig trainingen en geef je advies over thuisverzorging en de juiste producten voor jouw haar en hoofdhuid.',
        'I work exclusively with high-quality products, caring for both your hair and the environment. I regularly attend training courses and give you guidance on home care and the right products for your hair and scalp.',
        'Pracuję wyłącznie na produktach najwyższej jakości, dbając o zdrowie Twoich włosów i środowisko. Regularnie uczestniczę w szkoleniach i doradzę Ci w pielęgnacji domowej oraz doborze produktów do Twojej skóry głowy i włosów.'],

    // ---------- Reviews ----------
    'reviews_eyebrow' => ['Reviews', 'Small line', 'line', 'Reviews', 'Reviews', 'Opinie'],
    'reviews_title'   => ['Reviews', 'Title', 'line', 'Wat klanten zeggen', 'What clients say', 'Co mówią klienci'],
    'reviews_cta'     => ['Reviews', 'Button: leave a Google review', 'line', 'Schrijf een review op Google', 'Leave a review on Google', 'Wystaw opinię w Google'],

    // ---------- Call to action band ----------
    'cta_title' => ['Call to action', 'Big title in the gold band', 'line', 'Klaar voor je mooiste haar?', 'Ready for your best hair?', 'Gotowa na najpiękniejsze włosy?'],
    'cta_text'  => ['Call to action', 'Text in the gold band', 'area',
        'Stuur een appje of bel – laat weten welke behandeling je wilt en wanneer het je uitkomt.',
        'Send a WhatsApp or call – let me know which treatment you would like and when suits you.',
        'Napisz na WhatsApp lub zadzwoń – daj znać, jaki zabieg Cię interesuje i kiedy Ci pasuje.'],
    'cta_note'  => ['Call to action', 'Small line under the buttons', 'line',
        'Nieuwe klanten welkom · Altijd persoonlijk advies vooraf',
        'New clients welcome · Always personal advice beforehand',
        'Nowi klienci mile widziani · Zawsze indywidualna konsultacja'],

    // ---------- Appointment (contact card) ----------
    'booking_eyebrow' => ['Appointment', 'Small line', 'line', 'Afspraak', 'Appointment', 'Wizyta'],
    'booking_title'   => ['Appointment', 'Title', 'line', 'Maak een afspraak', 'Book an appointment', 'Umów wizytę'],
    'booking_text'    => ['Appointment', 'Intro text', 'area',
        'Een afspraak maak je eenvoudig via telefoon, WhatsApp, e-mail of social media. Laat weten welke behandeling je wilt en wanneer het je uitkomt – ik reageer zo snel mogelijk.',
        'Booking is easy by phone, WhatsApp, email or social media. Let me know which treatment you would like and when suits you – I will reply as soon as possible.',
        'Wizytę łatwo umówisz telefonicznie, przez WhatsApp, e-mail lub social media. Napisz, jaki zabieg Cię interesuje i kiedy Ci pasuje – odpowiem jak najszybciej.'],
    'booking_tip'     => ['Appointment', 'Small tip under the buttons', 'area',
        'Tip: stuur bij een kleurbehandeling gerust een foto van je huidige haar en je wens mee.',
        'Tip: for a colour treatment, feel free to send a photo of your current hair and your wish.',
        'Wskazówka: przy koloryzacji wyślij śmiało zdjęcie obecnych włosów i efektu, o którym marzysz.'],
    'mail_subject'    => ['Appointment', 'Email subject when a client clicks “email”', 'line', 'Afspraak aanvragen', 'Appointment request', 'Prośba o wizytę'],
    'btn_dm'          => ['Appointment', 'Button: send a message on social media', 'line', 'Stuur een bericht', 'Send a message', 'Wyślij wiadomość'],

    // ---------- Hours & contact ----------
    'hours_title'   => ['Hours & contact', 'Opening hours title', 'line', 'Openingstijden', 'Opening hours', 'Godziny otwarcia'],
    'hours_closed'  => ['Hours & contact', 'Word for "closed"', 'line', 'Gesloten', 'Closed', 'Zamknięte'],
    'open_now'      => ['Hours & contact', 'Badge: open now ({time} = closing time)', 'line', 'Nu open · tot {time}', 'Open now · until {time}', 'Teraz otwarte · do {time}'],
    'open_later'    => ['Hours & contact', 'Badge: opens later today', 'line', 'Vandaag open vanaf {time}', 'Opens today at {time}', 'Dziś otwarte od {time}'],
    'open_tomorrow' => ['Hours & contact', 'Badge: opens tomorrow', 'line', 'Gesloten · morgen open vanaf {time}', 'Closed · opens tomorrow at {time}', 'Zamknięte · jutro otwarte od {time}'],
    'open_on_day'   => ['Hours & contact', 'Badge: opens another day ({day} {time})', 'line', 'Gesloten · {day} open vanaf {time}', 'Closed · opens {day} at {time}', 'Zamknięte · otwarcie: {day}, {time}'],
    'hours_note'    => ['Hours & contact', 'Note under the hours', 'area', 'Uitsluitend op afspraak.', 'By appointment only.', 'Wyłącznie po wcześniejszym umówieniu.'],
    'closure_title' => ['Hours & contact', 'Title above holidays / closed days', 'line', 'Let op: gesloten', 'Please note: closed', 'Uwaga: zamknięte'],
    'contact_eyebrow' => ['Hours & contact', 'Small line', 'line', 'Contact', 'Contact', 'Kontakt'],
    'contact_title'   => ['Hours & contact', 'Title', 'line', 'Kom langs', 'Visit the salon', 'Odwiedź salon'],
    'label_email'     => ['Hours & contact', 'Label: email', 'line', 'E-mail', 'Email', 'E-mail'],
    'label_phone'     => ['Hours & contact', 'Label: phone', 'line', 'Telefoon', 'Phone', 'Telefon'],
    'label_location'  => ['Hours & contact', 'Label: location', 'line', 'Locatie', 'Location', 'Lokalizacja'],
    'btn_whatsapp'    => ['Hours & contact', 'Button: WhatsApp', 'line', 'App me', 'WhatsApp me', 'Napisz na WhatsApp'],
    'btn_call'        => ['Hours & contact', 'Button: call', 'line', 'Bel me', 'Call me', 'Zadzwoń'],
    'btn_email'       => ['Hours & contact', 'Button: email', 'line', 'Stuur een e-mail', 'Email me', 'Napisz do mnie'],
    'btn_route'       => ['Hours & contact', 'Button: directions', 'line', 'Route plannen', 'Get directions', 'Wyznacz trasę'],
    'map_load'        => ['Hours & contact', 'Button: show Google map', 'line', 'Kaart tonen (Google Maps)', 'Show map (Google Maps)', 'Pokaż mapę (Google Maps)'],
    'map_privacy'     => ['Hours & contact', 'Note under map button', 'line', 'Google kan cookies plaatsen zodra de kaart wordt geladen.', 'Google may set cookies once the map is loaded.', 'Google może zapisać pliki cookie po załadowaniu mapy.'],

    // ---------- Days ----------
    'day_1' => ['Days of the week', 'Monday', 'line', 'Maandag', 'Monday', 'Poniedziałek'],
    'day_2' => ['Days of the week', 'Tuesday', 'line', 'Dinsdag', 'Tuesday', 'Wtorek'],
    'day_3' => ['Days of the week', 'Wednesday', 'line', 'Woensdag', 'Wednesday', 'Środa'],
    'day_4' => ['Days of the week', 'Thursday', 'line', 'Donderdag', 'Thursday', 'Czwartek'],
    'day_5' => ['Days of the week', 'Friday', 'line', 'Vrijdag', 'Friday', 'Piątek'],
    'day_6' => ['Days of the week', 'Saturday', 'line', 'Zaterdag', 'Saturday', 'Sobota'],
    'day_7' => ['Days of the week', 'Sunday', 'line', 'Zondag', 'Sunday', 'Niedziela'],

    // ---------- Announcement ----------
    'announcement' => ['Announcement bar', 'Text in the bar at the top (switch it on under Settings)', 'area',
        'Welkom op mijn nieuwe website!',
        'Welcome to my new website!',
        'Witaj na mojej nowej stronie!'],

    // ---------- Footer ----------
    'footer_text' => ['Footer', 'Short text in the footer', 'area',
        'Luxe haarstyling met een persoonlijke aanpak.',
        'Luxury hair styling with a personal approach.',
        'Luksusowa stylizacja włosów z indywidualnym podejściem.'],
    'footer_menu' => ['Footer', 'Column title: menu', 'line', 'Menu', 'Menu', 'Menu'],
    'footer_visit' => ['Footer', 'Column title: visit', 'line', 'Bezoek', 'Visit', 'Odwiedź'],
];
