<?php
define('ABSPATH','/');
function add_action(...$args) {}
function home_url($path){return 'https://hellomyturkiye.com/hmt-test'.$path;}
function site_url($path){return home_url($path);}
function wp_parse_url($url){return parse_url($url);}
function wp_strip_all_tags($s,$remove=false){return strip_tags($s);}
function wp_check_invalid_utf8($s,$strip=false){return $s;}
function sanitize_title($s){return strtolower($s);}
function sanitize_key($s){return strtolower(preg_replace('/[^a-z0-9_-]/','',$s));}
function get_option($key,$fallback){return $fallback;}
function current_time($mode){return '20261126';}
function post_type_exists($pt){return true;}
function taxonomy_exists($term){return true;}
function is_wp_error($e){return false;}
function get_term($id,$tax){
    $slugs=array(301728=>'zonguldak',301353=>'restoranlar');
    return isset($slugs[$id]) ? (object)array('taxonomy'=>$tax,'slug'=>$slugs[$id],'parent'=>$id===301353?301336:0) : null;
}
function get_term_by($type,$value,$taxonomy){
    return $value==='karadeniz-eregli'?(object)array('term_id'=>1001,'parent'=>301728):null;
}
function get_post($id){return (object)array('post_type'=>'at_biz_dir','post_status'=>'publish','post_password'=>'','post_title'=>'Case '.$id);}
function wp_get_object_terms($id,$tax,$args){return $tax==='at_biz_dir-category'?array(301353):array($id%2===0?1001:1002);}
function get_ancestors($id,$tax,$kind){return array(301728);}
class WP_Query {
    public $posts;
    public static $size=100;
    public function __construct($args){
        $start=(($args['paged']??1)-1)*100+1;
        $this->posts=$start<=self::$size?range($start,min(self::$size,$start+99)):array();
    }
}
class HMTB_Planner {
    const TOPICS=array('restoranlar');
    public static function group_with_live_bookings($saved,$city,$topic,$position){
        return $position==='top'?array(
            array('id'=>WP_Query::$size,'type'=>'sponsor','verified'=>true,'start'=>'20261101','end'=>'20261130'),
            array('id'=>WP_Query::$size-2,'type'=>'monthly','verified'=>true,'start'=>'20261001','end'=>'20261125')
        ):false;
    }
}
require '/fixture/hmt-asistan-veri-koprusu.php';
$dir=new ReflectionMethod('HMT_Assistant_Bridge_015','pilot_directory');
$dir->setAccessible(true);
function check($ok,$name){if(!$ok){echo 'FAIL '.$name.PHP_EOL;exit(1);}echo 'PASS '.$name.PHP_EOL;}
foreach(array(100,1000) as $n){
    WP_Query::$size=$n;
    $r=$dir->invoke(null,'zonguldak','restaurants','tr',true,'karadeniz-eregli');
    check($r['status']==='server_ranked' && array_column($r['listings'],'id')===array($n,2,4,6,8),'late sponsor, district and five records '.$n);
}
$r=$dir->invoke(null,'zonguldak','restaurants','tr',true,'invalid');
check($r['status']==='unverified_district' && !$r['listings'],'unverified district fails closed');
$r=$dir->invoke(null,'zonguldak','restaurants','tr');
check(count($r['listings'])===20 && !isset($r['listings'][0]['placement']),'legacy directory compatibility');
$known='<a rel="sponsored nofollow" href="<?php echo esc_url(\'https://www.bilet.com/?referrer=fixture\'); ?>">Tickets</a>';
check(HMT_Assistant_Affiliates::core_bus_url($known)==='https://www.bilet.com/?referrer=fixture','existing tracking preserved');
check(HMT_Assistant_Affiliates::core_bus_url(str_replace('www.bilet.com','example.test',$known))===null,'reject unverified affiliate origin');
