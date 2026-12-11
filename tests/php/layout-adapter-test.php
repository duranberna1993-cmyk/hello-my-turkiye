<?php
/**
 * Layout adapter contract test for the shared holiday planner bridge.
 *
 * Stubs the small WordPress surface the bridge touches, resolves a Bartın
 * holiday route from a fake Registry, and checks the generic layout adapter.
 *
 * Run: php tests/php/layout-adapter-test.php
 */

define('ABSPATH', __DIR__ . '/');

$failures = array();
function check($condition, $label, $detail = '') {
    global $failures;
    if (!$condition) { $failures[] = $label . ($detail !== '' ? ': ' . $detail : ''); }
}

// --- WordPress stubs -------------------------------------------------------
function plugin_dir_path($file) { return rtrim(dirname($file), '/') . '/'; }
function plugin_dir_url($file) { return 'https://staging.example.test/wp-content/plugins/' . basename(dirname($file)) . '/'; }
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function add_filter($hook, $callback, $priority = 10, $args = 1) {}
function is_singular($type = '') { return true; }
function is_preview() { return false; }
function is_feed() { return false; }
function is_embed() { return false; }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function sanitize_text_field($text) { return trim(strip_tags((string) $text)); }
function sanitize_title($title) { return sanitize_key($title); }
function sanitize_html_class($class) { return preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $class); }
function wp_unslash($value) { return $value; }
function get_queried_object_id() { return 7349; }
function pll_get_post_language($id, $field = 'slug') { return 7349 === (int) $id ? 'tr' : 'en'; }
function pll_get_post($id, $lang) { return $lang === 'tr' ? 7349 : 7351; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return $url; }
function wp_kses($text, $allowed) { return $text; }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_json_encode($value, $flags = 0, $depth = 512) { return json_encode($value, $flags, $depth); }
function wp_enqueue_style(...$args) {}
function wp_enqueue_script(...$args) {}
function wp_add_inline_script(...$args) {}
function home_url($path = '/') { return 'https://staging.example.test/hmt-test' . $path; }

final class HMT_Central_Core {
    public static function staging_base_path() { return 'hmt-test'; }
}

final class HMT_Registry {
    private static $pages = array('tr' => 7349, 'en' => 7351);
    public static function province_for_page($id) {
        if (7349 === (int) $id) { return array('bartin', 'tr'); }
        if (7351 === (int) $id) { return array('bartin', 'en'); }
        return null;
    }
    public static function verified_page_id($city, $lang) {
        return 'bartin' === $city ? (self::$pages[$lang] ?? 0) : 0;
    }
    public static function translation_id($city, $lang) {
        return 'bartin' === $city ? (self::$pages[$lang === 'tr' ? 'en' : 'tr'] ?? 0) : 0;
    }
    public static function topic($key) { return 'holiday_planner' === $key ? array('tr' => array('key' => $key), 'en' => array('key' => $key)) : null; }
    public static function province($city) { return 'bartin' === $city ? array('tr' => 'Bartın', 'en' => 'Bartın', 'shared_guide' => true) : array(); }
}

$_GET['hmt_konu'] = 'holiday_planner';

require dirname(__DIR__, 2) . '/plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php';

// --- Route resolution ------------------------------------------------------
$route = hmtzhb_route();
check(is_array($route) && 'bartin' === $route['city'] && 'tr' === $route['lang'], 'route resolves Bartın TR from Registry');

// --- Rendered form ---------------------------------------------------------
$form = $route ? hmtzhb_render_form($route) : '';
check($form !== '', 'form renders');
check(strpos($form, 'data-hmt-holiday-planner="1"') !== false, 'form has generic marker');
check(strpos($form, 'data-hmt-zonguldak-planner') === false, 'Bartın form has no Zonguldak marker');
check(substr_count($form, 'id="hmtZCreatePlanBtn"') === 1, 'form has one submit button');
check(strpos($form, '{{') === false, 'no unresolved tokens');
check(strpos($form, 'Bartın') !== false, 'form is localized to Bartın');
check(strpos($form, 'Zonguldak') === false, 'form has no Zonguldak leakage');

