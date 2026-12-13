<?php
/** HMT accommodation pilot — presentation adapter only, TR Zonguldak route. */
if (!defined('ABSPATH')) { exit; }

/** Shared province scope uses the existing verified registry, not request-supplied city names. */
function hmt_dc_stay_shared_scope() {
    if ($scope=hmt_dc_renderer_visual_scope('accommodation')) return $scope;
    if (!function_exists('hmt_dc_enabled') || !hmt_dc_enabled() || is_admin() || wp_doing_ajax()
        || ($_GET['hmt_konu'] ?? null) !== 'accommodation' || strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET'
        || !is_page() || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !class_exists('HMT_Central_Core') || !class_exists('HMT_Registry')
        || !function_exists('pll_get_post_language') || !function_exists('pll_get_post')) return null;
    $base=HMT_Central_Core::staging_base_path();
    if ($base===null || strtolower((string)($_SERVER['HTTP_HOST']??''))!==strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST))) return null;
    $id=(int)get_queried_object_id(); $lang=pll_get_post_language($id,'slug');
    if (!in_array($lang,array('tr','en'),true) || !$id) return null;
    $tr=$lang==='tr'?$id:(int)pll_get_post($id,'tr');
    $city=(string)get_post_field('post_name',$tr);
    if ($city==='zonguldak' || !preg_match('/^[a-z0-9-]+$/D',$city)) return null;
    $profile=HMT_Registry::province($city);
    if (!is_array($profile) || ($profile['shared_guide']??false)!==true || (int)HMT_Registry::verified_page_id($city,$lang)!==$id
        || !HMT_Registry::translation_id($city,$lang)) return null;
    $page=get_post($id);
    if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!=='') return null;
    $path=rtrim((string)wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH),'/');
    $canonical=rtrim((string)wp_parse_url(get_permalink($id),PHP_URL_PATH),'/');
    if ($path!==$canonical || $canonical==='') return null;
    return array('city'=>$city,'lang'=>$lang,'id'=>$id,'profile'=>$profile,'name'=>(string)($profile[$lang]??$profile['tr']??$city));
}
function hmt_dc_stay_page_id() { $s=hmt_dc_stay_shared_scope(); return $s?$s['id']:(hmt_dc_stay_route_language()==='en'?6985:6984); }
add_filter('body_class',static function($classes){if(hmt_dc_stay_shared_scope())$classes[]='hmt-dc-stay-shared';return $classes;},31);
function hmt_dc_stay_route_language() {
    if ($scope=hmt_dc_renderer_visual_scope('accommodation')) return $scope['lang'];
    if (!function_exists('hmt_dc_enabled') || !hmt_dc_enabled() || is_admin()
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
        || $_GET['hmt_konu'] !== 'accommodation') return '';
    if ($scope=hmt_dc_stay_shared_scope()) return $scope['lang'];
    if (is_page(6984)) return 'tr';
    if (wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
        || !is_page(6985) || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return '';
    $base=HMT_Central_Core::staging_base_path();
    $path=wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''),PHP_URL_PATH);
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
    $page=get_post(6985);
    if ($base===null || $host==='' || $host!==$home_host || rtrim((string)$path,'/')!==rtrim($base,'/').'/en/cities/zonguldak'
        || (int)get_queried_object_id()!==6985
        || !$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
        || pll_get_post_language(6985,'slug')!=='en' || pll_get_post_language(6984,'slug')!=='tr'
        || (int)pll_get_post(6985,'tr')!==6984 || (int)pll_get_post(6984,'en')!==6985) return '';
    return 'en';
}
function hmt_dc_stay_target() {
    return hmt_dc_stay_route_language()!=='';
}

