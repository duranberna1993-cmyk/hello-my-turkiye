<?php
/**
 * HMT Restaurant Editorial v1, reusable structured city data.
 * Read-only editorial presentation of existing HMT business directory.
 * No queries, writes, inserts, deletes, or filters to Directorist listings.
 * Editorial layout for the verified Turkish and English Zonguldak restaurant routes.
 */
if (!defined('ABSPATH')) { exit; }

function hmt_dc_restaurants_target() {
    return !is_admin() && function_exists('hmt_dc_enabled') && hmt_dc_enabled()
        && is_page(6984)
        && isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])
        && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'restaurants';
}

function hmt_dc_restaurants_shared_scope() {
    if ($scope=hmt_dc_renderer_visual_scope('restaurants')) return $scope;
    if (($_GET['hmt_konu']??null)!=='restaurants' || !hmt_dc_shared_food_card_scope()) return null;
    $topic = $_GET['hmt_konu'] ?? null;
    if (!in_array($topic, array('restaurants', 'accommodation'), true)
        && (!class_exists('HMT_Registry_Health_Design') || !HMT_Registry_Health_Design::request($topic))) {
        return false;
    }
    $id=(int)get_queried_object_id(); $lang=pll_get_post_language($id,'slug');
    $tr=$lang==='tr'?$id:(int)pll_get_post($id,'tr'); $city=(string)get_post_field('post_name',$tr);
    if ($city==='zonguldak') return null;
    $profile=HMT_Registry::province($city);
    return array('city'=>$city,'lang'=>$lang,'id'=>$id,'profile'=>$profile,'name'=>(string)($profile[$lang]??$profile['tr']??$city));
}
add_filter('body_class',static function($classes){if(hmt_dc_restaurants_shared_scope())$classes[]='hmt-dc-food-shared';return $classes;},33);
function hmt_dc_restaurants_design_language() {
    if ($scope=hmt_dc_restaurants_shared_scope()) return $scope['lang'];
    if (hmt_dc_restaurants_target()) { return 'tr'; }
    return function_exists('hmt_dc_enabled') && hmt_dc_enabled()
        && function_exists('hmt_g15_is_target') && hmt_g15_is_target('restaurants', 'en')
        ? 'en' : '';
}

/** Centrally owned shared template for shared-guide provinces; read once per request. */
function hmt_dc_restaurants_shared_template($province, $lang) {
    static $cache = array();
    $key = $province . '|' . $lang;
    if (array_key_exists($key, $cache)) { return $cache[$key];
    }
    $profile = HMT_Registry::province($province);
    if (empty($profile['shared_guide'])) {
        $scope=hmt_dc_renderer_visual_scope('restaurants');
        if (!$scope || $scope['city']!==$province || $scope['lang']!==$lang) return null;
    }
    $name = (string) ($profile[$lang] ?? $profile['tr'] ?? $province);
    $raw = (string) file_get_contents(HMT_DC_DIR . 'data/restaurants/shared' . ($lang === 'en' ? '.en' : '') . '.json');
    $enc = json_encode($name, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_APOS);
    $parsed = json_decode(str_replace('CITY_NAME', substr($enc, 1, -1), $raw), true);
    return $cache[$key] = is_array($parsed) ? $parsed : null;
}

/** 81-province-capable schema, with only Zonguldak currently opt-in. */
function hmt_dc_restaurants_city_data($province = 'zonguldak', $lang = 'tr') {
    $province = sanitize_title($province);
    if (!preg_match('/^[a-z0-9_-]+$/', $province)) { return array(); }
    $file = HMT_DC_DIR . 'data/restaurants/' . $province . ($lang === 'en' ? '.en' : '') . '.json';
    $parsed = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();
    if (!$parsed && $province!=='zonguldak' && class_exists('HMT_Registry')) {
        $shared=hmt_dc_restaurants_shared_template($province, $lang);
        if (!is_array($shared)) return array();
        $parsed=$shared;
        $profile=HMT_Registry::province($province);
        $parsed['province']=$province;
        foreach ((array)($profile['districts']??array()) as $district) if (is_string($district)&&$district!=='') $parsed['editorial']['districts'][]=array('name'=>$lang==='en'&&$district==='Merkez'?'Central district':$district,'description'=>$lang==='en'?'Use the district filter and confirm menu, opening hours and access before visiting.':'İlçe filtresinden kayıtları inceleyin; menüyü, çalışma saatlerini ve ulaşımı gitmeden önce teyit edin.');
    }
    if (is_array($parsed) && $province!=='zonguldak' && class_exists('HMT_Registry')) {
        $shared=hmt_dc_restaurants_shared_template($province, $lang);
        if (is_array($shared)) {
            $shared=array_intersect_key($shared, array('seo'=>1,'hero'=>1,'schema_version'=>1,'language'=>1,'updated'=>1,'province_name'=>1));
            $parsed=hmt_dc_shared_merge($shared, $parsed);
        }
    }
    if (!is_array($parsed) || ($parsed['schema_version'] ?? 0) !== 1
        || ($parsed['province'] ?? '') !== $province || ($parsed['language'] ?? '') !== $lang) { return array(); }
    $parsed = apply_filters('hmt_dc_restaurant_editorial_data', $parsed, $province, $lang);
    return is_array($parsed) ? $parsed : array();
}

