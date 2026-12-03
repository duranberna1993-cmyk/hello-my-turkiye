<?php
/**
 * Plugin Name: HMT Zonguldak Tatil Planlayıcı Köprüsü
 * Description: Mevcut HMT Central Core holiday_planner konu rotasına özgü Zonguldak planlayıcısı. Düzce ve diğer illeri değiştirmez.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: hmt-zonguldak-holiday-bridge
 */
if (!defined('ABSPATH')) { exit; }

/** The English pilot is restricted to the reciprocal Zonguldak staging translation. */
function hmtzhb_staging_language() {
    if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null
        || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) { return false; }
    $id = get_queried_object_id();
    $lang = $id === 6984 ? 'tr' : 'en';
    $other = $id === 6984 ? 6985 : 6984;
    $path = wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $expected = wp_parse_url((string) get_permalink($id), PHP_URL_PATH);
    return in_array($id, array(6984, 6985), true) && $expected
        && rtrim((string) $path, '/') === rtrim($expected, '/')
        && get_post_status($id) === 'publish'
        && pll_get_post_language($id, 'slug') === $lang
        && (int) pll_get_post($id, $lang === 'tr' ? 'en' : 'tr') === $other
        && (int) pll_get_post($other, $lang) === $id ? $lang : false;
}

function hmtzhb_is_target_route() {
    if (!is_singular('page') || is_preview() || is_feed() || is_embed()
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
        || wp_unslash($_GET['hmt_konu']) !== 'holiday_planner') { return false; }
    $id = get_queried_object_id();
    return ($id === 6984 && is_page(6984)) || ($id === 6985 && is_page(6985) && hmtzhb_staging_language() === 'en');
}

function hmtzhb_assets() {
    if (!hmtzhb_is_target_route()) { return; }
    if (!class_exists('HMT_Integrated_Pilot_020')) { return; }
    $base = plugin_dir_url(__FILE__) . 'assets/';
    wp_enqueue_style('hmtzhb-planner', $base . 'planner.css', array('hmt-motion-city'), '1.0.0');
    wp_enqueue_script('hmtzhb-routes', $base . 'routes.js', array(), '1.0.0', true);
    wp_enqueue_script('hmtzhb-planner', $base . 'planner.js', array('hmtzhb-routes'), '1.0.1', true);
    if (hmtzhb_staging_language() && class_exists('HMT_Transport_Beach_Parity')) {
        HMT_Transport_Beach_Parity::booking_assets(true);
    }
}
add_action('wp_enqueue_scripts', 'hmtzhb_assets', 30);

/**
 * HMT topic_route_content() rewrites the content at priority 8; it calls its PHP renderer directly,
 * not through do_shortcode(). Only act on the resulting verified motion-topic HTML.
 */
function hmtzhb_inject($content) {
    if (!hmtzhb_is_target_route() || !is_main_query() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) { return $content; }
    if (!is_string($content) || strpos($content, 'hmtip--motion hmtip--topic') === false
        || strpos($content, 'id="hmtip-topic-guide"') === false
        || strpos($content, 'data-hmt-zonguldak-planner="1"') !== false) { return $content; }
    $body = '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    $start = strpos($content, $body);
    if ($start === false) { return $content; }
    $heading_start = strpos($content, '<h2 ', $start + strlen($body));
    $heading_end = $heading_start !== false ? strpos($content, '</h2>', $heading_start) : false;
    if ($heading_end === false || $heading_end > $start + 1000) { return $content; }
    $form_path = plugin_dir_path(__FILE__) . 'assets/planner-form.html';
    if (!is_readable($form_path)) { return $content; }
    $markup = file_get_contents($form_path);
    if (!is_string($markup) || strpos($markup, 'id="hmtZCreatePlanBtn"') === false) { return $content; }
    $pos = $heading_end + strlen('</h2>');
    $language = hmtzhb_staging_language();
    if ($language === 'en') { $markup = hmtzhb_english_form($markup); }
    return hmtzhb_booking(substr($content, 0, $pos) . $markup . substr($content, $pos), $language);
}
add_filter('the_content', 'hmtzhb_inject', 99, 1);