/** City-independent format, while rollout is deliberately locked to Zonguldak. */
function hmt_dc_stay_city_data($province = 'zonguldak') {
    $scope=hmt_dc_stay_shared_scope();
    if ($scope) $province=$scope['city'];
    elseif ($province !== 'zonguldak') return array();
    $lang=hmt_dc_stay_route_language();
    if ($lang==='') return array();
    $file = HMT_DC_DIR . 'data/accommodation/' . $province . ($lang==='en'?'.en':'').'.json';
    $data = is_readable($file) ? json_decode((string)file_get_contents($file), true) : null;
    if ($scope) {
        $template=HMT_DC_DIR.'data/accommodation/shared'.($lang==='en'?'.en':'').'.json';
        $raw=is_readable($template)?file_get_contents($template):'';
        $encoded=json_encode($scope['name'],JSON_UNESCAPED_UNICODE|JSON_HEX_QUOT|JSON_HEX_APOS);
        if (!is_string($encoded)) return array();
        $shared=json_decode(str_replace('CITY_NAME',substr($encoded,1,-1),$raw),true);
        if (!is_array($shared)) return array();
        // Shared template is the base; the city file overrides only the keys it defines,
        // so centrally edited shared texts reach every shared city without disabling city data.
        $data = is_array($data) ? hmt_dc_shared_merge($shared, $data) : $shared;
        $data['province']=$province;
        if (empty($data['editorial'][0]['cards'])) {
            foreach ((array)($scope['profile']['districts']??array()) as $district) {
                if (!is_string($district) || $district==='') continue;
                $data['editorial'][0]['cards'][]=array('title'=>$lang==='en'&&$district==='Merkez'?'Central district':$district,'district_slug'=>sanitize_title($district),'motif'=>'compass','text'=>$lang==='en'?'Compare the location of available listings with the places you plan to visit. Confirm transport and room availability before booking.':'Mevcut kayıtların konumunu gezi planınızla karşılaştırın. Rezervasyondan önce ulaşım ve oda müsaitliğini teyit edin.');
            }
        }
    }
    return is_array($data) && ($data['province'] ?? '') === $province
        && ($data['language'] ?? '') === $lang ? apply_filters('hmt_dc_accommodation_editorial_data', $data, $province) : array();
}
function hmt_dc_stay_balanced($html, $offset, $tag) {
    if (!is_string($html) || $offset === false || $offset < 0) { return false; }
    if (!preg_match_all('~</?' . preg_quote($tag,'~') . '\b[^>]*>~i',substr($html,$offset),$found,PREG_OFFSET_CAPTURE)) { return false; }
    $depth = 0;
    foreach ($found[0] as $pair) {
        if (stripos($pair[0], '</' . $tag) === 0) {
            --$depth;
            if ($depth === 0) { return substr($html, $offset, $pair[1]+strlen($pair[0])); }
        } else { ++$depth; }
        if ($depth < 0) { return false; }
    }
    return false;
}
function hmt_dc_stay_block($html, $marker, $tag) {
    return substr_count($html,$marker) === 1 ? hmt_dc_stay_balanced($html,strpos($html,$marker),$tag) : false;
}
function hmt_dc_stay_intro($d) {
    $intro=$d['intro']??array();
    if (empty($intro['title']) || empty($intro['cards'])) return '';
    $out='<section class="hmt-dc-stay-intro" aria-labelledby="hmt-dc-stay-intro-title">'
       .'<span class="hmt-dc-stay-kicker">'.esc_html($intro['kicker']??'KONAKLAMA REHBERİ').'</span>'
       .'<h2 id="hmt-dc-stay-intro-title">'.esc_html($intro['title']).'</h2>'
       .'<p class="hmt-dc-stay-lead">'.esc_html($intro['lead']??'').'</p>'
       .'<div class="hmt-dc-stay-intro-grid">';
    foreach (array_slice((array)$intro['cards'],0,3) as $card) {
        $motif = sanitize_html_class($card['motif']??'key');
        $out.='<article class="hmt-dc-stay-intro-card" data-stay-motif="'.esc_attr($motif).'">'
             .'<span class="hmt-dc-stay-seal" aria-hidden="true"></span><h3>'.esc_html($card['title']??'').'</h3>'
             .'<p>'.esc_html($card['text']??'').'</p></article>';
    }
    return $out.'</div></section>';
}
function hmt_dc_stay_district_slug($card) {
    if (hmt_dc_stay_shared_scope()) return sanitize_title((string)($card['district_slug']??''));
    if (hmt_dc_stay_route_language()==='en') {
        $slugs=array(
            'Central District'=>'merkez','Karadeniz Ereğli'=>'karadeniz-eregli','Çaycuma and Filyos'=>'caycuma',
            'Devrek'=>'devrek','Kozlu'=>'kozlu','Kilimli'=>'kilimli','Alaplı'=>'alapli','Gökçebey'=>'gokcebey',
        );
        return isset($slugs[(string)($card['title']??'')])?$slugs[(string)($card['title']??'')]:'';
    }
    $slug=sanitize_title((string)($card['title']??''));
    return $slug==='caycuma-ve-filyos'?'caycuma':$slug;
}
function hmt_dc_stay_editorial_part($section) {
    $key=sanitize_html_class($section['key']??'');
    $motif=sanitize_html_class($section['motif']??'rosette');
    $id='hmt-dc-stay-'. $key;
    $out='<section class="hmt-dc-stay-chapter hmt-dc-stay-chapter--'.esc_attr($key).'" id="'.esc_attr($id).'">'
      .'<div class="hmt-dc-stay-chapter-heading" data-stay-motif="'.esc_attr($motif).'">'
      .'<span class="hmt-dc-stay-chapter-seal" aria-hidden="true"></span>'
      .'<div><span class="hmt-dc-stay-kicker">'.esc_html($section['kicker']??'ZONGULDAK REHBERİ').'</span>'
      .'<h2>'.esc_html($section['title']??'').'</h2></div></div>'
      .'<p class="hmt-dc-stay-chapter-lead">'.esc_html($section['lead']??'').'</p>';
    if (!empty($section['cards'])) {
        $out.='<div class="hmt-dc-stay-detail-grid hmt-dc-stay-detail-grid--'.esc_attr($key).'">';
        foreach ($section['cards'] as $card) {
            if (empty($card['title'])) continue;
            $cardmotif=sanitize_html_class($card['motif']??'rosette');
            $out.='<article class="hmt-dc-stay-detail-card" data-stay-motif="'.esc_attr($cardmotif).'">'
                .'<span class="hmt-dc-stay-detail-icon" aria-hidden="true"></span>'
                .'<h3>'.esc_html($card['title']).'</h3><p>'.esc_html($card['text']??'').'</p>';
            if ($key==='districts') {
                $district=hmt_dc_stay_district_slug($card);
                if ($district!=='') {
                    $button_label=hmt_dc_stay_route_language()==='en'?'Show businesses in this district':'Bu ilçedeki işletmeleri göster';
                    $out.='<button type="button" class="hmt-dc-stay-district-button" data-district-select="'.esc_attr($district).'">'
                        .esc_html($button_label).' <span aria-hidden="true">→</span></button>';
                }
            }
            $out.='</article>';
        }
        $out.='</div>';
    }
    if (!empty($section['qa'])) {
        $out.='<div class="hmt-dc-stay-qa">';
        foreach ($section['qa'] as $item) {
            $out.='<details><summary>'.esc_html($item['q']??'').'</summary><p>'.esc_html($item['a']??'').'</p></details>';
        }
        $out.='</div>';
    }
    if (!empty($section['links'])) {
        $out.='<div class="hmt-dc-stay-guide-links">';
        foreach ($section['links'] as $link) {
            $slug=sanitize_key($link['topic']??'');
            if (!in_array($slug,array('places','holiday_planner'),true))continue;
            $physical=hmt_dc_renderer_visual_scope('accommodation');
            $url=$physical ? apply_filters('hmt_integrated_topic_url','',$physical['city'],$slug,$physical['lang'])
                : add_query_arg('hmt_konu',$slug,get_permalink(hmt_dc_stay_page_id()));
            if (!$url) continue;
            $out.='<a href="'.esc_url($url).'">'.esc_html($link['label']??$slug).' <span aria-hidden="true">→</span></a>';
        }
        $out.='</div>';
    }
    return $out.'</section>';
}
/** The visitor chooses a region and stay style *before* the live listings.
 * The practical tips start immediately after the 20 original listings.
 * Keep the two banner slot elements intact and independent from the directory. */
