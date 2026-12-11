<?php
/**
 * Plugin Name: HMT Zonguldak Economy & OSB — Official Data Guide
 * Description: Adds the verified TR/EN economy guide, images and topic-specific SEO for Zonguldak and 81-province shared JSON data while preserving Directorist, banners, shortcodes and other pages.
 * Version: 1.3.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-economy-zonguldak
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/includes/shared.php';

function hmt_econ_scope() {
    if (function_exists('hmt_g15_target_scope')) { return hmt_g15_target_scope('economy'); }
    return null;
}
function hmt_econ_city() {
    $scope = hmt_econ_scope();
    if (is_array($scope) && !empty($scope['city'])) { return (string) $scope['city']; }
    if (function_exists('hmt_g15_current_city')) { return (string) hmt_g15_current_city(); }
    return 'zonguldak';
}
function hmt_econ_is_zonguldak() {
    return hmt_econ_city() === 'zonguldak';
}
function hmt_econ_route_language() {
    $scope = hmt_econ_scope();
    if (is_array($scope)) {
        $city = $scope['city'] ?? '';
        if ($city !== 'zonguldak' && hmt_econ_shared_data($city) === null) { return false; }
        return ($scope['lang'] ?? 'tr') === 'en' ? 'en' : 'tr';
    }
    if (is_admin() || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
        || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu'] !== 'economy'
        || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) { return false; }
    $id=is_page(6984)?6984:(is_page(6985)?6985:0);
    if (!$id) { return false; }
    $base=HMT_Central_Core::staging_base_path();
    $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
    $expected=wp_parse_url((string)get_permalink($id),PHP_URL_PATH);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
    $page=get_post($id);$other=$id===6984?6985:6984;
    if ($host==='' || $host!==$home_host || !$expected || rtrim((string)$path,'/')!==rtrim($expected,'/')
        || ($id===6985 && $base===null) || (int)get_queried_object_id()!==$id
        || !$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
        || pll_get_post_language($id,'slug')!==($id===6984?'tr':'en')
        || pll_get_post_language($other,'slug')!==($id===6984?'en':'tr')
        || (int)pll_get_post($id,$other===6984?'tr':'en')!==$other
        || (int)pll_get_post($other,$id===6984?'tr':'en')!==$id) { return false; }
    return $id===6984?'tr':'en';
}
function hmt_econ_is_target() { return hmt_econ_route_language()!==false; }
function hmt_econ_is_en() { return hmt_econ_route_language()==='en'; }
function hmt_econ_page_id() {
    $scope = hmt_econ_scope();
    if (is_array($scope) && !empty($scope['page_id'])) { return (int) $scope['page_id']; }
    return hmt_econ_is_en()?6985:6984;
}

add_filter('hmt_bridge_content', function($current, $city, $topic, $lang) {
    if ($topic !== 'economy' || $city === 'zonguldak') { return $current; }
    if (is_array($current) && !empty($current['content']) && isset($current['editorial_status']) && in_array($current['editorial_status'], array('approved', 'verified'), true)) { return $current; }
    $lang = ($lang === 'en') ? 'en' : 'tr';
    $data = hmt_econ_shared_data($city);
    if (!$data) { return $current; }
    $langs = $data['meta']['languages'] ?? array('tr', 'en');
    if (is_array($langs) && !in_array($lang, $langs, true)) { return $current; }
    $summary = hmt_econ_pick($data['section_A_hero']['description'] ?? '', $lang);
    $claim = hmt_econ_pick($data['section_A_hero']['claim'] ?? '', $lang);
    $content = trim($summary !== '' ? $summary : $claim);
    if ($content === '') { return $current; }
    return array(
        'city' => (string) $city,
        'topic' => 'economy',
        'lang' => $lang,
        'editorial_status' => 'verified',
        'summary' => $summary !== '' ? $summary : $content,
        'content' => $content,
    );
}, 15, 4);

function hmt_econ_cover($lang) {
    $en = $lang === 'en';
    $city = hmt_econ_city();
    if ($city !== 'zonguldak') {
        $data = hmt_econ_shared_data($city);
        $photo = $data['section_A_hero']['background_photo'] ?? array();
        $url = hmt_econ_safe_url($photo['url'] ?? '');
        $alt = hmt_econ_pick($photo['alt'] ?? '', $lang);
        return array(
            'url' => $url,
            'width' => 1920,
            'height' => 1280,
            'alt' => $alt,
            'is_default' => false,
        );
    }
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'economy', $lang);
    if ($selected > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($selected)) {
        $media = wp_get_attachment_image_src($selected, 'full');
        if ($media) {
            $alt = trim((string) get_post_meta($selected, '_wp_attachment_image_alt', true));
            return array(
                'url' => $media[0],
                'width' => $media[1],
                'height' => $media[2],
                'alt' => $alt !== '' ? $alt : ($en ? 'Zonguldak industry and economy' : 'Zonguldak sanayisi ve ekonomisi'),
                'is_default' => false,
            );
        }
    }
    return array(
        'url' => content_url('/uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-gercek-fotograf-scaled.jpg'),
        'width' => 2560,
        'height' => 1702,
        'alt' => $en ? 'Real photograph of the Erdemir iron and steel production facility in Karadeniz Ereğli' : 'Karadeniz Ereğli Erdemir demir çelik üretim tesisinin gerçek fotoğrafı',
        'is_default' => true,
    );
}
function hmt_econ_settings() {
    $en=hmt_econ_is_en();
    $lang=$en?'en':'tr';
    $city=hmt_econ_city();
    $cover = hmt_econ_cover($lang);
    $url = function_exists('hmt_g15_canonical') ? hmt_g15_canonical('economy') : add_query_arg('hmt_konu','economy',get_permalink(hmt_econ_page_id()));
    if ($city === 'zonguldak') {
        return array(
            'title' => $en?'Zonguldak Economy & OSB | Industry, Companies and Investment':'Zonguldak Ekonomi & OSB | Sanayi, Fabrikalar ve Yatırım',
            'description' => $en?'Zonguldak’s economy, OSBs, Erdemir, TTK, Filyos Port, industrial employment and official data across eight districts, companies and investment links.':'Zonguldak ekonomisi, OSB’ler, Erdemir, TTK, Filyos Limanı, sanayi istihdamı ve resmî veriler. 8 ilçe, fabrika ve yatırım bağlantıları.',
            'social' => $en?'Explore Zonguldak’s industrial economy: Erdemir, TTK, Çaycuma and Ereğli OSBs, Filyos, industrial employment and official figures.':'Zonguldak’ın sanayi ekonomisini keşfedin: Erdemir, TTK, Çaycuma ve Ereğli OSB, Filyos, sanayi istihdamı ve resmî rakamlar.',
            'url' => $url,
            'cover' => $cover['url'],
            'image_alt' => $cover['is_default'] ? ($en?'Real industrial photograph of the Erdemir facilities in Karadeniz Ereğli':'Karadeniz Ereğli Erdemir tesisleri, gerçek sanayi fotoğrafı') : $cover['alt'],
            'city_name' => 'Zonguldak',
            'city_url' => get_permalink(hmt_econ_page_id()),
        );
    }
    $data = hmt_econ_shared_data($city);
    $city_name = hmt_econ_city_display_name($data?:array(), $city, $lang);
    $sh = hmt_econ_shared_texts($lang);
    $desc = hmt_econ_pick($data['section_A_hero']['description'] ?? '', $lang);
    if ($desc === '') {
        $desc = isset($sh['seo_description']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_description']) : ($en ? ($city_name . ' economy, organized industrial zones, port, trade and investment institutions.') : ($city_name . ' ekonomisi, organize sanayi bölgeleri, ticaret, üretim ve yatırım bağlantıları.'));
    }
    return array(
        'title' => isset($sh['seo_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_title']) : ($en ? ($city_name . ' Economy & OSB | Industry, Trade and Investment') : ($city_name . ' Ekonomi & OSB | Sanayi, Üretim ve Yatırım')),
        'description' => $desc,
        'social' => $desc,
        'url' => $url,
        'cover' => $cover['url'],
        'image_alt' => $cover['alt'],
        'city_name' => $city_name,
        'city_url' => home_url('/sehirler/' . $city . '/'),
    );
}
add_filter('body_class', function($classes) { if (hmt_econ_is_target()) { $classes[]='hmt-econ-premium'; } return $classes; });
add_action('wp_enqueue_scripts', function(){
    if (!hmt_econ_is_target()) { return; }
    wp_enqueue_style('hmt-zonguldak-economy-premium',plugin_dir_url(__FILE__).'assets/economy.css',array(),(string) filemtime(__DIR__.'/assets/economy.css'));
    if (!hmt_econ_is_zonguldak()) {
        $cb_dir = WP_PLUGIN_DIR . '/hmt-central-banner/assets/';
        if (is_readable($cb_dir . 'banner.css') && !wp_style_is('hmtcb-pilot', 'enqueued')) {
            wp_enqueue_style('hmtcb-pilot', plugins_url('hmt-central-banner/assets/banner.css'), array(), '1.0.0');
        }
        if (is_readable($cb_dir . 'banner-visual-06.css') && !wp_style_is('hmtcb-visual-06', 'enqueued')) {
            wp_enqueue_style('hmtcb-visual-06', plugins_url('hmt-central-banner/assets/banner-visual-06.css'), array('hmtcb-pilot'), '1.0.0');
        }
    }
}, 99);
add_filter('rank_math/frontend/title',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['title'] : $x;},999);
add_filter('rank_math/frontend/description',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['description'] : $x;},999);
add_filter('rank_math/frontend/canonical',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['url'] : $x;},999);
add_filter('pre_get_document_title',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['title'] : $x;},99);
add_action('wp_head',function(){
    if (!hmt_econ_is_target()) {return;}
    $d=hmt_econ_settings();$en=hmt_econ_is_en();
    if (!empty($d['cover'])) {
        echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($d['cover']).'">' . "\n";
    }
    $city_name=$d['city_name'];
    $sh=hmt_econ_shared_texts($en?'en':'tr');
    $sec_ids=array('hmt-econ-rakamlar','hmt-econ-osb','hmt-econ-sanayi','hmt-econ-filyos','hmt-econ-istihdam','hmt-econ-kurumlar');
    $sec_labels=isset($sh['schema_sections'])&&is_array($sh['schema_sections'])?array_values(array_map('strval',$sh['schema_sections'])):($en?array($city_name.' in figures','Districts and OSBs','Industry and leading organisations','Port and energy','Employment and production','Trade and industry chambers'):array('Rakamlarla '.$city_name,'İlçeler ve OSB’ler','Sanayi ve Önde Gelen Kuruluşlar','Liman ve Lojistik','İstihdam ve Üretim','Ticaret ve Sanayi Odaları'));
    if (count($sec_labels)!==6) { $sec_labels=$en?array($city_name.' in figures','Districts and OSBs','Industry and leading organisations','Port and energy','Employment and production','Trade and industry chambers'):array('Rakamlarla '.$city_name,'İlçeler ve OSB’ler','Sanayi ve Önde Gelen Kuruluşlar','Liman ve Lojistik','İstihdam ve Üretim','Ticaret ve Sanayi Odaları'); }
    $sections=array();
    if (count($sec_labels)===6) { foreach($sec_labels as $si=>$slabel){$sections[str_replace('CITY_NAME',$city_name,(string)$slabel)]=$sec_ids[$si];} }
    $items=array();$n=1; foreach($sections as $label=>$id){$items[]=array('@type'=>'ListItem','position'=>$n++,'name'=>$label,'url'=>$d['url'].'#'.$id);}
    $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$d['url'].'#webpage','url'=>$d['url'],'name'=>$d['title'],'description'=>$d['description'],'inLanguage'=>$en?'en-US':'tr-TR','dateModified'=>'2026-12-06','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>isset($sh['schema_list_name'])?str_replace('CITY_NAME',$city_name,(string)$sh['schema_list_name']):($en?('Sections of the '.$city_name.' Economy and OSB guide'):($city_name.' Ekonomi ve OSB rehberinin bölümleri')),'itemListElement'=>$items),'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>$city_name,'item'=>$d['city_url']),array('@type'=>'ListItem','position'=>3,'name'=>$sh['schema_breadcrumb']??($en?'Economy & OSB':'Ekonomi & OSB'),'item'=>$d['url']))));
    if (!empty($d['cover'])) { $schema['image'] = $d['cover']; }
    echo '<style id="hmt-econ-shared-compat">body.hmt-econ-premium .hmtip--topic .hmtip__hero{display:none!important}body.hmt-econ-premium .hmtip--topic .hmtfood__empty[hidden]{display:none!important}';
    if (!hmt_econ_is_zonguldak()) {
        echo 'body.hmt-econ-premium .hmtip--topic #hmtip-topic-guide{padding:0!important;margin:0 auto!important;border:0!important;background:transparent!important;box-shadow:none!important}body.hmt-econ-premium .hmtip--topic #hmtip-topic-guide > :not(.hmtcb-topic-placement){display:none!important}';
    }
    echo '</style>' . "\n";
    echo '<script id="hmt-econ-schema" type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},55);
require_once __DIR__.'/includes/content.php';
require_once __DIR__.'/includes/content.en.php';

function hmt_econ_nav() {
    $en=hmt_econ_is_en();
    $items = $en?array(
        array('01', 'Industry figures', '#hmt-econ-rakamlar'),
        array('02', 'Districts & OSBs', '#hmt-econ-osb'),
        array('03', 'Leading organisations', '#hmt-econ-sanayi'),
        array('04', 'Port and employment', '#hmt-econ-filyos'),
        array('05', 'Chambers of commerce', '#hmt-econ-kurumlar'),
    ):array(
        array('01', 'Sanayi rakamları', '#hmt-econ-rakamlar'),
        array('02', 'İlçeler & OSB', '#hmt-econ-osb'),
        array('03', 'Öncü kuruluşlar', '#hmt-econ-sanayi'),
        array('04', 'Liman ve istihdam', '#hmt-econ-filyos'),
        array('05', 'Ticaret odaları', '#hmt-econ-kurumlar'),
    );
    $html = '<nav class="hmt-econ-nav" aria-label="'.esc_attr($en?'Economy page section menu':'Ekonomi sayfası bölüm menüsü').'"><div class="hmt-econ-nav__intro"><span>'.esc_html($en?'ON THIS PAGE':'BU SAYFADA').'</span><strong>'.esc_html($en?'Explore Zonguldak’s economy':'Zonguldak ekonomisini keşfet').'</strong></div><div class="hmt-econ-nav__links">';
    foreach ($items as $item) {
        $html .= '<a href="'.esc_url($item[2]).'"><span>'.esc_html($item[0]).'</span>'.esc_html($item[1]).'</a>';
    }
    return $html.'</div></nav>';
}
function hmt_econ_fragments($article) {
    $found=array();
    preg_match_all('~<section\b[^>]*\bid=["\'](hmt-econ-[a-z-]+)["\'][^>]*>.*?</section>~s', $article, $matches, PREG_SET_ORDER);
    foreach($matches as $m) { $found[$m[1]]=$m[0]; }
    $required=array('rakamlar','osb','sanayi','filyos','istihdam','kurumlar','sss');
    foreach($required as $k) { if (empty($found['hmt-econ-'.$k])) { return false; } }
    $wrap=function($label,$items) use($found) {
        $html='<div class="hmt-econ-editorial hmt-econ-editorial--'.esc_attr($label).'">';
        foreach ($items as $key) { $html.=$found['hmt-econ-'.$key]; }
        return $html.'</div>';
    };
    return array(
        'opening' => hmt_econ_nav().$wrap('opening',array('rakamlar','osb')),
        'industry' => $wrap('industry',array('sanayi')),
        'middle' => $wrap('middle',array('filyos','istihdam')),
        'closing' => $wrap('closing',array('kurumlar','sss')),
    );
}

/** Locate matching closing tag without touching nested banner content. */
function hmt_econ_outer_element_end($html,$offset,$tag) {
    $piece=substr($html,$offset);
    $rx='~</?'.preg_quote($tag,'~').'(?=[\s/>])[^>]*>~i';
    if (!preg_match_all($rx,$piece,$matches,PREG_OFFSET_CAPTURE)) { return false; }
    $depth=0;
    foreach ($matches[0] as $one) {
        $token=$one[0];
        $depth+=(substr($token,1,1)==='/' ? -1 : 1);
        if ($depth===0) { return $offset+$one[1]+strlen($token); }
    }
    return false;
}
function hmt_econ_strip_topic_guide_non_banners($html) {
    if (!preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE)) { return $html; }
    $start = $m[0][1]; $end = hmt_econ_outer_element_end($html, $start, 'section');
    if ($end === false || $end <= $start) { return $html; }
    $open_end = $start + strlen($m[0][0]);
    $inner = substr($html, $open_end, $end - $open_end - strlen('</section>'));
    $banners = '';
    if (preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i', $inner, $bm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        $cursor = 0;
        foreach ($bm as $bx) {
            $bstart = $bx[0][1];
            if ($bstart < $cursor) { continue; }
            $bend = hmt_econ_outer_element_end($inner, $bstart, $bx[1][0]);
            if ($bend !== false && $bend > $bstart) {
                $banners .= substr($inner, $bstart, $bend - $bstart) . "\n";
                $cursor = $bend;
            }
        }
    }
    return substr($html, 0, $open_end) . $banners . '</section>' . substr($html, $end);
}
function hmt_econ_shared_cover_transform($html) {
    if (!is_string($html) || (stripos($html, 'hmtip-topic-economy') === false && stripos($html, 'hmtmotion-more-guides') === false)) { return $html; }
    $city = hmt_econ_city();
    if ($city === '' || $city === 'zonguldak') { return $html; }
    $data = hmt_econ_shared_data($city);
    if (!$data) { return $html; }
    $cover = hmt_econ_safe_url($data['section_A_hero']['background_photo']['url'] ?? '');
    if ($cover === '') { return $html; }
    $esc_cover = esc_url($cover);
    if (preg_match('~<article\b[^>]*\bid=["\']hmtip-topic-economy["\'][^>]*>~i', $html, $am, PREG_OFFSET_CAPTURE)) {
        $astart = $am[0][1]; $aend = hmt_econ_outer_element_end($html, $astart, 'article');
        if ($aend !== false && $aend > $astart) {
            $card = substr($html, $astart, $aend - $astart);
            $new_img = '<img class="hmtip__cardcover" src="' . $esc_cover . '" alt="" loading="lazy" decoding="async">';
            if (preg_match('~<img\b[^>]*\bclass=["\'][^"\']*\bhmtip__cardcover\b[^"\']*["\'][^>]*>~i', $card)) {
                $card = preg_replace('~<img\b[^>]*\bclass=["\'][^"\']*\bhmtip__cardcover\b[^"\']*["\'][^>]*>~i', $new_img, $card, 1);
            } else {
                $open_len = strlen($am[0][0]);
                $card = substr($card, 0, $open_len) . $new_img . substr($card, $open_len);
            }
            $html = substr($html, 0, $astart) . $card . substr($html, $aend);
        }
    }
    if (stripos($html, 'hmtmotion-more-guides') !== false) {
        $html = preg_replace_callback('~(<a\b[^>]*\bhref=["\'][^"\']*hmt_konu=economy[^"\']*["\'][^>]*>\s*)(<span\b[^>]*\bclass=["\'][^"\']*\bhmtmotion__discover-thumb\b[^"\']*["\'][^>]*>)~i', function($m) use($esc_cover) {
            $span = $m[2];
            if (preg_match('~\bstyle=["\'][^"\']*["\']~i', $span)) {
                $span = preg_replace('~\bstyle=["\'][^"\']*["\']~i', 'style="background-image:url(' . $esc_cover . ')"', $span, 1);
            } else {
                $span = preg_replace('~>$~', ' style="background-image:url(' . $esc_cover . ')">', $span, 1);
            }
            return $m[1] . $span;
        }, $html, 1);
    }
    return $html;
}
function hmt_econ_place_footer_sections($html) {
    if (!preg_match('~<section\b[^>]*\sid=["\']hmt-econ-main["\'][^>]*>~i', $html, $root, PREG_OFFSET_CAPTURE)) {
        return $html;
    }
    $root_start = $root[0][1];
    $root_end = hmt_econ_outer_element_end($html, $root_start, 'section');
    if ($root_end === false) { return $html; }
    $scope = substr($html, $root_start, $root_end - $root_start);

    $footer_pattern = '~<footer\b[^>]*\sclass=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\'][^>]*>~i';
    if (preg_match_all($footer_pattern, $scope, $footer, PREG_OFFSET_CAPTURE) !== 1) { return $html; }
    $footer_start = $footer[0][0][1];

    $patterns = array(
        '~<(div|section|aside)\b(?=[^>]*\sdata-hmtcb-placement=["\']bottom["\'])(?=[^>]*\sdata-hmtcb-topic=["\']economy["\'])[^>]*>~i',
        '~<(div|section|aside)\b[^>]*\sid=["\']hmtmotion-more-guides["\'][^>]*>~i',
    );
    $blocks = array();
    $footer_content = '';
    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $scope, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) !== 1) { return $html; }
        $start = $matches[0][0][1];
        $end = hmt_econ_outer_element_end($scope, $start, $matches[0][1][0]);
        if ($end === false || $end > $footer_start) { return $html; }
        $blocks[] = array($start, $end);
        $footer_content .= substr($scope, $start, $end - $start);
    }
    list($banner, $guides) = $blocks;
    if ($banner[1] <= $guides[0]
        && trim(substr($scope, $banner[1], $guides[0] - $banner[1])) === ''
        && trim(substr($scope, $guides[1], $footer_start - $guides[1])) === '') {
        return $html;
    }

    // Move the original markup as two blocks, leaving every other byte intact.
    rsort($blocks);
    $previous = $footer_start;
    foreach ($blocks as list($start, $end)) {
        if ($end > $previous) { return $html; }
        $scope = substr_replace($scope, '', $start, $end - $start);
        $footer_start -= $end - $start;
        $previous = $start;
    }
    $scope = substr_replace($scope, $footer_content, $footer_start, 0);
    return substr_replace($html, $scope, $root_start, $root_end - $root_start);
}

