<?php
/**
 * Plugin Name: HMT Tatil Planlayıcı Köprüsü
 * Description: Registry ve Polylang ile çözülen şehir tatil planlayıcısı. Şehir verisi ayrı JSON kayıtlarında tutulur; ortak motor tekdir.
 * Version: 2.0.0
 * Requires PHP: 7.4
 * Text Domain: hmt-zonguldak-holiday-bridge
 */
if (!defined('ABSPATH')) { exit; }

define('HMTZHB_VERSION', '2.0.0');
define('HMTZHB_DIR', plugin_dir_path(__FILE__));
define('HMTZHB_URL', plugin_dir_url(__FILE__));

/** Staging-only, same gate as the approved pilot. */
function hmtzhb_staging_gate() {
    return class_exists('HMT_Central_Core')
        && method_exists('HMT_Central_Core', 'staging_base_path')
        && HMT_Central_Core::staging_base_path() !== null;
}

/** Keep the bridge inert when the installed Registry predates the reverse index. */
function hmtzhb_registry_ready() {
    foreach (array('province_for_page', 'province', 'verified_page_id', 'translation_id', 'topic') as $method) {
        if (!is_callable(array('HMT_Registry', $method))) { return false; }
    }
    return function_exists('pll_get_post_language') && function_exists('pll_get_post');
}

/** Resolve the current verified city holiday route through Registry + Polylang. */
function hmtzhb_route() {
    static $route = null;
    if ($route !== null) { return $route ?: null; }
    if (!is_singular('page') || is_preview() || is_feed() || is_embed()) { return null; }
    if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
        || sanitize_key(wp_unslash($_GET['hmt_konu'])) !== 'holiday_planner') { return null; }
    if (!hmtzhb_staging_gate() || !hmtzhb_registry_ready()) { return null; }
    $id = (int) get_queried_object_id();
    $owner = HMT_Registry::province_for_page($id);
    $city = is_array($owner) ? (string) ($owner[0] ?? '') : '';
    $lang = is_array($owner) ? (string) ($owner[1] ?? '') : '';
    if ($city === '' || !in_array($lang, array('tr', 'en'), true)) { return null; }
    $data = hmtzhb_available_city($city);
    if (!$data || HMT_Registry::verified_page_id($city, $lang) !== $id) { return null; }
    $route = array('city' => $city, 'lang' => $lang, 'id' => $id, 'data' => $data);
    return $route;
}

/** Backward-compatible names used by the existing design/footer adapters. */
function hmtzhb_is_target_route() {
    return hmtzhb_route() !== null;
}
function hmtzhb_staging_language() {
    $route = hmtzhb_route();
    return $route ? $route['lang'] : false;
}

/** Read one city record; no city data is stored in the engine. */
function hmtzhb_city_data($city) {
    static $cache = array();
    $city = sanitize_key((string) $city);
    if ($city === '' || !preg_match('/^[a-z0-9-]+$/D', $city)) { return null; }
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    $file = HMTZHB_DIR . 'assets/cities/' . $city . '.json';
    if (!is_readable($file)) { return $cache[$city] = null; }
    $json = file_get_contents($file);
    $data = is_string($json) ? json_decode($json, true) : null;
    if (!is_array($data) || ($data['city'] ?? '') !== $city || !is_array($data['names'] ?? null)
        || !is_array($data['routes'] ?? null) || !is_array($data['topic'] ?? null) || !$data['routes']) {
        return $cache[$city] = null;
    }
    return $cache[$city] = $data;
}

/** Only an editorially approved, HTTPS-sourced record may activate the topic route. */
function hmtzhb_valid_topic($record) {
    if (!is_array($record) || ($record['editorial_status'] ?? '') !== 'approved') { return false; }
    if (!hmtzhb_nonempty_text($record['title'] ?? null) || !hmtzhb_nonempty_text($record['content'] ?? null)
        || empty($record['sources']) || !is_array($record['sources'])) { return false; }
    if (isset($record['sections']) && !is_array($record['sections'])) { return false; }
    foreach ($record['sources'] as $source) {
        if (!is_string($source) || !filter_var($source, FILTER_VALIDATE_URL)
            || strtolower((string) wp_parse_url($source, PHP_URL_SCHEME)) !== 'https'
            || !wp_parse_url($source, PHP_URL_HOST)) { return false; }
    }
    return true;
}

/** Validate publishable city data once, independently of the page being rendered. */
function hmtzhb_available_city($city) {
    static $verified = array();
    if (!hmtzhb_staging_gate() || !hmtzhb_registry_ready()
        || !is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city)) { return null; }
    if (array_key_exists($city, $verified)) { return $verified[$city]; }

    $verified[$city] = null;
    $province = HMT_Registry::province($city);
    if (!$province || !HMT_Registry::topic('holiday_planner') || !HMT_Registry::translation_id($city, 'tr')) { return null; }
    $data = hmtzhb_city_data($city);
    return $verified[$city] = ($data && hmtzhb_valid_city($data, $city, $province)) ? $data : null;
}