function hmt_dc_stay_editorial($d,$top,$bottom) {
    $sections=(array)($d['editorial']??array());
    $keys=array_map(static function($s){return (string)($s['key']??'');},$sections);
    if ($keys!==array('districts','types','plans','tips','faq') || !$top || !$bottom) return array();
    $en=hmt_dc_stay_route_language()==='en';
    $before='<div class="hmt-dc-stay-editorial hmt-dc-stay-editorial--before" aria-label="'.esc_attr($en?'Accommodation districts and types':'Konaklama bölgeleri ve türleri').'">'
      .hmt_dc_stay_editorial_part($sections[0]).$top.hmt_dc_stay_editorial_part($sections[1]).'</div>';
    $after='<div class="hmt-dc-stay-editorial hmt-dc-stay-editorial--after" aria-label="'.esc_attr($en?'Post-stay travel guide':'Konaklama sonrası gezi rehberi').'">'
      .hmt_dc_stay_editorial_part($sections[3])
      .hmt_dc_stay_editorial_part($sections[2])
      .hmt_dc_stay_editorial_part($sections[4]).$bottom.'</div>';
    return array('before'=>$before,'after'=>$after);
}
/**
 * v1.2.7. The Banner plugin prints scarlet `.hmtcb-badge` and competing
 * theme/legacy rules continued winning. Rather than fight that class with
 * additional CSS overrides, make three accommodation-only pill labels use
 * a dedicated class. Keep the original wording, card markup and links.
 * This function operates on the copied banner placement only; Directorist,
 * banner settings and all other topics are unchanged.
 */

/** Photo for one Zonguldak accommodation BOTTOM showcase only.
 * This does not touch Directorist metadata, listing cards or other slots.
 * Media 9563 was imported from the property's official room gallery.
 */
function hmt_dc_stay_lotus_bottom_photo($placement) {
    if (hmt_dc_stay_shared_scope() || !hmt_dc_stay_target() || !is_string($placement)
        || substr_count($placement, 'Filyos Lotus Pansiyon') !== 1) return $placement;
    $media_id = 9563;
    if (!wp_attachment_is_image($media_id)) return $placement;
    $url = wp_get_attachment_image_url($media_id, 'medium_large');
    if (!is_string($url) || $url === '') return $placement;
    if (!preg_match_all('~<article\b[^>]*class="[^"]*\bhmtcb-card\b[^"]*"[^>]*>~i',
        $placement, $opens, PREG_OFFSET_CAPTURE)) return $placement;
    foreach ($opens[0] as $open) {
        $card = hmt_dc_stay_balanced($placement, (int)$open[1], 'article');
        if (!is_string($card) || strpos($card, 'Filyos Lotus Pansiyon') === false) continue;
        // Never replace a business image that has since been attached by its owner.
        if (preg_match('~<img\b~i', $card)) return $placement;
        $photo = '<div class="hmtcb-media"><img loading="lazy" decoding="async"'
            . ' src="' . esc_url($url) . '"'
            . ' alt="'.esc_attr(hmt_dc_stay_route_language()==='en'?'Room photo of Filyos Lotus Pansiyon':'Filyos Lotus Pansiyon oda fotoğrafı').'"></div>';
        $replacement_count = 0;
        $next = preg_replace('~<div class="hmtcb-media hmtcb-media--empty"[^>]*>.*?</div>~s',
            $photo, $card, 1, $replacement_count);
        return $replacement_count === 1 && is_string($next)
            ? str_replace($card, $next, $placement) : $placement;
    }
    return $placement;
}

