#!/usr/bin/env bash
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
$h='https://preview.hellomyturkiye.com';if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
if($o('hmt_asistan_sohbet_010')!==null||$o('hmt_assistant_bridge_010_key_hash')!==null)exit(1);
echo "PREVIEW OK\n";
PHP
S="$HOME/public_html/hmt-test/wp-content/plugins"
T="$PWD/wp-content/plugins"
B=$(mktemp -d "$HOME/HMT-R85-ASSISTANT.XXXXXXXX")
export B
[ ! -e "$T/hmt-asistan-sohbet" ] && [ ! -L "$T/hmt-asistan-sohbet" ] && [ ! -e "$T/hmt-asistan-veri-koprusu" ] && [ ! -L "$T/hmt-asistan-veri-koprusu" ]
mkdir "$B/hmt-asistan-sohbet" "$B/hmt-asistan-veri-koprusu"
files=('hmt-asistan-sohbet/hmt-asistan-sohbet.php' 'hmt-asistan-sohbet/local-services.php' 'hmt-asistan-sohbet/chat.css' 'hmt-asistan-sohbet/chat.js' 'hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php' 'hmt-asistan-veri-koprusu/affiliates.php' 'hmt-asistan-veri-koprusu/ranking.php')
hashes=('333c728602a2d92e3582a94d08cad6ca61d38877728c20aa13dc2d80fef4eb36' '0d147982a0df0bb56447c4f2b7dc37cf73c6f4d0eedfa69871b3ad6a2db482d2' '2d47e6632ea44e3938324d69fd6b6072e3192bf58bc6319a520ddc52285be2b4' 'a2a15ffc3b4bebeab924e2780eb2afc5baf348bb112af78dddee0260d4ac4315' '3813e13922544503f5824f132361d27b0120dbdec0ad057b4e52cb32456f2cf1' '06f1785ac552cf1651410c503219273978f4ae7bc4e2286478a3b8b4780ce470' '055392cfafa9b8349d5f99d25a59bdd8a52942d039c5dd027ae1c6f3ed29e01f')
for i in 0 1 2 3 4 5 6;do f="$S/${files[$i]}";[ "$(readlink -f "$f")" = "$f" ];printf '%s  %s\n' "${hashes[$i]}" "$f" | sha256sum -c -;cp -p "$f" "$B/${files[$i]}";done
"$P" <<'PHP'
<?php
$b=getenv('B');
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK_ESLESMEDI '.substr($a,0,60));return str_replace($a,$b,$s);}
function rr($s,$a,$z,$n){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$z,$i);if($i===false||$j===false)throw new RuntimeException('BOLUM_ESLESMEDI '.$a);return substr_replace($s,$n."\n",$i,$j-$i);}
function save($f,$s){if(file_put_contents($f,$s)!==strlen($s))exit(1);}
$f=$b.'/hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php';$s=file_get_contents($f);
$s=rr($s,'    public static function staging(): bool {','    public static function error(',<<<'NEW'
    /** The verified current WordPress site is the security boundary, never a fixed host. */
    public static function site_base(): ?string {
        if(!class_exists('HMT_Central_Core'))return null;
        $home=rtrim((string)get_option('home'),'/');$site=rtrim((string)get_option('siteurl'),'/');
        $h=wp_parse_url($home);$s=wp_parse_url($site);$host=strtolower((string)($h['host']??''));
        if($host===''||$host!==strtolower((string)($s['host']??''))||($h['scheme']??'')!=='https'||($s['scheme']??'')!=='https'
           ||(int)($h['port']??443)!==(int)($s['port']??443)||isset($h['user'])||isset($h['pass'])||isset($s['user'])||isset($s['pass'])||isset($h['query'])||isset($h['fragment'])||isset($s['query'])||isset($s['fragment']))return null;
        $authority=$host.(isset($h['port'])?':'.$h['port']:'');
        $request=strtolower((string)($_SERVER['HTTP_HOST']??''));
        if($request!==$authority&&!(($request==='')&&function_exists('wp_doing_cron')&&wp_doing_cron()))return null;
        return $home;
    }
    public static function site_origin(): ?string {
        $b=self::site_base();if(!$b)return null;$p=wp_parse_url($b);
        return 'https://'.$p['host'].(isset($p['port'])?':'.$p['port']:'');
    }
    public static function site_path(): string { return rtrim((string)wp_parse_url((string)self::site_base(),PHP_URL_PATH),'/'); }
    public static function staging(): bool { return self::site_base()!==null; }
NEW
);
$s=one($s,'Yalnız /hmt-test · Zonguldak ve Bartın · GET · Tatil Planlayıcı hariç.','81 il · Doğrulanmış GET veri köprüsü · Tatil Planlayıcı hariç.');
$s=one($s,"if (!self::staging() || !in_array(\$city,array('zonguldak','bartin'),true)","if (!self::staging() || !class_exists('HMT_Registry') || !HMT_Registry::province(\$city)");
$s=rr($s,'    private static function safe_url(','    private static function pilot_categories(',<<<'NEW'
    public static function safe_url($url) {
        if(!is_string($url)||!($base=self::site_base()))return null;
        $p=wp_parse_url($url);$b=wp_parse_url($base);$path=$p['path']??'';$prefix=self::site_path();
        if(($p['scheme']??'')!=='https'||strtolower($p['host']??'')!==strtolower($b['host']??'')
            ||(int)($p['port']??443)!==(int)($b['port']??443)||isset($p['user'])||isset($p['pass'])
            ||($prefix!==''&&$path!==$prefix&&strpos($path,$prefix.'/')!==0))return null;
        return $url;
    }
NEW
);
if(substr_count($s,'self::pilot_categories()')!==2)throw new RuntimeException('KATEGORI_KULLANIMI');
$s=one($s,'        self::diagnostics();','        echo \'<p>Ortak veri köprüsü hazır. Gerçek rehber kayıtları istek bazında doğrulanır.</p>\';');
$s=one($s,'        self::provider_diagnostics();','        // Retired bulk pilot diagnostics; no dozens of automatic directory queries.');
$s=rr($s,'    private static function pilot_categories(): array {','    public static function local_reply_data(',<<<'NEW'
    private static function pilot_categories(): array {
        return ['restaurants'=>'restoranlar','accommodation'=>'konaklama','shopping'=>'alisveris',
        'health'=>'ozel-hastaneler','private_clinics'=>'ozel-klinikler','pharmacies'=>'eczaneler','dentistry'=>'dis-sagligi',
        'psychology'=>'psikoloji','medical'=>'medikal','opticians'=>'optikler','hearing_aids'=>'isitme-cihazlari',
        'transport'=>'ulasim','events'=>'etkinlik-ve-deneyimler','education'=>'egitim','economy'=>'ekonomi-ve-osb',
        'sports'=>'spor','history'=>'tarih-ve-kultur','beaches'=>'deniz-ve-plajlar','nature_water_routes'=>'doga-ve-su-rotalari','places'=>'gezilecek-yerler'];
    }
    /** Verified public rows from the central directory, bounded to one page per query. */
    private static function pilot_directory($city,$topic,$lang,$ranked=false,$district=''): array {
        $empty=static function($status){return ['status'=>$status,'listings'=>[]];};
        $cats=self::pilot_categories();
        if(!self::staging()||!isset($cats[$topic])||!in_array($lang,['tr','en'],true)||!HMT_Registry::verified_page_id($city,$lang)
           ||!is_callable(['HMT_Directorist_Topic_Bridge_100','shared_business_page']))return $empty('no_verified_mapping');
        $page=HMT_Directorist_Topic_Bridge_100::shared_business_page($city,$topic,$district,'',1,48,'tr');
        $eligible=[];
        foreach((array)($page['rows']??[]) as $row){
            $id=(int)($row['listing_id']??$row['directorist_id']??0);
            if($id<1||($row['province']??'')!==$city||get_post_status($id)!=='publish')continue;
            $name=self::txt($row['title']??'',200);if($name!=='')$eligible[]=['id'=>$id,'name'=>$name];
        }
        if(!$ranked)return ['status'=>'shared_checked','listings'=>array_slice($eligible,0,20)];
        $priority=HMT_Assistant_Ranking::priority(HMT_Assistant_Ranking::banner_rows($city,$cats[$topic]),current_time('Ymd'));
        return ['status'=>'server_ranked','listings'=>HMT_Assistant_Ranking::top_five($eligible,$priority)];
    }
    private static function central_places(string $city,string $lang): array {
        if(!function_exists('hmt_places_shared_data'))return [];
        $d=hmt_places_shared_data($city);
        if(!is_array($d)||($d['province']??'')!==$city||($d['schema']??'')!=='hmt-places-city-v1')return [];
        $out=[];
        foreach(array_slice((array)($d['records']??[]),0,100) as $r){
            if(!is_array($r)||in_array($r['status']??'',['closed','rejected','draft'],true))continue;
            $source=$r['source']??null;if(!is_string($source)||!filter_var($source,FILTER_VALIDATE_URL)||wp_parse_url($source,PHP_URL_SCHEME)!=='https')continue;
            $title=$r['name_'.$lang]??$r['name']??$r['title']??'';
            if(is_array($title))$title=$title[$lang]??'';
            $desc=$r['description_'.$lang]??'';if(!is_string($title)||!is_string($desc))continue;
            $title=self::txt($title,200);$desc=self::txt($desc,1200);
            if($title!==''&&$desc!=='')$out[]=['title'=>$title,'description'=>$desc,'district'=>self::txt($r['district']??'',80),'kind'=>'place','origin'=>'approved_city_places'];
            if(count($out)>=20)break;
        }
        return $out;
    }
NEW
);
$s=one($s,"        \$root=taxonomy_exists(\$tax)?get_term_by('slug',\$city,\$tax):false;","        \$roots=taxonomy_exists(\$tax)?get_terms(['taxonomy'=>\$tax,'slug'=>\$city,'lang'=>'tr','hide_empty'=>false,'number'=>2]):[];\n        \$root=is_array(\$roots)&&count(\$roots)===1?\$roots[0]:false;");
$s=one($s,<<<'OLD'
        return ['district'=>$district,'listings'=>$listing['listings'],'directory_status'=>$listing['status'],
            'records'=>$pool['status']==='pool_approved'?$pool['records']:[]];
OLD
,<<<'NEW'
        $records=$topic==='places'?self::central_places($city,$lang):[];
        if(!$records&&$pool['status']==='pool_approved')$records=$pool['records'];
        if(!$records){$approved=self::provider($city,$topic,$lang);if($approved['status']==='candidate')$records=$approved['records'];}
        return ['district'=>$district,'listings'=>$listing['listings'],'directory_status'=>$listing['status'],'records'=>$records];
NEW
);
$s=one($s,"if ((!\$ranked && !in_array(\$city,array('zonguldak','bartin'),true)) || !is_string(\$city)","if (!is_string(\$city)");
$s=one($s,"|| \$topic==='holiday_planner' || !in_array(\$lang,array('tr','en'),true))","|| in_array(\$topic,['holiday_planner','hospitals'],true) || !in_array(\$lang,array('tr','en'),true))");
$s=one($s,"Pilot: verified registry or approved Core pool only, not full rendered guide. City root only; no listing detail links or contact data.","Verified Registry, approved Core data and public directory. No private contact data.");
save($f,$s);
$f=$b.'/hmt-asistan-sohbet/local-services.php';$s=file_get_contents($f);
$s=rr($s,' static function scoped(){',' static function clean(',<<<'NEW'
 static function scoped(){return is_callable(['HMT_Assistant_Bridge_015','site_base'])&&HMT_Assistant_Bridge_015::site_base()!==null;}
NEW
);
$s=one($s,<<<'OLD'
  $base = HMT_Central_Core::staging_base_url();
  if(!$base||!is_string($root)||!preg_match('~\A'.preg_quote($base,'~').'/(?:en/cities|sehirler)/[a-z0-9-]+/\z~D',$root))return null;
OLD
,<<<'NEW'
  if(!HMT_Assistant_Bridge_015::safe_url($root))return null;
NEW
);
$s=one($s,"\$url=\$city==='zonguldak'?add_query_arg('hmt_konu',\$topic,\$root):\$root;","\$url=HMT_Assistant_Chat_010::guide_url(\$city,\$lang,\$topic)?:\$root;");
save($f,$s);
$f=$b.'/hmt-asistan-sohbet/hmt-asistan-sohbet.php';$s=file_get_contents($f);
$s=one($s,"'free_confirmed'=>0,'token'=>'','minute'=>5","'free_confirmed'=>0,'ai_enabled'=>0,'token'=>'','minute'=>5");
$s=one($s,"Bu eklenti yalnız /hmt-test içindir.","Doğrulanmış site ve veri köprüsü gereklidir.");
$s=one($s,"HMT_Central_Core::staging_origin()","HMT_Assistant_Bridge_015::site_origin()");
$s=str_replace("HMT_Central_Core::staging_base_url()","HMT_Assistant_Bridge_015::site_base()",$s);
$s=str_replace("is_callable(['HMT_Central_Core', 'staging_base_url'])","is_callable(['HMT_Assistant_Bridge_015', 'site_base'])",$s);
$s=rr($s,' static function guide_root(',' static function service_intent(',<<<'NEW'
 static function guide_root($city,$lang){
  if(!is_string($city)||!preg_match('/\A[a-z]{2,25}\z/D',$city)||!in_array($lang,['tr','en'],true)||!is_callable(['HMT_Registry','verified_page_id']))return null;
  $id=HMT_Registry::verified_page_id($city,$lang);
  return $id&&HMT_Registry::translation_id($city,$lang)?HMT_Assistant_Bridge_015::safe_url(get_permalink($id)):null;
 }
 static function guide_url($city,$lang,$topic){
  $root=self::guide_root($city,$lang);if(!$root)return null;
  if($topic==='hospitals')return $root;
  $url=is_callable(['HMT_Directorist_Topic_Bridge_100','verified_business_guide_url'])?HMT_Directorist_Topic_Bridge_100::verified_business_guide_url($city,$topic,$lang):'';
  return HMT_Assistant_Bridge_015::safe_url($url)?:$root;
 }
NEW
);
$s=one($s,"\$city==='zonguldak'?\$root.'?hmt_konu='.\$topic:\$root","self::guide_url(\$city,\$lang,\$topic)");
$s=one($s,"if(!\$items&&!\$listings)return null;\n  return ['answer'","if(\$topic==='places')foreach((array)(\$data['records']??[]) as \$r){if((\$r['kind']??'')==='place'&&!empty(\$r['district'])&&!empty(\$r['title']))\$planEntries[]=['title'=>\$r['title'],'district'=>\$r['district'],'kind'=>'place'];}\n  if(!\$items&&!\$listings)return null;\n  return ['answer'");
$s=one($s,<<<'OLD'
  if(!self::scoped()||!defined('HMT_ASISTAN_COMPOSE_TOKEN')||!defined('HMT_ASISTAN_AI_ENABLED')||HMT_ASISTAN_AI_ENABLED!==true)return $fallback;
OLD
,<<<'NEW'
  if(!self::ai_ready())return $fallback;
NEW
);
$s=one($s,"wp_safe_remote_post('https://hmt-asistan-staging.duranberna1993.workers.dev/compose',[","wp_safe_remote_post(HMT_ASISTAN_COMPOSE_URL,[");
$marker=' static function with_ai_intro(array $fallback';
$helper=<<<'NEW'
 static function ai_ready(){
  $s=self::settings();
  if(!self::scoped()||empty($s['ai_enabled'])||empty($s['free_confirmed'])
   ||!defined('HMT_ASISTAN_AI_ENABLED')||HMT_ASISTAN_AI_ENABLED!==true||!defined('HMT_ASISTAN_COMPOSE_TOKEN')||!defined('HMT_ASISTAN_COMPOSE_URL')||!is_string(HMT_ASISTAN_COMPOSE_URL))return false;
  $u=wp_parse_url(HMT_ASISTAN_COMPOSE_URL);
  return ($u['scheme']??'')==='https'&&!empty($u['host'])&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['query'])&&!isset($u['fragment'])
    &&rtrim($u['path']??'','/')==='/compose'&&is_string(HMT_ASISTAN_COMPOSE_TOKEN)&&preg_match('/\A[a-f0-9]{64}\z/D',HMT_ASISTAN_COMPOSE_TOKEN);
 }
