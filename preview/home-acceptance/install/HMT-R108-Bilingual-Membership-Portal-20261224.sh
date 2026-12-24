#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
A=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-commerce.php
NEW=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
OLD=628e721660a191489048776ee1c114aa71ea8e97dab3058a506331d470572738
OLD_A=2b5a9f47ae7930289e4b6924455a42d46347a53d4ab6d196e88a45a5266e0e5d
[ -f "$F" ] && [ ! -L "$F" ] && [ -f "$A" ] && [ ! -L "$A" ] && [ ! -e "$NEW" ] && [ ! -L "$NEW" ]
printf '%s  %s\n' "$OLD" "$F" "$OLD_A" "$A" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R108-PORTAL.XXXXXXXX")
export B F A
cp -p "$F" "$B/original-main.php";cp -p "$A" "$B/original-admin.php"
cat > "$B/membership-portal.php" <<'HMT_PORTAL'
<?php
/** HMT verified-owner annual membership portal. No real payments or mail delivery. */
defined('ABSPATH') || exit;
final class HMT_Membership_Portal_108 {
    const TR='isletme-uyelikleri';
    const EN='business-memberships';
    const CPT='hmt_member_order';
    public static function boot(): void {
        add_shortcode('hmt_membership_portal',[__CLASS__,'render']);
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
        $h.='<div class="hmt-membership-grid"><article class="hmt-membership-card"><h2>'.$t('Standart','Standard').'</h2><p class="hmt-membership-price">'.esc_html(self::format(0,$l)).'</p><p>'.$t('Sahiplen veya işletmeni ekle','Claim or add your business').'</p>'.self::benefits($l,$free);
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
        $h.='<style>.hmt-membership-portal{--hmmp-b:#a3263a;--hmmp-bg:#fff8f4;--hmmp-ink:#392a2a;max-width:1150px;margin:32px auto;padding:0 18px;color:var(--hmmp-ink);font-family:Tienne,Georgia,serif}.hmt-membership-portal .hmt-membership-hero{background:var(--hmmp-bg);border:1px solid #ead7d2;border-radius:18px;padding:48px 32px;text-align:center;margin-bottom:28px}.hmt-membership-hero span{font-size:.83rem;letter-spacing:.12em;color:var(--hmmp-b);font-weight:700}.hmt-membership-hero h1{color:var(--hmmp-b);font-size:clamp(1.9rem,4vw,3.1rem);margin:18px 0}.hmt-membership-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px}.hmt-membership-card{border:1px solid #e3d4cd;padding:28px;border-radius:16px;background:#fff;box-shadow:0 9px 24px #5525160a}.hmt-membership-plus{border:2px solid var(--hmmp-b);background:var(--hmmp-bg)}.hmt-membership-card h2,.hmt-membership-extra h2{color:var(--hmmp-b);margin:0 0 14px}.hmt-membership-price{font-size:2.4rem;line-height:1.3;font-weight:700;margin:0 0 12px}.hmt-membership-price small{font-size:1rem;font-weight:400}.hmt-membership-card ul{margin:20px 0;padding-left:1.3em}.hmt-membership-card li{margin:0 0 12px}.hmt-membership-button{display:inline-block;color:white!important;background:var(--hmmp-b);padding:12px 18px;border:0;border-radius:8px;text-decoration:none!important;cursor:pointer}.hmt-membership-textlink{display:block;color:var(--hmmp-b);margin-top:12px;text-decoration:none}.hmt-membership-extra{background:var(--hmmp-bg);border:1px solid #ead7d2;border-radius:14px;margin:24px 0;padding:22px 28px}.hmt-membership-note{font-size:.95rem}.hmt-membership-owner{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #e5d6d1}.hmt-membership-portal a:focus-visible,.hmt-membership-portal button:focus-visible{outline:3px solid #392a2a;outline-offset:3px}@media(max-width:700px){.hmt-membership-grid{grid-template-columns:1fr}.hmt-membership-hero{padding:24px 15px!important}.hmt-membership-owner{align-items:flex-start;flex-direction:column}}</style>';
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
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||get_option('siteurl')!=='https://hellomyturkiye.com')exit(1);
if(!has_filter('pre_wp_mail','hmt_membership_pause_mail')||!class_exists('HMT_Membership_Admin_107')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false||class_exists('HMT_Membership_Portal_108')||!function_exists('pll_set_post_language')||!function_exists('pll_save_post_translations'))exit(1);
foreach(['isletme-uyelikleri','business-memberships'] as $slug)if(get_page_by_path($slug,OBJECT,'page')){echo "DURDURULDU | MEVCUT_SAYFA $slug\n";exit(1);}
foreach(['sign-in-2','listeleme-ekle','tum-listelemeler','isletme-sahiplen-basvuru'] as $slug){
 $p=get_page_by_path($slug,OBJECT,'page');if(!$p||$p->post_status!=='publish'||pll_get_post_language($p->ID,'slug')!=='tr')exit(1);
 $e=(int)pll_get_post($p->ID,'en');if(!$e||get_post_status($e)!=='publish'||(int)pll_get_post($e,'tr')!==(int)$p->ID)exit(1);
}
function replace_one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK');return str_replace($a,$b,$s);}
$s=file_get_contents(getenv('F'));
$a="require_once __DIR__.'/includes/membership-commerce.php';";
$s=replace_one($s,$a,$a."\nrequire_once __DIR__.'/includes/membership-portal.php';");
if(file_put_contents(getenv('B').'/candidate-main.php',$s)!==strlen($s))exit(1);
$s=file_get_contents(getenv('A'));
$a="echo '</tbody></table></div>';";
$b="echo '</tbody></table>';do_action('hmt_membership_admin_after_orders');echo '</div>';";
$s=replace_one($s,$a,$b);
if(file_put_contents(getenv('B').'/candidate-admin.php',$s)!==strlen($s))exit(1);
echo "R108_ADAY_OK | TR_EN_ESLESME=4/4 | GERCEK_ODEME_KAPALI\n";
PHP
"$P" -l "$B/candidate-main.php";"$P" -l "$B/candidate-admin.php";"$P" -l "$B/membership-portal.php"
cat > "$B/test.php" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function add_action(...$a){}function add_filter(...$a){}function add_shortcode(...$a){}
$GLOBALS['test_pair']=[10=>['tr'=>10,'en'=>11],11=>['tr'=>10,'en'=>11]];
$GLOBALS['test_status']=[10=>'publish',11=>'publish'];
$GLOBALS['test_meta']=[10=>['_hmt_claim_verified_user_id'=>40],11=>['_hmt_listing_translation_source'=>10]];
$GLOBALS['test_author']=[10=>40,11=>1];
function get_post_type($id){return isset($GLOBALS['test_pair'][$id])?'at_biz_dir':false;}
function get_post_status($id){return $GLOBALS['test_status'][$id]??false;}
function pll_get_post($id,$l){return $GLOBALS['test_pair'][$id][$l]??0;}
function pll_get_post_language($id,$f){return $id===10?'tr':'en';}
function get_post_meta($id,$k,$s){return $GLOBALS['test_meta'][$id][$k]??'';}
function get_post_field($k,$id){return $GLOBALS['test_author'][$id]??0;}
require __DIR__.'/membership-portal.php';
$c='HMT_Membership_Portal_108';
function yes($v,$s){if(!$v){echo "HATA $s\n";exit(1);}}
$p=$c::pair(10);yes($p===['tr'=>10,'en'=>11],'TR');
yes($c::pair(11)===$p,'EN');
yes($c::owns($p,40),'OWNER');
yes(!$c::owns($p,41),'NON_OWNER');
$GLOBALS['test_meta'][11]['_hmt_claim_verified_user_id']=41;yes(!$c::owns($p,40),'CONFLICT');unset($GLOBALS['test_meta'][11]['_hmt_claim_verified_user_id']);
$GLOBALS['test_meta'][11]['_hmt_listing_translation_source']=9;yes($c::pair(10)===null,'SOURCE');$GLOBALS['test_meta'][11]['_hmt_listing_translation_source']=10;
$GLOBALS['test_status'][11]='draft';yes($c::pair(10)===null,'DRAFT');$GLOBALS['test_status'][11]='publish';
$GLOBALS['test_pair'][11]['tr']=12;yes($c::pair(10)===null,'PAIR');
echo "R108_TEST_OK | 8/8 | TEK_ISLETME_TR_EN | YETKISIZ_RED\n";
PHP
"$P" -l "$B/test.php";"$P" "$B/test.php"
if [ "$MODE" = --check ]; then echo "R108_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI";exit 0;fi
printf '%s  %s\n' "$OLD" "$F" "$OLD_A" "$A" | sha256sum -c -
[ ! -e "$NEW" ] && [ ! -L "$NEW" ]
rollback(){
 if [ -f "$NEW" ];then mv "$NEW" "$B/rollback-membership-portal.php";fi
 cp -p "$B/original-main.php" "$B/restore-main.php" && mv -f "$B/restore-main.php" "$F"
 cp -p "$B/original-admin.php" "$B/restore-admin.php" && mv -f "$B/restore-admin.php" "$A"
}
trap rollback EXIT
cp "$B/membership-portal.php" "$NEW";chmod 644 "$NEW"
chmod --reference="$F" "$B/candidate-main.php";chmod --reference="$A" "$B/candidate-admin.php"
mv -f "$B/candidate-main.php" "$F";mv -f "$B/candidate-admin.php" "$A"
"$P" -l "$F";"$P" -l "$A";"$P" -l "$NEW"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Membership_Portal_108')||!shortcode_exists('hmt_membership_portal')||!has_action('admin_post_hmt_membership_interest')||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||!get_directorist_option('disable_email_notification')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
$made=[];
try{
 foreach(['isletme-uyelikleri','business-memberships'] as $slug)if(get_page_by_path($slug,OBJECT,'page'))throw new RuntimeException('MEVCUT_SAYFA');
 $authors=get_users(['role'=>'administrator','fields'=>'ID','number'=>1]);$uid=(int)($authors[0]??0);if(!$uid||!user_can($uid,'manage_options'))throw new RuntimeException('ADMIN');
 $defs=['tr'=>['isletme-uyelikleri','İşletme Üyelikleri'],'en'=>['business-memberships','Business Memberships']];
 foreach($defs as $lang=>[$slug,$title]){
  $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_name'=>$slug,'post_title'=>$title,'post_author'=>$uid,'post_content'=>'[hmt_membership_portal]','comment_status'=>'closed','ping_status'=>'closed','meta_input'=>['_hmt_membership_portal_r108'=>'1']],true);
  if(is_wp_error($id)||!$id)throw new RuntimeException('TASLAK '.$lang);
  $made[$lang]=(int)$id;
  pll_set_post_language($id,$lang);
 }
 pll_save_post_translations($made);
 foreach($made as $l=>$id){
  $p=get_post($id);
  if(!$p||$p->post_status!=='draft'||$p->post_name!==$defs[$l][0]||pll_get_post_language($id,'slug')!==$l||(int)pll_get_post($id,$l==='tr'?'en':'tr')!==$made[$l==='tr'?'en':'tr'])throw new RuntimeException('DIL '.$l);
 }
 $j=json_encode($made,JSON_THROW_ON_ERROR);if(file_put_contents(getenv('B').'/draft-ids.json',$j)!==strlen($j))throw new RuntimeException('KAYIT');
 echo "R108_TASLAK_OK | TR=".$made['tr']." | EN=".$made['en']." | YAYIN_HENUZ_YOK | MAIL_KAPALI | ODEME_KAPALI\n";
}catch(Throwable $e){
 foreach($made as $id)if(get_post_status($id)==='draft'&&get_post_meta($id,'_hmt_membership_portal_r108',true)==='1')wp_delete_post($id,true);
 echo 'DURDURULDU | '.$e->getMessage()."\n";exit(1);
}
PHP
trap - EXIT
sha256sum "$F" "$A" "$NEW"
echo "R108_OK | YEDEK=$B"
