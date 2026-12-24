#!/usr/bin/env bash
set -euo pipefail
umask 077
case "${1:-}" in --check|--apply) MODE="$1";; *) echo 'Kullanim: --check veya --apply';exit 2;; esac
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
M=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php
N=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/affiliate-registry.php
H=wp-content/plugins/hmt-shared-design-shell/includes/home.php
C=wp-content/plugins/hmt-shared-design-shell/includes/cities.php
I=wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php
[ -f "$M" ] && [ ! -L "$M" ] && [ ! -e "$N" ] && [ ! -L "$N" ]
printf '%s  %s\n' '789788dd86acf5f44b5809e00168210bd553a057db3b31423f14627f7e0be9b0' "$M" 'b8bf6c25b567ea50bc507ba9fc553e08f0390500540730c63cd35a9c684f3bd5' "$H" '91d8c4dfacecf89d19d89eea108fff079379fa5df376b3e7682063318d66da80' "$C" '42fe4ba1e88ac72818da48b5477ca5752d453141b9b92f66e0b611d7b26773e6' "$I" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R125-AFFILIATE.XXXXXXXX")
export B M N H C I
cp -p "$M" "$B/original.php"
cp -p "$M" "$B/motion-candidate.php"
sha256sum "$H" "$C" "$I" > "$B/protected.sha256"
cat > "$B/affiliate-registry.php" <<'HMT_REGISTRY_PHP'
<?php
/** HMT central affiliate registry; no automatic public output or remote calls. */
defined('ABSPATH') || exit;
final class HMT_Affiliate_Registry_125 {
    private const TOPICS = ['places','events','holiday_planner','history','transport','beaches','accommodation'];
    private const HOSTS = [
        'Travelpayouts'=>['klook.tpk.ro','tiqets.tpk.ro','localrent.tpk.ro','kiwitaxi.tpk.ro','tpk.ro','radicalstorage.tpk.ro','tpwgt.com'],
        'ReklamAction'=>['ad.reklm.com','ad.adrttt.com'],
        'Awin'=>['www.awin1.com'],
        'Direct'=>['www.getyourguide.com','www.bilet.com'],
    ];
    public static function records(): array {
        static $records=null;
        if ($records!==null) return $records;
        $raw=<<<'HMT_AFFILIATE_DATA'
[
  {
    "id": "klook_istanbul",
    "brand": "Klook",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://klook.tpk.ro/fIWJNNzp",
    "kind": "link",
    "cities": [
      "istanbul"
    ],
    "topics": [
      "places",
      "events",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "İstanbul tur ve etkinlikleri",
    "en": "Istanbul tours and activities",
    "reward": "2–5%",
    "note": "İstanbul hedef bağlantısı"
  },
  {
    "id": "tiqets_istanbul",
    "brand": "Tiqets",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://tiqets.tpk.ro/yLUc3b1f",
    "kind": "link",
    "cities": [
      "istanbul"
    ],
    "topics": [
      "places",
      "history",
      "events",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "İstanbul müze ve gezi biletleri",
    "en": "Istanbul attractions and museum tickets",
    "reward": "3.5–8%",
    "note": "İstanbul hedef bağlantısı"
  },
  {
    "id": "localrent_turkiye",
    "brand": "Localrent",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://localrent.tpk.ro/1fQLP3q3",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Türkiye'de araç kiralama",
    "en": "Car rental in Türkiye",
    "reward": "7.5–10%",
    "note": "Türkiye geneli; il hedefi olmayan bağlantı"
  },
  {
    "id": "kiwitaxi_turkiye",
    "brand": "Kiwitaxi",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://kiwitaxi.tpk.ro/SNXkqQtV",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Türkiye özel transfer seçenekleri",
    "en": "Private transfers in Türkiye",
    "reward": "9–11%",
    "note": "Türkiye geneli; il hedefi olmayan bağlantı"
  },
  {
    "id": "welcome_istanbul",
    "brand": "Welcome Pickups",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://tpk.ro/h8Vw7oVb",
    "kind": "link",
    "cities": [
      "istanbul"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "İstanbul havalimanı transferi",
    "en": "Istanbul airport transfers",
    "reward": "8–9%",
    "note": "İstanbul hedefi; yayıncı doğruladı"
  },
  {
    "id": "radical_istanbul",
    "brand": "Radical Storage",
    "network": "Travelpayouts",
    "status": "ready",
    "url": "https://radicalstorage.tpk.ro/D1fiMzuV",
    "kind": "link",
    "cities": [
      "istanbul"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "İstanbul bagaj emanet noktaları",
    "en": "Luggage storage in Istanbul",
    "reward": "10%",
    "note": "İstanbul hedef bağlantısı"
  },
  {
    "id": "kiwi_widget",
    "brand": "Kiwi.com",
    "network": "Travelpayouts",
    "status": "review",
    "url": "https://tpwgt.com/content?currency=usd&trs=605422&shmarker=810361&locale=en&stops=any&show_hotels=true&powered_by=true&border_radius=0&plain=true&color_button=%2300A991&color_button_text=%23ffffff&promo_id=3414&campaign_id=111",
    "kind": "widget",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "en"
    ],
    "tr": "Uçuş arama",
    "en": "Flight search",
    "reward": "3%",
    "note": "Üçüncü taraf script; çerez/yerleşim onayı bekliyor"
  },
  {
    "id": "teknevia_turkiye",
    "brand": "Teknevia",
    "network": "ReklamAction",
    "status": "ready",
    "url": "https://ad.adrttt.com/aff_c?offer_id=62316&aff_id=43858",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "beaches",
      "events",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Türkiye'de tekne kiralama",
    "en": "Boat rental in Türkiye",
    "reward": "2%",
    "note": "Web/XML izinli; takip 1 saat. İl hedefi henüz yok."
  },
  {
    "id": "touristica_turkiye",
    "brand": "Touristica",
    "network": "ReklamAction",
    "status": "hold",
    "url": "https://ad.reklm.com/aff_c?offer_id=12435&aff_id=43858",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "accommodation",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Türkiye otelleri",
    "en": "Hotels in Türkiye",
    "reward": "2.5%",
    "note": "Web sitesi trafiği yasak işaretli; yönetici yazılı yanıtı bekleniyor"
  },
  {
    "id": "gowithguide_izmir",
    "brand": "GoWithGuide",
    "network": "Awin",
    "status": "ready",
    "url": "https://www.awin1.com/cread.php?awinmid=87121&awinaffid=3172424&ued=https%3A%2F%2Fgowithguide.com%2Fturkey%2Fizmir%2Fairport-transfers",
    "kind": "link",
    "cities": [
      "izmir"
    ],
    "topics": [
      "transport"
    ],
    "languages": [
      "en"
    ],
    "tr": "İzmir özel transferleri",
    "en": "Private airport transfers in Izmir",
    "reward": "5%",
    "note": "Partner e-postasında önerilen EN İzmir bağlantısı"
  },
  {
    "id": "gowithguide_tours",
    "brand": "GoWithGuide",
    "network": "Awin",
    "status": "ready",
    "url": "https://www.awin1.com/cread.php?awinmid=87121&awinaffid=3172424&ued=https%3A%2F%2Fgowithguide.com%2Fs%3Fcountry%3Dturkey%26t%3Dtours",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "places",
      "events",
      "holiday_planner"
    ],
    "languages": [
      "en"
    ],
    "tr": "Türkiye özel turları",
    "en": "Private tours in Türkiye",
    "reward": "10%",
    "note": "Partner e-postası; Türkiye geneli bağlantı; içerik içi kullanım"
  },
  {
    "id": "gowithguide_guides",
    "brand": "GoWithGuide",
    "network": "Awin",
    "status": "ready",
    "url": "https://www.awin1.com/cread.php?awinmid=87121&awinaffid=3172424&ued=https%3A%2F%2Fgowithguide.com%2Fs%3Fcountry%3Dturkey%26t%3Dguides",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "places",
      "events",
      "holiday_planner"
    ],
    "languages": [
      "en"
    ],
    "tr": "Türkiye yerel rehberleri",
    "en": "Local guides in Türkiye",
    "reward": "10%",
    "note": "Partner e-postası; Türkiye geneli bağlantı; içerik içi kullanım"
  },
  {
    "id": "getyourguide_legacy",
    "brand": "GetYourGuide",
    "network": "Direct",
    "status": "legacy",
    "url": "https://www.getyourguide.com/?partner_id=5XYKUXC",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "events"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Turlar ve deneyimler",
    "en": "Tours and experiences",
    "reward": "Önceki oran %8",
    "note": "Mevcut eski bağlantı korunur; yeni kullanım teyidi bekliyor"
  },
  {
    "id": "bilet_legacy",
    "brand": "Bilet.com",
    "network": "Direct",
    "status": "legacy",
    "url": "https://www.bilet.com/?referrer=B69AC2F93",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Bilet seçenekleri",
    "en": "Ticket options",
    "reward": "Nakit komisyon teyitsiz",
    "note": "Mevcut eski bağlantı korunur; BiletPuan olasılığı"
  },
  {
    "id": "wanderly_hold",
    "brand": "Wanderly eSIM",
    "network": "Awin",
    "status": "hold",
    "url": "",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Seyahat eSIM",
    "en": "Travel eSIM",
    "reward": "Davet %10",
    "note": "Kabul ve BTK yetki teyidi kesinleşmedi"
  },
  {
    "id": "tatildekirala_hold",
    "brand": "TatildeKirala",
    "network": "ReklamAction",
    "status": "hold",
    "url": "",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "accommodation",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Villa ve tatil evleri",
    "en": "Villas and holiday homes",
    "reward": "3.5%",
    "note": "Web izni ve kampanya onayı bekliyor"
  },
  {
    "id": "voicemap_pending",
    "brand": "VoiceMap",
    "network": "Awin",
    "status": "pending",
    "url": "",
    "kind": "link",
    "cities": [
      "istanbul"
    ],
    "topics": [
      "places",
      "events",
      "history"
    ],
    "languages": [
      "en"
    ],
    "tr": "Sesli gezi rehberi",
    "en": "Audio tours",
    "reward": "Program koşullarına göre",
    "note": "Başvuru gönderildi; kabul bekleniyor"
  },
  {
    "id": "ferryhopper_pending",
    "brand": "FerryHopper TR",
    "network": "Awin",
    "status": "pending",
    "url": "",
    "kind": "link",
    "cities": [
      "turkiye"
    ],
    "topics": [
      "transport",
      "holiday_planner"
    ],
    "languages": [
      "tr",
      "en"
    ],
    "tr": "Feribot seferleri",
    "en": "Ferry routes",
    "reward": "Onay sonrası",
    "note": "Başvuru bekliyor"
  }
]
HMT_AFFILIATE_DATA;
        $d=json_decode($raw,true);
        if(!is_array($d)) return $records=[];
        $seen=[];$out=[];
        foreach($d as $r){
            if(!self::valid($r)||isset($seen[$r['id']]))return $records=[];
            $seen[$r['id']]=true;$out[]=$r;
        }
        return $records=$out;
    }
    private static function valid($r): bool {
        if(!is_array($r))return false;
        foreach(['id','brand','network','status','url','kind','tr','en','reward','note'] as $key)
            if(!isset($r[$key])||!is_string($r[$key])||($key!=='url'&&trim($r[$key])===''))return false;
        if(!preg_match('/^[a-z0-9_]+$/D',$r['id'])
            ||!array_key_exists($r['network'],self::HOSTS)
            ||!in_array($r['status'],['ready','review','hold','pending','legacy'],true)
            ||!in_array($r['kind'],['link','widget'],true))return false;
        foreach(['cities','topics','languages'] as $key)
            if(empty($r[$key])||!is_array($r[$key]))return false;
        foreach($r['cities'] as $c)if(!is_string($c)||!preg_match('/^[a-z0-9-]+$/D',$c))return false;
        foreach($r['topics'] as $t)if(!in_array($t,self::TOPICS,true))return false;
        foreach($r['languages'] as $l)if(!in_array($l,['tr','en'],true))return false;
        if($r['url']==='')return in_array($r['status'],['hold','pending'],true);
        $p=parse_url($r['url']);
        if(!is_array($p)||($p['scheme']??'')!=='https'||!in_array($p['host']??'',self::HOSTS[$r['network']],true)
            ||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment']))return false;
        if($r['kind']==='widget')return ($p['host']??'')==='tpwgt.com'&&$r['status']==='review';
        return ($p['host']??'')!=='tpwgt.com';
    }
    /** Candidates for a future explicit placement. Country-level links never become city links. */
    public static function candidates(string $city,string $topic,string $lang): array {
        if(!in_array($lang,['tr','en'],true)||!in_array($topic,self::TOPICS,true))return [];
        $out=[];
        foreach(self::records() as $r){
            if($r['status']!=='ready'||$r['kind']!=='link'||!in_array($city,$r['cities'],true)
                ||!in_array($topic,$r['topics'],true)||!in_array($lang,$r['languages'],true))continue;
            $out[]=['id'=>$r['id'],'title'=>$r['brand'],'text'=>$r[$lang],'url'=>$r['url']];
        }
        return $out;
    }
    public static function boot(): void {
        add_action('admin_menu',[__CLASS__,'menu']);
    }
    public static function menu(): void {
        add_management_page('HMT Seyahat Ortaklıkları','HMT Seyahat Ortaklıkları','manage_options','hmt-affiliate-registry',[__CLASS__,'admin']);
    }
    public static function admin(): void {
        if(!current_user_can('manage_options'))return;
        $rows=self::records();
        $labels=['ready'=>'Hazır · henüz yayınlanmadı','review'=>'Teknik inceleme','hold'=>'İzin bekliyor','pending'=>'Program onayı bekliyor','legacy'=>'Mevcut eski bağlantı'];
        echo '<div class="wrap"><h1>HMT Seyahat Ortaklıkları</h1><p>Merkezî envanter. Şehir ve konu eşleşmesi kesin olmalıdır. Yeni bağlantılar otomatik yayınlanmaz. Mevcut sayfalar ve eski bağlantılar değişmedi.</p>';
        echo '<p><strong>'.count($rows).' kayıt</strong> · TR / EN · Yeni eklenti, harici istek, ödeme veya e-posta yok.</p>';
        echo '<table class="widefat striped"><thead><tr><th>Ortak / ağ</th><th>Alan / dil</th><th>Komisyon</th><th>Durum / not</th><th>Takip bağlantısı / araç</th></tr></thead><tbody>';
        foreach($rows as $r){
            echo '<tr><td><strong>'.esc_html($r['brand']).'</strong><br>'.esc_html($r['network']).'</td><td>'.esc_html(implode(', ',$r['cities'])).'<br>'.esc_html(implode(', ',$r['topics'])).'<br>'.esc_html(strtoupper(implode(', ',$r['languages']))).'</td><td>'.esc_html($r['reward']).'</td><td><strong>'.esc_html($labels[$r['status']]).'</strong><br>'.esc_html($r['note']).'</td><td>';
            if($r['url']!=='')echo '<input type="text" readonly class="large-text" value="'.esc_attr($r['url']).'" aria-label="'.esc_attr($r['brand'].' takip adresi').'">';
            else echo 'Bekleniyor';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
HMT_Affiliate_Registry_125::boot();
HMT_REGISTRY_PHP
"$P" <<'HMT_PATCH_PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$home=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'));
if($home!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/motion-candidate.php';$s=file_get_contents($f);
$a="final class HMT_IP_Motion_City {";
if(substr_count($s,$a)!==1||strpos($s,'affiliate-registry.php')!==false)exit(1);
$b="require_once __DIR__ . '/affiliate-registry.php';\n\n".$a;
$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R125_ADAY_OK | MEVCUT_TASARIM_KORUNDU | YENI_EKLENTI_YOK\n";
HMT_PATCH_PHP
"$P" -l "$B/affiliate-registry.php"
"$P" -l "$B/motion-candidate.php"
cat > "$B/test.php" <<'HMT_TEST_PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
$mode=$argv[1]??'';
if($mode==='candidate'){
    if(class_exists('HMT_Affiliate_Registry_125',false))exit(1);
    require getenv('B').'/affiliate-registry.php';
}elseif($mode==='runtime'){
    if(!class_exists('HMT_Affiliate_Registry_125',false))exit(1);
}else exit(1);
$c='HMT_Affiliate_Registry_125';$r=$c::records();
$test=[
    count($r)===18,
    count(array_filter($r,static fn($x)=>$x['status']==='ready'))===10,
    count($c::candidates('istanbul','events','tr'))===2,
    count($c::candidates('istanbul','transport','en'))===2,
    $c::candidates('duzce','transport','tr')===[],
    count($c::candidates('izmir','transport','en'))===1,
    $c::candidates('izmir','transport','tr')===[],
    $c::candidates('turkiye','accommodation','tr')===[],
    $c::candidates('istanbul','restaurants','en')===[],
    count($c::candidates('turkiye','transport','en'))===2,
    has_action('admin_menu',[$c,'menu'])!==false,
    count(array_filter($r,static fn($x)=>$x['kind']==='widget'&&$x['status']==='review'))===1
];
foreach($test as $k=>$ok)if(!$ok){echo 'R125_TEST_RED | '.($k+1)."\n";exit(1);}
echo "R125_TEST_OK | 12/12 | KAYIT=18 | HAZIR=10 | YENI_YAYIN_YOK\n";
HMT_TEST_PHP
"$P" -l "$B/test.php"
"$P" "$B/test.php" candidate
sha256sum -c "$B/protected.sha256"
if [ "$MODE" = "--check" ]; then
    echo "R125_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B"
    exit 0
fi
cmp -s "$M" "$B/original.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){
    if [ -f "$M" ] && cmp -s "$M" "$B/installed-motion.php"; then
        cp -p "$B/original.php" "$B/restore-motion.php"
        mv -f "$B/restore-motion.php" "$M"
    fi
    if [ -f "$N" ] && cmp -s "$N" "$B/affiliate-registry.php"; then rm -f "$N"; fi
    echo "R125_GERI_ALINDI | YEDEK=$B"
}
cp -p "$B/motion-candidate.php" "$B/installed-motion.php"
cp "$B/affiliate-registry.php" "$B/install-registry.php"
chmod 0644 "$B/install-registry.php"
trap rollback EXIT
mv "$B/install-registry.php" "$N"
mv -f "$B/motion-candidate.php" "$M"
"$P" -l "$N"
"$P" -l "$M"
"$P" "$B/test.php" runtime
sha256sum -c "$B/protected.sha256"
trap - EXIT
sha256sum "$N" "$M"
echo "R125_OK | ARAÇLAR_HMT_SEYAHAT_ORTAKLIKLARI | YENI_YAYIN_YOK | YEDEK=$B"
