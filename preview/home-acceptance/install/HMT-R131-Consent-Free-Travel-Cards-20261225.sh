#!/usr/bin/env bash
set -euo pipefail
umask 077
case "${1:-}" in --check|--apply) MODE="$1";; *) echo 'Kullanim: --check veya --apply';exit 2;; esac
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
N=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/affiliate-registry.php
M=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php
H=wp-content/plugins/hmt-shared-design-shell/includes/home.php
C=wp-content/plugins/hmt-shared-design-shell/includes/cities.php
I=wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php
[ -f "$N" ] && [ ! -L "$N" ] && [ -f "$H" ] && [ ! -L "$H" ]
printf '%s  %s\n' 'adf078e382021906af795891ee916bb71b2d1a00a7c2c481f0dc00aef47afb03' "$M" '91d8c4dfacecf89d19d89eea108fff079379fa5df376b3e7682063318d66da80' "$C" '42fe4ba1e88ac72818da48b5477ca5752d453141b9b92f66e0b611d7b26773e6' "$I" | sha256sum -c -
N_SHA=$(sha256sum "$N" | cut -d' ' -f1);H_SHA=$(sha256sum "$H" | cut -d' ' -f1)
if [ "$N_SHA" = '6ca170dba1433f6bde97a55e89cf22e04441a7fdff53ddb211ae459282626222' ] && [ "$H_SHA" = '3350b740d70e5915173475b08aa8fa0c1f7854d53e74e3c12fcc32f2399edeb9' ];then
 BASE=R130
elif [ "$N_SHA" = '283eee49fea44ddb996dffede7f23d449e8ec5b35d2383c19525bb5429ecc5cb' ] && [ "$H_SHA" = '2d4141a32e1f5aea8a9f06d0d70f1329284046b9510bc7889810c0d211ee0464' ];then
 BASE=R129
else echo 'R131_BASLANGIC_RED | KAYNAK_FARKLI';exit 1;fi
B=$(mktemp -d "$HOME/HMT-R131-COOKIE-FREE.XXXXXXXX")
export B
cp -p "$N" "$B/original-registry.php";cp -p "$N" "$B/candidate-registry.php"
cp -p "$H" "$B/original-home.php"
if [ "$BASE" = R130 ];then
 O="$HOME/HMT-R130-HERO-FLIGHT.Vlhx4is3/original-home.php"
 [ -f "$O" ] && [ ! -L "$O" ]
 printf '%s  %s\n' '2d4141a32e1f5aea8a9f06d0d70f1329284046b9510bc7889810c0d211ee0464' "$O" | sha256sum -c -
 cp -p "$O" "$B/candidate-home.php"
