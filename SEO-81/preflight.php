<?php
// CLI fixtures only. Pass a read-only copy of the deployed Registry directory.
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { exit(1); }
define('ABSPATH', __DIR__);
$registry = $argv[1] ?? '';
require $registry . '/includes/class-hmt-registry.php';
require __DIR__ . '/../plugins/hmt-central-registry/includes/class-hmt-topic-seo.php';
require __DIR__ . '/../plugins/hmt-design-center/includes/central-content-management.php';
require __DIR__ . '/../plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php';
use HMT_Registry_Topic_SEO as SEO;

function ensure($test, $name) { if (!$test) { throw new Exception($name); } }
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return 'https://fixture.test/plugins/'; }
function home_url() { return 'https://fixture.test'; }
function untrailingslashit($s) { return rtrim($s,'/'); }
function trailingslashit($s) { return rtrim($s,'/') . '/'; }
function sanitize_key($s) { return strtolower($s); }
function sanitize_title($s) { return strtolower(strtr($s,['İ'=>'i','ı'=>'i','ğ'=>'g','ş'=>'s','ç'=>'c','ü'=>'u','ö'=>'o','Ç'=>'c','Ğ'=>'g','Ş'=>'s','Ü'=>'u','Ö'=>'o'])); }
function wp_parse_url(...$args) { return parse_url(...$args); }
function get_option($key,$fallback=false) { return $GLOBALS['options'][$key] ?? $fallback; }
function update_option($key,$value) { $GLOBALS['options'][$key]=$value; return true; }
function wp_unslash($s) { return $s; }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function current_user_can($cap) { return $cap==='manage_options' && $GLOBALS['can']; }
function wp_nonce_field($key,$field) { $GLOBALS['nonce']=$key; }
function check_admin_referer($key,$field) { ensure($key===$GLOBALS['nonce'],'nonce'); }
function submit_button($s) { echo $s; }
function esc_attr($s) { return htmlspecialchars($s,ENT_QUOTES); }
function esc_xml($s) { return esc_attr($s); }
function esc_html($s) { return esc_attr($s); }
function esc_url($s) { return esc_attr($s); }
function esc_url_raw($s) { return $s; }
function wp_json_encode(...$args) { return json_encode(...$args); }
function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function get_post_meta(...$args) { return []; }
function get_post_field($field,$id) { return get_post($id)->post_content; }
function get_query_var($field,$default) { return $default; }
function shortcode_parse_atts($s) { preg_match_all('/(\w+)="([^"]+)"/',$s,$m); return array_combine($m[1],$m[2]); }
function pll_get_post_language($id) { return get_post($id)->lang; }
function pll_get_post($id,$lang) { return $GLOBALS['catalog']['provinces'][get_post($id)->post_name]['pages'][$lang] ?? 0; }
function get_permalink($id) { return home_url().'/'.pll_get_post_language($id).'/'.get_post($id)->post_name.'/'; }
function add_query_arg($k,$v,$url) { return "$url?$k=$v"; }
function is_singular() { return true; }
function is_preview() { return false; }
function is_feed() { return false; }
function is_paged() { return false; }
function get_queried_object_id() { return $GLOBALS['id']; }
function wp_strip_all_tags($s) { return strip_tags($s); }
function wp_trim_words($s) { return $s; }
function hmt_dc_saved_topic_images($city) { return ['dentistry'=>2]; }
function absint($n) { return abs((int)$n); }
function wp_attachment_is_image($id) { return $id===2; }
function wp_get_attachment_image_url($id) { return home_url().'/cover.jpg'; }
function add_filter($tag,$fn,$priority=10) { $GLOBALS['hooks'][$tag][$priority][]=$fn; }
function add_action(...$args) { add_filter(...$args); }
function do_action($tag,...$args) {
    $last = -PHP_INT_MAX;
    while ($next = array_filter(array_keys($GLOBALS['hooks'][$tag] ?? []),fn($p)=>$p>$last)) {
        $last=min($next);
        foreach ($GLOBALS['hooks'][$tag][$last] as $fn) { $fn(...$args); }
    }
}
function apply_filters($tag,$v,$city,$topic,$lang) { return $GLOBALS['records'][$city][$topic][$lang] ?? null; }
class HMT_Central_Core {
    static function staging_base_url() { return home_url(); }
    static function staging_base_path() { return '/'; }
}
class HMT_Integrated_Pilot_020 {
    static function matches_requested_scope($a,$city,$topic,$lang) {
        return is_array($a) && !array_diff_assoc(compact('city','topic','lang'),$a);
    }
    static function is_publicly_verified($a) { return $a['editorial_status']==='approved'; }
}
class WP_HTML_Tag_Processor {
    function __construct(private string $tag) {}
    function next_tag() { return true; }
    function get_tag() { return strtoupper(strtok($this->tag,'< >')); }
    function get_attribute($name) {
        preg_match('/\s'.preg_quote($name,'/').'="([^"]*)"/i',$this->tag,$m);
        return $m[1] ?? null;
    }
}
$options=['blog_public'=>'0'];
$can=true;
$catalog=HMT_Registry::catalog();
ensure(count($catalog['provinces'])===81,'catalog');
$cases=0;
foreach ($catalog['provinces'] as $city=>$profile) {
    foreach (['tr','en'] as $lang) {
        $labels=SEO::topics($city,$lang);
        $coastal=in_array($city,$catalog['topic_routing_rules']['coastal_provinces'],true);
        ensure(count($labels)===23 && isset($labels[$coastal?'beaches':'nature_water_routes']),$city);
        foreach ($labels as $key=>$label) {
            $options[SEO::OPTION][$city][$key]['title'][$lang]="$city/$key/$lang";
        }
        foreach (['bartin','zonguldak','duzce'] as $fixture) {
            if ($city!==$fixture) { continue; }
            $id=$profile['pages'][$lang];
            $posts[$id]=(object)['ID'=>$id,'post_name'=>$city,'post_status'=>'publish','post_type'=>'page',
                'lang'=>$lang,'post_parent'=>$lang==='tr'?1738:1519,
                'post_content'=>"[hmt_integrated_province province=\"$city\" lang=\"$lang\"]"];
        }
    }
}
foreach (hmt_dc_cm_cities() as $city=>$label) {
    foreach (['tr','en'] as $lang) {
        foreach (SEO::topics($city,$lang) as $key=>$name) {
            ensure(SEO::values($city,$key,$lang)['title']==="$city/$key/$lang",'isolation');
            $cases++;
        }
    }
}
ensure($cases===3726 && hmt_dc_cm_seo_key('duzce','beaches')==='beaches','Düzce');
$options[SEO::OPTION]=['zonguldak'=>['dentistry'=>['title'=>'Legacy']]];
$_GET=['tab'=>'seo'];
ob_start();
hmt_dc_cm_render_seo('bartin','dentistry');
$form=ob_get_clean();
ensure(substr_count($form,'name="seo[')===8,'form');
$empty=['title'=>['tr'=>'','en'=>''],'description'=>['tr'=>'','en'=>'']];
$_POST=['city'=>'bartin','seo_key'=>'dentistry','seo'=>['bartin'=>$empty,'_shared'=>$empty]];
$_POST['seo']['bartin']['title']['en']='B & B';
$_POST['seo']['bartin']['description']['en']='Local EN';
$_POST['seo']['_shared']['dentistry_unused']='ignored';
$_POST['seo']['_shared']['description']['tr']='{city} {topic}';
$can=false;
ensure(hmt_dc_cm_seo_save('bartin','dentistry')['type']==='error','capability');
$can=true;
ensure(hmt_dc_cm_seo_save('zonguldak','dentistry')['type']==='error','wrong scope');
ensure(hmt_dc_cm_seo_save('bartin','dentistry')['type']==='success','save');
ensure(SEO::values('zonguldak','dentistry','tr')['title']==='Legacy','legacy');
ensure(SEO::values('zonguldak','dentistry','en')['title']==='','language');
ensure(str_starts_with(SEO::values('bartin','dentistry','tr')['description'],'Bartın '),'shared');
foreach (['tr','en'] as $lang) {
    $records['bartin']['dentistry'][$lang]=['city'=>'bartin','lang'=>$lang,'topic'=>'dentistry','content'=>'fixture','editorial_status'=>'approved'];
}
function render_case($city,$lang,$key) {
    global $id,$hooks;
    $hooks=[];
    $id=HMT_Registry::page_id($city,$lang);
    $_GET=$key==='home'?[]:['hmt_konu'=>$key];
    SEO::register_staging_topic_output();
    add_action('wp_head', static function () {
        echo '<title>Old</title><meta name="robots" content="noindex"><meta property="og:image" content="https://fixture.test/base.jpg"><script type="application/ld+json">{"@graph":[{"@type":"WebPage"},{"@type":"Organization","name":"Keep"}]}</script>';
    });
    ob_start();
    do_action('wp_head');
    return ob_get_clean();
}
$html=render_case('bartin','en','dentistry');
ensure(substr_count($html,'B &amp; B')===3 && substr_count($html,'Local EN')===4 && str_contains($html,'"name":"Keep"'),'head');
ensure(substr_count($html,'rel="canonical"')===1 && substr_count($html,'hreflang=')===2 && str_contains($html,'noindex') && substr_count($html,'cover.jpg')===3,'social');
$records['bartin']['dentistry']['tr']['city']='duzce';
ensure(!str_contains(render_case('bartin','en','dentistry'),'hreflang='),'opposite scope');
ensure(!str_contains(render_case('bartin','tr','dentistry'),'canonical'),'wrong city');
ensure(!str_contains(render_case('duzce','tr','holiday_planner'),'canonical'),'missing planner');
ensure(SEO::append_topic_sitemap_urls('')==='','noindex');
foreach (['bartin','zonguldak'] as $city) {
    foreach (['tr','en'] as $lang) {
        ensure(str_contains(render_case($city,$lang,'holiday_planner'),'/'.$city.'/?hmt_konu=holiday_planner'),$city.' planner');
    }
}
$options['blog_public']='1'; // In-memory fixture only.
$xml=SEO::append_topic_sitemap_urls('');
ensure(substr_count($xml,'holiday_planner')===4 && substr_count($xml,'dentistry')===1 && !str_contains($xml,'duzce'),'sitemap');
ensure(str_contains(render_case('bartin','tr','home'),'canonical'),'home');
echo "$cases unique SEO values. Panel, scope, noindex, planner, home, sitemap and head fixture OK.\n";