function hmt_dc_food_el($tag, $class, $text) {
    return '<' . $tag . ' class="' . esc_attr($class) . '">' . esc_html((string) $text) . '</' . $tag . '>';
}
function hmt_dc_food_section_title($kicker, $title, $id = '') {
    return '<div class="hmt-dc-food-heading">'
        . hmt_dc_food_el('span', 'hmt-dc-food-kicker', $kicker)
        . '<h2' . ($id !== '' ? ' id="' . esc_attr($id) . '"' : '') . '>' . esc_html($title) . '</h2></div>';
}
function hmt_dc_food_story($data) {
    $ed = $data['editorial'] ?? array();
    $en = ($data['language'] ?? '') === 'en';
    if (empty($ed['specialties']) || empty($ed['intro'])) { return ''; }
    $out = '<section class="hmt-dc-food-editorial" aria-labelledby="hmt-dc-food-story-title" id="hmt-dc-food-gastronomy">'
        . hmt_dc_food_section_title($ed['kicker'] ?? '', $ed['title'] ?? '', 'hmt-dc-food-story-title');
    $out .= '<div class="hmt-dc-food-prose">';
    foreach ((array) ($ed['intro'] ?? array()) as $p) { $out .= '<p>' . esc_html((string)$p) . '</p>'; }
    $out .= '</div>';
    // Shared 81-province contract: three locally researched dishes, never generic stock imagery.
    // A missing licensed photo is not substituted with an unrelated photo.
    $featured = (array) ($ed['featured_dishes'] ?? array());
    if (count($featured) === 3) {
        $photos = ''; $used = array();
        foreach ($featured as $scene) {
            $id = sanitize_key($scene['id'] ?? '');
            if ($id === '' || isset($used[$id]) || empty($scene['title']) || empty($scene['description'])) { $photos=''; break; }
            $used[$id] = true;
            $media_id = absint($scene['media_id'] ?? 0);
            $media_id = absint(apply_filters('hmt_dc_restaurant_scene_media_id', $media_id, $scene, $data));
            $image = $media_id && wp_attachment_is_image($media_id) ? wp_get_attachment_image($media_id, 'medium_large', false, array(
                'class'=>'hmt-dc-food-scene-image', 'loading'=>'lazy', 'decoding'=>'async',
                'alt'=>(string)($scene['alt'] ?? $scene['title']))) : '';
            // Optional province-specific asset, shared by both languages. No recipe links in this showcase.
            if (!$image) {
                $province = sanitize_key($data['province'] ?? '');
                $file = (string) ($scene['image_file'] ?? '');
                if (preg_match('/^[a-z0-9-]+$/D', $province) && preg_match('/^[a-z0-9-]+\.webp$/D', $file)) {
                    $rel = 'assets/restaurant-dishes/' . $province . '/' . $file;
                    if (is_readable(HMT_DC_DIR . $rel)) {
                        $size = @getimagesize(HMT_DC_DIR . $rel);
                        if ($size && ($size['mime'] ?? '') === 'image/webp') {
                            $image = '<img class="hmt-dc-food-scene-image" src="'.esc_url(plugins_url($rel, HMT_DC_DIR . 'hmt-design-center.php')).'" alt="'.esc_attr((string)($scene['alt'] ?? $scene['title'])).'" width="'.(int)$size[0].'" height="'.(int)$size[1].'" loading="lazy" decoding="async">';
                        }
                    }
                }
            }
            $photos .= '<figure class="hmt-dc-food-scene" data-hmt-local-dish="'.esc_attr($id).'">'
                . ($image ? '<div class="hmt-dc-food-scene-media">'.$image.'</div>' : '')
                . '<figcaption><strong>'.esc_html($scene['title']).'</strong><span>'.esc_html($scene['description']).'</span>'
                . '</figcaption></figure>';
        }
        if ($photos !== '' && count($used) === 3) {
            $out .= '<div class="hmt-dc-food-scene-group" aria-label="'.esc_attr($ed['featured_dishes_title'] ?? '').'">'
                . '<div class="hmt-dc-food-scene-heading"><h3>'.esc_html($ed['featured_dishes_title'] ?? '').'</h3><p>'
                . esc_html($ed['featured_dishes_intro'] ?? '').'</p></div><div class="hmt-dc-food-scene-grid">'.$photos.'</div></div>';
        }
    } elseif (($data['province'] ?? '') === 'zonguldak') {
    // Province-level editorial photographs: verified media IDs only, never
    // Directorist photos or specific local recipes portrayed as genuine.
    $scenes = (array) ($ed['scene_photos'] ?? array());
    if ($scenes) {
        $photos = '';
        foreach ($scenes as $scene) {
            $media_id = absint($scene['media_id'] ?? 0);
            $media_id = absint(apply_filters('hmt_dc_restaurant_scene_media_id', $media_id, $scene, $data));
            if (!$media_id || !wp_attachment_is_image($media_id)) { continue; }
            $image = wp_get_attachment_image($media_id, 'medium_large', false, array(
                'class' => 'hmt-dc-food-scene-image',
                'loading' => 'lazy',
                'decoding' => 'async',
                'alt' => (string)($scene['alt'] ?? $scene['title'] ?? 'Yemek sunumu')
            ));
            if (!is_string($image) || $image === '') { continue; }
            $photos .= '<figure class="hmt-dc-food-scene"><div class="hmt-dc-food-scene-media">'
                . $image . '</div><figcaption><strong>'
                . esc_html($scene['title'] ?? 'Yemek kültürü') . '</strong><span>'
                . esc_html($scene['description'] ?? '') . '</span></figcaption></figure>';
        }
        if ($photos !== '') {
            $out .= '<div class="hmt-dc-food-scene-group" aria-label="' . ($en ? 'Illustrative food photographs' : 'Genel yemek sunumları') . '">'
                . '<div class="hmt-dc-food-scene-heading"><h3>'
                . esc_html($ed['scene_title'] ?? 'Yemek kültüründen örnekler')
                . '</h3><p>' . esc_html($ed['scene_intro'] ?? 'Zonguldak yemek kültürünü keşfedin')
                . '</p></div><div class="hmt-dc-food-scene-grid">'
                . $photos . '</div></div>';
        }
    }
    }
    $out .= '<div class="hmt-dc-food-specialties" aria-label="' . esc_attr(($data['province_name']??'Zonguldak').($en?' local specialities':' yöresel lezzetleri')) . '">';
    foreach ((array) ($ed['specialties'] ?? array()) as $index => $item) {
        if (empty($item['name']) || empty($item['description'])) { continue; }
        $out .= '<article class="hmt-dc-food-specialty">'
            . '<span class="hmt-dc-food-card-number" aria-hidden="true">' . esc_html(sprintf('%02d', $index + 1)) . '</span>'
            . hmt_dc_food_el('span', 'hmt-dc-food-card-tag', $item['category'] ?? 'Yöresel Tat')
            . '<h3>' . esc_html($item['name']) . '</h3><p>' . esc_html($item['description']) . '</p>'
            . '</article>';
    }
    $out .= '</div>';
    $out .= '<div class="hmt-dc-food-culture">'
        . hmt_dc_food_el('span', 'hmt-dc-food-kicker', $ed['culture_kicker'] ?? ($en ? 'THE MINING CITY’S TABLE' : 'MADEN KENTİNİN SOFRASI'))
        . '<h3>' . esc_html($ed['culture_title'] ?? 'Zonguldak Yemek Kültürü') . '</h3>';
    foreach ((array) ($ed['culture'] ?? array()) as $p) { $out .= '<p>' . esc_html($p) . '</p>'; }
    $out .= '</div>';
    if (($ed['show_story_links'] ?? true) !== false) $out .= '<nav class="hmt-dc-food-linkbar" aria-label="' . ($en ? 'Restaurant and district guide links' : 'Restoran ve ilçe rehberi bağlantıları') . '">'
        . '<a href="#hmtfood-list">' . ($en ? 'Browse listed restaurants' : 'Kayıtlı restoranları incele') . ' <span aria-hidden="true">↗</span></a>'
        . '<a href="#hmt-dc-food-districts">' . ($en ? 'Explore by district' : 'İlçelere göre keşfet') . ' <span aria-hidden="true">↗</span></a></nav>';
    return $out . '</section>';
}
function hmt_dc_food_after_directory($data) {
    $ed = $data['editorial'] ?? array();
    $en = ($data['language'] ?? '') === 'en';
    $out = '<section class="hmt-dc-food-visitor-guide" aria-label="' . ($en ? 'Restaurant tips and local food itineraries' : 'Restoran seçimi ve yerel lezzet rotaları') . '">';
    $out .= '<div class="hmt-dc-food-notes">'
        . hmt_dc_food_section_title($en ? 'CHOOSING A PLACE TO EAT' : 'MEKÂNINI BİLEREK SEÇ', $ed['tips_title'] ?? 'Restoran Seçimi');
    foreach ((array) ($ed['tips'] ?? array()) as $item) {
        $out .= '<article><h3>' . esc_html($item['title'] ?? '') . '</h3><p>'
            . esc_html($item['text'] ?? '') . '</p></article>';
    }
    $out .= '</div><div class="hmt-dc-food-routes">'
        . hmt_dc_food_section_title($en ? 'TRAVEL AND LOCAL FOOD' : 'GEZİ + LEZZET', $ed['routes_title'] ?? 'Lezzet Rotaları');
    foreach ((array) ($ed['routes'] ?? array()) as $item) {
        $out .= '<article><h3>' . esc_html($item['name'] ?? '') . '</h3><p>'
            . esc_html($item['text'] ?? '') . '</p></article>';
    }
    $out .= '</div></section>';
    $add_url = home_url('/listeleme-ekle/');
    $claim_url = home_url('/isletme-sahiplen-basvuru/');
    if ($en && class_exists('HMT_IP_Motion_City')) {
        $actions = HMT_IP_Motion_City::business_pages('en');
        $add_url = $actions['add']['url'] ?? $add_url;
    }
    if ($en && function_exists('pll_get_post')) {
        $claim_id = pll_get_post(9229, 'en');
        if ($claim_id && get_post_status($claim_id) === 'publish' && !get_post_field('post_password', $claim_id)) {
            $claim_url = get_permalink($claim_id) ?: $claim_url;
        }
    }
    $out .= '<section class="hmt-dc-food-business-cta" aria-labelledby="hmt-dc-business-cta-title">'
        . hmt_dc_food_el('span','hmt-dc-food-kicker',$en ? 'HELLO MY TÜRKİYE · BUSINESSES' : 'HELLO MY TÜRKİYE · İŞLETMELER')
        . '<h2 id="hmt-dc-business-cta-title">' . esc_html($en ? 'Add Your Business to the '.($data['province_name']??'Zonguldak').' Restaurant Guide' : 'İşletmeni '.($data['province_name']??'Zonguldak').' Restoran Rehberine Ekle') . '</h2>'
        . '<p>' . ($en ? 'Introduce your restaurant, café, breakfast spot or other food business. Share your business details or apply to claim an existing listing.' : 'Restoran, kafe, kahvaltı salonu veya diğer yeme-içme işletmeni tanıt. Kendi işletme bilgilerini paylaşabilir, mevcut kaydını sahiplenmek için başvurabilirsin.') . '</p>'
        . '<div class="hmt-dc-food-cta-actions">'
        . '<a href="' . esc_url($add_url) . '">' . ($en ? 'Add your business for free' : 'İşletmeni ücretsiz ekle') . ' <span aria-hidden="true">↗</span></a>'
        . '<a href="' . esc_url($claim_url) . '">' . ($en ? 'Claim your existing listing' : 'Mevcut kaydını sahiplen') . '</a>'
        . '</div></section>';
    return $out;
}
function hmt_dc_food_districts_and_faq($data) {
    $ed = $data['editorial'] ?? array();
    $en = ($data['language'] ?? '') === 'en';
    $notes = $ed['visitor_notes'] ?? null;
    $out = '<section class="hmt-dc-food-district-narrative" id="hmt-dc-food-districts" aria-labelledby="hmt-dc-food-district-title">'
        . hmt_dc_food_section_title($notes['kicker'] ?? $ed['districts_kicker'] ?? ($en ? 'ZONGULDAK DISTRICT BY DISTRICT' : 'İLÇE İLÇE ZONGULDAK'), $notes['title'] ?? $ed['districts_title'] ?? 'Lezzet Rehberi', 'hmt-dc-food-district-title')
        . '<p class="hmt-dc-food-district-lead">' . (is_array($notes) ? esc_html($notes['intro'] ?? '') : ($en ? 'The notes below introduce the food culture of each district. Use the district buttons next to the directory to filter business cards on this page.' : 'Aşağıdaki notlarla ilçelerin yemek kültürünü tanıyın. İşletme kartlarını filtrelemek için sayfanın üstündeki ilçe düğmelerini kullanın; ayrı ilçe sayfası açılmaz.')) . '</p><div class="hmt-dc-food-district-grid">';
    foreach ((array) ($notes['items'] ?? $ed['districts'] ?? array()) as $item) {
        $out .= '<article><h3>' . esc_html($item['name'] ?? '') . '</h3><p>'
            . esc_html($item['description'] ?? '') . '</p></article>';
    }
    $out .= '</div></section>';
    $out .= '<section class="hmt-dc-food-faq" aria-labelledby="hmt-dc-food-faq-title">'
        . hmt_dc_food_section_title($en ? 'FREQUENTLY ASKED QUESTIONS' : 'MERAK EDİLENLER', $ed['faqs_title'] ?? 'Sık Sorulan Sorular', 'hmt-dc-food-faq-title');
    foreach ((array) ($ed['faqs'] ?? array()) as $item) {
        $out .= '<details><summary>' . esc_html($item['question'] ?? '') . '</summary><p>'
            . esc_html($item['answer'] ?? '') . '</p></details>';
    }
    $out .= '</section>';

    return $out;
}

