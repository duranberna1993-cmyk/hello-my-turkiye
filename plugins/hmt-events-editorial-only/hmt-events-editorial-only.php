<?php
/**
 * Plugin Name: HMT Events Giriş Düzeni — Zonguldak Test
 * Description: Yalnızca /hmt-test/sehirler/zonguldak/?hmt_konu=events görünümünde giriş yazısını yeniler ve üst işletme vitrininin önüne taşır. Başka konulara, mevcut banner verilerine veya Tatil Planlayıcı'ya müdahale etmez.
 * Version: 0.6.6
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

function hmt_events_resolved_scope() {
    if (function_exists('hmt_g15_target_scope')) { return hmt_g15_target_scope('events'); }
    return null;
}
function hmt_events_intro_only_scope() {
    if (hmt_events_resolved_scope() !== null) { return true; }
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('events'); }
    if (is_admin() || !is_page(6984)) { return false; }
    $topic = isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : '';
    return $topic === 'events';
}
function hmt_events_resolve_legacy_urls($html) {
    if (!is_string($html) || $html === '') { return $html; }
    $html = str_replace('{{UPLOADS}}', trailingslashit(content_url('/uploads/2026/11/')), $html);
    $html = hmt_events_centralize_photos($html);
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

function hmt_events_shared_city_data($city, $lang) {
    if (!is_string($city) || !preg_match('/^[a-z0-9-]+$/D',$city) || !in_array($lang,array('tr','en'),true)) return array();
    static $cache = array();
    $key = $city . ':' . $lang;
    if (isset($cache[$key])) { return $cache[$key]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/events/' . sanitize_file_name($city) . '.json';
    if (!is_readable($file)) { return $cache[$key] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) {
        return $cache[$key] = array();
    }
    return $cache[$key] = $decoded[$lang];
}
/** Ortak TR/EN metinler tek merkezî kaynaktan (shared.json); Zonguldak rota metinleri buradan etkilenmez. */
function hmt_events_shared_texts($lang) {
    if (!in_array($lang, array('tr','en'), true)) return array();
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/events/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}
/** Common events layout. The approved Zonguldak editorial route remains unchanged. */
function hmt_events_shared_link($label, $href, $class) {
    $internal = preg_match('/^\?hmt_konu=[a-z_]+$/D', $href);
    $url = $internal ? $href : esc_url($href, array('https'));
    if (!$url || $label === '') return '';
    return '<a class="'.esc_attr($class . ($internal && $class === 'hmt-es-button' ? ' hmt-es-button--internal' : (!$internal && in_array($class,array('hmt-e2-link','hmt-e3-btn'),true) ? ' '.$class.'--external' : ''))).'" href="'.esc_attr($url).'"'.($internal ? '' : ' target="_blank" rel="noopener noreferrer"').'>' . esc_html($label) . ' <span aria-hidden="true">'.($internal ? '→' : '↗').'</span></a>';
}
function hmt_events_shared_links($links, $class) {
    $out = '';
    foreach ((array)$links as $link) {
        if (is_array($link)) $out .= hmt_events_shared_link((string)($link[0] ?? ''), (string)($link[1] ?? ''), $class);
    }
    return $out;
}
function hmt_events_city_media($city, $file) {
    if (!preg_match('/^[a-z0-9-]+$/D',$city) || !is_string($file) || !preg_match('/^[a-z0-9_-]+\.(?:webp|jpg|jpeg|png)$/D',$file)) return null;
    $rel = 'hmt-central-core/modules/integrated-pilot/data/events/media/'.$city.'/'.$file;
    $path = WP_PLUGIN_DIR.'/'.$rel;
    if (!is_readable($path) || is_link($path) || realpath($path) !== $path) return null;
    $size = @getimagesize($path);
    if (!$size || !in_array($size['mime'],array('image/webp','image/jpeg','image/png'),true)) return null;
    return array('url'=>plugins_url($rel),'width'=>(int)$size[0],'height'=>(int)$size[1],'srcset'=>'');
}
/**
 * Zonguldak editoryal etkinlik fotoğraflarının kalıcı içerik kimlikleri.
 * Kaynak: staging'den gelen dört statik HTML dosyası (TR 3 + EN 1); kimlik
 * içerik kaydına sabittir, dosya adından veya sıradan türetilmez. TR/EN
 * aynı kimliği kullanır; alt metin dilin medya kaydından gelir.
 */
function hmt_events_zonguldak_photo_identities() {
    return array(
        'hmt-events-pixabay-festival-768x512.jpg' => 'event-festival',
        'hmt-events-pixabay-tiyatro-768x415.jpg' => 'event-theatre',
        'hmt-events-pixabay-orman-768x512.jpg' => 'event-nature',
        'hmt-events-kiyi-pixabay-1280-768x512.jpg' => 'event-waterfront',
        'hmt-events-zanaat-pixabay-1280-768x512.jpg' => 'event-crafts',
        'hmt-events-yogurt-pixabay-1280-768x512.jpg' => 'event-local-food',
        'hmt-events-cocuk-atolye-pixabay-1280-768x497.jpg' => 'event-children',
        'hmt-events-butce-dostu-pixabay-1280-768x512.jpg' => 'event-budget',
        'hmt-events-gece-konser-pixabay-1280-768x512.jpg' => 'event-evening',
        'hmt-events-sonbahar-orman-pixabay-1280-768x512.jpg' => 'event-seasonal',
    );
}
function hmt_events_zonguldak_photo_identity($file) {
    $map = hmt_events_zonguldak_photo_identities();
    return (string) ($map[basename((string) $file)] ?? '');
}
/** Ortak şehir kartlarının kalıcı kimlikleri: kart sırası sabit, fotoğraf
 * dosyası şehir verisiyle değişse de kimlik karta bağlıdır. */