function hmtzhb_valid_city(array $data, string $city, array $province): bool {
    $districts = (array) ($province['districts'] ?? array());
    $district_keys = array_map('sanitize_title', array_filter($districts, 'is_string'));
    $areas = array();
    foreach ((array) ($data['areas'] ?? array()) as $area) {
        $key = $area['key'] ?? null;
        if (!is_string($key) || !preg_match('/^[a-z0-9-]+$/D', $key) || isset($areas[$key])
            || ($district_keys && !in_array($key, $district_keys, true))) { return false; }
        foreach (array('tr', 'en') as $lang) {
            if (!hmtzhb_nonempty_text($area['name'][$lang] ?? null)) { return false; }
        }
        $areas[$key] = true;
    }
    if (!$areas || count($data['routes']) < 30) { return false; }

    foreach (array('tr', 'en') as $lang) {
        $topic = $data['topic'][$lang] ?? null;
        if (!hmtzhb_valid_topic($topic) || !hmtzhb_nonempty_text($data['names'][$lang] ?? null)) { return false; }
        foreach (array('city' => $city, 'topic' => 'holiday_planner', 'lang' => $lang) as $field => $expected) {
            if (array_key_exists($field, $topic) && $topic[$field] !== $expected) { return false; }
        }
        foreach (array('intro_title', 'intro_lead', 'aria') as $field) {
            if (!hmtzhb_nonempty_text($data['planner'][$field][$lang] ?? null)) { return false; }
        }
        $seen = array();
        foreach ($data['routes'] as $route) {
            if (!is_array($route) || !is_string($route['area'] ?? null) || !isset($areas[$route['area']])) { return false; }
            foreach (array('name', 'breakfast', 'lunch', 'dinner', 'hotel', 'bungalow', 'camp', 'nature') as $field) {
                if (!hmtzhb_nonempty_text($route[$field][$lang] ?? null)) { return false; }
            }
            $places = $route['places'][$lang] ?? null;
            if (!is_array($places) || !$places || count(array_filter($places, 'hmtzhb_nonempty_text')) !== count($places)) { return false; }
            $name = trim($route['name'][$lang]);
            if (isset($seen[$name])) { return false; }
            $seen[$name] = true;
        }
    }
    return true;
}

function hmtzhb_nonempty_text($value): bool {
    return is_string($value) && trim($value) !== '';
}

/** Supply approved data to the existing renderer and its navigation lookups. */
function hmtzhb_bridge_content($current, $city, $topic, $lang) {
    if (is_array($current) || $topic !== 'holiday_planner' || !in_array($lang, array('tr', 'en'), true)) { return $current; }
    $data = hmtzhb_available_city($city);
    if (!$data) { return $current; }
    $record = $data['topic'][$lang];
    $record['city'] = $city;
    $record['topic'] = $topic;
    $record['lang'] = $lang;
    return $record;
}
add_filter('hmt_bridge_content', 'hmtzhb_bridge_content', 9, 4);

/** Keep the canonical and alternates on the verified planner pair. */
function hmtzhb_canonical($url) {
    $route = hmtzhb_route();
    if (!$route) { return $url; }
    $root = get_permalink($route['id']);
    return $root ? add_query_arg('hmt_konu', 'holiday_planner', $root) : $url;
}

function hmtzhb_hreflang($links) {
    $route = hmtzhb_route();
    if (!$route || !is_array($links)) { return $links; }
    foreach ($links as $locale => $url) {
        if (!is_string($locale) || !preg_match('/^(tr|en)(?:-|$)/i', $locale, $match)) { continue; }
        $id = HMT_Registry::verified_page_id($route['city'], strtolower($match[1]));
        $root = $id ? get_permalink($id) : false;
        if ($root) { $links[$locale] = add_query_arg('hmt_konu', 'holiday_planner', $root); }
    }
    return $links;
}
add_action('wp', static function () {
    if (!hmtzhb_route()) { return; }
    foreach (array('get_canonical_url', 'rank_math/frontend/canonical', 'thinkrank_canonical_url', 'wpseo_canonical') as $hook) {
        add_filter($hook, 'hmtzhb_canonical', PHP_INT_MAX);
    }
    add_filter('pll_rel_hreflang_attributes', 'hmtzhb_hreflang', PHP_INT_MAX);
});

