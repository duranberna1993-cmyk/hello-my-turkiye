<?php
/**
 * Description: Yalnızca test ortamında TR/EN Zonguldak il ana sayfaları #6984/#6985 için görsel, vitrin, CTA, SSS, banner motifleri ve SEO düzeni. Core, alt konular, işletme verileri ve Tatil Planlayıcı değişmez.
 * Version: 1.0.5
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
        'image' => rtrim((string)get_option('home'),'/').'/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg',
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
    if (hmth_target()) wp_enqueue_style('hmth-zonguldak-home', plugin_dir_url(__FILE__).'assets/hmth-home-preview.css', array(), '1.0.5-acceptance');
}, 999);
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
function hmth_en_footer($footer) {
    $legal = '';
    $quick = '';
    $pages = [
        'gizlilik-politikasi' => 'Privacy Policy',
        'cerez-politikasi-ab' => 'Cookie Policy',
        'kullanim-kosullari' => 'Terms and Conditions',
        'hakkimizda' => 'About Us',
        'iletisim' => 'Contact',
    ];
    foreach ($pages as $slug => $label) {
        $source = get_page_by_path($slug, OBJECT, 'page');
        $id = $source ? (int) pll_get_post($source->ID, 'en') : 0;
        $page = $id ? get_post($id) : null;
        if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
            || !empty($page->post_password) || pll_get_post_language($id, 'slug') !== 'en') continue;
        $url = get_permalink($id);
        if (!is_string($url) || strpos($url, 'https://hellomyturkiye.com/hmt-test/en/') !== 0) continue;
        $link = '<li><a href="'.esc_url($url).'">'.esc_html($label).'</a></li>';
        if ($slug === 'hakkimizda' || $slug === 'iletisim') $quick .= $link;
        else $legal .= $link;
    }
    $nav = hmth_find($footer,'nav','aria-label="Quick links"');
    if (!$nav) return $footer;
    $links = preg_replace_callback('~</ul>~',static function () use ($quick) { return $quick.'</ul>'; },$nav['text'],1);
    $footer = substr_replace($footer,$links,$nav['start'],strlen($nav['text']));
    if (!$legal) return $footer;
    return preg_replace_callback('~</div>(\s*<nav\s+aria-label="Quick links")~',
        static function ($m) use ($legal) {
            return '<div class="hmth-footer-legal"><h3>Legal Information</h3><ul>'.$legal.'</ul></div></div>'.$m[1];
        },$footer,1);
}

function hmth_en_consent($html) {
    if (hmth_language() !== 'en') return $html;
    $labels = [
        'Onayı Yönet'=>'Manage consent', 'İzinleri yönet'=>'Manage consent',
        'Kabul et'=>'Accept', 'Reddet'=>'Deny',
        'Tercihleri görüntüle'=>'View preferences', 'Tercihleri kaydet'=>'Save preferences',
        'Fonksiyonel'=>'Functional', 'Tercihler'=>'Preferences',
        'İstatistik'=>'Statistics', 'Pazarlama'=>'Marketing', 'Her zaman aktif'=>'Always active',
        'En iyi deneyimleri sunmak için, cihaz bilgilerini saklamak ve/veya bunlara erişmek amacıyla çerezler gibi teknolojiler kullanıyoruz. Bu teknolojilere izin vermek, bu sitedeki tarama davranışı veya benzersiz kimlikler gibi verileri işlememize izin verecektir. Onay vermemek veya onayı geri çekmek, belirli özellikleri ve işlevleri olumsuz etkileyebilir.'
            =>'We use technologies such as cookies to store or access device information. Consenting lets us process data such as browsing behaviour or unique identifiers on this site. Refusing or withdrawing consent may affect certain features and functions.',
        'Teknik depolama veya erişim, abone veya kullanıcı tarafından açıkça talep edilen belirli bir hizmetin kullanılmasını sağlamak veya bir elektronik iletişim ağı üzerinden bir iletişimin iletimini gerçekleştirmek amacıyla meşru bir amaç için kesinlikle gereklidir.'
            =>'Technical storage or access is strictly necessary to enable a service explicitly requested by the subscriber or user, or solely to transmit a communication over an electronic communications network.',
        'Teknik depolama veya erişim, abone veya kullanıcı tarafından talep edilmeyen tercihlerin saklanmasının meşru amacı için gereklidir.'
            =>'Technical storage or access is necessary to store preferences that the subscriber or user has not requested.',
        'Sadece istatistiksel amaçlar için kullanılan teknik depolama veya erişim.'
            =>'Technical storage or access used exclusively for statistical purposes.',
        'Sadece anonim istatistiksel amaçlar için kullanılan teknik depolama veya erişim. Mahkeme celbi, İnternet Hizmet Sağlayıcınızın gönüllü uyumu veya üçüncü bir taraftan ek kayıtlar olmadan, yalnızca bu amaçla saklanan veya alınan bilgiler genellikle kimliğinizi belirlemek için kullanılamaz.'
            =>'Technical storage or access used exclusively for anonymous statistics. Without a subpoena, voluntary compliance by your Internet Service Provider or additional records from a third party, information stored or retrieved for this purpose alone generally cannot identify you.',
        'Teknik depolama veya erişim, reklam göndermek için kullanıcı profilleri oluşturmak veya benzer pazarlama amaçları için kullanıcıyı bir web sitesinde veya birkaç web sitesinde izlemek için gereklidir.'
            =>'Technical storage or access is required to create user profiles for advertising or to track the user across one or more websites for similar marketing purposes.',
    ];
    return preg_replace_callback('~>([^<>]+)<~u',static function ($m) use ($labels) {
        $key = trim($m[1]);
        return isset($labels[$key]) ? '>'.esc_html($labels[$key]).'<' : $m[0];
    },$html) ?? $html;
}
add_filter('cmplz_banner_html','hmth_en_consent',20);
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
                .'</span><h1 class="hmth-hero-title">Zonguldak</h1><p>'.esc_html($description).'</p><div class="hmt-hero-actions">'.$match[1]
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
    // Keep the existing bilingual editorial and tracked affiliate links, without empty ad placeholders.
    if ($commercial) {
        $unused_slots = hmth_find($commercial['text'],'div',hmth_css_class('hmtmotion__ad-grid'));
        if ($unused_slots && substr_count($unused_slots['text'],'hmtmotion__ad-placeholder') === 2
            && !preg_match('~<(?:a|button|iframe)\b~i',$unused_slots['text'])) {
            $html = str_replace($commercial['text'],str_replace($unused_slots['text'],'',$commercial['text']),$html);
        }
    }
    if ($needs) $html = str_replace($needs['text'],'',$html);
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
    // Retire the Astra placeholder only after the real visible heading was rendered.
    $placeholder = '~<header class="entry-header ast-no-thumbnail">\s*<h1 class="entry-title" itemprop="headline">Zonguldak</h1>\s*</header>~';
    $html=preg_replace($placeholder, '', $html, 1);
    if (!is_string($html) || preg_match_all('~<h1\b~i',$html)!==1) return $original;
    if (!$en && strpos($hero_html, 'class="hmt-hero-login"') !== false) {
        $html=hmth_remove_legacy_script($html,$c['image']);
    }
    // Keep 15 topic cards, routes and eight native districts intact; move the existing bottom banner to last position.
    $html=str_replace($bottom['text'],'',$html);
    if (!preg_match('~<footer\s+class=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\']~i',$html,$footerMatch,PREG_OFFSET_CAPTURE)) return $original;
    $at=$footerMatch[0][1];
    $html=substr($html,0,$at)."\n".hmth_faq($lang)."\n".$bottom['text']."\n".substr($html,$at);
    if ($en) {
        $html = str_replace($footer['text'],hmth_en_footer($footer['text']),$html);
        $manage = hmth_find($html,'div','id="cmplz-manage-consent"');
        if ($manage) $html = str_replace($manage['text'],hmth_en_consent($manage['text']),$html);
    }
    // Correct top-nav "Yerel işletmeler" shortcut to the relocated existing banner.
    $html=str_replace('href="#hmtip-services"','href="#hmtip-home-showcase"',$html);
    // Apply the home design scope only after all required source blocks matched.
    $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmth-home-live"',$html,1,$count);
    if (!$count) return $original;
    return hmth_home_head($html,$c,$lang);
}

/** Retire the known TR fallback once its markup is present in the response. */
function hmth_remove_legacy_script($html, $image) {
    return preg_replace_callback('~<script id="hmt-zonguldak-hero-script-20261124">.*?</script>~s',
        static function ($match) use ($image) {
            return strpos($match[0], 'var PHOTO="'.$image.'"') !== false
                && strpos($match[0], 'function apply()') !== false ? '' : $match[0];
        }, $html, 1);
}

