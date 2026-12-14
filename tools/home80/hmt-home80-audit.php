<?php
/**
 * Read-only 80-province home audit.
 *
 * Usage on staging (never on live):
 *   wp eval-file tools/home80/hmt-home80-audit.php
 *   wp eval-file tools/home80/hmt-home80-audit.php bursa tr
 * or:
 *   php tools/home80/hmt-home80-audit.php /path/to/wp-load.php [city] [lang]
 *
 * It never writes a post, option, term or file. Zonguldak is reported only.
 */
if (!defined('ABSPATH')) {
    $target = isset($argv[1]) ? (string) $argv[1] : '';
    if ($target !== '' && is_dir($target)) $target = rtrim($target, '/') . '/wp-load.php';
    if ($target === '' || !is_file($target)) {
        fwrite(STDERR, "usage: php hmt-home80-audit.php /path/to/wp-load.php [city] [lang]\n");
        exit(2);
    }
    require $target;
}
if (!class_exists('HMT_Registry') || !function_exists('hmth_local_profile')) {
    fwrite(STDERR, "HMT Registry or home reader is not loaded.\n");
    exit(2);
}
// Staging identity is checked before any data is read.
$host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
$db = defined('DB_NAME') ? (string) DB_NAME : '';
$stagingPath = (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path'))
    ? HMT_Central_Core::staging_base_path() : null;
$isStaging = (string) get_option('blog_public') === '0'
    && $stagingPath !== null
    && !in_array($host, ['hellomyturkiye.com', 'www.hellomyturkiye.com'], true)
    && (strpos($host, 'staging.') === 0 || strpos((string) realpath(ABSPATH), 'hmt-test') !== false)
    && ($db === '' || $db === 'hellomyt_hmttest');
if (!$isStaging) {
    fwrite(STDERR, "DURDU: Staging kimliği doğrulanmadı (host=$host, db=$db, noindex ve staging yolu gerekli).\n");
    exit(2);
}
$cli = [];
if (isset($argv) && is_array($argv)) {
    $cli = array_values($argv);
    array_shift($cli);
    if (isset($cli[0]) && (is_dir($cli[0]) || substr($cli[0], -11) === 'wp-load.php')) array_shift($cli);
} elseif (isset($args) && is_array($args)) {
    $cli = $args;
}
$cityArg = '';
$langArg = '';
foreach ($cli as $arg) {
    if (in_array($arg, ['tr', 'en'], true)) $langArg = $arg;
    elseif (is_string($arg) && $arg !== '' && $arg[0] !== '/') $cityArg = sanitize_key($arg);
}
$catalog = HMT_Registry::catalog()['provinces'] ?? [];
$cities = $cityArg !== '' ? [$cityArg => $catalog[$cityArg] ?? null] : $catalog;
$langs = $langArg !== '' ? [$langArg] : ['tr', 'en'];
$guideConfig = class_exists('HMT_Registry_Guide_Navigation') ? HMT_Registry_Guide_Navigation::config() : ['main' => []];
$header = ['il', 'dil', 'kok', 'merkez_anlatim', 'merkez_foto', 'registry_profil', 'eski_kapak', 'eski_anlatim', 'eski_foto', 'eski_ilce', 'birlesik_anlatim', 'birlesik_foto', 'ilce_karti', 'rota', 'sss', 'video', 'rehber_fiziksel', 'rehber_dinamik', 'rehber_bekleyen', 'yerel_yayin', 'yerel_taslak', 'yerel_bekleyen', 'yerel_ozel', 'yerel_yabanci', 'yerel_not'];
echo implode("\t", $header), "\n";
$totals = [];
foreach ($cities as $city => $row) {
    if (!is_array($row)) continue;
    foreach ($langs as $lang) {
        if (!in_array($lang, ['tr', 'en'], true)) continue;
        $id = (int) HMT_Registry::verified_page_id($city, $lang);
        $post = $id ? get_post($id) : null;
        $prov = HMT_Registry::province($city) ?: [];
        $hp = (array) ($prov['homepage'] ?? []);
        $centralStories = count((array) ($hp['story_sections'] ?? [])) + count(array_filter((array) ($prov['profile'][$lang] ?? [])));
        $centralPhotos = 0;
        if (!empty($hp['story_media']) && is_array($hp['story_media'])) $centralPhotos = count($hp['story_media']);
        $registryProfile = count(array_filter((array) ($prov['profile'][$lang] ?? [])));
        $legacy = $post && $post->post_status === 'publish' && $post->post_password === ''
            ? hmth_extract_existing_home((string) $post->post_content, (string) ($prov[$lang] ?? $city), $lang, $prov)
            : [];
        $mergedProv = $post ? hmth_local_profile($prov, $city, $lang) : $prov;
        $profile = class_exists('HMT_IP_Zonguldak_Guide') || function_exists('hmth_profile_shared')
            ? hmth_profile_shared($city, $lang, $mergedProv) : '';
        $districtRows = is_array($mergedProv['homepage']['district_details'] ?? null) ? $mergedProv['homepage']['district_details'] : [];
        $routeRows = is_array($mergedProv['homepage']['routes'] ?? null) ? $mergedProv['homepage']['routes'] : [];
        $faqRows = is_array($mergedProv['homepage']['faqs'] ?? null) ? $mergedProv['homepage']['faqs'] : [];
        $video = trim((string) ($mergedProv['homepage']['video']['url'] ?? '')) !== '' ? 1 : 0;
        $physical = $dynamic = $pending = 0;
        foreach ((array) ($guideConfig['main'] ?? []) as $key => $_card) {
            $pair = function_exists('hmt_dc_topic_page_pair') ? hmt_dc_topic_page_pair($city, $key) : ['tr' => 0, 'en' => 0];
            if (!empty($pair[$lang])) { $physical++; continue; }
            $rec = $key === 'health' && class_exists('HMT_IP_Health_Guide')
                ? HMT_IP_Health_Guide::data($city, $key, $lang)
                : apply_filters('hmt_bridge_content', null, $city, $key, $lang);
            $ok = class_exists('HMT_Integrated_Pilot_020')
                && HMT_Integrated_Pilot_020::matches_requested_scope($rec, $city, $key, $lang)
                && HMT_Integrated_Pilot_020::is_publicly_verified($rec) && !empty($rec['content']);
            if ($ok) $dynamic++; else $pending++;
        }
        $local = class_exists('HMT_Registry_Directory') && method_exists('HMT_Registry_Directory', 'location_status')
            ? HMT_Registry_Directory::location_status($city) : ['count' => 0, 'reason' => 'denetim yok'];
        $line = [
            $city, $lang, $id,
            $centralStories, $centralPhotos, $registryProfile,
            !empty($legacy['cover']) ? 1 : 0,
            count((array) ($legacy['stories'] ?? [])),
            count(array_filter((array) ($legacy['stories'] ?? []), static function ($s) { return !empty($s[2]); })),
            count((array) ($legacy['districts'] ?? [])),
            substr_count((string) $profile, 'id="hmth-story-'),
            substr_count((string) $profile, 'class="hmth-story-photo"'),
            count($districtRows), count($routeRows), count($faqRows), $video,
            $physical, $dynamic, $pending,
            (int) ($local['count'] ?? 0),
            (int) ($local['status']['draft'] ?? 0),
            (int) ($local['status']['pending'] ?? 0),
            (int) ($local['status']['private'] ?? 0),
            (int) ($local['foreign'] ?? 0),
            (string) ($local['reason'] ?? ''),
        ];
        echo implode("\t", array_map('strval', $line)), "\n";
        $totals[$city . '|' . $lang] = ['g' => [$physical, $dynamic, $pending], 's' => (int) ($local['count'] ?? 0)];
    }
}
$full = $biz = $pending = 0;
foreach ($totals as $row) { if ($row['g'][2] === 0) $full++; if (array_sum($row['g']) === 15) $pending += $row['g'][2]; if ($row['s'] > 0) $biz++; }
fwrite(STDERR, sprintf("ÖZET: %d il/dil satırı; 15 kartı tam çözülen %d; yerel işletmesi olan %d; bekleyen kart %d.\n",
    count($totals), $full, $biz, $pending));
