(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
F="$PWD/wp-content/plugins/hmt-asistan-sohbet/hmt-asistan-sohbet.php"
OLD=5777c5aab9e38ed8c64f043980b428f8e137dc502c08a2bbfe3974390d386777
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R87-ASSISTANT-INTENT.XXXXXXXX")
export B
cp -p "$F" "$B/original.php"
cp -p "$F" "$B/candidate.php"
"$P" <<'PHP'
<?php
$b=getenv('B');$f=$b.'/candidate.php';$s=file_get_contents($f);
function one($s,$a,$b){if(substr_count($s,$a)!==1)throw new RuntimeException('KAYNAK ESLESMEDI');return str_replace($a,$b,$s);}
$s=one($s,"'accommodation'=>'konakla|otel|hotel|accommodation|where to stay'",<<<'NEW'
'accommodation'=>'konakla|otel|hotel|accommodation|where\s+(?:(?:can|could|should|do|would)\s+(?:i|we)\s+|to\s+)stay\b|places?\s+to\s+stay|lodging|guest\s?houses?|hostels?|pansiyon|bungalov|nerede\s+kal|kalabilecegim'
NEW
);
$s=one($s,'if(self::service_intent($message)!==null||self::wants_business_details($message))return null;','if(self::service_intent($message)!==null||self::wants_business_details($message)||in_array("accommodation",self::explicit_topics($message),true))return null;');
if(file_put_contents($f,$s)!==strlen($s))exit(1);
function part($s,$a,$b){$i=strpos($s,$a);if($i===false)exit(1);$j=strpos($s,$b,$i);if($j===false)exit(1);return substr($s,$i,$j-$i);}
$t="<?php\nclass R87_Test {\n".part($s,' static function explicit_topics(',' private static function wants_business_details(').part($s,' static function resolve_pending_service(',' // Validate and normalise').<<<'TEST'
 static function fold($s){return strtolower($s);}
 static function service_intent($s){return $s==='bus ticket'?'bus':null;}
 static function wants_business_details($s){return false;}
 static function last_user($h){return 'bus ticket';}
 static function travel_date_in($s){return null;}
 static function cities_in($s){return ['bolu'];}
}
$cases=['Where can I stay in Bolu?'=>['accommodation'],'Where can I stay in Duzce?'=>['accommodation'],'Where should we stay?'=>['accommodation'],'Where to stay in Bartin?'=>['accommodation'],'places to stay'=>['accommodation'],'Bolu hotels'=>['accommodation'],'nerede kalabilirim'=>['accommodation'],'Duzce gezilecek yerler'=>['places'],'where to eat'=>['restaurants'],'stay safe'=>[],'Bolu'=>[]];
foreach($cases as $q=>$expected)if(R87_Test::explicit_topics($q)!==$expected){echo "HATA $q\n";exit(1);}
if(R87_Test::resolve_pending_service('Where can I stay in Bolu?',[],['pending_service'=>'bus'])!==null||R87_Test::resolve_pending_service('Bolu',[],['pending_service'=>'bus'])!=='bus')exit(1);
echo "R87_TEST_OK | SORU=11/11 | BAGLAM=2/2\n";
TEST;
if(file_put_contents($b.'/test.php',$t)!==strlen($t))exit(1);
PHP
"$P" -l "$B/candidate.php"
"$P" -l "$B/test.php"
"$P" "$B/test.php"
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
sha256sum "$F"
echo "R87_OK | YEDEK=$B"
)