add_action('template_redirect',function(){
    if (hmt_econ_is_target()) {
        $lang = hmt_econ_is_en() ? 'en' : 'tr';
        if (hmt_econ_is_zonguldak()) {
            if (hmt_econ_is_en() && (!function_exists('hmt_econ_hero_en') || !function_exists('hmt_econ_article_en'))) { return; }
            $GLOBALS['hmt_econ_prepared_hero'] = hmt_econ_is_en()?hmt_econ_hero_en():hmt_econ_hero();
            $GLOBALS['hmt_econ_prepared_fragments'] = hmt_econ_fragments(hmt_econ_is_en()?hmt_econ_article_en():hmt_econ_article());
        } else {
            $city = hmt_econ_city();
            $data = hmt_econ_shared_data($city);
            if (!$data) { return; }
            $GLOBALS['hmt_econ_prepared_hero'] = hmt_econ_shared_hero($data, $city, $lang);
            $GLOBALS['hmt_econ_prepared_fragments'] = hmt_econ_shared_fragments($data, $city, $lang);
            $GLOBALS['hmt_econ_shared_ctx'] = array('data' => $data, 'city' => $city, 'lang' => $lang);
        }
        ob_start('hmt_econ_transform_html');
        return;
    }
    if (function_exists('hmt_g15_target_scope') && hmt_g15_target_scope(array(), null, false) !== null && !hmt_econ_is_zonguldak()) {
        ob_start('hmt_econ_shared_cover_transform');
    }
},0);
function hmt_econ_tag_classes($tag) {
    if (!preg_match('~\sclass=(["\'])(.*?)\1~is',$tag,$match)) { return array(); }
    return preg_split('~\s+~',trim($match[2]));
}
function hmt_econ_has_class($tag,$class) {
    return in_array($class,hmt_econ_tag_classes($tag),true);
}
function hmt_econ_class_count($html,$class) {
    preg_match_all('~<[a-z][^>]*>~i',$html,$tags);
    $count=0;
    foreach ($tags[0] as $tag) { if (hmt_econ_has_class($tag,$class)) { $count++; } }
    return $count;
}
function hmt_econ_id_count($html,$id) {
    return preg_match_all('~<[a-z][^>]*\sid\s*=\s*(["\'])'.preg_quote($id,'~').'\1~i',$html);
}
function hmt_econ_mark_semantic_root($html) {
    preg_match_all('~<section\b[^>]*>~i',$html,$roots,PREG_OFFSET_CAPTURE);
    $matches=array();
    foreach ($roots[0] as $root) { if (hmt_econ_has_class($root[0],'hmtip--topic')) { $matches[]=$root; } }
    if (count($matches)!==1 || hmt_econ_id_count($html,'hmt-econ-main')!==0) { return false; }
    $tag=$matches[0][0];
    if (preg_match('~\sid\s*=~i',$tag)) { return false; }
    $tag=preg_replace('~^<section\b~i','<section id="hmt-econ-main"',$tag,1);
    return substr($html,0,$matches[0][1]).$tag.substr($html,$matches[0][1]+strlen($matches[0][0]));
}
function hmt_econ_validate_en_output($html) {
    if (hmt_econ_id_count($html, 'hmt-econ-main') !== 1
        || !preg_match('~<section\b[^>]*\bid=["\']hmt-econ-main["\'][^>]*>~i', $html, $root, PREG_OFFSET_CAPTURE)) {
        return false;
    }
    $start = $root[0][1];
    $end = hmt_econ_outer_element_end($html, $start, 'section');
    if ($end === false) { return false; }
    $html = substr($html, $start, $end - $start);
    if (hmt_econ_class_count($html,'hmt-econ-stat')!==6
        || hmt_econ_class_count($html,'hmt-econ-district-economy-card')!==8
        || hmt_econ_class_count($html,'hmt-econ-company')!==4
        || hmt_econ_class_count($html,'hmt-econ-chamber')!==5
        || hmt_econ_class_count($html,'hmt-econ-action')!==6
        || preg_match('~{{[\s\S]*?}}~',$html)) { return false; }
    foreach (array('rakamlar','osb','sanayi','filyos','istihdam','kurumlar','sss') as $id) {
        if (hmt_econ_id_count($html,'hmt-econ-'.$id)!==1) { return false; }
    }
    if (hmt_econ_class_count($html, 'hmt-econ-hero') !== 1 || hmt_econ_class_count($html, 'hmt-econ-nav') !== 1) { return false; }
    return true;
}

