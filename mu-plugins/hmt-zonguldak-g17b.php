<?php
/**
 * Plugin Name: HMT Zonguldak G17-B staging styles
 * Version: 1.0.1
 */

if (!defined('ABSPATH')
    || realpath(ABSPATH) !== '/home/hellomyt/public_html/hmt-test'
    || DB_NAME !== 'hellomyt_hmttest'
    || ($GLOBALS['wpdb']->prefix ?? '') !== 'wpjm_'
    || untrailingslashit(get_option('home')) !== 'https://staging.hellomyturkiye.com'
    || (string) get_option('blog_public') !== '0'
) {
    return;
}

/** The shared staging layer covers Zonguldak, its directory and ownership pages. */
function hmt_g17b_scope(): bool
{
    return is_page([6984, 6985, 1918, 9913, 9229, 9904]);
}

add_action('wp_enqueue_scripts', static function () {
    if (hmt_g17b_scope()) {
        wp_enqueue_style('hmt-g17b-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', [], null);
    }
}, 100);

add_filter('style_loader_src', static function ($src) {
    if (!hmt_g17b_scope() || wp_parse_url($src, PHP_URL_HOST) !== 'fonts.googleapis.com') {
        return $src;
    }
    return preg_replace(
        '~(Plus(?:\+|%20)Jakarta(?:\+|%20)Sans(?::|%3A)400)(?:,|%2C)(?:,|%2C)600~i',
        '$1%2C600',
        $src
    );
}, 20);

add_action('wp_head', static function () {
    if (!hmt_g17b_scope()) {
        return;
    }

    $topic = isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) ? $_GET['hmt_konu'] : '';
    if (is_page(6985) && $topic === '') {
        $reference = get_post_field('post_content', 6984, 'raw');
        if (is_string($reference) && preg_match(
            '~<style[^>]*\bid="hmt-zonguldak-hero-20261124"[^>]*>([^<]*)</style>~s',
            $reference,
            $match
        )) {
            // Reuse only the approved hero CSS with the English body selector.
            echo '<style id="hmt-zonguldak-hero-20261124">', str_replace('.page-id-6984', '.page-id-6985', $match[1]), '</style>';
        }
    }
    ?>
<style id="hmt-g17b-staging-styles">
.hmtip, .hmt-all-businesses,
.hmtip :is(h1,h2,h3,h4,h5,h6,p,li,label,summary),
.hmtip :is(button,input,select,textarea):not([class*="icon"]),
.hmt-all-businesses :is(h1,h2,h3,h4,h5,h6,p,label,button,input,select,textarea):not([class*="icon"]),
.hmtmotion__footer :is(a,p,small),
.hmt-all-businesses .hmtfood__card,
.site-main .entry-title,
.hmt-claim-wrap :is(h1,h2,h3,p,label,button,input,select,textarea):not([class*="icon"]) {
    font-family: Tienne, serif !important;
}
.site-main .entry-title { font-weight: 700 !important; }
html:has(.cmplz-cookiebanner.cmplz-show) #hmt-chat-launch {
    top: max(84px, calc(env(safe-area-inset-top) + 72px));
    bottom: auto;
}
@supports (bottom: anchor(top)) {
    .cmplz-cookiebanner.cmplz-show { anchor-name: --hmt-g17-consent; }
    html:has(.cmplz-cookiebanner.cmplz-show) #hmt-chat-launch {
        position-anchor: --hmt-g17-consent;
        top: auto;
        bottom: max(16px, calc(anchor(top) + 12px));
    }
}
</style>
    <?php
}, 95);
