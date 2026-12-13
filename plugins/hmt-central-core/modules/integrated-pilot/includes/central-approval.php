<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Central_Approval {
    private const META = '_hmt_ip_central_approval_hash';

    public static function boot() {
        add_action('add_meta_boxes_hmt_central_item', array(__CLASS__, 'box'));
        add_action('save_post_hmt_central_item', array(__CLASS__, 'save'), 30, 2);
        add_action('init', array(__CLASS__, 'enable_excerpt'), 99);
    }

    public static function enable_excerpt() {
        if (post_type_exists('hmt_central_item')) {
            add_post_type_support('hmt_central_item', 'excerpt');
        }
    }

    private static function source($id) {
        $url = (string) get_post_meta($id, '_hmt_source_url_150', true);
        return filter_var($url, FILTER_VALIDATE_URL) && wp_parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : '';
    }

    private static function fingerprint($post) {
        $id = $post->ID;
        $fields = array($post->post_title, $post->post_excerpt, $post->post_content, self::source($id));
        foreach (array('_hmt_central_city', '_hmt_central_topic', '_hmt_central_lang', '_hmt_central_district') as $key) {
            $fields[] = (string) get_post_meta($id, $key, true);
        }
        return hash('sha256', serialize($fields));
    }

    private static function eligible($post) {
        return $post->post_status === 'publish' && !$post->post_password
            && trim($post->post_content) !== ''
            && self::source($post->ID) !== ''
            && get_post_meta($post->ID, '_hmt_source_review_required_150', true) !== 'yes'
            && (string) get_post_meta($post->ID, '_hmt_central_district', true) === '';
    }

    public static function approved($post) {
        $hash = get_post_meta($post->ID, self::META, true);
        return is_string($hash) && $hash !== '' && self::eligible($post)
            && hash_equals($hash, self::fingerprint($post));
    }

    public static function box() {
        if (current_user_can('manage_options')) {
            add_meta_box('hmt-ip-central-approval', 'HMT Ortak Havuz Onayı', array(__CLASS__, 'render'), 'hmt_central_item', 'side');
        }
    }

    public static function render($post) {
        wp_nonce_field('hmt_ip_approve_' . $post->ID, 'hmt_ip_approve_nonce');
        echo '<p>' . (self::approved($post) ? 'Bu sürüm onaylı.' : 'Bu sürüm onay bekliyor.') . '</p>';
        echo '<p><label for="hmt_ip_source_url">Kaynak adresi</label><br><input class="widefat" type="url" id="hmt_ip_source_url" name="hmt_ip_source_url" value="'
            . esc_attr(self::source($post->ID)) . '" placeholder="https://"></p>';
        echo '<label><input type="checkbox" name="hmt_ip_approve" value="1"> Kaynağı kontrol ettim. Bu sürümü onayla.</label>';
        echo '<p><label><input type="checkbox" name="hmt_ip_revoke" value="1"> Onayı kaldır.</label></p>';
        echo '<p>Yayımlanmış, HTTPS kaynağı bulunan il geneli kayıtları onaylanabilir. Metin, kaynak, il, dil veya konu değişirse yeniden onay gerekir.</p>';
    }

    public static function save($id, $post) {
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $id) || wp_is_post_revision($id)
            || empty($_POST['hmt_ip_approve_nonce']) || !is_string($_POST['hmt_ip_approve_nonce'])
            || !wp_verify_nonce(wp_unslash($_POST['hmt_ip_approve_nonce']), 'hmt_ip_approve_' . $id)) { return; }
        if (isset($_POST['hmt_ip_source_url']) && is_string($_POST['hmt_ip_source_url'])) {
            $source = esc_url_raw(wp_unslash($_POST['hmt_ip_source_url']), array('https'));
            if ($source && wp_parse_url($source, PHP_URL_SCHEME) === 'https') {
                update_post_meta($id, '_hmt_source_url_150', $source);
            } elseif (trim($_POST['hmt_ip_source_url']) === '') {
                delete_post_meta($id, '_hmt_source_url_150');
            }
        }
        if (!empty($_POST['hmt_ip_revoke'])) {
            delete_post_meta($id, self::META);
        } elseif (!empty($_POST['hmt_ip_approve']) && self::source($id) !== '') {
            delete_post_meta($id, '_hmt_source_review_required_150');
            if (self::eligible($post)) {
                update_post_meta($id, self::META, self::fingerprint($post));
            }
        }
    }
}
