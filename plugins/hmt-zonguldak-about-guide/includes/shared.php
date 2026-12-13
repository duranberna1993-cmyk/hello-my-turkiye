<?php
if (!defined('ABSPATH')) { exit; }

/**
 * 81 il ortak şehir hakkında metinleri (tek merkez, PART 3A/3B pattern).
 * Şehir JSON'u geçerliyse ortak metin devre dışı kalmaz: önce şehir, sonra merkezî shared, en son onaylı literal.
 */
function hmta_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/about/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

function hmta_pick($val, $lang = 'tr') {
    if (is_string($val)) { return $val; }
    if (is_array($val)) {
        if (isset($val[$lang]) && is_string($val[$lang])) { return $val[$lang]; }
        if (isset($val['tr']) && is_string($val['tr'])) { return $val['tr']; }
        if (isset($val['en']) && is_string($val['en'])) { return $val['en']; }
    }
    return '';
}

function hmta_safe_url($url) {
    if (!is_string($url)) { return ''; }
    $url = trim($url);
    if ($url === '') { return ''; }
    if ($url[0] === '#' || $url[0] === '/' || strpos($url, '?') === 0) { return $url; }
    if (preg_match('~^https?://~i', $url)) { return $url; }
    return '';
}

function hmta_central_photos($city = 'zonguldak', $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $out = array();
    if ($city === '' || $city === 'zonguldak') {
        $zng = array(
            'hakkinda-port' => array('hmt-tarih-zonguldak-liman-dosseman.jpg', 'Zonguldak limanı ve sanayi mirası kıyısı'),
            'hakkinda-madenci' => array('hmt-tarih-madenci-aniti-hero-dosseman.jpg', 'Zonguldak Madenciler Anıtı'),
            'hakkinda-filyos' => array('hmt-zonguldak-filyos-korfezi-makalp.jpg', 'Filyos koyu kıyı yerleşimi'),
            'hakkinda-eregli' => array('hmt-zonguldak-eregli-sahil-panorama-ccby-sa4.jpg', 'Karadeniz Ereğli kıyısı panoraması'),
            'hakkinda-devrek' => array('hmt-zonguldak-devrek-bastonu-gercek-vikicizer-scaled.jpg', 'Devrek bastonu üretimi'),
        );
        foreach ($zng as $identity => $p) {
            $out[] = array('identity' => $identity, 'src' => hmta_media_url($p[0]), 'alt' => $p[1]);
        }
        return $out;
    }
    $data = hmta_shared_data($city);
    if (!is_array($data)) { return $out; }
    foreach (array('section_intro' => 'giris-ozel', 'section_history' => 'tarih-ozel', 'section_culture' => 'kultur-ozel') as $sec => $ident) {
        $u = hmta_safe_url($data[$sec]['feature']['photo_url'] ?? '');
        if ($u === '') { continue; }
        $out[] = array('identity' => 'hakkinda-' . $ident, 'src' => $u, 'alt' => hmta_pick($data[$sec]['feature']['photo_alt'] ?? '', 'tr'));
    }
    foreach ((array) ($data['section_geography']['photo_strip'] ?? array()) as $ps) {
        if (!is_array($ps)) { continue; }
        $psid = sanitize_key((string) ($ps['id'] ?? ''));
        $u = hmta_safe_url($ps['photo_url'] ?? '');
        if ($psid === '' || $u === '') { continue; }
        $out[] = array('identity' => 'hakkinda-serit-' . $psid, 'src' => $u, 'alt' => hmta_pick($ps['photo_alt'] ?? '', 'tr'));
    }
    return $out;
}

function hmta_shared_data($city) {
    $city = sanitize_key((string) $city);
    if ($city === '' || $city === 'zonguldak') { return null; }
    static $cache = array();
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    $path = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/about/' . $city . '.json';
    if (!is_readable($path)) {
        $cache[$city] = null;
        return null;
    }
    $raw = file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $cache[$city] = (is_array($decoded) && !empty($decoded['section_A_hero'])) ? $decoded : null;
    return $cache[$city];
}

function hmta_city_display_name($data, $city, $lang = 'tr') {
    $name = hmta_pick($data['meta']['city_name'] ?? '', $lang);
    if ($name !== '') { return $name; }
    return ucfirst((string) $city);
}

