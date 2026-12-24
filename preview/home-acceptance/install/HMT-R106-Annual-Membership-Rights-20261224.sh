#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) echo 'MODE: --check veya --apply';exit 1;;esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/zonguldak-listing-tier.php
OLD=ba02f180a2ca2af6cb74ebb15270ae38bcc1a4d0621842e593838a9907574197
[ -f "$F" ] && [ ! -L "$F" ]
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R106-MEMBERSHIP.XXXXXXXX")
export B F MODE
cp -p "$F" "$B/original.php"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||get_option('home')!=='https://hellomyturkiye.com'||get_option('siteurl')!=='https://hellomyturkiye.com')exit(1);
if(!function_exists('hmt_membership_pause_scope')||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))exit(1);
$n=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type='at_biz_dir' AND m.meta_key IN ('_hmt_premium_plan_active','_hmt_advertiser','_hmt_ad_contract_verified') AND m.meta_value IN ('1','true','yes')");
if($n){echo "DURDURULDU | MEVCUT_TICARI_HAK=$n\n";exit(1);}
$s=file_get_contents(getenv('F'));
function replace_one($s,$a,$b,$i){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK '.$i);return str_replace($a,$b,$s);}
$a=<<<'HMT_OLD_0'
'banner'=>'monthly',
                'label'=>$en ? 'MONTHLY MEMBERSHIP BENEFITS' : 'AYLIK ÜYELİK AVANTAJLARI','banner_label'=>$en ? 'MONTHLY SPONSOR' : 'AYLIK SPONSOR'
HMT_OLD_0;
$b=<<<'HMT_NEW_0'
'banner'=>'',
                'label'=>$en ? 'ANNUAL PLUS MEMBERSHIP' : 'YILLIK PLUS ÜYELİK','banner_label'=>''
HMT_NEW_0;
$s=replace_one($s,$a,$b,0);
$a=<<<'HMT_OLD_1'
    private static function date_active($start, $end) {
        if (!is_string($start) || !is_string($end) || $start === '' || $end === '') { return true; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)) { return false; }
        $today = function_exists('current_time') ? current_time('Y-m-d') : date('Y-m-d');
        return $start <= $today && $today <= $end;
    }
HMT_OLD_1;
$b=<<<'HMT_NEW_1'
    public static function membership_offer(): array {
        $price=79000;
        if(function_exists('get_option')){
            $raw=get_option('hmt_business_plus_price_minor_v1',79000);
            if(is_scalar($raw)&&preg_match('/^[0-9]{1,9}$/D',(string)$raw)&&(int)$raw>0)$price=(int)$raw;
        }
        return array('currency'=>'TRY','standard_minor'=>0,'plus_minor'=>$price,'plus_days'=>365,'banner_included'=>false,'live_payment'=>false);
    }
    private static function date_valid($v): bool {
        return is_string($v)&&preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)
            &&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
    private static function date_active($start, $end) {
        if(!self::date_valid($start)||!self::date_valid($end)||$start>$end)return false;
        $today = function_exists('current_time') ? current_time('Y-m-d') : date('Y-m-d');
        return $start <= $today && $today <= $end;
    }
HMT_NEW_1;
$s=replace_one($s,$a,$b,1);
$a=<<<'HMT_OLD_2'
$m['end'] ?: $m['campaign_end'] ?: $m['premium_expiry']
HMT_OLD_2;
$b=<<<'HMT_NEW_2'
$m['end'] ?: $m['campaign_end']
HMT_NEW_2;
$s=replace_one($s,$a,$b,2);
$a=<<<'HMT_OLD_3'
'premium' => self::flag($row,'premium_plan_active',$m['premium']),
HMT_OLD_3;
$b=<<<'HMT_NEW_3'
'premium' => $id>0 && $m['premium'],
            'premium_owner_verified' => $id>0 && $m['claimed'],
            'premium_expiry' => (string)$m['premium_expiry'],
HMT_NEW_3;
$s=replace_one($s,$a,$b,3);
$a=<<<'HMT_OLD_4'
'advertiser' => self::flag($row,'advertiser',$m['advertiser']),
            'ad_contract' => self::flag($row,'ad_contract_verified',$m['ad_contract']),
HMT_OLD_4;
$b=<<<'HMT_NEW_4'
'advertiser' => $id>0 && $m['advertiser'],
            'ad_contract' => $id>0 && $m['ad_contract'],
HMT_NEW_4;
$s=replace_one($s,$a,$b,4);
$a=<<<'HMT_OLD_5'
$paid_active = $f['advertiser'] && $f['ad_contract'] && self::date_active($f['start'],$f['end']);
        $monthly_active = $f['premium'] && $f['claimed'];
HMT_OLD_5;
$b=<<<'HMT_NEW_5'
$regulated=in_array($topic,array('health','hospitals','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'),true);
        $paid_active = !$regulated && $f['advertiser'] && $f['ad_contract'] && self::date_active($f['start'],$f['end']);
        $today=function_exists('current_time')?current_time('Y-m-d'):date('Y-m-d');
        // Keep legacy internal key 'monthly' for consumers; the product is annual Plus.
        $monthly_active = !$regulated && $f['premium'] && $f['premium_owner_verified']
            && self::date_valid($f['premium_expiry']) && $today <= $f['premium_expiry'];
