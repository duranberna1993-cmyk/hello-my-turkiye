<?php
/** HMT 81 il için yeniden kullanılabilir gezi havuzu okuma ve kart bileşeni. */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('HMT_IP_Places_Pool_100')) {
final class HMT_IP_Places_Pool_100 {
    public static function records($city, $topic='places') {
        $city=sanitize_key((string)$city);
        if (!in_array($topic,array('places','holiday_planner','beaches'),true) || $city!=='zonguldak') { return array(); }
        $file=__DIR__ . '/zonguldak-places-pool.json';
        if (!is_readable($file)) { return array(); }
        $data=json_decode((string)file_get_contents($file),true);
        if (!is_array($data) || ($data['province']??'')!==$city) { return array(); }
        $out=array(); $seen=array();
        foreach (($data['records']??array()) as $r) {
            if (!is_array($r) || empty($r['id']) || empty($r['name']) || !in_array($topic,(array)($r['tags']??array()),true)) { continue; }
            if (isset($seen[$r['id']])) {continue;}
            $seen[$r['id']]=true; $out[]=$r;
        }
        return apply_filters('hmt_integrated_places_pool_records',$out,$city,$topic);
    }
    public static function render($city,$topic,$lang) {
        if ($city!=='zonguldak' || $topic!=='places' || !in_array($lang,array('tr','en'),true)
            || trim((string)wp_parse_url(home_url('/'),PHP_URL_PATH),'/')!=='hmt-test') {return;}
        $records=self::records($city,'places'); if (!$records) {return;}
        $en=$lang==='en';
        $categories=array('all'=>$en?'All':'Tümü','nature'=>$en?'Nature':'Doğa','history'=>$en?'History':'Tarih','museum'=>$en?'Museums':'Müzeler','cave'=>$en?'Caves':'Mağaralar','coast'=>$en?'Coast':'Kıyı','culture'=>$en?'Culture':'Kültür');
        // Categories are for descriptive card labels only; no visible filters.
        $base=plugins_url('assets/zonguldak-hmt-original/',dirname(__DIR__).'/hmt-integrated-pilot.php');
        $pictures=array('coast'=>'beaches.webp','nature'=>'places.webp','history'=>'history.webp','museum'=>'history.webp','cave'=>'places.webp','culture'=>'history.webp');
        echo '<section class="hmtplaces" id="hmtplaces" aria-label="'.esc_attr($en?'Places to visit in Zonguldak':'Zonguldak gezilecek yerler').'">';
        echo '<div class="hmtfood__section-head"><h2>'.esc_html($en?'Places to explore across Zonguldak':'Zonguldak’ta Gezilecek Yerleri Keşfet').'</h2><span>'.count($records).' '.esc_html($en?'locations':'gezi noktası').'</span></div>';
        echo '<p class="hmtplaces__note">'.esc_html($en?'Images illustrate destination themes and do not document the actual venues. Check local access details before visiting.':'Kartlardaki temsili görseller gerçek mekân fotoğrafı değildir. Gitmeden önce ziyaret ve ulaşım koşullarını kontrol edin.').'</p>';
        echo '<div class="hmtplaces__grid">';
        foreach($records as $r){
            $name=sanitize_text_field((string)$r['name']);$district=sanitize_text_field((string)$r['district']);
            $category=sanitize_key((string)$r['category']); $pic=$base.($pictures[$category]??'places.webp');
            // Optional distinct artwork, only if a matching local WebP exists. Existing illustrations remain the fallback.
            $art_id=sanitize_file_name((string)($r['id']??''));
            $art_dir=dirname(__DIR__).'/assets/zonguldak-places-art/';
            $has_custom_art=false;
            if (preg_match('/^ZNG-POI-[0-9]{3}$/',$art_id) && is_readable($art_dir.$art_id.'.webp')) {
                $pic=plugins_url('assets/zonguldak-places-art/'.$art_id.'.webp',dirname(__DIR__).'/hmt-integrated-pilot.php');
                $has_custom_art=true;
            }
            $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', Zonguldak, Türkiye');
            $closed=($r['status']??'')==='closed';
            echo '<article class="hmtplaces__card" data-place-district="'.esc_attr(sanitize_title($district)).'" data-place-category="'.esc_attr($category).'">';
            $alt_text=$en ?
                ($name.' — illustrative artwork, not a photograph of the actual location') :
                ($name.' — temsili çizim, gerçek mekân fotoğrafı değildir');
            $img_dimensions=$has_custom_art ? ' width="900" height="600"' : '';
            echo '<div class="hmtplaces__picture"><img loading="lazy" decoding="async"'.$img_dimensions.' src="'.esc_url($pic).'" alt="'.esc_attr($alt_text).'"><span>'.esc_html($district).'</span></div>';
            echo '<div class="hmtplaces__body"><small>'.esc_html($categories[$category]??$category).' · '.esc_html($en?'illustrative image':($has_custom_art?'temsili görsel':'temsili çizim')).'</small><h3>'.esc_html($name).'</h3>';
            echo '<p>'.esc_html($en?(string)($r['description_en']??''):(string)$r['description_tr']).'</p>';
            if($closed)echo '<strong class="hmtplaces__warning">'.esc_html($en?'Currently reported closed':'Resmî listede kapalı').'</strong>';
            echo '<div class="hmtplaces__actions"><a href="'.esc_url($map).'" rel="noopener noreferrer" target="_blank">'.esc_html($en?'Directions':'Yol Tarifi').'</a>';
            // Display admission claims only when linked to an identified official source.
            $admission_url = trim((string)($r['admission_url'] ?? ''));
            $admission_host = strtolower((string)wp_parse_url($admission_url, PHP_URL_HOST));
            $admission_scheme = strtolower((string)wp_parse_url($admission_url, PHP_URL_SCHEME));
            if ($admission_scheme === 'https' && in_array($admission_host, array('muze.gov.tr', 'www.muze.gov.tr'), true)) {
                if (($r['museum_pass'] ?? '') === 'yes') {
                    echo '<a href="'.esc_url($admission_url).'" rel="noopener noreferrer" target="_blank">'.esc_html($en?'MuseumPass details':'MüzeKart bilgisi').'</a>';
                } elseif (($r['museum_pass'] ?? '') === 'free') {
                    echo '<a href="'.esc_url($admission_url).'" rel="noopener noreferrer" target="_blank">'.esc_html($en?'Official free admission':'Resmî ücretsiz giriş').'</a>';
                }
            }
            // Only expose a bus/transport button once an actual official service page is verified.
            // A generic municipality homepage is not evidence that a route serves this attraction.
            $transport_url = trim((string)($r['transport_url']??''));
            $transport_verified = ($r['transport_verified']??false) === true;
            if ($transport_verified && $transport_url && strtolower((string)wp_parse_url($transport_url, PHP_URL_SCHEME))==='https') {
                echo '<a href="'.esc_url($transport_url).'" rel="noopener noreferrer" target="_blank">'.esc_html($en?'Official transport details':'Resmî ulaşım bilgisi').'</a>';
            }
            echo '</div></div></article>';
        }
        echo '</div></section>';
    }
}}
