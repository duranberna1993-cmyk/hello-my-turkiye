<?php
define('ABSPATH', '/fixture/');
define('DB_NAME', 'hellomyt_hmttest');

function add_action($hook, $callback, ...$args) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_filter(...$args) {}
function add_shortcode(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function current_user_can($capability) { return $capability === 'manage_options' && $GLOBALS['manager']; }
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }

function check($actual, $expected, string $label): void {
    if ($actual !== $expected) {
        throw new RuntimeException('Mismatch: '.$label);
    }
    echo "PASS $label\n";
}
function internal($class, $method, ...$parameters) {
    $ref = new ReflectionMethod($class, $method);
    $ref->setAccessible(true);
    return $ref->invoke(null, ...$parameters);
}

$root = $argv[1] . '/plugins/';
require $root . 'hmt-asistan-sohbet/hmt-asistan-sohbet.php';
require $root . 'hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php';
require $root . 'hmt-central-core/core/class-hmt-central-core.php';
require $root . 'hmt-travel-hub/includes/class-hmt-travel-hub.php';
require $root . 'hmt-central-banner/hmt-central-banner.php';
require $root . 'hmt-banner-planlayici/hmt-banner-planlayici.php';
require $root . 'hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php';
require __DIR__ . '/protected-preflight.php';

$old = 'https://hellomyturkiye.com/hmt-test';
$new = 'https://staging.hellomyturkiye.com';
foreach ([$old, $new] as $base) {
    $host = parse_url($base, PHP_URL_HOST);
    $_SERVER['HTTP_HOST'] = $host;
    $GLOBALS['options'] = ['home' => $base, 'siteurl' => $base];
    $GLOBALS['manager'] = true;
    check(HMT_Central_Core::staging_origin(), 'https://'.$host, $host.' origin');
    check(HMT_Assistant_Chat_010::scoped(), true, $host.' chat');
    check(HMT_Assistant_Bridge_015::staging(), true, $host.' bridge');
    check(HMT_Travel_Hub_030::permitted(), true, $host.' travel manager');
    check(internal('HMT_Central_Banner_Pilot', 'test_site'), true, $host.' banner');
    check(internal('HMTB_Planner', 'site_scope'), true, $host.' planner');
    check(internal('HMT_Listing_Claims_100', 'is_test_site'), true, $host.' claims');
    check(internal('HMT_Assistant_Bridge_015', 'safe_url', $base.'/en/cities/zonguldak/'), $base.'/en/cities/zonguldak/', $host.' guide link');
    $GLOBALS['manager'] = false;
    check(HMT_Travel_Hub_030::permitted(), false, $host.' denies non-manager');
}
check(internal('HMT_Assistant_Bridge_015', 'safe_url', $old.'/en/cities/zonguldak/'), null, 'old origin denied after transition');
check(internal('HMT_Assistant_Bridge_015', 'safe_url', 'https://staging.hellomyturkiye.com.example/en/cities/zonguldak/'), null, 'lookalike origin rejected');
foreach ($GLOBALS['hooks']['plugins_loaded'] as $callback) { $callback(); }
check(in_array(['HMT_Assistant_Chat_010', 'route'], $GLOBALS['hooks']['rest_api_init'], true), true, 'chat registers REST after Core loads');
$_SERVER['HTTP_HOST'] = 'hellomyturkiye.com';
check(HMT_Assistant_Bridge_015::staging(), false, 'wrong host denied');

$config = <<<'CONFIG'
<?php
define('DB_NAME', 'hellomyt_hmttest');
define('DB_USER', 'fixture');
define('DB_PASSWORD', 'fixture\\escaped\'quote');
define('DB_HOST', 'localhost');
define('WP_HOME', 'https://staging.hellomyturkiye.com');
$table_prefix = 'fixture_';
CONFIG;
[$configValues, $flags] = literalConfig($config);
check($configValues['prefix'], 'fixture_', 'preflight parses literal prefix without bootstrap');
check($configValues['DB_PASSWORD'], "fixture\\escaped'quote", 'preflight decodes PHP single quote literals');
check($flags, ['WP_HOME'], 'preflight reports override declaration only');
foreach ([
    str_replace('hellomyt_hmttest', 'foreign_db', $config),
    str_replace("'localhost'", "getenv('DB_HOST')", $config),
    $config . "\ndefine('MULTISITE', true);",
    $config . "\ndefine('DB_NAME', 'hellomyt_hmttest');",
] as $index => $bad) {
    $stopped = false;
    try { literalConfig($bad); } catch (RuntimeException $error) { $stopped = true; }
    check($stopped, true, 'preflight rejects unsupported config '.($index + 1));
}
