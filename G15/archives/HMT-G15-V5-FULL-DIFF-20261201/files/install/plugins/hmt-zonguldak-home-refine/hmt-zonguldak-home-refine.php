<?php
/**
 * Plugin Name: HMT Zonguldak Ana Sayfa — Premium Düzen ve Vitrin
 * Description: Yalnızca test ortamında TR Zonguldak il ana sayfası #6984 için görsel, vitrin, CTA, SSS, banner motifleri ve SEO düzeni. Core, alt konular, işletme verileri ve Tatil Planlayıcı değişmez.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/includes/profile.php';
if (!function_exists('hmth_target')) {
function hmth_target() {
    // G15 home separate work-group; BOTH TR #6984 and EN #6985; no ?hmt_konu; city+lang verified; protected untouched.
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target(array(), null, false) && !hmt_g15_topic(); }
    if (is_admin() || !is_page(6984)) return false;
    if (!empty($_GET['hmt_konu'])) return false;
    return true;
}
}
function hmth_config() {
    $lang = function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
    $en = ($lang === 'en');
    $root = function_exists('hmt_g15_root_url') ? hmt_g15_root_url($lang) : ($en ? home_url('/en/cities/zonguldak/') : home_url('/sehirler/zonguldak/'));
    // no old /hmt-test; use central original verified topic cover (not fabricated); home visual separately verified.
    $image = '';
    if (defined('WP_PLUGIN_DIR')) {
        $cand = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/assets/zonguldak-hmt-original/places.webp';
        $image = is_readable($cand) ? plugins_url('modules/integrated-pilot/assets/zonguldak-hmt-original/places.webp', WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php') : '';
    }
    return array(
        'title' => $en ? 'Zonguldak Travel Guide | Places to Visit, History and Districts' : 'Zonguldak Gezi Rehberi | Gezilecek Yerler, Tarih ve İlçeler',
        'desc'  => $en ? 'Zonguldak travel guide: Black Sea coasts, mining heritage, eight districts, museums, nature routes and local businesses.' : 'Zonguldak gezi rehberi: Karadeniz kıyıları, madencilik mirası, sekiz ilçe, müzeler, doğa rotaları ve yerel işletmelerle şehri keşfedin.',
        'url'   => $root,
        'image' => $image,
        'lang'  => $lang,
    );
}
add_action('wp_enqueue_scripts', function(){
    if (hmth_target()) wp_enqueue_style('hmth-zonguldak-home', plugin_dir_url(__FILE__).'assets/home.css', array(), '1.0.2');
}, 999);
add_filter('rank_math/frontend/title', function($v){ return hmth_target() ? hmth_config()['title'] : $v; }, 999);
add_filter('rank_math/frontend/description', function($v){ return hmth_target() ? hmth_config()['desc'] : $v; }, 999);
add_filter('rank_math/frontend/canonical', function($v){ return hmth_target() ? hmth_config()['url'] : $v; }, 999);
add_filter('pre_get_document_title', function($v){ return hmth_target() ? hmth_config()['title'] : $v; }, 999);
add_action('wp_head',function(){
    if (!hmth_target()) return;
    $c=hmth_config();
    $schema = array('@context'=>'https://schema.org', '@type'=>'CollectionPage', '@id'=>$c['url'].'#city-guide', 'name'=>$c['title'], 'url'=>$c['url'], 'description'=>$c['desc'], 'inLanguage'=>($c['lang']??'tr')==='en'?'en-US':'tr-TR', 'image'=>$c['image'], 'about'=>array('@type'=>'City','name'=>'Zonguldak','containedInPlace'=>array('@type'=>'Country','name'=>'Türkiye')));
    echo '<script id="hmth-home-jsonld" type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>' . "\n";
}, 70);
/** Find one complete HTML element. DOM is not rewritten, so shortcodes, custom scripts and attributes remain intact. */
function hmth_find($html, $tag, $attribute_re) {
    $start_re='~<'.preg_quote($tag,'~').'\b[^>]*'. $attribute_re .'[^>]*>~is';
    if (!preg_match($start_re,$html,$hit,PREG_OFFSET_CAPTURE)) return false;
    $start=$hit[0][1];
    $tail=substr($html,$start);
    if (!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$tail,$tokens,PREG_OFFSET_CAPTURE)) return false;
    $depth=0;
    foreach ($tokens[0] as $token) {
        $depth += (substr($token[0],1,1)==='/') ? -1 : 1;
        if ($depth===0) {
            $end=$start+$token[1]+strlen($token[0]);
            return array('start'=>$start,'end'=>$end,'text'=>substr($html,$start,$end-$start));
        }
    }
    return false;
}
function hmth_css_class($classname) { return 'class=["\'][^"\']*\b'.preg_quote($classname,'~').'\b[^"\']*["\']'; }
function hmth_faq() {
    $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
    if($en){
        $faqs=array(
            array('Where is Zonguldak and what is its licence plate code?','Zonguldak lies on the western Black Sea coast. Its licence plate code is 67; Düzce borders it to the west, Bartın to the east and Karabük to the south.'),
            array('What is Zonguldak known for?','It is known for hard coal and mining heritage. Gökgöl Cave, Ereğli, Filyos and the Devrek baston are also important landmarks.'),
            array('How many districts does Zonguldak have?','Zonguldak has eight districts: Central Zonguldak, Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli and Kozlu.'),
            array('When should I visit Zonguldak?','Summer suits beaches and coastal trips; spring and autumn suit museums and nature walks. Rain is possible throughout the year.')
        );
        $out='<section id="hmth-home-faq" class="hmth-home-faq" aria-labelledby="hmth-faq-heading"><div class="hmth-home-heading"><span class="hmth-home-kicker">ZONGULDAK GUIDE · FAQ</span><h2 id="hmth-faq-heading">Frequently Asked Questions</h2><p>Useful information for a first visit to Zonguldak.</p></div><div class="hmth-faq-grid">';
        foreach($faqs as $a)$out.='<details class="hmth-faq-item"><summary>'.esc_html($a[0]).'<span class="hmth-faq-arrow" aria-hidden="true">+</span></summary><p>'.esc_html($a[1]).'</p></details>';
        return $out.'</div></section>';
    }
    $faqs = array(
        array('Zonguldak nerede, plaka kodu nedir?', 'Zonguldak, Batı Karadeniz kıyısındadır; plaka kodu 67’dir. Batısında Düzce, doğusunda Bartın, güneyinde Karabük bulunur.'),
        array('Zonguldak neyle ünlüdür?', 'Taşkömürü ve madencilik geçmişiyle “kara elmas” şehri olarak bilinir. Gökgöl Mağarası, Karadeniz Ereğli’nin tarihî mirası, Filyos ve Devrek bastonu diğer önemli değerlerindendir.'),
        array('Zonguldak’ın kaç ilçesi var?', 'Zonguldak’ın sekiz ilçesi vardır: Merkez, Karadeniz Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli ve Kozlu. Yukarıdaki ilçe bölümünden her birinin gezi ve ulaşım bilgilerine ulaşabilirsiniz.'),
        array('Zonguldak’a ne zaman gidilir?', 'Deniz ve kıyı gezileri için yaz ayları, müze ve doğa yürüyüşleri için ilkbahar ve sonbahar elverişlidir. Karadeniz’de yağış yıl boyunca görülebilir; yola çıkmadan hava ve ziyaret koşullarını kontrol edin.'),
    );
    $out='<section id="hmth-home-faq" class="hmth-home-faq" aria-labelledby="hmth-faq-heading"><div class="hmth-home-heading"><span class="hmth-home-kicker">ZONGULDAK REHBERİ · MERAK EDİLENLER</span><h2 id="hmth-faq-heading">Zonguldak Hakkında Sık Sorulan Sorular</h2><p>Şehre ilk kez gelenlerin en sık merak ettiği bilgileri bir arada bulabilirsiniz.</p></div><div class="hmth-faq-grid">';
    foreach ($faqs as $a) {
        $out.='<details class="hmth-faq-item"><summary>'.esc_html($a[0]).'<span class="hmth-faq-arrow" aria-hidden="true">+</span></summary><p>'.esc_html($a[1]).'</p></details>';
    }
    return $out.'</div></section>';
}
function hmth_home_transform($html) {
    if (!is_string($html) || strpos($html,'hmtip--motion')===false || strpos($html,'</head>')===false) return $html;
    if (strpos($html,'id="hmth-home-faq"')!==false) return $html;
    $original=$html;
    // Require all unique native elements before modifying anything.
    $gallery=hmth_find($html,'section','id=["\']hmtip-photos["\']');
    $middle=hmth_find($html,'section',hmth_css_class('hmtcb-zone--middle'));
    $bottom=hmth_find($html,'section',hmth_css_class('hmtcb-zone--bottom'));
    $commercial=hmth_find($html,'section',hmth_css_class('hmtmotion__commercial-zones'));
    $needs=hmth_find($html,'nav',hmth_css_class('hmtmotion__needs'));
    $hero=hmth_find($html,'header',hmth_css_class('hmtmotion__cover'));
    $cta=hmth_find($html,'div',hmth_css_class('hmtmotion__businessbanner'));
    $footer=hmth_find($html,'footer',hmth_css_class('hmtmotion__footer'));
    $profile=hmth_find($html,'section','id=["\']hmtip-profile["\']');
    if (!$gallery || !$commercial || !$needs || !$hero || !$cta || !$footer || !$profile) return $original;
    $c=hmth_config();
    $en=($c['lang']??'tr')==='en';
    // Use the visitor-provided complete 5-topic city descriptions rather than old shortened copy.
    $profile_html=$en?hmth_profile_html_en():hmth_profile_html();
    $profile_html=str_replace('/wp-content/uploads/',rtrim(content_url('/uploads'),'/').'/',$profile_html);
    $html=str_replace($profile['text'],$profile_html,$html);
    // Keep the actual native middle-business banner/cards; relocate, never duplicate or fabricate records.
    if ($middle) {
        $middle_html=$middle['text'];
        $middle_html=preg_replace('~<section\b~','<section id="hmtip-home-showcase"', $middle_html,1);
        $html=str_replace($middle['text'],'',$html);
        $html=str_replace($gallery['text'],$middle_html,$html);
    }
    // Remove the entire obsolete editorial block (includes old placeholder ads and affiliate panel).
    $html=str_replace($commercial['text'],'',$html);
    $html=str_replace($needs['text'],'',$html);
    // Retain existing dark-toned business CTA and its URL, adjust copy and spacing only.
    $cta_text=$cta['text'];
    if($en){
        $cta_text=str_replace('Add your hotel, restaurant, tour company or local service to the Hello My Türkiye guide and reach people planning a visit.', 'Add your hotel, restaurant, tour company or local service to Hello My Türkiye and reach visitors planning a Zonguldak trip.', $cta_text);
        $cta_text=preg_replace('~(<div\s+class="hmtmotion__businessbanner"[^>]*>\s*<div>)~i','$1<span class="hmth-cta-kicker">HELLO MY TÜRKİYE · FOR LOCAL BUSINESSES</span>',$cta_text,1);
        $cta_text=preg_replace('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>)[\s\S]*?(</a>)~i','$1Add your business <span aria-hidden="true">→</span>$2',$cta_text,1);
    }else{
        $cta_text=str_replace('Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Zonguldak gezisini planlayan ziyaretçiler sizi de bulsun.', 'Otel, restoran, tur veya yerel hizmet işletmenizi Hello My Türkiye rehberine ekleyin; Zonguldak’ı keşfeden ziyaretçiler size kolayca ulaşsın.', $cta_text);
        $cta_text=preg_replace('~(<div\s+class="hmtmotion__businessbanner"[^>]*>\s*<div>)~i','$1<span class="hmth-cta-kicker">HELLO MY TÜRKİYE · İŞLETMELER İÇİN</span>',$cta_text,1);
        $cta_text=preg_replace('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>)[\s\S]*?(</a>)~i','$1İşletmeni Ücretsiz Ekle <span aria-hidden="true">→</span>$2',$cta_text,1);
    }
    // Add the native business-login action; user still sees the existing free-listing action.
    if (preg_match('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>[\s\S]*?</a>)~i',$cta_text,$ca)) {
       $login_label=$en?'Business Login':'İşletme Girişi';
       $cta_text=str_replace($ca[1],'<div class="hmth-cta-actions">'.$ca[1].'<a class="hmtmotion__button hmth-cta-login" href="'.esc_url(home_url('/sign-in-2/')).'">'.esc_html($login_label).'</a></div>',$cta_text);
    }
    $html=str_replace($cta['text'],$cta_text,$html);
    // Natural, verifiable high-quality Zonguldak harbor photograph. No red transparent overlay.
    $hero_alt=$en?'Zonguldak city centre, harbour and Black Sea coast':'Zonguldak kent merkezi, limanı ve Karadeniz kıyısının gerçek panoraması';
    $hero_html=preg_replace('~<img\b[^>]*>~i','<img src="'.esc_url($c['image']).'" alt="'.esc_attr($hero_alt).'" fetchpriority="high" decoding="async">',$hero['text'],1);
    $hero_html=preg_replace('~(<span\s+class="hmtip__eyebrow">)[^<]*(</span>)~iu',$en?'$1THE CAPITAL OF THE BLACK DIAMOND$2':'$1KARA ELMASIN BAŞKENTİ$2',$hero_html,1);
    $hero_html=preg_replace('~(<div\s+class="hmtmotion__covertext"[^>]*>[\s\S]*?<h2[^>]*>Zonguldak</h2>\s*<p[^>]*>)[\s\S]*?(</p>)~iu',$en?'$1On the Black Sea, Zonguldak combines mining heritage, ancient cities, green valleys and eight districts. Discover the province through its nature, culture and people.$2':'$1Karadeniz’in kıyısında taşkömürünün mirası, antik kentler, yeşil vadiler ve sekiz ilçede yaşanan bir şehir. Zonguldak’ı doğası, kültürü ve insanıyla keşfedin.$2',$hero_html,1);
    $html=str_replace($hero['text'],$hero_html,$html);
    // Keep 15 topic cards, routes and eight native districts intact; move the existing bottom banner to last position.
    if ($bottom) {
        $html=str_replace($bottom['text'],'',$html);
    }
    if (!preg_match('~<footer\s+class=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\']~i',$html,$footerMatch,PREG_OFFSET_CAPTURE)) return $original;
    $at=$footerMatch[0][1];
    $html=substr($html,0,$at)."\n".hmth_faq()."\n".($bottom?$bottom['text']:'')."\n".substr($html,$at);
    if ($middle) {
        $html=str_replace('/sehirler/zonguldak/#hmtip-services','#hmtip-home-showcase',$html);
        $html=str_replace('/en/cities/zonguldak/#hmtip-services','#hmtip-home-showcase',$html);
    }
    // Dedicated body scope makes CSS powerless on English Zonguldak or other topic pages.
    $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmth-home-live"',$html,1,$count);
    if (!$count) return $original;
    // Ensure server-rendered SEO metadata is coherent with the actual province root URL.
    $split=stripos($html,'</head>');
    $head=substr($html,0,$split);$tail=substr($html,$split);
    $names=array('description','og:description','twitter:description','og:title','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
    $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($names){return preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)&&in_array(strtolower($a[1]),$names,true)?'':$m[0];},$head);
    $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
    $meta=array('<meta name="description" content="'.esc_attr($c['desc']).'">','<meta property="og:title" content="'.esc_attr($c['title']).'">','<meta property="og:description" content="'.esc_attr($c['desc']).'">','<meta property="og:url" content="'.esc_url($c['url']).'">','<meta property="og:image" content="'.esc_url($c['image']).'">','<meta property="og:image:alt" content="'.esc_attr($hero_alt).'">','<meta name="twitter:card" content="summary_large_image">','<meta name="twitter:title" content="'.esc_attr($c['title']).'">','<meta name="twitter:description" content="'.esc_attr($c['desc']).'">','<meta name="twitter:image" content="'.esc_url($c['image']).'">','<link rel="canonical" href="'.esc_url($c['url']).'">');
    return $head."\n".implode("\n",$meta)."\n".$tail;
}
add_action('template_redirect',function(){if (hmth_target()) ob_start('hmth_home_transform');},0);