/** Balanced container extraction: do not regex-overwrite business markup. */
function hmt_dc_food_balanced_section($html, $offset) {
    if (!is_string($html) || $offset === false || $offset < 0) { return false; }
    $tail = substr($html, $offset);
    if (!preg_match_all('~</?section\b[^>]*>~i', $tail, $tags, PREG_OFFSET_CAPTURE)) { return false; }
    $depth = 0;
    foreach ($tags[0] as $token) {
        if (stripos($token[0], '</section') === 0) {
            $depth--;
            if ($depth === 0) { return substr($html, $offset, $token[1] + strlen($token[0])); }
        } else { $depth++; }
        if ($depth < 0) { return false; }
    }
    return false;
}


/** Identify one balanced HTML div without touching its following filters/cards. */
function hmt_dc_food_balanced_div($html, $offset) {
    if (!is_string($html) || $offset === false || $offset < 0) { return false; }
    $tail = substr($html, $offset);
    if (!preg_match_all('~</?div\b[^>]*>~i', $tail, $tags, PREG_OFFSET_CAPTURE)) { return false; }
    $depth = 0;
    foreach ($tags[0] as $found) {
        $tag = $found[0];
        if (stripos($tag, '</div') === 0) {
            --$depth;
            if ($depth === 0) { return substr($html, $offset, $found[1] + strlen($tag)); }
        } else { ++$depth; }
        if ($depth < 0) { return false; }
    }
    return false;
}

