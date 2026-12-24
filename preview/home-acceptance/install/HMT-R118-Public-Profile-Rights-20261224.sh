#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/mu-plugins/hmt-profile-templates/single.php
N=wp-content/mu-plugins/hmt-profile-templates/profile-access.php
R=wp-content/mu-plugins/hmt-business-profile-r16.php
T=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/zonguldak-listing-tier.php
printf '%s  %s\n' \
 '45b07f3b5fefd4feae9963c09efe507c83d6637b3e9f930a245b60d85af3714c' "$F" \
 '4dae2ca852dc415e3b54852c25ec12e076a71d0d78ef510b8d39c8c6d8a88838' "$R" \
 '419c672a3d9b8fb9d0a1de75886b77be9b3f8012fa3b61568c2c6bb1492993f8' "$T" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ] && [ ! -e "$N" ] && [ ! -L "$N" ]
B=$(mktemp -d "$HOME/HMT-R118-PROFILE-RIGHTS.XXXXXXXX")
export F N B
cp -p "$F" "$B/single-before.php";cp -p "$F" "$B/single-candidate.php"
cat >"$B/profile-access.php" <<'R118_PHP'
<?php
defined('ABSPATH')||exit;
/** Public business profile entitlement: full content is never merely hidden with CSS. */
function hmt_r118_topic(int $id): string {
    $terms=wp_get_object_terms($id,'at_biz_dir-category',['fields'=>'all','lang'=>'']);
    if(is_wp_error($terms)||!is_array($terms))return '';
    $ids=[];
    foreach($terms as $t){$ids[(int)$t->term_id]=true;foreach(get_ancestors((int)$t->term_id,'at_biz_dir-category','taxonomy') as $a)$ids[(int)$a]=true;}
    $topics=[];
    $map=[
        'health'=>['saglik','health','saglik-ve-yasam','health-and-life','medical','medikal','eczaneler','pharmacies','private-clinics','ozel-klinikler','dental-health','dentistry','dis-sagligi','psychology','psikoloji','opticians','optikler','hearing-aids','isitme-cihazlari','hospitals','private-hospitals','hastaneler','ozel-hastaneler','fizyoterapi','physiotherapy','dietitian','diyetisyen'],
        'restaurants'=>['restaurants','restoranlar','restaurant','restoran'],
        'accommodation'=>['accommodation','konaklama'],
        'shopping'=>['shopping','alisveris'],
        'transport'=>['transport','transportation','ulasim'],
        'economy'=>['economy','economy-and-industrial-zones','ekonomi-ve-osb'],
        'sports'=>['sports','spor'],
        'education'=>['education','egitim'],
        'events'=>['events','etkinlikler','etkinlik-ve-deneyimler','events-and-experiences'],
        'places'=>['places','places-to-visit','gezilecek-yerler'],
        'holiday_planner'=>['holiday-planner','travel-and-holiday','gezi-ve-tatil','tatil-planlayici'],
        'beaches'=>['beaches','deniz-ve-plajlar'],
        'history'=>['history','history-and-culture','tarih-ve-kultur'],
        'municipality'=>['municipality','municipality-and-projects','belediyecilik','belediyecilik-ve-projeler'],
        'about'=>['about','hakkinda','city-and-local-life','sehir-ve-yerel-yasam']
    ];
    foreach(array_keys($ids) as $tid){
        $t=get_term($tid,'at_biz_dir-category');if(!$t||is_wp_error($t))continue;
        $s=preg_replace('/-\d+$/D','',strtolower((string)$t->slug));
        foreach($map as $key=>$names)foreach($names as $name){
            if($s===$name||strpos($s,'hmt-type-'.$name.'-')===0){
                if($key==='health')return 'health';
                $topics[$key]=true;
            }
        }
    }
    // Unknown or conflicting commercial categories must not unlock a full profile.
    if(count($topics)===1)return (string)array_key_first($topics);
    // A broad ancestor such as travel-and-holiday must not override its specific category.
    foreach(['restaurants','accommodation','shopping','transport','economy','sports','education','events','places','beaches','history','municipality'] as $k)
        if(isset($topics[$k])&&count(array_diff(array_keys($topics),[$k,'holiday_planner','about']))===0)return $k;
    return '';
}
function hmt_r118_full_allowed(string $topic,array $status): bool {
    return $topic!==''&&$topic!=='health'&&!empty($status['show_detail']);
}
function hmt_r118_summary($p): string {
    $raw=trim((string)$p->post_excerpt)?:trim((string)$p->post_content);
    $v=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes($raw),true)));
    $v=preg_replace('~(?:https?://|www\.)\S+|\b[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}\b~iu','',$v);
    $v=trim(preg_replace('/\s+/u',' ',$v));
    if(function_exists('mb_strlen')&&mb_strlen($v,'UTF-8')>210)$v=mb_substr($v,0,207,'UTF-8').'…';
    elseif(!function_exists('mb_strlen')&&strlen($v)>210)$v='';
    return $v;
}
function hmt_r118_basic_profile(int $id,string $topic,array $st): void {
    $p=get_post($id);if(!$p||$p->post_type!=='at_biz_dir'||$p->post_status!=='publish'||$p->post_password!=='')return;
    $en=function_exists('hmt_r19_lang')?hmt_r19_lang()==='en':(function_exists('pll_current_language')&&pll_current_language('slug')==='en');
    $t=static fn($tr,$eng)=>$en?$eng:$tr;
    $name=get_the_title($id);
    $verified=!empty($st['flags']['claimed']);
    $cat=wp_get_post_terms($id,'at_biz_dir-category',['fields'=>'names']);
    $categories=is_wp_error($cat)||!is_array($cat)?'':implode(' · ',array_slice(array_values(array_unique($cat)),0,3));
    $loc=wp_get_post_terms($id,'at_biz_dir-location',['fields'=>'names']);
    $location=is_wp_error($loc)||!is_array($loc)?'':implode(' · ',array_slice(array_values(array_unique($loc)),0,3));
    $address=trim(wp_strip_all_tags((string)get_post_meta($id,'_address',true)));
    $phone=trim((string)get_post_meta($id,'_phone',true));
    if(!preg_match('/^[+0-9 ().-]{6,30}$/D',$phone))$phone='';
    $summary=$topic==='health'?'':hmt_r118_summary($p);
    $image=0;
    if($topic!==''&&$topic!=='health'&&$verified&&!empty($st['show_photo'])&&function_exists('hmt_r19_roles')){
        $roles=hmt_r19_roles($id);$image=absint($roles['cover']??0);
        if(!$image&&class_exists('HMT_Membership_Portal_108')&&($pair=HMT_Membership_Portal_108::pair($id))){
            $roles=hmt_r19_roles((int)$pair['tr']);$image=absint($roles['cover']??0);
        }
    }
    $lat=get_post_meta($id,'_manual_lat',true);$lng=get_post_meta($id,'_manual_lng',true);
    $mapquery=is_numeric($lat)&&is_numeric($lng)&&$lat>=35.7&&$lat<=42.2&&$lng>=25.5&&$lng<=45?((string)$lat.','.(string)$lng):trim($name.' '.$address.' '.$location);
    $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($mapquery);
    echo '<style>.hmt-r118-basic{font-family:Tienne,Georgia,serif;max-width:1100px;margin:25px auto;padding:clamp(18px,4vw,42px);border:1px solid #e5cbc4;border-radius:14px;background:#fff8f4;color:#302626}.hmt-r118-basic h1{color:#842032;font-size:clamp(25px,4vw,39px);margin:10px 0;line-height:1.15}.hmt-r118-basic .hmt-r118-badge{display:inline-block;padding:6px 13px;border-radius:4px;background:#a3263a;color:#fff;font:700 12px Tienne,Georgia,serif}.hmt-r118-basic .hmt-r118-photo{width:100%;max-height:310px;object-fit:cover;border-radius:9px;margin:12px 0 18px}.hmt-r118-basic p{line-height:1.65;margin:8px 0}.hmt-r118-facts{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:22px 0}.hmt-r118-facts>div{background:#fff;border:1px solid #ead8cf;border-radius:8px;padding:14px}.hmt-r118-facts strong{display:block;color:#842032;margin-bottom:6px}.hmt-r118-actions{display:flex;flex-wrap:wrap;gap:10px}.hmt-r118-actions a{display:inline-flex;align-items:center;padding:11px 18px;color:#fff!important;background:#a3263a;border-radius:5px;text-decoration:none!important}.hmt-r118-note{color:#6f625b;font-size:13px;margin-top:14px!important}@media(max-width:650px){.hmt-r118-facts{grid-template-columns:1fr}}</style>';
    echo '<article class="hmt-r118-basic" data-hmt-profile-plan="'.($verified?'standard':'basic').'">';
    echo '<span class="hmt-r118-badge">'.esc_html($verified?$t('DOĞRULANMIŞ İŞLETME','VERIFIED BUSINESS'):$t('TEMEL REHBER KAYDI','BASIC DIRECTORY ENTRY')).'</span>';
    echo '<h1>'.esc_html($name).'</h1>';
    if($categories||$location)echo '<p><strong>'.esc_html(implode(' · ',array_filter([$categories,$location]))).'</strong></p>';
    if($image&&wp_attachment_is_image($image))echo wp_get_attachment_image($image,'large',false,['class'=>'hmt-r118-photo','alt'=>$name,'loading'=>'eager']);
    if($summary!=='')echo '<p>'.esc_html($summary).'</p>';
    echo '<div class="hmt-r118-facts">';
    if($address||$location)echo '<div><strong>'.esc_html($t('Adres','Address')).'</strong>'.esc_html($address?:$location).'</div>';
    if($phone!=='')echo '<div><strong>'.esc_html($t('Telefon','Phone')).'</strong>'.esc_html($phone).'</div>';
    echo '</div><div class="hmt-r118-actions">';
    if($phone!==''&&$verified)echo '<a href="tel:'.esc_attr(preg_replace('/[^+0-9]/','',$phone)).'">'.esc_html($t('Ara','Call')).'</a>';
    if($address||$location||is_numeric($lat)&&is_numeric($lng))echo '<a href="'.esc_url($map).'" target="_blank" rel="noopener nofollow">'.esc_html($t('Haritada Gör','View on map')).'</a>';
    echo '</div>';
    if(!$verified)echo '<p class="hmt-r118-note">'.esc_html($t('İşletme bilgileri henüz sahibi tarafından doğrulanmamıştır.','The business owner has not yet verified these directory details.')).'</p>';
    echo '</article>';
}
R118_PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$v=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'));if($v!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/single-candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
get_header('directorist');
OLD;
$b=<<<'NEW'
require_once __DIR__.'/profile-access.php';
$id=(int)get_queried_object_id();
$post=get_post($id);
if(!$post||$post->post_type!=='at_biz_dir')wp_die('Business not found.','',404);
$preview=$post->post_status!=='publish'&&is_user_logged_in()&&function_exists('hmt_r188_allowed')&&hmt_r188_allowed($id);
if($post->post_status!=='publish'&&!$preview)wp_die('Business not found.','',404);
$topic=hmt_r118_topic($id);
$st=class_exists('HMT_Zonguldak_Listing_Tier_300')?HMT_Zonguldak_Listing_Tier_300::status_for_listing($id,$topic,function_exists('hmt_r19_lang')?hmt_r19_lang():'tr'):[];
$full=$preview||hmt_r118_full_allowed($topic,$st);
get_header('directorist');
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
$a=<<<'OLD'
        \Directorist\Helper::get_template('single-contents');
        if(function_exists('hmt_r20_profile')) hmt_r20_profile();
        if(function_exists('hmt_r19_details')) hmt_r19_details();
        elseif(function_exists('hmt_r188_profile')) hmt_r188_profile();
