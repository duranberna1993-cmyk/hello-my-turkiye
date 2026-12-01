<?php
/**
 * G16-A fail-closed patch builder. Builds a separate candidate from the exact
 * server original. Never use the masked review copy as input.
 * Usage: php build-g16a-candidate.php original.php candidate.php
 */
const G16A_SOURCE_SHA256 = 'e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5';
function g16a_fail($message) { fwrite(STDERR, "G16-A STOP: {$message}\n"); exit(1); }
function g16a_region($s, $a, $b) {
    $i = strpos($s, $a); if ($i === false) g16a_fail("Missing marker: {$a}");
    $j = strpos($s, $b, $i + strlen($a)); if ($j === false) g16a_fail("Missing marker: {$b}");
    return substr($s, $i, $j - $i);
}
function g16a_replace(&$s, $a, $b, $replacement) {
    if (substr_count($s, $a) !== 1) g16a_fail("Marker absent/ambiguous: {$a}");
    $i = strpos($s, $a); $j = strpos($s, $b, $i + strlen($a));
    if ($j === false) g16a_fail("End marker missing: {$b}");
    $s = substr_replace($s, $replacement, $i, $j - $i);
}
function g16a_once(&$s, $old, $new, $label) {
    if (substr_count($s, $old) !== 1) g16a_fail("Expected exactly one {$label} source fragment.");
    $s = str_replace($old, $new, $s);
}
function g16a_protected($s) {
    return array(
        'strict_new_topic_en_claim_route' => g16a_region($s, '    private static function strict_new_topic_en_claim_route(', '    private static function english_catalog_pilot('),
        'english_catalog_pilot' => g16a_region($s, '    private static function english_catalog_pilot(', '    public static function add_claim_links('),
    );
}
if ($argc !== 3) g16a_fail('Expected original input and new candidate output paths.');
$input = $argv[1]; $output = $argv[2];
if (!is_file($input) || !is_readable($input)) g16a_fail('Original source missing/unreadable.');
if (file_exists($output)) g16a_fail('Refusing to overwrite an existing candidate.');
$source = file_get_contents($input);
if ($source === false || !hash_equals(G16A_SOURCE_SHA256, hash('sha256', $source))) g16a_fail('Original SHA-256 mismatch; no output written.');
$protectedBefore = g16a_protected($source);

$helpers = <<<'PATCH'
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
PATCH;
g16a_replace($source, '    private static function page_url($listing_id = 0) {', '    private static function is_eligible($listing_id) {', $helpers."\n");

$link = <<<'PATCH'
    private static function link_markup($listing_id, $lang = 'tr') {
        $lang = $lang === 'en' ? 'en' : 'tr';
        if (!self::is_eligible($listing_id)) { return ''; }
        if (self::verified_user($listing_id)) {
            $label = self::text($lang, 'İşletme sahibi doğrulandı', 'Verified business owner');
            return '<span class="hmtfood__claim hmt-claim-verified" data-listing-id="'.esc_attr($listing_id).'" aria-label="'.esc_attr($label).'">'.esc_html($label).'</span>';
        }
        return '<a class="hmtfood__claim" href="'.esc_url(self::page_url($listing_id, $lang)).'">'.esc_html(self::text($lang, 'İşletmeni Sahiplen', 'Claim this business')).' &rarr;</a>';
    }
PATCH;
g16a_replace($source, '    private static function link_markup(', '    private static function listing_index(', $link."\n");

