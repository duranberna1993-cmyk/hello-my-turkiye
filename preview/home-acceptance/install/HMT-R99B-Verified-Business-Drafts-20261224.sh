#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--draft) MODE="$1";; *) echo 'Kullanim: --check veya --draft'; exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ] || exit 1
B=$(mktemp -d "$HOME/HMT-R99-BUSINESS.XXXXXXXX")
export B MODE
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||get_option('home')!=='https://hellomyturkiye.com'||get_option('siteurl')!=='https://hellomyturkiye.com')exit(1);
if(!post_type_exists('at_biz_dir')||!taxonomy_exists('at_biz_dir-category')||!taxonomy_exists('at_biz_dir-location')||!function_exists('pll_set_post_language')||!function_exists('pll_save_post_translations')||!function_exists('pll_get_term')||!get_userdata(1))exit(1);
$j=<<<'JSON'
[{"id":879,"old":"usta-doner-cilimli","name":"Usta Döner Çilimli","district":"cilimli","locality":"Çilimli","type":"donerci","address":"Ulucami Mah., Okul Sk., İbrahim Hoşver İlköğretim Okulu yanı, Çilimli, Düzce","phone":"05307720081","website":"","source":"https://kapsayici.com/firma/usta-doner-cilimli","topic":"restaurants"},{"id":802,"old":"akya-balik","name":"Akya Balık","district":"akcakoca","locality":"Akçakoca","type":"balik-restorani","address":"Yalı Mah., Bahadır Yalçın Cd., Akçakoca, Düzce","phone":"","website":"","source":"https://yandex.com.tr/maps/org/akya_balik/40574797981/","topic":"restaurants"},{"id":894,"old":"tadim-lokantasi","name":"Tadım Lokantası","district":"kaynasli","locality":"Kaynaşlı","type":"lokanta","address":"Karaçalı Mah., Bolu Cd., Kaynaşlı, Düzce","phone":"","website":"","source":"https://tr.restaurantguru.com/TADIM-lokantasi-Kaynasli","topic":"restaurants"},{"id":608,"old":"kahvalti-evi-duzce-belediye-tesisleri","name":"Kahvaltı Evi – Düzce Belediye Tesisleri","district":"duzce-merkez","locality":"Merkez","type":"kahvalti-salonu","address":"Camikebir Mah., Kamara Sk. No:70, Merkez, Düzce","phone":"","website":"","source":"https://www.google.com/maps/search/?api=1&query=Kahvalt%C4%B1%20Evi%20%E2%80%93%20D%C3%BCzce%20Belediye%20Tesisleri%20Merkez%20D%C3%BCzce&query_place_id=ChIJFYzMBQB1nUARHrY738B7XuU","topic":"restaurants"},{"id":824,"old":"teona-trattoria-restaurant","name":"Teona Trattoria Restaurant","district":"akcakoca","locality":"Akçakoca","type":"dunya-mutfagi","address":"Yalı Mah., İstanbul Cd., Ertuğrul Apt. No:100 C, Akçakoca, Düzce","phone":"05534810781","website":"https://teonatrattoria.com/","source":"https://teonatrattoria.com/iletisim","topic":"restaurants"},{"id":809,"old":"surum-fastfood","name":"Sürüm Fastfood","district":"akcakoca","locality":"Akçakoca","type":"fast-food","address":"Yalı Mah., Bahadır Yalçın Cd., Akçakoca, Düzce","phone":"","website":"","source":"https://www.google.com/maps/search/?api=1&query=S%C3%BCr%C3%BCm%20Fastfood%20Ak%C3%A7akoca%20D%C3%BCzce&query_place_id=ChIJLZOE16KznUARdYXqxyGLEWE","topic":"restaurants"},{"id":835,"old":"doner-xl-akcakoca","name":"Döner XL Akçakoca","district":"akcakoca","locality":"Akçakoca","type":"donerci","address":"Osmaniye Mah., Atatürk Cd. No:64/A, Akçakoca, Düzce","phone":"03806113808","website":"","source":"https://www.google.com/maps/search/?api=1&query=D%C3%B6ner%20XL%20Ak%C3%A7akoca%20Ak%C3%A7akoca%20D%C3%BCzce&query_place_id=ChIJp-QZ_0OznUARivjWrizuQws","topic":"restaurants"},{"id":813,"old":"the-box","name":"The Box","district":"akcakoca","locality":"Akçakoca","type":"fast-food","address":"Yalı Mah., Santral Cd., Hocaoğlu Pasajı No:10, Akçakoca, Düzce","phone":"","website":"","source":"https://www.google.com/maps/search/?api=1&query=The%20Box%20Ak%C3%A7akoca%20D%C3%BCzce&query_place_id=ChIJdZInFRSznUAR6N0NGGypx6w","topic":"restaurants"},{"id":785,"old":"emret-pide-akcakoca","name":"Emret Pide Akçakoca","district":"akcakoca","locality":"Akçakoca","type":"pideci","address":"Osmaniye Mah., Atatürk Cd., Akçakoca, Düzce","phone":"03806115858","website":"","source":"https://www.google.com/maps/search/?api=1&query=Emret%20Pide%20Ak%C3%A7akoca%20Ak%C3%A7akoca%20D%C3%BCzce&query_place_id=ChIJuaah_kmznUARjNp-Nl8SFB0","topic":"restaurants"},{"id":772,"old":"sakli-bahce","name":"Saklı Bahçe","district":"akcakoca","locality":"Akçakoca","type":"restoran","address":"Yukarı Mah., Cumhuriyet Cd. No:38, Akçakoca, Düzce","phone":"05399507092","website":"","source":"https://www.google.com/maps/search/?api=1&query=Sakl%C4%B1%20Bah%C3%A7e%20Ak%C3%A7akoca%20D%C3%BCzce&query_place_id=ChIJ-2MKtwqxnUARHH3FxPlt3cQ","topic":"restaurants"},{"id":788,"old":"karadeniz-pide-kebap-salonu","name":"Karadeniz Pide-Kebap Salonu","district":"akcakoca","locality":"Akçakoca","type":"pideci","address":"Ayazlı Mah., Şimşek Sk., Akçakoca, Düzce","phone":"","website":"","source":"https://duzceabisi.com/duzce-pideciler/","topic":"restaurants"},{"id":945,"old":"beykoy-merkez-lokantasi","name":"Beyköy Merkez Lokantası","district":"duzce-merkez","locality":"Beyköy","type":"lokanta","address":"1. Cd. No:123, Beyköy, Merkez, Düzce","phone":"","website":"","source":"https://yandex.com.tr/maps/org/beykoy_merkez_lokantasi/75446258872/","topic":"restaurants"},{"id":466,"old":"otel-duzce-surur","name":"Otel Düzce Sürur","district":"duzce-merkez","locality":"Merkez","type":"otel","address":"Kültür Mah., Mehmet Akif Cd. No:30, Merkez, Düzce","phone":"03805250323","website":"https://otelduzcesurur.com/","source":"https://otelduzcesurur.com/iletisim/","topic":"accommodation"},{"id":912,"old":"seyir-tepesi-yunusefendi","name":"Seyir Tepesi Yunusefendi","district":"golyaka","locality":"Gölyaka","type":"kahvalti-salonu","address":"Dere Mah., Yunusefendi, Gölyaka, Düzce","phone":"05368144730","website":"","source":"https://kapsayici.com/firma/seyir-tepesi-golyaka","topic":"restaurants"},{"id":640,"old":"cikolata-evim","name":"Çikolata Evim","district":"duzce-merkez","locality":"Merkez","type":"tatlici","address":"Mehmet Akif Cd. No:34/A, Merkez, Düzce","phone":"05332850381","website":"https://cikolataevim.com/pages/magazalar","source":"https://cikolataevim.com/pages/magazalar","topic":"restaurants"},{"id":1061,"old":"duzce-han-otel","name":"Düzce Han Otel","district":"duzce-merkez","locality":"Merkez","type":"otel","address":"Şerefiye Mah., Gaziantep Cd. No:10/A, Merkez, Düzce","phone":"05492293311","website":"","source":"https://duzce.ktb.gov.tr/TR-382825/basit-konaklama-turizm-isletme-belgeli-tesisler.html","topic":"accommodation"},{"id":624,"old":"duzce-gece-donercisi","name":"Düzce Gece Dönercisi","district":"duzce-merkez","locality":"Merkez","type":"donerci","address":"Aziziye Mah., Şehit Ramazan Gel Cd., Atatürk Devlet Hastanesi acil karşısı, Merkez, Düzce","phone":"05444818781","website":"","source":"https://restaurantguru.com/Duzce-Gece-Donercisi-Duzce","topic":"restaurants"},{"id":841,"old":"osmanli-mancarli-pide-evi","name":"Osmanlı Mancarlı Pide Evi","district":"akcakoca","locality":"Akçakoca","type":"pideci","address":"Yukarı Mah., Muallim Sk. No:5, Akçakoca, Düzce","phone":"","website":"","source":"https://yandex.com.tr/maps/org/osmanli_mancarli_pide_evi/39522140586/","topic":"restaurants"}]
JSON;
$rows=json_decode($j,true,512,JSON_THROW_ON_ERROR);
$catalog=json_decode(file_get_contents('wp-content/plugins/hmt-central-registry/data/business-form-data.json'),true,512,JSON_THROW_ON_ERROR);
$types=[];foreach($catalog['groups'] as $g)foreach($g['types'] as $k=>$t)if(in_array($t['topic']??'',['restaurants','accommodation'],true))$types[$k]=$t;
$ct='at_biz_dir-category';$lt='at_biz_dir-location';
$norm=static fn($s)=>preg_replace('/[^a-z0-9]/','',strtr(mb_strtolower(trim((string)$s),'UTF-8'),['ı'=>'i','i̇'=>'i','ç'=>'c','ğ'=>'g','ö'=>'o','ş'=>'s','ü'=>'u']));
$phone=static function($s){$v=preg_replace('/\D/','',(string)$s);return strlen($v)>=10?substr($v,-10):'';};
$term=static function($id,$tax){$t=get_term((int)$id,$tax);if(!$t||is_wp_error($t))throw new RuntimeException('TERIM '.$tax.' '.$id);return $t;};
$slugterm=static function($slug,$tax){$t=get_term_by('slug',$slug,$tax);if(!$t||is_wp_error($t))throw new RuntimeException('SLUG '.$slug);return $t;};
$save=static function($path,$v){$j=json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if(file_put_contents($path,$j)!==strlen($j)||!chmod($path,0600))throw new RuntimeException('YEDEK '.$path);};
$created=[];
try{
 $root=$term(13075,$lt);$enroot=$term(303880,$lt);if($root->slug!=='duzce'||$enroot->slug!=='duzce-en')throw new RuntimeException('IL_SLUG');
 if((int)$root->parent!==0||(int)$enroot->parent!==0||(int)pll_get_term($root->term_id,'en')!==(int)$enroot->term_id)throw new RuntimeException('IL_ESLESME');
 $existing=$wpdb->get_results("SELECT p.ID,p.post_title,p.post_name,p.post_status,ph.meta_value AS phone,li.meta_value AS legacy,si.meta_value AS source_id FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} ph ON ph.post_id=p.ID AND ph.meta_key='_phone' LEFT JOIN {$wpdb->postmeta} li ON li.post_id=p.ID AND li.meta_key='_hmt_import_legacy_id' LEFT JOIN {$wpdb->postmeta} si ON si.post_id=p.ID AND si.meta_key='_hmt_import_source_id' WHERE p.post_type='at_biz_dir' LIMIT 1101",ARRAY_A);
 if(!is_array($existing)||count($existing)>1100)throw new RuntimeException('HAVUZ_SINIRI');
 $plan=[];$seen=[];
 foreach($rows as $r){
  $legacy=(int)$r['id'];$topic=$r['topic'];$type=$types[$r['type']]??null;
  if(!$type||$type['topic']!==$topic||isset($seen[$legacy]))throw new RuntimeException('VERI_KIMLIK');
  $seen[$legacy]=true;
  $slug='hmt-duzce-'.($topic==='accommodation'?'stay':'restaurants').'-'.$legacy;
  $source='81-'.$topic.'-legacy-'.$legacy;
  foreach($existing as $e){
   $pn=$phone($r['phone']);$ep=$phone($e['phone']);
   if((int)$e['legacy']===$legacy||$e['source_id']===$source||in_array($e['post_name'],[$slug,$slug.'-en'],true)||$norm($e['post_title'])===$norm($r['name'])||($pn!==''&&$ep===$pn))
    throw new RuntimeException('MEVCUT_ADAY '.$legacy.' '.$e['ID'].' '.$e['post_title']);
  }
  $district=$slugterm($r['district'],$lt);$endent=$term(pll_get_term($district->term_id,'en'),$lt);
  if((int)$district->parent!==(int)$root->term_id||(int)$endent->parent!==(int)$enroot->term_id||(int)pll_get_term($endent->term_id,'tr')!==(int)$district->term_id)throw new RuntimeException('ILCE_ESLESME '.$r['district']);
  $langs=[];
  foreach(['tr','en'] as $l){
   $c=$term($type[$l.'_id'],$ct);
   if($c->slug!==$type[$l.'_slug'])throw new RuntimeException('KATEGORI_ESLESME '.$r['type']);
   $parent=$term($c->parent,$ct);$expected=$topic==='accommodation'?($l==='tr'?301364:301369):($l==='tr'?301353:301358);if((int)$parent->term_id!==$expected)throw new RuntimeException('KONU_KATEGORI');$cats=[(int)$c->term_id,(int)$parent->term_id];
   if(count($cats)>6||count($cats)<2)throw new RuntimeException('KATEGORI_ZINCIRI '.$r['type']);
   $locs=$l==='tr'?[(int)$root->term_id,(int)$district->term_id]:[(int)$enroot->term_id,(int)$endent->term_id];
   $langs[$l]=['slug'=>$slug.($l==='en'?'-en':''),'label'=>$type[$l],'cats'=>$cats,'locs'=>$locs];
  }
  $r['source_id']=$source;$r['langs']=$langs;
  $r['old_path']='/'.($topic==='accommodation'?'konaklama':'mekanlar').'/'.$r['old'].'/';
  $plan[]=$r;
  echo 'ADAY '.$legacy.' | '.$r['name'].' | '.$r['locality'].' | '.$type['tr'].' | '.($r['phone']===''?'TEL_BOS':'TEL_OK').' | TR='.implode(',',$langs['tr']['cats']).'/'.implode(',',$langs['tr']['locs']).' | EN='.implode(',',$langs['en']['cats']).'/'.implode(',',$langs['en']['locs'])."\n";
 }
 foreach([10909,10910,10675,10676] as $id){
  $p=get_post($id);if(!$p||$p->post_type!=='at_biz_dir'||$p->post_author!=='1'&&(int)$p->post_author!==1)throw new RuntimeException('ORNEK');
  $c=wp_get_object_terms($id,$ct,['fields'=>'ids']);$l=wp_get_object_terms($id,$lt,['fields'=>'ids']);
  if(is_wp_error($c)||is_wp_error($l))throw new RuntimeException('ORNEK_TERIM');
  echo 'ORNEK '.$id.' | CAT='.implode(',',$c).' | LOC='.implode(',',$l).' | META='.implode(',',array_keys(get_post_meta($id)))."\n";
 }
 if((int)get_post_meta(10910,'_hmt_listing_translation_source',true)!==10909||(int)get_post_meta(10676,'_hmt_listing_translation_source',true)!==10675)throw new RuntimeException('CEVIRI_KAYNAK');
 $save(getenv('B').'/plan.json',$plan);
 echo 'R99_CHECK_OK | ISLETME='.count($plan).' | TR_EN='.(2*count($plan)).' | YEDEK='.getenv('B')."\n";
 if(getenv('MODE')!=='--draft'){echo "CANLIYA_YAZILMADI\n";exit;}
 foreach($plan as $r){
  $pair=[];
  foreach(['tr','en'] as $l){
   $v=$r['langs'][$l];
   $content=$l==='tr'
      ? $r['name'].', Düzce / '.$r['locality'].' bölgesinde yer alan bir '.$v['label'].' işletmesidir. Adres bilgisi rehberde yer almaktadır.'
      : $r['name'].' is a '.$v['label'].' in '.$r['locality'].', Düzce. The directory provides its location.';
   $meta=['_hmt_import_source_id'=>$r['source_id'],'_hmt_import_legacy_id'=>(string)$r['id'],'_hmt_import_locality'=>$r['locality'],'_hmt_import_legacy_category'=>$r['langs']['tr']['label'],'_hmt_import_activity'=>'unconfirmed','_hmt_verification_source'=>$r['source'],'_hmt_verification_date'=>'2026-12-24','_address'=>$r['address']];
   if($r['phone']!=='')$meta['_phone']=$r['phone'];
   if($r['website']!=='')$meta['_website']=$r['website'];
   if($l==='en')$meta=['_hmt_listing_translation_source'=>(string)$pair['tr']];
   $id=wp_insert_post(wp_slash(['post_type'=>'at_biz_dir','post_status'=>'draft','post_title'=>$r['name'],'post_name'=>$v['slug'],'post_content'=>$content,'post_author'=>1,'comment_status'=>'closed','ping_status'=>'closed','meta_input'=>$meta]),true);
   if(is_wp_error($id)||!$id)throw new RuntimeException('TASLAK '.$r['id'].' '.$l);
   $created[]=(int)$id;$save(getenv('B').'/created.json',$created);$pair[$l]=(int)$id;
   pll_set_post_language($id,$l);
   foreach([$ct=>$v['cats'],$lt=>$v['locs']] as $tax=>$terms){$set=wp_set_object_terms($id,$terms,$tax,false);if(is_wp_error($set))throw new RuntimeException('TERIM_YAZMA '.$id);}
  }
  pll_save_post_translations($pair);
  if((int)get_post_meta($pair['en'],'_hmt_listing_translation_source',true)!==$pair['tr'])throw new RuntimeException('CEVIRI_KAYNAK_YAZMA');
  foreach($pair as $l=>$id){
   if(get_post_status($id)!=='draft'||pll_get_post_language($id)!==$l||(int)pll_get_post($id,$l==='tr'?'en':'tr')!==$pair[$l==='tr'?'en':'tr']||get_post_field('post_name',$id)!==$r['langs'][$l]['slug'])throw new RuntimeException('TASLAK_KONTROL '.$id);
  }
  echo 'TASLAK '.$r['id'].' | TR='.$pair['tr'].' | EN='.$pair['en']."\n";
  $manifest[]=['legacy'=>$r['id'],'old_path'=>$r['old_path'],'pair'=>$pair,'slug'=>$r['langs']['tr']['slug']];
  $save(getenv('B').'/manifest.json',$manifest);
 }
 echo 'R99_DRAFT_OK | ISLETME='.count($plan).' | TASLAK='.count($created).' | YEDEK='.getenv('B')."\n";
}catch(Throwable $e){echo 'DURDURULDU | '.$e->getMessage().' | OLUSAN_TASLAK='.implode(',',$created).' | YEDEK='.getenv('B')."\n";exit(1);}
PHP
