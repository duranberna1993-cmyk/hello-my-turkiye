<?php
/**
 * Merkezî içerik adayı (c962576) kabul testi — salt okunur, CLI.
 *
 * Kullanim: php shared-editorial-test.php <plugins-ust-dizini>
 * Ornek:    php shared-editorial-test.php /home/hellomyt/public_html/hmt-test/wp-content
 *
 * Dogrular:
 *  1. Eczane token sistemi: paylasilan metinler tek kaynaktan (health-shared/pharmacies.json)
 *     gelir, Bartin TR/EN cozumlemesi Zonguldak onayli first-render degerleriyle birebir aynidir.
 *  2. Fail-closed: eksik, bos, gecersiz token cozumlenemezse layout null olur.
 *  3. Dil korumasi: map yalnizca istenen dilin shared bloklarindan uretilir.
 *  4. DC Konaklama merge: shared taban + sehir overlay; listeler butun olarak sehirden,
 *     yalniz duz sozlukler derinlemesine birlesir; sehir dosyasi tam ise cikti = sehir.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$base = (string) ($argv[1] ?? '');
if ($base === '' || !is_dir($base . '/plugins')) {
    fwrite(STDERR, "Kullanim: php shared-editorial-test.php <plugins-ust-dizini>\n");
    exit(2);
}
$base = realpath($base);
if ($base === false) {
    exit(2);
}

if (!defined('ABSPATH')) {
    define('ABSPATH', $base . '/');
}
if (!function_exists('add_filter')) {
    function add_filter(...$args) { return true; }
}
if (!function_exists('add_action')) {
    function add_action(...$args) { return true; }
}

$class_file = $base . '/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php';
$stay_file = $base . '/plugins/hmt-design-center/includes/accommodation-editorial.php';
foreach (array($class_file, $stay_file) as $file) {
    if (!is_file($file) || !is_readable($file)) {
        fwrite(STDERR, "FAIL bulunamadi: $file\n");
        exit(1);
    }
}

require $class_file;
require $stay_file;
$rest_file = $base . '/plugins/hmt-design-center/includes/restaurants-editorial.php';
$shop_file = $base . '/plugins/hmt-design-center/includes/shopping-editorial.php';
$cm_file = $base . '/plugins/hmt-design-center/includes/central-content-management.php';
foreach (array($rest_file, $shop_file, $cm_file) as $file) {
    if (!is_file($file) || !is_readable($file)) {
        fwrite(STDERR, "FAIL bulunamadi: $file\n");
        exit(1);
    }
}
require $cm_file;
require $rest_file;
require $shop_file;

$failures = 0;
$checks = 0;

function check(bool $condition, string $label): void {
    global $failures, $checks;
    $checks++;
    if ($condition) {
        echo "PASS $label\n";
    } else {
        $failures++;
        echo "FAIL $label\n";
    }
}

/** Private static metotlara Reflection ile erisim. */
function invoke_private(string $method, array $args) {
    $reflection = new ReflectionMethod('HMT_Registry_Health_First_Content', $method);
    $reflection->setAccessible(true);
    return $reflection->invoke(null, ...$args);
}

function read_json(string $path) {
    $raw = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
    return is_string($raw) ? json_decode($raw, true) : null;
}

/* ------------------------------------------------------------------ */
/* 1) Paylasilan metinler tek kaynakta; Zonguldak onayli degerler      */
/* ------------------------------------------------------------------ */

$shared_path = $base . '/plugins/hmt-central-registry/data/health-shared/pharmacies.json';
$shared = read_json($shared_path);
check(is_array($shared) && isset($shared['shared']['tr'], $shared['shared']['en']),
    'health-shared/pharmacies.json tr/en bloklari mevcut');

foreach (array('tr' => 'first-render.json', 'en' => 'first-render.en.json') as $lang => $zng_file) {
    $map = invoke_private('shared_editorial_texts', array('pharmacies', $lang));
    check(is_array($map) && count($map) === 4,
        "$lang map 4 anahtar iceriyor");

    $expected_keys = array(
        '{{shared:top_p}}',
        '{{shared:guide_hmt-ph-emergency}}',
        '{{shared:guide_hmt-ph-receipt}}',
        '{{shared:guide_hmt-ph-checklist}}',
    );
    check(is_array($map) && count(array_diff($expected_keys, array_keys($map))) === 0,
        "$lang map anahtarlari dogru");

    foreach ($map as $token => $value) {
        check(is_string($value) && $value !== '' && !str_contains($token, ' '), "$lang token degeri bos degil");
    }

    $zng = read_json($base . '/plugins/hmt-pharmacies-zonguldak/' . $zng_file);
    check(is_array($zng), "Zonguldak $lang first-render okundu");
    if (!is_array($zng) || !is_array($map)) {
        continue;
    }

    check($map['{{shared:guide_hmt-ph-emergency}}'] === ($zng['guide'][1]['html'] ?? null),
        "$lang guide_hmt-ph-emergency == Zonguldak guide[1].html");
    check($map['{{shared:guide_hmt-ph-receipt}}'] === ($zng['guide'][4]['html'] ?? null),
        "$lang guide_hmt-ph-receipt == Zonguldak guide[4].html");
    check($map['{{shared:guide_hmt-ph-checklist}}'] === ($zng['guide'][5]['html'] ?? null),
        "$lang guide_hmt-ph-checklist == Zonguldak guide[5].html (hmt-ph-checklist)");
    check($map['{{shared:top_p}}'] === ($zng['top']['labels']['p'] ?? null),
        "$lang top_p == Zonguldak top.labels.p");

    /* Bartin layout'unun token cozumlemesi onayli Zonguldak degerlerine esit */
    $bartin = read_json($base . '/plugins/hmt-central-registry/data/health-layouts/bartin/pharmacies/' . $lang . '.json');
    check(is_array($bartin), "Bartin $lang pharmacies layout okundu");
    if (is_array($bartin)) {
        $resolved = invoke_private('resolve_shared_editorial', array($bartin, $map));
        check(is_array($resolved), "$lang Bartin token cozumlemesi null degil");
        if (is_array($resolved)) {
            check(($resolved['guide'][1]['html'] ?? null) === $map['{{shared:guide_hmt-ph-emergency}}'],
                "$lang cozumlenen guide[1] onayli metinle birebir");
            check(($resolved['guide'][4]['html'] ?? null) === $map['{{shared:guide_hmt-ph-receipt}}'],
                "$lang cozumlenen guide[4] onayli metinle birebir");
            check(($resolved['guide'][5]['html'] ?? null) === $map['{{shared:guide_hmt-ph-checklist}}'],
                "$lang cozumlenen guide[5] onayli metinle birebir");
            check(($resolved['top']['labels']['p'] ?? null) === $map['{{shared:top_p}}'],
                "$lang cozumlenen top.labels.p onayli metinle birebir");
            check(!preg_grep('/\{\{shared:/', array_map('strval', array_column($resolved['guide'] ?? array(), 'html'))),
                "$lang cozumlenen ciktada token kalmadi");
        }
    }
}

/* ------------------------------------------------------------------ */
/* 2) Fail-closed yollari                                              */
/* ------------------------------------------------------------------ */

