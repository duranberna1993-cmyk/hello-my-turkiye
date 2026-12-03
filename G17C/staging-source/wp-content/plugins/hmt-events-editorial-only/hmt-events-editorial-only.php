<?php
/**
 * Plugin Name: HMT Events Giriş Düzeni — Zonguldak Test
 * Description: Yalnızca /hmt-test/sehirler/zonguldak/?hmt_konu=events görünümünde giriş yazısını yeniler ve üst işletme vitrininin önüne taşır. Başka konulara, mevcut banner verilerine veya Tatil Planlayıcı'ya müdahale etmez.
 * Version: 0.6.6
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

function hmt_events_intro_only_scope() {
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('events'); }
    if (is_admin() || !is_page(6984)) { return false; }
    $topic = isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : '';
    return $topic === 'events';
}
function hmt_events_resolve_legacy_urls($html) {
    if (!is_string($html) || $html === '') { return $html; }
    $html = str_replace('{{UPLOADS}}', trailingslashit(content_url('/uploads/2026/11/')), $html);
    $html = str_replace(
        'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/',
        trailingslashit(content_url('/uploads/2026/11/')),
        $html
    );
    return preg_replace_callback(
        '~https://hellomyturkiye\.com/hmt-test/sehirler/zonguldak/\?hmt_konu=([a-z0-9_-]+)~i',
        function($match) {
            return hmt_g15_canonical(sanitize_key($match[1]), hmt_g15_lang());
        },
        $html
    );
}
add_action('wp_enqueue_scripts', function () {
    if (!hmt_events_intro_only_scope()) { return; }
    wp_enqueue_style('hmt-events-intro-zng', plugin_dir_url(__FILE__).'assets/events-intro.css', array(), '0.6.6');
    wp_enqueue_style('hmt-events-sections-zng', plugin_dir_url(__FILE__).'assets/events-sections.css', array('hmt-events-intro-zng'), '0.6.6');
    wp_enqueue_style('hmt-events-next-zng', plugin_dir_url(__FILE__).'assets/events-next-five.css', array('hmt-events-sections-zng'), '0.6.6');
    wp_enqueue_style('hmt-events-hero-zng', plugin_dir_url(__FILE__).'assets/events-hero-seo.css', array('hmt-events-intro-zng'), '0.6.7');
    wp_enqueue_style('hmt-events-last-zng', plugin_dir_url(__FILE__).'assets/events-last-two.css', array('hmt-events-next-zng'), '0.6.6');
}, 100);

/** Prevent Astra from outputting a second H1 (the parent page title, Zonguldak)
 * on THIS virtual events route only. The unique H1 inside the hero is kept.
 * Does not modify the shared WordPress page or other 20 routes.
 */
add_filter('astra_the_title_enabled', function($enabled) {
    return hmt_events_intro_only_scope() ? false : $enabled;
}, PHP_INT_MAX);

/** Indexable events-only content: only Zonguldak TR #6984 with ?hmt_konu=events. */
function hmt_events_insert_before_district(string $content, string $sections): string {
    if ($sections === '') {
        return $content;
    }
    $anchor = '<section id="hmtip-district-guide"';
    $offset = strpos($content, $anchor);
    if ($offset === false) {
        return $content . "\n" . $sections;
    }
    return substr_replace($content, "\n" . $sections . "\n", $offset, 0);
}

