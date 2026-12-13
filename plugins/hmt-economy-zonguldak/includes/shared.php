<?php
if (!defined('ABSPATH')) { exit; }

/**
 * 81 il ortak ekonomi metinleri (tek merkez, PART 3A pattern).
 * Şehir JSON'u gecerliyse ortak metin devre disi kalmaz: once sehir, sonra merkezî shared, en son onayli literal.
 */
function hmt_econ_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/economy/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

function hmt_econ_pick($val, $lang = 'tr') {
    if (is_string($val)) { return $val; }
    if (is_array($val)) {
        if (isset($val[$lang]) && is_string($val[$lang])) { return $val[$lang]; }
        if (isset($val['tr']) && is_string($val['tr'])) { return $val['tr']; }
        if (isset($val['en']) && is_string($val['en'])) { return $val['en']; }
    }
    return '';
}

function hmt_econ_safe_url($url) {
    if (!is_string($url)) { return ''; }
    $url = trim($url);
    if ($url === '') { return ''; }
    if ($url[0] === '#' || $url[0] === '/' || strpos($url, '?') === 0) { return $url; }
    if (preg_match('~^https?://~i', $url)) { return $url; }
    return '';
}

function hmt_econ_editorial_photo($url, $city, $identity) {
    if (!is_string($url) || $url === '' || !function_exists('hmt_dc_cm_editorial_context') || !function_exists('hmt_dc_cm_editorial_key')) { return $url; }
    $context = hmt_dc_cm_editorial_context('economy', $identity, 0, array('city' => sanitize_key((string) $city), 'topic' => 'economy', 'size' => 'large', 'mode' => 'id'));
    if (hmt_dc_cm_editorial_key($context) === '') { return $url; }
    $id = (int) apply_filters('hmt_editorial_image_id', 0, $context);
    if ($id > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($id)) {
        $src = wp_get_attachment_image_url($id, 'large');
        if (is_string($src) && $src !== '') { return $src; }
    }
    return $url;
}

function hmt_econ_central_photos($city = 'zonguldak', $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $out = array();
    if ($city === '' || $city === 'zonguldak') {
        $out[] = array('identity' => 'ekonomi-erdemir-kapi', 'src' => content_url('/uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-baglik-kapi.jpg'), 'alt' => 'Erdemir Bağlık Kapı girişi');
        $out[] = array('identity' => 'ekonomi-ttk-liman', 'src' => content_url('/uploads/2026/11/hmt-zonguldak-ekonomi-ttk-liman-gercek-fotograf-scaled.jpg'), 'alt' => 'Tarihi Zonguldak limanı');
        return $out;
    }
    $data = hmt_econ_shared_data($city);
    if (!is_array($data)) { return $out; }
    foreach ((array) ($data['section_sanayi']['cards'] ?? array()) as $c) {
        if (!is_array($c)) { continue; }
        $identity = sanitize_key((string) ($c['id'] ?? ''));
        $u = hmt_econ_safe_url($c['photo_url'] ?? '');
        if ($identity === '' || $u === '') { continue; }
        $out[] = array('identity' => $identity, 'src' => $u, 'alt' => hmt_econ_pick($c['photo_alt'] ?? '', 'tr'));
    }
    $f = hmt_econ_safe_url($data['section_filyos']['photo_url'] ?? '');
    if ($f !== '') { $out[] = array('identity' => 'ekonomi-filyos-hikaye', 'src' => $f, 'alt' => hmt_econ_pick($data['section_filyos']['photo_alt'] ?? '', 'tr')); }
    return $out;
}

function hmt_econ_shared_data($city) {
    $city = sanitize_key((string) $city);
    if ($city === '' || $city === 'zonguldak') { return null; }
    static $cache = array();
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    $path = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/economy/' . $city . '.json';
    if (!is_readable($path)) {
        $cache[$city] = null;
        return null;
    }
    $raw = file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $cache[$city] = (is_array($decoded) && !empty($decoded['section_A_hero'])) ? $decoded : null;
    return $cache[$city];
}

