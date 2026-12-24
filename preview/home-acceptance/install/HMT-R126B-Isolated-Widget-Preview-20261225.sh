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
[ -f "$N" ] && [ ! -L "$N" ]
printf '%s  %s\n' '2cf1cb2b72a9a038ebe05c42b926d0d702f5801934d3af056fa31f22e2469920' "$N" '78704e4369cef0d46561e3ae632942206cb6cbcf6e528a6aacd4c8fe42fbc8fb' "$M" 'b8bf6c25b567ea50bc507ba9fc553e08f0390500540730c63cd35a9c684f3bd5' "$H" '91d8c4dfacecf89d19d89eea108fff079379fa5df376b3e7682063318d66da80' "$C" '42fe4ba1e88ac72818da48b5477ca5752d453141b9b92f66e0b611d7b26773e6' "$I" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R126B-WIDGETS.XXXXXXXX")
export B
cp -p "$N" "$B/original.php"
cp -p "$N" "$B/candidate.php"
sha256sum "$M" "$H" "$C" "$I" > "$B/protected.sha256"
"$P" <<'HMT_PREFLIGHT_PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$home=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'));
if($home!=='https://hellomyturkiye.com')exit(1);
echo "R126B_ONKONTROL_OK | CANLI_HMT | TEK_MEVCUT_MODUL\n";
HMT_PREFLIGHT_PHP
cat > "$B/candidate.php" <<'HMT_WIDGET_REGISTRY_PHP'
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
        echo '</div>';
    }
}
HMT_Affiliate_Registry_125::boot();
HMT_WIDGET_REGISTRY_PHP
printf '%s  %s\n' '16096a33a1f298ce43b6e87b5254c9e3dd497730400bdcb682933abf34f0307b' "$B/candidate.php" | sha256sum -c -
"$P" -l "$B/candidate.php"
cat > "$B/test.php" <<'HMT_TEST_PHP'
<?php
$mode=$argv[1]??'';
if($mode==='runtime'){
    $_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
    define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
    if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
    if(!class_exists('HMT_Affiliate_Registry_125',false))exit(1);
}elseif(in_array($mode,['candidate','baseline','response_valid','response_expired','response_loggedin','response_cookie','response_bad_sig'],true)){
    define('ABSPATH',getcwd().'/');
    function add_action($h,$f){$GLOBALS['r126hooks'][]=[$h,$f];}
    function esc_attr($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
    function esc_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
    function esc_url($s,$protocols=[]){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
    function wp_salt($scheme='auth'){return 'offline-test-salt-not-live';}
    function wp_unslash($s){return stripslashes($s);}
    function nocache_headers(){}
    function status_header($s){}
    function is_user_logged_in(){return ($GLOBALS['r126test_mode']??'')==='response_loggedin';}
    require getenv('B').'/'.($mode==='baseline'?'original.php':'candidate.php');
}else exit(1);
$c='HMT_Affiliate_Registry_125';$r=$c::records();$w=$c::widgets();
$fingerprint=hash('sha256',serialize([$r,$w]));
if($mode==='baseline'){
    if(count($r)!==18||count($w)!==51)exit(1);
    echo $fingerprint;
    exit;
}
if(!hash_equals(trim(file_get_contents(getenv('B').'/records.sha')), $fingerprint))exit(1);
if(str_starts_with($mode,'response_')){
    $GLOBALS['r126test_mode']=$mode;
    $id='klook_istanbul';$exp=time()+600;
    if($mode==='response_expired')$exp=time()-60;
    $sig=$c::preview_signature($id,$exp);
    if($mode==='response_bad_sig')$sig=str_repeat('f',64);
    $_GET=['hmt_widget'=>$id,'exp'=>(string)$exp,'sig'=>$sig];
    $_COOKIE=$mode==='response_cookie'?['wordpress_logged_in_'.str_repeat('a',32)=>'test']:[]; 
    $c::preview_response();
    exit(1);
}
$now=time();$exp=$now+600;$id='klook_istanbul';$sig=$c::preview_signature($id,$exp);
$html=$c::preview_document($id);
$test=[
 count($r)===18 && count($w)===51,
 count(array_filter($r,static fn($x)=>$x['status']==='ready'))===10,
 count(array_filter($w,static fn($x)=>$x['origin']==='panel'))===9,
 count($c::candidates('istanbul','events','tr'))===2,
 $c::candidates('turkiye','accommodation','tr')===[],
 ($c::preview_row($id,$exp,$sig,$now)['id']??'')===$id,
 $c::preview_row('klook_antalya',$exp,$sig,$now)===null,
 $c::preview_row($id,$exp,str_repeat('f',64),$now)===null,
 $c::preview_row($id,$now-1,$c::preview_signature($id,$now-1),$now)===null,
 $c::preview_row($id,$now+901,$c::preview_signature($id,$now+901),$now)===null,
 $c::preview_row('not_registered',$exp,$c::preview_signature('not_registered',$exp),$now)===null,
 $c::preview_has_auth_cookie(['wordpress_logged_in_'.str_repeat('a',32)=>'test'])===true,
 $c::preview_has_auth_cookie(['wordpress_sec_'.str_repeat('a',32)=>'test'])===true,
 $c::preview_has_auth_cookie(['wordpress_test_cookie'=>'test'])===false,
 $c::preview_has_auth_cookie([])===false,
 str_contains($html,'<script async')&&str_contains($html,'tpwgt.com')&&str_contains($html,'noindex,nofollow')&&!str_contains($html,'srcdoc='),
 $c::preview_document('unknown')==='',
 $mode==='runtime'?(has_action('admin_menu',[$c,'menu'])!==false&&has_action('admin_post_hmt_widget_preview_126',[$c,'preview_response'])!==false&&has_action('admin_post_nopriv_hmt_widget_preview_126',[$c,'preview_response'])!==false):(($GLOBALS['r126hooks']??[])===[['admin_menu',[$c,'menu']],['admin_post_hmt_widget_preview_126',[$c,'preview_response']],['admin_post_nopriv_hmt_widget_preview_126',[$c,'preview_response']]])
];
foreach($test as $k=>$ok)if(!$ok){echo 'R126B_TEST_RED | '.($k+1)."\n";exit(1);}
echo "R126B_TEST_OK | ".count($test)."/".count($test)." | 51_SABLON_KORUNDU | YENI_YAYIN_YOK\n";
HMT_TEST_PHP
"$P" -l "$B/test.php"
"$P" "$B/test.php" baseline > "$B/records.sha"
"$P" "$B/test.php" candidate
for mode in response_valid response_expired response_loggedin response_cookie response_bad_sig; do
    "$P" "$B/test.php" "$mode" > "$B/$mode.html"
done
grep -q '<script async' "$B/response_valid.html"
for mode in response_expired response_loggedin response_cookie response_bad_sig; do
    if grep -q '<script' "$B/$mode.html"; then echo "R126B_GUVENLIK_RED $mode"; exit 1; fi
done
grep -q 'WordPress yönetim oturumu' "$B/response_loggedin.html"
grep -q 'WordPress yönetim oturumu' "$B/response_cookie.html"
echo 'R126B_RESPONSE_OK | 5/5 | OTURUMLU_RED | SURESI_DOLAN_RED | IMZA_RED | GERCEK_ISTEK_YOK'
sha256sum -c "$B/protected.sha256"
if [ "$MODE" = "--check" ]; then
    echo "R126B_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B"
    exit 0
fi
cmp -s "$N" "$B/original.php"
[ -f "$N" ] && [ ! -L "$N" ]
cp -p "$B/candidate.php" "$B/install.php"
rollback(){
    if [ -f "$N" ] && cmp -s "$N" "$B/candidate.php"; then
        cp -p "$B/original.php" "$B/restore.php"
        mv -f "$B/restore.php" "$N"
    fi
    echo "R126B_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/install.php" "$N"
"$P" -l "$N"
"$P" "$B/test.php" runtime
sha256sum -c "$B/protected.sha256"
trap - EXIT
sha256sum "$N"
echo "R126B_OK | OTURUMSUZ_ONIZLEME | 51_SABLON_KORUNDU | YENI_YAYIN_YOK | YEDEK=$B"
