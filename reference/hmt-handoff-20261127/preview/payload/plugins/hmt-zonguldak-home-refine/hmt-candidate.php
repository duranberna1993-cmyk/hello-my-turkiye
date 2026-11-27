<?php
/**
 * Description: Yalnızca test ortamında TR/EN Zonguldak il ana sayfaları #6984/#6985 için görsel, vitrin, CTA, SSS, banner motifleri ve SEO düzeni. Core, alt konular, işletme verileri ve Tatil Planlayıcı değişmez.
 * Version: 1.0.3
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/includes/profile-preview.php';
function hmth_language() {
    if (is_admin() || is_preview() || array_key_exists('hmt_konu', $_GET)
        || rtrim((string) get_option('home'), '/') !== 'https://hellomyturkiye.com/hmt-test') {
        return '';
    }
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path === '/hmt-test/sehirler/zonguldak/' && is_page(6984)) {
        return 'tr';
    }
    if ($path === '/hmt-test/en/cities/zonguldak/' && is_page(6985)
        && function_exists('pll_get_post') && function_exists('pll_get_post_language')
        && (int) pll_get_post(6984, 'en') === 6985 && (int) pll_get_post(6985, 'tr') === 6984
        && pll_get_post_language(6985, 'slug') === 'en') {
        return 'en';
    }
    return '';
}
function hmth_target() {
    return hmth_language() !== '';
}
function hmth_config() {
    $en = hmth_language() === 'en';
    return array(
        'title' => $en ? 'Zonguldak Travel Guide | Places to Visit and Districts' : 'Zonguldak Gezi Rehberi | Gezilecek Yerler, Tarih ve İlçeler',
        'desc'  => $en ? 'Discover Zonguldak on Türkiye’s Black Sea coast. Explore its eight districts, mining heritage, museums, nature trails and local businesses.' : 'Zonguldak gezi rehberi: Karadeniz kıyıları, madencilik mirası, sekiz ilçe, müzeler, doğa rotaları ve yerel işletmelerle şehri keşfedin.',
        'url'   => get_permalink($en ? 6985 : 6984),
        'image' => home_url('/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg'),
        'alt'   => $en ? 'Zonguldak city centre, harbour and Black Sea coast' : 'Zonguldak kent merkezi, liman ve Karadeniz kıyısı',
    );
}
function hmth_login_url($lang) {
    $login = get_page_by_path('sign-in-2', OBJECT, 'page');
    if (!$login || $login->post_status !== 'publish' || !empty($login->post_password)) {
        return '';
    }
    if ($lang === 'en' && function_exists('pll_get_post') && function_exists('pll_get_post_language')) {
        $id = (int) pll_get_post($login->ID, 'en');
        $translated = $id ? get_post($id) : null;
        if ($translated && $translated->post_status === 'publish' && empty($translated->post_password)
            && pll_get_post_language($id, 'slug') === 'en') {
            $login = $translated;
        }
    }
    $url = get_permalink($login->ID);
    return is_string($url) && strpos($url, 'https://hellomyturkiye.com/hmt-test/') === 0 ? $url : '';
}
add_action('wp_enqueue_scripts', function(){
    if (hmth_target()) wp_enqueue_style('hmth-zonguldak-home', plugin_dir_url(__FILE__).'assets/hmth-home-preview.css', array(), '1.0.3');
}, 999);
add_filter('rank_math/frontend/title', function($v){ return hmth_language() === 'tr' ? hmth_config()['title'] : $v; }, 999);
add_filter('rank_math/frontend/description', function($v){ return hmth_language() === 'tr' ? hmth_config()['desc'] : $v; }, 999);
add_filter('rank_math/frontend/canonical', function($v){ return hmth_language() === 'tr' ? hmth_config()['url'] : $v; }, 999);
add_filter('pre_get_document_title', function($v){ return hmth_language() === 'tr' ? hmth_config()['title'] : $v; }, 999);
add_action('wp_head',function(){
    if (hmth_language() !== 'tr') return;
    $c=hmth_config();
    $schema = array('@context'=>'https://schema.org', '@type'=>'CollectionPage', '@id'=>$c['url'].'#city-guide', 'name'=>$c['title'], 'url'=>$c['url'], 'description'=>$c['desc'], 'inLanguage'=>'tr-TR', 'image'=>$c['image'], 'about'=>array('@type'=>'City','name'=>'Zonguldak','containedInPlace'=>array('@type'=>'Country','name'=>'Türkiye')));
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
function hmth_faq($lang) {
    $en = $lang === 'en';
    $faqs = $en ? array(
        array('Where is Zonguldak?', 'Zonguldak is on Türkiye’s western Black Sea coast, between Düzce and Bartın, with Karabük to the south. Its vehicle registration code is 67.'),
        array('What is Zonguldak known for?', 'Its hard coal and mining heritage earned it the nickname “the capital of black diamonds”. The province is also home to Gökgöl Cave, the heritage of Karadeniz Ereğli and Filyos, and the traditional Devrek walking stick.'),
        array('How many districts are there?', 'There are eight: Merkez, Karadeniz Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli and Kozlu. Use the district guide above for local information and directions.'),
        array('When should I visit?', 'Summer suits beach and coastal visits. Spring and autumn are good for museums and walks. Rain is possible year-round, so check the weather and opening conditions before you leave.'),
    ) : array(
        array('Zonguldak nerede, plaka kodu nedir?', 'Zonguldak, Batı Karadeniz kıyısındadır; plaka kodu 67’dir. Batısında Düzce, doğusunda Bartın, güneyinde Karabük bulunur.'),
        array('Zonguldak neyle ünlüdür?', 'Taşkömürü ve madencilik geçmişiyle “kara elmas” şehri olarak bilinir. Gökgöl Mağarası, Karadeniz Ereğli’nin tarihî mirası, Filyos ve Devrek bastonu diğer önemli değerlerindendir.'),
        array('Zonguldak’ın kaç ilçesi var?', 'Zonguldak’ın sekiz ilçesi vardır: Merkez, Karadeniz Ereğli, Çaycuma, Alaplı, Devrek, Gökçebey, Kilimli ve Kozlu. Yukarıdaki ilçe bölümünden her birinin gezi ve ulaşım bilgilerine ulaşabilirsiniz.'),
        array('Zonguldak’a ne zaman gidilir?', 'Deniz ve kıyı gezileri için yaz ayları, müze ve doğa yürüyüşleri için ilkbahar ve sonbahar elverişlidir. Karadeniz’de yağış yıl boyunca görülebilir; yola çıkmadan hava ve ziyaret koşullarını kontrol edin.'),
    );
    $out='<section id="hmth-home-faq" class="hmth-home-faq" aria-labelledby="hmth-faq-heading"><div class="hmth-home-heading"><span class="hmth-home-kicker">'
        .esc_html($en ? 'ZONGULDAK GUIDE · YOUR QUESTIONS' : 'ZONGULDAK REHBERİ · MERAK EDİLENLER')
        .'</span><h2 id="hmth-faq-heading">'.esc_html($en ? 'Frequently Asked Questions About Zonguldak' : 'Zonguldak Hakkında Sık Sorulan Sorular')
        .'</h2><p>'.esc_html($en ? 'Practical answers for your first visit to Zonguldak.' : 'Şehre ilk kez gelenlerin en sık merak ettiği bilgileri bir arada bulabilirsiniz.')
        .'</p></div><div class="hmth-faq-grid">';
    foreach ($faqs as $a) {
        $out.='<details class="hmth-faq-item"><summary>'.esc_html($a[0]).'<span class="hmth-faq-arrow" aria-hidden="true">+</span></summary><p>'.esc_html($a[1]).'</p></details>';
    }
    return $out.'</div></section>';
}
function hmth_hero($hero, $config, $lang) {
    $en = $lang === 'en';
    $description = $en
        ? 'Discover a Black Sea city shaped by its coal heritage, with ancient settlements, green valleys and eight districts to explore.'
        : 'Karadeniz’in kıyısında taşkömürünün mirası, antik kentler, yeşil vadiler ve sekiz ilçede yaşanan bir şehir. Zonguldak’ı doğası, kültürü ve insanıyla keşfedin.';
    $login = hmth_login_url($lang);
    $img = '<img src="'.esc_url($config['image']).'" alt="'.esc_attr($config['alt']).'" width="2048" height="1365" fetchpriority="high" decoding="async">';
    $hero = preg_replace('~<img\b[^>]*>~i', $img, $hero, 1, $images);
    if ($images !== 1) return false;
    $hero = preg_replace_callback(
        '~<span class="hmtip__eyebrow">[^<]*</span>\s*<h2>Zonguldak</h2>\s*<p>[^<]*</p>\s*(<a class="hmtmotion__button" href="#hmtip-profile">[^<]*</a>)~u',
        static function($match) use ($en, $description, $login) {
            return '<span class="hmtip__eyebrow hmt-hero-slogan">'.esc_html($en ? 'CAPITAL OF BLACK DIAMONDS' : 'KARA ELMASIN BAŞKENTİ')
                .'</span><h2>Zonguldak</h2><p>'.esc_html($description).'</p><div class="hmt-hero-actions">'.$match[1]
                .($login ? '<a class="hmt-hero-login" href="'.esc_url($login).'">'.esc_html($en ? 'Business Login' : 'İşletme Girişi').'</a>' : '').'</div>';
        },
        $hero, 1, $count
    );
    return $count === 1 ? $hero : false;
}
function hmth_home_transform($html) {
    $lang=hmth_language();
    if (!$lang) return $html;
    $en=$lang==='en';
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
    if (!$gallery || !$middle || !$bottom || (!$en && (!$commercial || !$needs)) || !$hero || !$cta || !$footer || !$profile) return $original;
    $c=hmth_config();
    // Use the visitor-provided complete 5-topic city descriptions rather than old shortened copy.
    $editorial = $en ? hmth_profile_en($profile['text']) : hmth_profile_html();
    if ($editorial === false) return $original;
    $html=str_replace($profile['text'],$editorial,$html);
    // Keep the actual native middle-business banner/cards; relocate, never duplicate or fabricate records.
    $middle_html=$middle['text'];
    $middle_html=preg_replace('~<section\b~','<section id="hmtip-home-showcase"', $middle_html,1);
    $html=str_replace($middle['text'],'',$html);
    $html=str_replace($gallery['text'],$middle_html,$html);
    // Remove the entire obsolete editorial block (includes old placeholder ads and affiliate panel).
    if (!$en) {
        $html=str_replace($commercial['text'],'',$html);
        $html=str_replace($needs['text'],'',$html);
    }
    // Retain existing dark-toned business CTA and its URL, adjust copy and spacing only.
    $cta_text=$cta['text'];
    $cta_text=str_replace('Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Zonguldak gezisini planlayan ziyaretçiler sizi de bulsun.', 'Otel, restoran, tur veya yerel hizmet işletmenizi Hello My Türkiye rehberine ekleyin; Zonguldak’ı keşfeden ziyaretçiler size kolayca ulaşsın.', $cta_text);
    $cta_kicker=$en ? 'HELLO MY TÜRKİYE · FOR BUSINESSES' : 'HELLO MY TÜRKİYE · İŞLETMELER İÇİN';
    $cta_label=$en ? 'Add your business for free' : 'İşletmeni Ücretsiz Ekle';
    $cta_text=preg_replace('~(<div\s+class="hmtmotion__businessbanner"[^>]*>\s*<div>)~i','$1<span class="hmth-cta-kicker">'.esc_html($cta_kicker).'</span>',$cta_text,1);
    $cta_text=preg_replace('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>)[\s\S]*?(</a>)~i','$1'.esc_html($cta_label).' <span aria-hidden="true">→</span>$2',$cta_text,1);
    $login=hmth_login_url($lang);
    if ($login && preg_match('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>[\s\S]*?</a>)~i',$cta_text,$ca)) {
        $cta_text=str_replace($ca[1],'<div class="hmth-cta-actions">'.$ca[1].'<a class="hmtmotion__button hmth-cta-login" href="'.esc_url($login).'">'.esc_html($en ? 'Business Login' : 'İşletme Girişi').'</a></div>',$cta_text);
    }
    $html=str_replace($cta['text'],$cta_text,$html);
    $hero_html=hmth_hero($hero['text'],$c,$lang);
    if ($hero_html===false) return $original;
    $html=str_replace($hero['text'],$hero_html,$html);
    // Keep 15 topic cards, routes and eight native districts intact; move the existing bottom banner to last position.
    $html=str_replace($bottom['text'],'',$html);
    if (!preg_match('~<footer\s+class=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\']~i',$html,$footerMatch,PREG_OFFSET_CAPTURE)) return $original;
    $at=$footerMatch[0][1];
    $html=substr($html,0,$at)."\n".hmth_faq($lang)."\n".$bottom['text']."\n".substr($html,$at);
    // Correct top-nav "Yerel işletmeler" shortcut to the relocated existing banner.
    $html=str_replace('href="#hmtip-services"','href="#hmtip-home-showcase"',$html);
    // Apply the home design scope only after all required source blocks matched.
    $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmth-home-live"',$html,1,$count);
    if (!$count) return $original;
    if ($en) return $html;
    // Ensure server-rendered SEO metadata is coherent with the actual province root URL.
    $split=stripos($html,'</head>');
    $head=substr($html,0,$split);$tail=substr($html,$split);
    $names=array('description','og:description','twitter:description','og:title','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
    $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($names){return preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)&&in_array(strtolower($a[1]),$names,true)?'':$m[0];},$head);
    $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
    $meta=array('<meta name="description" content="'.esc_attr($c['desc']).'">','<meta property="og:title" content="'.esc_attr($c['title']).'">','<meta property="og:description" content="'.esc_attr($c['desc']).'">','<meta property="og:url" content="'.esc_url($c['url']).'">','<meta property="og:image" content="'.esc_url($c['image']).'">','<meta property="og:image:alt" content="'.esc_attr($c['alt']).'">','<meta name="twitter:card" content="summary_large_image">','<meta name="twitter:title" content="'.esc_attr($c['title']).'">','<meta name="twitter:description" content="'.esc_attr($c['desc']).'">','<meta name="twitter:image" content="'.esc_url($c['image']).'">','<link rel="canonical" href="'.esc_url($c['url']).'">');
    return $head."\n".implode("\n",$meta)."\n".$tail;
}
add_action('template_redirect',function(){if (hmth_target()) ob_start('hmth_home_transform');},0);
