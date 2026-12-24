#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 2;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
D=wp-content/plugins/hmt-isletme-sahiplenme/includes
F="$D/membership-commerce.php"
N="$D/paytr-preflight.php"
for f in "$F" "$N"; do [ -f "$f" ] && [ ! -L "$f" ]; done
printf '%s  %s\n' 'e0a3b922919b42064013377e377ce00da16123f315448601a21e6d1a8bc5cacf' "$F" '85d53fd2f0e53d9789e976dcc511d11fff06c0a0aa595d851d589c5030e6cd7f' "$N" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R122-PAYMENT-SNAPSHOTS.XXXXXXXX")
export B
cp -p "$F" "$B/commerce-original.php"
cp -p "$N" "$B/preflight-original.php"
cp -p "$F" "$B/commerce-candidate.php"
cp -p "$N" "$B/preflight-candidate.php"
cat > "$B/snapshot-body.txt" <<'PHP'

/**
 * R122: immutable quote preparation on an existing private request.
 * PREPARED_NOT_PAYABLE is not a payment or an entitlement.
 */
final class HMT_Payment_Snapshot_122 {
    const META='_hmt_payment_snapshots_122';
    public static function boot(): void {
        add_action('admin_post_hmt_payment_prepare_122',[__CLASS__,'handle']);
    }
    private static function fail(string $m): void {throw new RuntimeException($m);}
    private static function safe(): bool {
        return class_exists('HMT_PayTR_Preflight_121')&&!HMT_PayTR_Preflight_121::live_enabled()&&
            HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']===false&&
            function_exists('hmt_membership_pause_mail')&&has_filter('pre_wp_mail','hmt_membership_pause_mail')!==false;
    }
    private static function marker(string $mode,string $name,string $email): bool {
        return str_ends_with($mode,'_test')||preg_match('/^HMT TEST(?: |$)/i',$name)===1||preg_match('/\.(?:example|invalid|test)$/i',$email)===1;
    }
    private static function owner(int $listing,int $uid): array {
        $p=HMT_Membership_Portal_108::pair($listing);
        if(!$p||$p['tr']!==$listing||$uid<1||!HMT_Membership_Portal_108::owns($p,$uid))self::fail('Doğrulanmış iki dilli işletme sahibi bulunamadı.');
        $u=get_user_by('id',$uid);
        if(!$u||preg_match('/^hmt-test/i',$u->user_login)||self::marker('','',$u->user_email))self::fail('Test hesabına gerçek ödeme hazırlanamaz.');
        return ['listing'=>$listing,'owner'=>$uid];
    }
    public static function derive(int $id,int $listing=0,bool $approved=false,?array $records=null,?int $now=null): array {
        if(!self::safe()||$id<1||get_post_type($id)!==HMT_Membership_Admin_107::ORDER||get_post_status($id)!=='private')self::fail('Ödeme hazırlığı kapalı veya talep bulunamadı.');
        if(!$approved)self::fail('Yönetici uygunluk kontrolü gerekli.');
        $get=static fn($k)=>(string)get_post_meta($id,$k,true);
        $mode=$get('_hmt_order_mode');$state=$get('_hmt_order_state');$plan=$get('_hmt_order_plan');
        $raw=$get('_hmt_order_price_minor');
        if(!preg_match('/^[1-9][0-9]{0,8}$/D',$raw)||$get('_hmt_order_currency')!=='TRY')self::fail('Talebin kesin fiyatı bulunamadı.');
        $minor=(int)$raw;$test=self::marker($mode,$get('_hmt_banner_business'),$get('_hmt_banner_email'));
        $base=['request'=>$id,'mode'=>$mode,'plan'=>$plan,'minor'=>$minor,'currency'=>'TRY','test'=>$test];
        if($mode==='interest'){
            if($state!=='interest_reviewed'||$plan!=='plus'||$get('_hmt_order_days')!=='365')self::fail('Plus talebi incelenmemiş.');
            $root=(int)$get('_hmt_order_listing_id');$uid=(int)get_post_field('post_author',$id);
            if($listing&&$listing!==$root)self::fail('İşletme değiştirilemez.');
            return $base+['kind'=>'plus','days'=>365]+self::owner($root,$uid);
        }
        if(in_array($mode,['plus_contact_interest','plus_contact_interest_test'],true)){
            if($state!=='banner_interest_reviewed'||$plan!=='plus_12'||$get('_hmt_banner_scope')!=='membership_plus')self::fail('Plus talebi incelenmemiş.');
            if($test){
                if($listing!==0)self::fail('Test talebi gerçek işletmeye bağlanamaz.');
                return $base+['kind'=>'plus','days'=>365,'listing'=>0,'owner'=>0];
            }
            $email=$get('_hmt_banner_email');
            $u=is_email($email)?get_user_by('email',$email):false;
            if(!$u||$listing<1)self::fail('Önce talep sahibi hesap ile doğrulanmış işletmeyi eşleştirin.');
            return $base+['kind'=>'plus','days'=>365]+self::owner($listing,(int)$u->ID);
        }
        if(!in_array($mode,['banner_interest','banner_interest_test'],true)||$listing!==0)self::fail('Geçerli reklam talebi bulunamadı.');
        $q=HMT_Banner_Reservations_116::request($id);
        if($test!==$q['test'])self::fail('Test işareti takvimle uyuşmuyor.');
        $records=$records??HMT_Banner_Reservations_116::records();$r=$records[$id]??null;$now=$now??time();
        if(!is_array($r)||!HMT_Banner_Reservations_116::active($r,$now))self::fail('Önce geçerli takvim ayırması oluşturun.');
        if(($r['test']??null)!==$test||($r['amount']??null)!==$minor||($r['order']??null)!==$id||($r['scope']??null)!==$q['scope']||($r['province']??null)!==$q['province']||($r['topic']??null)!==$q['target']||($r['position']??null)!==$q['pos']||($r['plan']??null)!==$q['plan']||!in_array($r['slot']??0,$q['slots'],true))self::fail('Ayırma ile talep uyuşmuyor.');
        $start=(string)($r['start']??'');$end=(string)($r['end']??'');
        $today=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d');
        $key=HMT_Banner_Reservations_116::slot_key($q['province'],$q['target'],$q['pos'],$r['slot'],$test);
        if($end!==HMT_Banner_Reservations_116::end_exclusive($start,$q['months'])||$start<$today||($r['key']??null)!==$key||HMT_Banner_Reservations_116::conflict($records,$key,$start,$end,$now,$id))self::fail('Ayırma süresi veya kart çakışması geçersiz.');
        return $base+['kind'=>'banner','scope'=>$q['scope'],'province'=>$q['province'],'topic'=>$q['target'],'position'=>$q['pos'],'slot'=>$r['slot'],'months'=>$q['months'],'start'=>$start,'end_exclusive'=>$end,'hold_until'=>(int)$r['hold_until'],'hold_created'=>(int)$r['created']];
    }
    public static function fingerprint(array $v): string {return hash('sha256',json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));}
    public static function prepare(int $id,int $listing,bool $approved): array {
        if(!current_user_can('manage_options')||!self::safe())self::fail('Yetki veya test koruması yok.');
        global $wpdb;
        if($wpdb->query('START TRANSACTION')===false)self::fail('Sipariş kilidi başlatılamadı.');
        try{
            // Same lock order as the reservation scheduler: calendar first, then order.
            $cal=$wpdb->get_var($wpdb->prepare("SELECT option_id FROM {$wpdb->options} WHERE option_name=%s FOR UPDATE",HMT_Banner_Reservations_116::KEY));
            if(!$cal)self::fail('Takvim kilidi bulunamadı.');
            $row=$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID=%d FOR UPDATE",$id));
            if((int)$row!==$id)self::fail('Talep kilidi bulunamadı.');
            wp_cache_delete($id,'post_meta');wp_cache_delete($id,'posts');
            $v=self::derive($id,$listing,$approved);$fp=self::fingerprint($v);
            $all=get_post_meta($id,self::META,false);
            if(count($all)>1||($all&&!is_array($all[0])))self::fail('Sipariş geçmişi doğrulanamadı.');
            $history=$all?$all[0]:[];
            if(count($history)>20)self::fail('Sipariş geçmişi sınırı.');
            $last=$history?end($history):null;
            if(is_array($last)&&($last['fingerprint']??'')===$fp){
                if($wpdb->query('COMMIT')===false)self::fail('Sipariş işlemi tamamlanamadı.');
                return $last;
            }
            if(count($history)>=20)self::fail('Sipariş geçmişi dolu.');
            $snapshot=['state'=>'prepared_not_payable','merchant_oid'=>'HMT'.$id.bin2hex(random_bytes(12)),'fingerprint'=>$fp,'quote'=>$v,'prepared_at'=>time(),'prepared_by'=>get_current_user_id()];
            $history[]=$snapshot;
            $ok=$all?update_post_meta($id,self::META,$history,$all[0]):add_post_meta($id,self::META,$history,true);
            if(!$ok||get_post_meta($id,self::META,true)!==$history)self::fail('Sipariş hazırlığı doğrulanamadı.');
            if($wpdb->query('COMMIT')===false)self::fail('Sipariş işlemi tamamlanamadı.');
            wp_cache_delete($id,'post_meta');
            return $snapshot;
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete($id,'post_meta');throw $e;}
    }
    private static function url(): string {return admin_url('edit.php?post_type=at_biz_dir&page=hmt-membership-commerce');}
    public static function handle(): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        check_admin_referer('hmt_payment_prepare_122');
        $id=isset($_POST['order'])&&is_scalar($_POST['order'])?absint($_POST['order']):0;
        $listing=isset($_POST['listing'])&&is_scalar($_POST['listing'])?absint($_POST['listing']):0;
        try{self::prepare($id,$listing,($_POST['approved']??'')==='1');}catch(RuntimeException $e){wp_die(esc_html($e->getMessage()),'',422);}catch(Throwable $e){wp_die('Ödeme hazırlığı durduruldu.','',500);}
        wp_safe_redirect(add_query_arg('hmt_prepared',$id,self::url()).'#hmt-payment-snapshot-122');exit;
    }
    public static function panel(): void {
        if(!current_user_can('manage_options')||!self::safe())return;
        $ids=get_posts(['post_type'=>HMT_Membership_Admin_107::ORDER,'post_status'=>'private','fields'=>'ids','posts_per_page'=>30,'no_found_rows'=>true,'orderby'=>'ID','order'=>'DESC','meta_query'=>[['key'=>'_hmt_order_state','value'=>['interest_reviewed','banner_interest_reviewed'],'compare'=>'IN']]]);
        echo '<hr><section id="hmt-payment-snapshot-122"><h2>Ödeme siparişi hazırlığı</h2><p>İncelenmiş teklifin tutarı ve varsa geçerli reklam ayırması kaydedilir. Bu işlem ödeme almaz, üyelik açmaz, reklam yayınlamaz. Vergi ve ödeme sağlayıcısı onayı bekleniyor.</p>';
        if(!$ids){echo '<p>İncelenmiş talep yok.</p></section>';return;}
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_payment_prepare_122">';
        wp_nonce_field('hmt_payment_prepare_122');
        echo '<p><label>İncelenmiş talep <select name="order" required><option value="">Seçin</option>';
        foreach($ids as $id){$minor=(int)get_post_meta($id,'_hmt_order_price_minor',true);$business=(string)get_post_meta($id,'_hmt_banner_business',true);
            echo '<option value="'.esc_attr($id).'">'.esc_html('#'.$id.' · '.($business?:get_the_title($id)).' · '.number_format($minor/100,2,',','.').' TL').'</option>';}
        echo '</select></label></p><p><label>Doğrulanmış TR işletme ID (yalnızca dışarıdan gelen gerçek Plus talebi): <input type="number" min="0" name="listing" value="0"></label></p><p><label><input type="checkbox" name="approved" value="1" required> İşletme/talep ve teklif uygunluğunu kontrol ettim; reklamsa sektör ve içerik reklam kurallarına uygun. Test talebi ise gerçek işletmeye bağlanmayacak.</label></p>';
        submit_button('Ödeme hazırlığını kaydet (tahsilat kapalı)');echo '</form>';
        echo '<h3>Son hazırlıklar</h3><table class="widefat striped"><thead><tr><th>Talep</th><th>Bedel</th><th>Paket ve süre</th><th>Durum</th></tr></thead><tbody>';
        $shown=0;
        foreach($ids as $id){
            $h=get_post_meta($id,self::META,true);if(!is_array($h)||!$h)continue;
            $s=end($h);if(!is_array($s)||!is_array($s['quote']??null))continue;
            $q=$s['quote'];$valid=false;
            try{$v=self::derive($id,(int)($q['listing']??0),true);$valid=hash_equals((string)($s['fingerprint']??''),self::fingerprint($v));}catch(Throwable $e){}
            $term=$q['kind']==='plus'?'Plus · 365 gün':('Banner · '.$q['months'].' ay · '.$q['start'].' / '.$q['end_exclusive'].' (hariç)');
            echo '<tr><td>'.esc_html('#'.$id.(!empty($q['test'])?' · TEST':'')).'</td><td>'.esc_html(number_format($q['minor']/100,2,',','.').' TL').'</td><td>'.esc_html($term).'</td><td>'.esc_html($valid?'Hazır · tahsilat kapalı':'Geçersiz/eski hazırlık · yeniden inceleyin').'</td></tr>';$shown++;
        }
        if(!$shown)echo '<tr><td colspan="4">Henüz ödeme hazırlığı yok.</td></tr>';
        echo '</tbody></table></section>';
    }
}
PHP
cat "$B/snapshot-body.txt" >> "$B/preflight-candidate.php"
{ printf '<?php\n'; cat "$B/snapshot-body.txt"; } > "$B/snapshot-test.php"
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
foreach([$wpdb->posts,$wpdb->postmeta,$wpdb->options] as $table){
 $r=$wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$table),ARRAY_A);
 if(!$r||strtolower($r['Engine']??'')!=='innodb')exit(1);
}
$f=getenv('B').'/commerce-candidate.php';$s=file_get_contents($f);
foreach([
 "add_action('init',[__CLASS__,'register_orders'],8);"=>"HMT_Payment_Snapshot_122::boot();\n        add_action('init',[__CLASS__,'register_orders'],8);",
 'HMT_PayTR_Preflight_121::panel();'=>'HMT_PayTR_Preflight_121::panel();'."\n        HMT_Payment_Snapshot_122::panel();"
] as $a=>$b){if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);}
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R122_ADAY_OK | FIYAT_SABIT | TAKVIM_AYIRMA | INNODB | TAHSILAT_YOK\n";
PHP
"$P" -l "$B/commerce-candidate.php"
"$P" -l "$B/preflight-candidate.php"
"$P" -l "$B/snapshot-test.php"
cat > "$B/test.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
if(!class_exists('HMT_Payment_Snapshot_122'))require getenv('B').'/snapshot-test.php';
$t=0;$test=static function($label,$pass)use(&$t){if(!$pass){echo "R122_TEST_RED | $label\n";exit(1);}$t++;};
$reject=static function(callable $f){try{$f();return false;}catch(RuntimeException $e){return true;}};
$before=get_post_meta(62411,HMT_Payment_Snapshot_122::META,true);
$a=HMT_Payment_Snapshot_122::derive(62411,0,true);
$test('plus test',$a['test']===true&&$a['kind']==='plus'&&$a['minor']===79000&&$a['listing']===0&&$a['days']===365);
$test('test gerçek işletmeye bağlanmaz',$reject(fn()=>HMT_Payment_Snapshot_122::derive(62411,10909,true)));
$test('yönetici onayı şart',$reject(fn()=>HMT_Payment_Snapshot_122::derive(62411,0,false)));
$r=HMT_Banner_Reservations_116::records();if(!isset($r[62412])||$r[62412]['state']!=='released')exit(1);
$test('serbest bırakılmış ayırma',$reject(fn()=>HMT_Payment_Snapshot_122::derive(62412,0,true,$r)));
$fake=$r;$now=time();$fake[62412]['state']='held';$fake[62412]['hold_until']=$now+3600;$fake[62412]['created']=$now;
$b=HMT_Payment_Snapshot_122::derive(62412,0,true,$fake,$now);
$test('gold test',$b['test']===true&&$b['kind']==='banner'&&$b['minor']===285000&&$b['slot']===3&&$b['months']===3&&$b['end_exclusive']==='2027-03-25');
$fake[62412]['amount']=1;
$test('fiyat değişikliği reddi',$reject(fn()=>HMT_Payment_Snapshot_122::derive(62412,0,true,$fake,$now)));
$fake[62412]['amount']=285000;$fake[62412]['hold_until']=$now-1;
$test('geçersiz süre reddi',$reject(fn()=>HMT_Payment_Snapshot_122::derive(62412,0,true,$fake,$now)));
$test('ön hazırlık değişmedi',get_post_meta(62411,HMT_Payment_Snapshot_122::META,true)===$before);
$test('takvim değişmedi',HMT_Banner_Reservations_116::records()===$r);
$test('gerçek tahsilat kapalı',!HMT_PayTR_Preflight_121::live_enabled()&&HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']===false);
if($t!==10)exit(1);
echo "R122_TEST_OK | $t/10 | GERCEK_TALEP_VE_TAKVIM_YAZILMADI\n";
PHP
"$P" "$B/test.php"
if [ "$MODE" = --check ]; then echo "R122_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B"; exit 0; fi
cmp -s "$F" "$B/commerce-original.php"
cmp -s "$N" "$B/preflight-original.php"
rollback(){ cp -p "$B/commerce-original.php" "$B/commerce-restore.php" && mv -f "$B/commerce-restore.php" "$F"; cp -p "$B/preflight-original.php" "$B/preflight-restore.php" && mv -f "$B/preflight-restore.php" "$N"; echo "R122_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/preflight-candidate.php" "$N"
mv -f "$B/commerce-candidate.php" "$F"
"$P" -l "$N"; "$P" -l "$F"
"$P" "$B/test.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Payment_Snapshot_122')||has_action('admin_post_hmt_payment_prepare_122',[HMT_Payment_Snapshot_122::class,'handle'])===false||HMT_PayTR_Preflight_121::live_enabled())exit(1);
echo "R122_RUNTIME_OK | SIPARIS_HAZIRLIGI_AKTIF | ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F" "$N"
echo "R122_OK | YEDEK=$B"
