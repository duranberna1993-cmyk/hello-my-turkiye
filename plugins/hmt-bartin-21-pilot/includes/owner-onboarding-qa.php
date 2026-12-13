<?php
/**
 * HMT Bartın pilot owner onboarding safeguards and administrator-only acceptance diagnostics.
 * Adds no alternative registration form. Uses Directorist's native sign-up/guest submission.
 * The acceptance fixture is temporary and does not send emails or touch real owners.
 */
if (!defined('ABSPATH')) { exit; }
final class HMTBP_Owner_Onboarding_QA {
    const REPORT_OPTION = 'hmtbp_onboarding_qa_032';
    const VERSION = '0.3.5';

    public static function boot() {
        add_filter('wp_insert_post_data', array(__CLASS__, 'hold_unapproved_listing'), 40, 2);
        add_action('admin_menu', array(__CLASS__, 'admin_menu'), 80);
        // Temporary public QA shortcodes were removed after acceptance testing. Admin-only now.
    }

    /** Defense in depth: new listings by guests/subscribers must wait for review.
     * Existing published listings stay published when their owner edits profile/contact.
     * Never blocks site administrators and editors from explicitly approving a record.
     */
    public static function hold_unapproved_listing($data, $postarr) {
        if (!is_array($data) || ($data['post_type'] ?? '') !== 'at_biz_dir') { return $data; }
        if (($data['post_status'] ?? '') !== 'publish') { return $data; }
        if (current_user_can('edit_others_posts') || current_user_can('manage_options')) { return $data; }
        $id = isset($postarr['ID']) ? absint($postarr['ID']) : 0;
        if ($id) {
            $previous = get_post($id);
            if ($previous && $previous->post_type === 'at_biz_dir' && $previous->post_status === 'publish') {
                // Preserve existing published records; user edits are a separate moderation policy.
                return $data;
            }
        }
        $data['post_status'] = 'pending';
        return $data;
    }

    private static function page_state() {
        $pages = array(
            'İşletme kaydı'=>array(1917, 'directorist_add_listing'),
            'İşletme girişi'=>array(1934, 'directorist_signin_signup'),
            'Kontrol paneli'=>array(1929, 'directorist_user_dashboard'),
            'Sahiplenme'=>array(9229, 'hmt_claim_listing_form')
        );
        $out = array();
        foreach ($pages as $label => $row) {
            $page = get_post((int)$row[0]);
            $out[] = array('label'=>$label,'id'=>(int)$row[0],
                'page_ok'=>$page && $page->post_type==='page' && $page->post_status==='publish',
                'shortcode_ok'=>$page && strpos((string)$page->post_content, '['.$row[1].']') !== false && shortcode_exists($row[1]));
        }
        return $out;
    }

    /** Whitelist only non-sensitive policy hints; never expose option contents or API keys. */
    public static function health() {
        $counts = post_type_exists('at_biz_dir') ? wp_count_posts('at_biz_dir') : null;
        $policies=array('registration'=>null,'guest'=>null,'privacy'=>null,'email_verification'=>null,'directory_statuses'=>array());
        if(function_exists('get_directorist_option')) {
            foreach(array('new_user_registration'=>'registration','guest_listings'=>'guest',
                          'registration_privacy'=>'privacy','enable_email_verification'=>'email_verification') as $option=>$key) {
                $val=get_directorist_option($option,null);
                if($val!==null)$policies[$key]=(bool)$val;
            }
        }
        if(function_exists('directorist_get_listing_create_status') && taxonomy_exists('atbdp_listing_types')) {
            $dirs=get_terms(array('taxonomy'=>'atbdp_listing_types','hide_empty'=>false));
            if(is_array($dirs) && !is_wp_error($dirs))foreach($dirs as $term) {
                $policies['directory_statuses'][]=array('id'=>(int)$term->term_id,
                    'name'=>(string)$term->name,
                    'new_status'=>(string)directorist_get_listing_create_status((int)$term->term_id));
            }
        }
        return array(
            'wp_registration'=>(bool)get_option('users_can_register', false),
            'default_role'=>(string)get_option('default_role', 'subscriber'),
            'directorist_ready'=>post_type_exists('at_biz_dir'),
            'claim_ready'=>shortcode_exists('hmt_claim_listing_form'),
            'directorist_policies'=>$policies,
            'pages'=>self::page_state(),
            'published_listings'=>is_object($counts)?(int)($counts->publish??0):0,
            'pending_listings'=>is_object($counts)?(int)($counts->pending??0):0,
            'last_test'=>get_option(self::REPORT_OPTION, array()),
        );
    }

