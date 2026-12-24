#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="$(printf '%s' "${1:-}")"
case "$MODE" in --check|--apply) ;; *) echo 'Kullanim: --check veya --apply'; exit 1;; esac
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
F1=wp-content/plugins/hmt-central-banner/hmt-central-banner.php
F2=wp-content/plugins/hmt-footer-bridge/hmt-footer-bridge.php
F3=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
F4=wp-content/plugins/hmt-shared-design-shell/hmt-shared-design-shell.php
printf '%s  %s\n' \
'aac9af554c2829855acd348aa700654759d8ae02ae6c1671d896d402e174f1bc' "$F1" \
'6ec8ab495c919cdd4b17570f3c32734cf5d23d7b9e550f2ac0ad5472ec86290c' "$F2" \
'c4f7d1483061935c98ab69b80824dcf94a422b4c3f722723d6154d40f57368c7' "$F3" \
'b9d3a4069deaa53bc17f13d08e3a7a2ff2ecbd69ff91a59b14d7800d1fc5807a' "$F4" | sha256sum -c -
for f in "$F1" "$F2" "$F3" "$F4";do [ -f "$f" ] && [ ! -L "$f" ];done
B=$(mktemp -d "$HOME/HMT-R114-PORTAL-LINKS.XXXXXXXX")
export B F1 F2 F3 F4
for i in 1 2 3 4;do
 case "$i" in 1) f="$F1";;2) f="$F2";;3) f="$F3";;4) f="$F4";;esac
 cp -p "$f" "$B/original-$i.php"
 cp -p "$f" "$B/candidate-$i.php"
