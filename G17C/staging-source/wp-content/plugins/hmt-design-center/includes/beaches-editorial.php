<?php
/** Zonguldak beaches editorial — one topic route, existing banners and Core navigation kept intact. */
if (!defined('ABSPATH')) { exit; }

function hmt_dc_beaches_target() {
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('beaches'); }
    return function_exists('hmt_dc_enabled') && hmt_dc_enabled() && !is_admin()
        && function_exists('is_page') && is_page(6984)
        && isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])
        && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'beaches';
}
function hmt_dc_beaches_data($province = 'zonguldak') {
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
function hmt_dc_beaches_card_image($c,$fallback_alt,$eager=false){
    if(!empty($c['image_file'])){
        $url=hmt_dc_beaches_asset_url($c['image_file'],'beaches-real');
        if($url) return hmt_dc_beaches_img($url,$c['image_context']??$fallback_alt,$eager);
    }
    return hmt_dc_beaches_img($c['image_id']??0,$c['image_context']??$fallback_alt,$eager);
}
function hmt_dc_beaches_kicker($txt) {return '<span class="hmt-beach-kicker">'.esc_html($txt).'</span>';}
function hmt_dc_beaches_heading($title,$eyebrow,$motif,$level='h2') {
    $motif=sanitize_html_class($motif);
    return '<div class="hmt-beach-heading hmt-beach-heading--'.$motif.'" data-beach-motif="'.$motif.'"><span class="hmt-beach-heading-art" aria-hidden="true"></span><div>'.hmt_dc_beaches_kicker($eyebrow).'<'.$level.'>'.esc_html($title).'</'.$level.'></div></div>';
}
/** Compact facts never fabricate a negative: — means not established, not "no". */
function hmt_dc_beaches_facts($c){
    $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
    $facts=array(
        ($en?'Surface':'Zemin')=>$c['surface']??'—',
        ($en?'Admission':'Giriş')=>$c['admission']??'—',
        ($en?'Shower':'Duş')=>($c['shower']??'—')==='yes'?($en?'✓ Available':'✓ Var'):'—',
        'WC'=>($c['wc']??'—')==='yes'?($en?'✓ Available':'✓ Var'):'—',
        ($en?'Parking':'Otopark')=>($en?array('yes'=>'✓ Available','limited'=>'Limited','coast'=>'Near coast','road'=>'Roadside','—'=>'—'):array('yes'=>'✓ Var','limited'=>'Yakında · sınırlı','coast'=>'Sahil çevresi','road'=>'Yol çevresi','—'=>'—'))[$c['parking']??'—']??'—',
        ($en?'Blue Flag':'Mavi Bayrak')=>($c['blue']??'—')==='yes'?'✓ 2026':'—'
    );
    $html='<div class="hmt-beach-facts" aria-label="'.esc_attr($en?'Practical beach information':'Plajın pratik bilgileri').'">';
    foreach($facts as $label=>$value) $html.='<span class="hmt-beach-fact"><strong>'.esc_html($label).'</strong><span>'.esc_html($value).'</span></span>';
    return $html.'</div>';
}
function hmt_dc_beaches_place_card($c,$index) {
    $title=(string)($c['title']??'');if ($title==='') return '';
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $id='hmt-beach-card-'.sanitize_title($title);
    $style=in_array($c['style']??'',array('fan','tilt','spread'),true)?$c['style']:'fan';
    $out='<article class="hmt-beach-place hmt-beach-place--'.esc_attr($style).'" id="'.esc_attr($id).'" data-beach-motif="'.esc_attr(sanitize_html_class($c['motif']??'wave')).'">';
    $photo=hmt_dc_beaches_card_image($c,$title);
    if($photo!=='') {
        $out.='<div class="hmt-beach-photo-wrap"><button type="button" class="hmt-beach-photo-deck" aria-label="'.esc_attr($en?'Animate photo of '.$title:$title.' fotoğrafını hareketlendir').'" aria-pressed="false">'
            .'<span class="hmt-beach-deck-back hmt-beach-deck-back--one" aria-hidden="true"></span>'
            .'<span class="hmt-beach-deck-back hmt-beach-deck-back--two" aria-hidden="true"></span>'
            .'<span class="hmt-beach-image-frame">'.$photo.'</span></button>'
            .'<span class="hmt-beach-img-motif" aria-hidden="true"></span>'
            .'</div>';
    }
    $q=rawurlencode($title.', '.($c['district']??'Zonguldak').', Zonguldak, Türkiye');
    $out.='<div class="hmt-beach-place-body">';
    if(!empty($c['photo_verified'])&&!empty($c['credit_url'])&&!empty($c['credit_line'])) {
        $out.='<a class="hmt-beach-credit" href="'.esc_url($c['credit_url']).'" target="_blank" rel="noopener noreferrer">'.($en?'Photo: ':'Fotoğraf: ').esc_html($c['credit_line']).' ↗</a>';
    }
    $out.=hmt_dc_beaches_kicker($c['kicker']??($en?'EXPLORE THE COAST':'SAHİLİ KEŞFET'))
        .'<h3>'.esc_html($title).'</h3><p class="hmt-beach-area">'.esc_html($c['district']??'Zonguldak').'</p>'
        .'<p class="hmt-beach-text">'.esc_html($c['description']??'').'</p>';
    $out.=hmt_dc_beaches_facts($c);
    $transit=(array)($c['transport_links']??array());
    $hasTrain=false;
    foreach($transit as $operator){if(($operator['type']??'')==='train')$hasTrain=true;}
    if(!empty($c['public_transport']))$out.='<p class="hmt-beach-access"><span aria-hidden="true">'.($hasTrain?'🚆':'🚌').'</span> '.esc_html($c['public_transport']).'</p>';
    $out.='<div class="hmt-beach-card-actions"><a class="hmt-beach-direction" href="https://www.google.com/maps/search/?api=1&amp;query='.$q.'" target="_blank" rel="noopener noreferrer">'.($en?'Directions on map':'Haritada yol tarifi').' <span aria-hidden="true">↗</span></a>';
    foreach($transit as $operator){
        if(empty($operator['url'])||empty($operator['label'])||!in_array(($operator['type']??''),array('train','bus'),true))continue;
        $emoji=$operator['type']==='train'?'🚆':'🚌';
        $out.='<a class="hmt-beach-transit-link" href="'.esc_url($operator['url']).'" target="_blank" rel="noopener noreferrer" aria-label="'.esc_attr($en?$operator['label'].' official website opens in a new tab':$operator['label'].' resmî sitesi yeni sekmede açılır').'"><span aria-hidden="true">'.$emoji.'</span> '.esc_html($operator['label']).' <span aria-hidden="true">↗</span></a>';
    }
    $out.='</div></div></article>';
    return $out;
}
function hmt_dc_beaches_grid($cards,$cls='') {
    $out='<div class="hmt-beach-place-grid '.esc_attr($cls).'">';
    foreach((array)$cards as $i=>$card) $out.=hmt_dc_beaches_place_card($card,$i);
    return $out.'</div>';
}
function hmt_dc_beaches_intro($d) {
    $intro=$d['intro'];
    $out='<!-- hmt-beaches-editorial-v1 --><div class="hmt-dc-beaches hmt-dc-beaches--intro" id="hmt-dc-beaches-start">';
    $out.='<section class="hmt-beach-intro" aria-labelledby="hmt-beach-intro-title">'
       .hmt_dc_beaches_heading($intro['title'],$intro['eyebrow'],'wave')
       .'<p class="hmt-beach-lead">'.esc_html($intro['lead']).'</p></section>';
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $out.=hmt_dc_beaches_heading($en?'Take a Closer Look at the Coast':'Kıyıya Yakından Bakın',$en?'THREE DIFFERENT SIDES OF THE SEA':'DENİZİN ÜÇ FARKLI YÜZÜ','shell');
    $out.=hmt_dc_beaches_grid($d['featured']);
    $out.='</div>';
    return $out;
}
/** More places and quick comparison use the same card renderer, not separate per-plaj markup. */
function hmt_dc_beaches_additional($d){
    if(empty($d['additional']['cards']))return '';
    $x=$d['additional'];
    return '<section class="hmt-beach-additional">'.hmt_dc_beaches_heading($x['title'],$x['eyebrow'],'shell')
        .'<p class="hmt-beach-lead">'.esc_html($x['lead']).'</p>'
        .hmt_dc_beaches_grid($x['cards'],'hmt-beach-place-grid--additional').'</section>';
}
function hmt_dc_beaches_comparison($d){
    if(empty($d['comparison']))return '';
    $c=$d['comparison'];
    $cards=array_merge((array)($d['featured']??array()),(array)($d['more']??array()),(array)($d['additional']['cards']??array()));
    $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
    $h='<section class="hmt-beach-compare">'.hmt_dc_beaches_heading($c['title'],$c['kicker'],'compass');
    $h.='<p class="hmt-beach-lead">'.esc_html($c['intro']).'</p><div class="hmt-beach-table-wrap" tabindex="0" aria-label="'.esc_attr($en?'Scroll horizontally to compare beaches':'Plaj karşılaştırmasını yatay kaydırarak görüntüleyin').'">';
    $h.=$en
      ?'<table class="hmt-beach-table"><thead><tr><th scope="col">Beach / Coast</th><th scope="col">District</th><th scope="col">Surface</th><th scope="col">Admission</th><th scope="col">WC / Shower</th><th scope="col">Parking</th><th scope="col">Blue Flag</th></tr></thead><tbody>'
      :'<table class="hmt-beach-table"><thead><tr><th scope="col">Plaj / Sahil</th><th scope="col">İlçe</th><th scope="col">Zemin</th><th scope="col">Giriş</th><th scope="col">WC / Duş</th><th scope="col">Otopark</th><th scope="col">Mavi Bayrak</th></tr></thead><tbody>';
    foreach($cards as $c){
        $wc=($c['wc']??'')==='yes'?'✓':'—';$shower=($c['shower']??'')==='yes'?'✓':'—';
        $blue=($c['blue']??'')==='yes'?'✓ 2026':'—';
        $parking=$en
            ?array('yes'=>'✓ Available','limited'=>'Limited','coast'=>'Nearby','road'=>'Roadside','—'=>'—')[$c['parking']??'—']??'—'
            :array('yes'=>'✓ Var','limited'=>'Sınırlı','coast'=>'Çevrede','road'=>'Yol kenarı','—'=>'—')[$c['parking']??'—']??'—';
        $h.='<tr><th scope="row"><a href="#hmt-beach-card-'.esc_attr(sanitize_title($c['title'])).'">'.esc_html($c['title']).'</a></th>';
        foreach(array($c['district']??'—',$c['surface']??'—',$c['admission']??'—',$wc.' / '.$shower,$parking,$blue) as $value)$h.='<td>'.esc_html($value).'</td>';
        $h.='</tr>';
    }
    return $h.'</tbody></table></div></section>';
}
function hmt_dc_beaches_lake($d){
    if(empty($d['lake']))return '';
    $lake=$d['lake'];
    $visual=hmt_dc_beaches_card_image($lake,'Kızılcapınar Baraj Gölü');
    if($visual==='')$visual='<div class="hmt-beach-lake-art" aria-hidden="true"><span>'.(function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en'?'NATURE AND SCENERY':'DOĞA VE MANZARA').'</span></div>';
    $note=trim((string)($lake['image_note']??''));
    $note_html='';
    if($note!==''){
        $note_html='<span class="hmt-beach-lake-archive">'.esc_html($note);
        if(!empty($lake['credit_url']) && !empty($lake['credit_line'])) $note_html.=' <a href="'.esc_url($lake['credit_url']).'" target="_blank" rel="noopener noreferrer">'.(function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en'?'Photo: ':'Fotoğraf: ').esc_html($lake['credit_line']).' ↗</a>';
        $note_html.='</span>';
    }
    return '<aside class="hmt-beach-lake"><div class="hmt-beach-lake-image">'.$visual.'</div><div class="hmt-beach-lake-copy"><span class="hmt-beach-lake-sprig" aria-hidden="true"></span>'.hmt_dc_beaches_kicker($lake['kicker']).'<h3>'.esc_html($lake['title']).'</h3><p>'.esc_html($lake['description']).'</p>'.$note_html.'</div></aside>';
}
function hmt_dc_beaches_food_and_transport($d){
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $base=function_exists('hmt_g15_root_url')?hmt_g15_root_url($en?'en':'tr'):get_permalink(6984);
    $food=$d['food']??array();$transport=$d['transport']??array();$h='';
    if($food){
        $h.='<section class="hmt-beach-food">'.hmt_dc_beaches_heading($food['title'],$food['kicker'],'sun').'<p class="hmt-beach-lead">'.esc_html($food['lead']).'</p><div class="hmt-beach-info-grid">';
        foreach($food['items'] as $i=>$x)$h.='<article class="hmt-beach-info-card"><span class="hmt-beach-info-icon" aria-hidden="true">'.esc_html(array('🐟','🥙','☕')[$i%3]).'</span><h3>'.esc_html($x['title']).'</h3><p>'.esc_html($x['description']).'</p></article>';
        $h.='</div><div class="hmt-beach-actions"><a href="'.esc_url(add_query_arg('hmt_konu','restaurants',$base)).'" class="hmt-beach-link-btn">'.($en?'Explore Zonguldak restaurants':'Zonguldak Restoranlarını Keşfet').' ↗</a></div></section>';
    }
    if($transport){
        $h.='<section class="hmt-beach-transport">'.hmt_dc_beaches_heading($transport['title'],$transport['kicker'],'route').'<p class="hmt-beach-lead">'.esc_html($transport['lead']).'</p><div class="hmt-beach-info-grid">';
        foreach($transport['items'] as $i=>$x)$h.='<article class="hmt-beach-info-card"><span class="hmt-beach-info-icon" aria-hidden="true">'.esc_html(array('🚌','🚆','🚗')[$i%3]).'</span><h3>'.esc_html($x['title']).'</h3><p>'.esc_html($x['description']).'</p></article>';
        $h.='</div><div class="hmt-beach-actions">'
        .'<a href="'.esc_url(add_query_arg('hmt_konu','transport',$base)).'" class="hmt-beach-link-btn">'.($en?'Zonguldak transport guide':'Zonguldak Ulaşım Rehberi').' ↗</a>'
        .'<a href="https://www.zonguldak.bel.tr/otobus-saatleri" target="_blank" rel="noopener noreferrer" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.($en?'Municipal bus information':'Belediye Otobüs Bilgileri').' ↗</a>'
        .'<a href="https://ebilet.tcddtasimacilik.gov.tr/" target="_blank" rel="noopener noreferrer" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.($en?'TCDD train services':'TCDD Tren Seferleri').' ↗</a>'
        .'<a href="'.esc_url(add_query_arg('hmt_konu','transport',$base)).'" class="hmt-beach-link-btn hmt-beach-link-btn--light">'.($en?'Taxi and transfer':'Taksi ve Transfer').' ↗</a>'
        .'</div></section>';
    }
    return $h;
}
function hmt_dc_beaches_body($d) {
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $out='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide" id="hmtip-topic-guide" lang="'.($en?'en':'tr').'" aria-label="'.esc_attr($en?'Zonguldak coast and beaches guide':'Zonguldak Deniz ve Plajlar gezi rehberi').'">';
    $out.=hmt_dc_beaches_heading($en?'Continue Along the Coast':'Deniz Kıyısı Boyunca Devam Edin',$en?'DISCOVER ANOTHER SHORE':'YENİ BİR SAHİLE UĞRAYIN','compass');
    $out.='<p class="hmt-beach-lead">'.esc_html($en?'Watch the sunset at one shore and take a long walk at another. Zonguldak’s coastline offers different moods within the same trip; do not limit your route to a single beach.':'Bir kıyıda gün batımını izlemek, başka birinde uzun yürüyüşe çıkmak… Zonguldak’ın sahil çizgisi, aynı seyahate farklı duygular sığdırır. Yolunuzu tek bir plajla sınırlamayın.').'</p>';
    $out.=hmt_dc_beaches_grid($d['more'],'hmt-beach-place-grid--more');
    $out.=hmt_dc_beaches_additional($d);
    $out.=hmt_dc_beaches_comparison($d);
    $out.=hmt_dc_beaches_lake($d);
    $out.='<section class="hmt-beach-stories" aria-labelledby="hmt-beach-stories-title">'
        .hmt_dc_beaches_heading($en?'Good Times by the Sea':'Denizle Geçirilecek Güzel Zamanlar',$en?'SEE THE COAST THIS WAY, TOO':'KIYIYA BİR DE BÖYLE BAKIN','sun')
        .'<div class="hmt-beach-stories-grid">';
    foreach((array)$d['stories'] as $i=>$s) {
        $motif=sanitize_html_class($s['motif']??'wave');
        $out.='<article class="hmt-beach-story" data-beach-motif="'.esc_attr($motif).'">'
            .'<button type="button" class="hmt-beach-story-media" aria-pressed="false" aria-label="'.esc_attr($en?'Animate photo of '.$s['title']:$s['title'].' fotoğrafını hareketlendir').'">'.hmt_dc_beaches_card_image($s,$s['title']).'</button>'
            .'<div class="hmt-beach-story-body"><span class="hmt-beach-story-stamp" aria-hidden="true"></span>'
            .hmt_dc_beaches_kicker($s['kicker']??($en?'COASTAL GUIDE':'KIYI REHBERİ'))
            .'<h3>'.esc_html($s['title']).'</h3><p>'.esc_html($s['lead']).'</p><p>'.esc_html($s['body']).'</p></div></article>';
    }
    $out.='</div></section>';
    $route=$d['route'];
    $out.='<section class="hmt-beach-routes">'.hmt_dc_beaches_heading($route['title'],$route['kicker'],'route').'<div class="hmt-beach-route-grid">';
    foreach((array)$route['plans'] as $i=>$p) {
        $out.='<article class="hmt-beach-route"><span class="hmt-beach-route-index">'.esc_html($p['badge']).' · 0'.($i+1).'</span>'
            .'<h3>'.esc_html($p['title']).'</h3><p>'.esc_html($p['description']).'</p></article>';
    }
    $out.='</div></section>';
    $out.=hmt_dc_beaches_food_and_transport($d);
    $s=$d['safety'];
    $out.='<section class="hmt-beach-safety">'.hmt_dc_beaches_heading($s['title'],$s['kicker'],'wave')
        .'<p class="hmt-beach-lead">'.esc_html($s['lead']).'</p><div class="hmt-beach-safety-grid">';
    foreach((array)$s['tips'] as $i=>$tip) $out.='<p><span aria-hidden="true">'.($i+1).'</span>'.esc_html($tip).'</p>';
    $out.='</div><a href="'.esc_url($s['url']).'" rel="noopener noreferrer" target="_blank" class="hmt-beach-official">'.esc_html($s['cta']).' <span aria-hidden="true">↗</span></a></section>';
    $out.='<section class="hmt-beach-faq">'.hmt_dc_beaches_heading($en?'Frequently Asked Questions About Zonguldak Beaches':'Zonguldak Plajları Hakkında Merak Edilenler',$en?'QUICK QUESTIONS, USEFUL ANSWERS':'KÜÇÜK SORULAR, İŞE YARAYAN YANITLAR','shell');
    foreach((array)$d['faq'] as $qa) $out.='<details><summary>'.esc_html($qa['q']).'</summary><p>'.esc_html($qa['a']).'</p></details>';
    $out.='</section>';
    return $out.'</section>';
}
function hmt_dc_beaches_rewrite($content) {
    if (!hmt_dc_beaches_target() || !is_string($content) || strpos($content,'<!-- hmt-beaches-editorial-v1 -->')!==false) return $content;
    $d=hmt_dc_beaches_data();
    if (!$d || empty($d['hero']) || empty($d['featured']) || empty($d['more'])) return $content;
    $heroToken='<header class="hmtip__hero hmtmotion__cover">';
    $guideToken='<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    if(substr_count($content,$heroToken)!==1 || substr_count($content,$guideToken)!==1) return $content;
    $heroAt=strpos($content,$heroToken);$head=hmt_dc_beaches_balanced($content,$heroAt,'header');
    $guideAt=strpos($content,$guideToken);$guide=hmt_dc_beaches_balanced($content,$guideAt,'section');
    $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
    $guide_term=$en?'Beaches':'Deniz';
    if (!$head || !$guide || $heroAt>=$guideAt || strpos($guide,$guide_term)===false) return $content;
    $newHead=str_replace($heroToken,'<header class="hmtip__hero hmtmotion__cover hmt-dc-beach-hero">',$head);
    $h2count=0;
    $hero_heading_pattern=$en?'~<h2>Beaches</h2>~u':'~<h2>Deniz\s*(?:&amp;|&)\s*Plajlar</h2>~u';
    $newHead=preg_replace($hero_heading_pattern,hmt_dc_beaches_kicker($d['hero']['eyebrow']).'<h2>'.esc_html($d['hero']['heading']).'</h2>',$newHead,1,$h2count);
    if($h2count!==1) return $content;
    $newHead=preg_replace('~(<h2>'.preg_quote(esc_html($d['hero']['heading']),'~').'</h2>)\s*<p>.*?</p>~su', '$1<p>'.esc_html($d['hero']['description']).'</p>',$newHead,1);
    // Change only the existing hero's photograph; every other image stays untouched.
    $hero_alt=hmt_g15_lang()==='en'
        ?'Green cliffs and a sea view along the Black Sea coast of Zonguldak'
        :'Zonguldak Karadeniz kıyısında yemyeşil kayalıklar ve deniz manzarası';
    // The homepage card and this hero must resolve the SAME central cover source;
    // a separate 'large' call produced a different WP size of the same photo.
    $central_hero = class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City','topic_hero_url'))
        ? HMT_IP_Motion_City::topic_hero_url('zonguldak','beaches',hmt_g15_lang(),'') : '';
    $photo = is_string($central_hero) && $central_hero !== ''
        ? '<img src="'.esc_url($central_hero).'" class="hmt-beach-photo" alt="'.esc_attr($hero_alt).'" decoding="async" loading="eager" fetchpriority="high">'
        : hmt_dc_beaches_img($d['hero']['image_id'],$hero_alt,true);
    if($photo==='')return $content;
    $newHead=preg_replace('~<img\b[^>]*>~u',$photo,$newHead,1,$imgcount);
    if($imgcount!==1)return $content;
    $newHead=preg_replace('~(<a\s+class="hmtmotion__button"[^>]*>).*?(</a>)~su', '$1'.esc_html($d['hero']['cta']).' <span aria-hidden="true">↓</span>$2',$newHead,1);
    $newGuide=hmt_dc_beaches_body($d);
    $newIntro=hmt_dc_beaches_intro($d);
    // The unchanged Core banners stay in their own positions: the top banner now
    // naturally falls between the beach opening and the longer beach guide.
    $new=substr_replace($content,$newGuide,$guideAt,strlen($guide));
    $new=substr_replace($new,$newHead.$newIntro,$heroAt,strlen($head));
    // No touching the 21-topic hub, the 8 district buttons or the banner shortcodes.
    if (strpos($new,'id="hmtip-district-guide"')===false) return $content;
    return $new;
}
add_filter('the_content',function($content){return hmt_dc_beaches_rewrite($content);},3503);
function hmt_dc_beaches_seo($key,$old) {
    if (!hmt_dc_beaches_target()) return $old;
    $d=hmt_dc_beaches_data();
    return !empty($d['seo'][$key]) ? $d['seo'][$key] : $old;
}
add_filter('rank_math/frontend/title',function($old){return hmt_dc_beaches_seo('title',$old);},9999);
add_filter('rank_math/frontend/description',function($old){return hmt_dc_beaches_seo('description',$old);},9999);
add_filter('rank_math/opengraph/facebook/og_title',function($s){return hmt_dc_beaches_seo('title',$s);},9999);
add_filter('rank_math/opengraph/facebook/og_description',function($s){return hmt_dc_beaches_seo('description',$s);},9999);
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
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'beaches', hmt_g15_lang());
    $id = hmt_dc_media_is_usable($selected) ? $selected : (int) ($data['hero']['image_id'] ?? 0);
    return wp_get_attachment_image_url($id, 'full');
}

function hmt_dc_beaches_canonical($old) {return hmt_dc_beaches_target()?hmt_g15_canonical('beaches'):$old;}
add_filter('thinkrank_canonical_url','hmt_dc_beaches_canonical',9999);
add_filter('rank_math/frontend/canonical','hmt_dc_beaches_canonical',9999);
add_filter('document_title_parts',function($parts){if(hmt_dc_beaches_target())$parts['title']=hmt_dc_beaches_seo('title',$parts['title']??'');return $parts;},9999);
foreach(array('facebook','twitter') as $network) add_filter('rank_math/opengraph/'.$network.'/image',function($original){
    if(!hmt_dc_beaches_target())return $original;
    $d=hmt_dc_beaches_data();$url=hmt_dc_beaches_social_cover_url($d);
    return $url ? $url : $original;
},9999);
add_action('wp_head',function(){
    if(!hmt_dc_beaches_target())return;
    $d=hmt_dc_beaches_data();$url=hmt_dc_beaches_social_cover_url($d);
    if(!$url)return;
    if (!class_exists('HMT_Registry_Zonguldak_En_Images')
        || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('facebook')) {
        echo '<meta property="og:image" content="'.esc_url($url).'">' . "\n";
        echo '<meta property="og:image:secure_url" content="'.esc_url($url).'">' . "\n";
    }
    if (!class_exists('HMT_Registry_Zonguldak_En_Images')
        || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('twitter')) {
        echo '<meta name="twitter:image" content="'.esc_url($url).'">' . "\n";
    }
    $items=[];
    foreach(array_merge($d['featured'],$d['more'],$d['additional']['cards']??array()) as $i=>$card) $items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$card['title']);
    $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$d['seo']['title'],'description'=>$d['seo']['description'],'url'=>hmt_g15_canonical('beaches'),'image'=>$url,'inLanguage'=>hmt_g15_lang()==='en'?'en':'tr-TR','about'=>array('@type'=>'Place','name'=>'Zonguldak, Türkiye'),'mainEntity'=>array('@type'=>'ItemList','itemListElement'=>$items));
    echo '<script type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP).'</script>' . "\n";
},99);
add_action('wp_enqueue_scripts',function(){
    if(!hmt_dc_beaches_target())return;
    wp_enqueue_style('hmt-dc-beaches-editorial',plugins_url('assets/beaches-editorial.css',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION.'-cover-1');
    wp_enqueue_script('hmt-dc-beaches-deck',plugins_url('assets/beaches-photo-deck.js',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION,true);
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
    $ids=array(9158,9186,9173); // food, Filyos lodging, Ereğli lodging
    foreach($ids as $i=>$id){
        if(isset($rows[$i]) && is_array($rows[$i]))$rows[$i]['id']=$id;
    }
    return $rows;
}
add_filter('option_hmtcb_v13_group_zonguldak_beaches_bottom','hmt_dc_beaches_banner_bottom',20);
add_filter('default_option_hmtcb_v13_group_zonguldak_beaches_bottom',function($default){
    if(!hmt_dc_beaches_target() || $default!==null)return $default;
    return array_map(static function($id){return array('id'=>$id,'type'=>'curated','verified'=>false,'start'=>'','end'=>'');},array(9158,9186,9173));
},20);
