<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Motion_City {
    public static function city_affiliate_offers(string $city, string $lang): array {
        $national = $city === 'turkiye' && class_exists('HMT_Shell_Cities')
            && HMT_Shell_Cities::language((int) get_queried_object_id()) === $lang;
        $shared = $city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability($city, 'renderer');
        if (($city !== 'zonguldak' && !$national && !$shared) || !in_array($lang, array('tr', 'en'), true)) {
            return array();
        }
        $en = $lang === 'en';
        return array(
            array('title'=>'Bilet.com', 'url'=>'https://www.bilet.com/?referrer=B69AC2F93', 'topic'=>'transport',
                'text'=>$en ? 'Explore transport tickets' : 'Otobüs, ulaşım ve bilet seçeneklerini incele'),
            array('title'=>'GetYourGuide', 'url'=>'https://www.getyourguide.com/?partner_id=5XYKUXC', 'topic'=>'events',
                'text'=>$en ? 'Discover tours and activities' : 'Tur, gezi ve deneyimlere göz at'),
        );
    }

    public static function boot() {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    public static function assets() {
        wp_register_style('hmt-motion-city', self::url('motion-city.css'), array('hmt-integrated-pilot'), '1.3.3-layout');
        wp_register_script('hmt-motion-city', self::url('motion-city.js'), array(), '1.0.0', true);
        if (!is_singular('page')) { return; }
        $content = (string) get_post_field('post_content', get_queried_object_id());
        if (has_shortcode($content, 'hmt_integrated_province') || has_shortcode($content, 'hmt_integrated_topic')) {
            wp_enqueue_style('hmt-motion-city');
        }
    }

    private static function url($file) {
        return plugins_url('assets/' . $file, dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }

    public static function asset($file) {
        return self::url('zonguldak/' . $file . '.webp');
    }

    public static function is_draft_preview() {
        return is_preview() && is_singular('page') && current_user_can('manage_options')
            && get_post_status(get_queried_object_id()) === 'draft';
    }

    private static function brand($home) {
        echo '<a class="hmtmotion__brand" href="' . esc_url($home) . '"><span aria-hidden="true">81</span>'
            . '<strong>HELLO MY<br>TÜRKİYE</strong></a>';
    }

    private static function navigation($lang, $topic = '') {
        $en = $lang === 'en';
        $home = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
        $home = $home ?: home_url('/');
        $home=(string)apply_filters('hmt_integrated_topic_home_url',$home,$lang,$topic);
        $hub = $en ? 1519 : 1738;
        $cities = get_post_status($hub) === 'publish' ? get_permalink($hub) : '';
        return array($home, $cities);
    }

    private static function languages($city, $lang, $root = 0, $topic = '', $is_index = false) {
        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) { return; }
        $is_home = $is_index && $root && class_exists('HMT_Shell_Home') && HMT_Shell_Home::language((int) $root) === $lang;
        $pages = $is_home ? array('tr' => 377, 'en' => 1498) : ($is_index ? array('tr' => 1738, 'en' => 1519) : array('tr' => 6984, 'en' => 6985));
        $source = $root ?: ($city === 'zonguldak' ? $pages[$lang] : get_queried_object_id());
        $verified_shell=function_exists('hmt_dc_renderer_scope') ? hmt_dc_renderer_scope() : null;
        $verified_shell=$verified_shell && $verified_shell['city']===$city && $verified_shell['lang']===$lang
            && $source===$verified_shell['root'];
        if (pll_get_post_language($source, 'slug') !== $lang
            || (!$verified_shell && !$is_index && $city !== 'zonguldak' && get_post_field('post_name', $source) !== $city)) { return; }
        $links = array();
        foreach (array('tr' => 'Türkçe', 'en' => 'English') as $locale => $label) {
            $id = $locale === $lang ? $source : absint(pll_get_post($source, $locale));
            if (!$id || (($is_index || $city === 'zonguldak') && $id !== $pages[$locale]) || get_post_type($id) !== 'page'
                || get_post_status($id) !== 'publish' || get_post_field('post_password', $id)
                || pll_get_post_language($id, 'slug') !== $locale
                || (int) get_post_field('post_parent', $id) !== ($is_index ? 0 : ($locale === 'en' ? 1519 : 1738))
                || ($locale !== $lang && absint(pll_get_post($id, $lang)) !== $source)) { continue; }
            $url = $is_home ? pll_home_url($locale) : get_permalink($id);
            if ($topic && $url) { $url = add_query_arg('hmt_konu', $topic, $url); }
            $resolved=apply_filters('hmt_integrated_language_url',null,$url,$city,$topic,$locale);
            if ($resolved===false) continue;
            if (is_string($resolved) && $resolved!=='') $url=$resolved;
            $links[] = '<a lang="' . esc_attr($locale) . '" hreflang="' . esc_attr($locale) . '" href="'
                . esc_url($url) . '"' . ($lang === $locale ? ' aria-current="true"' : '') . '>'
                . esc_html($label) . '</a>';
        }
        if ($links) {
            echo '<div class="hmtmotion__languages" aria-label="' . esc_attr($lang === 'en' ? 'Languages' : 'Diller')
                . '">' . implode('', $links) . '</div>';
        }
    }

    public static function header($title, $city, $lang, $hero, $preview, $topic_context = array()) {
        $en = $lang === 'en';
        $topic = $topic_context['key'] ?? '';
        list($home, $cities) = self::navigation($lang,$topic);
        $root = $topic_context['root'] ?? 0;
        $city_url = $root ? get_permalink($root) : '';
        $index_links = $topic_context['index_navigation'] ?? array();
        ?>

        <div class="hmtmotion__bar">
            <?php self::brand($home); ?>
            <nav aria-label="<?php echo esc_attr($en ? 'Guide sections' : 'Rehber bölümleri'); ?>">
                <?php if ($index_links) : ?>
                    <?php foreach ($index_links as $fragment => $label) : ?>
                    <a href="#<?php echo esc_attr($fragment); ?>"><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                <?php else : ?>
                <?php if ($cities) : ?><a href="<?php echo esc_url($cities); ?>"><?php echo esc_html($en ? 'Cities' : 'Şehirler'); ?></a><?php endif; ?>
                <?php if ($topic) : ?>
                    <?php if ($city_url) : ?><a href="<?php echo esc_url($city_url); ?>"><?php echo esc_html($en ? 'Back to the city guide' : 'Şehir rehberine dön'); ?></a><?php endif; ?>
                    <?php if (!empty($topic_context['health_url'])) : ?><a href="<?php echo esc_url($topic_context['health_url']); ?>"><?php echo esc_html($en ? 'Healthcare guide' : 'Sağlık rehberi'); ?></a><?php endif; ?>
                    <a href="#hmtip-topic-guide"><?php echo esc_html($en ? 'Read the guide' : 'Rehberi oku'); ?></a>
                    <?php if (!empty($topic_context['sources'])) : ?><a href="#hmtip-topic-sources"><?php echo esc_html($en ? 'Sources' : 'Kaynaklar'); ?></a><?php endif; ?>
                <?php else : ?>
                <a href="#hmtip-profile"><?php echo esc_html($en ? 'The city' : 'Şehri tanıyın'); ?></a>
                <a href="#hmtip-topics"><?php echo esc_html($en ? 'Explore' : 'Keşfedin'); ?></a>
                <?php if ($city === 'zonguldak' || (class_exists('HMT_Registry') && !empty(HMT_Registry::province($city)['homepage']['routes']))) : ?><a href="#hmtip-routes"><?php echo esc_html($en ? 'Itineraries' : 'Gezi rotaları'); ?></a><?php endif; ?>
                <a href="#hmtip-services"><?php echo esc_html($en ? 'Local businesses' : 'Yerel işletmeler'); ?></a>
                <?php endif; ?>
                <?php endif; ?>
            </nav>
            <?php self::languages($city, $lang, $root, $topic, (bool) $index_links); ?>
        </div>
        <?php if ($index_links) { return; }
        $events_cover = $city === 'zonguldak' && $topic === 'events' && !$preview
            && function_exists('hmt_g15_is_target') && hmt_g15_is_target('events'); ?>
        <header class="hmtip__hero hmtmotion__cover<?php if ($events_cover) { echo ' hmt-events-hero-premium'; } ?>">
            <?php if (!$hero && function_exists('hmt_dc_renderer_scope') && hmt_dc_renderer_scope()) : ?>
                <img data-hmt-missing-photo="1" src="<?php echo esc_url(self::url('hmt-neutral-card.svg')); ?>" alt="">
            <?php endif; ?>
            <?php if ($hero) : ?>
                <img<?php if ($events_cover) { echo ' id="hmt-events-hero-photo" class="hmt-events-hero-photo"'; } ?> src="<?php echo esc_url($hero); ?>" alt="" fetchpriority="high" decoding="async">
            <?php endif; ?>
            <div class="hmtmotion__covertext">
                <?php if ($preview) : ?><span class="hmtmotion__preview"><?php echo esc_html($en ? 'Draft preview' : 'Taslak önizlemesi'); ?></span><?php endif; ?>
                <span class="hmtip__eyebrow"><?php echo esc_html($topic ? $topic_context['city_name'] : ($en ? 'CITY GUIDE' : 'ŞEHİR REHBERİ')); ?></span>
                <h2><?php echo esc_html($title); ?></h2>
                <?php if ($topic) : ?>
                    <?php if (!empty($topic_context['summary'])) : ?><p><?php echo esc_html($topic_context['summary']); ?></p><?php endif; ?>
                    <a class="hmtmotion__button" href="#hmtip-topic-guide"><?php echo esc_html($en ? 'Read the guide' : 'Rehberi oku'); ?> ↓</a>
                <?php else : ?>
                    <p><?php echo esc_html($en ? 'Discover the city, plan a visit and find local businesses.' : 'Şehri tanıyın, gezinizi planlayın ve yerel işletmelere ulaşın.'); ?></p>
                    <a class="hmtmotion__button" href="#hmtip-profile"><?php echo esc_html($en ? 'Start exploring' : 'Şehri keşfet'); ?> ↓</a>
                <?php endif; ?>
            </div>
        </header>
        <?php
    }

    /** An opt-in media attachment for a topic cover, never a guessed stock photo. */
    public static function public_image_attachment($id) {
        $post = get_post($id);
        return $post && $post->post_type === 'attachment'
            && $post->post_status === 'inherit'
            && wp_attachment_is_image($id)
            && get_post_status($id) === 'publish';
    }

    public static function topic_hero_url($city, $topic, $lang, $fallback = '') {
        if (!in_array($lang, array('tr', 'en'), true) || !is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city)) {
            return $fallback;
        }
        if ($city !== 'zonguldak') {
            if ($topic !== 'holiday_planner') {
                $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, $lang);
                if ($id > 0 && self::public_image_attachment($id)) {
                    $url = wp_get_attachment_image_url($id, 'full');
                    if (is_string($url) && $url !== '') { return $url; }
                }
            }
            if ($topic === 'history' && function_exists('hmt_dc_history_resolve_cover_url')) {
                $u = hmt_dc_history_resolve_cover_url($city, $lang);
                if (is_string($u) && $u !== '') { return $u; }
            }
            if ($topic === 'beaches' && function_exists('hmt_dc_beaches_shared_data') && function_exists('hmt_dc_beaches_resolve_cover_url')) {
                static $in_beaches_resolve = false;
                if (!$in_beaches_resolve) {
                    $in_beaches_resolve = true;
                    try {
                        $beach_data = hmt_dc_beaches_shared_data($city, $lang);
                        if (is_array($beach_data)) {
                            $u = hmt_dc_beaches_resolve_cover_url($beach_data);
                            if (is_string($u) && $u !== '') { return $u; }
                        }
                    } finally {
                        $in_beaches_resolve = false;
                    }
                }
            }
            if ($topic === 'transport' && class_exists('HMT_Transport_Beach_Parity') && method_exists('HMT_Transport_Beach_Parity', 'profile_hero_url')) {
                $u = HMT_Transport_Beach_Parity::profile_hero_url($city, $lang);
                if (is_string($u) && $u !== '') { return $u; }
            }
            if (class_exists('HMT_Registry')) {
                $card = HMT_Registry::card_url($city, $topic);
                if (is_string($card) && $card !== '') { return $card; }
            }
            if ($fallback !== '') { return $fallback; }
            $prov = class_exists('HMT_Registry') ? HMT_Registry::province($city) : null;
            $cover = is_array($prov) ? ($prov['cover'] ?? '') : '';
            return is_string($cover) && preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover)
                && is_readable(WP_CONTENT_DIR . '/' . $cover) ? content_url($cover) : '';
        }
        // Shared city home image: Design Center selection, then approved media ID.
        if ($topic === 'home') {
            $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'home', 'tr');
            if ($id <= 0) { $id = 9812; }
            if (!self::public_image_attachment($id)) { return ''; }
            $url = wp_get_attachment_image_url($id, 'full');
            return is_string($url) ? $url : '';
        }
        // Local, originally generated thematic artwork: no claims of depicting a real venue.
        $covers = array(
            'places'=>'places','holiday_planner'=>'holiday_planner','events'=>'events',
            'restaurants'=>'restaurants','accommodation'=>'accommodation','beaches'=>'beaches',
            'transport'=>'transport','history'=>'history','shopping'=>'shopping',
            'education'=>'education','health'=>'medical','medical'=>'medical',
            'economy'=>'economy','municipality'=>'municipality','sports'=>'sports','about'=>'about',
        );
        $art = '';
        if (isset($covers[$topic])) {
            $url = plugins_url('assets/zonguldak-hmt-original/' . $covers[$topic] . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
            $art = esc_url_raw($url);
            $fallback = $art;
        }
        // Defaults to zero. A verified module or a deliberate future admin setting
        // may supply a WordPress attachment ID; nothing changes on deployment alone.
        // -1 explicitly selects the thematic artwork, bypassing guide-owned covers.
        $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, $lang);
        if ($id === -1) {
            return $art !== '' ? $art : $fallback;
        }
        if ($id > 0 && self::public_image_attachment($id)) {
            $url = wp_get_attachment_image_url($id, 'full');
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }
        // Guide-owned topics use the same uploaded cover as their rendered subpage
        // header. Other topics keep their thematic artwork.
        $guide_ids = array(
            'history'=>9685, 'beaches'=>9577, 'education'=>9676,
            'sports'=>9790, 'economy'=>9759, 'municipality'=>9658, 'events'=>9439, 'about'=>9658,
        );
        if (isset($guide_ids[$topic]) && wp_attachment_is_image($guide_ids[$topic])) {
            $url = wp_get_attachment_image_url($guide_ids[$topic], 'full');
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }
        // The shared restaurant editorial uses the same approved cover in both languages.
        if ($topic === 'restaurants') {
            $approved = self::approved_cover($city, $topic, $lang);
            if ($approved !== '') {
                return $approved;
            }
        }
        return $fallback;
    }

    /** Single approved cover identity per topic, shared by cards and editorial heroes. */
    public static function approved_cover($city, $topic, $lang) {
        if ($city !== 'zonguldak' || !in_array($lang, array('tr', 'en'), true)) {
            return '';
        }
        if ($topic !== 'holiday_planner') {
            $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, $lang);
            if ($selected > 0 && self::public_image_attachment($selected)) {
                $url = wp_get_attachment_image_url($selected, 'full');
                if (is_string($url) && $url !== '') {
                    return $url;
                }
            }
        }
        $approved = array(
            'restaurants'=>array(9540, '1536x1536'),
            'accommodation'=>array(9555, 'full'),
            'transport'=>array(9585, 'full'),
            'shopping'=>array(9821, 'full'),
            'health'=>array(9134, 'full'),
        );
        if (!isset($approved[$topic])) {
            return '';
        }
        list($id, $size) = $approved[$topic];
        if (!wp_attachment_is_image($id)) {
            return '';
        }
        $url = wp_get_attachment_image_url($id, $size);
        return is_string($url) && $url !== '' ? $url : '';
    }

    /** Optional business provider, strictly scoped to the requested city/topic/language. */
    public static function verified_topic_businesses($city, $topic, $lang) {
        if ($city !== 'zonguldak' || !in_array($lang, array('tr', 'en'), true)
            || !is_string($topic) || $topic === '') { return 0; }
        $records = apply_filters('hmt_integrated_verified_topic_businesses', array(), $city, $topic, $lang);
        if (!is_array($records)) { return 0; }
        $cards = array();
        $seen = array();
        foreach (array_slice($records, 0, 100) as $record) {
            if (!is_array($record) || ($record['verified'] ?? false) !== true
                || ($record['city'] ?? null) !== $city || ($record['topic'] ?? null) !== $topic
                || ($record['lang'] ?? null) !== $lang) { continue; }
            $title = is_string($record['title'] ?? null) ? trim($record['title']) : '';
            $raw_url = is_string($record['url'] ?? null) ? trim($record['url']) : '';
            if ($title === '' || $raw_url === '' || strlen($title) > 180
                || strtolower((string) wp_parse_url($raw_url, PHP_URL_SCHEME)) !== 'https'
                || !wp_http_validate_url($raw_url)) { continue; }
            $url = esc_url($raw_url, array('https'));
            if (!$url || isset($seen[$url])) { continue; }
            $seen[$url] = true;
            $category = is_string($record['category'] ?? null) ? sanitize_text_field($record['category']) : '';
            $district = is_string($record['district'] ?? null) ? sanitize_text_field($record['district']) : '';
            $address = is_string($record['address'] ?? null) ? sanitize_text_field($record['address']) : '';
            $phone = is_string($record['phone'] ?? null) ? preg_replace('/[^+0-9]/', '', $record['phone']) : '';
            $phone = strlen($phone) >= 10 && strlen($phone) <= 16 ? $phone : '';
            $image_id = absint($record['image_id'] ?? 0);
            $image = $image_id && wp_attachment_is_image($image_id)
                ? wp_get_attachment_image($image_id, 'medium_large', false, array('loading'=>'lazy')) : '';
            // Some legitimate editorial cards have no media-library attachment.
            // Use a clearly-labelled topic illustration instead of a blank photo slot.
            if (!$image) {
                $art_url = plugins_url('assets/zonguldak-hmt-original/' . rawurlencode($topic) . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
                $alt = $lang === 'en' ? 'Illustrative category image, not a photo of the business' : 'Temsili kategori görseli; işletmenin fotoğrafı değildir';
                $image = '<img src="' . esc_url($art_url) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async">';
            }
            $cards[] = compact('title', 'url', 'category', 'district', 'address', 'phone', 'image');
            if (count($cards) >= 6) { break; }
        }
        if (!$cards) { return 0; }
        $en = $lang === 'en';
        echo '<section class="hmtmotion__verified-businesses" aria-label="'
            . esc_attr($en ? 'Verified local businesses' : 'Doğrulanmış yerel işletmeler') . '">';
        echo '<h2>' . esc_html($en ? 'Verified local businesses' : 'Doğrulanmış yerel işletmeler') . '</h2>';
        echo '<div class="hmtmotion__verified-grid">';
        foreach ($cards as $card) {
            echo '<article class="hmtmotion__verified-card">';
            if ($card['image']) { echo '<div class="hmtmotion__verified-photo">' . $card['image'] . '</div>'; }
            echo '<div class="hmtmotion__verified-detail">';
            if ($card['category']) { echo '<span class="hmtmotion__verified-category">' . esc_html($card['category']) . '</span>'; }
            echo '<h3>' . esc_html($card['title']) . '</h3>';
            if ($card['district']) { echo '<p>' . esc_html($card['district']) . '</p>'; }
            if ($card['address']) { echo '<p>' . esc_html($card['address']) . '</p>'; }
            echo '<div class="hmtmotion__verified-actions">';
            echo '<a href="' . esc_url($card['url']) . '" target="_blank" rel="noopener noreferrer">'
                . esc_html($en ? 'Official website' : 'Web sitesi') . ' ↗</a>';
            if ($card['address']) {
                $maps_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($card['title'] . ', ' . $card['address']);
                echo '<a href="' . esc_url($maps_url) . '" target="_blank" rel="noopener noreferrer">'
                    . esc_html($en ? 'Directions' : 'Yol tarifi') . ' ↗</a>';
            }
            if ($card['phone']) {
                echo '<a href="tel:' . esc_attr($card['phone']) . '">'
                    . esc_html($en ? 'Call' : 'Ara') . '</a>';
            }
            echo '</div></div></article>';
        }
        echo '</div></section>';
        return count($cards);
    }

    /** Optional and explicitly approved native promotions, limited to the Zonguldak topic route. */
    public static function verified_topic_promotions($city, $topic, $lang) {
        if ($city !== 'zonguldak' || !in_array($lang, array('tr', 'en'), true)
            || !is_string($topic) || $topic === '') { return 0; }
        // No provider means no promotional card and no implied sponsorship.
        $records = apply_filters('hmt_integrated_verified_topic_promotions', array(), $city, $topic, $lang);
        if (!is_array($records)) { return 0; }
        $cards = array(); $seen = array();
        foreach (array_slice($records, 0, 40) as $record) {
            if (!is_array($record) || ($record['verified'] ?? null) !== true
                || ($record['sponsored'] ?? null) !== true
                || ($record['city'] ?? null) !== $city
                || ($record['topic'] ?? null) !== $topic
                || ($record['lang'] ?? null) !== $lang) { continue; }
            $title = is_string($record['title'] ?? null) ? trim($record['title']) : '';
            $summary = is_string($record['summary'] ?? null) ? trim($record['summary']) : '';
            $url = is_string($record['url'] ?? null) ? trim($record['url']) : '';
            if ($title === '' || $url === '' || strlen($title) > 160 || strlen($summary) > 500
                || strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) !== 'https'
                || !wp_http_validate_url($url)) { continue; }
            $safe_url = esc_url($url, array('https'));
            if (!$safe_url || isset($seen[$safe_url])) { continue; }
            $seen[$safe_url] = true;
            $cards[] = array('title'=>$title, 'summary'=>$summary, 'url'=>$safe_url);
            if (count($cards) === 2) { break; }
        }
        if (!$cards) { return 0; }
        $en = $lang === 'en';
        echo '<aside class="hmtmotion__topic-promotions" aria-label="'
            . esc_attr($en ? 'Sponsored recommendations' : 'Sponsorlu öneriler') . '">';
        echo '<h2>' . esc_html($en ? 'Sponsored recommendations' : 'Sponsorlu öneriler') . '</h2>';
        echo '<div class="hmtmotion__promotion-grid">';
        foreach ($cards as $card) {
            echo '<article class="hmtmotion__promotion-card">'
                . '<span class="hmtmotion__promotion-disclosure">'
                . esc_html($en ? 'Advertisement · Sponsored' : 'Reklam · Sponsorlu') . '</span>'
                . '<h3>' . esc_html($card['title']) . '</h3>';
            if ($card['summary'] !== '') { echo '<p>' . esc_html($card['summary']) . '</p>'; }
            echo '<a href="' . $card['url'] . '" rel="sponsored nofollow noopener">'
                . esc_html($en ? 'View offer' : 'Teklifi incele') . ' →</a></article>';
        }
        echo '</div></aside>';
        return count($cards);
    }

    /**
     * Zonguldak editorial discovery + transparent affiliate banners + unsold ad slots.
     * No business is designated 'approved', 'sponsored', or endorsed without consent.
     * Static editorial picks are sourced from existing official-site verified provider.
     * TEST ONLY; no WordPress data or settings are changed.
     */
    public static function editorial_and_ad_slots($city, $lang, $topic = 'province') {
        $is_shared = $city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability($city, 'renderer');
        if (($city !== 'zonguldak' && !$is_shared) || !(class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null) || !in_array($lang, array('tr','en'), true)) { return; }
        $en = $lang === 'en';
        // Onaylı ana sayfa (province) düzeninde editoryal intro ve aday kartları bulunmaz;
        // yalnız affiliate bannerlar ve boş reklam alanları kalır. Konu sayfaları
        // topic_shortcode ile ayrı render edilir ve bu koşuldan etkilenmez.
        $province_home = ($topic === 'province');
        $root_id = $city === 'zonguldak' ? ($en ? 6985 : 6984) : (class_exists('HMT_Registry') ? HMT_Registry::verified_page_id($city, $lang) : 0);
        $root_url = $root_id && get_post_status($root_id) === 'publish' ? get_permalink($root_id) : '';
        echo '<section class="hmtmotion__commercial-zones" aria-label="' . esc_attr($en ? 'Local discoveries and partner links' : 'Yerel keşifler ve ortaklıklar') . '">';
        if (!$province_home) {
            echo '<div class="hmtmotion__editorial-intro"><span>HELLO MY TÜRKİYE</span><h2>' . esc_html($en ? 'Hello My Recommendations' : 'Hello My Önerileri') . '</h2>';
            echo '<p>' . esc_html($en ? 'Discover local businesses from the directory. These are not paid advertisements or approved endorsements.' : 'İlgili konudaki yerel işletmeleri keşfet. Bu kartlar ücretli reklam veya özel onay anlamına gelmez.') . '</p></div>';
        }
        // A limited set of existing non-promotional directory candidates is featured
        // for browsing only, never as a paid/sponsored or formally endorsed listing.
        $suggest_topic = array(
            'province'=>'restaurants','places'=>'restaurants','holiday_planner'=>'accommodation',
            'events'=>'restaurants','beaches'=>'accommodation','history'=>'shopping',
            'education'=>'transport','municipality'=>'transport','sports'=>'restaurants',
            'about'=>'accommodation',
        );
        $selected_topic = $suggest_topic[$topic] ?? $topic;
        $candidate_path = $city === 'zonguldak'
            ? __DIR__ . '/zonguldak-73-candidates.json'
            : dirname(__DIR__) . '/data/candidates/' . sanitize_file_name($city) . '.json';
        $candidates = is_readable($candidate_path) ? json_decode((string) file_get_contents($candidate_path), true) : array();
        $candidates = is_array($candidates) ? $candidates : array();
        $selection = array();
        foreach ($candidates as $candidate) {
            if (!is_array($candidate) || ($candidate['topic'] ?? '') !== $selected_topic
                || in_array($candidate['id'] ?? '', array('ZNG-021','ZNG-022','ZNG-039'), true)) { continue; }
            $selection[] = $candidate;
            if (count($selection) === 3) { break; }
        }
        if (!$province_home && $root_url && $selection) {
            $art = $city === 'zonguldak' ? self::url('zonguldak-hmt-original/' . $selected_topic . '.webp') : (class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $selected_topic) : '');
            $cover_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $selected_topic, $lang);
            if ($cover_id > 0 && self::public_image_attachment($cover_id)) {
                $selected_art = wp_get_attachment_image_url($cover_id, 'full');
                if ($selected_art) { $art = $selected_art; }
            }
            echo '<div class="hmtmotion__editorial-grid">';
            foreach ($selection as $candidate) {
                $url = add_query_arg('hmt_konu', $selected_topic, $root_url) . '#hmt-zng-' . sanitize_html_class($candidate['id']);
                $name = sanitize_text_field((string) ($candidate['title'] ?? ''));
                $district = sanitize_text_field((string) ($candidate['district'] ?? ''));
                if ($name === '') { continue; }
                echo '<a class="hmtmotion__editorial-card" href="' . esc_url($url) . '">';
                if ($art !== '') {
                    echo '<img loading="lazy" decoding="async" src="' . esc_url($art) . '" alt="' . esc_attr($en ? 'Category illustration, not an actual business photo' : 'Temsili kategori görseli; gerçek işletme fotoğrafı değildir') . '">';
                } else {
                    echo '<span class="hmtmotion__editorial-motif" aria-hidden="true">✦</span>';
                }
                echo '<span class="hmtmotion__editorial-content"><small>' . esc_html($en ? 'Discover in directory' : 'Rehberde keşfet') . '</small><strong>' . esc_html($name) . '</strong><span>' . esc_html($district) . '</span></span>';
                echo '</a>';
            }
            echo '</div>';
        }
        echo '<h3 class="hmtmotion__banner-title">' . esc_html($en ? 'Plan your next experience' : 'Yolculuğunu planla') . '</h3>';
        echo '<div class="hmtmotion__affiliate-banners">';
        $offers = self::city_affiliate_offers($city, $en ? 'en' : 'tr');
        foreach ($offers as $offer) {
            echo '<a class="hmtmotion__affiliate-banner" href="' . esc_url($offer['url']) . '" rel="sponsored nofollow noopener noreferrer" target="_blank">';
            echo '<span class="hmtmotion__affiliate-picture" style="background-image:url(' . esc_url(self::url('zonguldak-hmt-original/' . $offer['topic'] . '.webp')) . ')"></span>';
            echo '<span class="hmtmotion__affiliate-content"><small>' . esc_html($en ? 'Affiliate link' : 'Ortaklık bağlantısı') . '</small><strong>' . esc_html($offer['title']) . '</strong><span>' . esc_html($offer['text']) . '</span><b>' . esc_html($en ? 'Explore' : 'İncele') . ' ↗</b></span>';
            echo '</a>';
        }
        echo '</div>';
        echo '<div class="hmtmotion__ad-grid">';
        for ($i = 1; $i <= 2; $i++) {
            echo '<div class="hmtmotion__ad-placeholder" aria-label="' . esc_attr($en ? 'Unsold advertising placement' : 'Boş reklam alanı') . '">';
            echo '<span>' . esc_html($en ? 'ADVERTISING SPACE' : 'REKLAM ALANI') . '</span><strong>' . esc_html($en ? 'Your business can be featured here' : 'İşletmeniz burada yer alabilir') . '</strong>';
            echo '<small>' . esc_html($en ? 'Available placement · No sponsor assigned' : 'Boş alan · Sponsor atanmamıştır') . '</small></div>';
        }
        echo '</div></section>';
    }

    /** Final-page discovery cards, using the shared Core topic catalogue. */
    public static function topic_navigation($city, $lang, $root, $current = '') {
        $is_shared = $city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability($city, 'navigation');
        if (!$is_shared) { $is_shared=(bool)apply_filters('hmt_integrated_renderer_selected',false,$city,$lang,HMT_Registry::province($city),$current); }
        if (($city !== 'zonguldak' && !$is_shared) || !$root || get_post_status($root) !== 'publish'
            || !class_exists('HMT_Central_Core')) { return; }
        $en = $lang === 'en';
        $topics = HMT_Central_Core::topics();
        if (!is_array($topics) || !$topics) { return; }
        $physical = (bool)apply_filters('hmt_integrated_topic_physical',false,$city,$current,$lang);
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (HMT_Registry::province($city)[$lang] ?? ucfirst($city));
        if ($physical && function_exists('hmt_g15_home_topics')) {
            $catalog=array_column($topics,null,'key');
            $topics=[];
            foreach (hmt_g15_home_topics() as $key) {
                $item=$catalog[$key]??HMT_Registry::topic($key);
                if (!$item && class_exists('HMT_IP_Health_Guide')) {
                    $label=HMT_IP_Health_Guide::labels($lang)[$key]??'';
                    if ($label!=='') $item=[$lang=>$label];
                }
                if ($item) $topics[]=['key'=>$key]+$item;
            }
        }
        $section_id=$current==='home'?'hmtip-topics':'hmtmotion-more-guides';
        echo '<section class="hmtmotion__compact-guide" id="' . $section_id . '" aria-label="'
            . esc_attr($en ? 'Explore more topics' : 'Diğer konuları keşfet') . '">';
        echo '<div class="hmtmotion__discover-intro">';
        echo '<span class="hmtmotion__discover-kicker">' . esc_html($en ? 'KEEP EXPLORING' : 'KEŞFETMEYE DEVAM ET') . '</span>';
        $topic_count = function_exists('hmt_g15_home_topics') ? count(hmt_g15_home_topics()) : count($topics);
        echo '<h2>' . esc_html($en ? sprintf('Explore %d topics', $topic_count) : ($city === 'zonguldak' ? '21 konuya göz at' : sprintf('%d konuya göz at', $topic_count))) . '</h2>';
        echo '<p>' . esc_html($city === 'zonguldak'
            ? ($en ? 'From places to visit and local flavours to transport and everyday services, discover a different side of Zonguldak. Select a guide to continue.'
                   : 'Gezilecek yerlerden yerel lezzetlere, ulaşımdan günlük yaşam hizmetlerine kadar Zonguldak’ın farklı yönlerini keşfet. Merak ettiğin rehberi seçerek devam et.')
            : ($en ? sprintf('From places to visit and local flavours to transport and everyday services, discover %s by topic.', $city_name)
                   : sprintf('Gezilecek yerlerden yerel lezzetlere, ulaşımdan günlük yaşam hizmetlerine kadar %s şehrini konularına göre keşfet.', $city_name))) . '</p>';
        echo '</div>';
        echo '<nav class="hmtmotion__compact-topics" aria-label="' . esc_attr($en ? 'Topic guides' : 'Konu rehberleri') . '">';
        foreach ($topics as $item) {
            if (!is_array($item) || empty($item['key'])) { continue; }
            $key = sanitize_key($item['key']);
            if (function_exists('hmt_g15_home_topics') && !in_array($key, hmt_g15_home_topics(), true)) { continue; }
            $label = $en ? ($item['en'] ?? $item['tr'] ?? '') : ($item['tr'] ?? '');
            if (!is_string($label) || $label === '') { continue; }
            $has_content = ($city === 'zonguldak');
            if (!$has_content && class_exists('HMT_Integrated_Pilot_020')) {
                $rec = $key === 'health' && class_exists('HMT_IP_Health_Guide') ? HMT_IP_Health_Guide::data($city, $key, $lang)
                    : apply_filters('hmt_bridge_content', null, $city, $key, $lang);
                $has_content = HMT_Integrated_Pilot_020::matches_requested_scope($rec, $city, $key, $lang)
                    && HMT_Integrated_Pilot_020::is_publicly_verified($rec) && !empty($rec['content']);
            }
            $active = ($key === $current);
            if ($city === 'zonguldak') {
                $art = self::url('zonguldak-hmt-original/' . $key . '.webp');
            } elseif ($key === 'history' && class_exists('HMT_Integrated_Pilot_020') && method_exists('HMT_Integrated_Pilot_020', 'resolve_history_cover_url')) {
                $art = HMT_Integrated_Pilot_020::resolve_history_cover_url($city, $lang);
            } else {
                $art = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $key) : '';
            }
            $target = $physical ? (string)apply_filters('hmt_integrated_topic_url','',$city,$key,$lang) : '';
            if ($target || (!$physical && $has_content)) {
                $url = $target ?: add_query_arg('hmt_konu', $key, get_permalink($root));
                echo '<a class="hmtmotion__discover-card' . ($active ? ' is-current' : '') . '" href="'
                    . esc_url($url) . '"' . ($active ? ' aria-current="page"' : '') . '>';
                echo '<span class="hmtmotion__discover-thumb" aria-hidden="true"' . ($art ? ' style="background-image:url(' . esc_url($art) . ')"' : '') . '></span>';
                echo '<span class="hmtmotion__discover-card-mark" aria-hidden="true">✦</span>';
                echo '<strong>' . esc_html($label) . '</strong>';
                echo '<span class="hmtmotion__discover-card-arrow" aria-hidden="true">↗</span>';
                echo '</a>';
            } else {
                echo '<span class="hmtmotion__discover-card is-pending" aria-disabled="true">';
                echo '<span class="hmtmotion__discover-thumb" aria-hidden="true"' . ($art ? ' style="background-image:url(' . esc_url($art) . ')"' : '') . '></span>';
                echo '<span class="hmtmotion__discover-card-mark" aria-hidden="true">✦</span>';
                echo '<strong>' . esc_html($label) . '</strong>';
                echo '<span class="hmtmotion__discover-card-arrow" aria-hidden="true">·</span>';
                echo '</span>';
            }
        }
        echo '</nav>';
        echo '<p class="hmtmotion__discover-foot">' . esc_html($en
            ? sprintf('All guides belong to the same %s city guide.', $city_name)
            : sprintf('Tüm rehberler %s şehir rehberinin bir parçasıdır.', $city_name)) . '</p>';
        echo '</section>';
    }

    public static function profile($title, $lang, $about) {
        echo '<h2 class="hmtip__sectiontitle">' . esc_html($lang === 'en' ? 'Get to know ' . $title : 'Şehri tanıyın') . '</h2>';
        if (!empty($about['summary'])) {
            echo '<p class="hmtmotion__lead">' . esc_html($about['summary']) . '</p>';
        }
    }

    /**
     * Tek varsayılan galeri kaynağı: panel (Design Center) ve gerçek renderer
     * aynı fonksiyonu okur. Her slot kalıcı bir KAYIT kimliği taşır
     * (medya kimliği ile karışmaz); seçim sıradan bağımsız uygulanır.
     * Zonguldak'ta onaylı üç özgün çizim daima varsayılandır; kullanıcı
     * seçimi yalnız ilgili kalıcı kayda override olarak biner.
     */
    public static function gallery_defaults($intro, $city, $lang = 'tr', $preview = false) {
        $en = $lang === 'en';
        if ($city === 'zonguldak') {
            // Zonguldak public gallery uses only original HMT editorial artwork.
            // Existing Commons-licensed images are not reused without attribution.
            // Bu varsayılan gelecekteki yeni galeri verisinden etkilenmez.
            return array(
                array('identity' => 'art-beaches', 'src' => self::url('zonguldak-hmt-original/beaches.webp'), 'caption' => $en ? 'Black Sea coast · illustration' : 'Karadeniz kıyısı · temsili çizim', 'alt' => $en ? 'Illustrative Black Sea coast artwork' : 'Karadeniz kıyısını temsil eden çizim'),
                array('identity' => 'art-places', 'src' => self::url('zonguldak-hmt-original/places.webp'), 'caption' => $en ? 'Nature and discovery · illustration' : 'Doğa ve keşif · temsili çizim', 'alt' => $en ? 'Illustrative landscape artwork' : 'Doğayı temsil eden çizim'),
                array('identity' => 'art-history', 'src' => self::url('zonguldak-hmt-original/history.webp'), 'caption' => $en ? 'Heritage · illustration' : 'Tarih ve kültür · temsili çizim', 'alt' => $en ? 'Illustrative cultural heritage artwork' : 'Tarih ve kültürü temsil eden çizim'),
            );
        }
        $slots = array();
        foreach (array_slice((array) ($intro['gallery'] ?? array()), 0, 3) as $photo) {
            if (!is_array($photo)) { continue; }
            $caption = (string) ($photo['caption'] ?? '');
            if ($caption === '') { continue; }
            $src = '';
            $identity = '';
            $alt = '';
            $id = absint($photo['image_id'] ?? 0);
            $pid = sanitize_title((string) ($photo['id'] ?? ''));
            if ($id > 0) {
                $src = wp_attachment_is_image($id) ? wp_get_attachment_image_url($id, 'large') : '';
                $identity = $pid !== '' ? 'rec-' . $pid : 'photo-' . $id; // Legacy: yalnız id'siz eski veri; kabul aracı WARN verir.
                $alt = (string) get_post_meta($id, '_wp_attachment_image_alt', true);
            } else {
                // URL tabanlı doğrulanmış fotoğraf: yalnız kalıcı id ile kabul edilir.
                $u = (string) ($photo['src'] ?? '');
                if ($pid !== '' && $u !== '' && preg_match('~^https?://~i', $u)) {
                    $src = $u;
                    $identity = 'rec-' . $pid;
                    $alt = (string) ($photo['alt'] ?? '');
                }
            }
            if ($src === '' || $identity === '') { continue; }
            $slots[] = array('identity' => $identity, 'src' => $src, 'caption' => $caption, 'alt' => $alt);
        }
        return $slots;
    }

    public static function gallery($intro, $city, $lang, $preview, $url) {
        $en = $lang === 'en';
        $photos = array();
        foreach (self::gallery_defaults($intro, $city, $lang, $preview) as $slot) {
            $src = (string) $slot['src'];
            if ($src === '') { continue; }
            if (function_exists('hmt_dc_cm_ctx_gallery')) {
                $src = (string) apply_filters('hmt_editorial_image_src', $src, hmt_dc_cm_ctx_gallery($city, (string) $slot['identity'], (string) $slot['caption']));
            }
            $photos[] = array($src, (string) $slot['caption'], (string) $slot['alt']);
        }
        if (!$photos) { return; }
        ?>
        <section id="hmtip-photos" class="hmtmotion__gallery" aria-label="<?php echo esc_attr($en ? 'City photos' : 'Şehir fotoğrafları'); ?>">
            <h2><?php echo esc_html($city === 'zonguldak'
                ? ($en ? 'From the coast to the caves' : 'Kıyıdan mağaraya, mağaradan antik kente')
                : ($en ? 'Explore in photos' : 'Fotoğraflarla keşfedin')); ?></h2>
            <div class="hmtmotion__album<?php echo count($photos) === 3 ? ' hmtmotion__album--stack' : ''; ?>" tabindex="0" aria-label="<?php echo esc_attr($en ? 'Photo album' : 'Fotoğraf albümü'); ?>">
                <?php foreach ($photos as list($src, $caption, $alt)) : ?>
                    <figure class="hmtmotion__photo">
                        <img src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($alt); ?>" loading="lazy" decoding="async">
                        <figcaption><?php echo esc_html($caption); ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <div class="hmtmotion__tiles">
                <?php foreach ($photos as list($src, $caption, $alt)) : ?>
                    <figure class="hmtmotion__tile" tabindex="0">
                        <img src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($alt); ?>" loading="lazy" decoding="async">
                        <figcaption><?php echo esc_html($caption); ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if ($url) : ?><a class="hmtmotion__button" href="<?php echo esc_url($url); ?>"><?php echo esc_html($en ? 'Places to visit' : 'Gezilecek yerler'); ?> →</a><?php endif; ?>
        </section>
        <?php
    }

    /**
     * Global HMT Motion City business entry points for all province/topic guides.
     * Keep these visible even if Directorist is disabled or its shortcodes are absent.
     * Use the current site's WordPress permalinks to preserve Softaculous staging paths.
     */
    public static function business_pages($lang, $prefer_login = false) {
        $en = $lang === 'en';
        $routes = array(
            'add' => array(
                'slugs' => $en ? array('add-listing', 'listeleme-ekle') : array('listeleme-ekle'),
                'fallback' => $en ? 'en/add-listing/' : 'listeleme-ekle/',
                'label' => $en ? 'Add Your Business Free' : 'İşletmeni Ücretsiz Ekle',
            ),
            'dashboard' => array(
                'slugs' => array('kontrol-paneli'),
                'fallback' => 'kontrol-paneli/',
                'label' => $en ? 'Business Login' : 'İşletme Girişi',
            ),
        );
        $links = array();
        foreach ($routes as $key => $route) {
            $url = '';
            foreach ($route['slugs'] as $slug) {
                $page = get_page_by_path($slug, OBJECT, 'page');
                if (!is_object($page) || $page->post_status !== 'publish'
                    || !empty($page->post_password)) { continue; }
                // Prefer an actual English translation for the English add-listing link.
                // The shared login page may legitimately redirect to a Turkish sign-in screen.
                if ($key === 'add' && $en && $slug === 'add-listing'
                    && function_exists('pll_get_post_language')
                    && pll_get_post_language($page->ID, 'slug') !== 'en') { continue; }
                $permalink = get_permalink($page->ID);
                if (is_string($permalink) && $permalink !== '') {
                    $url = $permalink;
                    break;
                }
            }
            if ($url === '') { $url = home_url('/' . $route['fallback']); }
            if ($key === 'dashboard' && $en
                && !in_array($_GET['hmt_konu'] ?? '', array('holiday_planner', 'hospitals'), true)
                && class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path() !== null
                && function_exists('pll_get_post')) {
                $login = get_page_by_path('sign-in-2', OBJECT, 'page');
                $id = $login ? (int) pll_get_post($login->ID, 'en') : 0;
                $english_login = $id ? get_post($id) : null;
                if ($english_login && $english_login->post_type === 'page' && $english_login->post_status === 'publish'
                    && $english_login->post_password === '' && pll_get_post_language($id, 'slug') === 'en'
                    && (int) pll_get_post($id, 'tr') === (int) $login->ID) {
                    $english_url = get_permalink($id);
                    if (is_string($english_url) && strpos($english_url, trailingslashit(home_url('/'))) === 0) {
                        $url = $english_url;
                    }
                }
            }
            // Optional central route override for future 81-province rollout.
            $url = apply_filters('hmt_ip_business_action_url', $url, $key, $lang);
            if (!is_string($url) || $url === '') {
                $url = home_url('/' . $route['fallback']);
            }
            $links[$key] = array('url' => esc_url_raw($url), 'label' => $route['label']);
        }
        return $links;
    }

    public static function business_actions($lang, $links) {
        $en = $lang === 'en';
        echo '<h2 class="hmtip__sectiontitle">' . esc_html($en ? 'Local businesses and services' : 'Yerel işletmeler ve hizmetler') . '</h2>';
        self::business_buttons(self::business_pages($lang));
    }

    private static function business_buttons($links) {
        if (!$links) { return; }
        echo '<div class="hmtmotion__buttons">';
        foreach ($links as $key => $link) {
            echo '<a class="hmtmotion__button' . ($key === 'dashboard' ? ' hmtmotion__button--outline' : '')
                . '" href="' . esc_url($link['url']) . '">' . esc_html($link['label']) . '</a>';
        }
        echo '</div>';
    }

    public static function footer($city, $lang, $preview, $business_links, $event_url, $root = 0, $topic = '', $index_description = null) {
        $en = $lang === 'en';
        // Visitor-facing photo-credit panel intentionally removed from this layout.
        // IMPORTANT: CC BY-SA images must still receive legally adequate attribution.
        // Before production deployment, replace attribution-required assets with
        // properly licensed non-attribution images or provide compliant per-image
        // attribution without reintroducing a credits section.
        list($home, $cities) = self::navigation($lang,$topic);
        ?>
        <footer class="hmtmotion__footer">
            <div class="hmtmotion__footergrid">
                <div>
                    <?php self::brand($home); ?>
                    <p><?php echo esc_html($index_description ?? ($en ? 'A national platform connecting people with verified businesses across Türkiye.' : 'İnsanları Türkiye genelindeki doğrulanmış işletmelerle buluşturan ulusal bir platform.')); ?></p>
                    <?php self::languages($city, $lang, $root, $topic, $index_description !== null); ?>
                </div>
                <nav aria-label="<?php echo esc_attr($en ? 'Quick links' : 'Hızlı Erişim'); ?>">
                    <h3><?php echo esc_html($en ? 'Quick links' : 'Hızlı Erişim'); ?></h3>
                    <ul>
                        <li><a href="<?php echo esc_url($home); ?>"><?php echo esc_html($en ? 'Explore' : 'Keşfet'); ?></a></li>
                        <?php if ($cities) : ?><li><a href="<?php echo esc_url($cities); ?>"><?php echo esc_html($en ? 'Cities' : 'Şehirler'); ?></a></li><?php endif; ?>
                        <?php if ($event_url) : ?><li><a href="<?php echo esc_url($event_url); ?>"><?php echo esc_html($en ? 'Events and experiences' : 'Etkinlikler ve deneyimler'); ?></a></li><?php endif; ?>
                    </ul>
                    <form action="<?php echo esc_url($home); ?>" method="get" role="search" class="hmtmotion__search">
                        <label for="hmtmotion-search"><?php echo esc_html($en ? 'Search Türkiye' : 'Türkiye’de ara'); ?></label>
                        <div><input id="hmtmotion-search" name="s" type="search" required><button type="submit"><?php echo esc_html($en ? 'Search' : 'Ara'); ?></button></div>
                    </form>
                </nav>
                <div>
                    <h3><?php echo esc_html($en ? 'For businesses' : 'İşletmeler İçin'); ?></h3>
                    <p><?php echo esc_html($en ? 'List your business on Hello My Türkiye and reach visitors exploring Türkiye.' : 'İşletmenizi Hello My Türkiye’ye ekleyin ve Türkiye’yi keşfeden ziyaretçilere ulaşın.'); ?></p>
                    <?php self::business_buttons(self::business_pages($lang, $index_description !== null)); ?>
                </div>
            </div>
            <div class="hmtmotion__footerline"><?php echo esc_html($en ? '81 PROVINCES. ENDLESS DISCOVERY.' : '81 İL. SINIRSIZ KEŞİF.'); ?></div>
        </footer>
        <?php
    }
}
