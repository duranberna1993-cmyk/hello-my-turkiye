<?php
/** Central beaches editorial — 81-province compatible, existing banners and Core navigation kept intact. */
if (!defined('ABSPATH')) { exit; }

function hmt_dc_beaches_scope() {
    if (!function_exists('hmt_g15_target_scope')) { return null; }
    $topic = function_exists('hmt_g15_topic') ? hmt_g15_topic() : '';
    if ($topic !== 'nature_water_routes') { return hmt_g15_target_scope('beaches'); }
    $probe = hmt_g15_target_scope(array(), null, false);
    if (!$probe) { return null; }
    $route = function_exists('hmt_g15_topic_route') ? hmt_g15_topic_route($probe['city'], $probe['lang']) : null;
    if ($route === null || $route['coastal']) { return null; }
    $probe['topic'] = $topic;
    return $probe;
}
function hmt_dc_beaches_target() {
    if (hmt_dc_beaches_scope() !== null) { return true; }
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('beaches'); }
    return function_exists('hmt_dc_enabled') && hmt_dc_enabled() && !is_admin()
        && function_exists('is_page') && is_page(6984)
        && isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])
        && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'beaches';
}
function hmt_dc_beaches_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/beaches/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}
function hmt_dc_beaches_shared_media_url($province, $file) {
    $province = sanitize_file_name((string) $province);
    $file = ltrim(basename((string) $file), '/');
    if ($province === '' || $file === '') { return ''; }
    $rel = 'modules/integrated-pilot/data/beaches/media/' . $province . '/' . $file;
    $abs = WP_PLUGIN_DIR . '/hmt-central-core/' . $rel;
    if (!is_readable($abs)) { return ''; }
    return esc_url(plugins_url('modules/integrated-pilot/data/beaches/media/' . $province . '/' . rawurlencode($file), WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php'));
}
function hmt_dc_beaches_shared_data($province, $lang) {
    $province = sanitize_key((string) $province);
    $lang = $lang === 'en' ? 'en' : 'tr';
    $pool_file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/beaches/part-01.json';
    $cand_file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/beaches/' . sanitize_file_name($province) . '.json';
    $en = $lang === 'en';
    $sh = hmt_dc_beaches_shared_texts($lang);
    $prov = class_exists('HMT_Registry') ? HMT_Registry::province($province) : array();
    $city_name = (string) ($prov[$lang] ?? ucfirst($province));
    $cover_url = class_exists('HMT_Registry') ? (HMT_Registry::card_url($province, 'beaches') ?: HMT_Registry::card_url($province, 'home')) : '';
    if (is_readable($cand_file)) {
        $cand = json_decode((string) file_get_contents($cand_file), true);
        if (is_array($cand)) {
            if (isset($cand['coastal']) && $cand['coastal'] === false) {
                return array();
            }
            if (!empty($cand[$lang]) && is_array($cand[$lang])) {
                $d = $cand[$lang];
                $d['province'] = $province;
                $d['language'] = $lang;
                $d['city_name'] = $city_name;
                $d['coastal'] = isset($cand['coastal']) ? (bool) $cand['coastal'] : true;
                if (empty($d['hero']['image_url']) && !empty($d['hero']['image_file'])) {
                    $resolved_hero = hmt_dc_beaches_shared_media_url($province, $d['hero']['image_file']);
                    if ($resolved_hero !== '') {
                        $d['hero']['image_url'] = $resolved_hero;
                    }
                }
                foreach (array('featured', 'more', 'cards', 'stories') as $group) {
                    if (!empty($d[$group]) && is_array($d[$group])) {
                        foreach ($d[$group] as $idx => $card) {
                            if (empty($card['image_url']) && !empty($card['image_file'])) {
                                $resolved = hmt_dc_beaches_shared_media_url($province, $card['image_file']);
                                if ($resolved !== '') {
                                    $d[$group][$idx]['image_url'] = $resolved;
                                }
                            }
                        }
                    }
                }
                if (!empty($d['lake']) && is_array($d['lake']) && empty($d['lake']['image_url']) && !empty($d['lake']['image_file'])) {
                    $resolved_lake = hmt_dc_beaches_shared_media_url($province, $d['lake']['image_file']);
                    if ($resolved_lake !== '') {
                        $d['lake']['image_url'] = $resolved_lake;
                    }
                }
                return $d;
            }
        }
    }
    if (!is_readable($pool_file)) return array();
    $pool = json_decode((string) file_get_contents($pool_file), true);
    $secs = $pool['cities'][$province][$lang]['sections'] ?? array();
    if (!is_array($secs) || !$secs) return array();
    $cards = array();
    $styles = array('fan','tilt','spread');
    $motifs = array('wave','shell','anchor');
    foreach ($secs as $i => $s) {
        $title = (string) ($s['heading'] ?? '');
        if ($title === '') continue;
        $desc = implode(' ', array_filter((array) ($s['paragraphs'] ?? array()), 'is_string'));
        $blue = (stripos($title . ' ' . $desc, 'mavi bayrak') !== false || stripos($title . ' ' . $desc, 'blue flag') !== false) ? 'yes' : '—';
        $cards[] = array(
            'title' => $title,
            'district' => $city_name,
            'description' => $desc,
            'style' => $styles[$i % 3],
            'motif' => $motifs[$i % 3],
            'kicker' => isset($sh['card_kicker']) ? (string) $sh['card_kicker'] : ($en ? 'EXPLORE THE COAST' : 'SAHİLİ KEŞFET'),
            'image_file' => '',
            'image_id' => 0,
            'image_url' => $cover_url,
            'surface' => '—',
            'admission' => '—',
            'shower' => '—',
            'wc' => '—',
            'parking' => '—',
            'blue' => $blue,
        );
    }
    return array(
        'province' => $province,
        'language' => $lang,
        'city_name' => $city_name,
        'hero' => array(
            'eyebrow' => isset($sh['pool_hero_eyebrow']) ? str_replace('CITY_NAME', $city_name, (string) $sh['pool_hero_eyebrow']) : ($en ? (strtoupper($city_name) . ' · SEA & BEACHES') : (mb_strtoupper($city_name, 'UTF-8') . ' · DENİZ VE PLAJLAR')),
            'heading' => isset($sh['pool_hero_heading']) ? str_replace('CITY_NAME', $city_name, (string) $sh['pool_hero_heading']) : ($en ? ($city_name . ' Beaches & Coastline') : ($city_name . ' Deniz ve Plajlar')),
            'title' => isset($sh['pool_hero_heading']) ? str_replace('CITY_NAME', $city_name, (string) $sh['pool_hero_heading']) : ($en ? ($city_name . ' Beaches & Coastline') : ($city_name . ' Deniz ve Plajlar')),
            'description' => (string) ($pool['cities'][$province][$lang]['summary'] ?? ''),
            'lead' => (string) ($pool['cities'][$province][$lang]['summary'] ?? ''),
            'cta' => isset($sh['pool_hero_cta']) ? (string) $sh['pool_hero_cta'] : ($en ? 'Explore beaches' : 'Plajları keşfet'),
            'image_url' => '',
            'alt' => isset($sh['pool_hero_alt']) ? str_replace('CITY_NAME', $city_name, (string) $sh['pool_hero_alt']) : ($en ? ($city_name . ' Black Sea coast') : ($city_name . ' Karadeniz kıyısı')),
        ),
        'intro' => array(
            'title' => isset($sh['intro_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['intro_title']) : ($en ? ('Beaches and coves of ' . $city_name) : ($city_name . ' Plajları ve Koyları')),
            'eyebrow' => isset($sh['intro_eyebrow']) ? str_replace('CITY_NAME', $city_name, (string) $sh['intro_eyebrow']) : ($en ? (strtoupper($city_name) . ' · COASTAL GUIDE') : (mb_strtoupper($city_name, 'UTF-8') . ' · KIYI REHBERİ')),
            'lead' => (string) ($pool['cities'][$province][$lang]['summary'] ?? ''),
        ),
        'featured' => array_slice($cards, 0, 6),
        'more' => array_slice($cards, 6),
        'cards' => $cards,
        'faq' => array(),
        'seo' => array(
            'title' => isset($sh['pool_seo_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['pool_seo_title']) : ($en ? ($city_name . ' Beaches & Coves | Hello My Türkiye') : ($city_name . ' Deniz ve Plajlar Rehberi | Hello My Türkiye')),
            'description' => (string) ($pool['cities'][$province][$lang]['summary'] ?? ''),
        ),
    );
}
function hmt_dc_beaches_data($province = 'zonguldak') {
    $scope = hmt_dc_beaches_scope();
    if ($scope && !$scope['is_zonguldak']) {
        $route = function_exists('hmt_g15_topic_route') ? hmt_g15_topic_route($scope['city'], $scope['lang']) : null;
        if ($route !== null && !$route['coastal']) { return array(); }
        return hmt_dc_beaches_shared_data($scope['city'], $scope['lang']);
    }
    if ($province !== 'zonguldak') return array();
    $lang=function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
    $path=HMT_DC_DIR . 'data/beaches/' . $province . ($lang==='en'?'-en':'') . '.json';
    $d=is_readable($path) ? json_decode((string)file_get_contents($path),true) : null;
    return is_array($d) && ($d['province']??'') === $province
        && ($d['language']??'') === ($lang==='en'?'en':'tr') ? $d : array();
}
function hmt_dc_beaches_balanced($html,$offset,$tag) {
    if (!is_string($html) || $offset === false) return false;
    if (!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',substr($html,$offset),$tags,PREG_OFFSET_CAPTURE)) return false;
    $depth=0;
    foreach($tags[0] as $m) {
        if (stripos($m[0],'</'.$tag)===0) { --$depth; if ($depth===0) return substr($html,$offset,$m[1]+strlen($m[0])); }
        else ++$depth;
        if ($depth<0) return false;
    }
    return false;
}
function hmt_dc_beaches_asset_url($file,$dir='beaches-real'){
    $file=trim((string)$file);
    if($file==='') return '';
    $base=plugins_url('assets/'.trim($dir,'/').'/',HMT_DC_DIR.'hmt-design-center.php');
    return esc_url($base . rawurlencode($file));
}
function hmt_dc_beaches_img($id_or_src,$alt,$eager=false){
    $attrs=' class="hmt-beach-photo" alt="'.esc_attr($alt).'" decoding="async" loading="'.($eager?'eager':'lazy').'"';
    if($eager) $attrs.=' fetchpriority="high"';
    if(is_string($id_or_src) && preg_match('~^https?://~i',$id_or_src)){
        return '<img src="'.esc_url($id_or_src).'"'.$attrs.'>';
    }
    $id=(int)$id_or_src;
    if ($id<1 || !wp_attachment_is_image($id)) return '';
    $wp_attrs=array('class'=>'hmt-beach-photo', 'alt'=>$alt, 'decoding'=>'async','loading'=>$eager?'eager':'lazy');
    if ($eager) $wp_attrs['fetchpriority']='high';
    return (string)wp_get_attachment_image($id,'large',false,$wp_attrs);
}
function hmt_dc_beaches_base_card_image_url($c, $province = '', $lang = 'tr') {
    if ($province === '') {
        $scope = hmt_dc_beaches_scope();
        $province = $scope ? $scope['city'] : 'zonguldak';
    }
    $url = '';
    if (!empty($c['image_file'])) {
        $shared = hmt_dc_beaches_shared_media_url($province, $c['image_file']);
        if ($shared !== '') {
            $url = $shared;
        } elseif ($province === 'zonguldak' && is_readable(HMT_DC_DIR . 'assets/beaches-real/' . basename((string) $c['image_file']))) {
            $url = hmt_dc_beaches_asset_url($c['image_file'], 'beaches-real');
        }
    }
    if ($url === '' && !empty($c['image_url'])) {
        $url = (string) $c['image_url'];
    }
    if ($url === '' && !empty($c['image_id']) && wp_attachment_is_image((int) $c['image_id'])) {
        $att = wp_get_attachment_image_url((int) $c['image_id'], 'large');
        if (is_string($att) && $att !== '') {
            $url = $att;
        }
    }
    return $url;
}
function hmt_dc_beaches_resolve_card_image_url($c, $province = '', $lang = 'tr') {
    $url = hmt_dc_beaches_base_card_image_url($c, $province, $lang);
    $filtered = apply_filters('hmt_beaches_record_image_url', $url, $province, $c, $lang);
    return is_string($filtered) && $filtered !== '' ? $filtered : $url;
}
function hmt_dc_beaches_override_media($c, $province) {
    $province = sanitize_key((string) $province);
    if ($province === '' || !is_array($c) || !function_exists('hmt_dc_cm_section_store_value')) {
        return array('id' => 0, 'key' => '');
    }
    $keys = array_values(array_unique(array_filter(array(
        hmt_dc_beaches_record_key($c),
        sanitize_title((string) ($c['title'] ?? '')),
    ))));
    foreach ($keys as $k) {
        $id = (int) hmt_dc_cm_section_store_value('beaches', $province, 'beaches', $k);
        if ($id > 0 && hmt_dc_cm_is_valid_media($id)) {
            return array('id' => $id, 'key' => (string) $k);
        }
    }
    return array('id' => 0, 'key' => '');
}
function hmt_dc_beaches_card_alt($c, $fallback_alt, $province = '', $lang = 'tr') {
    if ($province === '') {
        $scope = hmt_dc_beaches_scope();
        $province = $scope ? $scope['city'] : 'zonguldak';
    }
    $province = sanitize_key((string) $province);
    if ($province === '' || !function_exists('hmt_dc_cm_media_alt')) {
        return $c['image_context'] ?? $fallback_alt;
    }
    $ov = hmt_dc_beaches_override_media($c, $province);
    if ($ov['id'] < 1 || $ov['key'] === '') { return $c['image_context'] ?? $fallback_alt; }
    return (string) hmt_dc_cm_media_alt('hmt_beaches_media_overrides', $province, $ov['key'], $lang, $ov['id']);
}
function hmt_dc_beaches_card_image($c,$fallback_alt,$eager=false,$province=''){
    $lang = function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
    $alt = hmt_dc_beaches_card_alt($c, $fallback_alt, $province, $lang);
    $url = hmt_dc_beaches_resolve_card_image_url($c, $province, $lang);
    if ($url !== '') {
        return hmt_dc_beaches_img($url, $alt, $eager);
    }
    return hmt_dc_beaches_img($c['image_id']??0,$alt,$eager);
}
function hmt_dc_beaches_resolve_cover_url(array $d) {
    $prov_slug = sanitize_key((string) ($d['province'] ?? 'zonguldak'));
    $lang = (string) ($d['language'] ?? (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr'));
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $prov_slug, 'beaches', $lang);
    if ($selected > 0 && wp_attachment_is_image($selected)) {
        $att_url = wp_get_attachment_image_url($selected, 'full');
        if (is_string($att_url) && $att_url !== '') {
            return $att_url;
        }
    }
    if (!empty($d['hero']['image_file'])) {
        $shared = hmt_dc_beaches_shared_media_url($prov_slug, $d['hero']['image_file']);
        if ($shared !== '') { return $shared; }
        if ($prov_slug === 'zonguldak') {
            return hmt_dc_beaches_asset_url($d['hero']['image_file'], 'beaches-real');
        }
    }
    if (!empty($d['hero']['image_url'])) {
        return (string) $d['hero']['image_url'];
    }
    $hero_id = (int) ($d['hero']['image_id'] ?? 0);
    if ($hero_id > 0 && wp_attachment_is_image($hero_id)) {
        $att_url = wp_get_attachment_image_url($hero_id, 'full');
        if (is_string($att_url) && $att_url !== '') {
            return $att_url;
        }
    }
    if (class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City', 'topic_hero_url'))) {
        $central_hero = HMT_IP_Motion_City::topic_hero_url($prov_slug, 'beaches', $lang, '');
        if (is_string($central_hero) && $central_hero !== '') {
            return $central_hero;
        }
    }
    foreach ((array) ($d['cards'] ?? $d['featured'] ?? array()) as $card) {
        if (!is_array($card)) continue;
        $card_url = hmt_dc_beaches_resolve_card_image_url($card, $prov_slug, $lang);
        if ($card_url !== '') {
            return $card_url;
        }
    }
    if (class_exists('HMT_Registry')) {
        return (string) (HMT_Registry::card_url($prov_slug, 'beaches') ?: HMT_Registry::card_url($prov_slug, 'home'));
    }
    return '';
}
function hmt_dc_beaches_kicker($txt) {return '<span class="hmt-beach-kicker">'.esc_html($txt).'</span>';}
function hmt_dc_beaches_heading($title,$eyebrow,$motif,$level='h2') {
    $motif=sanitize_html_class($motif);
    return '<div class="hmt-beach-heading hmt-beach-heading--'.$motif.'" data-beach-motif="'.$motif.'"><span class="hmt-beach-heading-art" aria-hidden="true"></span><div>'.hmt_dc_beaches_kicker($eyebrow).'<'.$level.'>'.esc_html($title).'</'.$level.'></div></div>';
}
/** Compact facts never fabricate a negative: — means not established, not "no". */
function hmt_dc_beaches_facts($c){
    $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $blue_raw = (string) ($c['blue'] ?? '—');
    if ($blue_raw === 'yes') {
        $blue_val = '✓ 2026';
    } elseif ($blue_raw !== '' && $blue_raw !== '—' && $blue_raw !== 'no') {
        $blue_val = '✓ ' . $blue_raw;
    } else {
        $blue_val = '—';
    }
    $facts_parking_defaults = $en
        ? array('yes'=>'✓ Available','limited'=>'Limited','coast'=>'Near coast','road'=>'Roadside','—'=>'—')
        : array('yes'=>'✓ Var','limited'=>'Yakında · sınırlı','coast'=>'Sahil çevresi','road'=>'Yol çevresi','—'=>'—');
    $facts_parking = array(
        'yes' => isset($sh['fact_available']) ? (string) $sh['fact_available'] : $facts_parking_defaults['yes'],
        'limited' => isset($sh['facts_parking_limited']) ? (string) $sh['facts_parking_limited'] : $facts_parking_defaults['limited'],
        'coast' => isset($sh['facts_parking_coast']) ? (string) $sh['facts_parking_coast'] : $facts_parking_defaults['coast'],
        'road' => isset($sh['facts_parking_road']) ? (string) $sh['facts_parking_road'] : $facts_parking_defaults['road'],
        '—' => '—',
    );
    $facts=array(
        (isset($sh['fact_surface']) ? (string) $sh['fact_surface'] : ($en?'Surface':'Zemin'))=>($c['surface']??'')!==''?$c['surface']:'—',
        (isset($sh['fact_admission']) ? (string) $sh['fact_admission'] : ($en?'Admission':'Giriş'))=>($c['admission']??'')!==''?$c['admission']:'—',
        (isset($sh['fact_shower']) ? (string) $sh['fact_shower'] : ($en?'Shower':'Duş'))=>($c['shower']??'—')==='yes'?(isset($sh['fact_available']) ? (string) $sh['fact_available'] : ($en?'✓ Available':'✓ Var')):'—',
        'WC'=>($c['wc']??'—')==='yes'?(isset($sh['fact_available']) ? (string) $sh['fact_available'] : ($en?'✓ Available':'✓ Var')):'—',
        (isset($sh['fact_parking']) ? (string) $sh['fact_parking'] : ($en?'Parking':'Otopark'))=>$facts_parking[$c['parking']??'—']??'—',
        (isset($sh['fact_blueflag']) ? (string) $sh['fact_blueflag'] : ($en?'Blue Flag':'Mavi Bayrak'))=>$blue_val
    );
    // Optional, localized presentation values from the same city record; legacy data is unchanged.
    $fact_keys=array('surface','admission','shower','wc','parking','blue');
    foreach(array_keys($facts) as $i=>$label){
        $override=$c['fact_display'][$fact_keys[$i]]??null;
        if(is_string($override)&&trim($override)!=='')$facts[$label]=$override;
    }
    $html='<div class="hmt-beach-facts" aria-label="'.esc_attr(isset($sh['facts_aria']) ? (string) $sh['facts_aria'] : ($en?'Practical beach information':'Plajın pratik bilgileri')).'">';
    foreach($facts as $label=>$value) $html.='<span class="hmt-beach-fact"><strong>'.esc_html($label).'</strong><span>'.esc_html($value).'</span></span>';
    return $html.'</div>';
}
function hmt_dc_beaches_place_card($c,$index,$province='') {
    $title=(string)($c['title']??'');if ($title==='') return '';
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $id='hmt-beach-card-'.sanitize_title($title);
    $style=in_array($c['style']??'',array('fan','tilt','spread'),true)?$c['style']:'fan';
    $scope = hmt_dc_beaches_scope();
    $prov_slug = $province !== '' ? sanitize_key($province) : ($scope ? $scope['city'] : 'zonguldak');
    if ($scope && $scope['city'] === $prov_slug) {
        $scope_city = $scope['province']['tr'] ?? ucfirst($prov_slug);
    } elseif (class_exists('HMT_Registry')) {
        $prov_meta = HMT_Registry::province($prov_slug);
        $scope_city = $prov_meta['tr'] ?? ucfirst($prov_slug);
    } else {
        $scope_city = ucfirst($prov_slug);
    }
    $out='<article class="hmt-beach-place hmt-beach-place--'.esc_attr($style).'" id="'.esc_attr($id).'" data-beach-motif="'.esc_attr(sanitize_html_class($c['motif']??'wave')).'">';
    $photo=hmt_dc_beaches_card_image($c,$title,false,$prov_slug);
    if($photo!=='') {
        $out.='<div class="hmt-beach-photo-wrap"><button type="button" class="hmt-beach-photo-deck" aria-label="'.esc_attr($en?'Animate photo of '.$title:$title.' fotoğrafını hareketlendir').'" aria-pressed="false">'
            .'<span class="hmt-beach-deck-back hmt-beach-deck-back--one" aria-hidden="true"></span>'
            .'<span class="hmt-beach-deck-back hmt-beach-deck-back--two" aria-hidden="true"></span>'
            .'<span class="hmt-beach-image-frame">'.$photo.'</span></button>'
            .'<span class="hmt-beach-img-motif" aria-hidden="true"></span>'
            .'</div>';
    }
    $q=rawurlencode($title.', '.($c['district']??$scope_city).', '.$scope_city.', Türkiye');
    $out.='<div class="hmt-beach-place-body">';
    if(!empty($c['photo_verified'])&&!empty($c['credit_url'])&&!empty($c['credit_line'])) {
        $out.='<a class="hmt-beach-credit" href="'.esc_url($c['credit_url']).'" target="_blank" rel="noopener noreferrer">'.(isset($sh['card_credit']) ? (string) $sh['card_credit'] : ($en?'Photo: ':'Fotoğraf: ')).esc_html($c['credit_line']).' ↗</a>';
    }
    $out.=hmt_dc_beaches_kicker($c['kicker']??(isset($sh['card_kicker']) ? (string) $sh['card_kicker'] : ($en?'EXPLORE THE COAST':'SAHİLİ KEŞFET')))
        .'<h3>'.esc_html($title).'</h3><p class="hmt-beach-area">'.esc_html($c['district']??$scope_city).'</p>'
        .'<p class="hmt-beach-text">'.esc_html($c['description']??'').'</p>';
    $out.=hmt_dc_beaches_facts($c);
    $transit=(array)($c['transport_links']??array());
    $hasTrain=false;
    foreach($transit as $operator){if(($operator['type']??'')==='train')$hasTrain=true;}
    if(!empty($c['public_transport']))$out.='<p class="hmt-beach-access"><span aria-hidden="true">'.($hasTrain?'🚆':'🚌').'</span> '.esc_html($c['public_transport']).'</p>';
    $out.='<div class="hmt-beach-card-actions"><a class="hmt-beach-direction" href="https://www.google.com/maps/search/?api=1&amp;query='.$q.'" target="_blank" rel="noopener noreferrer">'.(isset($sh['card_directions']) ? (string) $sh['card_directions'] : ($en?'Directions on map':'Haritada yol tarifi')).' <span aria-hidden="true">↗</span></a>';
    foreach($transit as $operator){
        if(empty($operator['url'])||empty($operator['label'])||!in_array(($operator['type']??''),array('train','bus'),true))continue;
        $emoji=$operator['type']==='train'?'🚆':'🚌';
        $out.='<a class="hmt-beach-transit-link" href="'.esc_url($operator['url']).'" target="_blank" rel="noopener noreferrer" aria-label="'.esc_attr($en?$operator['label'].' official website opens in a new tab':$operator['label'].' resmî sitesi yeni sekmede açılır').'"><span aria-hidden="true">'.$emoji.'</span> '.esc_html($operator['label']).' <span aria-hidden="true">↗</span></a>';
    }
    $out.='</div></div></article>';
    return $out;
}
function hmt_dc_beaches_grid($cards,$cls='',$province='') {
    $out='<div class="hmt-beach-place-grid '.esc_attr($cls).'">';
    foreach((array)$cards as $i=>$card) $out.=hmt_dc_beaches_place_card($card,$i,$province);
    return $out.'</div>';
}
function hmt_dc_beaches_intro($d) {
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $prov = (string) ($d['province'] ?? '');
    $city_name = (string) ($d['city_name'] ?? ucfirst($prov));
    $intro = is_array($d['intro'] ?? null) ? $d['intro'] : array();
    $sh = hmt_dc_beaches_shared_texts(function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
    $intro_title = (string) ($intro['title'] ?? (isset($sh['intro_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['intro_title']) : ($en ? ('Beaches and coves of ' . $city_name) : ($city_name . ' Plajları ve Koyları'))));
    $intro_eyebrow = (string) ($intro['eyebrow'] ?? (isset($sh['intro_eyebrow']) ? str_replace('CITY_NAME', $city_name, (string) $sh['intro_eyebrow']) : ($en ? (strtoupper($city_name) . ' · COASTAL GUIDE') : (mb_strtoupper($city_name, 'UTF-8') . ' · KIYI REHBERİ'))));
    $intro_lead = (string) ($intro['lead'] ?? '');
    $featured = !empty($d['featured']) ? (array) $d['featured'] : array_slice((array) ($d['cards'] ?? array()), 0, 6);
    $out='<!-- hmt-beaches-editorial-v1 --><div class="hmt-dc-beaches hmt-dc-beaches--intro" id="hmt-dc-beaches-start">';
    $out.='<section class="hmt-beach-intro" aria-labelledby="hmt-beach-intro-title">'
       .hmt_dc_beaches_heading($intro_title,$intro_eyebrow,'wave');
    if ($intro_lead !== '') {
        $out.='<p class="hmt-beach-lead">'.esc_html($intro_lead).'</p>';
    }
    $out.='</section>';
    $out.=hmt_dc_beaches_heading(isset($sh['intro_closer_heading']) ? (string) $sh['intro_closer_heading'] : ($en?'Take a Closer Look at the Coast':'Kıyıya Yakından Bakın'),isset($sh['intro_closer_eyebrow']) ? (string) $sh['intro_closer_eyebrow'] : ($en?'THREE DIFFERENT SIDES OF THE SEA':'DENİZİN ÜÇ FARKLI YÜZÜ'),'shell');
    $out.=hmt_dc_beaches_grid($featured,'',$prov);
    $out.='</div>';
    return $out;
}
/** More places and quick comparison use the same card renderer, not separate per-plaj markup. */
function hmt_dc_beaches_additional($d){
    if(empty($d['additional']['cards']))return '';
    $x=$d['additional'];
    $prov = (string) ($d['province'] ?? '');
    return '<section class="hmt-beach-additional">'.hmt_dc_beaches_heading($x['title'],$x['eyebrow'],'shell')
        .'<p class="hmt-beach-lead">'.esc_html($x['lead']).'</p>'
        .hmt_dc_beaches_grid($x['cards'],'hmt-beach-place-grid--additional',$prov).'</section>';
}
function hmt_dc_beaches_comparison($d){
    if(empty($d['comparison']))return '';
    $c=$d['comparison'];
    $cards=array_merge((array)($d['featured']??array()),(array)($d['more']??array()),(array)($d['additional']['cards']??array()));
    $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $h='<section class="hmt-beach-compare">'.hmt_dc_beaches_heading($c['title'],$c['kicker'],'compass');
    $h.='<p class="hmt-beach-lead">'.esc_html($c['intro']).'</p><div class="hmt-beach-table-wrap" tabindex="0" aria-label="'.esc_attr(isset($sh['compare_aria']) ? (string) $sh['compare_aria'] : ($en?'Scroll horizontally to compare beaches':'Plaj karşılaştırmasını yatay kaydırarak görüntüleyin')).'">';
    $compare_cols_defaults = $en
        ? array('Beach / Coast','District','Surface','Admission','WC / Shower','Parking','Blue Flag')
        : array('Plaj / Sahil','İlçe','Zemin','Giriş','WC / Duş','Otopark','Mavi Bayrak');
    $compare_col_ids = array('compare_col_beach','compare_col_district','compare_col_surface','compare_col_admission','compare_col_wc','compare_col_parking','compare_col_blueflag');
    $h.='<table class="hmt-beach-table"><thead><tr>';
    foreach ($compare_col_ids as $ci => $cid) {
        $h.='<th scope="col">'.esc_html(isset($sh[$cid]) ? (string) $sh[$cid] : $compare_cols_defaults[$ci]).'</th>';
    }
    $h.='</tr></thead><tbody>';
    foreach($cards as $row){
        $wc=($row['wc']??'')==='yes'?'✓':'—';$shower=($row['shower']??'')==='yes'?'✓':'—';
        $blue_raw = (string) ($row['blue'] ?? '—');
        if ($blue_raw === 'yes') {
            $blue = '✓ 2026';
        } elseif ($blue_raw !== '' && $blue_raw !== '—' && $blue_raw !== 'no') {
            $blue = '✓ ' . $blue_raw;
        } else {
            $blue = '—';
        }
        $compare_parking_defaults = $en
            ? array('yes'=>'✓ Available','limited'=>'Limited','coast'=>'Nearby','road'=>'Roadside','—'=>'—')
            : array('yes'=>'✓ Var','limited'=>'Sınırlı','coast'=>'Çevrede','road'=>'Yol kenarı','—'=>'—');
        $compare_parking_map = array(
            'yes' => isset($sh['fact_available']) ? (string) $sh['fact_available'] : $compare_parking_defaults['yes'],
            'limited' => isset($sh['compare_parking_limited']) ? (string) $sh['compare_parking_limited'] : $compare_parking_defaults['limited'],
            'coast' => isset($sh['compare_parking_coast']) ? (string) $sh['compare_parking_coast'] : $compare_parking_defaults['coast'],
            'road' => isset($sh['compare_parking_road']) ? (string) $sh['compare_parking_road'] : $compare_parking_defaults['road'],
            '—' => '—',
        );
        $parking=$compare_parking_map[$row['parking']??'—']??'—';
        $h.='<tr><th scope="row"><a href="#hmt-beach-card-'.esc_attr(sanitize_title($row['title'])).'">'.esc_html($row['title']).'</a></th>';
        $display=is_array($row['fact_display']??null)?$row['fact_display']:array();
        $fact_value=static function($key,$fallback)use($display){$v=$display[$key]??null;return is_string($v)&&trim($v)!==''?$v:$fallback;};
        foreach(array($row['district']??'—',$fact_value('surface',($row['surface']??'')!==''?$row['surface']:'—'),$fact_value('admission',($row['admission']??'')!==''?$row['admission']:'—'),$fact_value('wc',$wc).' / '.$fact_value('shower',$shower),$fact_value('parking',$parking),$fact_value('blue',$blue)) as $value)$h.='<td>'.esc_html($value).'</td>';
        $h.='</tr>';
    }
    return $h.'</tbody></table></div></section>';
}
function hmt_dc_beaches_lake($d){
    if(empty($d['lake']))return '';
    $lake=$d['lake'];
    $prov = (string) ($d['province'] ?? '');
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $fallback_alt = (string) ($lake['title'] ?? (isset($sh['lake_fallback_alt']) ? (string) $sh['lake_fallback_alt'] : ($en ? 'Nature and scenery' : 'Doğa ve manzara')));
    $visual=hmt_dc_beaches_card_image($lake,$fallback_alt,false,$prov);
    if($visual==='')$visual='<div class="hmt-beach-lake-art" aria-hidden="true"><span>'.(isset($sh['lake_art_text']) ? (string) $sh['lake_art_text'] : ($en?'NATURE AND SCENERY':'DOĞA VE MANZARA')).'</span></div>';
    $note=trim((string)($lake['image_note']??''));
    $note_html='';
    if($note!==''){
        $note_html='<span class="hmt-beach-lake-archive">'.esc_html($note);
        if(!empty($lake['credit_url']) && !empty($lake['credit_line'])) $note_html.=' <a href="'.esc_url($lake['credit_url']).'" target="_blank" rel="noopener noreferrer">'.($en?'Photo: ':'Fotoğraf: ').esc_html($lake['credit_line']).' ↗</a>';
        $note_html.='</span>';
    }
    return '<aside class="hmt-beach-lake"><div class="hmt-beach-lake-image">'.$visual.'</div><div class="hmt-beach-lake-copy"><span class="hmt-beach-lake-sprig" aria-hidden="true"></span>'.hmt_dc_beaches_kicker($lake['kicker']).'<h3>'.esc_html($lake['title']).'</h3><p>'.esc_html($lake['description']).'</p>'.$note_html.'</div></aside>';
}
function hmt_dc_beaches_food_and_transport($d){
    $city_name = (string) ($d['city_name'] ?? 'Zonguldak');
    $is_zng = ($d['province'] ?? 'zonguldak') === 'zonguldak';
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $base=function_exists('hmt_g15_root_url')?hmt_g15_root_url($en?'en':'tr'):get_permalink(6984);
    $food=$d['food']??array();$transport=$d['transport']??array();$h='';
    if($food){
        $h.='<section class="hmt-beach-food">'.hmt_dc_beaches_heading($food['title'],$food['kicker'],'sun').'<p class="hmt-beach-lead">'.esc_html($food['lead']).'</p><div class="hmt-beach-info-grid">';
        foreach($food['items'] as $i=>$x)$h.='<article class="hmt-beach-info-card"><span class="hmt-beach-info-icon" aria-hidden="true">'.esc_html(array('🐟','🥙','☕')[$i%3]).'</span><h3>'.esc_html($x['title']).'</h3><p>'.esc_html($x['description']).'</p></article>';
        $h.='</div><div class="hmt-beach-actions"><a href="'.esc_url(add_query_arg('hmt_konu','restaurants',$base)).'" class="hmt-beach-link-btn">'.(isset($sh['food_link']) ? str_replace('CITY_NAME', $city_name, (string) $sh['food_link']) : ($en?('Explore '.$city_name.' restaurants'):($city_name.' Restoranlarını Keşfet'))).' ↗</a></div></section>';
    }
    if($transport){
        $h.='<section class="hmt-beach-transport">'.hmt_dc_beaches_heading($transport['title'],$transport['kicker'],'route').'<p class="hmt-beach-lead">'.esc_html($transport['lead']).'</p><div class="hmt-beach-info-grid">';
        $icons = $is_zng ? array('🚌','🚆','🚗') : array('🚌','🚗','🧭');
        foreach($transport['items'] as $i=>$x)$h.='<article class="hmt-beach-info-card"><span class="hmt-beach-info-icon" aria-hidden="true">'.esc_html($icons[$i%3]).'</span><h3>'.esc_html($x['title']).'</h3><p>'.esc_html($x['description']).'</p></article>';
        $h.='</div><div class="hmt-beach-actions">'
        .'<a href="'.esc_url(add_query_arg('hmt_konu','transport',$base)).'" class="hmt-beach-link-btn">'.(isset($sh['transport_link']) ? str_replace('CITY_NAME', $city_name, (string) $sh['transport_link']) : ($en?($city_name.' transport guide'):($city_name.' Ulaşım Rehberi'))).' ↗</a>';
        if ($is_zng) {
            $h .= '<a href="https://www.zonguldak.bel.tr/otobus-saatleri" target="_blank" rel="noopener noreferrer" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.(isset($sh['zng_bus_link']) ? (string) $sh['zng_bus_link'] : ($en?'Municipal bus information':'Belediye Otobüs Bilgileri')).' ↗</a>'
                . '<a href="https://ebilet.tcddtasimacilik.gov.tr/" target="_blank" rel="noopener noreferrer" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.(isset($sh['zng_train_link']) ? (string) $sh['zng_train_link'] : ($en?'TCDD train services':'TCDD Tren Seferleri')).' ↗</a>';
        } elseif (!empty($transport['links']) && is_array($transport['links'])) {
            foreach ($transport['links'] as $lnk) {
                if (empty($lnk['url']) || empty($lnk['label'])) continue;
                $h .= '<a href="'.esc_url($lnk['url']).'" target="_blank" rel="noopener noreferrer" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.esc_html($lnk['label']).' ↗</a>';
            }
        }
        $h .= '<a href="'.esc_url(add_query_arg('hmt_konu','transport',$base)).'" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.(isset($sh['taxi_link']) ? (string) $sh['taxi_link'] : ($en?'Taxi and transfer':'Taksi ve Transfer')).' ↗</a>'
            . '</div></section>';
    }
    return $h;
}
function hmt_dc_beaches_body($d) {
    $city_name = (string) ($d['city_name'] ?? 'Zonguldak');
    $prov = (string) ($d['province'] ?? '');
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $out='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide" id="hmtip-topic-guide" lang="'.($en?'en':'tr').'" aria-label="'.esc_attr(isset($sh['body_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['body_aria']) : ($en?($city_name.' coast and beaches guide'):($city_name.' Deniz ve Plajlar gezi rehberi'))).'">';
    if (!empty($d['more'])) {
        $out.=hmt_dc_beaches_heading(isset($sh['more_heading']) ? (string) $sh['more_heading'] : ($en?'Continue Along the Coast':'Deniz Kıyısı Boyunca Devam Edin'),isset($sh['more_eyebrow']) ? (string) $sh['more_eyebrow'] : ($en?'DISCOVER ANOTHER SHORE':'YENİ BİR SAHİLE UĞRAYIN'),'compass');
        $out.='<p class="hmt-beach-lead">'.esc_html(isset($sh['more_lead']) ? (string) $sh['more_lead'] : ($en?'Watch the sunset at one shore and take a long walk at another. The coastline offers different moods within the same trip; do not limit your route to a single beach.':'Bir kıyıda gün batımını izlemek, başka birinde uzun yürüyüşe çıkmak… Karadeniz sahil çizgisi, aynı seyahate farklı duygular sığdırır. Yolunuzu tek bir plajla sınırlamayın.')).'</p>';
        $out.=hmt_dc_beaches_grid($d['more'],'hmt-beach-place-grid--more',$prov);
    }
    $out.=hmt_dc_beaches_additional($d);
    $out.=hmt_dc_beaches_comparison($d);
    $out.=hmt_dc_beaches_lake($d);
    if (!empty($d['stories'])) {
        $out.='<section class="hmt-beach-stories" aria-labelledby="hmt-beach-stories-title">'
            .hmt_dc_beaches_heading(isset($sh['stories_heading']) ? (string) $sh['stories_heading'] : ($en?'Good Times by the Sea':'Denizle Geçirilecek Güzel Zamanlar'),isset($sh['stories_eyebrow']) ? (string) $sh['stories_eyebrow'] : ($en?'SEE THE COAST THIS WAY, TOO':'KIYIYA BİR DE BÖYLE BAKIN'),'sun')
            .'<div class="hmt-beach-stories-grid">';
        foreach((array)$d['stories'] as $i=>$s) {
            $motif=sanitize_html_class($s['motif']??'wave');
            $out.='<article class="hmt-beach-story" data-hmt-record-id="'.esc_attr(hmt_dc_beaches_record_key($s)).'" data-beach-motif="'.esc_attr($motif).'">'
                .'<button type="button" class="hmt-beach-story-media" aria-pressed="false" aria-label="'.esc_attr($en?'Animate photo of '.$s['title']:$s['title'].' fotoğrafını hareketlendir').'">'.hmt_dc_beaches_card_image($s,$s['title'],false,$prov).'</button>'
                .'<div class="hmt-beach-story-body"><span class="hmt-beach-story-stamp" aria-hidden="true"></span>'
                .hmt_dc_beaches_kicker($s['kicker']??(isset($sh['stories_kicker']) ? (string) $sh['stories_kicker'] : ($en?'COASTAL GUIDE':'KIYI REHBERİ')))
                .'<h3>'.esc_html($s['title']).'</h3><p>'.esc_html($s['lead']).'</p><p>'.esc_html($s['body']).'</p></div></article>';
        }
        $out.='</div></section>';
    }
    if (!empty($d['route']['plans'])) {
        $route=$d['route'];
        $out.='<section class="hmt-beach-routes">'.hmt_dc_beaches_heading($route['title'],$route['kicker'],'route').'<div class="hmt-beach-route-grid">';
        foreach((array)$route['plans'] as $i=>$p) {
            $out.='<article class="hmt-beach-route"><span class="hmt-beach-route-index">'.esc_html($p['badge']).' · 0'.($i+1).'</span>'
                .'<h3>'.esc_html($p['title']).'</h3><p>'.esc_html($p['description']).'</p></article>';
        }
        $out.='</div></section>';
    }
    $out.=hmt_dc_beaches_food_and_transport($d);
    if (!empty($d['safety']['tips'])) {
        $s=$d['safety'];
        $out.='<section class="hmt-beach-safety">'.hmt_dc_beaches_heading($s['title'],$s['kicker'],'wave')
            .'<p class="hmt-beach-lead">'.esc_html($s['lead']).'</p><div class="hmt-beach-safety-grid">';
        foreach((array)$s['tips'] as $i=>$tip) $out.='<p><span aria-hidden="true">'.($i+1).'</span>'.esc_html($tip).'</p>';
        $out.='</div><a href="'.esc_url($s['url']).'" rel="noopener noreferrer" target="_blank" class="hmt-beach-official">'.esc_html($s['cta']).' <span aria-hidden="true">↗</span></a></section>';
    }
    if (!empty($d['faq'])) {
        $out.='<section class="hmt-beach-faq">'.hmt_dc_beaches_heading(isset($sh['faq_heading']) ? str_replace('CITY_NAME', $city_name, (string) $sh['faq_heading']) : ($en?('Frequently Asked Questions About '.$city_name.' Beaches'):($city_name.' Plajları Hakkında Merak Edilenler')),isset($sh['faq_eyebrow']) ? (string) $sh['faq_eyebrow'] : ($en?'QUICK QUESTIONS, USEFUL ANSWERS':'KÜÇÜK SORULAR, İŞE YARAYAN YANITLAR'),'shell');
        foreach((array)$d['faq'] as $qa) $out.='<details><summary>'.esc_html($qa['q']).'</summary><p>'.esc_html($qa['a']).'</p></details>';
        $out.='</section>';
    }
    return $out.'</section>';
}
function hmt_dc_beaches_rewrite($content) {
    if (!hmt_dc_beaches_target() || !is_string($content) || strpos($content,'<!-- hmt-beaches-editorial-v1 -->')!==false) return $content;
    $d=hmt_dc_beaches_data();
    if (!$d || empty($d['hero'])) return hmt_dc_beaches_inland_rewrite($content);
    if (empty($d['featured']) && !empty($d['cards'])) {
        $d['featured'] = array_slice((array) $d['cards'], 0, 6);
        if (empty($d['more'])) {
            $d['more'] = array_slice((array) $d['cards'], 6);
        }
    }
    if (empty($d['featured']) && !empty($d['more'])) {
        $d['featured'] = (array) $d['more'];
        $d['more'] = array();
    }
    if (empty($d['featured'])) return $content;
    $heroToken='<header class="hmtip__hero hmtmotion__cover">';
    $guideToken='<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    if (substr_count($content,$heroToken)!==1 || substr_count($content,$guideToken)!==1) return $content;
    $heroAt=strpos($content,$heroToken); $head=hmt_dc_beaches_balanced($content,$heroAt,'header');
    $guideAt=strpos($content,$guideToken); $guide=hmt_dc_beaches_balanced($content,$guideAt,'section');
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $guide_term=$en?'Beaches':'Deniz';
    if (!$head || !$guide || $heroAt>=$guideAt || strpos($guide,$guide_term)===false) return $content;
    $newHead=str_replace($heroToken,'<header class="hmtip__hero hmtmotion__cover hmt-dc-beach-hero">',$head);
    $h2count=0;
    $hero_heading_pattern=$en?'~<h2>Beaches</h2>~u':'~<h2>Deniz\s*(?:&amp;|&)\s*Plajlar</h2>~u';
    $newHead=preg_replace($hero_heading_pattern,hmt_dc_beaches_kicker($d['hero']['eyebrow']).'<h2>'.esc_html($d['hero']['heading']).'</h2>',$newHead,1,$h2count);
    if($h2count!==1) return $content;
    $sh=hmt_dc_beaches_shared_texts($en?'en':'tr');
    $newHead=preg_replace('~(<h2>'.preg_quote(esc_html($d['hero']['heading']),'~').'</h2>\s*<p>).*?(</p>)~su','$1'.esc_html($d['hero']['description']).'$2',$newHead,1);
    $prov_slug = (string) ($d['province'] ?? 'zonguldak');
    $hero_alt = !empty($d['hero']['alt']) ? (string)$d['hero']['alt'] : (isset($sh['hero_alt']) ? str_replace('CITY_NAME', (string)($d['city_name'] ?? ucfirst($prov_slug)), (string)$sh['hero_alt']) : ($en
        ? 'Green cliffs and a sea view along the Black Sea coast of ' . ($d['city_name'] ?? ucfirst($prov_slug))
        : ($d['city_name'] ?? ucfirst($prov_slug)) . ' Karadeniz kıyısında kıyı ve deniz manzarası'));
    $hero_url = hmt_dc_beaches_resolve_cover_url($d);
    $photo = $hero_url !== ''
        ? '<img src="'.esc_url($hero_url).'" class="hmt-beach-photo" alt="'.esc_attr($hero_alt).'" decoding="async" loading="eager" fetchpriority="high">'
        : hmt_dc_beaches_img($d['hero']['image_id'] ?? 0, $hero_alt, true);
    if($photo!=='') {
        $newHead=preg_replace('~<img\b[^>]*>~u',$photo,$newHead,1,$imgcount);
        if($imgcount!==1) return $content;
    }
    $newHead=preg_replace('~(<a\s+class="hmtmotion__button"[^>]*>).*?(</a>)~su','$1'.esc_html($d['hero']['cta']).' <span aria-hidden="true">↓</span>$2',$newHead,1);
    $newGuide=hmt_dc_beaches_body($d);
    $newIntro=hmt_dc_beaches_intro($d);
    $new=substr_replace($content,$newGuide,$guideAt,strlen($guide));
    $new=substr_replace($new,$newHead.$newIntro,$heroAt,strlen($head));
    if (strpos($new,'id="hmtip-district-guide"')===false) return $content;
    return $new;
}
add_filter('the_content',function($content){return hmt_dc_beaches_rewrite($content);},3503);
/** Inland provinces (Registry topic_routing_rules): the topic becomes Nature & Water Routes; no beach data is shown or fabricated. */
function hmt_dc_beaches_inland_rewrite($content) {
    if (!is_string($content) || strpos($content,'<!-- hmt-beaches-editorial-v1 -->')!==false) return $content;
    $scope = hmt_dc_beaches_scope();
    if (!$scope) return $content;
    $route = function_exists('hmt_g15_topic_route') ? hmt_g15_topic_route($scope['city'], $scope['lang']) : null;
    if ($route === null || $route['coastal']) return $content;
    $en = $scope['lang'] === 'en';
    $city_name = (string) ($scope['province'][$scope['lang']] ?? ucfirst($scope['city']));
    $sh = hmt_dc_beaches_shared_texts($scope['lang']);
    $heroToken='<header class="hmtip__hero hmtmotion__cover">';
    $guideToken='<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    if (substr_count($content,$heroToken)!==1 || substr_count($content,$guideToken)!==1) return $content;
    $heroAt=strpos($content,$heroToken); $head=hmt_dc_beaches_balanced($content,$heroAt,'header');
    $guideAt=strpos($content,$guideToken); $guide=hmt_dc_beaches_balanced($content,$guideAt,'section');
    if (!$head || !$guide || $heroAt>=$guideAt) return $content;
    $eyebrow = isset($sh['inland_hero_eyebrow']) ? str_replace('CITY_NAME', $city_name, (string) $sh['inland_hero_eyebrow']) : ($en ? (strtoupper($city_name) . ' · NATURE & WATER ROUTES') : (mb_strtoupper($city_name, 'UTF-8') . ' · DOĞA VE SU ROTALARI'));
    $hero_heading_pattern=$en?'~<h2>Beaches</h2>~u':'~<h2>Deniz\s*(?:&amp;|&)\s*Plajlar</h2>~u';
    $newHead=str_replace($heroToken,'<header class="hmtip__hero hmtmotion__cover hmt-dc-beach-hero">',$head);
    $newHead=preg_replace($hero_heading_pattern,hmt_dc_beaches_kicker($eyebrow).'<h2>'.esc_html($route['label']).'</h2>',$newHead,1,$h2count);
    if($h2count!==1) return $content;
    $desc = isset($sh['inland_hero_description']) ? str_replace('CITY_NAME', $city_name, (string) $sh['inland_hero_description']) : ($en ? ('CITY_NAME has no coastline, so no beach or sea information is published here. Verified guidance on the nature areas, lakes and water routes of the city will appear here once prepared.') : ('CITY_NAME, denize kıyısı bulunmayan illerimizden biridir; bu sayfada plaj ve deniz bilgisi yayımlanmaz. Şehrin doğa alanları, gölleri ve su rotalarına dair doğrulanmış rehber içeriği hazırlandığında burada sunulacaktır.'));
    $desc = str_replace('CITY_NAME', $city_name, $desc);
    $newHead=preg_replace('~(<h2>'.preg_quote(esc_html($route['label']),'~').'</h2>\s*<p>).*?(</p>)~su','$1'.esc_html($desc).'$2',$newHead,1);
    $cta = isset($sh['inland_hero_cta']) ? (string) $sh['inland_hero_cta'] : ($en?'Explore routes':'Rotaları keşfet');
    $newHead=preg_replace('~(<a\s+class="hmtmotion__button"[^>]*>).*?(</a>)~su','$1'.esc_html($cta).' <span aria-hidden="true">↓</span>$2',$newHead,1);
    $aria = isset($sh['inland_body_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['inland_body_aria']) : ($en ? ($city_name . ' nature and water routes guide') : ($city_name . ' Doğa ve Su Rotaları rehberi'));
    $lead = isset($sh['inland_body_lead']) ? str_replace('CITY_NAME', $city_name, (string) $sh['inland_body_lead']) : ($en ? ('A verified Nature & Water Routes guide for ' . $city_name . ' is being prepared.') : ($city_name . ' için doğrulanmış Doğa & Su Rotaları rehberi hazırlanıyor.'));
    $note = isset($sh['inland_body_note']) ? (string) $sh['inland_body_note'] : ($en ? 'The city has no coastline, so no beach information is published on this page; verified nature content will be shown here once prepared.' : 'Şehir denize kıyısı bulunmayan iller arasında olduğundan bu sayfada plaj bilgisi yayımlanmaz; doğrulanmış doğa içeriği hazırlandığında burada gösterilir.');
    $newGuide='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide" id="hmtip-topic-guide" lang="'.($en?'en':'tr').'" aria-label="'.esc_attr($aria).'">'
        .hmt_dc_beaches_heading($route['label'],$eyebrow,'shell')
        .'<p class="hmt-beach-lead">'.esc_html($lead).'</p>'
        .'<p class="hmtip__muted">'.esc_html($note).'</p>'
        .'</section>';
    $new=substr_replace($content,$newGuide,$guideAt,strlen($guide));
    $new=substr_replace($new,$newHead,$heroAt,strlen($head));
    if (strpos($new,'id="hmtip-district-guide"')===false) return $content;
    return $new;
}
function hmt_dc_beaches_seo($key,$old) {
    if (!hmt_dc_beaches_target()) return $old;
    $scope = hmt_dc_beaches_scope();
    $lang = $scope ? $scope['lang'] : (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
    $route = (function_exists('hmt_g15_topic_route') && $scope) ? hmt_g15_topic_route($scope['city'], $scope['lang']) : null;
    if ($route !== null && !$route['coastal']) {
        $sh = hmt_dc_beaches_shared_texts($lang);
        $city_name = (string) ($scope['province'][$lang] ?? ucfirst($scope['city']));
        $inland_keys = array('title' => 'inland_seo_title', 'description' => 'inland_seo_description');
        $ik = $inland_keys[$key] ?? '';
        return ($ik !== '' && isset($sh[$ik]) && (string) $sh[$ik] !== '') ? str_replace('CITY_NAME', $city_name, (string) $sh[$ik]) : $old;
    }
    $d=hmt_dc_beaches_data();
    return !empty($d['seo'][$key]) ? $d['seo'][$key] : $old;
}
add_filter('rank_math/frontend/title',function($old){return hmt_dc_beaches_seo('title',$old);},9999);
add_filter('rank_math/frontend/description',function($old){return hmt_dc_beaches_seo('description',$old);},9999);
add_filter('rank_math/opengraph/facebook/title',function($s){return hmt_dc_beaches_seo('title',$s);},9999);
add_filter('rank_math/opengraph/facebook/description',function($s){return hmt_dc_beaches_seo('description',$s);},9999);
add_filter('rank_math/opengraph/twitter/title',function($s){return hmt_dc_beaches_seo('title',$s);},9999);
add_filter('rank_math/opengraph/twitter/description',function($s){return hmt_dc_beaches_seo('description',$s);},9999);
function hmt_dc_beaches_root_id() {
    $ids=function_exists('hmt_g15_root_ids')?hmt_g15_root_ids():array('tr'=>6984);
    $lang=function_exists('hmt_g15_lang')?hmt_g15_lang():'tr';
    return (int)($ids[$lang]??$ids['tr']??6984);
}
foreach(array('description','meta_description','seo_description') as $f) add_filter('thinkrank_served_'.$f,function($old,$post_id=0){return hmt_dc_beaches_target()&&(int)$post_id===hmt_dc_beaches_root_id()?hmt_dc_beaches_seo('description',$old):$old;},9999,2);
foreach(array('title','seo_title') as $f) add_filter('thinkrank_served_'.$f,function($old,$post_id=0){return hmt_dc_beaches_target()&&(int)$post_id===hmt_dc_beaches_root_id()?hmt_dc_beaches_seo('title',$old):$old;},9999,2);
function hmt_dc_beaches_social_cover_url(array $data) {
    return hmt_dc_beaches_resolve_cover_url($data);
}
function hmt_dc_beaches_canonical($old) {return hmt_dc_beaches_target()?hmt_g15_canonical('beaches'):$old;}
add_filter('thinkrank_canonical_url','hmt_dc_beaches_canonical',9999);
add_filter('rank_math/frontend/canonical','hmt_dc_beaches_canonical',9999);
add_filter('document_title_parts',function($parts){if(hmt_dc_beaches_target())$parts['title']=hmt_dc_beaches_seo('title',$parts['title']??'');return $parts;},9999);
foreach(array('facebook','twitter') as $network) add_filter('rank_math/opengraph/'.$network.'/image',function($original){
    if(!hmt_dc_beaches_target())return $original;
    $d=hmt_dc_beaches_data();
    if(!$d || empty($d['hero']))return $original;
    $url=hmt_dc_beaches_social_cover_url($d);
    return $url ? $url : $original;
},9999);
add_action('wp_head',function(){
    if(!hmt_dc_beaches_target())return;
    $d=hmt_dc_beaches_data();
    if(!$d || empty($d['hero']))return;
    $url=hmt_dc_beaches_social_cover_url($d);
    if(!$url)return;
    if(!class_exists('HMT_Registry_Zonguldak_En_Images') || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('facebook')) {
        echo '<meta property="og:image" content="'.esc_url($url).'">' . "\n";
        echo '<meta property="og:image:secure_url" content="'.esc_url($url).'">' . "\n";
    }
    if(!class_exists('HMT_Registry_Zonguldak_En_Images') || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('twitter')) {
        echo '<meta name="twitter:image" content="'.esc_url($url).'">' . "\n";
    }
    $items=array();
    foreach(array_merge((array)($d['featured']??array()),(array)($d['more']??array()),(array)($d['additional']['cards']??array())) as $i=>$card) $items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$card['title']??'');
    $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$d['seo']['title']??'','description'=>$d['seo']['description']??'','url'=>hmt_g15_canonical('beaches'),'image'=>$url,'inLanguage'=>hmt_g15_lang()==='en'?'en':'tr','about'=>array('@type'=>'Place','name'=>($d['city_name']??'Zonguldak').', Türkiye'),'mainEntity'=>array('@type'=>'ItemList','itemListElement'=>$items));
    echo '<script type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP).'</script>' . "\n";
},99);
add_action('wp_enqueue_scripts',function(){
    if(!hmt_dc_beaches_target())return;
    wp_enqueue_style('hmt-dc-beaches-editorial',plugins_url('assets/beaches-editorial.css',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION.'-cover-2');
    wp_enqueue_script('hmt-dc-beaches-deck',plugins_url('assets/beaches-photo-deck.js',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION.'-2',true);
    $scope = hmt_dc_beaches_scope();
    if ($scope && !$scope['is_zonguldak']) { return; }
    // Bottom showcase: use the real user-provided business photos bundled with this release when available.
    $banner_photos=array(
        'Genç Soydaş Pide ve Kebap Çeşitleri'=>array('file'=>'genc-soydas-pide-ve-kebap-cesitleri.jpg','alt'=>'Genç Soydaş Pide ve Kebap Çeşitleri — işletme fotoğrafı'),
        'Otel Perla'=>array('id'=>9264,'alt'=>'Otel Perla — işletme fotoğrafı'),
        'Filyos Marina Restaurant'=>array('id'=>9257,'alt'=>'Filyos Marina Restaurant — işletme fotoğrafı'),
        'Dedeman Zonguldak'=>array('id'=>9255,'alt'=>'Dedeman Zonguldak — işletme fotoğrafı'),
        'Filyos Lotus Pansiyon'=>array('file'=>'filyos-lotus-pansiyon.jpg','alt'=>'Filyos Lotus Pansiyon — işletme fotoğrafı'),
        'Büyük Anadolu Ereğli Oteli'=>array('id'=>9263,'alt'=>'Büyük Anadolu Ereğli Oteli — işletme fotoğrafı')
    );
    $photos=array();
    foreach($banner_photos as $label=>$item){
        $url='';
        if(!empty($item['file'])) $url=hmt_dc_beaches_asset_url($item['file'],'business-real');
        if(!$url && !empty($item['id']) && wp_attachment_is_image((int)$item['id'])) $url=wp_get_attachment_image_url((int)$item['id'],'large');
        if($url) $photos[$label]=array('url'=>$url,'alt'=>$item['alt']??($label.' — işletme fotoğrafı'));
    }
    wp_add_inline_script('hmt-dc-beaches-deck','window.HMTBeachBusinessPhotos = '.wp_json_encode($photos,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).';','before');
},1210);
/** Beach showcase curation. Existing banner HTML positions / labels remain owned by central banner. */
function hmt_dc_beaches_banner_bottom($rows){
    if(!hmt_dc_beaches_target() || !is_array($rows))return $rows;
    $scope = hmt_dc_beaches_scope();
    if ($scope && !$scope['is_zonguldak']) { return $rows; }
    $ids=array(9158,9186,9173); // food, Filyos lodging, Ereğli lodging
    foreach($ids as $i=>$id){
        if(isset($rows[$i]) && is_array($rows[$i]))$rows[$i]['id']=$id;
    }
    return $rows;
}
add_filter('option_hmtcb_v13_group_zonguldak_beaches_bottom','hmt_dc_beaches_banner_bottom',20);
add_filter('default_option_hmtcb_v13_group_zonguldak_beaches_bottom',function($default){
    if(!hmt_dc_beaches_target() || $default!==null) return $default;
    $scope = hmt_dc_beaches_scope();
    if ($scope && !$scope['is_zonguldak']) { return $default; }
    return array_map(static function($id){return array('id'=>$id,'type'=>'curated','verified'=>false,'start'=>'','end'=>'');},array(9158,9186,9173));
},20);

/* Central photo management integration for Beaches (81 provinces) under HMT Tasarım Merkezi */
function hmt_dc_beaches_record_key($record) {
    if (!is_array($record)) return '';
    if (!empty($record['id'])) {
        return sanitize_title((string) $record['id']);
    }
    if (!empty($record['slug'])) {
        return sanitize_title((string) $record['slug']);
    }
    if (!empty($record['image_file'])) {
        $stem = pathinfo((string) $record['image_file'], PATHINFO_FILENAME);
        if ($stem !== '') return sanitize_title($stem);
    }
    return sanitize_title((string) ($record['title'] ?? ''));
}

add_filter('hmt_integrated_topic_hero_image_id', function($image_id, $city, $topic = '', $lang = 'tr') {
    if ($topic !== '' && $topic !== 'beaches') return $image_id;
    $city = sanitize_key((string) $city);
    if ($city === 'zonguldak') {
        $dc = get_option('hmt_dc_topic_images', array());
        $dc_id = absint($dc['beaches'] ?? 0);
        if ($dc_id > 0 && wp_attachment_is_image($dc_id)) {
            return $dc_id;
        }
        return $image_id;
    }
    $ov = get_option('hmt_beaches_media_overrides', array());
    $ov_id = absint($ov[$city]['_cover'] ?? 0);
    if ($ov_id > 0 && wp_attachment_is_image($ov_id)) {
        return $ov_id;
    }
    return $image_id;
}, 998, 4);

add_filter('hmt_beaches_record_image_url', function($url, $province, $record, $lang) {
    $province = sanitize_key((string) $province);
    if ($province === '' || !is_array($record)) return $url;
    $ov = get_option('hmt_beaches_media_overrides', array());
    if (!is_array($ov) || empty($ov[$province])) return $url;
    $keys = array_values(array_unique(array_filter(array(
        hmt_dc_beaches_record_key($record),
        sanitize_title((string) ($record['title'] ?? '')),
    ))));
    foreach ($keys as $key) {
        $att_id = absint($ov[$province][$key] ?? 0);
        if ($att_id > 0 && hmt_dc_cm_is_valid_media($att_id)) {
            $att_url = wp_get_attachment_image_url($att_id, 'large');
            if (is_string($att_url) && $att_url !== '') return $att_url;
        }
    }
    return $url;
}, 20, 4);

add_action('admin_menu', function() {
    add_submenu_page(
        'hmt-design-center',
        'Plaj Görselleri',
        'Plaj Görselleri',
        'manage_options',
        'hmt-beaches-media',
        'hmt_dc_beaches_media_admin_page'
    );
}, 30);

function hmt_dc_beaches_media_admin_page() {
    if (!current_user_can('manage_options')) return;
    wp_enqueue_media();
    $cities = array('zonguldak' => 'Zonguldak');
    $data_dir = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/beaches/';
    if (is_dir($data_dir)) {
        foreach ((array) glob($data_dir . '*.json') as $f) {
            $slug = basename($f, '.json');
            if (strpos($slug, 'part-') === 0) continue;
            $cities[$slug] = class_exists('HMT_Registry') ? ((HMT_Registry::province($slug)['tr'] ?? ucfirst($slug))) : ucfirst($slug);
        }
    }
    $city = isset($_REQUEST['city']) ? sanitize_key(wp_unslash($_REQUEST['city'])) : 'bartin';
    if (!isset($cities[$city])) $city = key($cities);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hmt_beaches_media_nonce']) && wp_verify_nonce(wp_unslash($_POST['hmt_beaches_media_nonce']), 'hmt_beaches_media_save')) {
        $ov = get_option('hmt_beaches_media_overrides', array());
        if (!is_array($ov)) $ov = array();
        $rejected = array();
        $cover_id = absint($_POST['cover_id'] ?? 0);
        if ($cover_id > 0 && !wp_attachment_is_image($cover_id)) {
            $rejected[] = 'Kapak ID ' . $cover_id;
        } elseif ($city === 'zonguldak') {
            $dc = get_option('hmt_dc_topic_images', array());
            if (!is_array($dc)) $dc = array();
            $dc['beaches'] = $cover_id;
            update_option('hmt_dc_topic_images', $dc, false);
        } else {
            if ($cover_id > 0) {
                $ov[$city]['_cover'] = $cover_id;
            } else {
                unset($ov[$city]['_cover']);
            }
        }
        $cards_in = isset($_POST['card_ids']) && is_array($_POST['card_ids']) ? wp_unslash($_POST['card_ids']) : array();
        foreach ($cards_in as $k => $v) {
            $k = sanitize_title((string) $k);
            $v = absint($v);
            if ($v === 0) {
                unset($ov[$city][$k]);
            } elseif (wp_attachment_is_image($v)) {
                $ov[$city][$k] = $v;
            } else {
                $rejected[] = $k . ' (ID ' . $v . ')';
            }
        }
        update_option('hmt_beaches_media_overrides', $ov, false);
        echo '<div class="notice notice-success"><p>Plaj görselleri kaydedildi.</p></div>';
        if (!empty($rejected)) {
            echo '<div class="notice notice-warning"><p>Geçerli görsel eki olmayan kimlikler kaydedilmedi: ' . esc_html(implode(', ', $rejected)) . '</p></div>';
        }
    }

    $ov = get_option('hmt_beaches_media_overrides', array());
    $dc = get_option('hmt_dc_topic_images', array());
    $cover_id = $city === 'zonguldak' ? absint($dc['beaches'] ?? 0) : absint($ov[$city]['_cover'] ?? 0);
    $cards = array();
    if ($city === 'zonguldak') {
        $z = json_decode((string) @file_get_contents(HMT_DC_DIR . 'data/beaches/zonguldak.json'), true);
        if (is_array($z)) $cards = array_merge((array) ($z['featured'] ?? array()), (array) ($z['more'] ?? array()), (array) ($z['additional']['cards'] ?? array()));
    } else {
        $d = hmt_dc_beaches_shared_data($city, 'tr');
        $cards = (array) ($d['cards'] ?? array());
    }
    echo '<div class="wrap"><h1>HMT Plaj Görselleri (Merkezî Yönetim)</h1>';
    echo '<form method="get"><input type="hidden" name="page" value="hmt-beaches-media"><label>Şehir: <select name="city" onchange="this.form.submit()">';
    foreach ($cities as $slug => $label) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($city, $slug, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label></form>';
    echo '<form method="post">';
    wp_nonce_field('hmt_beaches_media_save', 'hmt_beaches_media_nonce');
    echo '<input type="hidden" name="city" value="' . esc_attr($city) . '">';
    echo '<table class="widefat striped" style="margin-top:14px"><thead><tr><th>Öğe</th><th>Medya ID (0 = varsayılan)</th><th>Seç</th></tr></thead><tbody>';
    echo '<tr><td><strong>Sayfa Kapak Görseli</strong></td><td><input type="number" min="0" name="cover_id" id="hmt-beach-cover-id" value="' . esc_attr($cover_id) . '" style="width:110px"></td><td><button type="button" class="button hmt-beach-pick" data-target="#hmt-beach-cover-id">Medya Seç</button></td></tr>';
    foreach ($cards as $c) {
        $t = (string) ($c['title'] ?? '');
        if ($t === '') continue;
        $k = hmt_dc_beaches_record_key($c);
        $val = absint($ov[$city][$k] ?? $ov[$city][sanitize_title($t)] ?? 0);
        echo '<tr><td>' . esc_html($t) . ' <code style="opacity:.65">' . esc_html($k) . '</code></td><td><input type="number" min="0" name="card_ids[' . esc_attr($k) . ']" id="hmt-b-' . esc_attr($k) . '" value="' . esc_attr($val) . '" style="width:110px"></td><td><button type="button" class="button hmt-beach-pick" data-target="#hmt-b-' . esc_attr($k) . '">Medya Seç</button></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Plaj Görsellerini Kaydet');
    echo '</form></div>';
    echo '<script>jQuery(function($){$(".hmt-beach-pick").on("click",function(e){e.preventDefault();var t=$($(this).data("target"));var f=wp.media({title:"Görsel Seç",multiple:false,library:{type:"image"}});f.on("select",function(){var a=f.state().get("selection").first().toJSON();t.val(a.id);});f.open();});});</script>';
}