else cp -p "$H" "$B/candidate-home.php";fi
sha256sum "$M" "$C" "$I" > "$B/protected.sha256"
"$P" <<'HMT_PREFLIGHT'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$home=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'));
if($home!=='https://hellomyturkiye.com')exit(1);
echo "R131_ONKONTROL_OK | MERKEZI_MODUL | UCAK_ASAGIDA\n";
HMT_PREFLIGHT
cat > "$B/candidate-registry.php" <<'HMT_REGISTRY'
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
    /** All widget entries are private review candidates; no frontend hook loads them. */
    public static function widgets(): array {
        static $rows=null;
        if($rows!==null)return $rows;
        $raw=<<<'HMT_WIDGET_DATA'
[
  {
    "id": "klook_istanbul",
    "brand": "Klook",
    "province": "istanbul",
    "destination": "İstanbul",
    "kind": "activities",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=186&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c186-istanbul/"
  },
  {
    "id": "klook_antalya",
    "brand": "Klook",
    "province": "antalya",
    "destination": "Antalya",
    "kind": "activities",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=269&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c269-antalya/"
  },
  {
    "id": "klook_aydin",
    "brand": "Klook",
    "province": "aydin",
    "destination": "Aydın",
    "kind": "activities",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=25900&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Travelpayouts paneli"
  },
  {
    "id": "klook_izmir",
    "brand": "Klook",
    "province": "izmir",
    "destination": "İzmir",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=25982&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c25982-izmir/"
  },
  {
    "id": "klook_nevsehir",
    "brand": "Klook",
    "province": "nevsehir",
    "destination": "Nevşehir",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=15289&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/en-US/destination/c15289-nev-ehir/"
  },
  {
    "id": "klook_mugla",
    "brand": "Klook",
    "province": "mugla",
    "destination": "Muğla",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=23148&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c23148-mu-la/"
  },
  {
    "id": "klook_sakarya",
    "brand": "Klook",
    "province": "sakarya",
    "destination": "Sakarya",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=29398&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c29398-sakarya/"
  },
  {
    "id": "klook_bursa",
    "brand": "Klook",
    "province": "bursa",
    "destination": "Bursa",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=29490&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c29490-bursa/"
  },
  {
    "id": "klook_denizli",
    "brand": "Klook",
    "province": "denizli",
    "destination": "Denizli",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=26168&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/destination/c26168-denizli/"
  },
  {
    "id": "klook_canakkale",
    "brand": "Klook",
    "province": "canakkale",
    "destination": "Çanakkale",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=30187&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "https://www.klook.com/en-SG/destination/c30187-anakkale/"
  },
  {
    "id": "klook_kemer",
    "brand": "Klook",
    "province": "antalya",
    "destination": "Kemer",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=56530&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 56530"
  },
  {
    "id": "klook_alanya",
    "brand": "Klook",
    "province": "antalya",
    "destination": "Alanya",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=32303&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 32303"
  },
  {
    "id": "klook_manavgat",
    "brand": "Klook",
    "province": "antalya",
    "destination": "Manavgat",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=38867&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 38867"
  },
  {
    "id": "klook_fethiye",
    "brand": "Klook",
    "province": "mugla",
    "destination": "Fethiye",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=61798&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 61798"
  },
  {
    "id": "klook_bodrum",
    "brand": "Klook",
    "province": "mugla",
    "destination": "Bodrum",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=116609&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 116609"
  },
  {
    "id": "klook_marmaris",
    "brand": "Klook",
    "province": "mugla",
    "destination": "Marmaris",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=124157&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 124157"
  },
  {
    "id": "klook_selcuk",
    "brand": "Klook",
    "province": "izmir",
    "destination": "Selçuk",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=61877&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 61877"
  },
  {
    "id": "klook_cappadocia",
    "brand": "Klook",
    "province": "nevsehir",
    "destination": "Kapadokya bölgesi",
    "kind": "activities",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&city_id=270&category=4&amount=3&powered_by=true&campaign_id=137&promo_id=4497",
    "source": "Klook Türkiye destinasyon kataloğu; şehir kodu 270"
  },
  {
    "id": "tiqets_1100843",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Topkapı Sarayı",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1100843&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-topkapi-palace-entry-guided-tour-p1100843/"
  },
  {
    "id": "tiqets_1101207",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Yerebatan Sarnıcı",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1101207&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-basilica-cistern-skip-the-line-p1101207/"
  },
  {
    "id": "tiqets_1093284",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Ayasofya sesli rehberli bilet",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1093284&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-hagia-sophia-skip-the-line-audio-guide-p1093284/"
  },
  {
    "id": "tiqets_987182",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Dolmabahçe Sarayı",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=987182&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-dolmabahce-palace-skip-the-line-audio-guide-p987182/"
  },
  {
    "id": "tiqets_1048016",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Hodjapasha sema gösterisi",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1048016&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-whirling-dervishes-live-show-exhibition-p1048016/"
  },
  {
    "id": "tiqets_1026875",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "Eminönü kalkışlı Boğaz turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1026875&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/istanbul-attractions-c79079/tickets-for-bosphorus-cruise-with-audio-tour-p1026875/"
  },
  {
    "id": "tiqets_979094",
    "brand": "Tiqets",
    "province": "antalya",
    "destination": "Antalya Akvaryumu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=979094&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/antalya-attractions-c78987/tickets-for-antalya-aquarium-p979094/"
  },
  {
    "id": "tiqets_1000676",
    "brand": "Tiqets",
    "province": "antalya",
    "destination": "Land of Legends",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1000676&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/antalya-attractions-c78987/tickets-for-the-land-of-legends-theme-park-p1000676/"
  },
  {
    "id": "tiqets_1093094",
    "brand": "Tiqets",
    "province": "antalya",
    "destination": "Antalya şehir turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1093094&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/antalya-attractions-c78987/tickets-for-antalya-city-tour-with-cable-car-ride-boat-trip-duden-waterfalls-p1093094/"
  },
  {
    "id": "tiqets_977799",
    "brand": "Tiqets",
    "province": "mugla",
    "destination": "Bodrum tekne turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=977799&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/bodrum-attractions-c78967/tickets-for-boat-trip-from-bodrum-all-inclusive-p977799/"
  },
  {
    "id": "tiqets_1089254",
    "brand": "Tiqets",
    "province": "mugla",
    "destination": "Bodrum özel tekne turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1089254&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/bodrum-attractions-c78967/tickets-for-bodrum-private-boat-tour-p1089254/"
  },
  {
    "id": "tiqets_1097289",
    "brand": "Tiqets",
    "province": "mugla",
    "destination": "Orak Adası tekne turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1097289&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/bodrum-attractions-c78967/tickets-for-bodrum-orak-island-boat-trip-p1097289/"
  },
  {
    "id": "tiqets_1096786",
    "brand": "Tiqets",
    "province": "nevsehir",
    "destination": "Ürgüp Kapadokya karma tur",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1096786&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/urgup-attractions-c349/tickets-for-cappadocia-mix-tour-p1096786/"
  },
  {
    "id": "tiqets_1118324",
    "brand": "Tiqets",
    "province": "nevsehir",
    "destination": "Göreme balon deneyimi",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1118324&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/goreme-attractions-c120668/tickets-for-goreme-hot-air-balloon-experience-p1118324/"
  },
  {
    "id": "tiqets_1098014",
    "brand": "Tiqets",
    "province": "nevsehir",
    "destination": "Ürgüp Kapadokya günlük tur",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1098014&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/urgup-attractions-c349/tickets-for-cappadocia-daily-tour-p1098014/"
  },
  {
    "id": "tiqets_977238",
    "brand": "Tiqets",
    "province": "izmir",
    "destination": "İzmir kalkışlı Efes turu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=977238&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/izmir-attractions-c1343/tickets-for-ephesus-day-tour-from-izmir-p977238/"
  },
  {
    "id": "tiqets_1002393",
    "brand": "Tiqets",
    "province": "denizli",
    "destination": "Pamukkale rehberli tur",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1002393&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/pamukkale-attractions-c120532/tickets-for-pamukkale-entrance-ticket-tour-from-pamukkale-p1002393/"
  },
  {
    "id": "tiqets_1002399",
    "brand": "Tiqets",
    "province": "denizli",
    "destination": "Pamukkale balon uçuşu",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1002399&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/pamukkale-attractions-c120532/tickets-for-pamukkale-hot-air-balloon-flight-p1002399/"
  },
  {
    "id": "tiqets_1113502",
    "brand": "Tiqets",
    "province": "canakkale",
    "destination": "İstanbul kalkışlı Gelibolu turu (kalkış uyarısı)",
    "kind": "ticket",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1113502&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "https://www.tiqets.com/en/canakkale-attractions-c183/tickets-for-gallipoli-full-day-guided-tour-from-istanbul-lunch-p1113502/"
  },
  {
    "id": "welcome_adana",
    "brand": "Welcome Pickups",
    "province": "adana",
    "destination": "Adana",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Adana&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_alanya",
    "brand": "Welcome Pickups",
    "province": "antalya",
    "destination": "Alanya",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Alanya&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_ankara",
    "brand": "Welcome Pickups",
    "province": "ankara",
    "destination": "Ankara",
    "kind": "transfer",
    "origin": "panel",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Ankara&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_antalya",
    "brand": "Welcome Pickups",
    "province": "antalya",
    "destination": "Antalya",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Antalya&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_bodrum",
    "brand": "Welcome Pickups",
    "province": "mugla",
    "destination": "Bodrum",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Bodrum&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_cappadocia",
    "brand": "Welcome Pickups",
    "province": "nevsehir",
    "destination": "Cappadocia",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Cappadocia&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_dalaman",
    "brand": "Welcome Pickups",
    "province": "mugla",
    "destination": "Dalaman",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Dalaman&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_istanbul",
    "brand": "Welcome Pickups",
    "province": "istanbul",
    "destination": "Istanbul",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Istanbul&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "welcome_izmir",
    "brand": "Welcome Pickups",
    "province": "izmir",
    "destination": "Izmir",
    "kind": "transfer",
    "origin": "candidate",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&locale=en&city=Izmir&show_header=true&powered_by=true&campaign_id=627&promo_id=8951",
    "source": "https://www.welcomepickups.com/airport-taxi/"
  },
  {
    "id": "localrent_akcakoca",
    "brand": "Localrent",
    "province": "duzce",
    "destination": "Akçakoca",
    "kind": "car",
    "origin": "panel",
    "url": "https://tpwgt.com/content?trs=605422&shmarker=810361&powered_by=true&country=109&city=338171&lang=en&width=100&background=light&logo=true&header=true&gearbox=false&cars=false&border=true&footer=true&campaign_id=87&promo_id=4322",
    "source": "Travelpayouts paneli – Akçakoca"
  },
  {
    "id": "kiwitaxi_turkiye",
    "brand": "Kiwitaxi",
    "province": "turkiye",
    "destination": "Türkiye – kalkış ve varış seçimi",
    "kind": "transfer",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&locale=en&from=&to=&country=t%C3%BCrkiye&powered_by=true&height=&wtype=true&transfers_limit=10&bg_color=%23f5f5f5&button_color=%23239a54&button_font_color=%23ffffff&button_hover_color=%230274da&border_color=%23f9ac1a&input_font_color=%23c8ced4&input_bg_color=%23ffffff&input_label_color=%23c8ced4&icon_bg_color=%23ffffff&icon_arrow_color=%236c7c8c&icon_bg_color_mobile=%23f9ac1a&icon_arrow_color_mobile=%23ffffff&autocomplete_font_color=%23373f47&autocomplete_bg_color=%23ffffff&autocomplete_font_color_active=%23ffffff&autocomplete_bg_color_active=%23239a54&loader_color=%23f9ac1a&empty_color=%23373f47&info_bg_color=%23fff0cc&info_icon_color=%234a4a4a&info_caption_color=%234a4a4a&class_background=%23ffffff&class_font_color=%23373f47&class_header_color=%236c7c8c&class_button_background=%2326a65b&class_button_font_color=%23ffffff&class_button_background_hover=%230274da&class_comment_background=%23bfc0c4&class_comment_font=%23bfc0c4&more_background=&more_background_hover=&more_font_color=%230267c1&notification_background=%23f6f1ec&notification_border_color=%23e37f17&notification_color=%23373f47&transfer_background=%23f6f7f8&transfer_background_hover=%23f6f7f8&transfer_font_color=%23373f47&campaign_id=1&promo_id=2949",
    "source": "Travelpayouts paneli – Türkiye"
  },
  {
    "id": "kiwi_turkiye",
    "brand": "Kiwi.com",
    "province": "turkiye",
    "destination": "Genel uçuş araması",
    "kind": "flight",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=usd&trs=605422&shmarker=810361&locale=en&stops=any&show_hotels=true&powered_by=true&border_radius=0&plain=true&color_button=%2300A991&color_button_text=%23ffffff&promo_id=3414&campaign_id=111",
    "source": "Travelpayouts paneli – uçuş arama"
  },
  {
    "id": "tiqets_panel_1096368",
    "brand": "Tiqets",
    "province": "istanbul",
    "destination": "İstanbul – panel örneği #1096368 (ürün adı doğrulanacak)",
    "kind": "ticket",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1096368&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "Travelpayouts paneli – kullanıcı örneği"
  },
  {
    "id": "tiqets_panel_1108688",
    "brand": "Tiqets",
    "province": "turkiye",
    "destination": "Panel örneği #1108688 (ürün ve konum doğrulanacak)",
    "kind": "ticket",
    "origin": "panel",
    "url": "https://tpwgt.com/content?currency=USD&trs=605422&shmarker=810361&product=1108688&language=en&layout=horizontal&powered_by=true&campaign_id=89&promo_id=3948",
    "source": "Travelpayouts paneli – kullanıcı örneği"
  }
]
HMT_WIDGET_DATA;
        $d=json_decode($raw,true);
        if(!is_array($d))return $rows=[];
        $expected=['Klook'=>['137','4497'],'Tiqets'=>['89','3948'],'Localrent'=>['87','4322'],
            'Kiwitaxi'=>['1','2949'],'Kiwi.com'=>['111','3414'],'Welcome Pickups'=>['627','8951']];
        $out=[];$seen=[];
        foreach($d as $r){
            if(!is_array($r))return $rows=[];
            foreach(['id','brand','province','destination','kind','origin','url','source'] as $k)
                if(!isset($r[$k])||!is_string($r[$k])||trim($r[$k])==='')return $rows=[];
            if(!preg_match('/^[a-z0-9_]+$/D',$r['id'])||isset($seen[$r['id']])
                ||!preg_match('/^[a-z0-9-]+$/D',$r['province'])||!isset($expected[$r['brand']])
                ||!in_array($r['origin'],['panel','candidate'],true)
                ||!in_array($r['kind'],['activities','ticket','transfer','car','flight'],true))return $rows=[];
            $p=parse_url($r['url']);
            if(!is_array($p)||($p['scheme']??'')!=='https'||($p['host']??'')!=='tpwgt.com'
                ||($p['path']??'')!=='/content'||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||isset($p['port']))return $rows=[];
            parse_str($p['query']??'',$q);
            foreach($q as $v)if(!is_string($v))return $rows=[];
            if(($q['trs']??'')!=='605422'||($q['shmarker']??'')!=='810361'
                ||($q['campaign_id']??'')!==$expected[$r['brand']][0]
                ||($q['promo_id']??'')!==$expected[$r['brand']][1])return $rows=[];
            if($r['brand']==='Klook'&&!preg_match('/^[0-9]+$/D',$q['city_id']??''))return $rows=[];
            if($r['brand']==='Tiqets'&&!preg_match('/^[0-9]+$/D',$q['product']??''))return $rows=[];
            if($r['brand']==='Localrent'&&(($q['country']??'')!=='109'||($q['city']??'')!=='338171'))return $rows=[];
            if($r['brand']==='Kiwitaxi'&&(($q['country']??'')!=='türkiye'||($q['from']??'x')!==''||($q['to']??'x')!==''))return $rows=[];
            if($r['brand']==='Welcome Pickups'&&!preg_match('/^[a-zA-Z]+$/D',$q['city']??''))return $rows=[];
            $seen[$r['id']]=true;$out[]=$r;
        }
        return $rows=$out;
    }
    /** Preview links are short-lived and only expose one vetted, read-only widget. */
    public static function preview_signature(string $id,int $exp): string {
        return hash_hmac('sha256','hmt-widget-preview-126|'.$id.'|'.$exp,wp_salt('nonce'));
    }
    public static function preview_row(string $id,int $exp,string $sig,int $now): ?array {
        if($exp<$now||$exp>$now+900||!preg_match('/^[a-f0-9]{64}$/D',$sig)
            ||!hash_equals(self::preview_signature($id,$exp),$sig))return null;
        foreach(self::widgets() as $r)if($r['id']===$id)return $r;
        return null;
    }
    public static function preview_has_auth_cookie(array $cookies): bool {
        foreach(['AUTH_COOKIE','SECURE_AUTH_COOKIE','LOGGED_IN_COOKIE'] as $constant)
            if(defined($constant)&&array_key_exists(constant($constant),$cookies))return true;
        foreach(array_keys($cookies) as $key)
            if(is_string($key)&&preg_match('/^wordpress_(?:logged_in_|sec_)?[a-f0-9]{32}$/iD',$key))return true;
        return false;
    }
    private static function preview_url(string $id): string {
        $exp=time()+900;
        return add_query_arg(['action'=>'hmt_widget_preview_126','hmt_widget'=>$id,'exp'=>$exp,'sig'=>self::preview_signature($id,$exp)],admin_url('admin-post.php'));
    }
    public static function preview_document(string $id): string {
        // Only a catalog row can supply the script URL. No private data enters the document.
        $row=null;
        foreach(self::widgets() as $candidate)if($candidate['id']===$id){$row=$candidate;break;}
        if(!$row)return '';
        return '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="origin"><title>HMT Şablon Önizleme</title></head><body style="margin:0;background:#fff8f4;color:#842032;font-family:Georgia,serif"><main style="max-width:1100px;margin:24px auto;padding:20px"><h1>'.esc_html($row['brand'].' · '.$row['destination']).'</h1><p>Geçici HMT önizlemesi. Ödeme veya rezervasyon yapmayın. Test bitince bu gizli pencereyi kapatın.</p><div style="background:white;padding:16px;border:1px solid #d9bd8c;border-radius:12px;min-height:240px"><script async data-cfasync="false" src="'.esc_url($row['url'],['https']).'" charset="utf-8"></script></div></main></body></html>';
    }
    public static function preview_response(): void {
        // Never serve third-party script to an authenticated WordPress session.
        if(headers_sent())exit;
        nocache_headers();
        header('Cache-Control: private, no-store, no-cache, max-age=0, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow, noarchive',true);
        header('Referrer-Policy: origin',true);
        header('X-Frame-Options: DENY',true);
        header("Content-Security-Policy: sandbox allow-scripts allow-same-origin; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",true);
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()',true);
        header('Content-Type: text/html; charset=UTF-8',true);
        if(is_user_logged_in()||self::preview_has_auth_cookie($_COOKIE)){
            status_header(403);
            echo '<!doctype html><meta charset="utf-8"><h1>Önizleme için ayrı oturum gerekli</h1><p>Bu adresi Chrome gizli pencerede açın. WordPress yönetim oturumu olan pencerede sağlayıcı kodu çalıştırılmaz.</p>';
            exit;
        }
        $id=isset($_GET['hmt_widget'])&&is_string($_GET['hmt_widget'])?wp_unslash($_GET['hmt_widget']):'';
        $e=isset($_GET['exp'])&&is_string($_GET['exp'])?wp_unslash($_GET['exp']):'';
        $sig=isset($_GET['sig'])&&is_string($_GET['sig'])?wp_unslash($_GET['sig']):'';
        if(!preg_match('/^[0-9]{10}$/D',$e)||!self::preview_row($id,(int)$e,$sig,time())){
            status_header(403);
            echo '<!doctype html><meta charset="utf-8"><h1>Önizleme bağlantısı geçersiz veya süresi dolmuş.</h1><p>HMT Seyahat Ortaklıkları panelinden tekrar oluşturun.</p>';
            exit;
        }
        status_header(200);
        echo self::preview_document($id);
        exit;
    }
    private static function widget_admin(): void {
        $rows=self::widgets();
        $chosen=isset($_GET['hmt_widget'])&&is_string($_GET['hmt_widget'])?sanitize_key(wp_unslash($_GET['hmt_widget'])):'';
        $nonce=isset($_GET['_wpnonce'])&&is_string($_GET['_wpnonce'])?sanitize_text_field(wp_unslash($_GET['_wpnonce'])):'';
        echo '<hr><h2>Hazır seyahat şablonları · Önizleme</h2><p>'.count($rows).' şablon adayı. Panel kodları doğrudan alındı; katalogdan türetilen kodları ayrıca görsel doğrulayın. Hiçbiri ziyaretçi sayfalarında etkin değildir. Önizleme düğmesi geçici bir bağlantı oluşturur. Sağlayıcı kodu yalnızca WordPress oturumu olmayan ayrı pencerede çalışır.</p>';
        foreach($rows as $r){
            if($chosen!==$r['id']||!wp_verify_nonce($nonce,'hmt_widget_'.$chosen))continue;
            echo '<div style="max-width:1100px;background:#fff8f4;border:1px solid #d9bd8c;padding:18px;border-radius:12px;margin:20px 0"><h3 style="color:#842032">'.esc_html($r['brand'].' · '.$r['destination']).'</h3><p>Bu sağlayıcı tarayıcı depolamasına ihtiyaç duyuyor. WordPress yönetim oturumunda çalıştırılmaz. Aşağıdaki bağlantıya sağ tıklayıp <strong>Bağlantıyı gizli pencerede aç</strong> seçin. 15 dakika geçerlidir.</p><p><a class="button button-primary" href="'.esc_url(self::preview_url($r['id'])).'" rel="noreferrer noopener" target="_blank">Gizli pencerede önizle</a></p></div>';
            break;
        }
        echo '<table class="widefat striped"><thead><tr><th>Marka</th><th>İl ve hedef</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>';
        foreach($rows as $r){
            $url=wp_nonce_url(add_query_arg(['page'=>'hmt-affiliate-registry','hmt_widget'=>$r['id']],admin_url('tools.php')),'hmt_widget_'.$r['id']);
            echo '<tr><td><strong>'.esc_html($r['brand']).'</strong></td><td>'.esc_html($r['province'].' · '.$r['destination']).'</td><td>'.esc_html($r['origin']==='panel'?'Panelden alındı · önizleme bekliyor':'Katalog kodu · önizleme bekliyor').'</td><td><a class="button" href="'.esc_url($url).'">Önizlemeyi aç</a></td></tr>';
        }
        echo '</tbody></table>';
    }
    public static function boot(): void {
        add_action('admin_menu',[__CLASS__,'menu']);
        add_action('admin_post_hmt_widget_preview_126',[__CLASS__,'preview_response']);
        add_action('admin_post_nopriv_hmt_widget_preview_126',[__CLASS__,'preview_response']);
    }
    public static function menu(): void {
        add_management_page('HMT Seyahat Ortaklıkları','HMT Seyahat Ortaklıkları','manage_options','hmt-affiliate-registry',[__CLASS__,'admin']);
    }
    public static function admin(): void {
        if(!current_user_can('manage_options'))return;
        $rows=self::records();
        $labels=['ready'=>'Hazır · henüz yayınlanmadı','review'=>'Teknik inceleme','hold'=>'İzin bekliyor','pending'=>'Program onayı bekliyor','legacy'=>'Mevcut eski bağlantı'];
        echo '<div class="wrap"><h1>HMT Seyahat Ortaklıkları</h1><p>Merkezî envanter. Şehir ve konu eşleşmesi kesin olmalıdır. Yeni bağlantılar otomatik yayınlanmaz. Mevcut sayfalar ve eski bağlantılar değişmedi.</p>';
        echo '<p><strong>'.count($rows).' kayıt</strong> · TR / EN · Yeni eklenti, ödeme veya e-posta yok. Önizleme dışında sağlayıcıya otomatik istek gönderilmez.</p>';
        echo '<table class="widefat striped"><thead><tr><th>Ortak / ağ</th><th>Alan / dil</th><th>Komisyon</th><th>Durum / not</th><th>Takip bağlantısı / araç</th></tr></thead><tbody>';
        foreach($rows as $r){
            echo '<tr><td><strong>'.esc_html($r['brand']).'</strong><br>'.esc_html($r['network']).'</td><td>'.esc_html(implode(', ',$r['cities'])).'<br>'.esc_html(implode(', ',$r['topics'])).'<br>'.esc_html(strtoupper(implode(', ',$r['languages']))).'</td><td>'.esc_html($r['reward']).'</td><td><strong>'.esc_html($labels[$r['status']]).'</strong><br>'.esc_html($r['note']).'</td><td>';
            if($r['url']!=='')echo '<input type="text" readonly class="large-text" value="'.esc_attr($r['url']).'" aria-label="'.esc_attr($r['brand'].' takip adresi').'">';
            else echo 'Bekleniyor';
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        self::widget_admin();
        if(class_exists('HMT_Affiliate_Public_127'))HMT_Affiliate_Public_127::admin_controls();
        echo '</div>';
    }
}
HMT_Affiliate_Registry_125::boot();

