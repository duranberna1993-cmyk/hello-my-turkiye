(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
[ "$(pwd -P)" = "$HOME/preview.hellomyturkiye.com" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
D="$PWD/wp-content/plugins/hmt-central-map"
files=("$D/includes/central-bridge.php" "$D/frontend/map.js" "$D/frontend/cities.json")
hashes=(7051e5cfc4fc66622afab227ca3bd9bbe307df45e6f7296602bef5184bb3e3bc bab26f13de7d3c40e041d472989f5e08418a0b6fb287ffa4730dc92c0df873df 15a1baa37bd7e91527c36de1b7df49371ddb83c3f4daac5a66d47ffeafcd0107)
check_base(){
 for i in "${!files[@]}";do
  [ "$(readlink -f "${files[$i]}")" = "${files[$i]}" ]
  printf '%s  %s\n' "${hashes[$i]}" "${files[$i]}" | sha256sum -c -
 done
}
check_base
B=$(mktemp -d "$HOME/HMT-R75-PORTABLE-MAP.XXXXXXXX");export B D
for f in "${files[@]}";do n=$(basename "$f");cp -p "$f" "$B/$n.original";cp -p "$f" "$B/$n";done
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
$b=getenv('B');$dir=getenv('D');
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
function once($s,$old,$new){if(substr_count($s,$old)!==1)throw new RuntimeException('Kaynak eslesmedi');return str_replace($old,$new,$s);}
$php=<<<'CODE'
<?php
if(!defined('ABSPATH'))exit;

function hmt_cmap_central_available(){
    return class_exists('HMT_Registry')&&class_exists('HMT_Central_Core')
        &&is_callable(['HMT_Registry','verified_page_id'])
        &&is_callable(['HMT_Central_Core','page_id'])
        &&function_exists('pll_get_post')&&function_exists('pll_get_post_language');
}
function hmt_cmap_validate_hubs(){
    if(!hmt_cmap_central_available())return false;
    $tr=(int)HMT_Central_Core::page_id('cities','tr');
    $en=(int)HMT_Central_Core::page_id('cities','en');
    if(!$tr||!$en||$tr===$en)return false;
    foreach(['tr'=>$tr,'en'=>$en] as $lang=>$id){
        $p=get_post($id);
        if(!$p||$p->post_type!=='page'||$p->post_status!=='publish'||$p->post_password!==''||(int)$p->post_parent!==0||pll_get_post_language($id,'slug')!==$lang)return false;
    }
    return (int)pll_get_post($tr,'en')===$en&&(int)pll_get_post($en,'tr')===$tr;
}
function hmt_cmap_validate_root($id,$lang,$slug=''){
    if(!hmt_cmap_central_available()||!$id||!in_array($lang,['tr','en'],true))return false;
    $root=(int)HMT_Central_Core::page_id('cities',$lang);
    $p=get_post($id);
    return $root&&$p&&$p->post_type==='page'&&$p->post_status==='publish'&&$p->post_password===''
        &&(int)$p->post_parent===$root&&pll_get_post_language($id,'slug')===$lang
        &&($slug===''||$p->post_name===$slug);
}
function hmt_cmap_central_pair($slug){
    if(!hmt_cmap_validate_hubs()||!HMT_Registry::province($slug))return null;
    $tr=(int)HMT_Registry::verified_page_id($slug,'tr');
    if(!hmt_cmap_validate_root($tr,'tr',$slug))return null;
    $en=(int)pll_get_post($tr,'en');
    if(!hmt_cmap_validate_root($en,'en')||(int)pll_get_post($en,'tr')!==$tr)return null;
    $registered=(int)HMT_Registry::verified_page_id($slug,'en');
    if($registered&&$registered!==$en)return null;
    return ['tr'=>$tr,'en'=>$en];
}
function hmt_cmap_public_base_url(){
    if((string)get_option('hmt_frontend_render_enabled','0')!=='1')return '';
    $home=rtrim((string)get_option('home'),'/');$site=rtrim((string)get_option('siteurl'),'/');
    $p=wp_parse_url($home);$host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    if($home!==$site||!is_array($p)||($p['scheme']??'')!=='https'||empty($p['host'])
        ||strtolower($p['host'])!==$host||isset($p['user'])||isset($p['pass'])||isset($p['port'])
        ||isset($p['query'])||isset($p['fragment']))return '';
    return $home;
}
function hmt_cmap_central_url($id,$lang){
    if(!hmt_cmap_validate_root($id,$lang))return '';
    $base=hmt_cmap_public_base_url();if(!$base)return '';
    $host=wp_parse_url($base,PHP_URL_HOST);
    $url=get_permalink($id);$root=get_permalink((int)HMT_Central_Core::page_id('cities',$lang));
    if(!is_string($url)||!is_string($root)||!$url||!$root)return '';
    $p=wp_parse_url($url);$r=wp_parse_url($root);
    foreach([$p,$r] as $v)if(!is_array($v)||($v['scheme']??'')!=='https'||($v['host']??'')!==$host||isset($v['user'])||isset($v['pass'])||isset($v['port'])||isset($v['query'])||isset($v['fragment']))return '';
    $post=get_post($id);
    if(!$post||!preg_match('~^[a-z0-9-]+$~D',$post->post_name)||($p['path']??'')!==rtrim((string)($r['path']??''),'/').'/'.$post->post_name.'/')return '';
    return esc_url_raw($url);
}
function hmt_cmap_central_links($slug){
    $pair=hmt_cmap_central_pair($slug);
    if(!$pair)return null;
    $tr=hmt_cmap_central_url($pair['tr'],'tr');$en=hmt_cmap_central_url($pair['en'],'en');
    return $tr&&$en?['tr'=>$tr,'en'=>$en]:null;
}
CODE;
save($b.'/central-bridge.php',$php."\n");
$f=$b.'/map.js';$js=file_get_contents($f);
$old=<<<'OLD'
    const u = new URL(province.url?.[language]);
    const origin = location.origin;
    const legacy = location.pathname.startsWith("/hmt-test/");
    const path = legacy ? /^\/hmt-test\/(?:sehirler|en\/cities)\/[a-z0-9-]+\/$/ : /^\/(?:sehirler|en\/cities)\/[a-z0-9-]+\/$/;
OLD;
$new=<<<'NEW'
    const origin = location.origin;
    const u = new URL(province.url?.[language], origin);
    const path = language === "en" ? /^\/en\/cities\/[a-z0-9-]+\/$/ : /^\/sehirler\/[a-z0-9-]+\/$/;
NEW;
$js=once($js,$old,$new);
$js=once($js,'const response = await fetch("cities.json");','const response = await fetch("cities.json", {cache: "no-cache", credentials: "same-origin"});');
$old=<<<'OLD'
  if (api !== null) {
    for (const city of Object.values(data.provinces)) {
      city.url = {tr: "", en: ""};
      city.status = "soon";
    }
  }
OLD;
$new=<<<'NEW'
  // Bundled fallback holds only verified, origin-relative province links.
  for (const city of Object.values(data.provinces)) {
    const tr = city.url?.tr || "";
    const en = city.url?.en || "";
    if (!/^\/sehirler\/[a-z0-9-]+\/$/.test(tr) || !/^\/en\/cities\/[a-z0-9-]+\/$/.test(en)) {
      city.url = {tr: "", en: ""};
      city.status = "soon";
    }
  }
NEW;
$js=once($js,$old,$new);save($f,$js);
$raw=json_decode(file_get_contents($b.'/cities.json'),true,512,JSON_THROW_ON_ERROR);
$mapping=json_decode(file_get_contents($dir.'/includes/province-slugs.json'),true,512,JSON_THROW_ON_ERROR);
if(count($raw['provinces']??[])!==81||count($mapping)!==81||count(array_unique($mapping))!==81)exit(1);
$roots=$wpdb->get_results("SELECT ID,post_name FROM {$wpdb->posts} WHERE post_type='page' AND post_status='publish' AND post_password='' AND post_parent=0 AND post_name IN ('sehirler','cities') LIMIT 4",ARRAY_A);
$hub=[];foreach($roots as $r)$hub[$r['post_name']]=(int)$r['ID'];
if(count($roots)!==2||empty($hub['sehirler'])||empty($hub['cities']))exit(1);
$tr=$hub['sehirler'];$en=$hub['cities'];
$sql=$wpdb->prepare("SELECT p.ID,p.post_name,p.post_parent,x.description pair FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} y ON y.object_id=p.ID JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id=y.term_taxonomy_id AND x.taxonomy='post_translations' WHERE p.post_type='page' AND p.post_status='publish' AND p.post_password='' AND p.post_parent IN (%d,%d) LIMIT 250",$tr,$en);
$rows=$wpdb->get_results($sql,ARRAY_A);$byID=[];$bySlug=[];
foreach($rows as $r){$r['pair']=@unserialize($r['pair'],['allowed_classes'=>false]);$byID[(int)$r['ID']]=$r;if((int)$r['post_parent']===$tr)$bySlug[$r['post_name']]=$r;}
$fixture=[];
foreach($raw['provinces'] as $code=>&$city){
 $slug=$mapping[$code]??'';$a=$bySlug[$slug]??null;$tid=(int)($a['ID']??0);$eid=(int)($a['pair']['en']??0);$e=$byID[$eid]??null;
 if(!$tid||!$eid||!$e||($a['pair']['tr']??0)!=$tid||($e['pair']['tr']??0)!=$tid||($e['pair']['en']??0)!=$eid||(int)$e['post_parent']!==$en||!preg_match('~^[a-z0-9-]+$~D',$e['post_name']))exit(1);
 $city['url']=['tr'=>'/sehirler/'.$slug.'/','en'=>'/en/cities/'.$e['post_name'].'/'];
 $city['status']='live';
 // This legacy field is retained as metadata only; neither public resolver uses it.
 if(isset($city['wpId']))$city['wpId']=['tr'=>$tid,'en'=>$eid];
 $fixture[$slug]=['tr'=>$city['url']['tr'],'en'=>$city['url']['en']];
}
unset($city);
if(count($fixture)!==81)exit(1);
save($b.'/cities.json',json_encode($raw,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
save($b.'/fixture.json',json_encode($fixture,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo "R75_MAP_YEDEK_162_162_OK\n";
PHP
"$P" -l "$B/central-bridge.php"
"$P" <<'PHP'
<?php
define('ABSPATH',getcwd());
$fixture=json_decode(file_get_contents(getenv('B').'/fixture.json'),true,512,JSON_THROW_ON_ERROR);
$ids=[];$posts=[];$pairs=[];$urls=[];$lang=[];$i=80000;
$posts[70001]=(object)['post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>0,'post_name'=>'sehirler'];$posts[70002]=clone $posts[70001];$posts[70002]->post_name='cities';
$urls=[70001=>'/sehirler/',70002=>'/en/cities/'];$lang=[70001=>'tr',70002=>'en'];$pairs[70001]=$pairs[70002]=['tr'=>70001,'en'=>70002];
foreach($fixture as $c=>$p){
 $t=++$i;$e=++$i;$ids[$c]=['tr'=>$t,'en'=>$e];$pairs[$t]=$pairs[$e]=$ids[$c];
 foreach(['tr'=>$t,'en'=>$e] as $l=>$id){$urls[$id]=$p[$l];$lang[$id]=$l;
  $posts[$id]=(object)['post_type'=>'page','post_status'=>'publish','post_password'=>'','post_parent'=>$l==='tr'?70001:70002,'post_name'=>basename(rtrim($p[$l],'/'))];}
}
class HMT_Central_Core{static function page_id($r,$l){return $l==='tr'?70001:70002;}}
class HMT_Registry{static function province($s){return isset($GLOBALS['ids'][$s]);}static function verified_page_id($s,$l){return $GLOBALS['ids'][$s][$l]??0;}}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function pll_get_post($id,$l){return $GLOBALS['pairs'][$id][$l]??0;}
function pll_get_post_language($id,$s){return $GLOBALS['lang'][$id]??'';}
function get_permalink($id){return 'https://independent.example'.($GLOBALS['urls'][$id]??'');}
function get_option($k,$d=null){return $k==='hmt_frontend_render_enabled'?'1':'https://independent.example';}
function wp_parse_url($v,$c=-1){return parse_url($v,$c);}
function esc_url_raw($v){return $v;}
$_SERVER['HTTP_HOST']='independent.example';
require getenv('B').'/central-bridge.php';
foreach($fixture as $c=>$p){$out=hmt_cmap_central_links($c);foreach(['tr','en'] as $l)if(($out[$l]??'')!=='https://independent.example'.$p[$l])exit(1);}
$_SERVER['HTTP_HOST']='wrong.example';
if(hmt_cmap_central_links('bolu')!==null)exit(1);
echo "R75_FARKLI_HOST_ID_162_162_OK | YANLIS_HOST_RED_OK\n";
PHP
for f in "${files[@]}";do n=$(basename "$f");[ "$(stat -c '%a:%u:%g:%d' "$f")" = "$(stat -c '%a:%u:%g:%d' "$B/$n")" ];done
check_base
rollback() { for f in "${files[@]}";do n=$(basename "$f");cp -p "$B/$n.original" "$B/$n.restore" && mv -f "$B/$n.restore" "$f"; done; }
trap rollback EXIT
trap 'exit 1' HUP INT TERM
for f in "${files[@]}";do n=$(basename "$f");mv -f "$B/$n" "$f";done
"$P" -l "$D/includes/central-bridge.php"
sha256sum "${files[@]}"
trap - EXIT HUP INT TERM
echo "R75_MAP_OK | YEDEK=$B"
)