/** Read-only catalog: the existing Core remains authoritative for address, type and phone. */
function hmt_dc_stay_catalog_contacts(){
    static $found=null;
    if($found!==null)return $found;
    $found=array();
    $path=WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/includes/zonguldak-73-candidates.json';
    if(!is_readable($path))return $found;
    $raw=json_decode((string)file_get_contents($path),true);
    if(!is_array($raw))return $found;
    foreach($raw as $row){
        if(!is_array($row)||($row['topic']??'')!=='accommodation')continue;
        $id=(string)($row['id']??'');
        if(!preg_match('/^ZNG-[0-9]{3}$/',$id))continue;
        $found[$id]=array(
            'category'=>sanitize_text_field((string)($row['category']??'')),
            'district'=>sanitize_text_field((string)($row['district']??'')),
            'address'=>sanitize_text_field((string)($row['address']??'')),
            'phone'=>preg_replace('/[^+0-9]/','',(string)($row['phone']??''))
        );
    }
    return $found;
}
/** Format basic cards like Staron Otel without changing Core ids, actions or ownership. */
/** v1.2.8: Fix the three *Core directory* featured labels; old fixes mistakenly
 * targeted the separate HMT Central Banner cards. No listing data is changed. */
add_filter('hmt_directory_rest_card_html', function($card, $row, $topic, $lang, $city) {
    if ($topic !== 'accommodation') { return $card; }
    $en = ($lang === 'en');
    $card = hmt_dc_stay_format_basic_cards($card);
    if (is_string($card) && $city !== 'zonguldak') {
        $card = preg_replace('~(<p class="hmtfood__meta">[^<]* · )accommodation(</p>)~i', '$1' . ($en ? 'Type not specified' : 'Türü belirtilmemiş') . '$2', $card);
    }
    return $card;
}, 10, 5);

function hmt_dc_stay_format_basic_cards($list){
    if(!is_string($list))return $list;
    $catalog=hmt_dc_stay_catalog_contacts();
    if(!$catalog)return $list;
    return preg_replace_callback('~<article class="hmtfood__card hmtfood__card--basic"[^>]*>.*?</article>~s',
        static function($match)use($catalog){
            $card=$match[0];
            if(!preg_match('/\\bid="hmt-zng-(ZNG-[0-9]{3})"/', $card, $idmatch))return $card;
            $record=$catalog[$idmatch[1]]??null;
            if(!is_array($record))return $card;
            if(!preg_match('~<p class="hmtfood__meta">.*?</p>~s',$card,$meta))return $card;
            // The original source can occasionally include address/phone/source
            // text in an unstructured meta; reconstruct the short type label.
            $dist=$record['district']==='Ereğli'?'Karadeniz Ereğli':$record['district'];
            $type=$record['category'];
            $en=hmt_dc_stay_route_language()==='en';
            if($en && class_exists('HMT_Zonguldak_Listing_Tier_300')) {
                $dist=HMT_Zonguldak_Listing_Tier_300::localized_text($dist,'en-districts');
                $type=HMT_Zonguldak_Listing_Tier_300::localized_text($type,'en-categories');
            }
            if($dist==='')return $card;
            $short='<p class="hmtfood__meta">'.esc_html($dist.($type!==''?' · '.$type:'')).'</p>';
            // Basic/unclaimed directory cards show only district and type.
            // Preserve the original Directorist record, ownership action and
            // map URL. No address or telephone is printed on these cards.
            $card=str_replace($meta[0],$short,$card);
            $card=preg_replace('~<dl class="hmt-dc-stay-card-details">.*?</dl>~s','',$card);
            // Avoid displaying administrative source codes and ownership notices
            // in the card body; the original claim link remains intact.
            $card=preg_replace('~<p class="hmtfood__upgrade-hint">.*?</p>~s',
                '<p class="hmtfood__upgrade-hint">'.esc_html($en?'The business owner can claim this listing to update profile details.':'Profil bilgilerini güncellemek için işletme kaydını sahiplenebilirsiniz.').'</p>',
                $card,1);
            return $card;
        },$list);
}