/** Form labels are generic; city names and route text come from the city record. */
function hmtzhb_i18n($lang) {
    static $all = null;
    if ($all === null) {
        $all = array(
            'tr' => array(
                'stamp' => 'GÜNLÜK<br>ROTA',
                'prefs_label' => 'TERCİHLERİN', 'form_step' => '01 / KEŞFİNİ PLANLA',
                'label_city' => '📍 Şehir', 'label_days' => '📅 Tatil süresi',
                'label_style' => '🌿 Tatil tarzı', 'label_accommodation' => '🏨 Konaklama türü',
                'label_budget' => '💰 Bütçe', 'label_transport' => '🚗 Ulaşım',
                'label_travelers' => '👨‍👩‍👧 Kimlerle gidiyorsun?', 'label_interest' => '❤️ İlgi alanı',
                'style_options' => array('mixed'=>'Karışık','nature'=>'Doğa','culture'=>'Tarih & kültür','food'=>'Yeme-içme','relax'=>'Dinlenme'),
                'accommodation_options' => array('any'=>'Fark etmez, sen seç','hotel'=>'Otel','bungalow'=>'Bungalov','camp'=>'Kamp','nature'=>'Doğa konaklaması'),
                'budget_options' => array('any'=>'Fark etmez','economic'=>'Ekonomik','medium'=>'Orta','comfort'=>'Konforlu','premium'=>'Premium'),
                'transport_options' => array('car'=>'Kendi aracım','rental'=>'Kiralık araç','bus'=>'Otobüs','train'=>'Tren','mixed'=>'Toplu taşıma + diğer','any'=>'Fark etmez'),
                'travelers_options' => array('family'=>'Ailemle','couple'=>'Çift olarak','friends'=>'Arkadaşlarımla','solo'=>'Tek başıma'),
                'interest_options' => array('mixed'=>'Her şeyden biraz','nature'=>'Doğa & manzara','sea'=>'Deniz & plaj','history'=>'Tarih & kültür','food'=>'Yemek & gastronomi','adventure'=>'Macera & aktivite','photo'=>'Fotoğraf & keşif','relax'=>'Huzur & dinlenme'),
                'action_help_title' => 'Bir rota, bin keşif.',
                'action_help_text' => 'Seçimlerini değiştirerek planı yeniden oluşturabilirsin.',
                'button_label' => 'Tatil planımı oluştur',
                'footnote' => 'Rotalar örnek programdır; gerçek yol süresi, fiyat ve müsaitlik bilgisi içermez.',
                'load_status' => 'Planlayıcı yükleniyor.', 'result_label' => 'Oluşturulan tatil planı',
                'noscript' => 'Tatil planı oluşturmak için tarayıcınızda JavaScript etkin olmalıdır.',
                'day_one' => 'Gün', 'day_many' => 'Gün',
            ),
            'en' => array(
                'stamp' => 'DAYS<br>TO EXPLORE',
                'prefs_label' => 'YOUR PREFERENCES', 'form_step' => '01 / PLAN YOUR TRIP',
                'label_city' => '📍 City', 'label_days' => '📅 Trip length',
                'label_style' => '🌿 Trip style', 'label_accommodation' => '🏨 Accommodation type',
                'label_budget' => '💰 Budget', 'label_transport' => '🚗 Transport',
                'label_travelers' => '👨‍👩‍👧 Who are you travelling with?', 'label_interest' => '❤️ Interests',
                'style_options' => array('mixed'=>'Mixed','nature'=>'Nature','culture'=>'History & culture','food'=>'Food & dining','relax'=>'Relaxation'),
                'accommodation_options' => array('any'=>'Any, choose for me','hotel'=>'Hotel','bungalow'=>'Bungalow','camp'=>'Camping','nature'=>'Nature stay'),
                'budget_options' => array('any'=>'Any','economic'=>'Economy','medium'=>'Mid-range','comfort'=>'Comfort','premium'=>'Premium'),
                'transport_options' => array('car'=>'My own car','rental'=>'Hire car','bus'=>'Coach','train'=>'Train','mixed'=>'Public transport and other options','any'=>'Any'),
                'travelers_options' => array('family'=>'Family','couple'=>'As a couple','friends'=>'Friends','solo'=>'Solo'),
                'interest_options' => array('mixed'=>'A bit of everything','nature'=>'Nature & scenery','sea'=>'Sea & beaches','history'=>'History & culture','food'=>'Food & gastronomy','adventure'=>'Adventure & activities','photo'=>'Photography & exploration','relax'=>'Peace & relaxation'),
                'action_help_title' => 'Make the route your own.',
                'action_help_text' => 'Change your preferences any time to create a new plan.',
                'button_label' => 'Create my holiday plan',
                'footnote' => 'Routes are suggestions. Check travel times, prices and availability separately.',
                'load_status' => 'Loading the planner.', 'result_label' => 'Your holiday itinerary',
                'noscript' => 'Enable JavaScript in your browser to create a holiday plan.',
                'day_one' => 'day', 'day_many' => 'days',
            ),
        );
    }
    return $all[$lang === 'en' ? 'en' : 'tr'];
}

function hmtzhb_selected($key, $selected) {
    return (string) $key === (string) $selected ? ' selected' : '';
}

function hmtzhb_option_html($value, $label, $selected = '') {
    return '<option value="' . esc_attr($value) . '"' . hmtzhb_selected($value, $selected) . '>' . esc_html($label) . '</option>';
}

function hmtzhb_options_html($items, $selected = '') {
    $html = '';
    foreach ((array) $items as $value => $label) {
        $html .= hmtzhb_option_html($value, $label, $selected);
    }
    return $html;
}

function hmtzhb_day_options($lang) {
    $i18n = hmtzhb_i18n($lang);
    $html = '';
    for ($day = 1; $day <= 30; $day++) {
        $label = $day . ' ' . ($day === 1 ? $i18n['day_one'] : $i18n['day_many']);
        $html .= hmtzhb_option_html($day, $label, $day === 4 ? '4' : '');
    }
    return $html;
}

