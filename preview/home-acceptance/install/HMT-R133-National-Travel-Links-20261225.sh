#!/usr/bin/env bash
set -euo pipefail
umask 077
case "${1:-}" in --check|--apply) MODE="$1";; *) echo 'Kullanim: --check veya --apply';exit 2;; esac
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
N=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/affiliate-registry.php
H=wp-content/plugins/hmt-shared-design-shell/includes/home.php
M=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php
C=wp-content/plugins/hmt-shared-design-shell/includes/cities.php
I=wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php
printf '%s  %s\n' 'c222ffc237492431d8b14b429d6442ef9e020eede6c9ea77b80a70afcc7c7797' "$N" 'a52d1ca8106f905f9fd255444de948c388920b78320e38166cb0a7fccb607ac3' "$H" 'adf078e382021906af795891ee916bb71b2d1a00a7c2c481f0dc00aef47afb03' "$M" '91d8c4dfacecf89d19d89eea108fff079379fa5df376b3e7682063318d66da80' "$C" '42fe4ba1e88ac72818da48b5477ca5752d453141b9b92f66e0b611d7b26773e6' "$I" | sha256sum -c -
[ -f "$N" ] && [ ! -L "$N" ]
echo 'Travelpayouts > Links: Hellomyturkiye projesinden olusturulan YENI kisa ortaklik linklerini girin.'
read -r -p 'Klook Turkiye linki: ' KLOOK
read -r -p 'Tiqets Turkiye linki: ' TIQETS
read -r -p 'Welcome Pickups genel linki: ' WELCOME
read -r -p 'Radical Storage genel linki: ' RADICAL
export KLOOK TIQETS WELCOME RADICAL N
B=$(mktemp -d "$HOME/HMT-R133-COUNTRY-TRAVEL.XXXXXXXX")
export B
cp -p "$N" "$B/original-registry.php";cp -p "$N" "$B/candidate-registry.php"
sha256sum "$H" "$M" "$C" "$I" > "$B/protected.sha256"
"$P" <<'HMT_PREFLIGHT'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
echo "R133_ONKONTROL_OK\n";
HMT_PREFLIGHT
cat > "$B/home-class.txt" <<'HMT_CLASS'