done
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||get_option('home')!=='https://hellomyturkiye.com'||get_option('siteurl')!=='https://hellomyturkiye.com'||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
foreach(['tr'=>62407,'en'=>62408] as $l=>$id){
 $p=get_post($id);
 if(!$p||$p->post_type!=='page'||$p->post_status!=='draft'||$p->post_password!==''||$p->post_name!==($l==='tr'?'isletme-uyelikleri':'business-memberships')||!has_shortcode($p->post_content,'hmt_membership_portal')||pll_get_post_language($id,'slug')!==$l||(int)pll_get_post($id,$l==='tr'?'en':'tr')!==($l==='tr'?62408:62407))exit(1);
}
if(!has_action('admin_post_nopriv_hmt_banner_pre_request')||!HMT_Membership_Portal_108::banner_request_scope_valid('membership_plus','plus_12','','','')||HMT_Membership_Portal_108::banner_request_scope_valid('membership_plus','plus_12','duzce','',''))exit(1);
$r=new ReflectionMethod('HMT_Membership_Portal_108','banner_examples');
foreach(['tr','en'] as $l){$h=$r->invoke(null,$l);if(substr_count($h,'id="hmt-banner-request"')!==1||!str_contains($h,'_hmt_banner_nonce'))exit(1);}
if(file_put_contents(getenv('B').'/pages-before.json',wp_json_encode(array_map(static fn($id)=>get_post($id,ARRAY_A),[62407,62408])))===false)exit(1);
echo "R114_ONKONTROL_OK | TR_EN_TASLAK | MAIL_VE_GERCEK_ODEME_KAPALI\n";
PHP
"$P" <<'PHP'
<?php
function change_once($s,$a,$b,$label){if(substr_count($s,$a)!==1)throw new RuntimeException($label);return str_replace($a,$b,$s);}
function read_candidate($i){$s=file_get_contents(getenv('B').'/candidate-'.$i.'.php');if(!is_string($s)||$s==='')throw new RuntimeException('READ '.$i);return $s;}
function write_candidate($i,$s){if(file_put_contents(getenv('B').'/candidate-'.$i.'.php',$s)!==strlen($s))throw new RuntimeException('WRITE '.$i);}
try {
// Keep existing curated and health CTAs, change only available paid ad links.
$s=read_candidate(1);
$a=<<<'OLD'
                if ($national_lang && !$visual) {
OLD;
$b=<<<'NEW'
                // A paid-space invitation leads to the common pricing page. Editorial and health slots remain separate.
                $commerce = class_exists('HMT_Membership_Portal_108') ? HMT_Membership_Portal_108::page_url(HMT_Membership_Portal_108::TR,$en?'en':'tr') : '';
                $health_topics=array('health','medical','hospitals','private_hospitals','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids');
                if ($commerce && in_array($kind,array('sponsor','monthly'),true) && !in_array($topic,$health_topics,true)) {
                    $empty_url=$commerce;
                    $empty_label=$national_lang?($en?'Become a Corporate Sponsor':'Kurumsal Sponsor Olun'):($en?'Advertise Here':'Bu Alanda Reklam Verin');
                }
                if ($national_lang && !$visual) {
NEW;
$s=change_once($s,$a,$b,'BANNER EMPTY');
$a=<<<'OLD'
        $label = $en ? 'Become a Sponsor' : 'Sponsor Ol';
        $url = self::empty_contact_url($en ? 'en' : 'tr');
OLD;
$b=<<<'NEW'
        $url=class_exists('HMT_Membership_Portal_108')?HMT_Membership_Portal_108::page_url(HMT_Membership_Portal_108::TR,$en?'en':'tr'):'';
        $label=$url?($en?'Become a Corporate Sponsor':'Kurumsal Sponsor Olun'):($en?'Become a Sponsor':'Sponsor Ol');
        if(!$url)$url=self::empty_contact_url($en?'en':'tr');
NEW;
$s=change_once($s,$a,$b,'CORPORATE');
write_candidate(1,$s);
$s=read_candidate(2);
$a=<<<'OLD'
function hmt_footer_bridge_apply(string $html, string $lang = 'tr'): string {
OLD;
$b=<<<'NEW'
/** Add only one commerce link to each existing shared navigation, without rebuilding the footer. */
function hmt_footer_bridge_commerce(string $html,string $lang='tr'): string {
    if (!class_exists('HMT_Membership_Portal_108') || !in_array($lang,['tr','en'],true)) return $html;
    $url=HMT_Membership_Portal_108::page_url(HMT_Membership_Portal_108::TR,$lang);
    if(!$url || wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(home_url('/'),PHP_URL_HOST))return $html;
    $label=$lang==='en'?'Membership & Advertising Prices':'Üyelikler ve Reklam Fiyatları';
    $short=$lang==='en'?'Membership & Advertising':'Üyelik ve Reklam';
    $html=preg_replace_callback('~(<div\b[^>]*class=["\x27][^"\x27]*\bhmtmotion__bar\b[^"\x27]*["\x27][^>]*>[\s\S]{0,5000}?<nav\b[^>]*>)([\s\S]{0,4500}?)(</nav>)~i',static function($m)use($url,$short){
        if(strpos($m[2],'hmt-commerce-nav')!==false||strpos($m[2],'href="'.esc_url($url).'"')!==false)return $m[0];
        return $m[1].$m[2].'<a class="hmt-commerce-nav" href="'.esc_url($url).'">'.esc_html($short).'</a>'.$m[3];
    },$html,1)??$html;
    return preg_replace_callback('~<footer\b[^>]*class=["\x27][^"\x27]*\bhmtmotion__footer\b[^"\x27]*["\x27][^>]*>[\s\S]*?</footer>~i',static function($m)use($url,$label){
        $foot=$m[0];
        if(strpos($foot,'hmt-commerce-footer')!==false||strpos($foot,'href="'.esc_url($url).'"')!==false)return $foot;
        return preg_replace_callback('~(<h3\b[^>]*>\s*(?:İşletmeler İçin|For businesses)\s*</h3>[\s\S]{0,2500}?<div\b[^>]*class=["\x27]hmtmotion__buttons["\x27][^>]*>)([\s\S]{0,2500}?)(</div>)~iu',static function($n)use($url,$label){
            return $n[1].$n[2].'<a class="hmtmotion__button hmtmotion__button--outline hmt-commerce-footer" href="'.esc_url($url).'">'.esc_html($label).'</a>'.$n[3];
        },$foot,1)??$foot;
    },$html,1)??$html;
}
function hmt_footer_bridge_apply(string $html, string $lang = 'tr'): string {
    $html=hmt_footer_bridge_commerce($html,$lang);
NEW;
$s=change_once($s,$a,$b,'FOOTER');
write_candidate(2,$s);
// The footer and header of the corporate/business shared shell are rendered independently of the_content.
$s=read_candidate(4);
$a=<<<'OLD'
 return '<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-header" aria-label="Hello My Türkiye ortak üst menüsü"><div class="hmtmotion__bar">'
OLD;
$b=<<<'NEW'
 $html='<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-header" aria-label="Hello My Türkiye ortak üst menüsü"><div class="hmtmotion__bar">'
NEW;
$s=change_once($s,$a,$b,'SHELL HEADER');
$a=<<<'OLD'
 .'<div class="hmtmotion__languages" aria-label="Diller"><a lang="tr" hreflang="tr" href="'.$tr.'" aria-current="true">Türkçe</a><a lang="en" hreflang="en" href="'.$en.'">English</a></div></div></section>';
}
function hmt_shell_footer_tr(int $id): string {
OLD;
$b=<<<'NEW'
 .'<div class="hmtmotion__languages" aria-label="Diller"><a lang="tr" hreflang="tr" href="'.$tr.'" aria-current="true">Türkçe</a><a lang="en" hreflang="en" href="'.$en.'">English</a></div></div></section>';
 $locale=function_exists('pll_get_post_language')&&pll_get_post_language((int)get_queried_object_id(),'slug')==='en'?'en':'tr';
 return function_exists('hmt_footer_bridge_commerce')?hmt_footer_bridge_commerce($html,$locale):$html;
}
function hmt_shell_footer_tr(int $id): string {
NEW;
$s=change_once($s,$a,$b,'SHELL HEADER RETURN');
// Footer shell is translated downstream; use the actual queried language to resolve the link.
$a=<<<'OLD'
 return '<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-bottom" aria-label="Hello My Türkiye ortak alt menüsü">'
OLD;
$b=<<<'NEW'
 $html='<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-bottom" aria-label="Hello My Türkiye ortak alt menüsü">'
NEW;
$s=change_once($s,$a,$b,'SHELL FOOTER');
$a=<<<'OLD'
 .'<div class="hmtmotion__footerline">81 İL. SINIRSIZ KEŞİF.</div></footer></section>';
}
OLD;
$b=<<<'NEW'
 .'<div class="hmtmotion__footerline">81 İL. SINIRSIZ KEŞİF.</div></footer></section>';
 $locale=function_exists('pll_get_post_language')&&pll_get_post_language((int)get_queried_object_id(),'slug')==='en'?'en':'tr';
 return function_exists('hmt_footer_bridge_commerce')?hmt_footer_bridge_commerce($html,$locale):$html;
}
NEW;
$s=change_once($s,$a,$b,'SHELL FOOTER RETURN');write_candidate(4,$s);
// Portal-only cache prevention, privacy link and dashboard access. No actual purchase is enabled.
$s=read_candidate(3);
$a=<<<'OLD'
        add_action('admin_post_hmt_membership_interest',[__CLASS__,'interest']);
OLD;
$b=<<<'NEW'
        add_action('template_redirect',[__CLASS__,'portal_no_cache'],0);
        add_filter('the_content',[__CLASS__,'dashboard_commerce_links'],8);
        add_action('admin_post_hmt_membership_interest',[__CLASS__,'interest']);
NEW;
$s=change_once($s,$a,$b,'PORTAL HOOKS');
$a=<<<'OLD'
    private static function lang(): string {
OLD;
$b=<<<'NEW'
    public static function portal_no_cache(): void {
        if(!is_page())return;
        $p=get_post(get_queried_object_id());
        if(!$p||!has_shortcode($p->post_content,'hmt_membership_portal'))return;
        if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
        nocache_headers();
    }
    public static function dashboard_commerce_links($html){
        if(!is_string($html)||!is_page()||!is_user_logged_in()||!is_main_query()||!in_the_loop()||strpos($html,'hmt-dashboard-commerce')!==false)return $html;
        $p=get_post(get_queried_object_id());
        if(!$p||!has_shortcode($p->post_content,'directorist_user_dashboard'))return $html;
        $l=self::lang();$dash=self::page_url('kontrol-paneli',$l);$u=self::page_url(self::TR,$l);
        if(!$dash||!$u||untrailingslashit($dash)!==untrailingslashit(get_permalink($p->ID)))return $html;
        $text=$l==='en'?'Upgrade to Plus':'Plus’a Geç';$ad=$l==='en'?'Advertise':'Reklam Ver';
        return '<div class="hmt-dashboard-commerce" style="display:flex;flex-wrap:wrap;gap:12px;margin:12px 0 24px"><a style="background:#937022;color:#fff;padding:12px 20px;border-radius:8px;font-weight:700" href="'.esc_url($u.'#hmt-membership-plans').'">'.esc_html($text).'</a><a style="background:#a3263a;color:#fff;padding:12px 20px;border-radius:8px;font-weight:700" href="'.esc_url($u).'">'.esc_html($ad).'</a></div>'.$html;
    }
    private static function lang(): string {
NEW;
$s=change_once($s,$a,$b,'PORTAL METHODS');
// Provide a current localized privacy link, without changing the customer's form fields.
$a=<<<'OLD'
        $js=<<<'HMT_REQUEST_JS'
OLD;
$b=<<<'NEW'
        $privacy_id=class_exists('HMT_Central_Core')?(int)HMT_Central_Core::page_id('privacy',$l):0;
        if($privacy_id&&get_post_status($privacy_id)==='publish'&&pll_get_post_language($privacy_id,'slug')===$l){
            $privacy=get_permalink($privacy_id);
            if($privacy&&wp_parse_url($privacy,PHP_URL_HOST)===wp_parse_url(home_url('/'),PHP_URL_HOST))
                $h=str_replace('</form></div>','<p class="hmt-ad-request-notice"><a href="'.esc_url($privacy).'">'.$t('Gizlilik Politikası','Privacy Policy').'</a></p></form></div>',$h);
        }
        $js=<<<'HMT_REQUEST_JS'
NEW;
$s=change_once($s,$a,$b,'PRIVACY LINK');write_candidate(3,$s);
echo "R114_ADAY_OK | FOOTER_MENU_BANNER_PANEL | IL_SECIMI_OTOMATIK_DEGIL\n";
}catch(Throwable $e){echo "DURDURULDU | ".$e->getMessage()."\n";exit(1);}
PHP
for i in 1 2 3 4;do "$P" -l "$B/candidate-$i.php";done
if [ "$MODE" = --check ];then echo "R114_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
for i in 1 2 3 4;do
 case "$i" in 1) f="$F1";;2) f="$F2";;3) f="$F3";;4) f="$F4";;esac
 cmp -s "$f" "$B/original-$i.php"
