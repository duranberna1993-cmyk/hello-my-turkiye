<?php
define('ABSPATH','/');
define('WP_PLUGIN_DIR',getenv('HMT_STAGE_ROOT').'/wp-content/plugins');
function home_url($x){return 'https://hellomyturkiye.com/hmt-test/';}
function site_url($x){return home_url($x);}
function untrailingslashit($x){return rtrim($x,'/');}
function wp_parse_url($s,$q=-1){return parse_url($s,$q);}
function sanitize_text_field($s){return strip_tags($s);}
function add_action(...$args){}
function get_option($key,$default){return $GLOBALS['fixture']??$default;}
function remove_accents($s){return strtr($s,['ü'=>'u','ı'=>'i','ç'=>'c','İ'=>'I','ğ'=>'g','ş'=>'s','ö'=>'o']);}
function ck($v,$label){if(!$v){echo "FAIL $label\n";exit(1);}echo "PASS $label\n";}
require getenv('HMT_AS_STAGE').'/prepared/local-services.php';
ck(HMT_Assistant_Local_Services::scoped(),'staging identity');
$r=HMT_Assistant_Local_Services::rows();
ck(isset($r['bus'],$r['tour']),'both real Core affiliate sources uniquely matched');
$b=HMT_Assistant_Local_Services::reply('otobüs bileti almak istiyorum',null,null,'tr');
ck($b['booking']['url']===$r['bus']['url'],'bus URL and tracking unchanged');
$t=HMT_Assistant_Local_Services::reply('Book a tour',null,null,'en');
ck($t['booking']['url']===$r['tour']['url'],'tour URL and tracking unchanged');
ck(HMT_Assistant_Local_Services::reply('uçak bileti',null,null,'tr')['booking']===null,'unverified flight withheld');
$fixture=['bus'=>['name'=>'Fixture','url'=>'https://example.org/?ref=configured','host'=>'example.org','enabled'=>true]];
ck(HMT_Assistant_Local_Services::booking('bus','en')['host']==='example.org','provider switch uses config');
ck(HMT_Assistant_Local_Services::clean(['name'=>'Invalid','url'=>'https://example.org@evil.example/','host'=>'example.org'])===null,'rejects spoofed host');
$fixture['bus']['enabled']=false;
ck(HMT_Assistant_Local_Services::booking('bus','en')===null,'disabled provider stays off');
