<?php
if (!defined('ABSPATH')) exit;
/** Administrator-only, explicit manual API requests. No automatic jobs or public output. */
final class HMT_Travel_TP_API_080 {
    const BASE='https://api.travelpayouts.com';
    const HOSTS=[
        'aviasales'=>['aviasales.com','www.aviasales.com'],
        'kiwitaxi'=>['kiwitaxi.com','www.kiwitaxi.com'],
        'localrent'=>['localrent.com','www.localrent.com'],
        'economybookings'=>['economybookings.com','www.economybookings.com'],
        'welcome'=>['welcomepickups.com','www.welcomepickups.com'],
        'klook'=>['klook.com','www.klook.com'],
        'tiqets'=>['tiqets.com','www.tiqets.com'],
    ];
    const FIELDS=['action_id','sub_id','action_type','state','date','paid_profit_eur'];
    const LIMIT=500;
    private static function fail(): void {throw new RuntimeException('İşlem doğrulanamadı. API yetkisini, alan şemasını veya sağlayıcı panelini kontrol edin.');}
    private static function enabled(): bool {return defined('HMT_TRAVEL_TP_API_ENABLED')&&HMT_TRAVEL_TP_API_ENABLED===true;}
    private static function token(): string {
        $s=getenv('HMT_TRAVEL_TP_TOKEN');
        return is_string($s)&&preg_match('/^[A-Za-z0-9_-]{16,256}$/D',$s)?$s:'';
    }
    public static function ready(): bool {return HMT_Travel_Hub_030::permitted()&&self::enabled()&&self::token()!=='';}
    private static function url_parts($url): ?array {
        if(!is_string($url)||strlen($url)>2048||preg_match('/[\x00-\x20\x7f\\\\<>"\']/',$url)||!filter_var($url,FILTER_VALIDATE_URL))return null;
        $p=parse_url($url);if(!$p||($p['scheme']??'')!=='https'||!isset($p['host'])||isset($p['port'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment']))return null;
        return $p;
    }
    public static function direct_ok($url,string $brand): bool {
        $p=self::url_parts($url);if(!$p||!in_array($p['host'],self::HOSTS[$brand]??[],true))return false;
        // Conservative initial scope: no search/query parameters, identifiers or personal inputs.
        return !isset($p['query'])&&preg_match('~^/[a-zA-Z0-9/_%.\x7e-]*$~D',$p['path']??'/')===1&&!preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f|2f|5c)/i',$p['path']??'');
    }
    public static function partner_ok($url): bool {
        $p=self::url_parts($url);return $p!==null&&preg_match('/^[a-z0-9-]+\.tp\.st$/D',$p['host'])===1&&($p['path']??'/')!=='/';
    }
    private static function context($city,$lang,$brand): array {
        if(!HMT_Travel_Hub_030::permitted())self::fail();
        $c=HMT_Travel_Widgets_060::scope($city,$lang,$brand);if(!$c)self::fail();return $c;
    }
    public static function link_body($city,$lang,$brand,$url,bool $approved): array {
        $c=self::context($city,$lang,$brand);
        if(!$approved||!self::direct_ok($url,$brand))self::fail();
        return ['trs'=>(int)HMT_Travel_Widgets_060::PROJECT,'marker'=>(int)HMT_Travel_Widgets_060::PARTNER,'shorten'=>true,'links'=>[['url'=>$url,'sub_id'=>$c['subid']]]];
    }
    public static function link_result(array $r,array $body): string {
        $v=$r['result']??null;if(($r['code']??null)!=='success'||($r['status']??null)!==200||!is_array($v)||($v['trs']??null)!==$body['trs']||($v['marker']??null)!==$body['marker']||($v['shorten']??null)!==true||!is_array($v['links']??null)||count($v['links'])!==1)self::fail();
        $l=$v['links'][0]??[];if(($l['url']??null)!==$body['links'][0]['url']||($l['code']??null)!=='success'||!self::partner_ok($l['partner_url']??null))self::fail();return $l['partner_url'];
    }
    private static function call(string $route,?array $body=null): array {
        if(!self::ready())self::fail();
        // No caller-controlled host or route, no redirects, no retries, bounded responses.
        if(!preg_match('~^/(?:links/v1/create|statistics/v1/execute_query|statistics/v1/get_fields_list\?campaign_id=[0-9]+)$~D',$route))self::fail();
        $args=['method'=>$body===null?'GET':'POST','headers'=>['X-Access-Token'=>self::token(),'Accept'=>'application/json','Content-Type'=>'application/json'],'timeout'=>12,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576,'reject_unsafe_urls'=>true];
        if($body!==null)$args['body']=wp_json_encode($body);
        $r=wp_safe_remote_request(self::BASE.$route,$args);
        if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)self::fail();
        $v=json_decode(wp_remote_retrieve_body($r),true,32);if(!is_array($v))self::fail();return $v;
    }
    public static function generate($city,$lang,$brand,$url,bool $approved): string {
        $body=self::link_body($city,$lang,$brand,$url,$approved);return self::link_result(self::call('/links/v1/create',$body),$body);
    }
    public static function report_body($city,$lang,$brand,$month): array {
        $c=self::context($city,$lang,$brand);
        if(!is_string($month)||!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))self::fail();
        $first=$month.'-01';$next=(new DateTimeImmutable($first,new DateTimeZone('UTC')))->modify('+1 month')->format('Y-m-d');
        return ['fields'=>self::FIELDS,'filters'=>[
            ['field'=>'type','op'=>'eq','value'=>'action'],['field'=>'campaign_id','op'=>'eq','value'=>HMT_Travel_Widgets_060::CATALOG[$brand][2]],
            ['field'=>'date','op'=>'ge','value'=>$first],['field'=>'date','op'=>'lt','value'=>$next],['field'=>'sub_id','op'=>'eq','value'=>$c['subid']]],
            'sort'=>[['field'=>'date','order'=>'asc']],'offset'=>0,'limit'=>self::LIMIT];
    }
    public static function schema_ok(array $schema,array $q): bool {
        $m=[];foreach($schema['fields']??[] as $f)if(is_array($f)&&is_string($f['name']??null))$m[$f['name']]=$f;
        foreach($q['fields'] as $f)if(!isset($m[$f]))return false;
        foreach($q['filters'] as $f)if(!in_array($f['op'],$m[$f['field']]['available_filters']??[],true))return false;
        return true;
    }
    private static function units($v): int {
        // Exact arithmetic at eight decimal places; reject excess nonzero precision or large values.
        if(!is_string($v)&&!is_int($v))self::fail();$s=(string)$v;
        if(!preg_match('/^(0|[1-9][0-9]{0,5})(?:\.([0-9]{1,18}))?$/D',$s,$m))self::fail();
        $frac=rtrim($m[2]??'','0');if(strlen($frac)>8||PHP_INT_SIZE<8)self::fail();
        return (int)$m[1]*100000000+(int)str_pad($frac,8,'0');
    }
    public static function summary(array $r,array $q): array {
        $rows=$r['results']??null;$total=$r['total_rows']??null;
        if(!is_array($rows)||!is_int($total)||$total!==count($rows)||$total>self::LIMIT||($r['offset']??null)!==0||($r['limit']??null)!==self::LIMIT)self::fail();
        $from=$q['filters'][2]['value'];$to=$q['filters'][3]['value'];$sub=$q['filters'][4]['value'];
        $out=['booking_paid'=>0,'booking_processing'=>0,'booking_canceled'=>0,'other_actions'=>0,'confirmed_eur_units'=>0];$seen=[];
        foreach($rows as $a){
            $id=$a['action_id']??null;$d=$a['date']??null;
            if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{1,128}$/D',$id)||isset($seen[$id])||($a['sub_id']??null)!==$sub||!is_string($d)||!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$d,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])||$d<$from||$d>=$to)self::fail();
            $seen[$id]=true;
            if(($a['action_type']??null)!=='booking'){$out['other_actions']++;continue;}
            $state=$a['state']??null;if(!in_array($state,['paid','processing','canceled'],true))self::fail();
            $out['booking_'.$state]++;
            if($state==='paid')$out['confirmed_eur_units']+=self::units($a['paid_profit_eur']??null);
        }
        $v=$out['confirmed_eur_units'];$out['confirmed_eur']=intdiv($v,100000000).'.'.str_pad((string)($v%100000000),8,'0',STR_PAD_LEFT);unset($out['confirmed_eur_units']);return $out;
    }
    public static function report($city,$lang,$brand,$month): array {
        $q=self::report_body($city,$lang,$brand,$month);$schema=self::call('/statistics/v1/get_fields_list?campaign_id='.$q['filters'][1]['value']);
        if(!self::schema_ok($schema,$q))self::fail();return self::summary(self::call('/statistics/v1/execute_query',$q),$q);
    }
    public static function menu(): void {if(HMT_Travel_Hub_030::permitted())add_management_page('HMT Travelpayouts API','HMT Travelpayouts API','manage_options','hmt-travel-tp-api',[self::class,'page']);}
    public static function page(): void {
        if(!HMT_Travel_Hub_030::permitted())return;
        $msg='';$result=null;
        if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
            check_admin_referer('hmt_tp_080');
            $get=static function($k){return is_string($_POST[$k]??null)?wp_unslash($_POST[$k]):'';};
            try{
                if(!self::ready()||$get('approved')!=='1')self::fail();
                if($get('operation')==='link'){$result=self::generate($get('city'),$get('lang'),$get('brand'),$get('url'),true);}
                elseif($get('operation')==='report'){$result=self::report($get('city'),$get('lang'),$get('brand'),$get('month'));}else self::fail();
            }catch(Throwable $e){$msg='İşlem tamamlanmadı. Sonuç kaydedilmedi. Yetki, kapsam ve API şemasını kontrol edin.';}
        }
        echo '<div class="wrap"><h1>HMT Travelpayouts API</h1><p>Yalnız staging yöneticileri. Sunucu anahtarı ve etkinleştirme sabiti olmadan istek yapılmaz. Anahtar bu ekrana girilmez. Otomatik çağrı, kayıt veya yayın yoktur.</p><p>'.(self::ready()?'Manuel istek için yapılandırılmış.':'Kapalı / yapılandırılmadı.').'</p><p>'.esc_html($msg).'</p>';
        if(is_string($result))echo '<p>API tarafından dönen bağlantı (yayına alınmadı): <code>'.esc_html($result).'</code></p>';
        if(is_array($result)){
            echo '<h2>Hesapta seçilen marka/SubID ve ay — API sonucu</h2><p>Onaylı rezervasyon: '.esc_html((string)$result['booking_paid']).' · Bekleyen: '.esc_html((string)$result['booking_processing']).' · İptal: '.esc_html((string)$result['booking_canceled']).' · Diğer işlemler (hariç): '.esc_html((string)$result['other_actions']).'</p><p>Onaylı rezervasyon komisyonu: '.esc_html($result['confirmed_eur']).' EUR. Banka ödemesi değildir. Bekleyen komisyon tutarı hesaplanmaz. Aynı SubID başka projelerde kullanılmışsa proje bazlı ayrım doğrulanmış değildir.</p>';
        }
        echo '<form method="post">';wp_nonce_field('hmt_tp_080');echo '<p><label>Şehir slug <input name="city" required maxlength="64"></label> <label>Dil <select name="lang"><option value="tr">TR</option><option value="en">EN</option></select></label> <label>Marka <select name="brand">';foreach(HMT_Travel_Widgets_060::CATALOG as $k=>$v)echo '<option value="'.esc_attr($k).'">'.esc_html($v[0]).'</option>';echo '</select></label></p><p><label>Doğrudan marka URL (Kiwi hariç; sorgu parametresiz) <input type="url" name="url" maxlength="2048" class="large-text" autocomplete="off"></label></p><p><label>Rapor ayı <input type="month" name="month"></label></p><p><label><input type="checkbox" name="approved" value="1" required> Proje/marka yetkisi, şehir, dil ve trafik izni doğrulandı; bu manuel API işlemini (rapor için en fazla iki istek) onaylıyorum.</label></p><button class="button button-primary" name="operation" value="link"'.(self::ready()?'':' disabled').'>Bağlantı üret</button> <button class="button" name="operation" value="report"'.(self::ready()?'':' disabled').'>Rapor sorgula</button></form><p>500 üzeri veya eksik sonuçlar gösterilmez. Eski CSV raporları ve widget profilleri değişmez.</p></div>';
    }
}
