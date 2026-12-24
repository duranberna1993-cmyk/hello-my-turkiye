#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) echo 'KULLANIM: --check veya --apply'; exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-central-banner/hmt-central-banner.php
H=wp-content/plugins/hmt-shared-design-shell/includes/home.php
C=wp-content/plugins/hmt-shared-design-shell/includes/cities.php
printf '%s  %s\n' \
 '04f4e6c120d19bbb88d305b8d41f24db7f660b44aa5e242bed3ed65f31c9ae71' "$F" \
 'b8bf6c25b567ea50bc507ba9fc553e08f0390500540730c63cd35a9c684f3bd5' "$H" \
 'ca8f83389e1d29e4c06854ba83d6c4d9377627bf949325bd2f4d09e8011c8434' "$C" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ] && [ -f "$C" ] && [ ! -L "$C" ]
B=$(mktemp -d "$HOME/HMT-R115-NATIONAL-BANNERS.XXXXXXXX")
export F H C B
cp -p "$F" "$B/banner-before.php"
cp -p "$C" "$B/cities-before.php"
cp -p "$F" "$B/banner-candidate.php"
cp -p "$C" "$B/cities-candidate.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$o=static fn($k)=>$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));
if($o('home')!=='https://hellomyturkiye.com'||$o('siteurl')!=='https://hellomyturkiye.com')exit(1);
$n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like('hmtcb_v13_group_').'%'));
if($n!==0){echo "DURDURULDU | REKLAM_GRUBU=$n\n";exit(1);}
$b=getenv('B');$f=$b.'/banner-candidate.php';$s=file_get_contents($f);
$replace=static function(&$s,$a,$z,$n=1){
 if(substr_count($s,$a)!==$n)throw new RuntimeException('Beklenmeyen kaynak eslesmesi: '.substr($a,0,100));
 $s=str_replace($a,$z,$s);
};
try{
$replace($s,"if (\$province==='turkiye') return \$topic==='home';","if (\$province==='turkiye') return in_array(\$topic,array('home','cities'),true);");
$replace($s,"return \$province==='turkiye' ? \$topic==='home' : in_array(\$topic,self::TOPICS,true);","return \$province==='turkiye' ? in_array(\$topic,array('home','cities'),true) : in_array(\$topic,self::TOPICS,true);");
$replace($s,<<<'OLD'
    private static function national_language(): string {
        if (!class_exists('HMT_Central_Core') || !HMT_Central_Core::frontend_render_allowed()) return '';
        $id=(int)get_queried_object_id();
        if (class_exists('HMT_Shell_Home') && ($lang=HMT_Shell_Home::language($id))) return $lang;
        return class_exists('HMT_Shell_Cities') ? HMT_Shell_Cities::language($id) : '';
    }
OLD
,<<<'NEW'
    private static function national_language($topic=null): string {
        if (!class_exists('HMT_Central_Core') || !HMT_Central_Core::frontend_render_allowed()) return '';
        $id=(int)get_queried_object_id();
        if (($topic===null || $topic==='home') && class_exists('HMT_Shell_Home') && ($lang=HMT_Shell_Home::language($id))) return $lang;
        if (($topic===null || $topic==='cities') && class_exists('HMT_Shell_Cities')) return HMT_Shell_Cities::language($id);
        return '';
    }
NEW
);
$replace($s,"if (\$province==='turkiye') return \$topic==='home' && self::national_language()!=='';","if (\$province==='turkiye') return in_array(\$topic,array('home','cities'),true) && self::national_language(\$topic)!=='';");
$replace($s,"\$national_lang=\$province==='turkiye'?self::national_language():'';","\$national_lang=\$province==='turkiye'?self::national_language(\$topic):'';");
$replace($s,<<<'OLD'
        if ($national_home_monthly) {
            $monthly=array();
            foreach (array(2,1,0) as $idx) {
                $row=$rows[$idx]??array();$id=absint($row['id']??0);
                if (!$id || isset($monthly[$id]) || !self::admin_business_usable($id)
                    || ($idx!==2 && ($row['type']??'')!=='monthly')
                    || !self::campaign_active('monthly',!empty($row['verified']),$row['start']??'',$row['end']??'')) continue;
                $monthly[$id]=$row;
                if (count($monthly)===2) break;
            }
            $rows=array_pad(array_values($monthly),3,array());
        }
OLD
,<<<'NEW'
        if ($national_home_monthly) {
            // Each of the three visible corporate positions keeps its own index.
            $seen=array();
            foreach (array(0,1,2) as $idx) {
                $row=$rows[$idx]??array();$id=absint($row['id']??0);
                if (!$id || isset($seen[$id]) || !self::admin_business_usable($id)
                    || ($row['type']??'')!=='monthly'
                    || !self::campaign_active('monthly',!empty($row['verified']),$row['start']??'',$row['end']??'')) {
                    $rows[$idx]=array();continue;
                }
                $seen[$id]=true;
            }
        }
NEW
);
$replace($s,"\$title=(\$topic==='home') ?","\$title=(\$topic==='home' || \$national_lang!=='') ?");
$replace($s,"if (\$province === 'turkiye' && \$topic === 'home') {","if (\$province === 'turkiye' && in_array(\$topic,array('home','cities'),true)) {");
$replace($s,"\$topic=(\$scope['topic']??'')?:'home';","\$topic=(\$scope['topic']??'')?:(\$city==='turkiye'&&self::national_language('cities')!==''?'cities':'home');");
$replace($s,"if (!isset(\$topics[\$topic]) || \$province==='turkiye') \$topic='home';","if (\$province==='turkiye') { \$topics=array('home'=>'Türkiye ana sayfası','cities'=>'Şehirler sayfası'); }\n        if (!isset(\$topics[\$topic])) \$topic='home';");
$replace($s,"'>Ana sayfa</option>';","'>'.esc_html(\$topics['home']??'Ana sayfa').'</option>';");
$replace($s,"\$ty=\$i===0?'curated':(\$i===1?'sponsor':'monthly');","\$ty=\$province==='turkiye'?'monthly':(\$i===0?'curated':(\$i===1?'sponsor':'monthly'));");
$replace($s,"\$i===0?'Hello My Türkiye Öneriyor':(\$i===1?'Aylık Sponsor':(\$province==='turkiye'?'Kurumsal Gold Sponsor':'Gold Sponsor'))","\$province==='turkiye'?'Kurumsal Gold Sponsor':(\$i===0?'Hello My Türkiye Öneriyor':(\$i===1?'Aylık Sponsor':'Gold Sponsor'))");
$replace($s,"\$type=\$i===0?'curated':(\$i===1?'sponsor':'monthly');","\$type=\$province==='turkiye'?'monthly':(\$i===0?'curated':(\$i===1?'sponsor':'monthly'));");
$replace($s,"\$verified=\$i>0 && \$id && !empty(\$r['verified']);","\$verified=(\$province==='turkiye'||\$i>0) && \$id && !empty(\$r['verified']);");
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('banner aday yazimi');
$f=$b.'/cities-candidate.php';$s=file_get_contents($f);
$replace($s,"HMT_Central_Banner_Pilot::render('turkiye', 'home',","HMT_Central_Banner_Pilot::render('turkiye', 'cities',",2);
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('cities aday yazimi');
echo "R115_ADAY_OK | TURKIYE_AYRI | SEHIRLER_AYRI | 3_GOLD_KART | GRUP=0\n";
}catch(Throwable $e){echo 'DURDURULDU | '.$e->getMessage()."\n";exit(1);}
PHP
"$P" -l "$B/banner-candidate.php"
"$P" -l "$B/cities-candidate.php"
if [ "$MODE" = --check ]; then echo "R115_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/banner-before.php"
cmp -s "$C" "$B/cities-before.php"
rollback(){
 cp -p "$B/banner-before.php" "$B/banner-restore.php" && mv -f "$B/banner-restore.php" "$F"
 cp -p "$B/cities-before.php" "$B/cities-restore.php" && mv -f "$B/cities-restore.php" "$C"
 echo "R115_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/banner-candidate.php" "$F"
mv -f "$B/cities-candidate.php" "$C"
"$P" -l "$F"
"$P" -l "$C"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!class_exists('HMT_Central_Banner_Pilot'))exit(1);
$c='HMT_Central_Banner_Pilot';$key=new ReflectionMethod($c,'key');$key->setAccessible(true);
$ks=[];
foreach(['home','cities'] as $topic)foreach(['top','bottom'] as $pos){
 if(!$c::campaign_scope('turkiye',$topic))exit(1);
 $ks[]=$key->invoke(null,'turkiye',$topic,$pos);
}
if(count(array_unique($ks))!==4||$c::campaign_scope('turkiye','restaurants')||!$c::campaign_scope('duzce','home')||$c::campaign_scope('duzce','cities')||!$c::campaign_scope('duzce','restaurants'))exit(1);
foreach($ks as $k)if(get_option($k,null)!==null)exit(1);
if(!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
echo "R115_RUNTIME_OK | 4_BAGIMSIZ_GRUP | YEREL_KORUNDU | MAIL_KORUMA_AKTIF | GERCEK_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F" "$C"
echo "R115_OK | YEDEK=$B"
