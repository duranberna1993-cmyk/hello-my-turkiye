#!/usr/bin/env bash
set -euo pipefail
umask 077
ROOT=/home/hellomyt/public_html/hmt-test
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
P="$ROOT/wp-content/plugins"
cd "$ROOT"
exec 9>"$HOME/.hmt-places-r1-install.lock"
flock -n 9 || { echo 'Baska HMT kurulum islemi var'; exit 1; }
"$PHP" <<'PHP'
<?php
define('SHORTINIT',true);
$_SERVER['HTTP_HOST']='staging.hellomyturkiye.com'; $_SERVER['HTTPS']='on'; $_SERVER['SERVER_PORT']='443';
require getcwd().'/wp-load.php';
global $wpdb;
if(DB_NAME!=='hellomyt_hmttest'||$wpdb->prefix!=='wpjm_') exit(1);
foreach(['home','siteurl','blog_public'] as $key) {
 $val=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$key));
 if($val!==($key==='blog_public'?'0':'https://staging.hellomyturkiye.com')) exit(2);
}
echo "STAGING OK\n";
PHP
D=$(mktemp -d "$HOME/HMT-PLACES-R3.XXXXXXXX")
export D P
printf 'YEDEK: %s\n' "$D"
cat > "$D/places-card-management.php" <<'HMT_PCM_SOURCE'
<?php
/** Shared Places card management. Existing JSON, text and media stores remain authoritative. */
if (!defined('ABSPATH')) exit;

