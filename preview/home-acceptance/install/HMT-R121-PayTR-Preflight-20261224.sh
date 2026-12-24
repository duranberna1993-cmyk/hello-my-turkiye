#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 2;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ] || exit 1
P=/opt/cpanel/ea-php83/root/usr/bin/php
D=wp-content/plugins/hmt-isletme-sahiplenme/includes
F="$D/membership-commerce.php"
N="$D/paytr-preflight.php"
[ -f "$F" ] && [ ! -L "$F" ] && [ ! -e "$N" ] && [ ! -L "$N" ] || exit 1
printf '%s  %s\n' '28d819f57fd92b5da5c2244e7ef3b4462b2b3ee71604827d76e9efbc2f032c31' "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R121-PAYTR-PREFLIGHT.XXXXXXXX")
export B
cp -p "$F" "$B/original.php"
cp -p "$F" "$B/candidate.php"
cat > "$B/paytr-preflight.php" <<'PHP'
<?php
defined('ABSPATH') || exit;
/**
 * R121: PayTR iFrame protocol preparation, local simulation only.
 * No network request, public callback, stored payment, or entitlement write.
 * Official reference: https://dev.paytr.com/iframe-api
 */
final class HMT_PayTR_Preflight_121 {
    public static function live_enabled(): bool { return false; }
    private static function amount($v): bool { return is_int($v)&&$v>0&&$v<=999999999; }
    private static function oid($v): bool { return is_string($v)&&preg_match('/^[A-Za-z0-9]{1,64}$/D',$v)===1; }
    private static function fail(string $why): void { throw new RuntimeException($why); }
    public static function checkout_fields(array $order,array $buyer,array $merchant): array {
        if(($order['mode']??'')!=='simulation'||!self::oid($order['oid']??null)||!self::amount($order['minor']??null)||($order['currency']??'')!=='TRY')self::fail('Sipariş doğrulanmadı.');
        foreach(['id','key','salt'] as $k)if(!is_string($merchant[$k]??null)||$merchant[$k]==='')self::fail('Test anahtarı eksik.');
        if(!preg_match('/^[0-9]+$/D',$merchant['id']))self::fail('Mağaza numarası geçersiz.');
        if(!is_string($buyer['ip']??null)||!filter_var($buyer['ip'],FILTER_VALIDATE_IP)||!is_string($buyer['email']??null)||strlen($buyer['email'])>100||!filter_var($buyer['email'],FILTER_VALIDATE_EMAIL))self::fail('Test iletişim bilgileri geçersiz.');
        if(!in_array($order['kind']??'',['plus','banner'],true))self::fail('Paket geçersiz.');
        $price=sprintf('%d.%02d',intdiv($order['minor'],100),$order['minor']%100);
        $basket=base64_encode(json_encode([[$order['kind']==='plus'?'HMT Plus':'HMT Sponsor',$price,1]],JSON_THROW_ON_ERROR));
        $f=['merchant_id'=>$merchant['id'],'user_ip'=>$buyer['ip'],'merchant_oid'=>$order['oid'],'email'=>$buyer['email'],'payment_amount'=>(string)$order['minor'],'user_basket'=>$basket,'no_installment'=>'1','max_installment'=>'0','currency'=>'TL','test_mode'=>'1'];
        $raw=implode('',array_values($f));
        $f['paytr_token']=base64_encode(hash_hmac('sha256',$raw.$merchant['salt'],$merchant['key'],true));
        return $f;
    }
    public static function signed_result(array $order,array $post,array $merchant): array {
        if(($order['mode']??'')!=='simulation'||!self::oid($order['oid']??null)||!self::amount($order['minor']??null)||($order['currency']??'')!=='TRY')self::fail('Test siparişi değil.');
        foreach(['merchant_oid','status','total_amount','hash','test_mode','payment_amount','currency','payment_type'] as $k)if(!is_string($post[$k]??null))self::fail('Eksik bildirim.');
        foreach(['key','salt'] as $k)if(!is_string($merchant[$k]??null)||$merchant[$k]==='')self::fail('Test anahtarı eksik.');
        if($post['merchant_oid']!==$order['oid']||!in_array($post['status'],['success','failed'],true)||!preg_match('/^(0|[1-9][0-9]{0,8})$/D',$post['total_amount']))self::fail('Sipariş veya sonuç geçersiz.');
        $expected=base64_encode(hash_hmac('sha256',$post['merchant_oid'].$merchant['salt'].$post['status'].$post['total_amount'],$merchant['key'],true));
        if(!hash_equals($expected,$post['hash']))self::fail('İmza yanlış.');
        // Only this isolated simulation is accepted, including unsigned auxiliary fields.
        // No real settlement endpoint is registered.
        if($post['test_mode']!=='1'||$post['currency']!=='TL'||$post['payment_type']!=='card'||$post['payment_amount']!==(string)$order['minor'])self::fail('Test modu veya tutar uyuşmuyor.');
        if($post['status']==='success'&&(int)$post['total_amount']!==$order['minor'])self::fail('Tahsilat tutarı uyuşmuyor.');
        $state=$post['status']==='success'?'test_paid':'test_failed';
        $old=$order['state']??'';
        if($old!=='test_pending'){
            if($old===$state&&is_string($order['receipt']??null)&&hash_equals($order['receipt'],$expected))return ['state'=>$old,'duplicate'=>true,'receipt'=>$expected];
            self::fail('Sonuçlanmış test siparişi.');
        }
        return ['state'=>$state,'duplicate'=>false,'receipt'=>$expected];
    }
    private static function sim_result(array $order,array $merchant,string $status,string $total): array {
        return ['merchant_oid'=>$order['oid'],'status'=>$status,'total_amount'=>$total,'hash'=>base64_encode(hash_hmac('sha256',$order['oid'].$merchant['salt'].$status.$total,$merchant['key'],true)),'test_mode'=>'1','payment_amount'=>(string)$order['minor'],'currency'=>'TL','payment_type'=>'card'];
    }
    // This returns a simulated effect only. It cannot write membership or a reservation.
    public static function simulated_effect(array $order,array $result): array {
        if(($order['mode']??'')!=='simulation'||($result['state']??'')!=='test_paid'||($result['duplicate']??true)!==false)return [];
        if(($order['kind']??'')==='plus'){
            if(($order['owner_verified']??false)!==true||($order['days']??0)!==365)return [];
            $d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)($order['start']??''),new DateTimeZone('Europe/Istanbul'));
            if(!$d||$d->format('Y-m-d')!==$order['start'])return [];
            return ['simulation'=>true,'kind'=>'plus','start'=>$d->format('Y-m-d'),'end_inclusive'=>$d->modify('+364 days')->format('Y-m-d')];
        }
        if(($order['kind']??'')==='banner'&&($order['slot_held']??false)===true&&($order['scope_approved']??false)===true&&($order['hold_current']??false)===true){
            $months=$order['months']??0;
            if(!is_int($months)||!in_array($months,[1,3,6,9,12],true)||!class_exists('HMT_Banner_Reservations_116'))return [];
            $end=HMT_Banner_Reservations_116::end_exclusive((string)$order['start'],$months);
            return ['simulation'=>true,'kind'=>'banner','start'=>$order['start'],'end_exclusive'=>$end];
        }
        return [];
    }
    public static function tests(): array {
        // Fictional data and random local keys. Never real merchant credentials.
        $m=['id'=>'1','key'=>bin2hex(random_bytes(32)),'salt'=>bin2hex(random_bytes(32))];
        $plus=['mode'=>'simulation','oid'=>'HMTTESTPLUS121','minor'=>79000,'currency'=>'TRY','kind'=>'plus','state'=>'test_pending','owner_verified'=>true,'days'=>365,'start'=>'2026-12-25'];
        $gold=['mode'=>'simulation','oid'=>'HMTTESTGOLD121','minor'=>285000,'currency'=>'TRY','kind'=>'banner','state'=>'test_pending','scope_approved'=>true,'slot_held'=>true,'hold_current'=>true,'months'=>3,'start'=>'2026-12-25'];
        $buyer=['email'=>'test@example.invalid','ip'=>'192.0.2.1'];
        $r=[];$test=static function($name,callable $run)use(&$r){try{$r[$name]=$run()===true;}catch(Throwable $e){$r[$name]=false;}};
        $reject=static function(callable $run):bool{try{$run();return false;}catch(RuntimeException $e){return true;}};
        $p=self::sim_result($plus,$m,'success','79000');
        $g=self::sim_result($gold,$m,'success','285000');
        $test('Tahsilat kapalı',fn()=>!self::live_enabled());
        $test('Plus ödeme isteği',function()use($plus,$buyer,$m){$f=self::checkout_fields($plus,$buyer,$m);return $f['payment_amount']==='79000'&&$f['test_mode']==='1'&&$f['no_installment']==='1'&&strlen($f['paytr_token'])===44;});
        $test('Gold fiyat anlık kaydı',fn()=>self::checkout_fields($gold,$buyer,$m)['payment_amount']==='285000');
        $test('Plus imzalı başarı',fn()=>self::signed_result($plus,$p,$m)['state']==='test_paid');
        $test('Gold imzalı başarı',fn()=>self::signed_result($gold,$g,$m)['state']==='test_paid');
        $test('Yanlış imza reddi',fn()=>$reject(fn()=>self::signed_result($plus,array_replace($p,['hash'=>'fake']),$m)));
        $test('Yanlış tutar reddi',fn()=>$reject(fn()=>self::signed_result($plus,self::sim_result($plus,$m,'success','79001'),$m)));
        $test('Yanlış sipariş reddi',fn()=>$reject(fn()=>self::signed_result($gold,$p,$m)));
        $test('Gerçek mod reddi',fn()=>$reject(fn()=>self::signed_result($plus,array_replace($p,['test_mode'=>'0']),$m)));
        $test('Para birimi reddi',fn()=>$reject(fn()=>self::signed_result($plus,array_replace($p,['currency'=>'USD']),$m)));
        $test('Başarısız ödeme',fn()=>self::signed_result($plus,self::sim_result($plus,$m,'failed','0'),$m)['state']==='test_failed');
        $done=self::signed_result($plus,$p,$m);$closed=array_replace($plus,['state'=>$done['state'],'receipt'=>$done['receipt']]);
        $test('Tekrarlanan bildirim',fn()=>self::signed_result($closed,$p,$m)['duplicate']===true&&self::simulated_effect($closed,self::signed_result($closed,$p,$m))===[]);
        $test('Sonuç değiştirilemez',fn()=>$reject(fn()=>self::signed_result($closed,self::sim_result($plus,$m,'failed','0'),$m)));
        $test('365 gün simülasyonu',fn()=>self::simulated_effect($plus,$done)['end_inclusive']==='2027-12-24');
        $test('Sahipsiz üyelik reddi',fn()=>self::simulated_effect(array_replace($plus,['owner_verified'=>false]),$done)===[]);
        $test('Gold takvim simülasyonu',fn()=>self::simulated_effect($gold,self::signed_result($gold,$g,$m))['end_exclusive']==='2027-03-25');
        $test('Süresi dolan ayırma reddi',fn()=>self::simulated_effect(array_replace($gold,['hold_current'=>false]),self::signed_result($gold,$g,$m))===[]);
        $test('Uygun olmayan reklam reddi',fn()=>self::simulated_effect(array_replace($gold,['scope_approved'=>false]),self::signed_result($gold,$g,$m))===[]);
        $test('Gerçek hak yazma yok',fn()=>self::simulated_effect(array_replace($plus,['mode'=>'live']),$done)===[]);
        return $r;
    }
    public static function panel(): void {
        if(!current_user_can('manage_options'))return;
        echo '<hr><h2>PayTR iFrame ödeme hazırlığı</h2><div class="notice notice-info inline"><p><strong>Yerel doğrulama · Gerçek PayTR bağlantısı kapalı.</strong> Kart bilgisi alınmaz, ödeme sağlayıcısına istek gönderilmez. Üyelik hakkı ve reklam ayırmaları değişmez.</p></div>';
        $url=wp_nonce_url(admin_url('edit.php?post_type=at_biz_dir&page=hmt-membership-commerce&hmt_paytr_preflight=1'),'hmt_paytr_preflight_121');
        echo '<p><a class="button button-primary" href="'.esc_url($url).'">Plus ve Gold ödeme güvenliğini sına</a></p>';
        if(($_GET['hmt_paytr_preflight']??'')!=='1')return;
        if(!isset($_GET['_wpnonce'])||!is_string($_GET['_wpnonce'])||!wp_verify_nonce(wp_unslash($_GET['_wpnonce']),'hmt_paytr_preflight_121'))return;
        try{$r=self::tests();$ok=count(array_filter($r));echo '<p><strong>'.esc_html($ok.'/'.count($r)).' kontrol geçti.</strong></p><ul>';foreach($r as $label=>$pass)echo '<li>'.esc_html(($pass?'✓ ':'✗ ').$label).'</li>';echo '</ul>';}catch(Throwable $e){echo '<p>Yerel doğrulama durduruldu.</p>';}
    }
}
PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
$f=getenv('B').'/candidate.php';$s=file_get_contents($f);
$a="defined('ABSPATH') || exit;";
$b=$a."\nrequire_once __DIR__.'/paytr-preflight.php';";
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
$a='if(isset($messages[$msg]))';$b='HMT_PayTR_Preflight_121::panel();'."\n        ".$a;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R121_ADAY_OK | GERCEK_ODEME_KAPALI | YENI_EKLENTI_YOK\n";
PHP
"$P" -l "$B/candidate.php"
"$P" -l "$B/paytr-preflight.php"
cat > "$B/test.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
if(!function_exists('hmt_membership_pause_mail')||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
if(!class_exists('HMT_PayTR_Preflight_121'))require getenv('B').'/paytr-preflight.php';
$r=HMT_PayTR_Preflight_121::tests();
foreach($r as $name=>$pass)if(!$pass){echo "R121_TEST_RED | $name\n";exit(1);}
if(count($r)!==19||HMT_PayTR_Preflight_121::live_enabled())exit(1);
echo "R121_TEST_OK | 19/19 | YEREL_SIMULASYON | GERCEK_ODEME_YOK | MAIL_KORUMA_AKTIF\n";
PHP
"$P" "$B/test.php"
if [ "$MODE" = --check ]; then echo "R121_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B"; exit 0; fi
cmp -s "$F" "$B/original.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"; if [ -f "$N" ] && cmp -s "$N" "$B/paytr-preflight.php"; then rm -f "$N"; fi; echo "R121_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
cp -p "$B/paytr-preflight.php" "$B/module-install.php"
chmod --reference="$F" "$B/module-install.php"
mv "$B/module-install.php" "$N"
mv -f "$B/candidate.php" "$F"
"$P" -l "$N"
"$P" -l "$F"
"$P" "$B/test.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_PayTR_Preflight_121')||HMT_PayTR_Preflight_121::live_enabled())exit(1);
echo "R121_RUNTIME_OK | KART_YOK | DIS_ISTEK_YOK | GERCEK_HAK_YOK\n";
PHP
trap - EXIT
sha256sum "$F" "$N"
echo "R121_OK | YEDEK=$B"
