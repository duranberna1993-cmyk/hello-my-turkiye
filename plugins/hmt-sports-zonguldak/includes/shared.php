<?php
if (!defined('ABSPATH')) { exit; }

/**
 * 81 il ortak spor metinleri (tek merkez, PART 3A/3B pattern).
 * Şehir JSON'u geçerliyse ortak metin devre dışı kalmaz: önce şehir, sonra merkezî shared, en son onaylı literal.
 */
function hmts_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/sports/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

function hmts_pick($val, $lang = 'tr') {
    if (is_string($val)) { return $val; }
    if (is_array($val)) {
        if (isset($val[$lang]) && is_string($val[$lang])) { return $val[$lang]; }
        if (isset($val['tr']) && is_string($val['tr'])) { return $val['tr']; }
        if (isset($val['en']) && is_string($val['en'])) { return $val['en']; }
    }
    return '';
}

function hmts_safe_url($url) {
    if (!is_string($url)) { return ''; }
    $url = trim($url);
    if ($url === '') { return ''; }
    if ($url[0] === '#' || $url[0] === '/' || strpos($url, '?') === 0) { return $url; }
    if (preg_match('~^https?://~i', $url)) { return $url; }
    return '';
}

function hmts_editorial_photo($url, $city, $identity) {
    if (!is_string($url) || $url === '' || !function_exists('hmt_dc_cm_editorial_context') || !function_exists('hmt_dc_cm_editorial_key')) { return $url; }
    $context = hmt_dc_cm_editorial_context('sports', $identity, 0, array('city' => sanitize_key((string) $city), 'topic' => 'sports', 'size' => 'large', 'mode' => 'id'));
    if (hmt_dc_cm_editorial_key($context) === '') { return $url; }
    $id = (int) apply_filters('hmt_editorial_image_id', 0, $context);
    if ($id > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($id)) {
        $src = wp_get_attachment_image_url($id, 'large');
        if (is_string($src) && $src !== '') { return $src; }
    }
    return $url;
}

function hmts_central_photos($city = 'zonguldak', $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $out = array();
    if ($city === '' || $city === 'zonguldak') {
        $out[] = array('identity' => 'spor-tesis-beun-havuz', 'src' => content_url('/uploads/2026/11/hmt-beun-yuzme-havuzu-resmi-gorsel.png'), 'alt' => 'Zonguldak Bülent Ecevit Üniversitesi kapalı yüzme havuzu');
        $out[] = array('identity' => 'spor-tesis-erdemir-salonu', 'src' => content_url('/uploads/2026/11/hmt-zonguldak-eregli-erdemir-spor-salonu-gercek-commons.jpg'), 'alt' => 'Erdemir Spor Salonu basketbol karşılaşması');
        $out[] = array('identity' => 'spor-doga-guluc', 'src' => 'https://www.guluc.bel.tr/portal/uploads/images/202510/image_750x415_68fc99071056e.jpg', 'alt' => 'Gülüç kano-kürek etkinliği');
        return $out;
    }
    $data = hmts_shared_data($city);
    if (!is_array($data)) { return $out; }
    foreach ((array) ($data['section_facilities']['cards'] ?? array()) as $c) {
        if (!is_array($c)) { continue; }
        $identity = sanitize_key((string) ($c['id'] ?? ''));
        $u = hmts_safe_url($c['photo_url'] ?? '');
        if ($identity === '' || $u === '') { continue; }
        $out[] = array('identity' => $identity, 'src' => $u, 'alt' => hmts_pick($c['photo_alt'] ?? '', 'tr'));
    }
    $o = hmts_safe_url($data['section_outdoors']['photo_url'] ?? '');
    if ($o !== '') { $out[] = array('identity' => 'spor-doga', 'src' => $o, 'alt' => hmts_pick($data['section_outdoors']['photo_alt'] ?? '', 'tr')); }
    return $out;
}

function hmts_shared_data($city) {
    $city = sanitize_key((string) $city);
    if ($city === '' || $city === 'zonguldak') { return null; }
    static $cache = array();
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    $path = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/sports/' . $city . '.json';
    if (!is_readable($path)) {
        $cache[$city] = null;
        return null;
    }
    $raw = file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $cache[$city] = (is_array($decoded) && !empty($decoded['section_A_hero'])) ? $decoded : null;
    return $cache[$city];
}

