<?php
/**
 * Plugin Name: HMT İşletme Sahiplenme – Yönetici Onaylı
 * Description: Directorist kayıtlarında ücretsiz sahiplenme başvurusu, yönetici doğrulaması, sahiplik devri ve Zonguldak rehber kartı bağlantısı. Yalnızca /hmt-test/.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

final class HMT_Listing_Claims_100 {
    const CPT = 'hmt_owner_claim';
    const PAGE_SLUG = 'isletme-sahiplen-basvuru';
    const META_VERIFIED = '_hmt_claim_verified_user_id';
    const META_VERIFIED_AT = '_hmt_claim_verified_at';
    const META_ORIGINAL_AUTHOR = '_hmt_claim_original_author';

    private static function is_test_site() {
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }
    public static function activate() {
        if (!self::is_test_site()) {
            if (function_exists('deactivate_plugins')) { deactivate_plugins(plugin_basename(__FILE__)); }
            wp_die(esc_html__('Bu sürüm yalnızca /hmt-test/ kurulumu içindir.', 'hmt-claim'));
        }
        self::register_claim_type();
        $existing = get_page_by_path(self::PAGE_SLUG);
        if ($existing && $existing->post_type === 'page') {
            update_option('hmt_claim_page_id', (int) $existing->ID, false);
            return;
        }
        $id = wp_insert_post(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => 'İşletmeni Sahiplen',
            'post_name' => self::PAGE_SLUG,
            'post_content' => '<!-- wp:shortcode -->[hmt_claim_listing_form]<!-- /wp:shortcode -->',
            'comment_status' => 'closed',
        ), true);
        if (!is_wp_error($id)) { update_option('hmt_claim_page_id', (int) $id, false); }
    }
    public static function register_claim_type() {
        register_post_type(self::CPT, array(
            'labels' => array('name' => 'Sahiplenme başvuruları'),
            'public' => false,
            'show_ui' => false,
            'show_in_rest' => false,
            'supports' => array('title'),
            'exclude_from_search' => true,
        ));
    }
    public static function boot() {
        if (!self::is_test_site()) { return; }
        add_action('init', array(__CLASS__, 'register_claim_type'), 5);
        add_shortcode('hmt_claim_listing_form', array(__CLASS__, 'form'));
        add_action('admin_post_hmt_claim_submit', array(__CLASS__, 'submit'));
        add_action('admin_post_hmt_claim_decide', array(__CLASS__, 'decide'));
        add_action('admin_post_hmt_claim_revoke', array(__CLASS__, 'revoke'));
        add_action('admin_menu', array(__CLASS__, 'register_admin'));
        add_filter('the_content', array(__CLASS__, 'add_claim_links'), 10001);
        add_action('wp_head', array(__CLASS__, 'styles'));
    }
    private static function current_language() {
        return function_exists('pll_current_language') && pll_current_language('slug') === 'en' ? 'en' : 'tr';
    }
    private static function text($lang, $tr, $en) { return $lang === 'en' ? $en : $tr; }
    private static function translated_page_id($source_id, $lang) {
        $source_id = (int)$source_id;
        if (!$source_id || get_post_type($source_id) !== 'page' || get_post_status($source_id) !== 'publish') { return 0; }
        if ($lang === 'en' && function_exists('pll_get_post') && function_exists('pll_get_post_language')) {
            $en = (int)pll_get_post($source_id, 'en');
            if ($en && get_post_type($en) === 'page' && get_post_status($en) === 'publish'
                && pll_get_post_language($source_id, 'slug') === 'tr'
                && pll_get_post_language($en, 'slug') === 'en'
                && (int)pll_get_post($en, 'tr') === $source_id) { return $en; }
        }
        return $source_id;
    }
    public static function page_url($listing_id = 0, $lang = 'tr') {
        $lang = $lang === 'en' ? 'en' : 'tr';
        $id = self::translated_page_id((int)get_option('hmt_claim_page_id'), $lang);
        $url = $id ? get_permalink($id) : home_url('/'.self::PAGE_SLUG.'/');
        return $listing_id ? add_query_arg('listing_id', (int)$listing_id, $url) : $url;
    }
    private static function site_page_url($slug, $lang, $fallback) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if ($page && $page->post_type === 'page') {
            $id = self::translated_page_id((int)$page->ID, $lang);
            if ($id) { return get_permalink($id); }
        }
        return home_url($fallback);
    }
    private static function is_eligible($listing_id) {
        return $listing_id > 0 && get_post_type($listing_id) === 'at_biz_dir' && get_post_status($listing_id) === 'publish';
    }
    private static function verified_user($listing_id) {
        return (int)get_post_meta($listing_id, self::META_VERIFIED, true);
    }
    private static function pending_for_listing($listing_id) {
        // A listing-level lock makes pending ownership unambiguous for signed-out
        // visitors and for applicants who cannot read another user's private claim.
        $claim_id=(int)get_post_meta((int)$listing_id, '_hmt_claim_pending_request_id', true);
        return $claim_id && get_post_type($claim_id)===self::CPT
            && get_post_meta($claim_id, '_hmt_claim_status', true)==='pending' ? $claim_id : 0;
    }
    private static function my_pending($listing_id, $user_id) {
        $found = get_posts(array(
            'post_type'=>self::CPT,
            'post_status'=>'private',
            'numberposts'=>1,
            'fields'=>'ids',
            'author'=>(int)$user_id,
            'meta_query'=>array('relation'=>'AND',
                array('key'=>'_hmt_claim_listing_id','value'=>(int)$listing_id,'compare'=>'=','type'=>'NUMERIC'),
                array('key'=>'_hmt_claim_status','value'=>'pending'),
            ),
        ));
        return !empty($found) ? (int)$found[0] : 0;
    }
    private static function link_markup($listing_id, $lang = 'tr') {
        $lang = $lang === 'en' ? 'en' : 'tr';
        if (!self::is_eligible($listing_id)) { return ''; }
        if (self::verified_user($listing_id)) {
            $label = self::text($lang, 'İşletme sahibi doğrulandı', 'Verified business owner');
            return '<span class="hmtfood__claim hmt-claim-verified" data-listing-id="'.esc_attr($listing_id).'" aria-label="'.esc_attr($label).'">'.esc_html($label).'</span>';
        }
        return '<a class="hmtfood__claim" href="'.esc_url(self::page_url($listing_id, $lang)).'">'.esc_html(self::text($lang, 'İşletmeni Sahiplen', 'Claim this business')).' &rarr;</a>';
    }
    private static function listing_index($source_language = '') {
        static $cache = array();
        if (isset($cache[$source_language])) { return $cache[$source_language]; }
        $index = array();
        $query = array(
            'post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>-1,
            'fields'=>'ids','no_found_rows'=>true,
            'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'slug','terms'=>array('zonguldak'),'include_children'=>true)),
        );
        if ($source_language === 'tr') {
            $terms = get_terms(array('taxonomy'=>'at_biz_dir-location', 'slug'=>'zonguldak',
                'lang'=>'tr', 'hide_empty'=>false, 'number'=>2));
            if (!is_array($terms) || count($terms) !== 1 || !($terms[0] instanceof WP_Term)) { return array(); }
            $query['tax_query'][0]['field'] = 'term_id';
            $query['tax_query'][0]['terms'] = array((int)$terms[0]->term_id);
            $query['lang'] = 'tr';
            $query['suppress_filters'] = false;
        }
        foreach (get_posts($query) as $id) {
            $slug = (string)get_post_field('post_name', (int)$id);
            if (preg_match('/^hmt-zng-(\d{3})-/', $slug, $m)) { $index['ZNG-'.$m[1]] = (int)$id; }
        }
        return $cache[$source_language] = $index;
    }

    private static function strict_new_topic_en_claim_route($topic) {
        if (!in_array($topic,array('accommodation','shopping','transport','economy'),true)
            || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return false;
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu']!==$topic
            || is_admin() || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD']??''))!=='GET'
            || !is_main_query() || is_preview() || is_feed() || is_embed() || (int)get_queried_object_id()!==6985) return false;
        $base=HMT_Central_Core::staging_base_path();
        $expected=wp_parse_url((string)get_permalink(6985),PHP_URL_PATH);
        $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
        $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
        $page=get_post(6985);
        return $base!==null && $host!=='' && $host===$home_host && $expected && rtrim((string)$path,'/')===rtrim($expected,'/')
            && $page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''
            && pll_get_post_language(6985,'slug')==='en' && pll_get_post_language(6984,'slug')==='tr'
            && (int)pll_get_post(6985,'tr')===6984 && (int)pll_get_post(6984,'en')===6985;
    }
    private static function english_catalog_pilot($page_id) {
        $topic = $_GET['hmt_konu'] ?? null;
        if ($page_id !== 6985 || !is_string($topic)
            // GÖREV 05 — verified Medikal/Optikler EN added to the existing Hearing/Restaurants scope only.
            || !in_array(wp_unslash($topic), array('hearing_aids', 'restaurants', 'medical', 'opticians', 'psychology', 'pharmacies', 'private_clinics', 'dentistry', 'accommodation', 'shopping', 'transport', 'economy'), true)
            || !is_main_query() || !in_the_loop() || is_preview() || is_feed() || is_embed()
            || isset($_GET['hmt_dir_preview']) || !self::is_test_site()
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
            return false;
        }
        $new_topic=is_string($topic) && in_array($topic,array('accommodation','shopping','transport','economy'),true);
        if ($new_topic && !self::strict_new_topic_en_claim_route($topic)) return false;
        $base = HMT_Central_Core::staging_base_path();
        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $page=get_post($page_id);
        if ($new_topic
            && (!$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!=='')) return false;
        return ($new_topic || $path === $base . '/en/cities/zonguldak/')
            && pll_get_post_language(6984, 'slug') === 'tr'
            && pll_get_post_language(6985, 'slug') === 'en'
            && (int)pll_get_post(6984, 'en') === 6985
            && (int)pll_get_post(6985, 'tr') === 6984;
    }

    public static function add_claim_links($content) {
        if (!is_string($content) || is_admin()) { return $content; }
        if (is_singular('at_biz_dir')) {
            $listing_id = (int)get_queried_object_id();
            if (!self::is_eligible($listing_id) || strpos($content,'hmt-claim-detail')!==false) { return $content; }
            $lang = self::current_language();
            $link = self::link_markup($listing_id, $lang);
            if ($link === '') { return $content; }
            $note = self::verified_user($listing_id)
                ? self::text($lang, 'Bu işletmenin sahipliği doğrulanmıştır.', 'Ownership of this business has been verified.')
                : self::text($lang, 'Bu rehber kaydı henüz gerçek işletme sahibi tarafından doğrulanmamıştır. Sahiplenme ücretsizdir ve yönetici onayına tabidir.', 'This directory listing has not yet been verified by the business owner. Claiming is free and subject to administrator approval.');
            $ownershipLabel = self::text($lang, 'İşletme sahipliği', 'Business ownership');
            return $content.'<section class="hmt-claim-detail" aria-label="'.esc_attr($ownershipLabel).'">'.
                '<strong>'.esc_html($ownershipLabel).'</strong><p>'.esc_html($note).'</p>'.$link.'</section>';
        }
        if (!is_singular('page') || !str_contains_compat($content, 'hmtfood__list')) { return $content; }
        $page_id=(int)get_queried_object_id();
        if (get_post_field('post_name', $page_id)!=='zonguldak') { return $content; }
        $english_pilot = self::english_catalog_pilot($page_id);
        $lookup = self::listing_index($english_pilot ? 'tr' : '');
        $changed = 0;
        $new = preg_replace_callback('~(<article\b[^>]*class="[^"]*\bhmtfood__card\b[^"]*"[^>]*\bid="hmt-zng-(ZNG-\d{3})"[^>]*>)(.*?)(</article>)~s',
            static function($m) use ($lookup, $english_pilot, &$changed) {
                $source = $m[2];
                if (!isset($lookup[$source])) { return $m[0]; }
                $link = HMT_Listing_Claims_100::link_markup($lookup[$source], $english_pilot ? 'en' : 'tr');
                if ($link==='') { return $m[0]; }
                $body=$m[3];
                // Change only normal listing cards, never featured banners.
                $body2=preg_replace('~<a\b[^>]*class="[^"]*\bhmtfood__claim\b[^"]*"[^>]*>.*?</a>~s', $link, $body, 1, $count);
                if ($count===0) { $body2=preg_replace('~(</div>\s*)$~', $link.'$1', $body, 1); }
                ++$changed;
                return $m[1].$body2.$m[4];
            }, $content);
        return $changed>0 && is_string($new) ? $new : $content;
    }
    public static function form() {
        if (!self::is_test_site()) { return ''; }
        $lang = self::current_language();
        $rawId = isset($_GET['listing_id']) ? wp_unslash($_GET['listing_id']) : '';
        if (!is_string($rawId) && !is_int($rawId)) { $rawId = 'invalid'; }
        $id = $rawId === '' ? 0 : absint($rawId);
        $t = static function($tr, $en) use ($lang) { return esc_html(HMT_Listing_Claims_100::text($lang, $tr, $en)); };
        if ($id === 0 || !self::is_eligible($id)) {
            $directory = self::site_page_url('tum-listelemeler', $lang, '/tum-listelemeler/');
            $selecting = $rawId === '';
            $out = '<div class="hmt-claim-form" data-hmt-claim-state="'.($selecting ? 'select' : 'invalid').'"><header class="hmt-claim-hero"><span class="hmt-claim-eyebrow">HELLO MY TÜRKİYE / '.$t('İŞLETME YETKİSİ','BUSINESS ACCESS').'</span><h1>'.$t('İşletmeni Sahiplen','Claim Your Business').'</h1><p>'.$t('Bu sayfa, rehberimizde yer alan bir işletmenin sahiplenme başvurusu içindir. Başvurmak için işletmeni rehberde bul ve kartındaki sahiplenme bağlantısını kullan.','This page is for claim applications for businesses listed in our directory. To apply, find your business in the directory and use the claim link on its card.').'</p><div class="hmt-claim-hero-points"><span>'.$t('Ücretsiz başvuru','Free application').'</span><span>'.$t('Yönetici doğrulaması','Administrator review').'</span><span>'.$t('Onay sonrası işletme yönetimi','Manage your listing after approval').'</span></div></header>';
            $out .= '<div class="hmt-claim-intro"><div class="hmt-claim-step"><b>01</b><span>'.$t('Yetkini belirt','Describe your authority').'</span></div><div class="hmt-claim-step"><b>02</b><span>'.$t('İletişim bilgini doğrula','Verify your contact details').'</span></div><div class="hmt-claim-step"><b>03</b><span>'.$t('Yönetici incelemesini bekle','Wait for administrator review').'</span></div></div>';
            if (!$selecting) { $out .= '<p class="hmt-claim-notice" role="alert">'.$t('Seçilen işletme kaydı bulunamadı veya yayında değil. Rehberden işletmeni yeniden seçebilirsin.','The selected business listing was not found or is not published. You can select your business again from the directory.').'</p>'; }
            $out .= '<section class="hmt-claim-panel"><h3>'.$t($selecting ? 'Başlamak için işletmeni seç' : 'İşletme rehberine dön', $selecting ? 'Start by selecting your business' : 'Back to the business directory').'</h3><p>'.$t('Rehberdeki tüm illerdeki işletmeler aynı sahiplenme akışını kullanır.','Businesses in all cities use the same claim flow.').'</p><a class="hmt-claim-btn" href="'.esc_url($directory).'">'.$t('İşletme Rehberine Git','Go to the Business Directory').'</a></section></div>';
            return $out;
        }
        $name = get_the_title($id);
        $out = '<div class="hmt-claim-form"><header class="hmt-claim-hero"><span class="hmt-claim-eyebrow">HELLO MY TÜRKİYE / '.$t('İŞLETME YETKİSİ','BUSINESS ACCESS').'</span><h1>'.$t('İşletmeni Sahiplen','Claim Your Business').'</h1><p>'.$t('Rehberimizde yer alan işletmenin sahibi veya yetkili temsilcisiysen, işletme yönetim yetkisi için ücretsiz ve güvenli bir başvuru yapabilirsin. Başvurular yönetici tarafından incelenir.','If you own or are authorized to represent a business in our directory, submit a free and secure request for management access. Every request is reviewed by an administrator.').'</p><div class="hmt-claim-hero-points"><span>'.$t('Ücretsiz başvuru','Free application').'</span><span>'.$t('Yönetici doğrulaması','Administrator review').'</span><span>'.$t('Onay sonrası işletme yönetimi','Manage your listing after approval').'</span></div></header>';
        $out .= '<section class="hmt-claim-business" aria-label="'.esc_attr(self::text($lang,'Sahiplenilecek işletme','Business to claim')).'"><div><span class="hmt-claim-kicker">'.$t('BAŞVURU YAPILAN İŞLETME','BUSINESS LISTING').'</span><h2>'.esc_html($name).'</h2><p>'.$t('Bu başvuru yalnızca seçtiğin işletmenin yönetim yetkisi içindir.','This request applies only to management access for the selected business.').'</p></div><span class="hmt-claim-record">'.$t('Kayıt #','Listing #').esc_html((string)$id).'</span></section>';
        $out .= '<div class="hmt-claim-intro"><div class="hmt-claim-step"><b>01</b><span>'.$t('Yetkini belirt','Describe your authority').'</span></div><div class="hmt-claim-step"><b>02</b><span>'.$t('İletişim bilgini doğrula','Verify your contact details').'</span></div><div class="hmt-claim-step"><b>03</b><span>'.$t('Yönetici incelemesini bekle','Wait for administrator review').'</span></div></div>';
        if (self::verified_user($id)) { return $out.'<p class="hmt-claim-success" role="status">'.$t('Bu işletmenin sahibi zaten doğrulanmış.','The owner of this business has already been verified.').'</p></div>'; }
        if (isset($_GET['durum']) && $_GET['durum'] === 'gonderildi' && is_user_logged_in() && self::my_pending($id, get_current_user_id())) { return $out.'<p class="hmt-claim-success" role="status">'.$t('Başvurun alındı. İnceleme sonucunu kayıtlı e-posta adresine bildireceğiz.','Your application has been received. We will notify you by email after review.').'</p></div>'; }
        if (!is_user_logged_in()) {
            $login = add_query_arg('redirect_to', self::page_url($id, $lang), self::site_page_url('sign-in-2', $lang, '/sign-in-2/'));
            $directory = self::site_page_url('tum-listelemeler', $lang, '/tum-listelemeler/');
            return $out.'<section class="hmt-claim-panel"><h3>'.$t('Başvurmak için hesabına giriş yap','Sign in to submit an application').'</h3><p>'.$t('Başvurular yalnızca oturum açmış hesaplardan alınır.','Applications are accepted from signed-in accounts only.').'</p><a class="hmt-claim-btn" href="'.esc_url($login).'">'.$t('Giriş Yap / Üye Ol','Sign In / Register').'</a></section><p class="hmt-claim-page-links"><a href="'.esc_url($directory).'">'.$t('İşletme Rehberi','Business Directory').'</a></p></div>';
        }
        if (self::my_pending($id, get_current_user_id())) { return $out.'<p class="hmt-claim-notice" role="status">'.$t('Bu işletme için başvurun inceleniyor. Yeniden başvurmana gerek yok.','Your application for this business is under review. You do not need to apply again.').'</p></div>'; }
        if (self::pending_for_listing($id)) { return $out.'<p class="hmt-claim-notice" role="status">'.$t('Bu işletme için bir sahiplenme başvurusu inceleniyor. İnceleme tamamlandıktan sonra yeniden başvurabilirsin.','A claim for this business is under review. You can apply again after the review is complete.').'</p></div>'; }
        $user = wp_get_current_user();
        $out .= '<section class="hmt-claim-panel" aria-labelledby="hmt-claim-fields-title"><div class="hmt-claim-form-heading"><span class="hmt-claim-kicker">'.$t('GÜVENLİ BAŞVURU','SECURE APPLICATION').'</span><h3 id="hmt-claim-fields-title">'.$t('Sahiplik doğrulama bilgileri','Ownership verification details').'</h3><p>'.$t('İşletmeyle ilişkin hakkında doğru bilgi ver. Gerekirse yöneticimiz ek belge isteyebilir.','Provide accurate information about your relationship to the business. An administrator may request supporting documents.').'</p></div><div class="hmt-claim-account"><span>'.$t('BAŞVURAN HESAP','APPLICANT ACCOUNT').'</span><strong>'.esc_html($user->display_name).'</strong><span class="hmt-claim-email">'.esc_html($user->user_email).'</span></div>';
        $out .= '<form class="hmt-claim-fields" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_claim_submit"><input type="hidden" name="listing_id" value="'.esc_attr($id).'"><input type="hidden" name="claim_language" value="'.esc_attr($lang).'">'.wp_nonce_field('hmt_claim_submit_'.$id,'hmt_claim_nonce',true,false);
        $out .= '<div class="hmt-claim-field"><label for="hmt-claim-relation">'.$t('İşletmeyle ilişkin','Your relationship to the business').' <span aria-hidden="true">*</span></label><select id="hmt-claim-relation" name="relation" required><option value="">'.$t('İlişkini seç','Select your relationship').'</option><option value="owner">'.$t('İşletme sahibi','Business owner').'</option><option value="authorized">'.$t('Yetkili temsilci','Authorized representative').'</option><option value="manager">'.$t('İşletme yöneticisi','Business manager').'</option></select></div>';
        $out .= '<div class="hmt-claim-field"><label for="hmt-claim-phone">'.$t('Doğrulama için telefon numaran','Phone number for verification').' <span aria-hidden="true">*</span></label><input id="hmt-claim-phone" name="phone" type="tel" maxlength="30" required autocomplete="tel" inputmode="tel" placeholder="'.esc_attr(self::text($lang,'05xx xxx xx xx','+90 5xx xxx xx xx')).'"><small>'.$t('Gerektiğinde yalnızca yetki kontrolü amacıyla aranabilirsin.','We may call you only when needed to verify your authority.').'</small></div>';
        $out .= '<div class="hmt-claim-field hmt-claim-field--wide"><label for="hmt-claim-evidence">'.$t('İşletme adına başvurma yetkini açıkla','Explain your authority to apply for this business').' <span aria-hidden="true">*</span></label><textarea id="hmt-claim-evidence" name="evidence" required minlength="20" maxlength="1500" rows="5" placeholder="'.esc_attr(self::text($lang,'İşletmeyle ilişkin, görevin ve yetkinin nasıl doğrulanabileceği hakkında kısa bilgi ver.','Briefly describe your relationship, role, and how your authority can be verified.')).'"></textarea><small>'.$t('En az 20 karakter. Bu açıklama herkese açık işletme kartında gösterilmez.','At least 20 characters. This explanation is not shown on the public listing.').'</small></div><label class="hmt-claim-consent"><input name="declaration" type="checkbox" value="1" required><span>'.$t('Bu işletme adına başvurmaya yetkili olduğumu ve paylaştığım bilgilerin doğru olduğunu kabul ediyorum.','I confirm that I am authorized to apply for this business and that the information I provided is accurate.').' <b>*</b></span></label><div class="hmt-claim-actions"><p class="hmt-claim-help">'.$t('Başvuru bilgileri herkese açık kartlarda görünmez. İşletme sahipliği, yönetici onayı olmadan değiştirilmez.','Application details are not public. Business ownership is never changed without administrator approval.').'</p><button class="hmt-claim-btn" type="submit">'.$t('Sahiplenme Başvurusunu Gönder','Submit Claim Application').'</button></div></form></section></div>';
        return $out;
    }
    public static function submit() {
        if (!self::is_test_site()) { wp_die('Test sitesi dışında çalışmaz.', '', 403); }
        if (!is_user_logged_in()) { auth_redirect(); exit; }
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
        $lang=isset($_POST['claim_language'])?sanitize_key(wp_unslash($_POST['claim_language'])):'tr';
        $lang=$lang==='en'?'en':'tr';
        $id=isset($_POST['listing_id'])?absint($_POST['listing_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if (!self::is_eligible($id) || !wp_verify_nonce($nonce,'hmt_claim_submit_'.$id)) { wp_die(self::text($lang,'Doğrulama başarısız.','Verification failed.'), '', 403); }
        if (self::verified_user($id) || self::pending_for_listing($id)) { wp_die(self::text($lang,'İşletme sahipliği zaten doğrulanmış veya incelemede.','Business ownership is already verified or under review.'), '', 409); }
        $uid=get_current_user_id();
        $relation=isset($_POST['relation'])?sanitize_key(wp_unslash($_POST['relation'])):'';
        $phone=isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'';
        $evidence=isset($_POST['evidence'])?sanitize_textarea_field(wp_unslash($_POST['evidence'])):'';
        if (!in_array($relation,array('owner','authorized','manager'),true) || strlen(preg_replace('/\D/','',$phone))<7 || strlen($phone)>30 || strlen($evidence)<20 || strlen($evidence)>1500 || empty($_POST['declaration'])) {
            wp_die(self::text($lang,'Lütfen geçerli ilişki, telefon, açıklama ve yetki beyanı sağlayın.','Please provide a valid relationship, phone number, explanation, and authorization declaration.'), '', 422);
        }
        // Basic anti-spam cap per registered user; no public/unverified automation allowed.
        $rate=(array)get_user_meta($uid, '_hmt_claim_submission_times', true);
        $now=time();
        $rate=array_values(array_filter(array_map('intval',$rate),static function($ts)use($now){return $ts>($now-86400)&&$ts<=$now;}));
        if (count($rate)>=5) { wp_die(self::text($lang,'Günlük başvuru sınırına ulaşıldı.','Daily application limit reached.'), '', 429); }
        $claim=wp_insert_post(array('post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Sahiplenme talebi – '.get_the_title($id).' – '.current_time('mysql')),true);
        if (is_wp_error($claim) || !$claim) { wp_die(self::text($lang,'Başvuru kaydedilemedi.','The application could not be saved.'), '', 500); }
        foreach (array('_hmt_claim_listing_id'=>$id,'_hmt_claim_user_id'=>$uid,'_hmt_claim_status'=>'pending','_hmt_claim_relation'=>$relation,'_hmt_claim_phone'=>$phone,'_hmt_claim_evidence'=>$evidence) as $key=>$value) {
            update_post_meta($claim,$key,$value);
        }
        if (!add_post_meta($id, '_hmt_claim_pending_request_id', (int)$claim, true)) {
            wp_delete_post($claim, true);
            wp_die(self::text($lang,'Bu işletmenin sahiplenme başvurusu zaten inceleniyor.','A claim application for this business is already under review.'), '', 409);
        }
        $rate[]=$now;
        update_user_meta($uid, '_hmt_claim_submission_times', $rate);
        $admin_url=admin_url('edit.php?post_type=at_biz_dir&page=hmt-ownership-claims');
        wp_mail(get_option('admin_email'),'HMT: Yeni işletme sahiplenme başvurusu #'.$claim,"İşletme: ".get_the_title($id)."\nBaşvuru ID: ".$claim."\nİnceleme: ".$admin_url);
        $user=get_userdata($uid);
        if ($user && is_email($user->user_email)) {
            $subject=self::text($lang,'HMT: İşletme sahiplenme başvurunuz alındı','HMT: Your business claim application was received');
            $message=self::text($lang,get_the_title($id)." için başvurunuz alındı. İnceleme sonrasında bilgilendirileceksiniz.",'Your application for '.get_the_title($id).' has been received. We will notify you after it has been reviewed.');
            wp_mail($user->user_email,$subject,$message);
        }
        wp_safe_redirect(add_query_arg('durum','gonderildi',self::page_url($id,$lang))); exit;
    }
    public static function register_admin() {
        add_submenu_page('edit.php?post_type=at_biz_dir','HMT İşletme Sahiplenme','HMT Sahiplenme','manage_options','hmt-ownership-claims',array(__CLASS__,'admin_page'));
    }
    private static function admin_url() { return admin_url('edit.php?post_type=at_biz_dir&page=hmt-ownership-claims'); }
    public static function admin_page() {
        if (!current_user_can('manage_options')) { wp_die('Bu işlem için yetki gerekiyor.', '', 403); }
        $claims=get_posts(array('post_type'=>self::CPT,'post_status'=>'private','numberposts'=>200,'orderby'=>'date','order'=>'DESC'));
        echo '<div class="wrap"><h1>İşletme Sahiplenme Talepleri</h1><p>Ücretsiz sahiplenme. Sahipliği kanıtlayan bilgi ve gerçek işletme yetkisi doğrulanmadan kesinlikle onaylamayın. Sponsor hakları ve ödemeler bu işlemden bağımsızdır.</p><p><a href="'.esc_url(self::page_url()).'" target="_blank" rel="noopener">Başvuru sayfasını aç</a></p>';
        if (isset($_GET['hmt_result'])) { echo '<div class="notice notice-success"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['hmt_result']))).'</p></div>'; }
        if (!$claims) { echo '<p>Henüz başvuru yok.</p></div>'; return; }
        foreach ($claims as $claim) {
            $claim_id=(int)$claim->ID;
            $listing_id=(int)get_post_meta($claim_id,'_hmt_claim_listing_id',true);
            $uid=(int)get_post_meta($claim_id,'_hmt_claim_user_id',true);
            $status=(string)get_post_meta($claim_id,'_hmt_claim_status',true);
            $user=get_userdata($uid);
            $name=$user?$user->display_name:'Kullanıcı bulunamadı';
            $email=$user?$user->user_email:'';
            $relation=(string)get_post_meta($claim_id,'_hmt_claim_relation',true);
            $phone=(string)get_post_meta($claim_id,'_hmt_claim_phone',true);
            $evidence=(string)get_post_meta($claim_id,'_hmt_claim_evidence',true);
            echo '<div style="max-width:900px;background:#fff;border:1px solid #ccd0d4;padding:14px;margin:14px 0;border-radius:6px">';
            echo '<h2>#'.esc_html($claim_id).' · '.esc_html(get_the_title($listing_id)).' <small>['.esc_html($status).']</small></h2>';
            echo '<p><b>Başvuran:</b> '.esc_html($name).' ('.esc_html($email).') · <b>İlişkisi:</b> '.esc_html($relation).'</p>';
            echo '<p><b>Telefon:</b> '.esc_html($phone).'</p><p><b>Yetki açıklaması:</b> '.nl2br(esc_html($evidence)).'</p>';
            if (self::is_eligible($listing_id)) { echo '<p><a href="'.esc_url(get_permalink($listing_id)).'" target="_blank" rel="noopener">İşletme kaydını aç</a></p>'; }
            if ($status==='pending') {
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="border-top:1px solid #eee;padding-top:12px">';
                echo '<input type="hidden" name="action" value="hmt_claim_decide"><input type="hidden" name="claim_id" value="'.esc_attr($claim_id).'">';
                wp_nonce_field('hmt_claim_decide_'.$claim_id,'hmt_claim_nonce');
                echo '<label><input type="checkbox" name="verified_by_admin" value="1"> İşletme sahibini/yetkili kişiyi bağımsız kanaldan doğruladım (onay için zorunlu).</label><br>';
                echo '<label>Yönetici notu <input type="text" name="admin_note" maxlength="500" style="width:90%" placeholder="Doğrulama yöntemi veya ret nedeni"></label><br>';
                echo '<button type="submit" class="button button-primary" name="decision" value="approve">Sahipliği Onayla ve İşletmeyi Devret</button> ';
                echo '<button type="submit" class="button" name="decision" value="decline">Reddet</button>';
                echo '</form>';
            } else {
                echo '<p>Karar: '.esc_html($status).' · '.esc_html((string)get_post_meta($claim_id,'_hmt_claim_reviewed_at',true)).'</p>';
                if ($status==='approved' && self::verified_user($listing_id)===$uid && (int)get_post_meta($listing_id,'_hmt_claim_approved_claim_id',true)===$claim_id) {
                    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="border-top:1px solid #eee;padding-top:10px">';
                    echo '<input type="hidden" name="action" value="hmt_claim_revoke"><input type="hidden" name="claim_id" value="'.esc_attr($claim_id).'">';
                    wp_nonce_field('hmt_claim_revoke_'.$claim_id,'hmt_claim_nonce');
                    echo '<label><input type="checkbox" name="revoke_confirm" value="1" required> Yanlış onayı geri almayı ve yönetim yetkisini önceki hesaba devretmeyi onaylıyorum.</label><br>';
                    echo '<button type="submit" class="button">Sahipliği Geri Al</button></form>';
                }
            }
            echo '</div>';
        }
        echo '</div>';
    }
    public static function decide() {
        if (!self::is_test_site() || !current_user_can('manage_options')) { wp_die('Yetki yok.', '', 403); }
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
        $claim_id=isset($_POST['claim_id'])?absint($_POST['claim_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if (!$claim_id || !wp_verify_nonce($nonce,'hmt_claim_decide_'.$claim_id) || get_post_type($claim_id)!==self::CPT) { wp_die('Talep doğrulanamadı.', '', 403); }
        if (get_post_meta($claim_id,'_hmt_claim_status',true)!=='pending') { wp_die('Bu başvuru zaten sonuçlandırılmış.', '', 409); }
        $decision=isset($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
        if (!in_array($decision,array('approve','decline'),true)) { wp_die('Karar geçersiz.', '', 422); }
        $listing_id=(int)get_post_meta($claim_id,'_hmt_claim_listing_id',true);
        $uid=(int)get_post_meta($claim_id,'_hmt_claim_user_id',true);
        $user=get_userdata($uid);
        if (!self::is_eligible($listing_id) || !$user) { wp_die('İşletme veya başvuran hesap bulunamadı.', '', 404); }
        if (self::pending_for_listing($listing_id)!==$claim_id) { wp_die('Bu kayıt için etkin bekleyen talep başka bir kayıttır.', '', 409); }
        $note=isset($_POST['admin_note'])?substr(sanitize_text_field(wp_unslash($_POST['admin_note'])),0,500):'';
        if ($decision==='approve') {
            if (empty($_POST['verified_by_admin'])) { wp_die('Bağımsız doğrulama yapılmadan sahiplik devredilemez.', '', 422); }
            $verified=self::verified_user($listing_id);
            if ($verified && $verified!==$uid) { wp_die('İşletmenin doğrulanmış başka bir sahibi var.', '', 409); }
            if (!$verified) {
                $old_author=(int)get_post_field('post_author',$listing_id);
                $result=wp_update_post(array('ID'=>$listing_id,'post_author'=>$uid),true);
                if (is_wp_error($result) || !$result) { wp_die('İşletme yetkisi devredilemedi.', '', 500); }
                update_post_meta($listing_id,self::META_ORIGINAL_AUTHOR,$old_author);
                update_post_meta($listing_id,self::META_VERIFIED,$uid);
                update_post_meta($listing_id,self::META_VERIFIED_AT,current_time('mysql',true));
                update_post_meta($listing_id,'_hmt_claim_approved_claim_id',$claim_id);
            }
            $new_status='approved';
        } else { $new_status='declined'; }
        update_post_meta($claim_id,'_hmt_claim_status',$new_status);
        delete_post_meta($listing_id, '_hmt_claim_pending_request_id', $claim_id);
        update_post_meta($claim_id,'_hmt_claim_reviewed_by',get_current_user_id());
        update_post_meta($claim_id,'_hmt_claim_reviewed_at',current_time('mysql',true));
        update_post_meta($claim_id,'_hmt_claim_admin_note',$note);
        $label=$new_status==='approved'?'onaylandı':'reddedildi';
        if (is_email($user->user_email)) {
            wp_mail($user->user_email,'HMT: İşletme sahiplenme talebiniz '.$label, get_the_title($listing_id).' için sahiplenme başvurunuz '.$label.'.'.($new_status==='approved'?"\nİşletme kaydınızı Directorist kullanıcı panelinden yönetebilirsiniz.":''));
        }
        wp_safe_redirect(add_query_arg('hmt_result','Başvuru #'.$claim_id.' '.$label,self::admin_url())); exit;
    }
    public static function revoke() {
        if (!self::is_test_site() || !current_user_can('manage_options')) { wp_die('Yetki yok.', '', 403); }
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
        $claim_id=isset($_POST['claim_id'])?absint($_POST['claim_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if (!$claim_id || !wp_verify_nonce($nonce,'hmt_claim_revoke_'.$claim_id) || empty($_POST['revoke_confirm'])) { wp_die('Geri alma doğrulanamadı.', '', 403); }
        if (get_post_type($claim_id)!==self::CPT || get_post_meta($claim_id,'_hmt_claim_status',true)!=='approved') { wp_die('Geçerli, onaylı bir sahiplenme başvurusu bulunamadı.', '', 409); }
        $listing_id=(int)get_post_meta($claim_id,'_hmt_claim_listing_id',true);
        $uid=(int)get_post_meta($claim_id,'_hmt_claim_user_id',true);
        $previous=(int)get_post_meta($listing_id,self::META_ORIGINAL_AUTHOR,true);
        if (!self::is_eligible($listing_id) || !$previous || !get_userdata($previous)
            || self::verified_user($listing_id)!==$uid
            || (int)get_post_meta($listing_id,'_hmt_claim_approved_claim_id',true)!==$claim_id) {
            wp_die('İşletme yetkisi güvenle geri alınamadı; kayıtları yönetici incelemeli.', '', 409);
        }
        $result=wp_update_post(array('ID'=>$listing_id,'post_author'=>$previous),true);
        if (is_wp_error($result) || !$result) { wp_die('Önceki hesaba devretme başarısız.', '', 500); }
        delete_post_meta($listing_id,self::META_VERIFIED);
        delete_post_meta($listing_id,self::META_VERIFIED_AT);
        delete_post_meta($listing_id,'_hmt_claim_approved_claim_id');
        update_post_meta($claim_id,'_hmt_claim_status','revoked');
        update_post_meta($claim_id,'_hmt_claim_revoked_by',get_current_user_id());
        update_post_meta($claim_id,'_hmt_claim_revoked_at',current_time('mysql',true));
        $user=get_userdata($uid);
        if ($user && is_email($user->user_email)) {
            wp_mail($user->user_email,'HMT: İşletme sahiplenme onayı geri alındı',get_the_title($listing_id).' kaydı için sahiplenme yetkisi yönetici tarafından geri alındı.');
        }
        wp_safe_redirect(add_query_arg('hmt_result','Sahiplik geri alındı: #'.$claim_id,self::admin_url())); exit;
    }
    public static function styles() {
        if (!self::is_test_site() || is_admin()) { return; }
        echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap" rel="stylesheet">';
        echo '<style id="hmt-claim-detail-styles">.hmt-claim-detail{border:1px solid #ded6c9;border-radius:6px;padding:18px;margin:20px 0}.hmt-claim-detail .hmtfood__claim{display:inline-block}.hmt-claim-verified{color:#25743d!important;font-weight:700}</style>';
        if (!is_page(self::PAGE_SLUG) && (int)get_queried_object_id() !== (int)get_option('hmt_claim_page_id') && !(function_exists('pll_get_post') && (int)pll_get_post((int)get_option('hmt_claim_page_id'), 'en') === (int)get_queried_object_id())) { return; }
        echo <<<'HMT_CLAIM_CSS'
<style id="hmt-claim-bilingual-v1">
.hmt-claim-form{--hmtc-cream:#FFF8F4;--hmtc-paper:#fffdfb;--hmtc-wine:#A3263A;--hmtc-ink:#251d1d;--hmtc-border:#eadbd6;--hmtc-muted:#665657;box-sizing:border-box;width:min(1100px,100%);margin:10px auto 48px;padding:0;color:var(--hmtc-ink);font-family:'Tienne',serif;overflow-wrap:anywhere}
.hmt-claim-form *,.hmt-claim-form *:before,.hmt-claim-form *:after{box-sizing:border-box}
.hmt-claim-hero{padding:clamp(24px,5vw,56px);background:linear-gradient(115deg,#231c1e,#49232c 65%,#681c2a);border-left:6px solid var(--hmtc-wine);border-radius:6px;color:#fff8f4}
.hmt-claim-eyebrow{display:block;font:700 12px/1.5 'Tienne',serif;letter-spacing:.12em;color:#f2d8d5;margin-bottom:16px}
.hmt-claim-hero h1,.hmt-claim-business h2,.hmt-claim-panel h3{font-family:'Tienne',serif;font-weight:700}
.hmt-claim-hero h1{font-size:clamp(30px,5vw,52px);line-height:1.15;color:#fff8f4;margin:0 0 15px}.hmt-claim-hero p{max-width:740px;font-size:16px;line-height:1.75;color:#fff8f4;margin:0}
.hmt-claim-hero-points{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}.hmt-claim-hero-points span{border:1px solid #e4cfc887;color:#fff8f4;padding:8px 13px;font-size:13px;font-weight:700;border-radius:4px}
.hmt-claim-business{display:flex;align-items:center;justify-content:space-between;gap:22px;background:var(--hmtc-cream);border:1px solid var(--hmtc-border);border-radius:5px;margin:18px 0;padding:22px clamp(16px,3vw,25px)}
.hmt-claim-kicker{display:block;color:var(--hmtc-wine);font-size:12px;font-weight:700;letter-spacing:.1em;margin-bottom:6px}.hmt-claim-business h2{font-size:clamp(24px,3vw,36px);line-height:1.2;color:var(--hmtc-ink);margin:4px 0 7px}.hmt-claim-business p{color:var(--hmtc-muted);margin:0;line-height:1.6}
.hmt-claim-record{flex:0 0 auto;background:#f0e5e0;color:#55433e;padding:8px 12px;border-radius:4px;font-size:12px;font-weight:700}.hmt-claim-intro{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:15px 0 23px}
.hmt-claim-step{display:flex;gap:12px;align-items:center;min-width:0;border:1px solid var(--hmtc-border);background:#fffdfb;padding:15px;border-radius:5px;font-size:14px;font-weight:700}.hmt-claim-step b{font:700 24px/1 'Tienne',serif;color:var(--hmtc-wine)}
.hmt-claim-panel{padding:clamp(18px,3vw,34px);background:#fffdfb;border:1px solid var(--hmtc-border);border-radius:6px}.hmt-claim-panel h3{font-size:clamp(22px,3vw,32px);line-height:1.25;color:var(--hmtc-ink);margin:0 0 8px}.hmt-claim-form-heading p{margin:0 0 20px;color:var(--hmtc-muted);line-height:1.7}
.hmt-claim-account{display:flex;align-items:center;flex-wrap:wrap;gap:9px 16px;background:#f3eae5;border-left:4px solid var(--hmtc-wine);border-radius:3px;padding:14px 16px;margin-bottom:22px}.hmt-claim-account>span:first-child{font-size:11px;color:var(--hmtc-wine);font-weight:700;letter-spacing:.08em}.hmt-claim-account strong{font-size:15px;color:var(--hmtc-ink)}.hmt-claim-email{color:#51433d;font-size:14px;overflow-wrap:anywhere}
.hmt-claim-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.hmt-claim-field{min-width:0}.hmt-claim-field--wide,.hmt-claim-consent,.hmt-claim-actions{grid-column:1/-1}.hmt-claim-field label{display:block;color:var(--hmtc-ink);font-weight:700;font-size:14px;margin:0 0 7px}.hmt-claim-field label span,.hmt-claim-consent b{color:var(--hmtc-wine)}
.hmt-claim-field :is(select,input[type=tel],textarea){width:100%;max-width:100%;min-height:48px;border:1px solid #d9c9c4!important;border-radius:4px;background:#fff!important;color:var(--hmtc-ink)!important;padding:12px;font:400 14px/1.5 'Tienne',serif;box-shadow:none;margin:0}.hmt-claim-field textarea{min-height:145px;resize:vertical}.hmt-claim-field :is(select,input,textarea):focus-visible{outline:2px solid var(--hmtc-wine);outline-offset:2px}.hmt-claim-field small{display:block;color:var(--hmtc-muted);font-size:12px;line-height:1.55;margin-top:7px}
.hmt-claim-consent{display:flex;gap:11px;align-items:flex-start;background:#f6eeea;border:1px solid var(--hmtc-border);border-radius:4px;padding:15px;line-height:1.65;font-size:13px;color:#3c302c;margin:0;cursor:pointer}.hmt-claim-consent input[type=checkbox]{flex:0 0 auto;margin:4px 0 0;width:18px;height:18px;accent-color:var(--hmtc-wine)}
.hmt-claim-actions{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-top:4px}.hmt-claim-help{flex:1;max-width:600px;margin:0;color:var(--hmtc-muted);font-size:12px;line-height:1.65}.hmt-claim-btn{display:inline-flex;align-items:center;justify-content:center;max-width:100%;background:var(--hmtc-wine)!important;color:#fff!important;border:1px solid var(--hmtc-wine)!important;border-radius:4px;text-decoration:none!important;min-height:48px;padding:12px 18px;font:700 14px/1.4 'Tienne',serif;cursor:pointer}
.hmt-claim-btn:hover{background:#7d1d2c!important;color:#fff!important}.hmt-claim-btn:focus-visible{outline:3px solid #bd5964;outline-offset:3px}.hmt-claim-notice,.hmt-claim-success{padding:17px 20px;margin-top:20px;background:#f6eeea;border-left:4px solid var(--hmtc-wine);border-radius:4px;color:var(--hmtc-ink);line-height:1.7}.hmt-claim-page-links{margin:18px 0 0}.hmt-claim-page-links a{color:var(--hmtc-wine);font-weight:700}
@media(max-width:780px){.hmt-claim-intro,.hmt-claim-fields{grid-template-columns:1fr}.hmt-claim-business{align-items:flex-start;flex-direction:column}.hmt-claim-hero{padding:26px 20px}}
@media(max-width:390px){.hmt-claim-form{padding:0 2px}.hmt-claim-hero{padding:23px 16px}.hmt-claim-account{gap:8px}.hmt-claim-btn{width:100%}.hmt-claim-actions{align-items:stretch}}
</style>
HMT_CLAIM_CSS;
    }


}
// Keep compatibility with PHP 7.4; native str_contains exists only in PHP 8.
if (!function_exists('str_contains_compat')) {
    function str_contains_compat($haystack,$needle) { return strpos((string)$haystack,(string)$needle)!==false; }
}
register_activation_hook(__FILE__, array('HMT_Listing_Claims_100','activate'));
add_action('plugins_loaded', array('HMT_Listing_Claims_100','boot'), 20);

// Future 81-province templates share the translated claim-page resolver.
if (!function_exists('hmt_claim_link_for_listing')) {
    function hmt_claim_link_for_listing($listing_id, $language = 'tr') {
        $id = (int)$listing_id; $lang = $language === 'en' ? 'en' : 'tr';
        if ($id <= 0 || get_post_type($id) !== 'at_biz_dir' || get_post_status($id) !== 'publish') { return ''; }
        if ((int)get_post_meta($id, '_hmt_claim_verified_user_id', true) > 0) {
            return '<span class="hmt-claim-verified">'.esc_html($lang === 'en' ? 'Verified business owner' : 'İşletme sahibi doğrulandı').'</span>';
        }
        $url = HMT_Listing_Claims_100::page_url($id, $lang);
        return '<a class="hmtfood__claim" href="'.esc_url($url).'">'.esc_html($lang === 'en' ? 'Claim this business' : 'İşletmeni Sahiplen').' &rarr;</a>';
    }
}
