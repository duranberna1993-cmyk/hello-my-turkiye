<?php
if (!defined('ABSPATH')) exit;

// Read only the selected locale. Source records and shared media remain intact.
function hmth_local_fields($city, $lang) {
    return (array) (get_option('hmt_dc_text_overrides', [])[$city]['home']['fields'][$lang] ?? []);
}
function hmth_local_image($fields, $key) {
    $id = absint($fields[$key] ?? 0);
    return $id && function_exists('hmt_dc_cm_is_valid_media') && hmt_dc_cm_is_valid_media($id)
        ? (string) wp_get_attachment_image_url($id, 'large') : '';
}
function hmth_local_profile($prov, $city, $lang) {
    $values = hmth_local_fields($city, $lang);
    $hp = &$prov['homepage'];
    foreach (['intro','slogan'] as $key) {
        if (isset($values[$key])) $hp[$key][$lang] = $values[$key];
    }
    foreach (['title','description','source_label'] as $key) {
        if (isset($values['video_'.$key])) $hp['video'][$key][$lang] = $values['video_'.$key];
    }
    foreach (['url','source_url'] as $key) {
        if (isset($values['video_'.$key])) $hp['video'][$key] = $values['video_'.$key];
    }
    if (empty($hp['district_details'])) {
        foreach ($prov['districts'] ?? [] as $name) {
            if (is_string($name) && trim($name)!=='') $hp['district_details'][] = ['name'=>$name];
        }
    }
    foreach ($hp['district_details'] ?? [] as $i=>$district) {
        $key = 'district_'.md5($district['name']);
        if (isset($values[$key])) $hp['district_details'][$i][$lang] = $values[$key];
    }
    foreach (['routes','faqs'] as $group) {
        $count = count($hp[$group] ?? []);
        foreach ($values as $key=>$value) {
            if (preg_match('/^'.$group.'_(\d+)_/', $key, $m)) $count = max($count, 1+(int)$m[1]);
        }
        $out = [];
        for ($i=0; $i<$count; $i++) {
            $row = $hp[$group][$i] ?? [];
            $get = static fn($field,$default)=>$values[$group.'_'.$i.'_'.$field] ?? $default;
            if ($group === 'faqs') {
                foreach (['q','a'] as $k) $row[$k][$lang] = $get($k,$row[$k][$lang] ?? '');
                if (empty($row['q'][$lang]) || empty($row['a'][$lang])) continue;
            } else {
                $row['title_'.$lang] = $get('title',$row['title_'.$lang] ?? '');
                $row[$lang] = $get('body',$row[$lang] ?? '');
                $row['destination'] = $get('destination',$row['destination'] ?? '');
                if (!$row['title_'.$lang] || !$row[$lang] || !$row['destination']) continue;
            }
            $out[] = $row;
        }
        $hp[$group] = $out;
    }
    $hp['local_fields'] = $values;
    return $prov;
}