function hmt_events_shared_card_identities() {
    return array('event-festival', 'event-theatre', 'event-nature', 'event-waterfront', 'event-crafts', 'event-local-food', 'event-children', 'event-budget', 'event-evening', 'event-seasonal');
}
/** Panel fotoğraf etiketi: ortak şehirlerde experience_sections başlığı
 * (image_id eşleşmesiyle), aksi halde onaylı sabit TR etiket haritası. */
function hmt_events_photo_label($identity, $city = '') {
    $identity = sanitize_key((string) $identity);
    if ($identity === '') { return ''; }
    $city = sanitize_key((string) $city);
    if ($city !== '' && $city !== 'zonguldak') {
        $cd = hmt_events_shared_city_data($city, 'tr');
        foreach ((array) ($cd['experience_sections'] ?? array()) as $s) {
            if (!is_array($s) || empty($s['image_id'])) { continue; }
            if (sanitize_key((string) $s['image_id']) === $identity) {
                $t = trim((string) ($s['title'] ?? ''));
                if ($t !== '') { return $t; }
            }
        }
    }
    $labels = array(
        'event-festival' => 'Festivaller ve geleneksel şenlikler',
        'event-theatre' => 'Kültür, sanat ve sahne etkinlikleri',
        'event-nature' => 'Doğa, macera ve açık hava deneyimleri',
        'event-waterfront' => 'Açık hava ve su kıyısı deneyimleri',
        'event-crafts' => 'Geleneksel el sanatları ve atölyeler',
        'event-local-food' => 'Yöresel lezzet deneyimleri',
        'event-children' => 'Çocuklar ve aileler için etkinlikler',
        'event-budget' => 'Ücretsiz ve bütçe dostu etkinlikler',
        'event-evening' => 'Akşam deneyimleri',
        'event-seasonal' => 'Mevsimlere göre deneyimler',
    );
    return (string) ($labels[$identity] ?? $identity);
}
/**
 * Statik Zonguldak HTML gövdesindeki <img> elemanlarını merkezî sözleşmeye
 * bağlar: kalıcı kimlik üzerinden seçili medya varsa src/srcset/boyut/alt
 * tutarlı biçimde değiştirilir; seçim yoksa onaylı kaynak HTML birebir kalır.
 */
