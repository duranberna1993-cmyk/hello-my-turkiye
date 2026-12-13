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
        // Directorist form config: one central photo policy, never CSS-only.
        add_filter('directorist_form_field_data', array(__CLASS__, 'limit_listing_images'), 20);

        if (self::test_installation()) {
            add_action('save_post_at_biz_dir', array(__CLASS__, 'sync_editorial_suspension'), 20, 3);
            add_action('save_post_at_biz_dir', array(__CLASS__, 'enforce_listing_photo_limit'), 30, 3);
            add_action('admin_init', array(__CLASS__, 'migrate_editorial_suspension_once'));
            add_action('updated_post_meta', array(__CLASS__, 'editorial_meta_updated'), 10, 4);
            add_filter('post_row_actions', array(__CLASS__, 'editorial_reapprove_action'), 10, 2);
            add_action('admin_post_hmt_editorial_reapprove', array(__CLASS__, 'editorial_reapprove'));
            add_filter('rest_prepare_at_biz_dir', array(__CLASS__, 'protect_rest_listing'), 10, 3);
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
            add_action('set_object_terms', array(__CLASS__, 'on_object_terms_changed'), 10, 6);
            add_action('trashed_post', array(__CLASS__, 'schedule_detail_purge'));
            add_action('before_delete_post', array(__CLASS__, 'schedule_detail_purge'));
            add_action('deleted_post', array(__CLASS__, 'on_post_deleted'));
            add_action('rest_api_init', array(__CLASS__, 'register_rest_routes'));
        }
    }
    private static function test_installation() {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    /**
     * One central photo limit for the Directorist listing form.
     * Basic 0, verified free 1, monthly/sponsor/editorial multiple.
     * Administrators keep their existing form so management is never blocked.
     */
    public static function limit_listing_images($field) {
        if (!is_array($field) || ($field['widget_key'] ?? '') !== 'image_upload') { return $field; }
        if (current_user_can('manage_options') || !class_exists('HMT_Zonguldak_Listing_Tier_300')) { return $field; }
        $listing_id = absint($_REQUEST['listing_id'] ?? 0);
        if ($listing_id) {
            $status = HMT_Zonguldak_Listing_Tier_300::status_for_listing($listing_id);
            $limit = (int) $status['photo_limit'];
        } else {
            // A new, unverified submission has no photo right yet.
            $limit = 0;
        }
        if ($limit < 0) { $limit = 5; }
        $field['max_total_image_limit'] = (string) $limit;
        $field['max_image_limit'] = (string) $limit;
        return $field;
    }
    /**
     * Server-side photo quota. Directorist stores the first image in
     * _listing_prv_img and the rest in _listing_img. Extra images are not
     * deleted: they are detached from the listing and kept in
     * _hmt_over_quota_listing_img for an administrator or a later upgrade.
     */
    public static function enforce_listing_photo_limit($post_id, $post = null, $update = false) {
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) { return; }
        if (get_post_type($post_id) !== 'at_biz_dir' || current_user_can('manage_options')) { return; }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return; }
        $status = HMT_Zonguldak_Listing_Tier_300::status_for_listing($post_id);
        $limit = (int) $status['photo_limit'];
        if ($limit < 0) { return; }
        $preview = (int) get_post_meta($post_id, '_listing_prv_img', true);
        $gallery = (array) get_post_meta($post_id, '_listing_img', true);
        $all = array_values(array_filter(array_merge($preview ? array($preview) : array(), $gallery)));
        if (count($all) <= $limit) { return; }
        // Keep the exact pre-quota values once; never overwrite an older snapshot.
        $snapshot = get_post_meta($post_id, '_hmt_photo_quota_snapshot', true);
        if (!is_array($snapshot) || !array_key_exists('_thumbnail_id', $snapshot)) {
            update_post_meta($post_id, '_hmt_photo_quota_snapshot', array(
                '_listing_prv_img' => get_post_meta($post_id, '_listing_prv_img', true),
                '_listing_img' => get_post_meta($post_id, '_listing_img', true),
                '_thumbnail_id' => get_post_meta($post_id, '_thumbnail_id', true),
            ));
        }
        $keep = array_slice($all, 0, $limit);
        $extra = array_slice($all, $limit);
        if ($keep) {
            update_post_meta($post_id, '_listing_prv_img', $keep[0]);
            set_post_thumbnail($post_id, $keep[0]);
            if (count($keep) > 1) { update_post_meta($post_id, '_listing_img', array_slice($keep, 1)); }
            else { delete_post_meta($post_id, '_listing_img'); }
        } else {
            delete_post_meta($post_id, '_listing_prv_img');
            delete_post_meta($post_id, '_listing_img');
            delete_post_thumbnail($post_id);
        }
        $old = array_values(array_filter((array) get_post_meta($post_id, '_hmt_over_quota_listing_img', true)));
        update_post_meta($post_id, '_hmt_over_quota_listing_img', array_values(array_unique(array_merge($old, $extra))));
    }
    /** Explicit owner/admin restore of the exact pre-quota metadata. */
    public static function restore_listing_photo_quota($post_id) {
        $post_id = absint($post_id);
        $snapshot = get_post_meta($post_id, '_hmt_photo_quota_snapshot', true);
        if (!$post_id || !is_array($snapshot) || !array_key_exists('_thumbnail_id', $snapshot)) { return false; }
        foreach (array('_listing_prv_img','_listing_img','_thumbnail_id') as $key) {
            $value = $snapshot[$key] ?? '';
            if ($value === '' || $value === array()) { delete_post_meta($post_id, $key); }
            else { update_post_meta($post_id, $key, $value); }
        }
        delete_post_meta($post_id, '_hmt_photo_quota_snapshot');
        delete_post_meta($post_id, '_hmt_over_quota_listing_img');
        return true;
    }
    /**
     * A paid business may not keep the HELLO MY ÖNERİYOR right. The marker is
     * intentionally sticky: ending the paid service does not re-open editorial
     * display; an administrator has to re-approve it.
     */
    public static function sync_editorial_suspension($post_id, $post = null, $update = false) {
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) { return; }
        if (get_post_type($post_id) !== 'at_biz_dir') { return; }
        $paid = get_post_meta($post_id, '_hmt_advertiser', true) === '1'
            && get_post_meta($post_id, '_hmt_ad_contract_verified', true) === '1';
        $monthly = get_post_meta($post_id, '_hmt_premium_plan_active', true) === '1'
            && (int) get_post_meta($post_id, '_hmt_claim_verified_user_id', true) > 0;
        $editorial = get_post_meta($post_id, '_hmt_editorial_approved', true) === '1'
            && get_post_meta($post_id, '_hmt_editorial_approval_verified', true) === '1';
        if (($paid || $monthly) && $editorial) { update_post_meta($post_id, '_hmt_editorial_suspended', '1'); }
    }
    public static function migrate_editorial_suspension_once() {
        if (get_option('hmt_editorial_suspension_migrated')) { return; }
        if (!current_user_can('manage_options')) { return; }
        $ids = get_posts(array(
            'post_type' => 'at_biz_dir', 'post_status' => 'publish', 'numberposts' => -1,
            'fields' => 'ids', 'suppress_filters' => true,
            'meta_query' => array(
                array('key' => '_hmt_editorial_approved', 'value' => '1'),
                array('key' => '_hmt_editorial_approval_verified', 'value' => '1'),
            ),
        ));
        $marked = array();
        foreach ($ids as $id) {
            $paid = get_post_meta($id, '_hmt_advertiser', true) === '1'
                && get_post_meta($id, '_hmt_ad_contract_verified', true) === '1';
            $monthly = get_post_meta($id, '_hmt_premium_plan_active', true) === '1'
                && (int) get_post_meta($id, '_hmt_claim_verified_user_id', true) > 0;
            if ($paid || $monthly) {
                update_post_meta($id, '_hmt_editorial_suspended', '1');
                $marked[] = (int) $id;
            }
        }
        update_option('hmt_editorial_suspension_migrated_ids', $marked, false);
        update_option('hmt_editorial_suspension_migrated', '1', false);
    }
    public static function editorial_meta_updated($meta_id, $post_id, $meta_key, $meta_value) {
        $commercial_keys = array('_hmt_advertiser','_hmt_ad_contract_verified','_hmt_premium_plan_active','_hmt_claim_verified_user_id');
        if ($meta_key !== '_hmt_editorial_approval_verified' && !in_array($meta_key, $commercial_keys, true)) { return; }
        $paid = get_post_meta($post_id, '_hmt_advertiser', true) === '1'
            && get_post_meta($post_id, '_hmt_ad_contract_verified', true) === '1';
        $monthly = get_post_meta($post_id, '_hmt_premium_plan_active', true) === '1'
            && (int) get_post_meta($post_id, '_hmt_claim_verified_user_id', true) > 0;
        $editorial = get_post_meta($post_id, '_hmt_editorial_approved', true) === '1'
            && get_post_meta($post_id, '_hmt_editorial_approval_verified', true) === '1';
        if (($paid || $monthly) && $editorial) {
            update_post_meta($post_id, '_hmt_editorial_suspended', '1');
        } elseif ($meta_key === '_hmt_editorial_approval_verified' && (string) $meta_value === '1' && !$paid && !$monthly) {
            // Explicit re-approval after the paid service ended.
            delete_post_meta($post_id, '_hmt_editorial_suspended');
        }
    }
    public static function editorial_reapprove_action($actions, $post) {
        if (!is_array($actions) || !$post || $post->post_type !== 'at_biz_dir' || !current_user_can('manage_options')) { return $actions; }
        if (get_post_meta($post->ID, '_hmt_editorial_suspended', true) !== '1') { return $actions; }
        $url = wp_nonce_url(
            admin_url('admin-post.php?action=hmt_editorial_reapprove&listing=' . (int) $post->ID),
            'hmt_editorial_reapprove_' . (int) $post->ID
        );
        $actions['hmt_editorial_reapprove'] = '<a href="' . esc_url($url) . '">HMT Öneriyor: yeniden onayla</a>';
        return $actions;
    }
    public static function editorial_reapprove() {
        if (!current_user_can('manage_options')) { wp_die('Yetkisiz işlem.'); }
        $id = absint($_GET['listing'] ?? 0);
        check_admin_referer('hmt_editorial_reapprove_' . $id);
        if ($id) {
            delete_post_meta($id, '_hmt_editorial_suspended');
            update_post_meta($id, '_hmt_editorial_reapproved_at', current_time('mysql'));
        }
        wp_safe_redirect(wp_get_referer() ?: admin_url('edit.php?post_type=at_biz_dir'));
        exit;
    }
    /**
     * Basic and verified-free listings keep name, district and category public,
     * but their address, phone, description and gallery are not exposed by REST.
     */
    public static function protect_rest_listing($response, $post, $request) {
        if (is_admin() || !$post || $post->post_type !== 'at_biz_dir' || current_user_can('edit_post', $post->ID)) { return $response; }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return $response; }
        $status = HMT_Zonguldak_Listing_Tier_300::status_for_listing($post->ID);
        if (!in_array($status['model'], array('basic','verified'), true)) { return $response; }
        $data = $response->get_data();
        if (isset($data['content'])) { $data['content'] = array('rendered' => '', 'protected' => false); }
        if (isset($data['excerpt'])) { $data['excerpt'] = array('rendered' => '', 'protected' => false); }
        if (isset($data['meta']) && is_array($data['meta'])) { $data['meta'] = array(); }
        $response->set_data($data);
        return $response;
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

    private static $dir_mem_cache = array();
    private static $priority_ranks = array();

    private static function dir_cache_gen($city) {
        $g = (int) get_option('hmt_dir_gen_global', 1);
        $c = (int) get_option('hmt_dir_gen_' . sanitize_key((string) $city), 1);
        return $g . '_' . $c;
    }

    private static function bump_dir_cache($city = '') {
        self::$dir_mem_cache = array();
        self::$priority_ranks = array();
        if (class_exists('HMT_Zonguldak_Listing_Tier_300') && method_exists('HMT_Zonguldak_Listing_Tier_300', 'flush_cache')) {
            HMT_Zonguldak_Listing_Tier_300::flush_cache();
        }
        if ($city !== '') {
            $k = 'hmt_dir_gen_' . sanitize_key((string) $city);
            update_option($k, ((int) get_option($k, 1)) + 1, false);
        } else {
            update_option('hmt_dir_gen_global', ((int) get_option('hmt_dir_gen_global', 1)) + 1, false);
        }
    }

    private static function root_province_slugs_for_tt_ids($tt_ids) {
        $slugs = array();
        foreach ((array) $tt_ids as $tt_id) {
            $term = get_term_by('term_taxonomy_id', (int) $tt_id, 'at_biz_dir-location');
            if (!$term || is_wp_error($term)) { continue; }
            $seen = array();
            while ((int) $term->parent > 0) {
                if (isset($seen[$term->term_id])) { break; }
                $seen[$term->term_id] = true;
                $parent = get_term((int) $term->parent, 'at_biz_dir-location');
                if (!$parent || is_wp_error($parent)) { break; }
                $term = $parent;
            }
            if ((int) $term->parent === 0 && preg_match('/^[a-z0-9-]+$/D', (string) $term->slug)) {
                $slugs[] = preg_replace('/-en$/', '', (string) $term->slug);
            }
        }
        return array_values(array_unique($slugs));
    }

    private static function invalidate_directory_cache_for_post($post_id, $extra_tt_ids = array()) {
        $post_id = (int) $post_id;
        $tt_ids = (array) $extra_tt_ids;
        $terms = wp_get_post_terms($post_id, 'at_biz_dir-location', array('fields' => 'tt_ids'));
        if (is_array($terms)) { $tt_ids = array_merge($tt_ids, $terms); }
        $slugs = self::root_province_slugs_for_tt_ids($tt_ids);
        if ($slugs) {
            foreach ($slugs as $slug) { self::bump_dir_cache($slug); }
        } else {
            self::bump_dir_cache('');
        }
    }

    public static function on_object_terms_changed($object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids) {
        if (get_post_type((int) $object_id) !== 'at_biz_dir') { return; }
        self::invalidate_directory_cache_for_post($object_id, array_merge((array) $tt_ids, (array) $old_tt_ids));
        self::schedule_detail_purge($object_id);
    }

    public static function on_post_deleted($post_id) {
        self::bump_dir_cache('');
    }

    public static function schedule_detail_purge($post_id) {
        $post_id = (int) $post_id;
        if (get_post_type($post_id) !== 'at_biz_dir') {
            return;
        }
        self::invalidate_directory_cache_for_post($post_id);
        if (!function_exists('pll_get_post_translations')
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
    private static function exclusive_city_query($city) {
        return is_callable(array('HMT_Registry_Directory', 'exclusive_location_query'))
            ? HMT_Registry_Directory::exclusive_location_query((string) $city) : null;
    }

    private static function directorist_posts($city,$topic,$preview=false) {
        if (!isset(self::TOPICS[$topic])) { return array(); }
        $source_language = in_array($topic,array('restaurants','transport'),true) && !$preview && function_exists('pll_get_post_language') ? 'tr' : self::catalog_source_language($city,$topic,$preview);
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
        $exclusive = self::exclusive_city_query($city);
        if (!$exclusive) { return array(); }
        $query = array(
            'post_type'=>'at_biz_dir',
            'post_status'=>$preview ? array('publish','draft') : 'publish',
            'posts_per_page'=>250,
            'orderby'=>array('title'=>'ASC','ID'=>'ASC'),
            'no_found_rows'=>true,
            'suppress_filters'=>false,
            'tax_query'=>array('relation'=>'AND',
                $exclusive,
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array((int)$cat->term_id),'include_children'=>true),
            )
        );
        if ($source_language !== '') { $query['lang'] = $source_language; }
        $posts = self::paged_at_biz_dir_posts($query);
        if (in_array($topic,array('restaurants','transport'),true) && !$preview && is_array($posts)) { $posts=array_values(array_filter($posts,static function($p){return $p->post_status==='publish' && $p->post_password==='' && (!function_exists('pll_get_post_language') || pll_get_post_language($p->ID,'slug')==='tr') && !get_post_meta($p->ID,self::TRANSLATION_SOURCE,true);})); }
        return is_array($posts) ? $posts : array();
    }
    /** Unbounded batch query: avoids both 250-record truncation and -1 memory spikes. */
    private static function paged_at_biz_dir_posts(array $base_args, $batch = 250) {
        $all = array();
        $base_args['posts_per_page'] = $batch;
        $base_args['no_found_rows'] = true;
        $page = 1;
        while (true) {
            $base_args['paged'] = $page;
            $chunk = get_posts($base_args);
            if (!is_array($chunk) || !$chunk) { break; }
            foreach ($chunk as $p) { $all[] = $p; }
            if (count($chunk) < $batch) { break; }
            $page++;
        }
        return $all;
    }

    /** Branch-safe duplicate detector: same-named branches in different districts/addresses are NOT merged. */
    public static function find_duplicate_listing($city, $title, $district = '', $phone = '', $address = '', $source_id = '') {
        $city = sanitize_title((string) $city);
        $source_id = trim((string) $source_id);
        if ($source_id !== '') {
            $by_src = get_posts(array(
                'post_type' => 'at_biz_dir', 'post_status' => array('publish','draft','pending'),
                'posts_per_page' => 1, 'fields' => 'ids', 'lang' => 'tr',
                'meta_key' => '_hmt_import_source_id', 'meta_value' => $source_id,
            ));
            if (!empty($by_src[0])) { return (int) $by_src[0]; }
        }
        $norm = static function($s) {
            $s = mb_strtolower(trim((string) $s), 'UTF-8');
            return preg_replace('/[^a-z0-9çğıöşü]+/u', '', $s);
        };
        $target_title = $norm($title);
        $target_dist = sanitize_title((string) $district);
        $target_phone = preg_replace('/\D+/', '', (string) $phone);
        $target_addr = $norm($address);
        if ($target_title === '' && $target_phone === '') { return 0; }
        $term = get_terms(array('taxonomy'=>'at_biz_dir-location','slug'=>$city,'lang'=>'tr','hide_empty'=>false,'number'=>1));
        if (!is_array($term) || empty($term[0])) { return 0; }
        $ids = self::paged_at_biz_dir_posts(array(
            'post_type' => 'at_biz_dir', 'post_status' => array('publish','draft','pending'),
            'fields' => 'ids', 'lang' => 'tr', 'suppress_filters' => false,
            'tax_query' => array(array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$term[0]->term_id),'include_children'=>true)),
        ));
        foreach ($ids as $pid) {
            $pid = (int) $pid;
            if (get_post_meta($pid, self::TRANSLATION_SOURCE, true)) { continue; }
            $p_title = $norm(get_the_title($pid));
            $p_dist = sanitize_title(self::district($pid, $city, self::location_terms_tr($pid)));
            $p_phone = preg_replace('/\D+/', '', (string) get_post_meta($pid, '_phone', true));
            $p_addr = $norm(get_post_meta($pid, '_address', true));
            if ($target_title !== '' && $p_title === $target_title) {
                $same_dist = ($target_dist !== '' && $p_dist !== '' && $target_dist === $p_dist);
                $same_addr = ($target_addr !== '' && $p_addr !== '' && $target_addr === $p_addr);
                $same_phone = (strlen($target_phone) >= 10 && $p_phone !== '' && substr($target_phone, -10) === substr($p_phone, -10));
                if (($same_dist && $same_addr) || ($same_dist && $same_phone)) { return $pid; }
            }
        }
        return 0;
    }

    /** Safe import entry helper & filter contract wired to find_duplicate_listing() before wp_insert_post(). */
    public static function resolve_or_create_listing(array $args) {
        $city = sanitize_title((string) ($args['city'] ?? ''));
        $title = trim((string) ($args['title'] ?? ''));
        $district = (string) ($args['district'] ?? '');
        $phone = (string) ($args['phone'] ?? '');
        $address = (string) ($args['address'] ?? '');
        $source_id = (string) ($args['source_id'] ?? '');
        $dup = self::find_duplicate_listing($city, $title, $district, $phone, $address, $source_id);
        if ($dup > 0) { return array('status' => 'duplicate', 'post_id' => $dup); }
        if (empty($args['create']) || $title === '' || $city === '') {
            return array('status' => 'new', 'post_id' => 0);
        }
        $on_insert = (!empty($args['on_insert']) && is_callable($args['on_insert'])) ? $args['on_insert'] : null;
        $safe_delete = static function ($pid) {
            $pid = (int) $pid;
            if ($pid <= 0) { return true; }
            $del = wp_delete_post($pid, true);
            return $del !== false && $del !== null && get_post($pid) === null;
        };
        $post_id = wp_insert_post(array(
            'post_type'    => 'at_biz_dir',
            'post_status'  => sanitize_key((string) ($args['post_status'] ?? 'publish')),
            'post_title'   => $title,
            'post_content' => (string) ($args['content'] ?? ''),
        ), true);
        if (is_wp_error($post_id) || !$post_id) {
            return array('status' => 'error', 'post_id' => 0);
        }
        $post_id = (int) $post_id;
        if ($on_insert && call_user_func($on_insert, $post_id, 'tr') === false) {
            $rb_ok = $safe_delete($post_id);
            return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'on_insert_tr_failed');
        }
        if ($source_id !== '') { update_post_meta($post_id, '_hmt_import_source_id', $source_id); }
        if ($address !== '') { update_post_meta($post_id, '_address', $address); }
        if ($phone !== '') { update_post_meta($post_id, '_phone', $phone); }
        if (!empty($args['website'])) { update_post_meta($post_id, '_website', esc_url_raw((string) $args['website'])); }
        if (!empty($args['editorial_approved'])) {
            update_post_meta($post_id, '_hmt_editorial_approved', '1');
            update_post_meta($post_id, '_hmt_editorial_approval_verified', '1');
        }
        if (!empty($args['term_ids']) && is_array($args['term_ids'])) {
            foreach ($args['term_ids'] as $tax => $tids) {
                $clean_tids = array_values(array_filter(array_map('intval', (array) $tids)));
                if (empty($clean_tids)) {
                    $rb_ok = $safe_delete($post_id);
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'empty_tr_terms_' . $tax);
                }
                $set_res = wp_set_object_terms($post_id, $clean_tids, sanitize_key((string) $tax));
                if (is_wp_error($set_res) || empty($set_res)) {
                    $rb_ok = $safe_delete($post_id);
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'tr_term_assign_failed_' . $tax);
                }
            }
        }
        if (function_exists('pll_set_post_language')) {
            pll_set_post_language($post_id, 'tr');
        }
        $en_id = 0;
        if (!empty($args['create_en'])) {
            if (!function_exists('pll_set_post_language') || !function_exists('pll_save_post_translations')) {
                $rb_ok = $safe_delete($post_id);
                return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'polylang_missing');
            }
            $en_terms = !empty($args['en_term_ids']) && is_array($args['en_term_ids']) ? $args['en_term_ids'] : array();
            if (!$en_terms && !empty($args['term_ids']) && is_array($args['term_ids'])) {
                if (!function_exists('pll_get_term')) {
                    $rb_ok = $safe_delete($post_id);
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'pll_get_term_missing');
                }
                foreach ($args['term_ids'] as $tax => $tids) {
                    $mapped = array();
                    foreach ((array) $tids as $tid) {
                        $tid = (int) $tid;
                        if ($tid <= 0) { continue; }
                        $et = (int) pll_get_term($tid, 'en');
                        if ($et <= 0) {
                            $rb_ok = $safe_delete($post_id);
                            return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'missing_en_term_mapping_' . $tax . '_' . $tid);
                        }
                        $mapped[] = $et;
                    }
                    $en_terms[$tax] = $mapped;
                }
            }
            if (!empty($args['term_ids']) && is_array($args['term_ids'])) {
                foreach ($args['term_ids'] as $tax => $tids) {
                    $clean_en = array_values(array_filter(array_map('intval', (array) ($en_terms[$tax] ?? array()))));
                    if (empty($clean_en)) {
                        $rb_ok = $safe_delete($post_id);
                        return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'empty_en_terms_' . $tax);
                    }
                    $en_terms[$tax] = $clean_en;
                }
            }
            $en_id = wp_insert_post(array(
                'post_type'    => 'at_biz_dir',
                'post_status'  => sanitize_key((string) ($args['post_status'] ?? 'publish')),
                'post_title'   => trim((string) ($args['en_title'] ?? $title)),
                'post_content' => (string) ($args['en_content'] ?? ($args['content'] ?? '')),
            ), true);
            if (is_wp_error($en_id) || !$en_id) {
                $rb_ok = $safe_delete($post_id);
                return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'en_insert_failed');
            }
            $en_id = (int) $en_id;
            if ($on_insert && call_user_func($on_insert, $en_id, 'en') === false) {
                $del_en = $safe_delete($en_id); $del_tr = $safe_delete($post_id); $rb_ok = $del_en && $del_tr;
                return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'on_insert_en_failed');
            }
            update_post_meta($en_id, self::TRANSLATION_SOURCE, $post_id);
            if ($address !== '') { update_post_meta($en_id, '_address', $address); }
            if ($phone !== '') { update_post_meta($en_id, '_phone', $phone); }
            if (!empty($args['website'])) { update_post_meta($en_id, '_website', esc_url_raw((string) $args['website'])); }
            pll_set_post_language($en_id, 'en');
            foreach ($en_terms as $tax => $tids) {
                $clean_en_tids = array_values(array_unique(array_filter(array_map('intval', (array) $tids))));
                $set_en = wp_set_object_terms($en_id, $clean_en_tids, sanitize_key((string) $tax));
                if (is_wp_error($set_en) || empty($set_en)) {
                    $del_en = $safe_delete($en_id); $del_tr = $safe_delete($post_id); $rb_ok = $del_en && $del_tr;
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'en_term_assign_failed_' . $tax);
                }
            }
            pll_save_post_translations(array('tr' => $post_id, 'en' => $en_id));
            $expected_status = sanitize_key((string) ($args['post_status'] ?? 'publish'));
            $en_lang_ok = function_exists('pll_get_post_language') && pll_get_post_language($en_id, 'slug') === 'en';
            if ((int) pll_get_post($post_id, 'en') !== $en_id
                || (int) pll_get_post($en_id, 'tr') !== $post_id
                || !$en_lang_ok
                || get_post_status($en_id) !== $expected_status) {
                $del_en = $safe_delete($en_id); $del_tr = $safe_delete($post_id); $rb_ok = $del_en && $del_tr;
                return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'polylang_link_or_status_verify_failed');
            }
            foreach ($en_terms as $tax => $tids) {
                $expected_tids = array_values(array_unique(array_filter(array_map('intval', (array) $tids))));
                sort($expected_tids);
                $actual_tids = wp_get_object_terms($en_id, sanitize_key((string) $tax), array('fields' => 'ids'));
                if (is_wp_error($actual_tids)) {
                    $del_en = $safe_delete($en_id); $del_tr = $safe_delete($post_id); $rb_ok = $del_en && $del_tr;
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'en_term_verify_error_' . $tax);
                }
                $actual_tids = array_values(array_unique(array_filter(array_map('intval', (array) $actual_tids))));
                sort($actual_tids);
                if ($actual_tids !== $expected_tids) {
                    $del_en = $safe_delete($en_id); $del_tr = $safe_delete($post_id); $rb_ok = $del_en && $del_tr;
                    return array('status' => 'error', 'post_id' => 0, 'en_post_id' => 0, 'rollback_failed' => !$rb_ok, 'reason' => 'en_term_verify_mismatch_' . $tax);
                }
            }
        }
        self::bump_dir_cache($city);
        return array('status' => 'created', 'post_id' => $post_id, 'en_post_id' => $en_id);
    }

    /** Shared accommodation source: one TR primary listing per business; Polylang routes are aliases. */
    public static function shared_accommodation_rows($city) { return self::shared_business_rows($city,'accommodation'); }
    public static function shared_restaurant_rows($city) { return self::shared_business_rows($city,'restaurants'); }
    public static function shared_transport_rows($city) { return self::shared_business_rows($city,'transport'); }
    private static function shopping_access($city,$topic,$lang='') {
        if ($topic!=='shopping') return false;
        if ($lang==='' && !(defined('REST_REQUEST') && REST_REQUEST)) {
            return function_exists('hmt_dc_shop_selected') && hmt_dc_shop_selected($city,$topic);
        }
        return function_exists('hmt_dc_shop_published') && hmt_dc_shop_published($city,$lang);
    }
    public static function shared_business_rows($city,$topic,$lang='') {
        if (!self::test_installation() || !class_exists('HMT_Registry') || !isset(self::TOPICS[$topic])
            || ($city==='zonguldak' && !in_array($topic,array('restaurants','transport'),true))
            || !preg_match('/^[a-z0-9-]+$/D',(string)$city) || ($city!=='zonguldak' && empty(HMT_Registry::province($city)['shared_guide'])
                && !self::shopping_access($city,$topic,$lang))
            || !function_exists('pll_get_post_language')) return array();
        $cache_key=$city.':'.$topic;
        if (isset(self::$dir_mem_cache[$cache_key])) return self::$dir_mem_cache[$cache_key];
        $tkey='hmt_dir_rows_v3_'.$city.'_'.$topic.'_'.self::dir_cache_gen($city);
        $cached=get_transient($tkey);
        if (is_array($cached)) { return self::$dir_mem_cache[$cache_key]=$cached; }
        $ids=array();
        foreach (array('at_biz_dir-location'=>$city,'at_biz_dir-category'=>self::TOPICS[$topic]['cat']) as $tax=>$slug) {
            $terms=get_terms(array('taxonomy'=>$tax,'slug'=>$slug,'lang'=>'tr','hide_empty'=>false,'number'=>2));
            if (!is_array($terms) || count($terms)!==1) return array();
            $ids[$tax]=(int)$terms[0]->term_id;
        }
        $exclusive = self::exclusive_city_query($city);
        if (!$exclusive) { return array(); }
        $posts=self::paged_at_biz_dir_posts(array('post_type'=>'at_biz_dir','post_status'=>'publish','no_found_rows'=>true,
            'lang'=>'tr','suppress_filters'=>false,'orderby'=>'ID','order'=>'ASC',
            'tax_query'=>array('relation'=>'AND',
                $exclusive,
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array($ids['at_biz_dir-location']),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array($ids['at_biz_dir-category']),'include_children'=>true))));
        $rows=array();
        foreach ((array)$posts as $post) {
            if ($post->post_status!=='publish' || $post->post_password!=='' || pll_get_post_language($post->ID,'slug')!=='tr'
                || get_post_meta($post->ID,self::TRANSLATION_SOURCE,true)) continue;
            $row=self::record($post,$topic,$city,self::location_terms_tr($post->ID));
            if ($city!=='zonguldak') $row['id']='dir-'.(int)$post->ID;
            $row['listing_id']=(int)$post->ID;
            // Generic category is not evidence of an accommodation subtype.
            if ($topic==='accommodation' && in_array(strtolower(trim($row['category'])),array('','accommodation','konaklama'),true)) $row['category']='accommodation';
            $rows[]=$row;
        }
        // Existing approved status resolver, then stable insertion order.
        $rows = self::sort_business_rows($rows, $topic);
        set_transient($tkey,$rows,6*HOUR_IN_SECONDS);
        return self::$dir_mem_cache[$cache_key]=$rows;
    }
    /** Resolve the verified province of a shared primary accommodation listing. */
    private static function shared_accommodation_city($post) { return self::shared_business_city($post,'accommodation'); }
    private static function shared_business_city($post,$topic) {
        if (!$post || !class_exists('HMT_Registry') || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish'
            || $post->post_password!=='' || !function_exists('pll_get_post_language')
            || pll_get_post_language($post->ID,'slug')!=='tr' || get_post_meta($post->ID,self::TRANSLATION_SOURCE,true)) return '';
        $cats=self::source_terms_tr($post->ID,'at_biz_dir-category');
        $target_cat=self::TOPICS[$topic]['cat'];
        $cat_match=false;
        foreach ($cats as $ct) {
            $cur=$ct; $cseen=array();
            while ($cur && !is_wp_error($cur)) {
                if ((string)$cur->slug===$target_cat) { $cat_match=true; break 2; }
                if ((int)$cur->parent<=0 || isset($cseen[$cur->term_id])) break;
                $cseen[$cur->term_id]=true;
                $cur=get_term((int)$cur->parent,'at_biz_dir-category');
            }
        }
        if (!$cat_match) return '';
        $cities=array();
        foreach (self::location_terms_tr($post->ID) as $term) {
            $seen=array();
            while ((int)$term->parent>0) {
                if (isset($seen[$term->term_id])) break;
                $seen[$term->term_id]=true;
                $parent=get_term((int)$term->parent,'at_biz_dir-location');
                if (!$parent || is_wp_error($parent)) break;
                $term=$parent;
            }
            if ((int)$term->parent!==0) continue;
            $slug=(string)$term->slug;
            if (($slug!=='zonguldak' || in_array($topic,array('restaurants','transport'),true)) && preg_match('/^[a-z0-9-]+$/D',$slug) && ($slug==='zonguldak' || !empty(HMT_Registry::province($slug)['shared_guide']))) $cities[]=$slug;
        }
        $cities=array_values(array_unique($cities));
        return count($cities)===1 && is_callable(array('HMT_Registry_Directory','listing_belongs_to'))
            && HMT_Registry_Directory::listing_belongs_to($cities[0], (int) $post->ID) ? $cities[0] : '';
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
        return array_map(static function ($p) use ($topic,$city) { return self::record($p,$topic,$city,$topic==='restaurants'?self::location_terms_tr($p->ID):null); }, $posts);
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
        if($topic==='transport'){ $ids=array_column($rows,'directorist_id');return count($ids)===count($rows)&&count(array_unique($ids))===count($ids)&&!in_array(0,$ids,true); }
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
        $exclusive = self::exclusive_city_query('zonguldak');
        if (!$exclusive) { return array(); }
        $posts = self::paged_at_biz_dir_posts(array(
            'post_type'=>'at_biz_dir','post_status'=>'publish',
            'orderby'=>array('title'=>'ASC','ID'=>'ASC'),'no_found_rows'=>true,'suppress_filters'=>false,
            'lang'=>'tr',
            'tax_query'=>array('relation'=>'AND',
                $exclusive,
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
            if (in_array($topic,array('restaurants','transport'),true) && !preg_match('/^ZNG-[0-9]{3}$/D',(string)($row['id']??''))) $row['listing_id']=(int)$row['directorist_id'];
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
        // Core already renders the live primary restaurant directory. Never replace it after photo/claim adapters.
        if ($topic==='restaurants' && strpos($html,'data-hmt-restaurants-directorist="1"')!==false) return $html;
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)
            && (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!==$topic)) { return $html; }
        $preview=self::is_private_preview();
        $rows=self::records('zonguldak',$topic,$preview);
        if (in_array($topic,array('accommodation','shopping','transport','economy'),true)
            && !self::new_topic_records_match($topic,$rows)) { return $html; }
        // Empty categories remain empty. Falling back to legacy JSON would expose unpublished or deleted listings.
        $lang = self::turkish_zonguldak_route() ? 'tr' : (strpos($html,'lang="en"') !== false ? 'en' : 'tr');
        $source_language=$topic==='transport'&&!$preview?'tr':self::catalog_source_language('zonguldak',$topic,$preview);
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
        $city=preg_match('~^hmt-zng-([0-9]{3})-~', (string)$post->post_name, $match)?'zonguldak':(self::shared_accommodation_city($post) ?: self::shared_business_city($post,'restaurants') ?: self::shared_business_city($post,'transport'));
        if ($city==='') return array();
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
        $record=self::record($post,$topic,$city, ($city!=='zonguldak'||$language==='en') ? self::location_terms_tr($post->ID) : null);
        if ($city!=='zonguldak') { $record['id']='dir-'.$post->ID; $record['listing_id']=(int)$post->ID; }
        // The existing class defines free/editorial/enhanced status. Reuse it;
        // never guess from a paid-sounding banner label or post author.
        ob_start();
        HMT_Zonguldak_Listing_Tier_300::render_card($record,$topic,'tr','',$city);
        $card=(string)ob_get_clean();
        $temp_showcase = class_exists('HMT_Central_Banner_Pilot') && method_exists('HMT_Central_Banner_Pilot', 'is_temporary_showcase_listing')
            && HMT_Central_Banner_Pilot::is_temporary_showcase_listing($post->ID, $city, '');
        if (strpos($card,'hmtfood__card--enhanced')===false && !$temp_showcase) { return array(); }
        $label=!empty($temp_showcase) ? ($language==='en'?'TEMPORARY SHOWCASE':'ÖRNEK İŞLETME TANITIMI') : 'GELİŞMİŞ İŞLETME PROFİLİ';
        if (empty($temp_showcase) && preg_match('~<span[^>]*class="[^"]*hmtfood__listing-label[^"]*"[^>]*>(.*?)</span>~s',$card,$m)) {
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
            $photo=HMT_Zonguldak_Listing_Tier_300::photo_for($record['id'],$topic,$city);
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
            'source'=>'directorist', 'language'=>$language, 'city'=>$city,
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
        if (!preg_match('~^hmt-zng-([0-9]{3})-~',(string)$post->post_name,$m)) {
            $city=self::shared_accommodation_city($post); $topic='accommodation';
            if ($city==='') { $city=self::shared_business_city($post,'restaurants'); $topic='restaurants'; }
            if ($city==='') { $city=self::shared_business_city($post,'transport'); $topic='transport'; }
            if ($city==='' || self::detail_profile($post->ID,$english?'en':'tr')) return '';
            $page=(int)HMT_Registry::verified_page_id($city,$english?'en':'tr');
            return $page?add_query_arg('hmt_konu',$topic,get_permalink($page)).'#hmt-zng-dir-'.$post->ID:'';
        }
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
        $exclusive = self::exclusive_city_query('zonguldak');
        if (!$exclusive) { return ''; }
        $query=array(
            'post_type'=>'at_biz_dir','post_status'=>'publish',
            'no_found_rows'=>true,'suppress_filters'=>false,
            'tax_query'=>array('relation'=>'AND', $exclusive, array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true))
        );
        if ($lang==='en') { $query['lang']='tr'; }
        $posts=self::paged_at_biz_dir_posts($query);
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
        if (!$preview && ($city!=='zonguldak' || in_array($topic,array('restaurants','transport'),true))) {
            $shared = self::shared_business_rows($city,$topic);
            if ($shared) { return $shared; }
        }
        return self::records($city,$topic,$preview);
    }

    public static function register_rest_routes() {
        register_rest_route('hmt/v1', '/directory', array(
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => array(__CLASS__, 'rest_directory'),
        ));
    }

    /** Fast SQL count for a city/topic without loading full WP_Post objects into memory. */
    public static function shared_business_count($city, $topic, $lang='') {
        $city = sanitize_title((string) $city);
        $topic = sanitize_key((string) $topic);
        if (!self::test_installation() || !class_exists('HMT_Registry') || !isset(self::TOPICS[$topic])
            || ($city !== 'zonguldak' && empty(HMT_Registry::province($city)['shared_guide'])
                && !self::shopping_access($city,$topic,$lang))) {
            return 0;
        }
        $city_term = get_terms(array('taxonomy'=>'at_biz_dir-location','slug'=>$city,'lang'=>'tr','hide_empty'=>false,'number'=>1));
        $cat_term = get_terms(array('taxonomy'=>'at_biz_dir-category','slug'=>self::TOPICS[$topic]['cat'],'lang'=>'tr','hide_empty'=>false,'number'=>1));
        if (!is_array($city_term) || empty($city_term[0]) || !is_array($cat_term) || empty($cat_term[0])) {
            return 0;
        }
        $exclusive = self::exclusive_city_query($city);
        if (!$exclusive) { return 0; }
        $q = new WP_Query(array(
            'post_type'=>'at_biz_dir','post_status'=>'publish','fields'=>'ids','lang'=>'tr','has_password'=>false,
            'suppress_filters'=>false,'posts_per_page'=>1,'no_found_rows'=>false,
            'tax_query'=>array('relation'=>'AND',
                $exclusive,
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$city_term[0]->term_id),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array((int)$cat_term[0]->term_id),'include_children'=>true),
            ),
            'meta_query'=>array(array('key'=>self::TRANSLATION_SOURCE,'compare'=>'NOT EXISTS')),
        ));
        return (int) $q->found_posts;
    }

    /** Lightweight facet options (districts + categories) for paged large cities without loading all listings. */
    public static function shared_business_facets($city, $topic, $lang = 'tr') {
        $city = sanitize_title((string) $city);
        $topic = sanitize_key((string) $topic);
        $en = $lang === 'en';
        $districts = array();
        $categories = array();
        $city_term = get_terms(array('taxonomy'=>'at_biz_dir-location','slug'=>$city,'lang'=>'tr','hide_empty'=>false,'number'=>1));
        if (is_array($city_term) && !empty($city_term[0])) {
            $children = get_terms(array('taxonomy'=>'at_biz_dir-location','parent'=>(int)$city_term[0]->term_id,'lang'=>'tr','hide_empty'=>true));
            if (is_array($children)) {
                foreach ($children as $ch) {
                    $dname = $ch->name === 'Karadeniz Ereğli' ? 'Ereğli' : (string) $ch->name;
                    $districts[sanitize_title($dname)] = $dname;
                }
            }
        }
        $cat_term = get_terms(array('taxonomy'=>'at_biz_dir-category','slug'=>self::TOPICS[$topic]['cat'],'lang'=>'tr','hide_empty'=>false,'number'=>1));
        if (is_array($cat_term) && !empty($cat_term[0])) {
            $sub_cats = get_terms(array('taxonomy'=>'at_biz_dir-category','parent'=>(int)$cat_term[0]->term_id,'lang'=>'tr','hide_empty'=>true));
            if (is_array($sub_cats)) {
                foreach ($sub_cats as $sc) {
                    $label = (string) $sc->name;
                    $categories[sanitize_title($label)] = $en && class_exists('HMT_Zonguldak_Listing_Tier_300')
                        ? HMT_Zonguldak_Listing_Tier_300::localized_text($label, 'en-categories')
                        : $label;
                }
            }
        }
        return array('districts' => $districts, 'categories' => $categories);
    }

    /** Exact priority tier rank delegating directly to HMT_Zonguldak_Listing_Tier_300::resolve(). */
    private static function priority_rank_for_id($pid, $topic = '') {
        $pid = (int) $pid;
        $cache_key = $pid . '|' . $topic;
        // The campaign window filter is request state; do not reuse a rank
        // computed under a different window. Ranking once per sort still holds.
        $use_cache = !(function_exists('has_filter') && has_filter('hmt_business_campaign_window'));
        if ($use_cache && array_key_exists($cache_key, self::$priority_ranks)) {
            return self::$priority_ranks[$cache_key];
        }
        $slug = (string) get_post_field('post_name', $pid);
        $rid = preg_match('/^hmt-zng-([0-9]{3})-/', $slug, $m) ? 'ZNG-' . str_pad($m[1], 3, '0', STR_PAD_LEFT) : 'dir-' . $pid;
        $resolved = HMT_Zonguldak_Listing_Tier_300::resolve(array(
            'id' => $rid,
            'directorist_id' => $pid,
        ), $topic);
        $pos = array_search($resolved['model'] ?? '', HMT_Zonguldak_Listing_Tier_300::PRIORITY, true);
        $rank = $pos === false ? 99 : (int) $pos;
        return $use_cache ? (self::$priority_ranks[$cache_key] = $rank) : $rank;
    }

    /** Rank every ID once, then sort. The comparator does no database work. */
    private static function sort_priority_ids(array $ids, $topic) {
        $rank = array();
        foreach ($ids as $id) {
            $rank[$id] = self::priority_rank_for_id($id, $topic);
        }
        usort($ids, static function($a, $b) use ($rank) {
            return ($rank[$a] ?? 99) <=> ($rank[$b] ?? 99) ?: $a <=> $b;
        });
        return $ids;
    }

    /** Rank every business row once, then sort. The comparator does no status resolution. */
    private static function sort_business_rows(array $rows, $topic) {
        $rank = array();
        $priority = HMT_Zonguldak_Listing_Tier_300::PRIORITY;
        foreach ($rows as $i => $row) {
            $pos = array_search(HMT_Zonguldak_Listing_Tier_300::resolve($row, $topic)['model'], $priority, true);
            $rank[$i] = $pos === false ? 99 : (int) $pos;
        }
        $order = array_keys($rows);
        usort($order, static function($a, $b) use ($rank, $rows) {
            return $rank[$a] <=> $rank[$b] ?: $rows[$a]['listing_id'] <=> $rows[$b]['listing_id'];
        });
        $sorted = array();
        foreach ($order as $i) { $sorted[] = $rows[$i]; }
        return $sorted;
    }

    /** Bounded server-side pagination: mandatory city, hierarchy district, strict category/food_kind, unlimited priority ranking, <= 24 hydrated rows. */
    public static function shared_business_page($city, $topic, $district = '', $category = '', $page = 1, $per_page = 24, $lang = '') {
        $city = sanitize_title((string) $city);
        $topic = sanitize_key((string) $topic);
        $district = sanitize_title((string) $district);
        $category = sanitize_title((string) $category);
        $page = max(1, (int) $page);
        $per_page = min(48, max(12, (int) $per_page));
        if (!self::test_installation() || !class_exists('HMT_Registry') || !isset(self::TOPICS[$topic])
            || ($city !== 'zonguldak' && empty(HMT_Registry::province($city)['shared_guide'])
                && !self::shopping_access($city,$topic,$lang))
            || !class_exists('HMT_Zonguldak_Listing_Tier_300')) {
            return array('total' => 0, 'page' => 1, 'pages' => 1, 'rows' => array());
        }
        $city_term = get_terms(array('taxonomy'=>'at_biz_dir-location','slug'=>$city,'lang'=>'tr','hide_empty'=>false,'number'=>1));
        $cat_term = get_terms(array('taxonomy'=>'at_biz_dir-category','slug'=>self::TOPICS[$topic]['cat'],'lang'=>'tr','hide_empty'=>false,'number'=>1));
        if (!is_array($city_term) || empty($city_term[0]) || !is_array($cat_term) || empty($cat_term[0])) {
            return array('total' => 0, 'page' => 1, 'pages' => 1, 'rows' => array());
        }
        $city_tid = (int) $city_term[0]->term_id;
        $cat_tid  = (int) $cat_term[0]->term_id;
        // Mandatory city constraint is always present.
        $exclusive = self::exclusive_city_query($city);
        if (!$exclusive) { return array('total'=>0, 'page'=>1, 'pages'=>1, 'rows'=>array()); }
        $tax_q = array('relation' => 'AND',
            $exclusive,
            array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array($city_tid),'include_children'=>true),
            array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array($cat_tid),'include_children'=>true),
        );
        if ($district !== '' && $district !== 'all') {
            $d_terms = get_terms(array('taxonomy'=>'at_biz_dir-location','child_of'=>$city_tid,'lang'=>'tr','hide_empty'=>false));
            $valid_d_ids = array();
            if (is_array($d_terms)) {
                foreach ($d_terms as $dt) {
                    $d_name_slug = sanitize_title($dt->name === 'Karadeniz Ereğli' ? 'Ereğli' : (string) $dt->name);
                    $d_slug = (string) $dt->slug;
                    if ($d_name_slug === $district || $d_slug === $district || preg_match('/(?:^|-)' . preg_quote($district, '/') . '$/', $d_slug)) {
                        $valid_d_ids[] = (int) $dt->term_id;
                    }
                }
            }
            $valid_d_ids = array_values(array_unique($valid_d_ids));
            if (!$valid_d_ids) {
                return array('total' => 0, 'page' => 1, 'pages' => 1, 'rows' => array());
            }
            $tax_q[] = array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>$valid_d_ids,'include_children'=>true);
        }
        $needs_post_filter = false;
        if ($category !== '' && $category !== 'all') {
            $sub_cats = get_terms(array('taxonomy'=>'at_biz_dir-category','slug'=>$category,'lang'=>'tr','hide_empty'=>false));
            $valid_c = 0;
            if (is_array($sub_cats)) {
                foreach ($sub_cats as $sc) {
                    if ((int) $sc->term_id === $cat_tid || term_is_ancestor_of($cat_tid, (int) $sc->term_id, 'at_biz_dir-category')) {
                        $valid_c = (int) $sc->term_id;
                        break;
                    }
                }
            }
            if ($valid_c > 0) {
                $tax_q[] = array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array($valid_c),'include_children'=>true);
            } else {
                // Could be a food_kind or category_text() slug; never drop unknown filters silently.
                $needs_post_filter = true;
            }
        }
        $base_meta = array('key'=>self::TRANSLATION_SOURCE,'compare'=>'NOT EXISTS');
        // Collect all priority IDs in bounded 250-item batches (no 100-item cap).
        $prio_ids = array();
        $p_page = 1;
        while (true) {
            $pq = new WP_Query(array(
                'post_type'=>'at_biz_dir','post_status'=>'publish','fields'=>'ids','lang'=>'tr','has_password'=>false,
                'suppress_filters'=>false,'posts_per_page'=>250,'paged'=>$p_page,'no_found_rows'=>true,'orderby'=>'ID','order'=>'ASC',
                'tax_query'=>$tax_q,
                'meta_query'=>array('relation'=>'AND',$base_meta,array('relation'=>'OR',
                    array('key'=>'_hmt_ad_contract_verified','value'=>'1'),
                    array('key'=>'_hmt_premium_plan_active','value'=>'1'),
                    array('key'=>'_hmt_advertiser','value'=>'1'),
                    array('key'=>'_hmt_editorial_approved','value'=>'1'),
                    array('key'=>'_hmt_claim_verified_user_id','value'=>0,'compare'=>'>','type'=>'NUMERIC'),
                )),
            ));
            $chunk = array_map('intval', (array) $pq->posts);
            if (!$chunk) { break; }
            foreach ($chunk as $cid) { $prio_ids[] = $cid; }
            if (count($chunk) < 250) { break; }
            $p_page++;
        }
        $prio_ids = array_values(array_unique($prio_ids));
        $prio_ids = self::sort_priority_ids($prio_ids, $topic);

        if ($needs_post_filter) {
            // Bounded ID scan for category_text() / food_kind match without dropping unknown filters.
            $all_ids = $prio_ids;
            $np = 1;
            while (true) {
                $nq = new WP_Query(array(
                    'post_type'=>'at_biz_dir','post_status'=>'publish','fields'=>'ids','lang'=>'tr','has_password'=>false,
                    'suppress_filters'=>false,'posts_per_page'=>250,'paged'=>$np,'no_found_rows'=>true,'orderby'=>'ID','order'=>'ASC',
                    'tax_query'=>$tax_q,'post__not_in'=>$prio_ids,'meta_query'=>array($base_meta),
                ));
                $chunk = array_map('intval', (array) $nq->posts);
                if (!$chunk) { break; }
                foreach ($chunk as $cid) { $all_ids[] = $cid; }
                if (count($chunk) < 250) { break; }
                $np++;
            }
            $matched_ids = array();
            $known_food = array('fish','pide','breakfast','cafe','home','grill','terrace');
            foreach ($all_ids as $pid) {
                $p = get_post($pid);
                if (!$p || $p->post_status !== 'publish' || $p->post_password !== '') { continue; }
                $ct = self::category_text((string) $p->post_content, $topic);
                $ok = ($topic === 'restaurants' && in_array($category, $known_food, true))
                    ? (self::food_kind($ct) === $category)
                    : (sanitize_title($ct) === $category);
                if ($ok) { $matched_ids[] = $pid; }
            }
            $total = count($matched_ids);
            $pages = max(1, (int) ceil($total / $per_page));
            $page = min($page, $pages);
            $page_ids = array_slice($matched_ids, ($page - 1) * $per_page, $per_page);
        } else {
            $prio_count = count($prio_ids);
            $offset = ($page - 1) * $per_page;
            $rest_offset = max(0, $offset - $prio_count);
            $rest_args = array(
                'post_type'=>'at_biz_dir','post_status'=>'publish','fields'=>'ids','lang'=>'tr','has_password'=>false,
                'suppress_filters'=>false,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>false,
                'posts_per_page'=>$per_page,'offset'=>$rest_offset,'tax_query'=>$tax_q,
                'meta_query'=>array($base_meta),
            );
            if ($prio_ids) { $rest_args['post__not_in'] = $prio_ids; }
            $rest_q = new WP_Query($rest_args);
            // WP_Query can skip found_posts when an out-of-range OFFSET returns
            // no rows. Recover the count from offset zero before clamping.
            if ($rest_offset > 0 && !$rest_q->posts) {
                $rest_offset = 0;
                $rest_args['offset'] = 0;
                $rest_q = new WP_Query($rest_args);
            }
            $total = $prio_count + (int) $rest_q->found_posts;
            $pages = max(1, (int) ceil($total / $per_page));
            $page = min($page, $pages);
            $offset = ($page - 1) * $per_page;
            $page_ids = $offset < $prio_count ? array_slice($prio_ids, $offset, $per_page) : array();
            $rem = $per_page - count($page_ids);
            if ($rem > 0) {
                $wanted_rest_offset = max(0, $offset - $prio_count);
                if ($rest_offset !== $wanted_rest_offset) {
                    $rest_args['offset'] = $wanted_rest_offset;
                    $rest_q = new WP_Query($rest_args);
                }
                $page_ids = array_merge($page_ids, array_slice(array_map('intval', (array) $rest_q->posts), 0, $rem));
            }
        }
        $rows = array();
        foreach ($page_ids as $pid) {
            $post = get_post($pid);
            if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') { continue; }
            $row = self::record($post, $topic, $city, self::location_terms_tr($pid));
            if ($city !== 'zonguldak') { $row['id'] = 'dir-' . $pid; }
            $row['listing_id'] = $pid;
            if ($topic === 'accommodation' && in_array(strtolower(trim($row['category'])), array('','accommodation','konaklama'), true)) {
                $row['category'] = 'accommodation';
            }
            $rows[] = $row;
        }
        return array('total' => $total, 'page' => $page, 'pages' => $pages, 'rows' => $rows);
    }

    public static function rest_directory(WP_REST_Request $req) {
        $city = sanitize_title((string) $req->get_param('city'));
        $topic = sanitize_key((string) $req->get_param('topic'));
        $lang = $req->get_param('lang') === 'en' ? 'en' : 'tr';
        $district = sanitize_title((string) $req->get_param('district'));
        $category = sanitize_title((string) $req->get_param('category'));
        $page = max(1, (int) $req->get_param('page'));
        $per_page = min(48, max(12, (int) ($req->get_param('per_page') ?: 24)));
        if (!isset(self::TOPICS[$topic]) || $city === '' || !class_exists('HMT_Zonguldak_Listing_Tier_300')) {
            return new WP_REST_Response(array('total' => 0, 'page' => 1, 'pages' => 1, 'html' => ''), 200);
        }
        if ($topic==='shopping' && ($req->get_param('city')!==$city || $req->get_param('topic')!==$topic
            || !in_array($req->get_param('lang') ?? 'tr',['tr','en'],true))) {
            return new WP_REST_Response(['error'=>'invalid_directory_scope'],400);
        }
        $paged = self::shared_business_page($city, $topic, $district, $category, $page, $per_page, $lang);
        $total = $paged['total'];
        $page = $paged['page'];
        $pages = $paged['pages'];
        $slice = $paged['rows'];
        $html = '';
        foreach ($slice as $r) {
            $id = (int) ($r['listing_id'] ?? 0);
            ob_start();
            HMT_Zonguldak_Listing_Tier_300::render_card($r, $topic, $lang, '', $city);
            $card = (string) ob_get_clean();
            if ($id > 0 && function_exists('hmt_claim_link_for_listing')) {
                $claim = hmt_claim_link_for_listing($id, $lang);
                if (is_string($claim) && $claim !== '') {
                    $card = preg_replace_callback('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s', static function() use ($claim) { return $claim; }, $card, 1);
                }
            }
            if ($id > 0) {
                $detail = self::listing_url($id, $lang);
                if ($detail) {
                    $card = preg_replace_callback('~(<a class="hmtfood__action--detail" href=")[^"]*(")~', static function($m) use ($detail) { return $m[1] . esc_url($detail) . $m[2]; }, $card);
                }
            }
            $card = (string) apply_filters('hmt_directory_rest_card_html', $card, $r, $topic, $lang, $city);
            $html .= $card;
        }
        return new WP_REST_Response(array('total' => $total, 'page' => $page, 'pages' => $pages, 'html' => $html), 200);
    }
}
add_action('init', array('HMT_Directorist_Topic_Bridge_100','boot'), 20);
add_filter('hmt_directorist_resolve_or_create_listing', array('HMT_Directorist_Topic_Bridge_100', 'resolve_or_create_listing'));
// Future regional templates may call this function without changing Zonguldak renderer.
if (!function_exists('hmt_directorist_get_businesses')) {
    function hmt_directorist_get_businesses($province_slug, $topic_slug) {
        return HMT_Directorist_Topic_Bridge_100::province_business_records($province_slug,$topic_slug,false);
    }
}
