#!/usr/bin/env bash
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
foreach(['mb_strtolower','mb_strtoupper'] as $f)if(!function_exists($f))exit(1);
echo "PREVIEW OK\n";
PHP
D="$PWD/wp-content/plugins"
files=("$D/hmt-central-core/includes/hmt-route-policy.php" "$D/hmt-design-center/hmt-design-center.php" "$PWD/wp-content/mu-plugins/hmt-business-profile-r16.php")
hashes=('7671f4d3ffd6f78d11aa8104df2703353b70651f15c33cea0c904ed91c00b2dc' 'feee2fd518d7c61be272611a1c6e2e6658161b859ad3dadee552bd6253db1bf9' 'fffcebc0580501d1a620146bab57d731e5c16a55d56b62dfbf2304cd9c1e23a6')
check() { for i in 0 1 2;do printf '%s  %s\n' "${hashes[$i]}" "${files[$i]}" | sha256sum -c - || return 1;done; }
check
printf '%s  %s\n' '365e31ae082237d0cba38d8697850cce3745b3ca21ece612c5b9d3a2015d8864' "$D/hmt-design-center/includes/listing-card-actions.php" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R88-PORTABLE-ROUTES.XXXXXXXX");export B
for i in 0 1 2;do cp -p "${files[$i]}" "$B/$i.original.php";cp -p "${files[$i]}" "$B/$i.php";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI '.substr($a,0,85));return str_replace($a,$b,$s);}
function part($s,$a,$b){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$b,$i+strlen($a));if($i===false||$j===false)throw new RuntimeException('SINIR '.$a);return substr($s,$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/0.php';$s=file_get_contents($f);
$s=one($s,part($s,'function hmt_common_physical_topic_request(): ?array {','function hmt_common_topic_request(): ?array {'),<<<'NEW'
function hmt_common_physical_topic_request(): ?array {
    $scope=hmt_verified_guide_request();
    if(!$scope||empty($scope['physical'])||!in_array($scope['topic'],['restaurants','accommodation'],true))return null;
    $p=get_post((int)$scope['page_id']);
    if(!$p||(int)$p->post_parent!==(int)$scope['root_id'])return null;
    return $scope;
}

NEW
."\n");
save($f,$s);
$f=$b.'/1.php';$s=file_get_contents($f);
$s=one($s,part($s,'function hmt_dc_holiday_en_route() {','function hmt_dc_holiday_layout('),<<<'NEW'
function hmt_dc_holiday_en_route() {
    $scope=function_exists('hmt_verified_guide_request')?hmt_verified_guide_request():null;
    return $scope&&$scope['topic']==='holiday_planner'&&$scope['lang']==='en';
}
NEW
."\n");
$s=one($s,'function hmt_dc_holiday_layout($content, $en = false) {',<<<'NEW'
function hmt_dc_holiday_layout($content, $en = false, $city_name = '') {
    if(!is_string($city_name)||trim($city_name)==='')return $content;
    $city_name=trim($city_name);
    $name=htmlspecialchars($city_name,ENT_QUOTES,'UTF-8');
    $upper=htmlspecialchars(mb_strtoupper($city_name,'UTF-8'),ENT_QUOTES,'UTF-8');
    $lower=mb_strtolower($city_name,'UTF-8');
    preg_match('/[aeıioöuü](?=[^aeıioöuü]*$)/u',$lower,$v);
    $back=in_array($v[0]??'a',['a','ı','o','u'],true);
    $hard=(bool)preg_match('/[fstkçşhp]$/u',$lower);
    $loc=$name.'’'.($hard?'t':'d').($back?'a':'e');
NEW
);
$s=one($s,<<<'OLD'
    $title = '<h2 class="hmtip__sectiontitle">Tatil Planlayıcı · Zonguldak</h2>';
    if ($en && $guide_at !== false
        && preg_match('~^\s*(<h2\b[^>]*>Holiday Planner · Zonguldak</h2>)~u', substr($content, $guide_at + strlen($guide_open)), $heading)) {
OLD
,<<<'NEW'
    $title = '<h2 class="hmtip__sectiontitle">'.($en?'Holiday Planner':'Tatil Planlayıcı').' · '.$name.'</h2>';
    if ($en && $guide_at !== false
        && preg_match('~^\s*(<h2\b[^>]*>Holiday Planner · '.preg_quote($name,'~').'</h2>)~u', substr($content, $guide_at + strlen($guide_open)), $heading)) {
NEW
);
$s=one($s,"'ONE DAY IN CENTRAL ZONGULDAK:'", "'ONE DAY IN CENTRAL '.\$upper.':'");
$s=one($s,"'One day in central Zonguldak'", "'One day in central '.\$name");
$s=one($s,"(\$en ? 'Holiday Planner · Zonguldak' : 'Tatil Planlayıcı · Zonguldak')","(\$en ? 'Holiday Planner · ' : 'Tatil Planlayıcı · ').\$name");
$s=one($s,"'From a day trip to a longer stay, start with the key decisions for your visit to Zonguldak.'","'From a day trip to a longer stay, start with the key decisions for your visit to '.\$name.'.'");
$s=one($s,"'Zonguldak’ta bir günlük geziden uzun bir tatil rotasına kadar, önce yolculuğunuzun temel kararlarını belirleyin.'","\$loc.' bir günlük geziden uzun bir tatil rotasına kadar, önce yolculuğunuzun temel kararlarını belirleyin.'");
$s=one($s,<<<'OLD'
    $en = hmt_dc_holiday_en_route();
    if (!hmt_dc_enabled() || is_admin() || (!is_page(6984) && !$en)
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
        || wp_unslash($_GET['hmt_konu']) !== 'holiday_planner') return $content;
    $changed = hmt_dc_holiday_layout($content, $en);
OLD
,<<<'NEW'
    if(!hmt_dc_enabled()||is_admin()||!function_exists('hmt_verified_guide_request'))return $content;
    $scope=hmt_verified_guide_request();
    if(!$scope||!empty($scope['physical'])||$scope['topic']!=='holiday_planner')return $content;
    $province=HMT_Registry::province($scope['city']);
    $en=$scope['lang']==='en';
    $city=$province[$scope['lang']]??'';
    $changed=hmt_dc_holiday_layout($content,$en,$city);
NEW
);
$s=one($s,"require_once HMT_DC_DIR . 'includes/listing-card-actions.php';","// Retired legacy 20-card rewrite; shared verified directory owns business cards.");
save($f,$s);
$f=$b.'/2.php';$s=file_get_contents($f);
$s=one($s,part($s,'    $id=1200;',"\n}\n\nfunction hmt_r16_chrome("),<<<'NEW'
    if(!function_exists('hmt_shell_role_id')||!in_array($lang,['tr','en'],true))return 0;
    $id=hmt_shell_role_id('about',$lang);
    return $id&&get_post_status($id)==='publish'?$id:0;
NEW
);
$s=one($s,part($s,'    $cities_tr=get_permalink(1738);','    $html=preg_replace_callback('),"    // The shared shell already resolves current-site links in the correct language.\n\n");
save($f,$s);
echo "R88_ADAY_OK\n";
$routes=file_get_contents($b.'/0.php');$design=file_get_contents($b.'/1.php');$profile=$s;
$t="<?php\n".part($routes,'function hmt_common_physical_topic_request(): ?array {','function hmt_common_topic_request(): ?array {').part($profile,'function hmt_r16_chrome_page(){','function hmt_r16_chrome(').<<<'TEST'
function hmt_verified_guide_request(){return $GLOBALS['scope'];}
function get_post($id){return (object)['post_parent'=>$GLOBALS['parent']];}
function hmt_r16_is_profile(){return true;}
function hmt_r19_lang(){return $GLOBALS['lang'];}
function hmt_shell_role_id($role,$lang){return $GLOBALS['ids'][$role][$lang]??0;}
function get_post_status($id){return 'publish';}
foreach([1000,9000] as $base){
 foreach(['tr','en'] as $lang)foreach(['restaurants','accommodation'] as $topic){
  $GLOBALS['scope']=['physical'=>true,'topic'=>$topic,'page_id'=>$base+5,'root_id'=>$base+1,'lang'=>$lang,'city'=>'bolu'];
  $GLOBALS['parent']=$base+1;
  if(hmt_common_physical_topic_request()!==$GLOBALS['scope'])exit(1);
  $GLOBALS['parent']=$base+2;
  if(hmt_common_physical_topic_request()!==null)exit(1);
 }
 $GLOBALS['ids']=['about'=>['tr'=>$base+10,'en'=>$base+11]];
 foreach($GLOBALS['ids']['about'] as $lang=>$id){$GLOBALS['lang']=$lang;if(hmt_r16_chrome_page()!==$id)exit(1);}
}
echo "R88_TEST_OK | FIZIKSEL=16/16 | PROFIL=4/4\n";
TEST;
save($b.'/test.php',$t);
PHP
for i in 0 1 2;do "$P" -l "$B/$i.php";done
"$P" -l "$B/test.php";"$P" "$B/test.php"
check
rollback() { for i in 0 1 2;do cp -p "$B/$i.original.php" "${files[$i]}";done; }
trap rollback EXIT
for i in 0 1 2;do mv -f "$B/$i.php" "${files[$i]}";"$P" -l "${files[$i]}";sha256sum "${files[$i]}";done
trap - EXIT
echo "R88_OK | YEDEK=$B"
)