function hmt_econ_transform_html($html){
    if (!is_string($html) || stripos($html,'</head>')===false || stripos($html,'hmtip--topic')===false) {return $html;}
    $original=$html;
    $fragments=isset($GLOBALS['hmt_econ_prepared_fragments']) ? $GLOBALS['hmt_econ_prepared_fragments'] : false;
    $hero=isset($GLOBALS['hmt_econ_prepared_hero']) ? $GLOBALS['hmt_econ_prepared_hero'] : '';
    if (!$fragments || !$hero) { return $html; }
    $is_zng = hmt_econ_is_zonguldak();
    $root_html=hmt_econ_mark_semantic_root($html);
    if ($root_html===false) { return $original; }
    $html=$root_html;
    if ($is_zng) {
        $counts=array('hero'=>0,'industry'=>0,'middle'=>0,'closing'=>0);
        $hero_anchor = preg_match('~<(?:div|section|main|aside|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$html) ? 'hmtip__hero' : 'hmtip--topic';
        $html=preg_replace_callback('~<(?:div|section|main|aside|header)\b[^>]*>~i',function($match)use(&$counts,$fragments,$hero,$hero_anchor){
            $tag=$match[0];
            if (!$counts['hero'] && preg_match('~\bclass=["\'][^"\']*\b'.preg_quote($hero_anchor,'~').'\b[^"\']*["\']~i',$tag)) {
                $counts['hero']++;
                return $hero_anchor==='hmtip__hero' ? $hero.$fragments['opening'].$tag : $tag.$hero.$fragments['opening'];
            }
            if (!$counts['industry'] && preg_match('~\bclass=["\'][^"\']*\bhmtfood__directory-intro\b[^"\']*["\']~i',$tag)) {
                $counts['industry']++;
                return $fragments['industry'].$tag;
            }
            if (!$counts['middle'] && stripos($tag,'hmtcb-topic-placement')!==false && preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i',$tag)) {
                $counts['middle']++;
                return $fragments['middle'].$tag;
            }
            if (!$counts['closing'] && preg_match('~\bid=["\']hmtip-district-guide["\']~i',$tag)) {
                $counts['closing']++;
                return $fragments['closing'].$tag;
            }
            return $tag;
        },$html);
        if (min($counts)!==1 || max($counts)!==1) {
            if (defined('WP_DEBUG') && WP_DEBUG) { error_log('HMT Economy layout anchors: '.wp_json_encode($counts)); }
            return $original;
        }
        $banner_titles=hmt_econ_is_en()?array('Leading Industrial Businesses','Explore Zonguldak Businesses'):array('Sanayide Öne Çıkanlar','Zonguldak İşletmelerini Keşfet');
        $banner_heading=hmt_econ_is_en()?'Local business selection':'Yerel İşletme Seçkisi';
        $banner_index=0;
        $html=preg_replace_callback('~(<h2\b[^>]*>)\s*'.preg_quote($banner_heading,'~').'\s*(</h2>)~iu',function($m)use(&$banner_index,$banner_titles,$banner_heading){
            $label=isset($banner_titles[$banner_index]) ? $banner_titles[$banner_index++] : $banner_heading;
            return $m[1].esc_html($label).$m[2];
        },$html,2);
        // Central banner heading replacement is best-effort; do not reject EN Economy layout if external banner heading differs.
    } else {
        $html = hmt_econ_strip_topic_guide_non_banners($html);
        $cb_top = ''; $cb_bottom = '';
        if (strpos($html, 'data-hmtcb-topic="economy"') === false && !empty($GLOBALS['hmt_econ_shared_ctx'])) {
            $ctx = $GLOBALS['hmt_econ_shared_ctx'];
            $cb_top = hmt_econ_shared_banner($ctx['data'], $ctx['city'], 'top', $ctx['lang']);
            $cb_bottom = hmt_econ_shared_banner($ctx['data'], $ctx['city'], 'bottom', $ctx['lang']);
        }
        $has_dir_intro = (bool) preg_match('~\bclass=["\'][^"\']*\bhmtfood__directory-intro\b[^"\']*["\']~i', $html);
        $has_bottom_ban = (bool) preg_match('~<div\b[^>]*\bhmtcb-topic-placement\b[^>]*\bdata-hmtcb-placement=["\']bottom["\']~i', $html);
        $counts = array('hero' => 0, 'closing' => 0);
        $hero_anchor = preg_match('~<(?:div|section|main|aside|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i', $html) ? 'hmtip__hero' : 'hmtip--topic';
        $lead_block = $hero . $fragments['opening'] . $cb_top . ($has_dir_intro ? '' : $fragments['industry']);
        $tail_block = ($has_bottom_ban ? '' : $fragments['middle']) . $fragments['closing'] . $cb_bottom;

        $html = preg_replace_callback('~<(?:div|section|main|aside|header|footer)\b[^>]*>~i', function($match) use (&$counts, $fragments, $hero_anchor, $lead_block, $tail_block, $has_dir_intro, $has_bottom_ban) {
            $tag = $match[0];
            if (!$counts['hero'] && preg_match('~\bclass=["\'][^"\']*\b' . preg_quote($hero_anchor, '~') . '\b[^"\']*["\']~i', $tag)) {
                $counts['hero']++;
                return $hero_anchor === 'hmtip__hero' ? ($lead_block . $tag) : ($tag . $lead_block);
            }
            if ($has_dir_intro && preg_match('~\bclass=["\'][^"\']*\bhmtfood__directory-intro\b[^"\']*["\']~i', $tag)) {
                return $fragments['industry'] . $tag;
            }
            if ($has_bottom_ban && stripos($tag, 'hmtcb-topic-placement') !== false && preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i', $tag)) {
                return $fragments['middle'] . $tag;
            }
            if (!$counts['closing'] && preg_match('~\bid=["\']hmtip-district-guide["\']~i', $tag)) {
                $counts['closing']++;
                return $tail_block . $tag;
            }
            if (!$counts['closing'] && preg_match('~\bid=["\']hmtmotion-more-guides["\']~i', $tag)) {
                $counts['closing']++;
                return $tail_block . $tag;
            }
            return $tag;
        }, $html);
        if ($counts['hero'] === 1 && $counts['closing'] === 0) {
            $html = preg_replace('~<footer\b~i', $tail_block . '$0', $html, 1, $fc);
            if ($fc) { $counts['closing'] = 1; }
        }
        if ($counts['hero'] !== 1 || $counts['closing'] !== 1) { return $original; }
        $html = hmt_econ_shared_cover_transform($html);
    }

    $html = hmt_econ_place_footer_sections($html);

    $d=hmt_econ_settings();
    $p=stripos($html,'</head>');$head=substr($html,0,$p);$tail=substr($html,$p);
    $targets=array('description','og:description','twitter:description','og:title','og:type','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
    $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m)use($targets){
        return preg_match('/\b(?:name|property)\s*=\s*[\'"]([^\'"]+)[\'"]/i',$m[0],$match) && in_array(strtolower($match[1]),$targets,true)?'':$m[0];
    },$head);
    $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*[\'"]canonical[\'"]/i',$m[0])?'':$m[0];},$head);
    $metas=array(
        '<meta name="description" content="'.esc_attr($d['description']).'">',
        '<meta property="og:title" content="'.esc_attr($d['title']).'">',
        '<meta property="og:description" content="'.esc_attr($d['social']).'">',
        '<meta property="og:type" content="website">',
        '<meta property="og:url" content="'.esc_url($d['url']).'">',
        '<meta name="twitter:card" content="'.(!empty($d['cover'])?'summary_large_image':'summary').'">',
        '<meta name="twitter:title" content="'.esc_attr($d['title']).'">',
        '<meta name="twitter:description" content="'.esc_attr($d['description']).'">',
        '<link rel="canonical" href="'.esc_url($d['url']).'">',
    );
    if (!empty($d['cover'])) {
        $metas[] = '<meta property="og:image" content="'.esc_url($d['cover']).'">';
        if (!empty($d['image_alt'])) {
            $metas[] = '<meta property="og:image:alt" content="'.esc_attr($d['image_alt']).'">';
        }
        $metas[] = '<meta name="twitter:image" content="'.esc_url($d['cover']).'">';
    }
    $head.="\n".implode("\n",$metas)."\n";
    if ($is_zng && hmt_econ_is_en() && !hmt_econ_validate_en_output($html)) { return $original; }
    return $head.$tail;
}