$bartin_tr = read_json($base . '/plugins/hmt-central-registry/data/health-layouts/bartin/pharmacies/tr.json');
$map_tr = invoke_private('shared_editorial_texts', array('pharmacies', 'tr'));
if (is_array($bartin_tr) && is_array($map_tr)) {
    $missing = $map_tr;
    unset($missing['{{shared:top_p}}']);
    check(invoke_private('resolve_shared_editorial', array($bartin_tr, $missing)) === null,
        'eksik token -> layout null (fail-closed)');

    $empty = $map_tr;
    $empty['{{shared:top_p}}'] = '';
    check(invoke_private('resolve_shared_editorial', array($bartin_tr, $empty)) === null,
        'bos deger -> layout null (fail-closed)');
    $regex_ok = true;
    foreach (array_keys($map_tr) as $token) {
        if (!preg_match('/\A\{\{shared:[a-z0-9_-]{1,60}\}\}\z/', (string) $token)) {
            $regex_ok = false;
        }
    }
    check($regex_ok, 'map token anahtarlari regex disi anahtar uretmez');

    $bad = $bartin_tr;
    $bad['top']['labels']['p'] = '{{shared:Kotu Anahtar}}';
    check(invoke_private('resolve_shared_editorial', array($bad, $map_tr)) === null,
        'gecersiz token -> layout null (fail-closed)');

    $bad2 = $bartin_tr;
    $bad2['top']['labels']['p'] = '{{shared:yok_boyle_anahtar}}';
    check(invoke_private('resolve_shared_editorial', array($bad2, $map_tr)) === null,
        'bilinmeyen token -> layout null (fail-closed)');
}

/* ------------------------------------------------------------------ */
/* 3) Dil korumasi                                                     */
/* ------------------------------------------------------------------ */

$map_en = invoke_private('shared_editorial_texts', array('pharmacies', 'en'));
if (is_array($map_tr) && is_array($map_en)) {
    check(count(array_intersect($map_tr, $map_en)) === 0,
        'tr ve en map degerleri ayrik (map yalnizca istenen dilden uretilir)');
}

/* ------------------------------------------------------------------ */
/* 4) DC Konaklama merge semantigi                                     */
/* ------------------------------------------------------------------ */

if (function_exists('hmt_dc_shared_merge') && function_exists('hmt_dc_shared_is_list')) {
    check(hmt_dc_shared_is_list(array()) && hmt_dc_shared_is_list(array('a', 'b'))
        && !hmt_dc_shared_is_list(array('k' => 'v')),
        'is_list: liste ve sozluk ayrimi dogru');

    $shared_syn = array(
        'schema_version' => 2,
        'language' => 'tr',
        'editorial' => array(array('g' => 1), array('g' => 2), array('g' => 3), array('g' => 4)),
        'seo' => array('a' => 'x', 'b' => 'y'),
        'intro' => 'paylasilan',
    );
    $city_syn = array(
        'province' => 'bartin',
        'editorial' => array(array('g' => 9)),
        'seo' => array('b' => 'z'),
    );
    $merged_syn = hmt_dc_shared_merge($shared_syn, $city_syn);
    check($merged_syn['editorial'] === array(array('g' => 9)),
        'merge: sehir listesi butun olarak korunur, shared elemani sizmaz');
    check($merged_syn['seo'] == array('a' => 'x', 'b' => 'z'),
        'merge: sozlukte city kazanir, eksik anahtar sharedten dolar');
    check($merged_syn['schema_version'] === 2 && $merged_syn['language'] === 'tr' && $merged_syn['intro'] === 'paylasilan',
        'merge: shared-yezgiller sehir dosyasinda yoksa sharedten gelir');

    $full = $city_syn;
    $full['schema_version'] = 3;
    $full['language'] = 'en';
    $full['intro'] = 'sehir';
    $full['seo'] = array('a' => 's', 'b' => 't');
    $merged_full = hmt_dc_shared_merge($shared_syn, $full);
    check($merged_full == $full,
        'merge: sehir dosyasi tam ise cikti = sehir dosyasi');

    /* Gercek Bartin dosyalariyla merge: slim edilen anahtarlar sharedten gelir */
    foreach (array('tr' => 'bartin.json', 'en' => 'bartin.en.json') as $lang => $city_file) {
        $shared_dc = read_json($base . '/plugins/hmt-design-center/data/accommodation/shared' . ($lang === 'en' ? '.en' : '') . '.json');
        $city_dc = read_json($base . '/plugins/hmt-design-center/data/accommodation/' . $city_file);
        check(is_array($shared_dc) && is_array($city_dc), "DC $lang shared + bartin dosyalari okundu");
        if (is_array($shared_dc) && is_array($city_dc)) {
            $merged_dc = hmt_dc_shared_merge($shared_dc, $city_dc);
            check(isset($merged_dc['schema_version'], $merged_dc['language'], $merged_dc['sources']),
                "DC $lang: slim edilen schema_version/language/sources merged ciktada");
            check(($merged_dc['language'] ?? null) === ($shared_dc['language'] ?? null),
                "DC $lang: language sharedten geliyor");
            check(($merged_dc['hero'] ?? null) === ($city_dc['hero'] ?? null)
                && ($merged_dc['editorial'] ?? null) === ($city_dc['editorial'] ?? null)
                && ($merged_dc['intro'] ?? null) === ($city_dc['intro'] ?? null),
                "DC $lang: hero/editorial/intro butun olarak sehirden");
            check(($merged_dc['province'] ?? null) === ($city_dc['province'] ?? null),
                "DC $lang: sehir province degeri korunur");
        }
    }
} else {
    $failures++;
    echo "FAIL hmt_dc_shared_merge tanimli degil\n";
}

/* ------------------------------------------------------------------ */
/* 5) Saglik ailesi kalan 7 konu: token cozumleme + Zonguldak eslesme  */
/* ------------------------------------------------------------------ */

function walk_shared_tokens($node, string $path = ''): array {
    $out = array();
    if (is_array($node)) {
        $is_list = $node === array() || array_keys($node) === range(0, count($node) - 1);
        foreach ($node as $k => $v) {
            $p = $is_list ? $path . '[' . $k . ']' : $path . '/' . $k;
            foreach (walk_shared_tokens($v, $p) as $pk => $pv) {
                $out[$pk] = $pv;
            }
        }
    } elseif (is_string($node) && strpos($node, '{{shared:') !== false) {
        $out[$path] = $node;
    }
    return $out;
}

function path_value($node, string $path) {
    if ($path === '' || $path === '/') {
        return $node;
    }
    preg_match_all('/\/([^\/\[\]]+)|\[(\d+)\]/', $path, $parts, PREG_SET_ORDER);
    $cur = $node;
    foreach ($parts as $part) {
        if ($part[1] !== '') {
            $cur = is_array($cur) && array_key_exists($part[1], $cur) ? $cur[$part[1]] : null;
        } else {
            $i = (int) $part[2];
            $cur = is_array($cur) && array_key_exists($i, $cur) ? $cur[$i] : null;
        }
    }
    return $cur;
}