done
rollback(){
 "$P" <<'PHP' || true
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$before=json_decode((string)file_get_contents(getenv('B').'/pages-before.json'),true);
if(!is_array($before)||count($before)!==2)exit(1);
foreach($before as $p){
 $id=(int)($p['ID']??0);
 if(!in_array($id,[62407,62408],true)||($p['post_status']??'')!=='draft')exit(1);
 $fields=['post_status'=>'draft'];
 foreach(['post_date','post_date_gmt','post_modified','post_modified_gmt'] as $k)$fields[$k]=$p[$k];
 if($wpdb->update($wpdb->posts,$fields,['ID'=>$id,'post_status'=>'publish','post_name'=>$p['post_name']])===false)exit(1);
}
PHP
 for i in 1 2 3 4;do
 case "$i" in 1) f="$F1";;2) f="$F2";;3) f="$F3";;4) f="$F4";;esac
 cp -p "$B/original-$i.php" "$B/restore-$i.php" && mv -f "$B/restore-$i.php" "$f"
 done
 echo "R114_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
for i in 1 2 3 4;do
 case "$i" in 1) f="$F1";;2) f="$F2";;3) f="$F3";;4) f="$F4";;esac
 chmod --reference="$f" "$B/candidate-$i.php"
 mv -f "$B/candidate-$i.php" "$f"