add_filter('the_content', function ($content) {
    if (!hmt_events_intro_only_scope() || !is_main_query() || !in_the_loop()) { return $content; }
    if (hmt_g15_lang() === 'en') {
        $file = plugin_dir_path(__FILE__) . 'assets/events-en-server.html';
        if (!is_readable($file) || strpos($content, 'id="hmt-events-editorial-intro"') !== false
            || strpos($content, 'id="hmt-events-en-server"') !== false) {
            return $content;
        }
        $html = file_get_contents($file);
        if (!is_string($html)) {
            return $content;
        }
        $html = hmt_events_resolve_legacy_urls($html);
        if (!preg_match('~<section\b[^>]*\bid="hmt-events-five-sections"~', $html, $match, PREG_OFFSET_CAPTURE)) {
            return $content . "\n" . $html;
        }
        $start = $match[0][1];
        $intro = substr($html, 0, $start);
        $cover = strpos($content, 'hmtmotion__cover');
        $close = $cover !== false ? strpos($content, '</header>', $cover) : false;
        if ($close !== false) {
            $content = substr_replace($content, $intro, $close + strlen('</header>'), 0);
        } else {
            $content .= "\n" . $intro;
        }
        return hmt_events_insert_before_district($content, substr($html, $start));
    }

    $sections = array(
        'hmt-events-five-sections' => 'assets/events-first-five-server.html',
        'hmt-events-next-five' => 'assets/events-next-five-server.html',
        'hmt-events-last-two' => 'assets/events-last-two-server.html',
    );
    $editorial = '';
    foreach ($sections as $id => $relative_file) {
        if (strpos($content, 'id="' . $id . '"') !== false) { continue; }
        $file = plugin_dir_path(__FILE__) . $relative_file;
        if (!is_readable($file)) { continue; }
        $html = file_get_contents($file);
        if (is_string($html) && $html !== '') {
            $editorial .= "\n" . hmt_events_resolve_legacy_urls($html);
        }
    }
    return hmt_events_insert_before_district($content, $editorial);
}, 30);


/** v0.6.0: route-specific SEO and editorial hero. Root page #6984 is shared
 * by 21 topics; never persist Rank Math postmeta on that shared WordPress page.
 * No changes to robots directives: staging must remain noindex.
 */
function hmt_events_seo_title() {
    return hmt_g15_lang()==='en' ? 'Zonguldak Events and Festivals | Hello My Türkiye' : 'Zonguldak Etkinlikleri ve Festivalleri | Hello My Türkiye';
}
function hmt_events_seo_description() {
    return hmt_g15_lang()==='en' ? 'Discover Zonguldak concerts, theatres and festivals, with family, nature and cultural experiences.' : 'Zonguldak etkinlikleri, konserler, tiyatrolar ve festivalleri keşfedin. Aile, doğa ve kültür deneyimleriyle Zonguldak’ta neler yapılacağını öğrenin.';
}
function hmt_events_seo_url() {
    return hmt_g15_canonical('events');
}
function hmt_events_cover() {
    $lang = hmt_g15_lang() === 'en' ? 'en' : 'tr';
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'events', $lang);
    if ($selected > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($selected)) {
        $media = wp_get_attachment_image_src($selected, 'full');
        if ($media) {
            $alt = trim((string) get_post_meta($selected, '_wp_attachment_image_alt', true));
            return array(
                'url' => $media[0],
                'width' => $media[1],
                'height' => $media[2],
                'srcset' => wp_get_attachment_image_srcset($selected, 'full') ?: '',
                'selected' => true,
                'alt' => $alt !== '' ? $alt : ($lang === 'en' ? 'Events in Zonguldak' : 'Zonguldak etkinlikleri'),
            );
        }
    }

    $url = content_url('/uploads/2026/11/hmt-events-pixabay-festival.jpg');
    return array(
        'url' => $url,
        'width' => 1280,
        'height' => 853,
        'srcset' => content_url('/uploads/2026/11/hmt-events-pixabay-festival-768x512.jpg') . ' 768w, ' . $url . ' 1280w',
        'alt' => $lang === 'en' ? 'A live concert stage and audience; illustrative event image' : 'Canlı konser sahnesi ve izleyiciler; temsili etkinlik görseli',
    );
}
function hmt_events_seo_image() {
    return hmt_events_cover()['url'];
}
add_filter('rank_math/json_ld', function ($graph) {
    if (!hmt_events_intro_only_scope() || !is_array($graph)) { return $graph; }
    $cover = hmt_events_cover();
    if (empty($cover['selected'])) { return $graph; }
    $image = array('@type' => 'ImageObject', 'url' => $cover['url'], 'width' => $cover['width'], 'height' => $cover['height']);
    foreach ($graph as &$entry) {
        if (!is_array($entry)) { continue; }
        $types = (array) ($entry['@type'] ?? array());
        if (array_intersect($types, array('WebPage', 'CollectionPage'))) { $entry['primaryImageOfPage'] = $image; }
        if (array_intersect($types, array('Article', 'BlogPosting'))) { $entry['image'] = $image; }
    }
    unset($entry);
    return $graph;
}, 999999);
function hmt_events_seo_focus() {
    return hmt_g15_lang()==='en'
        ? 'Zonguldak events, Zonguldak festivals, Zonguldak concerts, Zonguldak theatre'
        : 'Zonguldak etkinlikleri, Zonguldak festivalleri, Zonguldak konserleri, Zonguldak tiyatro etkinlikleri';
}
add_filter('rank_math/frontend/title', function($title) {
    return hmt_events_intro_only_scope() ? hmt_events_seo_title() : $title;
}, 100);
add_filter('pre_get_document_title', function($title) {
    return hmt_events_intro_only_scope() ? hmt_events_seo_title() : $title;
}, 101);
add_filter('rank_math/frontend/description', function($description) {
    return hmt_events_intro_only_scope() ? hmt_events_seo_description() : $description;
}, 100);
add_filter('rank_math/frontend/canonical', function($canonical) {
    return hmt_events_intro_only_scope() ? hmt_events_seo_url() : $canonical;
}, 100);
add_filter('rank_math/opengraph/url', function($url) {
    return hmt_events_intro_only_scope() ? hmt_events_seo_url() : $url;
}, 100);
add_filter('rank_math/opengraph/type', function($type) {
    return hmt_events_intro_only_scope() ? 'website' : $type;
}, 100);
foreach (array('facebook/og_title', 'twitter/twitter_title') as $key) {
    add_filter('rank_math/opengraph/' . $key, function($value) {
        return hmt_events_intro_only_scope() ? hmt_events_seo_title() : $value;
    }, 100);
}
foreach (array('facebook/og_description', 'twitter/twitter_description') as $key) {
    add_filter('rank_math/opengraph/' . $key, function($value) {
        return hmt_events_intro_only_scope() ? hmt_events_seo_description() : $value;
    }, 100);
}
foreach (array('facebook/og_url', 'twitter/twitter_url') as $key) {
    add_filter('rank_math/opengraph/' . $key, function($value) {
        return hmt_events_intro_only_scope() ? hmt_events_seo_url() : $value;
    }, 100);
}
foreach (array('facebook/image', 'twitter/image') as $key) {
    add_filter('rank_math/opengraph/' . $key, function($url) {
        return hmt_events_intro_only_scope() ? hmt_events_seo_image() : $url;
    }, 100);
}
/** Rank Math focus keyword is a post meta field: supply a route-specific value
 * when rendering this topic, without overwriting metadata of 20 other routes.
 * Rank Math's editor-side numeric score is NOT calculated for this virtual route.
 */
