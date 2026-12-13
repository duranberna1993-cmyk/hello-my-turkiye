<?php
if (!defined('ABSPATH')) exit;
/** Private staging promotion drafts. No scripts, public output, API calls, or cron. */
final class HMT_Travel_Promotions_090 {
    const OPTION='hmt_travel_promo_drafts_090';
    const LIMIT=300;
    const PANEL='https://app.travelpayouts.com/tools/promo_codes?source=605422';
    const WL='https://app.travelpayouts.com/whitelabels/web';
    private static function date_ok($v): bool {
        return is_string($v)&&preg_match('/^(20[0-9]{2})-([0-9]{2})-([0-9]{2})$/D',$v,$m)===1&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
    private static function text_ok($v,$max): bool {
        return is_string($v)&&trim($v)===$v&&$v!==''&&strlen($v)<=$max&&preg_match('//u',$v)===1&&!preg_match('/[\x00-\x1f\x7f<>]/',$v);
    }
    public static function normalize($a): ?array {
        if(!HMT_Travel_Hub_030::permitted()||!is_array($a)||($a['approved']??null)!==true)return null;
        $c=HMT_Travel_Widgets_060::scope($a['city']??null,$a['lang']??null,$a['brand']??null);if(!$c)return null;
        // Only explicitly verified partner links; no generated or arbitrary redirects.
        $url=$a['url']??null;if(!HMT_Travel_TP_API_080::partner_ok($url))return null;
        $p=parse_url($url);if(isset($p['query'])||!preg_match('~^/[A-Za-z0-9_-]{1,128}$~D',$p['path']??''))return null;
        if(!self::text_ok($a['title']??null,180)||!self::text_ok($a['terms']??null,800)||!is_string($a['code']??null)||!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$a['code']))return null;
        $start=$a['start']??null;$end=$a['end']??null;
        if(!self::date_ok($start)||!self::date_ok($end)||$end<$start)return null;
        return ['city'=>$c['city'],'lang'=>$c['lang'],'brand'=>$c['brand'],'code'=>$a['code'],'title'=>$a['title'],'terms'=>$a['terms'],'start'=>$start,'end'=>$end,'url'=>$url,'approved'=>true];
    }
    public static function key(array $a): string {return hash('sha256',implode('|',[$a['city'],$a['lang'],$a['brand'],$a['code']]));}
    public static function status(array $r,string $day): string {
        if(!self::date_ok($day)||!self::normalize($r))return 'invalid';
        if($day<$r['start'])return 'scheduled';if($day>$r['end'])return 'expired';return 'preview';
    }
    private static function raw(): array {$a=get_option(self::OPTION,[]);return is_array($a)?$a:[];}
    public static function records(): array {
        if(!HMT_Travel_Hub_030::permitted())return [];
        $out=[];foreach(array_slice(self::raw(),0,self::LIMIT,true) as $k=>$a){$r=self::normalize($a);if($r&&$k===self::key($r))$out[$k]=$r;}return $out;
    }
    public static function save($a): bool {
        $r=self::normalize($a);if(!$r)return false;$k=self::key($r);$all=self::raw();
        if(count($all)>=self::LIMIT&&!isset($all[$k]))return false;if(($all[$k]??null)===$r)return true;
        $all[$k]=$r;return update_option(self::OPTION,$all,false);
    }
    public static function remove($k): bool {
        if(!HMT_Travel_Hub_030::permitted()||!is_string($k)||!preg_match('/^[a-f0-9]{64}$/D',$k))return false;
        $a=self::raw();if(!isset($a[$k]))return true;unset($a[$k]);return update_option(self::OPTION,$a,false);
    }
    public static function menu(): void {
        if(HMT_Travel_Hub_030::permitted())add_management_page('HMT Seyahat Fırsatları','HMT Seyahat Fırsatları','manage_options','hmt-travel-promotions',[self::class,'page']);
    }
    public static function page(): void {
        if(!HMT_Travel_Hub_030::permitted())return;
        $msg='';if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
            check_admin_referer('hmt_promo_090');$get=static function($k){return is_string($_POST[$k]??null)?wp_unslash($_POST[$k]):'';};
            $a=[];foreach(['city','lang','brand','code','title','terms','start','end','url'] as $k)$a[$k]=$get($k);$a['approved']=$get('approved')==='1';
            $ok=$get('operation')==='delete'?self::remove($get('key')):($get('operation')==='save'&&self::save($a));$msg=$ok?'Kaydedildi.':'Reddedildi: izin, kapsam, tarih, bağlantı veya alanları kontrol edin.';
        }
        echo '<div class="wrap"><h1>HMT Seyahat Fırsatları — özel staging</h1><p>Yalnız Travelpayouts panelinden doğrulanan kodlar. ReklamAction ve Rayİst kapalı. Tarihler UTC, bitiş günü dahil. Bu kayıtlar ziyaretçilere yayınlanmaz. Gerçek kampanya yoksa boş bırakın.</p><p><a href="'.esc_attr(self::PANEL).'" rel="noopener noreferrer" target="_blank">Resmî promosyon paneli</a></p><p>'.esc_html($msg).'</p><form method="post">';wp_nonce_field('hmt_promo_090');
        echo '<p><label>Şehir slug <input name="city" required maxlength="64"></label> <label>Dil <select name="lang"><option value="tr">TR</option><option value="en">EN</option></select></label> <label>Marka <select name="brand">';foreach(HMT_Travel_Widgets_060::CATALOG as $k=>$v)echo '<option value="'.esc_attr($k).'">'.esc_html($v[0]).'</option>';echo '</select></label></p>';
        echo '<p><label>Kampanya başlığı <input name="title" required maxlength="180" class="large-text"></label></p><p><label>Kupon kodu <input name="code" required maxlength="64"></label> <label>Başlangıç <input type="date" name="start" required></label> <label>Bitiş (dahil) <input type="date" name="end" required></label></p><p><label>Doğrulanmış kısa ortaklık bağlantısı <input type="url" name="url" class="large-text" required maxlength="2048" autocomplete="off"></label></p><p><label>Gerçek kampanya koşulları <textarea name="terms" required maxlength="800" class="large-text"></textarea></label></p><p><label><input type="checkbox" name="approved" value="1" required> Panelde proje, marka, kupon paylaşımı, web trafiği, şehir, dil, tarihler, takip kodu ve bağlantı doğrulandı.</label></p><button class="button button-primary" name="operation" value="save">Taslağı kaydet</button></form><h2>Doğrulanmış taslaklar</h2>';
        $day=gmdate('Y-m-d');$labels=['preview'=>'Süresi geçerli / özel taslak','scheduled'=>'Başlamadı','expired'=>'Süresi doldu','invalid'=>'Geçersiz'];
        foreach(self::records() as $k=>$r){echo '<div style="border:1px solid #ddd;padding:12px;margin:8px 0"><strong>'.esc_html($r['title']).'</strong> · '.esc_html($r['city'].' / '.$r['lang'].' / '.$r['brand']).'<p>'.esc_html($r['start'].' – '.$r['end'].' · '.$labels[self::status($r,$day)]).'</p><p>'.esc_html($r['terms']).'</p>';if(self::status($r,$day)==='preview')echo '<p>Kod: <code>'.esc_html($r['code']).'</code></p>';echo '<form method="post">';wp_nonce_field('hmt_promo_090');echo '<input type="hidden" name="key" value="'.esc_attr($k).'"><button class="button" name="operation" value="delete">Taslağı kaldır</button></form></div>';}
        echo '<h2>White Label — kurulum hazırlığı</h2><p><a href="'.esc_attr(self::WL).'" target="_blank" rel="noopener noreferrer">White Label yönetimi</a> · <a href="https://support.travelpayouts.com/hc/en-us/articles/26857907357458-Setting-up-a-White-Label-with-Widget-type" target="_blank" rel="noopener noreferrer">Resmî widget kurulum rehberi</a></p><p>Widget türünü seçin; TR ve EN dilini, para birimini, hedef havalimanını ve #A3263A düğme rengini panelde doğrulayın. Ana head kodu, arama formu ve sonuç kodu ayrı parçalar halinde alınır. Bu sürüm bunları çalıştırmaz, saklamaz veya DNS değiştirmez. Otel araması ayrı yetki gerektirir; ziyaretçi yayını kapalıdır.</p><p>Otomatik komisyon aktarımı: gerçek API şeması ve hesap kapsamı doğrulanana kadar cron kurulmaz.</p></div>';
    }
}