done
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
foreach([62407,62408] as $id){
 if(get_post_status($id)!=='draft')exit(1);
 $r=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
 if(is_wp_error($r)||$r!==$id||get_post_status($id)!=='publish')exit(1);
}
foreach(['tr'=>'https://hellomyturkiye.com/isletme-uyelikleri/','en'=>'https://hellomyturkiye.com/en/business-memberships/'] as $l=>$url){
 if(HMT_Membership_Portal_108::page_url(HMT_Membership_Portal_108::TR,$l)!==$url)exit(1);
 $heading=$l==='en'?'For Businesses':'İşletmeler İçin';
 $sample='<div class="hmtmotion__bar"><nav><a href="/test/">Menu</a></nav></div><footer class="hmtmotion__footer"><div><h3>'.$heading.'</h3><p>Test</p><div class="hmtmotion__buttons"><a href="/test/">Test</a></div></div></footer>';
 $out=hmt_footer_bridge_commerce($sample,$l);
 if(substr_count($out,'hmt-commerce-nav')!==1||substr_count($out,'hmt-commerce-footer')!==1||substr_count($out,$url)!==2||hmt_footer_bridge_commerce($out,$l)!==$out)exit(1);
 echo "R114_LINK_OK | $l | $url\n";
}
if(has_action('template_redirect',['HMT_Membership_Portal_108','portal_no_cache'])===false||has_filter('the_content',['HMT_Membership_Portal_108','dashboard_commerce_links'])===false||has_action('admin_post_nopriv_hmt_banner_pre_request')===false)exit(1);
echo "R114_RUNTIME_OK | TR_EN_YAYIN | ON_TALEP | GERCEK_ODEME_KAPALI | MAIL_KORUMA_AKTIF\n";
PHP
trap - EXIT
echo "R114_OK | YEDEK=$B"
