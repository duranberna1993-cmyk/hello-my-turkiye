#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
A=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-commerce.php
P=/opt/cpanel/ea-php83/root/usr/bin/php
[ -f "$F" ] && [ ! -L "$F" ] && [ -f "$A" ] && [ ! -L "$A" ]
printf '%s  %s\n' '7febd3ab2d5b78951073866b646fc7361025940459998e7e3c3874721292ecc0' "$F" '28d819f57fd92b5da5c2244e7ef3b4462b2b3ee71604827d76e9efbc2f032c31' "$A" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R112-BANNER-REQUEST.XXXXXXXX")
export B
cp -p "$F" "$B/original.php";cp -p "$A" "$B/admin.php"
cat > "$B/candidate.php" <<'HMT_PORTAL'
<?php
/** HMT verified-owner annual membership portal. No real payments or mail delivery. */
defined('ABSPATH') || exit;
final class HMT_Membership_Portal_108 {
    const TR='isletme-uyelikleri';
    const EN='business-memberships';
    const CPT='hmt_member_order';
    public static function boot(): void {
        add_shortcode('hmt_membership_portal',[__CLASS__,'render']);
        add_filter('body_class',static function($classes){
            if(!is_singular('page'))return $classes;
            $p=get_post(get_queried_object_id());
            if($p&&has_shortcode($p->post_content,'hmt_membership_portal'))$classes[]='hmt-membership-page';
            return $classes;
        });
        add_action('admin_post_hmt_membership_interest',[__CLASS__,'interest']);
        add_action('admin_post_hmt_membership_interest_review',[__CLASS__,'review']);
        add_action('admin_post_hmt_banner_pre_request',[__CLASS__,'banner_request']);
        add_action('admin_post_nopriv_hmt_banner_pre_request',[__CLASS__,'banner_request']);
        add_action('admin_post_hmt_banner_pre_review',[__CLASS__,'banner_review']);
        add_action('hmt_membership_admin_after_orders',[__CLASS__,'admin_banner_requests'],20);
        add_action('hmt_membership_admin_after_orders',[__CLASS__,'admin_interests']);
        add_filter('directorist_option',static function($value,$name){
            return $name==='disable_email_notification'&&function_exists('hmt_membership_pause_mail')?true:$value;
        },PHP_INT_MAX,2);
    }
    private static function lang(): string {
        return function_exists('pll_current_language')&&pll_current_language('slug')==='en'?'en':'tr';
    }
    private static function text($l,$tr,$en): string {return $l==='en'?$en:$tr;}
    public static function page_url(string $slug,string $lang,bool $draft_admin=false): string {
        if(!function_exists('pll_get_post')||!function_exists('pll_get_post_language'))return '';
        $p=get_page_by_path($slug,OBJECT,'page');
        if(!$p||pll_get_post_language($p->ID,'slug')!=='tr')return '';
        $id=$lang==='en'?(int)pll_get_post($p->ID,'en'):(int)$p->ID;
        $q=$id?get_post($id):null;
        if(!$q||$q->post_type!=='page'||$q->post_password!==''||pll_get_post_language($id,'slug')!==$lang)return '';
        if($lang==='en'&&(int)pll_get_post($id,'tr')!==(int)$p->ID)return '';
        if($q->post_status==='publish')return get_permalink($id);
        if($draft_admin&&$q->post_status==='draft'&&current_user_can('manage_options'))return (string)get_preview_post_link($id);
        return '';
    }
    public static function pair(int $id): ?array {
        if($id<=0||!function_exists('pll_get_post')||!function_exists('pll_get_post_language'))return null;
        if(get_post_type($id)!=='at_biz_dir'||get_post_status($id)!=='publish')return null;
        $tr=(int)pll_get_post($id,'tr');$en=(int)pll_get_post($id,'en');
        if(!$tr||!$en||$tr===$en||!in_array($id,[$tr,$en],true))return null;
        foreach(['tr'=>$tr,'en'=>$en] as $l=>$i){
            if(get_post_type($i)!=='at_biz_dir'||get_post_status($i)!=='publish'||pll_get_post_language($i,'slug')!==$l)return null;
        }
        if((int)pll_get_post($tr,'en')!==$en||(int)pll_get_post($en,'tr')!==$tr)return null;
        $source=(int)get_post_meta($en,'_hmt_listing_translation_source',true);
        if($source&&$source!==$tr)return null;
        return ['tr'=>$tr,'en'=>$en];
    }
    public static function owns(array $pair,int $uid): bool {
        if($uid<=0||!isset($pair['tr'],$pair['en']))return false;
        $owned=false;
        foreach($pair as $id){
            $v=(int)get_post_meta($id,'_hmt_claim_verified_user_id',true);
            if($v&&($v!==$uid||(int)get_post_field('post_author',$id)!==$uid))return false;
            if($v===$uid)$owned=true;
        }
        return $owned;
    }
    private static function safe_mode(): bool {
        return class_exists('HMT_Zonguldak_Listing_Tier_300')
            &&HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']===false
            &&has_filter('pre_wp_mail','hmt_membership_pause_mail');
    }
    private static function lock_name(int $id): string {return 'hmt_member_interest_pending_'.$id;}
    private static function lock(int $id){return get_option(self::lock_name($id),null);}
    private static function format(int $minor,string $lang): string {
        if($lang==='en')return 'TRY '.number_format($minor/100,$minor%100===0?0:2,'.',',');
        return number_format($minor/100,$minor%100===0?0:2,',','.').' TL';
    }
    private static function benefits(string $l,array $v): string {
        $html='<ul>';foreach($v as $pair)$html.='<li>'.esc_html(self::text($l,$pair[0],$pair[1])).'</li>';return $html.'</ul>';
    }
    private static function examples(string $l): string {
        $t=static function($tr,$en)use($l){return esc_html(HMT_Membership_Portal_108::text($l,$tr,$en));};
        $urls=[];
        for($i=1;$i<=5;$i++)$urls[]=esc_url(content_url('/uploads/hmt-membership-demo-r108f/photo-'.$i.'.jpg'));
        $name=$t('Örnek Anadolu Sofrası','Sample Anatolian Table');
        $address=$t('Örnek Mah., Tanıtım Sok. No: 00, Merkez (temsili)','Sample District, Demo Street No: 00, Central district (illustrative)');
        $phone='+90 (000) 000 00 00';
        $positions=[0,1,2,3,4];
        $labels=[['Restoran salonu','Restaurant interior'],['Yöresel yemekler','Regional dishes'],['Açık hava terası','Outdoor terrace'],['Yemek servisi','Food service'],['Aile oturma alanı','Family dining area']];
        $img=static function($pos,$label,$hidden=false)use($urls){
            return '<img class="hmt-demo-image-frame" src="'.$urls[$pos].'" alt="'.esc_attr($label).'" width="512" height="512" decoding="async"'.($hidden?' hidden':'').'>';
        };
        $h='<section class="hmt-demo-section" aria-labelledby="hmt-membership-title"><div class="hmt-demo-grid">';
        $h.='<article class="hmt-demo-panel hmt-demo-standard"><div class="hmt-demo-bar"><strong>'.$t('Standart kart örneği','Standard card example').'</strong><span>'.$t('ÜCRETSİZ','FREE').'</span></div><div class="hmt-demo-card"><div class="hmt-demo-photo-window">'.$img($positions[0],self::text($l,$labels[0][0],$labels[0][1])).'</div><div class="hmt-demo-content"><span class="hmt-demo-badge">'.$t('DOĞRULANMIŞ İŞLETME · ÖRNEK','VERIFIED BUSINESS · EXAMPLE').'</span><h3>'.$name.'</h3><p class="hmt-demo-meta">'.$t('Merkez · Restoran','Central district · Restaurant').'</p><dl class="hmt-demo-info"><div><dt>'.$t('Adres','Address').'</dt><dd>'.$address.'</dd></div><div><dt>'.$t('Telefon','Phone').'</dt><dd>'.esc_html($phone).'</dd></div></dl><div class="hmt-demo-actions"><span>'.$t('☎ Ara','☎ Call').'</span><span>'.$t('Haritada Gör','View on Map').'</span></div></div></div><p class="hmt-demo-caption">'.$t('Sade ve güvenilir görünürlük.','Simple and reliable visibility.').'</p></article>';
        $h.='<article class="hmt-demo-panel hmt-demo-plus"><div class="hmt-demo-bar"><strong>'.$t('Plus kart örneği','Plus card example').'</strong><span>PLUS</span></div><div class="hmt-demo-card"><div class="hmt-demo-gallery-real" data-hmt-demo-gallery><div class="hmt-demo-photo-window">';
        foreach($positions as $i=>$pos)$h.=$img($pos,self::text($l,$labels[$i][0],$labels[$i][1]),$i!==0);
        $h.='<button class="hmt-demo-arrow hmt-demo-arrow-prev" type="button" data-hmt-demo-prev aria-label="'.$t('Önceki fotoğraf','Previous photo').'">‹</button><button class="hmt-demo-arrow hmt-demo-arrow-next" type="button" data-hmt-demo-next aria-label="'.$t('Sonraki fotoğraf','Next photo').'">›</button><span class="hmt-demo-photo-count" data-hmt-demo-count aria-live="polite">1 / 5</span></div><div class="hmt-demo-thumb-row">';
        foreach($positions as $i=>$pos){
            $label=self::text($l,$labels[$i][0],$labels[$i][1]);
            $h.='<button class="hmt-demo-thumb" type="button" data-hmt-demo-thumb="'.($i).'" aria-label="'.esc_attr($label).'" aria-current="'.($i===0?'true':'false').'"><img src="'.$urls[$i].'" alt="" width="512" height="512" decoding="async"></button>';
        }
        $h.='</div></div><div class="hmt-demo-content"><span class="hmt-demo-badge">'.$t('PLUS PROFİL · ÖRNEK','PLUS PROFILE · EXAMPLE').'</span><h3>'.$name.'</h3><p class="hmt-demo-meta">'.$t('Merkez · Restoran','Central district · Restaurant').'</p><p class="hmt-demo-description">'.$t('Anadolu mutfağından özenle hazırlanan lezzetler, sıcak aile masaları ve açık hava terası. Günlük menü ve özel buluşmalar için samimi bir atmosfer.','Carefully prepared Anatolian dishes, welcoming family tables and an open-air terrace. A warm setting for daily menus and special gatherings.').'</p><dl class="hmt-demo-info"><div><dt>'.$t('Adres','Address').'</dt><dd>'.$address.'</dd></div><div><dt>'.$t('Telefon','Phone').'</dt><dd>'.esc_html($phone).'</dd></div><div><dt>WhatsApp</dt><dd>'.esc_html($phone).'</dd></div><div><dt>'.$t('Çalışma saatleri','Opening hours').'</dt><dd>'.$t('Her gün 09.00–22.00 (örnek)','Daily 09:00–22:00 (sample)').'</dd></div><div><dt>'.$t('Web sitesi','Website').'</dt><dd>www.ornek-isletme.example</dd></div><div><dt>'.$t('E-posta','Email').'</dt><dd>iletisim@ornek-isletme.example</dd></div></dl><div class="hmt-demo-feature-tags"><span>'.$t('Aile dostu','Family friendly').'</span><span>'.$t('Açık alan','Outdoor seating').'</span><span>'.$t('Rezervasyon','Reservations').'</span></div><div class="hmt-demo-social"><strong>'.$t('Sosyal medya (örnek)','Social media (sample)').'</strong><div><span>X</span><span>Instagram</span><span>Facebook</span><span>LinkedIn</span><span>TikTok</span></div></div><div class="hmt-demo-actions"><span>'.$t('☎ Ara','☎ Call').'</span><span>WhatsApp</span><span>'.$t('Haritada Gör','View on Map').'</span><span>'.$t('Web sitesi','Website').'</span><span class="hmt-demo-action-primary">'.$t('İşletmeyi Keşfet','Explore Business').'</span></div></div></div><p class="hmt-demo-caption">'.$t('İşletmeyi Keşfet: ziyaretçiler işletmenize özel sayfada galerinizi, adresinizi, saatlerinizi ve sosyal bağlantılarınızı inceleyebilir.','Explore Business: visitors can discover your gallery, location, hours and social links on your dedicated page.').'</p></article>';
        $h.='</div><p class="hmt-demo-note">'.$t('Bu işletme, fotoğrafları ve iletişim bilgileri tamamen hayalî örnektir. Yalnız galeri düğmeleri çalışır. Yayınlanan haklar üyeliğe ve işletme kategorisine göre uygulanır.','This business, its photographs and contact details are fictional examples. Only the gallery controls are interactive. Actual features depend on membership and business category.').'</p></section>';
        $js=<<<'HMT_GALLERY_JS'
<script>
(function(){
 document.querySelectorAll("[data-hmt-demo-gallery]").forEach(function(g){
  if(g.dataset.hmtdemoBound)return;
  g.dataset.hmtdemoBound="1";
  const slides=Array.from(g.querySelectorAll(".hmt-demo-image-frame")),thumbs=Array.from(g.querySelectorAll("[data-hmt-demo-thumb]")),count=g.querySelector("[data-hmt-demo-count]");
  if(slides.length!==5||thumbs.length!==5||!count)return;
  let index=0;
  function show(n){index=(n+slides.length)%slides.length;slides.forEach(function(s,i){s.hidden=i!==index});thumbs.forEach(function(t,i){t.setAttribute("aria-current",i===index?"true":"false")});count.textContent=(index+1)+" / "+slides.length}
  g.querySelector("[data-hmt-demo-prev]").addEventListener("click",function(){show(index-1)});
  g.querySelector("[data-hmt-demo-next]").addEventListener("click",function(){show(index+1)});
  thumbs.forEach(function(t,i){t.addEventListener("click",function(){show(i)})});
  g.addEventListener("keydown",function(e){if(e.key==="ArrowLeft"){e.preventDefault();show(index-1)}else if(e.key==="ArrowRight"){e.preventDefault();show(index+1)}});
  show(0);
 });
})();
</script>
HMT_GALLERY_JS;
        return $h.$js;
    }
    /** Demonstration only; samples never enter the live directory, campaign data or checkout. */
    private static function banner_examples(string $l): string {
        if(!class_exists('HMT_Membership_Admin_107')||!method_exists('HMT_Membership_Admin_107','banner_package_prices'))return '';
        $t=static function($tr,$en)use($l){return esc_html(HMT_Membership_Portal_108::text($l,$tr,$en));};
        $prices=HMT_Membership_Admin_107::banner_package_prices();
        $quote=$t('Teklif alın','Request a quote');
        $money=static function($scope,$key)use($prices,$l,$quote,$t){
            $p=(int)($prices[$scope][$key]??0);
            $months=(int)substr($key,strrpos($key,'_')+1);
            $daily=$months>0?(int)round($p/($months*30)):0;
            $display=$p>0?'<span class="hmt-ad-package-price">'.esc_html(HMT_Membership_Portal_108::format($p,$l)).'</span><small class="hmt-ad-daily">'.$t('Yaklaşık','Approx.').' '.esc_html(HMT_Membership_Portal_108::format($daily,$l)).$t('/gün','/day').'</small>':$quote;
            return '<button type="button" class="hmt-ad-pick" data-banner-scope="'.esc_attr($scope).'" data-banner-plan="'.esc_attr($key).'">'.$display.'<span class="hmt-ad-pick-label">'.$t('Seç →','Select →').'</span></button>';
        };
        $contact=self::page_url('iletisim',$l);
        $sample=static function($kind,$badge,$photo,$name,$area)use($t){
            $src=esc_url(content_url('/uploads/hmt-membership-demo-r108f/photo-'.(int)$photo.'.jpg'));
            return '<article class="hmtcb-card hmtcb-kind-'.esc_attr($kind).' hmt-ad-sample"><div class="hmtcb-tag-stack"><span class="hmtcb-badge">'.$badge.'</span></div><div class="hmtcb-media"><img src="'.$src.'" alt="'.$t('Temsili restoran fotoğrafı','Illustrative restaurant photograph').'" width="512" height="512" loading="lazy" decoding="async"><span class="hmtcb-image-note">'.$t('Temsili görsel','Illustrative image').'</span></div><div class="hmtcb-body"><p class="hmtcb-type">'.$t('Restoran · Örnek','Restaurant · Example').'</p><h3>'.$name.'</h3><p class="hmtcb-location">'.$area.'</p><div class="hmtcb-actions"><span class="hmtcb-link hmtcb-primary">'.$t('İşletmeyi Keşfet','Explore Business').'</span><span class="hmtcb-link hmtcb-secondary">'.$t('☎ Ara','☎ Call').'</span><span class="hmtcb-link hmtcb-secondary">'.$t('Haritada Gör','View on Map').'</span></div></div></article>';
        };
        $name=$t('Örnek Anadolu Sofrası','Sample Anatolian Table');
        $area=$t('Merkez · Düzce (örnek)','Central district · Düzce (example)');
        $h='<section class="hmt-membership-extra hmt-ad-offers" id="hmt-banner-packages"><div class="hmt-ad-heading"><span>'.$t('HELLO MY TÜRKİYE · SPONSORLUK','HELLO MY TÜRKİYE · SPONSORSHIP').'</span><h2>'.$t('İşletmeniz Daha Fazla Ziyaretçiyle Buluşsun','Introduce Your Business to More Visitors').'</h2><p>'.$t('İl ve konu vitrinlerinde reklam kartınızın görüneceği biçimi keşfedin. İşletme üyeliğinden tamamen bağımsızdır.','Explore how your advertising card will look in city and topic showcases. Advertising is separate from business membership.').'</p></div>';
        $h.='<div class="hmtcb-zone hmtcb-visual-v04 hmt-ad-example-zone"><div class="hmtcb-grid hmt-ad-three">';
        $h.=$sample('curated',$t('HELLO MY TÜRKİYE ÖNERİYOR','HELLO MY TÜRKİYE RECOMMENDS'),1,$name,$area);
        $h.=$sample('sponsor',$t('AYLIK SPONSOR','MONTHLY SPONSOR'),2,$name,$area);
        $h.=$sample('monthly',$t('GOLD SPONSOR','GOLD SPONSOR'),3,$name,$area);
        $h.='</div></div><div class="hmt-ad-rates-grid">';
        $h.='<article class="hmt-ad-rate hmt-ad-free"><h3>'.$t('Hello My Türkiye Öneriyor','Hello My Türkiye Recommends').'</h3><p class="hmt-ad-rate-lead">'.$t('Ücretsiz · Satın alınamaz','Free · Not for purchase').'</p><p>'.$t('Editörlerimizin seçtiği işletmelere hediye görünürlük.','Complimentary visibility for businesses selected by our editors.').'</p></article>';
        $h.='<article class="hmt-ad-rate hmt-ad-monthly"><h3>'.$t('Aylık Sponsor','Monthly Sponsor').'</h3><p class="hmt-ad-rate-lead">'.$t('1 aylık reklam paketi','1-month advertising package').'</p><dl><div><dt>'.$t('İl ana sayfası','City homepage').'</dt><dd>'.$money('city_home','monthly_1').'</dd></div><div><dt>'.$t('İl konu sayfası','City topic page').'</dt><dd>'.$money('city_topic','monthly_1').'</dd></div></dl></article>';
        $h.='<article class="hmt-ad-rate hmt-ad-gold"><h3>Gold Sponsor</h3><p class="hmt-ad-rate-lead">'.$t('3 · 6 · 9 · 12 aylık paketler','3 · 6 · 9 · 12-month packages').'</p><div class="hmt-ad-table-scroll"><table><thead><tr><th>'.$t('Süre','Period').'</th><th>'.$t('İl ana','City').'</th><th>'.$t('Konu','Topic').'</th></tr></thead><tbody>';
        foreach([3,6,9,12] as $m)$h.='<tr><th>'.$m.' '.$t('ay','mo.').'<small class="hmt-ad-discount">'.($l==='en'?HMT_Membership_Admin_107::GOLD_DISCOUNTS[$m].'% off':'%'.HMT_Membership_Admin_107::GOLD_DISCOUNTS[$m].' indirim').'</small></th><td>'.$money('city_home','gold_'.$m).'</td><td>'.$money('city_topic','gold_'.$m).'</td></tr>';
        $h.='</tbody></table></div></article></div>';
        $h.='<div class="hmt-ad-corporate"><div class="hmt-ad-corporate-preview hmtcb-zone hmtcb-visual-v04 hmt-ad-example-zone"><div class="hmtcb-grid hmt-ad-single">'.$sample('monthly',$t('KURUMSAL GOLD SPONSOR','CORPORATE GOLD SPONSOR'),4,$t('Örnek Anadolu Markası','Sample Anatolian Brand'),$t('Türkiye geneli · Örnek','Nationwide · Example')).'</div></div><div class="hmt-ad-corporate-rates"><span class="hmt-ad-eyebrow">'.$t('KURUMSAL MARKALARA ÖZEL','FOR CORPORATE BRANDS').'</span><h3>'.$t('Kurumsal Gold Sponsor','Corporate Gold Sponsor').'</h3><p>'.$t('Türkiye ana sayfası ve Şehirler sayfası için ayrı 3, 6, 9 ve 12 aylık paketler.','Separate 3, 6, 9 and 12-month packages for the Türkiye homepage and Cities page.').'</p><div class="hmt-ad-table-scroll"><table><thead><tr><th>'.$t('Süre','Period').'</th><th>'.$t('Türkiye ana sayfası','Türkiye homepage').'</th><th>'.$t('Şehirler','Cities').'</th></tr></thead><tbody>';
        foreach([3,6,9,12] as $m)$h.='<tr><th>'.$m.' '.$t('ay','mo.').'</th><td>'.$money('national_home','gold_'.$m).'</td><td>'.$money('cities','gold_'.$m).'</td></tr>';
        $h.='</tbody></table></div></div></div><p class="hmt-ad-disclaimer">'.$t('Görseller ve işletme adları tamamen temsilidir. Tutarlar toplam paket bedelidir. Günlük ortalamalar bilgi amaçlı, 30 günlük ay üzerinden hesaplanır. Reklamlar müsaitlik ve yönetici onayına tabidir; ücretli yerleşimler açıkça sponsorlu olarak etiketlenir. Ödeme henüz aktif değildir.','Images and business names are illustrative only. Prices are total package amounts. Daily equivalents are illustrative and based on a 30-day month. Advertising is subject to availability and approval; paid placements are labelled as sponsored. Payments are not yet enabled.').'</p>';
        $h.=self::banner_request_form($l);
        return $h.'</section>';
    }
    private static function banner_scopes(string $l): array {
        return [
            'national_home'=>self::text($l,'Türkiye ana sayfası','Türkiye homepage'),
            'cities'=>self::text($l,'Şehirler sayfası','Cities page'),
            'city_home'=>self::text($l,'İl ana sayfası','City homepage'),
            'city_topic'=>self::text($l,'İl konu sayfası','City topic page')
        ];
    }
    private static function banner_plan_title(string $l,string $scope,string $plan): string {
        if($plan==='monthly_1')return self::text($l,'Aylık Sponsor · 1 ay','Monthly Sponsor · 1 month');
        $m=(int)substr($plan,5);
        $title=in_array($scope,['national_home','cities'],true)?self::text($l,'Kurumsal Gold Sponsor','Corporate Gold Sponsor'):'Gold Sponsor';
        return $title.' · '.$m.' '.self::text($l,'ay','months');
    }
    /** The public request list uses only verified ready topics. Health advertising is excluded. */
    private static function banner_targets(string $l): array {
        $out=[];
        if(!class_exists('HMT_Registry'))return $out;
        $catalog=HMT_Registry::catalog();
        $ready=get_option('hmt_public_topic_sitemap_v1',[]);
        if(!is_array($ready))$ready=[];
        $labels=[
            'places'=>['Gezilecek Yerler','Places to Visit'],'holiday_planner'=>['Tatil Planlayıcı','Holiday Planner'],'events'=>['Etkinlik ve Deneyimler','Events & Experiences'],'restaurants'=>['Restoranlar','Restaurants'],'accommodation'=>['Konaklama','Accommodation'],'beaches'=>['Deniz ve Plajlar','Sea & Beaches'],'transport'=>['Ulaşım','Transport'],'history'=>['Tarih ve Kültür','History & Culture'],'shopping'=>['Alışveriş','Shopping'],'education'=>['Eğitim','Education'],'economy'=>['Ekonomi ve OSB','Economy & Industrial Zones'],'municipality'=>['Belediyecilik','Municipal Services'],'sports'=>['Spor','Sports'],'about'=>['Hakkında','About']
        ];
        foreach((array)($catalog['provinces']??[]) as $city=>$p){
            if(!is_string($city)||!preg_match('~^[a-z0-9-]+$~D',$city)||!is_array($p)||empty($p['tr']))continue;
            $topics=[];
            $approved=is_array($ready[$city]['tr']??null)?$ready[$city]['tr']:[];
            foreach($labels as $k=>$v)if(($approved[$k]??false)===true)$topics[$k]=self::text($l,$v[0],$v[1]);
            $out[$city]=['name'=>(string)($p[$l]??$p['tr']),'topics'=>$topics];
        }
        return $out;
    }
    public static function banner_request_scope_valid(string $scope,string $plan,string $city,string $topic,string $position): bool {
        if(!class_exists('HMT_Membership_Admin_107')||!in_array($plan,HMT_Membership_Admin_107::banner_package_keys($scope),true))return false;
        if(!class_exists('HMT_Central_Banner_Pilot'))return false;
        if(in_array($scope,['national_home','cities'],true))return $city===''&&$topic===''&&in_array($position,['top','bottom'],true)&&HMT_Central_Banner_Pilot::campaign_scope('turkiye','home');
        $targets=self::banner_targets('tr');
        if(!isset($targets[$city])||!HMT_Registry::verified_page_id($city,'tr')||!HMT_Registry::translation_id($city,'tr'))return false;
        if($scope==='city_home')return $topic===''&&in_array($position,['middle','bottom'],true)&&HMT_Central_Banner_Pilot::campaign_scope($city,'home');
        if($scope==='city_topic')return isset($targets[$city]['topics'][$topic])&&in_array($position,['top','bottom'],true)&&HMT_Central_Banner_Pilot::campaign_scope($city,$topic)&&(!function_exists('hmt_search_ready')||hmt_search_ready($city,$topic,'tr'));
        return false;
    }
    private static function banner_request_form(string $l): string {
        if(!self::safe_mode())return '';
        $t=static function($tr,$en)use($l){return esc_html(HMT_Membership_Portal_108::text($l,$tr,$en));};
        $prices=HMT_Membership_Admin_107::banner_package_prices();$scopes=self::banner_scopes($l);$targets=self::banner_targets($l);
        $ui=[];
        foreach($scopes as $scope=>$label){
            $ui[$scope]=['name'=>$label,'plans'=>[]];
            foreach($prices[$scope] as $key=>$minor)$ui[$scope]['plans'][$key]=['label'=>self::banner_plan_title($l,$scope,$key),'price'=>$minor>0?self::format($minor,$l):self::text($l,'Teklif alın','Request a quote'),'minor'=>$minor];
        }
        $json=wp_json_encode(['scopes'=>$ui,'targets'=>$targets,'positions'=>['top'=>self::text($l,'Üst vitrin','Top showcase'),'middle'=>self::text($l,'Orta vitrin','Middle showcase'),'bottom'=>self::text($l,'Alt vitrin','Bottom showcase')]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(!is_string($json))return '';
        $status=isset($_GET['hmt_banner_result'])&&is_string($_GET['hmt_banner_result'])?sanitize_key(wp_unslash($_GET['hmt_banner_result'])):'';
        $h='<div class="hmt-ad-request-box" id="hmt-banner-request" data-hmt-banner-ui="'.esc_attr($json).'"><h3>'.$t('Reklam Başvurusu','Advertising Request').'</h3><p>'.$t('Yukarıdan paketinizi seçin. Bilgilerinizi doldurun; başvurunuz yönetici değerlendirmesine iletilecektir.','Select your package above and complete your details. Your request will be reviewed by an administrator.').'</p>';
        if($status==='sent')$h.='<p class="hmt-ad-request-success" role="status">'.$t('Ön talebiniz alındı. Henüz ödeme veya rezervasyon yapılmadı.','Your request has been received. No payment or reservation has been made.').'</p>';
        if($status==='test')$h.='<p class="hmt-ad-request-success" role="status">'.$t('Yönetici test talebi kaydedildi. Gerçek başvuru veya ödeme değildir.','Administrator test request saved. This is not a real request or payment.').'</p>';
        $h.='<form class="hmt-ad-request-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_banner_pre_request"><input type="hidden" name="locale" value="'.esc_attr($l).'"><input type="hidden" name="quote_minor" value="">'.wp_nonce_field('hmt_banner_pre_request','_hmt_banner_nonce',true,false);
        $h.='<div class="hmt-ad-honeypot" aria-hidden="true"><label>Website confirmation<input type="text" name="website_confirm" value="" tabindex="-1" autocomplete="off"></label></div><div class="hmt-ad-form-grid">';
        $h.='<label>'.$t('Reklam alanı','Advertising area').'<select name="scope" required><option value="">'.$t('Seçiniz','Select').'</option>';
        foreach($scopes as $key=>$label)$h.='<option value="'.esc_attr($key).'">'.esc_html($label).'</option>';
        $h.='</select></label><label>'.$t('Paket ve süre','Package and duration').'<select name="package" required><option value="">'.$t('Önce alanı seçin','Select area first').'</option></select></label>';
        $h.='<label data-hmt-request-city hidden>'.$t('İl','Province').'<select name="city" disabled><option value="">'.$t('Seçiniz','Select').'</option>';
        foreach($targets as $key=>$row)$h.='<option value="'.esc_attr($key).'">'.esc_html($row['name']).'</option>';
        $h.='</select></label><label data-hmt-request-topic hidden>'.$t('Konu sayfası','Topic page').'<select name="topic" disabled><option value="">'.$t('Önce ili seçin','Select province first').'</option></select></label>';
        $h.='<label>'.$t('Vitrin konumu','Showcase position').'<select name="position" required><option value="">'.$t('Seçiniz','Select').'</option></select></label><label>'.$t('Tercih edilen başlangıç','Preferred start').'<input type="date" name="start_date" min="'.esc_attr(current_time('Y-m-d')).'" required></label>';
        $h.='<label>'.$t('İşletme / marka adı','Business / brand name').'<input name="business_name" type="text" required maxlength="120" autocomplete="organization"></label><label>'.$t('İletişim kişisi','Contact person').'<input name="contact_name" type="text" required maxlength="80" autocomplete="name"></label><label>'.$t('E-posta','Email').'<input name="email" type="email" required maxlength="120" autocomplete="email"></label><label>'.$t('Telefon (isteğe bağlı)','Phone (optional)').'<input name="phone" type="tel" maxlength="30" autocomplete="tel"></label>';
        $h.='</div><div class="hmt-ad-request-total"><strong>'.$t('Seçilen paket','Selected package').'</strong><span data-hmt-request-total aria-live="polite">'.$t('Henüz seçilmedi','Not yet selected').'</span></div><p class="hmt-ad-request-notice">'.$t('Bilgileriniz sadece talebinizi incelemek ve size dönüş yapmak için kullanılacaktır. Bu işlem ödeme veya kesin reklam rezervasyonu oluşturmaz.','Your details will be used only to review your request and contact you. This does not create a payment or a confirmed advertising reservation.').'</p><button class="hmt-membership-button" type="submit">'.$t('Ön Talebi Gönder','Submit Request').'</button></form></div>';
        $js=<<<'HMT_REQUEST_JS'
<script>
(function(){
 const box=document.getElementById("hmt-banner-request");if(!box||box.dataset.hmtBound)return;box.dataset.hmtBound="1";
 const wrap=box.closest(".hmt-ad-offers"),form=box.querySelector("form"),cfg=JSON.parse(box.dataset.hmtBannerUi),scope=form.elements.scope,plan=form.elements.package,city=form.elements.city,topic=form.elements.topic,position=form.elements.position,quote=form.elements.quote_minor,total=box.querySelector("[data-hmt-request-total]");
 const empty=scope.options[0].textContent;
 function fill(sel,entries,keep){sel.replaceChildren(new Option(empty,""));Object.entries(entries).forEach(([v,label])=>sel.add(new Option(label,v)));if(Object.prototype.hasOwnProperty.call(entries,keep))sel.value=keep}
 function showField(el,show){const label=el.closest("label");label.hidden=!show;el.disabled=!show;el.required=show;if(!show)el.value=""}
 function topics(){const list=cfg.targets[city.value]?.topics||{};fill(topic,list,topic.value)}
 function updatePrice(){const s=cfg.scopes[scope.value],p=s?.plans[plan.value];quote.value=p?String(p.minor):"";total.textContent=p?s.name+" · "+p.label+" · "+p.price:empty;wrap.querySelectorAll("[data-banner-scope]").forEach(b=>{const selected=b.dataset.bannerScope===scope.value&&b.dataset.bannerPlan===plan.value;b.setAttribute("aria-pressed",selected?"true":"false")})}
 function updateScope(wanted){const s=scope.value,old=position.value;fill(plan,Object.fromEntries(Object.entries(cfg.scopes[s]?.plans||{}).map(([k,v])=>[k,v.label])),wanted||plan.value);const local=s==="city_home"||s==="city_topic";const available=Object.fromEntries(Object.entries(cfg.targets).filter(([k,v])=>s!=="city_topic"||Object.keys(v.topics).length>0).map(([k,v])=>[k,v.name]));fill(city,available,city.value);showField(city,local);showField(topic,s==="city_topic");if(s==="city_topic")topics();const positions=s==="city_home"?["middle","bottom"]:s?["top","bottom"]:[];fill(position,Object.fromEntries(positions.map(k=>[k,cfg.positions[k]])),old);updatePrice()}
 scope.addEventListener("change",()=>updateScope(""));plan.addEventListener("change",updatePrice);city.addEventListener("change",topics);
 wrap.querySelectorAll("button[data-banner-scope]").forEach(b=>{b.setAttribute("aria-pressed","false");b.addEventListener("click",()=>{scope.value=b.dataset.bannerScope;updateScope(b.dataset.bannerPlan);box.scrollIntoView({behavior:"smooth",block:"start"});(city.disabled?position:city).focus({preventScroll:true})})});updateScope("");
})();
</script>
HMT_REQUEST_JS;
        return $h.$js;
    }
    private static function banner_post_text(string $key,int $limit): string {
        $raw=$_POST[$key]??'';
        if(!is_string($raw))return '';
        $v=trim(sanitize_text_field(wp_unslash($raw)));
        return strlen($v)<=$limit?$v:'';
    }
    public static function banner_request(): void {
        if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!self::safe_mode())wp_die('Ön talep geçici olarak kapalı.','',403);
        check_admin_referer('hmt_banner_pre_request','_hmt_banner_nonce');
        if(!empty($_POST['website_confirm']))wp_die('Talep doğrulanamadı.','',422);
        $l=self::banner_post_text('locale',2);if(!in_array($l,['tr','en'],true))wp_die('Geçersiz dil.','',422);
        $public=self::page_url(self::TR,$l,false);
        $url=$public?:self::page_url(self::TR,$l,true);
        $test=$public==='';
        if($url===''||($test&&!current_user_can('manage_options')))wp_die('Başvuru henüz yayınlanmadı.','',403);
        $scope=self::banner_post_text('scope',32);$plan=self::banner_post_text('package',20);
        $city=self::banner_post_text('city',40);$topic=self::banner_post_text('topic',40);$position=self::banner_post_text('position',12);
        if(!self::banner_request_scope_valid($scope,$plan,$city,$topic,$position))wp_die('Reklam alanı veya paket geçersiz.','',422);
        $amount=HMT_Membership_Admin_107::banner_package_price($scope,$plan);
        if($amount===null)wp_die('Paket bulunamadı.','',422);
        $quote=$_POST['quote_minor']??'';
        if(!is_string($quote)||!preg_match('/^[0-9]{1,9}$/D',$quote)||(int)$quote!==$amount)wp_die('Paket fiyatı değişmiş olabilir. Sayfayı yenileyip tekrar seçin.','',409);
        $start=self::banner_post_text('start_date',10);$today=current_time('Y-m-d');
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$start);
        if(!$dt||$dt->format('Y-m-d')!==$start||$start<$today||$start>(new DateTimeImmutable($today))->modify('+1 year')->format('Y-m-d'))wp_die('Başlangıç tarihi geçersiz.','',422);
        $months=(int)substr($plan,strrpos($plan,'_')+1);
        $name=self::banner_post_text('business_name',300);$person=self::banner_post_text('contact_name',200);
        $email=self::banner_post_text('email',120);$phone=self::banner_post_text('phone',30);
        if($name===''||$person===''||!is_email($email)||strlen($phone)>30||($phone!==''&&!preg_match('/^[0-9+(). -]{7,30}$/D',$phone)))wp_die('İletişim bilgileri eksik veya geçersiz.','',422);
        $ip=(string)($_SERVER['REMOTE_ADDR']??'');if(!filter_var($ip,FILTER_VALIDATE_IP))$ip='unknown';
        $rate='hmt_banner_r_'.substr(hash_hmac('sha256',$ip,wp_salt('nonce')),0,32);
        $n=(int)get_transient($rate);if($n>=5)wp_die('Çok fazla talep. Daha sonra tekrar deneyin.','',429);
        set_transient($rate,$n+1,HOUR_IN_SECONDS);
        $dedupe='hmt_banner_d_'.substr(hash_hmac('sha256',implode('|',[$email,$name,$scope,$plan,$city,$topic,$position,$start,$test?'test':'live']),wp_salt('nonce')),0,32);
        if(get_transient($dedupe))wp_die('Bu talep kısa süre önce gönderildi.','',409);
        $meta=['_hmt_order_mode'=>$test?'banner_interest_test':'banner_interest','_hmt_order_state'=>'banner_interest_pending','_hmt_order_price_minor'=>$amount,'_hmt_order_currency'=>'TRY','_hmt_order_plan'=>$plan,'_hmt_banner_scope'=>$scope,'_hmt_banner_city'=>$city,'_hmt_banner_topic'=>$topic,'_hmt_banner_position'=>$position,'_hmt_banner_months'=>$months,'_hmt_banner_start_preference'=>$start,'_hmt_banner_business'=>$name,'_hmt_banner_contact'=>$person,'_hmt_banner_email'=>$email,'_hmt_banner_phone'=>$phone,'_hmt_banner_locale'=>$l];
        $id=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_title'=>$test?'HMT Banner Test Talebi':'HMT Banner Ön Talebi','post_author'=>get_current_user_id(),'meta_input'=>$meta],true);
        if(is_wp_error($id)||!$id)wp_die('Talep kaydedilemedi.','',500);
        foreach($meta as $k=>$v)if((string)get_post_meta($id,$k,true)!==(string)$v){wp_delete_post($id,true);wp_die('Talep kaydı doğrulanamadı.','',500);}
        set_transient($dedupe,$id,10*MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg('hmt_banner_result',$test?'test':'sent',$url).'#hmt-banner-request');exit;
    }
    public static function banner_review(): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $id=isset($_POST['order_id'])&&is_scalar($_POST['order_id'])?absint($_POST['order_id']):0;
        check_admin_referer('hmt_banner_pre_review_'.$id);
        if(get_post_type($id)!==self::CPT||get_post_status($id)!=='private'||!in_array(get_post_meta($id,'_hmt_order_mode',true),['banner_interest','banner_interest_test'],true))wp_die('Talep bulunamadı.','',404);
        $decision=self::banner_post_text('decision',12);
        if(!in_array($decision,['reviewed','declined'],true)||get_post_meta($id,'_hmt_order_state',true)!=='banner_interest_pending'||!update_post_meta($id,'_hmt_order_state','banner_interest_'.$decision,'banner_interest_pending'))wp_die('Talep geçersiz veya sonuçlanmış.','',409);
        update_post_meta($id,'_hmt_banner_reviewed_at',current_time('mysql',true));
        wp_safe_redirect(admin_url('edit.php?post_type=at_biz_dir&page=hmt-membership-commerce'));exit;
    }
    public static function admin_banner_requests(): void {
        if(!current_user_can('manage_options'))return;
        echo '<hr><h2>Banner ön talepleri</h2><p>Başvurular yalnızca burada görünür. İncelendi veya reddedildi işlemi ödeme almaz, reklamı yayınlamaz ve alan rezervasyonu yapmaz.</p>';
        $rows=get_posts(['post_type'=>self::CPT,'post_status'=>'private','posts_per_page'=>50,'meta_query'=>[['key'=>'_hmt_order_mode','value'=>['banner_interest','banner_interest_test'],'compare'=>'IN']],'orderby'=>'date','order'=>'DESC']);
        echo '<div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th>Talep</th><th>İşletme / iletişim</th><th>Alan ve paket</th><th>Tercih edilen başlangıç</th><th>Teklif anındaki fiyat</th><th>Durum / işlem</th></tr></thead><tbody>';
        if(!$rows)echo '<tr><td colspan="6">Henüz banner ön talebi yok.</td></tr>';
        $scopes=self::banner_scopes('tr');$targets=self::banner_targets('tr');
        foreach($rows as $p){
            $id=(int)$p->ID;$get=static fn($key)=>(string)get_post_meta($id,$key,true);
            $scope=$get('_hmt_banner_scope');$plan=$get('_hmt_order_plan');$city=$get('_hmt_banner_city');$topic=$get('_hmt_banner_topic');$pos=$get('_hmt_banner_position');$state=$get('_hmt_order_state');$price=(int)$get('_hmt_order_price_minor');
            $place=($scopes[$scope]??$scope).' · '.($targets[$city]['name']??$city).' '.($targets[$city]['topics'][$topic]??$topic).' · '.(['top'=>'Üst','middle'=>'Orta','bottom'=>'Alt'][$pos]??$pos);
            echo '<tr><td>#'.absint($id).($get('_hmt_order_mode')==='banner_interest_test'?' · TEST':'').'<br>'.esc_html($p->post_date).'</td><td>'.esc_html($get('_hmt_banner_business')).'<br>'.esc_html($get('_hmt_banner_contact')).'<br>'.esc_html($get('_hmt_banner_email')).'<br>'.esc_html($get('_hmt_banner_phone')).'</td><td>'.esc_html($place).'<br>'.esc_html(self::banner_plan_title('tr',$scope,$plan)).'</td><td>'.esc_html($get('_hmt_banner_start_preference')).'</td><td>'.esc_html($price>0?self::format($price,'tr'):'Teklif alın').'</td><td>'.esc_html(['banner_interest_pending'=>'Bekliyor','banner_interest_reviewed'=>'İncelendi','banner_interest_declined'=>'Reddedildi'][$state]??'İncele');
            if($state==='banner_interest_pending'){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_banner_pre_review"><input type="hidden" name="order_id" value="'.absint($id).'">';wp_nonce_field('hmt_banner_pre_review_'.$id);echo '<p><button class="button" name="decision" value="reviewed">İncelendi</button> <button class="button" name="decision" value="declined">Reddet</button></p></form>';}
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    public static function render(): string {
        if(!class_exists('HMT_Zonguldak_Listing_Tier_300'))return '';
        $l=self::lang();$offer=HMT_Zonguldak_Listing_Tier_300::membership_offer();
        $login=self::page_url('sign-in-2',$l);
        $add=self::page_url('listeleme-ekle',$l);
        $claim=self::page_url('isletme-sahiplen-basvuru',$l);
        $directory=self::page_url('tum-listelemeler',$l);
        $portal=self::page_url(self::TR,$l,true);
        $t=static function($tr,$en)use($l){return esc_html(HMT_Membership_Portal_108::text($l,$tr,$en));};
        $free=[['İlgili il ve rehberde standart işletme kaydı','Standard business entry in the relevant city and guide'],['Ücretsiz sahiplenme ve yönetici onaylı yönetim','Free claim and administrator-reviewed management'],['Temel iletişim ve konum bilgileri','Basic contact and location details'],['Bir fotoğraf ve temel tanıtım alanları','One photo and basic profile fields']];
        $plus=[['Standart üyeliğin tüm hakları','All Standard membership benefits'],['Hello My Türkiye içinde işletmenize özel, kendinize ait detaylı tanıtım sayfası','Your own dedicated business profile page within Hello My Türkiye'],['İşletmeyi Keşfet ile açılan profil, kapak ve geniş fotoğraf galerisi','Explore Business opens your dedicated profile with cover and expanded photo gallery'],['Ayrıntılı tanıtım ve uygun iletişim bağlantıları','Detailed description and applicable contact links'],['İşletmeye uygun hizmet, ürün ve rezervasyon alanları','Applicable services, products and booking fields'],['365 gün Plus üyelik; ayrı banner teklifleri','365-day Plus membership; separate banner offers']];
        $h='<div class="hmt-membership-portal"><header class="hmt-membership-hero"><span>HELLO MY TÜRKİYE · '.$t('İŞLETME ÜYELİKLERİ','BUSINESS MEMBERSHIPS').'</span><h1 id="hmt-membership-title">'.$t('İşletmeniz Türkiye ile Buluşsun','Let Türkiye Discover Your Business').'</h1><p>'.$t('81 il. Sınırsız keşif. Standart ve Plus üyeliklerde işletmenizin ziyaretçilere nasıl görüneceğini keşfedin.','81 provinces. Endless discovery. Discover how visitors will see your business with Standard and Plus.').'</p></header>';
        $h.=self::examples($l);
        $h.='<div class="hmt-membership-grid" id="hmt-membership-plans"><article class="hmt-membership-card"><h2>'.$t('Standart','Standard').'</h2><p class="hmt-membership-price">'.esc_html(self::format(0,$l)).'</p><p>'.$t('Sahiplen veya işletmeni ekle','Claim or add your business').'</p>'.self::benefits($l,$free);
        if($add!=='')$h.='<a class="hmt-membership-button" href="'.esc_url($add).'">'.$t('İşletme Ekle','Add Business').'</a>';
        if($claim!=='')$h.='<a class="hmt-membership-textlink" href="'.esc_url($claim).'">'.$t('Mevcut işletmemi sahiplen','Claim my existing business').'</a>';
        $h.='</article><article class="hmt-membership-card hmt-membership-plus"><h2>Plus</h2><p class="hmt-membership-price">'.esc_html(self::format((int)$offer['plus_minor'],$l)).'<small>'.$t('/ yıl','/ year').'</small></p><p class="hmt-membership-monthly">'.$t('Aylık karşılığı yaklaşık','Monthly equivalent approx.').' <strong>'.esc_html(self::format((int)round((int)$offer['plus_minor']/12),$l)).'</strong><span>'.$t('Yıllık tek ödeme.','Billed annually in one payment.').'</span></p><p>'.$t('Daha kapsamlı işletme profili','A richer business profile').'</p>'.self::benefits($l,$plus).'<p class="hmt-membership-note">'.$t('Ön talep ücretsizdir. Ödeme henüz açılmamıştır.','Registering interest is free. Payments are not yet enabled.').'</p><a class="hmt-membership-button" href="#hmt-membership-interest">'.$t('Plus Ön Talep','Register Plus Interest').'</a></article></div>';
        $h.=self::banner_examples($l);
        $h.='<section class="hmt-membership-extra" id="hmt-membership-interest"><h2>'.$t('İşletmeniz için Plus ön talebi','Register Plus interest for your business').'</h2>';
        if(!is_user_logged_in()){
            $h.='<p>'.$t('Ön talep oluşturmak için işletme sahibi hesabınızla giriş yapın.','Sign in with your verified business owner account to register interest.').'</p>';
            if($login!==''){
                $url=$portal!==''?add_query_arg('redirect_to',$portal,$login):$login;
                $h.='<a class="hmt-membership-button" href="'.esc_url($url).'">'.$t('Giriş Yap / Üye Ol','Sign In / Register').'</a>';
            }
        }else{
            $uid=get_current_user_id();
            $ids=get_posts(['post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>50,'fields'=>'ids','meta_key'=>'_hmt_claim_verified_user_id','meta_value'=>$uid,'suppress_filters'=>true]);
            $seen=[];$count=0;
            foreach($ids as $id){
                $pair=self::pair((int)$id);
                if(!$pair||isset($seen[$pair['tr']])||!self::owns($pair,$uid))continue;
                $root=$pair['tr'];$seen[$root]=true;$count++;
                $h.='<div class="hmt-membership-owner"><strong>'.esc_html(get_the_title($pair[$l])).'</strong>';
                if(self::lock($root)!==null){$h.='<span>'.$t('Ön talep inceleniyor','Interest request pending').'</span>';}
                elseif(self::safe_mode()&&$portal!==''&&!is_preview()&&get_post_status(get_queried_object_id())==='publish'){
                    $h.='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_membership_interest"><input type="hidden" name="listing" value="'.esc_attr((string)$root).'"><input type="hidden" name="lang" value="'.esc_attr($l).'">'.wp_nonce_field('hmt_membership_interest_'.$root,'_wpnonce',true,false).'<button class="hmt-membership-button" type="submit">'.$t('Ücretsiz ön talep bırak','Register interest for free').'</button></form>';
                }else{$h.='<span>'.$t('Ön talep formu henüz yayında değil.','Interest form is not live yet.').'</span>';}
                $h.='</div>';
            }
            if($count===0){$h.='<p>'.$t('Henüz doğrulanmış işletmen bulunmuyor. Mevcut işletmeni ücretsiz sahiplen veya işletme ekle.','You have no verified business yet. Claim an existing listing for free or add one.').'</p>';if($directory!=='')$h.='<a class="hmt-membership-button" href="'.esc_url($directory).'">'.$t('İşletme Rehberi','Business directory').'</a>';}
        }
        $h.='</section></div>';
        $h.='<style>.hmt-membership-portal{--hmmp-b:#a3263a;--hmmp-dark:#772135;--hmmp-bg:#fff8f4;--hmmp-gold:#b88b42;--hmmp-ink:#392a2a;max-width:1150px;margin:36px auto;padding:0 18px;color:var(--hmmp-ink);font-family:Tienne,Georgia,serif}
.hmt-membership-portal .hmt-membership-hero{position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(135deg,#fffaf5,#f9eee4);border:1px solid #dfc7a9;border-radius:20px;padding:36px 36px 32px;text-align:center;margin-bottom:30px;box-shadow:0 8px 24px #55251609}
.hmt-membership-hero:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.14;background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2296%22%20height%3D%2296%22%20viewBox%3D%220%200%2096%2096%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-width%3D%221.3%22%3E%3Cpath%20d%3D%22M48%208%2057%2030%2080%2016%2066%2039%2088%2048%2066%2057%2080%2080%2057%2066%2048%2088%2039%2066%2016%2080%2030%2057%208%2048%2030%2039%2016%2016%2039%2030Z%22%2F%3E%3Cpath%20d%3D%22M48%2026%2070%2048%2048%2070%2026%2048Z%22%2F%3E%3Ccircle%20cx%3D%2248%22%20cy%3D%2248%22%20r%3D%228%22%2F%3E%3Cpath%20d%3D%22M0%200%2012%2012%200%2024M96%200%2084%2012%2096%2024M0%2096%2012%2084%200%2072M96%2096%2084%2084%2096%2072%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:108px 108px;mask-image:linear-gradient(90deg,#000,transparent 35%,transparent 65%,#000);pointer-events:none}
.hmt-membership-hero:after{content:"";display:block;width:136px;height:10px;margin:18px auto 0;background:linear-gradient(90deg,transparent,#c5a15a 18%,#c5a15a 82%,transparent);clip-path:polygon(0 45%,44% 45%,50% 0,56% 45%,100% 45%,100% 55%,56% 55%,50% 100%,44% 55%,0 55%)}
.hmt-membership-hero span{font-size:.84rem;letter-spacing:.16em;color:var(--hmmp-b);font-weight:700}
.hmt-membership-hero h1{color:var(--hmmp-b);font-size:clamp(1.95rem,4vw,3.15rem);margin:9px 0 14px;line-height:1.18}
.hmt-membership-hero p{max-width:680px;margin:0 auto;line-height:1.75}
.hmt-membership-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:28px;align-items:stretch}
.hmt-membership-card{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;border-radius:20px;padding:34px 32px 38px;background:linear-gradient(145deg,#a3263a 0%,#922337 60%,#751e31 100%);color:#fff8f4;border:1px solid #9d5a56;box-shadow:0 14px 34px #49211f25}
.hmt-membership-card:before{content:"";position:absolute;z-index:-1;inset:0;background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2296%22%20height%3D%2296%22%20viewBox%3D%220%200%2096%2096%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-width%3D%221.3%22%3E%3Cpath%20d%3D%22M48%208%2057%2030%2080%2016%2066%2039%2088%2048%2066%2057%2080%2080%2057%2066%2048%2088%2039%2066%2016%2080%2030%2057%208%2048%2030%2039%2016%2016%2039%2030Z%22%2F%3E%3Cpath%20d%3D%22M48%2026%2070%2048%2048%2070%2026%2048Z%22%2F%3E%3Ccircle%20cx%3D%2248%22%20cy%3D%2248%22%20r%3D%228%22%2F%3E%3Cpath%20d%3D%22M0%200%2012%2012%200%2024M96%200%2084%2012%2096%2024M0%2096%2012%2084%200%2072M96%2096%2084%2084%2096%2072%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:92px;opacity:.26;mask-image:linear-gradient(140deg,transparent 40%,#000 100%);pointer-events:none}
.hmt-membership-card:after{content:"";position:absolute;left:0;right:0;bottom:0;height:5px;background:linear-gradient(90deg,#b88948,#f7dfb0,#bc8b47);pointer-events:none}
.hmt-membership-card>h2{color:#fff8f4;margin:0 0 16px;font-size:1.65rem;letter-spacing:.02em}
.hmt-membership-price{font-size:clamp(2.3rem,4.3vw,3rem);line-height:1.14;font-weight:700;margin:0 0 14px;letter-spacing:-.04em}
.hmt-membership-price small{font-size:1rem;font-weight:400;letter-spacing:0;margin-left:4px}
.hmt-membership-plus .hmt-membership-monthly{display:block;margin:-5px 0 13px;padding:8px 12px;border:1px solid #b88b4266;border-radius:8px;background:#fff8e6;color:#791e32;font-family:Tienne,Georgia,serif;font-size:.92rem;line-height:1.4}.hmt-membership-monthly strong{font-size:1.05rem}.hmt-membership-monthly span{display:block;color:#795f42;font-size:.73rem;margin-top:3px}
.hmt-membership-card>p:not(.hmt-membership-price){line-height:1.6}
.hmt-membership-card ul{margin:23px 0 28px;padding:0;list-style:none;border-top:1px solid #ffffff38}
.hmt-membership-card li{position:relative;padding:14px 0 14px 25px;border-bottom:1px solid #ffffff23;margin:0;line-height:1.52}
.hmt-membership-card li:before{content:"";position:absolute;left:3px;top:22px;width:7px;height:7px;background:#e9c88e;transform:rotate(45deg)}
.hmt-membership-card .hmt-membership-button{align-self:flex-start;margin-top:auto;color:#842238!important;background:#fff8f4;border:1px solid #f5dbbb;box-shadow:0 3px 12px #35110f20;font-weight:700}
.hmt-membership-card .hmt-membership-textlink{color:#fff4de;margin-top:16px}
.hmt-membership-plus{border:1px solid #b68a47;background:linear-gradient(142deg,#fff9e9 0%,#f7e4b8 51%,#e9ca82 100%);color:#432e21;box-shadow:0 14px 34px #8f6c2633}
.hmt-membership-plus:before{opacity:.25;mask-image:linear-gradient(140deg,transparent 25%,#000 100%)}
.hmt-membership-plus:after{background:linear-gradient(90deg,#a07838,#fff1bc,#a07838)}
.hmt-membership-plus>h2,.hmt-membership-plus .hmt-membership-price{color:#791e32}
.hmt-membership-plus ul{border-top-color:#99703145}
.hmt-membership-plus li{border-bottom-color:#99703125}
.hmt-membership-plus li:before{background:#8e6129}
.hmt-membership-plus .hmt-membership-button{background:#8c2337;color:#fff!important;border-color:#8c2337}
.hmt-membership-plus .hmt-membership-note{font-size:.95rem;background:#fff8e9ab;border:1px solid #c09d5f66;padding:10px 13px;border-radius:8px;margin:0 0 18px}
.hmt-membership-button{display:inline-block;background:var(--hmmp-b);color:white!important;padding:13px 20px;border:0;border-radius:9px;text-decoration:none!important;cursor:pointer;line-height:1.5;transition:filter .18s ease,transform .18s ease}
.hmt-membership-button:hover{filter:brightness(1.06);transform:translateY(-1px)}
.hmt-membership-textlink{display:block;color:var(--hmmp-b);margin-top:12px;text-decoration:none;font-weight:700}
.hmt-membership-extra{position:relative;overflow:hidden;background:var(--hmmp-bg);border:1px solid #ead7d2;border-left:4px solid #b88b42;border-radius:13px;margin:26px 0;padding:24px 28px;line-height:1.75}
.hmt-membership-extra h2{color:var(--hmmp-b);margin:0 0 12px}
.hmt-membership-owner{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #e5d6d1}
.hmt-membership-portal a:focus-visible,.hmt-membership-portal button:focus-visible{outline:3px solid #392a2a;outline-offset:3px}
.hmt-membership-card a:focus-visible,.hmt-membership-card button:focus-visible{outline-color:#f8d995}.hmt-membership-plus a:focus-visible{outline-color:#741c30}
@media(max-width:700px){.hmt-membership-grid{grid-template-columns:1fr;gap:20px}.hmt-membership-hero{padding:30px 18px!important}.hmt-membership-card{padding:26px 22px 32px}.hmt-membership-extra{padding:20px}.hmt-membership-owner{align-items:flex-start;flex-direction:column}}
@media(prefers-reduced-motion:reduce){.hmt-membership-button{transition:none}.hmt-membership-button:hover{transform:none}}
.hmt-demo-section{margin:24px 0 34px}.hmt-demo-heading{text-align:center;max-width:780px;margin:0 auto 22px}.hmt-demo-heading>span{font-size:.76rem;letter-spacing:.15em;color:var(--hmmp-b);font-weight:700}.hmt-demo-heading h2{color:var(--hmmp-b);font-size:clamp(1.45rem,2.8vw,2.15rem);margin:8px 0 12px}.hmt-demo-heading p,.hmt-demo-note{color:#634d46;font-family:Tienne,Georgia,serif;font-size:.9rem;line-height:1.6}.hmt-demo-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:28px}.hmt-demo-panel{background:linear-gradient(145deg,#a3263a,#852134);border-radius:17px;border:1px solid #a15258;padding:16px;box-shadow:0 9px 20px #5525161f}.hmt-demo-plus{background:linear-gradient(135deg,#fff6dd,#e8c97d);border-color:#b88b42}.hmt-demo-bar{display:flex;align-items:center;justify-content:space-between;gap:8px;color:#fff8f4;margin-bottom:12px;font-size:.95rem}.hmt-demo-bar>span{font-size:.7rem;font-weight:700;letter-spacing:.08em;border:1px solid #edd4b1;border-radius:20px;padding:5px 9px}.hmt-demo-plus .hmt-demo-bar{color:#7b2438}.hmt-demo-plus .hmt-demo-bar>span{border-color:#b88b42;background:#fff7e0}.hmt-demo-card{background:#fffaf5;color:#392a2a;border:1px solid #ead7d2;border-radius:12px;overflow:hidden}.hmt-demo-media{height:108px;background:linear-gradient(125deg,#f2dfd5,#f9f0e9);display:flex;justify-content:center;align-items:center;gap:12px;color:#a3263a;position:relative}.hmt-demo-media small{font-size:.72rem;max-width:100px;line-height:1.4}.hmt-demo-cover{background:linear-gradient(125deg,#f4dfaa,#fff5df);color:#956d2c}.hmt-demo-gallery{position:absolute;right:10px;bottom:9px;padding:3px 8px;border-radius:4px;background:#fff8e8;color:#7b2438;font-size:.68rem;border:1px solid #b88b42}.hmt-demo-content{padding:15px 16px 16px}.hmt-demo-badge{color:#a3263a;font-size:.65rem;letter-spacing:.04em;font-weight:700}.hmt-demo-content h3{font-size:1.24rem;line-height:1.3;color:#43282d;margin:8px 0 5px}.hmt-demo-content p{font-size:.85rem;line-height:1.5;margin:6px 0}.hmt-demo-meta{font-weight:700;color:#725c51}.hmt-demo-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}.hmt-demo-actions span{border:1px solid #a3263a66;color:#a3263a;border-radius:5px;font-size:.73rem;padding:5px 8px;line-height:1.5;background:#fff8f4}.hmt-demo-actions .hmt-demo-action-primary{background:#a3263a;color:white}.hmt-demo-caption{margin:12px 2px 0;color:#fff8f4;font-size:.87rem;text-align:center}.hmt-demo-plus .hmt-demo-caption{color:#6d4226}.hmt-demo-note{text-align:center;margin:13px auto 0;font-size:.8rem}@media(max-width:700px){.hmt-demo-grid{grid-template-columns:1fr;gap:16px}.hmt-demo-panel{padding:12px}.hmt-demo-content{padding:12px}}
body.hmt-membership-page #content,body:has(.hmt-membership-portal) #content{background-color:#fff7ef;background-image:radial-gradient(ellipse at 12% 0%,#ecd4ba70 0%,transparent 38%),radial-gradient(ellipse at 92% 55%,#ecd6ac55 0%,transparent 44%),url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22144%22%20height%3D%22144%22%20viewBox%3D%220%200%20144%20144%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-opacity%3D%22.095%22%20stroke-width%3D%221%22%3E%3Cpath%20d%3D%22M72%2029%2084%2060%20115%2072%2084%2084%2072%20115%2060%2084%2029%2072%2060%2060Z%22%2F%3E%3Cpath%20d%3D%22M72%2047%2097%2072%2072%2097%2047%2072Z%22%2F%3E%3Ccircle%20cx%3D%2272%22%20cy%3D%2272%22%20r%3D%227%22%2F%3E%3Cpath%20d%3D%22M0%200%2018%2018%200%2036M144%200%20126%2018%20144%2036M0%20144%2018%20126%200%20108M144%20144%20126%20126%20144%20108%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:auto,auto,144px 144px}body.hmt-membership-page #content .ast-container,body.hmt-membership-page #content .ast-article-single,body:has(.hmt-membership-portal) #content .ast-container,body:has(.hmt-membership-portal) #content .ast-article-single{background:transparent!important}
.hmt-demo-grid{align-items:start}.hmt-demo-photo-window{position:relative;overflow:hidden;aspect-ratio:16/9;background:#f3e8d9;isolation:isolate}.hmt-demo-image-frame{position:absolute;width:100%;aspect-ratio:1/1;top:50%;left:0;transform:translateY(-50%);background-size:300% 200%;background-repeat:no-repeat}.hmt-demo-image-frame[hidden]{display:none!important}.hmt-demo-arrow{position:absolute;top:50%;transform:translateY(-50%);border:none;border-radius:50%;background:#fff8f4e8;color:#8b2337;width:36px;height:36px;line-height:1;font-size:27px;cursor:pointer;z-index:2;display:grid;place-items:center;box-shadow:0 2px 8px #25131355;padding:0}.hmt-demo-arrow-prev{left:9px}.hmt-demo-arrow-next{right:9px}.hmt-demo-arrow:hover{background:#fff}.hmt-demo-photo-count{position:absolute;right:10px;bottom:10px;padding:4px 10px;border-radius:16px;background:#392a2ae8;color:white;font-size:.75rem;z-index:2}.hmt-demo-thumb-row{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:5px;background:#fff3dc;padding:7px}.hmt-demo-thumb{border:2px solid transparent;border-radius:5px;padding:0;width:100%;aspect-ratio:1;display:block;background-size:300% 200%;background-repeat:no-repeat;cursor:pointer;opacity:.78}.hmt-demo-thumb[aria-current=true]{border-color:#a3263a;opacity:1}.hmt-demo-thumb:hover{opacity:1}.hmt-demo-info{display:grid;gap:0;margin:12px 0!important;font-size:.82rem;line-height:1.45}.hmt-demo-info>div{display:grid;grid-template-columns:105px 1fr;gap:7px;border-top:1px solid #ead7d2;padding:8px 0}.hmt-demo-info dt{font-weight:700;color:#7b2438}.hmt-demo-info dd{margin:0;overflow-wrap:anywhere}.hmt-demo-description{margin:12px 0!important;line-height:1.55!important}.hmt-demo-feature-tags,.hmt-demo-social>div{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0}.hmt-demo-feature-tags span{font-size:.7rem;background:#f6e8c9;color:#72451d;border:1px solid #cda96b55;padding:4px 7px;border-radius:14px}.hmt-demo-social{border-top:1px solid #ead7d2;padding-top:12px}.hmt-demo-social strong{font-size:.78rem;color:#7b2438}.hmt-demo-social>div span{border:1px solid #d6bbab;background:#f9eee6;padding:5px 8px;color:#7b2438;border-radius:5px;font-size:.71rem}.hmt-demo-gallery-real button:focus-visible{outline:3px solid #792337;outline-offset:2px}.hmt-demo-photo-window .hmt-demo-arrow:focus-visible{outline:3px solid #eac785}@media(max-width:700px){.hmt-demo-info>div{grid-template-columns:90px 1fr}.hmt-demo-photo-window{aspect-ratio:16/10}.hmt-demo-arrow{width:31px;height:31px;font-size:24px}}
/* R108H: reciprocal Seljuk-inspired gold/burgundy medallions. */
.hmt-membership-portal .hmt-membership-card>h2:after{content:"";position:absolute;top:18px;right:20px;width:clamp(112px,15vw,190px);max-width:37%;aspect-ratio:1;background:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20200%20200%22%3E%3Cdefs%3E%3Cg%20id%3D%22p%22%3E%3Cpath%20d%3D%22M100%2031Q112%2048%20100%2065Q88%2048%20100%2031Z%22%2F%3E%3Cpath%20d%3D%22M100%2012L106%2022%20100%2030%2094%2022Z%22%20fill%3D%22%23ddb16b%22%20stroke%3D%22none%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22q%22%3E%3Cpath%20d%3D%22M100%2068L112%2088%20100%2096%2088%2088Z%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%2275%22%20r%3D%222%22%20fill%3D%22%23ddb16b%22%2F%3E%3C%2Fg%3E%3C%2Fdefs%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23f9d996%22%20stroke-width%3D%221.35%22%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2291%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2284%22%20stroke-dasharray%3D%221%205%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2272%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2234%22%2F%3E%3Cpath%20d%3D%22M100%208L165%2035%20192%20100%20165%20165%20100%20192%2035%20165%208%20100%2035%2035Z%22%20stroke%3D%22%23ddb16b%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(22.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(67.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(112.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(157.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(202.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(247.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(292.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(337.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cpath%20d%3D%22M100%2079L106%2094%20121%20100%20106%20106%20100%20121%2094%20106%2079%20100%2094%2094Z%22%20fill%3D%22%23ddb16b%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%225%22%20fill%3D%22%23f9d996%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E") center/contain no-repeat;opacity:.65;z-index:-1;pointer-events:none}
.hmt-membership-portal .hmt-membership-plus>h2:after{background-image:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20200%20200%22%3E%3Cdefs%3E%3Cg%20id%3D%22p%22%3E%3Cpath%20d%3D%22M100%2031Q112%2048%20100%2065Q88%2048%20100%2031Z%22%2F%3E%3Cpath%20d%3D%22M100%2012L106%2022%20100%2030%2094%2022Z%22%20fill%3D%22%23a34b51%22%20stroke%3D%22none%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22q%22%3E%3Cpath%20d%3D%22M100%2068L112%2088%20100%2096%2088%2088Z%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%2275%22%20r%3D%222%22%20fill%3D%22%23a34b51%22%2F%3E%3C%2Fg%3E%3C%2Fdefs%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%237e2036%22%20stroke-width%3D%221.35%22%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2291%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2284%22%20stroke-dasharray%3D%221%205%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2272%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%2234%22%2F%3E%3Cpath%20d%3D%22M100%208L165%2035%20192%20100%20165%20165%20100%20192%2035%20165%208%20100%2035%2035Z%22%20stroke%3D%22%23a34b51%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(22.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(67.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(112.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(157.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(202.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(247.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(292.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23p%22%20transform%3D%22rotate(337.5%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(0%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(45%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(90%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(135%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(180%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(225%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(270%20100%20100)%22%2F%3E%3Cuse%20href%3D%22%23q%22%20transform%3D%22rotate(315%20100%20100)%22%2F%3E%3Cpath%20d%3D%22M100%2079L106%2094%20121%20100%20106%20106%20100%20121%2094%20106%2079%20100%2094%2094Z%22%20fill%3D%22%23a34b51%22%2F%3E%3Ccircle%20cx%3D%22100%22%20cy%3D%22100%22%20r%3D%225%22%20fill%3D%22%237e2036%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");opacity:.49}
.hmt-membership-portal .hmt-membership-plus .hmt-membership-monthly{align-self:flex-start;max-width:67%;box-sizing:border-box;background:#fff8e6d9}
@media(max-width:700px){.hmt-membership-portal .hmt-membership-card>h2:after{width:104px;right:10px;top:12px;max-width:34%;opacity:.43}.hmt-membership-portal .hmt-membership-plus>h2:after{opacity:.37}.hmt-membership-portal .hmt-membership-plus .hmt-membership-monthly{max-width:100%;margin-right:0}}
/* R110: illustrative banner packages, isolated to the membership page. */
.hmt-membership-portal .hmt-ad-offers{padding:22px 20px 25px;border:1px solid #dcc6a6;border-radius:17px;margin:24px 0;background:linear-gradient(145deg,#fffaf5,#f8eee4)}
.hmt-ad-heading{text-align:center;margin:0 auto 20px;max-width:780px}.hmt-ad-heading>span,.hmt-ad-eyebrow{font-family:Tienne,Georgia,serif;font-size:.75rem;letter-spacing:.12em;font-weight:700;color:#a3263a}.hmt-ad-heading h2{font-family:Tienne,Georgia,serif!important;font-size:clamp(1.55rem,3vw,2.2rem);line-height:1.25;margin:7px 0!important}.hmt-ad-heading p{margin:0;font-size:.92rem;line-height:1.5}
.hmt-membership-portal .hmt-ad-example-zone{margin:0!important;padding:0!important;background:none!important;border:0!important;box-shadow:none!important}.hmt-membership-portal .hmt-ad-three,.hmt-ad-rates-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:start}.hmt-membership-portal .hmt-ad-single{display:grid!important;grid-template-columns:minmax(0,1fr)}.hmt-membership-portal .hmt-ad-sample{--ad-tone:#a3263a;position:relative;min-width:0;overflow:hidden;background:#fffaf5;border:1px solid #d7b9ad;border-radius:13px;box-shadow:0 7px 18px #49302415;color:#392a2a;text-align:left}
.hmt-membership-portal .hmt-ad-sample.hmtcb-kind-sponsor{--ad-tone:#275b46;border-color:#8ba899}.hmt-membership-portal .hmt-ad-sample.hmtcb-kind-monthly{--ad-tone:#937022;border-color:#cba865}
.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack{position:relative;inset:auto;display:block;background:var(--ad-tone);padding:10px 8px;margin:0;text-align:center}.hmt-membership-portal .hmt-ad-sample .hmtcb-badge{display:block;position:static;text-align:center;font-size:clamp(.65rem,1vw,.8rem);font-weight:700;color:white;background:transparent;border:0;padding:0;line-height:1.3;white-space:normal}
.hmt-membership-portal .hmt-ad-sample .hmtcb-media{position:relative;aspect-ratio:16/10;height:auto;overflow:hidden;background:#f4e8db;margin:0;border:0;border-radius:0}.hmt-membership-portal .hmt-ad-sample .hmtcb-media img{display:block;width:100%!important;height:100%!important;object-fit:cover;max-width:none}.hmt-membership-portal .hmt-ad-sample .hmtcb-image-note{position:absolute;bottom:7px;right:7px;background:#fff8f4dc;color:#614135;font-size:.65rem;padding:3px 6px;border-radius:4px}
.hmt-membership-portal .hmt-ad-sample .hmtcb-body{padding:13px;min-height:auto}.hmt-membership-portal .hmt-ad-sample .hmtcb-type,.hmt-membership-portal .hmt-ad-sample .hmtcb-location{font-size:.78rem;margin:0;color:#74554a}.hmt-membership-portal .hmt-ad-sample .hmtcb-type{font-weight:700;color:var(--ad-tone)}.hmt-membership-portal .hmt-ad-sample h3{font-family:Tienne,Georgia,serif!important;color:#44272d;font-size:1.12rem;line-height:1.25;margin:6px 0}
.hmt-membership-portal .hmt-ad-sample .hmtcb-actions{display:flex;gap:5px;flex-wrap:wrap;margin-top:12px}.hmt-membership-portal .hmt-ad-sample .hmtcb-link{display:inline-block;color:var(--ad-tone);border:1px solid var(--ad-tone);border-radius:5px;background:#fff8f4;padding:5px 7px;font-size:.69rem;line-height:1.4;pointer-events:none}.hmt-membership-portal .hmt-ad-sample .hmtcb-primary{background:var(--ad-tone);color:white}
.hmt-ad-rates-grid{margin:14px 0 22px;align-items:stretch}.hmt-ad-rate{padding:13px 11px 15px;border-radius:11px;border:1px solid #dbb9a8;background:#fffaf5;min-width:0}.hmt-ad-rate h3,.hmt-ad-corporate-rates h3{font-family:Tienne,Georgia,serif!important;font-size:1.15rem;line-height:1.3;margin:0 0 6px;color:#a3263a}.hmt-ad-rate p{font-size:.82rem;line-height:1.5;margin:8px 0}.hmt-ad-rate-lead{font-weight:700}.hmt-ad-monthly{border-color:#9eb3a1;background:#f0f6f1}.hmt-ad-monthly h3{color:#275b46}.hmt-ad-gold{border-color:#c8a66b;background:#fff5dd}.hmt-ad-gold h3{color:#8d651d}.hmt-ad-rate dl{margin:12px 0 0;font-size:.8rem}.hmt-ad-rate dl>div{padding:8px 0;border-top:1px solid #0002}.hmt-ad-rate dd{margin:0;font-weight:700}.hmt-ad-table-scroll{overflow-x:auto}.hmt-ad-offers table{width:100%;border-collapse:collapse;font-size:.8rem;margin:8px 0 0;border:0}.hmt-ad-offers table th,.hmt-ad-offers table td{padding:6px 4px;border:0;border-bottom:1px solid #a57b3440;text-align:left;vertical-align:top;overflow-wrap:normal}.hmt-ad-offers table th{color:#765626;font-weight:700}.hmt-ad-offers table td{font-weight:600}
.hmt-ad-corporate{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.3fr);gap:18px;align-items:center;padding:16px;border:1px solid #c4a46a;border-radius:14px;background:linear-gradient(135deg,#fff8e7,#f1dca3)}.hmt-ad-corporate-rates{min-width:0}.hmt-ad-corporate-rates h3{font-size:1.45rem;color:#7b2438;margin:6px 0}.hmt-ad-corporate-rates p,.hmt-ad-disclaimer{font-size:.85rem;line-height:1.5;margin:8px 0}.hmt-ad-disclaimer{margin:16px 0;color:#74584a;text-align:center}.hmt-membership-portal .hmt-ad-contact{display:table;margin:0 auto}
@media(max-width:830px){.hmt-membership-portal .hmt-ad-three,.hmt-ad-rates-grid,.hmt-ad-corporate{grid-template-columns:1fr!important}.hmt-ad-offers .hmt-ad-rates-grid{gap:9px}.hmt-ad-offers .hmt-ad-corporate{gap:12px}.hmt-membership-portal .hmt-ad-offers{padding:16px 10px}.hmt-membership-portal .hmt-ad-sample .hmtcb-body{padding:11px}.hmt-ad-offers table th,.hmt-ad-offers table td{padding:8px 5px}}
/* R110B: independent sample-card presentation, one full-width color bar. */
.hmt-membership-portal .hmt-ad-example-zone .hmt-ad-sample{padding:0!important;margin:0!important;display:flex!important;flex-direction:column;align-self:stretch;min-width:0;max-width:none;width:100%;box-sizing:border-box;border-radius:13px!important;background:#fffaf5!important}
.hmt-membership-portal .hmt-ad-three{align-items:stretch!important}
.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack{position:relative!important;inset:auto!important;transform:none!important;width:100%!important;max-width:none!important;box-sizing:border-box;display:flex!important;align-items:center;justify-content:center;min-height:58px;padding:8px 27px!important;margin:0!important;border:0!important;border-radius:0!important;background:var(--ad-tone)!important}
.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack:before,.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack:after{content:"✦";position:absolute;top:50%;transform:translateY(-50%);font-size:15px;color:#ffe8ba;opacity:.8;line-height:1}
.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack:before{left:9px}.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack:after{right:9px}
.hmt-membership-portal .hmt-ad-sample .hmtcb-badge{font-family:Tienne,Georgia,serif!important;display:block!important;position:static!important;transform:none!important;inset:auto!important;width:100%!important;padding:0!important;margin:0!important;background:transparent!important;border:0!important;border-radius:0!important;line-height:1.25!important;font-size:clamp(.72rem,1.15vw,.94rem)!important;letter-spacing:.055em;text-align:center;color:#fff!important}
.hmt-membership-portal .hmt-ad-sample .hmtcb-badge:before,.hmt-membership-portal .hmt-ad-sample .hmtcb-badge:after{content:none!important}
.hmt-membership-portal .hmt-ad-sample .hmtcb-media{width:100%!important;max-width:none!important;min-height:0!important;height:auto!important;aspect-ratio:16/10!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;overflow:hidden}
.hmt-membership-portal .hmt-ad-sample .hmtcb-media img{position:absolute!important;inset:0;width:100%!important;height:100%!important;object-fit:cover!important;max-width:none!important;margin:0!important;border-radius:0!important}
.hmt-membership-portal .hmt-ad-sample .hmtcb-body{padding:14px 13px 16px!important;flex:1;display:flex;flex-direction:column}.hmt-membership-portal .hmt-ad-sample .hmtcb-actions{margin-top:auto;padding-top:12px}
.hmt-membership-portal .hmt-ad-sample.hmtcb-kind-curated{--ad-tone:#a3263a}.hmt-membership-portal .hmt-ad-sample.hmtcb-kind-sponsor{--ad-tone:#275b46}.hmt-membership-portal .hmt-ad-sample.hmtcb-kind-monthly{--ad-tone:#937022}
@media(max-width:700px){.hmt-membership-portal .hmt-ad-sample .hmtcb-tag-stack{min-height:49px}.hmt-membership-portal .hmt-ad-sample .hmtcb-badge{font-size:.84rem!important}}
/* R110C: sample buttons fill their card, equal height and clear labels. */
.hmt-membership-portal .hmt-ad-sample .hmtcb-actions{display:grid!important;grid-template-columns:1.4fr .8fr 1.2fr;gap:7px;width:100%;align-items:stretch}
.hmt-membership-portal .hmt-ad-sample .hmtcb-link{display:flex!important;align-items:center;justify-content:center;text-align:center;min-width:0;min-height:43px;width:100%;box-sizing:border-box;padding:8px 4px!important;font-family:Tienne,Georgia,serif!important;font-size:clamp(.79rem,1.1vw,.93rem)!important;font-weight:700;line-height:1.25!important;white-space:normal;border-radius:7px}
@media(max-width:390px){.hmt-membership-portal .hmt-ad-sample .hmtcb-actions{grid-template-columns:1fr 1fr}.hmt-membership-portal .hmt-ad-sample .hmtcb-primary{grid-column:1/-1}.hmt-membership-portal .hmt-ad-sample .hmtcb-link{font-size:.9rem!important}}
/* R111: clear package totals and small daily equivalents. */
.hmt-ad-offers .hmt-ad-package-price{display:block;font-weight:700;white-space:nowrap;color:inherit}.hmt-ad-offers .hmt-ad-daily{display:block;margin-top:2px;font-size:.7rem;font-weight:400;line-height:1.25;color:#705848;white-space:normal}.hmt-ad-offers .hmt-ad-discount{display:block;margin-top:3px;font-size:.68rem;line-height:1.3;color:#276044;background:#e5f2e4;border:1px solid #a4be9f;border-radius:4px;padding:1px 4px;width:fit-content;white-space:nowrap}.hmt-ad-rates-grid .hmt-ad-rate dl dd{margin:4px 0 0}.hmt-ad-offers table td{vertical-align:top}
/* R112: clickable packages and a single adaptive request form. */
.hmt-ad-offers .hmt-ad-pick{width:100%;min-width:0;display:block;border:1px solid #b88b4266;border-radius:7px;background:#fffaf1;padding:7px 5px;text-align:left;color:#684b26;cursor:pointer;font-family:inherit}.hmt-ad-offers .hmt-ad-pick:hover,.hmt-ad-offers .hmt-ad-pick[aria-pressed=true]{border-color:#a3263a;background:#fff0d7;box-shadow:0 0 0 1px #a3263a}.hmt-ad-offers .hmt-ad-monthly .hmt-ad-pick{border-color:#8eaf99;background:#f8fff8;color:#275b46}.hmt-ad-pick-label{display:block;font-size:.73rem;font-weight:700;color:#a3263a;margin-top:4px}.hmt-ad-monthly .hmt-ad-pick-label{color:#275b46}
.hmt-ad-request-box{scroll-margin-top:100px;border:1px solid #c2a36d;border-radius:13px;background:#fffaf5;margin:22px 0 0;padding:20px 24px;text-align:left}.hmt-ad-request-box h3{font-family:Tienne,Georgia,serif!important;font-size:1.55rem;color:#a3263a;margin:0 0 9px}.hmt-ad-request-box p{font-size:.9rem;line-height:1.6;margin:8px 0 16px}.hmt-ad-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px}.hmt-ad-request-form label{display:flex;flex-direction:column;gap:5px;font-size:.85rem;font-weight:700;color:#6f2636}.hmt-ad-request-form label[hidden]{display:none!important}.hmt-ad-request-form input:not([type=hidden]),.hmt-ad-request-form select{display:block;width:100%;box-sizing:border-box;border:1px solid #d5b9a5;border-radius:7px;background:#fff;color:#392a2a;padding:9px 10px;min-height:43px;font-family:inherit}.hmt-ad-honeypot{position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden}.hmt-ad-request-total{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:18px 0 12px;padding:12px;border:1px solid #dec28d;background:#fff0d7;border-radius:8px;color:#7b2438}.hmt-ad-request-success{background:#eaf5e9;padding:10px;border:1px solid #9ab89b;border-radius:7px;color:#285b46}.hmt-ad-request-notice{font-size:.8rem!important;color:#6a5149}.hmt-ad-request-form button[type=submit]{cursor:pointer;border:0}
@media(max-width:700px){.hmt-ad-request-box{padding:15px 12px}.hmt-ad-form-grid{grid-template-columns:1fr}.hmt-ad-offers .hmt-ad-pick{padding:6px 3px;font-size:.77rem}}
/* R108F: compact title and native image elements, scoped to this portal only. */
.hmt-membership-portal{margin:12px auto 28px}
.hmt-membership-portal .hmt-membership-hero{padding:19px 24px 18px!important;margin:0 0 15px;border-radius:16px}
.hmt-membership-portal .hmt-membership-hero h1{font-family:Tienne,Georgia,serif!important;font-weight:700;font-size:clamp(1.9rem,3.8vw,2.9rem);line-height:1.15;margin:7px 0 8px;letter-spacing:-.025em}
.hmt-membership-portal .hmt-membership-hero span,.hmt-membership-portal .hmt-membership-hero p{font-family:Tienne,Georgia,serif!important}
.hmt-membership-portal .hmt-membership-hero p{font-size:clamp(.86rem,1.5vw,1rem);line-height:1.5;max-width:800px}
.hmt-membership-portal .hmt-membership-hero:after{margin:10px auto 0;height:6px}
.hmt-membership-portal .hmt-demo-section{margin:0 0 24px}
.hmt-membership-portal .hmt-demo-photo-window{aspect-ratio:16/9;min-height:150px}
.hmt-membership-portal img.hmt-demo-image-frame{position:absolute;inset:0;transform:none;width:100%!important;height:100%!important;max-width:none;aspect-ratio:auto;object-fit:cover;object-position:center;display:block}
.hmt-membership-portal img.hmt-demo-image-frame[hidden]{display:none!important}
.hmt-membership-portal .hmt-demo-thumb{overflow:hidden;background:#fff3dc}
.hmt-membership-portal .hmt-demo-thumb img{display:block;width:100%;height:100%;object-fit:cover;aspect-ratio:1}
@media(max-width:700px){.hmt-membership-portal{margin:8px auto 22px}.hmt-membership-portal .hmt-membership-hero{padding:15px 12px!important;margin-bottom:12px}.hmt-membership-portal .hmt-membership-hero span{font-size:.7rem;letter-spacing:.09em}.hmt-membership-portal .hmt-membership-hero h1{font-size:1.85rem}.hmt-membership-portal .hmt-demo-photo-window{aspect-ratio:16/10}}</style>';
        return $h;
    }
    public static function interest(): void {
        if(!self::safe_mode()||!is_user_logged_in()||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $l=isset($_POST['lang'])&&$_POST['lang']==='en'?'en':'tr';
        $id=isset($_POST['listing'])&&is_scalar($_POST['listing'])?absint($_POST['listing']):0;
        check_admin_referer('hmt_membership_interest_'.$id);
        $url=self::page_url(self::TR,$l,false);
        if($url==='')wp_die('Üyelik sayfası henüz yayımlanmadı.','',403);
        $uid=get_current_user_id();$pair=self::pair($id);
        if(!$pair||$pair['tr']!==$id||!self::owns($pair,$uid))wp_die('İşletme sahipliği doğrulanamadı.','',403);
        $key=self::lock_name($id);$token=wp_generate_uuid4();
        if(!add_option($key,$token,'',false))wp_die('Bu işletme için zaten bir ön talep var.','',409);
        $o=HMT_Zonguldak_Listing_Tier_300::membership_offer();
        $meta=['_hmt_order_mode'=>'interest','_hmt_order_state'=>'interest_pending','_hmt_order_plan'=>'plus','_hmt_order_price_minor'=>(int)$o['plus_minor'],'_hmt_order_currency'=>'TRY','_hmt_order_listing_id'=>$id,'_hmt_order_days'=>365];
        $order=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_title'=>'HMT Plus ön talebi - '.get_the_title($id),'post_author'=>$uid,'meta_input'=>$meta],true);
        if(is_wp_error($order)||!$order){if(get_option($key)===$token)delete_option($key);wp_die('Ön talep kaydedilemedi.','',500);}
        foreach($meta as $k=>$v)if((string)get_post_meta($order,$k,true)!==(string)$v){wp_delete_post($order,true);if(get_option($key)===$token)delete_option($key);wp_die('Ön talep doğrulanamadı.','',500);}
        if(get_option($key)!==$token||(!update_option($key,(int)$order,false)&&get_option($key)!==(int)$order)){wp_delete_post($order,true);if(get_option($key)===$token)delete_option($key);wp_die('Ön talep kilidi doğrulanamadı.','',500);}
        wp_safe_redirect($url.'#hmt-membership-interest');exit;
    }
    public static function review(): void {
        if(!self::safe_mode()||!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $id=isset($_POST['order_id'])&&is_scalar($_POST['order_id'])?absint($_POST['order_id']):0;
        check_admin_referer('hmt_membership_interest_review_'.$id);
        if(get_post_type($id)!==self::CPT||get_post_status($id)!=='private'||get_post_meta($id,'_hmt_order_mode',true)!=='interest')wp_die('Ön talep bulunamadı.','',404);
        $root=(int)get_post_meta($id,'_hmt_order_listing_id',true);
        if(!$root||(int)self::lock($root)!==$id)wp_die('Ön talep kilidi doğrulanamadı.','',409);
        $d=isset($_POST['decision'])&&is_string($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
        if(!in_array($d,['reviewed','declined'],true))wp_die('Karar geçersiz.','',422);
        if(get_post_meta($id,'_hmt_order_state',true)!=='interest_pending'||!update_post_meta($id,'_hmt_order_state','interest_'.$d,'interest_pending'))wp_die('Talep zaten sonuçlandı.','',409);
        update_post_meta($id,'_hmt_interest_reviewed_at',current_time('mysql',true));
        if((int)self::lock($root)===$id)delete_option(self::lock_name($root));
        wp_safe_redirect(admin_url('edit.php?post_type=at_biz_dir&page=hmt-membership-commerce'));exit;
    }
    public static function admin_interests(): void {
        if(!current_user_can('manage_options'))return;
        echo '<hr><h2>Plus ön talepleri ve müşteri sayfaları</h2><p>Ön talep gerçek satış veya ödeme değildir. İnceleme sonucu hiçbir ücretli hak açılmaz.</p>';
        foreach(['tr'=>'Türkçe','en'=>'English'] as $l=>$label){$u=self::page_url(self::TR,$l,true);if($u!=='')echo '<p><a href="'.esc_url($u).'">'.esc_html($label).' üyelik sayfasını aç</a></p>';}
        $rows=get_posts(['post_type'=>self::CPT,'post_status'=>'private','posts_per_page'=>50,'meta_key'=>'_hmt_order_mode','meta_value'=>'interest','orderby'=>'date','order'=>'DESC']);
        echo '<table class="widefat striped"><thead><tr><th>Ön talep</th><th>İşletme</th><th>Tarih</th><th>Talep anındaki teklif</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>';
        if(!$rows)echo '<tr><td colspan="6">Henüz ön talep yok.</td></tr>';
        foreach($rows as $p){
            $id=(int)$p->ID;$root=(int)get_post_meta($id,'_hmt_order_listing_id',true);$status=(string)get_post_meta($id,'_hmt_order_state',true);
            echo '<tr><td>#'.esc_html((string)$id).'</td><td>'.esc_html(get_the_title($root)).'</td><td>'.esc_html($p->post_date).'</td><td>'.esc_html(self::format((int)get_post_meta($id,'_hmt_order_price_minor',true),'tr')).'</td><td>'.esc_html(['interest_pending'=>'Bekliyor','interest_reviewed'=>'İncelendi','interest_declined'=>'Reddedildi'][$status]??'İncele').'</td><td>';
            if($status==='interest_pending'){
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_membership_interest_review"><input type="hidden" name="order_id" value="'.esc_attr((string)$id).'">';
                wp_nonce_field('hmt_membership_interest_review_'.$id);
                echo '<button class="button" name="decision" value="reviewed">İncelendi</button> <button class="button" name="decision" value="declined">Reddet</button></form>';
            }else echo 'Sonuçlandı';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }
}
HMT_Membership_Portal_108::boot();
HMT_PORTAL
printf '%s  %s\n' 'e5199dff699d238e79740f6fa2275a13ef11548b0113323ff3e63a4ba7e5ebe1' "$B/candidate.php" | sha256sum -c -
"$P" -l "$B/candidate.php"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||get_option('home')!=='https://hellomyturkiye.com'||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false||!class_exists('HMT_Central_Banner_Pilot'))exit(1);
$v=HMT_Membership_Admin_107::banner_package_prices();
if(($v['city_home']['monthly_1']??null)!==65000||($v['city_topic']['monthly_1']??null)!==50000)exit(1);
echo "R112_ONKONTROL_OK | MAIL_KAPALI | ODEME_KAPALI\n";
PHP
"$P" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function add_action(...$a){} function add_filter(...$a){} function add_shortcode(...$a){}
function has_filter(...$a){return true;}
function get_option($key,$default=null){return $GLOBALS['mock'][$key]??$default;}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}function esc_attr($s){return esc_html($s);}function esc_url($s){return esc_html($s);}
function content_url($s){return 'https://hellomyturkiye.com/wp-content'.$s;}
function admin_url($s){return 'https://hellomyturkiye.com/wp-admin/'.$s;}
function wp_nonce_field(...$a){return '<input type="hidden" name="_hmt_banner_nonce" value="test">';}
function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}
function current_time($s){return '2026-12-24';}
class HMT_Zonguldak_Listing_Tier_300{public static function membership_offer(){return ['live_payment'=>false];}}
class HMT_Registry{
 public static function catalog(){return ['provinces'=>['duzce'=>['tr'=>'Düzce','en'=>'Düzce'],'ankara'=>['tr'=>'Ankara','en'=>'Ankara']]];}
 public static function verified_page_id($c,$l){return in_array($c,['duzce','ankara'],true)?1:0;}
 public static function translation_id($c,$l){return self::verified_page_id($c,$l)?2:0;}
}
class HMT_Central_Banner_Pilot{public static function campaign_scope($c,$t){return true;}}
$GLOBALS['mock']['hmt_public_topic_sitemap_v1']=['duzce'=>['tr'=>['restaurants'=>true,'health'=>true]]];
require getenv('B').'/admin.php';require getenv('B').'/candidate.php';
$c='HMT_Membership_Portal_108';
$tests=[
 [['national_home','gold_3','','','top'],true],[['cities','gold_12','','','bottom'],true],[['national_home','monthly_1','','','top'],false],
 [['city_home','monthly_1','duzce','','middle'],true],[['city_home','gold_6','duzce','','top'],false],
 [['city_topic','gold_9','duzce','restaurants','top'],true],[['city_topic','gold_9','duzce','health','top'],false],
 [['city_topic','gold_9','ankara','restaurants','top'],false],[['city_topic','gold_9','duzce','restaurants','middle'],false],
 [['city_home','gold_12','olmayan-il','','bottom'],false]
];
foreach($tests as [$args,$want])if($c::banner_request_scope_valid(...$args)!==$want)exit(1);
$m=new ReflectionMethod($c,'banner_examples');
foreach(['tr','en'] as $l){$h=$m->invoke(null,$l);if(substr_count($h,'data-banner-scope="')!==18||substr_count($h,'id="hmt-banner-request"')!==1||!str_contains($h,'name="_hmt_banner_nonce"'))exit(1);}
echo "R112_TEST_OK | SECILEBILIR=18 | TR_EN | KAPSAM_TEST=10/10 | SAĞLIK_RED_OK\n";
PHP
if [ "$MODE" = --check ];then echo "R112_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"; }
trap rollback EXIT
chmod --reference="$F" "$B/candidate.php";mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false||!has_action('admin_post_nopriv_hmt_banner_pre_request')||!has_action('admin_post_hmt_banner_pre_request'))exit(1);
$c='HMT_Membership_Portal_108';
if(!$c::banner_request_scope_valid('national_home','gold_3','','','top')||!$c::banner_request_scope_valid('city_home','monthly_1','duzce','','middle')||!$c::banner_request_scope_valid('city_topic','gold_3','duzce','restaurants','top')||$c::banner_request_scope_valid('city_topic','gold_3','duzce','health','top'))exit(1);
echo "R112_RUNTIME_OK | ON_TALEP | HICBIR_GERCEK_SIPARIS_OLUSMADI\n";
PHP
trap - EXIT
sha256sum "$F"
echo "R112_OK | YEDEK=$B"
