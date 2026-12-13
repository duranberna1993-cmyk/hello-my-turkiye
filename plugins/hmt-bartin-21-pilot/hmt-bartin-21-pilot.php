<?php
/**
 * Plugin Name: HMT Bartın — 21 Konu Kaynak Sistemi Pilotu
 * Description: Bartın özel pilot sayfasında 21 konu için düzenlenebilir örnek veri bölümleri. Motif/animasyon HMT Tasarım Merkezi, işletmeler gerçek Directorist kayıtlarından. Zonguldak ve diğer mevcut sayfaları değiştirmez.
 * Version: 0.3.12
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/includes/shared-layout.php';
final class HMT_Bartin_21_Pilot {
    const VERSION = '0.3.12';
    const PAGE_ID = 9596;
    const DATA_FILE = 'data/pilot-21-topics.json';
    const BUSINESS_PROVINCE = 'zonguldak'; // pilot only; never represent these as Bartın businesses.
    private static $in_render = false;
    private static $cache = null;

    public static function boot() {
        add_shortcode('hmt_bartin_21_pilot', array(__CLASS__, 'render'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 1490);
        add_filter('body_class', array(__CLASS__, 'body_class'), 70);
        add_filter('wp_robots', array(__CLASS__, 'robots'), 90);
        add_filter('document_title_parts', array(__CLASS__, 'title'), 90);
        add_action('admin_menu', array(__CLASS__, 'admin_menu'), 75);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_enqueue'));
        // No init-time content migrations: previously edited topic data must never be reset on page load.
        // Legacy migration helper intentionally not invoked; saved overrides stay untouched.
    }
    /** One-time scope-safe migration: replace only the old history sample (8 sections).
     * Other 20 topics and business/ad records are untouched. */
    private static function deprecated_history_migration_do_not_call() {
        $seed='2026-11-23-history-10';
        if (get_option('hmtbp2_history_seed_version', '') === $seed) return;
        $saved=get_option('hmtbp2_pilot_overrides', array());
        if (is_array($saved) && isset($saved['history'])) {
            unset($saved['history']);
            update_option('hmtbp2_pilot_overrides', $saved, false);
        }
        update_option('hmtbp2_history_seed_version', $seed, false);
        self::$cache=null;
    }
    public static function is_target() {
        return !is_admin() && function_exists('is_page') && is_page(self::PAGE_ID);
    }
    private static function data() {
        if (self::$cache !== null) { return self::$cache; }
        $raw = is_readable(__DIR__ . '/' . self::DATA_FILE) ? file_get_contents(__DIR__ . '/' . self::DATA_FILE) : '';
        $val = json_decode((string)$raw, true);
        self::$cache = (is_array($val) && isset($val['topics']) && is_array($val['topics'])) ? $val : array('topics'=>array());
        // Editable data overrides, not an HTML/CSS fork. This option is scoped to the pilot page only.
        // v0.3.12 user request: apply only the supplied transport text once.
        // Preserve previous admin transport copy as an option backup; other 20 topics stay untouched.
        if (get_option('hmtbp2_transport_pasted_v0312', '') !== 'applied') {
            $previous = get_option('hmtbp2_pilot_overrides', array());
            if (is_array($previous) && isset($previous['transport'])) {
                update_option('hmtbp2_transport_pre0312_backup', $previous['transport'], false);
                unset($previous['transport']);
                update_option('hmtbp2_pilot_overrides', $previous, false);
            }
            update_option('hmtbp2_transport_pasted_v0312', 'applied', false);
        }
        $overrides = get_option('hmtbp2_pilot_overrides', array());
        if (is_array($overrides)) foreach ($overrides as $key => $override) {
            if (!isset(self::$cache['topics'][$key]) || !is_array($override)) continue;
            foreach (array('tagline','intro') as $field) {
                if (isset($override[$field]) && is_string($override[$field])) self::$cache['topics'][$key][$field]=$override[$field];
            }
            if (array_key_exists('cover_media_id',$override)) self::$cache['topics'][$key]['cover_media_id']=(int)$override['cover_media_id'];
            if(isset($override['sections']) && is_array($override['sections']) && count($override['sections'])>0) {
                $base=self::$cache['topics'][$key]['sections'];
                $sections=array();
                foreach(array_slice(array_values($override['sections']),0,30) as $i=>$row) {
                    if (!is_array($row)) continue;
                    $section=$base[$i]??self::section_default($i);
                    foreach(array('title','text') as $field) {
                        if(isset($row[$field]) && is_string($row[$field]))$section[$field]=$row[$field];
                    }
                    if(isset($row['image_ids']) && is_array($row['image_ids'])) {
                        $section['image_ids']=array_slice(array_values(array_unique(array_filter(array_map('absint',$row['image_ids'])))),0,3);
                    }
                    if(isset($row['visual_slots'])) $section['visual_slots']=max(1,min(3,(int)$row['visual_slots']));
                    $sections[]=$section;
                }
                if ($sections) self::$cache['topics'][$key]['sections']=$sections;
            }
        }
        return self::$cache;
    }
    private static function topics() {
        $d = self::data();
        $catalog = array();
        if (class_exists('HMT_Central_Core') && is_callable(array('HMT_Central_Core', 'topics'))) {
            foreach (HMT_Central_Core::topics() as $topic) {
                $k = isset($topic['key']) ? sanitize_key($topic['key']) : '';
                if ($k && isset($d['topics'][$k])) { $catalog[$k] = $d['topics'][$k]; }
            }
        }
        return $catalog ? $catalog : $d['topics'];
    }
    private static function topic_key() {
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) { return ''; }
        $key = sanitize_key(wp_unslash($_GET['hmt_konu']));
        return isset(self::topics()[$key]) ? $key : '';
    }
    private static function topic_url($topic) {
        return add_query_arg('hmt_konu', $topic, get_permalink(self::PAGE_ID));
    }
    public static function robots($robots) {
        if (self::is_target()) { $robots['noindex'] = true; $robots['nofollow'] = true; }
        return $robots;
    }
    public static function title($parts) {
        if (self::is_target()) {
            $key = self::topic_key(); $topics = self::topics();
            $parts['title'] = $key ? 'Birol — ' . $topics[$key]['label'] . ' · Tasarım Pilotu' : 'Birol — 21 Konu Tasarım Pilotu';
        }
        return $parts;
    }
    public static function body_class($classes) {
        if (self::is_target()) { $classes[] = 'hmt-bartin-pilot'; $classes[] = 'hmt-bp2'; }
        return $classes;
    }
    private static function asset($path) {
        return plugins_url('assets/' . ltrim($path, '/'), __FILE__);
    }
    private static function motif_profiles() {
        if (function_exists('hmt_dc_ds_profiles')) { return hmt_dc_ds_profiles(); }
        return array('home'=>array('compass'),'transport'=>array('bus','car','road'),'history'=>array('amphora','castle','column'));
    }
    /** Shared center registry. Pattern number is section sequence, not page-specific CSS. */
    private static function ornaments() {
        if (function_exists('hmt_dc_ds_ornament_patterns')) {
            $list=hmt_dc_ds_ornament_patterns();
            if (is_array($list) && count($list)>=30) return array_values($list);
        }
        return array(array('id'=>'01','name'=>'İşlemeli Köşe','file'=>'ornament-01.svg'));
    }
    private static function ornament_asset($id) {
        return function_exists('hmt_dc_ds_ornament_asset') ? (string)hmt_dc_ds_ornament_asset((int)$id) : '';
    }
    private static function ornament_palette($topic) {
        $p=function_exists('hmt_dc_ds_topic_palette') ? hmt_dc_ds_topic_palette($topic) : array();
        return array('accent'=>sanitize_hex_color($p['accent']??'#9c3650')?:'#9c3650',
            'paper'=>sanitize_hex_color($p['paper']??'#fff7ef')?:'#fff7ef');
    }
    private static function motions() {
        if (function_exists('hmt_dc_ds_motions')) {
            $arr = hmt_dc_ds_motions(); if (is_array($arr) && count($arr)>0) { return $arr; }
        }
        return array('fan','deck','tilt','lift','zoom','slide-left','slide-right','float','flip','orbit','skew','rise','swing','parallax','glide');
    }
    private static function motif_url($topic, $index = 0) {
        $all = self::motif_profiles();
        $set = $all[$topic] ?? ($all['home'] ?? array('compass'));
        if (!is_array($set) || !$set) { $set = array('compass'); }
        $slug = $set[$index % count($set)] ?? 'compass';
        $valid = preg_match('/^[a-z0-9-]+$/', $slug) ? $slug : 'compass';
        $p = WP_PLUGIN_DIR . '/hmt-design-center/assets/topic-motifs/' . $valid . '.svg';
        return is_readable($p) ? plugins_url('assets/topic-motifs/' . $valid . '.svg', WP_PLUGIN_DIR . '/hmt-design-center/hmt-design-center.php') : '';
    }
    private static function icon($topic, $index = 0, $class = '') {
        $url = self::motif_url($topic, $index);
        return $url ? '<img class="hmtbp2__motif '.esc_attr($class).'" src="'.esc_url($url).'" width="42" height="42" loading="lazy" alt="" aria-hidden="true">' : '';
    }
    public static function admin_menu() {
        add_submenu_page('tools.php','HMT Bartın Pilot Veri Havuzu','HMT Pilot Veri Havuzu','manage_options','hmt-bartin-pilot-data',array(__CLASS__,'admin_page'));
        add_submenu_page('tools.php','HMT İşletme Verisi Denetimi','HMT Pilot İşletme Denetimi','manage_options','hmt-bartin-pilot-business-audit',array(__CLASS__,'business_audit_page'));
        add_submenu_page('tools.php','HMT Sistem Sağlığı','HMT Pilot Sistem Denetimi','manage_options','hmt-bartin-pilot-system-audit',array(__CLASS__,'system_audit_page'));
        add_submenu_page('tools.php','HMT İşletme Kayıt ve Onay Akışı','HMT İşletme Kayıt Akışı','manage_options','hmt-bartin-owner-flow-audit',array(__CLASS__,'business_workflow_page'));
    }
    /** Topic-data API for future province adapters. No HTML, CSS, or writes. */
    public static function read_topic_data($topic) {
        $key=sanitize_key((string)$topic);
        $data=self::data();
        return isset($data['topics'][$key]) && is_array($data['topics'][$key]) ? $data['topics'][$key] : null;
    }
    /** Read-only contract test: validates data before any new city is connected. */
    public static function system_health() {
        $d=self::data();
        $topics=is_array($d['topics']??null)?$d['topics']:array();
        $expected=array('places','holiday_planner','events','restaurants','accommodation','beaches',
          'transport','history','shopping','education','medical','pharmacies','private_clinics',
          'dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about');
        $rows=array();$errors=0;$sections=0;$missing_images=0;
        foreach($expected as $key) {
            $item=$topics[$key]??null;
            $issues=array();
            if(!is_array($item))$issues[]='Konu veri kaydı yok';
            else {
                if(empty($item['label']) || !is_string($item['label']))$issues[]='Konu adı eksik';
                if(!isset($item['intro']) || !is_string($item['intro']) || trim($item['intro'])==='')$issues[]='Giriş açıklaması eksik';
                $blocks=$item['sections']??null;
                if(!is_array($blocks) || count($blocks)<1 || count($blocks)>30) $issues[]='Bölüm sayısı 1–30 dışında';
                if(is_array($blocks))foreach($blocks as $i=>$block) {
                    $sections++;
                    if(!is_array($block) || trim((string)($block['title']??''))==='' || trim((string)($block['text']??''))==='') $issues[]='Boş bölüm '.(int)($i+1);
                    $slots=(int)($block['visual_slots']??0);
                    if($slots<1 || $slots>3)$issues[]='Geçersiz görsel yuvası '.(int)($i+1);
                    foreach((array)($block['image_ids']??array()) as $id){
                        if($id && !wp_attachment_is_image((int)$id)){$missing_images++;$issues[]='Geçersiz medya ID '.(int)$id;}
                    }
                }
                $cover=(int)($item['cover_media_id']??0);
                if($cover && !wp_attachment_is_image($cover)){$missing_images++;$issues[]='Kapak medya ID geçersiz';}
            }
            $issues=array_values(array_unique($issues));
            if($issues)$errors++;
            $rows[]=array('key'=>$key,'label'=>is_array($item)?(string)($item['label']??$key):$key,
              'sections'=>is_array($item['sections']??null)?count($item['sections']):0,'issues'=>$issues);
        }
        $saved=get_option('hmtbp2_pilot_overrides',array());
        $overrides=is_array($saved)?array_keys($saved):array();
        $motifs=function_exists('hmt_dc_ds_ornament_patterns')?hmt_dc_ds_ornament_patterns():array();
        $motions=function_exists('hmt_dc_ds_motions')?hmt_dc_ds_motions():array();
        $pilot=get_post(self::PAGE_ID);
        $pilot_content=$pilot?(string)$pilot->post_content:'';
        return array('schema_version'=>(string)($d['schema_version']??''),
          'pilot_status'=>(string)($d['data_status']??'unknown'),
          'topic_count'=>count($topics),'expected_topic_count'=>count($expected),
          'section_count'=>$sections,'invalid_topics'=>$errors,'invalid_media_references'=>$missing_images,
          'rows'=>$rows,'overridden_topics'=>$overrides,
          'directorist_ready'=>post_type_exists('at_biz_dir') && taxonomy_exists('at_biz_dir-category') && taxonomy_exists('at_biz_dir-location'),
          'banner_adapter_ready'=>class_exists('HMTB_Planner') && is_callable(array('HMTB_Planner','schedule')),
          'design_center_ready'=>function_exists('hmt_dc_ds_ornament_patterns') && is_array($motifs) && count($motifs)>=30,
          'ornament_count'=>is_array($motifs)?count($motifs):0,
          'motion_count'=>is_array($motions)?count($motions):0,
          'pilot_page_ready'=>$pilot && $pilot->post_status==='publish' && strpos($pilot_content,'[hmt_bartin_21_pilot]')!==false,
          'source_province'=>self::BUSINESS_PROVINCE,'has_demo_content'=>true,
          'vitrine_layout'=>'top-after-intro / bottom-after-last-section',
          'vitrine_slots_per_topic'=>6);
    }
    /** This is intentionally a manual audit, not an expensive scan on every visitor request. */
    public static function system_audit_page() {
        if(!current_user_can('manage_options')) return;
        $h=self::system_health();
        echo '<div class="wrap" style="max-width:1180px"><h1>HMT Bartın · Merkezi Sistem Denetimi</h1>';
        echo '<p><strong>Salt okunur:</strong> 21 konu, içerik sözleşmesi, medya, Tasarım Merkezi ve Directorist/Rezervasyon bağlantılarını inceler. Hiçbir veri veya sayfa değişmez.</p>';
        echo '<p><strong>Örnek veri:</strong> Bu Bartın sayfası gerçek Bartın içeriği değildir; işletmeler geçici olarak '.esc_html($h['source_province']).' kayıtlarından gösterilir.</p>';
        echo '<ul style="display:flex;gap:10px;flex-wrap:wrap">';
        $metrics=array('Konu: '.$h['topic_count'].'/'.$h['expected_topic_count'],
          'Açıklama: '.$h['section_count'],'Vitrin yuvası/konu: '.$h['vitrine_slots_per_topic'],'Hatalı konu: '.$h['invalid_topics'],
          'Geçersiz görsel ID: '.$h['invalid_media_references'],
          'Motif: '.$h['ornament_count'],'Animasyon: '.$h['motion_count']);
        foreach($metrics as $m)echo '<li style="padding:9px 13px;background:white;border:1px solid #ddd;border-radius:8px">'.esc_html($m).'</li>';
        echo '</ul><table class="widefat striped"><thead><tr><th>Sistem</th><th>Durum</th></tr></thead><tbody>';
        $checks=array('Pilot sayfa / kısa kod'=>$h['pilot_page_ready'],
          'Directorist kategori + il verileri'=>$h['directorist_ready'],
          'Reklam Takvimi veri bağdaştırıcısı'=>$h['banner_adapter_ready'],
          '30 desen Tasarım Merkezi kaydı'=>$h['design_center_ready']);
        foreach($checks as $label=>$ok)echo '<tr><td>'.esc_html($label).'</td><td>'.($ok?'✓ Bağlı':'⚠ Kontrol gerekli').'</td></tr>';
        echo '</tbody></table>';
        echo '<h2>21 konu veri sözleşmesi</h2><table class="widefat striped"><thead><tr><th>Konu anahtarı</th><th>Konu</th><th>Bölüm</th><th>Denetim</th></tr></thead><tbody>';
        foreach($h['rows'] as $row){
            echo '<tr><td><code>'.esc_html($row['key']).'</code></td><td>'.esc_html($row['label']).'</td><td>'.(int)$row['sections'].'</td><td>'.($row['issues']?esc_html(implode(' · ',$row['issues'])):'✓ Uygun').'</td></tr>';
        }
        echo '</tbody></table><p><strong>Yönetimde düzenlenen konu sayısı:</strong> '.count($h['overridden_topics']).'. Bu değişiklikler silinmedi veya sıfırlanmadı.</p>';
        echo '<p><a class="button" href="'.esc_url(admin_url('tools.php?page=hmt-bartin-owner-flow-audit')).'">İşletme kayıt ve onay akışına git</a> '
          .'<a class="button" href="'.esc_url(admin_url('tools.php?page=hmt-bartin-pilot-business-audit')).'">Directorist kayıt denetimine git</a> '
          .'<a class="button" target="_blank" rel="noopener" href="'.esc_url(get_permalink(self::PAGE_ID)).'">Bartın pilotunu aç</a></p></div>';
    }
    /**
     * Registration and approval workflow read-only audit. Do not modify WP or Directorist
     * registration settings: Directorist may have its own guest/owner registration policy.
     * No user accounts or ownership transfers are created by this method.
     */
    public static function business_workflow_health() {
        $pages=array(
          'İşletme Kaydı'=>array(1917,'directorist_add_listing'),
          'İşletme Girişi'=>array(1934,'directorist_signin_signup'),
          'İşletme Kontrol Paneli'=>array(1929,'directorist_user_dashboard'),
          'İşletmeni Sahiplen'=>array(9229,'hmt_claim_listing_form'),
        );
        $page_rows=array();
        foreach($pages as $name=>$config) {
            $p=get_post((int)$config[0]);$short=(string)$config[1];
            $ready=$p && $p->post_type==='page' && $p->post_status==='publish';
            $contains=$ready && strpos((string)$p->post_content,'['.$short.']')!==false;
            $registered=shortcode_exists($short);
            $page_rows[]=array('name'=>$name,'id'=>(int)$config[0],
              'shortcode'=>$short,'published'=>(bool)$ready,
              'has_shortcode'=>(bool)$contains,'registered'=>(bool)$registered,
              'ready'=>$ready && $contains && $registered,
              'url'=>$ready?get_permalink((int)$config[0]):'');
        }
        $counts=post_type_exists('at_biz_dir')?wp_count_posts('at_biz_dir'):null;
        $by_status=array();
        foreach(array('publish','pending','draft','future','private','trash') as $status){
            $by_status[$status]=is_object($counts)?(int)($counts->$status??0):0;
        }
        $pending=post_type_exists('at_biz_dir')?get_posts(array(
          'post_type'=>'at_biz_dir','post_status'=>'pending','numberposts'=>10,
          'orderby'=>'date','order'=>'DESC','fields'=>'ids',
        )):array();
        $pending=is_array($pending)?array_values(array_map('intval',$pending)):array();
        $default_role=(string)get_option('default_role','subscriber');
        return array(
          'directorist_ready'=>post_type_exists('at_biz_dir') && shortcode_exists('directorist_add_listing'),
          'claim_shortcode_ready'=>shortcode_exists('hmt_claim_listing_form'),
          'wp_registration_enabled'=>(bool)get_option('users_can_register',false),
          'default_role'=>$default_role,
          'pages'=>$page_rows,
          'pages_ready'=>count(array_filter($page_rows,static function($row){return $row['ready'];}))===4,
          'status_counts'=>$by_status,
          'pending_ids'=>$pending,
          'directorist_signup_policy'=>'ayrıca admin panelinden doğrulanmalı',
          'approval_policy'=>'gerçek ziyaretçi gönderimi ayrıca test edilmeli',
          'mail_delivery'=>'ayrıca SMTP/posta teslim testi gerekli',
          'read_only'=>true,
        );
    }
    public static function business_workflow_page() {
        if(!current_user_can('manage_options'))return;
        $r=self::business_workflow_health();
        echo '<div class="wrap" style="max-width:1150px"><h1>HMT · İşletme Kayıt, Onay ve Sahiplenme Denetimi</h1>';
        echo '<p><strong>Salt okunur:</strong> İşletme veya kullanıcı oluşturmaz, ilan yayımlamaz, üyelik ayarlarını değiştirmez ve sahiplik devretmez.</p>';
        echo '<p><strong>WordPress genel üyelik:</strong> '.($r['wp_registration_enabled']?'Açık':'Kapalı')
            .' · <strong>Yeni kullanıcı varsayılan rolü:</strong> '.esc_html($r['default_role']).'</p>';
        echo '<div class="notice notice-info"><p>Directorist misafir ilanı ve hesap kaydını kendi ayarlarında da yönetebilir. Genel WordPress üyeliği kapalı diye Directorist kaydı kesin kapalı denemez. Directorist → Directory → General / Submissions ve Users &amp; Accounts menülerindeki izinleri ayrıca kontrol edin. Güvenlik/spam değerlendirmesi yapılmadan üyelik açılmadı.</p></div>';
        if($r['default_role']!=='subscriber')echo '<div class="notice notice-warning"><p>UYARI: Yeni hesap varsayılan rolü abone (subscriber) değil. Yetki yükselmesi riskini inceleyin.</p></div>';
        echo '<h2>Giriş noktaları ve gerçek kısa kodlar</h2><table class="widefat striped"><thead><tr><th>Sayfa</th><th>WordPress</th><th>İçerik kısa kodu</th><th>Çalıştırıcı</th></tr></thead><tbody>';
        foreach($r['pages'] as $row){
            $link=$row['url']?'<a target="_blank" rel="noopener" href="'.esc_url($row['url']).'">'.esc_html($row['name']).' (#'.(int)$row['id'].')</a>':esc_html($row['name']).' (#'.(int)$row['id'].')';
            echo '<tr><td>'.$link.'</td><td>'.($row['published']?'Yayında':'Kontrol gerekli').'</td><td>'.($row['has_shortcode']?'Var':'Eksik').'</td><td>'.($row['registered']?'Tanımlı':'Bulunamadı').'</td></tr>';
        }
        echo '</tbody></table><h2>Directorist ilan durumları</h2><ul style="display:flex;flex-wrap:wrap;gap:12px">';
        foreach(array('publish'=>'Yayındaki','pending'=>'Onay bekleyen','draft'=>'Taslak','future'=>'Zamanlanmış','private'=>'Özel','trash'=>'Çöp') as $key=>$label) {
            echo '<li style="background:#fff;border:1px solid #ddd;padding:10px 15px">'.esc_html($label).': <strong>'.(int)$r['status_counts'][$key].'</strong></li>';
        }
        echo '</ul>';
        if($r['pending_ids']){
            echo '<h3>En yeni onay bekleyen başvurular</h3><table class="widefat striped"><thead><tr><th>Kayıt</th><th>İşlem</th></tr></thead><tbody>';
            foreach($r['pending_ids'] as $id){
                $url=get_edit_post_link($id);
                echo '<tr><td>#'.(int)$id.' · '.esc_html(get_the_title($id)).'</td><td>'.($url?'<a href="'.esc_url($url).'">Yönetimde incele</a>':'Düzenleme bağlantısı yok').'</td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '<h2>Pilot kartlarından başvuru akışı</h2><p>Yayımlanmış Directorist kartları, sahiplenme eklentisi etkinse aynı işletme ID’sini taşıyan <code>?listing_id=</code> bağlantısıyla mevcut başvuru formuna yönlenir. Kayıt, giriş ve kontrol paneli bağlantıları da pilotun içinde bulunur; bu ekran linkleri ve kısa kodları salt okunur denetler.</p>';
        echo '<h2>Canlı kabul için açık kalan kontroller</h2><ol>';
        echo '<li>Directorist → Directory → General üzerinden <strong>Enable Registration</strong>, misafir ilanı ve yönetici onayı ayarlarını doğrula.</li>';
        echo '<li>Gerçek işletme sahibinin hesabıyla kayıt ve fotoğraf yüklemesi — henüz denenmedi.</li>';
        echo '<li>Başvurunun onay bekleyen statüde açılması, yönetici onayı ve reddi — müşteri tarafında ayrıca doğrulanmalı.</li>';
        echo '<li>Sahiplenme başvurusu, bağımsız sahiplik doğrulaması, yetki devri ve geri alma — gerçek başvuruyla test edilmeli.</li>';
        echo '<li>WP Mail SMTP ile gerçek e-posta teslimi — ayrı doğrulama gerekli.</li>';
        echo '</ol><p><strong>Yapılmış teknik kabul:</strong> Test amaçlı bir Directorist kaydı pending → publish → trash geçişlerinde Bartın Ulaşım pilotunda sırasıyla gizli → görünür → gizli oldu. Bu deney gerçek bir işletme sahibinin kayıt akışının yerine geçmez.</p>';
        echo '<p><a class="button" href="'.esc_url(admin_url('tools.php?page=hmt-bartin-pilot-system-audit')).'">Merkezî sistem denetimi</a> '
           .'<a class="button" href="'.esc_url(admin_url('tools.php?page=hmt-bartin-pilot-business-audit')).'">İşletme veri kalitesi</a> '
           .'<a class="button" href="'.esc_url(admin_url('edit.php?post_type=at_biz_dir&post_status=pending')).'">Onay bekleyen ilanlar</a></p></div>';
    }
    /** On-demand read-only audit; does not mutate Directorist records or media. */
    public static function business_audit_page() {
        if (!current_user_can('manage_options'))return;
        echo '<div class="wrap" style="max-width:1290px"><h1>HMT Pilot · Directorist İşletme Veri Sağlığı</h1>';
        echo '<p><strong>Salt okunur:</strong> Gerçek Zonguldak kayıtları taranır. Bartın test pilotunun işletme kaynağı geçici olarak Zonguldak olduğu için burada Zonguldak görünür. Bu araç kayıtları, fotoğrafları, reklam durumlarını veya başka sayfaları değiştirmez.</p>';
        if (!post_type_exists('at_biz_dir') || !taxonomy_exists('at_biz_dir-location')) {
            echo '<div class="notice notice-warning"><p>Directorist kayıt/konum kaynağı bulunamadı.</p></div></div>';return;
        }
        $ids=get_posts(array('post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>500,
            'fields'=>'ids','orderby'=>'title','order'=>'ASC','suppress_filters'=>false,
            'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'slug',
              'terms'=>array(self::BUSINESS_PROVINCE),'include_children'=>true)),
        ));
        if (!is_array($ids))$ids=array();
        $total=0;$missing_image=0;$missing_phone=0;$missing_address=0;$missing_cat=0;
        $rows='';
        foreach($ids as $rawid) {
            $id=(int)$rawid;if($id<1)continue;
            $total++;
            $photo=self::image($id);
            $details=self::business_details($id);
            $categories=wp_get_post_terms($id,'at_biz_dir-category',array('fields'=>'names'));
            if(is_wp_error($categories)||!is_array($categories))$categories=array();
            $photo_ok=$photo!=='';$phone_ok=trim((string)$details['phone'])!=='';
            $address_ok=trim((string)$details['address'])!=='';$cat_ok=!empty($categories);
            if(!$photo_ok)$missing_image++;
            if(!$phone_ok)$missing_phone++;
            if(!$address_ok)$missing_address++;
            if(!$cat_ok)$missing_cat++;
            $rows.='<tr><td>'.(int)$id.'</td><td><a target="_blank" rel="noopener noreferrer" href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></td>';
            $rows.='<td>'.esc_html(implode(', ',$categories)).'</td><td>'.esc_html($details['district']).'</td>';
            $rows.='<td>'.($photo_ok?'<img src="'.esc_url($photo).'" width="72" height="52" alt="" style="object-fit:cover;border-radius:6px">':'<strong style="color:#ad3049">Eksik</strong>').'</td>';
            $rows.='<td>'.($phone_ok?'Var':'<strong style="color:#ad3049">Eksik</strong>').'</td>';
            $rows.='<td>'.($address_ok?'Var':'<strong style="color:#ad3049">Eksik</strong>').'</td></tr>';
        }
        echo '<p><strong>Tarama:</strong> '.(int)$total.' kayıt · <strong>Fotoğraf eksik:</strong> '.(int)$missing_image.' · <strong>Telefon eksik:</strong> '.(int)$missing_phone.' · <strong>Adres eksik:</strong> '.(int)$missing_address.' · <strong>Kategori eksik:</strong> '.(int)$missing_cat.'</p>';
        echo '<p>Bu sonuçlar WordPress içinde gerçek Directorist kayıtları üzerinden, sayfa açıldığında hesaplanır. Eksikler burada görünür; düzeltilmek için ilgili Directorist işletme kaydı kullanılmalıdır.</p>';
        echo '<table class="widefat striped"><thead><tr><th>ID</th><th>İşletme</th><th>Kategori</th><th>İlçe</th><th>Fotoğraf</th><th>Telefon</th><th>Adres</th></tr></thead><tbody>'.$rows.'</tbody></table></div>';
    }
    public static function admin_enqueue($hook) {
        if ($hook !== 'tools_page_hmt-bartin-pilot-data') return;
        wp_enqueue_script('hmtbp2-admin-section-count', self::asset('pilot-admin.js'), array(), self::VERSION, true);
    }
    /** One reusable rendering default for additional sections (up to 30). */
    private static function section_default($i) {
        $styles=array('feature','editorial','duo','focus','trail','wide','gallery','closing');
        $slots=array(3,1,2,3,1,2,3,1);
        return array('title'=>'Yeni Örnek Bölüm '.(int)($i+1),
            'text'=>'Bu bölüm için konuya ve ile ait açıklama merkezi veri havuzundan girilecek. Fotoğraf eklenene kadar örnek görsel kullanılır.',
            'image_ids'=>array(),'visual_slots'=>$slots[$i%8],'style'=>$styles[$i%8]);
    }
    public static function admin_page() {
        if (!current_user_can('manage_options')) return;
        $topics=self::topics();
        $key=isset($_REQUEST['hmt_topic']) && is_string($_REQUEST['hmt_topic']) ? sanitize_key(wp_unslash($_REQUEST['hmt_topic'])) : 'transport';
        if (!isset($topics[$key]))$key='transport';
        $notice='';
        if (isset($_POST['hmtbp2_reset']) && (string)$_POST['hmtbp2_reset']==='yes') {
            check_admin_referer('hmtbp2_save_'.$key);
            $old=get_option('hmtbp2_pilot_overrides',array());
            if(!is_array($old))$old=array();
            unset($old[$key]);
            update_option('hmtbp2_pilot_overrides',$old,false);
            $stored=get_option('hmtbp2_pilot_overrides',array());
            self::$cache=null;
            $topics=self::topics();
            $notice=(!is_array($stored) || isset($stored[$key])) ? 'HATA: Sıfırlama kayıt kontrolünden geçmedi.' : 'Bu konunun örnek içerikleri başlangıç verisine döndürüldü. Diğer 20 konu korunuyor.';
        } elseif (isset($_POST['hmtbp2_save']) && (string)$_POST['hmtbp2_save']==='yes') {
            check_admin_referer('hmtbp2_save_'.$key);
            $old=get_option('hmtbp2_pilot_overrides',array());
            if(!is_array($old))$old=array();
            $input=isset($_POST['hmtbp2']) && is_array($_POST['hmtbp2']) ? wp_unslash($_POST['hmtbp2']) : array();
            $save=array('tagline'=>sanitize_text_field((string)($input['tagline']??'')),'intro'=>sanitize_textarea_field((string)($input['intro']??'')),'sections'=>array());
            $media_id=absint($input['cover_media_id']??0);
            $save['cover_media_id']=$media_id && wp_attachment_is_image($media_id)?$media_id:0;
            $original=self::data()['topics'][$key]['sections'];
            $number=max(1,min(30,(int)($input['section_count']??count($original))));
            for($i=0;$i<$number;$i++) {
                $row=is_array($input['sections'][$i]??null)?$input['sections'][$i]:array();
                $base=$original[$i]??self::section_default($i);
                $ids=array();
                foreach(explode(',',(string)($row['image_ids']??'')) as $part) {
                    $media=absint(trim($part));if($media && wp_attachment_is_image($media))$ids[]=$media;
                }
                $save['sections'][$i]=array(
                  'title'=>sanitize_text_field((string)($row['title']??$base['title'])),
                  'text'=>sanitize_textarea_field((string)($row['text']??$base['text'])),
                  'image_ids'=>array_slice(array_values(array_unique($ids)),0,3),
                  'visual_slots'=>max(1,min(3,(int)($row['visual_slots']??($base['visual_slots']??1)))),
                );
            }
            $old[$key]=$save;
            update_option('hmtbp2_pilot_overrides',$old,false);
            $stored=get_option('hmtbp2_pilot_overrides',array());
            $persisted=is_array($stored) && isset($stored[$key]) && $stored[$key]===$save;
            self::$cache=null;
            $topics=self::topics();
            $notice=$persisted ? 'Kaydedildi ve veritabanından tekrar okunarak doğrulandı: yalnız '.$topics[$key]['label'].' konusu güncellendi.' : 'HATA: Veri kaydı yapıldı ancak geri okuma doğrulaması başarısız. Yayıma geçmeden tekrar kontrol edin.';
        }
        $item=$topics[$key];
        echo '<div class="wrap" style="max-width:1060px"><h1>HMT Bartın — 21 Konu Veri Havuzu</h1>';
        echo '<p>Bu alan <strong>yalnız pilot sayfa #9596</strong> içindir. Şablon, motif, animasyon ve işletmelerin kodunu değiştirmez. Yeni medya ID girildiğinde “Örnek Resim” yerini gerçek dosya alır. Metinlerin doğruluğundan yayın öncesi yönetici sorumludur.</p>';
        if($notice)echo '<div class="notice notice-success"><p>'.esc_html($notice).'</p></div>';
        echo '<form method="get"><input type="hidden" name="page" value="hmt-bartin-pilot-data"><label for="hmt_topic">Konu seçimi: </label><select name="hmt_topic" id="hmt_topic">';
        foreach($topics as $k=>$row) echo '<option value="'.esc_attr($k).'"'.selected($key,$k,false).'>'.esc_html($row['label']).'</option>';
        echo '</select><button class="button">Konuyu aç</button></form>';
        echo '<form method="post" style="background:#fff;border:1px solid #ddd;padding:22px;margin-top:18px"><input type="hidden" name="hmtbp2_save" value="yes"><input type="hidden" name="hmt_topic" value="'.esc_attr($key).'">';wp_nonce_field('hmtbp2_save_'.$key);
        echo '<h2>'.esc_html($item['label']).' — ortak şablon verileri</h2>';
        echo '<p><label><strong>Kısa başlık</strong></label><br><input type="text" class="large-text" name="hmtbp2[tagline]" value="'.esc_attr($item['tagline']).'"></p>';
        echo '<p><label><strong>Konu açıklaması</strong></label><br><textarea class="large-text" rows="4" name="hmtbp2[intro]">'.esc_textarea($item['intro']).'</textarea></p>';
        echo '<p><label><strong>Konu kartı kapak medya ID</strong></label><br><input type="number" min="0" name="hmtbp2[cover_media_id]" value="'.(int)($item['cover_media_id']??0).'"></p>';
        $current_count=count((array)$item['sections']);
        echo '<p><label for="hmtbp2_section_count"><strong>Kaç açıklama bölümü? (1–30)</strong></label><br><input id="hmtbp2_section_count" type="number" min="1" max="30" step="1" name="hmtbp2[section_count]" value="'.(int)$current_count.'"> <span class="description">Bölüm ekleme veya çıkarma yalnız seçili pilot konuyu etkiler; desenler 01–30 sırasını takip eder.</span></p>';
        for($i=0;$i<30;$i++) {
            $row=$item['sections'][$i]??self::section_default($i);
            $slots=max(1,min(3,(int)($row['visual_slots']??1)));
            $hidden=$i<$current_count?'':' style="display:none"';
            echo '<fieldset class="hmtbp2-admin-section" data-index="'.(int)$i.'"'.$hidden.'><legend><strong>Açıklama '.(int)($i+1).' · Desen '.sprintf('%02d',$i+1).'</strong></legend>';
            echo '<p><label>Başlık</label><br><input class="large-text" name="hmtbp2[sections]['.(int)$i.'][title]" value="'.esc_attr($row['title']).'"></p>';
            echo '<p><label>Açıklama</label><br><textarea rows="4" class="large-text" name="hmtbp2[sections]['.(int)$i.'][text]">'.esc_textarea($row['text']).'</textarea></p>';
            echo '<p><label>1–3 görsel medya ID (virgülle)</label><br><input class="large-text" name="hmtbp2[sections]['.(int)$i.'][image_ids]" value="'.esc_attr(implode(',',(array)($row['image_ids']??array()))).'" placeholder="Örn. 9012, 9034, 9112"></p>';
            echo '<p><label>Görsel kartı sayısı </label><select name="hmtbp2[sections]['.(int)$i.'][visual_slots]">';
            for($n=1;$n<=3;$n++)echo '<option value="'.$n.'"'.($n===$slots?' selected':'').'>'.$n.'</option>';
            echo '</select></p></fieldset>';
        }
        submit_button('Yalnız bu konunun verisini kaydet');
        echo '</form>';
        echo '<form method="post" style="margin-top:10px">';wp_nonce_field('hmtbp2_save_'.$key);
        echo '<input type="hidden" name="hmt_topic" value="'.esc_attr($key).'">';
        echo '<button type="submit" class="button button-secondary" name="hmtbp2_reset" value="yes" onclick="return confirm(&quot;Bu konunun sadece pilot açıklamalarını ve medya seçimlerini ilk örnek veriye döndürmek istiyor musunuz?&quot;)">Bu konunun örnek verisini sıfırla</button></form>';
        echo '<p><a href="'.esc_url(self::topic_url($key)).'" target="_blank" rel="noopener">Pilot konuyu ziyaret et</a></p></div>';
    }
    public static function enqueue() {
        if (!self::is_target()) { return; }
        wp_enqueue_style('hmt-bp2-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', array(), null);
        $dc = WP_PLUGIN_DIR . '/hmt-design-center/assets/topic-design-library.css';
        if (is_readable($dc)) {
            wp_enqueue_style('hmt-bp2-design-motions', plugins_url('assets/topic-design-library.css', WP_PLUGIN_DIR . '/hmt-design-center/hmt-design-center.php'), array(), self::VERSION);
        }
        wp_enqueue_style('hmt-bartin-pilot', self::asset('pilot.css'), array('hmt-bp2-tienne'), self::VERSION);
        wp_enqueue_style('hmt-bartin-shared-layout', self::asset('shared-layout.css'), array('hmt-bartin-pilot'), self::VERSION);
        wp_enqueue_script('hmt-bartin-pilot', self::asset('pilot.js'), array(), self::VERSION, true);
    }
    public static function render($atts = array()) {
        if (!self::is_target() || self::$in_render) { return ''; }
        self::$in_render = true;
        $topic = self::topic_key(); $data = self::data(); $topics = self::topics();
        $palette=self::ornament_palette($topic?:'home');
        $shared=HMTBP81_Layout::rules();
        $palette_style='--hmtbp-decor-color:'.$palette['accent'].';--hmtbp-decor-paper:'.$palette['paper'].';--hmtbp-topic-seed:'.self::topic_index($topic?:'home').';--hmt81-accent:'.$shared['accent'].';--hmt81-paper:'.$shared['paper'].';--hmt81-ink:'.$shared['ink'].';';
        $out = '<div class="hmtbp hmtbp2__site" data-hmt-topic="'.esc_attr($topic?:'home').'" style="'.esc_attr($palette_style).'" data-pilot-version="'.esc_attr(self::VERSION).'" data-content-status="'.($topic==='transport'?'user-supplied-zonguldak-draft':'example-only').'" data-hmt-layout-contract="81-shared-v1">';
        $out .= HMTBP81_Layout::navigation('bartin', $topic, $topic ? self::topic_url($topic) : get_permalink(self::PAGE_ID));
        if (!$topic) { $out .= self::home($topics); }
        else { $out .= self::topic_page($topic, $topics[$topic], $data); }
        $out .= HMTBP81_Layout::footer('bartin', $topic, $topic ? self::topic_url($topic) : get_permalink(self::PAGE_ID));
        $out .= '</div>';
        self::$in_render = false;
        return $out;
    }
    private static function image_or_placeholder($topic, $chapter, $index, $ids, $alt) {
        $id = isset($ids[$index]) ? absint($ids[$index]) : 0;
        if ($id && wp_attachment_is_image($id)) {
            $src=wp_get_attachment_image_url($id,'large');
            if ($src) return '<img class="hmtbp2__actual-image" src="'.esc_url($src).'" alt="'.esc_attr($alt).'" loading="lazy" decoding="async">';
        }
        return self::placeholder($topic,$chapter,$index);
    }
    private static function placeholder($topic, $chapter, $index=0) {
        $icon = self::icon($topic, $chapter + $index);
        return '<span class="hmtbp2__placeholder" role="img" aria-label="Hello My Türkiye örnek resim alanı">'
              .'<span class="hmtbp2__placeholder-shape" aria-hidden="true">'.$icon.'</span>'
              .'<span class="hmtbp2__placeholder-brand">HELLO MY TÜRKİYE</span>'
              .'<span class="hmtbp2__placeholder-label">ÖRNEK RESİM</span>'
              .'</span>';
    }
    private static function pilot_notice() {
        return '<aside class="hmtbp2__notice" aria-label="Pilot içerik açıklaması"><strong>21 KONU · TASARIM PİLOTU</strong><span>Metinler ve görsel alanları henüz örnektir. Bu bir Bartın işletme rehberi değildir; işletme kartları yalnız sistem testi için yayımlanmış Zonguldak Directorist kayıtlarını gösterir.</span></aside>';
    }
    private static function hero_stage($item = array(), $key = 'home') {
        $media_id=(int)($item['cover_media_id']??0);
        $url=$media_id && wp_attachment_is_image($media_id) ? wp_get_attachment_image_url($media_id,'full') : '';
        $style=$url?' style="'.esc_attr('--hmt-hero-cover:url('.esc_url($url).')').'"':'';
        $label=$url?'':'<span class="hmtbp2__hero-sample">TASARIM ÖNİZLEMESİ · TAM EKRAN GÖRSEL ALANI</span>';
        return '<div class="hmtbp2__hero-stage" aria-hidden="true"'.$style.'><span class="hmtbp2__hero-symbol">✦</span>'.$label.'</div>';
    }
    private static function home($topics) {
        $html = '<header class="hmtbp2__hero hmtbp2__hero--home">'.self::hero_stage(array(),'home').'<span class="hmtbp2__eyebrow">81 İL · 21 KONU · TEK TASARIM SİSTEMİ</span><h1>Birol</h1><p>Bu şehir görünümünde 21 konu, tek veri sözleşmesinden oluşturuluyor. Her konuda düzenlenebilir örnek açıklamalar ve merkezî motif/animasyon kullanılıyor; işletmeler Directorist verisine bağlı.</p><a class="hmtbp2__cta" href="#hmtbp2-topics">21 konuyu keşfet</a>'.self::icon('home',0,'hmtbp2__hero-mark').'</header>';
        $html .= self::pilot_notice();
        $html .= '<section class="hmtbp2__home-intro"><div><small>SİSTEMİN İSKELETİ</small><h2>Yeni bir sayfa açarken tasarımı yeniden yazmıyoruz.</h2><p>Yalnızca konu başlıklarını, açıklamaları ve doğrulanmış yerel verileri ekliyoruz. Motifler konuya göre, görsel hareketleri sıraya göre, işletmeler de ilgili kategoriye göre otomatik seçiliyor.</p></div><div class="hmtbp2__home-art">'.self::placeholder('home',0).'</div></section>';
        $html .= '<section class="hmtbp2__topics" id="hmtbp2-topics"><div class="hmtbp2__section-top"><span>21 KONU · '.(int)array_sum(array_map(static function($row){return count($row['sections'] ?? array());}, $topics)).' ÖRNEK BÖLÜM</span><h2>Konulara Göre Keşfet</h2><p>Her kartın konusu ayrı; motif ve animasyonu merkezi Tasarım Kütüphanesi belirler.</p></div><div class="hmtbp2__topics-grid hmt-ds-auto-grid">';
        $motions = self::motions(); $i = 0;
        foreach ($topics as $key => $item) {
            $motion = $motions[$i % count($motions)];
            $html .= '<a class="hmtbp2__topic-card hmt-ds-motion" data-hmt-ds-motion="'.esc_attr($motion).'" href="'.esc_url(self::topic_url($key)).'">';
            $cover=(int)($item['cover_media_id'] ?? 0);
            $html .= '<span class="hmtbp2__topic-card-art">'.self::image_or_placeholder($key,$i,0,$cover?array($cover):array(),$item['label']).'</span>';
            $html .= '<span class="hmtbp2__topic-card-body"><span class="hmtbp2__topic-number">'.esc_html(sprintf('%02d', ++$i)).' · KONU</span><strong>'.self::icon($key).esc_html($item['label']).'</strong><span>'.(int)count($item['sections'] ?? array()).' örnek bölüm · Konuyu aç ↗</span></span></a>';
        }
        $html .= '</div></section><section class="hmtbp2__home-note"><h2>Veri girildiğinde hangi alan değişecek?</h2><p>Bu pilotun başlık, açıklama ve görsel alanları merkezi JSON dosyasından geliyor. İşletme kartları her görüntülemede Directorist kayıtlarını sorguluyor. Bugün görünen örnek resimler yerine yarın WordPress medya kimlikleri bağlanabilecek; konuya özel CSS kopyalamak gerekmeyecek.</p></section>';
        return $html;
    }
    /** One shared design structure for 21 topics. Only demonstration labels here;
     * no Bartın district records or separate district pages are created. */
    private static function topic_index($key) {
        $keys=array_keys(self::topics());
        $i=array_search((string)$key,$keys,true);
        return $i===false?0:(int)$i;
    }
    private static function topic_rail($key) {
        $first='#hmtbp2-section-1';
        return '<nav class="hmtbp2__topic-rail" aria-label="Konu içi hızlı gezinti">'
           .'<a href="#hmtbp2-intro">Konuya Bakış</a>'
           .'<a href="'.esc_url($first).'">Örnek Anlatımlar</a>'
           .'<a href="#hmtbp2-districts">İlçe Butonları</a>'
           .'<a href="#hmtbp2-business-bottom">İşletmeler</a>'
           .'<a href="#hmtbp2-next-topics">21 Konu</a>'
           .'</nav>';
    }
    private static function topic_intro($key,$item) {
        $sections=(array)($item['sections']??array());
        $first=$sections[0]??array();
        $title=(string)($first['title']??$item['label']);
        $excerpt=wp_trim_words((string)($first['text']??$item['intro']),30,'…');
        return '<section id="hmtbp2-intro" class="hmtbp2__intro-feature" aria-label="Konuya giriş">'
          .'<div class="hmtbp2__intro-copy"><span class="hmtbp2__editorial-label">KONUYA YAKINDAN BAKIN</span>'
          .'<h2>'.esc_html($key==='transport'?'Zonguldak ulaşımını 15 bölümde keşfedin':$item['label'].': her bölümün ayrı bir havası var').'</h2>'
          .'<p>'.esc_html($excerpt).'</p>'
          .'<a href="#hmtbp2-section-1">'.esc_html($title).' bölümünü keşfet ↓</a>'
          .'</div><div class="hmtbp2__intro-image">'.self::image_or_placeholder($key,0,0,(array)($first['image_ids']??array()),$title).'</div></section>';
    }
    private static function story_bridge($key,$next,$index) {
        // Resimli mola, asıl sonraki açıklamanın başlık ve paragrafını ikinci kez basmaz.
        $name=(string)($next['title']??'Sıradaki bölüm');
        $destination=(int)$index+1;
        $sequence=(int)floor(((int)$index-1)/3);
        $headings=array('Keşfe kaldığımız yerden devam','Hikâyenin bir başka yüzü','Son duraklara yaklaşırken');
        $heading=$headings[min($sequence,count($headings)-1)];
        $art=self::motif_url($key,$index+2);
        $style=$art?' style="'.esc_attr('--hmtbp-bridge-art:url('.esc_url($art).')').'"':'';
        return '<aside class="hmtbp2__story-bridge" data-bridge-sequence="'.(int)$index.'"'.$style.'>'
          .'<div class="hmtbp2__bridge-copy"><span>RESİMLİ BÖLÜM GEÇİŞİ · ÖRNEK</span>'
          .'<h2>'.esc_html($heading).'</h2>'
          .'<p class="hmtbp2__bridge-teaser">Sırada: <strong>'.esc_html($name).'</strong>. Görsele göz atıp sonraki açıklamaya geçebilirsiniz.</p>'
          .'<a href="#hmtbp2-section-'.$destination.'">Sonraki bölüme geç ↓</a></div>'
          .'<div class="hmtbp2__bridge-image">'.self::image_or_placeholder($key,$index,0,(array)($next['image_ids']??array()),$name).'</div>'
          .'</aside>';
    }
    private static function district_demo($key,$item) {
        // Demo labels only: actual districts are deliberately NOT entered at the design stage.
        $rows=array(
          array('Merkez örneği','Şehir yaşamı','Merkez için kısa tanıtım, ulaşım bağlantısı ve bu konuya ait yerel örnek kartlar burada açılacak.'),
          array('İlçe 02','Kıyı ve yürüyüş','İlçe adını ve tanıtımını daha sonra merkezî il verisinden alacağız; bu düğme şimdilik düzeni gösteriyor.'),
          array('İlçe 03','Doğa ve keşif','İlgili ilçenin ziyaret nedeni, tanıtım fotoğrafı ve kısa bilgi bağlantısı burada gösterilecek.'),
          array('İlçe 04','Yerel yaşam','İlçeler için ayrı sayfa oluşturulmayacak; aynı il sayfasında bilgi bölümü değişecek.'),
        );
        $html='<section id="hmtbp2-districts" class="hmtbp2__district-demo" aria-label="Örnek ilçe butonları" data-hmt-demo-only="true">'
          .'<div class="hmtbp2__section-top"><span>İLÇELERİ KEŞFET · ÖRNEK TASARIM</span><h2>Bir ilçe seçin, kısa tanıtımını görün</h2>'
          .'<p>Bu düğmeler tasarım örneğidir; henüz gerçek ilçe bilgisi veya yeni ilçe sayfası eklenmedi.</p></div>'
          .'<div class="hmtbp2__district-tabs" role="group" aria-label="Örnek ilçeler">';
        foreach($rows as $i=>$row){
           $html.='<button type="button" data-hmt-demo-tab="'.(int)$i.'" aria-controls="hmtbp2-district-panel" aria-pressed="'.($i===0?'true':'false').'"'.($i===0?' class="is-selected"':'').'>'.esc_html($row[0]).'</button>';
        }
        $html.='</div><div id="hmtbp2-district-panel" class="hmtbp2__district-panel" aria-live="polite">'
             .'<div class="hmtbp2__district-mark">'.self::icon($key,1).'</div>'
             .'<div><span data-hmt-district-tag>'.esc_html($rows[0][1]).'</span><h3 data-hmt-district-title>'.esc_html($rows[0][0]).'</h3>'
             .'<p data-hmt-district-copy>'.esc_html($rows[0][2]).'</p><small>'.esc_html($item['label']).' · Tasarım önizlemesi · Ayrı ilçe sayfası yok</small></div></div>';
        // Values are labels/short examples, never HTML or URLs; read through DOM textContent.
        $html.='<script type="application/json" id="hmtbp2-district-samples">'.wp_json_encode($rows,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script></section>';
        return $html;
    }
    private static function transport_paragraphs($text) {
        $blocks = preg_split('/\r?\n\s*\r?\n/u', trim((string)$text));
        $html = '';
        foreach ((array)$blocks as $block) {
            if (trim($block) !== '') $html .= '<p>'.esc_html(trim($block)).'</p>';
        }
        return $html;
    }
    private static function transport_related_topics($item) {
        $raw=(string)($item['related_topics_guidance']??'');
        if ($raw==='') return '';
        $topic_map=array('Gezilecek Yerler'=>array('places'),'Tatil Planlayıcı'=>array('holiday_planner'),
          'Deniz & Plajlar'=>array('beaches'),'Konaklama'=>array('accommodation'),
          'Restoranlar'=>array('restaurants'),'Etkinlik & Deneyimler'=>array('events'),
          'Tarih & Kültür'=>array('history'),'Alışveriş'=>array('shopping'),
          'Medikal / Eczaneler'=>array('medical','pharmacies'),'Ekonomi & OSB'=>array('economy'),
          'Eğitim'=>array('education'),'Belediyecilik & Projeler'=>array('municipality'),
          'Spor'=>array('sports'));
        $catalog=self::topics();
        $html='<nav class="hmtbp2__transport-links" aria-label="Ulaşımla bağlantılı konular"><span>ULAŞIMDAN DİĞER REHBERLERE</span><h2>İlgili konuları keşfedin</h2><p>Gönderdiğiniz metinde belirtilen diğer konu başlıklarına buradan geçin.</p><div class="hmtbp2__transport-links-grid">';
        foreach(preg_split('/\r?\n/u',$raw) as $line) {
            if(strpos($line, "\t")===false)continue;
            $parts=explode("\t",trim($line),2);
            if(!isset($parts[1]) || !isset($topic_map[$parts[0]]))continue;
            $links=array();
            foreach($topic_map[$parts[0]] as $linked) {
                $label=isset($catalog[$linked]['label'])?$catalog[$linked]['label']:$linked;
                $links[]='<a href="'.esc_url(self::topic_url($linked)).'">'.esc_html($label).' ↗</a>';
            }
            $html.='<div class="hmtbp2__transport-related-card"><strong>'.implode(' / ',$links).'</strong><p>'.esc_html($parts[1]).'</p></div>';
        }
        return $html.'</div><p class="hmtbp2__transport-links-note">Diğer konuların içeriği buraya taşınmadı. 21 konu bağlantıları aşağıda bulunuyor.</p></nav>';
    }
    private static function topic_page($key, $item, $data) {
        $motions = self::motions();
        $ornaments = self::ornaments();
        $html = '';
        $is_transport_user_copy = ($key==='transport' && ($item['content_status']??'')==='user_supplied_zonguldak_draft');
        $hero_title=$is_transport_user_copy ? (string)($item['hero_title']??$item['label']) : (string)$item['label'];
        $hero_intro=$is_transport_user_copy ? self::transport_paragraphs((string)$item['intro']) : '<p>'.esc_html($item['intro']).'</p>';
        $hero_caption=$is_transport_user_copy ? 'HELLO MY TÜRKİYE · BİROL ULAŞIM TASARIM DENEMESİ' : 'HELLO MY TÜRKİYE · ÖRNEK KONU TASARIMI';
        $count_caption=$is_transport_user_copy ? ' gönderilen bölüm' : ' örnek açıklama';
        $html .= '<header class="hmtbp2__hero hmtbp2__hero--topic">'.self::hero_stage($item,$key).'<span class="hmtbp2__eyebrow">'.esc_html($hero_caption).'</span>'.self::icon($key,0,'hmtbp2__hero-mark').'<h1>'.esc_html($hero_title).'</h1><h2>'.esc_html($item['tagline']).'</h2>'.$hero_intro.'<div class="hmtbp2__hero-stats"><span>'.(int)count($item['sections'] ?? array()).esc_html($count_caption).'</span><span>Konuya özel motif</span><span>Otomatik kart hareketleri</span></div></header>';
        $html .= $is_transport_user_copy ? '<aside class="hmtbp2__notice" aria-label="Birol içerik kaynağı"><strong>BİROL · ULAŞIM İÇERİĞİ</strong><span>Kullanıcının gönderdiği Zonguldak ulaşım taslağı Birol tasarım pilotunda gösteriliyor. Pilot işletme vitrinlerinde yayımlanmış Zonguldak Directorist kayıtları kullanılıyor.</span></aside>' : self::pilot_notice();
        $html .= self::topic_rail($key);
        $html .= self::topic_intro($key,$item);
        $listings = self::business_ids($key);
        $zones = self::business_layout($key,$listings);
        // Both zones belong to the template, NOT to description indices 2 and 6.
        // One or thirty sections must render the same top/bottom banner locations.
        $html .= self::business_zone($key, $zones['top'], 'top');
        foreach ((array)$item['sections'] as $i => $s) {
            $slots = max(1,min(3,(int)($s['visual_slots'] ?? 1)));
            $style = sanitize_html_class((string)($s['style'] ?? 'editorial'));
            $topic_index=self::topic_index($key);
            $motion = $motions[($i+$topic_index*3) % count($motions)];
            // Rotate distinct 01–30 central ornaments for each topic; no new SVG duplicates.
            $ornament = $ornaments[($i+$topic_index*7) % count($ornaments)];
            $tone=(($i+$topic_index)%5)+1;
            $ornament_id = (string)($ornament['id']??'01');
            $ornament_name = (string)($ornament['name']??'İşlemeli Çerçeve');
            $ornament_file = self::ornament_asset((int)$ornament_id);
            $topic_ornament = self::motif_url($key,$i+1);
            $decors=array();
            if($ornament_file)$decors[]='--hmtbp-ornament-art:url('.esc_url($ornament_file).')';
            if($topic_ornament)$decors[]='--hmtbp-topic-art:url('.esc_url($topic_ornament).')';
            $decor_style = implode(';',$decors);
            $html .= '<section class="hmtbp2__chapter hmtbp2__chapter--'.esc_attr($style).'" id="hmtbp2-section-'.(int)($i+1).'" data-section="'.(int)($i+1).'" data-hmt-tone="'.(int)$tone.'" data-hmt-ornament="'.esc_attr($ornament_id).'" data-hmt-ornament-name="'.esc_attr($ornament_name).'" style="'.esc_attr($decor_style).'">';
            $html .= '<span class="hmtbp2__ornament-mark-wrap" aria-hidden="true">'.self::icon($key,$i+2,'hmtbp2__ornament-mark').'</span>';
            $html .= '<div class="hmtbp2__chapter-copy"><div class="hmtbp2__chapter-kicker">'.self::icon($key,$i).'<span>'.esc_html(sprintf('%02d', $i+1)).' · '.esc_html($item['label']).'</span></div>';
            $chapter_copy=$is_transport_user_copy ? self::transport_paragraphs((string)$s['text']) : '<p>'.esc_html($s['text']).'</p>';
            $source_caption=$is_transport_user_copy ? 'Kullanıcının gönderdiği metin · Birol tasarım testi' : 'Örnek içerik · Gerçek il verisi girildiğinde bu alan değişecek';
            $html .= '<h2>'.esc_html($s['title']).'</h2><div class="hmtbp2__ornament-divider" aria-hidden="true"><span>✦</span></div><div class="hmtbp2__chapter-paragraphs">'.$chapter_copy.'</div><small>'.esc_html($source_caption).'</small></div>';
            $html .= '<div class="hmtbp2__visual hmtbp2__visual--'.(int)$slots.' hmt-ds-motion" data-hmt-ds-motion="'.esc_attr($motion).'" tabindex="0" aria-label="'.esc_attr($s['title']).' için örnek görsel deste hareketi">';
            for ($n=0;$n<$slots;$n++) { $html.='<div class="hmtbp2__visual-card" style="--slot:'.(int)$n.'">'.self::image_or_placeholder($key,$i,$n,(array)($s['image_ids']??array()),$s['title']).'</div>'; }
            $html .= '</div></section>';
            if((($i+1)%3)===0 && isset($item['sections'][$i+1])) {
                $html.=self::story_bridge($key,$item['sections'][$i+1],$i+1);
            }
        }
        // Bottom placement survives any valid section count (1–30).
        if ($is_transport_user_copy) { $html .= self::transport_related_topics($item); }
        $html .= self::business_zone($key, $zones['bottom'], 'bottom');
        // The banner has exactly 3 cards; all additional records belong to the directory.
        $html .= self::business_directory($key, $zones);
        $html .= self::district_demo($key,$item);
        $html .= self::owner_portal();
        $html .= '<nav id="hmtbp2-next-topics" class="hmtbp2__other-topics" aria-label="Diğer pilot konular"><h2>21 Konu Arasında Devam Et</h2><div>';
        foreach (self::topics() as $other => $other_item) {
            $html .= '<a href="'.esc_url(self::topic_url($other)).'"'.($key===$other?' aria-current="page"':'').'>'.esc_html($other_item['label']).'</a>';
        }
        $html .= '</div></nav>';
        return $html;
    }
    /** Each topic maps to taxonomy SLUGS, never fixed business IDs. */
    private static function business_categories($topic) {
        $map = array(
            'places'=>array('konaklama','ulasim'),
            'holiday_planner'=>array('konaklama','restoranlar','ulasim'),
            'events'=>array('restoranlar','konaklama'),
            'restaurants'=>array('restoranlar'),
            'accommodation'=>array('konaklama'),
            'beaches'=>array('konaklama','restoranlar'),
            'transport'=>array('ulasim'),
            'history'=>array('alisveris'),
            'shopping'=>array('alisveris'),
            'education'=>array(),
            'medical'=>array('medikal'),
            'pharmacies'=>array('eczaneler'),
            'private_clinics'=>array('ozel-klinikler'),
            'dentistry'=>array('dis-sagligi'),
            'psychology'=>array('psikoloji'),
            'opticians'=>array('optikler'),
            'hearing_aids'=>array('isitme-cihazlari'),
            'economy'=>array('ekonomi-ve-osb'),
            'municipality'=>array(),
            'sports'=>array(),
            'about'=>array(),
        );
        return $map[$topic] ?? array();
    }
    private static function business_ids($topic) {
        if (!post_type_exists('at_biz_dir') || !taxonomy_exists('at_biz_dir-category') || !taxonomy_exists('at_biz_dir-location')) return array();
        $cats = self::business_categories($topic);
        $groups = array();
        foreach ($cats as $cat) {
            $ids = get_posts(array(
                'post_type'=>'at_biz_dir', 'post_status'=>'publish', 'numberposts'=>12,
                'orderby'=>'title', 'order'=>'ASC', 'fields'=>'ids', 'suppress_filters'=>false,
                'tax_query'=>array('relation'=>'AND',
                    array('taxonomy'=>'at_biz_dir-category','field'=>'slug','terms'=>array($cat),'include_children'=>false),
                    array('taxonomy'=>'at_biz_dir-location','field'=>'slug','terms'=>array(self::BUSINESS_PROVINCE),'include_children'=>true),
                ),
            ));
            $ids = is_array($ids) ? array_values(array_map('intval', $ids)) : array();
            // Culture-related shopping registrations are not automatically all heritage businesses.
            // Only artisans, craft workshops and relevant cultural trade appear in History.
            if ($topic === 'history') {
                $ids = array_values(array_filter($ids, static function($id) {
                    return (bool)preg_match('/baston|el[ -]?sanat|at[oö]lye|m[uü]ze|k[uü]lt[uü]r|hediyelik|sanatkar/iu', (string)get_the_title($id));
                }));
            }
            $groups[] = $ids;
        }
        $out = array();
        // Round-robin by category: related types stay represented without handpicked business IDs.
        for ($pos=0;$pos<12 && count($out)<6;$pos++) {
            foreach ($groups as $group) {
                if (isset($group[$pos]) && !in_array($group[$pos], $out, true)) { $out[]=$group[$pos]; }
                if (count($out)>=6) break;
            }
        }
        return $out;
    }
    /**
     * Optional ad schedule adapter. The pilot uses Zonguldak test business records
     * but NEVER changes the production HMT Central Banner option or booking data.
     * Approved bookings from the existing HMTB_Planner are read-only.
     */
    private static function active_bookings($topic) {
        $result=array('top'=>array(),'bottom'=>array());
        if (!class_exists('HMTB_Planner') || !is_callable(array('HMTB_Planner','schedule'))) return $result;
        $rows=HMTB_Planner::schedule(self::BUSINESS_PROVINCE);
        if (!is_array($rows)) return $result;
        $today=current_time('Y-m-d');
        foreach($rows as $row) {
            if (!is_array($row) || ($row['topic']??'')!==$topic) continue;
            $pos=(string)($row['placement']??'');
            $slot=(int)($row['slot']??-1);
            $business=(int)($row['business']??0);
            if (!isset($result[$pos]) || !in_array($slot,array(1,2),true) || isset($result[$pos][$slot])) continue;
            if ($today<(string)($row['effective_start']??'') || $today>(string)($row['effective_end']??''))continue;
            if (!$business || get_post_type($business)!=='at_biz_dir' || get_post_status($business)!=='publish')continue;
            if (!self::image($business))continue; // same media prerequisite as booking engine
            $result[$pos][$slot]=array('id'=>$business,'kind'=>$slot===1?'sponsor':'monthly','booking_id'=>(int)($row['id']??0));
        }
        return $result;
    }
    /** Exactly one owner for the two three-card pilot zones. All other empty slots
     *  are eligible editorial Directorist cards; no fabricated paid subscription. */
    private static function business_layout($topic, $directory_ids) {
        $booked=self::active_bookings($topic);
        $layout=array('top'=>array_fill(0,3,null),'bottom'=>array_fill(0,3,null));
        $used=array();
        foreach(array('top','bottom') as $position) {
            foreach($booked[$position] as $slot=>$row) {
                $id=(int)$row['id'];
                if (in_array($id,$used,true))continue; // never duplicate the business in two slots
                $layout[$position][$slot]=$row;
                $used[]=$id;
            }
        }
        foreach(array('top','bottom') as $position) {
            for($slot=0;$slot<3;$slot++) {
                if ($layout[$position][$slot]!==null)continue;
                foreach($directory_ids as $id) {
                    $id=(int)$id;
                    if ($id<=0 || in_array($id,$used,true))continue;
                    $layout[$position][$slot]=array('id'=>$id,'kind'=>'curated','booking_id'=>0);
                    $used[]=$id;
                    break;
                }
            }
        }
        return $layout;
    }
    /**
     * Other real/published Directorist listings, beyond the six banner slots.
     * Per-page taxonomy query (not all posts loaded into PHP memory).
     */
    private static function business_directory($topic, $zones) {
        if (!class_exists('WP_Query') || !post_type_exists('at_biz_dir') ||
            !taxonomy_exists('at_biz_dir-category') || !taxonomy_exists('at_biz_dir-location')) return '';
        $cats = self::business_categories($topic);
        if (!$cats) return '';
        // Generic shopping registration is not evidence of heritage relevance.
        // History will use a dedicated artisan/heritage category when available.
        if ($topic === 'history') return '';
        $featured=array();
        foreach (array('top','bottom') as $zone) {
            foreach ((array)($zones[$zone]??array()) as $row) {
                if (is_array($row) && (int)($row['id']??0)>0) $featured[]=(int)$row['id'];
            }
        }
        $featured=array_values(array_unique($featured));
        $page=isset($_GET['hmt_biz_page']) && !is_array($_GET['hmt_biz_page']) ?
            min(300,max(1,absint(wp_unslash($_GET['hmt_biz_page'])))) : 1;
        $q=new WP_Query(array(
            'post_type'=>'at_biz_dir','post_status'=>'publish',
            'posts_per_page'=>12,'paged'=>$page,
            'post__not_in'=>$featured,
            'orderby'=>'date','order'=>'DESC',
            'ignore_sticky_posts'=>true, 'no_found_rows'=>false,
            'tax_query'=>array('relation'=>'AND',
                array('taxonomy'=>'at_biz_dir-category','field'=>'slug',
                    'terms'=>$cats,'operator'=>'IN','include_children'=>false),
                array('taxonomy'=>'at_biz_dir-location','field'=>'slug',
                    'terms'=>array(self::BUSINESS_PROVINCE),'include_children'=>true),
            ),
        ));
        if (!$q->have_posts()) return '';
        $html='<section class="hmtbp2__directory" aria-label="Diğer gerçek işletmeler" data-directory-source="directorist" data-directory-province="'.esc_attr(self::BUSINESS_PROVINCE).'">';
        $html.='<div class="hmtbp2__section-top"><span>DIRECTORIST · GERÇEK KAYITLAR</span>';
        $html.='<h2>Konuyla İlgili Diğer İşletmeler</h2><p>Üst ve alt vitrinlerde gösterilmeyen kayıtlar; kategori ve Zonguldak konumuna göre otomatik listelenir. Bu pilotta Bartın işletmesi değildir.</p></div>';
        $html.='<div class="hmtbp2__directory-grid">';
        foreach ($q->posts as $index=>$post) {
            $id=(int)$post->ID;
            if (get_post_status($id)!=='publish' || get_post_type($id)!=='at_biz_dir') continue;
            $name=get_the_title($id); $details=self::business_details($id); $image=self::image($id);
            $motion=self::card_motion($topic,'directory',($page-1)*12+(int)$index);
            $html.='<article class="hmtbp2__directory-card" tabindex="0" data-hmt-card-motion="'.esc_attr($motion).'" data-directorist-id="'.$id.'"'.self::card_art_style($topic,($page-1)*12+(int)$index,$image). '>';
            if ($image) $html.='<img loading="lazy" decoding="async" src="'.esc_url($image).'" alt="'.esc_attr($name.' işletme görseli').'">';
            else $html.='<span class="hmtbp2__directory-missing">Fotoğraf kaydı yok</span>';
            $html.='<div><small>DIRECTORIST · #'.$id.' · ZONGULDAK</small><h3>'.esc_html($name).'</h3>';
            if ($details['district']) $html.='<p>'.esc_html($details['district']).'</p>';
            if ($details['address']) $html.='<p>'.esc_html($details['address']).'</p>';
            $html.='<a href="'.esc_url(get_permalink($id)).'">İşletme Detayları</a>';
            $claim=self::claim_url($id);
            if($claim)$html.='<a class="hmtbp2__directory-claim" href="'.esc_url($claim).'">İşletmemi Sahiplen</a>';
            $html.='</div></article>';
        }
        $html.='</div>';
        $pages=max(1,(int)$q->max_num_pages);
        $html.='<div class="hmtbp2__directory-pager"><span>Diğer işletmeler · Sayfa '.(int)$page.' / '.$pages.'</span>';
        if ($page>1) $html.='<a rel="prev" href="'.esc_url(add_query_arg('hmt_biz_page',$page-1,self::topic_url($topic))).'">Önceki işletmeler</a>';
        if ($page<$pages) $html.='<a rel="next" href="'.esc_url(add_query_arg('hmt_biz_page',$page+1,self::topic_url($topic))).'">Sonraki işletmeler</a>';
        $html.='</div></section>';
        return $html;
    }
    private static function image($id) {
        $media = get_post_thumbnail_id($id);
        if ($media && wp_attachment_is_image($media)) return (string)wp_get_attachment_image_url($media, 'medium_large');
        foreach (array('_listing_prv_img','_listing_img','atbdp_images','_atbdp_images','atbdp_featured_image','_atbdp_featured_image') as $field) {
            $v = get_post_meta($id, $field, true);
            if (is_array($v)) $v = reset($v);
            if (is_array($v)) $v = $v['id'] ?? ($v['url'] ?? null);
            if (is_numeric($v)) { $img=wp_get_attachment_image_url((int)$v,'medium_large'); if($img)return $img; }
            if (is_string($v) && strpos($v,',')!==false && ctype_digit(trim(explode(',',$v)[0]))) {
                $img=wp_get_attachment_image_url((int)trim(explode(',',$v)[0]),'medium_large'); if($img)return $img;
            }
            if (is_string($v) && preg_match('~^https?://~i',$v)) {
                $upload=wp_get_upload_dir(); $base=$upload['baseurl'] ?? '';
                if($base && strpos($v,trailingslashit($base))===0)return $v;
            }
        }
        $child=get_children(array('post_parent'=>$id,'post_type'=>'attachment','post_mime_type'=>'image','numberposts'=>1,'fields'=>'ids'));
        return $child ? (string)wp_get_attachment_image_url((int)reset($child),'medium_large') : '';
    }
    private static function business_details($id) {
        $plain = html_entity_decode(wp_strip_all_tags((string)get_post_field('post_content',$id)), ENT_QUOTES, 'UTF-8');
        $phone = '';
        foreach (array('_phone','_listing_phone','atbdp_phone','_atbdp_phone') as $field) {
            $v = get_post_meta($id,$field,true);
            if (is_string($v) && preg_match('/^\+?[0-9\s()\-]{9,22}$/u',$v)) {$phone=$v;break;}
        }
        if ($phone==='' && preg_match('/Telefon:\s*([+0-9()\s\-]{9,22})/ui',$plain,$m)) $phone=trim($m[1]);
        $address='';
        foreach (array('_address','_listing_address','atbdp_address','_atbdp_address') as $field) {
            $v=get_post_meta($id,$field,true);if(is_string($v)&&trim($v)!==''){$address=trim($v);break;}
        }
        if ($address==='' && preg_match('/Adres:\s*(.+?)(?=\s*Telefon:|\s*HMT kaynak|$)/ui',$plain,$m)) $address=trim($m[1]);
        $terms=wp_get_post_terms($id,'at_biz_dir-location',array('fields'=>'all'));
        $district='';
        if(is_array($terms))foreach($terms as $t){if((int)$t->parent!==0){$district=$t->name;break;}}
        return array('phone'=>$phone,'address'=>$address,'district'=>$district);
    }
    /** The claim workflow owns permissions and independent verification. The pilot only links to it. */
    private static function claim_url($listing_id) {
        $listing_id=(int)$listing_id;
        if($listing_id<1 || get_post_type($listing_id)!=='at_biz_dir' || get_post_status($listing_id)!=='publish')return '';
        if(!shortcode_exists('hmt_claim_listing_form'))return '';
        $claim_page=get_post(9229);
        if(!$claim_page || $claim_page->post_type!=='page' || $claim_page->post_status!=='publish')return '';
        return add_query_arg('listing_id',$listing_id,get_permalink(9229));
    }
    /** Reuse existing Directorist forms. No new signup/claim endpoint or permission changes. */
    private static function owner_portal() {
        $routes=array(
            array(1917,'directorist_add_listing','İşletmeni Ücretsiz Ekle'),
            array(1934,'directorist_signin_signup','İşletme Girişi'),
            array(1929,'directorist_user_dashboard','İşletme Kontrol Paneli'),
        );
        $links='';
        foreach($routes as $route){
            $page=get_post((int)$route[0]);
            if(!$page || $page->post_type!=='page' || $page->post_status!=='publish' || !shortcode_exists($route[1]))continue;
            $links.='<a href="'.esc_url(get_permalink((int)$route[0])).'">'.esc_html($route[2]).'</a>';
        }
        if($links==='')return '';
        return '<aside class="hmtbp2__owner-portal" aria-label="İşletme kayıt ve yönetimi"><h2>İşletme Kaydı ve Sahiplenme</h2><p>Bu pilotta gösterilen Zonguldak işletmelerinin detayından mevcut sahiplenme başvurusuna ulaşabilir veya yeni bir işletmeyi Directorist üzerinden kaydedebilirsiniz. Sahiplenme için bağımsız yönetici doğrulaması gerekir.</p><nav aria-label="İşletme işlemleri">'.$links.'</nav></aside>';
    }
    /** Same central motions and topic motif registry as example photo decks.
     * Position and index prevent three neighbouring business cards moving alike.
     * No business metadata, booking or CSS from other pages is modified. */
    private static function card_motion($topic,$position,$index) {
        $preferred=array('fan','deck','tilt','lift','zoom','flip','glide','float');
        $registry=self::motions();
        $available=array_values(array_intersect($preferred,(array)$registry));
        if(count($available)<3)$available=$preferred;
        $topic_offset=array_search((string)$topic,array_keys(self::topics()),true);
        $topic_offset=$topic_offset===false?0:(int)$topic_offset;
        $position_offset=($position==='bottom'?3:($position==='directory'?5:0));
        return $available[($topic_offset+$position_offset+(int)$index)%count($available)];
    }
    private static function card_art_style($topic,$index,$photo='') {
        $art=self::motif_url((string)$topic,(int)$index);
        $styles=array();
        if($art)$styles[]='--hmtbp-card-art:url('.esc_url($art).')';
        if($photo)$styles[]='--hmtbp-card-photo:url('.esc_url($photo).')';
        return $styles?' style="'.esc_attr(implode(';',$styles)).'"':'';
    }
    private static function business_card($id,$kind='curated',$booking_id=0,$topic='home',$index=0,$position='top') {
        $post = get_post($id); if(!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish')return '';
        $title = get_the_title($id); $link = get_permalink($id); $details = self::business_details($id); $image = self::image($id);
        $kind=in_array($kind,array('curated','sponsor','monthly'),true)?$kind:'curated';
        $motion=self::card_motion($topic,$position,$index);
        $html = '<article class="hmtbp2__business" tabindex="0" data-hmt-card-motion="'.esc_attr($motion).'" data-directorist-id="'.(int)$id.'" data-pilot-vitrine-type="'.esc_attr($kind).'"'.($booking_id?' data-booking-id="'.(int)$booking_id.'"':'').self::card_art_style($topic,$index+($position==='bottom'?9:0),$image).'>';
        if($image) $html .= '<div class="hmtbp2__business-photo"><img loading="lazy" decoding="async" src="'.esc_url($image).'" alt="'.esc_attr($title.' işletme görseli').'"></div>';
        else $html .= '<div class="hmtbp2__business-photo hmtbp2__business-photo--missing"><span>İŞLETME FOTOĞRAFI KAYITTA YOK</span></div>';
        $label=$kind==='sponsor'?'SPONSORLU TANITIM':($kind==='monthly'?'AYLIK TANITIM':'HELLO MY ÖNERİYOR');
        $html .= '<div class="hmtbp2__business-copy"><span class="hmtbp2__business-badge hmtbp2__business-badge--'.esc_attr($kind).'">'.esc_html($label).'</span><small>DIRECTORIST · #'.(int)$id.' · ZONGULDAK</small><h3>'.esc_html($title).'</h3>';
        if($details['district'])$html .= '<p class="hmtbp2__business-district">'.esc_html($details['district']).'</p>';
        if($details['address'])$html .= '<p class="hmtbp2__business-address">'.esc_html($details['address']).'</p>';
        $html .= '<div class="hmtbp2__business-actions"><a href="'.esc_url($link).'">İşletmeyi Gör</a>';
        $num=preg_replace('/[^0-9+]/','',(string)$details['phone']);
        if(strlen(preg_replace('/\D/','',$num))>=10 && strlen(preg_replace('/\D/','',$num))<=15)$html.='<a href="tel:'.esc_attr($num).'">Ara</a>';
        $claim=self::claim_url($id);
        if($claim)$html.='<a class="hmtbp2__claim-link" href="'.esc_url($claim).'">İşletmemi Sahiplen</a>';
        $html .= '</div></div></article>';
        return $html;
    }
    private static function business_zone($key, $slots, $position) {
        $rows=array_values(array_filter((array)$slots, 'is_array'));
        $active=0;foreach($rows as $row)if(($row['booking_id']??0)>0)$active++;
        $html = '<section id="hmtbp2-business-'.esc_attr($position).'" class="hmtbp2__business-zone" data-business-zone="'.esc_attr($position).'" data-business-source="directorist" data-business-source-city="zonguldak" data-active-booking-count="'.(int)$active.'">';
        $html .= '<div class="hmtbp2__section-top"><span>HELLO MY TÜRKİYE · İŞLETME REHBERİ</span><h2>'.($position==='top'?'Konuyla İlgili Gerçek İşletmeler':'Keşfe Devam: İşletme Seçenekleri').'</h2><p>İşletmeler, kategori ve Zonguldak konumu eşleşen yayımlanmış Directorist kayıtlarından okunur. Reklam Takvimi’nde etkin, onaylı bir rezervasyon varsa ilgili vitrin alanına öncelikli yerleşir. Bu kartlar Bartın işletmesi değildir.</p></div>';
        if ($rows) {
            $html .= '<div class="hmtbp2__business-grid">';
            foreach($rows as $index=>$row)$html.=self::business_card((int)$row['id'],(string)$row['kind'],(int)$row['booking_id'],$key,(int)$index,$position);
            $html.='</div>';
        } else {
            $html .= '<div class="hmtbp2__business-empty"><strong>Bu alan için uygun yayımlanmış işletme bulunamadı.</strong><p>Gerçek bir işletme uygun kategori ve Zonguldak konumuyla Directorist’e eklendiğinde bu bölüm kendiliğinden dolabilir. Örnek işletme üretilmedi.</p></div>';
        }
        return $html.'</section>';
    }
}
require_once __DIR__ . '/includes/owner-onboarding-qa.php';
HMTBP_Owner_Onboarding_QA::boot();
register_activation_hook(__FILE__, array('HMTBP_Owner_Onboarding_QA', 'activation_test'));
HMT_Bartin_21_Pilot::boot();