function hmt_dc_stay_rewrite($content) {
    if (!is_string($content) || strpos($content,'<!-- hmt-dc-stay-layout-v1 -->')!==false) return $content;
    $scope=hmt_dc_stay_shared_scope();
    $d=hmt_dc_stay_city_data('zonguldak');
    $en=hmt_dc_stay_route_language()==='en';
    if (empty($d['intro']['cards']) || empty($d['editorial']))return $content;
    // Require one known Core directory, one of each central banner and intact filters.
    $markers=array(
      'root'=>'<section class="hmtfood hmtfood--directory"',
      'intro'=>'<div class="hmtfood__intro">',
      'filter'=>'<nav class="hmtfood__filter"',
      'list'=>'<section class="hmtfood__list" id="hmtfood-list">',
      'generic'=>'<section class="hmtfood__directory-intro">',
      'top'=>'<div class="hmtcb-topic-placement" data-hmtcb-topic="accommodation" data-hmtcb-placement="top">',
      'bottom'=>'<div class="hmtcb-topic-placement" data-hmtcb-topic="accommodation" data-hmtcb-placement="bottom">',
      'member'=>'<section class="hmtfood__membership" id="hmtfood-membership">',
      'supplement'=>'<details class="hmtfood__supplement">'
    );
    // Core revisions may omit the membership or supplement blocks. They are
    // optional; cards, filter and the two actual banner slots remain mandatory.
    foreach(array('root','intro','filter','list','top','bottom') as $key) {
        if(substr_count($content,$markers[$key])!==1)return $content;
    }
    $intro=hmt_dc_stay_block($content,$markers['intro'],'div');
    $filter=hmt_dc_stay_block($content,$markers['filter'],'nav');
    $list=hmt_dc_stay_block($content,$markers['list'],'section');
    $generic=substr_count($content,$markers['generic'])===1?hmt_dc_stay_block($content,$markers['generic'],'section'):'';
    $top=hmt_dc_stay_block($content,$markers['top'],'div');
    $bottom=hmt_dc_stay_block($content,$markers['bottom'],'div');
    $member=substr_count($content,$markers['member'])===1?hmt_dc_stay_block($content,$markers['member'],'section'):'';
    $supplement=substr_count($content,$markers['supplement'])===1?hmt_dc_stay_block($content,$markers['supplement'],'details'):'';
    foreach(array($intro,$filter,$list,$top,$bottom) as $block) {
        if (!$block || substr_count($content,$block)!==1) return $content;
    }
    // Fail closed if a new Core layout changes the 20 listing cards or filter semantics.
    $count=substr_count($list,'class="hmtfood__card ');
    if ((!$scope && $count<1) || (!$scope && ($count!==20 || strpos($list,'hmt-zng-ZNG-021')===false || strpos($list,'hmt-zng-ZNG-040')===false || strpos($filter,'data-group="food"')===false))
        || strpos($filter,'data-group="district"')===false) return $content;
    // The original filter must still precede its listing. Banner ordering
    // varies by Core release, so don't assume a fixed old section sequence.
    if (strpos($content,$markers['root']) >= strpos($content,$intro)
        || strpos($content,$intro)>=strpos($content,$filter)
        || strpos($content,$filter)>=strpos($content,$list))return $content;
    $newintro=hmt_dc_stay_intro($d);
    // Keep pristine source blocks for removal; decorate only their copies.
    // Replacing the source with a modified copy would fail and duplicate them.
    $top_source=$top;
    $bottom_source=$bottom;
    // Aday 06 owns the central banner badges. Accommodation must not replace
    // .hmtcb-badge or inject an inline red pill (v1.2.4-v1.2.7 removed).
    $top=$top_source;
    $bottom=hmt_dc_stay_lotus_bottom_photo($bottom_source);
    $editorial=hmt_dc_stay_editorial($d,$top,$bottom);
    if (!$newintro || empty($editorial['before']) || empty($editorial['after'])) return $content;
    $city_label=esc_html($scope?$scope['name']:'Zonguldak');
    $old_heading=$en?'<h2>Hotels &amp; stays · '.$city_label.'</h2>':'<h2>Konaklama · '.$city_label.'</h2>';
    $new_heading='<h2>'.$city_label.($en?' Accommodation Businesses':' Konaklama İşletmeleri').'</h2>';
    $newlist=str_replace($old_heading,$new_heading,$list);
    if ($newlist===$list)return $content;
    $filter_source=$filter;
    if (!$scope) $newlist=hmt_dc_stay_format_basic_cards($newlist);
    else {
        // Generic category is not evidence of a specific hotel/guesthouse type.
        $newlist=preg_replace('~(<p class="hmtfood__meta">[^<]* · )accommodation(</p>)~i','$1'.($en?'Type not specified':'Türü belirtilmemiş').'$2',$newlist);
        // Preserve the native filter and its JS contract; do not invent categories.
        if (strpos($filter,'data-group="food"')===false && preg_match_all('~data-food="([a-z0-9-]+)"~',$list,$categories)) {
            $keys=array_values(array_unique($categories[1]));
            if (count($keys)===1 && $keys[0]==='accommodation') {
                $row='<div class="hmtfood__filter-row"><strong>'.($en?'Accommodation type':'Konaklama türü').'</strong><div class="hmtfood__pills" data-group="food"><button type="button" class="is-active" data-filter="all" aria-pressed="true">'.($en?'All':'Tümü').'</button><button type="button" data-filter="accommodation" aria-pressed="false">'.($en?'Type not specified':'Türü belirtilmemiş').'</button></div></div>';
                $filter=str_replace('</nav>',$row.'</nav>',$filter);
                // The original filter block still needs to be replaced exactly.
            }
        }
    }
    // Shared native Core label rendering, exactly as on the Restaurants page.
    // No accommodation-only inline pill colors are injected.
    // Distinct from the listing image alt texts: remove only the generic repetitive paragraph.
    if (!$scope) $newlist=preg_replace('~<p class="hmtfood__photo-note">[^<]*</p>~u','',$newlist,1);
    if ($scope) $filter=preg_replace('~(data-filter="accommodation"[^>]*>)accommodation(</button>)~i','$1'.($en?'Type not specified':'Türü belirtilmemiş').'$2',$filter);
    $newfilter=str_replace('<nav class="hmtfood__filter"','<nav class="hmtfood__filter hmt-dc-stay-filter" id="hmtstay-filters"',$filter);
    if ($en) {
        $newfilter=str_replace('>Service type</strong>', '>Accommodation type</strong>', $newfilter);
        $newfilter='<div class="hmt-dc-stay-filter-heading"><span class="hmt-dc-stay-filter-icon" aria-hidden="true"></span><div><span class="hmt-dc-stay-kicker">FIND YOUR STAY</span><h2>Choose a District and Accommodation Type</h2></div></div>'.$newfilter;
    } else {
        $newfilter=str_replace('>Hizmet türü</strong>', '>Konaklama türü</strong>', $newfilter);
        $newfilter='<div class="hmt-dc-stay-filter-heading"><span class="hmt-dc-stay-filter-icon" aria-hidden="true"></span><div><span class="hmt-dc-stay-kicker">KONAKLAMANI BUL</span><h2>İlçe ve Konaklama Türü Seç</h2></div></div>'.$newfilter;
    }
    $next=$content;
    foreach(array($generic,$top_source,$bottom_source,$member,$supplement) as $block)if($block!=='')$next=str_replace($block,'',$next);
    $next=str_replace($intro,$newintro.$editorial['before'],$next);
    $next=str_replace($filter_source,$newfilter,$next);
    $next=str_replace($list,$newlist.$editorial['after'].$member.$supplement,$next);
    $next=str_replace($markers['root'],'<section class="hmtfood hmtfood--directory hmt-dc-stay-live"',$next);
    // Hero photo is a pre-existing site media library entry of Zonguldak's Filyos coast.
    $hero=$d['hero']??array();
    $start=strpos($next,'<header class="hmtip__hero hmtmotion__cover">');
    $end=$start!==false?strpos($next,'</header>',$start):false;
    if($end===false)return $content;
    $oldheader=substr($next,$start,$end+strlen('</header>')-$start);
    $old_hero_title=$en?'<h2>Accommodation</h2>':'<h2>Konaklama</h2>';
    if (strpos($oldheader,$old_hero_title)===false) return $content;
    $newheader=str_replace('<header class="hmtip__hero hmtmotion__cover">', '<header class="hmtip__hero hmtmotion__cover hmt-dc-stay-hero">',$oldheader);
    $newheader=str_replace($old_hero_title,'<h2>'.esc_html($hero['title']??($en?'Zonguldak Accommodation Guide':'Zonguldak Konaklama Rehberi')).'</h2>',$newheader);
    $newheader=preg_replace('~(<span class="hmtip__eyebrow">).*?(</span>)~s','$1'.esc_html($hero['eyebrow']??($en?'ZONGULDAK ACCOMMODATION':'ZONGULDAK KONAKLAMA')).'$2',$newheader,1);
    $newheader=preg_replace('~(<h2>'.preg_quote(esc_html($hero['title']??($en?'Zonguldak Accommodation Guide':'Zonguldak Konaklama Rehberi')),'~').'</h2>)\s*<p>.*?</p>~s','$1<p>'.esc_html($hero['summary']??'').'</p>',$newheader,1);
    $old_cta=$en?'>Read the guide ↓</a>':'>Rehberi oku ↓</a>';
    $newheader=str_replace($old_cta,'>'.esc_html($hero['cta']??($en?'Explore accommodation options':'Konaklama seçeneklerini keşfet')).' ↓</a>',$newheader);
    $newheader=str_replace('href="#hmtip-topic-guide"','href="#hmtstay-filters"',$newheader);
    $id=hmt_dc_stay_cover_id($hero, $en ? 'en' : 'tr');
    $hero_alt = $id === absint($hero['media_id'] ?? 0)
        ? ($hero['media_alt'] ?? ($en ? 'Zonguldak Accommodation' : 'Zonguldak Konaklama'))
        : (string) get_post_meta($id, '_wp_attachment_image_alt', true);
    if($id && wp_attachment_is_image($id)) {
        $url=wp_get_attachment_image_url($id,'full');
        if (is_string($url) && $url!=='') {
            $size=wp_get_attachment_metadata($id);
            $width=is_array($size) ? max(1,(int)($size['width']??1280)) : 1280;
            $height=is_array($size) ? max(1,(int)($size['height']??853)) : 853;
            $newheader=preg_replace('~<img\s+src="[^"]+"\s+alt=""\s+fetchpriority="high"\s+decoding="async"\s*>~',
                '<img src="'.esc_url($url).'" alt="'.esc_attr($hero_alt).'" fetchpriority="high" decoding="async" width="'.$width.'" height="'.$height.'">',$newheader,1);
        }
    }
    if ($scope && ($cover=hmt_dc_stay_share_image(''))!=='') {
        $newheader=preg_replace_callback('~(<img\b[^>]*\bsrc=")[^"]*(")~i',static function($m)use($cover){return $m[1].esc_url($cover).$m[2];},$newheader,1);
        $newheader=str_replace('alt="" fetchpriority="high"','alt="'.esc_attr($en?'Accommodation guide cover':'Konaklama rehberi kapak görseli').'" fetchpriority="high"',$newheader);
        // Some base headers have only cover text. Keep existing image markup intact.
        if (isset($url, $size) && $cover === $url && is_array($size)
            && !empty($size['width']) && !empty($size['height'])
            && wp_parse_url($cover, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)
            && hmt_dc_media_is_usable($id) && preg_match('~<img\b~i', $newheader) === 0) {
            $alt = trim((string) ($hero['media_alt'] ?? ''));
            if ($id !== absint($hero['media_id'] ?? 0)) $alt = trim((string) $hero_alt);
            if ($alt === '') $alt = $hero['title'] ?? $scope['name'];
            $image = '<img src="'.esc_url($cover).'" alt="'.esc_attr($alt).'" fetchpriority="high" decoding="async" width="'.$width.'" height="'.$height.'">';
            $newheader = substr_replace($newheader, $image, strpos($newheader, '>') + 1, 0);
        }
    }
    $next=str_replace($oldheader,$newheader,$next);
    if (substr_count($next,'class="hmtfood__card ')!==$count
        || substr_count($next,'data-hmtcb-topic="accommodation"')!==2
        || substr_count($next,'id="hmtfood-list"')!==1
        || substr_count($next,'data-group="district"')!==1
        || (!$scope && substr_count($next,'data-group="food"')!==1)
        || substr_count($next,'class="hmt-dc-stay-editorial ')!==2
      || strpos($next,'hmt-dc-stay-chapter--districts') >= strpos($next,'id="hmtstay-filters"')
      || strpos($next,'hmt-dc-stay-chapter--types') >= strpos($next,'id="hmtstay-filters"')
      || strpos($next,'hmt-dc-stay-chapter--tips') <= strpos($next,'id="hmtfood-list"')
        || (!$scope && strpos($next,'id="hmt-zng-ZNG-039"')===false)) return $content;
    if (strpos($next,'<dl class="hmt-dc-stay-card-details">')!==false) return $content;
    if (preg_match('~{{[\s\S]*?}}~',$next)) return $content;
    return '<!-- hmt-dc-stay-layout-v1 -->'.$next;
}
add_filter('the_content',function($content){return hmt_dc_stay_target()?hmt_dc_stay_rewrite($content):$content;},3501);