$health_sources = array(
    'health' => 'plugins/hmt-health-zonguldak/health-sections%s.json',
    'medical' => 'plugins/hmt-medical-zonguldak/first-render%s.json',
    'private_clinics' => 'plugins/hmt-private-clinics-zonguldak/first-render%s.json',
    'psychology' => 'plugins/hmt-psychology-zonguldak/first-render%s.json',
    'opticians' => 'plugins/hmt-opticians-zonguldak/first-render%s.json',
    'hearing_aids' => 'plugins/hmt-hearing-aids-zonguldak/first-render%s.json',
    'dentistry' => 'plugins/hmt-dentistry-zonguldak/first-render%s.json',
);
foreach ($health_sources as $topic => $tpl) {
    $shared_topic = read_json($base . '/plugins/hmt-central-registry/data/health-shared/' . $topic . '.json');
    check(is_array($shared_topic) && isset($shared_topic['shared']), "$topic health-shared dosyasi okundu");
    foreach (array('tr' => '', 'en' => '.en') as $lang => $suf) {
        $map = invoke_private('shared_editorial_texts', array($topic, $lang));
        check(is_array($map), "$topic/$lang map uretildi");
        $bartin = read_json($base . '/plugins/hmt-central-registry/data/health-layouts/bartin/' . $topic . '/' . $lang . '.json');
        check(is_array($bartin), "$topic/$lang bartin layout okundu");
        if (!is_array($bartin) || !is_array($map)) {
            continue;
        }
        $tokens = walk_shared_tokens($bartin);
        if ($tokens === array()) {
            check(invoke_private('resolve_shared_editorial', array($bartin, $map)) === $bartin,
                "$topic/$lang token yok: cozumleme layout'u birebir korur");
            continue;
        }
        $resolved = invoke_private('resolve_shared_editorial', array($bartin, $map));
        check(is_array($resolved), "$topic/$lang token cozumlemesi null degil");
        if (!is_array($resolved)) {
            continue;
        }
        $zng = read_json($base . '/' . sprintf($tpl, $suf));
        check(is_array($zng), "$topic/$lang Zonguldak kaynak okundu");
        if (!is_array($zng)) {
            continue;
        }
        $all_match = true;
        foreach ($tokens as $path => $token) {
            $expected = path_value($zng, $path);
            if (!is_string($expected) || ($map[$token] ?? null) !== $expected
                || path_value($resolved, $path) !== $expected) {
                $all_match = false;
            }
        }
        check($all_match, "$topic/$lang tum tokenlar Zonguldak onayli degerlerle birebir ve cozumlu");
    }
}

/* ------------------------------------------------------------------ */
/* 6) DC Restoranlar + Alisveris merge                                 */
/* ------------------------------------------------------------------ */

if (function_exists('hmt_dc_shared_merge') && function_exists('hmt_dc_shared_merge')) {
    $shared_rest = read_json($base . '/plugins/hmt-design-center/data/restaurants/shared.json');
    $city_rest = read_json($base . '/plugins/hmt-design-center/data/restaurants/bartin.json');
    check(is_array($shared_rest) && is_array($city_rest), 'restoranlar shared + bartin dosyalari okundu');
    if (is_array($shared_rest) && is_array($city_rest)) {
        $subst = json_decode(str_replace('CITY_NAME', "Bart\u{131}n", (string) json_encode($shared_rest, JSON_UNESCAPED_UNICODE)), true);
        $whitelist = array_intersect_key(is_array($subst) ? $subst : array(), array(
            'seo' => 1, 'hero' => 1, 'schema_version' => 1, 'language' => 1, 'updated' => 1, 'province_name' => 1,
        ));
        $merged = hmt_dc_shared_merge($whitelist, $city_rest);
        check(is_array($merged) && ($merged['seo']['title'] ?? null) === ($whitelist['seo']['title'] ?? null),
            'restoranlar merge: slim edilen seo.title sharedten geliyor');
        check(($merged['hero']['summary'] ?? null) === ($whitelist['hero']['summary'] ?? null),
            'restoranlar merge: slim edilen hero.summary sharedten geliyor');
        check(!isset($merged['editorial']['scene_title']) && !isset($merged['editorial']['scene_photos']),
            'restoranlar merge: beyaz liste disi shared dallari Bartin\'a enjekte edilmez');
        check(($merged['editorial']['intro'][0] ?? null) === ($city_rest['editorial']['intro'][0] ?? null)
            && ($merged['editorial']['specialties'] ?? null) === ($city_rest['editorial']['specialties'] ?? null),
            'restoranlar merge: sehir listeleri butun olarak korunur');
        check(($merged['schema_version'] ?? null) === 1 && ($merged['province'] ?? null) === 'bartin',
            'restoranlar merge: dogrulama degerleri korunur');
    }

    $shared_shop = read_json($base . '/plugins/hmt-design-center/data/shopping/shared.json');
    $city_shop = read_json($base . '/plugins/hmt-design-center/data/shopping/bartin.json');
    check(is_array($shared_shop) && is_array($city_shop), 'alisveris shared + bartin dosyalari okundu');
    if (is_array($shared_shop) && is_array($city_shop)) {
        $merged = hmt_dc_shared_merge($shared_shop, $city_shop);
        check(($merged['schema_version'] ?? null) === ($shared_shop['schema_version'] ?? null)
            && ($merged['language'] ?? null) === ($shared_shop['language'] ?? null),
            'alisveris merge: slim edilen schema_version/language sharedten geliyor');
        check(($merged['hero']['kicker'] ?? null) === ($shared_shop['hero']['kicker'] ?? null),
            'alisveris merge: slim edilen hero.kicker yer tutucuyla sharedten geliyor');
        check(($merged['hero']['summary'] ?? null) === ($city_shop['hero']['summary'] ?? null)
            && ($merged['chapters'] ?? null) === ($city_shop['chapters'] ?? null),
            'alisveris merge: sehir summary ve chapters butun olarak korunur');
        check(($merged['seo']['title'] ?? null) === ($city_shop['seo']['title'] ?? null),
            'alisveris merge: sehir seo.title kazanir');
    }

    $shared_l = array('editorial' => array(array('g' => 1), array('g' => 2)), 'seo' => array('a' => 'x', 'b' => 'y'));
    $city_l = array('editorial' => array(array('g' => 9)), 'seo' => array('b' => 'z'));
    $merged_l = hmt_dc_shared_merge($shared_l, $city_l);
    check($merged_l['editorial'] === array(array('g' => 9)) && $merged_l['seo'] == array('a' => 'x', 'b' => 'z'),
        'restoranlar merge sentetik: liste butun, sozluk dolgulu');
    $merged_l2 = hmt_dc_shared_merge($shared_l, $city_l);
    check($merged_l2['editorial'] === array(array('g' => 9)) && $merged_l2['seo'] == array('a' => 'x', 'b' => 'z'),
        'alisveris merge sentetik: liste butun, sozluk dolgulu');

    // PHP'de JSON "{}" ve "[]" decode'u ayirt edilemez boş array'dir;
    // şehir değeri boş array + shared değeri sözlük ise shared'ten dolmalı.
    $merged_empty_obj = hmt_dc_shared_merge(
        array('seo' => array('title' => 'S', 'desc' => 'D')),
        array('seo' => array())
    );
    check(($merged_empty_obj['seo']['title'] ?? null) === 'S'
        && ($merged_empty_obj['seo']['desc'] ?? null) === 'D'
        && count($merged_empty_obj['seo']) === 2,
        'merge sentetik: bos JSON nesnesi ("{}" decode) shared sozlukten dolar');

    $merged_empty_list = hmt_dc_shared_merge(
        array('tips' => array(array('g' => 1))),
        array('tips' => array())
    );
    check($merged_empty_list['tips'] === array(),
        'merge sentetik: bilinclu bos sehir listesi butun olarak korunur');
} else {
    $failures++;
    echo "FAIL hmt_dc_shared_merge tanimli degil\n";
}

/* ------------------------------------------------------------------ */
/* 7) PART 3A: Gezilecek Yerler + Etkinlikler ortak metinleri,         */
/*    ulasim denetimi, registry konu yonlendirme kurali                */
/* ------------------------------------------------------------------ */

