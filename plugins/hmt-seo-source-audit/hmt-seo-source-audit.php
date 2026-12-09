<?php
/**
 * Plugin Name: HMT SEO Kaynak Denetimi — Kontrollü Staging Adayı
 * Version: 0.2.8
 * Requires PHP: 7.4
 * Description: Staging kaynak denetimi ve çift onaylı sınırlı meta pilotu; varsayılan olarak salt okunur.
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/class-source-audit.php';
require_once __DIR__.'/includes/class-metadata-audit.php';
require_once __DIR__.'/includes/class-hmt-seo-profile-resolver.php';
require_once __DIR__.'/includes/class-safe-head.php';
require_once __DIR__.'/includes/class-approval.php';
require_once __DIR__.'/includes/staging-approval-ui.php';
require_once __DIR__.'/includes/staging-runtime.php';
add_action('admin_menu',static function(){
    if (!HMT_SEO_Source_Audit::staging() || !current_user_can('manage_options')) return;
    add_management_page('HMT SEO Kaynak Denetimi','HMT SEO Kaynak Denetimi','manage_options','hmt-seo-source-audit',static function(){
        if (!HMT_SEO_Source_Audit::staging() || !current_user_can('manage_options')) wp_die('Yetkisiz.');
        echo '<div class="wrap"><h1>HMT SEO Kaynak Denetimi · 0.2.7</h1><p>Salt okunur. Kaynak bulunması yayın veya gerçek görünüm kanıtı değildir. SEO ayarları değiştirilmez.</p>';
        if (!class_exists('HMT_Registry')) {echo '<p>Merkezî Kayıt bulunamadı.</p></div>';return;}
        $c=HMT_Registry::catalog();$cities=$c['provinces']??[];$topics=$c['topics']??[];
        $city=isset($_GET['city']) && is_string($_GET['city'])?wp_unslash($_GET['city']):'zonguldak';
        if (!isset($cities[$city])) {echo '<p>Geçersiz il.</p></div>';return;}
        echo '<form method="get"><input type="hidden" name="page" value="hmt-seo-source-audit"><label for="hmt-seo-city">İl: </label><select id="hmt-seo-city" name="city">';
        foreach ($cities as $slug=>$r) echo '<option value="'.esc_attr($slug).'" '.selected($city,$slug,false).'>'.esc_html($r['tr']??$slug).'</option>';
        echo '</select> <button class="button">İncele</button></form><p>Sağlık ana görünümü ayrı adaptör bekliyor. Tatil Planlayıcı ve Hastaneler kapsam dışı. Özel renderer ve gerçek kapak eşleşmesi henüz doğrulanmadı.</p><table class="widefat striped"><thead><tr><th>Konu / dil</th><th>Sayfa ID / karşılıklı çeviri</th><th>Merkezî kayıt / kapak ID</th><th>Core havuzu</th><th>Yayın durumu</th></tr></thead><tbody>';
        foreach ($topics as $topic=>$meta) foreach (['tr','en'] as $lang) {
            if (!HMT_SEO_Source_Audit::allowed($city,$topic,$lang)) continue;
            $r=HMT_SEO_Source_Audit::inspect($city,$topic,$lang);
            echo '<tr><td>'.esc_html(($meta[$lang]??$topic).' / '.$lang).'</td><td>'.esc_html((string)$r['page_id'].' / '.($r['pair_verified']?'doğrulandı':'bekliyor')).'</td><td>'.esc_html((string)$r['registry_count'].' / '.(string)$r['registry_cover_id']).'<br>'.esc_html($r['registry_title']).'</td><td>'.esc_html($r['pool']['status']).'<br>'.esc_html($r['pool']['title']??'').'</td><td>Görünüm kanıtı bekliyor</td></tr>';
        }
        echo '</tbody></table><hr><h2>Konu SEO alanları karşılaştırması</h2><p>Şehir kökü post meta değerleri, konuya özel nihai HTML çıktısı değildir. Taslaklar doğrulanmış Merkezî Kayıt, yoksa onaylı Core havuzundan türetilir. Core havuzu, özel renderer veya kayıt kapağı güncel görünüm kanıtı sayılmaz. Hiçbir değişiklik kaydedilmez.</p>';
        foreach ($topics as $topic=>$meta) foreach (['tr','en'] as $lang) {
            if (!HMT_SEO_Source_Audit::allowed($city,$topic,$lang)) continue;
            $m=HMT_SEO_Metadata_Audit::inspect($city,$topic,$lang);
            echo '<details style="margin:8px 0;padding:10px;border:1px solid #ddd;background:#fff"><summary><strong>'.esc_html(($meta[$lang]??$topic).' / '.$lang).'</strong> — '.esc_html($m['status']==='draft_only'?'Taslak mevcut; yayın onayı yok':'İnceleme bekliyor').'</summary>';
            echo '<p>Taslak kaynağı: '.esc_html($m['draft_source']?:'Doğrulanmadı').'</p>';
            echo '<p>Beklenen konu adresi: '.esc_html($m['route']?:'Doğrulanmadı').'<br>Karşılıklı dil adresi: '.esc_html($m['alternate']?:'Doğrulanmadı').'</p><table class="widefat striped"><thead><tr><th>Şehir kökünde kayıtlı alan</th><th>Ham kayıt (varsa)</th></tr></thead><tbody>';
            foreach ($m['root_meta'] as $f) echo '<tr><td>'.esc_html($f['label']).'</td><td>'.esc_html($f['state']==='stored'?$f['value']:'Kayıt yok / okunamadı').'</td></tr>';
            echo '</tbody></table><h4>Konuya özel SEO taslağı (yayınlanmadı)</h4><table class="widefat striped"><tbody>';
            foreach (['title'=>'Başlık','description'=>'Meta açıklama','focus_keyword'=>'Focus keyword','cover'=>'Kayıt kapak görseli','source_section'=>'Kaynak bölüm','verified_on'=>'Kaynak doğrulama tarihi'] as $key=>$label) echo '<tr><td>'.esc_html($label).'</td><td>'.esc_html((string)($m['draft'][$key]??'')!==''?(string)$m['draft'][$key]:'Doğrulanmadı').'</td></tr>';
            echo '</tbody></table><p>Gerçek HTML / H1 / Schema / OG / Twitter / robots: ölçülmedi. Durum: '.esc_html($m['reason']).'</p></details>';
        }
        echo '</div>';
    });
});
