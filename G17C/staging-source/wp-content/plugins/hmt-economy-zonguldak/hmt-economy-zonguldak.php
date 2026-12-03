<?php
/**
 * Plugin Name: HMT Zonguldak Economy & OSB — Official Data Guide
 * Description: Adds the verified TR/EN Zonguldak economy guide, images and topic-specific SEO while preserving Directorist, banners, shortcodes and other pages.
 * Version: 1.2.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-economy-zonguldak
 */
if (!defined('ABSPATH')) { exit; }
function hmt_econ_route_language() {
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
function hmt_econ_page_id() { return hmt_econ_is_en()?6985:6984; }
function hmt_econ_cover($lang) {
    $en = $lang === 'en';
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
    $cover = hmt_econ_cover($en ? 'en' : 'tr');
    return array(
        'title' => $en?'Zonguldak Economy & OSB | Industry, Companies and Investment':'Zonguldak Ekonomi & OSB | Sanayi, Fabrikalar ve Yatırım',
        'description' => $en?'Zonguldak’s economy, OSBs, Erdemir, TTK, Filyos Port, industrial employment and official data across eight districts, companies and investment links.':'Zonguldak ekonomisi, OSB’ler, Erdemir, TTK, Filyos Limanı, sanayi istihdamı ve resmî veriler. 8 ilçe, fabrika ve yatırım bağlantıları.',
        'social' => $en?'Explore Zonguldak’s industrial economy: Erdemir, TTK, Çaycuma and Ereğli OSBs, Filyos, industrial employment and official figures.':'Zonguldak’ın sanayi ekonomisini keşfedin: Erdemir, TTK, Çaycuma ve Ereğli OSB, Filyos, sanayi istihdamı ve resmî rakamlar.',
        'url' => add_query_arg('hmt_konu','economy',get_permalink(hmt_econ_page_id())),
        'cover' => $cover['url'],
        'image_alt' => $cover['is_default'] ? ($en?'Real industrial photograph of the Erdemir facilities in Karadeniz Ereğli':'Karadeniz Ereğli Erdemir tesisleri, gerçek sanayi fotoğrafı') : $cover['alt'],
    );
}
add_filter('body_class', function($classes) { if (hmt_econ_is_target()) { $classes[]='hmt-econ-premium'; } return $classes; });
add_action('wp_enqueue_scripts', function(){
    if (!hmt_econ_is_target()) { return; }
    wp_enqueue_style('hmt-zonguldak-economy-premium',plugin_dir_url(__FILE__).'assets/economy.css',array(),'1.2.0');
}, 99);
add_filter('rank_math/frontend/title',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['title'] : $x;},999);
add_filter('rank_math/frontend/description',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['description'] : $x;},999);
add_filter('rank_math/frontend/canonical',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['url'] : $x;},999);
add_filter('pre_get_document_title',function($x){return hmt_econ_is_target() ? hmt_econ_settings()['title'] : $x;},99);
add_action('wp_head',function(){
    if (!hmt_econ_is_target()) {return;}
    $d=hmt_econ_settings();$en=hmt_econ_is_en();
    echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($d['cover']).'">' . "\n";
    $sections=$en?array('Zonguldak in figures'=>'hmt-econ-rakamlar','Districts and OSBs'=>'hmt-econ-osb','Industry and leading organisations'=>'hmt-econ-sanayi','Filyos and energy'=>'hmt-econ-filyos','Employment and production'=>'hmt-econ-istihdam','Trade and industry chambers'=>'hmt-econ-kurumlar'):array('Rakamlarla Zonguldak'=>'hmt-econ-rakamlar','İlçeler ve OSB’ler'=>'hmt-econ-osb','Sanayi ve Önde Gelen Kuruluşlar'=>'hmt-econ-sanayi','Filyos ve Enerji'=>'hmt-econ-filyos','İstihdam ve Üretim'=>'hmt-econ-istihdam','Ticaret ve Sanayi Odaları'=>'hmt-econ-kurumlar');
    $items=array();$n=1; foreach($sections as $label=>$id){$items[]=array('@type'=>'ListItem','position'=>$n++,'name'=>$label,'url'=>$d['url'].'#'.$id);}
    $city_url=get_permalink(hmt_econ_page_id());
    $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$d['url'].'#webpage','url'=>$d['url'],'name'=>$d['title'],'description'=>$d['description'],'inLanguage'=>$en?'en-US':'tr-TR','dateModified'=>'2026-11-24','image'=>$d['cover'],'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>$en?'Sections of the Zonguldak Economy and OSB guide':'Zonguldak Ekonomi ve OSB rehberinin bölümleri','itemListElement'=>$items),'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>$city_url),array('@type'=>'ListItem','position'=>3,'name'=>$en?'Economy & OSB':'Ekonomi & OSB','item'=>$d['url']))));
    echo '<script id="hmt-econ-schema" type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},55);