function hmt_econ_city_display_name($data, $city, $lang = 'tr') {
    $name = hmt_econ_pick($data['meta']['city_name'] ?? '', $lang);
    if ($name !== '') { return $name; }
    return ucfirst((string) $city);
}

function hmt_econ_shared_hero($data, $city, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmt_econ_shared_texts($lang);
    $h = $data['section_A_hero'] ?? array();
    $photo = $h['background_photo'] ?? array();
    $cover_url = hmt_econ_safe_url($photo['url'] ?? '');
    $cover_alt = hmt_econ_pick($photo['alt'] ?? '', $lang);
    // Merkezî kapak sözleşmesi: Design Center seçimi JSON fotoğrafının önüne geçer.
    $selected_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'economy', $lang);
    if ($selected_id > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($selected_id)) {
        $selected_url = wp_get_attachment_image_url($selected_id, 'full');
        if (is_string($selected_url) && $selected_url !== '') {
            $cover_url = $selected_url;
            $selected_alt = trim((string) get_post_meta($selected_id, '_wp_attachment_image_alt', true));
            $cover_alt = $selected_alt !== '' ? $selected_alt : ($sh['cover_alt'] ?? ($en ? 'Economy guide cover' : 'Ekonomi rehberi kapağı'));
        }
    }
    $eyebrow = hmt_econ_pick($h['eyebrow'] ?? '', $lang);
    $title = hmt_econ_pick($h['title'] ?? '', $lang);
    $claim = hmt_econ_pick($h['claim'] ?? '', $lang);
    $desc = hmt_econ_pick($h['description'] ?? '', $lang);
    $actions = $h['actions'] ?? array();

    ob_start(); ?>
<section class="hmt-econ-hero" aria-label="<?php echo esc_attr($title); ?>">
    <?php if ($cover_url !== ''): ?>
    <img class="hmt-econ-hero__photo" src="<?php echo esc_url($cover_url); ?>" width="1920" height="1280" loading="eager" fetchpriority="high" decoding="async" alt="<?php echo esc_attr($cover_alt); ?>">
    <?php endif; ?>
    <div class="hmt-econ-hero__shade" aria-hidden="true"></div>
    <div class="hmt-econ-hero__content">
        <?php if ($eyebrow !== ''): ?><span class="hmt-econ-eyebrow"><?php echo esc_html($eyebrow); ?></span><?php endif; ?>
        <h2><?php echo esc_html($title); ?></h2>
        <?php if ($claim !== ''): ?><p class="hmt-econ-hero__claim"><?php echo esc_html($claim); ?></p><?php endif; ?>
        <?php if ($desc !== ''): ?><p class="hmt-econ-hero__intro"><?php echo esc_html($desc); ?></p><?php endif; ?>
        <?php if (is_array($actions) && !empty($actions)): ?>
        <nav class="hmt-econ-hero__actions" aria-label="<?php echo esc_attr($sh['hero_actions_aria'] ?? ($en ? 'Economy guide quick links' : 'Ekonomi rehberi hızlı bağlantılar')); ?>">
            <?php foreach ($actions as $act):
                $lbl = hmt_econ_pick($act['label'] ?? '', $lang);
                $href = hmt_econ_safe_url($act['href'] ?? '');
                $var = isset($act['variant']) ? sanitize_key($act['variant']) : '';
                if ($lbl === '' || $href === '') { continue; }
                $cls = $var === 'light' ? ' class="hmt-econ-hero__action--light"' : ($var === 'ghost' ? ' class="hmt-econ-hero__action--ghost"' : '');
            ?>
            <a href="<?php echo esc_url($href); ?>"<?php echo $cls; ?>><?php echo esc_html($lbl); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>
<?php return ob_get_clean();
}