function check_key_parity(array $tr, array $en, string $path, int $depth = 0): array {
    $bad = array();
    $kt = array_keys($tr); $ke = array_keys($en);
    sort($kt); sort($ke);
    if ($kt !== $ke) { $bad[] = $path . ' (tr: ' . implode(',', $kt) . ' | en: ' . implode(',', $ke) . ')'; }
    foreach ($tr as $k => $v) {
        if (!isset($en[$k])) { continue; }
        if (is_array($v) && is_array($en[$k])) {
            $bad = array_merge($bad, check_key_parity($v, $en[$k], $path . '/' . $k, $depth + 1));
        } elseif (is_array($v) !== is_array($en[$k])) {
            $bad[] = $path . '/' . $k . ' (tur uyusmazligi)';
        }
    }
    return $bad;
}

$data_dir = $base . '/plugins/hmt-central-core/modules/integrated-pilot/data';
$ev_shared = read_json($data_dir . '/events/shared.json');
$pl_shared = read_json($data_dir . '/places/shared.json');
check(is_array($ev_shared) && isset($ev_shared['tr'], $ev_shared['en']),
    'events/shared.json tr/en bloklari mevcut');
check(is_array($pl_shared) && isset($pl_shared['tr'], $pl_shared['en']),
    'places/shared.json tr/en bloklari mevcut');

foreach (array('events' => $ev_shared, 'places' => $pl_shared) as $sj_name => $sj) {
    if (!is_array($sj) || !isset($sj['tr'], $sj['en']) || !is_array($sj['tr']) || !is_array($sj['en'])) { continue; }
    $parity = check_key_parity($sj['tr'], $sj['en'], $sj_name);
    check($parity === array(), $sj_name . ' shared.json TR/EN anahtar paritesi' . ($parity ? ': ' . implode('; ', array_slice($parity, 0, 3)) : ''));
}

if (is_array($ev_shared)) {
    $ev_topics_ref = array('','','','places','history','places','shopping','restaurants','places','places','transport','places');
    foreach (array('tr', 'en') as $lang) {
        $defaults = is_array($ev_shared[$lang]['experience_defaults'] ?? null) ? $ev_shared[$lang]['experience_defaults'] : array();
        $ok12 = count($defaults) === 12;
        foreach ($defaults as $d) {
            if (!is_array($d) || !isset($d['title'], $d['text'], $d['topic']) || (string) $d['title'] === '' || (string) $d['text'] === '') { $ok12 = false; break; }
        }
        check($ok12, "events $lang: 12 deneyim bolumu (title/text/topic) dolu");
        $got_topics = array_map(static function ($d) { return is_array($d) ? (string) ($d['topic'] ?? '') : ''; }, $defaults);
        check($got_topics === $ev_topics_ref, "events $lang: konu sirasi onayli referansla ayni");
    }
    $ev_ok = isset($ev_shared['tr']['intro_defaults']['title'], $ev_shared['en']['intro_defaults']['title'])
        && strpos((string) $ev_shared['tr']['intro_defaults']['title'], 'CITY_NAME') !== false
        && strpos((string) $ev_shared['en']['intro_defaults']['title'], 'CITY_NAME') !== false
        && strpos((string) ($ev_shared['tr']['render']['more_title'] ?? ''), 'CITY_LOC') !== false
        && strpos((string) ($ev_shared['en']['render']['more_title'] ?? ''), 'CITY_NAME') !== false;
    check($ev_ok, 'events shared.json sehir tokenlari (CITY_NAME/CITY_LOC) mevcut');
    $spot_ok = (string) ($ev_shared['tr']['experience_defaults'][2]['title'] ?? '') === 'Kültür, sanat ve sahne etkinlikleri'
        && (string) ($ev_shared['en']['experience_defaults'][2]['title'] ?? '') === 'Culture, art & theatre'
        && (string) ($ev_shared['tr']['render']['intro_title'] ?? '') === 'Şehrin Ritmine Katıl'
        && (string) ($ev_shared['en']['render']['intro_title'] ?? '') === 'Join the Rhythm of the City'
        && (string) ($ev_shared['tr']['records']['group_future'] ?? '') === 'İlan edilmiş tarihler — ziyaret öncesi doğrulayın';
    check($spot_ok, 'events shared.json onayli deger spot kontrolleri (TR/EN)');
}

if (is_array($pl_shared)) {
    $pl_ok = isset($pl_shared['tr']['categories'], $pl_shared['en']['categories'])
        && count($pl_shared['tr']['categories']) === 6 && count($pl_shared['en']['categories']) === 6
        && array_keys($pl_shared['tr']['categories']) === array_keys($pl_shared['en']['categories'])
        && (string) ($pl_shared['tr']['categories']['museum'] ?? '') === 'Müze'
        && (string) ($pl_shared['en']['categories']['museum'] ?? '') === 'Museum'
        && strpos((string) ($pl_shared['tr']['count_title'] ?? ''), '%d') !== false
        && strpos((string) ($pl_shared['en']['count_title'] ?? ''), '%d') !== false
        && strpos((string) ($pl_shared['tr']['intro_shared'] ?? ''), 'CITY_NAME') !== false
        && strpos((string) ($pl_shared['en']['intro_shared'] ?? ''), 'CITY_NAME') !== false
        && strpos((string) ($pl_shared['tr']['illustrative_alt'] ?? ''), 'PLACE_NAME') !== false;
    check($pl_ok, 'places shared.json kategoriler/tokenlar (%d, CITY_NAME, PLACE_NAME) mevcut');
    $spot_ok = (string) ($pl_shared['tr']['selection_planner'] ?? '') === 'Tatil Planlayıcıya Git'
        && (string) ($pl_shared['en']['selection_planner'] ?? '') === 'Open Holiday Planner'
        && (string) ($pl_shared['tr']['action_directions'] ?? '') === 'Yol Tarifi';
    check($spot_ok, 'places shared.json onayli deger spot kontrolleri (TR/EN)');
}

$zng_in_shared = '';
foreach (array('events' => $ev_shared, 'places' => $pl_shared) as $sj_name => $sj) {
    if (is_array($sj) && stripos(json_encode($sj, JSON_UNESCAPED_UNICODE), 'zonguldak') !== false) {
        $zng_in_shared .= $sj_name . ' ';
    }
}
check($zng_in_shared === '', 'shared.jsonlarda Zonguldak ozel metin yok (il koruma invarianti)');

$zng_branch_ok = true;
$places_php = $base . '/plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php';
$events_php = $base . '/plugins/hmt-events-editorial-only/hmt-events-editorial-only.php';
$places_src = is_readable($places_php) ? (string) file_get_contents($places_php) : '';
$events_src = is_readable($events_php) ? (string) file_get_contents($events_php) : '';
if (strpos($places_src, 'Madencilik miras') === false || strpos($places_src, 'Zonguldak Merkez’den yakla') === false
    || strpos($places_src, 'function hmt_places_common_texts') === false) {
    $zng_branch_ok = false;
}
foreach (array('assets/events-first-five-server.html', 'assets/events-next-five-server.html', 'assets/events-last-two-server.html', 'assets/events-en-server.html') as $zng_asset) {
    if (!is_file($base . '/plugins/hmt-events-editorial-only/' . $zng_asset)) { $zng_branch_ok = false; }
}
if (strpos($events_src, "'zonguldak'") === false || strpos($events_src, 'events-en-server.html') === false
    || strpos($events_src, 'function hmt_events_shared_texts') === false) {
    $zng_branch_ok = false;
}
$transport_php = $base . '/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php';
$transport_before = '84d7bbcf874246e28110513e2691e35f4b0261e1a6dd24b55275836b963340b4';
$transport_hash = is_file($transport_php) ? hash_file('sha256', $transport_php) : '';
check($zng_branch_ok, 'Zonguldak ozgun dallar ve server-HTML rotasi degismeden korundu (events+places)');
check($transport_hash === $transport_before, 'ulasim eklentisi audit-only: kaynak dosya hash degismedi');

