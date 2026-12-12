<?php
// Staging-only, operator CLI; reuses existing Directorist and Polylang. No plugin install.
if (PHP_SAPI !== 'cli') exit(2);
$mode=$argv[1]??'--check';
$root='/home/hellomyt/public_html/hmt-test';
$site='https://staging.hellomyturkiye.com';
$ids=[572,573,575,577,580,581,582,583,584,586,587,588,589,590,591,592,593,594,595,596,598,599,600,601,602,604,605,606,607,625,626,630,632,633,634,635,636,637,638,640,642,644,764,765,766,767,768,769,770,771,772,773,774,775,776,777,778,779,780,781,782,783,784,785,786,787,788,789,790,791,792,793,794,795,796,797,798,799,800,801,802,803,804,805,806,807,808,809,810,811,812,813,814,815,816,817,818,819,820,821,822,823,824,825,826,827,828,829,830,831,832,833,834,835,836,837,838,839,840,841,842,843,844,845,846,847,848,849,850,851,852,853,854,855,856,857,858,859,860,861,862,863,864,865,866,867,868,869,870,871,872,873,874,875,876,877,878,879,880,881,882,883,884,885,887,888,889,890,891,892,893,895,896,897,898,899,900,902,903,904,905,906,907,908,909,910,911,912,913,914,915,916,917,918,919,920,921,922,923,924,925,926,927,928,929,930,931,932,933,934,935,936,937,938,939,940,941,942,943,944,945,946,947,948];
function need($b,$m){if(!$b)throw new RuntimeException($m);}
function norm($s){return strtolower(remove_accents(strtr(trim((string)$s),['İ'=>'I','ı'=>'i'])));}
function val($id,$keys){foreach($keys as $key){$v=get_post_meta($id,$key,true);if(is_scalar($v)&&trim((string)$v)!=='')return trim((string)$v);}return '';}
function good($x,$m){need(!is_wp_error($x)&&$x!==false&&$x!==0,$m);return $x;}
function term_pair($id,$tax,$parent=null){
 $t=get_term($id,$tax);need($t&&!is_wp_error($t)&&pll_get_term_language($id,'slug')==='tr','TR term invalid '.$id);
 $en=(int)pll_get_term($id,'en');$e=get_term($en,$tax);
 need($en&&$e&&!is_wp_error($e)&&pll_get_term_language($en,'slug')==='en'&&(int)pll_get_term($en,'tr')===$id,'EN term invalid '.$id);
 if($parent!==null)need((int)$t->parent===$parent['tr']&&(int)$e->parent===$parent['en'],'District parent mismatch '.$id);
 return ['tr'=>$id,'en'=>$en];
}
function image_id($id,$site){
 $raw=[get_post_thumbnail_id($id)];
 foreach(['foto','fotograf','fotograf_id','gorsel','gorsel_id','resim','image','image_id','hmt_foto','hmt_fotograf','hmt_gorsel','hmt_resim','_listing_prv_img'] as $k)$raw[]=get_post_meta($id,$k,true);
 foreach($raw as $v){
   if(is_array($v))$v=$v['ID']??$v['id']??$v['url']??null;
   if(!is_scalar($v)||!$v)continue;
   $n=ctype_digit((string)$v)?(int)$v:0;
   if(!$n && is_string($v) && preg_match('~^https://(?:staging\.)?hellomyturkiye\.com/wp-content/uploads/~i',$v)){
     $u=preg_replace('~^https://(?:staging\.)?hellomyturkiye\.com~i',$site,$v);
     $n=(int)attachment_url_to_postid($u);
   }
   if($n && wp_attachment_is_image($n))return $n;
 }
 $a=get_posts(['post_type'=>'attachment','post_status'=>'inherit','post_parent'=>$id,'post_mime_type'=>'image','posts_per_page'=>2,'fields'=>'ids','suppress_filters'=>true]);
 return count($a)===1&&wp_attachment_is_image($a[0])?(int)$a[0]:0;
}
$created=[];$journal=null;
try{
 need(in_array($mode,['--check','--apply'],true)&&realpath($root)===$root,'Staging path/mode');
 $_SERVER['HTTP_HOST']=$_SERVER['SERVER_NAME']='staging.hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']=443;$_SERVER['REQUEST_METHOD']='GET';$_SERVER['REQUEST_URI']='/';
 define('WP_USE_THEMES',false);require $root.'/wp-load.php';global $wpdb;
 need(DB_NAME==='hellomyt_hmttest'&&$wpdb->prefix==='wpjm_'&&rtrim(get_option('home'),'/')===$site&&rtrim(get_option('siteurl'),'/')===$site&&(string)get_option('blog_public')==='0','Staging identity/noindex');
 foreach(['pll_get_term','pll_get_term_language','pll_get_post','pll_get_post_language','pll_set_post_language','pll_save_post_translations'] as $fn)need(function_exists($fn),'Missing '.$fn);
 need(class_exists('HMT_Directorist_Topic_Bridge_100')&&class_exists('HMT_Zonguldak_Listing_Tier_300'),'Existing bridge unavailable');
 $city=term_pair(13075,'at_biz_dir-location');need(get_term($city['tr'])->slug==='duzce','City term mismatch');
 $cat=get_terms(['taxonomy'=>'at_biz_dir-category','slug'=>'restoranlar','lang'=>'tr','hide_empty'=>false]);need(is_array($cat)&&count($cat)===1,'Restaurant category missing/ambiguous');$cat=term_pair((int)$cat[0]->term_id,'at_biz_dir-category');
 $districts=['merkez'=>13091,'akcakoca'=>13077,'golyaka'=>13083,'kaynasli'=>13087,'yigilca'=>13089,'cumayeri'=>13079,'cilimli'=>13081,'gumusova'=>13085];
 $pairs=[];foreach($districts as $key=>$id)$pairs[$key]=term_pair($id,'at_biz_dir-location',$city);
 $locs=array_merge(array_values($city),...array_values(array_map('array_values',$pairs)));
 $existing=$wpdb->get_results("SELECT ID,post_title,post_name FROM {$wpdb->posts} WHERE post_type='at_biz_dir'",ARRAY_A);
 need(is_array($existing)&&!$wpdb->last_error,'Directory read failed');
 $existingNames=[];$existingSource=[];
 foreach($existing as $e){
   $id=(int)$e['ID'];$terms=wp_get_object_terms($id,'at_biz_dir-location',['fields'=>'ids']);need(!is_wp_error($terms),'Existing term read failed');
   if(!$terms||array_intersect($locs,$terms))$existingNames[norm($e['post_title'])]=true;
   $s=get_post_meta($id,'_hmt_import_source_id',true);if($s)$existingSource[$s]=true;
 }
 $rows=[];$seen=[];
 foreach($ids as $id){
   $p=get_post($id);if(!$p||$p->post_type!=='mekanlar'||$p->post_status!=='publish')continue;
   $address=val($id,['adres','hmt_adres','_address','address']);
   if(!preg_match('/\bduzce\b/',norm($address))||preg_match('/\bbolu\b/',norm($address)))continue;
   $district=norm(val($id,['ilce','hmt_ilce','district','_district']));
   $district=preg_replace('/^duzce\s+/','',$district);
   if(in_array($district,['beykoy','konuralp','duzce','duzce merkez'],true))$district='merkez';
   if(!isset($pairs[$district]))continue;
   $name=html_entity_decode($p->post_title,ENT_QUOTES|ENT_HTML5,'UTF-8');$key=norm($name);
   $sid='81-restaurants-legacy-'.$id;
   if(!$key||isset($seen[$key])||isset($existingNames[$key])||isset($existingSource[$sid]))continue;
   $seen[$key]=true;
   $rows[]=['legacy'=>$id,'title'=>$name,'sid'=>$sid,'district'=>$district,'address'=>$address,'phone'=>val($id,['telefon','hmt_telefon','tel','phone','_phone']),'media'=>image_id($id,$site)];
 }
 usort($rows,static fn($a,$b)=>(($b['media']>0)<=>($a['media']>0))?:($a['legacy']<=>$b['legacy']));
 $rows=array_slice($rows,0,50);need(count($rows)===50,'Fewer than 50 eligible original records; no changes made');
 $photoCount=count(array_filter($rows,static fn($r)=>$r['media']>0));
 echo "READY: 50 existing restaurants; ".$photoCount." original media matches; no new research\n";
 if($mode==='--check'){echo wp_json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;exit;}
 // Operator supplies the existing authorized staging administrator ID.
 $author=(int)($argv[2]??0);$u=get_user_by('id',$author);$type=get_post_type_object('at_biz_dir');
 need($u&&$type&&user_can($u,'manage_options')&&user_can($u,$type->cap->publish_posts)&&user_can($u,$type->cap->create_posts),'Authorized administrator required');
 wp_set_current_user($author);need(get_current_user_id()===$author,'Actor context');
 $journal='/home/hellomyt/HMT-DUZCE-RESTAURANT-50-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
 $lock=fopen('/home/hellomyt/HMT-DUZCE-RESTAURANT-50.lock','c');need($lock&&flock($lock,LOCK_EX|LOCK_NB),'Import already running');
 $write=static function()use(&$created,$journal){$tmp=$journal.'.tmp';need(file_put_contents($tmp,json_encode($created,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),LOCK_EX)!==false,'Journal write');chmod($tmp,0600);need(rename($tmp,$journal),'Journal rename');};
 $write();
 foreach($rows as $r){
   // Re-check existing source identity under the import lock.
   $already=$wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_hmt_import_source_id' AND meta_value=%s LIMIT 1",$r['sid']));
   need(!$already&&!$wpdb->last_error,'Source already imported '.$r['sid']);
   $pair=[];
   foreach(['tr','en'] as $lang){
     $slug='hmt-duzce-rest-legacy-'.$r['legacy'].($lang==='en'?'-en':'');
     need(!$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='at_biz_dir' AND post_name=%s LIMIT 1",$slug))&&!$wpdb->last_error,'Existing slug '.$slug);
     $id=(int)good(wp_insert_post(['post_type'=>'at_biz_dir','post_status'=>'draft','post_author'=>$author,'post_title'=>$r['title'],'post_name'=>$slug,'comment_status'=>'closed','ping_status'=>'closed'],true),'Create '.$slug);
     $created[]=['id'=>$id,'slug'=>$slug,'legacy'=>$r['legacy']];$write();$pair[$lang]=$id;
     pll_set_post_language($id,$lang);
     good(wp_set_object_terms($id,[$city[$lang],$pairs[$r['district']][$lang]],'at_biz_dir-location',false),'Location');
     good(wp_set_object_terms($id,[$cat[$lang]],'at_biz_dir-category',false),'Category');
     if($lang==='tr'){
       good(add_post_meta($id,'_hmt_import_source_id',$r['sid'],true),'Source ID');
       update_post_meta($id,'_hmt_import_locality',$r['district']);update_post_meta($id,'_address',$r['address']);
       if($r['phone']!=='')update_post_meta($id,'_phone',$r['phone']);
       if($r['media']){set_post_thumbnail($id,$r['media']);update_post_meta($id,'_listing_prv_img',$r['media']);}
     }
   }
   pll_save_post_translations($pair);
   need((int)pll_get_post($pair['tr'],'en')===$pair['en']&&(int)pll_get_post($pair['en'],'tr')===$pair['tr'],'Translation pair');
   foreach($pair as $lang=>$id){
     good(wp_update_post(['ID'=>$id,'post_status'=>'publish'],true),'Publish '.$id);
     need(get_post_status($id)==='publish'&&pll_get_post_language($id,'slug')===$lang,'Publish/language mismatch');
   }
   good(add_post_meta($pair['en'],'_hmt_listing_translation_source',$pair['tr'],true),'Alias lock');
   need((int)get_post_meta($pair['en'],'_hmt_listing_translation_source',true)===$pair['tr'],'Alias verification');
   foreach(['tr','en'] as $lang)need(HMT_Zonguldak_Listing_Tier_300::status_for_listing($pair['tr'],'restaurants',$lang)['model']==='basic','Unexpected commercial entitlement');
 }
 $provider=HMT_Directorist_Topic_Bridge_100::shared_restaurant_rows('duzce');
 $actual=array_map('intval',array_column($provider,'listing_id'));
 foreach($created as $i=>$e)if($i%2===0)need(in_array($e['id'],$actual,true),'Primary not in provider '.$e['id']);
 echo "PASS: 50 TR primary + 50 EN aliases; ".$photoCount." original image candidates. Journal: ".$journal.PHP_EOL;
}catch(Throwable $e){
 // Roll back only this invocation's newly created records; no existing posts or terms removed.
 foreach(array_reverse($created) as $r){
   $p=get_post($r['id']);
   if($p&&$p->post_type==='at_biz_dir'&&$p->post_name===$r['slug']&&!get_post_meta($p->ID,'_hmt_claim_verified_user_id',true)){
     if(!wp_delete_post($p->ID,true))fwrite(STDERR,'Rollback review: '.$p->ID.PHP_EOL);
   }else if($p)fwrite(STDERR,'Rollback manual review: '.$p->ID.PHP_EOL);
 }
 fwrite(STDERR,'STOP: '.$e->getMessage().PHP_EOL);exit(1);
}