function hmth_home_head($html, $c, $lang) {
    if (!is_string($c['url']) || $c['url'] !== rtrim((string)get_option('home'),'/').($lang==='en' ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/'))
        return $html;
    $split=stripos($html,'</head>');
    $head=substr($html,0,$split);
    $head=preg_replace('~<title\b[^>]*>.*?</title\s*>~is','',$head);
    $meta=[
        'description'=>$c['desc'], 'og:title'=>$c['title'], 'og:description'=>$c['desc'],
        'og:url'=>$c['url'], 'og:type'=>'website', 'og:site_name'=>'Hello My Türkiye',
        'og:locale'=>$lang==='en'?'en_US':'tr_TR', 'og:locale:alternate'=>$lang==='en'?'tr_TR':'en_US',
        'og:image'=>$c['image'], 'og:image:alt'=>$c['alt'],
        'twitter:card'=>'summary_large_image', 'twitter:title'=>$c['title'],
        'twitter:description'=>$c['desc'], 'twitter:image'=>$c['image'],
    ];
    $head=preg_replace_callback('~<(script|style)\b[^>]*>.*?</\1\s*>|<!--.*?-->|<meta\s+[^>]*>|<link\s+[^>]*>~is',
        static function ($m) use ($meta) {
            if (stripos($m[0],'<meta ')===0 && preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)) {
                $name=strtolower($a[1]);
                if (isset($meta[$name]) || preg_match('~^(og|twitter):image:~',$name)) return '';
            }
            if (stripos($m[0],'<link ')===0 && preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])) return '';
            return $m[0];
        },$head);
    $head .= "\n<title>".esc_html($c['title']).'</title><link rel="canonical" href="'.esc_url($c['url']).'">';
    foreach ($meta as $key=>$value) {
        $attribute=strpos($key,'og:')===0?'property':'name';
        $head .= "\n<meta ".$attribute.'="'.esc_attr($key).'" content="'.esc_attr($value).'">';
    }
    return hmth_home_schema($head,$c,$lang).substr($html,$split);
}

