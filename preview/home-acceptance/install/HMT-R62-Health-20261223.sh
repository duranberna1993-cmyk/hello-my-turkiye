#!/bin/bash
# Baseline installer only. Do not rerun after R62_KURULUM_OK.
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
[ "$(pwd -P)" = "$HOME/preview.hellomyturkiye.com" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
B=$(mktemp -d "$HOME/HMT-R62-HEALTH.XXXXXXXX")
export B
"$P" -d display_errors=1 -d log_errors=0 <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
"$P" -d display_errors=1 -d log_errors=0 <<'PHP'
<?php
$b=getenv('B');$root=getcwd();$st=getenv('HOME').'/public_html/hmt-test';
$base='wp-content/plugins/hmt-central-registry/';


function readok($p,$hash,$max=1048576){
 if(realpath($p)!==$p||!is_file($p)||filesize($p)>$max||hash_file('sha256',$p)!==$hash)throw new RuntimeException('Kaynak farkli: '.$p);
 return file_get_contents($p);
}
function once(&$s,$old,$new){if(substr_count($s,$old)!==1)throw new RuntimeException('Eslesme: '.substr($old,0,100));$s=str_replace($old,$new,$s);}
function between($s,$a,$b){$i=strpos($s,$a);$j=$i===false?false:strpos($s,$b,$i+strlen($a));if($i===false||$j===false)exit(1);return substr($s,$i,$j-$i);}
$hashes=[$base.'hmt-central-registry.php'=>'5114ac567b376605eae87680671cdb9b4133424e1611c352ecc9224f3796920e',$base.'includes/class-hmt-health-design.php'=>'2c5919a8a0834c22a587d1cc1cf7b79fdbe3a24c187f61e665bbca0af11ba225',$base.'includes/class-hmt-health-first-content.php'=>'ac3d17c69a3370f939b78672aa25ddf7f05e606643b122f6cc483dbbe15e540c'];
$original=[];$out=[];
foreach($hashes as $f=>$sha)$original[$f]=$out[$f]=readok($root.'/'.$f,$sha);
$f=$base.'hmt-central-registry.php';
once($out[$f],'HMT_Registry_Health_Design::register(__FILE__);',"HMT_Registry_Health_Design::register(__FILE__);\nHMT_Registry_Health_First_Content::register_portable();");
$f=$base.'includes/class-hmt-health-design.php';
$s=$out[$f];$start=strpos($s,'    public static function request(');$end=strpos($s,'    // The common component',$start);
if($start===false||$end===false)throw new RuntimeException('DESIGN SINIR');
$s=substr_replace($s,<<<'NEW'
    public static function request($topic): ?array {
        if(!function_exists('hmt_verified_guide_request')||is_admin())return null;
        $r=hmt_verified_guide_request();
        if(!$r||($topic!==null&&$topic!==$r['topic']))return null;
        if(!function_exists('hmt_common_health_layout_ready')||!hmt_common_health_layout_ready($r['city'],$r['topic']))return null;
        $scope=self::scope($r['city'],$r['lang'],(int)$r['root_id'],$r['topic']);
        return $scope===null?null:$scope+['id'=>(int)$r['page_id']];
    }

NEW,$start,$end-$start);
once($s,<<<'OLD'
            $shared = !empty(HMT_Registry::province($scope['province'])['shared_guide']);
            if (!$shared && get_option(self::OPTION, 'off') !== 'on') {
                return;
            }
OLD,<<<'NEW'
            $shared = true;
NEW);
$out[$f]=$s;
$f=$base.'includes/class-hmt-health-first-content.php';
$s=$out[$f];
$a=strpos($s,'    /** Only the health-family');$startShared=strpos($s,'    /** Centrally owned shared-city texts');$c=strpos($s,'    private static function load_layout(');$d=strpos($s,'    private static function same_layout_shape(');
if($a===false||$startShared===false||$c===false||$d===false)throw new RuntimeException('CONTENT SINIR');
$s=substr($s,0,$a).<<<'METHODS'
    private const TOPICS = ['health','medical','pharmacies','private_clinics','psychology','opticians','hearing_aids','dentistry'];
    private const CSS = ['health'=>'health','medical'=>'medical','pharmacies'=>'pharmacies','private_clinics'=>'clinics','psychology'=>'psychology','opticians'=>'opticians','hearing_aids'=>'hearing','dentistry'=>'dentistry'];
    private const STYLES = []; // legacy dequeue helpers remain harmless.
    public static function register(string $topic, callable $matches, string $source, string $script): void { self::register_portable(); }
    public static function register_portable(): void {
        static $registered=false;
        if($registered)return;
        $registered=true;
        add_action('wp_enqueue_scripts',static function(){
            $s=self::current();
            if(!$s||!self::layout($s))return;
            $topic=$s['topic'];
            $file='assets/health-central/'.$topic.'/'.self::CSS[$topic].'.css';
            $root=dirname(__DIR__);
            if(!is_readable($root.'/'.$file))return;
            wp_enqueue_style('hmt-health-central-'.$topic,plugins_url($file,$root.'/hmt-central-registry.php'),[],(string)filemtime($root.'/'.$file));
        },2000);
        add_filter('the_content',static function($html){
            if(!is_string($html)||!in_the_loop()||!is_main_query()||(int)get_the_ID()!==(int)get_queried_object_id())return $html;
            $s=self::current();if(!$s)return $html;
            $layout=self::layout($s);if(!$layout)return $html;
            return self::render_portable($html,$s,$layout);
        },PHP_INT_MAX);
    }
    private static function current(): ?array{
        if(!function_exists('hmt_verified_guide_request')||!class_exists('HMT_Registry')||is_admin())return null;
        $s=hmt_verified_guide_request();
        return is_array($s)&&in_array($s['topic']??'',self::TOPICS,true)&&in_array($s['lang']??'', ['tr','en'],true)&&HMT_Registry::province($s['city'])?$s:null;
    }
    public static function cover(string $topic,string $lang): array{
        $s=self::current();if(!$s||$s['topic']!==$topic||$s['lang']!==$lang)return [];
        $id=(int)apply_filters('hmt_integrated_topic_hero_image_id',0,$s['city'],$topic,$lang);
        if($id<=0||!class_exists('HMT_IP_Motion_City')||!HMT_IP_Motion_City::public_image_attachment($id))return [];
        $im=wp_get_attachment_image_src($id,'full');
        return $im?['src'=>$im[0],'alt'=>(string)get_post_meta($id,'_wp_attachment_image_alt',true),'width'=>$im[1],'height'=>$im[2]]:[];
    }
    public static function cover_or_layout(string $topic,string $lang,string $source): array{
        $s=self::current();if(!$s||$s['topic']!==$topic||$s['lang']!==$lang)return [];
        $d=self::layout($s);return $d[$topic==='health'?'photo':'hero']??[];
    }
    public static function layout(array $s): ?array{
        $city=$s['city']??'';$topic=$s['topic']??'';$lang=$s['lang']??'';
        if(!is_string($city)||!preg_match('~^[a-z0-9-]+$~D',$city)||!HMT_Registry::province($city)||!in_array($topic,self::TOPICS,true)||!in_array($lang,['tr','en'],true))return null;
        static $cache=[];$key=$city.'/'.$topic.'/'.$lang;
        if(array_key_exists($key,$cache))return $cache[$key];
        $cache[$key]=null;
        $dir=dirname(__DIR__).'/data/health-layouts/'.$city.'/'.$topic;
        $pair=[];$cover_key=$topic==='health'?'photo':'hero';
        foreach(['tr','en'] as $l){
            $path=$dir.'/'.$l.'.json';
            if(!is_readable($path)||filesize($path)>1048576)return null;
            $d=json_decode(file_get_contents($path),true);
            if(!is_array($d)||!is_array($d[$cover_key]??null)||!self::validate_city_districts($d,$topic,$city))return null;
            $cover=$d[$cover_key]['src']??'';
            if($cover!=='__HMT_KEEP_CURRENT_COVER__'&&!preg_match('~^\{\{media:[0-9]{4}/[0-9]{2}/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp)\}\}$~D',$cover))return null;
            if($l==='en'){
                foreach(self::required_i18n($topic) as $k)if(!is_string($d['i18n'][$k]??null)||trim($d['i18n'][$k])==='')return null;
                if($d['i18n']['lang']!=='en')return null;
            }
            $pair[$l]=$d;
        }
        $tr=self::strip_city_district_slots($pair['tr'],$topic);$en=self::strip_city_district_slots($pair['en'],$topic);unset($tr['i18n'],$en['i18n']);
        if(!self::same_layout_shape($tr,$en,null,$topic))return null;
        $d=self::resolve_shared_editorial($pair[$lang],self::shared_editorial_texts($topic,$lang));if(!$d)return null;
        $base=$s['base']??get_permalink($s['root_id']??0);
        $province=HMT_Registry::province($city);
        $fail=false;
        $walk=function($v)use(&$walk,&$fail,$base,$lang,$topic,$province){
            if(is_array($v)){foreach($v as $k=>$x)$v[$k]=$walk($x);return $v;}
            if(!is_string($v))return $v;
            $v=str_replace(['{{district_count}}','{{site}}'],[(string)count((array)($province['districts']??[])),trailingslashit(home_url('/'))],$v);
            return preg_replace_callback('~\{\{(topic|page|media|asset):([^{}]+)\}\}~',static function($m)use(&$fail,$base,$lang,$topic){
                $u='';$k=$m[2];
                if($m[1]==='topic'&&(in_array($k,self::TOPICS,true)||$k==='hospitals'))$u=add_query_arg('hmt_konu',$k,$base);
                elseif($m[1]==='media'&&preg_match('~^[0-9]{4}/[0-9]{2}/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp)$~D',$k)){
                    $p=WP_CONTENT_DIR.'/uploads/'.$k;
                    if(is_file($p)&&realpath($p)===$p)$u=content_url('/uploads/'.$k);
                }elseif($m[1]==='asset'&&preg_match('~^motifs/[a-z0-9-]+\.svg$~D',$k)){
                    $p='assets/health-central/'.$topic.'/'.$k;
                    if(is_file(dirname(__DIR__).'/'.$p))$u=plugins_url($p,dirname(__DIR__).'/hmt-central-registry.php');
                }elseif($m[1]==='page'&&in_array($k,['iletisim','listeleme-ekle','sign-in-2','isletme-sahiplen-basvuru'],true)){
                    $tr=get_page_by_path($k,OBJECT,'page');
                    if($tr&&$tr->post_status==='publish'&&$tr->post_password===''&&pll_get_post_language($tr->ID,'slug')==='tr'){
                        $id=$lang==='tr'?(int)$tr->ID:(int)pll_get_post($tr->ID,'en');$p=$id?get_post($id):null;
                        if($p&&$p->post_type==='page'&&$p->post_status==='publish'&&$p->post_password===''&&pll_get_post_language($id,'slug')===$lang&&($lang==='tr'||(int)pll_get_post($id,'tr')===(int)$tr->ID))$u=get_permalink($id);
                    }
                }
                if(!is_string($u)||$u===''||!preg_match('~^https://~i',$u)){$fail=true;return $m[0];}
                return $u;
            },$v);
        };
        $d=$walk($d);
        $json=wp_json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if($fail||!is_string($json)||strpos(str_replace('{{listing_count}}','',$json),'{{')!==false)return null;
        $d[$cover_key]=array_replace($d[$cover_key],self::cover($topic,$lang));
        return $cache[$key]=$d;
    }
    private static function render_portable(string $html,array $s,array $layout): string{
        $topic=$s['topic'];
        if(strpos($html,'hmtip-topic-guide')===false||strpos($html,'data-hmt-guide-first=')!==false||strlen($html)>2097152)return $html;
        $doc=self::parse($html);if(!$doc)return $html;
        $xp=new DOMXPath($doc);$frag=$doc->documentElement;
        $shell=self::one($xp,'./*['.self::has_class('hmtip--topic').']',$frag);
        if(!$shell)return $html;
        $guide=self::one($xp,'./*[@id="hmtip-topic-guide"]',$shell);
        if(!$guide)return $html;
        $saved=[];
        foreach(['top','bottom'] as $pos){
            $node=self::one($xp,'.//*[@data-hmtcb-placement="'.$pos.'" and @data-hmtcb-topic="'.$topic.'"]',$shell);
            if(!$node&&class_exists('HMT_Central_Banner_Pilot')&&get_option(HMT_Central_Banner_Pilot::PREFIX.'enabled',false)){
                $b=HMT_Central_Banner_Pilot::render($s['city'],$topic,$pos,$s['lang']);
                if(is_string($b)&&strpos($b,'hmtcb-zone')!==false){
                    self::insert_fragment($guide,'<div class="hmtcb-topic-placement" data-hmtcb-topic="'.$topic.'" data-hmtcb-placement="'.$pos.'">'.$b.'</div>',null);
                    $node=self::one($xp,'.//*[@data-hmtcb-placement="'.$pos.'" and @data-hmtcb-topic="'.$topic.'"]',$shell);
                }
            }
            if($node){$saved[$pos]=$doc->saveHTML($node);$guide->appendChild($node);}
        }
        $prepared='';foreach($frag->childNodes as $child)$prepared.=$doc->saveHTML($child);
        $out=self::render($prepared,$topic,$layout,$s['lang'],$s['city']);
        if($out===$prepared||strpos($out,'data-hmt-guide-first=')===false)return $html;
        $doc=self::parse($out);if(!$doc)return $html;
        $xp=new DOMXPath($doc);$frag=$doc->documentElement;$shell=self::one($xp,'./*['.self::has_class('hmtip--topic').']',$frag);
        if(!$shell)return $html;
        $hero=self::one($xp,'./*['.self::has_class('hmtip__hero').']',$shell);
        $more=self::one($xp,'./*[@id="hmtmotion-more-guides"]',$shell);
        if(!$hero||!$more)return $html;
        foreach(iterator_to_array($xp->query('.//*['.self::has_class('hmtcb-topic-placement').' or '.self::has_class('hmtcb-zone').']',$shell)) as $node){
            if($node->parentNode)$node->parentNode->removeChild($node);
        }
        if(isset($saved['top']))self::insert_fragment($shell,$saved['top'],$hero->nextSibling);
        if(isset($saved['bottom']))self::insert_fragment($shell,$saved['bottom'],$more);
        $out='';foreach($frag->childNodes as $child)$out.=$doc->saveHTML($child);
        return $out;
    }

METHODS
.substr($s,$startShared,$c-$startShared).substr($s,$d);
once($s,<<<'OLD'
            'district_title' => 'Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri',
OLD,<<<'NEW'
            'district_title' => $lang==='en'?'District health guide':'İlçelerde sağlık hizmetleri',
NEW);
once($s,<<<'OLD'
        if ($shared_city === '') {
            self::add_class($list, $layout['list']['class']);
        }
OLD,<<<'NEW'
        self::add_class($list, $layout['list']['class']);
NEW);
$code='';foreach(token_get_all($s) as $tk){if(is_array($tk)){if(!in_array($tk[0],[T_COMMENT,T_DOC_COMMENT],true))$code.=$tk[1];}else $code.=$tk;}
if(preg_match('~staging_base_path|hmt_g15_|/hmt-test/|staging\.hellomyturkiye|preview\.hellomyturkiye|page-id-[0-9]+|zonguldak~i',$code))throw new RuntimeException('Eski runtime baglantisi kaldi');
$out[$f]=$s;
$map=['health'=>'health','medical'=>'medical','pharmacies'=>'pharmacies','private-clinics'=>'private_clinics','psychology'=>'psychology','opticians'=>'opticians','hearing-aids'=>'hearing_aids','dentistry'=>'dentistry'];
$assets=json_decode(<<<'ASSETS'
{"health":{"health-sections.en.json":"342ecad5b939476f6c636036ad51380bd54e85ff80ce786e50a3702c721f85b1","health-sections.json":"378934851f6ebf93cbb5b4e98068df298549cf2c21458a4a7c280c9ad8349512","assets/health.css":"638180dc634dc7723d6a5fb206f7a37f9bddab4787826decba93763a4fac4db8","assets/motifs/breath.svg":"71ffc1c5b94de4fdcaa8230390d7d8b94ab45fe6dfbaf38d7b90e18a61415c2b","assets/motifs/care.svg":"f0e245940e0c07a61f415802741f4093c94cf9bd9af56dedd159589adc90d00e","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/hearing.svg":"52368e84f4e7ecff78380b9daea04df7edfe817c5bc0b0f980621bbd2ccce330","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/homecare.svg":"35a05854f1c31685ed32ea31a0d3e1b4bf88d46a09ce58930e1a745a58917351","assets/motifs/hospital.svg":"2db8e151bbd237c3d2a9eb82ec9390d5af65219cf56865b2aebdadf10e48acc0","assets/motifs/medical-cross.svg":"d147668966c0706765ec188fb43acf24a66211bdc9140df1a759cb3e8b98641c","assets/motifs/mobility.svg":"733f42ff4ffcaf5d08a2794ba9df260030072c7a4c913062fd11a7ed9262b1be","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/nebulizer.svg":"36555a2894538320729df1b63418d659fd3e1796814afc06fed3168a0021b69e","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/pulse.svg":"5b83c320ef6ebb54ba029fa6ddedffccefcfb9733b1e7985b89e8166702ec7c1","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad"},"medical":{"first-render.en.json":"9905dc79902d9b12d8a48febc499df2de57371d2343a0c4c1eafeef7ca9f1198","first-render.json":"aa2c9bf35fb9d8787c0461e59fec51a9d0b77f8f86a040607e8e897a67f97a56","assets/medical.css":"1488a741bffcb651af2eb50b2c46cac1a8d42ea85d5d177f0972225b111718c2","assets/motifs/breath.svg":"71ffc1c5b94de4fdcaa8230390d7d8b94ab45fe6dfbaf38d7b90e18a61415c2b","assets/motifs/care.svg":"f0e245940e0c07a61f415802741f4093c94cf9bd9af56dedd159589adc90d00e","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/homecare.svg":"35a05854f1c31685ed32ea31a0d3e1b4bf88d46a09ce58930e1a745a58917351","assets/motifs/medical-cross.svg":"d147668966c0706765ec188fb43acf24a66211bdc9140df1a759cb3e8b98641c","assets/motifs/mobility.svg":"733f42ff4ffcaf5d08a2794ba9df260030072c7a4c913062fd11a7ed9262b1be","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/nebulizer.svg":"36555a2894538320729df1b63418d659fd3e1796814afc06fed3168a0021b69e","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad"},"pharmacies":{"first-render.en.json":"16dbc7813cb7b662f7a8d413c2608b433178e0ae061f19116f1efee083de5da2","first-render.json":"f064eb6f3f5d7ea57805c84b1a3f0dce7a5a5e0121f26ea96b7c1519669c80ad","assets/pharmacies.css":"31cbeba40f54660d2a4a355fb4e8a0d7faad360fb0f4fe644abd937d4d56ff65","assets/motifs/clock.svg":"8cc6f2833627fc37f0ead96c333ba1e6c42bbde1b27118c2c074101133484c79","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/hearing.svg":"dd457d94132d96fe747d4d2450c826e9ba4b373026d9d00e7ad607f1971852cf","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad"},"private-clinics":{"first-render.en.json":"cdb9d3ba53cea233a97e82db2bc8342b7d009433cbc039bfd65af5b82e4ba267","first-render.json":"d1bc49c9b26cff45f2b9e62ebfb898d08bdde89306c1f0cb9d281182ae0625b4","assets/clinics.css":"b9ff739d71024ac1494a801a4f4533313585549dd8fe16b749b4389ce62c020b","assets/motifs/clock.svg":"6b474ad53ad1427aa26429903f41202a60cbd8f6027743371d0c22fe33fd1959","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/hearing.svg":"dd457d94132d96fe747d4d2450c826e9ba4b373026d9d00e7ad607f1971852cf","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad"},"psychology":{"first-render.en.json":"9d5e84a0a4761562c498f6c0ad6d4c152cb8d52011b20533e3d9be54b97c1f75","first-render.json":"8856065f83c2fb2cb047a51113ef7875e4f2609690dea4d8c5e9e8f874265779","assets/psychology.css":"6eb33d4529bee572df9f049c2ad090012fbc3b728096d7dff94ed64f7e9ac8fc","assets/motifs/brain.svg":"eafc970ed32df2ee5b66b54bef800c857f7a646b6756c3aa90c1ed48c2fd65bd","assets/motifs/clock.svg":"8cc6f2833627fc37f0ead96c333ba1e6c42bbde1b27118c2c074101133484c79","assets/motifs/conversation.svg":"832d4eeff98680751a65ae9efe6fa4b6f61b0bd97eb82dad53d65202feb183b7","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/hearing.svg":"dd457d94132d96fe747d4d2450c826e9ba4b373026d9d00e7ad607f1971852cf","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad","assets/motifs/tooth.svg":"2b9b13ba8c55c7e25ac3b9aab27142645a8c536a86803916579d4fdd0487c601"},"opticians":{"first-render.en.json":"cacd94b49a1a5ff4c21ddcbc7334b4faff08deb00997ff97e03c074a31689078","first-render.json":"5f748089bcb2c46cb97fa4732eb3381e82b7cce034714bdf18b9e4471f249473","assets/opticians.css":"42006bee58d101d43324fd72e124af1a817e930a0a53df30b202ac39d3466788","assets/motifs/brain.svg":"eafc970ed32df2ee5b66b54bef800c857f7a646b6756c3aa90c1ed48c2fd65bd","assets/motifs/case.svg":"85aa4a1e6999849125a0d656eee8bd4b4518ae5933d48e1a618c50de19f3520b","assets/motifs/clock.svg":"6b474ad53ad1427aa26429903f41202a60cbd8f6027743371d0c22fe33fd1959","assets/motifs/conversation.svg":"832d4eeff98680751a65ae9efe6fa4b6f61b0bd97eb82dad53d65202feb183b7","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/glasses.svg":"387c698b9f2b2dd9fc5b8b0d48eae1166d6eadc637f9f517fa742e75ef62fd72","assets/motifs/hearing.svg":"dd457d94132d96fe747d4d2450c826e9ba4b373026d9d00e7ad607f1971852cf","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/lens.svg":"72dcf93de434d0ef9a9d0d7378644211f2304a68850fba72ccd4eb2155d94d5c","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/ruler.svg":"eebf6c2a37cfacf5bd4486296a29b968c21092d0e1396201f119bd5cd6e53c81","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad","assets/motifs/sun.svg":"e808b1757c8ce10231aa4889fde1809c0a767937b7e9476490cd1cf6166fed6c","assets/motifs/tooth.svg":"2b9b13ba8c55c7e25ac3b9aab27142645a8c536a86803916579d4fdd0487c601"},"hearing-aids":{"first-render.en.json":"92e5e4bf8b0029bc75ffa09de0637ee177d56fade851d21ba0f67881c87c7f30","first-render.json":"ee0b86c8ed022d760f358fb06a9a00664bc5e07be0059a1101f061bf904dd607","assets/hearing.css":"f858e69b3e74b7c936e56f4717ed55bdf6ed1d701ac9b8f752ad62da70588ecb","assets/motifs/battery.svg":"8f3b3eb23606ef6537e6e9a502dc4ef7c30c0327dd8869880570064bfef5b0a4","assets/motifs/brain.svg":"eafc970ed32df2ee5b66b54bef800c857f7a646b6756c3aa90c1ed48c2fd65bd","assets/motifs/case.svg":"85aa4a1e6999849125a0d656eee8bd4b4518ae5933d48e1a618c50de19f3520b","assets/motifs/clock.svg":"6b474ad53ad1427aa26429903f41202a60cbd8f6027743371d0c22fe33fd1959","assets/motifs/conversation.svg":"832d4eeff98680751a65ae9efe6fa4b6f61b0bd97eb82dad53d65202feb183b7","assets/motifs/earcare.svg":"3dba37e3a66d442b575c08626c4d2893ee63642a0ceafd4a7e64c1bce52155ad","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/glasses.svg":"387c698b9f2b2dd9fc5b8b0d48eae1166d6eadc637f9f517fa742e75ef62fd72","assets/motifs/hearing.svg":"c573154cf4833379001175ac92d34881d35ca526d5246c35f8ef568bea181be7","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/lens.svg":"72dcf93de434d0ef9a9d0d7378644211f2304a68850fba72ccd4eb2155d94d5c","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/ruler.svg":"eebf6c2a37cfacf5bd4486296a29b968c21092d0e1396201f119bd5cd6e53c81","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad","assets/motifs/sound.svg":"e3e40ed7866e66b5919242525f761cb81bc5a34ef66919c1d9cbd29f62e4d318","assets/motifs/sun.svg":"e808b1757c8ce10231aa4889fde1809c0a767937b7e9476490cd1cf6166fed6c","assets/motifs/tooth.svg":"2b9b13ba8c55c7e25ac3b9aab27142645a8c536a86803916579d4fdd0487c601"},"dentistry":{"first-render.en.json":"9215bf918933b49ae1d1a7dbde1b05ba0fdeb765a88bf2b596d6c7a76685157c","first-render.json":"28f030eb608f55e1a9120892626e7759b122eff429b72d4dbe75341204ec65f4","assets/dentistry.css":"ccb0965003b9599d7ce2f7b9385e7bbc6f527020536f3b1280de36ad981a18a4","assets/motifs/clock.svg":"6b474ad53ad1427aa26429903f41202a60cbd8f6027743371d0c22fe33fd1959","assets/motifs/family.svg":"aec79435d378cd50d1b6e9e8ffbfed47ded965d96e0e9b777db1e73c3ae509d8","assets/motifs/file.svg":"f0035102b8ef962be81219a566ac7ac8a925732561154eeece3c5a248345bb54","assets/motifs/hearing.svg":"dd457d94132d96fe747d4d2450c826e9ba4b373026d9d00e7ad607f1971852cf","assets/motifs/heart.svg":"396f46cef05f325c13516a5333d88a926c255811d6a51de354412ca4f847b7c1","assets/motifs/help.svg":"05b8017247610ab449f663801a9a76f640d89b451b21028e54d3fdf144c4abf5","assets/motifs/monitor.svg":"c9dac9d55bcb4ea114886eec3cccd5ab05709b85691ba53649f7bf19000823d8","assets/motifs/pill.svg":"4462ade14c13aea038c1daa0622f2204c42faaa9cbfb0b8f82177c627435b263","assets/motifs/route.svg":"b53ea34e24ac594aa03f366e41eb150f191f5989d3dc02bcdf556ab62f566ab6","assets/motifs/shield.svg":"b017de674d419ce02ee4b32ec3a46f19e81e49e98b5b3ad22ffbe93a034d72ad","assets/motifs/tooth.svg":"2b9b13ba8c55c7e25ac3b9aab27142645a8c536a86803916579d4fdd0487c601"}}
ASSETS,true,512,JSON_THROW_ON_ERROR);
$media=json_decode(<<<'MEDIA'
{"wp-content/uploads/2026/11/hmt-zonguldak-medikal-hero.jpg":"8007e3eccdb6394ee10ee61b98899770beb22c6906f7f2e93e24b99c77dda606","wp-content/uploads/2026/11/zonguldak-medikal-mavi-kapak.jpg":"7139d0509a5cc371945b674bc246165a9330458d27f870b72e2d7f4087f0d68f","wp-content/uploads/2026/11/zonguldak-eczaneler-kapak-pexels-shvets-9742765.jpg":"7fa95c69105c0ba720be1c77e9aaf3f37c892a9d4040207ffb18200e6fa27ed0","wp-content/uploads/2026/11/hmt-zonguldak-ozel-klinikler-giris-pexels-sparkphotopro-10711075.jpg":"373bc70ba411514a7f5f0304759d9b49b3e6e8751abebeb58a1f7c2dae00928f","wp-content/uploads/2026/11/hmt-zonguldak-psikoloji-hero-yesil-beyin.png":"7bc4c455a5084d04f6c703affba5581822585554a8cfc780739b9c95df499f26","wp-content/uploads/2026/11/hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg":"eaf2f17fccb686b2c256990cbe2343dacdf1db62345ae69f7efee8bb0977b9b2","wp-content/uploads/2026/11/hmt-zonguldak-isitme-cihazlari-kapak.webp":"2483e9dbdfdcf063a2d71478a652079746ba5b3c4b016bb125faec46905b9691","wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg":"32003ff3611b6ba928e24331ae7230eb502ba92e8456bc0b3101f21847bc58a9"}
MEDIA,true,512,JSON_THROW_ON_ERROR);
foreach(['zng-050-level-hospital-resepsiyon.jpg','zng-052-anadolu-hastanesi.jpg'] as $name){
 $rel='wp-content/uploads/2026/11/'.$name;$path=$st.'/'.$rel;
 if(realpath($path)!==$path||!is_file($path)||filesize($path)>10485760)throw new RuntimeException("FOTO YOK $rel");
 $media[$rel]=hash_file('sha256',$path);
}
function normalized_layout($d,$topic){
 $walk=function($v)use(&$walk,$topic){
  if(is_array($v)){foreach($v as $k=>$x)$v[$k]=$walk($x);return $v;}
  if(!is_string($v))return $v;
  $v=preg_replace('~(?:https://staging\.hellomyturkiye\.com/|\{\{site\}\})sehirler/zonguldak/\?hmt_konu=([a-z_]+)~','{{topic:$1}}',$v);
  $v=preg_replace('~(?:https://staging\.hellomyturkiye\.com/|\{\{site\}\})(iletisim|listeleme-ekle|sign-in-2|isletme-sahiplen-basvuru)/~','{{page:$1}}',$v);
  $v=preg_replace('~(?:https://staging\.hellomyturkiye\.com/|\{\{site\}\})wp-content/uploads/([0-9]{4}/[0-9]{2}/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp))~','{{media:$1}}',$v);
  $v=preg_replace('~(?:https://staging\.hellomyturkiye\.com/|\{\{site\}\})wp-content/plugins/hmt-[a-z-]+-zonguldak/assets/(motifs/[a-z0-9-]+\.svg)~','{{asset:$1}}',$v);
  if(preg_match('~staging\.hellomyturkiye|preview\.hellomyturkiye|/hmt-test/|/wp-content/plugins/hmt-[a-z-]+-zonguldak~i',$v))throw new RuntimeException('Eski URL: '.substr($v,0,180));
  return $v;
 };return $walk($d);
}
foreach($assets as $name=>$files){
 $topic=$map[$name];$from=$st.'/wp-content/plugins/hmt-'.$name.'-zonguldak/';
 foreach($files as $path=>$sha){
  $raw=readok($from.$path,$sha,1048576);
  if(str_ends_with($path,'.json')){
   $d=normalized_layout(json_decode($raw,true,512,JSON_THROW_ON_ERROR),$topic);
   $lang=str_ends_with($path,'.en.json')?'en':'tr';
   $f=$base.'data/health-layouts/zonguldak/'.$topic.'/'.$lang.'.json';
   $out[$f]=json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
  }elseif(str_ends_with($path,'.css')){
   $f=$base.'assets/health-central/'.$topic.'/'.basename($path);
   $raw=preg_replace('~/\*[\s\S]*?\*/~','',$raw);
   $raw=str_replace('.page-id-6984','',$raw);
   $raw=preg_replace('~[^{}]*\.hmtcb-[^{}]*\{[^{}]*\}~','',$raw,-1,$n);
   $raw=str_replace('text-decoration:underline','text-decoration:none',$raw);
   if(preg_match('~page-id-[0-9]+|staging\.hellomyturkiye|preview\.hellomyturkiye|/hmt-test/~i',$raw)||substr_count($raw,'{')!==substr_count($raw,'}'))throw new RuntimeException("CSS KALDI $topic");
   $out[$f]=$raw."\n".'body:has([data-hmt-guide-first="'.$topic.'"]) .hmtip--topic a{text-decoration:none!important;}';
  }else{
   $f=$base.'assets/health-central/'.$topic.'/motifs/'.basename($path);$out[$f]=$raw;
  }
  $hashes[$f]='ABSENT';
 }
}
$existing=[];$bytes=0;
foreach($media as $f=>$sha){
 $raw=readok($st.'/'.$f,$sha,10485760);$bytes+=strlen($raw);if($bytes>20971520)exit(1);
 if(is_file($root.'/'.$f)){readok($root.'/'.$f,$sha,10485760);$existing[$f]=$raw;}
 else{$out[$f]=$raw;$hashes[$f]='ABSENT';}
}
foreach($out as $f=>$s)if($hashes[$f]==='ABSENT'&&(file_exists($root.'/'.$f)||is_link($root.'/'.$f)))throw new RuntimeException("HEDEF VAR $f");
function put($path,$s){if(!is_dir(dirname($path))&&!mkdir(dirname($path),0700,true))exit(1);if(file_put_contents($path,$s)!==strlen($s))exit(1);}
$m='';
foreach($out as $f=>$s){
 put($b.'/candidate/'.$f,$s);if(isset($original[$f]))put($b.'/original/'.$f,$original[$f]);
 $m.=$f.'|'.$hashes[$f].'|'.hash('sha256',$s)."\n";
}
$fixtures=$existing;
foreach(array_values($map) as $topic){
 foreach(['bartin','bolu'] as $city)foreach(['tr','en'] as $lang){
  $f=$base.'data/health-layouts/'.$city.'/'.$topic.'/'.$lang.'.json';
  if(!is_file($root.'/'.$f)||filesize($root.'/'.$f)>1048576)exit(1);
  $fixtures[$f]=file_get_contents($root.'/'.$f);
 }
 $f=$base.'data/health-shared/'.$topic.'.json';
 if(!is_file($root.'/'.$f)||filesize($root.'/'.$f)>1048576)exit(1);
 $fixtures[$f]=file_get_contents($root.'/'.$f);
}
$f=$base.'data/registry.json';if(filesize($root.'/'.$f)>8388608)throw new RuntimeException('REGISTRY BOYUT');$r=json_decode(file_get_contents($root.'/'.$f),true,512,JSON_THROW_ON_ERROR);$fixtures[$f]=json_encode(['provinces'=>array_intersect_key($r['provinces'],array_flip(['zonguldak','bartin','bolu']))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);unset($r);
foreach($fixtures as $f=>$s)put($b.'/candidate/'.$f,$s);
if(count($out)>160||count($out)<140||file_put_contents($b.'/manifest.txt',$m)!==strlen($m))exit(1);
echo "R62_ADAY_OK | DOSYA=".count($out)." | MEDYA=$bytes BAYT\n";
PHP
while IFS='|' read -r f old new;do case "$f" in *.php) "$P" -l "$B/candidate/$f";;esac;done < "$B/manifest.txt"
"$P" -d display_errors=1 -d log_errors=0 <<'PHP'
<?php
$b=getenv('B').'/candidate/wp-content';
define('ABSPATH',$b);define('WP_CONTENT_DIR',$b);define('WP_PLUGIN_DIR',$b.'/plugins');define('OBJECT','OBJECT');
function add_action(...$v){}function add_filter(...$v){}function apply_filters($k,$v,...$a){return $v;}
function is_admin(){return false;}
function hmt_verified_guide_request(){return $GLOBALS['scope']??null;}
function wp_json_encode($v,$f=0){return json_encode($v,$f);}
function home_url($p='/'){return 'https://example.invalid'.$p;}function content_url($p){return home_url('/wp-content'.$p);}
function plugins_url($p,$f){return home_url('/wp-content/plugins/hmt-central-registry/'.$p);}
function trailingslashit($p){return rtrim($p,'/').'/';}
function add_query_arg($k,$v,$u){return $u.'?'.$k.'='.$v;}
function get_page_by_path($p,...$v){return(object)['ID'=>100,'post_status'=>'publish','post_password'=>''];}
function get_post($id){return(object)['ID'=>$id,'post_type'=>'page','post_status'=>'publish','post_password'=>''];}
function pll_get_post_language($id,$f){return $id===100?'tr':'en';}
function pll_get_post($id,$lang){return $lang==='tr'?100:101;}
function get_permalink($id){return home_url('/p/'.$id.'/');}
class HMT_Registry{
 public static function province($c){static $d;return ($d??=json_decode(file_get_contents(WP_PLUGIN_DIR.'/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR))['provinces'][$c]??null;}
}
require WP_PLUGIN_DIR.'/hmt-central-registry/includes/class-hmt-health-first-content.php';
$n=0;
foreach(['zonguldak','bartin','bolu'] as $c)foreach(['health','medical','pharmacies','private_clinics','psychology','opticians','hearing_aids','dentistry'] as $topic)foreach(['tr','en'] as $l){
 $s=['city'=>$c,'topic'=>$topic,'lang'=>$l,'base'=>home_url('/'.$l.'/'.$c.'/'),'root_id'=>123,'page_id'=>123];$GLOBALS['scope']=$s;
 $d=HMT_Registry_Health_First_Content::layout($s);
 if(!$d){
  echo "LAYOUT TEST KALDI $c $topic $l\n";
  $cl=new ReflectionClass('HMT_Registry_Health_First_Content');
  $base=WP_PLUGIN_DIR.'/hmt-central-registry/data/health-layouts/'.$c.'/'.$topic;
  $tr=json_decode(file_get_contents($base.'/tr.json'),true);$en=json_decode(file_get_contents($base.'/en.json'),true);
  $dm=$cl->getMethod('validate_city_districts');
  echo "ILCE_TR=".($dm->invoke(null,$tr,$topic,$c)?'OK':'HATA')." ILCE_EN=".($dm->invoke(null,$en,$topic,$c)?'OK':'HATA')."\n";
  $strip=$cl->getMethod('strip_city_district_slots');$a=$strip->invoke(null,$tr,$topic);$b=$strip->invoke(null,$en,$topic);unset($a['i18n'],$b['i18n']);
  echo "SEKIL=".($cl->getMethod('same_layout_shape')->invoke(null,$a,$b,null,$topic)?'OK':'HATA')."\n";
  exit(1);
 }
 $k=$topic==='health'?'photo':'hero';
 if(empty($d[$k]['src']))exit(1);
 $n++;
}
if($n!==48)exit(1);
echo "R62_LAYOUT_48_48_OK\n";
PHP
R="$PWD"
check(){ printf '%s  %s\n' "$1" "$2" | sha256sum -c - >/dev/null; }
fs=();olds=();news=();modes=();changed=()
while IFS='|' read -r f old new;do
 case "$f" in wp-content/plugins/hmt-central-registry/hmt-central-registry.php|wp-content/plugins/hmt-central-registry/includes/class-hmt-health-design.php|wp-content/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php|wp-content/plugins/hmt-central-registry/data/health-layouts/zonguldak/*/tr.json|wp-content/plugins/hmt-central-registry/data/health-layouts/zonguldak/*/en.json|wp-content/plugins/hmt-central-registry/assets/health-central/*/*.css|wp-content/plugins/hmt-central-registry/assets/health-central/*/motifs/*.svg|wp-content/uploads/2026/11/*.jpg|wp-content/uploads/2026/11/*.png|wp-content/uploads/2026/11/*.webp);;*) exit 1;;esac
 check "$new" "$B/candidate/$f"
 if [ "$old" = ABSENT ];then [ ! -e "$R/$f" ] && [ ! -L "$R/$f" ];mode=644
 else [ "$(readlink -f "$R/$f")" = "$R/$f" ];check "$old" "$R/$f";check "$old" "$B/original/$f";mode=$(stat -c %a "$R/$f");fi
 fs+=("$f");olds+=("$old");news+=("$new");modes+=("$mode")
done < "$B/manifest.txt"
A="$R/wp-content/plugins/hmt-central-registry/assets/health-central"
D="$R/wp-content/plugins/hmt-central-registry/data/health-layouts/zonguldak"
[ ! -e "$A" ] && [ ! -L "$A" ] && [ ! -e "$D" ] && [ ! -L "$D" ]
[ "$(readlink -f "$(dirname "$A")")" = "$(dirname "$A")" ] && [ "$(readlink -f "$(dirname "$D")")" = "$(dirname "$D")" ]
tmp=''
topics=(health medical pharmacies private_clinics psychology opticians hearing_aids dentistry)
rollback(){
 rc=$?;trap - EXIT HUP INT TERM;set +e
 [ -z "$tmp" ] || rm -f -- "$tmp"
 for ((j=${#changed[@]}-1;j>=0;j--));do
  i=${changed[$j]};f=${fs[$i]};dest="$R/$f"
  if check "${news[$i]}" "$dest" 2>/dev/null;then
   if [ "${olds[$i]}" = ABSENT ];then rm -f -- "$dest"
   else
    t=$(mktemp "$(dirname "$dest")/.hmt-r62-restore.XXXXXXXX")
    if cp "$B/original/$f" "$t" && chmod "${modes[$i]}" "$t" && check "${olds[$i]}" "$t";then mv -f "$t" "$dest";else echo "GERI_ALMA_HATASI $f";rm -f -- "$t";fi
   fi
  fi
 done
 for topic in "${topics[@]}";do rmdir "$A/$topic/motifs" "$A/$topic" "$D/$topic" 2>/dev/null || true;done
 rmdir "$A" "$D" 2>/dev/null || true
 exit "$rc"
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM
mkdir -m 755 "$A" "$D"
for topic in "${topics[@]}";do mkdir -m 755 "$A/$topic" "$A/$topic/motifs" "$D/$topic";done
n=${#fs[@]}
for ((pass=0;pass<3;pass++));do
 for ((i=0;i<n;i++));do
  f=${fs[$i]};dest="$R/$f"
  if [ "$pass" -eq 0 ];then [ "${olds[$i]}" = ABSENT ] || continue
  elif [ "$pass" -eq 1 ];then [ "${olds[$i]}" != ABSENT ] && [ "$f" != wp-content/plugins/hmt-central-registry/hmt-central-registry.php ] || continue
  else [ "$f" = wp-content/plugins/hmt-central-registry/hmt-central-registry.php ] || continue;fi
  [ "$(readlink -f "$(dirname "$dest")")" = "$(dirname "$dest")" ]
  tmp=$(mktemp "$(dirname "$dest")/.hmt-r62.XXXXXXXX")
  cp "$B/candidate/$f" "$tmp";chmod "${modes[$i]}" "$tmp";check "${news[$i]}" "$tmp"
  changed+=("$i")
  if [ "${olds[$i]}" = ABSENT ];then ln "$tmp" "$dest";rm -f -- "$tmp"
  else check "${olds[$i]}" "$dest";mv -f "$tmp" "$dest";fi
  tmp='';check "${news[$i]}" "$dest"
 done
done
trap - EXIT HUP INT TERM
echo "R62_KURULUM_OK | DOSYA=$n | YEDEK=$B"
grep -E 'class-hmt-health-|hmt-central-registry.php|data/health-layouts/zonguldak/' "$B/manifest.txt"
)