function hmt_dc_restaurants_cover_data(array $hero, $lang, $city='zonguldak') {
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'restaurants', $lang);
    if (hmt_dc_media_is_usable($selected)) {
        $image = wp_get_attachment_image_src($selected, 'full');
        if ($image) {
            return array('image' => $image, 'alt' => trim((string) get_post_meta($selected, '_wp_attachment_image_alt', true)));
        }
    }
    return array(
        'image' => wp_get_attachment_image_src(absint($hero['image_id'] ?? ($city==='zonguldak'?9132:9540)), '1536x1536'),
        'alt' => $hero['alt'] ?? 'Türk mutfağından ızgara çeşitleri ve lavaşla hazırlanan sofra',
    );
}

function hmt_dc_restaurants_share_image($initial) {
    if (!hmt_dc_restaurants_shared_scope() && (!function_exists('hmt_g15_is_target') || !hmt_g15_is_target('restaurants'))) {
        return $initial;
    }
    $lang = hmt_dc_restaurants_design_language();
    $scope=hmt_dc_restaurants_shared_scope(); $city=$scope?$scope['city']:'zonguldak';
    $data = $lang ? hmt_dc_restaurants_city_data($city, $lang) : null;
    if (empty($data['hero'])) {
        return $initial;
    }
    $cover = hmt_dc_restaurants_cover_data($data['hero'], $lang,$city);
    return $cover['image'][0] ?? $initial;
}

