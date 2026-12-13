<?php
/**
 * Focused checks for the central page → (province, topic) resolution.
 *
 * Run without WordPress or a database:
 *   php plugins/hmt-design-center/tests/page-context.php
 */
define('ABSPATH', __DIR__);

$GLOBALS['page_langs'] = array();
$GLOBALS['ancestors'] = array();
$GLOBALS['pages_by_root'] = array();

function hmt_test_fold($value) {
    $value = strtr((string) $value, array(
        'İ' => 'I', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g',
        'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c',
    ));
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($value)), '-');
}
function sanitize_title($value) { return hmt_test_fold($value); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $value)); }
function get_post_ancestors($id) { return $GLOBALS['ancestors'][(int) $id] ?? array(); }
function pll_get_post_language($id, $field = 'slug') { return $GLOBALS['page_langs'][(int) $id] ?? 'tr'; }
function pll_get_post($id, $lang = '') { return (int) (($GLOBALS['translations'][(int) $id] ?? array())[$lang] ?? 0); }
function get_pages($args) { if (($args['lang'] ?? getenv('TEST_LANG')) !== ($args['child_of']===211?'tr':'en')) return []; return $GLOBALS['pages_by_root'][(int) ($args['child_of'] ?? 0)] ?? array(); }

$GLOBALS['topic_labels'] = array(
    'places' => array('tr' => 'Gezilecek Yerler', 'en' => 'Places to Visit'),
    'holiday_planner' => array('tr' => 'Tatil Planlayıcı', 'en' => 'Holiday Planner'),
    'events' => array('tr' => 'Etkinlik & Deneyimler', 'en' => 'Events & Experiences'),
    'restaurants' => array('tr' => 'Restoranlar', 'en' => 'Restaurants'),
    'accommodation' => array('tr' => 'Konaklama', 'en' => 'Accommodation'),
    'beaches' => array('tr' => 'Deniz & Plajlar', 'en' => 'Beaches'),
    'transport' => array('tr' => 'Ulaşım', 'en' => 'Transport'),
    'history' => array('tr' => 'Tarih & Kültür', 'en' => 'History & Culture'),
    'shopping' => array('tr' => 'Alışveriş', 'en' => 'Shopping'),
    'education' => array('tr' => 'Eğitim', 'en' => 'Education'),
    'medical' => array('tr' => 'Medikal', 'en' => 'Medical'),
    'pharmacies' => array('tr' => 'Eczaneler', 'en' => 'Pharmacies'),
    'private_clinics' => array('tr' => 'Özel Klinikler', 'en' => 'Private Clinics'),
    'dentistry' => array('tr' => 'Diş Sağlığı', 'en' => 'Dental Health'),
    'psychology' => array('tr' => 'Psikoloji', 'en' => 'Psychology'),
    'opticians' => array('tr' => 'Optikler', 'en' => 'Opticians'),
    'hearing_aids' => array('tr' => 'İşitme Cihazları', 'en' => 'Hearing Aids'),
    'economy' => array('tr' => 'Ekonomi & OSB', 'en' => 'Economy & Industrial Zones'),
    'municipality' => array('tr' => 'Belediyecilik & Projeler', 'en' => 'Municipality & Projects'),
    'sports' => array('tr' => 'Spor', 'en' => 'Sports'),
    'about' => array('tr' => 'Hakkında', 'en' => 'About'),
);
function hmt_dc_design_topics() {
    $out = array('home' => 'Şehir ana sayfa', 'health' => 'Sağlık');
    foreach ($GLOBALS['topic_labels'] as $key => $labels) { $out[$key] = $labels['tr']; }
    return $out;
}

class HMT_Registry {
    public static function topic($key) { return $GLOBALS['topic_labels'][$key] ?? null; }
    public static function province($slug) {
        if ($slug === 'bartin') { return array('tr' => 'Bartın', 'shared_guide' => true); }
        if ($slug === 'bolu') { return array('tr' => 'Bolu', 'shared_guide' => false); }
        return null;
    }
    public static function province_for_page($id) {
        $map = array(211 => array('bolu', 'tr'), 5180 => array('bolu', 'en'), 6984 => array('zonguldak', 'tr'), 6985 => array('zonguldak', 'en'));
        return $map[(int) $id] ?? array('', '');
    }
    public static function translation_id($slug,$lang) {
        return self::verified_page_id($slug,$lang==='en'?'tr':'en');
    }
    public static function verified_page_id($slug, $lang) {
        if ($slug === 'zonguldak') { return $lang === 'en' ? 6985 : 6984; }
        return $slug === 'bolu' ? ($lang === 'en' ? 5180 : 211) : 0;
    }
}

require __DIR__ . '/../includes/page-context.php';

