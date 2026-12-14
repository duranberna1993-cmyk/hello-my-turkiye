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
    $prov = hmth_existing_home_profile($prov,$city,$lang);
    $values = hmth_local_fields($city, $lang);
    $hp = &$prov['homepage'];
    foreach (['intro','slogan','heading'] as $key) {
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

// These empty slots are editable in the panel, never published as invented content.
function hmth_panel_story_specs($prov, $lang, $saved) {
    $prov['homepage']['local_fields'] = $saved;
    // Seven fixed identities exist even when the province has no content.
    return hmth_story_specs_padded($prov, $lang, 7);
}

function hmth_panel_fields($city,$lang,$tab,$prov,$saved) {
    $prov = hmth_local_profile($prov,$city,$lang);
    $hp = $prov['homepage'];
    if ($tab === 'seo') return ['social_image'=>['Paylaşım görseli','image']];
    if ($tab === 'design') return ['shade'=>['Kapak metin kutusu opaklığı (%)','percent',18]];
    $images = $tab === 'images';
    $fields = $images ? ['cover'=>['Kapak','image']] : [
        'hero_title'=>['Kapak başlığı','text',$prov[$lang] ?? ''],
        'heading'=>['Tanıtım başlığı','text',$hp['heading'][$lang] ?? ''],
        'slogan'=>['Slogan','text',$hp['slogan'][$lang] ?? ''],
        'hero'=>['Kapak tanıtımı','text',$hp['legacy_home_hero'] ?? ''],
        'intro'=>['Tanıtım açıklaması','text',$hp['intro'][$lang] ?? ''],
        'intro_detail'=>['Tanıtım · Ek açıklama','text',$hp['facts']['population']['text'][$lang] ?? ''],
    ];
    if (!$images) {
        $fields['story_default_kicker'] = ['Genel anlatım üst başlığı','text',$lang==='en' ? 'City guide' : 'Şehir rehberi'];
    }
    $specs = hmth_panel_story_specs($prov,$lang,$saved);
    // A blank editor row never becomes a visitor card until it is saved.
    $n = 1;
    while (isset($specs['extra-'.$n])) $n++;
    $specs['extra-'.$n] = ['', 'Yeni anlatım', '', ''];
    $index = 0;
    foreach ($specs as $id=>[$body,$label,$heading]) {
        $index++;
        $kicker = $label;
        if ($kicker===($lang==='en' ? 'City guide' : 'Şehir rehberi')) {
            $kicker = $saved['story_default_kicker'] ?? $kicker;
        }
        $label = $index.'. '.($heading ?: $label);
        $prefix = 'story_'.$id.'_';
        if ($images) {
            $fields[$prefix.'image'] = [$label,'image'];
            $fields[$prefix.'order'] = [$label.' · Sıra','order',$index];
            continue;
        }
        $fields[$prefix.'kicker'] = [$label.' · Üst başlık','text',$kicker];
        $fields[$prefix.'title'] = [$label.' · Başlık','text',$heading];
        $fields[$prefix.'body'] = [$label.' · Anlatım','text',$prov['profile'][$lang][$body] ?? ''];
        $fields[$prefix.'official'] = [$label.' · Resmî internet sitesi','url',$saved[$prefix.'official'] ?? ''];
        $fields[$prefix.'order'] = [$label.' · Sıra','order',$index];
    }
    if ($images) return $fields;
    foreach (['title'=>'Video başlığı','description'=>'Video açıklaması','url'=>'Video (MP4/WebM)','source_url'=>'Kaynak adresi','source_label'=>'Kaynak etiketi'] as $k=>$label) {
        $url = in_array($k,['url','source_url'],true);
        $fields['video_'.$k] = [$label,$url?'url':'text',$url?($hp['video'][$k] ?? ''):($hp['video'][$k][$lang] ?? '')];
    }
    $fields['districts_title'] = ['İlçeler · Başlık','text'];
    $fields['districts_sub'] = ['İlçeler · Alt açıklama','text'];
    foreach ($hp['district_details'] ?? [] as $district) {
        $fields['district_title_'.md5($district['name'])] = [$district['name'].' · Kart başlığı','text',
            $lang==='en' ? ($district['name_en'] ?? $district['name']) : $district['name']];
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
    foreach ([
        'routes_heading'=>'Gezi rotaları · Bölüm başlığı',
        'travel_heading'=>'Yolculuğunu planla · Bölüm başlığı',
        'faq_kicker'=>'Sık sorulan sorular · Üst başlık',
        'faq_title'=>'Sık sorulan sorular · Başlık',
        'faq_sub'=>'Sık sorulan sorular · Alt açıklama',
        'guides_kicker'=>'Rehberler · Üst başlık',
        'guides_title'=>'Rehberler · Başlık',
        'guides_intro'=>'Rehberler · Açıklama',
        'guides_ribbon'=>'Rehberler · Şerit başlığı',
    ] as $key=>$label) $fields[$key]=[$label,'text'];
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
        if ($type==='image' && strpos($key,'story_')===0) {
            // Suppress an inherited image without deleting the original attachment.
            if (!empty($_POST['hmth_hide'][$key])) { $next[$key]='hidden'; continue; }
        }
        if ($value==='' || ($type==='image' && $value==='0')) { unset($next[$key]); continue; }
        if ($type==='image' && (!ctype_digit($value) || !hmt_dc_cm_is_valid_media((int)$value))) return $error;
        if ($type==='url' && (!wp_http_validate_url($value) || wp_parse_url($value,PHP_URL_SCHEME)!=='https'
            || ($key==='video_url' && !preg_match('/\.(mp4|webm)$/i',wp_parse_url($value,PHP_URL_PATH))))) return $error;
        if (in_array($type,['percent','order'],true) && (!ctype_digit($value) || ($type==='percent' && (int)$value>100))) return $error;
        $next[$key] = $type==='url' ? esc_url_raw($value) : sanitize_textarea_field($value);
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
    $view_home = hmth_local_profile($prov,$city,$lang)['homepage'];
    echo '<form method="post" class="hmt-cm-card"><h2>İl ana sayfası · '.esc_html($prov[$lang]).' · '.strtoupper($lang).'</h2>';
    foreach (['tr','en'] as $l) echo '<a class="button" href="'.esc_url(add_query_arg('home_lang',$l)).'">'.strtoupper($l).'</a> ';
    if ($tab==='texts') {
        echo '<p>Genel anlatım üst başlığı, “Şehir rehberi” veya “City guide” yazan kartları değiştirir. Tek bir kart için kendi Üst başlık alanını kullanın. Alanı boş bırakırsanız mevcut varsayılan metin görünür.</p>';
        $profile = hmth_profile_shared($city,$lang,hmth_local_profile($prov,$city,$lang));
        $stories = substr_count($profile,'id="hmth-story-');
        $photos = substr_count($profile,'class="hmth-story-photo"');
        echo '<p>Anlatım sayısı '.(int)$stories.' · Fotoğraflı anlatım '.(int)$photos.' · En az 7 için eksik '.max(0,7-$photos).'</p>';
    }
    if (in_array($tab,['texts','images'],true)) {
        echo '<p>İlk yedi alan boşken de görünür. Sonraki kartlar önce fotoğraflı, ardından fotoğrafsız olarak ayrı sıralanır. Yeni anlatımı kaydettiğinizde bir sonraki satır açılır.</p>';
        echo '<p>İlk 7 sıra fotoğraflı tanıtım standardıdır. Bir anlatımı öne almak için sıra numarasını küçültün; fotoğrafı olmayan alan da listede kalır ve sonradan fotoğraf eklenebilir.</p>';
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
            $hidden = $value==='hidden';
            if ($hidden) $value='';
            $url=hmth_local_image($saved,$key);
            if (!$url && $key==='cover') $url=$view_home['legacy_home_cover'] ?? '';
            if (!$hidden && !$url && preg_match('/^story_(legacy-[a-z0-9_-]+)_image$/D',$key,$m)) $url=$view_home['legacy_story_images'][$m[1]] ?? '';
            echo '<img class="hmt-cm-thumb" alt="" '.($url?'src="'.esc_url($url).'"':'').'><input readonly class="hmt-cm-media-id" name="'.$name.'" value="'.esc_attr($value).'"><button type="button" class="button hmt-cm-pick">Medya seç</button> <button type="button" class="button hmt-cm-default">Varsayılan</button>';
            if (strpos($key,'story_')===0) {
                echo ' <label><input type="checkbox" name="hmth_hide['.esc_attr($key).']" value="1" '.checked($hidden,true,false).'> Kaynak fotoğrafını kullanma</label>';
            }
        } else {
            echo '<textarea class="widefat" name="'.$name.'" placeholder="'.esc_attr($field[2] ?? '').'">'.esc_textarea($value).'</textarea>';
        }
        echo '</td></tr>';
    }
    echo '</table>';
    submit_button($tab==='design' ? 'Ortak opaklığı kaydet' : 'Seçili dil için kaydet');
    echo '</form>';
    if ($tab==='images') {
        echo '<script>jQuery(function($){$(".hmt-cm-pick,.hmt-cm-default").on("click",function(){$(this).closest("tr").find("input[name^=hmth_hide]").prop("checked",false);});});</script>';
    }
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

// One reversible switch for verified province home pairs, never for Zonguldak.
function hmth_bulk_environment() {
    return class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path()!==null
        && (string)get_option('blog_public')==='0';
}

function hmth_bulk_home_pair($city, &$reason=null) {
    $reason = 'Registry veya ortak şablon doğrulanamadı.';
    if (!is_string($city) || $city==='' || $city==='zonguldak' || sanitize_key($city)!==$city
        || !hmth_bulk_environment() || !class_exists('HMT_Registry')
        || !function_exists('hmt_g15_hub_ids') || !shortcode_exists('hmt_integrated_province')
        || !is_callable(['HMT_Integrated_Pilot_020','bulk_home_has_source'])
        || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return [];
    $prov = HMT_Registry::province($city);
    if (!is_array($prov) || empty($prov['tr']) || empty($prov['en'])
        || !HMT_Integrated_Pilot_020::bulk_home_has_source($city)) return [];
    $hubs = hmt_g15_hub_ids();
    $pair = [];
    $reason = 'Yayında ve herkese açık TR/EN il kökleri doğrulanamadı.';
    foreach (['tr','en'] as $lang) {
        $id = (int) HMT_Registry::verified_page_id($city,$lang);
        $p = $id ? get_post($id) : null;
        if (!$p || $p->post_type!=='page' || $p->post_status!=='publish' || $p->post_password!==''
            || empty($hubs[$lang]) || (int)$p->post_parent!==(int)$hubs[$lang]
            || !HMT_Registry::translation_id($city,$lang) || pll_get_post_language($id,'slug')!==$lang
            || ($lang==='tr' && sanitize_title($p->post_name)!==$city) || !get_permalink($id)) return [];
        $pair[$lang]=$id;
    }
    $reason = 'Polylang’da karşılıklı TR/EN eşleşmesi yok.';
    if ($pair['tr']===$pair['en'] || (int)pll_get_post($pair['tr'],'en')!==$pair['en']
        || (int)pll_get_post($pair['en'],'tr')!==$pair['tr']) return [];
    $reason = '';
    return $pair;
}

function hmth_bulk_home_selection() {
    $saved = get_option('hmt_dc_bulk_home_pairs',[]);
    return hmth_bulk_environment() && is_array($saved) ? $saved : [];
}

function hmth_bulk_home_selected($city) {
    if ($city==='zonguldak') return false;
    $selected = hmth_bulk_home_selection()[$city] ?? [];
    if (!$selected) return false;
    static $checked = [];
    static $notified = [];
    if (!array_key_exists($city,$checked)) $checked[$city] = hmth_bulk_home_pair($city);
    $current = $checked[$city];
    if (!$current) return false;
    // The saved pair is an opt-in record. If a root ID changed but the current
    // TR/EN pair is still verified, follow the province instead of silently
    // restoring the old design.
    if ($selected !== $current && empty($notified[$city])) {
        $notified[$city] = true;
        do_action('hmt_bulk_home_pair_changed',$city,$selected,$current);
    }
    return true;
}

function hmth_bulk_home_audit() {
    $ready = $waiting = [];
    if (class_exists('HMT_Registry')) {
        foreach (array_keys(HMT_Registry::catalog()['provinces'] ?? []) as $city) {
            if ($city==='zonguldak') continue;
            $pair=hmth_bulk_home_pair($city,$reason);
            if ($pair) $ready[$city]=$pair;
            else $waiting[$city]=$reason;
        }
    }
    return [$ready,$waiting];
}

function hmth_bulk_home_save($value) {
    if (!current_user_can('manage_options') || !is_admin() || !hmth_bulk_environment()
        || !in_array($value,['on','off'],true)) return ['type'=>'error','text'=>'Toplu seçim yalnız indekslemeye kapalı test sitesinde yapılabilir.'];
    check_admin_referer('hmth_bulk_home','hmth_bulk_home_nonce');
    $before=hmth_bulk_home_selection();
    $after=[];
    if ($value==='on') {
        [$after]=hmth_bulk_home_audit();
        if (!$after) return ['type'=>'error','text'=>'Doğrulanmış TR/EN sayfa çifti yok; değişiklik yapılmadı.'];
    }
    if ($after!==$before) {
        if (!update_option('hmt_dc_bulk_home_pairs',$after,false)) return ['type'=>'error','text'=>'Toplu seçim kaydedilemedi.'];
        $ids=[];
        foreach (array_merge(array_values($before),array_values($after)) as $pair) {
            if (is_array($pair)) foreach ($pair as $id) if (is_int($id) && $id>0) $ids[$id]=true;
        }
        foreach (array_keys($ids) as $id) if ($url=get_permalink($id)) do_action('litespeed_purge_url',$url);
    }
    return ['type'=>'success','text'=>$value==='on'
        ? sprintf('%d il ana sayfası TR/EN ortak şablona seçildi. Zonguldak değişmedi.',count($after))
        : 'Toplu seçim kapandı; önceki il seçimleri geri geldi. Kayıtlar silinmedi.'];
}

function hmth_bulk_home_panel() {
    if (!hmth_bulk_environment()) return;
    [$ready,$waiting]=hmth_bulk_home_audit();
    $selected=hmth_bulk_home_selection();
    $valid=0;
    foreach ($ready as $city=>$pair) if (hmth_bulk_home_selected($city)) $valid++;
    echo '<h3>İl ana sayfaları · toplu geçiş</h3><p>Zonguldak bu geçişin dışındadır. Alt sayfalara ve kayıtlı WordPress içeriğine dokunulmaz.</p>';
    echo '<p>Doğrulanmış il: '.count($ready).' / 80 · Bu düğmeyle seçili ve doğrulanmış: '.$valid.' · Registry’de bekleyen: '.count($waiting).'</p>';
    if (count($ready)+count($waiting)!==80) echo '<p>Registry’deki il sayısı 80 ile eşleşmiyor; ülke geneli kabul tamamlanmadı.</p>';
    if ($waiting) {
        echo '<details><summary>Bekleyen iller ve nedenleri</summary><ul>';
        foreach ($waiting as $city=>$reason) echo '<li>'.esc_html($city.' — '.$reason).'</li>';
        echo '</ul></details>';
    }
    echo '<form method="post">';
    wp_nonce_field('hmth_bulk_home','hmth_bulk_home_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_bulk_home">';
    if ($ready) echo '<button class="button button-primary" name="hmth_bulk_home" value="on">'.($selected?'Doğrulanmış illeri yeniden toplu eşleştir':'Doğrulanmış illeri topluca geçir').'</button> ';
    if ($selected) echo '<button class="button" name="hmth_bulk_home" value="off">Toplu geçişi geri al</button>';
    echo '</form>';
}

// Read existing province content as data. No old scripts, shortcode or HTML is rendered.
/** Resolve a stored image URL without assuming one city, host or old HTML layout. */
function hmth_existing_https($url) {
    $url = html_entity_decode(trim((string)$url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($url === '' || preg_match('/[\x00-\x20<>]/', $url) || preg_match('~^(?:data|javascript):~i', $url)) return '';
    if (strpos($url, '//') === 0) $url = 'https:' . $url;
    elseif ($url[0] === '/' && function_exists('home_url')) $url = rtrim(home_url('/'), '/') . $url;
    elseif (!preg_match('~^https?://~i', $url) && function_exists('home_url')) $url = rtrim(home_url('/'), '/') . '/' . ltrim($url, '/');
    $parts = wp_parse_url($url);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])
        || isset($parts['user']) || isset($parts['pass'])) return '';
    return $url;
}
/** Registrable site domain without a full public-suffix dependency. */
function hmth_existing_site_domain($host) {
    $host = strtolower(trim((string)$host, '.'));
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) return $host;
    $parts = explode('.', $host);
    if (count($parts) <= 2) return $host;
    $last2 = implode('.', array_slice($parts, -2));
    if (in_array($last2, ['com.tr','co.uk','org.tr','net.tr','gov.tr','edu.tr'], true)) {
        return count($parts) >= 3 ? implode('.', array_slice($parts, -3)) : $last2;
    }
    return $last2;
}
/** True when the host is the site itself (including subdomains) or a known stock source. */
function hmth_existing_image_host_allowed($host) {
    $host = strtolower(trim((string)$host, '.'));
    if ($host === '') return false;
    if (in_array($host, ['images.pexels.com', 'images.unsplash.com'], true)) return true;
    $site = function_exists('home_url') ? strtolower((string)wp_parse_url(home_url('/'), PHP_URL_HOST)) : '';
    if ($site === '' && !empty($_SERVER['HTTP_HOST'])) $site = strtolower((string)$_SERVER['HTTP_HOST']);
    if ($site === '') $site = 'hellomyturkiye.com';
    return hmth_existing_site_domain($host) === hmth_existing_site_domain($site);
}
function hmth_existing_image($node) {
    if (!$node instanceof DOMElement) return '';
    $url = $node->getAttribute('src');
    if (!$url) $url = $node->getAttribute('data-src');
    if (!$url) $url = $node->getAttribute('data-bg');
    if (!$url && ($srcset = $node->getAttribute('srcset') ?: $node->getAttribute('data-srcset'))) {
        $first = trim((string)strtok($srcset, ','));
        $url = trim((string)strtok($first, ' '));
    }
    if (!$url) {
        foreach (['style', 'background'] as $attr) {
            if (preg_match('~\burl\(\s*["\']?([^"\'\s)]+)~i', $node->getAttribute($attr), $m)) { $url = $m[1]; break; }
        }
    }
    $url = hmth_existing_https($url);
    if ($url === '') return '';
    $parts = wp_parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    $path = (string)($parts['path'] ?? '');
    if (!hmth_existing_image_host_allowed($host) || !preg_match('~\.(?:jpe?g|png|webp|avif|gif)$~i', $path)) return '';
    if (preg_match('~(?:placeholder|no-?image|default-image|transparent|blank\.)~i', $path)) return '';
    return $url;
}
/** Reject a photo that visibly belongs to another province. */
function hmth_existing_image_for_city($url, $city, $prov = []) {
    if (!is_string($url) || $url === '') return '';
    $hay = function_exists('remove_accents') ? remove_accents(wp_parse_url($url, PHP_URL_PATH)) : strtolower((string)wp_parse_url($url, PHP_URL_PATH));
    $hay = strtolower((string)$hay);
    $tokens = preg_split('/[^a-z0-9]+/', $hay, -1, PREG_SPLIT_NO_EMPTY);
    $own = function_exists('remove_accents') ? strtolower(remove_accents((string)$city)) : strtolower((string)$city);
    $catalog = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog') ? (array)(HMT_Registry::catalog()['provinces'] ?? []) : [];
    if (!$catalog && is_array($prov) && !empty($prov['_catalog'])) $catalog = (array)$prov['_catalog'];
    foreach (array_keys($catalog) as $slug) {
        if ($slug === '' || $slug === $city) continue;
        $needle = function_exists('remove_accents') ? strtolower(remove_accents($slug)) : strtolower($slug);
        if ($needle !== '' && in_array($needle, $tokens, true) && !in_array($own, $tokens, true)) return '';
    }
    return $url;
}
/** Background image declared in an embedded style rule for this card's own class. */
function hmth_existing_css_image($x, $doc, $node, $city_name, $prov = []) {
    if (!$node instanceof DOMElement) return '';
    $subjects = array($node);
    foreach ($x->query('.//*[@class]', $node) as $child) $subjects[] = $child;
    foreach ($x->query('//style') as $style) {
        if (!preg_match_all('~([^{}]+)\{([^{}]*)\}~s', $style->textContent, $blocks, PREG_SET_ORDER)) continue;
        foreach ($blocks as $block) {
            foreach ($subjects as $subject) {
                $classes = array_filter(preg_split('/\s+/', trim($subject->getAttribute('class'))));
                foreach ($classes as $class) {
                    if (!preg_match('~\.' . preg_quote($class, '~') . '(?![\w-])~', $block[1])) continue;
                    $image = $doc->createElement('span');
                    $image->setAttribute('style', $block[2]);
                    $url = hmth_existing_image($image);
                    if ($url !== '') return hmth_existing_image_for_city($url, $city_name, $prov);
                }
            }
        }
    }
    return '';
}
function hmth_existing_text($value,$max=12000) {
    $value=html_entity_decode((string)$value,ENT_QUOTES | ENT_HTML5,'UTF-8');
    $value=preg_replace('/[ \t\r\f\v]+/u',' ',wp_strip_all_tags($value));
    return mb_substr(trim((string)$value),0,$max,'UTF-8');
}
/** Normalize text for an identity comparison, never for display. */
function hmth_existing_key($value) {
    $value = function_exists('remove_accents') ? remove_accents((string)$value) : (string)$value;
    return strtolower(preg_replace('/\s+/u', ' ', trim($value)));
}
/** One card's own heading, copy and photo. No neighbouring card is consulted. */
function hmth_existing_card($x, $node, $lang, $city_name, $prov = []) {
    $first = static fn($q, $base) => $x->query($q, $base)->item(0);
    $pick = static fn($q, $base) => hmth_existing_text($first($q, $base)->textContent ?? '');
    $title = $pick('.//h2 | .//h3 | .//h4 | .//h5', $node);
    if ($title === '') {
        foreach ($x->query('.//strong | .//summary', $node) as $strong) {
            $candidate = hmth_existing_text($strong->textContent, 300);
            if ($candidate !== '' && mb_strlen($candidate) <= 160) { $title = $candidate; break; }
        }
    }
    if ($title === '' || hmth_existing_key($title) === hmth_existing_key($city_name)) return [];
    $stop = ['keşfet','kesfet','devamını oku','devamini oku','detay','detaylar','read more','explore','details','incele','görüntüle','goruntule'];
    $parts = [];
    foreach ($x->query('.//p | .//li', $node) as $para) {
        if (!$para instanceof DOMElement) continue;
        $link = $x->query('ancestor::a | ancestor::button | ancestor::nav | ancestor::footer', $para)->item(0);
        if ($link && !($link instanceof DOMElement && $link->isSameNode($node))) continue;
        $text = hmth_existing_text($para->textContent);
        if ($text === '' || mb_strlen($text) < 8 || in_array(hmth_existing_key($text), $stop, true)) continue;
        $parts[hmth_existing_key($text)] = $text;
    }
    $body = implode("\n\n", array_values($parts));
    if ($body === '') return [];
    $image = '';
    if (!($image = hmth_existing_image($node))) {
        foreach ($x->query('.//img | .//*[@style or @background or @data-src or @srcset]', $node) as $candidate) {
            $image = hmth_existing_image($candidate);
            if ($image !== '') break;
        }
    }
    if ($image === '') $image = hmth_existing_css_image($x, $node->ownerDocument, $node, $city_name, $prov);
    $image = hmth_existing_image_for_city($image, $city_name, $prov);
    return [$title, $body, $image];
}
function hmth_extract_existing_home($html,$city_name,$lang,$prov=[]) {
    if (!class_exists('DOMDocument') || !is_string($html) || strlen($html)>2500000) return [];
    $doc=new DOMDocument();
    if (!$doc->loadHTML('<meta charset="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return [];
    $x=new DOMXPath($doc);
    $has=static fn($c)=>"contains(concat(' ', normalize-space(@class), ' '), ' ".$c." ')";
    $first=static fn($q,$base)=>$x->query($q,$base)->item(0);
    $pick=static fn($p,$base)=>hmth_existing_text($first($p,$base)->textContent??'');
    $city_key=hmth_existing_key($city_name);
    if ($city_key==='') return [];
    // Identity comes from the visible H1 on this page, never from a Düzce-only wrapper class.
    $hero=null;
    foreach($x->query('//h1') as $h1){
        if(strpos(hmth_existing_key($h1->textContent),$city_key)===false) continue;
        $node=$h1->parentNode;
        while($node instanceof DOMElement){
            $tag=strtolower($node->tagName);
            $class=' '.$node->getAttribute('class').' ';
            if($tag==='header' || in_array($tag,['section','main','article'],true)
                || preg_match('~(?:hero|kapak|cover|banner|masthead)~i',$class)) { $hero=$node; break; }
            $node=$node->parentNode;
        }
        $hero=$hero ?: $h1->parentNode;
        break;
    }
    if(!$hero instanceof DOMElement) return [];
    $out=['hero'=>$pick('.//p',$hero),'slogan'=>'','cover'=>'','intro'=>'','districts'=>[],'stories'=>[]];
    foreach(['ht-badge','hmt-dz-kicker','badge','kicker','eyebrow','slogan','ust-yazi','subtitle'] as $class){
        $value=$pick('.//*['.$has($class).']',$hero);
        if($value!=='') { $out['slogan']=$value; break; }
    }
    if($out['slogan']===''){
        foreach($x->query('.//small | .//span', $hero) as $small){
            $value=hmth_existing_text($small->textContent,300);
            if($value!=='' && mb_strlen($value)<=120) { $out['slogan']=$value; break; }
        }
    }
    // Cover: hero's own image/background first, then a style rule that names one of hero's own classes.
    $hero_nodes=[$hero];
    foreach($x->query('.//*[@style or @background or @data-src or @data-bg or @srcset or self::img]',$hero) as $node) $hero_nodes[]=$node;
    foreach($hero_nodes as $node){ if($out['cover']=hmth_existing_image($node)) break; }
    if(!$out['cover']){
        $tokens=array_filter(preg_split('/\s+/',trim($hero->getAttribute('class'))));
        if($hero->getAttribute('id')!=='') $tokens[]='#'.$hero->getAttribute('id');
        foreach($x->query('//style') as $style){
            if(!preg_match_all('~([^{}]+)\{([^{}]*)\}~s',$style->textContent,$blocks,PREG_SET_ORDER)) continue;
            foreach($blocks as $block){
                $selector=$block[1];
                $named=false;
                foreach($tokens as $token){
                    $needle=$token[0]==='#' ? '~'.preg_quote($token,'~').'(?![\w-])~' : '~\.'.preg_quote($token,'~').'(?![\w-])~';
                    if(preg_match($needle,$selector)) { $named=true; break; }
                }
                if(!$named) continue;
                $image=$doc->createElement('span');
                $image->setAttribute('style',$block[2]);
                if($out['cover']=hmth_existing_image($image)) break 2;
            }
        }
    }
    $intro=[];
    foreach ($x->query('.//p',$hero) as $para) {
        if ($x->query('ancestor::a | ancestor::button',$para)->length) continue;
        $text=hmth_existing_text($para->textContent);
        if ($text!=='' && $text!==$out['hero']) $intro[]=$text;
    }
    foreach($x->query('//*['.$has('ht-info-text').' or '.$has('info-text').' or '.$has('intro-text').' or '.$has('lead').' or '.$has('aciklama').']') as $node) {
        if($x->query('ancestor::section['.$has('ht-block').'] | ancestor::nav | ancestor::footer',$node)->length) continue;
        $t=hmth_existing_text($node->textContent);
        if (!$t || $t===$out['hero']) continue;
        if (empty($out['heading'])) $out['heading']=$pick('./preceding-sibling::*[1][self::h2 or self::h3]', $node);
        $intro[]=$t;
    }
    $out['intro']=implode("\n\n",array_unique(array_filter($intro)));
    // Districts: known province names from the Registry when available, otherwise a real card marker.
    $known=[];
    foreach((array)($prov['districts']??[]) as $name) if(is_string($name) && trim($name)!=='') $known[hmth_existing_key($name)]=$name;
    $district_nodes=[];
    foreach(['ht-district-card','hmt-dz-district','district-card','ilce-card','district-item','ilce-item'] as $class){
        foreach($x->query('//*['.$has($class).']') as $node) $district_nodes[]=$node;
    }
    foreach($district_nodes as $node){
        $name=$pick('.//h2 | .//h3 | .//h4 | .//strong | .//summary',$node);
        if($name==='' || preg_match('/^\d+\.\s*(İlçe|District)$/iu',$name)) continue;
        $name_key=hmth_existing_key($name);
        if($known){
            $matched='';
            foreach($known as $key=>$label){ if($name_key===$key || strpos($name_key,$key)!==false || strpos($key,$name_key)!==false){ $matched=$label; break; } }
            if($matched==='') continue;
            $name=$matched;
        }
        $key=sanitize_title($name);
        if(isset($out['districts'][$key])) continue;
        $description='';
        foreach($x->query('.//p | .//span | .//em',$node) as $para){
            $text=hmth_existing_text($para->textContent);
            if($text!=='' && hmth_existing_key($text)!==hmth_existing_key($name)
                && !in_array(hmth_existing_key($text),['kesfet','explore','detay','detaylar'],true)) { $description=$text; break; }
        }
        $official=''; $destination=''; $map='';
        foreach($x->query('.//a[@href]',$node) as $link){
            $href=hmth_existing_https($link->getAttribute('href'));
            if($href==='') continue;
            if(stripos($href,'google.com/maps')!==false){ $map=$href; continue; }
            $label=hmth_existing_key($link->textContent.' '.$link->getAttribute('class'));
            if($official==='' && preg_match('~(?:resmi|official|site|belediye|kurum)~',$label)) $official=$href;
        }
        if($map!=='' && preg_match('~[?&]destination=([^&]+)~',$map,$m)) $destination=urldecode($m[1]);
        $row=['name'=>$name,$lang=>$description,'official'=>$official];
        if($destination!=='') $row['destination']=$destination;
        $out['districts'][$key]=$row;
    }
    // Recognize only paired literal title/text fields for a card present in this stored page.
    $details=[];
    $quoted='"(?:[^"\\\\]|\\\\.)*"';
    $single="'(?:[^'\\\\]|\\\\.)*'";
    foreach($x->query('//script[not(@src)]') as $script){
        $code=$script->textContent;
        preg_match_all('~(?:\{|,)\s*([a-zA-Z0-9_-]{1,50})\s*:\s*\{\s*title\s*:\s*('.$quoted.'|'.$single.')\s*,\s*text\s*:\s*('.$quoted.'|'.$single.')~s',
            $code,$hits,PREG_SET_ORDER);
        foreach($hits as $row){
            $title=json_decode($row[2],true); if(!is_string($title)) $title=stripcslashes(substr($row[2],1,-1));
            $body=json_decode($row[3],true); if(!is_string($body)) $body=stripcslashes(substr($row[3],1,-1));
            if (is_string($title) && is_string($body)) $details[$row[1]]=array_key_exists($row[1],$details)
                ? null : [hmth_existing_text($title,300),hmth_existing_text($body)];
        }
        // JSON-shaped stores are data too; walk them without executing anything.
        $json=json_decode(trim($code),true);
        if(is_array($json)){
            $walk=static function($value,$id='') use (&$walk,&$details){
                if(!is_array($value)) return;
                if(isset($value['title'],$value['text']) && is_string($value['title']) && is_string($value['text'])){
                    $key=sanitize_key($id!==''?$id:$value['title']);
                    if($key!=='') $details[$key]=array_key_exists($key,$details)?null:[hmth_existing_text($value['title'],300),hmth_existing_text($value['text'])];
                }
                foreach($value as $child_key=>$child) $walk($child,is_string($child_key)?$child_key:'');
            };
            $walk($json);
        }
    }
    $seen=[];
    foreach($x->query('//*['.$has('ht-interest-card').']') as $node){
        if(!preg_match('~^openFullDetail\(\s*event\s*,\s*["\']([a-zA-Z0-9_-]{1,50})["\']\s*\)\s*;?$~',$node->getAttribute('onclick'),$m)) continue;
        [$title,$body]=$details[$m[1]]??['',''];
        if($title==='' || $body==='') continue;
        $key=hmth_existing_key($title);
        if(isset($seen[$key])) continue;
        $seen[$key]=true;
        $image='';
        if($image=hmth_existing_image($node)){}
        else foreach($x->query('.//img | .//*[@style or @background]', $node) as $candidate){ if($image=hmth_existing_image($candidate)) break; }
        if($image==='') $image=hmth_existing_css_image($x,$doc,$node,$city_name,$prov);
        $out['stories']['legacy-'.sanitize_key($m[1])]=[$title,$body,hmth_existing_image_for_city($image,$city_name,$prov)];
    }
    // Static cards in any existing city home; photo and copy stay on the same card.
    $card_classes=['ht-place-card','ht-guide-card','hmt-dz-card','ht-info-card','story-card','place-card','guide-card','feature-card','info-card'];
    $selector=[];
    foreach($card_classes as $class) $selector[]=$has($class);
    $selector[]=$has('card');
    $selector[]=$has('story');
    $nodes=[];
    foreach($x->query('//*['.implode(' or ',$selector).']') as $node) $nodes[]=$node;
    foreach($x->query('//article') as $node) $nodes[]=$node;
    foreach($nodes as $node){
        if($x->query('ancestor::nav | ancestor::footer | ancestor::aside | ancestor::header',$node)->length) continue;
        $nodeClass=' '.strtolower($node->getAttribute('class')).' ';
        if(preg_match('~(?:comment|reply|widget|menu|breadcrumb|sidebar|pagination|share|social)~',$nodeClass)) continue;
        if($x->query('ancestor::*['.implode(' or ',$selector).']',$node)->length) continue;
        $card=hmth_existing_card($x,$node,$lang,$city_name,$prov);
        if(!$card) continue;
        [$title,$body,$image]=$card;
        if($title==='') continue;
        $key=hmth_existing_key($title);
        if(isset($seen[$key])) continue;
        $seen[$key]=true;
        $out['stories']['legacy-'.substr(hash('sha256',$title),0,14)]=[$title,$body,$image];
        if(count($out['stories'])>=40) break;
    }
    return $out;
}
/** Read every stored source of the same page; old builder data is data, not code. */
function hmth_existing_home_sources($post) {
    $sources = array('post_content' => (string) ($post->post_content ?? ''));
    if (!function_exists('get_post_meta')) return $sources;
    foreach (array('_elementor_data','panels_data','_et_pb_shortcode_content','_fl_builder_data','_wpb_shortcodes_custom_css') as $key) {
        $raw = get_post_meta((int) $post->ID, $key, true);
        if (is_array($raw) || is_object($raw)) $raw = function_exists('wp_json_encode') ? wp_json_encode($raw) : json_encode($raw);
        if (is_string($raw) && trim($raw) !== '') $sources[$key] = $raw;
    }
    return $sources;
}
/** First real value wins; stories are deduplicated by their visible title. */
function hmth_merge_existing_home($data, $found) {
    if (!is_array($found) || !$found) return $data;
    foreach (array('hero','slogan','cover','intro','heading') as $key) {
        if (empty($data[$key]) && !empty($found[$key])) $data[$key] = $found[$key];
    }
    foreach ((array)($found['districts'] ?? []) as $key => $row) {
        if (!isset($data['districts'][$key])) $data['districts'][$key] = $row;
    }
    $titles = [];
    foreach ((array)($data['stories'] ?? []) as $row) $titles[hmth_existing_key($row[0] ?? '')] = true;
    foreach ((array)($found['stories'] ?? []) as $key => $row) {
        $title = hmth_existing_key($row[0] ?? '');
        if ($title === '' || isset($titles[$title])) continue;
        $titles[$title] = true;
        $data['stories'][$key] = $row;
    }
    return $data;
}
function hmth_existing_home_profile($prov,$city,$lang) {
    if ($city==='zonguldak' || !in_array($lang,['tr','en'],true) || !function_exists('get_post')
        || !hmth_bulk_home_selected($city)) return $prov;
    $id=(int)HMT_Registry::verified_page_id($city,$lang);
    $post=$id ? get_post($id) : null;
    if (!$post || $post->post_status!=='publish' || $post->post_password!=='' || pll_get_post_language($id,'slug')!==$lang) return $prov;
    static $cache=[];
    $key=$id.'|'.$lang;
    if (!isset($cache[$key])) {
        $context=$prov;
        if (class_exists('HMT_Registry') && method_exists('HMT_Registry','catalog')) $context['_catalog']=(array)(HMT_Registry::catalog()['provinces']??[]);
        $data=['hero'=>'','slogan'=>'','cover'=>'','intro'=>'','districts'=>[],'stories'=>[]];
        foreach (hmth_existing_home_sources($post) as $source) {
            $found=hmth_extract_existing_home($source,(string)($prov[$lang]??$city),$lang,$context);
            $data=hmth_merge_existing_home($data,$found);
            // Enough real material from the first source: do not keep scanning.
            if (!empty($data['cover']) && count($data['stories'])>=7 && !empty($data['districts'])) break;
        }
        $cache[$key]=$data;
    }
    $data=$cache[$key];
    if (!$data) return $prov;
    $hp=&$prov['homepage'];
    // Central and panel values win field by field; legacy only fills a real gap.
    if (empty($hp['heading'][$lang]) && !empty($data['heading'])) $hp['heading'][$lang]=$data['heading'];
    if (empty($hp['intro'][$lang]) && $data['intro']) $hp['intro'][$lang]=$data['intro'];
    if (empty($hp['slogan'][$lang]) && $data['slogan']) $hp['slogan'][$lang]=$data['slogan'];
    if (empty($hp['legacy_home_hero'])) $hp['legacy_home_hero']=$data['hero'];
    if (empty($hp['legacy_home_cover'])) $hp['legacy_home_cover']=$data['cover'];
    if (empty($hp['district_details']) && $data['districts']) {
        $hp['district_details']=array_values($data['districts']);
        $prov['districts']=array_column($hp['district_details'],'name');
        $hp['legacy_district_subset']=true;
    }
    $headings=array_map('hmth_existing_key',array_values((array)($hp['story_headings'][$lang]??[])));
    if(!isset($hp['story_sections']) || !is_array($hp['story_sections'])) $hp['story_sections']=[];
    if(!isset($hp['story_headings']) || !is_array($hp['story_headings'])) $hp['story_headings']=[];
    if(!isset($hp['story_headings'][$lang]) || !is_array($hp['story_headings'][$lang])) $hp['story_headings'][$lang]=[];
    if(!isset($prov['profile'][$lang]) || !is_array($prov['profile'][$lang])) $prov['profile'][$lang]=[];
    if(!isset($hp['legacy_story_images']) || !is_array($hp['legacy_story_images'])) $hp['legacy_story_images']=[];
    foreach($data['stories'] as $story_id=>[$title,$body,$image]){
        if(isset($prov['profile'][$lang][$story_id]) || in_array(hmth_existing_key($title),$headings,true)) continue;
        $hp['story_sections'][]=$story_id;
        $hp['story_headings'][$lang][$story_id]=$title;
        if($image!=='') $hp['legacy_story_images'][$story_id]=$image;
        $prov['profile'][$lang][$story_id]=$body;
        $headings[]=hmth_existing_key($title);
    }
    return $prov;
}
function hmth_existing_home_topic_link($city,$topic,$lang) {
    if (!function_exists('hmt_dc_topic_page_pair')) return 0;
    $pair=hmt_dc_topic_page_pair($city,$topic);
    $id=(int)($pair[$lang]??0);
    // A single unambiguous EN page under this EN root is a real target even
    // when the TR pair is missing. Several numbered pages are never guessed.
    if (!$id && $lang==='en' && function_exists('hmt_dc_topic_page_id') && function_exists('get_post_ancestors')) {
        $ambiguous=null;
        $en=hmt_dc_topic_page_id($city,$topic,'en',$ambiguous);
        $root=(int)HMT_Registry::verified_page_id($city,'en');
        $post=$en?get_post($en):null;
        if ($en && !$ambiguous && $root && $post && $post->post_type==='page' && $post->post_status==='publish'
            && $post->post_password==='' && pll_get_post_language($en,'slug')==='en'
            && in_array($root,array_map('intval',get_post_ancestors($en)),true)) $id=$en;
    }
    if ($id || $lang!=='en' || !hmth_bulk_home_selected($city) || empty($pair['tr'])
        || !function_exists('get_post_ancestors')) return $id;
    // Duplicate English slugs are never guessed: use the reciprocal translation
    // of the single, verified Turkish topic, only under this English province.
    $id=(int)pll_get_post($pair['tr'],'en');
    $root=(int)HMT_Registry::verified_page_id($city,'en');
    $p=$id ? get_post($id) : null;
    if (!$root || !$p || $p->post_type!=='page' || $p->post_status!=='publish' || $p->post_password!==''
        || pll_get_post_language($id,'slug')!=='en' || (int)pll_get_post($id,'tr')!==(int)$pair['tr']
        || hmt_dc_topic_from_slug($p->post_name)!==$topic || !in_array($root,array_map('intval',get_post_ancestors($id)),true)) return 0;
    return $id;
}