function hmta_shared_front($data, $city, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmta_shared_texts($lang);
    $city_name = hmta_city_display_name($data, $city, $lang);

    // 1. Hero
    $h = $data['section_A_hero'] ?? array();
    $photo = $h['background_photo'] ?? array();
    $cover_url = hmta_safe_url($photo['url'] ?? '');
    $cover_alt = hmta_pick($photo['alt'] ?? '', $lang);
    $eyebrow = hmta_pick($h['eyebrow'] ?? '', $lang);
    $title = hmta_pick($h['title'] ?? '', $lang);
    $desc = hmta_pick($h['description'] ?? '', $lang);

    $hero = '<section class="hmta-hero" aria-label="' . esc_attr($title) . '">';
    if ($cover_url !== '') {
        $hero .= '<img src="' . esc_url($cover_url) . '" alt="' . esc_attr($cover_alt) . '" width="1920" height="1280" fetchpriority="high" loading="eager" decoding="async">';
    }
    $hero .= '<span class="hmta-shade" aria-hidden="true"></span><div class="hmta-hero__text">';
    if ($eyebrow !== '') { $hero .= '<span class="hmta-hero__tag">' . esc_html($eyebrow) . '</span>'; }
    $hero .= '<h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p>';
    $actions = $h['actions'] ?? array();
    if (is_array($actions) && !empty($actions)) {
        $hero .= '<nav class="hmta-actions" aria-label="' . esc_attr($sh['hero_actions_aria'] ?? ($en ? 'Quick links' : 'Hızlı erişim')) . '">';
        foreach ($actions as $act) {
            $lbl = hmta_pick($act['label'] ?? '', $lang);
            $href = hmta_safe_url($act['href'] ?? '');
            $var = isset($act['variant']) ? sanitize_key($act['variant']) : '';
            if ($lbl === '' || $href === '') { continue; }
            $hero .= hmta_link($lbl, $href, $var === 'light' ? 'hmta-button hmta-button--light' : 'hmta-button');
        }
        $hero .= '</nav>';
    }
    $hero .= '</div></section>';

    // 2. Intro (#hmta-kisaca)
    $intro = '';
    $in = $data['section_intro'] ?? array();
    if (!empty($in) && is_array($in)) {
        $intro .= '<section class="hmta-section" id="hmta-kisaca">' . hmta_heading(hmta_pick($in['kicker'] ?? '', $lang), hmta_pick($in['title'] ?? '', $lang), hmta_pick($in['description'] ?? '', $lang), 'lighthouse');
        if (!empty($in['facts']) && is_array($in['facts'])) {
            $intro .= '<div class="hmta-facts">';
            foreach ($in['facts'] as $f) {
                $intro .= '<div class="hmta-fact"><strong>' . esc_html(hmta_pick($f['value'] ?? '', $lang)) . '</strong><span>' . esc_html(hmta_pick($f['label'] ?? '', $lang)) . '</span></div>';
            }
            $intro .= '</div>';
        }
        if (!empty($in['feature']) && is_array($in['feature'])) {
            $ft = $in['feature'];
            $furl = hmta_safe_url($ft['link_url'] ?? '');
            $flbl = hmta_pick($ft['link_label'] ?? '', $lang);
            $fpurl = hmta_safe_url($ft['photo_url'] ?? '');
            $fpalt = hmta_pick($ft['photo_alt'] ?? '', $lang);
            $intro .= '<div class="hmta-feature"><div><span class="hmta-overline">' . esc_html(hmta_pick($ft['kicker'] ?? '', $lang)) . '</span><h3>' . esc_html(hmta_pick($ft['title'] ?? '', $lang)) . '</h3>';
            foreach ((array) ($ft['paragraphs'] ?? array()) as $p) {
                $intro .= '<p>' . esc_html(hmta_pick($p, $lang)) . '</p>';
            }
            if ($furl !== '' && $flbl !== '') { $intro .= hmta_link($flbl, $furl); }
            $intro .= '</div>';
            if ($fpurl !== '') {
                $intro .= hmta_photo($fpurl, $fpalt, 'giris-ozel', '', '', $city);
            }
            $intro .= '</div>';
        }
        $intro .= '</section>';
    }

    // 3. History (#hmta-tarih)
    $history = '';
    $hi = $data['section_history'] ?? array();
    if (!empty($hi) && is_array($hi)) {
        $history .= '<section class="hmta-section" id="hmta-tarih">' . hmta_heading(hmta_pick($hi['kicker'] ?? '', $lang), hmta_pick($hi['title'] ?? '', $lang), hmta_pick($hi['description'] ?? '', $lang), 'mine');
        if (!empty($hi['events']) && is_array($hi['events'])) {
            $history .= '<div class="hmta-history-grid">';
            foreach ($hi['events'] as $ev) {
                $history .= '<article class="hmta-timeline"><span>' . esc_html(hmta_pick($ev['period'] ?? '', $lang)) . '</span><h3>' . esc_html(hmta_pick($ev['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmta_pick($ev['description'] ?? '', $lang)) . '</p></article>';
            }
            $history .= '</div>';
        }
        if (!empty($hi['feature']) && is_array($hi['feature'])) {
            $ft = $hi['feature'];
            $furl = hmta_safe_url($ft['link_url'] ?? '');
            $flbl = hmta_pick($ft['link_label'] ?? '', $lang);
            $fpurl = hmta_safe_url($ft['photo_url'] ?? '');
            $fpalt = hmta_pick($ft['photo_alt'] ?? '', $lang);
            $history .= '<div class="hmta-feature' . ($fpurl !== '' ? ' hmta-feature--reverse' : '') . '">';
            if ($fpurl !== '') { $history .= hmta_photo($fpurl, $fpalt, 'tarih-ozel', '', '', $city); }
            $history .= '<div><span class="hmta-overline">' . esc_html(hmta_pick($ft['kicker'] ?? '', $lang)) . '</span><h3>' . esc_html(hmta_pick($ft['title'] ?? '', $lang)) . '</h3>';
            foreach ((array) ($ft['paragraphs'] ?? array()) as $p) {
                $history .= '<p>' . esc_html(hmta_pick($p, $lang)) . '</p>';
            }
            if ($furl !== '' && $flbl !== '') { $history .= hmta_link($flbl, $furl); }
            $history .= '</div></div>';
        }
        $history .= '</section>';
    }

    // 4. Geography (#hmta-cografya)
    $geography = '';
    $ge = $data['section_geography'] ?? array();
    if (!empty($ge) && is_array($ge)) {
        $geography .= '<section class="hmta-section" id="hmta-cografya">' . hmta_heading(hmta_pick($ge['kicker'] ?? '', $lang), hmta_pick($ge['title'] ?? '', $lang), hmta_pick($ge['description'] ?? '', $lang), 'leaf');
        if (!empty($ge['cards']) && is_array($ge['cards'])) {
            $geography .= '<div class="hmta-grid hmta-grid--three">';
            foreach ($ge['cards'] as $c) {
                $geography .= hmta_card($c['icon'] ?? 'waves', hmta_pick($c['title'] ?? '', $lang), hmta_pick($c['description'] ?? '', $lang), hmta_safe_url($c['url'] ?? ''), hmta_pick($c['label'] ?? '', $lang));
            }
            $geography .= '</div>';
        }
        if (!empty($ge['photo_strip']) && is_array($ge['photo_strip'])) {
            $geography .= '<div class="hmta-photo-strip">';
            foreach ($ge['photo_strip'] as $ps) {
                $psurl = hmta_safe_url($ps['photo_url'] ?? '');
                if ($psurl !== '') {
                    $psid = sanitize_key((string) ($ps['id'] ?? ''));
                    $geography .= hmta_photo($psurl, hmta_pick($ps['photo_alt'] ?? '', $lang), $psid !== '' ? 'serit-' . $psid : '', hmta_pick($ps['photo_caption'] ?? '', $lang), '', $city);
                }
            }
            $geography .= '</div>';
        }
        $geography .= '</section>';
    }

    // 5. Districts (#hmta-ilceler)
    $districts = '';
    $ds = $data['section_districts'] ?? array();
    if (!empty($ds['items']) && is_array($ds['items']) && empty($ds['use_central'])) {
        $districts .= '<section class="hmta-section" id="hmta-ilceler">' . hmta_heading(hmta_pick($ds['kicker'] ?? '', $lang), hmta_pick($ds['title'] ?? '', $lang), hmta_pick($ds['description'] ?? '', $lang), 'compass') . '<div class="hmta-grid hmta-grid--four">';
        foreach ($ds['items'] as $i => $d) {
            $districts .= '<article class="hmta-district"><span class="hmta-number">' . sprintf('%02d', $i + 1) . '</span><h3>' . esc_html(hmta_pick($d['name'] ?? '', $lang)) . '</h3><p>' . esc_html(hmta_pick($d['description'] ?? '', $lang)) . '</p></article>';
        }
        $districts .= '</div></section>';
    }

    // 6. Culture (#hmta-kultur)
    $culture = '';
    $cu = $data['section_culture'] ?? array();
    if (!empty($cu) && is_array($cu)) {
        $culture .= '<section class="hmta-section" id="hmta-kultur">' . hmta_heading(hmta_pick($cu['kicker'] ?? '', $lang), hmta_pick($cu['title'] ?? '', $lang), hmta_pick($cu['description'] ?? '', $lang), 'baston');
        if (!empty($cu['feature']) && is_array($cu['feature'])) {
            $ft = $cu['feature'];
            $furl = hmta_safe_url($ft['link_url'] ?? '');
            $flbl = hmta_pick($ft['link_label'] ?? '', $lang);
            $fpurl = hmta_safe_url($ft['photo_url'] ?? '');
            $fpalt = hmta_pick($ft['photo_alt'] ?? '', $lang);
            $culture .= '<div class="hmta-feature"' . ($fpurl === '' ? ' style="grid-template-columns:1fr"' : '') . '><div><span class="hmta-overline">' . esc_html(hmta_pick($ft['kicker'] ?? '', $lang)) . '</span><h3>' . esc_html(hmta_pick($ft['title'] ?? '', $lang)) . '</h3>';
            foreach ((array) ($ft['paragraphs'] ?? array()) as $p) {
                $culture .= '<p>' . esc_html(hmta_pick($p, $lang)) . '</p>';
            }
            if ($furl !== '' && $flbl !== '') { $culture .= hmta_link($flbl, $furl); }
            $culture .= '</div>';
            if ($fpurl !== '') { $culture .= hmta_photo($fpurl, $fpalt, 'kultur-ozel', '', '', $city); }
            $culture .= '</div>';
        }
        if (!empty($cu['cards']) && is_array($cu['cards'])) {
            $culture .= '<div class="hmta-grid hmta-grid--two">';
            foreach ($cu['cards'] as $c) {
                $culture .= hmta_card($c['icon'] ?? 'waves', hmta_pick($c['title'] ?? '', $lang), hmta_pick($c['description'] ?? '', $lang), hmta_safe_url($c['url'] ?? ''), hmta_pick($c['label'] ?? '', $lang));
            }
            $culture .= '</div>';
        }
        $culture .= '</section>';
    }

    // 7. Daily Life (#hmta-yasam)
    $daily = '';
    $dy = $data['section_daily'] ?? array();
    if (!empty($dy['cards']) && is_array($dy['cards'])) {
        $daily .= '<section class="hmta-section" id="hmta-yasam">' . hmta_heading(hmta_pick($dy['kicker'] ?? '', $lang), hmta_pick($dy['title'] ?? '', $lang), hmta_pick($dy['description'] ?? '', $lang), 'factory') . '<div class="hmta-grid hmta-grid--two">';
        foreach ($dy['cards'] as $c) {
            $daily .= hmta_card($c['icon'] ?? 'compass', hmta_pick($c['title'] ?? '', $lang), hmta_pick($c['description'] ?? '', $lang), hmta_safe_url($c['url'] ?? ''), hmta_pick($c['label'] ?? '', $lang));
        }
        $daily .= '</div></section>';
    }

    // 8. FAQ (#hmta-sorular)
    $faq = '';
    $fq = $data['section_faq'] ?? array();
    if (!empty($fq['cards']) && is_array($fq['cards'])) {
        $faq .= '<section class="hmta-section" id="hmta-sorular">' . hmta_heading(hmta_pick($fq['kicker'] ?? '', $lang), hmta_pick($fq['title'] ?? '', $lang), hmta_pick($fq['description'] ?? '', $lang), 'compass') . '<div class="hmta-grid hmta-grid--two">';
        foreach ($fq['cards'] as $c) {
            $faq .= '<article class="hmta-answer"><h3>' . esc_html(hmta_pick($c['question'] ?? '', $lang)) . '</h3><p>' . esc_html(hmta_pick($c['answer'] ?? '', $lang)) . '</p></article>';
        }
        $faq .= '</div></section>';
    }

    return array(
        'lead'     => $hero . $intro . $history . $geography,
        'trailing' => $districts . $culture . $daily . $faq,
    );
}

function hmta_shared_banner($data, $city, $position, $lang = 'tr') {
    $position = ($position === 'bottom') ? 'bottom' : 'top';
    $lang = ($lang === 'en') ? 'en' : 'tr';
    if (class_exists('HMT_Central_Banner') && method_exists('HMT_Central_Banner', 'render')) {
        $rendered = HMT_Central_Banner::render($city, 'about', $position, $lang);
        if (is_string($rendered) && trim($rendered) !== '') {
            if (!($lang === 'en' && strpos($rendered, 'Yerel İşletme Seçkisi') !== false)) {
                return '<div class="hmtcb-topic-placement" data-hmtcb-topic="about" data-hmtcb-placement="' . esc_attr($position) . '">' . $rendered . '</div>';
            }
        }
    }
    $d = $data['section_D_local_business_selection_top'] ?? array();
    $cards = $d['cards'] ?? array();
    if (!is_array($cards) || empty($cards)) { return ''; }
    $en = ($lang === 'en');
    $sh = hmta_shared_texts($lang);
    $kicker = hmta_pick($d['eyebrow'] ?? '', $lang);
    $title = hmta_pick($d['title'] ?? '', $lang);
    $desc = hmta_pick($d['description'] ?? '', $lang);
    $contact = home_url($en ? '/en/contact-us/' : '/iletisim/');
    $out = '<div class="hmtcb-topic-placement" data-hmtcb-topic="about" data-hmtcb-placement="' . esc_attr($position) . '">';
    $out .= '<section class="hmtcb-zone hmtcb-zone--' . esc_attr($position) . '" data-hmtcb-position="' . esc_attr($position) . '" aria-label="' . esc_attr($title) . '">';
    $out .= '<div class="hmtcb-zone-head"><span>' . esc_html($kicker) . '</span><h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p></div>';
    $out .= '<div class="hmtcb-grid">';
    foreach (array_slice($cards, 0, 3) as $card) {
        $ribbon = hmta_pick($card['ribbon'] ?? '', $lang);
        $heading = hmta_pick($card['heading'] ?? '', $lang);
        $text = hmta_pick($card['text'] ?? '', $lang);
        $btn = hmta_pick($card['button'] ?? ($sh['banner_button'] ?? ($en ? 'Learn More' : 'Bilgi Al')), $lang);
        $out .= '<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">' . esc_html($ribbon) . '</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>' . esc_html($heading) . '</h3><p>' . esc_html($text) . '</p><a class="hmtcb-link" href="' . esc_url($contact) . '">' . esc_html($btn) . '</a></div></article>';
    }
    $out .= '</div></section></div>';
    return $out;
}

/**
 * Ortak şehir ana sayfa galerisi: Hakkında verisindeki doğrulanmış
 * fotoğraflar (photo_strip kalıcı id'leri + bölüm feature görselleri).
 * Zonguldak hariçtir; onun onaylı özgün galeri çizimleri korunur.
 */
function hmta_city_gallery_photos($city, $lang = 'tr') {
    $city = sanitize_key((string) $city);
    if ($city === '' || $city === 'zonguldak') { return array(); }
    $data = hmta_shared_data($city);
    if (!is_array($data)) { return array(); }
    $out = array();
    $seen = array();
    foreach ((array) ($data['section_geography']['photo_strip'] ?? array()) as $ps) {
        if (!is_array($ps)) { continue; }
        $psid = sanitize_key((string) ($ps['id'] ?? ''));
        $u = hmta_safe_url($ps['photo_url'] ?? '');
        if ($psid === '' || $u === '' || isset($seen[$psid])) { continue; }
        $seen[$psid] = 1;
        $out[] = array('id' => $psid, 'src' => $u, 'caption' => hmta_pick($ps['photo_caption'] ?? '', $lang), 'alt' => hmta_pick($ps['photo_alt'] ?? '', $lang));
    }
    foreach (array('section_intro' => 'hakkinda-giris-ozel', 'section_history' => 'hakkinda-tarih-ozel', 'section_culture' => 'hakkinda-kultur-ozel') as $sec => $ident) {
        $f = is_array($data[$sec]['feature'] ?? null) ? $data[$sec]['feature'] : array();
        $u = hmta_safe_url($f['photo_url'] ?? '');
        if ($u === '' || isset($seen[$ident])) { continue; }
        $seen[$ident] = 1;
        $out[] = array('id' => $ident, 'src' => $u, 'caption' => hmta_pick($data[$sec]['title'] ?? '', $lang), 'alt' => hmta_pick($f['photo_alt'] ?? '', $lang));
    }
    return $out;
}

add_filter('hmt_integrated_city_profile', function ($intro, $city, $lang) {
    if (!is_array($intro) || !empty($intro['gallery'])) { return $intro; }
    $photos = hmta_city_gallery_photos($city, (string) $lang);
    if ($photos) { $intro['gallery'] = array_slice($photos, 0, 3); }
    return $intro;
}, 90, 3);