$form = <<<'PATCH'
    public static function form() {
        if (!self::is_test_site()) { return ''; }
        $lang = self::current_language();
        $id = isset($_GET['listing_id']) ? absint($_GET['listing_id']) : 0;
        $t = static function($tr, $en) use ($lang) { return esc_html(HMT_Listing_Claims_100::text($lang, $tr, $en)); };
        if (!self::is_eligible($id)) {
            return '<div class="hmt-claim-form hmt-claim-form--error"><p>'.$t('Geçerli bir işletme kaydı seçilmedi. Lütfen işletme detayındaki sahiplenme bağlantısını kullanın.','No valid business listing was selected. Please use the claim link on the business detail page.').'</p></div>';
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
PATCH;
g16a_replace($source, '    public static function form() {', '    public static function submit() {', $form."\n");

// v3: claim page opened without a selected business (or with an invalid ID)
// shows a localized, directory-first intro screen. The valid-business form
// below this branch stays exactly as in v2. Content is city-agnostic (81 il).
$oldFormBranch = <<<'PATCH'
        $id = isset($_GET['listing_id']) ? absint($_GET['listing_id']) : 0;
        $t = static function($tr, $en) use ($lang) { return esc_html(HMT_Listing_Claims_100::text($lang, $tr, $en)); };
        if (!self::is_eligible($id)) {
            return '<div class="hmt-claim-form hmt-claim-form--error"><p>'.$t('Geçerli bir işletme kaydı seçilmedi. Lütfen işletme detayındaki sahiplenme bağlantısını kullanın.','No valid business listing was selected. Please use the claim link on the business detail page.').'</p></div>';
        }
PATCH;
$newFormBranch = <<<'PATCH'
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
PATCH;
g16a_once($source, $oldFormBranch, $newFormBranch, 'v3 claim page selection/invalid screen');

// Keep submit() sourced from the verified original. Changes below are exact,
// literal fragment substitutions; all other validation, nonce, rate-limit,
// pending-lock, record-write and admin-notification code remains untouched.
$submitStart = strpos($source, '    public static function submit() {');
$submitEnd = strpos($source, '    public static function register_admin() {', $submitStart);
if ($submitStart === false || $submitEnd === false) g16a_fail('Original submit function boundaries missing.');
$submitBody = substr($source, $submitStart, $submitEnd - $submitStart);
$methodLine = <<<'PATCH'
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
PATCH;
$methodInsert = <<<'PATCH'
        if (strtoupper((string)$_SERVER['REQUEST_METHOD'])!=='POST') { wp_die('Geçersiz yöntem.', '', 405); }
        $lang=isset($_POST['claim_language'])?sanitize_key(wp_unslash($_POST['claim_language'])):'tr';
        $lang=$lang==='en'?'en':'tr';
PATCH;
g16a_once($submitBody, $methodLine, $methodInsert, 'submit language initialization');
$oldNonceError = <<<'PATCH'
wp_die('Doğrulama başarısız.', '', 403);
PATCH;
$newNonceError = <<<'PATCH'
wp_die(self::text($lang,'Doğrulama başarısız.','Verification failed.'), '', 403);
PATCH;
g16a_once($submitBody, $oldNonceError, $newNonceError, 'localized nonce failure message');
$oldInputError = <<<'PATCH'
wp_die('Lütfen geçerli ilişki, telefon, açıklama ve yetki beyanı sağlayın.', '', 422);
PATCH;
$newInputError = <<<'PATCH'
wp_die(self::text($lang,'Lütfen geçerli ilişki, telefon, açıklama ve yetki beyanı sağlayın.','Please provide a valid relationship, phone number, explanation, and authorization declaration.'), '', 422);
PATCH;
g16a_once($submitBody, $oldInputError, $newInputError, 'localized input failure message');
$oldReceipt = <<<'PATCH'
        if ($user && is_email($user->user_email)) {
            wp_mail($user->user_email,'HMT: İşletme sahiplenme başvurunuz alındı',get_the_title($id)." için başvurunuz alındı. İnceleme sonrasında bilgilendirileceksiniz.");
        }
PATCH;
$newReceipt = <<<'PATCH'
        if ($user && is_email($user->user_email)) {
            $subject=self::text($lang,'HMT: İşletme sahiplenme başvurunuz alındı','HMT: Your business claim application was received');
            $message=self::text($lang,get_the_title($id)." için başvurunuz alındı. İnceleme sonrasında bilgilendirileceksiniz.",'Your application for '.get_the_title($id).' has been received. We will notify you after it has been reviewed.');
            wp_mail($user->user_email,$subject,$message);
        }
PATCH;
g16a_once($submitBody, $oldReceipt, $newReceipt, 'localized applicant receipt email');
$oldRedirect = <<<'PATCH'
self::page_url($id)
PATCH;
$newRedirect = <<<'PATCH'
self::page_url($id,$lang)
PATCH;
g16a_once($submitBody, $oldRedirect, $newRedirect, 'language-aware success redirect');
// User-facing submit() error messages after language resolution: keep the legacy
// Turkish copy verbatim and complete the English counterpart. The two protocol
// gates before language resolution (test-site 403, non-POST 405) stay Turkish.
$oldDup409 = <<<'PATCH'
wp_die('İşletme sahipliği zaten doğrulanmış veya incelemede.', '', 409);
PATCH;
$newDup409 = <<<'PATCH'
wp_die(self::text($lang,'İşletme sahipliği zaten doğrulanmış veya incelemede.','Business ownership is already verified or under review.'), '', 409);
PATCH;
g16a_once($submitBody, $oldDup409, $newDup409, 'localized duplicate/verified 409 message');
$oldRate429 = <<<'PATCH'
wp_die('Günlük başvuru sınırına ulaşıldı.', '', 429);
PATCH;
$newRate429 = <<<'PATCH'
wp_die(self::text($lang,'Günlük başvuru sınırına ulaşıldı.','Daily application limit reached.'), '', 429);
PATCH;
g16a_once($submitBody, $oldRate429, $newRate429, 'localized rate-limit 429 message');
$oldSave500 = <<<'PATCH'
wp_die('Başvuru kaydedilemedi.', '', 500);
PATCH;
$newSave500 = <<<'PATCH'
wp_die(self::text($lang,'Başvuru kaydedilemedi.','The application could not be saved.'), '', 500);
PATCH;
g16a_once($submitBody, $oldSave500, $newSave500, 'localized save-failure 500 message');
$oldRace409 = <<<'PATCH'
wp_die('Bu işletmenin sahiplenme başvurusu zaten inceleniyor.', '', 409);
PATCH;
$newRace409 = <<<'PATCH'
wp_die(self::text($lang,'Bu işletmenin sahiplenme başvurusu zaten inceleniyor.','A claim application for this business is already under review.'), '', 409);
PATCH;
g16a_once($submitBody, $oldRace409, $newRace409, 'localized pending-race 409 message');
$source = substr_replace($source, $submitBody, $submitStart, $submitEnd - $submitStart);

// Literal nowdoc fragments prevent the patch builder from interpolating PHP
// variables belonging to the target plugin.
$oldLink = <<<'PATCH'
            $link = self::link_markup($listing_id);
PATCH;
$newLink = <<<'PATCH'
            $lang = self::current_language();
            $link = self::link_markup($listing_id, $lang);
PATCH;
g16a_once($source, $oldLink, $newLink, 'singular listing link call');
$oldDetail = <<<'PATCH'
            $note = self::verified_user($listing_id)
                ? 'Bu işletmenin sahipliği doğrulanmıştır.'
                : 'Bu rehber kaydı henüz gerçek işletme sahibi tarafından doğrulanmamıştır. Sahiplenme ücretsizdir ve yönetici onayına tabidir.';
            return $content.'<section class="hmt-claim-detail" aria-label="İşletme sahipliği"><strong>İşletme sahipliği</strong><p>'.esc_html($note).'</p>'.$link.'</section>';
PATCH;
$newDetail = <<<'PATCH'
            $note = self::verified_user($listing_id)
                ? self::text($lang, 'Bu işletmenin sahipliği doğrulanmıştır.', 'Ownership of this business has been verified.')
                : self::text($lang, 'Bu rehber kaydı henüz gerçek işletme sahibi tarafından doğrulanmamıştır. Sahiplenme ücretsizdir ve yönetici onayına tabidir.', 'This directory listing has not yet been verified by the business owner. Claiming is free and subject to administrator approval.');
            $ownershipLabel = self::text($lang, 'İşletme sahipliği', 'Business ownership');
            return $content.'<section class="hmt-claim-detail" aria-label="'.esc_attr($ownershipLabel).'">'.
                '<strong>'.esc_html($ownershipLabel).'</strong><p>'.esc_html($note).'</p>'.$link.'</section>';
PATCH;
g16a_once($source, $oldDetail, $newDetail, 'localized listing detail');

$styles = <<<'PATCH'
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
PATCH;
g16a_replace($source, '    public static function styles() {', "\n\n}\n// Keep compatibility with PHP 7.4;", $styles."\n");

$global = <<<'PATCH'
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
PATCH;
$globalStart = '// Future 81-province templates: use with the Directorist listing ID, without duplicating ownership data.';
if (substr_count($source, $globalStart) !== 1) g16a_fail('Global helper marker absent/ambiguous.');
$source = substr($source, 0, strpos($source, $globalStart)).$global."\n";

$protectedAfter = g16a_protected($source);
foreach ($protectedBefore as $name => $body) {
    if (!isset($protectedAfter[$name]) || !hash_equals(hash('sha256',$body), hash('sha256',$protectedAfter[$name]))) g16a_fail("Protected function changed: {$name}");
}
if (stripos($source, 'Georgia') !== false || strpos($source, 'body.page-id-9229') !== false) g16a_fail('Forbidden legacy font or page-ID selector remains.');
if (strpos($source, 'name="claim_language"') === false || strpos($source, 'self::page_url($id,$lang)') === false) g16a_fail('Language field/redirect check failed.');
$publishedGuard = <<<'CHECK'
get_post_status($en) === 'publish'
CHECK;
$languageGuard = <<<'CHECK'
pll_get_post_language($en, 'slug') === 'en'
CHECK;
if (strpos($source, $publishedGuard) === false || strpos($source, $languageGuard) === false) g16a_fail('Published reciprocal English translation guard missing.');
if (strpos($source, 'Your application for ') === false || strpos($source, 'Business ownership') === false) g16a_fail('Localized applicant email/detail text missing.');
if (strpos($source, 'Business ownership is already verified or under review.') === false
    || strpos($source, 'Daily application limit reached.') === false
    || strpos($source, 'The application could not be saved.') === false
    || strpos($source, 'A claim application for this business is already under review.') === false) g16a_fail('Localized submit error messages missing.');
if (substr_count($source, 'data-hmt-claim-state="') !== 1
    || strpos($source, "\$selecting ? 'select' : 'invalid'") === false) g16a_fail('Claim selection/invalid screen marker missing or ambiguous.');
if (strpos($source, 'Go to the Business Directory') === false
    || strpos($source, 'Back to the business directory') === false
    || strpos($source, 'The selected business listing was not found or is not published.') === false) g16a_fail('Claim selection/invalid screen EN copy missing.');
if (strpos($source, 'Geçerli bir işletme kaydı seçilmedi') !== false) g16a_fail('Legacy terse claim error branch still present.');
if (strpos($source, "site_page_url('tum-listelemeler', \$lang, '/tum-listelemeler/')") === false) g16a_fail('Directory return link missing from claim selection screen.');
if (file_put_contents($output, $source, LOCK_EX) === false) g16a_fail('Could not write candidate.');
echo "Candidate written (original untouched).\nSource SHA-256: ".G16A_SOURCE_SHA256."\nCandidate SHA-256: ".hash_file('sha256',$output)."\nProtected functions byte checks: PASS\nNext: run php -l and the acceptance matrix.\n";
