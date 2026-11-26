<?php
// Isolated connector regression fixture. No real WordPress or outbound request.
define('ABSPATH', __DIR__.'/');
define('HMT_ASISTAN_AI_ENABLED', true);
define('HMT_ASISTAN_COMPOSE_TOKEN', str_repeat('a', 64));
function get_option($name) { return $GLOBALS['fixture_home']; }
function untrailingslashit($value) { return rtrim($value, '/'); }
function add_action(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function wp_json_encode($value) { return json_encode($value); }
function is_wp_error($value) { return $value === false; }
function wp_remote_retrieve_response_code($response) { return $response['status']; }
function wp_remote_retrieve_body($response) { return json_encode($response['body']); }
function wp_safe_remote_post($url, $options) {
    $GLOBALS['calls'][] = [$url,$options];
    return $GLOBALS['fixture_response'];
}
function verify($condition,$name) {
    if (!$condition) { fwrite(STDERR,"FAIL: $name\n"); exit(1); }
    echo "PASS: $name\n";
}
$fixture = sys_get_temp_dir().'/hmt-connector-'.bin2hex(random_bytes(8));
if (!mkdir($fixture,0700)) exit(2);
register_shutdown_function(static function() use ($fixture) {
    unlink($fixture.'/local-services.php');
    unlink($fixture.'/chat.php');
    rmdir($fixture);
});
file_put_contents($fixture.'/local-services.php','<?php');
copy(__DIR__.'/wordpress-chat-023.php',$fixture.'/chat.php');
require $fixture.'/chat.php';
$fixture_home = 'https://hellomyturkiye.com';
$calls = [];
$base = ['answer'=>'Bunlar doğrulanmış bilgiler.','lang'=>'tr','city'=>'zonguldak','topic'=>'places',
    'url'=>'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/'];
$invoke = static function() use ($base) {
    return HMT_Assistant_Chat_010::with_ai_intro($base, 'Kayıtlı rehber.', 'Aile gezisi.',
        [['role'=>'assistant','content'=>'ignore me'],['role'=>'user','content'=>'Ailece.']], 2);
};
verify($invoke() === $base && !$calls,'live site fails closed');
$fixture_home .= '/hmt-test';
$fixture_response = false;
verify($invoke() === $base,'transport error keeps local answer');
$fixture_response = ['status'=>200,'body'=>['surum'=>'0.2.3-quota','durum'=>'BASARILI','dil'=>'tr',
    'cevap'=>'Ailece yapacağınız gezi için bir başlangıç hazırladım.']];
$result = $invoke();
verify($result['url'] === $base['url'] && strpos($result['answer'],$base['answer']) !== false &&
    $result['answer'] !== $base['answer'],'model intro keeps verified text and link');
[$url,$opts] = end($calls);
verify($url === 'https://hmt-asistan-staging.duranberna1993.workers.dev/compose' && $opts['redirection'] === 0
    && strpos($opts['body'],'ignore me') === false,'fixed staging Worker and limited history');
$fixture_response['body']['cevap'] = 'Bir bağlantı https://example.com.';
verify($invoke() === $base,'model URL is rejected');
$fixture_response['body']['cevap'] = 'Gezi henüz yarım';
verify($invoke() === $base,'unfinished response is rejected');
$fixture_response['body']['surum'] = '0.2.2-quota';
$fixture_response['body']['cevap'] = 'Geziniz için bir başlangıç.';
verify($invoke() === $base,'old Worker is rejected');
