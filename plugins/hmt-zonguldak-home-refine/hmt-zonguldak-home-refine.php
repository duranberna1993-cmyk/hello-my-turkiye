<?php
/**
 * Plugin Name: HMT Zonguldak Ana Sayfa — Premium Düzen ve Vitrin
 * Description: Yalnızca test ortamında TR/EN Zonguldak ve shared_guide il ana sayfaları için görsel, vitrin, CTA, SSS, banner motifleri ve SEO düzeni. Core, alt konular, işletme verileri ve Tatil Planlayıcı değişmez.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/includes/profile-preview.php';

require_once __DIR__.'/includes/home-fields.php';

function hmth_scope() {
    if (array_key_exists('hmt_konu', $_GET) || is_feed() || is_embed()) return null;
    if (function_exists('hmt_g15_target_scope')) {
        $scope = hmt_g15_target_scope(array(), null, false);
        if (!empty($scope['is_shared'])) {
            $scope['province'] = hmth_local_profile($scope['province'],$scope['city'],$scope['lang']);
        }
        return $scope;
    }
    if (!function_exists('hmt_g15_is_target') || !hmt_g15_is_target(array(), null, false)) return null;
    $id = (int) get_queried_object_id();
    $lang = $id === 6984 ? 'tr' : ($id === 6985 ? 'en' : '');
    if ($lang === '') return null;
    return array('city'=>'zonguldak', 'lang'=>$lang, 'root_id'=>$id, 'topic'=>'', 'is_zonguldak'=>true, 'is_shared'=>false, 'province'=>null);
}
// Only verified roots enter the shared shortcode pipeline. Run before blocks,
// the legacy city shortcode and the banner filter, retaining the stored post.
function hmth_shared_main_request() {
    if (is_feed() || is_embed() || !is_main_query() || !in_the_loop()
        || get_the_ID() !== get_queried_object_id()) return null;
    $scope = hmth_scope();
    return !empty($scope['is_shared']) ? $scope : null;
}
add_filter('the_content', static function($content) {
    $scope = hmth_shared_main_request();
    if (!$scope) return $content;
    if (!shortcode_exists('hmt_integrated_province')) return '<section class="hmtip hmtip--motion"><h1>'.esc_html($scope['province'][$scope['lang']]).'</h1></section>';
    return sprintf('[hmt_integrated_province province="%s" lang="%s" layout="motion"]',
        esc_attr($scope['city']), esc_attr($scope['lang']));
}, 8);

function hmth_language() {
    $s = hmth_scope();
    return $s ? $s['lang'] : '';
}
function hmth_target() {
    return hmth_scope() !== null;
}
function hmth_config($scope = null) {
    $scope = $scope ?: hmth_scope();
    $lang = $scope ? $scope['lang'] : 'tr';
    $en = $lang === 'en';
    $city = $scope ? $scope['city'] : 'zonguldak';
    if ($city === 'zonguldak') {
        return array(
            'city'  => 'zonguldak',
            'name'  => 'Zonguldak',
            'title' => $en ? 'Zonguldak Travel Guide | Places to Visit and Districts' : 'Zonguldak Gezi Rehberi | Gezilecek Yerler, Tarih ve İlçeler',
            'desc'  => $en ? 'Discover Zonguldak on Türkiye’s Black Sea coast. Explore its eight districts, mining heritage, museums, nature trails and local businesses.' : 'Zonguldak gezi rehberi: Karadeniz kıyıları, madencilik mirası, sekiz ilçe, müzeler, doğa rotaları ve yerel işletmelerle şehri keşfedin.',
            'url'   => get_permalink($en ? 6985 : 6984),
            'image' => class_exists('HMT_IP_Motion_City') ? HMT_IP_Motion_City::topic_hero_url('zonguldak', 'home', $lang) : '',
            'alt'   => $en ? 'Zonguldak city centre, harbour and Black Sea coast' : 'Zonguldak kent merkezi, liman ve Karadeniz kıyısı',
            'slogan'=> $en ? 'CAPITAL OF BLACK DIAMONDS' : 'KARA ELMASIN BAŞKENTİ',
            'hero_desc' => $en
                ? 'Discover a Black Sea city shaped by its coal heritage, with ancient settlements, green valleys and eight districts to explore.'
                : 'Karadeniz’in kıyısında taşkömürünün mirası, antik kentler, yeşil vadiler ve sekiz ilçede yaşanan bir şehir. Zonguldak’ı doğası, kültürü ve insanıyla keşfedin.',
        );
    }
    $prov = (array) ($scope['province'] ?? array());
    $hp = (array) ($prov['homepage'] ?? array());
    $city_name = (string) ($prov[$lang] ?? ucfirst($city));
    $seo_title = (string) ($hp['seo']['title'][$lang] ?? ($city_name . ($en ? ' Travel Guide | Hello My Türkiye' : ' Gezi Rehberi | Hello My Türkiye')));
    $seo_desc = (string) ($hp['seo']['meta_description'][$lang] ?? ($hp['intro'][$lang] ?? ''));
    $img = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, 'home', 'full') : '';
    if ($img === '' && class_exists('HMT_IP_Motion_City')) {
        $img = HMT_IP_Motion_City::topic_hero_url($city, 'home', $lang);
    }
    $fields = $hp['local_fields'] ?? [];
    $featured = '';
    if ($img === '' && function_exists('get_the_post_thumbnail_url') && !empty($scope['root_id'])) {
        $featured = (string) get_the_post_thumbnail_url((int) $scope['root_id'], 'full');
    }
    // Central cover first, then this province's verified old cover, and only
    // then the WordPress featured image as a last resort.
    $img = hmth_local_image($fields,'cover') ?: ($img ?: (($hp['legacy_home_cover'] ?? '') ?: $featured));
    $seo = is_callable(['HMT_Registry_Topic_SEO','values']) ? HMT_Registry_Topic_SEO::values($city,'home',$lang) : [];
    $city_upper = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'upper') ? HMT_Registry::upper($city_name, $lang) : mb_strtoupper($city_name, 'UTF-8');
    $slogan = (string) ($hp['slogan'][$lang] ?? ($en ? ('DISCOVER ' . $city_upper) : ($city_upper . ' REHBERİ')));
    return array(
        'city' => $city,
        'name' => $city_name,
        'title' => ($seo['title'] ?? '') ?: $seo_title,
        'desc' => ($seo['description'] ?? '') ?: $seo_desc,
        'url' => get_permalink((int) $scope['root_id']),
        'image' => $img,
        'alt' => (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_alt') && HMT_Registry::card_alt($city, 'home', $lang) !== '') ? HMT_Registry::card_alt($city, 'home', $lang) : ($city_name . ($en ? ' cityscape' : ' şehir görünümü')),
        'slogan' => $slogan,
        'hero_title' => $fields['hero_title'] ?? $city_name,
        'hero_desc' => $fields['hero'] ?? $hp['legacy_home_hero'] ?? '',
        'social' => hmth_local_image($fields,'social_image'),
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
    return is_string($url) && strpos($url, trailingslashit(home_url('/'))) === 0 ? $url : '';
}
add_action('wp_enqueue_scripts', function(){
    $scope = hmth_scope();
    if (!$scope) return;
    if (!empty($scope['is_zonguldak'])) {
        wp_enqueue_style('hmth-zonguldak-home', plugin_dir_url(__FILE__).'assets/hmth-home-preview.css', array(), '1.2.2');
        return;
    }
    wp_enqueue_style('hmt-integrated-pilot');
    wp_enqueue_style('hmt-motion-city');
    wp_enqueue_style('hmt-guide-navigation-tienne','https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap',[],null);
    $file='assets/hmth-home-preview.css';
    wp_enqueue_style('hmth-zonguldak-home', plugin_dir_url(__FILE__).$file, [], filemtime(__DIR__.'/'.$file));
    $invite = WP_PLUGIN_DIR.'/hmt-design-center/assets/restaurant-ornaments.css';
    if (is_readable($invite)) wp_enqueue_style('hmth-invitation',plugins_url('hmt-design-center/assets/restaurant-ornaments.css'),[],filemtime($invite));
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
function hmth_faq($lang, $scope = null) {
    $en = $lang === 'en';
    $city = $scope ? $scope['city'] : 'zonguldak';
    $city_name = $city === 'zonguldak' ? 'Zonguldak' : (string) ($scope['province'][$lang] ?? ucfirst($city));
    $faqs = array();
    if ($city === 'zonguldak') {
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
    } else {
        foreach ((array) ($scope['province']['homepage']['faqs'] ?? array()) as $item) {
            $q = trim((string) ($item['q'][$lang] ?? ''));
            $a = trim((string) ($item['a'][$lang] ?? ''));
            if ($q !== '' && $a !== '') { $faqs[] = array($q, $a); }
        }
        if (!$faqs) return '';
    }
    $city_upper = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'upper') ? HMT_Registry::upper($city_name, $lang) : mb_strtoupper($city_name, 'UTF-8');
    $kicker = $en ? ($city_upper . ' GUIDE · YOUR QUESTIONS') : ($city_upper . ' REHBERİ · MERAK EDİLENLER');
    $heading = $en ? ('Frequently Asked Questions About ' . $city_name) : ($city_name . ' Hakkında Sık Sorulan Sorular');
    $sub = $en ? ('Practical answers for your first visit to ' . $city_name . '.') : 'Şehre ilk kez gelenlerin en sık merak ettiği bilgileri bir arada bulabilirsiniz.';
    if (!empty($scope['is_shared'])) {
        $fields=$scope['province']['homepage']['local_fields'] ?? [];
        $kicker=$fields['faq_kicker'] ?? $kicker;
        $heading=$fields['faq_title'] ?? $heading;
        $sub=$fields['faq_sub'] ?? $sub;
    }
    $out='<section id="hmth-home-faq" class="hmth-home-faq" aria-labelledby="hmth-faq-heading"><div class="hmth-home-heading"><span class="hmth-home-kicker">'
        .esc_html($kicker).'</span><h2 id="hmth-faq-heading">'.esc_html($heading)
        .'</h2><p>'.esc_html($sub).'</p></div><div class="hmth-faq-grid">';
    foreach ($faqs as $a) {
        $out.='<details class="hmth-faq-item"><summary>'.esc_html($a[0]).'<span class="hmth-faq-arrow" aria-hidden="true">+</span></summary><p>'.esc_html($a[1]).'</p></details>';
    }
    return $out.'</div></section>';
}
function hmth_hero($hero, $config, $lang) {
    $en = $lang === 'en';
    $login = hmth_login_url($lang);
    if (!empty($config['image'])) {
        $focal = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_focal_point')
            ? HMT_Registry::card_focal_point($config['city'] ?? '', 'home') : '';
        $style_attr = $focal !== '' ? ' style="object-position:'.esc_attr($focal).'"' : '';
        $img = '<img src="'.esc_url($config['image']).'" alt="'.esc_attr($config['alt']).'"'.$style_attr.' fetchpriority="high" decoding="async">';
        $hero = preg_replace_callback('~<img\b[^>]*>~i', static fn()=>$img, $hero, 1, $images);
        if (!$images) $hero = preg_replace_callback('~<header\b[^>]*>~i',static fn($m)=>$m[0].$img,$hero,1);
    }
    $city_name = $config['name'];
    $hero_title = $config['hero_title'] ?? $city_name;
    $slogan = $config['slogan'];
    $description = $config['hero_desc'];
    $hero = preg_replace_callback(
        '~<span class="hmtip__eyebrow">[^<]*</span>\s*<h[12][^>]*>'.preg_quote($city_name,'~').'</h[12]>\s*<p>[^<]*</p>\s*(<a class="hmtmotion__button" href="#hmtip-profile">[^<]*</a>)~u',
        static function($match) use ($en, $hero_title, $slogan, $description, $login) {
            return '<span class="hmtip__eyebrow hmt-hero-slogan">'.esc_html($slogan)
                .'</span><h1 class="hmth-hero-title">'.esc_html($hero_title).'</h1><p>'.esc_html($description).'</p><div class="hmt-hero-actions">'.$match[1]
                .($login ? '<a class="hmt-hero-login" href="'.esc_url($login).'">'.esc_html($en ? 'Business Login' : 'İşletme Girişi').'</a>' : '').'</div>';
        },
        $hero, 1, $count
    );
    return $count === 1 ? $hero : false;
}
function hmth_home_transform($html) {
    $scope = hmth_scope();
    if (!$scope) return $html;
    $lang = $scope['lang'];
    $city = $scope['city'];
    $is_zng = $scope['is_zonguldak'];
    $en = $lang === 'en';
    if (!is_string($html) || strpos($html,'hmtip--motion')===false || strpos($html,'</head>')===false) return $html;
    if ($is_zng && strpos($html,'id="hmth-home-faq"')!==false) return $html;
    if (!$is_zng && strpos($html,'class="hmtip__profile hmth-home-profile"')!==false) return $html;
    $original=$html;
    $gallery=hmth_find($html,'section','id=["\']hmtip-photos["\']');
    $middle=hmth_find($html,'section',hmth_css_class('hmtcb-zone--middle'));
    $bottom=hmth_find($html,'section',hmth_css_class('hmtcb-zone--bottom'));
    $commercial=hmth_find($html,'section',hmth_css_class('hmtmotion__commercial-zones'));
    $needs=hmth_find($html,'nav',hmth_css_class('hmtmotion__needs'));
    $hero=hmth_find($html,'header',hmth_css_class('hmtmotion__cover'));
    $cta=hmth_find($html,'div',hmth_css_class('hmtmotion__businessbanner'));
    $footer=hmth_find($html,'footer',hmth_css_class('hmtmotion__footer'));
    $profile=hmth_find($html,'section','id=["\']hmtip-profile["\']');
    if ($is_zng) {
        if (!$gallery || !$middle || !$bottom || (!$en && (!$commercial || !$needs)) || !$hero || !$cta || !$footer || !$profile) return $original;
    } else {
        if (!$profile) return $original;
        // Keep the shared profile even if another plugin changes an unrelated
        // shell anchor. Leave the rest of that response intact in this case.
        $editorial = hmth_profile_shared($city, $lang, (array)$scope['province'], $profile['text']);
        $original = substr_replace($html,$editorial,$profile['start'],$profile['end']-$profile['start']);
        $original = preg_replace('~<body\b([^>]*?)class=(["\x27])~i','$0hmth-home-live hmth-common-home ', $original,1);
        if (!$hero || !$cta || !$footer || strpos($html,'id="hmth-home-faq"')!==false) return $original;
    }
    $c=hmth_config($scope);
    if ($is_zng) {
        $editorial = $en ? hmth_profile_en($profile['text']) : hmth_profile_html();
    }
    $film='';
    if (!$is_zng && is_string($editorial)) {
        // The video is its own section after the invitation, not part of the intro.
        $filmNode=hmth_find($editorial,'article','id=["\']hmth-profile-film["\']');
        if ($filmNode) {
            $film=$filmNode['text'];
            $editorial=substr($editorial,0,$filmNode['start']).substr($editorial,$filmNode['end']);
        }
    }
    if ($editorial !== false) {
        $html=str_replace($profile['text'],$editorial,$html);
    }
    if ($middle) {
        $middle_html=$middle['text'];
        $middle_html=preg_replace('~<section\b~','<section id="hmtip-home-showcase"', $middle_html,1);
        $html=str_replace($middle['text'],'',$html);
        // Onaylı referans düzende ana sayfada "Fotoğraflarla keşfedin" bölümü yoktur;
        // vitrin her şehirde galerinin yerine geçer, galeri yoksa profil sonrasına eklenir.
        if ($gallery) {
            $html=str_replace($gallery['text'],$middle_html,$html);
        } else {
            $anchor_profile = $editorial !== false ? $editorial : $profile['text'];
            $html=str_replace($anchor_profile, $anchor_profile."\n".$middle_html, $html);
        }
    }
    if ($commercial) {
        $unused_slots = hmth_find($commercial['text'],'div',hmth_css_class('hmtmotion__ad-grid'));
        if ($unused_slots && substr_count($unused_slots['text'],'hmtmotion__ad-placeholder') === 2
            && !preg_match('~<(?:a|button|iframe)\b~i',$unused_slots['text'])) {
            $html = str_replace($commercial['text'],str_replace($unused_slots['text'],'',$commercial['text']),$html);
        }
    }
    if ($needs) $html = str_replace($needs['text'],'',$html);
    if ($is_zng) {
        $cta_text=$cta['text'];
        if ($is_zng) {
            $cta_text=str_replace('Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Zonguldak gezisini planlayan ziyaretçiler sizi de bulsun.', 'Otel, restoran, tur veya yerel hizmet işletmenizi Hello My Türkiye rehberine ekleyin; Zonguldak’ı keşfeden ziyaretçiler size kolayca ulaşsın.', $cta_text);
        }
        $cta_kicker=$en ? 'HELLO MY TÜRKİYE · FOR BUSINESSES' : 'HELLO MY TÜRKİYE · İŞLETMELER İÇİN';
        $cta_label=$en ? 'Add your business for free' : 'İşletmeni Ücretsiz Ekle';
        $cta_text=preg_replace('~(<div\s+class="hmtmotion__businessbanner"[^>]*>\s*<div>)~i','$1<span class="hmth-cta-kicker">'.esc_html($cta_kicker).'</span>',$cta_text,1);
        $cta_text=preg_replace('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>)[\s\S]*?(</a>)~i','$1'.esc_html($cta_label).' <span aria-hidden="true">→</span>$2',$cta_text,1);
        $login=hmth_login_url($lang);
        if ($login && preg_match('~(<a\s+[^>]*class="hmtmotion__button"[^>]*>[\s\S]*?</a>)~i',$cta_text,$ca)) {
            $cta_text=str_replace($ca[1],'<div class="hmth-cta-actions">'.$ca[1].'<a class="hmtmotion__button hmth-cta-login" href="'.esc_url($login).'">'.esc_html($en ? 'Business Login' : 'İşletme Girişi').'</a></div>',$cta_text);
        }
        $html=str_replace($cta['text'],$cta_text,$html);
    } else {
        $fields = $scope['province']['homepage']['local_fields'] ?? [];
        $name = $c['name'];
        if (function_exists('hmt_dc_shop_invitation')) {
            $invite = [
                'title'=>$fields['invite_title'] ?? ($en ? "Do you run a business in $name?" : hmt_tr_locative($name).' işletmeniz mi var?'),
                'text'=>$fields['invite_body'] ?? ($en ? "List your hotel, restaurant, tour company or local service so visitors planning a trip to $name can find you."
                    : "Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi rehbere ekleyin. $name gezisini planlayan ziyaretçiler sizi de bulsun."),
            ];
            $html=str_replace($cta['text'],hmt_dc_shop_invitation($name,$lang,$invite),$html);
        }
    }
    $hero_html=hmth_hero($hero['text'],$c,$lang);
    if ($hero_html===false) return $original;
    $html=str_replace($hero['text'],$hero_html,$html);
    $placeholder = $is_zng
        ? '~<header class="entry-header ast-no-thumbnail">\s*<h1 class="entry-title" itemprop="headline">'.preg_quote($c['name'],'~').'</h1>\s*</header>~u'
        : '~<header class="entry-header[^"]*">\s*<h1 class="entry-title"[^>]*>.*?</h1>\s*</header>~su';
    $html=preg_replace($placeholder, '', $html, 1);
    if (!is_string($html) || preg_match_all('~<h1\b~i',$html)!==1) return $original;
    if ($is_zng && !$en && strpos($hero_html, 'class="hmt-hero-login"') !== false) {
        $html=hmth_remove_legacy_script($html,$c['image']);
    }
    $topic_id = 'id="hmtip-topics"';
    $topics = hmth_find($html, 'section', $topic_id) ?: hmth_find($html, 'div', $topic_id);
    if (!$topics) return $original;
    $html = substr_replace($html, '', $topics['start'], $topics['end'] - $topics['start']);
    if ($bottom) { $html=str_replace($bottom['text'],'',$html); }
    if (!preg_match('~<footer\s+class=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\']~i',$html,$footerMatch,PREG_OFFSET_CAPTURE)) return $original;
    $at=$footerMatch[0][1];
    $faq_html = hmth_faq($lang, $scope);
    $bottom_html = $bottom ? $bottom['text'] : '';
    if ($is_zng) {
        $presentation=(array)($scope['province']['homepage']['presentation']??array());
        $ordered=!empty($presentation['lower_banner_before_topics'])
            ? $bottom_html."\n".$topics["text"]
            : $topics["text"]."\n".$bottom_html;

        $html=substr($html,0,$at)."\n".$faq_html."\n".$ordered."\n".substr($html,$at);

        if(!empty($presentation['hero_text_shade'])){
            $css='<style id="hmt-home-text-shade">
            body.hmth-home-live .hmtip--motion
            .hmtmotion__covertext{isolation:isolate}
            body.hmth-home-live .hmtip--motion
            .hmtmotion__covertext::before{
              content:""!important;
              display:block!important;
              position:absolute;
              inset:-12px -14px;
              z-index:-1;
              pointer-events:none;
              border-radius:14px;
              background:linear-gradient(90deg,
                rgba(66,13,26,.58),
                rgba(66,13,26,.40))!important;
            }</style>';
            $html=str_replace('</head>',$css.'</head>',$html);
        }
    } else {
        $html=substr($html,0,$at)."\n".$film."\n".$faq_html."\n".$bottom_html."\n".$topics['text']."\n".substr($html,$at);
        $design=function_exists('hmt_dc_effective_design') ? hmt_dc_effective_design('home',$city)['profile'] : [];
        $color=sanitize_hex_color($design['accent'] ?? '') ?: '#A3263A';
        $opacity=min(100,absint(hmth_local_fields('_shared','design')['shade'] ?? 18));
        $css='<style id="hmt-home-text-shade">body.hmth-home-live .hmtip--motion .hmtmotion__covertext{background:color-mix(in srgb,'.$color.' '.$opacity.'%,transparent)!important;border-radius:14px!important;padding:clamp(14px,2vw,28px)!important;box-sizing:border-box}</style>';
        $html=str_replace('</head>',$css.'</head>',$html);
    }
    $html=str_replace('href="#hmtip-services"','href="#hmtip-home-showcase"',$html);
    $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmth-home-live'.($is_zng ? '' : ' hmth-common-home').'"',$html,1,$count);
    if (!$count) return $original;
    if (!$is_zng) $html=hmth_strip_extra_footers($html);
    return hmth_home_head($html,$c,$lang);
}

/** Remove any theme footer left after the one shared motion footer. */
function hmth_strip_extra_footers($html) {
    if (!preg_match('~<footer\b[^>]*hmtmotion__footer~i', $html)) return $html;
    $offset = 0; $kept = false;
    while (preg_match('~<footer\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE, $offset)) {
        $open = $m[0][0];
        $start = $m[0][1];
        if (!$kept && stripos($open, 'hmtmotion__footer') !== false) {
            $kept = true;
            $offset = $start + strlen($open);
            continue;
        }
        if (!$kept) { $offset = $start + strlen($open); continue; }
        $tail = substr($html, $start);
        if (!preg_match_all('~</?footer\b[^>]*>~i', $tail, $tokens, PREG_OFFSET_CAPTURE)) break;
        $depth = 0; $end = null;
        foreach ($tokens[0] as $token) {
            $depth += stripos($token[0], '</footer') === 0 ? -1 : 1;
            if ($depth === 0) { $end = $start + $token[1] + strlen($token[0]); break; }
        }
        if ($end === null) break;
        // Never drop scripts or styles that the theme printed inside its footer.
        $block = substr($html, $start, $end - $start);
        $keep = '';
        if (preg_match_all('~<(script|style)\b[^>]*>.*?</\1>~is', $block, $assets)) {
            $keep = implode("\n", $assets[0]);
        }
        $html = substr($html, 0, $start) . $keep . substr($html, $end);
        $offset = $start + strlen($keep);
    }
    return $html;
}

/** Retire the known TR fallback once its markup is present in the response. */
function hmth_remove_legacy_script($html, $image) {
    return preg_replace_callback('~<script id="hmt-zonguldak-hero-script-20261124">.*?</script>~s',
        static function ($match) use ($image) {
            return (strpos($match[0], 'var PHOTO="https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg"') !== false
                || strpos($match[0], 'var PHOTO="https://staging.hellomyturkiye.com/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg"') !== false)
                && strpos($match[0], 'function apply()') !== false ? '' : $match[0];
        }, $html, 1);
}

function hmth_home_head($html, $c, $lang) {
    $expected = get_permalink(get_queried_object_id());
    if (!is_string($c['url']) || $c['url'] !== $expected || strpos($expected,trailingslashit(home_url('/')))!==0)
        return $html;
    $split=stripos($html,'</head>');
    $head=substr($html,0,$split);
    $head=preg_replace('~<title\b[^>]*>.*?</title\s*>~is','',$head);
    if (!empty($c['social'])) $c['image']=$c['social'];
    $meta=[
        'description'=>$c['desc'], 'og:title'=>$c['title'], 'og:description'=>$c['desc'],
        'og:url'=>$c['url'], 'og:type'=>'website', 'og:site_name'=>'Hello My Türkiye',
        'og:locale'=>$lang==='en'?'en_US':'tr_TR', 'og:locale:alternate'=>$lang==='en'?'tr_TR':'en_US',
        'og:image'=>$c['image'], 'og:image:secure_url'=>$c['image'], 'og:image:alt'=>$c['alt'],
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
        if ($value === '') continue;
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
    if (empty($found['rank']) || (isset($found['think']) && !$found['think'])) return $head;
    $clean=preg_replace('~<script id="hmth-home-jsonld" type="application/ld\+json">.*?</script>~s','',$clean,1);
    $schema=['@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage',
        'url'=>$url,'name'=>$c['title'],'description'=>$c['desc'],'inLanguage'=>$lang==='en'?'en-US':'tr-TR',
        'image'=>$c['image'],'breadcrumb'=>['@id'=>$url.'#breadcrumb'],'about'=>['@type'=>'City','name'=>$c['name']]];
    return $clean."\n".'<script id="hmth-home-jsonld" type="application/ld+json">'
        .wp_json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
}
add_action('template_redirect',function(){if (hmth_target()) ob_start('hmth_home_transform');},0);
