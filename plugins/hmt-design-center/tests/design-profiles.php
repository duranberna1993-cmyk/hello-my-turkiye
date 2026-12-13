<?php
/**
 * Targeted acceptance test for the 23-page design profile layer.
 *
 * Run on the server (no WordPress bootstrap, no database writes):
 *   /opt/cpanel/ea-php83/root/usr/bin/php plugins/hmt-design-center/tests/design-profiles.php
 */
define('ABSPATH', __DIR__);
define('HMT_DC_CM_VERSION', 'test');
define('HMT_DC_CM_SECTION_OPTION', 'hmt_dc_section_images');
define('HMT_DC_CM_UNDO_OPTION', 'hmt_dc_central_media_undo');
define('HMT_DC_CM_PAGE', 'hmt-central-content');

$GLOBALS['options'] = array();
$GLOBALS['logged_in'] = false;
$GLOBALS['can'] = true;

function get_option($key, $default = false) {
    return array_key_exists($key, $GLOBALS['options']) ? $GLOBALS['options'][$key] : $default;
}
function update_option($key, $value, $autoload = null) {
    $GLOBALS['options'][$key] = $value;
    return true;
}
function sanitize_key($key) {
    return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $key));
}
function sanitize_title($key) {
    return trim(preg_replace('/[^a-z0-9\-]+/', '-', strtolower((string) $key)), '-');
}
function sanitize_text_field($value) {
    return trim(strip_tags((string) $value));
}
function sanitize_hex_color($value) {
    return preg_match('/^#[0-9a-f]{6}$/i', (string) $value) ? strtolower((string) $value) : null;
}
function wp_unslash($value) {
    return $value;
}
function wp_json_encode($value) {
    return json_encode($value);
}
function current_time($type) {
    return '2026-12-13 00:00:00';
}
function get_current_user_id() {
    return 1;
}
function get_userdata($id) {
    return (object) array('display_name' => 'Test User');
}
function wp_generate_uuid4() {
    static $i = 0;
    return 'rev-' . (++$i);
}
function wp_verify_nonce($nonce, $action) {
    return $nonce === 'valid' ? 1 : false;
}
function is_user_logged_in() {
    return !empty($GLOBALS['logged_in']);
}
function current_user_can($capability) {
    return !empty($GLOBALS['can']);
}
function check_admin_referer($action, $field = '_wpnonce') {
    return true;
}
function add_filter($hook, $callback, $priority = 10, $args = 1) {
}
function add_action($hook, $callback, $priority = 10, $args = 1) {
}
function esc_html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function esc_attr($value) {
    return esc_html($value);
}

function hmt_dc_defaults() {
    return array(
        'enabled' => 'yes', 'font' => 'Tienne', 'heading_weight' => 700,
        'accent' => '#a3263a', 'accent_hover' => '#852034', 'paper' => '#f7f3eb',
        'intro' => '#e5dcd2', 'card' => '#f8f5f0', 'ink' => '#28252a',
        'border' => 5, 'corner' => 40, 'texture' => 3, 'radius' => 14,
        'desktop_gutter' => 52, 'mobile_gutter' => 14, 'text_size' => 16,
        'shadow' => 'soft',
    );
}
function hmt_dc_settings() {
    return array_replace(hmt_dc_defaults(), (array) get_option('hmt_dc_settings', array()));
}
function hmt_dc_sanitize($raw) {
    $d = hmt_dc_defaults();
    $v = array();
    $v['enabled'] = isset($raw['enabled']) && $raw['enabled'] === 'yes' ? 'yes' : 'no';
    $v['font'] = 'Tienne';
    $v['heading_weight'] = 700;
    foreach (array('accent', 'accent_hover', 'paper', 'intro', 'card', 'ink') as $key) {
        $v[$key] = sanitize_hex_color($raw[$key] ?? $d[$key]) ?: $d[$key];
    }
    foreach (array('border' => array(2, 9), 'corner' => array(16, 80), 'texture' => array(0, 10),
        'radius' => array(4, 30), 'desktop_gutter' => array(24, 80), 'mobile_gutter' => array(10, 28),
        'text_size' => array(14, 20)) as $key => $bounds) {
        $v[$key] = max($bounds[0], min($bounds[1], (int) ($raw[$key] ?? $d[$key])));
    }
    $v['shadow'] = in_array(($raw['shadow'] ?? 'soft'), array('none', 'soft', 'strong'), true) ? $raw['shadow'] : 'soft';
    return $v;
}

