(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
[ "$(pwd -P)" = "$HOME/preview.hellomyturkiye.com" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
F="$PWD/wp-content/plugins/hmt-zonguldak-home-refine/includes/home-fields.php"
R="$PWD/wp-content/plugins/hmt-central-registry/includes/class-hmt-registry.php"
printf '%s  %s\n' '79daa0380679cb2f7b81f7479566f7bea592b2310091a4015020e32cb1aadb2c' "$F" 'e2e6407b7a743dca8db263e35d2af8a0a7435bf5df2276b0b5870055f5a86056' "$R" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R80-ADMIN-81.XXXXXXXX")
export B
cp -p "$F" "$B/home-fields.original.php";cp -p "$F" "$B/home-fields.php"
cp -p "$R" "$B/registry.original.php";cp -p "$R" "$B/registry.php"
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI');return str_replace($a,$b,$s);}
function replace_range($s,$a,$z,$new){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)throw new RuntimeException('KAYNAK_BOLUMU');return substr_replace($s,$new."\n",$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/home-fields.php';$s=file_get_contents($f);
$s=replace_range($s,'// Register only this page type','function hmth_bulk_home_pair(',<<<'NEW'
// All province homes use one verified publication contract, in admin and frontend.
add_filter('hmt_dc_standard_can_activate', static function($can,$topic,$city) {
    if ($topic !== 'home') return $can;
    return (bool) hmth_bulk_home_pair($city);
},10,3);

function hmth_bulk_environment() {
    if(!class_exists('HMT_Central_Core')||(string)get_option('hmt_frontend_render_enabled','0')!=='1'
       ||(defined('REST_REQUEST')&&REST_REQUEST))return false;
    $home=wp_parse_url((string)get_option('home'));$site=wp_parse_url((string)get_option('siteurl'));
    $host=strtolower((string)($home['host']??''));
    if($host===''||$host!==strtolower((string)($site['host']??''))
       ||($home['scheme']??'')!=='https'||($site['scheme']??'')!=='https'
       ||(int)($home['port']??443)!==(int)($site['port']??443))return false;
    $authority=$host.(isset($home['port'])?':'.$home['port']:'');
    return strtolower((string)($_SERVER['HTTP_HOST']??''))===$authority;
}

NEW
);
$s=one($s,"|| \$city==='zonguldak' || sanitize_key(\$city)!==\$city","|| sanitize_key(\$city)!==\$city");
$s=one($s,"    if (\$city==='zonguldak') return false;\n    \$selected","    \$selected");
$s=one($s,"            if (\$city==='zonguldak') continue;\n            \$pair","            \$pair");
$s=one($s,"if (\$city==='zonguldak' || !in_array(\$lang,['tr','en'],true)","if (!in_array(\$lang,['tr','en'],true)");
$s=replace_range($s,'function hmth_bulk_home_save(', '// Read existing province content as data.',<<<'NEW'
function hmth_bulk_home_save($value) {
    if(!current_user_can('manage_options')||!is_admin()||!hmth_bulk_environment())
        return ['type'=>'error','text'=>'Yetkisiz istek.'];
    check_admin_referer('hmth_bulk_home','hmth_bulk_home_nonce');
    // The old opt-in is retained as compatibility data, not an activation switch.
    return ['type'=>'error','text'=>'81 il ortak ana sayfa sistemini kullanıyor. Eski toplu geçiş düğmesi artık gerekli değil; hiçbir kayıt değiştirilmedi.'];
}

function hmth_bulk_home_panel() {
    if(!hmth_bulk_environment()||!current_user_can('manage_options'))return;
    [$ready,$waiting]=hmth_bulk_home_audit();
    echo '<h3>81 il · Ortak ana sayfa durumu</h3><p>İl verileri ayrı, tasarım ortak. Şehir bazlı geçiş düğmesi gerekmez.</p>';
    echo '<p>Doğrulanmış il: '.count($ready).' / 81 · Bekleyen: '.count($waiting).'</p>';
    if(count($ready)+count($waiting)!==81)echo '<p>Registry il sayısı doğrulanamadı.</p>';
    if($waiting){
        echo '<details><summary>Bekleyen iller ve nedenleri</summary><ul>';
        foreach($waiting as $city=>$reason)echo '<li>'.esc_html($city.' — '.$reason).'</li>';
        echo '</ul></details>';
    }
}

NEW
);
$old=<<<'OLD'
    if ($city !== 'zonguldak') {
        $hp['district_details'] = hmth_complete_home_districts(
            (array)($hp['district_details'] ?? []), (array)($prov['districts'] ?? []));
    } elseif (empty($hp['district_details'])) {
        foreach ($prov['districts'] ?? [] as $name) {
            if (is_string($name) && trim($name)!=='') $hp['district_details'][] = ['name'=>$name];
        }
    }
OLD;
$new=<<<'NEW'
    $hp['district_details'] = hmth_complete_home_districts(
        (array)($hp['district_details'] ?? []), (array)($prov['districts'] ?? []));
NEW;
$s=one($s,$old,$new);save($f,$s);
$f=$b.'/registry.php';$s=file_get_contents($f);
$s=one($s,"if (!is_array(\$prov) || \$slug === 'zonguldak') {","if (!is_array(\$prov)) {");
save($f,$s);
echo "R80_ADAY_OK\n";
PHP
"$P" -l "$B/home-fields.php"
"$P" -l "$B/registry.php"
"$P" <<'PHP'
<?php
define('ABSPATH',getcwd().'/');
function add_filter(...$a){}function add_action(...$a){}
function get_option($k,$default=null){return $GLOBALS['opts'][$k]??$default;}
function wp_parse_url($u){return parse_url($u);}
function sanitize_key($s){return strtolower(preg_replace('~[^a-z0-9_-]~','',$s));}
function sanitize_title($s){return sanitize_key($s);}
function shortcode_exists($s){return $s==='hmt_integrated_province';}
function hmt_g15_hub_ids(){return ['tr'=>10,'en'=>20];}
class HMT_Central_Core{}
class HMT_Registry{
 public static function catalog(){return $GLOBALS['cat'];}
 public static function province($c){return $GLOBALS['cat']['provinces'][$c]??null;}
 public static function verified_page_id($c,$l){return $GLOBALS['ids'][$c][$l]??0;}
 public static function translation_id($c,$l){return self::verified_page_id($c,$l);}
}
class HMT_Integrated_Pilot_020{
 public static function bulk_home_has_source($c){$p=HMT_Registry::province($c);return !empty($p['homepage']['schema_version'])&&!empty($p['profile']['tr'])&&!empty($p['profile']['en']);}
}
function pll_get_post_language($id,$f='slug'){return $GLOBALS['pages'][$id]['lang']??'';}
function pll_get_post($id,$l){$c=$GLOBALS['pages'][$id]['city']??'';return $GLOBALS['ids'][$c][$l]??0;}
function get_post($id){$p=$GLOBALS['pages'][$id]??null;return $p?(object)['post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>$p['lang']==='tr'?10:20,'post_name'=>$p['city']]:null;}
function get_permalink($id){return isset($GLOBALS['pages'][$id])?'https://example.org/'.$id:'';}
$GLOBALS['cat']=json_decode(file_get_contents('wp-content/plugins/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR);
$i=100;foreach(array_keys($GLOBALS['cat']['provinces']) as $c)foreach(['tr','en'] as $l){$GLOBALS['ids'][$c][$l]=++$i;$GLOBALS['pages'][$i]=['city'=>$c,'lang'=>$l];}
require getenv('B').'/home-fields.php';
foreach(['preview.example.org','example.net'] as $host){
 $GLOBALS['opts']=['hmt_frontend_render_enabled'=>'1','home'=>'https://'.$host,'siteurl'=>'https://'.$host];
 $_SERVER['HTTP_HOST']=$host;
 if(!hmth_bulk_environment())exit(1);
 [$ready,$waiting]=hmth_bulk_home_audit();
 if(count($ready)!==81||$waiting||empty($ready['zonguldak']))exit(1);
}
$_SERVER['HTTP_HOST']='wrong.example.org';if(hmth_bulk_environment())exit(1);
echo "R80_TEST_OK | IL=81/81 | FARKLI_HOST=2/2 | YANLIS_HOST_RED_OK\n";
PHP
printf '%s  %s\n' '79daa0380679cb2f7b81f7479566f7bea592b2310091a4015020e32cb1aadb2c' "$F" 'e2e6407b7a743dca8db263e35d2af8a0a7435bf5df2276b0b5870055f5a86056' "$R" | sha256sum -c -
rollback() { cp -p "$B/home-fields.original.php" "$F";cp -p "$B/registry.original.php" "$R"; }
trap rollback EXIT
mv -f "$B/home-fields.php" "$F"
mv -f "$B/registry.php" "$R"
"$P" -l "$F";"$P" -l "$R"
sha256sum "$F" "$R"
trap - EXIT
echo "R80_OK | YEDEK=$B"
)
