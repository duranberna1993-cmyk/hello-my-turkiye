#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/mu-plugins/hmt-profile-templates/profile-access.php
printf '%s  %s\n' 'd7387d4c1813a698dd8e888d4c7ac30cb897a5721d085877b247430793745ebf' "$F" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ]
B=$(mktemp -d "$HOME/HMT-R118C-BASIC-RIGHTS.XXXXXXXX")
export F B
cp -p "$F" "$B/original.php";cp -p "$F" "$B/candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
    $address=trim(wp_strip_all_tags((string)get_post_meta($id,'_address',true)));
    $phone=trim((string)get_post_meta($id,'_phone',true));
    if(!preg_match('/^[+0-9 ().-]{6,30}$/D',$phone))$phone='';
    $summary=$topic==='health'?'':hmt_r118_summary($p);
OLD;
$b=<<<'NEW'
    // Unclaimed records display the name, category and province/district only.
    // No recorded street address, phone, description, location action or image is sent.
    $address=$verified?trim(wp_strip_all_tags((string)get_post_meta($id,'_address',true))):'';
    $phone=$verified?trim((string)get_post_meta($id,'_phone',true)):'';
    if(!preg_match('/^[+0-9 ().-]{6,30}$/D',$phone))$phone='';
    $summary=(!$verified||$topic==='health')?'':hmt_r118_summary($p);
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
$a=<<<'OLD'
    echo '<div class="hmt-r118-facts">';
    if($address||$location)echo '<div><strong>'.esc_html($t('Adres','Address')).'</strong>'.esc_html($address?:$location).'</div>';
    if($phone!=='')echo '<div><strong>'.esc_html($t('Telefon','Phone')).'</strong>'.esc_html($phone).'</div>';
    echo '</div><div class="hmt-r118-actions">';
    if($phone!==''&&$verified)echo '<a href="tel:'.esc_attr(preg_replace('/[^+0-9]/','',$phone)).'">'.esc_html($t('Ara','Call')).'</a>';
    if($address||$location||is_numeric($lat)&&is_numeric($lng))echo '<a href="'.esc_url($map).'" target="_blank" rel="noopener nofollow">'.esc_html($t('Haritada Gör','View on map')).'</a>';
    echo '</div>';
OLD;
$b=<<<'NEW'
    if($verified){
        echo '<div class="hmt-r118-facts">';
        if($address||$location)echo '<div><strong>'.esc_html($t('Adres','Address')).'</strong>'.esc_html($address?:$location).'</div>';
        if($phone!=='')echo '<div><strong>'.esc_html($t('Telefon','Phone')).'</strong>'.esc_html($phone).'</div>';
        echo '</div><div class="hmt-r118-actions">';
        if($phone!=='')echo '<a href="tel:'.esc_attr(preg_replace('/[^+0-9]/','',$phone)).'">'.esc_html($t('Ara','Call')).'</a>';
        if($address||$location||is_numeric($lat)&&is_numeric($lng))echo '<a href="'.esc_url($map).'" target="_blank" rel="noopener nofollow">'.esc_html($t('Haritada Gör','View on map')).'</a>';
        echo '</div>';
    }
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R118C_ADAY_OK | SAHIPLENILMEMIS_ILETISIM_KAPALI | STANDART_KORUNDU\n";
PHP
"$P" -l "$B/candidate.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
require getenv('B').'/candidate.php';
$id=10909;$phone=trim((string)get_post_meta($id,'_phone',true));$address=trim(wp_strip_all_tags((string)get_post_meta($id,'_address',true)));
if($phone===''||$address==='')exit(1);
$st=HMT_Zonguldak_Listing_Tier_300::status_for_listing($id,'restaurants');
if(!empty($st['flags']['claimed']))exit(1);
ob_start();hmt_r118_basic_profile($id,'restaurants',$st);$basic=ob_get_clean();
$mock=$st;$mock['flags']['claimed']=true;$mock['show_photo']=false;
ob_start();hmt_r118_basic_profile($id,'restaurants',$mock);$standard=ob_get_clean();
$checks=[
 str_contains($basic,'data-hmt-profile-plan="basic"'),
 !str_contains($basic,esc_html($phone)),
 !str_contains($basic,esc_html($address)),
 !str_contains($basic,'google.com/maps/search/'),
 !str_contains($basic,'href="tel:'),
 str_contains($standard,'data-hmt-profile-plan="standard"'),
 str_contains($standard,esc_html($phone)),
 str_contains($standard,esc_html($address)),
 str_contains($standard,'google.com/maps/search/'),
 str_contains($standard,'href="tel:'),
];
if(in_array(false,$checks,true))exit(1);
echo 'R118C_TEST_OK | '.count($checks).'/'.count($checks)." | GERCEK_HAK_DEGISMEDI\n";
PHP
if [ "$MODE" = --check ];then echo "R118C_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F";echo "R118C_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F";"$P" -l "$F"
trap - EXIT
sha256sum "$F"
echo "R118C_OK | YEDEK=$B"