foreach (array('facebook','twitter') as $network) {
    add_filter('rank_math/opengraph/' . $network . '/image', 'hmt_dc_restaurants_share_image', 9999);
}

add_filter('rank_math/json_ld', static function ($graph) {
    $cover = hmt_dc_restaurants_share_image('');
    if (!is_array($graph) || $cover === '' || !function_exists('hmt_g15_canonical')) {
        return $graph;
    }
    $scope=hmt_dc_restaurants_shared_scope();
    $url = $scope?add_query_arg('hmt_konu','restaurants',get_permalink($scope['id'])):hmt_g15_canonical('restaurants');
    foreach ($graph as $key => $node) {
        if (is_array($node) && ($node['url'] ?? '') === $url
            && in_array('WebPage', (array) ($node['@type'] ?? ''), true)) {
            $graph[$key]['primaryImageOfPage'] = array('@type' => 'ImageObject', 'url' => $cover);
        }
    }
    return $graph;
}, 9999);

function hmt_dc_restaurants_rewrite($content, $lang = 'tr') {
    if (!is_string($content) || strpos($content, 'hmt-dc-food-design-v1') !== false) { return $content; }
    $scope=hmt_dc_restaurants_shared_scope(); $city=$scope?$scope['city']:'zonguldak';
    $data = hmt_dc_restaurants_city_data($city, $lang);
    $en = $lang === 'en';
    if (!$data || empty($data['seo']) || empty($data['hero']) || empty($data['editorial'])) { return $content; }
    $hero_token = '<header class="hmtip__hero hmtmotion__cover">';
    $food_token = '<section class="hmtfood" id="hmtip-topic-guide"';
    $gastronomy_token = '<section class="hmtfood__gastronomy"';
    $list_token = '<section class="hmtfood__list" id="hmtfood-list"';
    $district_token = '<section class="hmtfood__districts"';
    $tastes_token = '<section class="hmtfood__tastes"';
    foreach (array($hero_token,$food_token,$gastronomy_token,$list_token,$district_token,$tastes_token) as $token) {
        if (substr_count($content, $token) !== 1) { return $content; }
    }
    // Entire transform is scoped to a known Core restaurant layout. If it has changed,
    // fail closed and keep it intact instead of risking its cards or filters.
    $head_at = strpos($content, $hero_token);
    $head_end = strpos($content, '</header>', $head_at);
    if ($head_end === false) { return $content; }
    $oldhead = substr($content, $head_at, $head_end + strlen('</header>') - $head_at);
    $old_heading = $en ? '<h2>Restaurants</h2>' : '<h2>Restoranlar</h2>';
    if (substr_count($oldhead, $old_heading) !== 1) { return $content; }
    $newhead = str_replace($hero_token, '<header class="hmtip__hero hmtmotion__cover hmt-dc-food-hero">', $oldhead);
    $hero = $data['hero'];
    $newhead = str_replace($old_heading,
        hmt_dc_food_el('span','hmt-dc-food-hero-kicker',$hero['kicker'])
        . '<h2>' . esc_html($hero['heading']) . '</h2>', $newhead);
    // Replace generic Core summary and CTA, preserving href semantics and button classes.
    $newhead = preg_replace('~(<h2>' . preg_quote(esc_html($hero['heading']), '~') . '</h2>)\s*<p>.*?</p>~s',
        '$1<p>' . esc_html($hero['summary']) . '</p>', $newhead, 1);
    if (strpos($newhead, '<a class="hmtmotion__button" href="#hmtip-topic-guide">') === false) { return $content; }
    $newhead = preg_replace('~<a class="hmtmotion__button" href="#hmtip-topic-guide">.*?</a>~s',
        '<a class="hmtmotion__button" href="#hmtfood-list">' . esc_html($hero['cta']) . ' <span aria-hidden="true">↓</span></a>', $newhead, 1);
    $photo = hmt_dc_restaurants_cover_data($hero, $lang,$city);
    $image = $photo['image'];
    $hero_alt = $photo['alt'];
    if ($image) {
        $image_tag = sprintf('<img src="%s" alt="%s" fetchpriority="high" decoding="async" width="%d" height="%d">',
            esc_url($image[0]), esc_attr($hero_alt), $image[1], $image[2]);
        $newhead = preg_replace_callback('~<img\s+src="[^"]+"\s+alt=""\s+fetchpriority="high"\s+decoding="async"\s*>~',
            static function () use ($image_tag) { return $image_tag; }, $newhead, 1, $replaced);
        if ($scope && $replaced === 0 && !preg_match('~<img\b~i', $newhead)) {
            $cover_token = '<header class="hmtip__hero hmtmotion__cover hmt-dc-food-hero">';
            if (substr_count($newhead, $cover_token) === 1) $newhead = str_replace($cover_token, $cover_token . $image_tag, $newhead);
        }
    }
    // Existing business stories, banner placeholders and Directorist links never change.
    $story_at = strpos($content, $gastronomy_token);
    $story_before = hmt_dc_food_balanced_section($content, $story_at);
    $list_at = strpos($content, $list_token);
    $list_before = hmt_dc_food_balanced_section($content, $list_at);
    if (!$story_before || !$list_before || $story_at <= $head_end || $list_at < $story_at) { return $content; }
    // The older generic three-category gallery duplicates the detailed editorial
    // food section. Remove ONLY its balanced parent section, not restaurant cards.
    $tastes_at = strpos($content, $tastes_token);
    $tastes_before = hmt_dc_food_balanced_section($content, $tastes_at);

    // User explicitly removed the redundant KARADENİZ LEZZETLERİ intro.
    // Preserve its parent <section id="hmtip-topic-guide">, the district/food
    // filters, #hmtfood-list, both banners, cards and all Directorist links.
    $intro_token = '<div class="hmtfood__intro">';
    if (substr_count($content, $intro_token) !== 1) { return $content; }
    $intro_at = strpos($content, $intro_token);
    $intro_before = hmt_dc_food_balanced_div($content, $intro_at);
    if (!$intro_before
        || (!$scope && !$en && (strpos($intro_before, 'KARADENİZ LEZZETLERİ') === false
            || strpos($intro_before, 'Zonguldak Lezzet Durakları') === false))
        || strpos($intro_before, 'hmtfood__intro-actions') === false
        || substr_count($content, $intro_before) !== 1) {
        return $content;
    }

    if (!$tastes_before || substr_count($content, $tastes_before) !== 1) { return $content; }
    $story_after = hmt_dc_food_story($data);
    $after_list = hmt_dc_food_after_directory($data);
    $district_editorial = hmt_dc_food_districts_and_faq($data);
    if ($story_after === '' || substr_count($content,$story_before) !== 1 || substr_count($content,$list_before) !== 1) { return $content; }
    // One surgical HTML string replacement per unique section; list and card DOM kept byte-for-byte.
    $next = str_replace($oldhead, $newhead, $content);
    $next = str_replace($story_before, $story_after, $next);
    $next = str_replace($list_before, $list_before . $after_list, $next);
    // Opt-in visitor notes replace the duplicate lower district selector; the primary filters stay intact.
    if (($data['editorial']['replace_district_explorer'] ?? false) === true) {
        $district_before = hmt_dc_food_balanced_section($next, strpos($next, $district_token));
        if (!$district_before || substr_count($next, $district_before) !== 1 || empty($data['editorial']['visitor_notes']['items'])) { return $content; }
        $next = str_replace($district_before, $district_editorial, $next);
    } else {
        $next = str_replace($district_token, $district_editorial . $district_token, $next);
    }
    $next = str_replace($tastes_before, '', $next);
    $next = str_replace($intro_before, '', $next);

    // Move the ONE original district + cuisine filter block beside its cards.
    // Keep all original <button> IDs/data attributes and all existing JS handlers.
    $filter_token = '<nav class="hmtfood__filter"';
    if (substr_count($next, $filter_token) !== 1) { return $content; }
    $filter_at = strpos($next, $filter_token);
    $filter_close = strpos($next, '</nav>', $filter_at);
    if ($filter_close === false) { return $content; }
    $filter_html = substr($next, $filter_at, $filter_close + strlen('</nav>') - $filter_at);
    if (substr_count($filter_html, 'data-group="district"') !== 1
        || substr_count($filter_html, 'data-group="food"') !== 1
        || substr_count($next, $filter_html) !== 1) { return $content; }
    $next = substr_replace($next, '', $filter_at, strlen($filter_html));
    if (substr_count($next, $list_token) !== 1) { return $content; }
    $next = str_replace($list_token, $filter_html . $list_token, $next);
    if (substr_count($next, $filter_token) !== 1) { return $content; }


    // Remove the redundant paragraph under the restaurant directory; image alts
    // continue identifying non-business category art accessibly.
    $next = preg_replace('~<p class="hmtfood__photo-note">[^<]*</p>~u', '', $next, 1);
    // Preserve media/Directorist business cards intact; their stock-image
    // disclaimers are not edited here, because business identity matters.
    if (strpos($next, $intro_token) !== false) { return $content; }
    if (substr_count($next,$food_token) !== 1 || substr_count($next,$list_token) !== 1 ||
        substr_count($next,'hmt-dc-food-editorial') !== 1 || strpos($next, '<!-- hmt-dc-food-design-v1 -->') !== false) {return $content;}
    return '<!-- hmt-dc-food-design-v1 -->' . $next;
}
add_filter('the_content', function ($content) {
    $lang = hmt_dc_restaurants_design_language();
    return $lang !== '' ? hmt_dc_restaurants_rewrite($content, $lang) : $content;
}, 3500);

