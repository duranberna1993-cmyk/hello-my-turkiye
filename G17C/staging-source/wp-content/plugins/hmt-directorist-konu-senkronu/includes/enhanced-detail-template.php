<?php
/** HMT enhanced Zonguldak business profile. This is a single-page template only. */
if (!defined('ABSPATH')) { exit; }
$business=$GLOBALS['hmt_enhanced_listing_profile'] ?? null;
if (!is_array($business) || !$business || !function_exists('get_header')) { status_header(404); return; }
$id=(int)$business['post_id'];
$english=($business['language'] ?? 'tr') === 'en';
$city_url=home_url($english ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/');
$label=static function ($tr, $en) use ($english) {
    return $english ? $en : $tr;
};
$phone=preg_replace('~[^0-9+]~','',(string)$business['phone']);
if (strlen($phone)<7 || strlen($phone)>16) { $phone=''; }
$addr=(string)$business['address'];
$map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($business['title'].', '.($addr!==''?$addr:$business['district'].', Zonguldak, Türkiye'));
$back=add_query_arg('hmt_konu',$business['topic'],$city_url);
$language_url = HMT_Directorist_Topic_Bridge_100::listing_url($id, $english ? 'tr' : 'en');
if (!$english && $language_url === get_permalink($id)) { $language_url = ''; }
$claim=function_exists('hmt_claim_link_for_listing') ? hmt_claim_link_for_listing($id,$english ? 'en' : 'tr') : '';
$intro=array(
    'restaurants'=>'Menü, servis saatleri ve güncel hizmet bilgilerini ziyaret öncesinde işletmeden teyit edin.',
    'accommodation'=>'Oda seçeneklerini, müsaitlik ve güncel fiyatları doğrudan konaklama işletmesinden öğrenin.',
    'medical'=>'Ürün ve stok bilgisini doğrudan işletmeyle iletişime geçerek doğrulayın.',
    'pharmacies'=>'Çalışma ve nöbet durumunu güncel resmî kaynaklardan teyit edin.',
    'private_clinics'=>'Hizmet kapsamını, uzmanlık bilgilerini ve randevu koşullarını kuruluştan teyit edin.',
    'dentistry'=>'Muayene, tedavi seçenekleri ve ücretleri ilgili klinikten öğrenin.',
    'psychology'=>'Sunulan hizmetleri ve uzmanlık bilgilerini doğrudan kurumdan teyit edin.',
    'opticians'=>'Ürün, stok ve hizmet bilgilerini doğrudan işletmeden öğrenin.',
    'hearing_aids'=>'Cihaz ve hizmet seçeneklerini merkezle görüşerek doğrulayın.',
    'transport'=>'Güzergâh, araç uygunluğu ve güncel ücret bilgisini doğrudan hizmet sağlayıcıdan öğrenin.',
    'shopping'=>'Ürün seçeneklerini, stok ve çalışma saatlerini ziyaret öncesinde işletmeden teyit edin.',
    'economy'=>'Kurumsal bilgiler ve güncel hizmet kapsamı için doğrudan kuruluşla görüşün.',
);
if ($english) {
    $intro=array(
        'restaurants'=>'Confirm the menu, service hours and current services with the business before visiting.',
        'accommodation'=>'Ask the property directly about room options, availability and current prices.',
        'medical'=>'Contact the business to confirm product availability and stock.',
        'pharmacies'=>'Check opening hours and duty schedules with current official sources.',
        'private_clinics'=>'Confirm services, specialties and appointment arrangements with the provider.',
        'dentistry'=>'Ask the clinic about examinations, treatment options and fees.',
        'psychology'=>'Ask the provider about its services and areas of expertise.',
        'opticians'=>'Ask the business about products, stock and services.',
        'hearing_aids'=>'Discuss device and service options with the hearing centre.',
        'transport'=>'Confirm routes, vehicle availability and current prices with the provider.',
        'shopping'=>'Confirm product options, stock and opening hours before visiting.',
        'economy'=>'Contact the organisation for current information and services.',
    );
}
get_header();
?>
<style id="hmt-zng-enhanced-detail">
.hmt-detail-page{--hmt-d-ink:#281e21;--hmt-d-wine:#451f2b;--hmt-d-red:#a71724;--hmt-d-paper:#f7f3eb;--hmt-d-white:#fffaf2;--hmt-d-border:#dfd2c3;background:var(--hmt-d-paper);color:var(--hmt-d-ink);padding:clamp(22px,4vw,50px) 16px 70px;min-height:65vh}
.hmt-detail-page *{box-sizing:border-box}.hmt-detail-wrap{max-width:1190px;margin:0 auto}.hmt-detail-breadcrumb{font-size:.84rem;margin-bottom:22px;color:#6d5b5b;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.hmt-detail-breadcrumb a{color:var(--hmt-d-red);text-decoration:none;font-weight:750}.hmt-detail-breadcrumb a:hover{text-decoration:underline}
.hmt-detail-hero{border-radius:16px;overflow:hidden;background:#2b1e25;display:grid;grid-template-columns:1.08fr 1fr;min-height:390px;box-shadow:0 18px 36px rgba(55,28,30,.13)}.hmt-detail-hero-copy{padding:clamp(25px,5vw,60px);display:flex;flex-direction:column;justify-content:center;gap:17px;color:#fffaf2;background:radial-gradient(ellipse at 10% 15%,#5a303a 0,#2b1c27 68%)}.hmt-detail-eyebrow{font-size:.73rem;letter-spacing:.105em;text-transform:uppercase;color:#ffdfd9;font-weight:850}.hmt-detail-badge{background:#e30613;border:1px solid #fc6c75;align-self:flex-start;color:white;border-radius:5px;font-size:.72rem;padding:8px 11px;font-weight:900;letter-spacing:.03em}.hmt-detail-hero h1{font:600 clamp(31px,4.2vw,57px)/1.08 Georgia,'Times New Roman',serif;letter-spacing:-.025em;color:#fffdf8;margin:0}.hmt-detail-location{color:#f7dacf;font-size:1rem;margin:0}.hmt-detail-hero-summary{max-width:510px;color:#efe0d7;line-height:1.65;margin:0}.hmt-detail-hero-image{position:relative;margin:0;min-height:330px;background:#53433c}.hmt-detail-hero-image img{width:100%;height:100%;object-fit:cover;display:block;position:absolute;inset:0}.hmt-detail-image-note{position:absolute;bottom:14px;left:14px;right:14px;width:fit-content;max-width:calc(100% - 28px);padding:8px 11px;font-size:.74rem;background:rgba(31,23,24,.85);color:#fff;border-radius:5px}
.hmt-detail-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:5px}.hmt-detail-actions a{text-decoration:none;font-weight:800;border-radius:7px;padding:12px 17px;display:inline-flex;align-items:center;justify-content:center;min-height:45px;transition:filter .15s}.hmt-detail-actions a:hover{filter:brightness(1.1)}.hmt-detail-btn-main{background:#e30613;color:#fff!important}.hmt-detail-btn-alt{background:#fff7ec;color:#3c2129!important}
.hmt-detail-layout{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(265px,1fr);gap:20px;margin-top:22px}.hmt-detail-card{border:1px solid var(--hmt-d-border);background:var(--hmt-d-white);padding:clamp(23px,3vw,35px);border-radius:13px;min-width:0}.hmt-detail-card h2{font:600 clamp(23px,2.8vw,32px)/1.18 Georgia,'Times New Roman',serif;color:#2b2024;margin:0 0 19px}.hmt-detail-card p{line-height:1.75;color:#584c4d;margin:0 0 15px}.hmt-detail-kicker{font-weight:900;letter-spacing:.12em;font-size:.72rem;color:var(--hmt-d-red);margin-bottom:9px!important}.hmt-detail-facts{display:grid;gap:17px;margin:0}.hmt-detail-facts div{padding:0 0 15px;border-bottom:1px solid #eadfd2}.hmt-detail-facts dt{font-size:.77rem;text-transform:uppercase;letter-spacing:.06em;font-weight:800;color:#806c66;margin-bottom:7px}.hmt-detail-facts dd{margin:0;font-weight:600;color:#322729;line-height:1.6;overflow-wrap:anywhere}.hmt-detail-facts a{color:#9e1625;text-decoration:underline;text-underline-offset:3px}.hmt-detail-claim{margin-top:20px;border:1px dashed #cda9a3;border-radius:9px;padding:18px;background:#f3e8dd}.hmt-detail-claim h3{color:#3a2731;font-size:1.06rem;font-weight:800;margin:0 0 7px}.hmt-detail-claim p{font-size:.87rem;line-height:1.55;margin:0 0 9px}.hmt-detail-claim a{color:#9f1725;font-weight:900}.hmt-detail-bottom{display:flex;align-items:center;gap:14px;justify-content:space-between;margin-top:24px;padding:16px 5px;border-top:1px solid #ddd0c6}.hmt-detail-bottom a{color:#941926;text-decoration:none;font-weight:850}.hmt-detail-small{font-size:.81rem;color:#81706d;line-height:1.6}
@media(max-width:790px){.hmt-detail-hero{grid-template-columns:1fr}.hmt-detail-hero-image{height:270px;min-height:270px;order:-1}.hmt-detail-hero-copy{padding:27px 23px}.hmt-detail-layout{grid-template-columns:1fr}.hmt-detail-bottom{align-items:flex-start;flex-direction:column}.hmt-detail-hero h1{font-size:clamp(31px,7vw,44px)}}
@media(max-width:480px){.hmt-detail-page{padding:18px 12px 40px}.hmt-detail-actions a{flex:1 1 100%}.hmt-detail-hero-image{height:215px;min-height:215px}}
</style>
<main id="hmt-business-main" class="hmt-detail-page" aria-labelledby="hmt-business-title"><div class="hmt-detail-wrap">
  <nav class="hmt-detail-breadcrumb" aria-label="<?php echo esc_attr($label("İşletme yolu", "Business breadcrumb")); ?>"><a href="<?php echo esc_url($city_url); ?>">Zonguldak</a><span>›</span><a href="<?php echo esc_url($back); ?>"><?php echo esc_html($business['topic_label']); ?></a><span>›</span><span aria-current="page"><?php echo esc_html($business['title']); ?></span><?php if ($language_url): ?><span>›</span><a data-hmt-business-language href="<?php echo esc_url($language_url); ?>" hreflang="<?php echo $english ? 'tr' : 'en'; ?>" lang="<?php echo $english ? 'tr' : 'en'; ?>"><?php echo $label('English', 'Türkçe'); ?></a><?php endif; ?></nav>
  <section class="hmt-detail-hero"><div class="hmt-detail-hero-copy"><span class="hmt-detail-eyebrow"><?php echo esc_html($label("ZONGULDAK / İŞLETME REHBERİ", "ZONGULDAK / BUSINESS DIRECTORY")); ?></span><span class="hmt-detail-badge"><?php echo esc_html($business['label']); ?></span><h1 id="hmt-business-title"><?php echo esc_html($business['title']); ?></h1><p class="hmt-detail-location"><?php echo esc_html($business['district'].' · '.$business['category']); ?></p><p class="hmt-detail-hero-summary"><?php echo $label("Zonguldak'ta bu işletmeyi keşfedin; iletişim ve ulaşım bilgilerini tek yerden inceleyin.", "Explore this business in Zonguldak and find its contact information and directions in one place."); ?></p>
   <div class="hmt-detail-actions"><?php if ($phone!==''): ?><a class="hmt-detail-btn-main" href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($label("Telefonla Ara", "Call")); ?></a><?php endif; ?><a class="hmt-detail-btn-alt" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($label("Yol Tarifi Al", "Get directions")); ?></a></div>
  </div><figure class="hmt-detail-hero-image"><img src="<?php echo esc_url($business['photo']); ?>" alt="<?php echo esc_attr($business['illustrative'] && empty($business['real_selected_photo']) ? $label($business['topic_label'].' kategorisini temsil eden temsili görsel', 'Illustration for '.$business['topic_label']) : $label($business['title'].' kayıt görseli', $business['title'].' listing photo')); ?>" loading="eager" decoding="async"><?php if ($business['illustrative']): ?><figcaption class="hmt-detail-image-note"><?php echo esc_html($label("Temsili kategori görselidir; işletmenin gerçek fotoğrafı değildir.", !empty($business['real_selected_photo']) ? "Photo from the business listing." : "This image illustrates the category.")); ?></figcaption><?php endif; ?></figure></section>
  <div class="hmt-detail-layout"><article class="hmt-detail-card"><p class="hmt-detail-kicker"><?php echo esc_html($label("İŞLETMEYİ YAKINDAN TANIYIN", "ABOUT THE BUSINESS")); ?></p><h2><?php echo esc_html($label($business['title'].' hakkında','About '.$business['title'])); ?></h2><p><?php if ($english): ?><?php
        $area=$business['district'] !== '' ? $business['district'].', Zonguldak' : 'Zonguldak';
        echo esc_html(sprintf('%s is listed under %s in %s. This guide brings together the information you need to contact the business.', $business['title'], $business['category'], $area));
    ?><?php else: ?><?php echo esc_html($business['title']); ?>, Zonguldak'ın <?php echo esc_html($business['district']?:'ilgili'); ?> bölgesinde <?php echo esc_html($business['category']); ?> kategorisinde listeleniyor. Bu rehber, işletmeye ulaşabilmeniz için temel bilgileri bir araya getirir.<?php endif; ?></p><p><?php echo esc_html($intro[$business['topic']] ?? $label('Ziyaret öncesinde iletişim ve çalışma bilgilerini doğrudan işletmeden doğrulayın.', 'Confirm contact information and opening hours with the business before visiting.')); ?></p><div class="hmt-detail-claim"><h3><?php echo esc_html($label("İşletmeni Sahiplen", "Claim this business")); ?></h3><p><?php echo esc_html($label("Bu işletmenin yetkili sahibiysen rehber kaydının yönetimini talep edebilirsin. İşlem ücretsizdir; yöneticinin doğrulaması gerekir.", "If you are authorised to represent this business, you can request control of its directory listing. Claiming is free and requires administrator verification.")); ?></p><?php echo $claim; ?></div></article>
  <aside class="hmt-detail-card" aria-label="<?php echo esc_attr($label("İşletme iletişim bilgileri", "Business contact information")); ?>"><p class="hmt-detail-kicker"><?php echo esc_html($label("İLETİŞİM VE ULAŞIM", "CONTACT AND DIRECTIONS")); ?></p><h2><?php echo esc_html($label("İşletme bilgileri", "Business information")); ?></h2><dl class="hmt-detail-facts"><div><dt><?php echo esc_html($label("İl / İlçe", "Province / District")); ?></dt><dd>Zonguldak<?php echo $business['district']!=='' ? ' / '.esc_html($business['district']) : ''; ?></dd></div><div><dt><?php echo esc_html($label("Faaliyet alanı", "Business category")); ?></dt><dd><?php echo esc_html($business['category']); ?></dd></div><?php if ($addr!==''): ?><div><dt><?php echo esc_html($label("Adres", "Address")); ?></dt><dd><?php echo esc_html($addr); ?></dd></div><?php endif; ?><?php if ($phone!==''): ?><div><dt><?php echo esc_html($label("Telefon", "Phone")); ?></dt><dd><a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($business['phone']); ?></a></dd></div><?php endif; ?><?php if (!empty($business['website'])): ?><div><dt><?php echo esc_html($label("İnternet sitesi", "Website")); ?></dt><dd><a href="<?php echo esc_url($business['website']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($label("İşletmenin internet sitesine git", "Visit the business website")); ?></a></dd></div><?php endif; ?></dl><div class="hmt-detail-actions" style="margin-top:20px"><a class="hmt-detail-btn-main" href="<?php echo esc_url($map); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($label("Haritada Gör", "View on map")); ?></a></div></aside></div>
  <footer class="hmt-detail-bottom"><a href="<?php echo esc_url($back); ?>">← <?php echo esc_html($label($business['topic_label'].' rehberine dön','Back to the '.$business['topic_label'].' guide')); ?></a><span class="hmt-detail-small"><?php echo esc_html($label("Bilgiler değişmiş olabilir. Gitmeden önce işletmeden teyit edin.", "Details can change. Contact the business before visiting.")); ?></span></footer>
</div></main>
<?php get_footer();