/** Route-specific metadata; root page #6984 stays unchanged for the other 20 topics. */
function hmt_dc_stay_meta($type,$original){
    if(!hmt_dc_stay_target())return $original;
    $d=hmt_dc_stay_city_data('zonguldak');
    $s=$d['seo'][$type]??'';
    return is_string($s) && $s!==''?$s:$original;
}
add_filter('rank_math/frontend/title',function($s){return hmt_dc_stay_meta('title',$s);},9999);
add_filter('rank_math/frontend/description',function($s){return hmt_dc_stay_meta('description',$s);},9999);
add_filter('rank_math/opengraph/facebook/og_title',function($s){return hmt_dc_stay_meta('title',$s);},9999);
add_filter('rank_math/opengraph/facebook/og_description',function($s){return hmt_dc_stay_meta('description',$s);},9999);
add_filter('rank_math/opengraph/twitter/title',function($s){return hmt_dc_stay_meta('title',$s);},9999);
add_filter('rank_math/opengraph/twitter/description',function($s){return hmt_dc_stay_meta('description',$s);},9999);

function hmt_dc_stay_cover_id(array $hero, $lang) {
    $scope=hmt_dc_stay_shared_scope();
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $scope?$scope['city']:'zonguldak', 'accommodation', $lang);
    return hmt_dc_media_is_usable($selected) ? $selected : absint($hero['media_id'] ?? 0);
}

