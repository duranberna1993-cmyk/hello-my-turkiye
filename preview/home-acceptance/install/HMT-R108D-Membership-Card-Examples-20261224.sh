#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
[ -f "$F" ] && [ ! -L "$F" ]
OLD=$(sha256sum "$F" | cut -d' ' -f1)
case "$OLD" in 4f16f59e1b0bae7d02e352d7c8b0c3de47ad7cafdcbb93f7160ab59a60d5f7d1|3fab705d32e419e09c721359bedfe9b6f0ce69448990455b403b4b790c01a894);;*) echo "DURDURULDU KAYNAK=$OLD";exit 1;;esac
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
PHP
B=$(mktemp -d "$HOME/HMT-R108D-CARD-DEMO.XXXXXXXX")
cp -p "$F" "$B/original.php"
cat > "$B/candidate.php" <<'HMT_EXAMPLES'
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
        $icon='<svg viewBox="0 0 64 64" width="60" height="60" fill="none" aria-hidden="true"><circle cx="32" cy="32" r="18" stroke="currentColor" stroke-width="1.7"/><circle cx="32" cy="32" r="12" stroke="currentColor" stroke-width="1.2"/><path d="M8 11v14m4-14v14m4-14v14M8 25c0 5 8 5 8 0m-4 5v23M54 11c-6 6-7 17-7 22h7m0-22v42" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
        $name=$t('Örnek Anadolu Sofrası','Sample Anatolian Table');
        $h='<section class="hmt-demo-section" aria-labelledby="hmt-demo-title"><div class="hmt-demo-heading"><span>'.$t('FARKI GÖRÜN','SEE THE DIFFERENCE').'</span><h2 id="hmt-demo-title">'.$t('İşletmeniz ziyaretçilere nasıl görünür?','How will visitors see your business?').'</h2><p>'.$t('Aynı temsili işletmenin iki üyelikteki görünümü. Bunlar gerçek işletme veya reklam kaydı değildir.','The same illustrative business in both memberships. These are not real listings or advertisements.').'</p></div><div class="hmt-demo-grid">';
        $h.='<article class="hmt-demo-panel hmt-demo-standard"><div class="hmt-demo-bar"><strong>'.$t('Standart kart örneği','Standard card example').'</strong><span>'.$t('ÜCRETSİZ','FREE').'</span></div><div class="hmt-demo-card"><div class="hmt-demo-media">'.$icon.'<small>'.$t('Temsili işletme görseli','Illustrative business image').'</small></div><div class="hmt-demo-content"><span class="hmt-demo-badge">'.$t('DOĞRULANMIŞ İŞLETME · ÖRNEK','VERIFIED BUSINESS · EXAMPLE').'</span><h3>'.$name.'</h3><p class="hmt-demo-meta">'.$t('Merkez · Restoran','Central district · Restaurant').'</p><p>'.$t('Temel adres ve iletişim bilgileri','Basic location and contact details').'</p><div class="hmt-demo-actions"><span>'.$t('☎ Ara','☎ Call').'</span><span>'.$t('Haritada Gör','View on Map').'</span></div></div></div><p class="hmt-demo-caption">'.$t('Sade ve güvenilir görünürlük.','Simple and reliable visibility.').'</p></article>';
        $h.='<article class="hmt-demo-panel hmt-demo-plus"><div class="hmt-demo-bar"><strong>'.$t('Plus kart örneği','Plus card example').'</strong><span>PLUS</span></div><div class="hmt-demo-card"><div class="hmt-demo-media hmt-demo-cover">'.$icon.'<small>'.$t('Temsili kapak görseli','Illustrative cover image').'</small><span class="hmt-demo-gallery">'.$t('Kapak + Galeri','Cover + Gallery').'</span></div><div class="hmt-demo-content"><span class="hmt-demo-badge">'.$t('PLUS PROFİL · ÖRNEK','PLUS PROFILE · EXAMPLE').'</span><h3>'.$name.'</h3><p class="hmt-demo-meta">'.$t('Merkez · Restoran','Central district · Restaurant').'</p><p>'.$t('Örnek tanıtım: Yöresel lezzetler, aile masaları ve açık alan.','Sample description: regional dishes, family tables and outdoor space.').'</p><div class="hmt-demo-actions"><span>'.$t('☎ Ara','☎ Call').'</span><span>WhatsApp</span><span>'.$t('Web sitesi','Website').'</span><span class="hmt-demo-action-primary">'.$t('İşletmeyi Keşfet','Explore Business').'</span></div></div></div><p class="hmt-demo-caption">'.$t('Daha kapsamlı tanıtım, daha zengin profil.','More complete presentation, a richer profile.').'</p></article>';
        return $h.'</div><p class="hmt-demo-note">'.$t('Görsel örnektir; yayınlanan haklar üyelik ve işletme kategorisine göre uygulanır.','Illustration only; published features depend on membership and business category.').'</p></section>';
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
        $plus=[['Standart üyeliğin tüm hakları','All Standard membership benefits'],['Tam işletme profili ve geniş fotoğraf galerisi','Complete business profile and expanded gallery'],['Ayrıntılı tanıtım ve uygun iletişim bağlantıları','Detailed description and applicable contact links'],['İşletmeye uygun hizmet, ürün ve rezervasyon alanları','Applicable services, products and booking fields'],['365 gün Plus üyelik; ayrı banner teklifleri','365-day Plus membership; separate banner offers']];
        $h='<div class="hmt-membership-portal"><header class="hmt-membership-hero"><span>HELLO MY TÜRKİYE · '.$t('İŞLETME ÜYELİKLERİ','BUSINESS MEMBERSHIPS').'</span><h1>'.$t('İşletmeniz Türkiye ile Buluşsun','Let Türkiye Discover Your Business').'</h1><p>'.$t('81 il. Sınırsız keşif. İşletmenizi ücretsiz sahiplenecek veya rehberde daha kapsamlı bir profil oluşturacaksınız.','81 provinces. Endless discovery. Claim your business for free or build a richer directory profile.').'</p></header>';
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
body.hmt-membership-page #content,body:has(.hmt-membership-portal) #content{background-color:#fff7ef;background-image:radial-gradient(ellipse at 12% 0%,#ecd4ba70 0%,transparent 38%),radial-gradient(ellipse at 92% 55%,#ecd6ac55 0%,transparent 44%),url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22144%22%20height%3D%22144%22%20viewBox%3D%220%200%20144%20144%22%3E%3Cg%20fill%3D%22none%22%20stroke%3D%22%23b88b42%22%20stroke-opacity%3D%22.095%22%20stroke-width%3D%221%22%3E%3Cpath%20d%3D%22M72%2029%2084%2060%20115%2072%2084%2084%2072%20115%2060%2084%2029%2072%2060%2060Z%22%2F%3E%3Cpath%20d%3D%22M72%2047%2097%2072%2072%2097%2047%2072Z%22%2F%3E%3Ccircle%20cx%3D%2272%22%20cy%3D%2272%22%20r%3D%227%22%2F%3E%3Cpath%20d%3D%22M0%200%2018%2018%200%2036M144%200%20126%2018%20144%2036M0%20144%2018%20126%200%20108M144%20144%20126%20126%20144%20108%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E");background-size:auto,auto,144px 144px}body.hmt-membership-page #content .ast-container,body.hmt-membership-page #content .ast-article-single,body:has(.hmt-membership-portal) #content .ast-container,body:has(.hmt-membership-portal) #content .ast-article-single{background:transparent!important}</style>';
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
HMT_EXAMPLES
printf '%s  %s\n' 'bd5cd26bd65bb33b0a523f7408f4e5fa68c8c636262f090c400bbeec1aff668f' "$B/candidate.php" | sha256sum -c -
"$P" -l "$B/candidate.php"
echo 'R108D_ADAY_OK | ORNEK_KARTLAR_FIYAT_USTU | SAYFAYA_OZEL_ARKAPLAN | SADECE_TEMSILI_GORUNUM'
if [ "$MODE" = "--check" ];then echo 'R108D_CHECK_OK | CANLIYA_YAZILMADI';exit 0;fi
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
"$P" -l "$F" || { cp -p "$B/original.php" "$F";exit 1; }
sha256sum "$F"
echo "R108D_OK | YEDEK=$B"