function hmt_econ_shared_nav($data, $city, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmt_econ_shared_texts($lang);
    $nav = $data['nav'] ?? array();
    $city_name = hmt_econ_city_display_name($data, $city, $lang);
    $intro = hmt_econ_pick($nav['intro'] ?? '', $lang);
    if ($intro === '') {
        $intro = isset($sh['nav_intro']) ? str_replace('CITY_NAME', $city_name, (string) $sh['nav_intro']) : ($en ? ('Explore ' . $city_name . '’s economy') : ($city_name . ' ekonomisini keşfet'));
    }
    $items = $nav['items'] ?? array();
    if (!is_array($items) || empty($items)) { return ''; }
    $html = '<nav class="hmt-econ-nav" aria-label="' . esc_attr($sh['nav_aria'] ?? ($en ? 'Economy page section menu' : 'Ekonomi sayfası bölüm menüsü')) . '"><div class="hmt-econ-nav__intro"><span>' . esc_html($sh['nav_on_page'] ?? ($en ? 'ON THIS PAGE' : 'BU SAYFADA')) . '</span><strong>' . esc_html($intro) . '</strong></div><div class="hmt-econ-nav__links">';
    foreach ($items as $item) {
        $num = isset($item['num']) ? (string) $item['num'] : '';
        $lbl = hmt_econ_pick($item['label'] ?? '', $lang);
        $href = hmt_econ_safe_url($item['href'] ?? '');
        if ($lbl === '' || $href === '') { continue; }
        $html .= '<a href="' . esc_url($href) . '"><span>' . esc_html($num) . '</span>' . esc_html($lbl) . '</a>';
    }
    return $html . '</div></nav>';
}