require_once __DIR__.'/includes/content.php';
require_once __DIR__.'/includes/content.en.php';
// Server-rendered economy sections are interleaved with the existing native
// top banner, functional Directorist directory, bottom banner and footer.
// This avoids the old layout's huge pile of cards after both banners.
// The original nodes are never cloned or deleted and JS is not required.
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
    $rx='~</?'.preg_quote($tag,'~').'\b[^>]*>~i';
    if (!preg_match_all($rx,$piece,$matches,PREG_OFFSET_CAPTURE)) { return false; }
    $depth=0;
    foreach ($matches[0] as $one) {
        $token=$one[0];
        $depth+=(substr($token,1,1)==='/' ? -1 : 1);
        if ($depth===0) { return $offset+$one[1]+strlen($token); }
    }
    return false;
}
function hmt_econ_place_bottom_banner_before_topics($html) {
    if (!preg_match('~<(div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html,$topic,PREG_OFFSET_CAPTURE)) {
        return $html;
    }
    $topic_offset=$topic[0][1];
    $ban_pattern='~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i';
    if (!preg_match_all($ban_pattern,$html,$banners,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)) { return $html; }
    foreach ($banners as $candidate) {
        if (!preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i',$candidate[0][0])) { continue; }
        if (!preg_match('~\bdata-hmtcb-topic=["\']economy["\']~i',$candidate[0][0])) { continue; }
        $start=$candidate[0][1];
        $tag=$candidate[1][0];
        $end=hmt_econ_outer_element_end($html,$start,$tag);
        if ($end===false || $end<=$start || $end-$start>250000) { return $html; }
        $block=substr($html,$start,$end-$start);
        $without=substr($html,0,$start).substr($html,$end);
        if (!preg_match('~<(div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$without,$topic2,PREG_OFFSET_CAPTURE)) { return $html; }
        $pos=$topic2[0][1];
        return substr($without,0,$pos).$block."\n".substr($without,$pos);
    }
    return $html;
}

add_action('template_redirect',function(){
    if (!hmt_econ_is_target()) { return; }
    if (hmt_econ_is_en() && (!function_exists('hmt_econ_hero_en') || !function_exists('hmt_econ_article_en'))) { return; }
    $GLOBALS['hmt_econ_prepared_hero'] = hmt_econ_is_en()?hmt_econ_hero_en():hmt_econ_hero();
    $GLOBALS['hmt_econ_prepared_fragments'] = hmt_econ_fragments(hmt_econ_is_en()?hmt_econ_article_en():hmt_econ_article());
    ob_start('hmt_econ_transform_html');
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
    // Validate the guide itself. Logged-in admin widgets can publish their own template tokens.
    $start = $root[0][1];
    $end = hmt_econ_outer_element_end($html, $start, 'section');
    if ($end === false) {
        return false;
    }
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
    $wrappers=array();
    if (!preg_match_all('~<div\b(?=[^>]*\bclass=["\']hmtcb-topic-placement["\'])(?=[^>]*\bdata-hmtcb-topic=["\']economy["\'])[^>]*>~i',$html,$wrappers,PREG_OFFSET_CAPTURE) || count($wrappers[0])!==2) { return false; }
    $banner_ids=array();
    foreach ($wrappers[0] as $wrapper) {
        $tag=$wrapper[0];
        if (!preg_match('~\bdata-hmtcb-placement=["\'](top|bottom)["\']~i',$tag,$placement)) { return false; }
        $end=hmt_econ_outer_element_end($html,$wrapper[1],'div');
        if ($end===false) { return false; }
        $block=substr($html,$wrapper[1],$end-$wrapper[1]);
        if (substr_count($block,'class="hmtcb-card"')!==3 || !preg_match_all('~hmt-zng-([0-9]{3})-~',$block,$ids)) { return false; }
        $banner_ids[$placement[1]]=$ids[1];
    }
    if (($banner_ids['top']??array())!==array('071','072','073') || ($banner_ids['bottom']??array())!==array('065','067','021')) { return false; }
    if (!preg_match('~<section\b[^>]*\bid=["\']hmtfood-list["\'][^>]*>~i',$html,$list,PREG_OFFSET_CAPTURE)) { return false; }
    $end=hmt_econ_outer_element_end($html,$list[0][1],'section');
    if ($end===false) { return false; }
    $listing=substr($html,$list[0][1],$end-$list[0][1]);
    if (!preg_match_all('~<article\b[^>]*\bclass=["\']hmtfood__card [^"\']*["\'][^>]*>~i',$listing,$cards,PREG_OFFSET_CAPTURE) || count($cards[0])!==3) { return false; }
    $expected=array(array('071','9223'),array('072','9224'),array('073','9225'));
    foreach ($cards[0] as $i=>$card) {
        $card_end=hmt_econ_outer_element_end($listing,$card[1],'article');
        if ($card_end===false) { return false; }
        $block=substr($listing,$card[1],$card_end-$card[1]);
        if (!preg_match('~id=["\']hmt-zng-ZNG-([0-9]{3})["\']~',$block,$legacy)
            || !preg_match('~listing_id=(?:&amp;|&#038;|&)?([0-9]+)~',$block,$listing_id)
            || array($legacy[1],$listing_id[1])!==$expected[$i]) { return false; }
    }
    return true;
}

function hmt_econ_transform_html($html){
    if (!is_string($html) || stripos($html,'</head>')===false || stripos($html,'hmtip--topic')===false) {return $html;}
    $original=$html;
    $fragments=isset($GLOBALS['hmt_econ_prepared_fragments']) ? $GLOBALS['hmt_econ_prepared_fragments'] : false;
    $hero=isset($GLOBALS['hmt_econ_prepared_hero']) ? $GLOBALS['hmt_econ_prepared_hero'] : '';
    if (!$fragments || !$hero) { return $html; }
    $root_html=hmt_econ_mark_semantic_root($html);
    if ($root_html===false) { return $original; }
    $html=$root_html;
    $counts=array('hero'=>0,'industry'=>0,'middle'=>0,'closing'=>0);
    $hero_anchor = preg_match('~<(?:div|section|main|aside|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$html) ? 'hmtip__hero' : 'hmtip--topic';
    // Require all existing layout anchors before changing HTML. A Core update
    // can change selectors: return the complete original page in that case.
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
    // If the original shortcode output does not contain all 4 anchors, do not
    // publish incomplete or out-of-order editorial content on the page.
    if (min($counts)!==1 || max($counts)!==1) {
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log('HMT Economy 1.1.3 layout anchors: '.wp_json_encode($counts)); }
        return $original;
    }
    // Two original Central Banner sections were both titled 'Yerel İşletme
    // Seçkisi'. Distinguish their headings without editing the banner records.
    $banner_titles=hmt_econ_is_en()?array('Leading Industrial Businesses','Explore Zonguldak Businesses'):array('Sanayide Öne Çıkanlar','Zonguldak İşletmelerini Keşfet');
    $banner_heading=hmt_econ_is_en()?'Local business selection':'Yerel İşletme Seçkisi';
    $banner_index=0;
    $html=preg_replace_callback('~(<h2\b[^>]*>)\s*'.preg_quote($banner_heading,'~').'\s*(</h2>)~iu',function($m)use(&$banner_index,$banner_titles,$banner_heading){
        $label=isset($banner_titles[$banner_index]) ? $banner_titles[$banner_index++] : $banner_heading;
        return $m[1].esc_html($label).$m[2];
    },$html,2);
    if (hmt_econ_is_en() && $banner_index!==2) { return $original; }
    // Keep the native lower advertisement node, but put it directly before
    // the original 15-main-topic navigation (no cloning or record edits).
    $html=hmt_econ_place_bottom_banner_before_topics($html);
    $d=hmt_econ_settings();
    $p=stripos($html,'</head>');$head=substr($html,0,$p);$tail=substr($html,$p);
    // Topic-only SEO: remove stale tourism meta emitted by multiple SEO modules.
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
        '<meta property="og:image" content="'.esc_url($d['cover']).'">',
        '<meta property="og:image:alt" content="'.esc_attr($d['image_alt']).'">',
        '<meta name="twitter:card" content="summary_large_image">',
        '<meta name="twitter:title" content="'.esc_attr($d['title']).'">',
        '<meta name="twitter:description" content="'.esc_attr($d['description']).'">',
        '<meta name="twitter:image" content="'.esc_url($d['cover']).'">',
        '<link rel="canonical" href="'.esc_url($d['url']).'">',
    );
    $head.="\n".implode("\n",$metas)."\n";
    if (hmt_econ_is_en() && !hmt_econ_validate_en_output($html)) { return $original; }
    return $head.$tail;
}
