#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
P=/opt/cpanel/ea-php83/root/usr/bin/php
S=wp-content/plugins/hmt-isletme-sahiplenme/assets/hmt-membership-demo-restaurant.webp
IMG="$HOME/HMT-Membership-Demo-Restaurant.png"
D=wp-content/uploads/hmt-membership-demo-r108f
[ -f "$F" ] && [ ! -L "$F" ] && [ -d wp-content/uploads ] && [ ! -L wp-content/uploads ] && [ ! -e "$D" ] && [ ! -L "$D" ]
OLD=$(sha256sum "$F" | cut -d ' ' -f1)
case "$OLD" in 0f78b9be51cf210bbdcfd583225cb3ad127897b7a2d43eb4dc517cf993a88f83|bd5cd26bd65bb33b0a523f7408f4e5fa68c8c636262f090c400bbeec1aff668f) ;;*) echo "DURDURULDU | BEKLENMEYEN_KAYNAK=$OLD";exit 1;;esac
if [ -f "$IMG" ] && [ ! -L "$IMG" ]; then
 printf '%s  %s\n' '2c29fb0009ffd4e3ff51c657674a18a919787eaa07e41de1b723f307e2a2bdc4' "$IMG" | sha256sum -c -
elif [ "$OLD" = '0f78b9be51cf210bbdcfd583225cb3ad127897b7a2d43eb4dc517cf993a88f83' ] && [ -f "$S" ] && [ ! -L "$S" ];then IMG="$S"
else echo "DURDURULDU | ORIJINAL_GORSEL_YOK";exit 1;fi
B=$(mktemp -d "$HOME/HMT-R108F-COMPACT-GALLERY.XXXXXXXX")
export B IMG
cp -p "$F" "$B/original.php"
cat > "$B/candidate.php" <<'HMT_NEW'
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
        $h.='</article><article class="hmt-membership-card hmt-membership-plus"><h2>Plus</h2><p class="hmt-membership-price">'.esc_html(self::format((int)$offer['plus_minor'],$l)).'<small>'.$t('/ yıl','/ year').'</small></p><p>'.$t('Daha kapsamlı işletme profili','A richer business profile').'</p>'.self::benefits($l,$plus).'<p class="hmt-membership-note">'.$t('Ön talep ücretsizdir. Ödeme henüz açılmamıştır.','Registering interest is free. Payments are not yet enabled.').'</p><a class="hmt-membership-button" href="#hmt-membership-interest">'.$t('Plus Ön Talep','Register Plus Interest').'</a></article></div>';
        $h.='<section class="hmt-membership-extra"><h2>'.$t('Banner reklamları ayrı','Banner advertising is separate').'</h2><p>'.$t('Reklam alanları konuma, süreye ve yönetici onayına bağlı olarak ayrıca tekliflendirilir. Üyelik, reklam yerleşimi veya arama sonucu sırası garantisi içermez. Düzenlemeye tabi sağlık kategorileri için ticari özellikler ayrıca değerlendirilir.','Advertising placements are quoted separately based on location, duration and administrator approval. Membership does not guarantee ad placement or search ranking. Commercial features for regulated health categories are reviewed separately.').'</p></section>';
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
HMT_NEW
printf '%s  %s\n' '138a596972be0a46284f34267b87d29c3b0dbe1560f2c02c85226503a3208c6c' "$B/candidate.php" | sha256sum -c -
"$P" -l "$B/candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$f=getenv('IMG');if(filesize($f)>4194304)exit(1);
$i=getimagesize($f);if(!$i||$i[0]!==1536||$i[1]!==1024||!function_exists('imagecrop')||!function_exists('imagejpeg'))exit(1);
if($i[2]===IMAGETYPE_PNG&&function_exists('imagecreatefrompng'))$im=imagecreatefrompng($f);
elseif($i[2]===IMAGETYPE_WEBP&&function_exists('imagecreatefromwebp'))$im=imagecreatefromwebp($f);
else exit(1);
if(!$im)exit(1);
for($n=0;$n<5;$n++){
 $dest=getenv('B').'/photo-'.($n+1).'.jpg';
 $part=imagecrop($im,['x'=>($n%3)*512,'y'=>intdiv($n,3)*512,'width'=>512,'height'=>512]);
 if(!$part||!imagejpeg($part,$dest,86))exit(1);
 imagedestroy($part);
 $v=getimagesize($dest);
 if(!$v||$v[0]!==512||$v[1]!==512||$v[2]!==IMAGETYPE_JPEG||filesize($dest)>262144)exit(1);
 echo 'FOTO '.($n+1).' | 512x512 | '.filesize($dest)." BAYT\n";
}
imagedestroy($im);
PHP
"$P" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function add_shortcode(...$a){} function add_filter(...$a){} function add_action(...$a){}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_url($s){return esc_html($s);}
function content_url($s){return 'https://hellomyturkiye.com/wp-content'.$s;}
require getenv('B').'/candidate.php';
$m=new ReflectionMethod('HMT_Membership_Portal_108','examples');
foreach(['tr','en'] as $l){
 $out=$m->invoke(null,$l);
 if(substr_count($out,'<img class="hmt-demo-image-frame"')!==6||substr_count($out,'data-hmt-demo-thumb="')!==5||str_contains($out,'hmt-demo-heading'))exit(1);
 for($i=1;$i<=5;$i++)if(!str_contains($out,'/uploads/hmt-membership-demo-r108f/photo-'.$i.'.jpg'))exit(1);
}
echo "R108F_TEST_OK | TR_EN | STANDART=1 | PLUS=5 | BASLIK_TEK\n";
PHP
if [ "$MODE" = --check ];then echo "R108F_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
[ ! -e "$D" ] && [ ! -L "$D" ]
rollback(){
 for n in 1 2 3 4 5;do if [ -f "$D/photo-$n.jpg" ];then mv "$D/photo-$n.jpg" "$B/rollback-photo-$n.jpg";fi;done
 rmdir "$D" 2>/dev/null || true
 cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"
}
trap rollback EXIT
(umask 022; mkdir "$D")
chmod 755 "$D"
for n in 1 2 3 4 5;do cp "$B/photo-$n.jpg" "$D/photo-$n.jpg";chmod 644 "$D/photo-$n.jpg";done
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
printf '%s  %s\n' '138a596972be0a46284f34267b87d29c3b0dbe1560f2c02c85226503a3208c6c' "$F" | sha256sum -c -
trap - EXIT
echo "R108F_OK | FOTO=5 | TEK_BASLIK | YEDEK=$B"