function hmt_events_centralize_photos($html) {
    if (!is_string($html) || $html === '' || strpos($html, '<img') === false
        || !function_exists('hmt_dc_cm_editorial_context') || !function_exists('hmt_dc_cm_editorial_key')) {
        return $html;
    }
    return preg_replace_callback('~<img\b[^>]*>~i', function ($m) {
        $tag = $m[0];
        if (!preg_match('~src="([^"]+)"~i', $tag, $src)) { return $tag; }
        $identity = '';
        if (preg_match('~data-hmt-img="([a-z0-9-]+)"~i', $tag, $mident)) { $identity = sanitize_key((string) $mident[1]); }
        if ($identity === '') { $identity = hmt_events_zonguldak_photo_identity($src[1]); }
        if ($identity === '') { return $tag; }
        $context = hmt_dc_cm_editorial_context('events', $identity, 0, array('city' => 'zonguldak', 'topic' => 'events', 'size' => 'large', 'mode' => 'id'));
        if (hmt_dc_cm_editorial_key($context) === '') { return $tag; }
        $id = (int) apply_filters('hmt_editorial_image_id', 0, $context);
        if ($id < 1 || !class_exists('HMT_IP_Motion_City') || !HMT_IP_Motion_City::public_image_attachment($id)) { return $tag; }
        $media = wp_get_attachment_image_src($id, 'large');
        if (!$media || empty($media[0])) { return $tag; }
        $tag = str_replace('src="' . $src[1] . '"', 'src="' . esc_url($media[0]) . '"', $tag);
        $tag = preg_replace('~\s(srcset|sizes)="[^"]*"~i', '', $tag);
        $tag = preg_replace('~\swidth="\d+"~i', ' width="' . (int) $media[1] . '"', $tag, 1);
        $tag = preg_replace('~\sheight="\d+"~i', ' height="' . (int) $media[2] . '"', $tag, 1);
        $alt = trim((string) get_post_meta($id, '_wp_attachment_image_alt', true));
        if ($alt !== '' && preg_match('~\salt="([^"]*)"~i', $tag, $malt)) {
            $tag = str_replace('alt="' . $malt[1] . '"', 'alt="' . esc_attr($alt) . '"', $tag);
        }
        return $tag;
    }, $html);
}
function hmt_events_photo_identity($name, $local = null) {
    $raw = '';
    if (is_array($local) && !empty($local['file'])) { $raw = (string) $local['file']; }
    elseif (is_string($name) && $name !== '') { $raw = $name; }
    if ($raw === '') return '';
    $stem = preg_replace('~\.(?:jpg|jpeg|png|webp)$~iD', '', (string) basename($raw));
    $stem = preg_replace('~^hmt-events-~', '', $stem);
    $stem = preg_replace('~-(?:pixabay|768x\d+|1280x\d+|1280|1024x\d+)+~', '', $stem);
    return preg_match('/^[a-z0-9-]+$/D', (string) $stem) ? 'event-'.$stem : '';
}
function hmt_events_central_photos($city = '', $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $out = array();
    if ($city === '' || $city === 'zonguldak') {
        foreach (hmt_events_zonguldak_photo_identities() as $name => $identity) {
            $out[] = array('identity' => $identity, 'src' => content_url('/uploads/2026/11/' . $name), 'alt' => hmt_events_photo_label($identity, 'zonguldak'));
        }
        return $out;
    }
    $cards = hmt_events_shared_card_identities();
    $defaults = array('hmt-events-pixabay-festival-768x512.jpg','hmt-events-pixabay-tiyatro-768x415.jpg','hmt-events-pixabay-orman-768x512.jpg','hmt-events-kiyi-pixabay-1280-768x512.jpg','hmt-events-zanaat-pixabay-1280-768x512.jpg','hmt-events-yogurt-pixabay-1280-768x512.jpg','hmt-events-cocuk-atolye-pixabay-1280-768x497.jpg','hmt-events-butce-dostu-pixabay-1280-768x512.jpg','hmt-events-gece-konser-pixabay-1280-768x512.jpg','hmt-events-sonbahar-orman-pixabay-1280-768x512.jpg');
    $cd_tr = hmt_events_shared_city_data($city, 'tr');
    $sec_files = array(); $sec_ids = array();
    foreach ((array) ($cd_tr['experience_sections'] ?? array()) as $i => $s) {
        if (!is_array($s)) { continue; }
        if (!empty($s['image_file'])) { $sec_files[(int) $i] = (string) $s['image_file']; }
        if (!empty($s['image_id'])) { $sec_ids[(int) $i] = sanitize_key((string) $s['image_id']); }
    }
    foreach ($cards as $idx => $identity) {
        if (isset($sec_ids[$idx + 2]) && $sec_ids[$idx + 2] !== '') { $identity = $sec_ids[$idx + 2]; }
        $file = $idx >= 3 ? (string) ($sec_files[$idx + 2] ?? '') : '';
        if ($idx === 3 && empty($cd_tr['experience_sections'][5] ?? null)) { $file = 'hmt-events-butce-dostu-pixabay-1280-768x512.jpg'; }
        if ($file === '') { $file = $defaults[$idx]; }
        $media = hmt_events_city_media($city, $file);
        $out[] = array('identity' => $identity, 'src' => $media ? $media['url'] : content_url('/uploads/2026/11/' . $file), 'alt' => hmt_events_photo_label($identity, $city));
    }
    return $out;
}
function hmt_events_shared_photo($name, $alt, $class = '', $local = null, $identity = '') {
    $identity = $identity !== '' ? $identity : hmt_events_photo_identity($name, $local);
    if ($identity !== '' && function_exists('hmt_dc_cm_editorial_context') && function_exists('hmt_dc_cm_editorial_key')) {
        $scope = hmt_events_resolved_scope();
        $city = $scope && empty($scope['is_zonguldak']) ? (string) $scope['city'] : 'zonguldak';
        $lang = $scope ? (string) $scope['lang'] : (function_exists('hmt_g15_lang') && hmt_g15_lang() === 'en' ? 'en' : 'tr');
        $context = hmt_dc_cm_editorial_context('events', $identity, 0, array('city'=>sanitize_key($city),'topic'=>'events','size'=>'large','mode'=>'id'));
        if (hmt_dc_cm_editorial_key($context) !== '') {
            $id = (int) apply_filters('hmt_editorial_image_id', 0, $context);
            if ($id > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($id)) {
                $media = wp_get_attachment_image_src($id, 'large');
                if ($media && !empty($media[0])) {
                    $local = array('url'=>$media[0],'width'=>(int) $media[1],'height'=>(int) $media[2],'srcset'=>'');
                    $selected_alt = trim((string) get_post_meta($id, '_wp_attachment_image_alt', true));
                    if ($selected_alt !== '') { $alt = $selected_alt; }
                }
            }
        }
    }
    if (is_array($local)) return '<img'.($class ? ' class="'.esc_attr($class).'"' : '').' src="'.esc_url($local['url']).'" width="'.(int)$local['width'].'" height="'.(int)$local['height'].'" loading="lazy" decoding="async" alt="'.esc_attr($alt).'">';
    if (!preg_match('/^hmt-events-[a-z0-9-]+\.jpg$/D', $name)) return '';
    return '<img'.($class ? ' class="'.esc_attr($class).'"' : '').' src="'.esc_url(content_url('/uploads/2026/11/'.$name)).'" width="768" height="'.(strpos($name,'768x415')!==false?415:(strpos($name,'768x497')!==false?497:512)).'" loading="lazy" decoding="async" alt="'.esc_attr($alt).'">';
}
function hmt_events_shared_defaults($lang, $cn) {
    $en = $lang === 'en';
    $t = hmt_events_shared_texts($lang);
    $labels = $en ? array('Current programmes','Festivals & traditions','Culture, art & theatre','Nature & outdoor experiences','Local heritage','Outdoor & waterfront experiences','Traditional crafts & workshops','Local food experiences','Children & families','Free & budget-friendly activities','Evening experiences','Experiences by season') : array('Güncel programlar','Festivaller ve geleneksel şenlikler','Kültür, sanat ve sahne etkinlikleri','Doğa, macera ve açık hava deneyimleri','Yerel miras ve kültür','Açık hava ve su kıyısı deneyimleri','Geleneksel el sanatları ve atölyeler','Yöresel lezzet deneyimleri','Çocuklar ve aileler için etkinlikler','Ücretsiz ve bütçe dostu etkinlikler','Akşam deneyimleri','Mevsimlere göre deneyimler');
    $texts = $en ? array('Check announced dates, venues, availability and admission directly with the organiser.','Explore announced local celebrations; dates from previous years are not upcoming dates.','Check current theatre, concert and exhibition programmes before travelling.','Choose accessible routes according to the weather and local conditions.','Explore the heritage guide for documented historical and cultural sites.','Choose open public spaces and approved walking routes; check access before visiting.','Contact workshops before visiting; participation and opening times vary.','Explore local restaurants and markets; check opening times.','Check age limits, registration and accessibility for family programmes.','Check admission and transport costs before planning a visit.','Check evening programmes and arrange your return transport.','Plan according to weather, season and published programmes.') : array('İlan edilen tarih, mekân, bilet ve katılım koşullarını organizatörden doğrulayın.','Yerel şenlik duyurularını takip edin; geçmiş yılların tarihleri yaklaşan program değildir.','Tiyatro, konser ve sergi programlarını yola çıkmadan kontrol edin.','Hava ve yerel koşullara uygun, erişime açık rotaları seçin.','Doğrulanmış tarihî ve kültürel noktalar için şehir rehberini inceleyin.','Erişime açık kamusal alanları ve yürüyüş rotalarını seçin.','Atölyelerle önceden iletişime geçin; katılım ve açık saatler değişebilir.','Yerel restoran ve pazarları keşfedin; açık saatleri kontrol edin.','Aile programlarının yaş sınırını, kayıt ve erişilebilirlik şartlarını kontrol edin.','Giriş ve ulaşım ücretlerini ziyaret öncesi öğrenin.','Akşam programını ve dönüş ulaşımını önceden planlayın.','Hava durumuna, mevsime ve yayımlanmış programlara göre plan yapın.');
    $topics = array('','','','places','history','places','shopping','restaurants','places','places','transport','places');
    $link_label = $en ? 'Explore the guide' : 'Rehberi keşfet';
    if (isset($t['experience_defaults'][11]) && is_array($t['experience_defaults'][11])) {
        $labels = $texts = $topics = array();
        $link_label = (string)($t['experience_link_label'] ?? $link_label);
        foreach ($t['experience_defaults'] as $d) {
            if (!is_array($d)) { continue; }
            $labels[] = (string)($d['title'] ?? '');
            $texts[] = (string)($d['text'] ?? '');
            $topics[] = (string)($d['topic'] ?? '');
        }
    }
    $sections = array();
    foreach ($labels as $i => $label) $sections[] = array('title'=>$label,'tag'=>$label,'paragraphs'=>array($texts[$i]),'links'=>$topics[$i] ? array(array($link_label, '?hmt_konu='.$topics[$i])) : array());
    return $sections;
}
function hmt_events_shared_body($city, $lang, $province) {
    $scope = hmt_events_resolved_scope();
    if (!$scope || !empty($scope['is_zonguldak']) || $scope['city'] !== $city || $scope['lang'] !== $lang) return null;
    $cd = hmt_events_shared_city_data($city, $lang);
    // Only replace the duplicate generic record list when the curated JSON actually supplies records.
    if (empty($cd['cards'])) return null;
    $en = $lang === 'en';
    $b = hmt_events_shared_texts($lang)['body'] ?? array();
    $s1 = is_array($b['sections'][0] ?? null) ? $b['sections'][0] : array();
    $s2 = is_array($b['sections'][1] ?? null) ? $b['sections'][1] : array();
    return array('content'=>(string)($b['content'] ?? ($en ? 'Check the current programme before visiting. The guide separates dated events from year-round experiences.' : 'Ziyaret öncesinde güncel programı kontrol edin. Rehber, tarihli etkinlikleri yıl boyunca yaşanabilecek deneyimlerden ayrı sunar.')), 'sections'=>array(
        array('heading'=>(string)($s1['heading'] ?? ($en?'Where to check the calendar':'Takvimi nereden takip etmeli?')), 'paragraphs'=>array((string)($s1['paragraphs'][0] ?? ($en?'Check the venue, time, tickets and registration with the organiser.':'Mekânı, saati, bileti ve kayıt koşullarını organizatörden doğrulayın.')))),
        array('heading'=>(string)($s2['heading'] ?? ($en?'Plan one alternative':'Boş kalan zamana bir deneyim seçin')), 'paragraphs'=>array((string)($s2['paragraphs'][0] ?? ($en?'Choose an alternative from the city guide if a programme changes.':'Program değişirse şehir rehberinden alternatif bir keşif seçin.'))))));
}
function hmt_events_shared_intro($city, $lang, $prov) {
    $en = $lang === 'en'; $cn = (string)($prov[$lang] ?? ucfirst($city));
    $cd = hmt_events_shared_city_data($city, $lang);
    $id = hmt_events_shared_texts($lang)['intro_defaults'] ?? array();
    $sh_title = isset($id['title']) ? str_replace('CITY_NAME', $cn, (string) $id['title']) : null;
    $title = (string)($cd['intro_title'] ?? ($sh_title ?? ($en ? 'Events, festivals and experiences in '.$cn : $cn.' · Etkinlikler, Festivaller ve Deneyimler')));
    $lead = (string)($cd['intro_lead'] ?? ($id['lead'] ?? ($en ? 'Explore the city through its published programmes and local experiences.' : 'Şehri yayımlanmış programlar ve yerel deneyimlerle keşfedin.')));
    $out = '<section id="hmt-events-editorial-intro" aria-label="'.esc_attr($title).'" data-hmt-motif-version="0.2.0"><div class="hmt-e-motif-surface"><div class="hmt-e-motif-mark hmt-e-motif-mark--tl" aria-hidden="true"></div><div class="hmt-e-motif-mark hmt-e-motif-mark--br" aria-hidden="true"></div><div class="hmt-e-motif-ribbon" aria-hidden="true"><i></i><i></i><i></i></div><div class="hmt-e-eyebrow"><span class="hmt-e-eyebrow-symbol" aria-hidden="true">✦</span> '.esc_html($cd['intro_eyebrow'] ?? $cn).'</div><h2>'.esc_html($title).'</h2><p class="hmt-e-lead">'.esc_html($lead).'</p>';
    foreach ((array)($cd['intro_context'] ?? array()) as $p) $out .= '<p class="hmt-e-context">'.esc_html($p).'</p>';
    $out .= '<div class="hmt-e-motif-rule" aria-hidden="true"><span></span><i>◆</i><span></span></div></div><div class="hmt-e-grid">';
    foreach ((array)($cd['panels'] ?? ($id['panels'] ?? array(array('kicker'=>$en?'CULTURE & ART':'KÜLTÜR & SANAT','title'=>$en?'Local programmes':'Yerel programlar','text'=>$en?'Check official announcements.':'Resmî duyuruları takip edin.'),array('kicker'=>$en?'EXPERIENCES':'DENEYİMLER','title'=>$en?'Explore the guide':'Rehberi keşfedin','text'=>$en?'Choose experiences suited to your visit.':'Ziyaretinize uygun deneyimleri seçin.')))) as $p) $out .= '<div class="hmt-e-panel"><span class="hmt-e-tag">'.esc_html($p['kicker']).'</span><h3>'.esc_html($p['title']).'</h3><p>'.esc_html($p['text']).'</p></div>';
    return $out.'</div><p class="hmt-e-foot">'.esc_html($cd['foot_note'] ?? ($id['foot_note'] ?? ($en?'Dates and admission may change.':'Tarihler ve katılım koşulları değişebilir.'))).'</p></section>';
}
function hmt_events_shared_records($cards, $lang) {
    $en = $lang === 'en'; $r = hmt_events_shared_texts($lang)['records'] ?? array(); $out = '';
    // An announced date is a calendar record, not proof a show has taken place.
    $today = function_exists('current_time') ? current_time('Y-m-d') : date('Y-m-d');
    foreach (array('future_announced','recurring','past') as $group) {
        $items = '';
        foreach ((array)$cards as $c) {
            $status = $c['status'] ?? 'recurring';
            $end = $c['end_date'] ?? '';
            if ($status === 'future_announced') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $end)) $status = 'recurring';
                elseif ($end < $today) $status = 'past';
            }
            if ($status !== $group) continue;
            $items .= '<li data-hmt-event-id="'.esc_attr($c['id'] ?? '').'" data-hmt-event-status="'.esc_attr($status).'"><strong>'.esc_html($c['title'] ?? '').'</strong><span>'.esc_html(($c['district'] ?? '').' · '.($c['dates_display'] ?? '')).'</span>';
            if (!empty($c['venue'])) $items .= '<span>'.esc_html(($r['venue_label'] ?? ($en?'Venue: ':'Yer: ')).$c['venue']).'</span>';
            // Expired announced events must not retain stale future-tense descriptions or ticket prices.
            if (($c['status'] ?? '') === 'future_announced' && $status === 'past') $items .= '<p>'.esc_html($r['past_passed_note'] ?? ($en?'The announced date has passed; occurrence is not independently confirmed.':'İlan edilen tarih geçti; etkinliğin gerçekleştiği ayrıca doğrulanmadı.')).'</p>';
            elseif (($c['status'] ?? '') === 'future_announced' && $status === 'recurring') $items .= '<p>'.esc_html($r['date_verify_note'] ?? ($en?'Date requires verification.':'Tarih doğrulanmalı.')).'</p>';
            elseif (!empty($c['description'])) $items .= '<p>'.esc_html($c['description']).'</p>';
            $items .= hmt_events_shared_link($r['source_link_label'] ?? ($en?'Source / announcement':'Kaynak / duyuru'),(string)($c['url'] ?? ''),'hmt-es-button').'</li>';
        }
        $label = $group === 'past' ? ($r['group_past'] ?? ($en?'Past programmes':'Geçmiş programlar')) : ($group === 'recurring' ? ($r['group_recurring'] ?? ($en?'Date not announced':'Tarihi açıklanmayanlar')) : ($r['group_future'] ?? ($en?'Announced dates — verify before visiting':'İlan edilmiş tarihler — ziyaret öncesi doğrulayın')));
        if ($items !== '') {
            $list = '<ul class="hmt-es-festivals">'.$items.'</ul>';
            $out .= $group === 'future_announced' ? '<h4>'.esc_html($label).'</h4>'.$list : '<details><summary>'.esc_html($label).'</summary>'.$list.'</details>';
        }
    }
    return $out ?: '<p class="hmt-es-note">'.esc_html($r['empty_note'] ?? ($en?'No dated records are available in the guide yet.':'Rehberde henüz tarihli etkinlik kaydı bulunmuyor.')).'</p>';
}
function hmt_events_render_shared($city, $lang, $prov) {
    if (!in_array($lang,array('tr','en'),true) || !preg_match('/^[a-z0-9-]+$/D',$city)) return '';
    $en = $lang === 'en'; $cn = (string)($prov[$lang] ?? ucfirst($city));
    $rd = hmt_events_shared_texts($lang)['render'] ?? array(); $loc = function_exists('hmt_tr_locative') ? hmt_tr_locative($cn) : $cn;
    $cd = hmt_events_shared_city_data($city,$lang); $sections = hmt_events_shared_defaults($lang,$cn);
    foreach ((array)($cd['experience_sections'] ?? array()) as $i=>$section) if (isset($sections[$i]) && is_array($section)) $sections[$i] = array_replace($sections[$i],$section);
    $variants = array('calendar','festival','stage','nature','mine','coast','craft','food','family','budget','night','seasons');
    $symbols = array('✧','✺','✦','⌁','◆');
    $out = '<section class="hmt-events-sections" id="hmt-events-five-sections" aria-labelledby="hmt-es-h" data-hmt-es-version="0.3.2"><header class="hmt-es-heading"><p class="hmt-es-eyebrow">'.esc_html($cn.' · '.($rd['eyebrow'] ?? ($en?'EVENTS & EXPERIENCES':'ETKİNLİK & DENEYİMLER'))).'</p><h2 id="hmt-es-h">'.($rd['intro_title'] ?? ($en?'Join the Rhythm of the City':'Şehrin Ritmine Katıl')).'</h2><p>'.esc_html($cd['intro_lead'] ?? ($rd['intro_lead'] ?? ($en?'Find an experience suited to your visit.':'Ziyaretinize uygun deneyimleri keşfedin.'))).'</p></header><div class="hmt-es-grid">';
    for ($i=0;$i<5;$i++) {
        $s=$sections[$i];$out.='<article class="hmt-es-card hmt-es-card--'.$variants[$i].($i===0?' hmt-es-card--wide':'').'" data-hmt-experience="'.($i+1).'"><span class="hmt-es-card-decoration" aria-hidden="true">'.$symbols[$i].'</span><span class="hmt-es-category">'.sprintf('%02d',$i+1).' · '.esc_html($s['tag']).'</span><h3>'.esc_html($s['title']).'</h3>';
        foreach ((array)$s['paragraphs'] as $p) $out.='<p>'.esc_html($p).'</p>';
        if ($i===0) $out.=hmt_events_shared_records($cd['cards'] ?? array(),$lang);
        $out.='<div class="hmt-es-links">'.hmt_events_shared_links($s['links'],'hmt-es-button').'</div></article>';
    }
    $out.='</div><div class="hmt-es-photo-grid">';
    $gallery=array('hmt-events-pixabay-festival-768x512.jpg','hmt-events-pixabay-tiyatro-768x415.jpg','hmt-events-pixabay-orman-768x512.jpg');
    $gallery_labels=$rd['gallery_labels'] ?? ($en?array('Festivals','Culture & art','Nature & discovery'):array('Festivaller','Kültür & sanat','Doğa & keşif'));
    $gallery_titles=$rd['gallery_titles'] ?? ($en?array('Moments shared together','Lights of the stage','The green side of the city'):array('Birlikte yaşanan anlar','Sahnenin ışıkları','Şehrin yeşil yüzü'));
    $rep=$rd['illustrative_note'] ?? ($en?'Illustrative image; not a documented local event':'Temsilî görsel; belgelenmiş yerel etkinlik fotoğrafı değildir');
    foreach($gallery as $i=>$name) $out.='<figure class="hmt-es-photo">'.hmt_events_shared_photo($name,$gallery_labels[$i].' · '.$rep,'',null,hmt_events_shared_card_identities()[$i]).'<figcaption><span>'.esc_html($gallery_labels[$i]).'</span><strong>'.esc_html($gallery_titles[$i]).'</strong><small>'.esc_html($rd['illustrative_short'] ?? ($en?'Illustrative image':'Temsilî görsel')).'</small></figcaption></figure>';
    $out.='</div><p class="hmt-es-foot">'.esc_html($cd['foot_note'] ?? $rep).'</p></section>';
    $out.='<section id="hmt-events-next-five" class="hmt-e2" aria-labelledby="hmt-e2-title"><header class="hmt-e2-intro"><span class="hmt-e2-eyebrow">'.esc_html($cn.' · '.($rd['more_eyebrow'] ?? ($en?'KEEP EXPLORING':'KEŞFETMEYE DEVAM ET'))).'</span><h2 id="hmt-e2-title">'.esc_html($cd['more_title'] ?? (isset($rd['more_title']) ? str_replace(array('CITY_NAME','CITY_LOC'), array($cn,$loc), (string) $rd['more_title']) : ($en?'More Experiences to Enjoy in '.$cn:$loc.' Yaşayabileceğiniz Başka Deneyimler'))).'</h2><p>'.esc_html($rd['more_lead'] ?? ($en?'Discover different ways to enjoy your visit.':'Ziyaretinizi farklı deneyimlerle zenginleştirin.')).'</p><span class="hmt-e2-intro-ornament" aria-hidden="true">✦</span></header><div class="hmt-e2-grid">';
    $photos=array('hmt-events-kiyi-pixabay-1280-768x512.jpg','hmt-events-zanaat-pixabay-1280-768x512.jpg','hmt-events-yogurt-pixabay-1280-768x512.jpg','hmt-events-cocuk-atolye-pixabay-1280-768x497.jpg','hmt-events-butce-dostu-pixabay-1280-768x512.jpg','hmt-events-gece-konser-pixabay-1280-768x512.jpg','hmt-events-sonbahar-orman-pixabay-1280-768x512.jpg');
    for($i=5;$i<12;$i++) {
        if($i===10) $out.='</div><p class="hmt-e2-endnote">'.esc_html($rep).'</p></section><section id="hmt-events-last-two" class="hmt-e3" aria-labelledby="hmt-e3-heading"><header class="hmt-e3-header"><p class="hmt-e3-eyebrow">'.esc_html($cn.' · '.($rd['seasons_eyebrow'] ?? ($en?'EVENINGS AND ALL FOUR SEASONS':'AKŞAM & DÖRT MEVSİM'))).'</p><h2 id="hmt-e3-heading">'.($rd['seasons_title'] ?? ($en?'Any Time of Day, Any Season of the Year':'Günün Her Saatinde, Yılın Her Mevsiminde')).'</h2><p>'.esc_html($rd['seasons_lead'] ?? ($en?'Plan around the season and current announcements.':'Mevsime ve güncel duyurulara göre plan yapın.')).'</p><span class="hmt-e3-header-decoration" aria-hidden="true">✦</span></header><div class="hmt-e3-cards">';
        $s=$sections[$i];$pfx=$i<10?'hmt-e2':'hmt-e3';$tag=esc_html($s['tag']);
        $out.='<article class="'.$pfx.'-card '.$pfx.'-card--'.$variants[$i].'" data-hmt-experience="'.($i+1).'"><div class="'.$pfx.'-media">';
        if($i<10)$out.='<span class="hmt-e2-corner hmt-e2-corner--a" aria-hidden="true"></span>';
        // A generic coast photo is not used in an unconfigured inland city.
        $photo=$i===5 && empty($cd['experience_sections'][5])?'hmt-events-butce-dostu-pixabay-1280-768x512.jpg':$photos[$i-5];
        $local=hmt_events_city_media($city,$s['image_file'] ?? '');
        $out.=hmt_events_shared_photo($photo,$local ? ($s['image_alt'] ?? $s['title']) : $s['tag'].' · '.$rep,'',$local,(!empty($s['image_id']) ? sanitize_key((string) $s['image_id']) : hmt_events_shared_card_identities()[$i-2])).'<span class="'.$pfx.($i<10?'-overlay-label':'-photo-label').'">'.$tag.'</span><span class="'.$pfx.($i<10?'-corner hmt-e2-corner--b':'-photo-deco').'" aria-hidden="true"></span></div><div class="'.$pfx.'-content"><div class="'.$pfx.($i<10?'-topline':'-line').'"><span class="'.$pfx.($i<10?'-num':'-number').'">'.sprintf('%02d',$i+1).'</span><span class="'.$pfx.'-tag">'.$tag.'</span></div><h3>'.esc_html($s['title']).'</h3>';
        foreach((array)$s['paragraphs'] as $p)$out.='<p>'.esc_html($p).'</p>';
        if($i<10 && !empty($s['audience']))$out.='<p class="hmt-e2-context"><strong>'.($rd['audience_label'] ?? ($en?'Who is it for?':'Kimler için?')).'</strong> '.esc_html($s['audience']).'</p>';
        if($i===11){$seasons=$s['seasons']??($rd['seasons_defaults'] ?? ($en?array('Spring walks if conditions allow.','Summer outdoor programmes if announced.','Autumn nature visits.','Winter indoor programmes.'):array('Koşullar uygunsa ilkbahar yürüyüşleri.','İlan edilmiş yaz açık hava programları.','Sonbahar doğa ziyaretleri.','Kış kapalı alan programları.')));$names=$rd['season_names'] ?? ($en?array('Spring','Summer','Autumn','Winter'):array('İlkbahar','Yaz','Sonbahar','Kış'));$months=$rd['season_months'] ?? ($en?array('March–May','June–August','September–November','December–February'):array('Mart–Mayıs','Haziran–Ağustos','Eylül–Kasım','Aralık–Şubat'));$out.='<div class="hmt-e3-seasons">';foreach(array('spring','summer','autumn','winter') as $j=>$season)$out.='<div class="hmt-e3-season hmt-e3-season--'.$season.'"><span aria-hidden="true">'.array('✿','☀','❧','❄')[$j].'</span><div><strong>'.$names[$j].'</strong><small>'.$months[$j].'</small><p>'.esc_html($seasons[$j]??'').'</p></div></div>';$out.='</div>';}
        $out.='<div class="'.$pfx.'-links">'.hmt_events_shared_links($s['links'],$pfx.($i<10?'-link':'-btn')).'</div></div><span class="'.$pfx.($i<10?'-deco':'-corner').'" aria-hidden="true"></span></article>';
    }
    return $out.'</div><p class="hmt-e3-note">'.esc_html($rep).'</p></section>';
}
add_filter('the_content', function ($content) {
    if (!hmt_events_intro_only_scope() || !is_main_query() || !in_the_loop()) { return $content; }
    $scope = hmt_events_resolved_scope();
    if ($scope && !$scope['is_zonguldak']) {
        if (strpos($content, 'id="hmt-events-editorial-intro"') === false) {
            $cover_pos = strpos($content, 'hmtmotion__cover');
            $close_pos = $cover_pos !== false ? strpos($content, '</header>', $cover_pos) : false;
            if ($close_pos !== false) {
                $content = substr_replace($content, hmt_events_shared_intro($scope['city'], $scope['lang'], (array)$scope['province']), $close_pos + strlen('</header>'), 0);
            }
        }
        if (strpos($content, 'id="hmt-events-five-sections"') !== false) return $content;
        $shared_html = hmt_events_render_shared($scope['city'], $scope['lang'], (array) $scope['province']);
        if ($shared_html === '') return $content;
        foreach (array('~<section\b[^>]*\bid="hmtip-district-guide"[^>]*>~i','~<section\b[^>]*\bid="hmtmotion-more-guides"[^>]*>~i','~<footer\b[^>]*\bclass="[^"]*\bhmtmotion__footer\b[^"]*"[^>]*>~i') as $anchor) {
            if (preg_match($anchor,$content,$m,PREG_OFFSET_CAPTURE)) return substr_replace($content,"\n".$shared_html."\n",$m[0][1],0);
        }
        return $content;
    }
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
    $s = hmt_events_resolved_scope();
    $cn = ($s && !$s['is_zonguldak']) ? (string)($s['province'][$s['lang']] ?? ucfirst($s['city'])) : 'Zonguldak';
    $en = ($s ? $s['lang'] : hmt_g15_lang()) === 'en';
    return $en ? ($cn . ' Events and Festivals | Hello My Türkiye') : ($cn . ' Etkinlikleri ve Festivalleri | Hello My Türkiye');
}
function hmt_events_seo_description() {
    $s = hmt_events_resolved_scope();
    $en = ($s ? $s['lang'] : hmt_g15_lang()) === 'en';
    if ($s && !$s['is_zonguldak']) {
        $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
        return $en ? ('Discover concerts, festivals, cultural events and seasonal experiences in ' . $cn . '.') : ($cn . ' etkinlikleri, festivaller, kültür-sanat programları ve yıl boyu süren deneyimleri keşfedin.');
    }
    return $en ? 'Discover Zonguldak concerts, theatres and festivals, with family, nature and cultural experiences.' : 'Zonguldak etkinlikleri, konserler, tiyatrolar ve festivalleri keşfedin. Aile, doğa ve kültür deneyimleriyle Zonguldak’ta neler yapılacağını öğrenin.';
}
function hmt_events_seo_url() {
    return hmt_g15_canonical('events');
}
function hmt_events_cover() {
    $s = hmt_events_resolved_scope();
    $lang = $s ? $s['lang'] : (hmt_g15_lang() === 'en' ? 'en' : 'tr');
    $city = $s && empty($s['is_zonguldak']) ? $s['city'] : 'zonguldak';
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'events', $lang);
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
                'alt' => $alt !== '' ? $alt : ($lang === 'en' ? ($city === 'zonguldak' ? 'Events in Zonguldak' : 'Events and festivals') : ($city === 'zonguldak' ? 'Zonguldak etkinlikleri' : 'Etkinlikler ve festivaller')),
            );
        }
    }

    if ($s && empty($s['is_zonguldak'])) {
        $cd = hmt_events_shared_city_data($city,$lang);
        $local = hmt_events_city_media($city,$cd['hero_image_file'] ?? '');
        if ($local) return $local + array('alt'=>$cd['hero_image_alt'] ?? ($lang==='en'?'Events and festivals':'Etkinlikler ve festivaller'));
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
    if (empty($cover['selected']) && !(hmt_events_resolved_scope() && empty(hmt_events_resolved_scope()['is_zonguldak']))) { return $graph; }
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
    $s = hmt_events_resolved_scope();
    $cn = ($s && empty($s['is_zonguldak'])) ? (string)($s['province'][$s['lang']] ?? ucfirst($s['city'])) : 'Zonguldak';
    $en = ($s ? $s['lang'] : hmt_g15_lang()) === 'en';
    return $en
        ? ($cn . ' events, ' . $cn . ' festivals, ' . $cn . ' concerts')
        : ($cn . ' etkinlikleri, ' . $cn . ' festivalleri, ' . $cn . ' konserleri');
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
    if ($meta_key === 'rank_math_focus_keyword' && hmt_events_intro_only_scope()) {
        $s = hmt_events_resolved_scope();
        $target_id = $s ? (int)$s['root_id'] : 6984;
        if ((int)$object_id === $target_id) {
            $keyword = hmt_events_seo_focus();
            return $single ? $keyword : array($keyword);
        }
    }
    return $value;
}, 100, 4);

