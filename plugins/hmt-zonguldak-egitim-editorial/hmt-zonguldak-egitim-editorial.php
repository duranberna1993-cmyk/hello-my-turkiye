<?php
/**
 * Plugin Name: HMT Zonguldak Eğitim — Editoryal İçerik Katmanı (81 İl Merkezî Eğitim Renderer)
 * Description: Zonguldak Türkçe ve İngilizce eğitim görünümünü korur; aynı onaylı hmtedu2 tasarımını merkezî JSON verisiyle tüm illerde (Bartın vb.) kullanır.
 * Version: 1.4.0
 * Author: Hello My Türkiye
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }

function hmtedu2_scope() {
    if (function_exists('hmt_g15_target_scope')) {
        return hmt_g15_target_scope('education');
    }
    return null;
}

function hmtedu2_is_target() {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {return false;}
    $scope = hmtedu2_scope();
    if (is_array($scope)) {
        if (!empty($scope['is_zonguldak'])) { return true; }
        $city = (string) ($scope['city'] ?? '');
        $lang = (string) ($scope['lang'] ?? 'tr');
        $data = hmtedu2_load_city_json($city);
        return is_array($data) && !empty($data[$lang]['sections']) && is_array($data[$lang]['sections']);
    }
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('education'); }
    if (!is_page(6984)) {return false;}
    if (empty($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) {return false;}
    return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'education';
}

function hmtedu2_is_shared_city() {
    $s = hmtedu2_scope();
    return is_array($s) && empty($s['is_zonguldak']);
}

function hmtedu2_load_city_json($city) {
    static $cache = array();
    $city = sanitize_file_name((string) $city);
    if ($city === '') { return null; }
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/education/' . $city . '.json';
    if (!is_readable($file)) {
        $cache[$city] = null;
        return null;
    }
    $decoded = json_decode((string) file_get_contents($file), true);
    $cache[$city] = is_array($decoded) ? $decoded : null;
    return $cache[$city];
}

/**
 * 81 il ortak eğitim metinleri (tek merkez, PART 3A pattern).
 * Şehir JSON'u gecerliyse ortak metin devre disi kalmaz: once sehir, sonra merkezî shared, en son onayli literal.
 */
function hmtedu2_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/education/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

function hmtedu2_extract_balanced($html,$start,$tag){
    if ($start === false) {return false;}
    $fragment=substr($html,$start);
    if (!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$fragment,$matches,PREG_OFFSET_CAPTURE)) {return false;}
    $depth=0;
    foreach($matches[0] as $m){
        if (preg_match('~^</~',$m[0])) {$depth--;if ($depth===0) {return substr($fragment,0,$m[1]+strlen($m[0]));}}
        else {$depth++;}
    }
    return false;
}

function hmtedu2_svg_icon($motif) {
    switch ($motif) {
        case 'pencil':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="m4 17 12-12 3 3-12 12-4 1 1-4Zm10-10 3 3M15 4l2-2 5 5-2 2"></path></svg>';
        case 'cap':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="m2 9 10-5 10 5-10 5L2 9Zm4 3v5c4 3 8 3 12 0v-5M22 9v7"></path></svg>';
        case 'gear':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="m10 2-.5 2.2-2.1.9-1.9-1.2-2 3.4 1.7 1.4-.2 2.3-2 1v4l2 .7.2 2.2-1.7 1.4 2 3.4 1.9-1.2 2.1.9.5 2.2h4l.5-2.2 2.1-.9 1.9 1.2 2-3.4-1.7-1.4.2-2.2 2-.8v-4l-2-1-.2-2.3 1.7-1.4-2-3.4-1.9 1.2-2.1-.9L14 2h-4Z"></path></svg>';
        case 'lightbulb':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="M9 18h6m-5 3h4M8 15c-2-2-3-4-3-6a7 7 0 1 1 14 0c0 2-1 4-3 6l-1 2H9l-1-2Z"></path></svg>';
        case 'heart':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="M20.8 5.4a5.2 5.2 0 0 0-7.4 0L12 6.8l-1.4-1.4a5.2 5.2 0 0 0-7.4 7.4L12 21l8.8-8.2a5.2 5.2 0 0 0 0-7.4Z"></path><path d="M7 12h2l1.5-2 2.5 5 1.5-3H17"></path></svg>';
        case 'calendar':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><rect height="16" rx="2" width="18" x="3" y="5"></rect><path d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h6"></path></svg>';
        case 'library':
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="M4 3v18M8 3v18M4 5h4M4 19h4M12 4l2 17M16 3l4 17M12.5 7h4M13.5 17h4"></path></svg>';
        case 'book':
        default:
            return '<svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24"><path d="M3 5.5c2-1.4 5-1.3 8 .1v13c-3-1.4-6-1.5-8-.2V5.5Zm18 0c-2-1.4-5-1.3-8 .1v13c3-1.4 6-1.5 8-.2V5.5ZM12 6v13"></path></svg>';
    }
}

