<?php
// Isolated connector regression fixture. No real WordPress or outbound request.
define('ABSPATH', __DIR__.'/');
define('HMT_ASISTAN_AI_ENABLED', true);
define('HMT_ASISTAN_COMPOSE_TOKEN', str_repeat('a', 64));
$fixture_home = 'https://hellomyturkiye.com';
$calls = [];
function get_option($name) {
    return $name==='home' ? $GLOBALS['fixture_home'] : ['enabled'=>1];
}
function wp_salt($scheme) { return 'offline-fixture-salt'; }
class WP_REST_Response {
    public $data;
    public $status;
    public function __construct($data,$status) { $this->data=$data; $this->status=$status; }
    public function header($name,$value) {}
}
final class TestMessage {
    public $origin = 'https://hellomyturkiye.com';
    public $type = 'application/json';
    public $body = '{}';
    public function get_header($key) { return $key==='origin' ? $this->origin : $this->type; }
    public function get_body() { return $this->body; }
    public function get_json_params() { return json_decode($this->body,true); }
}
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
file_put_contents($fixture.'/local-services.php', '<?php class HMT_Assistant_Local_Services {
    static function scoped(){return HMT_Assistant_Chat_010::scoped();}
}');
copy(__DIR__.'/wordpress-chat-023.php',$fixture.'/chat.php');
require $fixture.'/chat.php';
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
$fixture_response['body']['surum'] = '0.2.3-quota';
$fixture_response['body']['cevap'] = 'Bilgi için example.com adresine bakın.';
verify($invoke() === $base,'bare model domain is rejected');
$fixture_response['body']['cevap'] = HMT_ASISTAN_COMPOSE_TOKEN.'.';
verify($invoke() === $base && strpos(HMT_Assistant_Chat_010::client_script(),HMT_ASISTAN_COMPOSE_TOKEN)===false,
    'compose credential is never returned or embedded in client script');
$request = new TestMessage();
$request->origin = 'https://example.com';
verify(HMT_Assistant_Chat_010::message($request)->status===403,'visitor request rejects a foreign origin');
$request->origin = 'https://hellomyturkiye.com';
$request->type = 'text/plain';
verify(HMT_Assistant_Chat_010::message($request)->status===415,'visitor request rejects non-JSON');
$request->type = 'application/json';
$request->body = str_repeat(' ',16001);
verify(HMT_Assistant_Chat_010::message($request)->status===413,'visitor request rejects oversized body');
$request->body = '{"message":"Test","lang":"tr"}';
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
$wpdb = new class {
    public $prefix = 'fixture_';
    public $commands = [];
    public $limits = [];
    public function prepare($sql,...$values) {
        if (strpos($sql,'SET n=n+1')!==false) $this->limits[]=$values[1];
        return $sql;
    }
    public function get_var($sql) { return 'InnoDB'; }
    public function query($sql) {
        $this->commands[]=$sql;
        return strpos($sql,'SET n=n+1')!==false && end($this->limits)===200 ? 0 : 1;
    }
};
$requests_before = count($calls);
verify(HMT_Assistant_Chat_010::message($request)->status===429 &&
    $wpdb->limits===[5,50,200] && end($wpdb->commands)==='ROLLBACK' && count($calls)===$requests_before,
    'quota exhaustion rolls back all buckets without a downstream call');
