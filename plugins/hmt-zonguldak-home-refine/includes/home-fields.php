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

// These empty slots are editable in the panel, never published as invented content.
function hmth_panel_story_specs($prov, $lang, $saved) {
    $prov['homepage']['local_fields'] = $saved;
    $specs = hmth_shared_story_specs($prov,$lang);
    $slots = max(7, count($specs)+1);
    for ($n=1; count($specs)<$slots; $n++) {
        $id = 'extra-'.$n;
        if (!isset($specs[$id])) $specs[$id] = [$id, 'Yeni anlatım bölümü', '', ''];
    }
    return $specs;
}

function hmth_panel_fields($city,$lang,$tab,$prov,$saved) {
    $prov = hmth_local_profile($prov,$city,$lang);
    $hp = $prov['homepage'];
    if ($tab === 'seo') return ['social_image'=>['Paylaşım görseli','image']];
    if ($tab === 'design') return ['shade'=>['Kapak metin kutusu opaklığı (%)','percent',18]];
    $images = $tab === 'images';
    $fields = $images ? ['cover'=>['Kapak','image']] : [
        'slogan'=>['Slogan','text',$hp['slogan'][$lang] ?? ''],
        'hero'=>['Kapak tanıtımı','text',($hp['legacy_home_hero'] ?? '') ?: ($hp['intro'][$lang] ?? '')],
        'intro'=>['Şehri tanıyın','text',$hp['intro'][$lang] ?? ''],
    ];
    $specs = hmth_panel_story_specs($prov,$lang,$saved);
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
    $view_home = hmth_local_profile($prov,$city,$lang)['homepage'];
    echo '<form method="post" class="hmt-cm-card"><h2>İl ana sayfası · '.esc_html($prov[$lang]).' · '.strtoupper($lang).'</h2>';
    foreach (['tr','en'] as $l) echo '<a class="button" href="'.esc_url(add_query_arg('home_lang',$l)).'">'.strtoupper($l).'</a> ';
    if ($tab==='texts') {
        $profile = hmth_profile_shared($city,$lang,hmth_local_profile($prov,$city,$lang));
        $stories = substr_count($profile,'id="hmth-story-');
        $photos = substr_count($profile,'class="hmth-story-photo"');
        echo '<p>Anlatım sayısı '.(int)$stories.' · Fotoğraflı anlatım '.(int)$photos.' · En az 7 için eksik '.max(0,7-$photos).'</p>';
    }
    if (in_array($tab,['texts','images'],true)) {
        echo '<p>En az 7 anlatım alanı düzenlenebilir. Boş başlık veya anlatım ziyaretçiye gösterilmez. Hazır bölümler yediyi geçtiğinde yeni alan açılmaya devam eder.</p>';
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
            if (!$url && $key==='cover') $url=$view_home['legacy_home_cover'] ?? '';
            if (!$url && preg_match('/^story_(legacy-[a-z0-9_-]+)_image$/D',$key,$m)) $url=$view_home['legacy_story_images'][$m[1]] ?? '';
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
    if (!array_key_exists($city,$checked)) $checked[$city] = hmth_bulk_home_pair($city);
    return $selected === $checked[$city];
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
    foreach ($ready as $city=>$pair) if (($selected[$city]??null)===$pair) $valid++;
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
function hmth_existing_https($url) {
    $url = html_entity_decode(trim((string)$url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = wp_parse_url($url);
    return is_array($parts) && ($parts['scheme']??'')==='https' && !empty($parts['host'])
        && !isset($parts['user'],$parts['pass']) && !isset($parts['user']) && !isset($parts['pass'])
        && !preg_match('/[\x00-\x20<>]/',$url) ? $url : '';
}
function hmth_existing_image($node) {
    if (!$node instanceof DOMElement) return '';
    $url = $node->getAttribute('src');
    if (!$url && preg_match('~\burl\(\s*["\']?(https://[^"\'\s)]+)~i',$node->getAttribute('style'),$m)) $url=$m[1];
    $url=hmth_existing_https($url);
    $parts=$url ? wp_parse_url($url) : [];
    $host=strtolower($parts['host']??'');
    $path=$parts['path']??'';
    if (!in_array($host,['staging.hellomyturkiye.com','hellomyturkiye.com','www.hellomyturkiye.com','images.pexels.com','images.unsplash.com'],true)
        || !preg_match('~\.(?:jpe?g|png|webp|avif)(?:$)~i',$path) && $host!=='images.unsplash.com'
        || preg_match('~(?:/5319469/|denizli-pamukkale\.jpg$)~i',$path)) return '';
    return $url;
}
function hmth_existing_text($value,$max=12000) {
    $value=html_entity_decode((string)$value,ENT_QUOTES | ENT_HTML5,'UTF-8');
    $value=preg_replace('/[ \t\r\f\v]+/u',' ',wp_strip_all_tags($value));
    return mb_substr(trim((string)$value),0,$max,'UTF-8');
}
function hmth_extract_existing_home($html,$city_name,$lang) {
    if (!class_exists('DOMDocument') || !is_string($html) || strlen($html)>1000000
        || (strpos($html,'ht-wrapper')===false && strpos($html,'hmt-duzce-main')===false)) return [];
    $doc=new DOMDocument();
    if (!$doc->loadHTML('<meta charset="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return [];
    $x=new DOMXPath($doc);
    $has=static fn($c)=>"contains(concat(' ', normalize-space(@class), ' '), ' ".$c." ')";
    $root=$x->query('//*['.$has('ht-wrapper').' or '.$has('hmt-duzce-main').']');
    if (!$root || $root->length!==1) return [];
    $root=$root->item(0);
    $first=static fn($q,$base)=>$x->query($q,$base)->item(0);
    $pick=static fn($p,$base)=>hmth_existing_text($first($p,$base)->textContent??'');
    $hero=$first('.//*['.$has('ht-hero').' or '.$has('hmt-dz-hero').']',$root);
    if (!$hero || stripos(remove_accents($pick('.//h1',$hero)),remove_accents($city_name))===false) return [];
    $out=['hero'=>$pick('.//p',$hero),'slogan'=>$pick('.//*['.$has('ht-badge').' or '.$has('hmt-dz-kicker').']',$hero),
          'cover'=>'','intro'=>'','districts'=>[],'stories'=>[]];
    foreach(array_merge([$hero],iterator_to_array($x->query('.//*[@style or self::img]',$hero))) as $node){
        if ($out['cover']=hmth_existing_image($node)) break;
    }
    if (!$out['cover'] && strpos(' '.$hero->getAttribute('class').' ',' hmt-dz-hero ')!==false) {
        foreach ($x->query('//style') as $style) {
            if (!preg_match('~(?:^|\})\s*\.hmt-dz-hero\s*\{([^{}]*)\}~s',$style->textContent,$m)) continue;
            $image=$doc->createElement('span');
            $image->setAttribute('style',$m[1]);
            if ($out['cover']=hmth_existing_image($image)) break;
        }
    }
    $intro=[];
    foreach($x->query('.//*['.$has('ht-info-text').']',$root) as $node) {
        if ($x->query('ancestor::section['.$has('ht-block').']',$node)->length) continue;
        if ($t=hmth_existing_text($node->textContent)) $intro[]=$t;
    }
    $out['intro']=implode("\n\n",array_unique($intro));
    foreach($x->query('.//*['.$has('ht-district-card').']',$root) as $node){
        $name=$pick('.//h4 | .//h3',$node);
        if (!$name || preg_match('/^\d+\.\s*(İlçe|District)$/iu',$name)) continue;
        $official=$first('.//a['.$has('ht-dist-site').']',$node);
        $out['districts'][sanitize_title($name)]=['name'=>$name,$lang=>$pick('.//p',$node),
           'official'=>hmth_existing_https($official instanceof DOMElement ? $official->getAttribute('href') : '')];
    }
    foreach($x->query('.//*['.$has('hmt-dz-district').']/a',$root) as $node) {
        $name=$pick('./strong',$node);
        if (!$name) continue;
        $out['districts'][sanitize_title($name)]=['name'=>$name,$lang=>$pick('./span',$node),'official'=>''];
    }
    // Recognize only paired literal title/text fields for a card present in this stored page.
    $details=[];
    $quoted='"(?:[^"\\\\]|\\\\.)*"';
    foreach($x->query('.//script[not(@src)]',$root) as $script){
        preg_match_all('~(?:\{|,)\s*([a-zA-Z0-9_-]{1,50})\s*:\s*\{\s*title\s*:\s*('.$quoted.')\s*,\s*text\s*:\s*('.$quoted.')~s',
            $script->textContent,$hits,PREG_SET_ORDER);
        foreach($hits as $row){
            $title=json_decode($row[2],true);
            $body=json_decode($row[3],true);
            if (is_string($title) && is_string($body)) $details[$row[1]]=array_key_exists($row[1],$details)
                ? null : [hmth_existing_text($title,300),hmth_existing_text($body)];
        }
    }
    $seen=[];
    foreach($x->query('.//*['.$has('ht-interest-card').']',$root) as $node){
        if(!preg_match('~^openFullDetail\(\s*event\s*,\s*["\']([a-zA-Z0-9_-]{1,50})["\']\s*\)\s*;?$~',$node->getAttribute('onclick'),$m)) continue;
        [$title,$body]=$details[$m[1]]??['',''];
        $url=hmth_existing_image($node);
        if ($title && $body && empty($seen[$title])) {
            $seen[$title]=true;
            $out['stories']['legacy-'.sanitize_key($m[1])]=[$title,$body,$url];
        }
    }
    // Static cards used by other existing city homes; photo and copy stay on the same card.
    foreach($x->query('.//*['.$has('ht-place-card').' or '.$has('ht-guide-card').' or '.$has('hmt-dz-card').' or ('.$has('ht-info-card').' and '.$has('ht-block').')]',$root) as $node){
        $title=$pick('.//h2 | .//h3 | .//h4',$node);
        $body_items=[];
        foreach($x->query('.//p',$node) as $para) if ($text=hmth_existing_text($para->textContent)) $body_items[]=$text;
        $body=implode("\n\n",$body_items);
        if(!$title || !$body || isset($seen[$title])) continue;
        $image=$first('.//*[@style and ('.$has('ht-place-img').' or '.$has('ht-guide-img').')] | .//img',$node);
        $seen[$title]=true;
        $out['stories']['legacy-'.substr(hash('sha256',$title),0,14)]=[$title,$body,hmth_existing_image($image)];
    }
    return $out;
}
function hmth_existing_home_profile($prov,$city,$lang) {
    if ($city==='zonguldak' || !in_array($lang,['tr','en'],true) || !function_exists('get_post')
        || !hmth_bulk_home_selected($city)) return $prov;
    // The approved centrally authored profile always takes precedence.
    if (!empty($prov['homepage']['story_sections']) || array_filter((array)($prov['profile'][$lang]??[]))) return $prov;
    $id=(int)HMT_Registry::verified_page_id($city,$lang);
    $post=$id ? get_post($id) : null;
    if (!$post || $post->post_status!=='publish' || $post->post_password!=='' || pll_get_post_language($id,'slug')!==$lang) return $prov;
    static $cache=[];
    $key=$id.'|'.$lang;
    if (!isset($cache[$key])) $cache[$key]=hmth_extract_existing_home($post->post_content,(string)($prov[$lang]??$city),$lang);
    $data=$cache[$key];
    if (!$data) return $prov;
    $hp=&$prov['homepage'];
    if (empty($hp['intro'][$lang]) && $data['intro']) $hp['intro'][$lang]=$data['intro'];
    if (empty($hp['slogan'][$lang]) && $data['slogan']) $hp['slogan'][$lang]=$data['slogan'];
    $hp['legacy_home_hero']=$data['hero'];
    $hp['legacy_home_cover']=$data['cover'];
    if (empty($hp['district_details']) && $data['districts']) {
        $hp['district_details']=array_values($data['districts']);
        $prov['districts']=array_column($hp['district_details'],'name');
        $hp['legacy_district_subset']=true;
    }
    foreach($data['stories'] as $id=>[$title,$body,$image]){
        $hp['story_sections'][]=$id;
        $hp['story_headings'][$lang][$id]=$title;
        $hp['legacy_story_images'][$id]=$image;
        $prov['profile'][$lang][$id]=$body;
    }
    return $prov;
}
function hmth_existing_home_topic_link($city,$topic,$lang) {
    if (!function_exists('hmt_dc_topic_page_pair')) return 0;
    $pair=hmt_dc_topic_page_pair($city,$topic);
    $id=(int)($pair[$lang]??0);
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