function hmt_dc_stay_share_image($initial) {
    $lang = hmt_dc_stay_route_language();
    if ($lang === '') {
        return $initial;
    }
    $data = hmt_dc_stay_city_data('zonguldak');
    $id = hmt_dc_stay_cover_id($data['hero'] ?? array(), $lang);
    $url = $id && wp_attachment_is_image($id) ? wp_get_attachment_image_url($id, 'full') : '';
    $scope=hmt_dc_stay_shared_scope();
    if (!$url && $scope) $url=HMT_Registry::card_url($scope['city'],'accommodation');
    return $url ?: $initial;
}

foreach (array('facebook', 'twitter') as $network) {
    add_filter('rank_math/opengraph/' . $network . '/og_image',static function($s){return hmt_dc_stay_shared_scope()?hmt_dc_stay_share_image($s):$s;},PHP_INT_MAX);
    add_filter('rank_math/opengraph/' . $network . '/image', 'hmt_dc_stay_share_image', 9999);
    add_filter('rank_math/opengraph/' . $network . '/image',static function($s){return hmt_dc_stay_shared_scope()?hmt_dc_stay_share_image($s):$s;},PHP_INT_MAX);
}

add_filter('rank_math/json_ld', static function ($graph) {
    $cover = hmt_dc_stay_share_image('');
    if (!is_array($graph) || $cover === '' || (!hmt_dc_stay_shared_scope() && !function_exists('hmt_g15_canonical'))) {
        return $graph;
    }
    $url = hmt_dc_stay_shared_scope() ? add_query_arg('hmt_konu','accommodation',get_permalink(hmt_dc_stay_page_id())) : hmt_g15_canonical('accommodation');
    foreach ($graph as $key => $node) {
        if (is_array($node) && ($node['url'] ?? '') === $url
            && in_array('WebPage', (array) ($node['@type'] ?? ''), true)) {
            $graph[$key]['primaryImageOfPage'] = array('@type' => 'ImageObject', 'url' => $cover);
        }
    }
    return $graph;
}, 9999);