function hmth_panel_fields($city,$lang,$tab,$prov,$saved) {
    $hp = hmth_local_profile($prov,$city,$lang)['homepage'];
    if ($tab === 'seo') return ['social_image'=>['Paylaşım görseli','image']];
    if ($tab === 'design') return ['shade'=>['Kapak metin kutusu opaklığı (%)','percent',18]];
    $images = $tab === 'images';
    $fields = $images ? ['cover'=>['Kapak','image']] : [
        'slogan'=>['Slogan','text',$hp['slogan'][$lang] ?? ''],
        'hero'=>['Kapak tanıtımı','text',$hp['intro'][$lang] ?? ''],
        'intro'=>['Şehri tanıyın','text',$hp['intro'][$lang] ?? ''],
    ];
    $prov['homepage']['local_fields'] = $saved;
    $specs = hmth_shared_story_specs($prov,$lang);
    if (!$images) {
        $n=1;
        while (isset($specs['extra-'.$n])) $n++;
        $specs['extra-'.$n] = ['', 'Yeni bölüm', '',''];
    }
    foreach ($specs as $id=>[$body,$label,$heading]) {
        $prefix = 'story_'.$id.'_';
        if ($images) {
            $fields[$prefix.'image'] = [$heading ?: $label,'image'];
            continue;
        }
        $fields[$prefix.'title'] = [$label.' · Başlık','text',$heading];
        $fields[$prefix.'body'] = [$label.' · Anlatım','text',$prov['profile'][$lang][$body] ?? ''];
        $fields[$prefix.'order'] = [$label.' · Sıra','order',array_search($id,array_keys($specs),true)+1];
    }
    if ($images) return $fields;
    foreach (['title'=>'Video başlığı','description'=>'Video açıklaması','url'=>'Video (MP4/WebM)','source_url'=>'Kaynak adresi','source_label'=>'Kaynak etiketi'] as $k=>$label) {
        $url = in_array($k,['url','source_url'],true);
        $fields['video_'.$k] = [$label,$url?'url':'text',$url?($hp['video'][$k] ?? ''):($hp['video'][$k][$lang] ?? '')];
    }
    foreach ($hp['district_details'] ?? [] as $district) {
        $fields['district_'.md5($district['name'])] = [$district['name'].' · İlçe açıklaması','text',$district[$lang] ?? ''];
    }
    foreach (['routes'=>['title'=>'Rota','body'=>'Özet','destination'=>'İlk durak'], 'faqs'=>['q'=>'Soru','a'=>'Cevap']] as $g=>$labels) {
        $count = count($hp[$g] ?? []);
        foreach (array_keys($saved) as $k) {
            if (preg_match('/^'.$g.'_(\d+)_/', $k, $m)) $count = max($count, 1+(int)$m[1]);
        }
        for ($i=0; $i<=$count; $i++) {
            $r = $hp[$g][$i] ?? [];
            $base = ['title'=>$r['title_'.$lang] ?? '', 'body'=>$r[$lang] ?? '', 'destination'=>$r['destination'] ?? ''];
            foreach ($labels as $k=>$label) $fields[$g.'_'.$i.'_'.$k] = [$label.' '.($i+1),'text',$base[$k] ?? $r[$k][$lang] ?? ''];
        }
    }
    $fields['invite_title'] = ['İşletme daveti başlığı','text'];
    $fields['invite_body'] = ['İşletme daveti açıklaması','text'];
    return $fields;
}

function hmth_panel_save($city,$lang,$tab) {
    $error = ['type'=>'error','text'=>'Alanları ve seçili ili kontrol edin. Kayıt yapılmadı.'];
    if (!current_user_can('manage_options') || !in_array($lang,['tr','en'],true)
        || hmt_dc_cm_strict_city($city)!==$city || !$city || ($_POST['city']??'')!==$city
        || !in_array($tab,['images','texts','seo','design'],true)) return $error;
    $prov = HMT_Registry::province($city);
    $store = get_option('hmt_dc_text_overrides',[]);
    $owner = $tab==='design' ? '_shared' : $city;
    $slot = $tab==='design' ? 'design' : $lang;
    $old = $store[$owner]['home']['fields'][$slot] ?? [];
    if (!$prov || !is_array($store) || !is_array($old)) return $error;
    check_admin_referer('hmth|'.$city.'|'.$lang.'|'.$tab.'|'.hash('sha256',serialize($old)),'hmth_nonce');
    $next = $old;
    $posted = wp_unslash($_POST['hmth'] ?? []);
    foreach (hmth_panel_fields($city,$lang,$tab,$prov,$old) as $key=>[$label,$type]) {
        if (!is_string($posted[$key] ?? null)) return $error;
        $value = trim($posted[$key]);
        if ($value==='' || ($type==='image' && $value==='0')) { unset($next[$key]); continue; }
        if ($type==='image' && (!ctype_digit($value) || !hmt_dc_cm_is_valid_media((int)$value))) return $error;
        if ($type==='url' && (!wp_http_validate_url($value) || wp_parse_url($value,PHP_URL_SCHEME)!=='https'
            || ($key==='video_url' && !preg_match('/\.(mp4|webm)$/i',wp_parse_url($value,PHP_URL_PATH))))) return $error;
        if (in_array($type,['percent','order'],true) && (!ctype_digit($value) || ($type==='percent' && (int)$value>100))) return $error;
        $next[$key] = $type==='url' ? esc_url_raw($value) : sanitize_textarea_field($value);
    }
    if ($tab==='texts') {
        foreach ($next as $key=>$value) {
            if (preg_match('/^(story_extra-\d+_)(body|title)$/D',$key,$m)
                && (!isset($next[$m[1].'body']) || !isset($next[$m[1].'title']))) {
                return ['type'=>'error','text'=>'Yeni bölüm için başlık ve anlatım birlikte gereklidir.'];
            }
        }
    }
    if ($next !== $old) {
        $store[$owner]['home']['fields'][$slot]=$next;
        if (!update_option('hmt_dc_text_overrides',$store,false)) return $error;
        $id = HMT_Registry::verified_page_id($city,$lang);
        if ($id && ($url=get_permalink($id))) do_action('litespeed_purge_url',$url);
    }
    return ['type'=>'success','text'=>'İl ana sayfası güncel.'];
}