function hmtedu2_resolve_image($img) {
    $img = (string) $img;
    if ($img === '') { return ''; }
    if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0 || strpos($img, '/') === 0) {
        return $img;
    }
    return trailingslashit(content_url('/uploads/2026/11/')) . ltrim($img, '/');
}

/**
 * Onaylı Zonguldak eğitim sayfasının 8 editoryal bölümü: kalıcı anchor
 * (hmtedu2-*) + onaylı görsel dosyası. Panel keşfi ve statik HTML geçişi
 * aynı kalıcı kimlikleri kullanır; TR/EN ortaktır.
 */
function hmtedu2_zonguldak_photo_slots() {
    $slots = array(
        array('hmtedu2-okul-oncesi', 'Okul Öncesi ve İlkokul Eğitimi', 'hmt-zonguldak-education-child.webp'),
        array('hmtedu2-koklu-liseler', 'Köklü Liseler, Ortaokullar ve Tercihler', 'hmt-zonguldak-education-classroom.jpeg'),
        array('hmtedu2-universite', 'Yükseköğretim ve Üniversite Yaşamı', 'hmt-zonguldak-egitim-university-7972502.jpg'),
        array('hmtedu2-mesleki-teknik', 'Mesleki ve Teknik Eğitim', 'hmt-zonguldak-egitim-vocational-14382529.jpg'),
        array('hmtedu2-halk-egitimi', 'Halk Eğitimi ve Hayat Boyu Öğrenme', 'hmt-zonguldak-egitim-courses-7983560.jpg'),
        array('hmtedu2-ozel-egitim', 'Özel Eğitim ve Rehberlik', 'hmt-zonguldak-egitim-special-5212350.jpg'),
        array('hmtedu2-sinavlar-burslar', 'Sınavlar, Kayıtlar, Burslar ve Yurtlar', 'hmt-zonguldak-egitim-exam-37811262.jpg'),
        array('hmtedu2-kutuphaneler-bilim', 'Kütüphaneler, BİLSEM ve Bilim Atölyeleri', 'hmt-zonguldak-egitim-library-9572545.jpg'),
    );
    $out = array();
    foreach ($slots as $s) {
        $out[] = array('anchor' => (string) $s[0], 'title' => (string) $s[1], 'src' => hmtedu2_resolve_image((string) $s[2]));
    }
    return $out;
}

/**
 * Zonguldak statik HTML gövdesindeki bölüm fotoğraflarını merkezî sözleşmeye
 * bağlar: kalıcı anchor üzerinden seçili medya varsa img src değişir; seçim
 * yoksa onaylı kaynak HTML birebir korunur.
 */