function hmth_home_schema($head, $c, $lang) {
    $url=$c['url'];
    $found=[];
    $clean=preg_replace_callback('~<script (type="application/ld\+json" (?:class="rank-math-schema"|data-thinkrank="schema-graph"))>(.*?)</script>~s',
        static function ($m) use ($url, &$found) {
            $rank=strpos($m[1],'rank-math-schema')!==false;
            $key=$rank?'rank':'think';
            if (isset($found[$key])) { $found[$key]=false; return $m[0]; }
            $graph=json_decode($m[2],true);
            if (!is_array($graph['@graph']??null)) { $found[$key]=false; return $m[0]; }
            $pageId=$url.($rank?'#webpage':'#thinkrank-webpage');
            $removed=0;
            $known=[];
            foreach ($graph['@graph'] as $node) {
                $id=$node['@id']??'';
                $type=$node['@type']??'';
                if ($type==='WebPage' && $id===$pageId && ($node['url']??null)===$url) { ++$removed; continue; }
                if (!$rank && $type==='BreadcrumbList' && $id===$url.'#thinkrank-breadcrumb') continue;
                if ($rank && $type==='BlogPosting' && $id===$url.'#richSnippet' && ($node['mainEntityOfPage']['@id']??null)===$pageId) continue;
                $known[]=$node;
            }
            $found[$key]=$removed===1;
            // Rank Math's former page image can be discarded only if nothing still names it.
            $oldImage = rtrim((string)get_option('home'),'/').'/wp-content/uploads/2026/10/Unknown-1.jpeg';
            foreach ($known as $index => $node) {
                if (!$rank || ($node['@type']??'') !== 'ImageObject'
                    || ($node['@id']??'') !== $oldImage || ($node['url']??'') !== $oldImage) continue;
                $remaining = $known;
                unset($remaining[$index]);
                $refs = wp_json_encode($remaining,JSON_UNESCAPED_SLASHES);
                if (is_string($refs) && strpos($refs,'"@id":"'.$oldImage.'"') === false) unset($known[$index]);
            }
            $graph['@graph']=array_values($known);
            $json=wp_json_encode($graph,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            return $found[$key] && is_string($json)?'<script '.$m[1].'>'.$json.'</script>':$m[0];
        },$head);
    // On an unfamiliar owner shape retain the complete existing schema.
    if ($found!==['rank'=>true,'think'=>true] && $found!==['think'=>true,'rank'=>true]) return $head;
    $clean=preg_replace('~<script id="hmth-home-jsonld" type="application/ld\+json">.*?</script>~s','',$clean,1);
    $schema=['@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage',
        'url'=>$url,'name'=>$c['title'],'description'=>$c['desc'],'inLanguage'=>$lang==='en'?'en-US':'tr-TR',
        'image'=>$c['image'],'breadcrumb'=>['@id'=>$url.'#breadcrumb'],'about'=>['@type'=>'City','name'=>'Zonguldak']];
    return $clean."\n".'<script id="hmth-home-jsonld" type="application/ld+json">'
        .wp_json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
}
add_action('template_redirect',function(){if (hmth_target()) ob_start('hmth_home_transform');},0);
