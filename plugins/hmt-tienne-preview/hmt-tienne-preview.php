<?php
/**
 * Plugin Name: HMT Zonguldak Geneli — Tienne Font Kontrolü
 * Description: Zonguldak ana sayfası, 21 konu rotası ve Zonguldak alt sayfalarında geri alınabilir yazı tipi uygulaması; tüm başlıklar Tienne Bold, diğer metinler Tienne Regular.
 * Version: 2.0.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;

function hmt_tienne_preview_active() {
    if (get_option('hmt_tienne_preview_enabled', 'yes') !== 'yes') return false;
    if (is_admin() || !function_exists('is_page') || !function_exists('get_queried_object_id')) return false;
    // Only the two known Zonguldak province roots and their direct/nested topic pages.
    // Current all-topic query routes remain on province page 6984 (TR) or 6985 (EN).
    $roots = array(6984, 6985);
    $id = (int) get_queried_object_id();
    if ($id <= 0 || !is_page()) return false;
    if (in_array($id, $roots, true)) return true;
    if (function_exists('get_post_ancestors')) {
        $ancestors = array_map('intval', (array) get_post_ancestors($id));
        if (array_intersect($roots, $ancestors)) return true;
    }
    return false;
}
add_filter('body_class', function ($classes) {
    if (hmt_tienne_preview_active()) $classes[] = 'hmt-tienne-font-preview';
    return $classes;
}, 20);
add_action('wp_enqueue_scripts', function () {
    if (!hmt_tienne_preview_active()) return;
    wp_enqueue_style('hmt-tienne-preview-google-font', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', array(), null);
    wp_register_style('hmt-tienne-preview-css', false, array('hmt-tienne-preview-google-font'), '2.0.0');
    wp_enqueue_style('hmt-tienne-preview-css');
    $css = <<<'CSS'
/* Only typography. All Zonguldak topic routes use this reversible body class. */
body.hmt-tienne-font-preview {
  font-family: 'Tienne', Georgia, serif !important;
  font-weight: 400;
}
/* Body copy, card text, banners, businesses, links, buttons, menus, district area and footer. */
body.hmt-tienne-font-preview :is(p,a,button,label,li,blockquote,small,figcaption,th,td,summary,input,select,textarea,time,dt,dd,caption),
body.hmt-tienne-font-preview :is(div,span,strong,em,b,nav,aside,footer,article,section,header):not([class*="icon"]):not([class*="fa-"]):not(.dashicons):not([aria-hidden="true"]) {
  font-family: 'Tienne', Georgia, serif !important;
}
/* Preserve icon fonts by not assigning the text face to icon elements. */
/* All semantic and visual heading elements (including banner and business titles). */
body.hmt-tienne-font-preview :is(h1,h2,h3,h4,h5,h6),
body.hmt-tienne-font-preview :is(h1,h2,h3,h4,h5,h6) :is(span,strong,b,a,em,small) {
  font-family: 'Tienne', Georgia, serif !important;
  font-weight: 700 !important;
}
CSS;
    wp_add_inline_style('hmt-tienne-preview-css', $css);
}, 1000);

add_action('admin_menu', function () {
    add_options_page('HMT Zonguldak Tienne Font Kontrolü', 'HMT Font Denemesi', 'manage_options', 'hmt-tienne-preview', 'hmt_tienne_preview_admin');
});
function hmt_tienne_preview_admin() {
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['hmt_tienne_preview_save'])) {
        check_admin_referer('hmt_tienne_preview_save');
        update_option('hmt_tienne_preview_enabled', (isset($_POST['hmt_tienne_preview_enabled']) && $_POST['hmt_tienne_preview_enabled'] === 'yes') ? 'yes' : 'no', false);
        echo '<div class="notice notice-success"><p>Font denemesi ayarı kaydedildi.</p></div>';
    }
    $enabled = get_option('hmt_tienne_preview_enabled', 'yes') === 'yes';
    echo '<div class="wrap"><h1>HMT Zonguldak Tienne Font Kontrolü</h1><p><strong>Zonguldak ana sayfası, 21 konu rotası ve Zonguldak alt sayfalarındaki</strong> yalnızca font aileleri değiştirilir. Diğer illere, içeriklere, tasarıma veya banner verilerine dokunulmaz.</p>';
    echo '<form method="post">';
    wp_nonce_field('hmt_tienne_preview_save');
    echo '<label><input type="checkbox" name="hmt_tienne_preview_enabled" value="yes" '.checked($enabled, true, false).'> Zonguldak genelinde Tienne Bold başlık / Tienne Regular metin uygulamasını etkinleştir</label><p class="description">Geri almak için işareti kaldırıp kaydedin veya bu eklentiyi devre dışı bırakın. 81 ile yayılma otomatik değildir; ayrıca onay ve test gerekir.</p>';
    submit_button('Kaydet', 'primary', 'hmt_tienne_preview_save');
    echo '</form></div>';
}
