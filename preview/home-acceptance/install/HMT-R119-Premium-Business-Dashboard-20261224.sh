#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
printf '%s  %s\n' '76a11b96e3f6ddcde7b8e248a0049e33a3792010b6d9a509784369e67d248049' "$F" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ]
B=$(mktemp -d "$HOME/HMT-R119-DASHBOARD.XXXXXXXX")
export F B
cp -p "$F" "$B/original.php";cp -p "$F" "$B/candidate.php"
cat >"$B/dashboard.txt" <<'R119_PHP'
    /** A private, language-verified login/dashboard surface. No global redirects. */
    public static function dashboard_login_redirect(): void {
        if(is_admin()||!is_page()||is_preview())return;
        $p=get_post(get_queried_object_id());
        if(!$p||$p->post_status!=='publish'||$p->post_password!=='')return;
        $l=self::lang();$current=untrailingslashit((string)get_permalink($p->ID));
        $login=self::page_url('sign-in-2',$l);$dash=self::page_url('kontrol-paneli',$l);
        if(!$login||!$dash||!in_array($current,[untrailingslashit($login),untrailingslashit($dash)],true))return;
        if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
        nocache_headers();
        if(!is_user_logged_in()||current_user_can('manage_options')||$current!==untrailingslashit($login))return;
        $dest=$dash;
        // Preserve a genuine ownership-return route, never arbitrary external destinations.
        $raw=isset($_GET['redirect_to'])&&is_string($_GET['redirect_to'])?wp_unslash($_GET['redirect_to']):'';
        $claim=self::page_url('isletme-sahiplen-basvuru',$l);
        if($raw!==''&&$claim){
            $v=wp_parse_url($raw);$c=wp_parse_url($claim);
            if(is_array($v)&&is_array($c)&&($v['scheme']??'')==='https'&&($v['host']??'')===($c['host']??'')&&untrailingslashit((string)($v['path']??''))===untrailingslashit((string)($c['path']??''))){
                parse_str((string)($v['query']??''),$params);
                if(isset($params['listing_id'])&&is_scalar($params['listing_id'])&&($id=absint($params['listing_id']))&&self::pair($id))$dest=add_query_arg('listing_id',$id,$claim);
            }
        }
        wp_safe_redirect($dest,302);exit;
    }
    private static function dashboard_stats(int $uid): array {
        $out=['business'=>0,'verified'=>0,'plus'=>0,'pending'=>0,'bounded'=>false];
        if($uid<1)return $out;
        $ids=get_posts(['post_type'=>'at_biz_dir','post_status'=>['publish','pending','draft','private'],'author'=>$uid,'fields'=>'ids','posts_per_page'=>101,'orderby'=>'ID','order'=>'DESC','suppress_filters'=>true,'lang'=>'','no_found_rows'=>true]);
        $seen=[];
        $out['bounded']=count($ids)>100;
        $today=current_time('Y-m-d');
        foreach(array_slice($ids,0,100) as $id){
            $id=(int)$id;$pair=self::pair($id);$key=$pair?'pair-'.$pair['tr']:'listing-'.$id;
            if(isset($seen[$key]))continue;$seen[$key]=true;$out['business']++;
            if(!$pair||!self::owns($pair,$uid))continue;
            $out['verified']++;
            if(class_exists('HMT_Zonguldak_Listing_Tier_300')){
                $f=HMT_Zonguldak_Listing_Tier_300::flags(['directorist_id'=>$pair['tr']]);
                if(!empty($f['premium'])&&!empty($f['premium_owner_verified'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)($f['premium_start']??''))&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)($f['premium_expiry']??''))&&$f['premium_start']<=$today&&$today<=$f['premium_expiry'])$out['plus']++;
            }
        }
        $claims=get_posts(['post_type'=>'hmt_owner_claim','post_status'=>'private','author'=>$uid,'fields'=>'ids','posts_per_page'=>101,'meta_key'=>'_hmt_claim_status','meta_value'=>'pending','no_found_rows'=>true,'suppress_filters'=>true]);
        $out['pending']=count($claims);return $out;
    }
    public static function dashboard_commerce_links($html){
        if(!is_string($html)||!is_page()||!is_user_logged_in()||!is_main_query()||!in_the_loop()||strpos($html,'hmt-dashboard-commerce')!==false)return $html;
        $p=get_post(get_queried_object_id());
        if(!$p||!has_shortcode($p->post_content,'directorist_user_dashboard'))return $html;
        $l=self::lang();$dash=self::page_url('kontrol-paneli',$l);$u=self::page_url(self::TR,$l);
        if(!$dash||!$u||untrailingslashit($dash)!==untrailingslashit(get_permalink($p->ID)))return $html;
        $tr=static fn($a,$b)=>$l==='en'?$b:$a;
        $s=self::dashboard_stats(get_current_user_id());
        $claim=self::page_url('isletme-sahiplen-basvuru',$l);$add=self::page_url('listeleme-ekle',$l);
        $dir=self::page_url('tum-listelemeler',$l);
        $offer=class_exists('HMT_Zonguldak_Listing_Tier_300')?HMT_Zonguldak_Listing_Tier_300::membership_offer():[];
        $price=isset($offer['plus_minor'])?self::format((int)$offer['plus_minor'],$l):$tr('Fiyatları incele','View prices');
        $plus=$l==='en'?$price.' / year':$price.' / yıl';
        $motif='<svg class="hmt-dash-motif" viewBox="0 0 240 240" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="120" cy="120" r="112"/><circle cx="120" cy="120" r="99"/><circle cx="120" cy="120" r="79"/><path d="M120 12 143 65 195 45 175 97 228 120 175 143 195 195 143 175 120 228 97 175 45 195 65 143 12 120 65 97 45 45 97 65Z"/><path d="M120 39 138 79 177 63 161 102 201 120 161 138 177 177 138 161 120 201 102 161 63 177 79 138 39 120 79 102 63 63 102 79Z"/><path d="M120 68 135 105 172 120 135 135 120 172 105 135 68 120 105 105Z"/><circle cx="120" cy="120" r="22"/><path d="M120 12V39M228 120H201M120 228V201M12 120H39M45 45l18 18m132-18-18 18m18 132-18-18M45 195l18-18"/></g></svg>';
        $css=<<<'CSS'
<style>.hmt-dashboard-commerce,.hmt-dashboard-native{box-sizing:border-box;width:min(1430px,calc(100% - 36px));margin:0 auto;font-family:Tienne,Georgia,serif;color:#342622}.hmt-dashboard-commerce *{box-sizing:border-box}.hmt-dashboard-commerce{padding:16px 0 0;--hmt-burgundy:#a3263a;--hmt-gold:#a48843;--hmt-cream:#fff8f4}.hmt-dashboard-commerce .hmt-dash-hero{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;min-height:190px;padding:30px 36px;border-radius:20px;color:#fffaf5;background:radial-gradient(circle at 90% 10%,#a3263a 0,transparent 42%),linear-gradient(125deg,#4e1b28,#8e2337 72%,#a3263a);border:1px solid #a97554;box-shadow:0 13px 32px #400f1b20}.hmt-dash-hero:after{content:"";position:absolute;inset:7px;border:1px solid #e4c78b5e;border-radius:14px;pointer-events:none;z-index:-1}.hmt-dash-hero .hmt-dash-motif{position:absolute;right:22px;top:-30px;width:255px;height:255px;color:#e6c88d;opacity:.6;z-index:-1}.hmt-dash-kicker{display:inline-block;font:700 11px Tienne,Georgia,serif;letter-spacing:2px;color:#f4dca4;margin:0 0 9px}.hmt-dash-hero h1{font:700 clamp(28px,4vw,43px)/1.14 Tienne,Georgia,serif;color:#fff8ee;margin:0 0 9px}.hmt-dash-hero p{font:400 15px/1.6 Tienne,Georgia,serif;max-width:660px;margin:0;color:#f9e8df}.hmt-dash-brand{display:inline-flex;align-items:center;gap:10px;font-size:12px;color:#f2d59e;margin-top:14px;letter-spacing:.3px}.hmt-dash-brand:before{content:"81";color:#efd7a3;border:1px solid #d8b46e;border-radius:50%;width:30px;height:30px;display:grid;place-items:center;font-weight:bold}.hmt-dash-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}.hmt-dash-stat{position:relative;overflow:hidden;min-height:112px;padding:18px 20px;border:1px solid #e4d4c8;border-radius:13px;background:linear-gradient(140deg,#fffdf9,#f8eee8);box-shadow:0 4px 15px #61263408}.hmt-dash-stat:after{content:"✧";position:absolute;right:12px;bottom:3px;font-size:56px;line-height:1;color:#c6a66c30;pointer-events:none}.hmt-dash-stat span{display:block;font-size:12px;color:#715c56;font-weight:700;letter-spacing:.25px}.hmt-dash-stat b{display:block;font:700 31px/1.25 Tienne,Georgia,serif;color:#842032;margin-top:7px}.hmt-dash-stat.gold b{color:#947026}.hmt-dash-stat small{display:block;font-size:10.5px;color:#87766b;line-height:1.4;margin-top:4px}.hmt-dash-actions{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 20px}.hmt-dashboard-commerce .hmt-dash-action{min-height:135px;display:flex;position:relative;flex-direction:column;justify-content:space-between;gap:7px;text-decoration:none!important;border:1px solid #dcc7b9;border-radius:13px;padding:17px 19px;background:#fff;color:#5c2630!important;box-shadow:0 5px 20px #4b20200c;transition:transform .16s,box-shadow .16s}.hmt-dashboard-commerce .hmt-dash-action:hover{transform:translateY(-2px);box-shadow:0 10px 20px #4b202015}.hmt-dash-action b{font:700 17px/1.25 Tienne,Georgia,serif;color:inherit}.hmt-dash-action small{font-size:12px;line-height:1.45;color:inherit;opacity:.84}.hmt-dash-action em{font:700 12px Tienne,Georgia,serif;font-style:normal;color:inherit}.hmt-dashboard-commerce .hmt-dash-action.primary{color:#fff!important;background:linear-gradient(135deg,#91243a,#a3263a);border-color:#9e3445}.hmt-dashboard-commerce .hmt-dash-action.gold{color:#4f3912!important;background:linear-gradient(130deg,#fff2cc,#e5c47d 70%,#f0d89e);border-color:#bb9449}.hmt-dashboard-commerce .hmt-dash-action.gold:after{content:"✷";position:absolute;right:12px;top:8px;color:#91713338;font-size:39px;pointer-events:none}.hmt-dashboard-commerce .hmt-dash-action.outline{border-color:#b86c70;background:linear-gradient(130deg,#fff,#f6e8e1)}.hmt-dash-note{display:flex;align-items:center;gap:11px;padding:12px 16px;background:#f6ede4;border:1px solid #e6d4c4;border-radius:10px;margin:0 0 20px;color:#6e4b3c;font:400 13px/1.45 Tienne,Georgia,serif}.hmt-dash-note b{color:#842032}.hmt-dashboard-native{padding:0 0 24px;margin-top:0}.hmt-dashboard-native .directorist-user-dashboard{margin-top:0!important}.hmt-dashboard-native .directorist-dashboard{margin-top:0!important}.hmt-dash-workspace-title{font:700 21px Tienne,Georgia,serif;color:#842032;border-bottom:1px solid #e2d1c4;padding-bottom:11px;margin:20px 0 13px;display:flex;align-items:center;gap:10px}.hmt-dash-workspace-title:before{content:"✧";color:#a48843;font-size:25px}.hmt-dashboard-commerce a:focus-visible,.hmt-dashboard-native a:focus-visible{outline:3px solid #ae823f;outline-offset:3px}@media(max-width:1000px){.hmt-dash-stats,.hmt-dash-actions{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt-dash-hero .hmt-dash-motif{opacity:.25;right:-35px}}@media(max-width:520px){.hmt-dashboard-commerce,.hmt-dashboard-native{width:calc(100% - 24px)}.hmt-dashboard-commerce .hmt-dash-hero{min-height:155px;padding:24px 20px;border-radius:14px}.hmt-dash-hero .hmt-dash-motif{width:165px;height:165px;top:0;right:-30px}.hmt-dash-stat{padding:12px;min-height:95px}.hmt-dash-stat b{font-size:25px}.hmt-dash-stats,.hmt-dash-actions{gap:9px}.hmt-dashboard-commerce .hmt-dash-action{min-height:122px;padding:12px}.hmt-dash-action b{font-size:15px}.hmt-dash-note{font-size:12px}}</style>
CSS;
        $out=$css.'<div class="hmt-dashboard-commerce"><section class="hmt-dash-hero">'.$motif.'<div><span class="hmt-dash-kicker">HELLO MY TÜRKİYE • '.esc_html($tr('İŞLETME MERKEZİ','BUSINESS CENTRE')).'</span><h1>'.esc_html($tr('İşletme kontrol paneliniz','Your business dashboard')).'</h1><p>'.esc_html($tr('İşletmenizi yönetin, sahiplik durumunuzu takip edin ve Türkiye genelindeki görünürlüğünüzü artırın.','Manage your businesses, track ownership verification and grow your visibility throughout Türkiye.')).'</p><span class="hmt-dash-brand">'.esc_html($tr('81 İL. SINIRSIZ KEŞİF.','81 PROVINCES. ENDLESS DISCOVERY.')).'</span></div></section><section class="hmt-dash-stats" aria-label="'.esc_attr($tr('Hesabınızın özeti','Your account summary')).'">';
        $stats=[
            [$tr('İŞLETMELERİM','MY BUSINESSES'),$s['business'].($s['bounded']?'+':''),$tr('Kayıtlı işletmeleriniz','Your business records'),''],
            [$tr('DOĞRULANMIŞ','VERIFIED'),$s['verified'].($s['bounded']?'+':''),$tr('Onaylı işletme sahipliği','Approved ownership'),''],
            [$tr('AKTİF PLUS','ACTIVE PLUS'),$s['plus'].($s['bounded']?'+':''),$tr('Yıllık Plus hakkı','Annual Plus entitlement'),'gold'],
            [$tr('BEKLEYEN TALEP','PENDING CLAIMS'),min(100,$s['pending']).($s['pending']>100?'+':''),$tr('İncelenecek sahiplenme','Ownership claims under review'),'']
        ];
        foreach($stats as [$label,$count,$sub,$cls])$out.='<div class="hmt-dash-stat '.esc_attr($cls).'"><span>'.esc_html($label).'</span><b>'.esc_html((string)$count).'</b><small>'.esc_html($sub).'</small></div>';
        $out.='</section><section class="hmt-dash-actions" aria-label="'.esc_attr($tr('Hızlı işlemler','Quick actions')).'">';
        $actions=[
            [$add,$tr('İşletme Ekle','Add Business'),$tr('Yeni işletmenizi rehbere ekleyin.','Add a new business to the guide.'),$tr('Başla →','Get started →'),'primary'],
            [$claim,$tr('İşletmeni Sahiplen','Claim Your Business'),$tr('Mevcut işletmenizin yönetimini alın.','Claim your existing business.'),$tr('Ücretsiz başvuru →','Free application →'),''],
            [$u.'#hmt-membership-plans',$tr('Plus’a Geç','Upgrade to Plus'),$tr('Kapsamlı işletme profili ve galeri.','An enhanced profile and photo gallery.'),$plus.' →','gold'],
            [$u,$tr('Reklam Ver','Advertise'),$tr('Sponsor ve Gold reklam paketleri.','Monthly and Gold sponsor packages.'),$tr('Fiyatları incele →','View prices →'),'outline'],
        ];
        foreach($actions as [$url,$title,$desc,$cta,$cls])if($url)$out.='<a class="hmt-dash-action '.esc_attr($cls).'" href="'.esc_url($url).'"><b>'.esc_html($title).'</b><small>'.esc_html($desc).'</small><em>'.esc_html($cta).'</em></a>';
        $out.='</section>';
        if($s['business']===0)$out.='<div class="hmt-dash-note"><b>'.esc_html($tr('İlk adımınız','Your first step')).'</b><span>'.esc_html($tr('Rehberdeki işletmenizi ücretsiz sahiplenin veya yeni işletme kaydı oluşturun. Yönetici onayı sonrasında Standart haklarınız açılır.','Claim your existing business for free or add a new one. Standard rights become available after approval.')).'</span></div>';
        $out.='<h2 class="hmt-dash-workspace-title">'.esc_html($tr('İşletmelerim ve hesabım','My businesses and account')).'</h2></div><div class="hmt-dashboard-native">'.$html.'</div>';
        return $out;
    }
R119_PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$b=getenv('B');$f=$b.'/candidate.php';$s=file_get_contents($f);
$a="        add_action('admin_post_hmt_banner_pre_request',[__CLASS__,'banner_request']);";
if(substr_count($s,$a)!==1)exit(1);
$s=str_replace($a,$a."\n        add_action('template_redirect',[__CLASS__,'dashboard_login_redirect'],2);",$s);
$a='    public static function dashboard_commerce_links($html){';$z='    private static function lang(): string {';
if(substr_count($s,$a)!==1||substr_count($s,$z)!==1)exit(1);
$from=strpos($s,$a);$to=strpos($s,$z);if($from>=$to)exit(1);
$s=substr_replace($s,file_get_contents($b.'/dashboard.txt'),$from,$to-$from);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R119_ADAY_OK | BORDO_ALTIN_MOTIF | GERCEK_HESAP_OZETI | DIRECTORIST_KORUNDU\n";
PHP
"$P" -l "$B/candidate.php"
if [ "$MODE" = --check ];then echo "R119_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F";echo "R119_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
$c='HMT_Membership_Portal_108';
if(has_action('template_redirect',[$c,'dashboard_login_redirect'])===false||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
foreach(['tr','en'] as $l)foreach(['sign-in-2','kontrol-paneli','listeleme-ekle','isletme-sahiplen-basvuru','isletme-uyelikleri'] as $slug){if(!$c::page_url($slug,$l))exit(1);}
$u=get_user_by('login','hmt-test-20261224');
if(!$u||user_can($u,'manage_options'))exit(1);
$m=new ReflectionMethod($c,'dashboard_stats');$m->setAccessible(true);
$stats=$m->invoke(null,(int)$u->ID);
if($stats['business']!==0||$stats['verified']!==0||$stats['plus']!==0||$stats['pending']!==0)exit(1);
echo "R119_RUNTIME_OK | TR_EN_LINK=10/10 | TEST_HESAP_OZETI=0/0/0/0 | MAIL_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F"
echo "R119_OK | YEDEK=$B"