add_filter('get_post_metadata', function($value, $object_id, $meta_key, $single) {
    if ((int)$object_id === 6984 && $meta_key === 'rank_math_focus_keyword' && hmt_events_intro_only_scope()) {
        $keyword = hmt_events_seo_focus();
        return $single ? $keyword : array($keyword);
    }
    return $value;
}, 100, 4);

/** Indexable first-response text, not just late-rendered JavaScript. */
add_filter('the_content', function($content) {
    if (!hmt_events_intro_only_scope() || !is_main_query() || !in_the_loop()) { return $content; }
    $en = hmt_g15_lang()==='en';
    $previous = $en
        ? 'Follow official announcements for cultural events and local experiences.'
        : 'Kültür, sanat ve yerel etkinlikleri resmî duyurulardan takip edin.';
    $replacement = $en
        ? 'Discover festivals, concerts, theatre, family activities and outdoor experiences in Zonguldak. Explore the city’s culture, coal heritage and Black Sea coast in one guide.'
        : 'Zonguldak’ta festival, konser, tiyatro, aile etkinlikleri ve doğa deneyimlerini keşfedin. Şehrin kültürünü, Karaelmas mirasını ve Karadeniz kıyılarını tek rehberde tanıyın.';
    $content = str_replace($previous, $replacement, $content);
    // On this virtual route alone, turn the former city H1 into a visual badge.
    // Preserve its attributes and text, but free the single H1 for the topic.
    $content = preg_replace_callback('~<h1\b([^>]*)>(.*?)</h1>~isu', function($m) {
        if (trim(wp_strip_all_tags($m[2])) !== 'Zonguldak') { return $m[0]; }
        $attrs = $m[1];
        if (preg_match('~\bclass\s*=\s*(["\'])(.*?)\1~isu', $attrs)) {
            $attrs = preg_replace_callback('~\bclass\s*=\s*(["\'])(.*?)\1~isu', function($cm) {
                return 'class=' . $cm[1] . esc_attr(trim($cm[2] . ' hmt-events-hero-city-pill')) . $cm[1];
            }, $attrs, 1);
        } else { $attrs .= ' class="hmt-events-hero-city-pill"'; }
        return '<span' . $attrs . '>' . $m[2] . '</span>';
    }, $content, 1);
    // The actual topic H1 is now rendered on the server, not changed only by JS.
    $pattern = $en
        ? '~<h2\b([^>]*)>\s*Events\s*(?:&amp;|&)\s*Experiences\s*</h2>~iu'
        : '~<h2\b([^>]*)>\s*Etkinlik\s*(?:&amp;|&)\s*Deneyimler\s*</h2>~iu';
    $content = preg_replace_callback($pattern, function($m) use ($en) {
        $attrs = $m[1];
        if (preg_match('~\bclass\s*=\s*(["\'])(.*?)\1~isu', $attrs)) {
            $attrs = preg_replace_callback('~\bclass\s*=\s*(["\'])(.*?)\1~isu', function($cm) {
                return 'class=' . $cm[1] . esc_attr(trim($cm[2] . ' hmt-events-hero-main-title')) . $cm[1];
            }, $attrs, 1);
        } else { $attrs .= ' class="hmt-events-hero-main-title"'; }
        return '<h1' . $attrs . '>' . ($en?'Zonguldak Events and Festivals':'Zonguldak Etkinlikleri ve Festivalleri') . '</h1>';
    }, $content, 1);
    // Separate translucent event slogan; no literal design labels visible.
    if (strpos($content, 'class="hmt-events-hero-eyebrow"') === false) {
        $content = preg_replace('~(<h1\b[^>]*\bhmt-events-hero-main-title\b[^>]*>)~iu',
            '<span class="hmt-events-hero-eyebrow">'.($en?'THE CITY OF KARAELMAS · RHYTHM OF THE BLACK SEA':'KARAELMASIN ŞEHRİ · KARADENİZ’İN RİTMİ').'</span>$1',
            $content, 1);
    }
    // Actual HTML image with natural dimensions and a responsive srcset.
    // The browser script moves the image into the hero if the shortcode wraps the city badge.
    if (strpos($content, 'id="hmt-events-hero-photo"') === false) {
        $cover = hmt_events_cover();
        $responsive = $cover['srcset'] !== ''
            ? 'srcset="' . esc_attr($cover['srcset']) . '" sizes="(max-width:760px) 100vw, 1200px" ' : '';
        $img = '<img id="hmt-events-hero-photo" class="hmt-events-hero-photo" '
             . 'src="' . esc_url($cover['url']) . '" ' . $responsive
             . 'width="' . (int) $cover['width'] . '" height="' . (int) $cover['height'] . '" '
             . 'alt="' . esc_attr($cover['alt']) . '" '
             . 'loading="eager" decoding="async" fetchpriority="high">';
        $content = preg_replace('~(<span\b[^>]*\bhmt-events-hero-city-pill\b[^>]*>)~iu', $img . '$1', $content, 1);
    }
    $content = str_replace('Rehberi oku ↓', $en?'Explore Zonguldak events ↓':'Zonguldak etkinlik rehberini keşfet ↓', $content);
    $content = str_replace('Read the guide ↓', $en?'Explore Zonguldak events ↓':'Rehberi oku ↓', $content);
    if (!$en && strpos($content, 'id="hmt-events-editorial-intro"') === false) {
        $cover = strpos($content, 'hmtmotion__cover');
        $close = $cover !== false ? strpos($content, '</header>', $cover) : false;
        if ($close !== false) {
            $intro = <<<'HMT_EVENTS_INTRO'
<section id="hmt-events-editorial-intro" aria-label="Zonguldak etkinlik ve deneyim rehberi" data-hmt-motif-version="0.2.0">
  <div class="hmt-e-motif-surface">
    <div class="hmt-e-motif-mark hmt-e-motif-mark--tl" aria-hidden="true"></div>
    <div class="hmt-e-motif-mark hmt-e-motif-mark--br" aria-hidden="true"></div>
    <div class="hmt-e-motif-ribbon" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="hmt-e-eyebrow"><span class="hmt-e-eyebrow-symbol" aria-hidden="true">✦</span> ŞEHRİN RİTMİNİ KEŞFET · ZONGULDAK</div>
  <h2>Zonguldak'ta Etkinlikler, Festivaller ve Deneyimler</h2>
  <p class="hmt-e-lead">Zonguldak'ta bir gününüzü konserle tamamlayabilir, bir hafta sonunu yerel festivallere ayırabilir, başka bir gün maden kültürünün izinden giderek şehri bambaşka bir açıdan tanıyabilirsiniz. Karadeniz Ereğli'nin sahil yaşamından Devrek'in baston ustalarına, Filyos'un tarihî kıyılarından Gümeli'nin ormanlarına kadar her ilçe kendi hikâyesini sunar.</p>
  <p class="hmt-e-context">Kültür ve sanata meraklıysanız tiyatro, konser, sergi ve söyleşilere; yerel yaşamı tanımak istiyorsanız geleneksel şenliklere, yöresel lezzetlere ve el sanatlarına göz atabilirsiniz. Çocuklu aileler müze ve yaşa uygun atölyeleri, doğaseverler ise mevsime göre sahil yürüyüşlerini, mağara ve yayla keşiflerini değerlendirebilir. Zonguldak'ta yaşayanlar için de hafta sonunu farklılaştıracak pek çok seçenek vardır.</p>
  <p class="hmt-e-context">Bu rehber, yıl boyunca tanıyabileceğiniz deneyimleri belirli tarihlerde düzenlenen etkinliklerden ayrı sunar. Böylece ziyaretiniz sırasında bir festival olmasa bile ilginize, bulunduğunuz ilçeye ve zamanınıza uygun bir keşif bulabilirsiniz.</p>
    <div class="hmt-e-motif-rule" aria-hidden="true"><span></span><i>◆</i><span></span></div>
  </div>
  <div class="hmt-e-grid">
    <div class="hmt-e-panel"><span class="hmt-e-tag">KÜLTÜR · SANAT · ŞEHİR YAŞAMI</span><h3>Kültür ve Sanatla Zonguldak</h3><p>Zonguldak merkezde ve Karadeniz Ereğli'de düzenlenen konserler, tiyatro gösterileri, sergiler ve kültür buluşmaları şehir yaşamının canlı parçalarıdır. Bir akşam tiyatro izlemek, yerel sanatçıları dinlemek veya bir sergiyle Zonguldak'ın farklı yüzünü tanımak istiyorsanız kültür merkezi ve belediye programları iyi bir başlangıçtır. Etkinlik kartlarında tarih, mekân, yaş aralığı ve katılım koşulları doğrulandıkça yer alır; hangi programın size uygun olduğunu kolayca seçebilirsiniz.</p></div>
    <div class="hmt-e-panel"><span class="hmt-e-tag">FESTİVAL · DOĞA · YEREL DENEYİM</span><h3>Şehrin Festivallerinden Doğa Deneyimlerine</h3><p>Devrek Baston ve Kültür Festivali ile Karadeniz Ereğli'nin kültür-sanat buluşmaları, Zonguldak'ın yerel kimliğini tanımanın keyifli yollarıdır. Festivallerin dışında Devrek'te geleneksel baston işçiliğini, merkezde madencilik mirasını, Filyos'ta antik dönem izlerini ve uygun hava koşullarında yayla ile kıyı rotalarını keşfedebilirsiniz. Günübirlik gelenler için kısa şehir deneyimleri, tatilciler için farklı ilçelere yayılan seçenekler ve yerel halk için yeniden keşfedilecek duraklar bir aradadır.</p></div>
  </div>
  <p class="hmt-e-foot">Festival ve gösteri programları yıllara göre değişebilir. Güncel tarih, bilet, yaş sınırı ve erişilebilirlik bilgileri doğrulanmış etkinlik kayıtlarında gösterilir; henüz ilan edilmemiş programlar yaklaşan etkinlik olarak sunulmaz.</p>
</section>
HMT_EVENTS_INTRO;
            $content = substr_replace($content, $intro, $close + strlen('</header>'), 0);
        }
    }
    return $content;
}, 35);