function hmth_panel_form($city,$tab) {
    $prov = HMT_Registry::province($city);
    if (!$prov) return;
    if (function_exists('hmt_g15_root_ids') && (int)($prov['pages']['tr'] ?? 0)===(int)hmt_g15_root_ids()['tr'] && $tab!=='design') {
        echo '<p>Statik pilot içerik için mevcut ortak medya ve SEO kontrollerini kullanın. Yeni dil alanları Registry içerikli ana sayfalarda kullanılabilir.</p>';
        return;
    }
    $lang = ($_GET['home_lang'] ?? '')==='en' ? 'en' : 'tr';
    $saved = $tab==='design' ? hmth_local_fields('_shared','design') : hmth_local_fields($city,$lang);
    echo '<form method="post" class="hmt-cm-card"><h2>İl ana sayfası · '.esc_html($prov[$lang]).' · '.strtoupper($lang).'</h2>';
    foreach (['tr','en'] as $l) echo '<a class="button" href="'.esc_url(add_query_arg('home_lang',$l)).'">'.strtoupper($l).'</a> ';
    if ($tab==='texts') {
        $profile = hmth_profile_shared($city,$lang,hmth_local_profile($prov,$city,$lang));
        $stories = substr_count($profile,'id="hmth-story-');
        $photos = substr_count($profile,'class="hmth-story-photo"');
        echo '<p>Anlatım sayısı '.(int)$stories.' · Fotoğraflı anlatım '.(int)$photos.' · En az 7 için eksik '.max(0,7-$photos).'</p>';
    }
    if ($tab==='design') echo '<p>Opaklık tüm ortak il ana sayfalarında iki dilde kullanılır.</p>';
    else echo '<p>Bu alanlar yalnız seçilen il ve dil için geçerlidir. Boş bırakılan değer kaynağa döner. Yeni satır kayıttan sonra açılır.</p>';
    wp_nonce_field('hmth|'.$city.'|'.$lang.'|'.$tab.'|'.hash('sha256',serialize($saved)),'hmth_nonce');
    echo '<input type="hidden" name="city" value="'.esc_attr($city).'"><input type="hidden" name="hmt_dc_cm_action" value="save_home_fields"><table class="hmt-cm-table">';
    foreach (hmth_panel_fields($city,$lang,$tab,$prov,$saved) as $key=>$field) {
        [$label,$type]=$field;
        $value=$saved[$key] ?? '';
        echo '<tr><th>'.esc_html($label).'</th><td>';
        $name='hmth['.esc_attr($key).']';
        if ($type==='image') {
            $url=hmth_local_image($saved,$key);
            echo '<img class="hmt-cm-thumb" alt="" '.($url?'src="'.esc_url($url).'"':'').'><input readonly class="hmt-cm-media-id" name="'.$name.'" value="'.esc_attr($value).'"><button type="button" class="button hmt-cm-pick">Medya seç</button> <button type="button" class="button hmt-cm-default">Varsayılan</button>';
        } else {
            echo '<textarea class="widefat" name="'.$name.'" placeholder="'.esc_attr($field[2] ?? '').'">'.esc_textarea($value).'</textarea>';
        }
        echo '</td></tr>';
    }
    echo '</table>';
    submit_button($tab==='design' ? 'Ortak opaklığı kaydet' : 'Seçili dil için kaydet');
    echo '</form>';
    if ($tab==='seo') hmt_dc_cm_admin_script();
}

// Register only this page type with the existing, manual renderer switch.
add_filter('hmt_dc_standard_can_activate', static function($can,$topic,$city) {
    if ($topic !== 'home') return $can;
    if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path()===null
        || (string)get_option('blog_public')!=='0' || !class_exists('HMT_Registry')
        || !function_exists('hmt_g15_hub_ids') || !shortcode_exists('hmt_integrated_province') || !function_exists('pll_get_post')) return false;
    foreach (['tr','en'] as $lang) {
        $id = HMT_Registry::verified_page_id($city,$lang);
        if (!$id || !HMT_Registry::translation_id($city,$lang)
            || (int)get_post_field('post_parent',$id)!==(int)hmt_g15_hub_ids()[$lang]
            || get_post_status($id)!=='publish' || get_post_field('post_password',$id)) return false;
        if ($lang==='tr' && sanitize_title(get_post_field('post_name',$id))!==$city) return false;
    }
    return true;
},10,3);
