<?php
/**
 * Plugin Name: HMT Directorist Konu Rehberi Köprüsü
 * Description: Zonguldak'ın mevcut HTML/CSS işletme kartlarını yalnızca yayımlanmış Directorist kayıtlarından besler. Bannerlara, Tatil Planlayıcıya ve core dosyalarına dokunmaz.
 * Version: 1.3.4
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

final class HMT_Directorist_Topic_Bridge_100 {
    const TOPICS = array(
        'restaurants' => array('cat'=>'restoranlar'),
        'accommodation' => array('cat'=>'konaklama'),
        'medical' => array('cat'=>'medikal'),
        'pharmacies' => array('cat'=>'eczaneler'),
        'private_clinics' => array('cat'=>'ozel-klinikler'),
        'dentistry' => array('cat'=>'dis-sagligi'),
        'psychology' => array('cat'=>'psikoloji'),
        'opticians' => array('cat'=>'optikler'),
        'hearing_aids' => array('cat'=>'isitme-cihazlari'),
        'transport' => array('cat'=>'ulasim'),
        'shopping' => array('cat'=>'alisveris'),
        'economy' => array('cat'=>'ekonomi-ve-osb'),
    );

    public static function boot() {
        // HMT's virtual topic route is rendered during the_content priority 8.
        // The accommodation grid is replaced before the design-center rewrite
        // (3501) so the new cards receive the same editorial layout, filters
        // and short basic-card labels as the cards they replace.
        add_filter('the_content', array(__CLASS__, 'replace_accommodation_cards'), 3000);
        add_filter('the_content', array(__CLASS__, 'replace_topic_cards'), 9999);
        add_filter('template_include', array(__CLASS__, 'special_listing_template'), 9999);
        add_action('template_redirect', array(__CLASS__, 'redirect_basic_listing'), 9);
        add_filter('body_class', array(__CLASS__, 'directory_body_class'), 20);
        add_shortcode('hmt_zonguldak_isletme_rehberi', array(__CLASS__, 'render_all_businesses'));

        if (self::test_installation()) {
            add_action('pre_get_posts', array(__CLASS__, 'exclude_translation_rows'));
            add_filter('wp_count_posts', array(__CLASS__, 'count_primary_listings'), 10, 2);
            add_action('template_redirect', array(__CLASS__, 'guard_translation_route'), 8);
            add_action('template_redirect', array(__CLASS__, 'use_listing_seo_provider'), 20);
            add_filter('post_thumbnail_id', array(__CLASS__, 'translated_thumbnail'), 10, 2);
            add_filter('rank_math/frontend/description', array(__CLASS__, 'translated_description'));
            add_filter('rank_math/frontend/title', array(__CLASS__, 'translated_seo_title'));
            add_filter('rank_math/opengraph/facebook/image', array(__CLASS__, 'detail_share_photo'));
            add_filter('rank_math/opengraph/twitter/image', array(__CLASS__, 'detail_share_photo'));
            add_filter('the_title', array(__CLASS__, 'translated_title'), 10, 2);
            add_filter('map_meta_cap', array(__CLASS__, 'protect_translation_row'), 10, 4);
            add_action('save_post_at_biz_dir', array(__CLASS__, 'schedule_detail_purge'));
            foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $event) {
                add_action($event, array(__CLASS__, 'shared_meta_changed'), 10, 3);
            }
            add_action('set_object_terms', array(__CLASS__, 'schedule_detail_purge'));
        }
    }
    private static function test_installation() {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    const TRANSLATION_SOURCE = '_hmt_listing_translation_source';
    private static $pending_detail_purges = array();

    // Polylang owns the public language route. Directorist fields and claims belong to the source.
    public static function translation_source($id) {
        $id = (int) $id;
        $source_id = (int) get_post_meta($id, self::TRANSLATION_SOURCE, true);
        if ($source_id <= 0 || $source_id === $id || !function_exists('pll_get_post')
            || !function_exists('pll_get_post_language')) {
            return 0;
        }

        $source = get_post($source_id);
        $translation = get_post($id);
        if (!$source || !$translation || $source->post_type !== 'at_biz_dir'
            || $translation->post_type !== $source->post_type || $source->post_status !== 'publish'
            || $translation->post_status !== 'publish' || $source->post_password !== ''
            || $translation->post_password !== '' || get_post_meta($source_id, self::TRANSLATION_SOURCE, true)) {
            return 0;
        }

        $language = pll_get_post_language($id, 'slug');
        $source_language = pll_get_post_language($source_id, 'slug');
        return $language && $source_language && $language !== $source_language
            && (int) pll_get_post($source_id, $language) === $id
            && (int) pll_get_post($id, $source_language) === $source_id ? $source_id : 0;
    }

    public static function listing_url($source_id, $language) {
        if (function_exists('pll_get_post')) {
            $translated = (int) pll_get_post($source_id, $language);
            if ($translated && self::translation_source($translated) === (int) $source_id) {
                return get_permalink($translated);
            }
        }
        return get_permalink($source_id);
    }

    public static function exclude_translation_rows($query) {
        if ($query->is_singular() || !in_array('at_biz_dir', (array) $query->get('post_type'), true)) {
            return;
        }
        $source_only = array('key' => self::TRANSLATION_SOURCE, 'compare' => 'NOT EXISTS');
        $current = $query->get('meta_query');
        $query->set('meta_query', is_array($current) && $current
            ? array('relation' => 'AND', $current, $source_only)
            : array($source_only));
    }

    public static function count_primary_listings($counts, $type) {
        if ($type !== 'at_biz_dir' || !is_admin()) {
            return $counts;
        }

        global $wpdb;
        $translation_counts = $wpdb->get_results($wpdb->prepare(
            "SELECT p.post_status, COUNT(DISTINCT p.ID) AS total
             FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id
             WHERE p.post_type = %s AND m.meta_key = %s GROUP BY p.post_status",
            $type,
            self::TRANSLATION_SOURCE
        ));
        $counts = clone $counts;
        foreach ($translation_counts as $row) {
            if (isset($counts->{$row->post_status})) {
                $counts->{$row->post_status} = max(0, (int) $counts->{$row->post_status} - (int) $row->total);
            }
        }
        return $counts;
    }

    public static function protect_translation_row($caps, $cap, $user_id, $args) {
        if (in_array($cap, array('edit_post', 'delete_post'), true) && !empty($args[0])
            && get_post_type((int) $args[0]) === 'at_biz_dir'
            && get_post_meta((int) $args[0], self::TRANSLATION_SOURCE, true)) {
            return array('do_not_allow');
        }
        return $caps;
    }

    public static function guard_translation_route() {
        if (!is_singular('at_biz_dir')) {
            return;
        }
        $id = (int) get_queried_object_id();
        if (!get_post_meta($id, self::TRANSLATION_SOURCE, true)) {
            return;
        }
        $source = self::translation_source($id);
        if (!$source || (!self::detail_profile($source, 'en') && !self::basic_listing_destination($id))) {
            $GLOBALS['wp_query']->set_404();
            status_header(404);
            nocache_headers();
        }
    }

    private static function current_paired_listing() {
        if (!is_singular('at_biz_dir')) {
            return 0;
        }
        $id = (int) get_queried_object_id();
        return self::translation_source($id) ?: (self::listing_url($id, 'en') !== get_permalink($id) ? $id : 0);
    }

    public static function use_listing_seo_provider() {
        if (!defined('RANK_MATH_VERSION') || !self::current_paired_listing()) {
            return;
        }

        // Rank Math already supplies the description and social metadata for this detail.
        // Keep ThinkRank's indexing policy, canonical and site metadata.
        $duplicates = array(
            1 => 'output_meta_description',
            3 => 'output_open_graph_tags',
            4 => 'output_twitter_card_tags',
        );
        $head = $GLOBALS['wp_filter']['wp_head'] ?? null;
        foreach ($duplicates as $priority => $method) {
            foreach ($head->callbacks[$priority] ?? array() as $entry) {
                $callback = $entry['function'];
                if (is_array($callback) && $callback[0] instanceof \ThinkRank\Frontend\SEO_Manager
                    && $callback[1] === $method) {
                    remove_action('wp_head', $callback, $priority);
                }
            }
        }
    }

    public static function detail_share_photo($image) {
        $source = self::current_paired_listing();
        $profile = $source ? self::detail_profile($source, 'en') : array();
        return $profile['photo'] ?? $image;
    }

    public static function translated_thumbnail($thumbnail, $post) {
        $source = $post instanceof WP_Post && $post->post_type === 'at_biz_dir'
            ? self::translation_source($post->ID) : 0;
        return $source ? get_post_thumbnail_id($source) : $thumbnail;
    }

    public static function translated_title($title, $id) {
        $source = $id && get_post_type($id) === 'at_biz_dir' ? self::translation_source($id) : 0;
        return $source ? get_the_title($source) : $title;
    }

    public static function translated_seo_title($title) {
        $source = is_singular('at_biz_dir') ? self::translation_source(get_queried_object_id()) : 0;
        return $source ? get_the_title($source) . ' | ' . get_bloginfo('name') : $title;
    }

    public static function translated_description($description) {
        $source = self::current_paired_listing();
        if (!$source) {
            return $description;
        }
        $format = pll_get_post_language(get_queried_object_id(), 'slug') === 'en'
            ? 'Contact and location information for %s in the Hello My Türkiye business directory.'
            : 'Hello My Türkiye işletme rehberinde %s için iletişim ve konum bilgileri.';
        return sprintf($format, get_the_title($source));
    }

    public static function shared_meta_changed($meta_id, $post_id, $meta_key) {
        if (!in_array($meta_key, array('_eael_post_view_count', '_edit_lock', '_edit_last', 'rank_math_internal_links_processed'), true)) {
            self::schedule_detail_purge($post_id);
        }
    }

    public static function schedule_detail_purge($post_id) {
        $post_id = (int) $post_id;
        if (get_post_type($post_id) !== 'at_biz_dir' || !function_exists('pll_get_post_translations')
            || get_post_meta($post_id, self::TRANSLATION_SOURCE, true)) {
            return;
        }
        foreach (pll_get_post_translations($post_id) as $id) {
            if ((int) get_post_meta($id, self::TRANSLATION_SOURCE, true) === $post_id) {
                self::$pending_detail_purges[(int) $id] = true;
            }
        }
        if (self::$pending_detail_purges) {
            add_action('shutdown', array(__CLASS__, 'purge_translated_details'), 0);
        }
    }

    public static function purge_translated_details() {
        foreach (array_keys(self::$pending_detail_purges) as $id) {
            clean_post_cache($id);
            do_action('litespeed_purge_post', $id);
        }
    }

    private static function allowed_context($content) {
        if (!self::test_installation() || is_admin() || !is_singular('page')) { return false; }
        if (!is_string($content) || strpos($content, 'hmtfood__list') === false || strpos($content, 'hmtfood__grid') === false) { return false; }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return false; }
        $id = (int)get_queried_object_id();
        if (!$id || get_post_field('post_name', $id) !== 'zonguldak') { return false; }
        return true;
    }
    // Use the requested Turkish province route, not any nested lang="en" tag in
    // the fully assembled HMT page. English language snippets can occur inside
    // banners and previously made 12 topic guides render TR visitors in English.
    private static function turkish_zonguldak_route() {
        $path = (string)wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return strpos($path, '/sehirler/zonguldak') !== false
            && strpos($path, '/en/') === false;
    }

    // Text-only adjustments in the existing Zonguldak business guides. Keep
    // HTML structure, image paths, classes, banner positions and card order intact.
    private static function turkish_card_labels($html) {
        if (!self::turkish_zonguldak_route()) { return $html; }
        $labels = array(
            '>HELLO MY RECOMMENDS<' => '>HELLO MY ÖNERİYOR<',
            '>SPONSORED PROMOTION<' => '>SPONSORLU TANITIM<',
            '>MONTHLY PLAN BENEFITS<' => '>AYLIK ÜYELİK AVANTAJLARI<',
            '>MONTHLY SPONSORED PROMOTION<' => '>AYLIK SPONSORLU TANITIM<',
            '>PROMOTION SPACE<' => '>TANITIM ALANI<',
            '>BASIC DIRECTORY ENTRY<' => '>TEMEL REHBER KAYDI<',
            '>FREE DIRECTORY LISTING<' => '>ÜCRETSİZ REHBER KAYDI<',
            '>FEATURED PROFILE<' => '>ÖNE ÇIKAN PROFİL<',
            '>Business details<' => '>İşletme Detayı<',
            '>Call<' => '>Ara<',
            '>Open map<' => '>Haritada Gör<',
            '>Directions<' => '>Yol Tarifi<',
            '>Visit website<' => '>Web Sitesi<',
            '>Request business ownership<' => '>İşletmeni Sahiplen<',
            'İşletmemi Sahiplen' => 'İşletmeni Sahiplen',
            'İşletmemi sahiplen' => 'İşletmeni Sahiplen',
            '>Advertisement<' => '>Reklam<',
            'alt="Category illustration, not a photo of the business"' => 'alt="Temsili kategori görseli; işletmenin gerçek fotoğrafı değildir"',
            'alt="Representative category artwork"' => 'alt="Temsili kategori görseli"',
        );
        $html = strtr($html, $labels);
        $categories = array(
            'Accommodation' => 'Konaklama',
            'Restaurants' => 'Restoranlar',
            'Restaurant' => 'Restoran',
            'Medical' => 'Medikal',
            'Pharmacies' => 'Eczaneler',
            'Pharmacy' => 'Eczane',
            'Private Clinics' => 'Özel Klinikler',
            'Dentistry' => 'Diş Sağlığı',
            'Psychology' => 'Psikoloji',
            'Opticians' => 'Optikler',
            'Hearing Aids' => 'İşitme Cihazları',
            'Transport' => 'Ulaşım',
            'Shopping' => 'Alışveriş',
            'Economy' => 'Ekonomi & OSB',
        );
        $html = preg_replace_callback(
            '~(<p\\b[^>]*class="[^"]*\\bhmtfood__(?:meta|showcase-meta)\\b[^"]*"[^>]*>)(.*?)(</p>)~s',
            static function ($m) use ($categories) {
                return $m[1] . strtr($m[2], $categories) . $m[3];
            },
            $html
        );
        return is_string($html) ? $html : '';
    }

    private static function is_private_preview() {
        return isset($_GET['hmt_dir_preview']) && (string)$_GET['hmt_dir_preview'] === '1' && current_user_can('manage_options');
    }
    private static function catalog_source_language($city,$topic,$preview) {
        // GÖREV 05 — verified Medikal/Optikler EN added to the existing Hearing/Restaurants source-language scope only.
        if ($city !== 'zonguldak' || !in_array($topic, array('restaurants', 'hearing_aids', 'medical', 'opticians', 'psychology', 'pharmacies', 'private_clinics', 'dentistry', 'accommodation', 'shopping', 'transport', 'economy'), true) || $preview || !self::test_installation()
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')
            || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
            || wp_unslash($_GET['hmt_konu']) !== $topic) { return ''; }
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true) && !self::strict_new_topic_route($topic)) { return ''; }
        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $id = (int)get_queried_object_id();
        if ((!in_array($topic,array('accommodation','shopping','transport','economy'),true) && $path !== HMT_Central_Core::staging_base_path() . '/en/cities/zonguldak/') || $id !== 6985
            || pll_get_post_language($id, 'slug') !== 'en' || (int)pll_get_post($id, 'tr') !== 6984
            || (int)pll_get_post(6984, 'en') !== $id) { return ''; }
        // The hearing-aids pilot is public EN only. Do not extend the restaurant preview policy.
        if ($topic === 'hearing_aids' && (is_admin() || is_preview() || is_feed() || is_embed()
            || !is_singular('page') || !is_main_query() || isset($_GET['hmt_dir_preview'])
            || pll_get_post_language(6984, 'slug') !== 'tr')) { return ''; }
        // GÖREV 05 — Medikal/Optikler verified EN keep the same public-EN-only strictness as Hearing; no preview policy change.
        if (in_array($topic, array('medical', 'opticians', 'psychology', 'pharmacies', 'private_clinics', 'dentistry', 'accommodation', 'shopping', 'transport', 'economy'), true) && (is_admin() || is_preview() || is_feed() || is_embed()
            || !is_singular('page') || !is_main_query() || isset($_GET['hmt_dir_preview'])
            || pll_get_post_language(6984, 'slug') !== 'tr')) { return ''; }
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)) {
            $page=get_post(6985);
            if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!=='') return '';
        }
        // Both guides refer to the same physical businesses in the published source catalogue.
        // The renderer still receives EN for labels and links. Only this query uses the source language.
        return 'tr';
    }
    private static function directorist_posts($city,$topic,$preview=false) {
        if (!isset(self::TOPICS[$topic])) { return array(); }
        $source_language = self::catalog_source_language($city,$topic,$preview);
        $term = static function ($slug,$taxonomy) use ($source_language) {
            if ($source_language === '') {
                return get_term_by('slug',$slug,$taxonomy);
            }
            // Resolve term identities in the same verified source language as the posts.
            // The current EN language can otherwise hide both source taxonomies.
            $matches = get_terms(array(
                'taxonomy'=>$taxonomy,'slug'=>$slug,'lang'=>$source_language,
                'hide_empty'=>false,'number'=>2,
            ));
            return is_array($matches) && count($matches)===1 && $matches[0] instanceof WP_Term
                ? $matches[0] : false;
        };
        $root = $term($city,'at_biz_dir-location');
        $cat = $term(self::TOPICS[$topic]['cat'],'at_biz_dir-category');
        if (!$root || is_wp_error($root) || !$cat || is_wp_error($cat)) { return array(); }
        $query = array(
            'post_type'=>'at_biz_dir',
            'post_status'=>$preview ? array('publish','draft') : 'publish',
            'posts_per_page'=>250,
            'orderby'=>'title','order'=>'ASC',
            'no_found_rows'=>true,
            'suppress_filters'=>false,
            'tax_query'=>array('relation'=>'AND',
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array((int)$cat->term_id),'include_children'=>false),
            )
        );
        if ($source_language !== '') { $query['lang'] = $source_language; }
        $posts = get_posts($query);
        return is_array($posts) ? $posts : array();
    }
    private static function legacy_number($p) {
        return preg_match('/^hmt-zng-([0-9]{3})-/', (string)$p->post_name, $m) ? (int)$m[1] : 999999;
    }
    private static function district($id, $city, $terms = null) {
        if ($terms === null) { $terms = wp_get_post_terms((int)$id, 'at_biz_dir-location'); }
        if (!is_array($terms) || is_wp_error($terms)) { return ''; }
        foreach ($terms as $t) {
            if ($t->slug === $city || $t->slug === $city.'-en') { continue; }
            if ((int)$t->parent > 0) { return $t->name === 'Karadeniz Ereğli' ? 'Ereğli' : (string)$t->name; }
        }
        return '';
    }
    private static function paragraph($html,$prefix) {
        if (preg_match('~<p[^>]*>\s*'.preg_quote($prefix,'~').'\s*(.*?)</p>~is', (string)$html, $m)) {
            return trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }
        return '';
    }
    private static function category_text($html, $topic) {
        if (preg_match('~<strong[^>]*>.*?</strong>\s*[—\-]\s*([^<]+)~us', (string)$html, $m)) {
            $category = trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            // Some legacy accommodation descriptions are plain text after the title.
            // Stop at a structured field on its own line, not at arbitrary whitespace.
            if ($topic === 'accommodation') {
                $parts = preg_split('~\R[ \t\r\n]*(?=Adres:|Telefon:|HMT kaynak kodu:)~u', $category, 2);
                if (is_array($parts) && count($parts) === 2) { $category = trim($parts[0]); }
            }
            return $category;
        }
        return ucwords(str_replace('_',' ',$topic));
    }
    private static function record($p,$topic,$city,$location_terms=null) {
        $n=self::legacy_number($p);
        $id=$n < 999999 ? 'ZNG-'.str_pad((string)$n, 3, '0', STR_PAD_LEFT) : 'dir-'.$p->ID;
        $raw=(string)$p->post_content;
        $addr=(string)get_post_meta($p->ID, '_address', true);
        $phone=(string)get_post_meta($p->ID, '_phone', true);
        $web=(string)get_post_meta($p->ID, '_website', true);
        if ($addr==='') { $addr=self::paragraph($raw,'Adres:'); }
        if ($phone==='') { $phone=self::paragraph($raw,'Telefon:'); }
        if (!preg_match('~^https://~i', $web)) { $web=''; }
        return array(
            'id'=>$id,
            'directorist_id'=>(int)$p->ID,
            'title'=>get_the_title($p->ID),
            'topic'=>$topic,
            'province'=>$city,
            'district'=>self::district($p->ID,$city,$location_terms),
            'category'=>self::category_text($raw,$topic),
            'address'=>$addr,
            'phone'=>$phone,
            'url'=>$web,
            'approved'=>(string)get_post_meta($p->ID, '_hmt_editorial_approved', true) === '1',
            'advertiser'=>(string)get_post_meta($p->ID, '_hmt_advertiser', true) === '1',
            'ownership_verified'=>(int)get_post_meta($p->ID, '_hmt_claim_verified_user_id', true) > 0,
            'premium_plan_active'=>(string)get_post_meta($p->ID, '_hmt_premium_plan_active', true) === '1',
            'ad_contract_verified'=>(string)get_post_meta($p->ID, '_hmt_ad_contract_verified', true) === '1',
            'editorial_approval_verified'=>(string)get_post_meta($p->ID, '_hmt_editorial_approval_verified', true) === '1',
        );
    }
    private static function records($city,$topic,$preview) {
        $posts=self::directorist_posts($city,$topic,$preview);
        // WordPress publish state is authoritative. Never restore historic JSON when a listing is unpublished.
        usort($posts, static function ($a,$b) use ($topic) {
            $aId=self::legacy_number($a);$bId=self::legacy_number($b);
            if ($topic==='restaurants') {
                $rank=array(1=>0,14=>1,4=>2);
                $aRank=$rank[$aId]??100;$bRank=$rank[$bId]??100;
                if ($aRank!==$bRank) { return $aRank<=>$bRank; }
            }
            return $aId!==$bId ? $aId<=>$bId : strcmp((string)$a->post_title,(string)$b->post_title);
        });
        return array_map(static function ($p) use ($topic,$city) { return self::record($p,$topic,$city); }, $posts);
    }
    private static function food_kind($category) {
        // Keep the seven existing Restaurant cuisine filters compatible with the old cards.
        $c = function_exists('mb_strtolower') ? mb_strtolower((string)$category, 'UTF-8') : strtolower((string)$category);
        if (preg_match('/balık|deniz|fish/u', $c)) { return 'fish'; }
        if (preg_match('/pide|lahmacun/u', $c)) { return 'pide'; }
        if (preg_match('/kahvalt/u', $c)) { return 'breakfast'; }
        if (preg_match('/kafe|cafe|kahve|pastane/u', $c)) { return 'cafe'; }
        if (preg_match('/ev yemek|yöresel/u', $c)) { return 'home'; }
        if (preg_match('/köfte|ızgara|kebap|et lokanta|mangal/u', $c)) { return 'grill'; }
        return 'terrace';
    }
    private static function strict_new_topic_route($topic) {
        if (!in_array($topic,array('accommodation','shopping','transport','economy'),true)
            || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!==$topic
            || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
            || !is_main_query() || !is_singular('page') || (int)get_queried_object_id()!==6985
            || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return false;
        $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        $expected=wp_parse_url((string)get_permalink(6985),PHP_URL_PATH);
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
        $page=get_post(6985);
        return $host!=='' && $host===$home_host && $expected && rtrim((string)$path,'/')===rtrim($expected,'/')
            && $page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''
            && pll_get_post_language(6985,'slug')==='en' && pll_get_post_language(6984,'slug')==='tr'
            && (int)pll_get_post(6985,'tr')===6984 && (int)pll_get_post(6984,'en')===6985;
    }
    private static function new_topic_records_match($topic,$rows) {
        $expected=array(
            'accommodation'=>array(21=>9172,22=>9173,23=>9174,24=>9175,25=>9176,26=>9177,27=>9178,28=>9179,29=>9180,30=>9181,31=>9182,32=>9183,33=>9184,34=>9185,35=>9186,36=>9187,37=>9188,38=>9190,39=>9191,40=>9192),
            'shopping'=>array(68=>9220,69=>9221,70=>9222),
            'transport'=>array(65=>9217,66=>9218,67=>9219),
            'economy'=>array(71=>9223,72=>9224,73=>9225),
        );
        if (!isset($expected[$topic]) || count($rows)!==count($expected[$topic])) return false;
        foreach ($rows as $i=>$row) {
            $numbers=array_keys($expected[$topic]);
            if ((int)$row['directorist_id']!==(int)$expected[$topic][$numbers[$i]]
                || (string)$row['id']!=='ZNG-'.str_pad((string)$numbers[$i],3,'0',STR_PAD_LEFT)) return false;
        }
        return true;
    }
    private static function mark_live_grid($html,$topic,$rows,$source_language) {
        if (!in_array($topic,array('accommodation','shopping','transport','economy'),true)
            || $source_language!=='tr' || !self::new_topic_records_match($topic,$rows)) return false;
        $marker='<div class="hmtfood__grid">';
        if (substr_count($html,$marker)!==1) return false;
        $ids=array_map(static function($row){return (int)$row['directorist_id'];},$rows);
        $proof=' data-hmt-directorist-live="1" data-hmt-directorist-topic="'.esc_attr($topic).'"'
            .' data-hmt-directorist-source="tr" data-hmt-directorist-count="'.count($rows).'"'
            .' data-hmt-directorist-ids="'.esc_attr(implode(',',$ids)).'"';
        $output=str_replace($marker,substr($marker,0,-1).$proof.'>',$html,$count);
        return $count===1 && is_string($output) ? $output : false;
    }
    /**
     * Verified query context for the accommodation guide. The route text alone
     * never decides the language: the queried page, its published state, the
     * host, the permalink and the Polylang mapping must all match.
     */
    private static function accommodation_context() {
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu'] !== 'accommodation') { return ''; }
        if (wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET'
            || !is_main_query() || !is_singular('page') || is_feed() || is_embed() || is_preview()
            || isset($_GET['hmt_dir_preview'])
            || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post')
            || !function_exists('pll_get_post_language')) { return ''; }
        $id = (int)get_queried_object_id();
        if ($id !== 6984 && $id !== 6985) { return ''; }
        $page = get_post($id);
        if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== '') { return ''; }
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $home_host = strtolower((string)wp_parse_url(home_url('/'), PHP_URL_HOST));
        if ($host === '' || $host !== $home_host) { return ''; }
        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $expected = wp_parse_url((string)get_permalink($id), PHP_URL_PATH);
        if (!is_string($expected) || $expected === '' || rtrim((string)$path, '/') !== rtrim($expected, '/')) { return ''; }
        if (pll_get_post_language(6984, 'slug') !== 'tr' || (int)pll_get_post(6984, 'en') !== 6985) { return ''; }
        if ($id === 6984) { return 'tr'; }
        if (pll_get_post_language(6985, 'slug') !== 'en' || (int)pll_get_post(6985, 'tr') !== 6984) { return ''; }
        return 'en';
    }
    /** Every source record must be a published TR record of the same guide. */
    private static function rows_are_tr($rows) {
        if (!is_array($rows) || !$rows || !function_exists('pll_get_post_language')) { return false; }
        foreach ($rows as $row) {
            $id = (int)($row['directorist_id'] ?? 0);
            if ($id <= 0 || pll_get_post_language($id, 'slug') !== 'tr') { return false; }
        }
        return true;
    }
    /** Read-only rows of the Core source catalogue of one topic. */
    private static function core_catalogue($topic) {
        static $cache = array();
        $topic = (string)$topic;
        if (array_key_exists($topic, $cache)) { return $cache[$topic]; }
        $cache[$topic] = array();
        if (!defined('WP_PLUGIN_DIR')) { return $cache[$topic]; }
        $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/includes/zonguldak-73-candidates.json';
        if (!is_readable($file)) { return $cache[$topic]; }
        $raw = json_decode((string)file_get_contents($file), true);
        if (!is_array($raw)) { return $cache[$topic]; }
        foreach ($raw as $row) {
            if (!is_array($row) || (string)($row['topic'] ?? '') !== $topic) { continue; }
            $id = (string)($row['id'] ?? '');
            if (!preg_match('/^ZNG-[0-9]{3}$/', $id)) { continue; }
            $cache[$topic][$id] = array(
                'district' => sanitize_text_field((string)($row['district'] ?? '')),
                'category' => sanitize_text_field((string)($row['category'] ?? '')),
            );
        }
        return $cache[$topic];
    }
    /**
     * The TR location terms of one published record. Term identity lives in
     * its own language space, so the current request language must not decide
     * which term describes the place.
     */
    private static function location_terms_tr($post_id) {
        if (!function_exists('get_terms')) { return array(); }
        $terms = get_terms(array(
            'taxonomy' => 'at_biz_dir-location',
            'object_ids' => array((int)$post_id),
            'lang' => 'tr',
            'hide_empty' => false,
        ));
        if (is_array($terms) && $terms) { return $terms; }
        $terms = wp_get_post_terms((int)$post_id, 'at_biz_dir-location');
        if (!is_array($terms) || is_wp_error($terms)) { return array(); }
        if (!function_exists('pll_get_term_language')) { return $terms; }
        $tr = array();
        foreach ($terms as $term) {
            if (pll_get_term_language((int)$term->term_id) === 'tr') { $tr[] = $term; }
        }
        return $tr;
    }
    /**
     * Same source-language resolution (location_terms_tr pattern) for any
     * taxonomy. EN directory card loops must describe records with the TR
     * terms of the TR source record, never with request-language terms.
     */
    private static function source_terms_tr($post_id, $taxonomy) {
        if (!function_exists('get_terms')) { return array(); }
        $terms = get_terms(array(
            'taxonomy' => $taxonomy,
            'object_ids' => array((int)$post_id),
            'lang' => 'tr',
            'hide_empty' => false,
        ));
        if (is_array($terms) && $terms) { return $terms; }
        $terms = wp_get_post_terms((int)$post_id, $taxonomy);
        if (!is_array($terms) || is_wp_error($terms)) { return array(); }
        if (!function_exists('pll_get_term_language')) { return $terms; }
        $tr = array();
        foreach ($terms as $term) {
            if (pll_get_term_language((int)$term->term_id) === 'tr') { $tr[] = $term; }
        }
        return $tr;
    }
    /**
     * The published TR source records of the accommodation guide. The source
     * language is fixed and verified in the query itself; the request language
     * only decides the wording of the card labels.
     */
    private static function accommodation_source_records() {
        if (!class_exists('HMT_Central_Core') || !class_exists('HMT_Zonguldak_Listing_Tier_300')) { return array(); }
        $terms = array();
        foreach (array('at_biz_dir-category' => self::TOPICS['accommodation']['cat'], 'at_biz_dir-location' => 'zonguldak') as $taxonomy => $slug) {
            $found = get_terms(array('taxonomy'=>$taxonomy,'slug'=>$slug,'lang'=>'tr','hide_empty'=>false,'number'=>2));
            if (!is_array($found) || count($found)!==1 || !($found[0] instanceof WP_Term)) { return array(); }
            $term = $found[0];
            // A term belongs to the source language only when its own language says so.
            if (function_exists('pll_get_term_language')) {
                $language = pll_get_term_language((int)$term->term_id,'slug');
                if (!is_string($language) || $language!=='tr') { return array(); }
            }
            $terms[$taxonomy] = (int)$term->term_id;
        }
        $posts = get_posts(array(
            'post_type'=>'at_biz_dir','post_status'=>'publish','posts_per_page'=>250,
            'orderby'=>'title','order'=>'ASC','no_found_rows'=>true,'suppress_filters'=>false,
            'lang'=>'tr',
            'tax_query'=>array('relation'=>'AND',
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array($terms['at_biz_dir-location']),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array($terms['at_biz_dir-category']),'include_children'=>false),
            ),
        ));
        if (!is_array($posts) || !$posts) { return array(); }
        usort($posts, static function ($a,$b) {
            $aId=self::legacy_number($a); $bId=self::legacy_number($b);
            return $aId!==$bId ? $aId<=>$bId : strcmp((string)$a->post_title,(string)$b->post_title);
        });
        $catalogue = self::core_catalogue('accommodation');
        $rows = array();
        foreach ($posts as $post) {
            $record = self::record($post,'accommodation','zonguldak', self::location_terms_tr($post->ID));
            $reference = $catalogue[$record['id']] ?? null;
            if (!is_array($reference)) { return array(); }
            // The published record and the Core catalogue must describe the same place.
            $district = (string)$record['district'];
            $category = (string)$record['category'];
            if ($district!=='' && $district!==$reference['district']) { return array(); }
            if ($category!=='' && $category!=='Accommodation' && $category!==$reference['category']) { return array(); }
            $record['district'] = $district!=='' ? $district : $reference['district'];
            $record['category'] = ($category==='' || $category==='Accommodation') ? $reference['category'] : $category;
            $rows[] = $record;
        }
        return $rows;
    }
    /** Balanced block extraction for the structural grid replacement. */
    private static function balanced_block($html, $offset, $tag) {
        if (!is_string($html) || $offset === false || $offset < 0) { return false; }
        if (!preg_match_all('~</?' . preg_quote($tag, '~') . '\b[^>]*>~i', substr($html, $offset), $found, PREG_OFFSET_CAPTURE)) { return false; }
        $depth = 0;
        foreach ($found[0] as $pair) {
            if (stripos($pair[0], '</' . $tag) === 0) {
                --$depth;
                if ($depth === 0) { return substr($html, $offset, $pair[1] + strlen($pair[0])); }
            } else { ++$depth; }
            if ($depth < 0) { return false; }
        }
        return false;
    }
    /**
     * Structural grid replacement: exactly one list section and one grid
     * container. Works with and without the design-center layout marker, so
     * the same method serves the TR and the EN guide.
     */
    private static function structural_grid_replacement($html, $replacement) {
        if (!is_string($html) || !is_string($replacement) || $replacement === '') { return false; }
        $list_marker = '<section class="hmtfood__list" id="hmtfood-list">';
        $grid_marker = '<div class="hmtfood__grid">';
        if (substr_count($html, $list_marker) !== 1 || substr_count($html, $grid_marker) !== 1) { return false; }
        $list = self::balanced_block($html, strpos($html, $list_marker), 'section');
        if (!is_string($list) || substr_count($list, $grid_marker) !== 1) { return false; }
        $grid = self::balanced_block($list, strpos($list, $grid_marker), 'div');
        if (!is_string($grid)) { return false; }
        $new_list = str_replace($grid, $grid_marker . $replacement . '</div>', $list, $grid_count);
        if ($grid_count !== 1 || !is_string($new_list)) { return false; }
        $output = str_replace($list, $new_list, $html, $list_count);
        return $list_count === 1 && is_string($output) ? $output : false;
    }
    /** The photo already shown for a card stays on that card. */
    private static function existing_card_images($html) {
        $images = array();
        if (!is_string($html)) { return $images; }
        if (!preg_match_all('~<article\b[^>]*\bid="hmt-zng-(ZNG-[0-9]{3})"[^>]*>~u', $html, $found, PREG_OFFSET_CAPTURE)) { return $images; }
        $total = count($found[0]);
        for ($i = 0; $i < $total; $i++) {
            $start = $found[0][$i][1];
            $end = ($i + 1 < $total) ? $found[0][$i + 1][1] : strlen($html);
            $block = substr($html, $start, $end - $start);
            if (preg_match('~<img\b[^>]*>~u', $block, $image)) { $images[$found[1][$i][0]] = $image[0]; }
        }
        return $images;
    }
    private static function apply_existing_images($replacement, $images) {
        if (!is_array($images) || !$images || !is_string($replacement)) { return $replacement; }
        if (!preg_match_all('~<article\b[^>]*\bid="hmt-zng-(ZNG-[0-9]{3})"[^>]*>~u', $replacement, $found, PREG_OFFSET_CAPTURE)) { return $replacement; }
        $total = count($found[0]);
        $output = '';
        $cursor = 0;
        for ($i = 0; $i < $total; $i++) {
            $start = $found[0][$i][1];
            $end = ($i + 1 < $total) ? $found[0][$i + 1][1] : strlen($replacement);
            $block = substr($replacement, $start, $end - $start);
            $id = $found[1][$i][0];
            if (isset($images[$id])) {
                $block = preg_replace_callback('~<img\b[^>]*>~u', static function () use ($images, $id) { return $images[$id]; }, $block, 1);
            }
            $output .= substr($replacement, $cursor, $start - $cursor) . $block;
            $cursor = $end;
        }
        return $output . substr($replacement, $cursor);
    }
    /**
     * Render the published records as cards. The detail link of the Turkish
     * guide belongs to the existing card-actions pass, so the bridge never
     * prints a second one there.
     */
    private static function render_cards($rows, $topic, $lang, $food_filter, $detail_variant = 'default') {
        ob_start();
        foreach ($rows as $row) {
            $food = $food_filter !== '' ? $food_filter : ($topic === 'restaurants' ? self::food_kind((string)($row['category'] ?? '')) : '');
            ob_start();
            HMT_Zonguldak_Listing_Tier_300::render_card($row, $topic, $lang, $food);
            $card = (string)ob_get_clean();
            $detail = self::listing_url((int)$row['directorist_id'], $lang);
            $is_enhanced = strpos($card, 'hmtfood__card--enhanced') !== false;
            $with_detail = $detail_variant !== 'stay' || $lang === 'en';
            if ($is_enhanced && $with_detail && $detail && strpos($card, 'hmtfood__actions') !== false) {
                $details_link = '<a class="hmtfood__action--detail" href="' . esc_url($detail) . '">' . esc_html($lang === 'en' ? 'Business details' : 'İşletme Detayı') . '</a>';
                $card = preg_replace('~(<div class="hmtfood__actions">)~', '$1' . $details_link, $card, 1);
            }
            echo $card;
        }
        return (string)ob_get_clean();
    }
    /**
     * Accommodation grid for the verified TR and EN contexts. The published
     * Directorist records replace the grid, the existing photos are kept and
     * the live proof is written only after the replacement really happened.
     */
    public static function replace_accommodation_cards($html) {
        if (!self::allowed_context($html)) { return $html; }
        $lang = self::accommodation_context();
        if ($lang === '') { return $html; }
        $rows = self::accommodation_source_records();
        if (!self::new_topic_records_match('accommodation', $rows)) { return $html; }
        if (!self::rows_are_tr($rows)) { return $html; }
        $images = self::existing_card_images($html);
        $replacement = self::render_cards($rows, 'accommodation', $lang, '', 'stay');
        $replacement = self::apply_existing_images($replacement, $images);
        $output = self::structural_grid_replacement($html, $replacement);
        if (!is_string($output)) { return $html; }
        $output = self::mark_live_grid($output, 'accommodation', $rows, 'tr');
        if (!is_string($output)) { return $html; }
        $needle = '~(<span class="hmtfood__result-count"[^>]*>).*?(</span>)~s';
        $newcount = count($rows) . ' ' . ($lang === 'en' ? 'listings' : 'işletme');
        $output = preg_replace_callback($needle, static function ($m) use ($newcount) { return $m[1] . esc_html($newcount) . $m[2]; }, $output, 1);
        return is_string($output) ? self::turkish_card_labels($output) : $html;
    }
    public static function replace_topic_cards($html) {
        if (!self::allowed_context($html)) { return $html; }
        $topic = isset($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : '';
        if (!isset(self::TOPICS[$topic])) { return $html; }
        // The accommodation guide is replaced by its own verified pass before the
        // design-center rewrite. A second replacement here would lose its result.
        if ($topic === 'accommodation') { return $html; }
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)
            && (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!==$topic)) { return $html; }
        $preview=self::is_private_preview();
        $rows=self::records('zonguldak',$topic,$preview);
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)
            && !self::new_topic_records_match($topic,$rows)) { return $html; }
        // Empty categories remain empty. Falling back to legacy JSON would expose unpublished or deleted listings.
        $lang = self::turkish_zonguldak_route() ? 'tr' : (strpos($html,'lang="en"') !== false ? 'en' : 'tr');
        $source_language=self::catalog_source_language('zonguldak',$topic,$preview);
        $replacement=self::render_cards($rows,$topic,$lang,'');
        if (!$rows) {
            $replacement='<p class="hmtfood__empty-message">'.esc_html($lang==='en'?'No published business listings in this category yet.':'Bu kategoride henüz yayımlanmış işletme bulunmuyor.').'</p>';
        }
        if ($replacement==='') { return $html; }
        // ONLY the normal directory grid. Upper/lower banners, intro, districts and footer untouched.
        $pattern='~(<section\b[^>]*class="[^"]*\bhmtfood__list\b[^"]*"[^>]*>.*?<div class="hmtfood__grid">)(.*?)(</div>\s*<p class="hmtfood__photo-note")~s';
        $did=0;
        $output=preg_replace_callback($pattern, static function($m)use($replacement,&$did){$did++;return $m[1].$replacement.$m[3];},$html,1);
        if ($did!==1 || !is_string($output)) { return $html; }
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)) {
            $proof_source=$source_language!==''?$source_language:(self::turkish_zonguldak_route()?'tr':'');
            $output=self::mark_live_grid($output,$topic,$rows,$proof_source);
            if (!is_string($output)) { return $html; }
        }
        // Keep the original heading and body; update the single directory result count only.
        $needle='~(<span class="hmtfood__result-count"[^>]*>).*?(</span>)~s';
        $newcount=count($rows).' '.($lang==='en'?'listings':'işletme');
        $output=preg_replace_callback($needle, static function($m)use($newcount){return $m[1].esc_html($newcount).$m[2];},$output,1);
        return is_string($output) ? self::turkish_card_labels($output) : $html;
    }
    // A single source of truth for detail-page eligibility: the real card tier
    // calculated by the pre-existing HMT renderer. Do not infer paid membership.
    private static function english_detail_category($category, $topic) {
        $categories = array(
            'Yöresel ürünler' => 'Local products', 'Baston / el sanatları' => 'Walking sticks and handicrafts',
            'Tur / transfer' => 'Tours and transfers', 'Taksi' => 'Taxi', 'Araç kiralama' => 'Car rental',
            'İşitme cihazları' => 'Hearing aids', 'Optik' => 'Optical shop',
            'Psikolojik danışmanlık' => 'Psychological counselling', 'Diş polikliniği' => 'Dental clinic',
            'Özel hastane' => 'Private hospital', 'Eczane' => 'Pharmacy',
            'Medikal / ortopedi' => 'Medical and orthopaedic supplies', 'Medikal malzeme' => 'Medical supplies',
            'Konaklama' => 'Accommodation', 'Restoranlar' => 'Restaurants', 'Kafe' => 'Café',
            'Yöresel / ev yemekleri' => 'Regional and home-style food', 'Kahvaltı / ızgara' => 'Breakfast and grill',
            'Et lokantası' => 'Meat restaurant',
        );
        return $categories[$category] ?? $topic;
    }

    private static function detail_profile($post_id, $language = 'tr') {
        $post = get_post((int)$post_id);
        if (!$post || $post->post_type !== 'at_biz_dir' || $post->post_status !== 'publish') { return array(); }
        if (!preg_match('~^hmt-zng-([0-9]{3})-~', (string)$post->post_name, $match)) { return array(); }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return array(); }
        $terms = $language === 'en' ? self::source_terms_tr($post->ID, 'at_biz_dir-category')
            : wp_get_post_terms($post->ID, 'at_biz_dir-category');
        if (!is_array($terms) || is_wp_error($terms)) { return array(); }
        $slugs=wp_list_pluck($terms,'slug');
        $topic='';
        foreach (self::TOPICS as $key=>$cfg) {
            if (in_array($cfg['cat'],$slugs,true)) { $topic=$key; break; }
        }
        if ($topic==='') { return array(); }
        $record=self::record($post,$topic,'zonguldak', $language === 'en' ? self::location_terms_tr($post->ID) : null);
        // The existing class defines free/editorial/enhanced status. Reuse it;
        // never guess from a paid-sounding banner label or post author.
        ob_start();
        HMT_Zonguldak_Listing_Tier_300::render_card($record,$topic,'tr');
        $card=(string)ob_get_clean();
        if (strpos($card,'hmtfood__card--enhanced')===false) { return array(); }
        $label='GELİŞMİŞ İŞLETME PROFİLİ';
        if (preg_match('~<span[^>]*class="[^"]*hmtfood__listing-label[^"]*"[^>]*>(.*?)</span>~s',$card,$m)) {
            $label=trim(wp_strip_all_tags($m[1]));
        }
        $labels=array(
            'restaurants'=>'Restoranlar','accommodation'=>'Konaklama','medical'=>'Medikal',
            'pharmacies'=>'Eczaneler','private_clinics'=>'Özel Klinikler',
            'dentistry'=>'Diş Sağlığı','psychology'=>'Psikoloji','opticians'=>'Optikler',
            'hearing_aids'=>'İşitme Cihazları','transport'=>'Ulaşım',
            'shopping'=>'Alışveriş','economy'=>'Ekonomi & OSB'
        );
        $address=trim((string)$record['address']);
        $telephone=trim((string)$record['phone']);
        if ($address==='' && preg_match('~(?:^|[>\r\n])\s*Adres:\s*([^<\r\n]+)~iu',(string)$post->post_content,$ma)) {
            $address=sanitize_text_field($ma[1]);
        }
        if ($telephone==='' && preg_match('~(?:^|[>\r\n])\s*Telefon:\s*([^<\r\n]+)~iu',(string)$post->post_content,$mp)) {
            $telephone=sanitize_text_field($mp[1]);
        }
        $topic_label = $language === 'en'
            ? (array(
                'restaurants' => 'Restaurants', 'accommodation' => 'Accommodation', 'medical' => 'Medical',
                'pharmacies' => 'Pharmacies', 'private_clinics' => 'Private Clinics', 'dentistry' => 'Dental Care',
                'psychology' => 'Psychology', 'opticians' => 'Opticians', 'hearing_aids' => 'Hearing Aids',
                'transport' => 'Transport', 'shopping' => 'Shopping', 'economy' => 'Economy & Industrial Zones',
            )[$topic] ?? 'Businesses')
            : ($labels[$topic] ?? 'İşletmeler');
        $category=trim((string)$record['category']);
        if ($category==='' || $category===ucwords(str_replace('_',' ',$topic))) { $category=$topic_label; }
        if ($language === 'en') {
            $category = self::english_detail_category($category, $topic_label);
            $badge_labels = array(
                'HELLO MY ÖNERİYOR' => 'HELLO MY RECOMMENDS',
                'SPONSORLU TANITIM' => 'SPONSORED PROMOTION',
                'AYLIK ÜYELİK AVANTAJLARI' => 'MONTHLY MEMBERSHIP BENEFITS',
            );
            $label = $badge_labels[$label] ?? 'ENHANCED BUSINESS PROFILE';
        }
        $photo='';$illustrative=false;$selected_photo=array();
        $thumbnail_id=(int)get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) { $photo=(string)wp_get_attachment_image_url($thumbnail_id,'large'); }
        if ($photo==='') {
            $photo=HMT_Zonguldak_Listing_Tier_300::photo_for($record['id'],$topic);
            $illustrative=true;
            if ($language === 'en' && class_exists('HMT_Zonguldak_Directorist_Photo_Bridge_020')
                && method_exists('HMT_Zonguldak_Directorist_Photo_Bridge_020', 'selected_detail_photo')) {
                $selected_photo = HMT_Zonguldak_Directorist_Photo_Bridge_020::selected_detail_photo($post->ID);
                $photo = $selected_photo['url'] ?? $photo;
            }
        }
        $district=trim((string)$record['district']);
        if ($district==='Ereğli') { $district='Karadeniz Ereğli'; }
        $website=(string)$record['url'];
        return array(
            'post_id'=>$post->ID,'title'=>get_the_title($post->ID),
            'topic'=>$topic,'topic_label'=>$topic_label,'category'=>$category,
            'district'=>$district,'address'=>$address,'phone'=>$telephone,
            'website'=>$website,'photo'=>$photo,'illustrative'=>$illustrative,
            'label'=>$label,'verified'=>(int)get_post_meta($post->ID,'_hmt_claim_verified_user_id',true)>0,
            'source'=>'directorist', 'language'=>$language,
            'real_selected_photo'=>$selected_photo && !$selected_photo['illustrative'],
        );
    }
    public static function special_listing_template($template) {
        if (!self::test_installation() || is_admin() || !is_singular('at_biz_dir')) { return $template; }
        $id=(int)get_queried_object_id();
        $source = self::translation_source($id);
        $language = $source && pll_get_post_language($id, 'slug') === 'en' ? 'en' : 'tr';
        $profile = self::detail_profile($source ?: $id, $language);
        if (!$profile) { return $template; }
        $file=plugin_dir_path(__FILE__).'includes/enhanced-detail-template.php';
        if (!is_readable($file)) { return $template; }
        $GLOBALS['hmt_enhanced_listing_profile']=$profile;
        return $file;
    }
    // Free/basic Zonguldak listings have no detailed profile. The Directorist
    // native URL may still be opened directly (search engines, old bookmarks,
    // external Directorist cards). Send visitors to the SAME business card in
    // the styled Zonguldak topic guide, never to the old English Directorist UI.
    // A temporary redirect ensures a later verified upgrade can use the same URL.
    public static function basic_listing_destination($post_id, $language = '') {
        if (!self::test_installation() || !class_exists('HMT_Zonguldak_Listing_Tier_300')) { return ''; }
        $source = self::translation_source($post_id);
        $english = $language === 'en' || ($source && pll_get_post_language($post_id, 'slug') === 'en');
        $post=get_post($source ?: (int)$post_id);
        if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish') { return ''; }
        if (!preg_match('~^hmt-zng-([0-9]{3})-~',(string)$post->post_name,$m)) { return ''; }
        // Enhanced, editor-selected and verified members keep the premium page.
        if (self::detail_profile($post->ID, $english ? 'en' : 'tr')) { return ''; }
        $terms = $english ? self::source_terms_tr($post->ID, 'at_biz_dir-category')
            : wp_get_post_terms($post->ID, 'at_biz_dir-category');
        if (!is_array($terms) || is_wp_error($terms)) { return ''; }
        $slugs=wp_list_pluck($terms,'slug');
        foreach (self::TOPICS as $topic=>$settings) {
            if (in_array($settings['cat'],$slugs,true)) {
                $url=add_query_arg('hmt_konu',$topic,home_url($english ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/'));
                // The existing card renderer assigns this exact anchored id.
                return $url.'#hmt-zng-ZNG-'.$m[1];
            }
        }
        return '';
    }
    public static function redirect_basic_listing() {
        if (!self::test_installation() || is_admin() || !is_singular('at_biz_dir')) { return; }
        $destination=self::basic_listing_destination((int)get_queried_object_id());
        if ($destination==='') { return; }
        nocache_headers();
        wp_safe_redirect($destination,302,'HMT Zonguldak Rehberi');
        exit;
    }
    // Zonguldak design on the central directory screen: replaces the native
    // single-result Directorist frontend, NOT its records or its management UI.
    // 'tr' = the physical TR directory page 1918 (behaviour unchanged).
    // 'en' = only a verified reciprocal Polylang English pairing that is
    // published and password-free. Drafts, unpaired and unrelated pages render
    // nothing, so no other page can obtain catalogue output by accident.
    public static function directory_language() {
        if (!self::test_installation()) { return ''; }
        if (is_page(1918)) { return 'tr'; }
        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) { return ''; }
        $en=(int)pll_get_post(1918,'en');
        if ($en<=0 || !is_page($en)) { return ''; }
        if (pll_get_post_language($en,'slug')!=='en'
            || pll_get_post_language(1918,'slug')!=='tr'
            || (int)pll_get_post($en,'tr')!==1918
            || (int)pll_get_post(1918,'en')!==$en) { return ''; }
        $page=get_post($en);
        if (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!=='') { return ''; }
        return 'en';
    }
    // Page-frame parity for the EN directory: the styled body rules in
    // assets/all-businesses-zonguldak.css were scoped to body.page-id-1918 only.
    public static function directory_body_class($classes) {
        if (self::directory_language()!=='') { $classes[]='hmt-directory-page'; }
        return $classes;
    }
    private static function directory_i18n($lang) {
        if ($lang==='en') {
            return array(
                'lang'=>'en',
                'breadcrumb_url'=>home_url('/en/cities/zonguldak/'),
                'breadcrumb_city'=>'Zonguldak',
                'breadcrumb_current'=>'Business Directory',
                'kicker'=>'ZONGULDAK / LOCAL LIFE',
                'h1'=>'Zonguldak Business Directory',
                'intro'=>'Discover Zonguldak businesses by category and district, from restaurants and accommodation to health services and shopping.',
                'count_suffix'=>' published businesses',
                'filter_aria'=>'Business search and filtering',
                'search_label'=>'Search businesses',
                'search_placeholder'=>'Search by business name or service',
                'category_label'=>'Category',
                'category_all'=>'All categories',
                'district_label'=>'District',
                'district_all'=>'All districts',
                'reset'=>'Clear Filters',
                'section_title'=>'Explore businesses',
                'visible_suffix'=>' businesses',
                'empty'=>'No businesses match this search. You can change the category or district filter.',
                'notice'=>'Business information may change. Contact the business directly before your visit. Basic directory entries have no detailed profile; enhanced profiles show a “View Details” link.',
            );
        }
        return array(
            'lang'=>'tr',
            'breadcrumb_url'=>home_url('/sehirler/zonguldak/'),
            'breadcrumb_city'=>'Zonguldak',
            'breadcrumb_current'=>'İşletme Rehberi',
            'kicker'=>'ZONGULDAK / YEREL YAŞAM',
            'h1'=>'Zonguldak İşletme Rehberi',
            'intro'=>'Restoranlardan konaklamaya, sağlık hizmetlerinden alışverişe Zonguldak’taki işletmeleri kategori ve ilçeye göre keşfedin.',
            'count_suffix'=>' yayımlanmış işletme',
            'filter_aria'=>'İşletme arama ve filtreleme',
            'search_label'=>'İşletme ara',
            'search_placeholder'=>'İşletme adı veya hizmet ara',
            'category_label'=>'Kategori',
            'category_all'=>'Tüm kategoriler',
            'district_label'=>'İlçe',
            'district_all'=>'Tüm ilçeler',
            'reset'=>'Filtreleri Temizle',
            'section_title'=>'İşletmeleri keşfedin',
            'visible_suffix'=>' işletme',
            'empty'=>'Bu aramayla eşleşen işletme bulunamadı. Kategori veya ilçe filtresini değiştirebilirsiniz.',
            'notice'=>'İşletme bilgilerinde değişiklik olabilir. Ziyaret etmeden önce doğrudan işletmeyle iletişime geçin. Temel rehber kayıtlarında ayrıntılı profil bulunmaz; geliştirilmiş profillerde “İşletme Detayı” bağlantısı gösterilir.',
        );
    }
    public static function render_all_businesses($atts=array()) {
        $lang=self::directory_language();
        if ($lang==='') { return ''; }
        if (!post_type_exists('at_biz_dir') || !class_exists('HMT_Zonguldak_Listing_Tier_300')) {
            return $lang==='en' ? '<p>The business directory is currently unavailable.</p>' : '<p>İşletme rehberi şu anda erişilebilir değil.</p>';
        }
        if ($lang==='tr') {
            $root=get_term_by('slug','zonguldak','at_biz_dir-location');
        } else {
            // Resolve the root location in the source language; the current EN
            // language can otherwise hide the term (same pattern as the topic renderer).
            $root_matches=get_terms(array('taxonomy'=>'at_biz_dir-location','slug'=>'zonguldak','lang'=>'tr','hide_empty'=>false,'number'=>2));
            $root=(is_array($root_matches) && count($root_matches)===1 && $root_matches[0] instanceof WP_Term) ? $root_matches[0] : false;
        }
        if (!$root || is_wp_error($root)) { return $lang==='en' ? '<p>Zonguldak businesses have not been loaded yet.</p>' : '<p>Zonguldak işletmeleri henüz yüklenmedi.</p>'; }
        $query=array(
            'post_type'=>'at_biz_dir','post_status'=>'publish','posts_per_page'=>250,
            'no_found_rows'=>true,'suppress_filters'=>false,
            'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true))
        );
        if ($lang==='en') { $query['lang']='tr'; }
        $posts=get_posts($query);
        if (!is_array($posts)) { $posts=array(); }
        usort($posts,static function($a,$b){return self::legacy_number($a)<=>self::legacy_number($b);});
        $items=array();
        if ($lang==='en') {
            $categories=array(
              'restaurants'=>'Restaurants','accommodation'=>'Accommodation','medical'=>'Medical',
              'pharmacies'=>'Pharmacies','private_clinics'=>'Private Clinics','dentistry'=>'Dentistry',
              'psychology'=>'Psychology','opticians'=>'Opticians','hearing_aids'=>'Hearing Aids',
              'transport'=>'Transport','shopping'=>'Shopping','economy'=>'Economy'
            );
        } else {
            $categories=array(
              'restaurants'=>'Restoranlar','accommodation'=>'Konaklama','medical'=>'Medikal',
              'pharmacies'=>'Eczaneler','private_clinics'=>'Özel Klinikler','dentistry'=>'Diş Sağlığı',
              'psychology'=>'Psikoloji','opticians'=>'Optikler','hearing_aids'=>'İşitme Cihazları',
              'transport'=>'Ulaşım','shopping'=>'Alışveriş','economy'=>'Ekonomi & OSB'
            );
        }
        $districts=array();
        foreach($posts as $p) {
            if (!preg_match('/^hmt-zng-[0-9]{3}-/',(string)$p->post_name)) { continue; }
            if ($lang==='en') {
                // EN directory: category and district must be read from the TR
                // source record in the source language (location_terms_tr pattern),
                // not from whatever language context this request runs in.
                $terms=self::source_terms_tr((int)$p->ID,'at_biz_dir-category');
            } else {
                $terms=wp_get_post_terms((int)$p->ID,'at_biz_dir-category');
            }
            if (!is_array($terms) || is_wp_error($terms)) { continue; }
            $slugs=wp_list_pluck($terms,'slug');
            $topic='';
            foreach(self::TOPICS as $k=>$cfg) {if(in_array($cfg['cat'],$slugs,true)) {$topic=$k;break;}}
            if ($topic==='') { continue; }
            $r=($lang==='en')
                ? self::record($p,$topic,'zonguldak',self::location_terms_tr((int)$p->ID))
                : self::record($p,$topic,'zonguldak');
            $district=($r['district']==='Ereğli'?'Karadeniz Ereğli':$r['district']);
            if($district!=='') {$districts[$district]=true;}
            ob_start();
            HMT_Zonguldak_Listing_Tier_300::render_card($r,$topic,$lang, $topic==='restaurants'?self::food_kind($r['category']):'');
            $card=(string)ob_get_clean();
            if ($lang==='tr') { $card=str_replace('İşletmemi sahiplen','İşletmeni Sahiplen',$card); }
            if (function_exists('hmt_claim_link_for_listing')) {
                if ($lang==='en') {
                    // Verified G16-A language-aware contract: returns the full
                    // claim anchor (or the verified-owner span) for the listing.
                    $claim=hmt_claim_link_for_listing((int)$p->ID,'en');
                    if (is_string($claim) && $claim!=='') {
                        $card=preg_replace('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s',$claim,$card,1);
                    }
                } else {
                    $claim_url=add_query_arg('listing_id',(int)$p->ID,home_url('/isletme-sahiplen-basvuru/'));
                    $card=preg_replace('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s','<a class="hmtfood__claim" href="'.esc_url($claim_url).'">İşletmeni Sahiplen →</a>',$card,1);
                }
            }
            if (strpos($card,'hmtfood__card--enhanced')!==false) {
                $link=self::listing_url((int)$p->ID, $lang);
                if ($link && strpos($card,'hmtfood__actions')!==false) {
                    $card=preg_replace('~(<div class="hmtfood__actions">)~','$1<a class="hmtfood__action--detail" href="'.esc_url($link).'">'.($lang==='en'?'View Details':'İşletme Detayı').'</a>',$card,1);
                }
            }
            $items[]=array('topic'=>$topic,'category'=>$categories[$topic],
                'district'=>$district,'title'=>(string)$r['title'],'card'=>$card);
        }
        ksort($districts,SORT_LOCALE_STRING);
        $i18n=self::directory_i18n($lang);
        ob_start();
        include plugin_dir_path(__FILE__).'includes/all-businesses-zonguldak.php';
        return (string)ob_get_clean();
    }
    // Read-only provider for future province templates. Does NOT create/modify province pages.
    public static function province_business_records($province_slug, $topic_slug, $include_drafts=false) {
        if (!self::test_installation() || !post_type_exists('at_biz_dir')) { return array(); }
        $city=sanitize_title((string)$province_slug);
        $topic=sanitize_key((string)$topic_slug);
        if (!isset(self::TOPICS[$topic]) || $city==='') { return array(); }
        $preview=$include_drafts && current_user_can('manage_options');
        return self::records($city,$topic,$preview);
    }
}
add_action('init', array('HMT_Directorist_Topic_Bridge_100','boot'), 20);
// Future regional templates may call this function without changing Zonguldak renderer.
if (!function_exists('hmt_directorist_get_businesses')) {
    function hmt_directorist_get_businesses($province_slug, $topic_slug) {
        return HMT_Directorist_Topic_Bridge_100::province_business_records($province_slug,$topic_slug,false);
    }
}