OLD;
$b=<<<'NEW'
        if(post_password_required($post)){
            echo get_the_password_form($post);
        }else{
            if($full){
                echo '<div data-hmt-profile-plan="full">';
                \Directorist\Helper::get_template('single-contents');
                if(function_exists('hmt_r19_details')) hmt_r19_details();
                elseif(function_exists('hmt_r188_profile')) hmt_r188_profile();
                echo '</div>';
            }else hmt_r118_basic_profile($id,$topic,$st);
            if(function_exists('hmt_r20_profile')) hmt_r20_profile();
        }
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R118_ADAY_OK | ORTAK_HEADER_FOOTER | SUNUCU_TARAFI_HAK | KATALOG_VERISI_YAZILMADI\n";
PHP
"$P" -l "$B/profile-access.php"
"$P" -l "$B/single-candidate.php"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!class_exists('HMT_Zonguldak_Listing_Tier_300'))exit(1);
require getenv('B').'/profile-access.php';
$checks=[];
foreach([10909=>'restaurants',10910=>'restaurants',10675=>'accommodation',10676=>'accommodation',62370=>'restaurants',62371=>'restaurants'] as $id=>$topic){
 $actual=hmt_r118_topic($id);$s=HMT_Zonguldak_Listing_Tier_300::status_for_listing($id,$actual);
 echo "$id | $actual | ".($actual===$topic&&!hmt_r118_full_allowed($actual,$s)?'BASIC_OK':'RED')."\n";
 $checks[]=$actual===$topic&&!hmt_r118_full_allowed($actual,$s);
}
$checks[]=hmt_r118_full_allowed('restaurants',['show_detail'=>true]);
$checks[]=!hmt_r118_full_allowed('restaurants',['show_detail'=>false]);
$checks[]=!hmt_r118_full_allowed('health',['show_detail'=>true]);
$checks[]=!hmt_r118_full_allowed('',['show_detail'=>true]);
$checks[]=!HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']&&has_filter('pre_wp_mail','hmt_membership_pause_mail');
if(in_array(false,$checks,true))exit(1);
echo 'R118_TEST_OK | '.count($checks).'/'.count($checks)." | UCRETSIZ_MINIMAL | PLUS_TAM | SAGLIK_KISITLI\n";
PHP
if [ "$MODE" = --check ];then echo "R118_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/single-before.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){
 cp -p "$B/single-before.php" "$B/single-restore.php" && mv -f "$B/single-restore.php" "$F"
 [ ! -f "$N" ] || rm -f "$N"
 echo "R118_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
cp -p "$F" "$B/access-mode.php";cat "$B/profile-access.php" >"$B/access-mode.php"
mv -f "$B/access-mode.php" "$N"
mv -f "$B/single-candidate.php" "$F"
"$P" -l "$N";"$P" -l "$F"
trap - EXIT
sha256sum "$F" "$N"
echo "R118_OK | YEDEK=$B"