/** Move only the already rendered bottom banner, retaining its exact HTML and all links. */
function hmt_dc_restaurant_bottom_before_catalog($html) {
    if (!is_string($html) || strpos($html, '<!-- hmt-dc-food-design-v1 -->') === false) { return $html; }
    $token = '<div class="hmtcb-topic-placement" data-hmtcb-topic="restaurants" data-hmtcb-placement="bottom">';
    if (substr_count($html, $token) !== 1 || substr_count($html, 'id="hmtmotion-more-guides"') !== 1) { return $html; }
    if (!preg_match('~<section\b[^>]*\bid="hmtmotion-more-guides"[^>]*>~i', $html, $catalog, PREG_OFFSET_CAPTURE)) { return $html; }
    $from = strpos($html, $token); $to = $catalog[0][1];
    $banner = hmt_dc_food_balanced_div($html, $from);
    $topic = strpos($html, '<section class="hmtfood" id="hmtip-topic-guide"');
    $section = hmt_dc_food_balanced_section($html, $topic);
    if (!$banner || !$section || $topic === false || $from < $topic || $from + strlen($banner) > $topic + strlen($section) || $to < $topic + strlen($section)) { return $html; }
    $html = substr_replace($html, '', $from, strlen($banner));
    $to -= strlen($banner);
    return substr_replace($html, $banner, $to, 0);
}
add_filter('the_content', static function($content) {
    return hmt_dc_restaurants_design_language() !== '' ? hmt_dc_restaurant_bottom_before_catalog($content) : $content;
}, PHP_INT_MAX);