/** R132: national home only. City widgets and consent rules remain unchanged. */
final class HMT_Home_Travel_132 {
    private static function motif(): string {
        return '<svg viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M20 2 26 10 36 10 36 20 38 20 30 26 30 36 20 36 20 38 14 30 4 30 4 20 2 20 10 14 10 4 20 4Z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M20 8 32 20 20 32 8 20Z M12 12H28V28H12Z" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
    }
    public static function markup(string $lang,string $hub): string {
        if(!in_array($lang,['tr','en'],true)||!HMT_Affiliate_Public_127::enabled()||is_admin()||is_preview())return '';
        $en=$lang==='en';$t=static function($tr,$eng)use($en){return $en?$eng:$tr;};
        $p=parse_url($hub);if(!is_array($p)||($p['scheme']??'')!=='https'||($p['host']??'')!=='hellomyturkiye.com')return '';
        $records=array_column(HMT_Affiliate_Registry_125::records(),null,'id');
        $national=HMT133_COUNTRY_LINKS;
        foreach($national as $id=>$url)$records[$id]['url']=$url;
        $records['getyourguide_legacy']['url']=($en?'https://www.getyourguide.com/turkey-l169039/':'https://www.getyourguide.com/tr-tr/turkiye-l169039/').'?partner_id=5XYKUXC';
        $link=static function(string $id,string $suffix='')use($records,$lang): ?array {
            $r=$records[$id]??null;
            if(!$r||$r['kind']!=='link'||!in_array($lang,$r['languages'],true)||!in_array($r['status'],['ready','legacy'],true)||!$r['url'])return null;
            return [$r['brand'],$r['url'],true,$suffix];
        };
        $airports=['COV'=>'Adana–Mersin (Çukurova)','ESB'=>'Ankara','AYT'=>'Antalya','AJI'=>'Ağrı','MZH'=>'Amasya','BAL'=>'Batman','BGG'=>'Bingöl','BJV'=>'Bodrum','YEI'=>'Bursa','CKZ'=>'Çanakkale','DLM'=>'Dalaman','DNZ'=>'Denizli','DIY'=>'Diyarbakır','EZS'=>'Elazığ','ERC'=>'Erzincan','ERZ'=>'Erzurum','GZT'=>'Gaziantep','GZP'=>'Gazipaşa','HTY'=>'Hatay','IGD'=>'Iğdır','ISE'=>'Isparta','IST'=>'İstanbul','SAW'=>'İstanbul Sabiha Gökçen','ADB'=>'İzmir','KSY'=>'Kars','ASR'=>'Kayseri','KYA'=>'Konya','MLX'=>'Malatya','MQM'=>'Mardin','MSR'=>'Muş','NAV'=>'Nevşehir','OGU'=>'Ordu–Giresun','RZV'=>'Rize–Artvin','SZF'=>'Samsun','VAS'=>'Sivas','GNY'=>'Şanlıurfa','TZX'=>'Trabzon','USQ'=>'Uşak','VAN'=>'Van','ONQ'=>'Zonguldak'];
        $airportlinks='';
        foreach($airports as $code=>$city){
            $kiwi='https://c111.travelpayouts.com/click?'.http_build_query(['shmarker'=>'810361.hmt','promo_id'=>'3791','source_type'=>'customlink','type'=>'click','custom_url'=>HMT_Affiliate_Public_127::kiwi_deep($code,'anywhere')],'','&',PHP_QUERY_RFC3986);
            $airportlinks.='<a href="'.esc_url($kiwi).'" rel="sponsored nofollow noopener" target="_blank">'.esc_html($city.' ('.$code.')').'</a>';
        }
        $kiwiDetails='<details class="hmt133-airports"><summary class="hmt132-button"><span>Kiwi.com</span><small>'.esc_html($t('Kalkış şehrini seç','Choose departure city')).'</small></summary><div class="hmt133-airportlist">'.$airportlinks.'</div></details>';
        $rows=[
            ['accommodation',$t('Konaklama','Accommodation'),[[$t('Konaklama Rehberi','Accommodation Guide'),$hub,false,'']]],
            ['flight',$t('Uçak Bileti','Flights'),[$link('bilet_legacy')]],
            ['bus',$t('Otobüs Bileti','Bus Tickets'),[$link('bilet_legacy')]],
            ['car',$t('Araç Kiralama','Car Rental'),[$link('localrent_turkiye')]],
            ['tours',$t('Turlar ve Deneyimler','Tours & Experiences'),[$link('getyourguide_legacy'),$link('klook_istanbul'),$link('tiqets_istanbul'),$link('gowithguide_tours')]],
            ['transfer',$t('Havalimanı Transferi','Airport Transfers'),[$link('kiwitaxi_turkiye'),$link('welcome_istanbul')]],
            ['boat',$t('Tekne Kiralama','Boat Rental'),[$link('teknevia_turkiye')]],
            ['luggage',$t('Bagaj Emanet','Luggage Storage'),[$link('radical_istanbul')]],
            ['planner',$t('Tatil Planlayıcı','Holiday Planner'),[[$t('Şehir Seç','Choose a City'),$hub,false,'']]]
        ];
        $motif=self::motif();$cards='';
        foreach($rows as [$key,$name,$options]){
            $buttons=$key==='flight'?$kiwiDetails:'';
            foreach(array_filter($options) as [$label,$url,$partner,$note]){
                $buttons.='<a class="hmt132-button" href="'.esc_url($url).'"'.($partner?' rel="sponsored nofollow noopener" target="_blank"':'').'><span>'.esc_html($label).'</span>'.($note!==''?'<small>'.esc_html($note).'</small>':'').'</a>';
            }
            if($buttons==='')continue;
            $src=plugins_url('hmt-central-core/modules/integrated-pilot/assets/hmt-travel-r132/'.$key.'.webp');
            $cards.='<article class="hmt132-card"><img class="hmt132-photo" src="'.esc_url($src).'" alt="" width="377" height="195" loading="lazy" decoding="async"><div class="hmt132-cardbody"><h3>'.$motif.'<span>'.esc_html($name).'</span></h3><div class="hmt132-options">'.$buttons.'</div></div></article>';
        }
        $css=<<<'HMT132CSS'
<style>
#hmt-home-travel.hmt132-travel{--hm132-wine:#951c35;--hm132-gold:#bd9145;--hm132-cream:#fff8f4;padding:clamp(16px,2.8vw,36px);border:1px solid #e9d8cb;border-radius:20px;background:radial-gradient(ellipse at top,#fffdf9 0,#fff8f4 60%,#fbefe8 100%);color:#58212b;font-family:Tienne,Georgia,serif;box-sizing:border-box;overflow:hidden}
#hmt-home-travel.hmt132-travel *{box-sizing:border-box}
.hmt132-travel .hmt132-heading{text-align:center;margin:0 auto 24px;max-width:970px}
.hmt132-travel .hmt132-heading h2{color:#841831;font-family:Tienne,Georgia,serif;font-size:clamp(26px,3.5vw,44px);font-weight:700;margin:8px 0 6px;line-height:1.18;text-wrap:balance}
.hmt132-travel .hmt132-heading p{font-size:clamp(15px,1.65vw,20px);line-height:1.5;margin:0 0 10px;color:#58212b}
.hmt132-travel .hmt132-ornament{display:flex;align-items:center;justify-content:center;gap:12px;color:var(--hm132-gold)}
.hmt132-travel .hmt132-ornament:before,.hmt132-travel .hmt132-ornament:after{content:"";height:1px;width:min(18vw,190px);background:var(--hm132-gold)}
.hmt132-travel svg{display:block;width:36px;height:36px;flex:none;color:var(--hm132-gold)}
.hmt132-travel .hmt132-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(12px,1.5vw,20px);align-items:stretch}
.hmt132-travel .hmt132-card{min-width:0;display:flex;flex-direction:column;overflow:hidden;isolation:isolate;border-radius:13px;border:1px solid #dfc8bf;background:#fff9f5;box-shadow:0 3px 8px #56251e12}
.hmt132-travel img.hmt132-photo{display:block;width:100%;aspect-ratio:1.95;object-fit:cover;max-width:none;height:auto;margin:0;border-radius:0}
.hmt132-travel .hmt132-cardbody{display:flex;flex:1;flex-direction:column;padding:12px clamp(10px,1.3vw,18px) 16px}
.hmt132-travel .hmt132-card h3{display:flex;align-items:center;justify-content:center;gap:8px;min-height:54px;line-height:1.2;font-family:Tienne,Georgia,serif;font-size:clamp(18px,2.05vw,25px);font-weight:700;color:#841831;text-align:center;margin:0 0 10px}
.hmt132-travel .hmt132-card h3 svg{width:29px;height:29px}
.hmt132-travel .hmt132-options{display:grid;gap:7px;align-content:center;flex:1}
.hmt132-travel a.hmt132-button,.hmt132-travel summary.hmt132-button{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:5px;min-height:43px;padding:8px 9px;border:2px solid #cfaa5c;border-radius:9px;line-height:1.25;text-align:center;color:#fff!important;font-family:Tienne,Georgia,serif;font-size:clamp(15px,1.5vw,19px);font-weight:700;background:linear-gradient(125deg,#81162e,#a3263a);text-decoration:none!important;box-shadow:inset 0 0 0 1px #ffffff1b;transition:background .15s,box-shadow .15s}
.hmt132-travel a.hmt132-button:hover,.hmt132-travel summary.hmt132-button:hover{background:#6d1024;box-shadow:0 2px 6px #7f142b30}
.hmt132-travel a.hmt132-button:focus-visible,.hmt132-travel summary.hmt132-button:focus-visible{outline:3px solid #5b3516;outline-offset:3px}
.hmt132-travel .hmt132-button small{font:400 10px/1.2 system-ui,sans-serif;color:#fff6e8;white-space:normal}
.hmt132-travel .hmt133-airports{min-width:0}
.hmt132-travel summary.hmt132-button{cursor:pointer;list-style:none}
.hmt132-travel summary.hmt132-button::-webkit-details-marker{display:none}
.hmt132-travel .hmt133-airportlist{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;max-height:230px;overflow:auto;padding:8px 0}
.hmt132-travel .hmt133-airportlist a{font:600 12px/1.3 system-ui,sans-serif;text-decoration:none;color:#841831;background:#fff4eb;border:1px solid #dfc8bf;border-radius:5px;padding:8px 5px;text-align:center}
.hmt132-travel .hmt133-airportlist a:focus-visible{outline:2px solid #851a30;outline-offset:2px}
.hmt132-travel .hmt132-note{font:400 12px/1.5 system-ui,sans-serif;text-align:center;color:#79565a;margin:16px 0 0}
@media(max-width:900px){.hmt132-travel .hmt132-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt132-travel .hmt132-card h3{font-size:20px}}
@media(max-width:520px){#hmt-home-travel.hmt132-travel{padding:12px;border-radius:14px}.hmt132-travel .hmt132-grid{grid-template-columns:minmax(0,1fr)}.hmt132-travel .hmt132-card h3{min-height:0; margin:0 0 12px;font-size:22px}.hmt132-travel .hmt132-heading{margin-bottom:16px}.hmt132-travel a.hmt132-button,.hmt132-travel summary.hmt132-button{min-height:45px;font-size:17px}}
@media(prefers-reduced-motion:reduce){.hmt132-travel a.hmt132-button,.hmt132-travel summary.hmt132-button{transition:none}}
</style>
HMT132CSS;
        return $css.'<section id="hmt-home-travel" class="hmt-home-section hmt132-travel" aria-labelledby="hmt-home-title-travel"><div class="hmt132-heading"><div class="hmt132-ornament">'.$motif.'</div><h2 id="hmt-home-title-travel">'.esc_html($t('Yolculuğunuzun Her Adımında Yanınızdayız','With You Every Step of Your Journey')).'</h2><p>'.esc_html($t('Türkiye’yi keşfederken ihtiyacınız olan seyahat hizmetleri bir arada.','All the travel services you need to explore Türkiye, in one place.')).'</p><div class="hmt132-ornament">'.$motif.'</div></div><div class="hmt132-grid">'.$cards.'</div><p class="hmt132-note">'.esc_html($t('Görseller temsilidir. İş ortaklığı bağlantılarından komisyon kazanabiliriz.','Images are illustrative. We may earn a commission through partner links.')).'</p></section>';
    }
}
HMT_CLASS

"$P" <<'HMT_PATCH'
<?php
$b=getenv('B');
$keys=['klook_istanbul'=>'KLOOK','tiqets_istanbul'=>'TIQETS','welcome_istanbul'=>'WELCOME','radical_istanbul'=>'RADICAL'];
$hosts=['KLOOK'=>['klook.tpk.ro','klook.tp.st'],'TIQETS'=>['tiqets.tpk.ro','tiqets.tp.st'],'WELCOME'=>['welcome.tpk.ro','welcomepickups.tpk.ro','welcome-pickups.tpk.ro','welcome.tp.st','welcomepickups.tp.st','welcome-pickups.tp.st'],'RADICAL'=>['radicalstorage.tpk.ro','radicalstorage.tp.st','radical-storage.tpk.ro','radical-storage.tp.st']];
$old=['https://klook.tpk.ro/fIWJNNzp','https://tiqets.tpk.ro/yLUc3b1f','https://tpk.ro/h8Vw7oVb','https://radicalstorage.tpk.ro/D1fiMzuV'];
$links=[];
foreach($keys as $id=>$env){
    $url=trim((string)getenv($env));$p=parse_url($url);
    if(!$p||!filter_var($url,FILTER_VALIDATE_URL)||($p['scheme']??'')!=='https'||!in_array($p['host']??'',array_merge($hosts[$env],['tpk.ro','tp.st']),true)||!preg_match('~^/[a-zA-Z0-9_-]+/?$~D',$p['path']??'')||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment'])||in_array(rtrim(strtok($url,'?'),'/'),$old,true)||in_array($url,$links,true)){
        echo "R133_LINK_RED | $env | Yeni Travelpayouts kisa linki gerekli. Canliya yazilmadi.\n";exit(1);
    }
    $links[$id]=$url;
}
$f=$b.'/candidate-registry.php';$body=file_get_contents($f);$marker='/** R132: national home only. City widgets and consent rules remain unchanged. */';
if(substr_count($body,$marker)!==1)exit(1);
$offset=strpos($body,$marker);
$prefix=substr($body,0,$offset);
if(hash('sha256',rtrim($prefix,"\n")."\n")!=='01cfb797c3ff9c62099939c64654ef509363645ffe8ace4d271c7a672bc1ce0a')exit(1);
$class=file_get_contents($b.'/home-class.txt');
if(substr_count($class,'HMT133_COUNTRY_LINKS')!==1)exit(1);
$class=str_replace('HMT133_COUNTRY_LINKS',var_export($links,true),$class);
$updated=rtrim($prefix,"\n")."\n".$class;
if(file_put_contents($f,$updated)!==strlen($updated))exit(1);
echo "R133_ADAY_OK | 4_YENI_LINK | KALKIS_SECIMI | IL_VERILERI_KORUNDU\n";
HMT_PATCH
"$P" -l "$B/candidate-registry.php"
cat > "$B/test.php" <<'HMT_TEST'
<?php
$b=getenv('B');$mode=$argv[1]??'';
if($mode==='runtime'){
    $_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
    define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
    if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
}else{
    define('ABSPATH',getcwd().'/');
    function add_action($h,$f,$priority=10){}
    function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function esc_html($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function esc_url($v,$protocols=[]){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
    function get_option($k,$default=false){return $default;}
    function is_admin(){return false;}
    function is_preview(){return false;}
    function plugins_url($p){return 'https://hellomyturkiye.com/wp-content/plugins/'.$p;}
    require $b.'/candidate-registry.php';
}
$r='HMT_Affiliate_Registry_125';$p='HMT_Home_Travel_132';
$tr=$p::markup('tr','https://hellomyturkiye.com/sehirler/');$en=$p::markup('en','https://hellomyturkiye.com/en/cities/');
$tests=[
 count($r::records())===18&&count($r::widgets())===51,
 substr_count($tr,'class="hmt132-card"')===9&&substr_count($en,'class="hmt132-card"')===9,
 substr_count($tr,'class="hmt132-photo"')===9&&substr_count($en,'class="hmt132-photo"')===9,
 str_contains($tr,'class="hmt133-airports"')&&str_contains($en,'class="hmt133-airports"'),
 str_contains($tr,'COV')&&str_contains($tr,'ESB')&&str_contains($tr,'ADB')&&str_contains($tr,'ONQ'),
 substr_count($tr,'810361.hmt')>=30&&substr_count($en,'810361.hmt')>=30,
 str_contains($tr,'turkiye-l169039/?partner_id=5XYKUXC')&&str_contains($en,'turkey-l169039/?partner_id=5XYKUXC'),
 !preg_match('~<(script|iframe)\b~i',$tr.$en)&&!str_contains($tr.$en,'tpwgt.com'),
];
foreach(['KLOOK','TIQETS','WELCOME','RADICAL'] as $k){$u=esc_url(trim((string)getenv($k)));$tests[]=str_contains($tr,$u)&&str_contains($en,$u);}
foreach(['https://klook.tpk.ro/fIWJNNzp','https://tiqets.tpk.ro/yLUc3b1f','https://tpk.ro/h8Vw7oVb','https://radicalstorage.tpk.ro/D1fiMzuV'] as $u)$tests[]=!str_contains($tr.$en,$u);
foreach($tests as $i=>$pass)if(!$pass){echo 'R133_TEST_RED | '.($i+1).PHP_EOL;exit(1);}
echo 'R133_TEST_OK | '.count($tests).'/'.count($tests)." | 9_KART | TR_EN | ULKE_LINKLERI\n";
HMT_TEST
"$P" -l "$B/test.php";"$P" "$B/test.php" candidate
sha256sum -c "$B/protected.sha256"
if [ "$MODE" = --check ];then echo "R133_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$N" "$B/original-registry.php"
cp -p "$B/candidate-registry.php" "$B/install.php"
rollback(){
    if [ -f "$N" ] && cmp -s "$N" "$B/candidate-registry.php";then cp -p "$B/original-registry.php" "$B/restore.php";mv -f "$B/restore.php" "$N";fi
    echo "R133_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/install.php" "$N"
"$P" -l "$N";"$P" "$B/test.php" runtime
sha256sum -c "$B/protected.sha256"
trap - EXIT
sha256sum "$N"
echo "R133_OK | ULKE_GENELI | TR_EN | IL_WIDGETLERI_KORUNDU | YEDEK=$B"
