<?php
if (!defined('ABSPATH')) exit;
/** Widget configuration only; no second city registry, API token, public output or provider fetch. */
final class HMT_Travel_Widgets_060 {
    const OPTION='hmt_travel_widget_profiles_060';
    // Dashboard source and visible partner ID, not an API credential. Generated code must match both.
    const PROJECT='605422'; const PARTNER='810361';
    const CATALOG=[
        'aviasales'=>['Aviasales','transport',100,7879],
        'kiwi'=>['Kiwi.com','transport',111,3414],
        'kiwitaxi'=>['Kiwitaxi','transport',1,2949],
        'localrent'=>['Localrent','transport',87,4322],
        'economybookings'=>['EconomyBookings','transport',10,4480],
        'welcome'=>['Welcome Pickups','transport',627,8951],
        'klook'=>['Klook','events',137,4497],
        'tiqets'=>['Tiqets','places',89,3947],
    ];
    public static function permitted(): bool {
        return HMT_Travel_Hub_030::permitted() && current_user_can('unfiltered_html');
    }
    public static function scope($city,$lang,$brand): ?array {
        if (!is_string($brand)||!isset(self::CATALOG[$brand])) return null;
        try {$ctx=HMT_Travel_Hub_030::context($city,$lang);} catch(Throwable $e){return null;}
        if (!$ctx) return null;
        $ctx['brand']=$brand;$ctx['topic']=self::CATALOG[$brand][1];
        $ctx['key']=$ctx['city'].'|'.$ctx['lang'].'|'.$brand;
        $ctx['subid']=str_replace('-','_',$ctx['city']).'_'.$lang.'_'.$ctx['topic'].'_'.$brand;
        return $ctx;
    }
    // Accept only the documented single external script format. Never execute pasted HTML.
    public static function valid_url($url,array $ctx): bool {
        if (!is_string($url)||strlen($url)>4096||preg_match('/[\x00-\x20\x7f\\\\<>"\']/',$url)||!filter_var($url,FILTER_VALIDATE_URL)) return false;
        $p=parse_url($url);
        if (!$p||($p['scheme']??'')!=='https'||($p['host']??'')!=='tp.media'||($p['path']??'')!=='/content'||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment'])) return false;
        $q=[];
        foreach (explode('&',$p['query']??'') as $pair){
            $kv=explode('=',$pair,2);if(count($kv)!==2)return false;
            $k=rawurldecode($kv[0]);$v=urldecode($kv[1]);
            if(!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D',$k)||isset($q[strtolower($k)])||preg_match('/token|secret|password|api.?key|authorization/i',$k)||preg_match('/[\x00-\x1f\x7f<>]/',$v)) return false;
            $q[strtolower($k)]=$v;
        }
        // No automatic URL construction or modification; compare account, language and campaign only.
        if (($q['trs']??'')!==self::PROJECT||($q['locale']??'')!==$ctx['lang']||($q['campaign_id']??'')!==(string)self::CATALOG[$ctx['brand']][2]||!preg_match('/^[0-9]+$/D',$q['promo_id']??''))return false;
        if (isset($q['marker'])&&isset($q['shmarker']))return false;
        $m=$q['shmarker']??$q['marker']??'';
        return $m===self::PARTNER.'.'.$ctx['subid'];
    }
    public static function records(): array {
        if(!self::permitted())return [];
        $a=get_option(self::OPTION,[]);return is_array($a)?$a:[];
    }
    public static function save($city,$lang,$brand,$url,$verified): bool {
        if(!self::permitted()||$verified!==true)return false;
        $ctx=self::scope($city,$lang,$brand);if(!$ctx||!self::valid_url($url,$ctx))return false;
        $a=self::records();if(count($a)>=1500&&!isset($a[$ctx['key']]))return false;
        $row=['url'=>$url,'verified'=>true];if(($a[$ctx['key']]??null)===$row)return true;
        $a[$ctx['key']]=$row;return update_option(self::OPTION,$a,false);
    }
    public static function remove($city,$lang,$brand): bool {
        if(!self::permitted())return false;
        // Allow removal even if the corresponding city page is no longer verified.
        if(!is_string($city)||!preg_match('/^[a-z0-9-]{1,64}$/D',$city)||!in_array($lang,['tr','en'],true)||!is_string($brand)||!isset(self::CATALOG[$brand]))return false;
        $key=$city.'|'.$lang.'|'.$brand;$a=self::records();if(!isset($a[$key]))return true;
        unset($a[$key]);return update_option(self::OPTION,$a,false);
    }
    public static function preview($attrs=[]): string {
        if(!self::permitted()||!HMT_Travel_Hub_030::private_preview())return '';
        $at=shortcode_atts(['city'=>'','lang'=>'','brand'=>''],is_array($attrs)?$attrs:[],'hmt_travel_widget_preview');
        $ctx=self::scope($at['city'],$at['lang'],$at['brand']);if(!$ctx)return '';
        // Do not render a widget on a private page in the wrong language.
        if(pll_get_post_language(get_queried_object_id(),'slug')!==$ctx['lang'])return '';
        HMT_Travel_Hub_030::no_cache();
        $row=self::records()[$ctx['key']]??[];$en=$ctx['lang']==='en';
        $html='<section class="hmt-travel-060" lang="'.esc_attr($ctx['lang']).'"><h2>'.esc_html($ctx['name'].' · '.self::CATALOG[$ctx['brand']][0]).'</h2>';
        if(($row['verified']??false)!==true||!self::valid_url($row['url']??null,$ctx))return $html.'<p>'.($en?'No approved widget for this destination.':'Bu şehir için onaylı widget yok.').'</p></section>';
        // No third-party network requests before explicit administrator click.
        return $html.'<p>'.($en?'Private affiliate preview. Loading connects to a third party.':'Özel ortaklık önizlemesi. Yükleme üçüncü taraf bağlantısı kurar.').'</p><button type="button" class="hmt-tw-load" data-widget="'.esc_attr($row['url']).'">'.($en?'Load partner widget':'Ortaklık widget’ını yükle').'</button><div class="hmt-tw-slot" aria-live="polite"></div></section>';
    }
    public static function assets(): void {
        if(!self::permitted()||!HMT_Travel_Hub_030::private_preview())return;
        $p=get_post();if(!$p||!has_shortcode($p->post_content,'hmt_travel_widget_preview'))return;
        $base=dirname(__DIR__).'/hmt-travel-hub.php';
        wp_enqueue_style('hmt-travel-widgets-060',plugins_url('widgets.css',$base),[],'0.6.0');
        wp_enqueue_script('hmt-travel-widgets-060',plugins_url('widgets.js',$base),[],'0.6.0',true);
    }
    public static function page(): void {
        if(!self::permitted())return;
        $msg='';if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
            check_admin_referer('hmt_tw_060');
            $get=static function($k){return is_string($_POST[$k]??null)?wp_unslash($_POST[$k]):'';};
            $ok=$get('operation')==='delete'?self::remove($get('city'),$get('lang'),$get('brand')):($get('operation')==='save'&&self::save($get('city'),$get('lang'),$get('brand'),$get('url'),$get('verified')==='1'));
            $msg=$ok?'İşlem kaydedildi.':'Reddedildi: şehir/dil, hesap, SubID, sağlayıcı veya URL formatını kontrol edin.';
        }
        echo '<div class="wrap"><h1>HMT Travelpayouts Widget Merkezi</h1><p>Sadece özel staging önizlemesi. API anahtarı girmeyin. Resmî panelden alınan tek tp.media/content script src adresi kabul edilir; farklı formatlar otomatik çalıştırılmaz. TR/EN ayrı doğrulanır.</p><p>'.esc_html($msg).'</p><table class="widefat striped"><thead><tr><th>Sağlayıcı</th><th>Konu</th><th>Resmî panel</th></tr></thead><tbody>';
        foreach(self::CATALOG as $b=>$r)echo '<tr><td>'.esc_html($r[0]).'</td><td>'.esc_html($r[1]).'</td><td><a rel="noopener noreferrer" target="_blank" href="https://app.travelpayouts.com/tools/widgets/'.(int)$r[3].'?source='.self::PROJECT.'">Özelleştir ve kopyala</a></td></tr>';
        echo '</tbody></table><h2>Şehir/dil profili</h2><p>SubID biçimi: sehir_en_transport_kiwi (tire yerine alt çizgi). Panelde aynı SubID’yi seçin. Profil onayı, gerçek rezervasyon veya komisyon kanıtı değildir.</p><form method="post">';wp_nonce_field('hmt_tw_060');
        echo '<p><label>Şehir <select name="city" required>';
        try{$rows=class_exists('HMT_Registry')?(HMT_Registry::catalog()['provinces']??[]):[];}catch(Throwable $e){$rows=[];}
        foreach($rows as $c=>$r)if(is_string($c)&&preg_match('/^[a-z0-9-]{1,64}$/D',$c))echo '<option value="'.esc_attr($c).'">'.esc_html((string)($r['tr']??$c)).'</option>';
        echo '</select></label> <label>Dil <select name="lang"><option value="tr">TR</option><option value="en">EN</option></select></label> <label>Marka <select name="brand">';foreach(self::CATALOG as $b=>$r)echo '<option value="'.esc_attr($b).'">'.esc_html($r[0]).'</option>';
        echo '</select></label></p><p><label>Onaylı script src URL <input type="url" name="url" maxlength="4096" class="large-text" autocomplete="off"></label></p><p><label><input type="checkbox" name="verified" value="1"> Program yetkisi, şehir hizmet kapsamı, dil, SubID, mobil boyut ve resmî kod kontrol edildi.</label></p><button class="button button-primary" name="operation" value="save">Özel önizleme profilini kaydet</button> <button class="button" name="operation" value="delete">Seçili profili kaldır</button></form><h2>Kayıtlı profiller (URL gösterilmez)</h2><ul>';
        foreach(self::records() as $key=>$r){$parts=explode('|',$key);if(count($parts)!==3)continue;echo '<li>'.esc_html($key).' — <code>'.esc_html('[hmt_travel_widget_preview city="'.$parts[0].'" lang="'.$parts[1].'" brand="'.$parts[2].'"]').'</code></li>';}
        echo '</ul></div>';
    }
}
