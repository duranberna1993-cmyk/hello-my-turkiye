<?php
define('HMT_HOME_FIXTURE_ONLY',true);
require __DIR__.'/home-render-test.php';
function apply_filters($key,$value){return $value;}
$scope['province']['homepage']['district_details']=[['name'=>'North','destination'=>'Original address']];
$en=page_html('en');
save_home('texts',['slogan'=>'Original slogan','intro'=>'Lead','story_extra-1_title'=>'Original title',
    'story_extra-2_title'=>'Second',
    'faqs_0_q'=>'Question','faqs_0_a'=>'Answer','routes_0_title'=>'Route','routes_0_body'=>'Details','routes_0_destination'=>'North']);
save_home('texts',['story_extra-8_title'=>'More']);
save_home('texts',['story_extra-9_title'=>'Last']);
save_home('images',['story_extra-1_image'=>11,'story_extra-8_image'=>88]);
$original=page_html('tr');
$patch=['hero_title'=>'Custom & Home','story_default_kicker'=>'DefaultBadge','story_extra-1_kicker'=>'LocalBadge',
    'story_extra-8_kicker'=>'PhotoBadge','story_extra-9_kicker'=>'PlainBadge','intro_detail'=>'DetailCopy',
    'faq_kicker'=>'QuestionsBadge','faq_title'=>'QuestionsTitle','faq_sub'=>'QuestionsSub'];
save_home('texts',$patch+['districts_title'=>'AreaTitle','districts_sub'=>'AreaSub','district_title_'.md5('North')=>'AreaName',
    'routes_heading'=>'RoutesTitle','travel_heading'=>'TravelTitle','guides_kicker'=>'GuidesBadge',
    'guides_title'=>'GuidesTitle','guides_intro'=>'GuidesIntro','guides_ribbon'=>'GuidesRibbon']);
$tr=page_html('tr');
foreach(array_merge(array_values($patch),['Original title','Original slogan','11.webp','88.webp']) as $value)
    verify(str_contains($tr,esc_html($value)),$value);
verify(page_html('en')===$en && !hmth_local_fields('other','tr'),'city and locale isolation');
save_home('texts',['hero_title'=>'English title','story_extra-1_title'=>'Story','story_extra-1_kicker'=>'English badge'],[],'en');
$english=page_html('en');
verify(str_contains($english,'English title') && str_contains($english,'English badge') && page_html('tr')===$tr,'English save');
$prov=hmth_scope()['province'];
$dir=dirname(__DIR__,3).'/plugins/';
$core=$dir.'hmt-central-core/modules/integrated-pilot/includes/';
require $core.'class-hmt-zonguldak-guide.php';
ob_start();
HMT_IP_Zonguldak_Guide::districts('tr',[],'sample',$prov);
HMT_IP_Zonguldak_Guide::routes('tr',false,'sample',$prov);
$out=ob_get_clean();
foreach(['AreaTitle','AreaSub','AreaName','RoutesTitle'] as $v) verify(str_contains($out,$v),$v);
require $dir.'hmt-central-registry/includes/class-hmt-guide-navigation.php';
$render=new ReflectionMethod(HMT_Registry_Guide_Navigation::class,'render');
$args=['hmtip-topics','sample','tr','',['key'=>['label'=>['tr'=>'Menu'],'svg'=>'','tr'=>'Copy']],['key'=>'https://example.invalid/'],[]];
$old=$render->invokeArgs(null,$args);
$args[]=$prov['homepage']['local_fields'];
$new=$render->invokeArgs(null,$args);
foreach(['GuidesBadge','GuidesTitle','GuidesIntro','GuidesRibbon'] as $v) verify(str_contains($new,$v),$v);
verify(strstr($old,'<nav')===strstr($new,'<nav'),'menu preserved');
save_home('texts',array_fill_keys(array_keys($patch),''));
verify(page_html('tr')===$original,'clear restores defaults');
class HMT_Central_Core {static function staging_base_path(){return '';}}
function sanitize_file_name($s){return $s;}
function plugins_url($s){return $s;}
require $core.'motion-city.php';
ob_start();
HMT_IP_Motion_City::editorial_and_ad_slots('sample','tr');
verify(str_contains(ob_get_clean(),'TravelTitle'),'travel heading');
echo "OK shared home titles TR/EN\n";
