#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
F=wp-content/plugins/hmt-central-banner/hmt-central-banner.php
P=/opt/cpanel/ea-php83/root/usr/bin/php
[ -f "$F" ] && [ ! -L "$F" ]
printf '%s  %s\n' '17f1cab6d04bdf7a0200e0822fb7a5ef49ef2188d52d3b08e9a51b9ed1039b30' "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R109-BANNER-LABELS.XXXXXXXX")
export B
cp -p "$F" "$B/original.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$s=file_get_contents(getenv('B').'/original.php');
$change=static function($old,$new)use(&$s){if(substr_count($s,$old)!==1){echo 'DURDURULDU | ETIKET_ANCHOR '.substr($old,0,80)."\n";exit(1);}$s=str_replace($old,$new,$s);};
$a=<<<'OLD'
    private static function label($type, $lang = 'tr') {
        if ($lang === 'en') {
            return $type === 'sponsor' ? 'SPONSORED PROMOTION' : ($type === 'monthly' ? 'MONTHLY SPONSORED PROMOTION' : 'HELLO MY SELECTION');
        }
        return $type === 'sponsor' ? 'SPONSORLU TANITIM' : ($type === 'monthly' ? 'AYLIK SPONSORLU TANITIM' : 'HELLO MY SEÇKİSİ');
    }
OLD;
$b=<<<'NEW'
    /** Presentation only: retain historical storage keys and their existing colors. */
    private static function label($type, $lang = 'tr') {
        return self::empty_slot_label($type,$lang==='en');
    }
NEW;
$change($a,$b);
$a=<<<'OLD'
    private static function placement_label($index, $lang = 'tr') {
        if ($lang === 'en') {
            return $index===1 ? 'PAID PROMOTION AREA' : ($index===2 ? 'MONTHLY PROMOTION AREA' : 'HELLO MY RECOMMENDS');
        }
        return $index===1 ? 'ÜCRETLİ TANITIM ALANI' : ($index===2 ? 'AYLIK TANITIM ALANI' : 'HELLO MY ÖNERİYOR');
    }
OLD;
$b=<<<'NEW'
    private static function placement_label($index, $lang = 'tr') {
        return self::empty_slot_label(self::slot_kind($index),$lang==='en');
    }
NEW;
$change($a,$b);
$a=<<<'OLD'
    private static function empty_slot_label($kind,$en) {
        $labels=$en
            ? array('curated'=>'HELLO MY RECOMMENDS','sponsor'=>'SPONSORED PROMOTION AREA','monthly'=>'MONTHLY SPONSOR AREA')
            : array('curated'=>'HELLO MY ÖNERİYOR','sponsor'=>'SPONSORLU TANITIM ALANI','monthly'=>'AYLIK SPONSOR ALANI');
        return $labels[$kind] ?? $labels['curated'];
    }
OLD;
$b=<<<'NEW'
    private static function empty_slot_label($kind,$en) {
        if($kind==='monthly'&&self::national_language()!=='')return $en?'CORPORATE GOLD SPONSOR':'KURUMSAL GOLD SPONSOR';
        $labels=$en
            ? array('curated'=>'HELLO MY TÜRKİYE RECOMMENDS','sponsor'=>'MONTHLY SPONSOR','monthly'=>'GOLD SPONSOR')
            : array('curated'=>'HELLO MY TÜRKİYE ÖNERİYOR','sponsor'=>'AYLIK SPONSOR','monthly'=>'GOLD SPONSOR');
        return $labels[$kind] ?? $labels['curated'];
    }
NEW;
$change($a,$b);
$change(<<<'OLD'
        $badge = $en ? 'MONTHLY SPONSOR' : 'AYLIK SPONSOR';
OLD
,<<<'NEW'
        $badge = $en ? 'CORPORATE GOLD SPONSOR' : 'KURUMSAL GOLD SPONSOR';
NEW
);
$change(<<<'OLD'
        $label=isset($status['banner_label']) ? (string)$status['banner_label'] : (string)($status['label'] ?? '');
        return array($kind,$label!==''?$label:self::empty_slot_label($kind,$en));
OLD
,<<<'NEW'
        return array($kind,self::empty_slot_label($kind,$en));
NEW
);
$change(<<<'OLD'
$i===0?'Hello My Seçkisi':($i===1?'Ücretli Tanıtım Alanı':'Aylık Tanıtım Alanı')
OLD
,<<<'NEW'
$i===0?'Hello My Türkiye Öneriyor':($i===1?'Aylık Sponsor':($province==='turkiye'?'Kurumsal Gold Sponsor':'Gold Sponsor'))
NEW
);
if(file_put_contents(getenv('B').'/candidate.php',$s)!==strlen($s))exit(1);
echo "R109_ADAY_OK | SADECE_ETIKET | RENK_YERLESIM_VERI_KORUNDU\n";
PHP
"$P" -l "$B/candidate.php"
"$P" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function add_action(...$a){} function add_filter(...$a){} function add_shortcode(...$a){} function register_activation_hook(...$a){}
function get_queried_object_id(){return $GLOBALS['hmt_test_id']??0;}
class HMT_Central_Core{public static function frontend_render_allowed(){return true;}}
class HMT_Shell_Home{public static function language($id){return $id===1?'tr':($id===2?'en':'');}}
class HMT_Shell_Cities{public static function language($id){return $id===3?'tr':($id===4?'en':'');}}
require getenv('B').'/candidate.php';
$m=new ReflectionMethod('HMT_Central_Banner_Pilot','placement_label');
$cases=[[0,0,'tr','HELLO MY TÜRKİYE ÖNERİYOR'],[0,1,'tr','AYLIK SPONSOR'],[0,2,'tr','GOLD SPONSOR'],[0,0,'en','HELLO MY TÜRKİYE RECOMMENDS'],[0,1,'en','MONTHLY SPONSOR'],[0,2,'en','GOLD SPONSOR'],[1,2,'tr','KURUMSAL GOLD SPONSOR'],[2,2,'en','CORPORATE GOLD SPONSOR'],[3,2,'tr','KURUMSAL GOLD SPONSOR'],[4,2,'en','CORPORATE GOLD SPONSOR']];
foreach($cases as [$id,$i,$l,$expected]){$GLOBALS['hmt_test_id']=$id;if($m->invoke(null,$i,$l)!==$expected)exit(1);}
echo "R109_TEST_OK | 10/10 | TR_EN\n";
PHP
if [ "$MODE" = --check ];then echo "R109_CHECK_OK | CANLIYA_YAZILMADI";exit 0;fi
cmp -s "$F" "$B/original.php"
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
sha256sum "$F"
echo "R109_OK | YEDEK=$B"