HMT_NEW_5;
$s=replace_one($s,$a,$b,5);
$a=<<<'HMT_OLD_6'
$enhanced = in_array($model,array(self::MODEL_SPONSOR,self::MODEL_MONTHLY,self::MODEL_HMT),true);
HMT_OLD_6;
$b=<<<'HMT_NEW_6'
$enhanced = $monthly_active || $hmt_active;
HMT_NEW_6;
$s=replace_one($s,$a,$b,6);
$a=<<<'HMT_OLD_7'
$monthly_active ? 'monthly' : '',
HMT_OLD_7;
$b=<<<'HMT_NEW_7'
$paid_active ? 'monthly' : '',
HMT_NEW_7;
$s=replace_one($s,$a,$b,7);
$a=<<<'HMT_OLD_8'
'photo_limit' => $model === self::MODEL_BASIC ? 0 : ($model === self::MODEL_VERIFIED ? 1 : -1),
            'show_photo' => $model !== self::MODEL_BASIC,
            'show_actions' => in_array($model,array(self::MODEL_VERIFIED,self::MODEL_MONTHLY,self::MODEL_SPONSOR,self::MODEL_HMT),true) || $gift_profile,
HMT_OLD_8;
$b=<<<'HMT_NEW_8'
'photo_limit' => ($enhanced || $gift_profile) ? -1 : ($f['claimed'] ? 1 : 0),
            'show_photo' => $enhanced || $gift_profile || $f['claimed'],
            'show_actions' => $enhanced || $gift_profile || $f['claimed'],
HMT_NEW_8;
$s=replace_one($s,$a,$b,8);
if(file_put_contents(getenv('B').'/candidate.php',$s)!==strlen($s))exit(1);
echo "R106_ADAY_OK | MEVCUT_TICARI_HAK=0 | MAIL_KORUMA_AKTIF\n";
PHP
"$P" -l "$B/candidate.php"
cat > "$B/test.php" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function absint($v){return abs((int)$v);}
function current_time($format){return '2026-12-24';}
function get_option($name,$default=null){return $default;}
$GLOBALS['r106meta']=[];
function get_post_meta($id,$k,$single){return $GLOBALS['r106meta'][$id][$k]??'';}
require __DIR__.'/candidate.php';
$c='HMT_Zonguldak_Listing_Tier_300';
function test_status($c,$meta,$topic='restaurants'){
 $GLOBALS['r106meta'][9]=$meta;$c::flush_cache();return $c::resolve(['directorist_id'=>9],$topic);
}
function yes($b,$s){if(!$b){echo "HATA $s\n";exit(1);}}
$o=$c::membership_offer();yes($o['plus_minor']===79000&&$o['plus_days']===365&&$o['live_payment']===false&&!$o['banner_included'],'PLAN');
$b=test_status($c,[]);yes($b['model']==='basic'&&!$b['show_enhanced']&&!$b['banners'],'TEMEL');
$owner=['_hmt_claim_verified_user_id'=>'20'];
$b=test_status($c,$owner);yes($b['model']==='verified'&&$b['photo_limit']===1&&!$b['banners'],'UCRETSIZ');
$plus=$owner+['_hmt_premium_plan_active'=>'1','_hmt_premium_plan_expiry'=>'2027-12-24'];
$b=test_status($c,$plus);yes($b['show_enhanced']&&$b['show_detail']&&$b['photo_limit']===-1&&!$b['banners']&&$b['label']==='YILLIK PLUS ÜYELİK','PLUS');
$expired=$plus;$expired['_hmt_premium_plan_expiry']='2026-12-23';
$b=test_status($c,$expired);yes(!$b['show_enhanced']&&!$b['banners'],'BITEN');
$invalid=$plus;$invalid['_hmt_premium_plan_expiry']='2027-02-31';
$b=test_status($c,$invalid);yes(!$b['show_enhanced'],'GECERSIZ_TARIH');
$unowned=$plus;unset($unowned['_hmt_claim_verified_user_id']);
$b=test_status($c,$unowned);yes(!$b['show_enhanced'],'SAHIPSIZ');
$ad=$owner+['_hmt_advertiser'=>'1','_hmt_ad_contract_verified'=>'1','_hmt_ad_start'=>'2026-12-01','_hmt_ad_end'=>'2026-12-31'];
$b=test_status($c,$ad);yes(!$b['show_enhanced']&&in_array('sponsor',$b['banners'],true)&&in_array('monthly',$b['banners'],true),'BANNER_AYRI');
$ad_exp=$ad;$ad_exp['_hmt_ad_end']='2026-12-23';$b=test_status($c,$ad_exp);yes(!$b['banners'],'BANNER_BITEN');
$b=test_status($c,$plus+$ad);yes($b['show_enhanced']&&in_array('sponsor',$b['banners'],true),'IKISI_BAGIMSIZ');
$b=test_status($c,$plus+$ad,'dentistry');yes(!$b['banners']&&!$b['show_enhanced'],'SAGLIK_REKLAM_RED');
$GLOBALS['r106meta']=[];$c::flush_cache();$b=$c::resolve(['directorist_id'=>9,'ownership_verified'=>true,'premium_plan_active'=>true,'premium_expiry'=>'2027-12-24','advertiser'=>true,'ad_contract_verified'=>true,'start'=>'2026-12-01','end'=>'2026-12-31'],'restaurants');
yes(!$b['show_enhanced']&&!$b['banners'],'ROW_BYPASS_RED');
echo "R106_TEST_OK | 12/12 | GERCEK_ODEME_KAPALI\n";
PHP
"$P" -l "$B/test.php"
"$P" "$B/test.php"
if [ "$MODE" = --check ]; then
  echo "R106_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI"
  exit 0
fi
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
chmod --reference="$F" "$B/candidate.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Zonguldak_Listing_Tier_300')||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))exit(1);
$o=HMT_Zonguldak_Listing_Tier_300::membership_offer();
if($o['plus_minor']!==79000||$o['live_payment']!==false||$o['banner_included']!==false)exit(1);
echo "R106_RUNTIME_OK | UCRETSIZ=0 | PLUS=790TL/YIL | BANNER_AYRI | GERCEK_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F"
echo "R106_OK | YEDEK=$B"