/** HMT public travel services: one common renderer; no partner script on a guide page. */
final class HMT_Affiliate_Public_127 {
    private const OPTION='hmt_affiliate_public_127_enabled';
    private const PATH='hmt-seyahat-araci';
    private const LOCALRENT=['istanbul','ankara','izmir','antalya','mugla','konya','gaziantep','denizli','malatya','kayseri','trabzon','hatay','aydin','afyonkarahisar','adana','erzurum','samsun'];
    private const GYG_TR=[
        'istanbul'=>'istanbul-ili-l198125','antalya'=>'antalya-il-l855','izmir'=>'izmir-ili-l2395',
        'mugla'=>'mugla-l1384','nevsehir'=>'nevsehir-l991','canakkale'=>'gelibolu-l1374',
        'aydin'=>'kusadasi-l986','ankara'=>'ankara-l1235','trabzon'=>'trabzon-l32545','bursa'=>'bursa-l1372'
    ];
    private const GYG_EN=[
        'istanbul'=>'istanbul-province-l198125','antalya'=>'antalya-l172','trabzon'=>'trabzon-l32545','denizli'=>'pamukkale-l189126'
    ];
    private const KLOOK=[
        'istanbul'=>'klook_istanbul','antalya'=>'klook_antalya','aydin'=>'klook_aydin','izmir'=>'klook_izmir',
        'nevsehir'=>'klook_nevsehir','mugla'=>'klook_mugla','sakarya'=>'klook_sakarya','bursa'=>'klook_bursa',
        'denizli'=>'klook_denizli','canakkale'=>'klook_canakkale'
    ];
    // Only catalog-confirmed products with the correct subject and destination.
    private const TICKETS=[
        'istanbul'=>'tiqets_1100843','antalya'=>'tiqets_979094','mugla'=>'tiqets_977799',
        'nevsehir'=>'tiqets_1096786','izmir'=>'tiqets_977238','denizli'=>'tiqets_1002393'
    ];
    private const HISTORY=['istanbul'=>'tiqets_1100843','izmir'=>'tiqets_977238','denizli'=>'tiqets_1002393'];
    private const GOWITH=['istanbul','nevsehir','izmir','kayseri','aydin','canakkale','denizli','mugla','antalya'];
    private const BOAT=['istanbul','mugla','izmir'];
    private static $rendered=[];
    public static function enabled(): bool { return (string)get_option(self::OPTION,'1')==='1'; }
    private static function widgets(): array {return array_column(HMT_Affiliate_Registry_125::widgets(),null,'id');}
    private static function records(): array {return array_column(HMT_Affiliate_Registry_125::records(),null,'id');}
    public static function tool_row(string $id): ?array {
        $allowed=array_merge(array_values(self::KLOOK),array_values(self::TICKETS),['localrent_akcakoca','kiwitaxi_turkiye','welcome_ankara','kiwi_turkiye']);
        if(!in_array($id,$allowed,true))return null;
        return self::widgets()[$id]??null;
    }
    private static function title_for_widget(array $r,string $l): string {
        $en=$l==='en';
        switch($r['id']){
            case 'localrent_akcakoca':return $en?'Car hire in Akçakoca':'Akçakoca araç kiralama';
            case 'kiwitaxi_turkiye':return $en?'Find a transfer across Türkiye':'Türkiye genelinde transfer ara';
            case 'welcome_ankara':return $en?'Ankara transfer search':'Ankara transfer araması';
            case 'kiwi_turkiye':return $en?'Search flights':'Uçak bileti ara';
        }
        if($r['brand']==='Klook')return $en?'Tours and activities':'Tur ve etkinlikler';
        $titles=[
            'tiqets_1100843'=>['Topkapı Sarayı','Topkapı Palace'],
            'tiqets_979094'=>['Antalya Akvaryumu','Antalya Aquarium'],
            'tiqets_977799'=>['Bodrum tekne turu','Bodrum boat tour'],
            'tiqets_1096786'=>['Ürgüp ve Kapadokya turu','Ürgüp and Cappadocia tour'],
            'tiqets_977238'=>['İzmir kalkışlı Efes turu','Ephesus tour from İzmir'],
            'tiqets_1002393'=>['Pamukkale rehberli tur','Pamukkale guided tour']
        ];
        return $titles[$r['id']][$en?1:0]??($en?'Attraction tickets':'Gezi biletleri');
    }
    public static function entries(string $city,string $topic,string $lang): array {
        if(!in_array($lang,['tr','en'],true)||!preg_match('/^[a-z0-9-]+$/D',$city))return [];
        $en=$lang==='en';$out=[];$seen=[];$records=self::records();
        $widget=function($id)use(&$out,&$seen,$lang,$en){
            if(!$id||isset($seen[$id])||!($r=self::tool_row($id)))return;
            $seen[$id]=true;
            $scope=$r['province']==='turkiye'?($en?'General search · choose your route':'Genel arama · rotanızı seçin'):$r['destination'];
            $out[]=['id'=>$id,'brand'=>$r['brand'],'title'=>self::title_for_widget($r,$lang),'scope'=>$scope,
                'kind'=>$r['kind'],'tool'=>true,'url'=>''];
        };
        $link=function($id,$scope='')use(&$out,&$seen,$records,$lang,$en){
            $r=$records[$id]??null;
            if(!$r||$r['status']!=='ready'||$r['kind']!=='link'||!in_array($lang,$r['languages'],true)||isset($seen[$id]))return;
            $seen[$id]=true;
            $out[]=['id'=>$id,'brand'=>$r['brand'],'title'=>$r[$lang],'scope'=>$scope?:($en?'Türkiye · browse availability':'Türkiye · mevcut seçeneklere bakın'),'kind'=>'link','tool'=>false,'url'=>$r['url']];
        };
        $tours=function($history=false)use($city,$en,$lang,&$out,&$seen,$widget,$link){
            if(!$history)$widget(self::KLOOK[$city]??'');
            $widget(($history?self::HISTORY:self::TICKETS)[$city]??'');
            // The direct partner code is the pre-existing HMT account code, not a new account.
            $gyg=($en?self::GYG_EN:self::GYG_TR)[$city]??'';
            if($gyg&&!isset($seen['gyg_city'])){
                $seen['gyg_city']=true;
                $out[]=['id'=>'gyg_city','brand'=>'GetYourGuide','title'=>$en?'Tours and activities':'Turlar ve deneyimler',
                    'scope'=>$en?'Destination catalog':'Destinasyon kataloğu','kind'=>'link','tool'=>false,
                    'url'=>'https://www.getyourguide.com/'.($en?'':'tr-tr/').$gyg.'/?partner_id=5XYKUXC'];
            }
            if($en&&in_array($city,self::GOWITH,true))$link('gowithguide_tours','Türkiye · private tour catalog');
        };
        $transport=function()use($city,$en,$widget,$link){
            if($city==='duzce')$widget('localrent_akcakoca');
            if($city==='ankara')$widget('welcome_ankara');
            if($city==='istanbul'){
                $link('welcome_istanbul',$en?'Istanbul':'İstanbul');
                $link('radical_istanbul',$en?'Istanbul':'İstanbul');
            }
            if($city==='izmir')$link('gowithguide_izmir',$en?'Izmir':'İzmir');
            if($city==='turkiye'||in_array($city,self::LOCALRENT,true))
                $link('localrent_turkiye',$en?'Türkiye · choose your rental location':'Türkiye · kiralama konumunu seçin');
            $widget('kiwitaxi_turkiye');
            $widget('kiwi_turkiye');
        };
        $beach=function()use($city,$en,$widget,$link){
            if($city==='mugla')$widget('tiqets_977799');
            if($city==='turkiye'||in_array($city,self::BOAT,true))
                $link('teknevia_turkiye',$en?'Türkiye · choose the boat location':'Türkiye · tekne konumunu seçin');
        };
        if($city==='turkiye'){
            if($topic!=='home')return [];
            $widget('klook_istanbul');$widget('tiqets_1100843');$transport();$beach();if($en)$link('gowithguide_tours','Türkiye · private tour catalog');
        }elseif(in_array($topic,['places','events'],true)){
            $tours();
        }elseif($topic==='history'){$tours(true);}
        elseif($topic==='transport'){$transport();}
        elseif($topic==='beaches'){$beach();}
        elseif($topic==='holiday_planner'){$tours();$transport();$beach();}
        else return [];
        return array_slice($out,0,6);
    }
    public static function tool_url(string $id,string $lang): string {
        return add_query_arg(['tool'=>$id,'lang'=>$lang],home_url('/'.self::PATH.'/'));
    }
    private static function scope_ready(string $city,string $topic,string $lang): bool {
        if($city==='turkiye')return $topic==='home';
        if(!class_exists('HMT_Registry')||!is_array(HMT_Registry::province($city))||!HMT_Registry::province($city))return false;
        return function_exists('hmt_search_ready')&&hmt_search_ready($city,$topic,$lang);
    }