// --- Synthetic approved topic content -------------------------------------
$city = json_decode(file_get_contents(dirname(__DIR__, 2) . '/plugins/hmt-zonguldak-holiday-bridge/assets/cities/bartin.json'), true);
$layout = $city['layout'];
$lang = 'tr';
$title = $layout['title'][$lang];
$planner = '<section class="hmtz-planner" data-hmt-holiday-planner="1" data-hmt-city="bartin"><form id="hmtZPlannerForm"><button id="hmtZCreatePlanBtn" type="submit">Plan</button></form></section>';
$tips = '';
foreach ($layout['prefixes'][$lang] as $index => $prefix) {
    $tips .= '<p>' . $prefix . ' Örnek rehber bilgisi ' . ($index + 1) . '.</p>' . "\n";
}
$sections = '';
foreach ($layout['route_titles'][$lang] as $index => $route_title) {
    $sections .= '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $index . '"><h3>' . $route_title . '</h3><p>Metin.</p></section>' . "\n";
}
$content = '<section class="hmtip hmtip--motion hmtip--topic">'
    . '<header class="hmtip__hero hmtmotion__cover"><h1>Bartın</h1></header>'
    . '<div class="hmtcb-topic-placement" data-hmtcb-topic="holiday_planner" data-hmtcb-placement="top"><div>BANNER</div></div>'
    . '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">'
    . '<h2 class="hmtip__sectiontitle">' . $title . '</h2>'
    . $planner
    . $tips
    . $sections
    . '<p><a class="hmtmotion__button" href="https://staging.example.test/#hmtip-topics">Diğer konuları keşfet →</a></p>'
    . '</section>'
    . '<section id="hmtip-district-guide" class="hmtmotion__district-guide" aria-labelledby="hmt-district-title"><h2>İlçeler</h2></section>'
    . '<section id="hmtip-topics">Konular</section>'
    . '</section>';

$out = hmtzhb_holiday_layout($content);
check($out !== $content, 'layout adapter transformed the content');
check(strpos($out, '<!-- hmt-holiday-layout-v1 -->') !== false, 'layout marker present');
check(strpos($out, '<!-- hmt-dc-holiday-layout-v1 -->') === false, 'no design-center marker invented');
check(substr_count($out, 'id="hmtZCreatePlanBtn"') === 1, 'exactly one planner after layout');
check(substr_count($out, 'data-hmtcb-placement="top"') === 1, 'exactly one top banner after layout');
check(strpos($out, 'hmt-holiday-editorial') !== false, 'editorial wrapper present');
check(strpos($out, '<span class="hmt-holiday-kicker">' . $layout['kicker'][$lang] . '</span>') !== false, 'kicker rendered');
check(strpos($out, $layout['district_kicker'][$lang]) !== false, 'district kicker rendered');
check(strpos($out, 'Diğer konuları keşfet') === false, 'topics link removed by layout');
check(strpos($out, 'hmt-holiday-tip') !== false && substr_count($out, 'class="hmt-holiday-tip"') === 5, 'five tips rendered');
check(substr_count($out, 'hmtmotion__topic-section') === 2, 'two route sections kept');

$positions = array();
foreach (array('hmt-holiday-editorial', 'hmtip-topic-guide', 'hmtz-planner', 'hmtcb-topic-placement', 'hmtip-district-guide') as $marker) {
    $positions[$marker] = strpos($out, $marker);
}
check($positions['hmt-holiday-editorial'] < $positions['hmtip-topic-guide'], 'editorial before guide body');
check($positions['hmtz-planner'] < $positions['hmtcb-topic-placement'], 'planner before banner');
check($positions['hmtcb-topic-placement'] < $positions['hmtip-district-guide'], 'banner before district guide');
check($positions['hmtip-district-guide'] < strpos($out, 'hmtip-topics'), 'district guide before topics');

// --- Fail-closed cases -----------------------------------------------------
$no_title = str_replace('<h2 class="hmtip__sectiontitle">' . $title . '</h2>', '<h2 class="hmtip__sectiontitle">Başka başlık</h2>', $content);
check(hmtzhb_holiday_layout($no_title) === $no_title, 'missing expected title fails closed');

$design_center = '<!-- hmt-dc-holiday-layout-v1 -->' . $content;
check(hmtzhb_holiday_layout($design_center) === $design_center, 'design-layer marker wins');
check(hmtzhb_holiday_layout('<!-- hmt-holiday-layout-v1 -->' . $content) === '<!-- hmt-holiday-layout-v1 -->' . $content, 'already adapted content is untouched');

// --- Result ---------------------------------------------------------------
if ($failures) {
    fwrite(STDERR, json_encode(array('ok' => false, 'failures' => $failures), JSON_UNESCAPED_UNICODE) . "\n");
    exit(1);
}
echo json_encode(array('ok' => true, 'checks' => 'bartin form + layout adapter contract'), JSON_UNESCAPED_UNICODE) . "\n";