/** Indexable first-response text, not just late-rendered JavaScript. */
add_filter('the_content', function($content) {
    if (!hmt_events_intro_only_scope() || !is_main_query() || !in_the_loop()) { return $content; }
    $s = hmt_events_resolved_scope();
    if ($s && empty($s['is_zonguldak'])) {
        $en = $s['lang'] === 'en';
        $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
        $cd = hmt_events_shared_city_data($s['city'],$s['lang']);
        $cover = hmt_events_cover();
        $title = $cd['hero_title'] ?? ($en ? $cn.' Events and Festivals' : $cn.' Etkinlikleri ve Festivalleri');
        $lead = $cd['hero_lead'] ?? ($en ? 'Discover published programmes and year-round experiences.' : 'Yayımlanmış programları ve yıl boyu süren deneyimleri keşfedin.');
        $eyebrow = $cd['hero_eyebrow'] ?? ($en ? 'CULTURE, FESTIVALS AND EXPERIENCES' : 'KÜLTÜR, FESTİVAL VE DENEYİMLER');
        $hero = '<header class="hmtip__hero hmtmotion__cover hmt-events-hero-premium"><img id="hmt-events-hero-photo" class="hmt-events-hero-photo" src="'.esc_url($cover['url']).'" width="'.(int)$cover['width'].'" height="'.(int)$cover['height'].'" alt="'.esc_attr($cover['alt']).'" fetchpriority="high" decoding="async"><div class="hmtmotion__covertext"><span class="hmtip__eyebrow">'.esc_html($cn).'</span><span class="hmt-events-hero-eyebrow">'.esc_html($eyebrow).'</span><h1 class="hmt-events-hero-main-title">'.esc_html($title).'</h1><p>'.esc_html($lead).'</p><a class="hmtmotion__button" href="#hmtip-topic-guide">'.esc_html($en ? 'Explore the events guide ↓' : 'Etkinlik rehberini keşfet ↓').'</a></div></header>';
        return preg_replace_callback('~<header\b[^>]*\bclass="[^"]*\bhmtmotion__cover\b[^"]*"[^>]*>.*?</header>~isu',static function() use($hero){return $hero;},$content,1);
    }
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
    $scope = hmt_events_resolved_scope();
    if ($scope && empty($scope['is_zonguldak'])) {
        $head = preg_replace_callback('~<meta\b[^>]*>~iu', static function($m){
            return preg_match('~\b(?:name|property)\s*=\s*["\'](?:og:image(?::(?:secure_url|width|height|alt|type))?|twitter:image(?::alt)?)["\']~iu',$m[0]) ? '' : $m[0];
        },$head);
        $cover = hmt_events_cover();
        foreach (array('og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','twitter:image','twitter:image:alt') as $key) {
            $val = substr($key,-5)==='width' ? $cover['width'] : (substr($key,-6)==='height' ? $cover['height'] : (substr($key,-3)==='alt' ? $cover['alt'] : $cover['url']));
            $meta[] = array(strpos($key,'twitter:')===0?'name':'property',$key,(string)$val);
        }
    }
    echo $head;
    foreach ($meta as $item) {
        echo '<meta ' . $item[0] . '="' . esc_attr($item[1]) . '" content="' . esc_attr($item[2]) . '">' . "\n";
    }
    if ((string)get_option('blog_public', '1') !== '0') {
        echo '<link rel="canonical" href="' . esc_url(hmt_events_seo_url()) . '">' . "\n";
    }
}, PHP_INT_MAX);