    /** HMT-owned image URLs only; remote images never load on consent-free cards. */
    public static function local_art_url(string $city,string $kind): string {
        if($city==='turkiye'||!class_exists('HMT_Registry')||!method_exists('HMT_Registry','card_url'))return '';
        $topic=in_array($kind,['activities','ticket'],true)?'places':($kind==='boat'?'beaches':'transport');
        $url=(string)HMT_Registry::card_url($city,$topic);
        if($url==='')return '';
        $p=wp_parse_url($url);$home=wp_parse_url(home_url('/'));
        if(!is_array($p)||!is_array($home)||($p['scheme']??'')!=='https'||($p['host']??'')!==($home['host']??'')||isset($p['user'])||isset($p['pass'])||isset($p['port']))return '';
        $path=(string)($p['path']??'');
        if(!str_starts_with($path,'/wp-content/')||!preg_match('~\.(?:webp|jpg|jpeg|png|avif)$~iD',$path))return '';
        return $url;
    }
    private static function art(string $city,string $kind): string {
        $url=self::local_art_url($city,$kind);
        if($url)return '<div class="hmt-travel131-art"><img loading="lazy" decoding="async" src="'.esc_url($url).'" alt=""></div>';
        // Local decorative illustration: never represents a provider's actual vehicle or inventory.
        $icon=['flight'=>'<path d="M22 52L108 76 169 63 206 67 139 89 179 111 161 114 105 97 66 109 50 107 80 87 23 65Z" fill="#fff8e8" stroke="#d1ae6a" stroke-width="2"/>',
          'transfer'=>'<path d="M46 87L63 63H145L168 87V107H46Z" fill="#fff8e8" stroke="#d1ae6a" stroke-width="2"/><path d="M66 65L57 85H149L137 65Z" fill="#a3263a"/><circle cx="68" cy="109" r="10" fill="#d1ae6a"/><circle cx="146" cy="109" r="10" fill="#d1ae6a"/>',
          'car'=>'<path d="M36 92L59 67H145L170 92V110H36Z" fill="#fff8e8" stroke="#d1ae6a" stroke-width="2"/><path d="M65 69L52 91H153L138 69Z" fill="#a3263a"/><circle cx="64" cy="111" r="11" fill="#d1ae6a"/><circle cx="144" cy="111" r="11" fill="#d1ae6a"/>',
          'boat'=>'<path d="M39 96H183L158 117H61Z" fill="#fff8e8"/><path d="M108 30V94H45Z" fill="#d1ae6a"/><path d="M114 44V94H170Z" fill="#fff8e8"/><path d="M29 125Q48 117 67 125T105 125T143 125T181 125" stroke="#d1ae6a" stroke-width="3" fill="none"/>',
          'ticket'=>'<path d="M53 111V63Q53 35 82 35H138Q167 35 167 63V111Z" fill="#fff8e8"/><path d="M85 111V72Q85 46 110 46T135 72V111Z" fill="#a3263a"/><path d="M43 111H177" stroke="#d1ae6a" stroke-width="5"/>',
          'activities'=>'<path d="M33 116L68 72 91 91 130 39 193 116Z" fill="#fff8e8"/><circle cx="169" cy="44" r="17" fill="#d1ae6a"/><path d="M20 119H210" stroke="#d1ae6a" stroke-width="3"/>' ][$kind]??'<path d="M32 116L78 63 109 93 150 44 196 116Z" fill="#fff8e8"/><circle cx="172" cy="34" r="14" fill="#d1ae6a"/>';
        return '<div class="hmt-travel131-art hmt-travel131-illustration"><svg viewBox="0 0 220 144" role="presentation" aria-hidden="true"><rect width="220" height="144" rx="12" fill="#842032"/><path d="M0 18H220M0 126H220M20 0V144M200 0V144" stroke="#d1ae6a" opacity=".24"/><path d="M8 8L32 32 8 56M212 8L188 32 212 56" stroke="#d1ae6a" fill="none" opacity=".55"/>'.$icon.'</svg></div>';
    }
    public static function fallback_link(string $id,string $lang): ?array {
        $en=$lang==='en';$r=self::tool_row($id);if(!$r)return null;
        $records=self::records();
        $map=['klook_istanbul'=>'klook_istanbul','tiqets_1100843'=>'tiqets_istanbul','localrent_akcakoca'=>'localrent_turkiye','kiwitaxi_turkiye'=>'kiwitaxi_turkiye','welcome_ankara'=>'kiwitaxi_turkiye'];
        if(isset($map[$id])&&($x=$records[$map[$id]]??null)&&$x['status']==='ready'){
            $label=$en?'View options on '.$x['brand']:$x['brand'].' seçeneklerini incele';
            if($id==='tiqets_1100843')$label=$en?'Browse Istanbul tickets on Tiqets':'Tiqets İstanbul biletlerini incele';
            if($id==='localrent_akcakoca')$label=$en?'Choose Akçakoca on Localrent':'Localrent’te Akçakoca’yı seç';
            if($id==='welcome_ankara')$label=$en?'Alternative: search transfers on Kiwitaxi':'Alternatif: Kiwitaxi transfer ara';
            return ['url'=>$x['url'],'label'=>$label];
        }
        if(in_array($r['brand'],['Klook','Tiqets'],true)){
            $gyg=($en?self::GYG_EN:self::GYG_TR)[$r['province']]??'';
            $url=$gyg?'https://www.getyourguide.com/'.($en?'':'tr-tr/').$gyg.'/?partner_id=5XYKUXC':($records['getyourguide_legacy']['url']??'');
            if($url)return ['url'=>$url,'label'=>$gyg?($en?'Alternative: destination tours on GetYourGuide':'Alternatif: GetYourGuide destinasyon turları'):($en?'Alternative: Türkiye tours on GetYourGuide':'Alternatif: GetYourGuide Türkiye turları')];
        }
        return null;
    }
    public static function kiwi_deep(string $from,string $to='anywhere',string $departure=''): string {
        if(!preg_match('/^[A-Z]{3}$/D',$from)||($to!=='anywhere'&&!preg_match('/^[A-Z]{3}$/D',$to)))return '';
        if($departure!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$departure)||!checkdate((int)substr($departure,5,2),(int)substr($departure,8,2),(int)substr($departure,0,4))))return '';
        $query=['from'=>$from,'to'=>$to];if($departure!=='')$query['departure']=$departure;
        return 'https://www.kiwi.com/deep?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    }
    private static function flight_form(string $lang): string {
        $en=$lang==='en';$airports=['IST'=>'İstanbul (IST)','SAW'=>'İstanbul Sabiha Gökçen (SAW)','ESB'=>'Ankara (ESB)','AYT'=>'Antalya (AYT)','ADB'=>'İzmir (ADB)','BJV'=>'Bodrum (BJV)','DLM'=>'Dalaman (DLM)','TZX'=>'Trabzon (TZX)','ASR'=>'Kayseri (ASR)','GZT'=>'Gaziantep (GZT)','VAN'=>'Van (VAN)','ONQ'=>'Zonguldak (ONQ)'];
        $opt='';foreach($airports as $k=>$label)$opt.='<option value="'.esc_attr($k).'">'.esc_html($label).'</option>';
        $default=self::kiwi_deep('IST','anywhere');
        $dest=$opt;foreach(['BER'=>'Berlin','FRA'=>'Frankfurt','CDG'=>'Paris','LHR'=>'London','AMS'=>'Amsterdam','FCO'=>'Rome','VIE'=>'Vienna','ATH'=>'Athens','DXB'=>'Dubai','JFK'=>'New York','BCN'=>'Barcelona','MAD'=>'Madrid'] as $k=>$label)$dest.='<option value="'.esc_attr($k).'">'.esc_html($label).'</option>';
        return '<form class="hmt-travel131-flight-form" data-hmt-native-flight="1" action="https://c111.travelpayouts.com/click" method="get" rel="sponsored nofollow"><input type="hidden" name="shmarker" value="810361.hmt"><input type="hidden" name="promo_id" value="3791"><input type="hidden" name="source_type" value="customlink"><input type="hidden" name="type" value="click"><input type="hidden" name="custom_url" value="'.esc_attr($default).'"><label>'.esc_html($en?'From':'Kalkış').'<select data-hmt-from>'.$opt.'</select></label><label>'.esc_html($en?'Destination (IATA code, optional)':'Varış (havalimanı kodu, isteğe bağlı)').'<input type="text" data-hmt-to list="hmt-native-dest-'.esc_attr($lang).'" maxlength="3" pattern="[A-Za-z]{3}" placeholder="'.esc_attr($en?'e.g. BER / anywhere':'Örn. BER / her yer').'"><datalist id="hmt-native-dest-'.esc_attr($lang).'">'.$dest.'</datalist></label><label>'.esc_html($en?'Departure date (optional)':'Gidiş tarihi (isteğe bağlı)').'<input type="date" data-hmt-date></label><button type="submit">'.esc_html($en?'Search flights on Kiwi.com':'Kiwi.com’da uçuş ara').' ↗</button></form>';
    }
    private static function fallback_card(array $r,string $lang,string $city): string {
        $en=$lang==='en';$row=self::tool_row($r['id']);if(!$row)return '';
        $scope=$row['province']==='turkiye'?$city:$row['province'];
        $art=self::art($scope,$r['kind']);
        $link=self::fallback_link($r['id'],$lang);
        if($r['id']==='kiwi_turkiye')$action=self::flight_form($lang);
        elseif($link)$action='<a class="hmt-travel131-cta" href="'.esc_url($link['url']).'" rel="sponsored nofollow noopener">'.esc_html($link['label']).' ↗</a>';
        else $action='';
        $desc=$r['id']==='kiwi_turkiye'?($en?'Choose your departure and destination to open the provider search.':'Kalkış ve varış seçerek sağlayıcının uçuş aramasını açın.'):($en?'See current options and prices on the provider website.':'Güncel seçenekleri ve fiyatları sağlayıcının sitesinde inceleyin.');
        return '<div class="hmt-travel131-fallback">'.$art.'<div class="hmt-travel131-copy"><strong>'.esc_html($r['title']).'</strong><p>'.esc_html($desc).'</p>'.$action.'</div></div>';
    }
    private static function widget_markup(array $r,string $lang,string $u,string $city,bool $auth=false): string {
        $en=$lang==='en';
        $endpoint=add_query_arg(['inline'=>'1'],$u);
        $state=$auth?' data-state="account"':' data-hmt-inline-tool="1" data-endpoint="'.esc_url($endpoint).'" data-loading="'.esc_attr($en?'Loading partner tool…':'Canlı seçenekler yükleniyor…').'" data-failed="'.esc_attr($en?'You can still browse the options above.':'Yukarıdaki seçenekleri inceleyebilirsiniz.').'" data-slow="'.esc_attr($en?'Live tool is taking longer.':'Canlı araç yükleniyor.').'"';
        $base='<article class="hmt-travel128-widget" data-brand="'.esc_attr(strtolower(preg_replace('/[^a-z0-9]+/i','-',$r['brand']))).'"'.$state.'><div class="hmt-travel128-widget-head"><div><small>'.esc_html($r['brand'].' · '.$r['scope']).'</small><h3>'.esc_html($r['title']).'</h3></div></div>'.self::fallback_card($r,$lang,$city);
        if($auth)return $base.'</article>';
        return $base.'<div class="hmt-travel128-slot"></div><div class="hmt-travel128-consent"><p>'.esc_html($en?'Show live offers here (provider cookies may be used).':'Canlı teklifleri burada göster (sağlayıcı çerezleri kullanılabilir).').'</p><button type="button" data-hmt-specific-load>'.esc_html($en?'Show live offers':'Canlı teklifleri göster').'</button></div><p role="status" class="hmt-travel128-status"></p></article>';
    }
    public static function context_markup(string $city,string $topic,string $lang): string {
        if(!self::enabled()||is_admin()||is_preview()||!self::scope_ready($city,$topic,$lang))return '';
        $key=$city.'|'.$topic.'|'.$lang;
        if(isset(self::$rendered[$key]))return '';
        $rows=self::entries($city,$topic,$lang);
        if(!$rows)return '';
        self::$rendered[$key]=true;$en=$lang==='en';$cards='';$widgets='';$count=0;
        $auth=is_user_logged_in()||HMT_Affiliate_Registry_125::preview_has_auth_cookie($_COOKIE);
        $icons=['activities'=>'✦','ticket'=>'◇','car'=>'↔','transfer'=>'↗','flight'=>'✈','link'=>'✦'];
        foreach($rows as $r){
            $u=$r['tool']?self::tool_url($r['id'],$lang):$r['url'];
            if($r['tool']){
                $widgets.=self::widget_markup($r,$lang,$u,$city,$auth);
                continue;
            }
            $label=$r['tool']?($en?'Open in private window':'Gizli pencerede aç'):($en?'View options':'Seçenekleri incele');
            $count++;
            $kind=$r['brand']==='Teknevia'?'boat':($r['brand']==='Localrent'?'car':($topic==='transport'?'transfer':'activities'));
            $cards.='<article class="hmt-travel127-card">'.self::art($city,$kind).'<span class="hmt-travel127-mark" aria-hidden="true">'.esc_html($icons[$r['kind']]??'✦').'</span><small>'.esc_html($r['brand']).'</small><h3>'.esc_html($r['title']).'</h3><p>'.esc_html($r['scope']).'</p><a rel="sponsored nofollow noopener" href="'.esc_url($u).'">'.esc_html($label).' <span aria-hidden="true">↗</span></a></article>';
        }
        $css='<style>.hmt-travel127{position:relative;isolation:isolate;margin:clamp(26px,5vw,58px) auto;padding:clamp(18px,4vw,46px);max-width:1180px;background:#fff8f4;border:1px solid #d6bd8c;border-radius:26px;overflow:hidden;color:#542029}.hmt-travel127:before{content:"✷";position:absolute;z-index:-1;right:-25px;top:-105px;font-size:320px;line-height:1;color:#e7d7b7;opacity:.36;pointer-events:none}.hmt-travel127-head{text-align:center;max-width:740px;margin:0 auto 24px}.hmt-travel127-kicker{font-size:.75rem;letter-spacing:.12em;font-weight:700;color:#815923}.hmt-travel127 h2{margin:8px 0;color:#842032;font-size:clamp(25px,3vw,41px);line-height:1.15}.hmt-travel127-head p,.hmt-travel127-disclosure{color:#624d49;line-height:1.55}.hmt-travel127-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.hmt-travel127-card{position:relative;min-width:0;display:flex;flex-direction:column;align-items:flex-start;padding:22px 20px;border:1px solid #e2cfa9;border-radius:15px;background:linear-gradient(135deg,#fff,#fff9ef);box-shadow:0 8px 20px #5523290a}.hmt-travel127-mark{position:absolute;right:16px;top:9px;color:#c7a46c;font-size:37px}.hmt-travel127-card small{font-size:.77rem;color:#835e25;font-weight:700;letter-spacing:.05em}.hmt-travel127-card h3{margin:10px 30px 8px 0;color:#842032;font-size:1.15rem;line-height:1.25}.hmt-travel127-card p{margin:0 0 18px;color:#66514b;font-size:.92rem;line-height:1.4}.hmt-travel127-card a{display:flex;justify-content:space-between;gap:9px;width:100%;box-sizing:border-box;margin-top:auto;padding:12px 14px;color:#fff!important;background:#a3263a;border-radius:9px;font-weight:700;text-decoration:none!important;line-height:1.3}.hmt-travel127-card a:hover{background:#842032}.hmt-travel127-card a:focus-visible{outline:3px solid #c7a46c;outline-offset:3px}.hmt-travel127-disclosure{font-size:.82rem;text-align:center;margin:20px auto 0;max-width:850px}section.hmt-travel127 .hmt-travel127-grid>.hmt-travel127-card{display:flex!important;flex-direction:column!important;align-items:stretch!important;min-height:0!important}section.hmt-travel127 .hmt-travel127-grid>.hmt-travel127-card>a{display:flex!important;width:100%!important;align-items:center!important;justify-content:space-between!important;margin-top:auto!important;box-sizing:border-box!important;white-space:normal!important}section.hmt-travel127 .hmt-travel127-grid[data-count="1"]{grid-template-columns:minmax(0,520px);justify-content:center}section.hmt-travel127 .hmt-travel127-grid[data-count="2"]{grid-template-columns:repeat(2,minmax(0,1fr))}@media(min-width:1001px){section.hmt-travel127 .hmt-travel127-grid[data-count="4"]{grid-template-columns:repeat(4,minmax(0,1fr))}section.hmt-travel127 .hmt-travel127-grid[data-count="5"]{grid-template-columns:repeat(6,minmax(0,1fr))}section.hmt-travel127 .hmt-travel127-grid[data-count="5"]>.hmt-travel127-card{grid-column:span 2}section.hmt-travel127 .hmt-travel127-grid[data-count="5"]>.hmt-travel127-card:nth-child(4){grid-column:2/span 2}}@media(max-width:1000px){section.hmt-travel127 .hmt-travel127-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:540px){section.hmt-travel127 .hmt-travel127-grid[data-count]{grid-template-columns:1fr}.hmt-travel127{border-radius:16px}}.hmt-travel128-widgets{display:grid;gap:20px;margin:18px 0 22px}.hmt-travel128-widget{border:1px solid #e2cfa9;background:white;border-radius:17px;padding:clamp(13px,2vw,24px);min-width:0;overflow:hidden;box-shadow:0 8px 20px #5523290a}.hmt-travel128-widget-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 12px}.hmt-travel128-widget-head small{color:#815923;font-weight:700;font-size:.82rem}.hmt-travel128-widget-head h3{color:#842032;margin:4px 0;font-size:clamp(19px,2vw,26px)}.hmt-travel128-alt{color:#842032!important;text-decoration:none!important;font-size:.86rem;font-weight:700}.hmt-travel128-slot{max-width:100%;min-width:0;overflow:auto}.hmt-travel128-slot iframe{max-width:100%!important;border:0}.hmt-travel128-consent{border:1px dashed #d6bd8c;background:#fff8f4;padding:18px;border-radius:12px;text-align:center}.hmt-travel128-consent p{margin:0 0 10px;font-size:.87rem;color:#624d49}.hmt-travel128-consent button{background:#a3263a;color:white;border:none;padding:12px 18px;font:inherit;font-weight:700;border-radius:8px;cursor:pointer}.hmt-travel128-status{font-size:.88rem;color:#624d49;margin:6px 0 0}.hmt-travel128-widget[data-state="loading"] .hmt-travel128-consent,.hmt-travel128-widget[data-state="loaded"] .hmt-travel128-consent{display:none}.hmt-travel128-widget[data-state="loading"] .hmt-travel128-slot{min-height:90px}section.hmt-travel127{padding:clamp(14px,2.2vw,30px)!important;border-radius:22px!important;background:linear-gradient(140deg,#fffdf9,#fff8f4 55%,#f6ecdc)!important}section.hmt-travel127 .hmt-travel127-head{margin:0 auto 20px!important;padding:4px 12px!important}section.hmt-travel127 .hmt-travel127-head p{margin:8px auto 0!important}section.hmt-travel127 .hmt-travel128-widgets{display:grid!important;gap:19px!important;margin:18px auto 20px!important;align-items:start!important}section.hmt-travel127 article.hmt-travel128-widget{display:block!important;width:100%!important;box-sizing:border-box!important;margin:0 auto!important;padding:0!important;min-height:0!important;max-width:940px!important;overflow:visible!important;border:1px solid #b99a63!important;border-radius:15px!important;background:#fff8f4!important;box-shadow:0 8px 24px #84203212!important}section.hmt-travel127 article.hmt-travel128-widget[data-brand="klook"]{max-width:660px!important;background:#fff!important}section.hmt-travel127 article.hmt-travel128-widget[data-brand="tiqets"]{max-width:820px!important;background:#fff!important}section.hmt-travel127 article.hmt-travel128-widget[data-brand="welcome-pickups"]{max-width:440px!important;background:#fff!important}section.hmt-travel127 .hmt-travel128-widget-head{position:relative;display:flex!important;align-items:center!important;justify-content:space-between!important;flex-wrap:wrap!important;gap:6px 12px!important;min-height:0!important;margin:0!important;padding:9px 16px!important;box-sizing:border-box!important;border-bottom:1px solid #d5b77b!important;border-radius:14px 14px 0 0!important;background:linear-gradient(105deg,#842032 0%,#a3263a 65%,#842032)!important;color:white!important}section.hmt-travel127 .hmt-travel128-widget-head:after{content:"✦ ✧";position:absolute;right:18px;top:8px;font-size:23px;color:#e5c688;opacity:.75;pointer-events:none}section.hmt-travel127 .hmt-travel128-widget-head>div{min-width:0;padding-right:45px}section.hmt-travel127 .hmt-travel128-widget-head small{display:block!important;color:#f3dbaa!important;font-size:.72rem!important;line-height:1.15!important;font-weight:700!important;margin:0!important}section.hmt-travel127 .hmt-travel128-widget-head h3{color:#fff!important;font-size:clamp(15px,1.5vw,22px)!important;line-height:1.25!important;margin:3px 0 0!important;padding:0!important}section.hmt-travel127 .hmt-travel128-widget-head .hmt-travel128-alt{position:relative;z-index:1;color:#fff!important;background:#ffffff19!important;border:1px solid #e5c68899!important;border-radius:6px!important;padding:5px 9px!important;font-size:.72rem!important;line-height:1.2!important;margin-right:48px!important}section.hmt-travel127 .hmt-travel128-widget[data-state="loaded"] .hmt-travel128-alt{display:none!important}section.hmt-travel127 .hmt-travel128-slot{display:flow-root!important;width:100%!important;max-width:100%!important;min-width:0!important;min-height:0!important;box-sizing:border-box!important;margin:0!important;padding:0!important;overflow:visible!important;line-height:normal!important}section.hmt-travel127 .hmt-travel128-slot> :not(script):not(style){max-width:100%!important;box-sizing:border-box!important;margin-inline:auto!important}section.hmt-travel127 .hmt-travel128-slot iframe{max-width:100%!important;margin:0 auto!important;padding:0!important;border:0!important}section.hmt-travel127 .hmt-travel128-consent{margin:12px!important;padding:13px!important;border-radius:10px!important}section.hmt-travel127 .hmt-travel128-status{margin:0!important;padding:6px 14px!important;font-size:.8rem!important}section.hmt-travel127 .hmt-travel128-status:empty{display:none!important;padding:0!important}section.hmt-travel127 .hmt-travel128-widget[data-state="waiting"] .hmt-travel128-consent{display:none!important}section.hmt-travel127 .hmt-travel128-widget[data-state="loading"] .hmt-travel128-slot{min-height:35px!important}section.hmt-travel127 .hmt-travel127-grid{max-width:940px;margin:18px auto!important}section.hmt-travel127 .hmt-travel127-grid>.hmt-travel127-card{border:1px solid #c5a66b!important;background:linear-gradient(135deg,#fffdf8,#f6ead4)!important;box-shadow:0 7px 21px #8420320e!important;overflow:hidden;min-height:0!important;padding:17px!important}section.hmt-travel127 .hmt-travel127-card:before{content:"✧";position:absolute;color:#b99a63;opacity:.14;font-size:145px;right:-16px;top:-52px;pointer-events:none}section.hmt-travel127 .hmt-travel127-disclosure{margin:15px auto 0!important}@media(max-width:540px){section.hmt-travel127{padding:10px!important}section.hmt-travel127 .hmt-travel128-widget-head{padding:8px 10px!important}section.hmt-travel127 .hmt-travel128-widget-head:after{font-size:18px;right:8px}section.hmt-travel127 .hmt-travel128-widget-head>div{padding-right:36px}section.hmt-travel127 .hmt-travel128-widget-head .hmt-travel128-alt{margin-right:32px!important}}section.hmt-travel127 .hmt-travel131-fallback{display:grid;grid-template-columns:minmax(150px,29%) minmax(0,1fr);align-items:stretch;gap:0;background:#fff8f4;border-radius:0 0 14px 14px;overflow:hidden}section.hmt-travel127 .hmt-travel131-art{position:relative;min-height:105px;overflow:hidden;background:#842032;color:#e5c688}section.hmt-travel127 .hmt-travel131-art img,section.hmt-travel127 .hmt-travel131-art svg{display:block;width:100%;height:100%;object-fit:cover;min-height:105px;max-height:215px}section.hmt-travel127 .hmt-travel131-art svg{object-fit:cover}section.hmt-travel127 .hmt-travel131-copy{padding:14px 16px;min-width:0;display:flex;flex-direction:column;justify-content:center;gap:7px}section.hmt-travel127 .hmt-travel131-copy strong{color:#842032;font-size:1.03rem;line-height:1.2}section.hmt-travel127 .hmt-travel131-copy p{margin:0!important;font-size:.82rem;color:#624d49;line-height:1.35}section.hmt-travel127 .hmt-travel131-cta{display:inline-flex!important;align-self:flex-start;background:#a3263a;color:white!important;border-radius:7px;padding:9px 13px;margin:3px 0 0!important;font-size:.84rem;font-weight:700;text-decoration:none!important}section.hmt-travel127 .hmt-travel131-flight-form{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));align-items:end;gap:8px;margin:0!important}section.hmt-travel127 .hmt-travel131-flight-form label{font-size:.76rem;margin:0!important;min-width:0;color:#542029}section.hmt-travel127 .hmt-travel131-flight-form input,section.hmt-travel127 .hmt-travel131-flight-form select{width:100%!important;box-sizing:border-box!important;min-width:0;background:white;color:#542029;border:1px solid #d6bd8c;border-radius:6px;padding:7px;font:inherit;margin:3px 0 0!important}section.hmt-travel127 .hmt-travel131-flight-form button{grid-column:1/-1;min-height:36px;background:#a3263a;color:white;border:0;border-radius:7px;font:inherit;font-size:.87rem;font-weight:bold;padding:9px;cursor:pointer}section.hmt-travel127 .hmt-travel128-widget[data-state="loaded"] .hmt-travel131-fallback{display:none!important}section.hmt-travel127 .hmt-travel128-widget .hmt-travel128-consent{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:0!important;padding:6px 12px!important;border:0!important;border-top:1px solid #e0cba6!important;border-radius:0 0 13px 13px!important;background:transparent!important}section.hmt-travel127 .hmt-travel128-widget .hmt-travel128-consent p{font-size:.73rem!important;margin:0!important}section.hmt-travel127 .hmt-travel128-widget .hmt-travel128-consent button{background:transparent!important;color:#842032!important;border:1px solid #c5a66b!important;border-radius:6px!important;padding:5px 9px!important;font-size:.76rem!important}section.hmt-travel127 .hmt-travel128-widget[data-state="loaded"] .hmt-travel128-consent,section.hmt-travel127 .hmt-travel128-widget[data-state="loading"] .hmt-travel128-consent,section.hmt-travel127 .hmt-travel128-widget[data-state="waiting"] .hmt-travel128-consent{display:none!important}section.hmt-travel127 .hmt-travel128-widget[data-state="idle"] .hmt-travel128-slot:empty,section.hmt-travel127 .hmt-travel128-widget[data-state="account"] .hmt-travel128-slot:empty{display:none!important}section.hmt-travel127 .hmt-travel127-card>.hmt-travel131-art{width:100%;aspect-ratio:16/7;min-height:0;border-radius:10px;margin:0 0 12px}section.hmt-travel127 .hmt-travel127-card>.hmt-travel131-art img,section.hmt-travel127 .hmt-travel127-card>.hmt-travel131-art svg{height:100%;min-height:0;max-height:none}section.hmt-travel127 .hmt-travel127-card .hmt-travel127-mark{top:calc(16vw + 8px);display:none}@media(max-width:600px){section.hmt-travel127 .hmt-travel131-fallback{grid-template-columns:1fr}section.hmt-travel127 .hmt-travel131-art{min-height:0}section.hmt-travel127 .hmt-travel131-art img,section.hmt-travel127 .hmt-travel131-art svg{height:135px;min-height:0}section.hmt-travel127 .hmt-travel131-flight-form{grid-template-columns:1fr}}</style>';
        return $css.'<section class="hmt-travel127" data-hmt-travel127="'.esc_attr($city.'|'.$topic.'|'.$lang).'"><div class="hmt-travel127-head"><div class="hmt-travel127-kicker">'.esc_html($en?'TRAVEL SERVICES · PARTNER LINKS':'SEYAHAT HİZMETLERİ · ORTAKLIK BAĞLANTILARI').'</div><h2>'.esc_html($en?'Complete your journey':'Seyahatinizi Tamamlayın').'</h2><p>'.esc_html($en?'Discover relevant options from travel partners.':'Seyahatinize uygun seçenekleri seyahat ortaklarımızdan keşfedin.').'</p></div>'.($widgets?'<div class="hmt-travel128-widgets">'.$widgets.'</div>':'').($cards?'<div class="hmt-travel127-grid" data-count="'.$count.'">'.$cards.'</div>':'').'<p class="hmt-travel127-disclosure">'.esc_html($en?'We may receive a commission from bookings through partner links. Prices, availability, payment and booking conditions belong to the provider. Tools load with marketing consent or when you explicitly allow the individual tool.':'Ortaklık bağlantıları üzerinden gerçekleşen rezervasyonlardan komisyon kazanabiliriz. Fiyat, müsaitlik, ödeme ve rezervasyon koşulları hizmet sağlayıcısına aittir. Harici araçlar pazarlama çerezlerine izin verdiğinizde veya aracı ayrıca onayladığınızda yüklenir.').'</p></section>'.($widgets?self::inline_loader():'');
    }

    /** Same-origin authorization for each inline load. No partner request is made by PHP. */
    public static function inline_allowed(bool $auth,string $method,string $origin,string $expected,string $mode,bool $marketing): bool {
        if($auth||$method!=='POST'||$origin===''||$origin!==$expected)return false;
        return $mode==='specific'||($mode==='marketing'&&$marketing);
    }
    /** Existing, provider-generated appearance controls only. Tracking and destination stay intact. */
    public static function styled_url(array $r): string {
        $u=$r['url'];
        $colors=[];
        if($r['id']==='kiwi_turkiye'){
            $u=str_replace('show_hotels=true','show_hotels=false',$u);
            $colors=['color_button'=>'#A3263A','color_button_text'=>'#FFFFFF','border_radius'=>'8'];
        }elseif($r['id']==='kiwitaxi_turkiye'){
            $colors=['bg_color'=>'#FFF8F4','button_color'=>'#A3263A','button_font_color'=>'#FFFFFF','button_hover_color'=>'#842032',
                'border_color'=>'#C5A66B','input_font_color'=>'#542029','input_bg_color'=>'#FFFFFF','input_label_color'=>'#796561',
                'icon_bg_color'=>'#FFF8F4','icon_arrow_color'=>'#842032','icon_bg_color_mobile'=>'#A3263A','icon_arrow_color_mobile'=>'#FFFFFF',
                'autocomplete_font_color'=>'#542029','autocomplete_bg_color'=>'#FFFFFF','autocomplete_font_color_active'=>'#FFFFFF',
                'autocomplete_bg_color_active'=>'#A3263A','loader_color'=>'#C5A66B','empty_color'=>'#542029','info_bg_color'=>'#F3E7CF',
                'info_icon_color'=>'#842032','info_caption_color'=>'#542029','class_background'=>'#FFF8F4','class_font_color'=>'#542029',
                'class_header_color'=>'#842032','class_button_background'=>'#A3263A','class_button_font_color'=>'#FFFFFF',
                'class_button_background_hover'=>'#842032','class_comment_background'=>'#EEE2CD','class_comment_font'=>'#796561',
                'transfer_background'=>'#FFF8F4','transfer_background_hover'=>'#F3E7CF','transfer_font_color'=>'#542029'];
        }
        foreach($colors as $k=>$v){
            $pattern='~([?&])'.preg_quote($k,'~').'=[^&]*~';
            $u=preg_replace_callback($pattern,static fn($m)=>$m[1].$k.'='.rawurlencode($v),$u,1)??$u;
        }
        return $u;
    }
    public static function inline_payload(string $id,bool $allowed): array {
        $r=$allowed?self::tool_row($id):null;
        if(!$r)return ['ok'=>false];
        return ['ok'=>true,'url'=>self::styled_url($r)];
    }
    private static function inline_response(): void {
        if(headers_sent())exit;
        nocache_headers();
        header('Cache-Control: private, no-store, no-cache, max-age=0, must-revalidate');
        header('Vary: Cookie',false);
        header('X-Robots-Tag: noindex, nofollow, noarchive',true);
        header('Content-Type: application/json; charset=UTF-8',true);
        header('X-Content-Type-Options: nosniff',true);
        $auth=is_user_logged_in()||HMT_Affiliate_Registry_125::preview_has_auth_cookie($_COOKIE);
        $parts=wp_parse_url(home_url('/'));
        $expected=is_array($parts)&&isset($parts['scheme'],$parts['host'])?$parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:''):'';
        $origin=(string)($_SERVER['HTTP_ORIGIN']??'');
        $mode=isset($_POST['hmt_inline_consent'])&&is_string($_POST['hmt_inline_consent'])?wp_unslash($_POST['hmt_inline_consent']):'';
        $marketing=($_COOKIE['cmplz_marketing']??'')==='allow'&&function_exists('cmplz_has_consent')&&cmplz_has_consent('marketing');
        $id=isset($_GET['tool'])&&is_string($_GET['tool'])?wp_unslash($_GET['tool']):'';
        $data=self::inline_payload($id,self::enabled()&&self::inline_allowed($auth,(string)($_SERVER['REQUEST_METHOD']??''),$origin,$expected,$mode,$marketing));
        status_header($data['ok']?200:403);echo wp_json_encode($data,JSON_UNESCAPED_SLASHES);exit;
    }
    private static function inline_loader(): string {
        return <<<'HMT_INLINE_JS'
<script class="cmplz-native" data-cfasync="false">
(function(){
"use strict";
if(window.hmtTravel128Started){if(typeof window.hmtTravel128Scan==='function')window.hmtTravel128Scan();return;}
window.hmtTravel128Started=true;
const nodes=new Set();let observer=null;
const allowed=()=>document.cookie.split(";").some(v=>v.trim()==="cmplz_marketing=allow");
function reset(el){
 const slot=el.querySelector(".hmt-travel128-slot");
 if(slot)slot.replaceChildren();
 el.dataset.state="idle";el.dataset.mode="";el.dataset.request="";
 const p=el.querySelector(".hmt-travel128-status");if(p)p.textContent="";
}
function hasVisibleWidget(slot){
 const real=n=>{if(!n||["SCRIPT","STYLE","LINK","META","NOSCRIPT"].includes(n.tagName))return false;const b=n.getBoundingClientRect();return b.width>=30&&b.height>=20;};
 const child=[...slot.children].some(n=>!["SCRIPT","STYLE","LINK","META","NOSCRIPT"].includes(n.tagName));
 return [...slot.children].some(real)||[...slot.querySelectorAll("iframe,form,a,img,div")].some(real)||(child&&slot.scrollHeight>45);
}
function load(el,mode){
 if(["loaded","loading","waiting"].includes(el.dataset.state)||(mode==="marketing"&&(!allowed()||el.dataset.state==="error")))return;
 const slot=el.querySelector(".hmt-travel128-slot"),p=el.querySelector(".hmt-travel128-status");
 if(!slot||!p)return;
 if(el.dataset.state==="error"&&mode==="specific")slot.replaceChildren();
 const ticket=String(Date.now())+"-"+Math.random();el.dataset.request=ticket;el.dataset.state="loading";el.dataset.mode=mode;p.textContent=el.dataset.loading;
 const endpoint=new URL(el.dataset.endpoint,location.origin);
 if(endpoint.origin!==location.origin){reset(el);return;}
 let watch=null,interval=0;
 const cleanup=()=>{if(watch)watch.disconnect();if(interval)clearInterval(interval);};
 const mark=()=>{if(el.dataset.request!==ticket){cleanup();return false;}if(!hasVisibleWidget(slot))return false;cleanup();el.dataset.state="loaded";p.textContent="";return true;};
 const fail=()=>{if(el.dataset.request!==ticket){cleanup();return;}if(mark())return;cleanup();el.dataset.state="error";p.textContent=el.dataset.failed;};
 fetch(endpoint.href,{method:"POST",credentials:"same-origin",cache:"no-store",headers:{"Content-Type":"application/x-www-form-urlencoded;charset=UTF-8"},body:new URLSearchParams({hmt_inline_consent:mode})})
 .then(r=>{if(!r.ok)throw new Error("blocked");return r.json();})
 .then(d=>{
   if(el.dataset.request!==ticket)return;
   if(mode==="marketing"&&!allowed()){reset(el);return;}
   if(!d.ok||typeof d.url!=="string")throw new Error("invalid");
   const u=new URL(d.url);
   if(u.protocol!=="https:"||u.hostname!==["tpwgt","com"].join(".")||u.pathname!=="/content"||u.searchParams.get("shmarker")!=="810361"||u.searchParams.get("trs")!=="605422")throw new Error("invalid");
   const script=document.createElement("script");script.async=true;script.charset="utf-8";script.src=u.href;
   script.setAttribute("data-cfasync","false");script.onerror=fail;script.onload=()=>mark();
   watch=new MutationObserver(()=>mark());watch.observe(slot,{childList:true,subtree:true,attributes:true});
   const began=Date.now();
   interval=setInterval(()=>{
     if(el.dataset.request!==ticket){cleanup();return;}
     if(mark())return;
     const ms=Date.now()-began;
     if(ms>18000&&el.dataset.state==="loading"){el.dataset.state="waiting";p.textContent=el.dataset.slow;}
     if(ms>60000){fail();}
   },350);
   slot.appendChild(script);
 }).catch(fail);
}
function scan(){
 document.querySelectorAll("[data-hmt-native-flight]").forEach(f=>{
   if(f.dataset.hmtBound==="1")return;f.dataset.hmtBound="1";
   f.addEventListener("submit",e=>{
     const from=f.querySelector("[data-hmt-from]").value.toUpperCase(),to=(f.querySelector("[data-hmt-to]").value.trim().toUpperCase()||"anywhere"),date=f.querySelector("[data-hmt-date]").value;
     if(!/^[A-Z]{3}$/.test(from)||(to!=="anywhere"&&!/^[A-Z]{3}$/.test(to))){e.preventDefault();return;}
     const url=new URL("https://www.kiwi.com/deep");url.searchParams.set("from",from);url.searchParams.set("to",to);if(date)url.searchParams.set("departure",date);
     f.querySelector('input[name="custom_url"]').value=url.href;
   });
 });
 document.querySelectorAll("[data-hmt-inline-tool]").forEach(el=>{
   if(nodes.has(el))return;nodes.add(el);
   const b=el.querySelector("[data-hmt-specific-load]");
   if(b)b.addEventListener("click",()=>load(el,"specific"));
   if(observer)observer.observe(el);else if(allowed())load(el,"marketing");
 });
}
if("IntersectionObserver" in window){
 observer=new IntersectionObserver(items=>{
   items.forEach(i=>{i.target.dataset.visible=i.isIntersecting?"1":"0";if(i.isIntersecting&&allowed())load(i.target,"marketing");});
 },{rootMargin:"180px 0px"});
}
function consentChanged(){
 if(!allowed()){
   let revoked=false;
   nodes.forEach(el=>{if(el.dataset.mode==="marketing"&&["loaded","loading","waiting"].includes(el.dataset.state)){reset(el);revoked=true;}});
   if(revoked)location.reload();
 }else nodes.forEach(el=>{if(!observer||el.dataset.visible==="1")load(el,"marketing");});
}
function start(){scan();consentChanged();}
window.hmtTravel128Scan=start;
document.addEventListener("cmplz_status_change",()=>setTimeout(consentChanged,30));
document.addEventListener("cmplz_enable_category",()=>setTimeout(consentChanged,30));
document.addEventListener("cmplz_cookie_warning_loaded",()=>setTimeout(consentChanged,30));
document.addEventListener("cmplz_revoke",()=>{let had=false;nodes.forEach(el=>{if(["loaded","loading","waiting"].includes(el.dataset.state)){reset(el);had=true;}});if(had)location.reload();});
window.addEventListener("pageshow",start);
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start);else start();
})();
</script>
HMT_INLINE_JS;
    }
    private static function request_path(): bool {
        $actual=(string)wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        $target=(string)wp_parse_url(home_url('/'.self::PATH.'/'),PHP_URL_PATH);
        return $actual!==''&&$target!==''&&rtrim($actual,'/')===rtrim($target,'/');
    }
    public static function public_document(array $r,string $lang,bool $load,bool $auth): string {
        $en=$lang==='en';$title=self::title_for_widget($r,$lang);
        $scope=$r['province']==='turkiye'?($en?'General travel search':'Türkiye geneli'):$r['destination'];
        $body='<p>'.esc_html($en?'This is an external travel service. Hello My Türkiye may receive a commission. Bookings and payments are handled by the provider.':'Bu bir harici seyahat hizmetidir. Hello My Türkiye komisyon kazanabilir. Rezervasyon ve ödeme sağlayıcı tarafından yapılır.').'</p>';
        if($auth){
            $body.='<p>'.esc_html($en?'For your account security, open this address in a private browser window to use the external tool.':'Hesap güvenliğiniz için harici aracı kullanmak üzere bu adresi gizli tarayıcı penceresinde açın.').'</p>';
        }elseif($load){
            $url=self::styled_url($r);
            $body.='<div class="widget"><script async data-cfasync="false" src="'.esc_url($url,['https']).'" charset="utf-8"></script><p>'.esc_html($en?'Availability and prices may change.':'Müsaitlik ve fiyatlar değişebilir.').'</p></div>';
        }else{
            $body.='<p>'.esc_html($en?'If you load the tool, the provider may use cookies or browser storage. You can leave without loading it.':'Aracı yüklerseniz sağlayıcı çerez veya tarayıcı depolaması kullanabilir. Yüklemeden ayrılabilirsiniz.').'</p><form method="post" action="'.esc_url(self::tool_url($r['id'],$lang)).'"><input type="hidden" name="hmt_travel_nonce" value="'.esc_attr(wp_create_nonce('hmt-travel127-'.$r['id'])).'"><button type="submit" name="hmt_travel_load" value="1">'.esc_html($en?'Allow and load external tool':'İzin ver ve harici aracı yükle').'</button></form>';
        }
        $fallback=['klook_istanbul'=>'klook_istanbul','tiqets_1100843'=>'tiqets_istanbul','localrent_akcakoca'=>'localrent_turkiye','kiwitaxi_turkiye'=>'kiwitaxi_turkiye'][$r['id']]??'';
        if($fallback&&($f=self::records()[$fallback]??null)&&$f['status']==='ready'){
            $body.='<p><a rel="sponsored nofollow noopener" href="'.esc_url($f['url']).'">'.esc_html($en?'Browse provider directly':'Sağlayıcının seçeneklerine doğrudan git').' ↗</a></p>';
        }
        return '<!doctype html><html lang="'.esc_attr($lang).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.esc_html($title.' · Hello My Türkiye').'</title><style>body{margin:0;background:#fff8f4;color:#542029;font:17px/1.6 Georgia,serif}header{background:#842032;color:white;padding:15px 6vw;font-weight:bold;letter-spacing:.05em}main{max-width:1100px;margin:35px auto;padding:24px}h1{color:#842032;line-height:1.2}small{color:#947033;font-weight:bold}.widget{background:white;padding:15px;border:1px solid #d6bd8c;border-radius:16px;margin:20px 0}a{color:#842032}button{padding:14px 23px;background:#a3263a;color:white;border:0;border-radius:8px;font:inherit;font-weight:bold;cursor:pointer}</style></head><body><header>HELLO MY TÜRKİYE · '.esc_html($en?'TRAVEL SERVICES':'SEYAHAT HİZMETLERİ').'</header><main><small>'.esc_html($r['brand'].' · '.$scope).'</small><h1>'.esc_html($title).'</h1>'.$body.'<p><a href="'.esc_url(home_url($en?'/en/':'/')).'">'.esc_html($en?'Back to Hello My Türkiye':'Hello My Türkiye’ye dön').'</a></p></main></body></html>';
    }
    public static function route(): void {
        if(!self::request_path())return;
        if(($_GET['inline']??'')==='1'){self::inline_response();return;}
        if(headers_sent())exit;
        nocache_headers();
        header('Cache-Control: private, no-store, no-cache, max-age=0, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow, noarchive',true);
        header('Referrer-Policy: origin',true);
        header('X-Frame-Options: DENY',true);
        header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'none'",true);
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()',true);
        header('Content-Type: text/html; charset=UTF-8',true);
        $id=isset($_GET['tool'])&&is_string($_GET['tool'])?wp_unslash($_GET['tool']):'';
        $lang=isset($_GET['lang'])&&$_GET['lang']==='en'?'en':'tr';
        $r=self::enabled()?self::tool_row($id):null;
        if(!$r){status_header(404);echo '<!doctype html><meta charset="utf-8"><h1>Travel tool unavailable</h1>';exit;}
        $auth=is_user_logged_in()||HMT_Affiliate_Registry_125::preview_has_auth_cookie($_COOKIE);
        $nonce=isset($_POST['hmt_travel_nonce'])&&is_string($_POST['hmt_travel_nonce'])?wp_unslash($_POST['hmt_travel_nonce']):'';
        $load=!$auth&&($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_POST['hmt_travel_load']??'')==='1'&&wp_verify_nonce($nonce,'hmt-travel127-'.$id);
        status_header(200);echo self::public_document($r,$lang,(bool)$load,$auth);exit;
    }
    public static function admin_controls(): void {
        if(!current_user_can('manage_options'))return;
        echo '<hr><h2>Seyahat hizmetleri · canlı yerleşim</h2><p>'.(self::enabled()?'AKTİF':'KAPALI').' · Ortak il/konu kartları; harici araç yalnızca onayla açılır. Konaklama ve bekleyen ortaklar hariç.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_travel_toggle_127">';
        wp_nonce_field('hmt_travel_toggle_127');
        echo '<input type="hidden" name="enabled" value="'.(self::enabled()?'0':'1').'"><button class="button button-primary">'.(self::enabled()?'Yeni seyahat yerleşimini kapat':'Yeni seyahat yerleşimini aç').'</button></form>';
    }
    public static function toggle(): void {
        if(!current_user_can('manage_options'))wp_die('Yetkisiz',403);
        check_admin_referer('hmt_travel_toggle_127');
        $v=$_POST['enabled']??null;if(!in_array($v,['0','1'],true))wp_die('Geçersiz',400);
        update_option(self::OPTION,$v,false);
        wp_safe_redirect(admin_url('tools.php?page=hmt-affiliate-registry'));exit;
    }
    public static function boot(): void {
        add_action('template_redirect',[__CLASS__,'route'],0);
        add_action('admin_post_hmt_travel_toggle_127',[__CLASS__,'toggle']);
    }
}
HMT_Affiliate_Public_127::boot();
HMT_REGISTRY
printf '%s  %s\n' '01cfb797c3ff9c62099939c64654ef509363645ffe8ace4d271c7a672bc1ce0a' "$B/candidate-registry.php" | sha256sum -c -
"$P" -l "$B/candidate-registry.php";"$P" -l "$B/candidate-home.php"
cat > "$B/test.php" <<'HMT_TEST'
<?php
$mode=$argv[1]??'';
if($mode==='runtime'){
    $_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
    define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
    if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
}elseif(in_array($mode,['candidate','baseline','auth'],true)){
    define('ABSPATH',getcwd().'/');
    function add_action($h,$f,$priority=10){}
    function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function esc_html($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function esc_url($v,$protocols=[]){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function get_option($k,$default=false){return $default;}
    function home_url($p='/'){return 'https://hellomyturkiye.com'.$p;}
    function add_query_arg($a,$u){return $u.(str_contains($u,'?')?'&':'?').http_build_query($a);}
    function wp_parse_url($u,$part=-1){return parse_url($u,$part);}
    function is_user_logged_in(){return ($GLOBALS['test_mode']??'')==='auth';}
    function is_admin(){return false;}
    function is_preview(){return false;}
    function hmt_search_ready($c,$t,$l){return true;}
    class HMT_Registry{
        public static function province($c){return ['tr'=>$c,'en'=>$c];}
        public static function card_url($c,$t){return $c==='external'?'https://example.org/remote.webp':'https://hellomyturkiye.com/wp-content/uploads/test-location.webp';}
    }
    require getenv('B').'/'.($mode==='baseline'?'original-registry.php':'candidate-registry.php');
}else exit(1);
$c='HMT_Affiliate_Registry_125';$p='HMT_Affiliate_Public_127';$r=$c::records();$w=$c::widgets();
$hash=hash('sha256',serialize([$r,$w,$p::entries('turkiye','home','tr'),$p::entries('duzce','transport','tr'),$p::entries('istanbul','places','en')]));
if($mode==='baseline'){echo $hash;exit;}
if(!hash_equals(trim(file_get_contents(getenv('B').'/records.sha')),$hash))exit(1);
$t=[
 count($r)===18&&count($w)===51,
 ($p::fallback_link('klook_istanbul','tr')['url']??'')==='https://klook.tpk.ro/fIWJNNzp',
 ($p::fallback_link('tiqets_1100843','en')['url']??'')==='https://tiqets.tpk.ro/yLUc3b1f',
 ($p::fallback_link('localrent_akcakoca','tr')['url']??'')==='https://localrent.tpk.ro/1fQLP3q3',
 ($p::fallback_link('kiwitaxi_turkiye','tr')['url']??'')==='https://kiwitaxi.tpk.ro/SNXkqQtV',
 ($p::fallback_link('welcome_ankara','tr')['url']??'')==='https://kiwitaxi.tpk.ro/SNXkqQtV',
 $p::kiwi_deep('IST','anywhere')==='https://www.kiwi.com/deep?from=IST&to=anywhere',
 $p::kiwi_deep('IST','BER','2027-01-08')==='https://www.kiwi.com/deep?from=IST&to=BER&departure=2027-01-08',
 $p::kiwi_deep('x','BER')===''&&$p::kiwi_deep('IST','BER','2027-02-30')==='',
 !$p::inline_allowed(true,'POST','https://hellomyturkiye.com','https://hellomyturkiye.com','specific',true)&&!$p::inline_allowed(false,'POST','https://hellomyturkiye.com','https://hellomyturkiye.com','marketing',false),
 str_contains($p::inline_payload('kiwi_turkiye',true)['url'],'show_hotels=false'),
 !method_exists($p,'hero_flight')
];
if($mode==='candidate'){
 $home=$p::context_markup('turkiye','home','tr');$duzce=$p::context_markup('duzce','transport','tr');
 $t[]=substr_count($home,'data-hmt-inline-tool="1"')===4&&substr_count($home,'class="hmt-travel131-fallback"')===4;
 $t[]=str_contains($home,'action="https://c111.travelpayouts.com/click"')&&str_contains($home,'810361.hmt')&&str_contains($home,'3791')&&!str_contains($home,'https://tpwgt.com/content');
 $t[]=str_contains($duzce,'https://hellomyturkiye.com/wp-content/uploads/test-location.webp')&&str_contains($duzce,'https://localrent.tpk.ro/1fQLP3q3')&&!str_contains($duzce,'https://tpwgt.com/content');
 $t[]=$p::local_art_url('external','flight')===''&&$p::local_art_url('turkiye','flight')==='';
 $t[]=str_contains($home,'data-state="loaded"] .hmt-travel131-fallback')&&str_contains($home,'hmt-native-dest-tr');
}
if($mode==='auth'){
 $GLOBALS['test_mode']='auth';$h=$p::context_markup('turkiye','home','en');
 $t[]=substr_count($h,'class="hmt-travel131-fallback"')===4&&!str_contains($h,'data-hmt-inline-tool="1"')&&!str_contains($h,'https://tpwgt.com/content')&&str_contains($h,'data-hmt-native-flight="1"');
}
foreach($t as $i=>$ok)if(!$ok){echo 'R131_TEST_RED | '.($i+1)."\n";exit(1);}
echo "R131_TEST_OK | ".count($t)."/".count($t)." | CEREZSIZ_HMT_KART | UCAK_DERIN_BAGLANTI | IZIN_KORUNDU\n";
HMT_TEST
"$P" -l "$B/test.php"
"$P" "$B/test.php" baseline > "$B/records.sha"
"$P" "$B/test.php" candidate
"$P" "$B/test.php" auth
sha256sum -c "$B/protected.sha256"
if [ "$MODE" = "--check" ];then echo "R131_CHECK_OK | BASE=$BASE | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$N" "$B/original-registry.php"&&cmp -s "$H" "$B/original-home.php"
[ -f "$N" ] && [ ! -L "$N" ] && [ -f "$H" ] && [ ! -L "$H" ]
for key in registry home;do cp -p "$B/candidate-$key.php" "$B/install-$key.php";done
rollback(){
 for pair in "registry:$N" "home:$H";do
  key=${pair%%:*};dest=${pair#*:}
  if [ -f "$dest" ] && cmp -s "$dest" "$B/candidate-$key.php";then cp -p "$B/original-$key.php" "$B/restore-$key.php";mv -f "$B/restore-$key.php" "$dest";fi
 done
 echo "R131_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/install-registry.php" "$N";mv -f "$B/install-home.php" "$H"
"$P" -l "$N";"$P" -l "$H"
"$P" "$B/test.php" runtime
sha256sum -c "$B/protected.sha256"
trap - EXIT
sha256sum "$N" "$H"
echo "R131_OK | CEREZSIZ_HMT_VITRIN | UCAK_ASAGIDA | CANLI_WIDGET_IZINLI | YEDEK=$B"