function hmtedu2_centralize_zonguldak_photos($html) {
    if (!is_string($html) || $html === '' || strpos($html, 'id="hmtedu2-') === false
        || !function_exists('hmt_dc_cm_ctx_educ')) {
        return $html;
    }
    foreach (hmtedu2_zonguldak_photo_slots() as $slot) {
        $anchor = (string) $slot['anchor'];
        if (!preg_match('~<article\b[^>]*\bid="' . preg_quote($anchor, '~') . '"~i', $html, $m, PREG_OFFSET_CAPTURE)) { continue; }
        $start = $m[0][1] + strlen($m[0][0]);
        $end = strpos($html, '</article>', $start);
        if ($end === false) { continue; }
        if (!preg_match('~<img\b[^>]*\bsrc="([^"]*)"~i', substr($html, $start, $end - $start), $im, PREG_OFFSET_CAPTURE)) { continue; }
        $src = html_entity_decode($im[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $new = apply_filters('hmt_editorial_image_src', $src, hmt_dc_cm_ctx_educ('zonguldak', $anchor, (string) $slot['title']));
        if (!is_string($new) || $new === '' || $new === $src) { continue; }
        $html = substr_replace($html, esc_url($new), $start + $im[1][1], strlen($im[1][0]));
    }
    return $html;
}

function hmtedu2_render_city_html($city, $lang, $scope) {
    $data = hmtedu2_load_city_json($city);
    if (!is_array($data) || empty($data[$lang]['sections']) || !is_array($data[$lang]['sections'])) {
        return false;
    }
    $cd = $data[$lang];
    $sh = hmtedu2_shared_texts($lang);
    $en = $lang === 'en';
    $city_name = (string) ($scope['province'][$lang] ?? ucfirst($city));
    $city_upper = function_exists('mb_strtoupper') ? mb_strtoupper($city_name, 'UTF-8') : strtoupper($city_name);

    $hero_img = '';
    if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'topic_hero_url')) {
        $hero_img = (string) HMT_IP_Motion_City::topic_hero_url($city, 'education', $lang, '');
    }
    if ($hero_img === '') {
        $hero_img = hmtedu2_resolve_image('hmt-zonguldak-egitim-hero-8617741.jpg');
    }

    $eyebrow = (string) ($cd['eyebrow'] ?? (isset($sh['eyebrow']) ? str_replace(array('CITY_UPPER', 'CITY_NAME'), array($city_upper, $city_name), (string) $sh['eyebrow']) : ($en ? ($city_upper . '  ·  IN THE FOOTSTEPS OF KNOWLEDGE') : ($city_upper . '  ·  BİLGİNİN İZİNDE'))));
    $hero_title = (string) ($cd['hero_title'] ?? (isset($sh['hero_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['hero_title']) : ($en ? ($city_name . ' Education Guide') : ($city_name . ' Eğitim Rehberi'))));
    $hero_lead = (string) ($cd['hero_lead'] ?? '');
    $btn_start = (string) ($cd['hero_btn_start'] ?? ($sh['hero_btn_start'] ?? ($en ? 'Start the Education Guide' : 'Eğitim Rehberine Başla')));
    $btn_numbers = (string) ($cd['hero_btn_numbers'] ?? (isset($sh['hero_btn_numbers']) ? str_replace('CITY_NAME', $city_name, (string) $sh['hero_btn_numbers']) : ($en ? ($city_name . ' in Numbers') : ($city_name . ' Rakamlarla'))));

    $sections = array_values($cd['sections']);
    $first_anchor = (string) ($sections[0]['anchor'] ?? 'hmtedu2-okul-oncesi');
    $uni_anchor = (string) ($sections[2]['anchor'] ?? 'hmtedu2-universite');

    $out = '<section aria-label="' . esc_attr($en ? ($city_name . ' education guide') : ($city_name . ' eğitim rehberi')) . '" class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide hmtedu2 hmtedu2--unified-identity" id="hmtip-topic-guide">';
    $out .= '<header aria-label="' . esc_attr($en ? ('Introduction to the ' . $city_name . ' education guide') : ($city_name . ' Eğitim Rehberi giriş bölümü')) . '" class="hmtedu2-hero">';
    $out .= '<img alt="' . esc_attr($en ? ('A teacher and students in a real classroom setting') : ('Gerçek sınıf ortamında öğretmen ve öğrenciler')) . '" class="hmtedu2-hero-image" fetchpriority="high" height="1067" src="' . esc_url($hero_img) . '" width="1600"/>';
    $out .= '<div class="hmtedu2-hero-scrim"></div>';
    $out .= '<div class="hmtedu2-hero-copy">';
    $out .= '<span class="hmtedu2-eyebrow">' . esc_html($eyebrow) . '</span>';
    $out .= '<h2 id="hmtedu2-title">' . esc_html($hero_title) . '</h2>';
    $out .= '<p>' . esc_html($hero_lead) . '</p>';
    $out .= '<div class="hmtedu2-hero-actions">';
    $out .= '<a class="hmtedu2-button" href="#hmtedu2-guide">' . esc_html($btn_start) . ' <span aria-hidden="true">↓</span></a>';
    $out .= '<a class="hmtedu2-button hmtedu2-button--outline" href="#hmtedu2-numbers">' . esc_html($btn_numbers) . ' <span aria-hidden="true">↓</span></a>';
    $out .= '</div></div>';
    $out .= '<div aria-hidden="true" class="hmtedu2-hero-ornament"><svg aria-hidden="true" focusable="false" height="124" viewBox="0 0 128 128" width="124"><circle cx="64" cy="64" fill="none" r="50" stroke="currentColor" stroke-width="1.6"></circle><circle cx="64" cy="64" fill="none" r="44" stroke="currentColor" stroke-dasharray="3 6" stroke-width="0.7"></circle><path d="M31 43c13-6 23-5 33 1 10-6 20-7 33-1v43c-13-6-23-5-33 1-10-6-20-7-33-1V43Zm33 1v43" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="2.4"></path><path d="M41 53c6-2 11-1 15 2m-15 7c6-2 11-1 15 2m31-11c-6-2-11-1-15 2m15 7c-6-2-11-1-15 2" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.4"></path><path d="M64 9v10m0 90v10M9 64h10m90 0h10" stroke="currentColor"></path></svg></div>';
    $out .= '</header>';

    $intro_label = (string) ($cd['intro_label'] ?? ($sh['intro_label'] ?? ($en ? 'THE CITY’S EDUCATION ROADMAP' : 'ŞEHRİN EĞİTİM YOL HARİTASI')));
    $intro_title = (string) ($cd['intro_title'] ?? (isset($sh['intro_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['intro_title']) : ($en ? ('Learning, Discovering and Moving Forward in ' . $city_name) : ($city_name . '’da Öğrenmek, Keşfetmek ve İlerlemek'))));
    $intro_text  = (string) ($cd['intro_text'] ?? '');
    $out .= '<div class="hmtedu2-intro">';
    $out .= '<div aria-hidden="true" class="hmtedu2-intro-stamp"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M3 4c3-1.6 6-1.4 9 0 3-1.4 6-1.6 9 0v15c-3-1.5-6-1.4-9 0-3-1.4-6-1.5-9 0V4ZM12 5v14"></path></svg></div>';
    $out .= '<div><span class="hmtedu2-label">' . esc_html($intro_label) . '</span><h2>' . esc_html($intro_title) . '</h2><p>' . esc_html($intro_text) . '</p></div>';
    $out .= '<aside aria-label="' . esc_attr($en ? 'Quick start in the education guide' : 'Eğitim rehberinde hızlı başlangıç') . '" class="hmtedu2-start-routes">';
    $out .= '<a class="hmtedu2-start-route" href="#' . esc_attr($first_anchor) . '"><span aria-hidden="true">✎</span><span><b>' . esc_html($en ? 'For families' : 'Aileler için') . '</b><small>' . esc_html($en ? 'School, registration and guidance' : 'Okul, kayıt ve rehberlik') . '</small></span><span aria-hidden="true">↗</span></a>';
    $out .= '<a class="hmtedu2-start-route" href="#' . esc_attr($uni_anchor) . '"><span aria-hidden="true">✧</span><span><b>' . esc_html($en ? 'For students' : 'Öğrenciler için') . '</b><small>' . esc_html($en ? 'University, housing and scholarships' : 'Üniversite, yurt ve burs') . '</small></span><span aria-hidden="true">↗</span></a>';
    $out .= '</aside></div>';

    $out .= '<nav aria-label="' . esc_attr($en ? 'Main sections of the education guide' : 'Eğitim rehberi ana başlıkları') . '" class="hmtedu2-toc">';
    foreach ($sections as $i => $sec) {
        $num = (string) ($sec['number'] ?? sprintf('%02d', $i + 1));
        $anchor = (string) ($sec['anchor'] ?? ('hmtedu2-sec-' . ($i + 1)));
        $toc_name = (string) ($sec['toc_name'] ?? ($sec['title'] ?? ''));
        $out .= '<a href="#' . esc_attr($anchor) . '"><span class="hmtedu2-toc-numeral">' . esc_html($num) . '</span><span class="hmtedu2-toc-name">' . esc_html($toc_name) . '</span><i aria-hidden="true">↗</i></a>';
    }
    $out .= '</nav>';

    $guide_label = (string) ($cd['guide_label'] ?? ($sh['guide_label'] ?? ($en ? 'LOOK CLOSER AT THE TOPICS' : 'KONULARA YAKINDAN BAKIN')));
    $guide_title = (string) ($cd['guide_title'] ?? (isset($sh['guide_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['guide_title']) : ($en ? ('Eight Stops of Education in ' . $city_name) : ('Eğitimin ' . $city_name . '’daki Sekiz Durağı'))));
    $guide_lead  = (string) ($cd['guide_lead'] ?? '');
    $out .= '<div class="hmtedu2-section-title" id="hmtedu2-guide"><span>' . esc_html($guide_label) . '</span><h2>' . esc_html($guide_title) . '</h2><p>' . esc_html($guide_lead) . '</p></div>';

    $default_variants = array('editorial', 'heritage', 'campus', 'industry', 'craft', 'guidance', 'admissions', 'library');
    $default_images = array(
        'hmt-zonguldak-education-child.webp',
        'hmt-zonguldak-education-classroom.jpeg',
        'hmt-zonguldak-egitim-university-7972502.jpg',
        'hmt-zonguldak-egitim-vocational-14382529.jpg',
        'hmt-zonguldak-egitim-courses-7983560.jpg',
        'hmt-zonguldak-egitim-special-5212350.jpg',
        'hmt-zonguldak-egitim-exam-37811262.jpg',
        'hmt-zonguldak-egitim-library-9572545.jpg'
    );
    $divider_1 = (string) ($cd['divider_1'] ?? ($sh['divider_1'] ?? ($en ? 'CAMPUS AND WORKING LIFE' : 'KAMPÜS VE MESLEK YAŞAMI')));
    $divider_2 = (string) ($cd['divider_2'] ?? ($sh['divider_2'] ?? ($en ? 'LEARNING AT EVERY AGE' : 'HER YAŞTA ÖĞRENME')));

    foreach ($sections as $i => $sec) {
        $idx = $i + 1;
        if ($idx === 3) {
            $out .= '<div aria-hidden="true" class="hmtedu2-chapter-divider"><span>✧</span><b>' . esc_html($divider_1) . '</b><span>✧</span></div>';
        } elseif ($idx === 5) {
            $out .= '<!-- HMT_EXISTING_BANNER -->';
            $out .= '<div aria-hidden="true" class="hmtedu2-chapter-divider"><span>✽</span><b>' . esc_html($divider_2) . '</b><span>✽</span></div>';
            $out .= '<div aria-label="' . esc_attr($en ? 'Public education and student support' : 'Halk eğitimi ve öğrenci desteği') . '" class="hmtedu2-pair">';
        }

        $num = (string) ($sec['number'] ?? sprintf('%02d', $idx));
        $anchor = (string) ($sec['anchor'] ?? ('hmtedu2-sec-' . $idx));
        $motif = (string) ($sec['motif'] ?? 'book');
        $variant = (string) ($sec['variant'] ?? ($default_variants[$i % 8]));
        $img = hmtedu2_resolve_image(!empty($sec['image']) ? $sec['image'] : $default_images[$i % 8]);
        if (function_exists('hmt_dc_cm_ctx_educ')) {
            $img = (string) apply_filters('hmt_editorial_image_src', $img, hmt_dc_cm_ctx_educ($city, $anchor, (string) ($sec['title'] ?? '')));
        }
        $img_alt = (string) ($sec['image_alt'] ?? ($sec['title'] ?? ''));
        $kicker = (string) ($sec['kicker'] ?? ($num . ' / ' . $city_upper));
        $title = (string) ($sec['title'] ?? '');
        $lead = (string) ($sec['lead'] ?? '');
        $p1 = (string) ($sec['p1'] ?? '');
        $p2 = (string) ($sec['p2'] ?? '');
        $media_label = $city_upper . ' / ' . ($en ? 'EDUCATION' : 'EĞİTİM') . ' ' . $num;

        $out .= '<article class="hmtedu2-card hmtedu2-card--' . (int) $idx . ' hmtedu2-card--' . esc_attr($variant) . '" data-chapter="' . esc_attr($num) . '" data-motif="' . esc_attr($motif) . '" id="' . esc_attr($anchor) . '">';
        $out .= '<div class="hmtedu2-card-media"><img alt="' . esc_attr($img_alt) . '" decoding="async" height="1067" loading="lazy" src="' . esc_url($img) . '" width="1600"/><span aria-hidden="true" class="hmtedu2-media-shine"></span><span aria-hidden="true" class="hmtedu2-media-label">' . esc_html($media_label) . '</span></div>';
        $out .= '<div class="hmtedu2-card-copy"><span aria-hidden="true" class="hmtedu2-icon">' . hmtedu2_svg_icon($motif) . '</span>';
        $out .= '<span class="hmtedu2-kicker">' . esc_html($kicker) . '</span>';
        $out .= '<h3>' . esc_html($title) . '</h3>';
        $out .= '<span aria-hidden="true" class="hmtedu2-heading-flourish"></span>';
        if ($lead !== '') { $out .= '<p class="hmtedu2-lead">' . esc_html($lead) . '</p>'; }
        if ($p1 !== '') { $out .= '<p class="hmtedu2-copy">' . esc_html($p1) . '</p>'; }
        if ($p2 !== '') { $out .= '<p class="hmtedu2-copy">' . esc_html($p2) . '</p>'; }

        $actions = !empty($sec['actions']) && is_array($sec['actions']) ? $sec['actions'] : array();
        if (!$actions && !empty($sec['action_url'])) {
            $actions[] = array('label' => (string) ($sec['action_label'] ?? ($sh['action_label'] ?? ($en ? 'Official Source' : 'Resmî Kaynak'))), 'url' => (string) $sec['action_url']);
        }
        if ($actions) {
            $out .= '<div class="hmtedu2-actions">';
            foreach ($actions as $act) {
                if (empty($act['label']) || empty($act['url'])) { continue; }
                $out .= '<a class="hmtedu2-button hmtedu2-button--small" href="' . esc_url($act['url']) . '" rel="noopener noreferrer" target="_blank">' . esc_html($act['label']) . '<span aria-hidden="true">↗</span></a>';
            }
            $out .= '</div>';
        }
        $out .= '</div></article>';

        if ($idx === 6) {
            $out .= '</div>';
            if (!empty($cd['official_links']) && is_array($cd['official_links'])) {
                $out .= '<nav aria-label="' . esc_attr($en ? 'Official education links' : 'Resmî eğitim bağlantıları') . '" class="hmtedu2-official-ribbon">';
                $out .= '<div class="hmtedu2-official-title"><span aria-hidden="true" class="hmtedu2-official-symbol">✥</span><span>' . esc_html($en ? 'OFFICIAL INFORMATION AND APPLICATIONS' : 'RESMÎ BİLGİ VE BAŞVURULAR') . '</span></div>';
                $out .= '<div class="hmtedu2-official-links">';
                foreach ($cd['official_links'] as $ol) {
                    if (empty($ol['label']) || empty($ol['url'])) { continue; }
                    $out .= '<a href="' . esc_url($ol['url']) . '" rel="noopener noreferrer" target="_blank">' . esc_html($ol['label']) . ' ↗</a>';
                }
                $out .= '</div></nav>';
            }
        }
    }

    if (!empty($cd['numbers']['stats']) && is_array($cd['numbers']['stats'])) {
        $num_blk = $cd['numbers'];
        $out .= '<section aria-labelledby="hmtedu2-numbers-title" class="hmtedu2-numbers" id="hmtedu2-numbers">';
        $out .= '<div class="hmtedu2-numbers-head"><span class="hmtedu2-label">' . esc_html((string) ($num_blk['label'] ?? '')) . '</span><h2 id="hmtedu2-numbers-title">' . esc_html((string) ($num_blk['title'] ?? '')) . '</h2><p>' . esc_html((string) ($num_blk['lead'] ?? '')) . '</p></div>';
        $out .= '<div class="hmtedu2-stats">';
        foreach ($num_blk['stats'] as $st) {
            $out .= '<div class="hmtedu2-stat"><span aria-hidden="true" class="hmtedu2-stat-decoration">' . esc_html((string) ($st['icon'] ?? '✦')) . '</span><strong>' . esc_html((string) ($st['value'] ?? '')) . '</strong><span>' . esc_html((string) ($st['label'] ?? '')) . '</span></div>';
        }
        $out .= '</div>';
        $out .= '<div class="hmtedu2-stats-footer"><p>' . esc_html((string) ($num_blk['footnote'] ?? '')) . '</p>';
        if (!empty($num_blk['cta_label']) && !empty($num_blk['cta_url'])) {
            $out .= '<a class="hmtedu2-button hmtedu2-button--small" href="' . esc_url($num_blk['cta_url']) . '" rel="noopener noreferrer" target="_blank">' . esc_html($num_blk['cta_label']) . ' <span aria-hidden="true">↗</span></a>';
        }
        $out .= '</div></section>';
    }

    $trv = !empty($cd['travel']) && is_array($cd['travel']) ? $cd['travel'] : array();
    $trv_label = (string) ($trv['label'] ?? ($sh['travel_label'] ?? ($en ? 'FOR STUDENTS AND FAMILIES' : 'ÖĞRENCİLER VE VELİLER İÇİN')));
    $trv_title = (string) ($trv['title'] ?? ($sh['travel_title'] ?? ($en ? 'Get to Know the City When Choosing a School' : 'Okulu Seçerken Şehri de Tanıyın')));
    $trv_lead  = (string) ($trv['lead'] ?? '');
    $t_url = function_exists('hmt_g15_canonical') ? hmt_g15_canonical('transport', $lang, $city) : home_url('/sehirler/' . $city . '/?hmt_konu=transport');
    $a_url = function_exists('hmt_g15_canonical') ? hmt_g15_canonical('accommodation', $lang, $city) : home_url('/sehirler/' . $city . '/?hmt_konu=accommodation');
    $out .= '<section class="hmtedu2-travel"><div><span class="hmtedu2-label">' . esc_html($trv_label) . '</span><h2>' . esc_html($trv_title) . '</h2><p>' . esc_html($trv_lead) . '</p></div><div class="hmtedu2-actions"><a class="hmtedu2-button" href="' . esc_url($t_url) . '">' . esc_html((string) ($trv['transport_label'] ?? (isset($sh['travel_transport_label']) ? str_replace('CITY_NAME', $city_name, (string) $sh['travel_transport_label']) : ($en ? ($city_name . ' Transport') : ($city_name . ' Ulaşım'))))) . ' <span aria-hidden="true">↗</span></a><a class="hmtedu2-button hmtedu2-button--light" href="' . esc_url($a_url) . '">' . esc_html((string) ($trv['accommodation_label'] ?? ($sh['travel_accommodation_label'] ?? ($en ? 'Accommodation Guide' : 'Konaklama Rehberi')))) . ' <span aria-hidden="true">↗</span></a></div></section>';

    if (!empty($cd['faq']) && is_array($cd['faq'])) {
        $out .= '<section class="hmtedu2-faq"><span class="hmtedu2-label">' . esc_html($sh['faq_label'] ?? ($en ? 'FREQUENTLY ASKED QUESTIONS' : 'SIK SORULANLAR')) . '</span><h2>' . esc_html($sh['faq_title'] ?? ($en ? 'Short Questions, Useful Answers' : 'Kısa Sorular, İşe Yarayan Yanıtlar')) . '</h2>';
        foreach ($cd['faq'] as $qa) {
            if (!is_array($qa) || count($qa) < 2) { continue; }
            $out .= '<details><summary>' . esc_html((string) $qa[0]) . '</summary><p>' . esc_html((string) $qa[1]) . '</p></details>';
        }
        $out .= '</section>';
    }

    $out .= '</section>';
    return $out;
}

function hmtedu2_rewrite_html($html){
    if (!is_string($html) || strpos($html,'hmtip-topic-guide')===false) {return $html;}
    $scope = hmtedu2_scope();
    $is_shared = is_array($scope) && empty($scope['is_zonguldak']);

    if (!$is_shared && strpos($html,'HMT Education Isolated v1.2.0')===false) {
        return $html;
    }

    $marker=strpos($html,'id="hmtip-topic-guide"');
    if ($marker===false) {return $html;}
    $open=strrpos(substr($html,0,$marker),'<section');
    if ($open===false) {return $html;}
    $existing=hmtedu2_extract_balanced($html,$open,'section');
    if ($existing===false) {return $html;}

    $banner = '';
    if (strpos($existing,'hmted-midbanner')!==false) {
        $bannerMarker=strpos($existing,'class="hmted-midbanner"');
        $bannerStart=strrpos(substr($existing,0,$bannerMarker),'<div');
        $extracted=hmtedu2_extract_balanced($existing,$bannerStart,'div');
        if (is_string($extracted)) { $banner = $extracted; }
    }

    if ($is_shared) {
        $lang = (string) ($scope['lang'] ?? 'tr');
        $replacement = hmtedu2_render_city_html((string) $scope['city'], $lang, $scope);
        if (!is_string($replacement) || strpos($replacement, '<!-- HMT_EXISTING_BANNER -->') === false) {
            return $html;
        }
        $replacement = str_replace('<!-- HMT_EXISTING_BANNER -->', $banner !== '' ? '<div class="hmtedu2-midbanner">' . $banner . '</div>' : '', $replacement);
    } else {
        if ($banner === '') {return $html;}
        $english=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
        $file=__DIR__.'/'.($english?'education-en.html':'education.html');
        if (!is_readable($file)) {return $html;}
        $replacement=file_get_contents($file);
        if (!is_string($replacement) || strpos($replacement,'<!-- HMT_EXISTING_BANNER -->')===false){return $html;}
        $replacement=str_replace('<!-- HMT_EXISTING_BANNER -->','<div class="hmtedu2-midbanner">'.$banner.'</div>',$replacement);
        $replacement=str_replace(
            'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/',
            trailingslashit(content_url('/uploads/2026/11/')),
            $replacement
        );
        $replacement=preg_replace_callback(
            '~https://hellomyturkiye\.com/hmt-test/sehirler/zonguldak/\?hmt_konu=([a-z0-9_-]+)~i',
            static function($match){return hmt_g15_canonical(sanitize_key($match[1]));},
            $replacement
        );
        $replacement=hmtedu2_centralize_zonguldak_photos($replacement);
        if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'topic_hero_url')) {
            $hero=HMT_IP_Motion_City::topic_hero_url('zonguldak','education',$english?'en':'tr','');
            if (is_string($hero) && $hero !== '') {
                $replacement=preg_replace_callback(
                    '~(<img\b[^>]*\bclass="hmtedu2-hero-image"[^>]*\bsrc=")[^"]*"~i',
                    static function($match) use ($hero) { return $match[1] . esc_url($hero) . '"'; },
                    $replacement,
                    1
                );
            }
        }
    }

    $updated=substr_replace($html,$replacement,$open,strlen($existing));
    $legacyMarker=strpos($updated,'<header class="hmtip__hero hmtmotion__cover"');
    if($legacyMarker!==false){
        $legacyCover=hmtedu2_extract_balanced($updated,$legacyMarker,'header');
        if(is_string($legacyCover) && strpos($legacyCover,'hmtmotion__covertext')!==false){
            $updated=substr_replace($updated,'',$legacyMarker,strlen($legacyCover));
        }
    }
    return $updated;
}

add_action('template_redirect',function(){
    if (!hmtedu2_is_target()) { return; }
    ob_start('hmtedu2_rewrite_html');
},0);

add_action('wp_enqueue_scripts',function(){
    if(!hmtedu2_is_target()){return;}
    wp_enqueue_style('hmtedu2-editorial',plugins_url('assets/education.css',__FILE__),array(),'1.4.0');
    wp_enqueue_script('hmtedu2-editorial',plugins_url('assets/education.js',__FILE__),array(),'1.4.0',true);
},99);

function hmtedu2_english(){
    return function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
}

add_filter('rank_math/frontend/title',function($title){
    if(!hmtedu2_is_target())return $title;
    $scope = hmtedu2_scope();
    if (is_array($scope) && empty($scope['is_zonguldak'])) {
        $lang = (string) ($scope['lang'] ?? 'tr');
        $data = hmtedu2_load_city_json((string) $scope['city']);
        if (!empty($data[$lang]['seo']['title'])) {
            return (string) $data[$lang]['seo']['title'];
        }
        $cn = (string) ($scope['province'][$lang] ?? ucfirst($scope['city']));
        $sh = hmtedu2_shared_texts($lang);
        return isset($sh['seo_title']) ? str_replace('CITY_NAME', $cn, (string) $sh['seo_title']) : ($lang === 'en' ? ($cn . ' Education Guide | Hello My Türkiye') : ($cn . ' Eğitim Rehberi | Hello My Türkiye'));
    }
    return hmtedu2_english()?'Zonguldak Education Guide | Universities, Schools and Courses | Hello My Türkiye':'Zonguldak Eğitim Rehberi | Üniversiteler, Liseler ve Kurslar | Hello My Türkiye';
},99);

add_filter('rank_math/frontend/description',function($desc){
    if(!hmtedu2_is_target())return $desc;
    $scope = hmtedu2_scope();
    if (is_array($scope) && empty($scope['is_zonguldak'])) {
        $lang = (string) ($scope['lang'] ?? 'tr');
        $data = hmtedu2_load_city_json((string) $scope['city']);
        if (!empty($data[$lang]['seo']['description'])) {
            return (string) $data[$lang]['seo']['description'];
        }
        $cn = (string) ($scope['province'][$lang] ?? ucfirst($scope['city']));
        $sh = hmtedu2_shared_texts($lang);
        return isset($sh['seo_description']) ? str_replace('CITY_NAME', $cn, (string) $sh['seo_description']) : ($lang === 'en' ? ('Education guide for ' . $cn . ': schools, university, vocational training and courses.') : ($cn . ' eğitim rehberi: okullar, üniversite, mesleki eğitim ve kurs bilgileri.'));
    }
    return hmtedu2_english()?'Zonguldak education guide: BEUN, established high schools, vocational training, public education courses, BİLSEM, libraries, exams and student housing.':'Zonguldak eğitim rehberi: BEUN, köklü liseler, mesleki eğitim, halk eğitim kursları, BİLSEM, kütüphaneler, sınavlar ve yurt bilgileri.';
},99);

add_filter('rank_math/json_ld',function($data,$jsonld){
    if(!hmtedu2_is_target() || !is_array($data)){return $data;}
    $scope = hmtedu2_scope();
    if (is_array($scope) && empty($scope['is_zonguldak'])) {
        $lang = (string) ($scope['lang'] ?? 'tr');
        $en = $lang === 'en';
        $city = (string) $scope['city'];
        $cn = (string) ($scope['province'][$lang] ?? ucfirst($city));
        $url = function_exists('hmt_g15_canonical') ? hmt_g15_canonical('education', $lang, $city) : home_url('/sehirler/' . $city . '/?hmt_konu=education');
        $city_json = hmtedu2_load_city_json($city);
        $items = array();
        if (!empty($city_json[$lang]['sections']) && is_array($city_json[$lang]['sections'])) {
            foreach ($city_json[$lang]['sections'] as $i => $sec) {
                $anchor = (string) ($sec['anchor'] ?? ('hmtedu2-sec-' . ($i + 1)));
                $items[] = array('@type' => 'ListItem', 'position' => count($items) + 1, 'name' => (string) ($sec['title'] ?? ''), 'url' => $url . '#' . $anchor);
            }
        }
        if ($items) {
            $data['hmt_education_list'] = array('@type' => 'ItemList', '@id' => $url . '#hmtedu2-guide', 'name' => $en ? ($cn . ' Education Guide topics') : ($cn . ' Eğitim Rehberi Konuları'), 'itemListElement' => $items);
        }
        return $data;
    }

    $en=hmtedu2_english();
    $url=function_exists('hmt_g15_canonical')?hmt_g15_canonical('education'):home_url('/sehirler/zonguldak/?hmt_konu=education');
    $sections=$en?array(
      'hmtedu2-okul-oncesi'=>'Preschool and Primary Education',
      'hmtedu2-koklu-liseler'=>'Established High Schools, Middle Schools and Preferences',
      'hmtedu2-universite'=>'Higher Education and University Life',
      'hmtedu2-mesleki-teknik'=>'Vocational and Technical Education',
      'hmtedu2-halk-egitimi'=>'Public Education and Lifelong Learning',
      'hmtedu2-ozel-egitim'=>'Special Education and Guidance',
      'hmtedu2-sinavlar-burslar'=>'Exams, Registration, Scholarships and Housing',
      'hmtedu2-kutuphaneler-bilim'=>'Libraries, BİLSEM and Science Workshops'
    ):array(
      'hmtedu2-okul-oncesi'=>'Okul Öncesi ve İlkokul Eğitimi',
      'hmtedu2-koklu-liseler'=>'Köklü Liseler, Ortaokullar ve Tercihler',
      'hmtedu2-universite'=>'Yükseköğretim ve Üniversite Yaşamı',
      'hmtedu2-mesleki-teknik'=>'Mesleki ve Teknik Eğitim',
      'hmtedu2-halk-egitimi'=>'Halk Eğitimi ve Hayat Boyu Öğrenme',
      'hmtedu2-ozel-egitim'=>'Özel Eğitim ve Rehberlik',
      'hmtedu2-sinavlar-burslar'=>'Sınavlar, Kayıtlar, Burslar ve Yurtlar',
      'hmtedu2-kutuphaneler-bilim'=>'Kütüphaneler, BİLSEM ve Bilim Atölyeleri'
    );
    $items=array();
    foreach($sections as $id=>$name){
      $items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$url.'#'.$id);
    }
    $data['hmt_education_list']=array('@type'=>'ItemList','@id'=>$url.'#hmtedu2-guide','name'=>$en?'Zonguldak Education Guide topics':'Zonguldak Eğitim Rehberi Konuları','itemListElement'=>$items);
    return $data;
},99,2);

register_activation_hook(__FILE__,function(){if(function_exists('do_action')){do_action('litespeed_purge_all');}});