$registry = read_json($base . '/plugins/hmt-central-registry/data/registry.json');
$rules = is_array($registry) ? ($registry['topic_routing_rules'] ?? null) : null;
$rules_ok = is_array($registry) && ($registry['version'] ?? null) === 1 && is_array($rules)
    && ($rules['coastal_topic'] ?? '') === 'beaches'
    && ($rules['inland_topic'] ?? '') === 'nature_water_routes'
    && (string) ($rules['inland_topic_label']['tr'] ?? '') === 'Doğa & Su Rotaları'
    && (string) ($rules['inland_topic_label']['en'] ?? '') === 'Nature & Water Routes'
    && is_array($rules['coastal_provinces'] ?? null) && count($rules['coastal_provinces']) === 27;
if ($rules_ok) {
    foreach ($rules['coastal_provinces'] as $cp) {
        if (!isset($registry['provinces'][$cp])) { $rules_ok = false; break; }
    }
}
check($rules_ok, 'registry topic_routing_rules: 27 kiyi ili gecerli slug, kiyi disi Doganin & Su Rotalari, konu kaldirilmaz');

$bartin_events = read_json($data_dir . '/events/bartin.json');
$bartin_places = read_json($data_dir . '/places/bartin.json');
check(is_array($bartin_events) && !empty($bartin_events['tr']) && is_array($bartin_places)
    && ($bartin_places['total'] ?? 0) > 0 && !empty($bartin_places['records']) && !empty($bartin_places['editorial']['intro']),
    'bartin.json sehir verileri (events tr/en + places total/records/editorial) yerinde ve dolu; onayli sehir icerigi korunuyor');

/* ------------------------------------------------------------------ */
/* 8) PART 3B: Tarih & Kültür + Eğitim + Ekonomi & OSB ortak metinleri */
/* ------------------------------------------------------------------ */

$h3b_files = array(
    'history'        => $base . '/plugins/hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php',
    'education'      => $base . '/plugins/hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial.php',
    'economy'        => $base . '/plugins/hmt-economy-zonguldak/hmt-economy-zonguldak.php',
    'economy_shared' => $base . '/plugins/hmt-economy-zonguldak/includes/shared.php',
);
$h3b_src = array();
foreach ($h3b_files as $h3b_k => $h3b_p) { $h3b_src[$h3b_k] = is_file($h3b_p) ? (string) file_get_contents($h3b_p) : ''; }

check(strpos($h3b_src['history'], 'function hmt_history_shared_texts') !== false,
    'PART 3B history loader hmt_history_shared_texts kaynakta tanimli');
check(strpos($h3b_src['education'], 'function hmtedu2_shared_texts') !== false,
    'PART 3B education loader hmtedu2_shared_texts kaynakta tanimli');
check(strpos($h3b_src['economy_shared'], 'function hmt_econ_shared_texts') !== false,
    'PART 3B economy loader hmt_econ_shared_texts kaynakta tanimli (includes/shared.php)');

$h3b_shared = array();
foreach (array('history', 'education', 'economy') as $h3b_t) {
    $h3b_shared[$h3b_t] = read_json($data_dir . '/' . $h3b_t . '/shared.json');
    $h3b_sj = $h3b_shared[$h3b_t];
    check(is_array($h3b_sj) && ($h3b_sj['schema'] ?? '') === 'hmt-' . $h3b_t . '-shared-v1'
        && isset($h3b_sj['tr'], $h3b_sj['en']) && is_array($h3b_sj['tr']) && is_array($h3b_sj['en']),
        $h3b_t . '/shared.json sema + tr/en bloklari mevcut');
    if (is_array($h3b_sj) && isset($h3b_sj['tr'], $h3b_sj['en']) && is_array($h3b_sj['tr']) && is_array($h3b_sj['en'])) {
        $parity3b = check_key_parity($h3b_sj['tr'], $h3b_sj['en'], $h3b_t);
        check($parity3b === array(), $h3b_t . ' shared.json TR/EN anahtar paritesi' . ($parity3b ? ': ' . implode('; ', array_slice($parity3b, 0, 3)) : ''));
    }
}

$h3b_edu = is_array($h3b_shared['education']) ? $h3b_shared['education'] : array();
check(($h3b_edu['tr']['faq_label'] ?? '') === 'SIK SORULANLAR' && ($h3b_edu['en']['faq_label'] ?? '') === 'FREQUENTLY ASKED QUESTIONS',
    'education shared faq_label onayli literallerle birebir');
check(($h3b_edu['tr']['eyebrow'] ?? '') === 'CITY_UPPER  ·  BİLGİNİN İZİNDE' && ($h3b_edu['en']['eyebrow'] ?? '') === 'CITY_UPPER  ·  IN THE FOOTSTEPS OF KNOWLEDGE',
    'education shared eyebrow CITY_UPPER token + cift bosluklu ayirac korunuyor');
check(($h3b_edu['tr']['intro_title'] ?? '') === 'CITY_NAME’da Öğrenmek, Keşfetmek ve İlerlemek' && ($h3b_edu['tr']['guide_title'] ?? '') === 'Eğitimin CITY_NAME’daki Sekiz Durağı',
    'education shared tokenli basliklar birebir');
check(($h3b_edu['tr']['seo_title'] ?? '') === 'CITY_NAME Eğitim Rehberi | Hello My Türkiye' && ($h3b_edu['tr']['seo_description'] ?? '') === 'CITY_NAME eğitim rehberi: okullar, üniversite, mesleki eğitim ve kurs bilgileri.',
    'education shared seo_title/seo_description tokenli birebir');

$h3b_hist = is_array($h3b_shared['history']) ? $h3b_shared['history'] : array();
check(($h3b_hist['tr']['illustrative_caption'] ?? '') === 'Temsilî tarihî canlandırma; gerçek arşiv fotoğrafı değildir.'
    && ($h3b_hist['en']['illustrative_caption'] ?? '') === 'Representative historical illustration; not an archival photograph.',
    'history shared illustrative_caption onayli literallerle birebir');
check(($h3b_hist['tr']['seo_title'] ?? '') === 'CITY_NAME Tarihi ve Kültürü | Hello My Türkiye' && ($h3b_hist['en']['seo_title'] ?? '') === 'CITY_NAME History and Culture Guide | Hello My Türkiye',
    'history shared seo_title birebir');
check(($h3b_hist['tr']['seo_description'] ?? '') === 'CITY_NAME tarihi, kültürel mirası, tarihî yapıları ve geleneksel yaşamı hakkında kapsamlı rehber.',
    'history shared seo_description tokenli birebir');

$h3b_econ = is_array($h3b_shared['economy']) ? $h3b_shared['economy'] : array();
check(($h3b_econ['tr']['nav_on_page'] ?? '') === 'BU SAYFADA' && ($h3b_econ['en']['nav_on_page'] ?? '') === 'ON THIS PAGE',
    'economy shared nav_on_page birebir');
check(($h3b_econ['tr']['nav_intro'] ?? '') === 'CITY_NAME ekonomisini keşfet' && ($h3b_econ['en']['nav_intro'] ?? '') === 'Explore CITY_NAME’s economy',
    'economy shared nav_intro tokenli birebir');
