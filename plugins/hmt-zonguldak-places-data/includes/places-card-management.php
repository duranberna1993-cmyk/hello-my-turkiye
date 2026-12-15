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
