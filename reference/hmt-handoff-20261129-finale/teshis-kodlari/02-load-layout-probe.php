<?php
if (PHP_SAPI === 'cli' || ($_SERVER['HTTP_HOST'] ?? '') !== 'staging.hellomyturkiye.com'
 || parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== '/en/cities/zonguldak/'
 || ($_GET['hmt_konu'] ?? '') !== 'hearing_aids'
 || !defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest' || ($GLOBALS['table_prefix'] ?? '') !== 'wpjm_'
 || realpath(ABSPATH) !== '/home/hellomyt/public_html/hmt-test') return;
$hmt_header = $_SERVER['HTTP_X_HMT_HEARING_DIAG'] ?? '';
if (!preg_match('/^[a-f0-9]{64}$/D', $hmt_header)) return;
$hmt_d = '__DIR_PRIVATE__';
if (!hash_equals(trim((string) @file_get_contents($hmt_d . '/key')), $hmt_header)) return;
unset($hmt_header);
if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
add_action('init', static function () { do_action('litespeed_control_set_nocache', 'HMT hearing diagnostic'); }, 0);
add_action('send_headers', 'nocache_headers', PHP_INT_MAX);
$hmt_log = [];
$hmt_class = 'HMT_Registry_Health_First_Content';
$hmt_invoke = static function ($method, ...$args) use ($hmt_class) {
    try { $r = new ReflectionMethod($hmt_class, $method); $r->setAccessible(true); return $r->invokeArgs(null, $args); }
    catch (Throwable $e) { return 'error:' . get_class($e); }
};
$hmt_context = static function ($loop) use ($hmt_invoke) {
    return ['base'=>is_callable(['HMT_Central_Core','staging_base_path']) ? HMT_Central_Core::staging_base_path() : 'missing',
      'query_id'=>get_queried_object_id(),'post_id'=>get_the_ID(),'locale'=>function_exists('pll_current_language') ? pll_current_language('slug') : null,
      'main'=>is_main_query(),'loop'=>in_the_loop(),'guard'=>$hmt_invoke('guard',$loop,!(!$loop)),
      'en_scope'=>$hmt_invoke('en_scope','hearing_aids',$loop)];
};
$hmt_layout = static function ($source) use ($hmt_invoke) {
    $path = $hmt_invoke('source_path',$source,'hearing_aids','en');
    $raw = is_string($path) ? @file_get_contents($path) : false;
    if (!is_string($raw)) return ['read'=>false];
    $json = $hmt_invoke('replace_links',$raw,'en');
    $home=home_url('/');
    $site=esc_url(trailingslashit($home));
    $json=str_replace('{{site}}',$site,$json);
    preg_match_all('/\{\{[^}]+\}\}/',$json,$m);
    $translated=json_decode($json,true); $i18n=$translated['i18n']??null; unset($translated['i18n']);
    $tr=json_decode((string)@file_get_contents($source),true);
    $req=$hmt_invoke('required_i18n','hearing_aids');
    $links=[];
    foreach (['iletisim','listeleme-ekle','sign-in-2'] as $slug) {
      $normal=home_url('/'.$slug.'/'); $tr_url=function_exists('pll_home_url') ? trailingslashit(pll_home_url('tr')).$slug.'/' : '';
      $direct=(int)url_to_postid($normal);$basetr=$tr_url?(int)url_to_postid($tr_url):0;
      $page = get_page_by_path($slug,OBJECT,'page');
      $pair=$page && function_exists('pll_get_post')?(int)pll_get_post($page->ID,'en'):0;
      $back=$pair?(int)pll_get_post($pair,'tr'):0;
      $links[$slug]=[$normal,$direct,$tr_url,$basetr,$page?$page->ID:0,$pair,$back];
    }
    return ['home'=>$home,'unresolved'=>array_values(array_unique(array_diff($m[0],['{{listing_count}}']))),'json'=>is_array($translated),'shape'=>$hmt_invoke('same_layout_shape',$tr,$translated),'i18n_ok'=>is_array($req)&&is_array($i18n)&&($i18n['lang']??null)==='en'&& !array_diff($req,array_keys($i18n)),'links'=>$links];
};
$hmt_assets = static function () {
    $styles = wp_styles();
    return array_values(array_unique(array_filter(array_merge($styles->queue,$styles->done),static function ($h) { return preg_match('/hear|registry|health/i',$h); })));
};
$hmt_html = static function ($html) {
    if (!is_string($html)) return gettype($html);
    $bits = [];
    foreach (['data-hmt-guide-first','hmtip--topic','hmtip-topic-guide','hmtip__hero','hmtmotion-more-guides','hmtfood__filter','hmtfood-list','hmtip-district-guide'] as $x) $bits[] = (int)(strpos($html,$x)!==false);
    return [strlen($html),implode('',$bits)];
};
add_action('wp', static function () use (&$hmt_log,$hmt_class,$hmt_invoke,$hmt_context,$hmt_layout,$hmt_assets,$hmt_html) {
    try {
        $hmt_log['env']=[PHP_SAPI,PHP_VERSION,class_exists('DOMDocument'),ini_get('opcache.enable'),ini_get('opcache.validate_timestamps'),ini_get('opcache.revalidate_freq')];
        foreach ([$hmt_class,'HMT_Central_Core'] as $class) {
            if (!class_exists($class)) { $hmt_log['classes'][$class] = null; continue; }
            $ref = new ReflectionClass($class); $f=$ref->getFileName();
            $hmt_log['classes'][$class]=[$f,hash_file('sha256',$f),$ref->getEndLine(),function_exists('opcache_is_script_cached')?opcache_is_script_cached($f):null,
               array_values(array_filter(['register','guard','en_scope','source_path','load_layout','render','staging_base_path','normalize_context'],static function ($m) use ($ref){return $ref->hasMethod($m);} ))];
        }
        $hmt_log['wp']=$hmt_context(false);
        global $wp_filter;
        foreach (['wp_enqueue_scripts','the_content'] as $hook) {
            if (!isset($wp_filter[$hook])) continue;
            foreach ($wp_filter[$hook]->callbacks as $priority => $entries) {
                foreach ($entries as $id => $entry) {
                    if (!($entry['function'] instanceof Closure)) continue;
                    $f = new ReflectionFunction($entry['function']); $vars = $f->getStaticVariables();
                    if (($vars['topic'] ?? '') !== 'hearing_aids' || !isset($vars['source'])) continue;
                    $hmt_log['hooks'][$hook]=[$priority,$f->getFileName(),$f->getStartLine(),$vars['source'],$vars['script']??null];
                    $original = $entry['function']; $source = $vars['source']; $matches=$vars['matches']??null;
                    $wp_filter[$hook]->callbacks[$priority][$id]['function']=static function (...$args) use ($original,$source,$matches,$hook,&$hmt_log,$hmt_context,$hmt_layout,$hmt_assets,$hmt_html) {
                        $row = [];
                        try {
                            $row = ['context'=>$hmt_context($hook==='the_content'),'layout'=>$hmt_layout($source),'styles_in'=>$hmt_assets()];
                            if ($hook==='the_content') { $row['html_in']=$hmt_html($args[0]??null); $row['tr_match']=$matches ? $matches() : null; }
                        } catch (Throwable $e) {}
                        $out = $original(...$args);
                        try { $row['styles_out']=$hmt_assets(); if ($hook==='the_content') $row['html_out']=$hmt_html($out); if(count($hmt_log[$hook]??[])<5) $hmt_log[$hook][]=$row; } catch (Throwable $e) {}
                        return $out;
                    };
                }
            }
        }
        add_filter('the_content',static function ($html) use (&$hmt_log,$hmt_html) { if(count($hmt_log['tail']??[])<5)$hmt_log['tail'][]=$hmt_html($html); return $html; },PHP_INT_MAX);
        add_action('wp_enqueue_scripts',static function () use (&$hmt_log,$hmt_assets,$hmt_context) { $hmt_log['enqueue_tail']=[$hmt_context(false),$hmt_assets()]; },PHP_INT_MAX);
    } catch (Throwable $e) { $hmt_log['probe_error']=get_class($e); }
}, PHP_INT_MAX);
add_action('shutdown',static function () use (&$hmt_log,$hmt_d,$hmt_assets) {
    try { $hmt_log['final_styles']=$hmt_assets(); @file_put_contents($hmt_d.'/trace',json_encode($hmt_log,JSON_UNESCAPED_SLASHES),LOCK_EX); } catch (Throwable $e) {}
},PHP_INT_MAX);