foreach(array('description','meta_description','seo_description') as $key) {
    add_filter('thinkrank_served_'.$key,function($value,$post_id=0){$page_id=hmt_dc_stay_page_id();return hmt_dc_stay_target() && (int)$post_id===$page_id?hmt_dc_stay_meta('description',$value):$value;},9999,2);
}
foreach(array('title','seo_title') as $key) {
    add_filter('thinkrank_served_'.$key,function($value,$post_id=0){$page_id=hmt_dc_stay_page_id();return hmt_dc_stay_target() && (int)$post_id===$page_id?hmt_dc_stay_meta('title',$value):$value;},9999,2);
}
// Rank Math removes its canonical callback on noindex. Keep the verified staging URL.
add_action('rank_math/head', static function () {
    if ((string) get_option('blog_public') !== '0' || !hmt_dc_stay_target()
        || !($scope = hmt_dc_stay_shared_scope()) || has_action('wp_head', 'rel_canonical') !== false) return;
    global $wp_filter;
    foreach ($wp_filter['rank_math/head']->callbacks as $callbacks) {
        foreach ($callbacks as $entry) {
            $fn = $entry['function'];
            if (is_array($fn) && ($fn[1] ?? '') === 'canonical') return;
        }
    }
    $link = get_permalink($scope['id']);
    if ($link) echo '<link rel="canonical" href="'.esc_url(add_query_arg('hmt_konu', 'accommodation', $link)).'" />'."\n";
}, 19);
add_filter('rank_math/frontend/canonical',function($s){if(!hmt_dc_stay_target())return $s;$page_id=hmt_dc_stay_page_id();return add_query_arg('hmt_konu','accommodation',get_permalink($page_id));},9999);
add_filter('thinkrank_canonical_url',function($s){if(!hmt_dc_stay_target())return $s;$page_id=hmt_dc_stay_page_id();return add_query_arg('hmt_konu','accommodation',get_permalink($page_id));},9999);
add_filter('document_title_parts',function($parts){if(hmt_dc_stay_target())$parts['title']=hmt_dc_stay_meta('title',$parts['title']??'');return $parts;},9999);

/** Replace one café in accommodation banner without editing Directorist or saved banner options. */
function hmt_dc_stay_banner_correct_rows($rows){
    if(hmt_dc_stay_shared_scope() || !hmt_dc_stay_target() || !is_array($rows))return $rows;
    foreach($rows as $i=>$row){if(is_array($row) && absint($row['id']??0)===9157){$rows[$i]['id']=9186;}}
    return $rows;
}
add_filter('option_hmtcb_v13_group_zonguldak_accommodation_bottom','hmt_dc_stay_banner_correct_rows',20);
add_filter('default_option_hmtcb_v13_group_zonguldak_accommodation_bottom',function($default){
    if(hmt_dc_stay_shared_scope() || !hmt_dc_stay_target() || $default!==null)return $default;
    return array_map(static function($id){return array('id'=>$id,'type'=>'curated','verified'=>false,'start'=>'','end'=>'');},array(9175,9176,9186));
},20);

add_action('wp_enqueue_scripts',function(){
    if(hmt_dc_stay_target())wp_enqueue_style('hmt-dc-accommodation-editorial',plugins_url('assets/accommodation-editorial.css',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION.'-stay-shared-1');
    if(hmt_dc_stay_target())wp_enqueue_style('hmt-dc-accommodation-card-parity',plugins_url('assets/accommodation-card-parity.css',HMT_DC_DIR.'hmt-design-center.php'),array('hmt-dc-accommodation-editorial'),HMT_DC_VERSION.'-business-card-parity-2');
},1190);