function hmt_pcm_enabled($city) {
    return is_string($city) && $city !== 'zonguldak' && class_exists('HMT_Registry')
        && class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path() !== null
        && function_exists('hmt_dc_renderer_mode') && hmt_dc_renderer_mode($city,'places') === 'shared'
        && !empty(HMT_Registry::province($city)['shared_guide'])
        && HMT_Registry::verified_page_id($city,'tr') > 0 && HMT_Registry::translation_id($city,'tr') > 0
        && !empty(hmt_places_shared_data($city)['records']);
}
function hmt_pcm_store() { $s=get_option('hmt_dc_text_overrides',array()); return is_array($s)?$s:array(); }
function hmt_pcm_card($city,$id) { $s=hmt_pcm_store(); $v=$s[$city]['places']['cards'][$id]??array(); return is_array($v)?$v:array(); }
function hmt_pcm_categories() {
    $base=array('nature'=>array('Doğa','Nature'),'waterfall'=>array('Şelale','Waterfall'),'cave'=>array('Mağara','Cave'),'beach'=>array('Plaj','Beach'),'coast'=>array('Sahil','Coast'),'museum'=>array('Müze','Museum'),'history'=>array('Tarih','History'),'ancient'=>array('Antik kent','Ancient city'),'plateau'=>array('Yayla','Plateau'),'lake'=>array('Göl','Lake'),'canyon'=>array('Kanyon','Canyon'),'park'=>array('Tabiat parkı','Nature park'),'culture'=>array('Kültür','Culture'),'other'=>array('Diğer','Other'));
    $tr=hmt_places_common_texts('tr')['categories']??array(); $en=hmt_places_common_texts('en')['categories']??array();
    foreach($tr as $k=>$v) if(is_string($v)) $base[$k]=array($v,(string)($en[$k]??$v));
    $extra=get_option('hmt_places_category_labels',array());
    foreach((array)$extra as $k=>$v) if(!isset($base[$k]) && is_array($v) && !empty($v[0]) && !empty($v[1])) $base[$k]=$v;
    return $base;
}
function hmt_pcm_districts($city) {
    $out=array(); foreach((array)(HMT_Registry::province($city)['districts']??array()) as $d) if(is_string($d)&&trim($d)!=='') $out[$d]=$d;
    return $out;
}
function hmt_pcm_url($v) {
    if(!is_string($v)) return false; $v=trim($v); if($v==='') return '';
    $p=wp_parse_url($v); if(!is_array($p)||!in_array(strtolower($p['scheme']??''),array('https','http'),true)||empty($p['host'])||isset($p['user'])||isset($p['pass'])||!filter_var($v,FILTER_VALIDATE_URL)) return false;
    $u=esc_url_raw($v,array('http','https')); return $u!==''?$u:false;
}
function hmt_pcm_map($v) {
    if(!is_string($v)) return false; $v=trim($v); if($v==='') return '';
    if(preg_match('/^(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)$/D',$v,$m)) {
        if(abs((float)$m[1])>90||abs((float)$m[2])>180) return false;
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($m[1].','.$m[2]);
    }
    return hmt_pcm_url($v);
}
/** Custom cards are stored alongside existing per-card text overrides. */
function hmt_pcm_records($city,$lang,$base,$include_hidden=false) {
    if(!hmt_pcm_enabled($city)) return $base;
    $s=hmt_pcm_store(); $over=(array)($s[$city]['places']['cards']??array()); $rows=array(); $seen=array();
    foreach($base as $i=>$r) { $id=(string)($r['id']??''); if($id===''||isset($seen[$id])) continue; $seen[$id]=true; $rows[$id]=$r+array('_pcm_order'=>($i+1)*10); }
    foreach($over as $id=>$v) {
        if(isset($seen[$id])||empty($v['added'])||!preg_match('/^HMT-POI-[a-f0-9-]{36}$/D',$id)) continue;
        $rows[$id]=array('id'=>$id,'name'=>(string)($v['tr']['name']??''),'description'=>'','category'=>'other','district'=>'','image_id'=>0,'image_file'=>'','_pcm_order'=>(count($rows)+1)*10);
    }
    $i=0;
    foreach($rows as $id=>&$r) {
        $v=is_array($over[$id]??null)?$over[$id]:array(); $common=is_array($v['common']??null)?$v['common']:array();
        foreach(array('district','category','admission_url') as $k) if(array_key_exists($k,$common)) $r[$k]=$common[$k];
        $r['_pcm_map']=(string)($common['map']??''); $r['_pcm_links']=(array)($common['links']??array());
        $r['_pcm_buttons']=array_merge(array('official'=>true,'map'=>true,'add'=>true,'share'=>true,'extra'=>true),(array)($common['buttons']??array()));
        $r['_pcm_order']=(int)($common['order']??$r['_pcm_order']); $r['_pcm_hidden']=!empty($common['hidden']); $r['_pcm_index']=$i++;
    } unset($r);
    uasort($rows,static function($a,$b){return ($a['_pcm_order']<=>$b['_pcm_order'])?:($a['_pcm_index']<=>$b['_pcm_index']);});
    if(!$include_hidden) $rows=array_filter($rows,static function($r){return empty($r['_pcm_hidden']);});
    return array_values($rows);
}
/** Supply added records to the existing media panel too. Original records are never replaced. */
function hmt_pcm_payload($city,$data) {
    if(!hmt_pcm_enabled($city)||!is_array($data)) return $data;
    $s=hmt_pcm_store(); $seen=array(); foreach((array)($data['records']??array()) as $r) $seen[$r['id']??'']=true;
    foreach((array)($s[$city]['places']['cards']??array()) as $id=>$v) if(!isset($seen[$id])&&!empty($v['added'])&&preg_match('/^HMT-POI-[a-f0-9-]{36}$/D',$id)) {
        $c=$v['common']??array(); $data['records'][]=array('id'=>$id,'name'=>$v['tr']['name']??$id,'description_tr'=>$v['tr']['description']??'','description_en'=>$v['en']['description']??'','district'=>$c['district']??'','category'=>$c['category']??'other');
    }
    return $data;
}
function hmt_pcm_nonce_action($city,$id,$card,$mid) { return 'hmt_pcm|'.$city.'|'.$id.'|'.hash('sha256',serialize(array($card,$mid))); }
function hmt_pcm_purge($city) {
    if(function_exists('hmt_dc_cm_purge')) hmt_dc_cm_purge($city,'places');
    foreach(array('tr','en') as $lang) {
        $root=HMT_Registry::verified_page_id($city,$lang); if($root) do_action('litespeed_purge_url',add_query_arg('hmt_konu','places',get_permalink($root)));
        $id=hmt_dc_topic_page_id($city,'places',$lang); if($id) do_action('litespeed_purge_url',get_permalink($id));
    }
}
function hmt_pcm_notice($ok,$msg) { return array('type'=>$ok?'success':'error','text'=>$msg); }
function hmt_pcm_save($city) {
    $err=hmt_pcm_notice(false,'Kart kaydedilemedi. Alanları ve güncel kayıt sürümünü kontrol edin.');
    if(!current_user_can('manage_options')||!hmt_pcm_enabled($city)||hmt_dc_cm_selected_tab()!=='texts'||($_POST['city']??'')!==$city) return $err;
    $op=$_POST['pcm_op']??''; if(!is_string($op)) return $err;
    if($op==='category') {
        check_admin_referer('hmt_pcm_category|'.$city,'hmt_dc_cm_nonce');
        if(!is_string($_POST['cat_tr']??null)||!is_string($_POST['cat_en']??null)) return $err;
        $tr=sanitize_text_field(wp_unslash($_POST['cat_tr'])); $en=sanitize_text_field(wp_unslash($_POST['cat_en']));
        $key=sanitize_title($tr); if(!$tr||!$en||!preg_match('/^[a-z0-9-]+$/D',$key)||isset(hmt_pcm_categories()[$key])) return $err;
        $extra=get_option('hmt_places_category_labels',array()); if(!is_array($extra)) return $err; $extra[$key]=array($tr,$en);
        return update_option('hmt_places_category_labels',$extra,false)?hmt_pcm_notice(true,'Ortak kategori eklendi.'):$err;
    }
    $id=wp_unslash($_POST['place_id']??''); if(!is_string($id)) return $err;
    $base=hmt_places_shared_records($city,'tr'); $all=hmt_pcm_records($city,'tr',$base,true); $index=array_column($all,null,'id');
    $new=preg_match('/^new-([a-f0-9-]{36})$/D',$id,$new_match)===1;
    if($new && isset($index['HMT-POI-'.$new_match[1]])) return hmt_pcm_notice(false,'Bu yeni kart zaten kaydedildi.');
    if(!$new&&!isset($index[$id])) return $err;
    $raw_store=get_option('hmt_dc_text_overrides',array()); $raw_media=get_option('hmt_places_media_overrides',array());
    if(!is_array($raw_store)||!is_array($raw_media)) return $err;
    $store=$raw_store; $media=$raw_media; $old=$new?array():hmt_pcm_card($city,$id); $mid=$new?0:absint($media[$city][$id]??0);
    check_admin_referer(hmt_pcm_nonce_action($city,$id,$old,$mid),'hmt_dc_cm_nonce');
    if($new&&$op!=='save') return $err;
    $before=$store; $before_media=$media;
    if($op==='undo') {
        $snap=$store[$city]['places']['card_undo'][$id]??null; if(!is_array($snap)||!isset($snap['card'])||!array_key_exists('media',$snap)) return $err;
        $next=$snap['card']; $next_mid=absint($snap['media']);
        $would_hide=!empty($snap['absent'])&&!empty($old['added']) || !empty($next['common']['hidden']);
        if($would_hide&&empty($index[$id]['_pcm_hidden'])&&count(array_filter($all,static function($r){return empty($r['_pcm_hidden']);}))<=1) return hmt_pcm_notice(false,'Son görünür kart kaldırılamaz.');
        if(!empty($snap['absent'])) unset($store[$city]['places']['cards'][$id]); else $store[$city]['places']['cards'][$id]=$next;
        unset($store[$city]['places']['card_undo'][$id]);
    } else {
        if(!in_array($op,array('save','reset'),true)) return $err;
        if($op==='reset') {
            if(!empty($old['added'])) return hmt_pcm_notice(false,'Yeni eklenen kartın kaynak kaydı yok; gizleyebilir veya son kaydı geri alabilirsiniz.');
            $next=array(); $next_mid=$mid; // Uploaded photo is retained; media reset is a distinct action.
        } else {
            $post=wp_unslash($_POST['pcm']??array()); if(!is_array($post)) return $err;
            foreach(array('tr','en') as $l) foreach(array('name','description') as $k) if(!is_string($post[$l][$k]??null)) return $err;
            $next=$old; foreach(array('tr','en') as $l) {
                $next[$l]=array_filter(array('name'=>sanitize_text_field($post[$l]['name']),'description'=>sanitize_textarea_field($post[$l]['description'])),static function($x){return $x!=='';});
                if(($new||!empty($old['added']))&&(empty($next[$l]['name'])||empty($next[$l]['description']))) return hmt_pcm_notice(false,'Yeni kartın iki dilde başlığı ve açıklaması gerekli.');
            }
            $cat=$post['category']??''; $district=$post['district']??'';
            $cats=hmt_pcm_categories(); $districts=hmt_pcm_districts($city);
            if(!is_string($cat)||(!isset($cats[$cat])&&($new||$cat!==($index[$id]['category']??'')))||!is_string($district)||(!isset($districts[$district])&&($new||$district!==($index[$id]['district']??'')))) return $err;
            $source=hmt_pcm_url($post['source']??null); $map=hmt_pcm_map($post['map']??null);
            if($source===false||$map===false) return hmt_pcm_notice(false,'Geçersiz kaynak veya harita adresi.');
            $links=array(); if(!is_array($post['links']??array())) return $err;
            foreach(($post['links']??array()) as $row) {
                if(!is_array($row)||!is_string($row['tr']??null)||!is_string($row['en']??null)) return $err;
                $url=hmt_pcm_url($row['url']??null); $tr=sanitize_text_field($row['tr']); $en=sanitize_text_field($row['en']);
                if($url===''&&$tr===''&&$en==='') continue; if(!$url||!$tr||!$en) return hmt_pcm_notice(false,'Ek bağlantının adresi ve iki dilde etiketi gerekli.');
                $links[]=array('url'=>$url,'tr'=>$tr,'en'=>$en);
            }
            $order=filter_var($post['order']??null,FILTER_VALIDATE_INT); if($order===false||$order<0) return $err;
            if(isset($post['buttons'])&&!is_array($post['buttons'])) return $err;
            $buttons=array(); foreach(array('official','map','add','share','extra') as $k) $buttons[$k]=!empty($post['buttons'][$k]);
            $hidden=!empty($post['hidden']);
            if($hidden&&!$new&&empty($index[$id]['_pcm_hidden'])&&count(array_filter($all,static function($r){return empty($r['_pcm_hidden']);}))<=1) return hmt_pcm_notice(false,'Son görünür kart gizlenemez.');
            $next['common']=array('district'=>$district,'category'=>$cat,'admission_url'=>$source,'map'=>$map,'links'=>$links,'buttons'=>$buttons,'order'=>$order,'hidden'=>$hidden);
            if($new) $next['added']=true;
            $next_mid=filter_var($post['media']??null,FILTER_VALIDATE_INT); if($next_mid===false||$next_mid<0||($next_mid!==$mid&&$next_mid>0&&!hmt_dc_cm_is_valid_media($next_mid))) return hmt_pcm_notice(false,'Geçersiz medya kaydı.');
        }
        if($new) $id='HMT-POI-'.$new_match[1];
        $store[$city]['places']['card_undo'][$id]=array('card'=>$old,'media'=>$mid,'absent'=>!isset($before[$city]['places']['cards'][$id]));
        if($next) $store[$city]['places']['cards'][$id]=$next; else unset($store[$city]['places']['cards'][$id]);
    }
    if($next_mid>0) $media[$city][$id]=$next_mid; else unset($media[$city][$id]);
    if(hmt_pcm_store()!==$before || hmt_places_media_overrides()!==$before_media) return hmt_pcm_notice(false,'Kayit baska bir islemde degisti; sayfayi yenileyin.');
    $media_changed=$media!==$before_media;
    if($media_changed&&!update_option('hmt_places_media_overrides',$media,false)) return $err;
    if($store!==$before&&!update_option('hmt_dc_text_overrides',$store,false)) {
        if($media_changed) update_option('hmt_places_media_overrides',$before_media,false); return $err;
    }
    hmt_pcm_purge($city); return hmt_pcm_notice(true,'Kart kaydedildi. TR/EN ortak alanları ve dil metinleri güncellendi.');
}
function hmt_pcm_render_form($city,$r,$enrow,$new,$rank) {
    $id=$new?'new-'.wp_generate_uuid4():$r['id']; $old=$new?array():hmt_pcm_card($city,$id); $c=$old['common']??array();
    $media=hmt_places_media_overrides(); $mid=$new?0:absint($media[$city][$id]??0);
    $img=$new?'':hmt_places_shared_image($city,$r,'tr'); $cats=hmt_pcm_categories(); $districts=hmt_pcm_districts($city);
    $cat=$r['category']??'nature'; $district=$r['district']??'';
    if(!$new&&!isset($cats[$cat])) $cats[$cat]=array($cat,$cat); if(!$new&&!isset($districts[$district])) $districts[$district]=$district;
    $buttons=$r['_pcm_buttons']??array('official'=>true,'map'=>true,'add'=>true,'share'=>true,'extra'=>true);
    $summary=$new?'＋ Yeni gezi kartı ekle':hmt_places_card_text($city,$id,'tr','name',$r['name']).' · '.$id.(!empty($r['_pcm_hidden'])?' · GİZLİ':'');
    echo '<details class="hmt-cm-card" style="margin:12px 0"><summary><strong>'.esc_html($summary).'</strong></summary><form method="post" class="hmt-pcm-form">';
    wp_nonce_field(hmt_pcm_nonce_action($city,$id,$old,$mid),'hmt_dc_cm_nonce');
    foreach(array('hmt_dc_cm_action'=>'save_places_full_card','city'=>$city,'place_id'=>$id) as $k=>$v) echo '<input type="hidden" name="'.esc_attr($k).'" value="'.esc_attr($v).'">';
    echo '<p><img class="pcm-photo" src="'.esc_url($img).'" alt="" style="width:160px;height:100px;object-fit:cover;'.($img?'':'display:none;').'"><br><input class="pcm-media" name="pcm[media]" type="number" readonly value="'.esc_attr($mid).'"> <button type="button" class="button pcm-pick">Medya seç</button> <button type="button" class="button pcm-clear">Fotoğrafı varsayılana döndür</button></p>';
    foreach(array('tr'=>'Türkçe','en'=>'English') as $l=>$label) {
        $row=$l==='tr'?$r:$enrow;
        echo '<h3>'.esc_html($label).'</h3><p><label>Başlık<input class="widefat" name="pcm['.$l.'][name]" value="'.esc_attr($old[$l]['name']??'').'" placeholder="'.esc_attr($row['name']??'').'"></label></p><p><label>Açıklama<textarea class="widefat" rows="4" name="pcm['.$l.'][description]" placeholder="'.esc_attr($row['description']??'').'">'.esc_textarea($old[$l]['description']??'').'</textarea></label></p>';
    }
    echo '<p><label>Kategori <select name="pcm[category]">'; foreach($cats as $k=>$labels) echo '<option value="'.esc_attr($k).'"'.selected($cat,$k,false).'>'.esc_html($labels[0]).'</option>'; echo '</select></label> <label>İlçe <select name="pcm[district]">'; foreach($districts as $d) echo '<option value="'.esc_attr($d).'"'.selected($district,$d,false).'>'.esc_html($d).'</option>'; echo '</select></label></p>';
    echo '<p><label>Resmî bilgi / kaynak (boşsa gösterilmez)<input class="widefat" type="url" name="pcm[source]" value="'.esc_attr($r['admission_url']??'').'"></label></p><p><label>Yol tarifi (URL veya enlem,boylam; boşsa otomatik)<input class="widefat" name="pcm[map]" value="'.esc_attr($r['_pcm_map']??'').'"></label></p>';
    echo '<h3>Ek bağlantılar</h3><div class="pcm-links">'; $links=$r['_pcm_links']??array(); $links[]=array(); foreach($links as $i=>$link) hmt_pcm_link_row($i,$link); echo '</div><button type="button" class="button pcm-add-link">＋ Bağlantı ekle</button><h3>Düğmeler</h3>';
    foreach(array('official'=>'Resmî bilgi / kaynak','map'=>'Yol tarifi','add'=>'Gezi planına ekle','share'=>'WhatsApp paylaş','extra'=>'Ek bağlantılar') as $k=>$label) echo '<label style="display:block"><input type="checkbox" name="pcm[buttons]['.$k.']" value="1"'.checked(!empty($buttons[$k]),true,false).'> '.esc_html($label).'</label>';
    echo '<p><label>Sıra (küçük sayı önce) <input type="number" min="0" name="pcm[order]" value="'.esc_attr($r['_pcm_order']??$rank).'"></label> <label><input type="checkbox" name="pcm[hidden]" value="1"'.checked(!empty($r['_pcm_hidden']),true,false).'> Kartı yayından kaldır (gizle)</label></p>';
    echo '<button class="button button-primary" name="pcm_op" value="save">Kartı kaydet</button> ';
    if(!$new&&empty($old['added'])) echo '<button class="button" name="pcm_op" value="reset" onclick="return confirm(\'Kaynak metin ve ayarlara dönülsün mü? Fotoğraf korunacak.\')">Kartı varsayılana döndür</button> ';
    $s=hmt_pcm_store(); if(!$new&&isset($s[$city]['places']['card_undo'][$id])) echo '<button class="button" name="pcm_op" value="undo">Son kart kaydını geri al</button>';
    echo '</form></details>';
}
function hmt_pcm_link_row($i,$r) {
    echo '<div class="pcm-link" style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0">'; foreach(array('url'=>'Bağlantı URL','tr'=>'Bağlantı adı TR','en'=>'Bağlantı adı EN') as $k=>$label) echo '<label>'.esc_html($label).'<br><input name="pcm[links]['.esc_attr($i).']['.$k.']" value="'.esc_attr($r[$k]??'').'"></label>'; echo '<button type="button" class="button pcm-del-link">Kaldır</button></div>';
}
function hmt_pcm_panel($city) {
    $tr=hmt_pcm_records($city,'tr',hmt_places_shared_records($city,'tr'),true); $en=array_column(hmt_pcm_records($city,'en',hmt_places_shared_records($city,'en'),true),null,'id');
    echo '<div class="hmt-cm-card"><h2>Gezilecek Yerler · Kart yönetimi</h2><p>TR/EN metinler, ortak fotoğraf, tür, ilçe, bağlantılar ve görünürlük. Boş metinler kaynak metne döner; kartı varsayılana döndürmek yüklenmiş fotoğrafı silmez.</p><form method="post">'; wp_nonce_field('hmt_pcm_category|'.$city,'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_places_full_card"><input type="hidden" name="city" value="'.esc_attr($city).'"><label>Yeni kategori TR <input name="cat_tr" required></label> <label>EN <input name="cat_en" required></label> <button class="button" name="pcm_op" value="category">Ortak kategori ekle</button></form></div>';
    $max=0; foreach($tr as $r) $max=max($max,(int)$r['_pcm_order']); hmt_pcm_render_form($city,array(),array(),true,$max+10);
    foreach($tr as $r) hmt_pcm_render_form($city,$r,$en[$r['id']]??array(),false,0);
    ?>
<script>jQuery(function($){
$(document).on('click','.pcm-pick',function(){var f=$(this).closest('form'),m=wp.media({title:'Gezi fotoğrafı seç',multiple:false,library:{type:'image'}});m.on('select',function(){var a=m.state().get('selection').first().toJSON();f.find('.pcm-media').val(a.id);f.find('.pcm-photo').attr('src',a.url).show();});m.open();});
$(document).on('click','.pcm-clear',function(){if(!confirm('Bu kartın özel fotoğraf seçimi kaldırılacak. Emin misiniz?'))return;var f=$(this).closest('form');f.find('.pcm-media').val(0);f.find('.pcm-photo').hide();});
$(document).on('click','.pcm-add-link',function(){var wrap=$(this).prev('.pcm-links'),idx=Date.now();var row=$('<div class="pcm-link" style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0"></div>');[['url','Bağlantı URL'],['tr','Bağlantı adı TR'],['en','Bağlantı adı EN']].forEach(function(k){var lab=$('<label>').text(k[1]).append('<br>');lab.append($('<input>').attr('name','pcm[links]['+idx+']['+k[0]+']'));row.append(lab);});row.append('<button type="button" class="button pcm-del-link">Kaldır</button>');wrap.append(row);});
$(document).on('click','.pcm-del-link',function(){$(this).closest('.pcm-link').remove();});
});</script>
<?php
}
HMT_PCM_SOURCE
cat > "$D/prepare.py" <<'HMT_PCM_PREPARE'
import hashlib, os, shutil
from pathlib import Path
p=Path(os.environ['P']); d=Path(os.environ['D'])
bridge='hmt-zonguldak-places-data/hmt-zonguldak-places-data.php'
panel='hmt-design-center/includes/central-content-management.php'
js='hmt-zonguldak-places-data/assets/places-interactions.js'
inc='hmt-zonguldak-places-data/includes/places-card-management.php'
checks={bridge:('sha256','f5488167782286262a9888bc2e7bc9b2085fc5383cd1992ee126343e43af23c8'),panel:('blob','f9fc1cbd714f2c804e4333efe7fe99165c26aab9'),js:('blob','63bea227fa248bb1de20103e2a16b931cc55a240')}
texts={}
for rel,(kind,h) in checks.items():
 f=p/rel
 if not f.is_file() or f.is_symlink(): raise SystemExit('GUVENSIZ DOSYA '+rel)
 b=f.read_bytes(); got=hashlib.sha256(b).hexdigest() if kind=='sha256' else hashlib.sha1(('blob %d\0'%len(b)).encode()+b).hexdigest()
 if got!=h: raise SystemExit('KAYNAK FARKLI: '+rel+' '+got)
 dest=d/'before'/rel; dest.parent.mkdir(parents=True,exist_ok=True); shutil.copy2(str(f),str(dest)); texts[rel]=b.decode('utf-8'); print('KAYNAK OK',rel)
if (p/inc).exists(): raise SystemExit('Yeni include zaten var; duruldu')
def edit(rel,a,b,n=1):
 if texts[rel].count(a)!=n: raise SystemExit('ANKRAJ HATASI '+rel+' '+a[:120])
 texts[rel]=texts[rel].replace(a,b,n)
# Only the shared renderer is opted in; the Zonguldak reference stays unchanged.
edit(bridge,"    $total = count($records);\n    $all_local = !$is_zng;", "    $pcm = !$is_zng && hmt_pcm_enabled($city);\n    if ($pcm) $records = hmt_pcm_records($city, $lang, $records);\n    $total = count($records);\n    $all_local = !$is_zng;")
edit(bridge,"    $cats_fallback = $t['category_fallback']", "    if ($pcm) foreach (hmt_pcm_categories() as $k=>$labels) $cats[$k]=$labels[$en?1:0];\n    $cats_fallback = $t['category_fallback']")
edit(bridge,"        // Keep the source place name in directions; edited headings affect display only.", """        $buttons = $pcm ? ($r['_pcm_buttons'] ?? array()) : array('official'=>true,'map'=>true,'add'=>true,'share'=>true,'extra'=>true);
        if ($pcm && !empty($r['_pcm_map']) && hmt_pcm_url($r['_pcm_map'])) $map=$r['_pcm_map'];
        // Keep the source place name in directions; edited headings affect display only.""")
edit(bridge,"          <?php if (filter_var($museum_link, FILTER_VALIDATE_URL) && wp_parse_url($museum_link, PHP_URL_SCHEME) === 'https'): ?>", "          <?php if (!empty($buttons['official']) && ($pcm ? (bool)hmt_pcm_url($museum_link) : (filter_var($museum_link, FILTER_VALIDATE_URL) && wp_parse_url($museum_link, PHP_URL_SCHEME) === 'https'))): ?>")
edit(bridge,'          <div class="hmtplaces42__actions">\n            <a class="hmtplaces42__map"', '''          <?php if ($pcm && !empty($buttons['extra'])) foreach ((array)($r['_pcm_links']??array()) as $link):
              if (empty($link[$lang]) || !hmt_pcm_url($link['url']??null)) continue; ?>
          <a class="hmtplaces42__official" href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link[$lang]); ?> ↗</a>
          <?php endforeach; ?>
          <?php if (!empty($buttons['map']) || !empty($buttons['add']) || !empty($buttons['share'])): ?>
          <div class="hmtplaces42__actions">
            <?php if (!empty($buttons['map'])): ?><a class="hmtplaces42__map"''')
edit(bridge,'?> <span aria-hidden="true">↗</span></a>\n            <button type="button" class="hmtplaces42__add"', '?> <span aria-hidden="true">↗</span></a><?php endif; ?>\n            <?php if (!empty($buttons[\'add\'])): ?><button type="button" class="hmtplaces42__add"')
edit(bridge,'?> </button>', '?> </button>',0) if False else None
edit(bridge,"($en?'Add to trip':'Gezi Planına Ekle')); ?></button>\n            <a class=\"hmtplaces42__share\"", "($en?'Add to trip':'Gezi Planına Ekle')); ?></button><?php endif; ?>\n            <?php if (!empty($buttons['share'])): ?><a class=\"hmtplaces42__share\"")
edit(bridge,"($en?'Share':'Paylaş')); ?></span></a>\n          </div>\n        </div>", "($en?'Share':'Paylaş')); ?></span></a><?php endif; ?>\n          </div><?php endif; ?>\n        </div>")
# Preserve added cards in the existing secondary media screen as well.
edit(bridge,"        : hmt_places_shared_records($city, 'tr');\n    $city_ov", "        : hmt_places_shared_records($city, 'tr');\n    if (hmt_pcm_enabled($city)) $records=hmt_pcm_records($city,'tr',$records,true);\n    $city_ov")
# SEO count uses visible records (without modifying SEO routing or canonical).
edit(bridge,"    $records = hmt_places_shared_records($city, $lang);\n    $total = count($records);", "    $records = hmt_places_shared_records($city, $lang);\n    if (hmt_pcm_enabled($city)) $records = hmt_pcm_records($city,$lang,$records);\n    $total = count($records);")
# Cache-bust only the changed Places interaction file, not the planner.
edit(bridge,"'assets/places-interactions.js', [], '1.6.0', true", "'assets/places-interactions.js', [], '1.6.1', true")
texts[bridge]+="\nrequire_once __DIR__ . '/includes/places-card-management.php';\n"
# Use the existing admin page, selected city/topic and image option; no separate plugin or menu.
edit(panel,"    return is_array($d) ? $d : array();\n}\n\nfunction hmt_dc_cm_places_base_cover", "    $d=is_array($d)?$d:array();\n    return function_exists('hmt_pcm_payload') ? hmt_pcm_payload($city,$d) : $d;\n}\n\nfunction hmt_dc_cm_places_base_cover")
edit(panel,"    $home_fields = $topic === 'home' && function_exists('hmth_panel_form')", "    if ($tab === 'texts' && $topic === 'places' && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_places_full_card' && function_exists('hmt_pcm_save')) {\n        $notice=hmt_pcm_save($city);\n    }\n    $home_fields = $topic === 'home' && function_exists('hmth_panel_form')")
edit(panel,"function hmt_dc_cm_places_text_form($city) {\n    if (!function_exists('hmt_places_card_text'))", "function hmt_dc_cm_places_text_form($city) {\n    if (function_exists('hmt_pcm_enabled') && hmt_pcm_enabled($city)) { hmt_pcm_panel($city); return; }\n    if (!function_exists('hmt_places_card_text'))")
# Places list ignores disabled add buttons; existing accepted selections stay usable.
edit(js,"cards.forEach(function(c){byId[c.dataset.placeId]", "cards.forEach(function(c){if(!c.querySelector('.hmtplaces42__add'))return;byId[c.dataset.placeId]")
edit(js,"var btn=c.querySelector('.hmtplaces42__add');btn.setAttribute", "var btn=c.querySelector('.hmtplaces42__add');if(!btn)return;btn.setAttribute")
# The include is first in the manifest so readers never see a missing require.
texts[inc]=(d/'places-card-management.php').read_text(encoding='utf-8')
lines=[]
for rel in [inc,js,panel,bridge]:
 f=d/'candidate'/rel; f.parent.mkdir(parents=True,exist_ok=True); f.write_bytes(texts[rel].encode('utf-8'))
 old=hashlib.sha256((d/'before'/rel).read_bytes()).hexdigest() if rel in checks else 'NEW'
 new=hashlib.sha256(f.read_bytes()).hexdigest()
 lines.append('%s %s %s'%(old,new,rel))
(d/'manifest.tsv').write_text('\n'.join(lines)+'\n')
HMT_PCM_PREPARE
cat > "$D/test.php" <<'HMT_PCM_TEST'
<?php
$_SERVER['HTTP_HOST']='staging.hellomyturkiye.com'; $_SERVER['HTTPS']='on'; $_SERVER['SERVER_PORT']='443';
require getcwd().'/wp-load.php';
if(!function_exists('hmt_pcm_enabled')||!hmt_pcm_enabled('duzce')) {fwrite(STDERR,"Yonetim kapsami acilmadi\n");exit(1);}
function accept($ok,$label){echo ($ok?'OK ':'HATA ').$label."\n";if(!$ok)exit(1);}
$city='duzce'; accept(count(hmt_pcm_districts($city))===8,'Registry 8 ilce'); $base=hmt_places_shared_records($city,'tr'); $enbase=hmt_places_shared_records($city,'en');
accept(count($base)===76&&count($enbase)===76,'Kaynak 76/76 korundu');
$before=hmt_pcm_store(); $media=hmt_places_media_overrides(); $r=hmt_pcm_records($city,'tr',$base); accept(count($r)===76,'Mevcut kayit sayisi');
$id=$base[0]['id']; $second=$base[1]['id']; $new='HMT-POI-12345678-1234-4234-8234-123456789abc'; $test=$before;
$test[$city]['places']['cards'][$id]=array('tr'=>array('name'=>'HMT-R3-TEST-TR','description'=>'HMT-R3-DESC-TR'),'en'=>array('name'=>'HMT-R3-TEST-EN','description'=>'HMT-R3-DESC-EN'),'common'=>array('category'=>'waterfall','district'=>$base[0]['district'],'admission_url'=>'https://example.com/official','map'=>'https://www.google.com/maps/search/?api=1&query=40.1%2C31.1','links'=>array(array('url'=>'https://example.com/extra','tr'=>'HMT-R3-EK','en'=>'HMT-R3-EXTRA')),'buttons'=>array('official'=>true,'map'=>false,'add'=>false,'share'=>true,'extra'=>true),'order'=>1,'hidden'=>false));
$test[$city]['places']['cards'][$second]['common']['hidden']=true;
$test[$city]['places']['cards'][$new]=array('added'=>true,'tr'=>array('name'=>'HMT-R3-YENI','description'=>'Yeni test'),'en'=>array('name'=>'HMT-R3-NEW','description'=>'New test'),'common'=>array('category'=>'cave','district'=>$base[0]['district'],'order'=>0,'hidden'=>false));
$filter=static function()use($test){return $test;}; add_filter('pre_option_hmt_dc_text_overrides',$filter);
$rows=hmt_pcm_records($city,'tr',$base); $lookup=array_column($rows,null,'id');
accept(count($rows)===76&&$rows[0]['id']===$new&&$rows[1]['id']===$id&&!isset($lookup[$second]),'Yeni kayit / gizleme / siralama (bellek)');
accept($lookup[$id]['category']==='waterfall'&&$lookup[$id]['admission_url']==='https://example.com/official'&&!$lookup[$id]['_pcm_buttons']['add'],'Kategori / kaynak / dugme (bellek)');
accept(hmt_pcm_url('javascript:alert(1)')===false&&hmt_pcm_map('91,30')===false&&hmt_pcm_map('40.2,31.3')!==false,'URL ve koordinat dogrulamasi');
accept(hmt_places_shared_image($city,$lookup[$id],'tr')===hmt_places_shared_image($city,$base[0],'tr'),'Foto eslesmesi degismedi');
foreach(array('tr','en') as $lang) {
 $scope=array('city'=>$city,'lang'=>$lang,'province'=>HMT_Registry::province($city),'is_zonguldak'=>false,'is_shared'=>true);
 $html=hmt_places_data_bridge_cards($scope); $upper=strtoupper($lang);
 accept(substr_count($html,'class="hmtplaces42__card"')===76&&strpos($html,'HMT-R3-TEST-'.$upper)!==false&&strpos($html,'HMT-R3-DESC-'.$upper)!==false,$upper.' metin / kart renderer (bellek)');
 $start=strpos($html,'data-place-id="'.$id.'"'); $end=strpos($html,'</article>',$start); $part=substr($html,$start,$end-$start);
 accept(strpos($part,'https://example.com/official')!==false&&strpos($part,'https://example.com/extra')!==false&&strpos($part,'hmtplaces42__map')===false&&strpos($part,'hmtplaces42__add')===false&&strpos($part,'hmtplaces42__share')!==false,$upper.' kaynak / baglanti / dugme renderer');
}
remove_filter('pre_option_hmt_dc_text_overrides',$filter);
accept(hmt_pcm_store()===$before&&hmt_places_media_overrides()===$media,'Test DB yazmadi / mevcut kayitlar korundu');
HMT_PCM_TEST
python3 "$D/prepare.py"
while read -r old new rel; do
 case "$rel" in *.php) "$PHP" -l "$D/candidate/$rel";; *.js) if command -v node >/dev/null; then node --check "$D/candidate/$rel"; fi;; esac
 printf '%s  %s\n' "$new" "$D/candidate/$rel" | sha256sum -c -