class HMT_Registry {
    public static function catalog() {
        $topics = array();
        foreach (array('places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches',
            'transport', 'history', 'shopping', 'education', 'medical', 'pharmacies', 'private_clinics',
            'dentistry', 'psychology', 'opticians', 'hearing_aids', 'economy', 'municipality', 'sports', 'about') as $key) {
            $topics[$key] = array('tr' => ucfirst($key));
        }
        return array('topics' => $topics, 'provinces' => array(
            'zonguldak' => array('tr' => 'Zonguldak'),
            'bartin' => array('tr' => 'Bartın'),
            'duzce' => array('tr' => 'Düzce'),
        ));
    }
    public static function province($slug) {
        $catalog = self::catalog();
        return $catalog['provinces'][$slug] ?? null;
    }
}

require_once __DIR__ . '/../includes/shopping-editorial.php';
require_once __DIR__ . '/../includes/central-content-management.php';

function check($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}
function reset_design_options() {
    $GLOBALS['options']['hmt_dc_settings'] = array('accent' => '#111111', 'paper' => '#eeeeee');
    $GLOBALS['options']['hmt_dc_page_design_profiles'] = array(
        'shopping' => array(
            'global' => array('accent' => '#a3263a'),
            'provinces' => array('bartin' => array('accent' => '#222222', 'border' => 7)),
        ),
    );
    unset($GLOBALS['options']['hmt_dc_page_design_drafts'], $GLOBALS['options']['hmt_dc_page_design_approvals'], $GLOBALS['options']['hmt_dc_page_design_revisions']);
    $_GET = array();
    $_POST = array();
    $GLOBALS['logged_in'] = false;
    $GLOBALS['can'] = true;
}

reset_design_options();
$data_file = __DIR__ . '/../data/shopping/bartin.json';
$data_hash = is_readable($data_file) ? hash_file('sha256', $data_file) : '';
$shared_hash = is_readable(__DIR__ . '/../data/shopping/shared.json') ? hash_file('sha256', __DIR__ . '/../data/shopping/shared.json') : '';

$topics = hmt_dc_design_topics();
check(count($topics) === 23, '23 onaylı sayfa türü Registry üzerinden listelenir');check(isset($topics['holiday_planner']), 'Tatil Planlayıcı tasarım kapsamında kalır (motor değişmez)');
check(isset($topics['health']), 'Sağlık ana sayfa türü kapsamdadır');
check(!isset($topics['hospitals']), 'Hastaneler ayrı sayfa türü değildir');
check(hmt_dc_design_strict_topic('hospitals') === 'health', 'Hastaneler seçimi Sağlık tasarımına yönlenir');
check(hmt_dc_design_strict_topic('holiday_planner') === 'holiday_planner', 'Tatil Planlayıcı anahtarı korunur');
check(hmt_dc_design_strict_topic('unknown') === '', 'Bilinmeyen sayfa türü reddedilir');

$GLOBALS['options']['hmt_dc_page_design_profiles'] = array();
$empty_form = hmt_dc_design_form_values('shopping', 'bartin', 'province');
check($empty_form['accent'] === '#111111' && $empty_form['paper'] === '#eeeeee', 'Profil yokken form varsayılan yerine mevcut etkin tasarımı gösterir');
$GLOBALS['options']['hmt_dc_page_design_profiles'] = array(
    'shopping' => array(
        'global' => array('accent' => '#a3263a'),
        'provinces' => array('bartin' => array('accent' => '#222222', 'border' => 7)),
    ),
);