NEW;
$s=one($s,$marker,$helper.$marker);
$s=one($s,"\$s['enabled']=isset(\$_POST['enabled'])&&\$s['free_confirmed']&&preg_match('/^[a-f0-9]{64}$/D',\$s['token'])===1?1:0;","\$s['enabled']=isset(\$_POST['enabled'])?1:0;\$s['ai_enabled']=isset(\$_POST['ai_enabled'])&&\$s['free_confirmed']?1:0;");
$s=one($s,'Yalnız /hmt-test. Doğrulanmış sağlayıcı kotası bağlanana kadar yapay zekâ motorları kapalıdır.','Doğrulanmış site · 81 il. Harici yapay zekâ motoru yalnız ayrı onay ve kota yapılandırmasıyla çalışır.');
$s=rr($s,'<tr><th>Worker test anahtarı</th>','<tr><th>Dakikalık IP sınırı</th>',<<<'NEW'
<tr><th>Harici AI</th><td><label><input type="checkbox" name="ai_enabled" <?php checked($s['ai_enabled']); ?>> Yapay zekâ yazım servisini etkinleştir (sunucu yapılandırması ve ücretsiz kota onayı gerekir)</label><p><?php echo self::ai_ready()?'Hazır':'Kapalı · Yerel rehber modu'; ?></p></td></tr>
NEW
);
$s=rr($s,' static function frontend(){',' // Single-file pilot update:',<<<'NEW'
 static function frontend(){
  if(is_admin()||!self::ready(self::settings())||!HMT_Assistant_Bridge_015::site_base())return;
  $roots=[];foreach(array_keys(HMT_Registry::catalog()['provinces']??[]) as $c)foreach(['tr','en'] as $l){$url=self::guide_root($c,$l);if($url)$roots[$c][$l]=$url;}
  wp_enqueue_style('hmt-asistan-sohbet',plugins_url('chat.css',__FILE__),[],'0.1.4');
  wp_register_script('hmt-asistan-sohbet',false,[],'0.2.4-portable',true);wp_enqueue_script('hmt-asistan-sohbet');
  wp_localize_script('hmt-asistan-sohbet','HMTChatConfig',['endpoint'=>rest_url('hmt-chat/v1/message'),'basePath'=>HMT_Assistant_Bridge_015::site_path(),'roots'=>$roots,'aiEnabled'=>self::ai_ready()]);
  wp_add_inline_script('hmt-asistan-sohbet',self::client_script(),'after');add_action('wp_footer',[__CLASS__,'markup']);
 }
NEW
);
$s=one($s,"if(\$r->get_header('origin')!==HMT_Assistant_Bridge_015::site_origin())","if(!HMT_Assistant_Bridge_015::site_origin()||\$r->get_header('origin')!==HMT_Assistant_Bridge_015::site_origin())");
$s=one($s,"??((\$local['city']??null)==='zonguldak'?self::zonguldak_plan(\$guide,\$planDays,\$lang):null)","");
$s=one($s,"if(\$root&&\$local['city']==='zonguldak')\$local['url']=\$root.'?hmt_konu=holiday_planner';","if(\$root)\$local['url']=self::guide_url(\$local['city'],\$lang,'holiday_planner');");
$s=rr($s,'function validUrl(url){','function inline(el,text)',<<<'NEW'
function rootCity(u){for(const [slug,pair] of Object.entries(window.HMTChatConfig.roots||{}))for(const value of Object.values(pair||{})){try{const p=new URL(value);if(p.origin===u.origin&&p.pathname===u.pathname)return slug;}catch{}}return '';}
function validUrl(url){if(typeof url!=='string')return false;try{const u=new URL(url),base=window.HMTChatConfig.basePath;
if(u.origin!==location.origin||u.username||u.password||u.hash||typeof base!=='string')return false;
if(!u.search&&u.pathname.startsWith(base+'/')&&businessPath(u.pathname.slice(base.length)))return true;
const slug=rootCity(u);if(!slug||!validCities.has(slug))return false;
if(!u.search)return true;const t=u.searchParams.get('hmt_konu');return u.searchParams.size===1&&(topics.has(t)||t==='holiday_planner'||t==='health'||t==='nature_water_routes');
}catch{return false;}}
NEW
);
$s=one($s,"const slug=u.pathname.split('/').filter(Boolean).pop(),name=","const slug=rootCity(u)||u.pathname.split('/').filter(Boolean).pop(),name=");
$s=one($s,"&&\$city==='zonguldak'&&\$planDays","&&\$planDays");
$s=preg_replace('~self::zonguldak_plan\(\$[a-zA-Z_][a-zA-Z0-9_]*,\$planDays,\$lang\)~','self::evidence_plan((array)($row[\'plan_entries\']??[]),$planDays,$lang)',$s,-1,$changed);
if($changed!==1)throw new RuntimeException('COKLU_ROTA_KAYNAGI');

