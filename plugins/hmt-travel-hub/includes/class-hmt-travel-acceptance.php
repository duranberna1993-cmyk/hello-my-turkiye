<?php
if (!defined('ABSPATH')) exit;
/** Read-only staging preflight; no network, credentials, options writes or public renderer. */
final class HMT_Travel_Acceptance_091 {
    public static function inspect(): array {
        if (!HMT_Travel_Hub_030::permitted()) return [];
        $checks=[];
        $checks['registry']=class_exists('HMT_Registry') && is_callable(['HMT_Registry','catalog']) && is_callable(['HMT_Registry','verified_page_id']);
        $checks['polylang']=function_exists('pll_get_post_language');
        try {$bridge=HMT_Travel_Hub_030::bridge();$checks['bridge']=is_object($bridge)&&is_callable([$bridge,'affiliate_offers']);} catch(Throwable $e){$checks['bridge']=false;}
        $checks['widget_permission']=HMT_Travel_Widgets_060::permitted();
        $checks['api_manual_config']=HMT_Travel_TP_API_080::ready();
        $checks['noindex_config']=function_exists('get_option') && (string)get_option('blog_public','1')==='0';
        // A successful local check is not an external provider or browser acceptance.
        return $checks;
    }
    public static function menu(): void {
        if(HMT_Travel_Hub_030::permitted()) add_management_page('HMT Kurulum Kontrolü','HMT Kurulum Kontrolü','manage_options','hmt-travel-acceptance',[self::class,'page']);
    }
    public static function page(): void {
        if(!HMT_Travel_Hub_030::permitted())return;
        $labels=['registry'=>'Merkezi kayıt API sözleşmesi','polylang'=>'Polylang dil API','bridge'=>'Ortaklık köprüsü metodu','widget_permission'=>'Widget yönetici yetkisi','api_manual_config'=>'Manuel API yapılandırması','noindex_config'=>'WordPress arama motoru görünürlüğü ayarı (blog_public=0)'];
        echo '<div class="wrap"><h1>HMT Kurulum Kontrolü</h1><p>0.9.1 · Yalnız staging. Bu ekran yerel yapılandırmayı okur; veri yazmaz veya dış istek yapmaz. API anahtarı, ortaklık URL’si ve ham hata içeriği gösterilmez.</p><table class="widefat striped"><thead><tr><th scope="col">Kontrol</th><th scope="col">Yerel durum</th></tr></thead><tbody>';
        foreach(self::inspect() as $key=>$ok)echo '<tr><th scope="row">'.esc_html($labels[$key]).'</th><td>'.($ok?'Mevcut':'Eksik / kapalı').'</td></tr>';
        echo '</tbody></table><h2>Gerçek kabul — ayrı doğrulama gerekli</h2><p>Bu sonuçlar yayına izin vermez. WordPress noindex ayarı tek başına gerçek HTTP robots çıktısı kanıtı değildir.</p><ol><li>TR ve EN özel sayfa bağlantıları ve mevcut köprü kapsamı</li><li>Yetkili sağlayıcıdan gerçek widget kodu ve 320/390/768/1440 px tarayıcı kabulü</li><li>Gerçek API şeması, hesap ve proje kapsamı</li><li>ReklamAction ve Rayİst yayın izinleri</li><li>White Label gerçek sağlayıcı kodu ve geri alma kontrolü</li></ol><p>Canlı yayın kapalı. Otomatik komisyon aktarımı başlatılmaz.</p></div>';
    }
}