done < "$D/manifest.tsv"
cat "$D/manifest.tsv"
if [[ "${1:-}" == '--check' ]]; then echo "ADAY HAZIR | SUNUCU DEGISMEDI | $D"; exit 0; fi
if [[ "${1:-}" != '' && "${1:-}" != '--apply' ]]; then echo 'Kullanim: --check veya --apply'; exit 1; fi
cat > "$D/purge.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='staging.hellomyturkiye.com'; $_SERVER['HTTPS']='on'; $_SERVER['SERVER_PORT']='443';
require getcwd().'/wp-load.php';
global $wpdb;
if(DB_NAME!=='hellomyt_hmttest'||$wpdb->prefix!=='wpjm_'||get_option('home')!=='https://staging.hellomyturkiye.com'||get_option('siteurl')!==get_option('home')||(int)get_option('blog_public')!==0) exit(1);
foreach(['tr','en'] as $l) {
 $root=HMT_Registry::verified_page_id('duzce',$l); if($root) do_action('litespeed_purge_url',add_query_arg('hmt_konu','places',get_permalink($root)));
 $id=hmt_dc_topic_page_id('duzce','places',$l); if($id){$url=get_permalink($id);do_action('litespeed_purge_url',$url);do_action('litespeed_purge_url',add_query_arg('utm_source','chatgpt.com',$url));}
}
PHP
rollback(){ rc=$?; trap - EXIT; set +e; if ((rc!=0)); then
  while read -r old new rel; do
    f="$P/$rel"; [[ -f "$f" ]] || continue
    got=$(sha256sum "$f" | awk '{print $1}')
    if [[ "$got" == "$new" ]]; then
      if [[ "$old" == 'NEW' ]]; then rm -f "$f"; else cp -p "$D/before/$rel" "$f"; fi
      echo "GERI ALINDI: $rel"
    elif [[ "$got" != "$old" ]]; then echo "HARICI DEGISIKLIK - DOKUNULMADI: $rel"; fi
  done < <(tac "$D/manifest.tsv")
  "$PHP" "$D/purge.php"
fi; echo "YEDEK: $D"; exit "$rc"; }
# Existing confirmed map from R1; no photo downloads or media writes.
cp "$HOME/HMT-PLACES-R1-APPLY.Cz5X0Jji/expected.candidate.json" "$D/expected.json"
trap rollback EXIT
while read -r old new rel; do
 f="$P/$rel"
 if [[ "$old" == 'NEW' ]]; then
  [[ ! -e "$f" && ! -L "$f" ]]; mkdir -p "$(dirname "$f")"; [[ ! -L "$(dirname "$f")" ]]
  install -m 0644 "$D/candidate/$rel" "$f"
 else
  printf '%s  %s\n' "$old" "$f" | sha256sum -c -
  cp -p "$D/before/$rel" "$f.hmt-r3-tmp"; cat "$D/candidate/$rel" > "$f.hmt-r3-tmp"; mv -f "$f.hmt-r3-tmp" "$f"
 fi