/** Only restaurant route metadata is changed; test site robots policy stays untouched. */
function hmt_dc_restaurants_meta($kind, $original) {
    $scope=hmt_dc_restaurants_shared_scope();
    if (!$scope && !hmt_dc_restaurants_target()) { return $original; }
    $data = $scope?hmt_dc_restaurants_city_data($scope['city'],$scope['lang']):hmt_dc_restaurants_city_data('zonguldak');
    $value = isset($data['seo'][$kind]) ? (string)$data['seo'][$kind] : '';
    return $value !== '' ? $value : $original;
}
add_filter('rank_math/frontend/title', function($original) {return hmt_dc_restaurants_meta('title',$original);}, 9999);
add_filter('rank_math/frontend/description', function($original) {return hmt_dc_restaurants_meta('description',$original);}, 9999);
add_filter('rank_math/opengraph/facebook/og_title', function($original) {return hmt_dc_restaurants_meta('title',$original);}, 9999);
add_filter('rank_math/opengraph/facebook/og_description', function($original) {return hmt_dc_restaurants_meta('description',$original);}, 9999);
add_filter('rank_math/opengraph/twitter/title', function($original) {return hmt_dc_restaurants_meta('title',$original);}, 9999);
add_filter('rank_math/opengraph/twitter/description', function($original) {return hmt_dc_restaurants_meta('description',$original);}, 9999);
/** ThinkRank serves this site's actual description/canonical; Rank Math filters alone do not override it. */
foreach (array('description','meta_description','seo_description') as $thinkrank_field) {
    add_filter('thinkrank_served_' . $thinkrank_field, function($override, $post_id = 0) {
        return (hmt_dc_restaurants_target() && (int)$post_id===6984) || (($scope=hmt_dc_restaurants_shared_scope()) && (int)$post_id===$scope['id'])
            ? hmt_dc_restaurants_meta('description',$override) : $override;
    }, 9999, 2);
}
foreach (array('title','seo_title') as $thinkrank_field) {
    add_filter('thinkrank_served_' . $thinkrank_field, function($override, $post_id = 0) {
        return (hmt_dc_restaurants_target() && (int)$post_id===6984) || (($scope=hmt_dc_restaurants_shared_scope()) && (int)$post_id===$scope['id'])
            ? hmt_dc_restaurants_meta('title',$override) : $override;
    }, 9999, 2);
}
add_filter('thinkrank_canonical_url', function($canonical) {
    return hmt_dc_restaurants_target()
        ? add_query_arg('hmt_konu','restaurants', get_permalink(6984)) : $canonical;
}, 9999);
add_filter('rank_math/frontend/canonical', function($original) {
    return hmt_dc_restaurants_target()
        ? add_query_arg('hmt_konu','restaurants',get_permalink(6984)) : $original;
}, 9999);
add_filter('document_title_parts', function($parts) {
    $scope=hmt_dc_restaurants_shared_scope();
    if (!$scope && !hmt_dc_restaurants_target()) { return $parts; }
    $data = $scope?hmt_dc_restaurants_city_data($scope['city'],$scope['lang']):hmt_dc_restaurants_city_data('zonguldak');
    if (!empty($data['seo']['title'])) { $parts['title'] = $data['seo']['title']; }
    return $parts;
}, 9999);
add_action('wp_enqueue_scripts', function() {
    if (hmt_dc_restaurants_design_language() === '') { return; }
    wp_enqueue_style('hmt-dc-restaurant-editorial',
        plugins_url('assets/restaurant-editorial.css', HMT_DC_DIR . 'hmt-design-center.php'),
        array(), HMT_DC_VERSION.'-restaurant-shared-2');
}, 1100);