$s=one($s,"note:'Yapay zekâ yanılabilir. Mesajlar AI sağlayıcılarına iletilir; kişisel bilgi yazmayın. Geçmiş bu sekmede tutulur.'","note:window.HMTChatConfig.aiEnabled?'Yapay zekâ yanılabilir. Mesajlar AI sağlayıcılarına iletilebilir; kişisel bilgi yazmayın.':'Doğrulanmış yerel rehber bilgileri kullanılır. Geçmiş bu sekmede tutulur; kişisel bilgi yazmayın.'");
$s=one($s,"note:'AI can make mistakes. Messages are sent to AI providers; do not share personal information. History stays in this tab.'","note:window.HMTChatConfig.aiEnabled?'AI can make mistakes. Messages may be sent to AI providers; do not share personal information.':'Verified local guide information is used. History stays in this tab; do not share personal information.'");
save($f,$s);
foreach([$b.'/hmt-asistan-sohbet/hmt-asistan-sohbet.php',$b.'/hmt-asistan-sohbet/local-services.php',$b.'/hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php'] as $f){
 $v=file_get_contents($f);if(preg_match('~HMT_Central_Core::staging_base_|HMT_Central_Core::staging_origin|hmt-asistan-staging\.duranberna1993\.workers\.dev~',$v))throw new RuntimeException('ESKI_ADRES_KALDI');
}
echo "R85_ADAY_OK | 7_DOSYA | HARICI_AI_VARSAYILAN_KAPALI\n";
PHP
for f in "$B"/hmt-asistan-sohbet/*.php "$B"/hmt-asistan-veri-koprusu/*.php;do "$P" -l "$f";done
"$P" <<'PHP'
<?php
define('ABSPATH',getcwd().'/');
function add_action(...$a){}function add_filter(...$a){}function register_activation_hook(...$a){}function register_deactivation_hook(...$a){}
function get_option($k,$default=null){return $GLOBALS['options'][$k]??$default;}
function wp_parse_url($u,$part=-1){return parse_url($u,$part);}
function wp_doing_cron(){return false;}
function get_permalink($id){return $GLOBALS['host'].'/'.($GLOBALS['pages'][$id]??'');}
class HMT_Central_Core{}
class HMT_Registry{
 public static function catalog(){return $GLOBALS['catalog'];}
 public static function verified_page_id($city,$lang){return $GLOBALS['page_ids'][$city][$lang]??0;}
 public static function translation_id($city,$lang){return self::verified_page_id($city,$lang);}
}
class HMT_Directorist_Topic_Bridge_100{public static function verified_business_guide_url($city,$topic,$lang){return get_permalink(HMT_Registry::verified_page_id($city,$lang)).'?hmt_konu='.$topic;}}
$GLOBALS['catalog']=json_decode(file_get_contents('wp-content/plugins/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR);
$n=0;foreach(array_keys($GLOBALS['catalog']['provinces']) as $city)foreach(['tr','en'] as $lang){$GLOBALS['page_ids'][$city][$lang]=++$n;$GLOBALS['pages'][$n]=($lang==='tr'?'sehirler/':'en/cities/').$city.'/';}
$b=getenv('B');require $b.'/hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php';require $b.'/hmt-asistan-sohbet/hmt-asistan-sohbet.php';
$checks=0;
foreach(['https://one.example','https://two.example'] as $host){
 $GLOBALS['host']=$host;$GLOBALS['options']=['home'=>$host,'siteurl'=>$host];$_SERVER['HTTP_HOST']=parse_url($host,PHP_URL_HOST);
 if(!HMT_Assistant_Chat_010::scoped()||HMT_Assistant_Chat_010::ai_ready())exit(1);
 foreach($GLOBALS['page_ids'] as $city=>$pair)foreach($pair as $lang=>$id){
  $root=HMT_Assistant_Chat_010::guide_root($city,$lang);
  if($root!==get_permalink($id)||HMT_Assistant_Chat_010::guide_url($city,$lang,'restaurants')!==$root.'?hmt_konu=restaurants')exit(1);
  $checks++;
 }
 if(HMT_Assistant_Bridge_015::safe_url('https://foreign.example/')!==null)exit(1);
}
$_SERVER['HTTP_HOST']='wrong.example';if(HMT_Assistant_Chat_010::scoped())exit(1);
if($checks!==324)exit(1);
echo "R85_TEST_OK | IL_DIL_HOST=$checks | YANLIS_HOST_RED_OK | AI_KAPALI\n";
PHP
[ ! -e "$T/hmt-asistan-sohbet" ] && [ ! -e "$T/hmt-asistan-veri-koprusu" ]
chmod 755 "$B/hmt-asistan-sohbet" "$B/hmt-asistan-veri-koprusu"
mv "$B/hmt-asistan-veri-koprusu" "$T/hmt-asistan-veri-koprusu"
mv "$B/hmt-asistan-sohbet" "$T/hmt-asistan-sohbet"
echo "R85_FILES_OK | EKLENTI=2 | YETKI_AYARINA_YAZILMADI | YEDEK=$B"
)
