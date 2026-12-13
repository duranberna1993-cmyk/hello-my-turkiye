<?php
/**
 * Plugin Name: HMT Zonguldak Tarih - Yalnız İçerik Verisi
 * Description: Yalnız Zonguldak Tarih ve Kültür görünümü: 15 doğrulanmış anlatım, tarihî fotoğraflar, bu konuya özgü editoryal süslemeler ve SEO.
 * Version: 1.1.1
 * Author: Hello My Türkiye
 */
defined('ABSPATH') || exit;

/**
 * 81 il ortak tarih metinleri (tek merkez, PART 3A pattern).
 * Şehir JSON'u gecerliyse ortak metin devre disi kalmaz: once sehir, sonra merkezî shared, en son onayli literal.
 */
function hmt_history_shared_texts($lang) {
    if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/history/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

final class HMT_Zonguldak_Tarih_Verisi_V100 {
    private const PAGE_ID = 6984;
    private const HERO_MEDIA_ID = 9685; // Zonguldak Madenciler Anıtı: gerçek, lisanslı fotoğraf
    private const FOCUS = 'Zonguldak tarih ve kültür rehberi';
    private const TITLE = 'Zonguldak Tarih ve Kültür Rehberi | Tios, Maden, Ereğli';
    private const DESC = 'Zonguldak tarih ve kültür rehberi: Tios Antik Kenti, Cehennemağzı Mağaraları, Gazi Alemdar, Maden Müzesi, Filyos Kalesi ve Devrek bastonu.';

    public static function boot(): void {
        // Mevcut Central Core şablonuna VERİ ekle: yeni HTML/CSS şablonu oluşturma.
        add_filter('hmt_bridge_content', [__CLASS__, 'provide'], 99, 4);
        add_filter('hmt_integrated_city_profile', [__CLASS__, 'hero'], 99, 3);
        // Yalnızca içerik bölümlerine görsel ve dekoratif işaret ekle; mevcut bannerları taşı.
        add_filter('the_content', [__CLASS__, 'content_finish'], 999, 1);
        add_action('wp_enqueue_scripts', [__CLASS__, 'styles'], 99);
        // Final server HTML: ThinkRank and Rank Math SEO duplicates are resolved ONLY for history.
        add_action('template_redirect', [__CLASS__, 'output_start'], 0);
        // Konu başına sanal URL: il ana sayfasındaki genel Rank Math meta ayarlarına dokunma.
        add_filter('rank_math/frontend/title', [__CLASS__, 'seo_title'], 999);
        add_filter('rank_math/frontend/description', [__CLASS__, 'seo_description'], 999);
        add_filter('rank_math/frontend/canonical', [__CLASS__, 'seo_canonical'], 999);
        add_filter('rank_math/opengraph/url', [__CLASS__, 'seo_canonical'], 999);
        add_filter('rank_math/opengraph/facebook/og_title', [__CLASS__, 'seo_title'], 999);
        add_filter('rank_math/opengraph/facebook/og_description', [__CLASS__, 'seo_description'], 999);
        add_filter('rank_math/opengraph/facebook/og_image', [__CLASS__, 'seo_image'], 999);
        add_filter('rank_math/opengraph/facebook/image', [__CLASS__, 'seo_image'], 999);
        add_filter('rank_math/opengraph/twitter/og_title', [__CLASS__, 'seo_title'], 999);
        add_filter('rank_math/opengraph/twitter/og_description', [__CLASS__, 'seo_description'], 999);
        add_filter('rank_math/opengraph/twitter/og_image', [__CLASS__, 'seo_image'], 999);
        add_filter('rank_math/opengraph/twitter/image', [__CLASS__, 'seo_image'], 999);
        add_filter('rank_math/json_ld', [__CLASS__, 'seo_graph'], 999999);
    }

    private static function scope(): ?array {
        if (function_exists('hmt_g15_target_scope')) { return hmt_g15_target_scope('history'); }
        return null;
    }
    private static function is_zonguldak(): bool {
        $s = self::scope();
        if ($s !== null) { return !empty($s['is_zonguldak']); }
        return self::target();
    }
    private static function target(): bool {
        if (self::scope() !== null) { return true; }
        if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('history'); }
        if (is_admin() || !is_page(self::PAGE_ID) || is_preview() || get_post_status(self::PAGE_ID) !== 'publish') { return false; }
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || sanitize_key(wp_unslash($_GET['hmt_konu'])) !== 'history') { return false; }
        return !function_exists('pll_get_post_language') || pll_get_post_language(self::PAGE_ID, 'slug') === 'tr';
    }

    private static function payload(): array {
        static $cache = null;
        if ($cache !== null) { return $cache; }
        $raw = @file_get_contents(__DIR__ . '/icerik.json');
        $decoded = $raw ? json_decode($raw, true) : null;
        $cache = is_array($decoded) && count((array)($decoded['sections'] ?? [])) === 15 ? $decoded : [];
        return $cache;
    }

    private static function payload_en(): array {
        static $cache = null;
        if ($cache !== null) { return $cache; }
        $raw = @file_get_contents(__DIR__ . '/icerik-en.json');
        $decoded = $raw ? json_decode($raw, true) : null;
        $cache = is_array($decoded) && count((array)($decoded['sections'] ?? [])) === 15 ? $decoded : [];
        return $cache;
    }


    private static function shared_payload(string $city, string $lang): array {
        static $cache = [];
        $key = $city . ':' . $lang;
        if (isset($cache[$key])) { return $cache[$key]; }
        $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/history/' . sanitize_file_name($city) . '.json';
        if (!is_readable($file)) { return $cache[$key] = []; }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (!is_array($decoded) || empty($decoded[$lang]['sections']) || !is_array($decoded[$lang]['sections'])) {
            return $cache[$key] = [];
        }
        return $cache[$key] = $decoded[$lang];
    }

    public static function provide($current, $city, $topic, $lang) {
        if (!self::target() || $topic !== 'history' ||
            !in_array($lang, ['tr','en'], true) ||
            !is_array($current) || !in_array((string)($current['editorial_status'] ?? ''), ['approved','verified'], true)) {
            return $current;
        }
        $s = self::scope();
        if ($city === 'zonguldak') {
            $p = $lang === 'en' ? self::payload_en() : self::payload();
        } elseif ($s && !$s['is_zonguldak'] && $city === $s['city']) {
            $p = self::shared_payload($city, $lang);
        } else {
            return $current;
        }
        if (!$p) { return $current; }
        // Tek tarih rehberi: kullanıcı tarafından verilen 15 bölüm ve tek giriş.
        // Önceki 10 tekrar bölümü, yeni bölümlerle birleştirilmez.
        $current['content'] = trim((string)$p['intro']);
        $new_sections = [];
        foreach ($p['sections'] as $entry) {
            $sec_item = [
                'heading' => (string)($entry['heading'] ?? ''),
                'paragraphs' => (array)($entry['paragraphs'] ?? []),
                'links' => []
            ];
            foreach (['id', 'image_file', 'ai_image_file', 'image_url', 'image_id', 'image_alt', 'image_caption', 'is_ai_generated'] as $mk) {
                if (is_array($entry) && array_key_exists($mk, $entry)) {
                    $sec_item[$mk] = $entry[$mk];
                }
            }
            $new_sections[] = $sec_item;
        }
        $current['sections'] = $new_sections;
        $current['sources'] = array_values(array_unique(array_merge(
            array_filter((array)($current['sources'] ?? []), 'is_string'),
            (array)($p['sources'] ?? [])
        )));
        return $current;
    }

    private static function hero_media_id($lang) {
        $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'history', $lang);
        if ($selected > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($selected)) {
            return $selected;
        }
        return self::HERO_MEDIA_ID;
    }

    public static function hero($profile, $city, $lang) {
        if (!self::target() || $city !== 'zonguldak' || !in_array($lang,['tr','en'],true)) { return $profile; }
        $image_id = self::hero_media_id($lang);
        if (!wp_attachment_is_image($image_id)) { return $profile; }
        if (!is_array($profile)) { $profile = []; }
        $profile['image_id'] = $image_id;
        return $profile;
    }

    public static function styles(): void {
        if (!self::target()) { return; }
        wp_enqueue_style(
            'hmt-zonguldak-history-unique',
            plugins_url('assets/history.css', __FILE__),
            [], '1.1.1-size-5'
        );
    }

    public static function content_finish($html) {
        $s = self::scope();
        if (!$s || !is_main_query() || !in_the_loop() ||
            (int)get_the_ID() !== (int)get_queried_object_id() || !is_string($html) ||
            strpos($html, 'id="hmtip-topic-guide"') === false ||
            strpos($html, 'hmt-zk-history-data-v2') !== false) { return $html; }

        $en = $s['lang'] === 'en';
        if ($s['is_zonguldak']) {
            if (strpos($html, 'id="hmtip-guide-section-14"') === false) { return $html; }
            $payload = $en ? self::payload_en() : self::payload();
            if (!$payload || count((array)$payload['sections']) !== 15) { return $html; }
        } else {
            $payload = self::shared_payload($s['city'], $s['lang']);
            $sh = hmt_history_shared_texts($s['lang']);
            $scount = count((array)($payload['sections'] ?? []));
            if ($scount < 1 || strpos($html, 'id="hmtip-guide-section-' . ($scount - 1) . '"') === false) { return $html; }
            $html = preg_replace('~<nav class="hmtmotion__topic-index"[^>]*>.*?</nav>~s', '', $html, 1) ?: $html;
            $motif_base = plugins_url('assets/topic-motifs/', 'hmt-design-center/hmt-design-center.php');
            foreach ($payload['sections'] as $i => $sec) {
                $needle = '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $i . '">';
                if (substr_count($html, $needle) !== 1) { return $html; }
                $sec_arr = is_array($sec) ? $sec : [];
                $meta = self::shared_section_image_meta($s['city'], $sec_arr, $s['lang']);
                $has_photo = $meta['url'] !== '';
                $mode = $has_photo ? ' hmt-zk-history__chapter--photo' : ' hmt-zk-history__chapter--text';
                if (in_array($i, [0, 5, 8, 12, $scount - 1], true)) { $mode .= ' hmt-zk-history__chapter--feature'; }
                $rid = !empty($sec_arr['id']) ? sanitize_title((string)$sec_arr['id']) : '';
                $rec_attr = $rid !== '' ? ' data-hmt-record-id="' . esc_attr($rid) . '"' : '';
                $section_open = '<section class="hmtmotion__topic-section hmt-zk-history__chapter' . $mode . '"' . $rec_attr . ' id="hmtip-guide-section-' . $i . '">';
                $html = str_replace($needle, $section_open, $html);
                $motif = sanitize_file_name((string)($sec_arr['motif'] ?? 'scroll'));
                $kicker = (string)($sec_arr['kicker'] ?? '');
                $seal = '<span class="hmt-zk-history__seal" aria-hidden="true" style="--hmt-zk-seal:url(' . esc_url($motif_base . $motif . '.svg') . ')"></span>';
                $eyebrow = '<span class="hmt-zk-history__eyebrow">' . esc_html(str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) . ($kicker !== '' ? ' · ' . $kicker : '')) . '</span>';
                $pattern = '~(<section class="hmtmotion__topic-section hmt-zk-history__chapter[^>]*" id="hmtip-guide-section-' . $i . '">\s*<h3\b[^>]*>)~s';
                $html = preg_replace_callback($pattern, static function($m) use ($seal, $eyebrow) {
                    return $m[1] . $seal . $eyebrow;
                }, $html, 1) ?: $html;
                if ($has_photo) {
                    $alt = '';
                    $ov = function_exists('hmt_dc_history_override_media')
                        ? hmt_dc_history_override_media($s['city'], $sec_arr)
                        : array('id' => 0, 'key' => '');
                    if ($ov['id'] > 0) {
                        if (function_exists('hmt_dc_cm_media_alt') && $ov['key'] !== '') {
                            $alt = (string) hmt_dc_cm_media_alt('hmt_history_media_overrides', $s['city'], $ov['key'], $s['lang'], $ov['id']);
                        } elseif ($s['lang'] === 'tr') {
                            $alt = trim((string) get_post_meta($ov['id'], '_wp_attachment_image_alt', true));
                        }
                    } else {
                        $alt = !empty($sec_arr['image_alt']) ? (string)$sec_arr['image_alt'] : (string)($sec_arr['heading'] ?? '');
                    }
                    $caption = $meta['is_ai']
                        ? (!empty($sec_arr['image_caption']) ? (string)$sec_arr['image_caption'] : ($sh['illustrative_caption'] ?? ($en ? 'Representative historical illustration; not an archival photograph.' : 'Temsilî tarihî canlandırma; gerçek arşiv fotoğrafı değildir.')))
                        : '';
                    $fig = '<figure class="hmt-zk-history__image"><img src="' . esc_url($meta['url']) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async">'
                        . ($caption !== '' ? '<figcaption>' . esc_html($caption) . '</figcaption>' : '')
                        . '</figure>';
                    $html = self::append_to_section($html, $i, $fig);
                }
                if (!empty($sec['button']['label']) && !empty($sec['button']['url'])) {
                    $b_label = (string)$sec['button']['label'];
                    $b_url = (string)$sec['button']['url'];
                    if ($b_url === '__PLACES_CANONICAL__') {
                        $b_url = hmt_g15_canonical('places', $s['lang'], $s['city']);
                    }
                    $link = '<div class="hmtmotion__topic-actions hmt-zk-history__actions"><a href="' . esc_url($b_url) . '"' .
                        (strpos($b_url, home_url()) !== 0 ? ' target="_blank" rel="noopener noreferrer"' : '') .
                        '>' . esc_html($b_label) . ' <span aria-hidden="true">↗</span></a></div>';
                    $html = self::append_to_section($html, $i, $link);
                }
            }
            if (!empty($payload['closing'])) {
                $closing = '<p class="hmt-zk-history__closing"><em>' . esc_html((string)$payload['closing']) . '</em></p>';
                $html = self::append_to_section($html, $scount - 1, $closing);
            }
            return '<!-- hmt-zk-history-data-v2 -->' . $html;
        }
        // Do not show the 25-item navigational duplication. The section texts stay.
        $html = preg_replace('~<nav class="hmtmotion__topic-index"[^>]*>.*?</nav>~s', '', $html, 1) ?: $html;

        $motifs = ['scroll','column','castle','museum','ship','amphora','castle','gem','museum','factory','train','leaf','scroll','museum','book'];
        $kickers = $en ? [
            'LAYERS OF HISTORY','ANCIENT BLACK SEA','MYTH AND BELIEF','MUSEUM AND CITY MEMORY',
            'NATIONAL STRUGGLE','ARCHAEOLOGY','COASTAL DEFENCE','THE STORY OF BLACK GOLD',
            'MINING HERITAGE','INDUSTRY AND THE CITY','RAILWAY MEMORY','LIVING CRAFT',
            'TRADITIONAL WEAVING','ETHNOGRAPHY','LIVING CULTURE'
        ] : [
            'TARİHİN KATMANLARI','ANTİK KARADENİZ','EFSANE VE İNANÇ','MÜZE VE KENT BELLEĞİ',
            'MİLLÎ MÜCADELE','ARKEOLOJİ','KIYI SAVUNMASI','KARAELMASIN HİKÂYESİ',
            'MADENCİLİK MİRASI','SANAYİ VE ŞEHİR','DEMİRYOLU HAFIZASI','YAŞAYAN ZANAAT',
            'GELENEKSEL DOKUMA','ETNOGRAFİ','YAŞAYAN KÜLTÜR'
        ];
        $photos = [
            2=>9686, // Cehennemağzı Mağaraları
            3=>9672, // Ereğli Müzesinin gerçek konağı
            6=>9687, // Filyos Kalesi
            9=>9673, // Zonguldak'ta gerçek maden ekipmanları
            11=>9432, // Devrek bastonu
            12=>9694, // Zonguldak Elpek bezi
        ];
        $buttons = $en ? [
            0 => ['Explore the province’s history', 'https://zonguldak.ktb.gov.tr/TR-383139/tarihce.html'],
            4 => ['Gazi Alemdar Museum Ship', 'https://www.kdzeregli.bel.tr/detay/61-gazi-alemdar-gemi-muzesi'],
            8 => ['Discover the Mining Museum', 'https://www.zonguldakmadenmuzesi.com/'],
            14=> ['Explore places in Zonguldak', hmt_g15_canonical('places')]
        ] : [
            0 => ['İlin tarihçesini incele', 'https://zonguldak.ktb.gov.tr/TR-383139/tarihce.html'],
            4 => ['Gazi Alemdar Müze Gemisi', 'https://www.kdzeregli.bel.tr/detay/61-gazi-alemdar-gemi-muzesi'],
            8 => ['Maden Müzesini tanı', 'https://www.zonguldakmadenmuzesi.com/'],
            14=> ['Zonguldak gezi noktaları', hmt_g15_canonical('places')]
        ];
        $photo_alts = [
            2 => 'Cehennemağzı Caves in Karadeniz Ereğli',
            3 => 'Historic Halil Paşa Mansion, home of the Ereğli Museum',
            6 => 'Filyos Castle above the ancient harbour',
            9 => 'Historic mining equipment at Zonguldak Mining Museum',
            11 => 'Hand-carved Devrek walking stick',
            12 => 'Traditional Elpek fabric from the Zonguldak region'
        ];
        $motif_base = plugins_url('assets/topic-motifs/', 'hmt-design-center/hmt-design-center.php');
        for ($i=0; $i<15; $i++) {
            $needle = '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $i . '">';
            if (substr_count($html, $needle) !== 1) { return $html; }
            $has_photo = isset($photos[$i]) && wp_attachment_is_image($photos[$i]);
            $mode = $has_photo ? ' hmt-zk-history__chapter--photo' : ' hmt-zk-history__chapter--text';
            if (in_array($i, [0,5,8,12,14], true)) { $mode .= ' hmt-zk-history__chapter--feature'; }
            $section_open = '<section class="hmtmotion__topic-section hmt-zk-history__chapter' . $mode . '" id="hmtip-guide-section-' . $i . '">';
            $html = str_replace($needle, $section_open, $html);
            $seal = '<span class="hmt-zk-history__seal" aria-hidden="true" style="--hmt-zk-seal:url(' . esc_url($motif_base . $motifs[$i] . '.svg') . ')"></span>';
            $eyebrow = '<span class="hmt-zk-history__eyebrow">' . esc_html(str_pad((string)($i+1),2,'0',STR_PAD_LEFT) . ' · ' . $kickers[$i]) . '</span>';
            // Intro marks go inside the existing heading (no new heading or card system).
            $pattern = '~(<section class="hmtmotion__topic-section hmt-zk-history__chapter[^>]*" id="hmtip-guide-section-' . $i . '">\s*<h3\b[^>]*>)~s';
            $html = preg_replace_callback($pattern, static function($m) use ($seal, $eyebrow) {
                return $m[1] . $seal . $eyebrow;
            }, $html, 1) ?: $html;
            if ($has_photo) {
                $photo_id = $photos[$i];
                $overridden = false;
                if (function_exists('hmt_dc_history_zonguldak_override_id')) {
                    $ov_id = (int) hmt_dc_history_zonguldak_override_id($photos[$i]);
                    if ($ov_id > 0) { $photo_id = $ov_id; $overridden = true; }
                }
                if ($overridden) {
                    $alt = '';
                    if (function_exists('hmt_dc_cm_media_alt') && function_exists('hmt_dc_history_zonguldak_identity')) {
                        $identity = (string) hmt_dc_history_zonguldak_identity($photos[$i]);
                        if ($identity !== '') {
                            $alt = (string) hmt_dc_cm_media_alt('hmt_history_media_overrides', 'zonguldak', $identity, $en ? 'en' : 'tr', $photo_id);
                        }
                    }
                } else {
                    $alt = $en
                        ? ($photo_alts[$i] ?? 'Historic site in Zonguldak')
                        : (string)get_post_meta($photo_id,'_wp_attachment_image_alt',true);
                }
                $img = wp_get_attachment_image($photo_id, 'large', false, [
                    'loading' => 'lazy', 'decoding'=>'async',
                    'alt'=>$alt
                ]);
                if ($img) {
                    $caption = trim(wp_strip_all_tags((string)wp_get_attachment_caption($photo_id)));
                    $fig = '<figure class="hmt-zk-history__image">' . $img .
                        ($caption ? '<figcaption>' . esc_html($caption) . '</figcaption>' : '') . '</figure>';
                    $html = self::append_to_section($html, $i, $fig);
                }
            }
            if (isset($buttons[$i])) {
                [$label,$url] = $buttons[$i];
                $link = '<div class="hmtmotion__topic-actions hmt-zk-history__actions"><a href="' . esc_url($url) . '"' .
                    (strpos($url, home_url()) !== 0 ? ' target="_blank" rel="noopener noreferrer"' : '') .
                    '>' . esc_html($label) . ' <span aria-hidden="true">↗</span></a></div>';
                $html = self::append_to_section($html, $i, $link);
            }
        }
        $closing = '<p class="hmt-zk-history__closing"><em>' . esc_html((string)$payload['closing']) . '</em></p>';
        $html = self::append_to_section($html, 14, $closing);
        return '<!-- hmt-zk-history-data-v2 -->' . $html;
    }

    private static function append_to_section(string $html, int $i, string $addition): string {
        $pattern = '~(<section class="hmtmotion__topic-section hmt-zk-history__chapter[^>]*" id="hmtip-guide-section-' . $i . '">.*?)(</section>)~s';
        return preg_replace_callback($pattern, static function($m) use ($addition) {
            return $m[1] . $addition . $m[2];
        }, $html, 1) ?: $html;
    }

    public static function output_start(): void {
        if (self::target() && !is_feed() && !wp_doing_ajax() && !wp_is_json_request()) {
            ob_start([__CLASS__, 'final_output']);
        }
    }

    public static function final_output($html) {
        $s = self::scope();
        if (!$s || !is_string($html) || strpos($html, 'hmt-zk-history-data-v2') === false ||
            strpos($html, '<head') === false) { return $html; }

        $en = $s['lang'] === 'en';
        // Scope the historic decoration to this topic only; preserve the global wrapper and site header/footer.
        $lang = $en ? 'en' : 'tr';
        $html = str_replace(
            '<section class="hmtip hmtip--motion hmtip--topic" lang="' . $lang . '">',
            '<section class="hmtip hmtip--motion hmtip--topic hmt-zk-history" lang="' . $lang . '">',
            $html
        );
        if (!$s['is_zonguldak']) {
            $payload = self::shared_payload($s['city'], $lang);
            if (!empty($payload['hero_title'])) {
                $html = preg_replace(
                    '~(<header class="hmtip__hero hmtmotion__cover">.*?<h2\b[^>]*>).*?(</h2>)~su',
                    '$1' . esc_html((string)$payload['hero_title']) . '$2',
                    $html,
                    1
                ) ?: $html;
            }
            if (!empty($payload['hero_lead'])) {
                $html = preg_replace(
                    '~(<header class="hmtip__hero hmtmotion__cover">.*?<p\b[^>]*>).*?(</p>)~su',
                    '$1' . esc_html((string)$payload['hero_lead']) . '$2',
                    $html,
                    1
                ) ?: $html;
            }
            $top = self::zone($html, 'top');
            $bottom = self::zone($html, 'bottom');
            if ($top !== '' && $bottom !== '' &&
                preg_match('~(?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-3")<section\b[^>]*>.*?</section>~s', $html) &&
                preg_match('~(?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-12")<section\b[^>]*>.*?</section>~s', $html)) {
                $html = str_replace($top, '', $html);
                $html = str_replace($bottom, '', $html);
                $html = preg_replace_callback('~((?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-3")<section\b[^>]*>.*?</section>)~s',
                    static function($m) use ($top) { return $m[1] . $top; }, $html, 1) ?: $html;
                $html = preg_replace_callback('~((?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-12")<section\b[^>]*>.*?</section>)~s',
                    static function($m) use ($bottom) { return $m[1] . $bottom; }, $html, 1) ?: $html;
            }
            return $html;
        }
        if (strpos($html, 'id="hmtip-guide-section-14"') === false) { return $html; }
        $hero_id = self::hero_media_id($lang);
        $hero = wp_get_attachment_image_url($hero_id, 'full');
        if ($hero) {
            if ($hero_id === self::HERO_MEDIA_ID) {
                $hero_alt = $en
                    ? 'Zonguldak Miners’ Monument, commemorating the city’s hard-coal heritage'
                    : 'Zonguldak Madenciler Anıtı; kentteki taşkömürü madenciliğinin tarihî mirası';
            } else {
                $hero_alt = trim((string) get_post_meta($hero_id, '_wp_attachment_image_alt', true));
                if ($hero_alt === '') {
                    $hero_alt = $en ? 'Zonguldak history and culture' : 'Zonguldak tarihi ve kültürü';
                }
            }
            $new_img = '<img src="' . esc_url($hero) . '" alt="' . esc_attr($hero_alt) . '" fetchpriority="high" decoding="async">';
            $html = preg_replace_callback(
                '~(<header class="hmtip__hero hmtmotion__cover">\s*)<img\b[^>]*>~s',
                static function($m) use ($new_img) { return $m[1] . $new_img; }, $html, 1
            ) ?: $html;
        }

        // Historic hero wording: leave existing markup and button classes unchanged.
        if ($en) {
            $html = preg_replace(
                '~(<h2\b[^>]*>)History &amp; Culture\s*·\s*Zonguldak(</h2>)~u',
                '$1Zonguldak History and Culture Guide$2',
                $html,
                1
            ) ?: $html;
            $html = str_replace(
                'Zonguldak became a province on 1 April 1924. Its history has been shaped by Black Sea settlements and coal mining.',
                'Explore real stories from ancient Herakleia and Filyos to the mines and the handwork of Devrek craftspeople.',
                $html
            );
        } else {
            $html = str_replace('<h2>Tarih &amp; Kültür</h2>', '<h2>Zonguldak Tarih ve Kültür Rehberi</h2>', $html);
            $html = str_replace('Zonguldak, 1 Nisan 1924 tarihinde il statüsü kazanmıştır. Kentin tarihi, Karadeniz kıyısındaki yerleşimler ve kömür madenciliğiyle şekillenmiştir.', 'Antik Herakleia’dan Filyos’un taşlarına, maden ocaklarından Devrek ustalarının el emeğine uzanan gerçek hikâyeleri keşfedin.', $html);
        }
        // Existing Central Banner blocks are MOVED intact; no new banner card or template.
        $top = self::zone($html, 'top');
        $bottom = self::zone($html, 'bottom');
        if ($top !== '' && $bottom !== '' &&
            preg_match('~(?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-3")<section\b[^>]*>.*?</section>~s', $html) &&
            preg_match('~(?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-12")<section\b[^>]*>.*?</section>~s', $html)) {
            $html = str_replace($top, '', $html);
            $html = str_replace($bottom, '', $html);
            $html = preg_replace_callback('~((?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-3")<section\b[^>]*>.*?</section>)~s',
                static function($m) use ($top) { return $m[1] . $top; }, $html, 1) ?: $html;
            $html = preg_replace_callback('~((?=<section\b[^>]*\bclass="[^"]*\bhmtmotion__topic-section\b)(?=<section\b[^>]*\bid="hmtip-guide-section-12")<section\b[^>]*>.*?</section>)~s',
                static function($m) use ($bottom) { return $m[1] . $bottom; }, $html, 1) ?: $html;
        }

        // Rank Math prints this virtual topic's correct title, description, OG and image.
        // ThinkRank prints duplicate GENERIC city tags from the same base WP page ID.
        // Remove ONLY those extra ThinkRank blocks in this history URL's final HTML.
        $blocks = [
            '~<!-- ThinkRank SEO Meta Description -->.*?<!-- /ThinkRank SEO Meta Description -->~s',
            '~<!-- ThinkRank SEO Open Graph Tags \(Enhanced\) -->.*?<!-- /ThinkRank SEO Open Graph Tags -->~s',
            '~<!-- ThinkRank SEO Twitter Card Tags \(Enhanced\) -->.*?<!-- /ThinkRank SEO Twitter Card Tags -->~s',
        ];
        foreach ($blocks as $pattern) { $html = preg_replace($pattern, '', $html, 1) ?: $html; }
        $canon = esc_url(hmt_g15_canonical('history'));
        $html = preg_replace(
            '~<!-- ThinkRank SEO Canonical URL -->.*?<!-- /ThinkRank SEO Canonical URL -->~s',
            '<!-- HMT history-only canonical -->' . "\n" . '<link rel="canonical" href="' . $canon . '">',
            $html, 1
        ) ?: $html;
        return $html;
    }

    private static function zone(string $html, string $position): string {
        $mark = '<div class="hmtcb-topic-placement" data-hmtcb-topic="history" data-hmtcb-placement="' . $position . '">';
        if (substr_count($html, $mark) !== 1) { return ''; }
        $start = strpos($html, $mark);
        $end = strpos($html, '</section></div>', $start);
        if ($end === false) { return ''; }
        return substr($html, $start, $end + strlen('</section></div>') - $start);
    }

    public static function seo_title($value) {
        if (!self::target()) return $value;
        $s = self::scope();
        $en = ($s ? $s['lang'] : hmt_g15_lang()) === 'en';
        if ($s && empty($s['is_zonguldak'])) {
            $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
            $sh = hmt_history_shared_texts($s['lang']);
            return isset($sh['seo_title']) ? str_replace('CITY_NAME', $cn, (string) $sh['seo_title']) : ($en ? ($cn . ' History and Culture Guide | Hello My Türkiye') : ($cn . ' Tarihi ve Kültürü | Hello My Türkiye'));
        }
        return $en
            ? 'Zonguldak History and Culture Guide | Tios, Mining and Ereğli'
            : self::TITLE;
    }
    public static function seo_description($value) {
        if (!self::target()) return $value;
        $s = self::scope();
        $en = ($s ? $s['lang'] : hmt_g15_lang()) === 'en';
        if ($s && empty($s['is_zonguldak'])) {
            $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
            $sh = hmt_history_shared_texts($s['lang']);
            return isset($sh['seo_description']) ? str_replace('CITY_NAME', $cn, (string) $sh['seo_description']) : ($en ? ('Explore the history, cultural heritage, historic landmarks and traditions of ' . $cn . '.') : ($cn . ' tarihi, kültürel mirası, tarihî yapıları ve geleneksel yaşamı hakkında kapsamlı rehber.'));
        }
        return $en
            ? 'Explore Zonguldak history and culture: ancient Tios, Cehennemağzı Caves, Ereğli Museum, coal heritage, Filyos Castle and Devrek bastons.'
            : self::DESC;
    }
    public static function seo_canonical($value) {
        return self::target() ? add_query_arg('hmt_konu', 'history', hmt_g15_root_url()) : $value;
    }
    public static function seo_graph($graph) {
        if (!self::is_zonguldak() || !is_array($graph)) { return $graph; }
        $id = self::hero_media_id(hmt_g15_lang());
        if ($id === self::HERO_MEDIA_ID) { return $graph; }
        $media = wp_get_attachment_image_src($id, 'full');
        if (!$media) { return $graph; }
        $image = ['@type' => 'ImageObject', 'url' => $media[0], 'width' => $media[1], 'height' => $media[2]];
        foreach ($graph as &$entry) {
            if (!is_array($entry)) { continue; }
            $types = (array) ($entry['@type'] ?? []);
            if (array_intersect($types, ['WebPage', 'CollectionPage'])) { $entry['primaryImageOfPage'] = $image; }
            if (array_intersect($types, ['Article', 'BlogPosting'])) { $entry['image'] = $image; }
        }
        unset($entry);
        return $graph;
    }
    public static function shared_section_image_meta(string $city, array $sec, string $lang = 'tr'): array {
        $city = sanitize_key($city);
        $lang = $lang === 'en' ? 'en' : 'tr';
        $url = '';
        $is_ai = false;
        $pilot_dir = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/';
        $pilot_file = $pilot_dir . 'hmt-integrated-pilot.php';
        if ($city !== '') {
            if (!empty($sec['image_file'])) {
                $file = ltrim(basename((string)$sec['image_file']), '/');
                $abs = $pilot_dir . 'data/history/media/' . $city . '/' . $file;
                if ($file !== '' && is_readable($abs)) {
                    $url = esc_url_raw(plugins_url('data/history/media/' . $city . '/' . rawurlencode($file), $pilot_file));
                    $is_ai = !empty($sec['is_ai_generated']);
                }
            }
            if ($url === '' && !empty($sec['ai_image_file'])) {
                $file = ltrim(basename((string)$sec['ai_image_file']), '/');
                $abs = $pilot_dir . 'data/history/media/' . $city . '/' . $file;
                if ($file !== '' && is_readable($abs)) {
                    $url = esc_url_raw(plugins_url('data/history/media/' . $city . '/' . rawurlencode($file), $pilot_file));
                    $is_ai = true;
                }
            }
            if ($url === '' && !empty($sec['image_url']) && is_string($sec['image_url'])) {
                $url = (string)$sec['image_url'];
                $is_ai = !empty($sec['is_ai_generated']);
            }
            if ($url === '' && !empty($sec['image_id'])) {
                $sid = absint($sec['image_id']);
                $usable = $sid > 0 && (
                    (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'public_image_attachment'))
                        ? HMT_IP_Motion_City::public_image_attachment($sid)
                        : wp_attachment_is_image($sid)
                );
                if ($usable) {
                    $u = wp_get_attachment_image_url($sid, 'large');
                    if (is_string($u) && $u !== '') {
                        $url = $u;
                        $is_ai = !empty($sec['is_ai_generated']);
                    }
                }
            }
        }
        $filtered = (string) apply_filters('hmt_history_record_image_url', $url, $city, $sec, $lang);
        if ($filtered !== '' && $filtered !== $url) {
            return ['url' => $filtered, 'is_ai' => false];
        }
        return ['url' => $url, 'is_ai' => $is_ai];
    }

    public static function seo_image($value) {
        if (!self::target()) { return $value; }
        $s = self::scope();
        if ($s && empty($s['is_zonguldak'])) {
            $url = '';
            if (class_exists('HMT_Integrated_Pilot_020') && method_exists('HMT_Integrated_Pilot_020', 'resolve_history_cover_url')) {
                $url = (string) HMT_Integrated_Pilot_020::resolve_history_cover_url($s['city'], $s['lang']);
            } elseif (function_exists('hmt_dc_history_resolve_cover_url')) {
                $url = (string) hmt_dc_history_resolve_cover_url($s['city'], $s['lang']);
            } elseif (class_exists('HMT_Registry')) {
                $url = (string) HMT_Registry::card_url($s['city'], 'history');
            }
            return $url !== '' ? $url : $value;
        }
        $url = wp_get_attachment_image_url(self::hero_media_id(hmt_g15_lang()), 'full');
        return $url ?: $value;
    }
}
add_action('plugins_loaded', ['HMT_Zonguldak_Tarih_Verisi_V100', 'boot']);