    public static function admin_menu() {
        add_submenu_page('tools.php','HMT Güvenli İşletme Kabulü','HMT İşletme Kabul Testi','manage_options',
            'hmt-bartin-owner-acceptance',array(__CLASS__,'admin_page'));
    }

    public static function admin_page() {
        if (!current_user_can('manage_options')) { return; }
        $h = self::health();
        echo '<div class="wrap" style="max-width:1100px"><h1>HMT · İşletme Kayıt ve Onay Kabulü</h1>';
        echo '<p><strong>İşletme sahipleri için Directorist kullanılır.</strong> Bu eklenti yeni bir üyelik formu oluşturmaz, sitenin genel üyelik iznini değiştirmez ve gerçek işletmelerin sahipliğini devretmez.</p>';
        echo '<table class="widefat striped"><thead><tr><th>Kontrol</th><th>Durum</th></tr></thead><tbody>';
        echo '<tr><td>WordPress genel üyeliği</td><td>'.($h['wp_registration']?'Açık':'Kapalı — Directorist izinleri ayrıca incelenmeli').'</td></tr>';
        echo '<tr><td>Yeni kullanıcı varsayılan rolü</td><td>'.esc_html($h['default_role']).'</td></tr>';
        echo '<tr><td>Directorist ilan tipi</td><td>'.($h['directorist_ready']?'Mevcut':'Eksik').'</td></tr>';
        echo '<tr><td>Mevcut sahiplenme sistemi</td><td>'.($h['claim_ready']?'Bağlı':'Kontrol gerekli').'</td></tr>';
        echo '<tr><td>Yayında / onay bekleyen ilan</td><td>'.(int)$h['published_listings'].' / '.(int)$h['pending_listings'].'</td></tr>';
        foreach ($h['pages'] as $row) {
            echo '<tr><td>'.esc_html($row['label']).' (#'.(int)$row['id'].')</td><td>'.(($row['page_ok']&&$row['shortcode_ok'])?'Sayfa + kısa kod mevcut':'Eksik; kontrol gerekli').'</td></tr>';
        }
        echo '</tbody></table>';
        $settings=(array)$h['directorist_policies'];
        echo '<h2>Directorist gerçek kayıt ve onay politikası</h2><table class="widefat striped"><thead><tr><th>Politika</th><th>Durum</th></tr></thead><tbody>';
        foreach(array('registration'=>'Yeni hesap kaydı','guest'=>'Misafir ilanı',
                      'privacy'=>'Gizlilik onayı','email_verification'=>'E-posta adresi doğrulaması') as $key=>$label){
            $v=$settings[$key]??null;
            echo '<tr><td>'.esc_html($label).'</td><td>'.($v===null?'Doğrulanamadı':($v?'Açık':'Kapalı')).'</td></tr>';
        }
        foreach((array)($settings['directory_statuses']??array()) as $row){
            $status=(string)$row['new_status'];
            echo '<tr><td>Yeni ilan varsayılan durumu: '.esc_html($row['name']).' (#'.(int)$row['id'].')</td><td>'.($status==='pending'?'✓ Onay bekliyor':'⚠ '.esc_html($status)).'</td></tr>';
        }
        echo '</tbody></table>';
        if(($settings['email_verification']??null)===false)echo '<div class="notice notice-warning"><p>Directorist e-posta doğrulaması kapalı. SMTP teslimi doğrulanmadan otomatik açılmadı; spam önlemleri ayrıca incelenmeli.</p></div>';
        foreach((array)($settings['directory_statuses']??array()) as $row)if(($row['new_status']??'')!=='pending')echo '<div class="notice notice-error"><p>Bir dizinin yeni ilan durumu pending değil; Directorist Directory Builder ayarını kontrol edin.</p></div>';
        $t=is_array($h['last_test'])?$h['last_test']:array();
        echo '<h2>Geçici sentetik kabul testi</h2>';
        if ($t) {
            echo '<p>Son eklenti etkinleşmesi: '.esc_html((string)($t['checked_at']??'bilinmiyor')).'</p><ul>';
            foreach ((array)($t['checks']??array()) as $label=>$ok) {
                echo '<li>'.($ok?'✓ ':'⚠ ').esc_html($label).'</li>';
            }
            echo '</ul><p><strong>Geçici kayıt temizliği:</strong> '.(!empty($t['cleanup_ok'])?'Başarılı':'Doğrulanamadı; manuel inceleme gerekli').'</p>';
        } else {echo '<p>Henüz bir sentetik test çalıştırılmadı.</p>';}
        echo '<h2>Gerçek ziyaretçi kabulü için kontrol listesi</h2><ol>';
        echo '<li>Directorist → Settings → Directory → General bölümünde “Enable Registration” durumunu ve gerekli kullanıcı tipini kontrol edin.</li>';
        echo '<li>Directorist → Directory → Submissions bölümünde misafir gönderimi ve yeni ilan için <strong>Pending</strong> durumunu kontrol edin.</li>';
        echo '<li>Directorist → Users &amp; Accounts bölümünde kayıt formu, gizlilik ve kullanım koşulu onaylarını kontrol edin.</li>';
        echo '<li>Test hesabıyla gerçek kayıt + görsel yükleme + yönetici onayı + kendi ilanını düzenleme işlemlerini yapın.</li>';
        echo '<li>Gerçek e-posta teslimini SMTP ve spam kontrolü ile ayrıca doğrulayın.</li></ol>';
        echo '<p><strong>Sınır:</strong> Sentetik PHP testi, anonim tarayıcıdan form gönderimi veya gerçek e-posta teslimini kanıtlamaz.</p>';
        echo '</div>';
    }