/** Independent ornamental artwork for the restaurant route only.
 * Keeps Core listing HTML, Directorist records, banners and filters untouched.
 * Individual motif SVG assets live centrally under assets/ornaments/.
 */
add_action('wp_enqueue_scripts', function () {
    if (hmt_dc_restaurants_design_language() === '') { return; }
    wp_enqueue_style(
        'hmt-dc-restaurants-ornaments',
        plugins_url('assets/restaurant-ornaments.css', HMT_DC_DIR . 'hmt-design-center.php'),
        array('hmt-dc-restaurant-editorial'),
        HMT_DC_VERSION.'-restaurant-shared-2-invite-r5'
    );
}, 1200);


/** The old banner's restaurant bottom group included lodging #9174 (River Mill Park).
 * Replace ONLY that listing with published Directorist restaurant #9158.
 * Saved ad-slot status/order are retained; the site's options are never written.
 */
function hmt_dc_restaurant_banner_correct_rows($rows) {
    if ((!hmt_dc_restaurants_target()
        && !(function_exists('hmt_g15_is_target') && hmt_g15_is_target('restaurants', 'en'))) || !is_array($rows)) { return $rows; }
    foreach ($rows as $i => $row) {
        if (is_array($row) && absint($row['id'] ?? 0) === 9174) {
            $rows[$i]['id'] = 9158;
        }
    }
    return $rows;
}
add_filter('option_hmtcb_v13_group_zonguldak_restaurants_bottom', 'hmt_dc_restaurant_banner_correct_rows', 20);
add_filter('default_option_hmtcb_v13_group_zonguldak_restaurants_bottom', function ($default) {
    if ((!hmt_dc_restaurants_target()
        && !(function_exists('hmt_g15_is_target') && hmt_g15_is_target('restaurants', 'en'))) || $default !== null) { return $default; }
    return array_map(static function($id) {
        return array('id'=>$id, 'type'=>'curated', 'verified'=>false, 'start'=>'', 'end'=>'');
    }, array(9157, 9166, 9158));
}, 20);


/** Shared directory card presentation. Scope only verified published city pages. */
function hmt_dc_shared_food_card_scope() {
    if (hmt_dc_renderer_visual_scope('restaurants') || hmt_dc_renderer_visual_scope('accommodation')) return true;
    if (!hmt_dc_enabled() || is_admin() || wp_doing_ajax() || !is_page() || !is_main_query()
        || is_preview() || is_feed() || is_embed() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
        || !class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path()===null
        || !class_exists('HMT_Registry') || !function_exists('pll_get_post_language') || !function_exists('pll_get_post')) return false;
    if (strtolower((string)($_SERVER['HTTP_HOST']??''))!==strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST))) return false;
    $id=(int)get_queried_object_id(); $lang=pll_get_post_language($id,'slug');
    if (!$id || !in_array($lang,array('tr','en'),true)) return false;
    $tr=$lang==='tr'?$id:(int)pll_get_post($id,'tr');
    $city=(string)get_post_field('post_name',$tr); $profile=HMT_Registry::province($city);
    if (!preg_match('/^[a-z0-9-]+$/D',$city) || !is_array($profile) || ($city!=='zonguldak' && empty($profile['shared_guide']))) return false;
    if (HMT_Registry::verified_page_id($city, $lang) !== $id || !HMT_Registry::translation_id($city, $lang)) return false;
    $page=get_post($id); if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!=='') return false;
    $path=rtrim((string)wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH),'/');
    $canonical=rtrim((string)wp_parse_url(get_permalink($id),PHP_URL_PATH),'/');
    return $canonical!=='' && $path===$canonical;
}
add_filter('body_class',static function($classes){if(hmt_dc_shared_food_card_scope())$classes[]='hmt-dc-shared-business-cards';return $classes;},32);
add_action('wp_enqueue_scripts',static function(){
    if (!hmt_dc_shared_food_card_scope()) return;
    // Accommodation already enqueues the shared file under this handle.
    // Other directories use the same file after their own editorial styles.
    if (($_GET['hmt_konu']??'')!=='accommodation') {
        $deps=wp_style_is('hmt-dc-restaurants-ornaments','enqueued')?array('hmt-dc-restaurants-ornaments'):array();
        wp_enqueue_style('hmt-dc-accommodation-card-parity',plugins_url('assets/accommodation-card-parity.css',HMT_DC_DIR.'hmt-design-center.php'),$deps,HMT_DC_VERSION.'-business-card-parity-2');
    }
},2100);