add_action('wp_head', function () {
    if (!hmt_events_intro_only_scope()) { return; }
    $cover = hmt_events_cover();
    $responsive = $cover['srcset'] !== ''
        ? ' imagesrcset="' . esc_attr($cover['srcset']) . '" imagesizes="(max-width:760px) 100vw, 1200px"' : '';
    echo '<link rel="preload" as="image" href="' . esc_url($cover['url']) . '"' . $responsive . ' fetchpriority="high">' . "\n";
}, 3);


/** v0.6.1: last-resort deduplication in this route's <head> only.
 * The test site has Rank Math + another active SEO layer. Core Rank Math
 * filters updated title/OG but the page still emitted generic description,
 * root canonical and duplicate og:title/description. Do not alter other routes.
 * This buffer spans just wp_head(), never the 12 content sections.
 */
add_action('wp_head', function() {
    if (!hmt_events_intro_only_scope()) { return; }
    ob_start();
    $GLOBALS['hmt_events_seo_wp_head_buffer_level'] = ob_get_level();
}, -99999);
add_action('wp_head', function() {
    if (!hmt_events_intro_only_scope()) { return; }
    if (empty($GLOBALS['hmt_events_seo_wp_head_buffer_level']) ||
        ob_get_level() !== (int)$GLOBALS['hmt_events_seo_wp_head_buffer_level']) { return; }
    $head = ob_get_clean();
    unset($GLOBALS['hmt_events_seo_wp_head_buffer_level']);
    // Remove only these single-route conflicting SEO properties; keep robots,
    // OG image and other social data from Rank Math intact.
    $head = preg_replace_callback('~<meta\b[^>]*>~iu', function($match) {
        $tag = $match[0];
        $name = '(?:description|og:title|og:description|og:url|twitter:title|twitter:description)';
        if (preg_match('~\b(?:name|property)\s*=\s*[\"\']' . $name . '[\"\']~iu', $tag)) {
            return '';
        }
        return $tag;
    }, $head);
    $seen_social = array();
    $head = preg_replace_callback('~<meta\b[^>]*>~iu', function($match) use (&$seen_social) {
        $tag = $match[0];
        foreach (array('og:type','og:site_name','og:locale','og:locale:alternate','twitter:card') as $key) {
            $double = 'property="' . $key . '"';
            $named  = 'name="' . $key . '"';
            $single = "property='" . $key . "'";
            $named_single = "name='" . $key . "'";
            if (stripos($tag,$double)===false && stripos($tag,$named)===false &&
                stripos($tag,$single)===false && stripos($tag,$named_single)===false) { continue; }
            if (isset($seen_social[$key])) { return ''; }
            $seen_social[$key] = true;
            break;
        }
        return $tag;
    }, $head);
    $head = preg_replace_callback('~<link\b[^>]*>~iu', function($match) {
        return preg_match('~\brel\s*=\s*[\"\']canonical[\"\']~iu', $match[0]) ? '' : $match[0];
    }, $head);
    $meta = array(
        array('name','description',hmt_events_seo_description()),
        array('property','og:title',hmt_events_seo_title()),
        array('property','og:description',hmt_events_seo_description()),
        array('property','og:url',hmt_events_seo_url()),
        array('name','twitter:title',hmt_events_seo_title()),
        array('name','twitter:description',hmt_events_seo_description()),
    );
    echo $head;
    foreach ($meta as $item) {
        echo '<meta ' . $item[0] . '="' . esc_attr($item[1]) . '" content="' . esc_attr($item[2]) . '">' . "\n";
    }
    echo '<link rel="canonical" href="' . esc_url(hmt_events_seo_url()) . '">' . "\n";
}, PHP_INT_MAX);