    /** Safe public summary for a temporary, noindex test page. Never displays user details. */
    public static function status_shortcode() {
        $h=self::health(); $report=is_array($h['last_test'])?$h['last_test']:array();
        $out='<section><h2>HMT İşletme Kabulü — Teknik Test Özeti</h2>';
        $out.='<p>Directorist: '.($h['directorist_ready']?'Bağlı':'Eksik').'. Genel WordPress üyeliği: '.($h['wp_registration']?'Açık':'Kapalı').'. Varsayılan rol: '.esc_html($h['default_role']).'.</p>';
        $out.='<h3>Sentetik test sonuçları</h3><ul>';
        foreach ((array)($report['checks']??array()) as $label=>$passed) {
            $out.='<li>'.($passed?'GEÇTİ: ':'BAŞARISIZ: ').esc_html($label).'</li>';
        }
        if (!$report) $out.='<li>Test raporu yok</li>';
        $out.='</ul><p>Geçici kayıt temizliği: '.(!empty($report['cleanup_ok'])?'Başarılı':'Doğrulanmadı').'.</p>';
        $out.='<p>Bu test gerçek ziyaretçi kayıt ve posta teslim testinin yerine geçmez.</p></section>';
        return $out;
    }

    /** Admin-only diagnostics to inspect Directorist policies without exposing credentials. */
    public static function policy_probe() {
        if (!current_user_can('manage_options')) {
            return '<p>Yönetici yetkisi gerekiyor.</p>';
        }
        $out='<section><h2>HMT Directorist Üyelik Politikası — Yönetici Kontrolü</h2>';
        $out.='<h3>WordPress üyeliği: '.(get_option('users_can_register', false)?'Açık':'Kapalı').'</h3>';
        $out.='<h3>Varsayılan rol: '.esc_html((string)get_option('default_role','subscriber')).'</h3>';
        $roots=array('atbdp_option','directorist_option','directorist_options','atbdp_settings','directorist_settings');
        $policies=array();
        foreach ($roots as $root) {
            $entry=get_option($root, null);
            if (!is_array($entry)) continue;
            $stack=array(array('prefix'=>$root,'node'=>$entry,'depth'=>0));
            while ($stack && count($policies)<80) {
                $row=array_pop($stack);
                foreach ($row['node'] as $k=>$v) {
                    $key=(string)$k; $path=$row['prefix'].'.'.$key;
                    if (is_array($v)) {
                        if($row['depth']<2)$stack[]=array('prefix'=>$path,'node'=>$v,'depth'=>$row['depth']+1);
                    } elseif (preg_match('/register|registration|guest|submit|pending|approv|review|captcha|verification/i',$key)) {
                        // Don't expose emails, secrets, URLs, identifiers or arbitrary content.
                        $val=is_bool($v)?($v?'true':'false'):(is_scalar($v)?strtolower(trim((string)$v)):'unknown');
                        if(!in_array($val,array('yes','no','on','off','true','false','0','1','enable','disable','enabled','disabled','pending','publish'),true))$val='(değer gizlendi)';
                        $policies[$path]=$val;
                    }
                }
            }
        }
        if(!$policies)$out.='<h3>Directorist seçenek depoları bulunamadı veya okunabilir politika alanı yok</h3>';
        foreach($policies as $key=>$value)$out.='<h3>Directorist ayarı: '.esc_html($key).' = '.esc_html($value).'</h3>';
        if(function_exists('get_directorist_option')){
            foreach(array('new_user_registration','guest_listing_submission','guest_submission','enable_registration','approve_immediately','new_listing_status','listing_status') as $key) {
                $value=get_directorist_option($key,null);
                if(is_bool($value)||is_int($value)||$value===null||in_array((string)$value,array('yes','no','on','off','pending','publish'),true)) {
                    $v=$value===null?'belirlenemedi':(is_bool($value)?($value?'true':'false'):(string)$value);
                    $out.='<h3>Directorist seçenek sorgusu: '.esc_html($key).' = '.esc_html($v).'</h3>';
                }
            }
        }
        // Native per-directory submission policy, distinct from review approval.
        if(function_exists('directorist_get_listing_create_status') && taxonomy_exists('atbdp_listing_types')){
            $dirs=get_terms(array('taxonomy'=>'atbdp_listing_types','hide_empty'=>false));
            if(is_array($dirs) && !is_wp_error($dirs))foreach($dirs as $term){
                $state=(string)directorist_get_listing_create_status((int)$term->term_id);
                $display=in_array($state,array('pending','publish','draft','private','future'),true)?$state:'belirsiz';
                $out.='<h3>Yeni ilan varsayılan durumu (Directory #'.(int)$term->term_id.' '.esc_html($term->name).'): '.esc_html($display).'</h3>';
            }
        }else{$out.='<h3>Directorist yeni ilan durumu fonksiyonu okunamıyor</h3>';}
        $out.='<p>Bu değerler yalnızca okunmuştur. “approve_immediately” yorum onayıyla ilgili olabilir; yeni ilan durumu için yukarıdaki Directory Builder değeri esas alınır. WordPress üyelik ayarı, Directorist misafir kayıt izni ve gerçek tarayıcı kayıt akışı farklı mekanizmalardır.</p></section>';
        return $out;
    }