/** Build the approved form markup with city-localized values. */
function hmtzhb_render_form($route) {
    static $template = null;
    if ($template === null) {
        $path = HMTZHB_DIR . 'assets/planner-form.html';
        $template = is_readable($path) ? file_get_contents($path) : '';
    }
    if (!is_string($template) || $template === '' || strpos($template, 'id="hmtZCreatePlanBtn"') === false) { return ''; }
    $lang = $route['lang'];
    $data = $route['data'];
    $planner = is_array($data['planner'] ?? null) ? $data['planner'] : array();
    $i18n = hmtzhb_i18n($lang);
    $city_name = (string) ($data['names'][$lang] ?? $data['names']['tr'] ?? $route['city']);
    $city_upper = function_exists('mb_strtoupper') ? mb_strtoupper($city_name, 'UTF-8') : strtoupper($city_name);
    $intro_title = (string) ($planner['intro_title'][$lang] ?? $planner['intro_title']['tr'] ?? '');
    $intro_lead = (string) ($planner['intro_lead'][$lang] ?? $planner['intro_lead']['tr'] ?? '');
    $aria = (string) ($planner['aria'][$lang] ?? $planner['aria']['tr'] ?? $city_name);
    $legacy = '';
    if (!empty($planner['legacy_attributes']) && is_array($planner['legacy_attributes'])) {
        foreach ($planner['legacy_attributes'] as $name => $value) {
            if (!is_string($name) || !preg_match('/^data-[a-z0-9-]+$/D', $name) || !is_scalar($value)) { continue; }
            $legacy .= ' ' . $name . '="' . esc_attr((string) $value) . '"';
        }
    }
    $tokens = array(
        '{{city_slug}}' => esc_attr($route['city']),
        '{{city_name}}' => esc_html($city_name),
        '{{city_upper}}' => esc_html($city_upper),
        '{{lang}}' => esc_attr($lang),
        '{{legacy_attributes}}' => $legacy,
        '{{aria}}' => esc_attr($aria),
        '{{intro_title}}' => wp_kses($intro_title, array('em' => array(), 'strong' => array(), 'br' => array())),
        '{{intro_lead}}' => esc_html($intro_lead),
        '{{stamp}}' => $i18n['stamp'],
        '{{prefs_label}}' => esc_html($i18n['prefs_label']),
        '{{form_step}}' => esc_html($i18n['form_step']),
        '{{label_city}}' => esc_html($i18n['label_city']),
        '{{label_days}}' => esc_html($i18n['label_days']),
        '{{label_style}}' => esc_html($i18n['label_style']),
        '{{label_accommodation}}' => esc_html($i18n['label_accommodation']),
        '{{label_budget}}' => esc_html($i18n['label_budget']),
        '{{label_transport}}' => esc_html($i18n['label_transport']),
        '{{label_travelers}}' => esc_html($i18n['label_travelers']),
        '{{label_interest}}' => esc_html($i18n['label_interest']),
        '{{day_options}}' => hmtzhb_day_options($lang),
        '{{style_options}}' => hmtzhb_options_html($i18n['style_options']),
        '{{accommodation_options}}' => hmtzhb_options_html($i18n['accommodation_options']),
        '{{budget_options}}' => hmtzhb_options_html($i18n['budget_options']),
        '{{transport_options}}' => hmtzhb_options_html($i18n['transport_options']),
        '{{travelers_options}}' => hmtzhb_options_html($i18n['travelers_options']),
        '{{interest_options}}' => hmtzhb_options_html($i18n['interest_options']),
        '{{action_help_title}}' => esc_html($i18n['action_help_title']),
        '{{action_help_text}}' => esc_html($i18n['action_help_text']),
        '{{button_label}}' => esc_html($i18n['button_label']),
        '{{footnote}}' => esc_html($i18n['footnote']),
        '{{load_status}}' => esc_html($i18n['load_status']),
        '{{result_label}}' => esc_attr($i18n['result_label']),
        '{{noscript}}' => esc_html($i18n['noscript']),
    );
    $markup = strtr($template, $tokens);
    return strpos($markup, '{{') === false ? $markup : '';
}

/** Localized, JSON-safe route payload for the one shared planner engine. */
function hmtzhb_js_config($route) {
    $lang = $route['lang'];
    $data = $route['data'];
    $routes = array();
    foreach ((array) $data['routes'] as $row) {
        if (!is_array($row)) { continue; }
        $name = hmtzhb_localized($row['name'] ?? '', $lang);
        if ($name === '') { continue; }
        $places = array();
        foreach ((array) ($row['places'][$lang] ?? $row['places']['tr'] ?? array()) as $place) {
            if (is_string($place) && $place !== '') { $places[] = $place; }
        }
        if (!$places) { continue; }
        $canonical_places = array();
        foreach ((array) ($row['places']['tr'] ?? array()) as $place) {
            if (is_string($place) && $place !== '') { $canonical_places[] = $place; }
        }
        $routes[] = array(
            'name' => $name,
            'type' => sanitize_key((string) ($row['type'] ?? 'mixed')),
            'area' => sanitize_key((string) ($row['area'] ?? '')),
            'search' => trim(hmtzhb_localized($row['name'] ?? '', 'tr') . ' ' . implode(' ', $canonical_places)),
            'places' => $places,
            'breakfast' => hmtzhb_localized($row['breakfast'] ?? '', $lang),
            'lunch' => hmtzhb_localized($row['lunch'] ?? '', $lang),
            'dinner' => hmtzhb_localized($row['dinner'] ?? '', $lang),
            'hotel' => hmtzhb_localized($row['hotel'] ?? '', $lang),
            'bungalow' => hmtzhb_localized($row['bungalow'] ?? '', $lang),
            'camp' => hmtzhb_localized($row['camp'] ?? '', $lang),
            'nature' => hmtzhb_localized($row['nature'] ?? '', $lang),
            'access' => hmtzhb_localized($row['access'] ?? '', $lang),
        );
    }
    $areas = array();
    $order = array();
    foreach ((array) ($data['areas'] ?? array()) as $area) {
        if (!is_array($area)) { continue; }
        $key = sanitize_key((string) ($area['key'] ?? ''));
        if ($key === '') { continue; }
        $areas[$key] = hmtzhb_localized($area['name'] ?? '', $lang);
        $order[] = $key;
    }
    $keywords = array();
    foreach ((array) ($data['keywords']['tr'] ?? array()) as $group => $words) {
        $group = sanitize_key((string) $group);
        if ($group === '' || !is_array($words)) { continue; }
        $keywords[$group] = array_values(array_filter(array_map('sanitize_text_field', array_map('strval', $words)), 'strlen'));
    }
    return array(
        'city' => $route['city'],
        'lang' => $lang,
        'name' => hmtzhb_localized($data['names'] ?? '', $lang),
        'areaOrder' => $order,
        'areas' => $areas,
        'keywords' => $keywords,
        'defaults' => array('style' => 'mixed', 'accommodation' => 'any', 'budget' => 'any', 'transport' => 'car', 'travelers' => 'family', 'interest' => 'mixed'),
        'routes' => $routes,
    );
}