// Synthetic posts and scoped records, never written to WordPress.
foreach (['tr','en'] as $lang) {
    $id=HMT_Registry::page_id('ankara',$lang);
    $posts[$id]=(object)['ID'=>$id,'post_name'=>'ankara','post_status'=>'publish','post_type'=>'page',
        'lang'=>$lang,'post_parent'=>$lang==='tr'?1738:1519,
        'post_content'=>"[hmt_integrated_province province=\"ankara\" lang=\"$lang\"]"];
    $records['ankara']['nature_water_routes'][$lang]=['city'=>'ankara','lang'=>$lang,'topic'=>'nature_water_routes',
        'content'=>'fixture','editorial_status'=>'approved'];
    $options[SEO::OPTION]['ankara']['nature_water_routes']['title'][$lang]='inland-'.$lang;
}
$options['hmt_registry_shared_provinces']['ankara']=true;
HMT_Registry::flush_cache();
foreach (['tr','en'] as $lang) {
    ensure(SEO::seo_key('bartin','beaches',$lang)==='beaches','coastal');
    ensure(SEO::seo_key('bartin','nature_water_routes',$lang)==='','wrong variant');
    foreach (['beaches','nature_water_routes'] as $urlKey) {
        $head=render_case('ankara',$lang,$urlKey);
        ensure(str_contains($head,'<title>inland-'.$lang.'</title>'),'inland title');
        ensure(str_contains($head,'rel="canonical" href="https://fixture.test/'.$lang.'/ankara/?hmt_konu=beaches"'),'canonical');
        ensure(substr_count($head,'hreflang=')===2 && !str_contains($head,'hmt_konu=nature_water_routes'),'alternates');
    }
}
$options['blog_public']='1';
$inlandXml=SEO::append_topic_sitemap_urls('');
ensure(substr_count($inlandXml,'/ankara/?hmt_konu=beaches')===2 && !str_contains($inlandXml,'nature_water_routes'),'inland sitemap');
unset($records['ankara']['nature_water_routes']['en']);
ensure(!str_contains(render_case('ankara','en','beaches'),'inland-en'),'missing EN');
ensure(!str_contains(render_case('ankara','tr','beaches'),'hreflang='),'missing translation');
echo "Inland alias, coastal scope, XML and missing language OK.\n";