    /** Activation acceptance: temporary synthetic subscriber + pending listing.
     * No emails leave the server, no real record is modified, cleanup happens in finally.
     * This tests a backend security boundary; not the front-end registration form.
     */
    public static function activation_test() {
        if (!post_type_exists('at_biz_dir') || !function_exists('wp_insert_user')) {
            update_option(self::REPORT_OPTION, array('checked_at'=>current_time('mysql'),
                'checks'=>array('Directorist yüklenmiş'=>false),'cleanup_ok'=>true), false);
            return;
        }
        $checks=array(); $uid=0; $pid=0; $previous_user=get_current_user_id();
        add_filter('pre_wp_mail', array(__CLASS__, 'suppress_test_mail'), PHP_INT_MAX);
        try {
            $token=substr(strtolower(wp_generate_password(12,false,false)),0,12);
            $user=wp_insert_user(array('user_login'=>'hmtqa_'.$token,
                'user_pass'=>wp_generate_password(32,true,true),
                'user_email'=>'hmtqa_'.$token.'@example.invalid',
                'display_name'=>'HMT Geçici QA', 'role'=>'subscriber'));
            $uid=is_wp_error($user)?0:(int)$user;
            $checks['Geçici abone hesabı oluşturuldu']=$uid>0;
            if ($uid) {
                $checks['Geçici hesap yönetici yetkisi taşımıyor']=!user_can($uid,'manage_options') && !user_can($uid,'edit_others_posts');
                wp_set_current_user($uid);
                $post=wp_insert_post(array('post_type'=>'at_biz_dir',
                    'post_title'=>'HMT QA YAYINLANMAYACAK '.$token,
                    'post_content'=>'Yalnız sistem testi. Gerçek işletme değil.',
                    'post_status'=>'publish','post_author'=>$uid),true);
                $pid=is_wp_error($post)?0:(int)$post;
                $checks['Geçici ilan WordPress üzerinden oluşturuldu']=$pid>0;
                if($pid) {
                    $checks['Abone ilanı doğrudan yayına çıkamadı']=get_post_status($pid)==='pending';
                    $checks['Geçici ilan hesabına ait']=((int)get_post_field('post_author',$pid)===$uid);
                }
            }
        } catch (Throwable $e) {
            $checks['Test sırasında PHP hatası oluşmadı']=false;
        } finally {
            wp_set_current_user($previous_user);
            if ($pid>0) wp_delete_post($pid,true);
            if ($uid>0) {
                if (!function_exists('wp_delete_user')) require_once ABSPATH.'wp-admin/includes/user.php';
                wp_delete_user($uid);
            }
            remove_filter('pre_wp_mail', array(__CLASS__, 'suppress_test_mail'), PHP_INT_MAX);
        }
        $clean=(!$pid || get_post($pid)===null) && (!$uid || get_user_by('id',$uid)===false);
        update_option(self::REPORT_OPTION, array('checked_at'=>current_time('mysql'),
            'checks'=>$checks,'cleanup_ok'=>$clean), false);
    }
    public static function suppress_test_mail($pre) { return true; }
}