function hmtzhb_localized($value, $lang) {
    if (is_string($value)) { return $value; }
    if (!is_array($value)) { return ''; }
    $lang = $lang === 'en' ? 'en' : 'tr';
    if (isset($value[$lang]) && is_string($value[$lang])) { return $value[$lang]; }
    if (isset($value['tr']) && is_string($value['tr'])) { return $value['tr']; }
    return '';
}

function hmtzhb_assets() {
    $route = hmtzhb_route();
    if (!$route) { return; }
    if (!class_exists('HMT_Integrated_Pilot_020')) { return; }
    $base = HMTZHB_URL . 'assets/';
    $editorial_version = HMTZHB_VERSION . (!empty($route['data']['layout']['premium']) ? '-editorial2' : '');
    wp_enqueue_style('hmtzhb-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', array(), null);
    wp_enqueue_style('hmtzhb-planner', $base . 'planner.css', array('hmt-motion-city'), HMTZHB_VERSION);
    wp_enqueue_style('hmtzhb-holiday-layout', $base . 'holiday-layout.css', array('hmtzhb-planner'), $editorial_version);
    wp_enqueue_script('hmtzhb-planner', $base . 'planner.js', array(), $editorial_version, true);
    $config = hmtzhb_js_config($route);
    $config_json = function_exists('wp_json_encode')
        ? wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        : json_encode($config, JSON_UNESCAPED_UNICODE);
    if (is_string($config_json) && $config_json !== '') {
        wp_add_inline_script('hmtzhb-planner', 'window.HMT_CITY_PLANNER = ' . $config_json . ';', 'before');
    }
    if (class_exists('HMT_Transport_Beach_Parity')) {
        HMT_Transport_Beach_Parity::booking_assets($route['lang'] === 'en');
    }
}
add_action('wp_enqueue_scripts', 'hmtzhb_assets', 30);

/** Mark the resolved city route for the generic layout styles. */
function hmtzhb_body_class($classes) {
    $route = hmtzhb_route();
    if ($route) {
        $classes[] = 'hmt-holiday-city';
        $classes[] = 'hmt-holiday-city-' . sanitize_html_class($route['city']);
        $classes[] = 'hmt-holiday-lang-' . ($route['lang'] === 'en' ? 'en' : 'tr');
    }
    return $classes;
}
add_filter('body_class', 'hmtzhb_body_class', 30);

/** Insert the shared form immediately after the topic heading. */
function hmtzhb_inject($content) {
    $route = hmtzhb_route();
    if (!$route || !is_main_query() || !in_the_loop() || get_the_ID() !== $route['id']) { return $content; }
    if (!is_string($content) || strpos($content, 'hmtip--motion hmtip--topic') === false
        || strpos($content, 'id="hmtip-topic-guide"') === false
        || strpos($content, 'data-hmt-holiday-planner="1"') !== false
        || strpos($content, 'id="hmtZPlannerForm"') !== false) { return $content; }
    $body = '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    $start = strpos($content, $body);
    if ($start === false) { return $content; }
    $heading_start = strpos($content, '<h2 ', $start + strlen($body));
    $heading_end = $heading_start !== false ? strpos($content, '</h2>', $heading_start) : false;
    if ($heading_end === false || $heading_end > $start + 1200) { return $content; }
    $markup = hmtzhb_render_form($route);
    if ($markup === '') { return $content; }
    $pos = $heading_end + strlen('</h2>');
    return hmtzhb_booking(substr($content, 0, $pos) . $markup . substr($content, $pos), $route['lang']);
}
add_filter('the_content', 'hmtzhb_inject', 99, 1);