$before_profiles = hmt_dc_page_design_profiles();
$bartin = hmt_dc_effective_design('shopping', 'bartin');
check($bartin['profile']['accent'] === '#222222', 'İl özel tasarımı ortak tasarımı geçersiz kılar');
check($bartin['profile']['border'] === 7, 'İl özel sayısal değeri etkin profile girer');
check($bartin['profile']['paper'] === '#eeeeee', 'Tanımsız alan mevcut temel ayardan gelir');
check($bartin['source'] === 'province' && $bartin['has_override'] === true, 'Etkin kaynak il özel olarak raporlanır');
$duzce = hmt_dc_effective_design('shopping', 'duzce');
check($duzce['profile']['accent'] === '#a3263a', 'İl override yoksa ortak tasarım etkin olur');
check($duzce['source'] === 'global' && $duzce['has_override'] === false, 'Ortak kaynak doğru raporlanır');
check(hmt_dc_page_design_profiles() === $before_profiles, 'Etkin tasarım çözümlemesi yayınlanmış profili değiştirmez');

$GLOBALS['options']['hmt_dc_page_design_drafts'] = array(
    'shopping|province|bartin' => array('values' => array('accent' => '#333333'), 'hash' => 'draft-hash', 'time' => 'now', 'user' => 1),
);
$bartin = hmt_dc_effective_design('shopping', 'bartin');
check($bartin['profile']['accent'] === '#222222', 'Taslak normal çıktıyı değiştirmez (yayınlanmadı)');
$_GET = array('hmt_design_preview' => '1', 'hmt_konu' => 'shopping', 'hmt_design_scope' => 'province', 'hmt_design_city' => 'bartin', '_wpnonce' => 'valid');
$GLOBALS['logged_in'] = true;
$bartin = hmt_dc_effective_design('shopping', 'bartin');
check($bartin['profile']['accent'] === '#333333' && $bartin['preview'] === true, 'İmzalı yönetici önizlemesi taslağı gerçek çıktıya uygular');
check(hmt_dc_page_design_profiles() === $before_profiles, 'Önizleme yayınlanmış profili değiştirmez');
$_GET = array();

$GLOBALS['options']['hmt_dc_page_design_profiles'] = $before_profiles;
$_POST = array(
    'hmt_dc_design_topic' => 'shopping', 'hmt_dc_design_scope' => 'province', 'hmt_dc_design_city' => 'bartin',
    'hmt_dc_design' => array('accent' => '#444444', 'border' => 8),
);
hmt_dc_design_save_draft();
check(hmt_dc_page_design_profiles() === $before_profiles, 'Taslak kaydı yayınlanmış tasarımı değiştirmez');
check(isset($GLOBALS['options']['hmt_dc_page_design_drafts']['shopping|province|bartin']), 'Taslak ayrı seçenekte saklanır');

hmt_dc_design_approve();
check(isset($GLOBALS['options']['hmt_dc_page_design_approvals']['shopping|province|bartin']), 'Onay yayınlamadan ayrı kaydedilir');

hmt_dc_design_publish();
$published = hmt_dc_effective_design('shopping', 'bartin');
check($published['profile']['accent'] === '#444444' && $published['profile']['border'] === 8, 'Onaylı taslak yayınlanır');
check(empty($GLOBALS['options']['hmt_dc_page_design_drafts']), 'Yayın sonrası taslak temizlenir');
check(empty($GLOBALS['options']['hmt_dc_page_design_approvals']), 'Yayın sonrası onay tüketilir');
$revs = hmt_dc_design_revisions();
check(!empty($revs) && $revs[0]['action'] === 'publish', 'Yayın sürüm geçmişine kaydedilir');
$publish_id = $revs[0]['id'];
check($revs[0]['before']['accent'] === '#222222', 'Sürüm kaydı önceki il tasarımını saklar');