$failures = 0;
function check($name, $actual, $expected) {
    global $failures;
    if ($actual === $expected) {
        echo "PASS {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

foreach (array(
    'bolu-alisveris' => 'shopping',
    'bolu-gezilecek-yerler' => 'places',
    'bolu-saglik' => 'health',
    'bolu-tatil-planlayici' => 'holiday_planner',
    'bolu-dis-sagligi' => 'dentistry',
    'bolu-isitme-cihazlari' => 'hearing_aids',
    'bolu-ozel-klinikler' => 'private_clinics',
    'bolu--ozel-klinikler' => 'private_clinics',
    'bolude-spor' => 'sports',
    'bolu-belediye' => 'municipality',
    'bolu-optik' => 'opticians',
    'bolu-optikler' => 'opticians',
    'bolu-hakkinda' => 'about',
    'bolu-ekonomi-osb' => 'economy',
    'bolu-shopping' => 'shopping',
    'bolu-places-to-visit' => 'places',
    'bolu-ilceleri' => '',
) as $slug => $expected) {
    check('slug ' . $slug, hmt_dc_topic_from_slug($slug), $expected);
}

check('province root', hmt_dc_province_for_page_id(211), 'bolu');
$GLOBALS['ancestors'][1559] = array(211);
check('province ancestor', hmt_dc_province_for_page_id(1559), 'bolu');
check('unknown province', hmt_dc_province_for_page_id(999), '');

check('integrated zonguldak', hmt_dc_city_uses_integrated_topic('zonguldak'), true);
check('integrated bartin', hmt_dc_city_uses_integrated_topic('bartin'), true);
check('separate bolu', hmt_dc_city_uses_integrated_topic('bolu'), false);

$GLOBALS['pages_by_root'][211] = array(
    (object) array('ID' => 1559, 'post_name' => 'bolu-alisveris'),
    (object) array('ID' => 1583, 'post_name' => 'bolu-gezilecek-yerler'),
    (object) array('ID' => 1619, 'post_name' => 'bolu-tatil-planlayici'),
    (object) array('ID' => 1584, 'post_name' => 'bolu-tarih-kultur'),
    (object) array('ID' => 9001, 'post_name' => 'bolu-shopping'),
    (object) array('ID' => 9003, 'post_name' => 'bolu-psikoloji'),
);
$GLOBALS['pages_by_root'][5180] = array(
    (object) array('ID' => 9059, 'post_name' => 'bolu-shopping'),
    (object) array('ID' => 9060, 'post_name' => 'bolu-history'),
);
$GLOBALS['page_langs'][9001] = 'en';
$GLOBALS['page_langs'][9003] = 'en';
$GLOBALS['page_langs'][9059] = 'en';
$GLOBALS['page_langs'][9060] = 'en';
$GLOBALS['translations'][1559] = array('tr' => 1559, 'en' => 9059);
$GLOBALS['translations'][9059] = array('tr' => 1559, 'en' => 9059);
$GLOBALS['translations'][1584] = array('tr' => 1584);
$GLOBALS['translations'][9060] = array('en' => 9060);
if (getenv('TEST_LANG')) {
    function add_action(...$args){}
    function add_filter(...$args){}
    function hmt_dc_shop_import(){}
    require __DIR__.'/../includes/topic-renderer.php';
    $GLOBALS['pages_by_root'][5180] = [];
    $GLOBALS['pages_by_root'][1515] = [(object)['ID'=>1561,'post_name'=>'bolu-shopping']];
    $GLOBALS['translations'][1559]['en']=1561;
    $GLOBALS['translations'][1561]=['tr'=>1559,'en'=>1561];
    $GLOBALS['page_langs'][1561]='en';
    check('TR target from '.getenv('TEST_LANG'),hmt_dc_renderer_target('shopping','bolu','tr'),1559);
    check('EN target from '.getenv('TEST_LANG'),hmt_dc_renderer_target('shopping','bolu','en'),5180);
    check('old EN stays source only',hmt_dc_topic_page_id('bolu','shopping','en'),0);
    exit($failures ? 1 : 0);
}
check('topic page shopping', hmt_dc_topic_page_id('bolu', 'shopping'), 1559);
check('topic page places', hmt_dc_topic_page_id('bolu', 'places'), 1583);
check('topic page holiday', hmt_dc_topic_page_id('bolu', 'holiday_planner'), 1619);
check('topic page sports absent', hmt_dc_topic_page_id('bolu', 'sports'), 0);
check('topic page language filter', hmt_dc_topic_page_id('bolu', 'psychology'), 0);
check('topic pair verified', hmt_dc_topic_page_pair('bolu', 'shopping'), array('tr' => 1559, 'en' => 9059));
check('topic pair unlinked rejected', hmt_dc_topic_page_pair('bolu', 'history'), array('tr' => 1584, 'en' => 0));
check('topic pair missing en', hmt_dc_topic_page_pair('bolu', 'places'), array('tr' => 1583, 'en' => 0));
check('preview home tr root', hmt_dc_preview_page_id('home', 'bolu', 'tr'), 211);
check('preview home en root', hmt_dc_preview_page_id('home', 'bolu', 'en'), 5180);
check('preview shopping tr pair', hmt_dc_preview_page_id('shopping', 'bolu', 'tr'), 1559);
check('preview shopping en pair', hmt_dc_preview_page_id('shopping', 'bolu', 'en'), 9059);
check('preview history en unverified', hmt_dc_preview_page_id('history', 'bolu', 'en'), 0);
check('preview sports absent', hmt_dc_preview_page_id('sports', 'bolu', 'tr'), 0);
check('preview integrated tr', hmt_dc_preview_page_id('places', 'zonguldak', 'tr'), 6984);
check('preview integrated en', hmt_dc_preview_page_id('places', 'zonguldak', 'en'), 6985);
check('reason empty for a verified target', hmt_dc_renderer_preview_reason('shopping', 'bolu', 'tr'), '');
check('reason for an unverified EN pair', hmt_dc_renderer_preview_reason('history', 'bolu', 'en'), 'TR/EN Polylang eşleşmesi doğrulanmadı.');
check('reason for a missing province root', hmt_dc_renderer_preview_reason('shopping', 'bayburt', 'tr'), 'İl kökü doğrulanamadı (yayında değil, yanlış üst sayfa veya Polylang dili uyuşmuyor).');

exit($failures === 0 ? 0 : 1);
