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
    private static function page_url($listing_id = 0) {
        $id = (int) get_option('hmt_claim_page_id');
        $url = $id ? get_permalink($id) : home_url('/'.self::PAGE_SLUG.'/');
        return $listing_id ? add_query_arg('listing_id', (int)$listing_id, $url) : $url;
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
        if (!self::is_eligible($listing_id)) { return ''; }
        if (self::verified_user($listing_id)) {
            return '<span class="hmtfood__claim hmt-claim-verified" aria-label="İşletme sahipliği doğrulandı">'.
                esc_html($lang === 'en' ? 'Verified business owner' : 'İşletme sahibi doğrulandı').'</span>';
        }
        $url = self::page_url($listing_id);
        return '<a class="hmtfood__claim" href="'.esc_url($url).'">'.
            esc_html($lang === 'en' ? 'Claim this business' : 'İşletmeni Sahiplen').' &rarr;</a>';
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

    private static function english_catalog_pilot($page_id) {
        $topic = $_GET['hmt_konu'] ?? null;
        if ($page_id !== 6985 || !is_string($topic)
            || !in_array(wp_unslash($topic), array('hearing_aids', 'restaurants'), true)
            || !is_main_query() || !in_the_loop() || is_preview() || is_feed() || is_embed()
            || isset($_GET['hmt_dir_preview']) || !self::is_test_site()
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
            return false;
        }
        $base = HMT_Central_Core::staging_base_path();
        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return $path === $base . '/en/cities/zonguldak/'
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
            $link = self::link_markup($listing_id);
            if ($link === '') { return $content; }
            $note = self::verified_user($listing_id)
                ? 'Bu işletmenin sahipliği doğrulanmıştır.'
                : 'Bu rehber kaydı henüz gerçek işletme sahibi tarafından doğrulanmamıştır. Sahiplenme ücretsizdir ve yönetici onayına tabidir.';
            return $content.'<section class="hmt-claim-detail" aria-label="İşletme sahipliği"><strong>İşletme sahipliği</strong><p>'.esc_html($note).'</p>'.$link.'</section>';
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
        $id = isset($_GET['listing_id']) ? absint($_GET['listing_id']) : 0;
        if (!self::is_eligible($id)) {
            return '<div class="hmt-claim-form hmt-claim-form--error"><p>Geçerli bir işletme kaydı seçilmedi. Başvuru için işletmenin detay sayfasındaki “İşletmeni Sahiplen” bağlantısını kullanın.</p></div>';
        }
        $name = get_the_title($id);
        $out = '<div class="hmt-claim-form hmt-claim-zonguldak">';
        $out .= '<header class="hmt-claim-hero"><span class="hmt-claim-eyebrow">HELLO MY TÜRKİYE / İŞLETME YETKİSİ</span>';
        $out .= '<h1>İşletmeni Sahiplen</h1><p>Rehberde yer alan işletmenin yetkili sahibiysen, yönetim hakkı için güvenli bir başvuru yapabilirsin. Başvurular yönetici tarafından incelenir.</p>';
        $out .= '<div class="hmt-claim-hero-points"><span>Ücretsiz başvuru</span><span>Yönetici doğrulaması</span><span>Onay sonrası işletme yönetimi</span></div></header>';
        $out .= '<section class="hmt-claim-business" aria-label="Sahiplenilecek işletme"><div><span class="hmt-claim-kicker">BAŞVURU YAPILAN İŞLETME</span><h2>'.esc_html($name).'</h2><p>Bu başvuru yalnızca seçtiğin işletmenin yönetim yetkisi içindir.</p></div><span class="hmt-claim-record">Kayıt #'.esc_html((string)$id).'</span></section>';
        $out .= '<div class="hmt-claim-intro"><div class="hmt-claim-step"><b>01</b><span>Yetkini belirt</span></div><div class="hmt-claim-step"><b>02</b><span>İletişim bilgini doğrula</span></div><div class="hmt-claim-step"><b>03</b><span>Yönetici incelemesini bekle</span></div></div>';
        if (self::verified_user($id)) {
            return $out.'<p class="hmt-claim-success" role="status">Bu işletmenin sahibi zaten doğrulanmış.</p></div>';
        }
        if (isset($_GET['durum']) && $_GET['durum'] === 'gonderildi' && is_user_logged_in() && self::my_pending($id, get_current_user_id())) {
            return $out.'<p class="hmt-claim-success" role="status">Başvurun alındı. İnceleme sonucunu kayıtlı e-posta adresine bildireceğiz.</p></div>';
        }
        if (!is_user_logged_in()) {
            $login = add_query_arg('redirect_to', self::page_url($id), home_url('/sign-in-2/'));
            return $out.'<section class="hmt-claim-panel"><h3>Başvurmak için hesabına giriş yap</h3><p>İşletme yetkisini doğru kişiye aktarabilmemiz için başvurular oturum açmış hesaplardan alınır.</p><a class="hmt-claim-btn" href="'.esc_url($login).'">Giriş Yap / Üye Ol</a></section></div>';
        }
        if (self::my_pending($id, get_current_user_id())) {
            return $out.'<p class="hmt-claim-notice" role="status">Bu işletme için başvurun inceleniyor. Yeniden başvurmana gerek yok.</p></div>';
        }
        if (self::pending_for_listing($id)) {
            return $out.'<p class="hmt-claim-notice" role="status">Bu işletme için bir sahiplenme başvurusu inceleniyor. İnceleme tamamlandıktan sonra yeniden başvurabilirsin.</p></div>';
        }
        $user=wp_get_current_user();
        $out.='<section class="hmt-claim-panel" aria-labelledby="hmt-claim-fields-title">';
        $out.='<div class="hmt-claim-form-heading"><span class="hmt-claim-kicker">GÜVENLİ BAŞVURU</span><h3 id="hmt-claim-fields-title">Sahiplik doğrulama bilgileri</h3><p>İşletmeyle ilişkin hakkında doğru bilgi ver. Gerekirse yöneticimiz ek belge isteyebilir.</p></div>';
        $out.='<div class="hmt-claim-account"><span>BAŞVURAN HESAP</span><strong>'.esc_html($user->display_name).'</strong><span class="hmt-claim-email">'.esc_html($user->user_email).'</span></div>';
        $out.='<form class="hmt-claim-fields" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        $out.='<input type="hidden" name="action" value="hmt_claim_submit"><input type="hidden" name="listing_id" value="'.esc_attr($id).'">';
        $out.=wp_nonce_field('hmt_claim_submit_'.$id,'hmt_claim_nonce',true,false);
        $out.='<div class="hmt-claim-field"><label for="hmt-claim-relation">İşletmeyle ilişkin <span aria-hidden="true">*</span></label><select id="hmt-claim-relation" name="relation" required><option value="">İlişkini seç</option><option value="owner">İşletme sahibi</option><option value="authorized">Yetkili temsilci</option><option value="manager">İşletme yöneticisi</option></select></div>';
        $out.='<div class="hmt-claim-field"><label for="hmt-claim-phone">Doğrulama için telefon numaran <span aria-hidden="true">*</span></label><input id="hmt-claim-phone" name="phone" type="tel" maxlength="30" required autocomplete="tel" inputmode="tel" placeholder="05xx xxx xx xx"><small>Gerektiğinde yalnızca yetki kontrolü amacıyla aranabilirsin.</small></div>';
        $out.='<div class="hmt-claim-field hmt-claim-field--wide"><label for="hmt-claim-evidence">İşletme adına başvurma yetkini açıkla <span aria-hidden="true">*</span></label><textarea id="hmt-claim-evidence" name="evidence" required minlength="20" maxlength="1500" rows="5" placeholder="İşletmeyle ilişkin, görevin ve yetkinin nasıl doğrulanabileceği hakkında kısa bilgi ver."></textarea><small>En az 20 karakter. Bu açıklama herkese açık işletme kartında gösterilmez.</small></div>';
        $out.='<label class="hmt-claim-consent"><input name="declaration" type="checkbox" value="1" required><span>Bu işletme adına başvurmaya yetkili olduğumu ve paylaştığım bilgilerin doğru olduğunu kabul ediyorum. <b>*</b></span></label>';
        $out.='<div class="hmt-claim-actions"><p class="hmt-claim-help">Başvuru bilgileri herkese açık kartlarda görünmez. İşletme sahipliği, yönetici onayı olmadan değiştirilmez.</p><button class="hmt-claim-btn" type="submit">Sahiplenme Başvurusunu Gönder</button></div>';
        $out.='</form></section></div>';
        return $out;
    }
    public static function submit() {
        if (!self::is_test_site()) { wp_die('Test sitesi dışında çalışmaz.', '', 403); }
        if (!is_user_logged_in()) { auth_redirect(); exit; }
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
        $id=isset($_POST['listing_id'])?absint($_POST['listing_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if (!self::is_eligible($id) || !wp_verify_nonce($nonce,'hmt_claim_submit_'.$id)) { wp_die('Doğrulama başarısız.', '', 403); }
        if (self::verified_user($id) || self::pending_for_listing($id)) { wp_die('İşletme sahipliği zaten doğrulanmış veya incelemede.', '', 409); }
        $uid=get_current_user_id();
        $relation=isset($_POST['relation'])?sanitize_key(wp_unslash($_POST['relation'])):'';
        $phone=isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'';
        $evidence=isset($_POST['evidence'])?sanitize_textarea_field(wp_unslash($_POST['evidence'])):'';
        if (!in_array($relation,array('owner','authorized','manager'),true) || strlen(preg_replace('/\D/','',$phone))<7 || strlen($phone)>30 || strlen($evidence)<20 || strlen($evidence)>1500 || empty($_POST['declaration'])) {
            wp_die('Lütfen geçerli ilişki, telefon, açıklama ve yetki beyanı sağlayın.', '', 422);
        }
        // Basic anti-spam cap per registered user; no public/unverified automation allowed.
        $rate=(array)get_user_meta($uid, '_hmt_claim_submission_times', true);
        $now=time();
        $rate=array_values(array_filter(array_map('intval',$rate),static function($ts)use($now){return $ts>($now-86400)&&$ts<=$now;}));
        if (count($rate)>=5) { wp_die('Günlük başvuru sınırına ulaşıldı.', '', 429); }
        $claim=wp_insert_post(array('post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Sahiplenme talebi – '.get_the_title($id).' – '.current_time('mysql')),true);
        if (is_wp_error($claim) || !$claim) { wp_die('Başvuru kaydedilemedi.', '', 500); }
        foreach (array('_hmt_claim_listing_id'=>$id,'_hmt_claim_user_id'=>$uid,'_hmt_claim_status'=>'pending','_hmt_claim_relation'=>$relation,'_hmt_claim_phone'=>$phone,'_hmt_claim_evidence'=>$evidence) as $key=>$value) {
            update_post_meta($claim,$key,$value);
        }
        if (!add_post_meta($id, '_hmt_claim_pending_request_id', (int)$claim, true)) {
            wp_delete_post($claim, true);
            wp_die('Bu işletmenin sahiplenme başvurusu zaten inceleniyor.', '', 409);
        }
        $rate[]=$now;
        update_user_meta($uid, '_hmt_claim_submission_times', $rate);
        $admin_url=admin_url('edit.php?post_type=at_biz_dir&page=hmt-ownership-claims');
        wp_mail(get_option('admin_email'),'HMT: Yeni işletme sahiplenme başvurusu #'.$claim,"İşletme: ".get_the_title($id)."\nBaşvuru ID: ".$claim."\nİnceleme: ".$admin_url);
        $user=get_userdata($uid);
        if ($user && is_email($user->user_email)) {
            wp_mail($user->user_email,'HMT: İşletme sahiplenme başvurunuz alındı',get_the_title($id)." için başvurunuz alındı. İnceleme sonrasında bilgilendirileceksiniz.");
        }
        wp_safe_redirect(add_query_arg('durum','gonderildi',self::page_url($id))); exit;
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
        // The minimal detail badge is unchanged; never restyle the province cards.
        echo '<style id="hmt-claim-detail-styles">.hmt-claim-detail{border:1px solid #ded6c9;border-radius:6px;padding:18px;margin:20px 0}.hmt-claim-detail .hmtfood__claim{display:inline-block}.hmt-claim-verified{color:#25743d!important;font-weight:700}</style>';
        // The new style is absolutely limited to the claim-application page.
        if (!is_page(self::PAGE_SLUG)) { return; }
        echo <<<'HMT_CLAIM_CSS'
<style id="hmt-claim-zonguldak-v11">
body.page-id-9229 {--hmtc-cream:#f7f3eb;--hmtc-paper:#fffaf2;--hmtc-wine:#a71724;--hmtc-ink:#201d1b;--hmtc-border:#e5ddd1;--hmtc-muted:#685a54}
body.page-id-9229 .site-content{background:var(--hmtc-cream)}
body.page-id-9229 .site-content .ast-container{max-width:1200px}
body.page-id-9229 .entry-header .entry-title{display:none}
body.page-id-9229 .hmt-claim-form{max-width:1100px;margin:10px auto 48px;padding:0;border:0;background:transparent;color:var(--hmtc-ink);border-radius:0}
body.page-id-9229 .hmt-claim-form *,body.page-id-9229 .hmt-claim-form *:before,body.page-id-9229 .hmt-claim-form *:after{box-sizing:border-box}
body.page-id-9229 .hmt-claim-hero{padding:clamp(26px,5vw,58px);background:linear-gradient(115deg,#231c1e,#49232c 65%,#681c2a);border-left:6px solid var(--hmtc-wine);border-radius:6px;color:#fffaf2}
body.page-id-9229 .hmt-claim-eyebrow{display:block;font-size:12px;font-weight:800;letter-spacing:.14em;color:#efcfcc;margin-bottom:16px}
body.page-id-9229 .hmt-claim-hero h1{font:600 clamp(33px,5vw,59px)/1.08 Georgia,serif;letter-spacing:-.03em;color:#fffaf2;margin:0 0 15px}
body.page-id-9229 .hmt-claim-hero p{max-width:700px;font-size:17px;line-height:1.75;color:#f6eae2;margin:0}
body.page-id-9229 .hmt-claim-hero-points{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}
body.page-id-9229 .hmt-claim-hero-points span{border:1px solid #e4cfc887;color:#fffaf2;padding:8px 13px;font-size:13px;font-weight:700;border-radius:4px}
body.page-id-9229 .hmt-claim-business{display:flex;align-items:center;justify-content:space-between;gap:22px;background:var(--hmtc-paper);border:1px solid var(--hmtc-border);border-radius:5px;margin:18px 0;padding:23px 25px}
body.page-id-9229 .hmt-claim-kicker{display:block;color:var(--hmtc-wine);font-size:12px;font-weight:800;letter-spacing:.12em;margin-bottom:6px}
body.page-id-9229 .hmt-claim-business h2{font:600 clamp(27px,3vw,39px)/1.18 Georgia,serif;color:var(--hmtc-ink);margin:4px 0 7px}
body.page-id-9229 .hmt-claim-business p{color:var(--hmtc-muted);margin:0;line-height:1.55}
body.page-id-9229 .hmt-claim-record{flex-shrink:0;background:#eee6db;color:#55433e;padding:8px 12px;border-radius:4px;font-size:12px;font-weight:800}
body.page-id-9229 .hmt-claim-intro{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:15px 0 23px}
body.page-id-9229 .hmt-claim-step{display:flex;gap:12px;align-items:center;border:1px solid var(--hmtc-border);background:#fffcf6;padding:16px;border-radius:5px;font-size:14px;font-weight:700}
body.page-id-9229 .hmt-claim-step b{font:600 26px Georgia,serif;color:var(--hmtc-wine)}
body.page-id-9229 .hmt-claim-panel{padding:clamp(20px,3vw,35px);background:var(--hmtc-paper);border:1px solid var(--hmtc-border);border-radius:6px}
body.page-id-9229 .hmt-claim-panel h3{font:600 clamp(25px,3vw,35px)/1.2 Georgia,serif;color:var(--hmtc-ink);margin:0 0 8px}
body.page-id-9229 .hmt-claim-form-heading p{margin:0 0 20px;color:var(--hmtc-muted);line-height:1.65}
body.page-id-9229 .hmt-claim-account{display:flex;align-items:center;flex-wrap:wrap;gap:9px 16px;background:#efe7da;border-left:4px solid var(--hmtc-wine);border-radius:3px;padding:15px 18px;margin-bottom:22px}
body.page-id-9229 .hmt-claim-account>span:first-child{font-size:11px;color:var(--hmtc-wine);font-weight:800;letter-spacing:.1em}
body.page-id-9229 .hmt-claim-account strong{font-size:15px;color:var(--hmtc-ink)}
body.page-id-9229 .hmt-claim-email{color:#51433d;font-size:14px;overflow-wrap:anywhere}
body.page-id-9229 .hmt-claim-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
body.page-id-9229 .hmt-claim-field{min-width:0}
body.page-id-9229 .hmt-claim-field--wide,body.page-id-9229 .hmt-claim-consent,body.page-id-9229 .hmt-claim-actions{grid-column:1/-1}
body.page-id-9229 .hmt-claim-field label{display:block;color:var(--hmtc-ink);font-weight:750;font-size:15px;margin:0 0 7px}
body.page-id-9229 .hmt-claim-field label span,body.page-id-9229 .hmt-claim-consent b{color:var(--hmtc-wine)}
body.page-id-9229 .hmt-claim-field :is(select,input[type=tel],textarea){width:100%;max-width:none;min-height:48px;border:1px solid #d9cdbd!important;border-radius:4px;background:#fffefa!important;color:var(--hmtc-ink)!important;padding:12px 14px;font:inherit;box-shadow:none;margin:0}
body.page-id-9229 .hmt-claim-field textarea{min-height:145px;resize:vertical}
body.page-id-9229 .hmt-claim-field :is(select,input,textarea):focus-visible{outline:2px solid var(--hmtc-wine);outline-offset:2px}
body.page-id-9229 .hmt-claim-field small{display:block;color:var(--hmtc-muted);font-size:12px;line-height:1.55;margin-top:7px}
body.page-id-9229 .hmt-claim-consent{display:flex;gap:11px;align-items:flex-start;background:#f0e9de;border:1px solid var(--hmtc-border);border-radius:4px;padding:17px;line-height:1.6;font-size:14px;color:#3c302c;font-weight:500;margin:0;cursor:pointer}
body.page-id-9229 .hmt-claim-consent input[type=checkbox]{flex:0 0 auto;margin:4px 0 0;width:18px;height:18px;accent-color:var(--hmtc-wine)}
body.page-id-9229 .hmt-claim-actions{display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;margin-top:4px}
body.page-id-9229 .hmt-claim-help{flex:1;max-width:600px;margin:0;color:var(--hmtc-muted);font-size:13px;line-height:1.6;opacity:1}
body.page-id-9229 .hmt-claim-btn{display:inline-flex;align-items:center;justify-content:center;background:var(--hmtc-wine)!important;color:#fff!important;border:1px solid var(--hmtc-wine)!important;border-radius:4px;text-decoration:none!important;min-height:49px;padding:12px 22px;font-size:15px;font-weight:800;cursor:pointer;transition:background .2s}
body.page-id-9229 .hmt-claim-btn:hover{background:#7b111c!important;color:#fff!important}
body.page-id-9229 .hmt-claim-btn:focus-visible{outline:3px solid #bd5964;outline-offset:3px}
body.page-id-9229 .hmt-claim-notice,body.page-id-9229 .hmt-claim-success{padding:18px 22px;margin-top:20px;background:#f2eadd;border-left:4px solid var(--hmtc-wine);border-radius:4px;color:var(--hmtc-ink);line-height:1.7}
@media(max-width:780px){body.page-id-9229 .hmt-claim-intro{grid-template-columns:1fr}body.page-id-9229 .hmt-claim-fields{grid-template-columns:1fr}body.page-id-9229 .hmt-claim-business{align-items:flex-start;flex-direction:column}body.page-id-9229 .hmt-claim-hero{padding:28px 21px}}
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

// Future 81-province templates: use with the Directorist listing ID, without duplicating ownership data.
if (!function_exists('hmt_claim_link_for_listing')) {
    function hmt_claim_link_for_listing($listing_id, $language = 'tr') {
        $id=(int)$listing_id;
        if ($id<=0 || get_post_type($id)!=='at_biz_dir' || get_post_status($id)!=='publish') { return ''; }
        if ((int)get_post_meta($id,'_hmt_claim_verified_user_id',true)>0) {
            return '<span class="hmt-claim-verified">'.esc_html($language==='en'?'Verified business owner':'İşletme sahibi doğrulandı').'</span>';
        }
        $page_id=(int)get_option('hmt_claim_page_id');
        $base=$page_id?get_permalink($page_id):home_url('/isletme-sahiplen-basvuru/');
        return '<a class="hmtfood__claim" href="'.esc_url(add_query_arg('listing_id',$id,$base)).'">'.esc_html($language==='en'?'Claim this business':'İşletmeni Sahiplen').' &rarr;</a>';
    }
}