$_POST = array('hmt_dc_revision' => $publish_id, 'hmt_dc_revision_mode' => 'before');
hmt_dc_design_restore();
$undone = hmt_dc_effective_design('shopping', 'bartin');
check($undone['profile']['accent'] === '#222222', '“İşlemi geri al” seçili değişiklikten önceki duruma döner');
$revs = hmt_dc_design_revisions();
check($revs[0]['action'] === 'undo', 'İşlem geri alma yeni sürüm olarak kaydedilir');

$_POST = array('hmt_dc_revision' => $publish_id, 'hmt_dc_revision_mode' => 'after');
hmt_dc_design_restore();
$restored = hmt_dc_effective_design('shopping', 'bartin');
check($restored['profile']['accent'] === '#444444', '“Sürümü yükle” seçili sürümün tasarım değerlerini uygular');
$revs = hmt_dc_design_revisions();
$restore_id = $revs[0]['id'];
check($revs[0]['action'] === 'restore', 'Sürüm yükleme yeni sürüm olarak kaydedilir');

$_POST = array('hmt_dc_revision' => $restore_id, 'hmt_dc_revision_mode' => 'before');
hmt_dc_design_restore();
$reverted = hmt_dc_effective_design('shopping', 'bartin');
check($reverted['profile']['accent'] === '#222222', 'Sürüm yükleme işleminin kendisi de güvenle geri alınabilir');
$_POST = array('hmt_dc_revision' => $restore_id, 'hmt_dc_revision_mode' => 'after');
hmt_dc_design_restore();
$redone = hmt_dc_effective_design('shopping', 'bartin');
check($redone['profile']['accent'] === '#444444', 'Geri alınan sürüm yükleme işlemi tekrar uygulanabilir');

$_POST = array(
    'hmt_dc_design_topic' => 'shopping', 'hmt_dc_design_scope' => 'province', 'hmt_dc_design_city' => 'bartin',
    'hmt_dc_design' => array('accent' => '#555555'),
);
hmt_dc_design_save_draft();
hmt_dc_design_approve();
$_POST['hmt_dc_design']['accent'] = '#666666';
hmt_dc_design_save_draft();
check(empty($GLOBALS['options']['hmt_dc_page_design_approvals']), 'Taslak değişince eski onay geçersiz olur');
hmt_dc_design_publish();
$unchanged = hmt_dc_effective_design('shopping', 'bartin');
check($unchanged['profile']['accent'] === '#444444', 'Onaysız veya değişmiş taslak yayınlanmaz');

$_POST = array('hmt_dc_design_topic' => 'shopping', 'hmt_dc_design_scope' => 'province', 'hmt_dc_design_city' => 'bartin');
hmt_dc_design_reset();
$reset = hmt_dc_effective_design('shopping', 'bartin');
check($reset['profile']['accent'] === '#a3263a', 'Ortak tasarıma dönüş yalnız il override’ını kaldırır');
check($reset['source'] === 'global', 'Sıfırlama sonrası ortak tasarım etkin olur');
check(!empty($GLOBALS['options']['hmt_dc_page_design_profiles']['shopping']['global']), 'Sıfırlama ortak tasarımı silmez');
check(!isset($GLOBALS['options']['hmt_dc_page_design_profiles']['shopping']['provinces']['bartin']), 'Sıfırlama il override’ını kaldırır');
check($data_hash === '' || hash_file('sha256', $data_file) === $data_hash, 'Tasarım işlemleri il veri dosyasını değiştirmez');
check($shared_hash === '' || hash_file('sha256', __DIR__ . '/../data/shopping/shared.json') === $shared_hash, 'Tasarım işlemleri ortak veri dosyasını değiştirmez');

echo "ALL DESIGN PROFILE ACCEPTANCE CHECKS PASSED\n";
