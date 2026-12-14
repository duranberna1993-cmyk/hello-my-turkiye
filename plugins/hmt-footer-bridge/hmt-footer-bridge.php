<?php
/**
 * Plugin Name: HMT Footer Bridge — Staging Test
 * Description: Scoped HMT-TEST footer accessibility/navigation corrections. Does not modify page source or design templates.
 * Version: 0.1.4
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }

function hmt_footer_bridge_shared_lang(): string {
    if (function_exists('hmt_dc_shop_shared_scope') && ($shop = hmt_dc_shop_shared_scope())) {
        return $shop['lang'];
    }
    if (function_exists('hmt_g15_target_scope')) {
        $scope = hmt_g15_target_scope(array(), null, false);
        if ($scope) return $scope['lang'];
    }
    return '';
}
function hmt_footer_bridge_target(): bool {
    if (is_admin()) return false;
    if (hmt_footer_bridge_shared_lang() !== '') return true;
    if (!is_page(array(6984, 1200, 1202, 3, 2412, 2408))) return false;
    return class_exists('HMT_Central_Core')
        && method_exists('HMT_Central_Core', 'staging_base_path')
        && HMT_Central_Core::staging_base_path() !== null;
}
function hmt_footer_bridge_holiday_en(): bool {
    return function_exists('hmtzhb_is_target_route') && function_exists('hmtzhb_staging_language')
        && hmtzhb_is_target_route() && hmtzhb_staging_language() === 'en';
}
function hmt_footer_bridge_links(string $lang = 'tr') : array {
    if ($lang === 'en') {
        $pages = array('About us'=>1200, 'Contact'=>1202, 'Privacy Policy'=>3, 'Cookie Policy'=>2412, 'Terms and Conditions'=>2408);
        $links = array();
        foreach ($pages as $label=>$tr_id) {
            $id = (int) pll_get_post($tr_id, 'en');
            $page = $id ? get_post($id) : null;
            if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== ''
                || pll_get_post_language($id, 'slug') !== 'en' || (int) pll_get_post($id, 'tr') !== $tr_id) {
                return array();
            }
            $links[$label] = get_permalink($id);
        }
        return $links;
    }
    return array(
        'Hakkımızda' => home_url('/hakkimizda/'),
        'İletişim' => home_url('/iletisim/'),
        'Gizlilik Politikası' => home_url('/gizlilik-politikasi/'),
        'Çerez Politikası' => home_url('/cerez-politikasi-ab/'),
        'Kullanım Koşulları' => home_url('/kullanim-kosullari/'),
    );
}
function hmt_footer_bridge_apply(string $html, string $lang = 'tr'): string {
    if (strpos($html, 'hmt-footer-bridge-legal') !== false) return $html;
    if (!preg_match('~<footer\b[^>]*class=["\'][^"\']*hmtmotion__footer[^"\']*["\'][^>]*>~i', $html)) return $html;
    $urls = hmt_footer_bridge_links($lang);
    if (!$urls) return $html;
    $quick_label = $lang === 'en' ? 'Quick links' : 'Hızlı Erişim';
    $legal_label = $lang === 'en' ? 'Legal Information' : 'Yasal Bilgiler';
    $html = preg_replace_callback('~<footer\b[^>]*class=["\'][^"\']*hmtmotion__footer[^"\']*["\'][^>]*>[\s\S]*?</footer>~i', static function ($match) use ($urls, $lang, $quick_label, $legal_label) {
        $foot = $match[0];
        // Hakkımızda / İletişim remain in Quick Links; legal pages move to left brand column.
        $quick_urls = array_slice($urls, 0, 2, true);
        $legal_urls = array_slice($urls, 2, null, true);
        $foot = preg_replace_callback('~<nav\b[^>]*aria-label=["\']' . preg_quote($quick_label, '~') . '["\'][^>]*>[\s\S]*?</nav>~i', static function ($navmatch) use ($quick_urls, $legal_urls) {
            $nav = $navmatch[0];
            // Remove legal links inserted by an earlier in-request pass, if any.
            foreach ($legal_urls as $url) {
                $q = preg_quote(esc_url($url), '~');
                $nav = preg_replace('~<li\b[^>]*>\s*<a\b[^>]*href=["\']' . $q . '["\'][^>]*>[\s\S]*?</a>\s*</li>~i', '', $nav);
            }
            $li = '';
            foreach ($quick_urls as $label => $url) {
                if (strpos($nav, 'href="' . esc_url($url) . '"') !== false) continue;
                $li .= '<li class="hmt-footer-bridge-inserted"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
            }
            if ($li !== '') $nav = preg_replace('~</ul>~i', $li . '</ul>', $nav, 1);
            return $nav;
        }, $foot, 1);

        // Legal group goes immediately below the language selector in the left column.
        if (strpos($foot, 'hmt-footer-bridge-legal') === false) {
            $legal = '<nav class="hmt-footer-bridge-legal" aria-label="' . esc_attr($legal_label) . '">'
                   . '<h3>' . esc_html($legal_label) . '</h3><ul>';
            foreach ($legal_urls as $label => $url) {
                $legal .= '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
            }
            $legal .= '</ul></nav>';
            $foot = preg_replace('~(<div\b[^>]*class=["\']hmtmotion__languages["\'][^>]*>[\s\S]*?</div>)~i', '$1' . $legal, $foot, 1);
        }
        if ($lang === 'en') return $foot;
        // Reuse the native WordPress search form if it exists; no new search box.
        $foot = preg_replace('~(<form\b[^>]*class=["\'][^"\']*hmtmotion__search[^"\']*["\'][^>]*action=["\'])[^"\']*~i', '$1'.esc_url(home_url('/')), $foot, 1);
        // Keep true Directorist login page, not dashboard redirect.
        $foot = preg_replace('~(<a\b[^>]*href=["\'])[^"\']*(["\'][^>]*>\s*İşletme Girişi\s*</a>)~iu', '$1'.esc_url(home_url('/sign-in-2/')).'$2', $foot, 1);
        return $foot;
    }, $html, 1);
    return $html;
}
function hmt_footer_bridge_cities_language(): string {
    return class_exists('HMT_Shell_Cities') ? HMT_Shell_Cities::language((int) get_queried_object_id()) : '';
}
add_filter('the_content', static function($html){
    $cities_lang = hmt_footer_bridge_cities_language();
    if ($cities_lang) return hmt_footer_bridge_apply((string) $html, $cities_lang);
    if (hmt_footer_bridge_holiday_en()) return hmt_footer_bridge_apply((string)$html, 'en');
    $shared_lang = hmt_footer_bridge_shared_lang();
    if ($shared_lang !== '') return hmt_footer_bridge_apply((string)$html, $shared_lang);
    return hmt_footer_bridge_target() ? hmt_footer_bridge_apply((string)$html) : $html;
}, 9999);
add_action('wp_head', static function(){
    if (!hmt_footer_bridge_target() && !hmt_footer_bridge_holiday_en() && !hmt_footer_bridge_cities_language() && !(function_exists('hmt_g17b_scope') && is_page(6985))) return;
    // Literal newlines are essential. Quoted backslash-n escaped the original selectors in 0.1.1.
    echo '<style id="hmt-footer-bridge-css">' . "\n"
    . '.hmtip--motion .hmtmotion__footer a,'
    . '.hmtip--motion .hmtmotion__footer a:hover,'
    . '.hmtip--motion .hmtmotion__footer a:focus,'
    . '.hmtmotion__footer a,'
    . '.hmtmotion__footer a:hover,'
    . '.hmtmotion__footer a:focus{'
    . 'text-decoration:none!important;text-decoration-line:none!important;}' . "\n"
    . '.hmtip--motion .hmtmotion__footer .hmtmotion__search label,'
    . '.hmtmotion__footer .hmtmotion__search label{'
    . 'color:#fffaf2!important;font-weight:700!important;}' . "\n"
    . '.hmtip--motion .hmtmotion__footer .hmtmotion__buttons .hmtmotion__button--outline,'
    . '.hmtip--motion .hmtmotion__footer .hmtmotion__buttons .hmtmotion__button--outline:hover,'
    . '.hmtip--motion .hmtmotion__footer .hmtmotion__buttons .hmtmotion__button--outline:focus,'
    . '.hmtmotion__footer .hmtmotion__button--outline,'
    . '.hmtmotion__footer .hmtmotion__button--outline:hover{'
    . 'background:var(--red,#a71724)!important;'
    . 'border-color:var(--red,#a71724)!important;'
    . 'color:#fffaf2!important;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal{'
    . 'width:100%;max-width:100%;margin:1.45rem 0 .25rem;'
    . 'text-align:left;padding:0;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal h3{' 
    . 'color:#fffaf2!important;margin:0 0 .8rem!important;'
    . 'font-weight:700;font-size:1.05rem;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal ul{'
    . 'display:flex;flex-direction:column;justify-content:flex-start;'
    . 'align-items:flex-start;gap:.38rem;'
    . 'list-style:none;margin:0!important;padding:0!important;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal li{' 
    . 'margin:0!important;padding:0!important;list-style:none!important;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal a{' 
    . 'color:#fffaf2!important;text-decoration:none!important;'
    . 'text-decoration-line:none!important;font-size:.95rem;line-height:1.5;}' . "\n"
    . '.hmtmotion__footer .hmt-footer-bridge-legal a:hover,'
    . '.hmtmotion__footer .hmt-footer-bridge-legal a:focus{' 
    . 'color:#fffaf2!important;text-decoration:none!important;}' . "\n"
    . '</style>' . "\n";
}, 999);