function hmt_econ_shared_fragments($data, $city, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmt_econ_shared_texts($lang);
    $city_name = hmt_econ_city_display_name($data, $city, $lang);

    // 1. Stats (hmt-econ-rakamlar)
    $sec_r = '';
    $rk = $data['section_rakamlar'] ?? array();
    if (!empty($rk['stats']) && is_array($rk['stats'])) {
        $sec_r .= '<section class="hmt-econ-section hmt-econ-section--stats" id="hmt-econ-rakamlar" aria-labelledby="hmt-econ-stats-heading">';
        $sec_r .= '<div class="hmt-econ-section-head"><span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($rk['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-stats-heading">' . esc_html(hmt_econ_pick($rk['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($rk['description'] ?? '', $lang)) . '</p></div>';
        $sec_r .= '<div class="hmt-econ-stats-grid">';
        foreach ($rk['stats'] as $st) {
            $sec_r .= '<article class="hmt-econ-stat"><strong>' . esc_html(hmt_econ_pick($st['value'] ?? '', $lang)) . '</strong><span>' . esc_html(hmt_econ_pick($st['label'] ?? '', $lang)) . '</span><small>' . esc_html(hmt_econ_pick($st['note'] ?? '', $lang)) . '</small></article>';
        }
        $sec_r .= '</div>';
        $fp = hmt_econ_pick($rk['fineprint'] ?? '', $lang);
        if ($fp !== '') {
            $sec_r .= '<p class="hmt-econ-fineprint hmt-econ-fineprint--short">' . esc_html($fp) . '</p>';
        }
        $sec_r .= '</section>';
    }

    // 2. Districts & OSBs (hmt-econ-osb)
    $sec_o = '';
    $osb = $data['section_osb'] ?? array();
    if (!empty($osb['districts']) && is_array($osb['districts'])) {
        $sec_o .= '<section class="hmt-econ-section hmt-econ-section--district-economy" id="hmt-econ-osb" aria-labelledby="hmt-econ-osb-heading"><span id="hmt-econ-ilceler" class="hmt-econ-anchor" aria-hidden="true"></span>';
        $sec_o .= '<div class="hmt-econ-section-head"><span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($osb['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-osb-heading">' . esc_html(hmt_econ_pick($osb['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($osb['description'] ?? '', $lang)) . '</p></div>';
        $sec_o .= '<div class="hmt-econ-district-economy-grid">';
        foreach ($osb['districts'] as $i => $dist) {
            $sec_o .= '<article class="hmt-econ-district-economy-card"><div class="hmt-econ-district-economy-card__head"><span class="hmt-econ-district-economy-card__number">' . sprintf('%02d', $i + 1) . '</span><div><h3>' . esc_html(hmt_econ_pick($dist['name'] ?? '', $lang)) . '</h3><strong>' . esc_html(hmt_econ_pick($dist['subtitle'] ?? '', $lang)) . '</strong></div></div><p>' . esc_html(hmt_econ_pick($dist['description'] ?? '', $lang)) . '</p>';
            if (!empty($dist['zones']) && is_array($dist['zones'])) {
                $sec_o .= '<div class="hmt-econ-district-economy-card__osbs">';
                foreach ($dist['zones'] as $z) {
                    $zurl = hmt_econ_safe_url($z['url'] ?? '');
                    $zlbl = hmt_econ_pick($z['link_label'] ?? ($sh['osb_link_label'] ?? ($en ? 'OSB details' : 'OSB bilgileri')), $lang);
                    $cls = !empty($z['planning']) ? 'is-planning' : 'is-active';
                    $sec_o .= '<div class="hmt-econ-district-economy-card__zone"><div><b>' . esc_html(hmt_econ_pick($z['name'] ?? '', $lang)) . '</b><small class="' . esc_attr($cls) . '">' . esc_html(hmt_econ_pick($z['status'] ?? '', $lang)) . '</small></div><p>' . esc_html(hmt_econ_pick($z['description'] ?? '', $lang)) . '</p>';
                    if ($zurl !== '') { $sec_o .= hmt_econ_out_link($zurl, $zlbl); }
                    $sec_o .= '</div>';
                }
                $sec_o .= '</div>';
            }
            $sec_o .= '</article>';
        }
        $sec_o .= '</div></section>';
    }

    // 3. Industry / Production Backbone (hmt-econ-sanayi)
    $sec_s = '';
    $san = $data['section_sanayi'] ?? array();
    if (!empty($san['cards']) && is_array($san['cards'])) {
        $sec_s .= '<section class="hmt-econ-section" id="hmt-econ-sanayi" aria-labelledby="hmt-econ-sanayi-heading">';
        $sec_s .= '<div class="hmt-econ-section-head"><span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($san['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-sanayi-heading">' . esc_html(hmt_econ_pick($san['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($san['description'] ?? '', $lang)) . '</p></div>';
        $sec_s .= '<div class="hmt-econ-company-grid">';
        foreach ($san['cards'] as $c) {
            $purl = hmt_econ_editorial_photo(hmt_econ_safe_url($c['photo_url'] ?? ''), $city, sanitize_key((string) ($c['id'] ?? '')));
            $palt = hmt_econ_pick($c['photo_alt'] ?? '', $lang);
            $url = hmt_econ_safe_url($c['url'] ?? '');
            $lbl = hmt_econ_pick($c['link_label'] ?? '', $lang);
            $has_photo = ($purl !== '');
            $sec_s .= '<article class="hmt-econ-company' . ($has_photo ? ' hmt-econ-company--photo' : '') . '">';
            if ($has_photo) {
                $sec_s .= '<img src="' . esc_url($purl) . '" loading="lazy" width="1600" height="1000" alt="' . esc_attr($palt) . '">';
            }
            $sec_s .= '<div class="hmt-econ-company__inner"><span>' . esc_html(hmt_econ_pick($c['tag'] ?? '', $lang)) . '</span><h3>' . esc_html(hmt_econ_pick($c['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmt_econ_pick($c['description'] ?? '', $lang)) . '</p>';
            if ($url !== '' && $lbl !== '') { $sec_s .= hmt_econ_out_link($url, $lbl); }
            $sec_s .= '</div></article>';
        }
        $sec_s .= '</div>';
        $fp = hmt_econ_pick($san['fineprint'] ?? '', $lang);
        if ($fp !== '') { $sec_s .= '<p class="hmt-econ-fineprint">' . esc_html($fp) . '</p>'; }
        $sec_s .= '</section>';
    }

    // 4. Story / Port & Logistics (hmt-econ-filyos)
    $sec_f = '';
    $fil = $data['section_filyos'] ?? array();
    if (!empty($fil) && is_array($fil)) {
        $sec_f .= '<section class="hmt-econ-section hmt-econ-story" id="hmt-econ-filyos" aria-labelledby="hmt-econ-filyos-heading"><div class="hmt-econ-story__text">';
        $sec_f .= '<span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($fil['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-filyos-heading">' . esc_html(hmt_econ_pick($fil['title'] ?? '', $lang)) . '</h2>';
        $sec_f .= '<p>' . esc_html(hmt_econ_pick($fil['description'] ?? '', $lang)) . '</p>';
        if (!empty($fil['buttons']) && is_array($fil['buttons'])) {
            $sec_f .= '<div class="hmt-econ-actions">';
            foreach ($fil['buttons'] as $b) {
                $bu = hmt_econ_safe_url($b['url'] ?? '');
                $bl = hmt_econ_pick($b['label'] ?? '', $lang);
                if ($bu !== '' && $bl !== '') { $sec_f .= hmt_econ_out_link($bu, $bl); }
            }
            $sec_f .= '</div>';
        }
        $sec_f .= '</div>';
        $fphoto = hmt_econ_editorial_photo(hmt_econ_safe_url($fil['photo_url'] ?? ''), $city, 'ekonomi-filyos-hikaye');
        if ($fphoto !== '') {
            $falt = hmt_econ_pick($fil['photo_alt'] ?? '', $lang);
            $fcap = hmt_econ_pick($fil['photo_caption'] ?? '', $lang);
            $sec_f .= '<figure class="hmt-econ-story__media"><img src="' . esc_url($fphoto) . '" width="1600" height="1066" loading="lazy" alt="' . esc_attr($falt) . '">';
            if ($fcap !== '') { $sec_f .= '<figcaption>' . esc_html($fcap) . '</figcaption>'; }
            $sec_f .= '</figure>';
        }
        $sec_f .= '</section>';
    }

    // 5. Employment bars (hmt-econ-istihdam)
    $sec_i = '';
    $ist = $data['section_istihdam'] ?? array();
    if (!empty($ist['bars']) && is_array($ist['bars'])) {
        $sec_i .= '<section class="hmt-econ-section" id="hmt-econ-istihdam" aria-labelledby="hmt-econ-istihdam-heading"><div class="hmt-econ-section-head">';
        $sec_i .= '<span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($ist['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-istihdam-heading">' . esc_html(hmt_econ_pick($ist['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($ist['description'] ?? '', $lang)) . '</p></div>';
        $sec_i .= '<div class="hmt-econ-bars">';
        foreach ($ist['bars'] as $bar) {
            $blbl = isset($bar['label_i18n']) ? hmt_econ_pick($bar['label_i18n'], $lang) : hmt_econ_pick($bar['label'] ?? '', $lang);
            $bval = hmt_econ_pick($bar['value'] ?? '', $lang);
            $pct = max(0, min(100, (float) ($bar['percent'] ?? 0)));
            $sec_i .= '<div><div class="hmt-econ-bar__label"><strong>' . esc_html($blbl) . '</strong><span>' . esc_html($bval) . '</span></div><div class="hmt-econ-bar__track"><i style="width:' . esc_attr((string) $pct) . '%"></i></div></div>';
        }
        $sec_i .= '</div>';
        $fp = hmt_econ_pick($ist['fineprint'] ?? '', $lang);
        if ($fp !== '') { $sec_i .= '<p class="hmt-econ-fineprint">' . esc_html($fp) . '</p>'; }
        $sec_i .= '</section>';
    }

    // 6. Chambers & Support (hmt-econ-kurumlar)
    $sec_k = '';
    $kur = $data['section_kurumlar'] ?? array();
    if (!empty($kur['chambers']) && is_array($kur['chambers'])) {
        $sec_k .= '<section class="hmt-econ-section hmt-econ-section--chambers" id="hmt-econ-kurumlar" aria-labelledby="hmt-econ-kurumlar-heading">';
        $sec_k .= '<div class="hmt-econ-section-head"><span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($kur['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-kurumlar-heading">' . esc_html(hmt_econ_pick($kur['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($kur['description'] ?? '', $lang)) . '</p></div>';
        $sec_k .= '<div class="hmt-econ-chambers">';
        foreach ($kur['chambers'] as $ch) {
            $cname = hmt_econ_pick($ch['name'] ?? '', $lang);
            $purl = hmt_econ_safe_url($ch['project_url'] ?? '');
            $surl = hmt_econ_safe_url($ch['site_url'] ?? '');
            $sec_k .= '<article class="hmt-econ-chamber"><span class="hmt-econ-chamber__region">' . esc_html(hmt_econ_pick($ch['region'] ?? '', $lang)) . '</span><h3>' . esc_html($cname) . '</h3><p>' . esc_html(hmt_econ_pick($ch['description'] ?? '', $lang)) . '</p><nav class="hmt-econ-chamber__links">';
            if ($purl !== '') { $sec_k .= hmt_econ_out_link($purl, $sh['chamber_project_label'] ?? ($en ? 'View details' : 'Çalışmayı incele')); }
            if ($surl !== '') { $sec_k .= hmt_econ_out_link($surl, $sh['chamber_site_label'] ?? ($en ? 'Official website' : 'Kurumun web sitesi'), 'hmt-econ-link hmt-econ-link--outline'); }
            $sec_k .= '</nav></article>';
        }
        $sec_k .= '</div>';
        if (!empty($kur['support_links']) && is_array($kur['support_links'])) {
            $sec_k .= '<div class="hmt-econ-support"><div><span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($kur['support_kicker'] ?? '', $lang)) . '</span><h3>' . esc_html(hmt_econ_pick($kur['support_title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmt_econ_pick($kur['support_description'] ?? '', $lang)) . '</p></div><nav>';
            foreach ($kur['support_links'] as $sl) {
                $slu = hmt_econ_safe_url($sl['url'] ?? '');
                $sll = hmt_econ_pick($sl['label'] ?? '', $lang);
                if ($slu !== '' && $sll !== '') { $sec_k .= hmt_econ_out_link($slu, $sll); }
            }
            $sec_k .= '</nav></div>';
        }
        $sec_k .= '</section>';
    }

    // 7. Actions / FAQ (hmt-econ-sss)
    $sec_a = '';
    $sss = $data['section_sss'] ?? array();
    if (!empty($sss['cards']) && is_array($sss['cards'])) {
        $sec_a .= '<section class="hmt-econ-section hmt-econ-section--actions" id="hmt-econ-sss" aria-labelledby="hmt-econ-sss-heading"><div class="hmt-econ-section-head">';
        $sec_a .= '<span class="hmt-econ-kicker">' . esc_html(hmt_econ_pick($sss['kicker'] ?? '', $lang)) . '</span><h2 id="hmt-econ-sss-heading">' . esc_html(hmt_econ_pick($sss['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmt_econ_pick($sss['description'] ?? '', $lang)) . '</p></div><div class="hmt-econ-faq hmt-econ-action-grid">';
        foreach ($sss['cards'] as $ac) {
            $au = hmt_econ_safe_url($ac['url'] ?? '');
            $al = hmt_econ_pick($ac['link_label'] ?? '', $lang);
            $sec_a .= '<article class="hmt-econ-action"><span class="hmt-econ-action__num">' . esc_html(hmt_econ_pick($ac['num'] ?? '', $lang)) . '</span><h3>' . esc_html(hmt_econ_pick($ac['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmt_econ_pick($ac['description'] ?? '', $lang)) . '</p>';
            if ($au !== '' && $al !== '') { $sec_a .= hmt_econ_out_link($au, $al); }
            $sec_a .= '</article>';
        }
        $sec_a .= '</div></section>';
    }

    $wrap = function ($label, $inner) {
        if ($inner === '') { return ''; }
        return '<div class="hmt-econ-editorial hmt-econ-editorial--' . esc_attr($label) . '">' . $inner . '</div>';
    };

    return array(
        'opening'  => hmt_econ_shared_nav($data, $city, $lang) . $wrap('opening', $sec_r . $sec_o),
        'industry' => $wrap('industry', $sec_s),
        'middle'   => $wrap('middle', $sec_f . $sec_i),
        'closing'  => $wrap('closing', $sec_k . $sec_a),
    );
}

function hmt_econ_shared_banner($data, $city, $position, $lang = 'tr') {
    $position = ($position === 'bottom') ? 'bottom' : 'top';
    $lang = ($lang === 'en') ? 'en' : 'tr';
    if (class_exists('HMT_Central_Banner') && method_exists('HMT_Central_Banner', 'render')) {
        $rendered = HMT_Central_Banner::render($city, 'economy', $position, $lang);
        if (is_string($rendered) && trim($rendered) !== '') {
            if (!($lang === 'en' && strpos($rendered, 'Yerel İşletme Seçkisi') !== false)) {
                return '<div class="hmtcb-topic-placement" data-hmtcb-topic="economy" data-hmtcb-placement="' . esc_attr($position) . '">' . $rendered . '</div>';
            }
        }
    }
    $d = $data['section_D_local_business_selection_top'] ?? array();
    $cards = $d['cards'] ?? array();
    if (!is_array($cards) || empty($cards)) { return ''; }
    $en = ($lang === 'en');
    $sh = hmt_econ_shared_texts($lang);
    $kicker = hmt_econ_pick($d['eyebrow'] ?? '', $lang);
    $title = hmt_econ_pick($d['title'] ?? '', $lang);
    $desc = hmt_econ_pick($d['description'] ?? '', $lang);
    $contact = home_url($en ? '/en/contact-us/' : '/iletisim/');
    $out = '<div class="hmtcb-topic-placement" data-hmtcb-topic="economy" data-hmtcb-placement="' . esc_attr($position) . '">';
    $out .= '<section class="hmtcb-zone hmtcb-zone--' . esc_attr($position) . '" data-hmtcb-position="' . esc_attr($position) . '" aria-label="' . esc_attr($title) . '">';
    $out .= '<div class="hmtcb-zone-head"><span>' . esc_html($kicker) . '</span><h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p></div>';
    $out .= '<div class="hmtcb-grid">';
    foreach (array_slice($cards, 0, 3) as $card) {
        $ribbon = hmt_econ_pick($card['ribbon'] ?? '', $lang);
        $heading = hmt_econ_pick($card['heading'] ?? '', $lang);
        $text = hmt_econ_pick($card['text'] ?? '', $lang);
        $btn = hmt_econ_pick($card['button'] ?? ($sh['banner_button'] ?? ($en ? 'Learn More' : 'Bilgi Al')), $lang);
        $out .= '<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">' . esc_html($ribbon) . '</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>' . esc_html($heading) . '</h3><p>' . esc_html($text) . '</p><a class="hmtcb-link" href="' . esc_url($contact) . '">' . esc_html($btn) . '</a></div></article>';
    }
    $out .= '</div></section></div>';
    return $out;
}