check(is_array($h3b_econ['tr']['schema_sections'] ?? null) && count($h3b_econ['tr']['schema_sections']) === 6
    && is_array($h3b_econ['en']['schema_sections'] ?? null) && count($h3b_econ['en']['schema_sections']) === 6,
    'economy shared schema_sections her iki dilde 6 elemanli');
check(($h3b_econ['tr']['schema_sections'][0] ?? '') === 'Rakamlarla CITY_NAME' && ($h3b_econ['tr']['schema_breadcrumb'] ?? '') === 'Ekonomi & OSB'
    && ($h3b_econ['en']['schema_breadcrumb'] ?? '') === 'Economy & OSB',
    'economy shared schema_sections[0] + schema_breadcrumb birebir');

check(strpos($h3b_src['education'], '$cd[\'eyebrow\'] ?? (isset($sh[\'eyebrow\'])') !== false
    && strpos($h3b_src['education'], '$cd[\'intro_title\'] ?? (isset($sh[\'intro_title\'])') !== false
    && strpos($h3b_src['education'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $cn') !== false,
    'education cozumleme zinciri: sehir JSON -> merkezî shared -> onayli literal');
check(strpos($h3b_src['history'], '$sh[\'illustrative_caption\'] ?? ($en ?') !== false
    && strpos($h3b_src['history'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $cn') !== false
    && strpos($h3b_src['history'], 'hmt_history_shared_texts($s[\'lang\'])') !== false,
    'history cozumleme zinciri: sehir JSON -> merkezî shared -> onayli literal');
check(strpos($h3b_src['economy_shared'], 'isset($sh[\'nav_intro\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3b_src['economy_shared'], '($sh[\'nav_on_page\'] ?? ($en ?') !== false
    && strpos($h3b_src['economy'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3b_src['economy'], 'count($sec_labels)!==6') !== false,
    'economy cozumleme zinciri + schema_sections 6 eleman guard');

$h3b_zng_ok = strpos($h3b_src['history'], 'TARİHİN KATMANLARI') !== false
    && strpos($h3b_src['education'], 'hmtedu2-okul-oncesi') !== false
    && strpos($h3b_src['economy'], 'esc_html($en?\'ON THIS PAGE\':\'BU SAYFADA\')') !== false
    && strpos($h3b_src['economy'], 'Zonguldak Ekonomi & OSB | Sanayi, Fabrikalar ve Yatırım') !== false;
check($h3b_zng_ok, 'Zonguldak ozgun dallar degismeden korundu (history kicker + education slot + economy nav/settings)');

$b3b_edu = read_json($data_dir . '/education/bartin.json');
$b3b_hist = read_json($data_dir . '/history/bartin.json');
$b3b_econ = read_json($data_dir . '/economy/bartin.json');
check(is_array($b3b_edu) && !empty($b3b_edu['tr']['guide_title']) && !empty($b3b_edu['en']['guide_title'])
    && is_array($b3b_hist) && !empty($b3b_hist['tr']['sections']) && is_array($b3b_hist['tr']['sections'])
    && is_array($b3b_econ) && !empty($b3b_econ['section_A_hero']),
    'bartin.json (history+education+economy) yerinde ve dolu; onayli sehir icerigi korunuyor');

/* 9) PART 3C: Belediyecilik & Projeler + Spor + Şehir Hakkında ortak metinleri */
/* --------------------------------------------------------------------------- */

$h3c_files = array(
    'municipality'        => $base . '/plugins/hmt-municipality-zonguldak/hmt-municipality-zonguldak.php',
    'municipality_shared' => $base . '/plugins/hmt-municipality-zonguldak/includes/content.php',
    'sports'              => $base . '/plugins/hmt-sports-zonguldak/hmt-sports-zonguldak.php',
    'sports_shared'       => $base . '/plugins/hmt-sports-zonguldak/includes/shared.php',
    'about'               => $base . '/plugins/hmt-zonguldak-about-guide/hmt-zonguldak-about-guide.php',
    'about_shared'        => $base . '/plugins/hmt-zonguldak-about-guide/includes/shared.php',
);
$h3c_src = array();
foreach ($h3c_files as $h3c_k => $h3c_p) { $h3c_src[$h3c_k] = is_file($h3c_p) ? (string) file_get_contents($h3c_p) : ''; }

check(strpos($h3c_src['municipality'], 'function hmtmun_shared_texts') !== false,
    'PART 3C municipality loader hmtmun_shared_texts kaynakta tanimli');
check(strpos($h3c_src['sports_shared'], 'function hmts_shared_texts') !== false,
    'PART 3C sports loader hmts_shared_texts kaynakta tanimli (includes/shared.php)');
check(strpos($h3c_src['about_shared'], 'function hmta_shared_texts') !== false,
    'PART 3C about loader hmta_shared_texts kaynakta tanimli (includes/shared.php)');

$h3c_shared = array();
foreach (array('municipality', 'sports', 'about') as $h3c_t) {
    $h3c_shared[$h3c_t] = read_json($data_dir . '/' . $h3c_t . '/shared.json');
    $h3c_sj = $h3c_shared[$h3c_t];
    check(is_array($h3c_sj) && ($h3c_sj['schema'] ?? '') === 'hmt-' . $h3c_t . '-shared-v1'
        && isset($h3c_sj['tr'], $h3c_sj['en']) && is_array($h3c_sj['tr']) && is_array($h3c_sj['en']),
        $h3c_t . '/shared.json sema + tr/en bloklari mevcut');
    if (is_array($h3c_sj) && isset($h3c_sj['tr'], $h3c_sj['en']) && is_array($h3c_sj['tr']) && is_array($h3c_sj['en'])) {
        $parity3c = check_key_parity($h3c_sj['tr'], $h3c_sj['en'], $h3c_t);
        check($parity3c === array(), $h3c_t . ' shared.json TR/EN anahtar paritesi' . ($parity3c ? ': ' . implode('; ', array_slice($parity3c, 0, 3)) : ''));
        $h3c_blob = (string) json_encode($h3c_sj['tr'], JSON_UNESCAPED_UNICODE) . (string) json_encode($h3c_sj['en'], JSON_UNESCAPED_UNICODE);
        check(strpos($h3c_blob, 'Zonguldak') === false && strpos($h3c_blob, 'Bartın') === false,
            $h3c_t . ' shared.json ortak metinlerde sehir adi yok (81 il veri sizinti korumasi)');
    }
}

$h3c_mun = is_array($h3c_shared['municipality']) ? $h3c_shared['municipality'] : array();
check(($h3c_mun['tr']['seo_title'] ?? '') === 'CITY_NAME Belediyeleri | E-Belediye ve Projeler' && ($h3c_mun['en']['seo_title'] ?? '') === 'CITY_NAME Municipalities | e-Government and Projects',
    'municipality shared seo_title tokenli birebir');
check(($h3c_mun['tr']['cover_alt'] ?? '') === 'CITY_NAME belediye hizmetleri' && ($h3c_mun['en']['cover_alt'] ?? '') === 'Municipal services in CITY_NAME',
    'municipality shared cover_alt tokenli birebir');
check(is_array($h3c_mun['tr']['schema_sections'] ?? null) && count($h3c_mun['tr']['schema_sections']) === 3
    && is_array($h3c_mun['en']['schema_sections'] ?? null) && count($h3c_mun['en']['schema_sections']) === 3,
    'municipality shared schema_sections her iki dilde 3 elemanli');
check(($h3c_mun['tr']['schema_sections'][0] ?? '') === 'Belediye işlemleri' && ($h3c_mun['tr']['schema_breadcrumb'] ?? '') === 'Belediyecilik ve Projeler'
    && ($h3c_mun['en']['schema_breadcrumb'] ?? '') === 'Municipal Services and Projects',
    'municipality shared schema_sections[0] + schema_breadcrumb birebir');
check(($h3c_mun['tr']['hero_aria'] ?? '') === 'CITY_NAME belediyecilik ve yerel hizmetler giriş' && ($h3c_mun['tr']['districts_aria'] ?? '') === 'CITY_NAME ilçe belediyeleri',
    'municipality shared tokenli aria degerleri birebir');

$h3c_spo = is_array($h3c_shared['sports']) ? $h3c_shared['sports'] : array();
check(($h3c_spo['tr']['seo_title'] ?? '') === 'CITY_NAME Spor Rehberi | Spor Tesisleri, Kurslar ve Kulüpler' && ($h3c_spo['en']['seo_title'] ?? '') === 'CITY_NAME Sports Guide | Facilities, Courses and Clubs',
    'sports shared seo_title tokenli birebir');
check(($h3c_spo['tr']['branches_aria'] ?? '') === 'CITY_NAME spor branşları' && ($h3c_spo['en']['branches_aria'] ?? '') === 'CITY_NAME sports',
    'sports shared branches_aria Turkce dil bilgisi uyumlu token');
check(($h3c_spo['tr']['districts_aria'] ?? '') === 'CITY_NAME ilçelerinde spor' && ($h3c_spo['en']['districts_aria'] ?? '') === 'CITY_NAME districts',
    'sports shared districts_aria tokenli birebir (TR: CITY_NAME ilçelerinde spor)');
check(is_array($h3c_spo['tr']['schema_sections'] ?? null) && count($h3c_spo['tr']['schema_sections']) === 6
    && is_array($h3c_spo['en']['schema_sections'] ?? null) && count($h3c_spo['en']['schema_sections']) === 6,
    'sports shared schema_sections her iki dilde 6 elemanli');
check(($h3c_spo['tr']['schema_breadcrumb'] ?? '') === 'Spor' && ($h3c_spo['en']['schema_breadcrumb'] ?? '') === 'Sports',
    'sports shared schema_breadcrumb birebir');

$h3c_abo = is_array($h3c_shared['about']) ? $h3c_shared['about'] : array();
check(($h3c_abo['tr']['seo_title'] ?? '') === 'CITY_NAME Hakkında | Tarih, Kültür ve Yerel Yaşam' && ($h3c_abo['en']['seo_title'] ?? '') === 'About CITY_NAME | History, Culture and Local Life',
    'about shared seo_title tokenli birebir (TR sonrasiz ek, EN About oneki)');
check(($h3c_abo['tr']['schema_list_name'] ?? '') === 'CITY_NAME şehir rehberi bölümleri' && ($h3c_abo['en']['schema_list_name'] ?? '') === 'Sections of the CITY_NAME city guide',
    'about shared schema_list_name tokenli birebir');
check(is_array($h3c_abo['tr']['schema_sections'] ?? null) && count($h3c_abo['tr']['schema_sections']) === 7
    && ($h3c_abo['tr']['schema_sections'][0] ?? '') === 'CITY_NAME kısaca' && ($h3c_abo['en']['schema_sections'][0] ?? '') === 'CITY_NAME at a glance',
    'about shared schema_sections 7 elemanli + ilk eleman tokenli birebir');

check(strpos($h3c_src['municipality'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3c_src['municipality_shared'], 'isset($sh[\'cover_alt\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3c_src['municipality'], 'count($sec_labels)!==3') !== false,
    'municipality cozumleme zinciri: sehir JSON -> merkezî shared -> onayli literal + 3 eleman guard');
check(strpos($h3c_src['sports'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3c_src['sports_shared'], '$sh[\'hero_actions_aria\'] ?? ($en ?') !== false
    && strpos($h3c_src['sports_shared'], 'isset($sh[\'branches_aria\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3c_src['sports'], 'count($sec_labels)!==6') !== false,
    'sports cozumleme zinciri + schema_sections 6 eleman guard');
check(strpos($h3c_src['about'], 'isset($sh[\'seo_title\']) ? str_replace(\'CITY_NAME\', $city_name') !== false
    && strpos($h3c_src['about_shared'], '$sh[\'hero_actions_aria\'] ?? ($en ?') !== false
    && strpos($h3c_src['about_shared'], '$sh[\'banner_button\'] ?? ($en ?') !== false
    && strpos($h3c_src['about'], 'count($sec_labels)!==7') !== false,
    'about cozumleme zinciri + schema_sections 7 eleman guard');

$h3c_zng_ok = strpos($h3c_src['municipality'], '\'image\'=>hmtmun_cover()[0][0]') !== false
    && strpos($h3c_src['municipality_shared'], 'DOĞRU KURUMA BAŞVURUN') !== false
    && strpos($h3c_src['sports'], 'BEUN yüzme havuzu') !== false
    && strpos($h3c_src['about'], 'About Zonguldak | History, Culture and Local Life') !== false;
check($h3c_zng_ok, 'Zonguldak ozgun dallar degismeden korundu (municipality+sports+about)');

$b3c_mun = read_json($data_dir . '/municipality/bartin.json');
$b3c_spo = read_json($data_dir . '/sports/bartin.json');
$b3c_abo = read_json($data_dir . '/about/bartin.json');
check(is_array($b3c_mun) && !empty($b3c_mun['section_A_hero']) && !empty($b3c_mun['section_G_municipalities'])
    && is_array($b3c_spo) && !empty($b3c_spo['section_A_hero']) && !empty($b3c_spo['section_facilities'])
    && is_array($b3c_abo) && !empty($b3c_abo['section_A_hero']) && !empty($b3c_abo['section_geography']),
    'bartin.json (municipality+sports+about) yerinde ve dolu; onayli sehir icerigi korunuyor');

/* ------------------------------------------------------------------ */
/* 10) PART 3D: Deniz & Plajlar / Doga & Su Rotalari Registry routing  */
/* ------------------------------------------------------------------ */

$h3d_beach_php = $base . '/plugins/hmt-design-center/includes/beaches-editorial.php';
$h3d_core_php = $base . '/plugins/hmt-central-core/hmt-central-core.php';
$h3d_pilot_php = $base . '/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php';
$h3d_shared = read_json($data_dir . '/beaches/shared.json');
$h3d_src = array(
    'beach' => is_file($h3d_beach_php) ? (string) file_get_contents($h3d_beach_php) : '',
    'core' => is_file($h3d_core_php) ? (string) file_get_contents($h3d_core_php) : '',
    'pilot' => is_file($h3d_pilot_php) ? (string) file_get_contents($h3d_pilot_php) : '',
);

check(is_array($h3d_shared) && ($h3d_shared['schema'] ?? '') === 'hmt-beaches-shared-v1'
    && is_array($h3d_shared['tr'] ?? null) && is_array($h3d_shared['en'] ?? null),
    'beaches shared.json hmt-beaches-shared-v1 semasi ile tr/en bloklari yerinde');

$h3d_keys_tr = is_array($h3d_shared['tr'] ?? null) ? array_keys($h3d_shared['tr']) : array();
$h3d_keys_en = is_array($h3d_shared['en'] ?? null) ? array_keys($h3d_shared['en']) : array();
$h3d_parity = count($h3d_keys_tr) > 0 && $h3d_keys_tr === $h3d_keys_en;
if ($h3d_parity) {
    foreach ($h3d_shared['tr'] as $k => $v) {
        if (!is_string($v) || $v === '' || !is_string($h3d_shared['en'][$k]) || $h3d_shared['en'][$k] === '') { $h3d_parity = false; break; }
    }
}
check($h3d_parity, 'beaches shared TR/EN anahtar paritesi ve bos olmayan degerler');

$h3d_blob = json_encode(array($h3d_shared['tr'] ?? array(), $h3d_shared['en'] ?? array()), JSON_UNESCAPED_UNICODE);
check(is_string($h3d_blob) && strpos($h3d_blob, 'Zonguldak') === false && strpos($h3d_blob, 'Bartın') === false,
    'beaches shared iceriginde sehir adi sizintisi yok (CITY_NAME tek gecerli belirtec)');

$h3d_tok_ok = true;
foreach (array($h3d_shared['tr'] ?? array(), $h3d_shared['en'] ?? array()) as $h3d_map) {
    foreach ($h3d_map as $k => $v) {
        if (!is_string($v) || strpos($k, 'inland_') === 0) { continue; }
        foreach (explode('CITY_NAME', (string) $v) as $h3d_frag) {
            if ($h3d_frag !== '' && strpos($h3d_src['beach'], $h3d_frag) === false) { $h3d_tok_ok = false; break 3; }
        }
    }
}
check($h3d_tok_ok, 'beaches shared deger parcalari onayli kaynak literalleriyle birebir (token cozumlemesinde cikti degismez)');

check(strpos($h3d_src['beach'], 'function hmt_dc_beaches_shared_texts') !== false
    && strpos($h3d_src['beach'], "'/hmt-central-core/modules/integrated-pilot/data/beaches/shared.json'") !== false
    && strpos($h3d_src['beach'], 'isset($sh[\'card_kicker\']) ? (string) $sh[\'card_kicker\'] : ($en ?') !== false
    && strpos($h3d_src['beach'], 'isset($sh[\'intro_title\']) ? str_replace(\'CITY_NAME\', $city_name') !== false,
    'beaches loader + cozumleme zinciri: sehir JSON -> merkezi shared -> onayli literal');

$h3d_registry2 = read_json($base . '/plugins/hmt-central-registry/data/registry.json');
$h3d_rules = is_array($h3d_registry2) ? ($h3d_registry2['topic_routing_rules'] ?? null) : null;
$h3d_coastal = is_array($h3d_rules['coastal_provinces'] ?? null) ? $h3d_rules['coastal_provinces'] : array();
$h3d_inland = is_array($h3d_registry2['provinces'] ?? null) ? array_keys($h3d_registry2['provinces']) : array();
$h3d_inland = array_values(array_diff($h3d_inland, $h3d_coastal));
check(is_array($h3d_registry2['provinces'] ?? null) && count($h3d_registry2['provinces']) === 81
    && count($h3d_coastal) === 27 && count($h3d_inland) === 54,
    '27 kiyi + 54 kiyisiz = 81 il (Registry provinces uzerinden)');
check(($h3d_rules['coastal_topic'] ?? '') === 'beaches' && ($h3d_rules['inland_topic'] ?? '') === 'nature_water_routes'
    && ($h3d_rules['inland_topic_label']['tr'] ?? '') === 'Doğa & Su Rotaları'
    && ($h3d_rules['inland_topic_label']['en'] ?? '') === 'Nature & Water Routes',
    'Registry topic_routing_rules kiyi/kiyisiz konu ve inland etiketleri birebir');

$h3d_route_fn = strpos($h3d_src['core'], 'function hmt_g15_topic_route') !== false
    && strpos($h3d_src['core'], '$catalog[\'topic_routing_rules\'] ?? null') !== false
    && strpos($h3d_src['core'], 'in_array($city, $coastal_list, true)') !== false;
if ($h3d_route_fn) {
    foreach ($h3d_coastal as $cp) {
        if ($cp === 'zonguldak') { continue; }
        if (strpos($h3d_src['core'], "'" . $cp . "'") !== false) { $h3d_route_fn = false; break; }
    }
}
check($h3d_route_fn, 'hmt_g15_topic_route Registry tek yetkili kaynaktan okur; 27 il listesi PHP icinde kopyalanmiyor');

check(strpos($h3d_src['beach'], 'if ($route !== null && !$route[\'coastal\']) { return array(); }') !== false
    && strpos($h3d_src['beach'], 'if (isset($cand[\'coastal\']) && $cand[\'coastal\'] === false) {') !== false,
    'kiyisiz ilde plaj verisi fail-closed: Registry inland + coastal:false -> array(), uydurma veri yok');

check(strpos($h3d_src['beach'], 'function hmt_dc_beaches_inland_rewrite') !== false
    && strpos($h3d_src['beach'], 'esc_html($route[\'label\'])') !== false
    && strpos($h3d_src['beach'], 'hmt_dc_beaches_inland_rewrite($content)') !== false
    && strpos($h3d_src['beach'], 'if ($route === null || $route[\'coastal\']) return $content;') !== false,
    'kiyisiz rewrite Registry inland etiketini kullanir; kiyi illerinde render dongusu degismedi');

check(strpos($h3d_src['beach'], 'if ($topic !== \'nature_water_routes\') { return hmt_g15_target_scope(\'beaches\'); }') !== false
    && strpos($h3d_src['beach'], "=== 'beaches';") !== false,
    'eski hmt_konu=beaches baglantlari tum illerde calisir; nature_water_routes yalniz kiyisiz alias');

check(strpos($h3d_src['beach'], 'if(!$d || empty($d[\'hero\']))return;') !== false
    && strpos($h3d_src['beach'], 'if(!$d || empty($d[\'hero\']))return $original;') !== false,
    'JSON-LD + og:image bos veri korumasi: kiyisiz sayfada baska sehirden gorsel/veri sizmaz');

check(strpos($h3d_src['pilot'], 'function beaches_shared_texts') !== false
    && strpos($h3d_src['pilot'], 'if ($beach_route !== null && !$beach_route[\'coastal\']) { $label = $beach_route[\'label\']; }') !== false
    && strpos($h3d_src['pilot'], 'isset($beach_shared[\'inland_card_summary\'])') !== false
    && strpos($h3d_src['pilot'], 'nature_water_routes') === false,
    'il karti etiket ve ozetleri kiyisiz ilde Registry etiketiyle uyumlu; URL/baglanti uretimi degismedi');

check(strpos($h3d_src['beach'], 'Genç Soydaş Pide ve Kebap Çeşitleri') !== false
    && strpos($h3d_src['beach'], 'option_hmtcb_v13_group_zonguldak_beaches_bottom') !== false
    && strpos($h3d_src['beach'], '!$scope[\'is_zonguldak\']') !== false,
    'Zonguldak ozgun banner/foto bloklari degismeden korundu');

$b3d_bartin = read_json($data_dir . '/beaches/bartin.json');
check(is_array($b3d_bartin) && ($b3d_bartin['coastal'] ?? null) === true
    && is_array($b3d_bartin['tr']['hero'] ?? null) && is_array($b3d_bartin['en']['hero'] ?? null)
    && !empty($b3d_bartin['tr']['featured']) && !empty($b3d_bartin['en']['featured']),
    'bartin.json beaches kiyi ili olarak tr/en dolu; onayli Bartin Deniz & Plajlar verisi korunuyor');

echo "-----\n";
echo $failures === 0 ? "PASS tum testler ($checks kontrol)\n" : "FAIL $failures/$checks kontrol basarisiz\n";
exit($failures === 0 ? 0 : 1);