done < "$D/manifest.tsv"
"$PHP" "$D/test.php"
"$PHP" "$D/purge.php"
curl -fsS --max-time 60 'https://staging.hellomyturkiye.com/sehirler/duzce/duzce-gezilecek-yerler/' -o "$D/tr.html"
curl -fsS --max-time 60 'https://staging.hellomyturkiye.com/en/cities/duzce/?hmt_konu=places' -o "$D/en.html"
python3 - "$D" <<'PY'
import sys,json
from pathlib import Path
from html.parser import HTMLParser
D=Path(sys.argv[1]); expected=json.loads((D/'expected.json').read_text())
class Scan(HTMLParser):
 def __init__(self):
  super().__init__(); self.cards={}; self.current=None; self.dup=False; self.nav=0; self.zones=[]
 def handle_starttag(self,t,attrs):
  a=dict(attrs); c=(a.get('class') or '').split()
  if t=='article' and a.get('data-place-id'):
   self.current=a['data-place-id']; self.dup|=self.current in self.cards; self.cards[self.current]=[]
  if self.current and t=='img': self.cards[self.current].append(a)
  if 'hmt-guide15__card' in c: self.nav+=1
  if 'hmtcb-zone' in c: self.zones.append([a.get('data-hmtcb-position'),0])
  if 'hmtcb-card' in c and self.zones: self.zones[-1][1]+=1
 def handle_endtag(self,t):
  if t=='article': self.current=None
for lang in ('tr','en'):
 s=(D/(lang+'.html')).read_text(); p=Scan(); p.feed(s)
 bad=[k for k,v in expected.items() if not any(v in (i.get('src'),i.get('data-src'),i.get('data-lazy-src')) for i in p.cards.get(k,[]))]
 if len(expected)!=76 or set(p.cards)!=set(expected) or bad or p.dup or p.nav!=15 or p.zones!=[['top',3],['bottom',3]] or 'hmt-places-r2c-footer' not in s: sys.exit('KORUNAN R2C REGRESYONU '+lang)
 print(lang.upper(),'76 kayit, 76 foto eslesmesi, 15 konu, iki uclu vitrin ve R2C CSS korundu')
print('HTTP KABUL OK - GORSELLER YENIDEN INDIRILMEDI')
PY
while read -r old new rel; do printf '%s  %s\n' "$new" "$P/$rel" | sha256sum -c -; done < "$D/manifest.tsv"
trap - EXIT
cat "$D/manifest.tsv"
echo "R3 KURULDU | YEDEK: $D"
echo 'Gercek panel formu, kayit ve geri alma kabulunu ayri yapin. Veritabani kaydi kurulumda degismedi.'
