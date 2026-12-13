<?php
// Admin-only approval workflow; activation alone never alters a page.
add_action('admin_menu',static function(){
    if(!HMT_SEO_Source_Audit::staging()||!current_user_can('manage_options'))return;
    add_management_page('HMT SEO Pilot Onayı','HMT SEO Pilot Onayı','manage_options','hmt-seo-pilot-approval',static function(){
        if(!HMT_SEO_Source_Audit::staging()||!current_user_can('manage_options'))wp_die('Yetkisiz.');
        $a=get_option(HMT_SEO_Approval::OPTION,[]);
        echo '<div class="wrap"><h1>HMT SEO · Kontrollü pilot onayı</h1><p>Yalnız gerçek TR/EN çekimlerini inceleyerek, tek il/konu çiftine 24 saatlik izin verin. Onay yayın kabulü değildir. H1, Schema, robots, içerik ve tasarım değiştirilmez.</p><p>Sunucu çalışma izni: '.(defined('HMT_SEO_STAGING_APPLY')&&HMT_SEO_STAGING_APPLY===true?'Açık':'Kapalı (varsayılan)').'</p><p>Son onay: '.esc_html(is_array($a)?(($a['city']??'').' / '.($a['topic']??'').' / '.(isset($a['expires_at'])?gmdate('c',(int)$a['expires_at']):'Yok')):'Yok').'</p>';
        if(isset($_GET['hmt_result'])&&is_string($_GET['hmt_result']))echo '<p>'.esc_html(wp_unslash($_GET['hmt_result'])).'</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_seo_approve_pair">';wp_nonce_field('hmt_seo_approve_pair');
        echo '<label for="hmt-seo-evidence">İncelenmiş çekim JSON + isteğe bağlı başlık/açıklama/odak kelime</label><br><textarea required id="hmt-seo-evidence" name="evidence" rows="16" cols="100" maxlength="16000"></textarea><p><label><input type="checkbox" required name="reviewed" value="1"> Her iki gerçek sayfanın il, konu, dil, görünür içerik, kapak ve noindex korumasını inceledim. 9H/ön kontrolleri tamamlandı; yalnız staging pilotuna onay veriyorum.</label></p><button class="button button-primary">Sınırlı pilotu onayla</button></form><hr><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_seo_revoke_pair">';wp_nonce_field('hmt_seo_revoke_pair');echo '<button class="button">Onayı kaldır / geri al</button></form></div>';
    });
});
foreach(['approve','revoke'] as $operation)add_action('admin_post_hmt_seo_'.$operation.'_pair',static function()use($operation){
    if(!HMT_SEO_Source_Audit::staging()||!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetkisiz.');
    check_admin_referer('hmt_seo_'.$operation.'_pair');
    $result='Onay kaldırıldı';
    if($operation==='revoke')delete_option(HMT_SEO_Approval::OPTION);
    else {
        $raw=$_POST['evidence']??null;
        if(($_POST['reviewed']??null)!=='1'||!is_string($raw)||strlen($raw)>16000)wp_die('Onay ve geçerli kanıt gerekli.');
        $in=json_decode(wp_unslash($raw),true,32);
        if(!is_array($in))wp_die('Geçersiz JSON.');
        $a=HMT_SEO_Approval::prepare($in,HMT_SEO_Source_Audit::staging_base(),time());
        if($a['status']!=='approved_for_staging_trial')$result='Bekletildi: '.$a['reason'];
        else {update_option(HMT_SEO_Approval::OPTION,$a,false);$result='Pilot onayı kaydedildi; sunucu izni ayrıca gerekli.';}
    }
    wp_safe_redirect(add_query_arg(['page'=>'hmt-seo-pilot-approval','hmt_result'=>$result],admin_url('tools.php')));exit;
});