/** Use the approved form markup, translating only presentation text for its English view. */
function hmtzhb_english_form($markup) {
    $translations = array(
        'Zonguldak kişisel tatil planlayıcısı' => 'Zonguldak personal holiday planner',
        'Seyahatini kendine göre <em>tasarla.</em>' => 'Plan a trip <em>your way.</em>',
        'Karadeniz’in maden mirasından kıyı kasabalarına, bir güne de otuz güne de sığan kişisel bir keşif planı.' => 'Build an itinerary for one to thirty days, from the Black Sea’s mining heritage to its coastal towns.',
        'GÜNLÜK<br>ROTA' => 'DAYS<br>TO EXPLORE',
        'TERCİHLERİN' => 'YOUR PREFERENCES',
        '01 / KEŞFİNİ PLANLA' => '01 / PLAN YOUR TRIP',
        '📍 Şehir' => '📍 City',
        '📅 Tatil süresi' => '📅 Trip length',
        '🌿 Tatil tarzı' => '🌿 Trip style',
        'Karışık' => 'Mixed',
        'Doğa' => 'Nature',
        'Tarih &amp; kültür' => 'History &amp; culture',
        'Yeme-içme' => 'Food &amp; dining',
        'Dinlenme' => 'Relaxation',
        '🏨 Konaklama türü' => '🏨 Accommodation type',
        'Fark etmez, sen seç' => 'Any, choose for me',
        'Otel' => 'Hotel',
        'Bungalov' => 'Bungalow',
        'Kamp' => 'Camping',
        'Doğa konaklaması' => 'Nature stay',
        '💰 Bütçe' => '💰 Budget',
        'Fark etmez' => 'Any',
        'Ekonomik' => 'Economy',
        'Orta' => 'Mid-range',
        'Konforlu' => 'Comfort',
        '🚗 Ulaşım' => '🚗 Transport',
        'Kendi aracım' => 'My own car',
        'Kiralık araç' => 'Hire car',
        'Otobüs' => 'Coach',
        'Tren' => 'Train',
        'Toplu taşıma + diğer' => 'Public transport and other options',
        '👨‍👩‍👧 Kimlerle gidiyorsun?' => '👨‍👩‍👧 Who are you travelling with?',
        'Ailemle' => 'Family',
        'Çift olarak' => 'As a couple',
        'Arkadaşlarımla' => 'Friends',
        'Tek başıma' => 'Solo',
        '❤️ İlgi alanı' => '❤️ Interests',
        'Her şeyden biraz' => 'A bit of everything',
        'Doğa &amp; manzara' => 'Nature &amp; scenery',
        'Deniz &amp; plaj' => 'Sea &amp; beaches',
        'Yemek &amp; gastronomi' => 'Food &amp; gastronomy',
        'Macera &amp; aktivite' => 'Adventure &amp; activities',
        'Fotoğraf &amp; keşif' => 'Photography &amp; exploration',
        'Huzur &amp; dinlenme' => 'Peace &amp; relaxation',
        'Bir rota, bin keşif.' => 'Make the route your own.',
        'Seçimlerini değiştirerek planı yeniden oluşturabilirsin.' => 'Change your preferences any time to create a new plan.',
        'Tatil planımı oluştur ' => 'Create my holiday plan ',
        'Rotalar örnek programdır; gerçek yol süresi, fiyat ve müsaitlik bilgisi içermez.' => 'Routes are suggestions. Check travel times, prices and availability separately.',
        'Planlayıcı yükleniyor.' => 'Loading the planner.',
        'Oluşturulan tatil planı' => 'Your holiday itinerary',
        'Tatil planı oluşturmak için tarayıcınızda JavaScript etkin olmalıdır.' => 'Enable JavaScript in your browser to create a holiday plan.',
        '1 Gün<' => '1 day<',
        '2 Gün<' => '2 days<',
        '3 Gün<' => '3 days<',
        '4 Gün<' => '4 days<',
        '5 Gün<' => '5 days<',
        '6 Gün<' => '6 days<',
        '7 Gün<' => '7 days<',
        '8 Gün<' => '8 days<',
        '9 Gün<' => '9 days<',
        '10 Gün<' => '10 days<',
        '11 Gün<' => '11 days<',
        '12 Gün<' => '12 days<',
        '13 Gün<' => '13 days<',
        '14 Gün<' => '14 days<',
        '15 Gün<' => '15 days<',
        '16 Gün<' => '16 days<',
        '17 Gün<' => '17 days<',
        '18 Gün<' => '18 days<',
        '19 Gün<' => '19 days<',
        '20 Gün<' => '20 days<',
        '21 Gün<' => '21 days<',
        '22 Gün<' => '22 days<',
        '23 Gün<' => '23 days<',
        '24 Gün<' => '24 days<',
        '25 Gün<' => '25 days<',
        '26 Gün<' => '26 days<',
        '27 Gün<' => '27 days<',
        '28 Gün<' => '28 days<',
        '29 Gün<' => '29 days<',
        '30 Gün<' => '30 days<',
    );
    return strtr(str_replace('data-hmt-zonguldak-planner="1"', 'data-hmt-zonguldak-planner="1" lang="en"', $markup), $translations);
}

function hmtzhb_booking($content, $language) {
    if (!$language || !class_exists('HMT_Transport_Beach_Parity')) { return $content; }
    $booking_url = preg_quote(HMT_Transport_Beach_Parity::AFFILIATE, '~');
    $actions = '~(<div class="hmtmotion__partner-actions">)(.*?)(</div>)~s';
    $affiliate = '~<a class="hmtmotion__partner-link" href="' . $booking_url . '"[^>]*>[^<]*</a>~';
    return preg_replace_callback($actions, static function ($match) use ($affiliate, $language) {
        if (preg_match_all($affiliate, $match[2]) !== 1) { return $match[0]; }
        $other_links = preg_replace($affiliate, '', $match[2], 1);
        $form = HMT_Transport_Beach_Parity::booking_form($language === 'en');
        $form = str_replace('class="hmt-beach-link-btn"', 'class="hmt-beach-link-btn hmtmotion__partner-link"', $form);
        return $match[1] . $other_links . $match[3] . '<div class="hmt-transport-parity">' . $form . '</div>';
    }, $content, 1) ?? $content;
}


/** Keep the two planner scripts interactive when LiteSpeed's Delay JS feature is enabled.
 * Only adds exclusions on the Zonguldak holiday_planner route; no global optimizer setting is changed. */
function hmtzhb_litespeed_js_excludes($list) {
    if (!hmtzhb_is_target_route() || !is_array($list)) { return $list; }
    return array_values(array_unique(array_merge($list, array(
        'hmt-zonguldak-holiday-bridge/assets/routes.js',
        'hmt-zonguldak-holiday-bridge/assets/planner.js',
    ))));
}
add_filter('litespeed_optm_js_defer_exc', 'hmtzhb_litespeed_js_excludes');
add_filter('litespeed_optm_gm_js_exc', 'hmtzhb_litespeed_js_excludes');