/** Preserve the approved booking/affiliate block when the banner supplies it. */
function hmtzhb_booking($content, $language) {
    if (!in_array($language, array('tr', 'en'), true) || !class_exists('HMT_Transport_Beach_Parity')) { return $content; }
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

/** Balanced tag extraction, fail-closed. */
function hmtzhb_balanced($html, $offset, $tag) {
    if (!is_string($html) || $offset === false || $offset < 0) { return false; }
    $tail = substr($html, $offset);
    if (!preg_match_all('~</?' . preg_quote($tag, '~') . '\b[^>]*>~i', $tail, $tags, PREG_OFFSET_CAPTURE)) { return false; }
    $depth = 0;
    foreach ($tags[0] as $found) {
        $token = $found[0];
        if (stripos($token, '</' . $tag) === 0) {
            $depth--;
            if ($depth === 0) { return substr($html, $offset, $found[1] + strlen($token)); }
        } else {
            $depth++;
        }
        if ($depth < 0) { return false; }
    }
    return false;
}

function hmtzhb_replace_once($subject, $old, $new = '') {
    if (!is_string($old) || $old === '' || substr_count($subject, $old) !== 1) { return false; }
    return str_replace($old, $new, $subject);
}

/** City-agnostic ordering adapter. A design-layer layout marker wins when present. */
function hmtzhb_holiday_layout($content) {
    $route = hmtzhb_route();
    if (!$route || !is_string($content)) { return $content; }
    if (strpos($content, '<!-- hmt-holiday-layout-v1 -->') !== false
        || strpos($content, '<!-- hmt-dc-holiday-layout-v1 -->') !== false) { return $content; }
    if (strpos($content, 'data-hmt-holiday-planner="1"') === false
        || strpos($content, 'id="hmtip-topic-guide"') === false
        || strpos($content, 'id="hmtip-district-guide"') === false) { return $content; }
    $lang = $route['lang'];
    $data = $route['data'];
    $layout = is_array($data['layout'] ?? null) ? $data['layout'] : array();
    $kicker = hmtzhb_localized($layout['kicker'] ?? '', $lang);
    $title = hmtzhb_localized($layout['title'] ?? '', $lang);
    $lead = hmtzhb_localized($layout['lead'] ?? '', $lang);
    $prefixes = (array) ($layout['prefixes'][$lang] ?? array());
    $labels = (array) ($layout['labels'][$lang] ?? array());
    $route_titles = (array) ($layout['route_titles'][$lang] ?? array());
    $tip_suffix = hmtzhb_localized($layout['tip_no_suffix'] ?? '', $lang);
    $district_kicker = hmtzhb_localized($layout['district_kicker'] ?? '', $lang);
    if ($kicker === '' || $title === '' || $lead === '' || count($prefixes) !== 5 || count($labels) !== 5
        || count($route_titles) !== 2) { return $content; }

    $hero_at = strpos($content, '<header class="hmtip__hero hmtmotion__cover"');
    $hero_end = $hero_at === false ? false : strpos($content, '</header>', $hero_at);
    $guide_open = '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    $guide_at = strpos($content, $guide_open);
    $title_html = '<h2 class="hmtip__sectiontitle">' . esc_html($title) . '</h2>';
    $title_at = $guide_at === false ? false : strpos($content, $title_html, $guide_at);
    if ($hero_end === false || $guide_at === false || $title_at === false || $title_at > $guide_at + 1200) { return $content; }

    $planner_at = strpos($content, '<section class="hmtz-planner"', $guide_at);
    if ($planner_at === false || strpos(substr($content, $planner_at, 220), 'data-hmt-holiday-planner="1"') === false) { return $content; }
    $planner = hmtzhb_balanced($content, $planner_at, 'section');
    if (!$planner || substr_count($planner, 'id="hmtZCreatePlanBtn"') !== 1) { return $content; }
    $planner_end = $planner_at + strlen($planner);
    if (preg_match('~^\s*(<noscript>.*?</noscript>)~si', substr($content, $planner_end), $noscript)) {
        $planner .= $noscript[0];
        $planner_end += strlen($noscript[0]);
    }

    $banner = '';
    $banner_at = strpos($content, '<div class="hmtcb-topic-placement" data-hmtcb-topic="holiday_planner" data-hmtcb-placement="top">');
    if ($banner_at !== false) {
        $banner = hmtzhb_balanced($content, $banner_at, 'div');
        if (!$banner) { return $content; }
    } elseif (strpos($content, 'data-hmtcb-placement="top"') !== false) {
        return $content;
    }

    $cursor = $planner_end;
    $tips = '';
    foreach ($prefixes as $index => $prefix) {
        if (!preg_match('~^\s*<p>(.*?)</p>~su', substr($content, $cursor), $match)) { return $content; }
        if (strpos($match[1], $prefix) !== 0) { return $content; }
        $detail = trim(substr($match[1], strlen($prefix)));
        if ($detail === '') { return $content; }
        $tips .= '<article class="hmt-holiday-tip"><span class="hmt-holiday-tip-no">0' . ($index + 1) . esc_html($tip_suffix)
            . '</span><h3>' . esc_html((string) ($labels[$index] ?? '')) . '</h3><p>' . $detail . '</p></article>';
        $cursor += strlen($match[0]);
    }
    $route_sections = '';
    foreach ($route_titles as $index => $expected_title) {
        $open = '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $index . '">';
        if (substr($content, $cursor, strlen($open)) !== $open) {
            $cursor += strspn($content, " \r\n\t", $cursor);
        }
        if (substr($content, $cursor, strlen($open)) !== $open) { return $content; }
        $section = hmtzhb_balanced($content, $cursor, 'section');
        if (!$section || strpos($section, '<h3>' . esc_html($expected_title) . '</h3>') === false) { return $content; }
        $route_sections .= $section;
        $cursor += strlen($section);
    }
    $original = substr($content, $planner_end, $cursor - $planner_end);
    if ($original === '' || substr_count($content, $original) !== 1) { return $content; }

    $intro = '<!-- hmt-holiday-layout-v1 -->'
        . '<section class="hmt-holiday-editorial" aria-labelledby="hmt-holiday-guide-title">'
        . '<span class="hmt-holiday-kicker">' . esc_html($kicker) . '</span>'
        . '<h2 class="hmtip__sectiontitle" id="hmt-holiday-guide-title">' . esc_html($title) . '</h2>'
        . '<p class="hmt-holiday-lead">' . esc_html($lead) . '</p>'
        . '<div class="hmt-holiday-tips">' . $tips . '</div>'
        . '<div class="hmt-holiday-route-grid">' . $route_sections . '</div>'
        . '</section>';

    $work = hmtzhb_replace_once($content, $original);
    if ($work === false) { return $content; }
    foreach (array($title_html, $planner, $banner) as $block) {
        if ($block === '') { continue; }
        $work = hmtzhb_replace_once($work, $block);
        if ($work === false) { return $content; }
    }
    $work = preg_replace('~<p><a class="hmtmotion__button" href="[^"]*#hmtip-topics">(?:Diğer konuları keşfet|Explore other topics) →</a></p>~u', '', $work, 1);
    if (!is_string($work)) { return $content; }

    $hero_end = strpos($work, '</header>', strpos($work, '<header class="hmtip__hero hmtmotion__cover"'));
    $guide_at = strpos($work, $guide_open);
    if ($hero_end === false || $guide_at === false) { return $content; }
    $work = substr_replace($work, $intro, $hero_end + strlen('</header>'), 0);
    $guide_at = strpos($work, $guide_open);
    $work = substr_replace($work, $planner . $banner, $guide_at + strlen($guide_open), 0);

    $district_open = '<section id="hmtip-district-guide" class="hmtmotion__district-guide" aria-labelledby="hmt-district-title">';
    if ($district_kicker !== '' && substr_count($work, $district_open) === 1) {
        $work = str_replace($district_open, $district_open . '<span class="hmt-holiday-kicker">' . esc_html($district_kicker) . '</span>', $work);
    }
    $generic_guide = '<section class="hmtip__topicbody hmtmotion__topicbody hmt-holiday-generic" id="hmtip-topic-guide">';
    $generic_district = '<section id="hmtip-district-guide" class="hmtmotion__district-guide hmt-holiday-generic" aria-labelledby="hmt-district-title">';
    if (substr_count($work, $guide_open) === 1) {
        $work = str_replace($guide_open, $generic_guide, $work);
    }
    if (substr_count($work, $district_open) === 1) {
        $work = str_replace($district_open, $generic_district, $work);
    }
    return hmtzhb_premium_editorial($work, $route);
}
add_filter('the_content', 'hmtzhb_holiday_layout', 3001, 1);

/** Optional, city-data driven editorial display. The planner engine is not modified. */
function hmtzhb_premium_block($html, $pattern, $tag) {
    if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) !== 1) return false;
    $offset = $matches[0][0][1];
    $block = hmtzhb_balanced($html, $offset, $tag);
    return is_string($block) && $block !== '' ? array($offset, $block) : false;
}
function hmtzhb_premium_editorial($html, $route) {
    $p = $route['data']['layout']['premium'] ?? null;
    if (!is_array($p) || ($p['schema'] ?? 0) !== 1 || strpos($html, '<!-- hmt-holiday-premium-v2 -->') !== false) return $html;
    if (count($p['featured'] ?? array()) !== 4 || !function_exists('hmt_places_shared_image')) return $html;
    $lang = $route['lang']; $en = $lang === 'en';
    $local = static function ($v) use ($lang) { return hmtzhb_localized($v, $lang); };
    $e = static function ($v) use ($local) { return esc_html($local($v)); };
    $hero_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $route['city'], 'holiday_planner', $lang);
    if (!$hero_id || !wp_attachment_is_image($hero_id)) $hero_id = (int) ($p['hero_image_id'] ?? 0);
    $hero_url = $hero_id && wp_attachment_is_image($hero_id) ? wp_get_attachment_image_url($hero_id, 'full') : '';
    if (!$hero_url) return $html;
    $cards = '';
    $root = get_permalink((int) $route['id']);
    $places_url = add_query_arg('hmt_konu', 'places', $root);
    foreach ($p['featured'] as $card) {
        $image = hmt_places_shared_image($route['city'], array('id'=>(string)($card['place_id']??''), 'image_id'=>(int)($card['image_id']??0)), $lang);
        if (!$image || empty($card['destination']) || !is_string($card['destination'])) return $html;
        $map = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($card['destination']);
        $cards .= '<article class="hmt-holiday-feature"><div class="hmt-holiday-feature-photo"><img src="'.esc_url($image).'" alt="'.esc_attr($local($card['alt'])).'" loading="lazy" decoding="async"></div>'
            .'<div class="hmt-holiday-feature-body"><span class="hmt-holiday-kicker">'.$e($card['district']).'</span><h3>'.$e($card['title']).'</h3><p>'.$e($card['description']).'</p>'
            .'<div class="hmt-holiday-feature-facts"><span><strong>'.($en?'Suggested time':'Önerilen süre').'</strong> '.$e($card['duration']).'</span><span><strong>'.($en?'Experience':'Keşif türü').'</strong> '.$e($card['experience']).'</span></div>'
            .'<p class="hmt-holiday-feature-route"><strong>'.($en?'Your route':'Keşif rotan').'</strong><span>'.$e($card['route']).'</span></p><p><strong>'.($en?'Getting there: ':'Ulaşım: ').'</strong>'.$e($card['access']).'</p>'
            .'<div class="hmt-holiday-feature-actions"><a class="hmtmotion__button" href="'.esc_url($map).'" target="_blank" rel="noopener noreferrer">'.($en?'Get directions':'Yol tarifi al').' ↗</a><a href="'.esc_url($places_url).'">'.($en?'Explore the places guide':'Gezilecek yerleri keşfet').' ↗</a></div></div></article>';
    }
    $featured = '<!-- hmt-holiday-premium-v2 --><section class="hmt-holiday-featured" aria-labelledby="hmt-holiday-featured-title"><span class="hmt-holiday-kicker">'.($en?'FOUR SPECIAL DISCOVERIES':'DÖRT ÖZEL KEŞİF').'</span><h2 id="hmt-holiday-featured-title" class="hmtip__sectiontitle">'.$e($p['featured_title']).'</h2><p class="hmt-holiday-feature-lead">'.$e($p['featured_lead']).'</p><div class="hmt-holiday-feature-grid">'.$cards.'</div></section>';
    $tips = hmtzhb_premium_block($html, '~<div class="hmt-holiday-tips">~', 'div');
    $grid = hmtzhb_premium_block($html, '~<div class="hmt-holiday-route-grid">~', 'div');
    $district = hmtzhb_premium_block($html, '~<section\b[^>]*\bid="hmtip-district-guide"[^>]*>~', 'section');
    $topics = hmtzhb_premium_block($html, '~<section\b[^>]*\sid="(?:hmtip-topics|hmtmotion-more-guides)"[^>]*>~', 'section');
    $bottom = hmtzhb_premium_block($html, '~<div class="hmtcb-topic-placement" data-hmtcb-topic="holiday_planner" data-hmtcb-placement="bottom">~', 'div');
    $hero = hmtzhb_premium_block($html, '~<header class="hmtip__hero hmtmotion__cover[^"<>]*">~', 'header');
    if (!$tips || !$grid || !$district || !$topics || !$bottom || !$hero) return $html;
    if (preg_match_all('~<article class="hmt-holiday-tip">~', $tips[1], $m, PREG_OFFSET_CAPTURE) !== 5) return $html;
    $late_start = $m[0][3][1];
    $late_end = strrpos($tips[1], '</div>');
    if ($late_end === false || $late_end <= $late_start) return $html;
    $late = '<section class="hmt-holiday-late" aria-labelledby="hmt-holiday-late-title"><h2 class="hmtip__sectiontitle" id="hmt-holiday-late-title">'.$e($p['late_title']).'</h2><div class="hmt-holiday-tips">'.substr($tips[1], $late_start, $late_end-$late_start).'</div>'.$grid[1].'</section>';
    $short_tips = substr($tips[1], 0, $late_start).'</div>';
    $faq = '<section class="hmt-holiday-faq" aria-labelledby="hmt-holiday-faq-title"><h2 class="hmtip__sectiontitle" id="hmt-holiday-faq-title">'.$e($p['faq_title']).'</h2><p class="hmt-holiday-warning">'.$e($p['warning']).'</p>';
    foreach ((array)($p['faq']??array()) as $item) {
        if (!is_array($item) || $local($item['q']??'') === '' || $local($item['a']??'') === '') return $html;
        $faq .= '<details><summary>'.$e($item['q']).'</summary><p>'.$e($item['a']).'</p></details>';
    }
    $faq .= '</section>';
    $hero_image = '<img src="'.esc_url($hero_url).'" alt="'.esc_attr($local($p['hero_alt']??'')).'" fetchpriority="high" decoding="async">';
    $covertext = '<div class="hmtmotion__covertext">';
    $ct = strpos($hero[1], $covertext);
    if ($ct === false) return $html;
    $head = substr($hero[1],0,$ct);
    $tail = substr($hero[1],$ct);
    $count = preg_match_all('~<img\b[^>]*>~i',$head,$unused);
    if ($count > 1) return $html;
    if ($count === 1) $head = preg_replace('~<img\b[^>]*>~i',$hero_image,$head,1);
    else $head .= $hero_image;
    if (!is_string($head)) return $html;
    $new_hero = $head.$tail;
    // Atomic transformation: refuse ambiguous boundaries; preserve all original blocks byte-for-byte except the intentional changes.
    $work = $html;
    foreach (array(array($tips[1],$short_tips),array($grid[1],$featured),array($hero[1],$new_hero),array($topics[1],''),array($bottom[1],'')) as $replace) {
        $work = hmtzhb_replace_once($work,$replace[0],$replace[1]);
        if ($work === false) return $html;
    }
    $work = hmtzhb_replace_once($work, $district[1], $late.$district[1].$faq.$bottom[1].$topics[1]);
    if ($work === false) return $html;
    return $work;
}


/** Keep the planner script interactive when LiteSpeed's Delay JS feature is enabled. */
function hmtzhb_litespeed_js_excludes($list) {
    if (!hmtzhb_is_target_route() || !is_array($list)) { return $list; }
    return array_values(array_unique(array_merge($list, array(
        'hmt-zonguldak-holiday-bridge/assets/planner.js',
    ))));
}
add_filter('litespeed_optm_js_defer_exc', 'hmtzhb_litespeed_js_excludes');
add_filter('litespeed_optm_gm_js_exc', 'hmtzhb_litespeed_js_excludes');