function hmts_city_display_name($data, $city, $lang = 'tr') {
    $name = hmts_pick($data['meta']['city_name'] ?? '', $lang);
    if ($name !== '') { return $name; }
    return ucfirst((string) $city);
}

function hmts_shared_front($data, $city, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmts_shared_texts($lang);
    $city_name = hmts_city_display_name($data, $city, $lang);

    // 1. Hero
    $h = $data['section_A_hero'] ?? array();
    $photo = $h['background_photo'] ?? array();
    $img = hmts_safe_url($photo['url'] ?? '');
    $img_alt = hmts_pick($photo['alt'] ?? '', $lang);
    $eyebrow = hmts_pick($h['eyebrow'] ?? '', $lang);
    $title = hmts_pick($h['title'] ?? '', $lang);
    $desc = hmts_pick($h['description'] ?? '', $lang);

    $hero = '<section class="hmts-hero" aria-label="' . esc_attr($title) . '">';
    if ($img !== '') {
        $hero .= '<img class="hmts-hero-img" src="' . esc_url($img) . '" width="1600" height="900" loading="eager" decoding="async" fetchpriority="high" alt="' . esc_attr($img_alt) . '">';
    }
    $hero .= '<div class="hmts-hero-shade" aria-hidden="true"></div><div class="hmts-hero-text">';
    if ($eyebrow !== '') { $hero .= '<span class="hmts-eyebrow">' . esc_html($eyebrow) . '</span>'; }
    $hero .= '<h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p>';
    $actions = $h['actions'] ?? array();
    if (is_array($actions) && !empty($actions)) {
        $hero .= '<nav class="hmts-hero-actions" aria-label="' . esc_attr($sh['hero_actions_aria'] ?? ($en ? 'Sports guide quick links' : 'Spor rehberi hızlı erişim')) . '">';
        foreach ($actions as $act) {
            $lbl = hmts_pick($act['label'] ?? '', $lang);
            $href = hmts_safe_url($act['href'] ?? '');
            $var = isset($act['variant']) ? sanitize_key($act['variant']) : '';
            if ($lbl === '' || $href === '') { continue; }
            $hero .= hmts_link($lbl, $href, $var === 'light' ? 'hmts-btn hmts-btn--light' : 'hmts-btn');
        }
        $hero .= '</nav>';
    }
    $hero .= '</div></section>';

    $render_tiles = function ($sec, $id, $aria, $grid_cls) use ($lang, $en) {
        if (empty($sec['cards']) || !is_array($sec['cards'])) { return ''; }
        $out = '<section class="hmts-section" id="' . esc_attr($id) . '" aria-label="' . esc_attr($aria) . '">';
        $out .= hmts_heading(hmts_pick($sec['kicker'] ?? '', $lang), hmts_pick($sec['title'] ?? '', $lang), hmts_pick($sec['description'] ?? '', $lang));
        $out .= '<div class="hmts-grid ' . esc_attr($grid_cls) . '">';
        foreach ($sec['cards'] as $i => $c) {
            $row = array(
                isset($c['icon']) ? (string) $c['icon'] : 'ball',
                hmts_pick($c['title'] ?? '', $lang),
                hmts_pick($c['description'] ?? '', $lang),
                hmts_safe_url($c['url'] ?? ''),
                hmts_pick($c['label'] ?? ($sh['card_btn'] ?? ($en ? 'Learn more' : 'Bilgi al')), $lang),
            );
            $out .= hmts_tile($row, $i);
        }
        $out .= '</div>';
        if (!empty($sec['hint']) && is_array($sec['hint'])) {
            $hl = hmts_pick($sec['hint']['label'] ?? '', $lang);
            $ht = hmts_pick($sec['hint']['text'] ?? '', $lang);
            if ($ht !== '') {
                $out .= '<div class="hmts-hint"><strong>' . esc_html($hl) . '</strong> ' . esc_html($ht) . '</div>';
            }
        }
        return $out . '</section>';
    };

    $branches = $render_tiles($data['section_branches'] ?? array(), 'hmts-branslar', isset($sh['branches_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['branches_aria']) : ($city_name . ($en ? ' sports' : ' spor branşları')), 'hmts-grid--four');
    $courses  = $render_tiles($data['section_courses'] ?? array(), 'kurslar', $sh['courses_aria'] ?? ($en ? 'Free sports schools and courses' : 'Ücretsiz spor okulları ve başvurular'), 'hmts-grid--three');

    // Facilities
    $facilities = '';
    $fac = $data['section_facilities'] ?? array();
    if (!empty($fac['cards']) && is_array($fac['cards'])) {
        $facilities .= '<section class="hmts-section" id="tesisler" aria-label="' . esc_attr(isset($sh['facilities_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['facilities_aria']) : ($city_name . ($en ? ' sports facilities' : ' spor tesisleri'))) . '">';
        $facilities .= hmts_heading(hmts_pick($fac['kicker'] ?? '', $lang), hmts_pick($fac['title'] ?? '', $lang), hmts_pick($fac['description'] ?? '', $lang));
        $facilities .= '<div class="hmts-grid hmts-grid--two hmts-facilities-grid">';
        foreach ($fac['cards'] as $c) {
            $purl = hmts_editorial_photo(hmts_safe_url($c['photo_url'] ?? ''), $city, sanitize_key((string) ($c['id'] ?? '')));
            $palt = hmts_pick($c['photo_alt'] ?? '', $lang);
            $icon = isset($c['icon']) ? (string) $c['icon'] : 'stadium';
            $band = hmts_pick($c['band'] ?? '', $lang);
            $loc  = hmts_pick($c['location'] ?? '', $lang);
            $ctitle = hmts_pick($c['title'] ?? '', $lang);
            $cdesc  = hmts_pick($c['description'] ?? '', $lang);
            $curl   = hmts_safe_url($c['url'] ?? '');
            $clbl   = hmts_pick($c['label'] ?? ($sh['card_btn2'] ?? ($en ? 'Details' : 'Bilgi al')), $lang);
            $facilities .= '<article class="hmts-facility">';
            if ($purl !== '') {
                $facilities .= '<div class="hmts-facility-photo"><img src="' . esc_url($purl) . '" loading="lazy" decoding="async" alt="' . esc_attr($palt) . '" width="1200" height="700">';
                $cred = hmts_pick($c['photo_credit'] ?? '', $lang);
                $cred_url = hmts_safe_url($c['photo_credit_url'] ?? '');
                if ($cred !== '') {
                    $svg = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M12 11v6M12 7.5h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
                    $body = $cred_url !== '' ? '<a href="' . esc_url($cred_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($cred) . '</a>' : esc_html($cred);
                    $facilities .= '<details class="hmts-photo-info"><summary aria-label="' . esc_attr($sh['photo_info_aria'] ?? ($en ? 'Image source information' : 'Görsel kaynak bilgisi')) . '">' . $svg . '</summary><div class="hmts-photo-info-pop">' . $body . '</div></details>';
                }
                $facilities .= '</div>';
            } else {
                $facilities .= '<div class="hmts-facility-band">' . hmts_icon_svg($icon) . '<span>' . esc_html($band) . '</span></div>';
            }
            $facilities .= '<div class="hmts-facility-body"><span class="hmts-location">' . esc_html($loc) . '</span><h3>' . esc_html($ctitle) . '</h3><p>' . esc_html($cdesc) . '</p>';
            if ($curl !== '') { $facilities .= hmts_link($clbl, $curl); }
            $facilities .= '</div></article>';
        }
        $facilities .= '</div></section>';
    }

    $university = $render_tiles($data['section_university'] ?? array(), 'hmts-universite', $sh['university_aria'] ?? ($en ? 'University and youth sports' : 'Üniversite ve gençlik sporu'), 'hmts-grid--three');

    // Clubs + Story
    $clubs = '';
    $cl = $data['section_clubs'] ?? array();
    if (!empty($cl['cards']) && is_array($cl['cards'])) {
        $clubs .= '<section class="hmts-section" id="hmts-kulupler" aria-label="' . esc_attr(isset($sh['clubs_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['clubs_aria']) : ($city_name . ($en ? ' sports clubs' : ' spor kulüpleri'))) . '">';
        $clubs .= hmts_heading(hmts_pick($cl['kicker'] ?? '', $lang), hmts_pick($cl['title'] ?? '', $lang), hmts_pick($cl['description'] ?? '', $lang));
        $clubs .= '<div class="hmts-grid hmts-grid--three">';
        foreach ($cl['cards'] as $i => $c) {
            $clubs .= hmts_tile(array($c['icon'] ?? 'trophy', hmts_pick($c['title'] ?? '', $lang), hmts_pick($c['description'] ?? '', $lang), hmts_safe_url($c['url'] ?? ''), hmts_pick($c['label'] ?? '', $lang)), $i);
        }
        $clubs .= '</div>';
        if (!empty($cl['story']) && is_array($cl['story'])) {
            $st = $cl['story'];
            $surl = hmts_safe_url($st['url'] ?? '');
            $slbl = hmts_pick($st['label'] ?? '', $lang);
            $clubs .= '<aside class="hmts-story">' . hmts_icon_svg('trophy') . '<div><span class="hmts-kicker">' . esc_html(hmts_pick($st['kicker'] ?? '', $lang)) . '</span><h3>' . esc_html(hmts_pick($st['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmts_pick($st['description'] ?? '', $lang)) . '</p></div>';
            if ($surl !== '' && $slbl !== '') { $clubs .= hmts_link($slbl, $surl); }
            $clubs .= '</aside>';
        }
        $clubs .= '</section>';
    }

    $fixtures     = $render_tiles($data['section_fixtures'] ?? array(), 'fikstur', $sh['fixtures_aria'] ?? ($en ? 'Matches and fixtures' : 'Maç fikstürleri'), 'hmts-grid--three');
    $outdoors_raw = $data['section_outdoors'] ?? array();
    $outdoors     = $render_tiles($outdoors_raw, 'hmts-doga', $sh['outdoors_aria'] ?? ($en ? 'Outdoor and water sports' : 'Su ve doğa sporları'), 'hmts-grid--two');
    $out_photo    = hmts_editorial_photo(hmts_safe_url($outdoors_raw['photo_url'] ?? ''), $city, 'spor-doga');
    if ($outdoors !== '' && $out_photo !== '') {
        $out_alt = hmts_pick($outdoors_raw['photo_alt'] ?? '', $lang);
        $out_cap = hmts_pick($outdoors_raw['photo_caption'] ?? '', $lang);
        $out_fig = '<figure class="hmts-nature-photo"><img loading="lazy" decoding="async" width="750" height="415" src="' . esc_url($out_photo) . '" alt="' . esc_attr($out_alt) . '">';
        if ($out_cap !== '') { $out_fig .= '<figcaption>' . esc_html($out_cap) . '</figcaption>'; }
        $out_fig .= '</figure>';
        $outdoors = preg_replace('~</section>$~', $out_fig . '</section>', $outdoors, 1);
    }
    $applications = $render_tiles($data['section_applications'] ?? array(), 'basvurular', $sh['applications_aria'] ?? ($en ? 'Quick applications' : 'Hızlı başvurular'), 'hmts-grid--two');

    // FAQ
    $faq = '';
    $fq = $data['section_faq'] ?? array();
    if (!empty($fq['cards']) && is_array($fq['cards'])) {
        $faq .= '<section class="hmts-section" id="hmts-sorular" aria-label="' . esc_attr($sh['faq_aria'] ?? ($en ? 'Sports FAQ' : 'Spor rehberi soruları')) . '">';
        $faq .= hmts_heading(hmts_pick($fq['kicker'] ?? '', $lang), hmts_pick($fq['title'] ?? '', $lang), hmts_pick($fq['description'] ?? '', $lang));
        $faq .= '<div class="hmts-grid hmts-grid--two">';
        foreach ($fq['cards'] as $i => $c) {
            $furl = hmts_safe_url($c['url'] ?? '');
            $flbl = hmts_pick($c['label'] ?? '', $lang);
            $faq .= '<article class="hmts-answer"><span class="hmts-answer-index">' . sprintf('%02d', $i + 1) . '</span><h3>' . esc_html(hmts_pick($c['question'] ?? '', $lang)) . '</h3><p>' . esc_html(hmts_pick($c['answer'] ?? '', $lang)) . '</p>';
            if ($furl !== '' && $flbl !== '') { $faq .= hmts_link($flbl, $furl); }
            $faq .= '</article>';
        }
        $faq .= '</div></section>';
    }

    // Districts
    $districts = '';
    $ds = $data['section_districts'] ?? array();
    if (!empty($ds['items']) && is_array($ds['items'])) {
        $total = count($ds['items']);
        $districts .= '<section class="hmts-section" id="hmts-ilceler" aria-label="' . esc_attr(isset($sh['districts_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['districts_aria']) : ($city_name . ($en ? ' districts' : ' ilçelerinde spor'))) . '">';
        $districts .= hmts_heading(hmts_pick($ds['kicker'] ?? '', $lang), hmts_pick($ds['title'] ?? '', $lang), hmts_pick($ds['description'] ?? '', $lang));
        $districts .= '<div class="hmts-grid hmts-grid--four">';
        foreach ($ds['items'] as $i => $d) {
            $durl = hmts_safe_url($d['url'] ?? '');
            $dlbl = hmts_pick($d['label'] ?? '', $lang);
            $districts .= '<article class="hmts-district">' . hmts_icon_svg($d['icon'] ?? 'stadium') . '<span class="hmts-district-no">' . sprintf('%02d / %02d', $i + 1, $total) . '</span><h3>' . esc_html(hmts_pick($d['name'] ?? '', $lang)) . '</h3><p>' . esc_html(hmts_pick($d['description'] ?? '', $lang)) . '</p>';
            if ($durl !== '' && $dlbl !== '') { $districts .= hmts_link($dlbl, $durl); }
            $districts .= '</article>';
        }
        $districts .= '</div></section>';
    }

    return array(
        'lead' => $hero . $branches . $courses,
        'body' => $facilities . $university . $clubs . $fixtures . $outdoors . $applications . $faq . $districts,
    );
}

function hmts_shared_banner($data, $city, $position, $lang = 'tr') {
    $position = ($position === 'bottom') ? 'bottom' : 'top';
    $lang = ($lang === 'en') ? 'en' : 'tr';
    if (class_exists('HMT_Central_Banner') && method_exists('HMT_Central_Banner', 'render')) {
        $rendered = HMT_Central_Banner::render($city, 'sports', $position, $lang);
        if (is_string($rendered) && trim($rendered) !== '') {
            if (!($lang === 'en' && strpos($rendered, 'Yerel İşletme Seçkisi') !== false)) {
                return '<div class="hmtcb-topic-placement" data-hmtcb-topic="sports" data-hmtcb-placement="' . esc_attr($position) . '">' . $rendered . '</div>';
            }
        }
    }
    $d = $data['section_D_local_business_selection_top'] ?? array();
    $cards = $d['cards'] ?? array();
    if (!is_array($cards) || empty($cards)) { return ''; }
    $en = ($lang === 'en');
    $sh = hmts_shared_texts($lang);
    $kicker = hmts_pick($d['eyebrow'] ?? '', $lang);
    $title = hmts_pick($d['title'] ?? '', $lang);
    $desc = hmts_pick($d['description'] ?? '', $lang);
    $contact = home_url($en ? '/en/contact-us/' : '/iletisim/');
    $out = '<div class="hmtcb-topic-placement" data-hmtcb-topic="sports" data-hmtcb-placement="' . esc_attr($position) . '">';
    $out .= '<section class="hmtcb-zone hmtcb-zone--' . esc_attr($position) . '" data-hmtcb-position="' . esc_attr($position) . '" aria-label="' . esc_attr($title) . '">';
    $out .= '<div class="hmtcb-zone-head"><span>' . esc_html($kicker) . '</span><h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p></div>';
    $out .= '<div class="hmtcb-grid">';
    foreach (array_slice($cards, 0, 3) as $card) {
        $ribbon = hmts_pick($card['ribbon'] ?? '', $lang);
        $heading = hmts_pick($card['heading'] ?? '', $lang);
        $text = hmts_pick($card['text'] ?? '', $lang);
        $btn = hmts_pick($card['button'] ?? ($sh['banner_button'] ?? ($en ? 'Learn More' : 'Bilgi Al')), $lang);
        $out .= '<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">' . esc_html($ribbon) . '</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>' . esc_html($heading) . '</h3><p>' . esc_html($text) . '</p><a class="hmtcb-link" href="' . esc_url($contact) . '">' . esc_html($btn) . '</a></div></article>';
    }
    $out .= '</div></section></div>';
    return $out;
}
