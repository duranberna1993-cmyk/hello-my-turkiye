#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) echo 'KULLANIM: --check veya --apply';exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-central-banner/hmt-central-banner.php
N=wp-content/plugins/hmt-central-banner/reservation-calendar.php
M=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
A=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-commerce.php
printf '%s  %s\n' \
 '4191d6e65441dc34a00983fc8b5222ea16b017c35696c40e16ed944748ad00f6' "$F" \
 '13078beb1aaa1460f666d6f2f89123f03ee3fc8f760fe64a19445dcb542609d8' "$M" \
 '28d819f57fd92b5da5c2244e7ef3b4462b2b3ee71604827d76e9efbc2f032c31' "$A" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ] && [ -f "$M" ] && [ ! -L "$M" ] && [ ! -e "$N" ] && [ ! -L "$N" ]
B=$(mktemp -d "$HOME/HMT-R116-RESERVATIONS.XXXXXXXX")
export F N M A B
cp -p "$F" "$B/banner-before.php"
cp -p "$M" "$B/portal-before.php"
cp -p "$F" "$B/banner-candidate.php"
cp -p "$M" "$B/portal-candidate.php"
cat >"$B/reservation-calendar.php" <<'R116_PHP'
<?php
defined('ABSPATH') || exit;
/**
 * R116: Private preliminary banner reservations. No payment, entitlement, email
 * or public banner writes. Dates use Türkiye civil dates; exclusive end.
 */
final class HMT_Banner_Reservations_116 {
    const KEY='hmtcb_v13_reservations_v1';
    const PAGE='hmt-banner-takvimi';
    const LIMIT=10000;
    public static function init(): void {
        add_action('admin_menu',[__CLASS__,'menu'],20);
        add_action('admin_post_hmt_banner_hold_116',[__CLASS__,'handle']);
    }
    public static function menu(): void {
        add_submenu_page('hmtcb-pilot','HMT Reklam Takvimi','Reklam Takvimi','manage_options',self::PAGE,[__CLASS__,'page']);
    }
    public static function url(int $id=0): string {
        $args=['page'=>self::PAGE];
        if($id>0)$args['request']=$id;
        return add_query_arg($args,admin_url('admin.php'));
    }
    private static function valid_date(string $v): bool {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)===1&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
    public static function end_exclusive(string $start,int $months): string {
        if(!self::valid_date($start)||!in_array($months,[1,3,6,9,12],true))throw new RuntimeException('Geçersiz tarih veya paket süresi.');
        $dt=new DateTimeImmutable($start,new DateTimeZone('Europe/Istanbul'));
        $month=$dt->modify('first day of this month')->modify('+'.$months.' months');
        return $month->setDate((int)$month->format('Y'),(int)$month->format('m'),min((int)$dt->format('d'),(int)$month->format('t')))->format('Y-m-d');
    }
    public static function overlap(string $start,string $end,string $s,string $e): bool {
        return $start<$e && $s<$end;
    }
    public static function active(array $r,int $now): bool {
        return ($r['state']??'')==='held' && (int)($r['hold_until']??0)>$now;
    }
    public static function slot_key(string $province,string $topic,string $pos,int $slot,bool $test): string {
        return ($test?'test':'live').'|'.$province.'|'.$topic.'|'.$pos.'|'.$slot;
    }
    public static function conflict(array $records,string $key,string $start,string $end,int $now,int $id=0): bool {
        foreach($records as $r){
            if(!is_array($r))throw new RuntimeException('Takvim kaydı bozuk.');
            if((int)($r['order']??0)===$id)continue;
            if(($r['key']??'')===$key && self::active($r,$now) && self::overlap($start,$end,(string)$r['start'],(string)$r['end']))return true;
        }
        return false;
    }
    private static function today(): string {
        return (new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    }
    public static function request(int $id): array {
        if($id<1||get_post_type($id)!=='hmt_member_order'||get_post_status($id)!=='private')throw new RuntimeException('Ön talep bulunamadı.');
        $get=static fn($k)=>(string)get_post_meta($id,$k,true);
        $mode=$get('_hmt_order_mode');
        if(!in_array($mode,['banner_interest','banner_interest_test'],true)||$get('_hmt_order_state')!=='banner_interest_reviewed')throw new RuntimeException('Önce banner ön talebini inceleyin.');
        $scope=$get('_hmt_banner_scope');$plan=$get('_hmt_order_plan');$city=$get('_hmt_banner_city');$topic=$get('_hmt_banner_topic');$pos=$get('_hmt_banner_position');
        if(!class_exists('HMT_Membership_Portal_108')||!HMT_Membership_Portal_108::banner_request_scope_valid($scope,$plan,$city,$topic,$pos))throw new RuntimeException('Paket veya alan artık uygun değil.');
        if($scope==='national_home'||$scope==='cities'){$province='turkiye';$target=$scope==='cities'?'cities':'home';$slots=[1,2,3];}
        elseif($scope==='city_home'||$scope==='city_topic'){$province=$city;$target=$scope==='city_home'?'home':$topic;$slots=$plan==='monthly_1'?[2]:[3];}
        else throw new RuntimeException('Geçersiz banner kapsamı.');
        if(!HMT_Central_Banner_Pilot::campaign_scope($province,$target))throw new RuntimeException('Banner kapsamı hazır değil.');
        // No health topic is independently bookable, including direct POST attempts.
        if(in_array($target,['health','medical','hospitals','private_hospitals','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'],true))throw new RuntimeException('Sağlık reklamlari uygunluk incelemesi gerektirir.');
        $months=(int)$get('_hmt_banner_months');$expected=$plan==='monthly_1'?1:(int)substr($plan,5);
        if($months!==$expected||!in_array($months,[1,3,6,9,12],true))throw new RuntimeException('Paket süresi hatalı.');
        $amount=(int)$get('_hmt_order_price_minor');
        if($amount<=0||$get('_hmt_order_currency')!=='TRY')throw new RuntimeException('Fiyatın yazılı teklifte belirlenmesi gerekli.');
        $start=$get('_hmt_banner_start_preference');
        if(!self::valid_date($start))throw new RuntimeException('Başlangıç tarihi geçersiz.');
        $business=$get('_hmt_banner_business');$email=$get('_hmt_banner_email');
        $test=$mode==='banner_interest_test'||(preg_match('/^HMT TEST(?: |$)/i',$business)===1&&preg_match('/\.example$/i',$email)===1);
        $end=self::end_exclusive($start,$months);
        return compact('scope','plan','province','target','pos','slots','months','amount','start','end','business','test')+['order'=>$id];
    }
    private static function decode($raw): array {
        if(!is_string($raw))throw new RuntimeException('Takvim altyapısı bulunamadı.');
        $v=@unserialize($raw,['allowed_classes'=>false]);
        if(!is_array($v)||count($v)>self::LIMIT)throw new RuntimeException('Takvim verisi doğrulanamadı.');
        return $v;
    }
    public static function records(): array {
        global $wpdb;
        return self::decode($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",self::KEY)));
    }
    private static function transaction(callable $mutate): void {
        global $wpdb;
        if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('Takvim kilidi başlatılamadı.');
        try{
            $row=$wpdb->get_row($wpdb->prepare("SELECT option_id,option_value FROM {$wpdb->options} WHERE option_name=%s FOR UPDATE",self::KEY),ARRAY_A);
            if(!$row)throw new RuntimeException('Takvim kaydı eksik.');
            $records=self::decode($row['option_value']);
            $next=$mutate($records);
            if(!is_array($next)||count($next)>self::LIMIT)throw new RuntimeException('Takvim kapasitesi doldu; arşivleme gerekiyor.');
            $v=serialize($next);
            if($wpdb->update($wpdb->options,['option_value'=>$v],['option_id'=>(int)$row['option_id']],['%s'],['%d'])===false)throw new RuntimeException('Takvim kaydedilemedi.');
            if($wpdb->query('COMMIT')===false)throw new RuntimeException('Takvim kaydı tamamlanamadı.');
            wp_cache_delete(self::KEY,'options');
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function reserve(int $id,int $slot,string $start): void {
        if(!current_user_can('manage_options'))throw new RuntimeException('Yetki yok.');
        self::transaction(static function($records)use($id,$slot,$start){
            $q=self::request($id);
            $today=self::today();
            if(!in_array($slot,$q['slots'],true)||!self::valid_date($start)||$start<$today||$start>(new DateTimeImmutable($today))->modify('+1 year')->format('Y-m-d'))throw new RuntimeException('Kart veya başlangıç tarihi geçersiz.');
            $end=self::end_exclusive($start,$q['months']);$now=time();
            if(isset($records[$id])&&self::active($records[$id],$now))throw new RuntimeException('Bu talebin zaten geçerli bir ayırması var.');
            $key=self::slot_key($q['province'],$q['target'],$q['pos'],$slot,$q['test']);
            if(self::conflict($records,$key,$start,$end,$now,$id))throw new RuntimeException('Bu reklam kartı seçilen tarihlerde ayrılmış. Başka tarih veya kart seçin.');
            // Legacy paid assignments must never be bypassed by the scheduler.
            $old=get_option('hmtcb_v13_group_'.$q['province'].'_'.$q['target'].'_'.$q['pos'],[]);
            if(!is_array($old))throw new RuntimeException('Mevcut banner grubu geçersiz.');
            $r=$old[$slot-1]??[];
            if(!$q['test']&&is_array($r)&&!empty($r['verified'])&&absint($r['id']??0)){
                $os=(string)($r['start']??'');$oe=(string)($r['end']??'');
                if(!self::valid_date($os)||!self::valid_date($oe)||self::overlap($start,$end,$os,(new DateTimeImmutable($oe))->modify('+1 day')->format('Y-m-d')))throw new RuntimeException('Mevcut onaylı banner atamasıyla çakışıyor.');
            }
            $records[$id]=['order'=>$id,'key'=>$key,'scope'=>$q['scope'],'province'=>$q['province'],'topic'=>$q['target'],'position'=>$q['pos'],'slot'=>$slot,'plan'=>$q['plan'],'amount'=>$q['amount'],'start'=>$start,'end'=>$end,'state'=>'held','test'=>$q['test'],'hold_until'=>$now+72*3600,'created'=>$now,'by'=>get_current_user_id()];
            return $records;
        });
    }
    public static function release(int $id): void {
        if(!current_user_can('manage_options'))throw new RuntimeException('Yetki yok.');
        self::transaction(static function($records)use($id){
            if(!isset($records[$id])||!self::active($records[$id],time()))throw new RuntimeException('Geçerli ayırma bulunamadı.');
            $records[$id]['state']='released';$records[$id]['released_at']=time();
            return $records;
        });
    }
    public static function handle(): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $id=isset($_POST['order_id'])&&is_scalar($_POST['order_id'])?absint($_POST['order_id']):0;
        check_admin_referer('hmt_banner_hold_116_'.$id);
        $action=isset($_POST['decision'])&&is_string($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
        try{
            if($action==='release')self::release($id);
            elseif($action==='reserve'){
                $slot=isset($_POST['slot'])&&is_scalar($_POST['slot'])?absint($_POST['slot']):0;
                $start=isset($_POST['start'])&&is_string($_POST['start'])?sanitize_text_field(wp_unslash($_POST['start'])):'';
                self::reserve($id,$slot,$start);
            }else throw new RuntimeException('Geçersiz işlem.');
        }catch(Throwable $e){wp_die(esc_html($e->getMessage()),'Reklam takvimi',['response'=>409,'back_link'=>true]);}
        wp_safe_redirect(add_query_arg('hmt_saved','1',self::url($id)));exit;
    }
    private static function area(array $r): string {
        $sc=['national_home'=>'Türkiye ana sayfası','cities'=>'Şehirler sayfası','city_home'=>'İl ana sayfası','city_topic'=>'İl konu sayfası'];
        $text=$sc[$r['scope']]??$r['scope'];
        $topic=$r['topic']??$r['target']??'';
        $p=$r['position']??$r['pos']??'';
        if($r['province']!=='turkiye')$text.=' · '.ucfirst($r['province']).($topic==='home'?'':' · '.$topic);
        return $text.' · '.(['top'=>'Üst','middle'=>'Orta','bottom'=>'Alt'][$p]??$p);
    }
    private static function amount(int $minor): string {return number_format($minor/100,2,',','.').' TL';}
    private static function date_end(string $end): string {return (new DateTimeImmutable($end))->modify('-1 day')->format('d.m.Y');}
    private static function hidden(int $id,string $decision): void {
        echo '<input type="hidden" name="action" value="hmt_banner_hold_116"><input type="hidden" name="order_id" value="'.absint($id).'"><input type="hidden" name="decision" value="'.esc_attr($decision).'">';
        wp_nonce_field('hmt_banner_hold_116_'.$id);
    }
    public static function page(): void {
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>HMT Reklam Takvimi</h1><p>İncelenen talepleri belirli kart ve tarihler için 72 saat geçici ayırın. Bu işlem ödeme almaz, e-posta göndermez ve reklamı yayınlamaz. Test kayıtları gerçek envanterden ayrıdır.</p>';
        if(isset($_GET['hmt_saved']))echo '<div class="notice notice-success"><p>Takvim kaydı güncellendi.</p></div>';
        try{$records=self::records();}catch(Throwable $e){echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div></div>';return;}
        $id=isset($_GET['request'])&&is_scalar($_GET['request'])?absint($_GET['request']):0;
        if($id){
            try{
                $q=self::request($id);$r=$records[$id]??[];
                echo '<h2>Talep #'.absint($id).($q['test']?' · TEST':'').'</h2><p><strong>'.esc_html($q['business']).'</strong> · '.esc_html(self::area($q)).' · '.esc_html($q['months'].' ay · '.self::amount($q['amount'])).'</p>';
                if(self::active($r,time()))echo '<p>Bu talep için geçerli ayırma mevcut. Aşağıdaki takvimden serbest bırakabilirsiniz.</p>';
                else{
                    $initial=max($q['start'],self::today());
                    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';self::hidden($id,'reserve');
                    echo '<label>Reklam kartı <select name="slot">';
                    foreach($q['slots'] as $s)echo '<option value="'.absint($s).'">'.esc_html($s.'. kart'.($q['province']==='turkiye'?' · Kurumsal Gold':($s===2?' · Aylık Sponsor':' · Gold Sponsor'))).'</option>';
                    echo '</select></label> <label>Başlangıç <input type="date" name="start" required min="'.esc_attr(self::today()).'" value="'.esc_attr($initial).'"></label> ';
                    submit_button($q['test']?'Test alanını ayır':'72 saat ayır','primary','submit',false);
                    echo '</form>';
                }
            }catch(Throwable $e){echo '<p>'.esc_html($e->getMessage()).'</p>';}
        }
        echo '<h2>İncelenmiş banner talepleri</h2>';
        $orders=get_posts(['post_type'=>'hmt_member_order','post_status'=>'private','posts_per_page'=>50,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>'_hmt_order_mode','value'=>['banner_interest','banner_interest_test'],'compare'=>'IN'],['key'=>'_hmt_order_state','value'=>'banner_interest_reviewed']]]);
        echo '<table class="widefat striped"><thead><tr><th>Talep</th><th>İşletme</th><th>Alan</th><th>Paket</th><th>İşlem</th></tr></thead><tbody>';
        foreach($orders as $o){try{$q=self::request((int)$o->ID);}catch(Throwable $e){continue;}
            echo '<tr><td>#'.absint($q['order']).($q['test']?' · TEST':'').'</td><td>'.esc_html($q['business']).'</td><td>'.esc_html(self::area($q)).'</td><td>'.esc_html($q['months'].' ay · '.self::amount($q['amount'])).'</td><td><a class="button" href="'.esc_url(self::url($q['order'])).'">'.(self::active($records[$q['order']]??[],time())?'Ayırmayı gör':'Tarihi ve kartı seç').'</a></td></tr>';
        }
        echo '</tbody></table><h2>Takvim / ayırmalar</h2><table class="widefat striped"><thead><tr><th>Talep</th><th>Alan ve kart</th><th>Yayın süresi</th><th>Bedel</th><th>Durum</th><th>Ayırma bitişi (TR)</th><th>İşlem</th></tr></thead><tbody>';
        uasort($records,static fn($a,$b)=>(int)($b['created']??0)<=>(int)($a['created']??0));
        $shown=0;
        foreach($records as $r){if(++$shown>100)break;
            $running=self::active($r,time());$status=$running?'Ödeme bekleyen ayırma':(($r['state']??'')==='released'?'Serbest bırakıldı':'Ayırma süresi doldu');
            echo '<tr><td>#'.absint($r['order']).(!empty($r['test'])?' · TEST':'').'</td><td>'.esc_html(self::area($r).' · '.$r['slot'].'. kart').'</td><td>'.esc_html($r['start'].' – '.self::date_end($r['end'])).'</td><td>'.esc_html(self::amount($r['amount'])).'</td><td>'.esc_html($status).'</td><td>'.esc_html(wp_date('d.m.Y H:i',(int)$r['hold_until'],new DateTimeZone('Europe/Istanbul'))).'</td><td>';
            if($running){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';self::hidden((int)$r['order'],'release');submit_button('Serbest bırak','secondary','submit',false);echo '</form>';}
            echo '</td></tr>';
        }
        if(!$records)echo '<tr><td colspan="7">Henüz ayırma yok.</td></tr>';
        echo '</tbody></table><p>Son 100 takvim kaydı gösterilir. Tüm kayıtlar çakışma kontrolünde değerlendirilir. Gerçek ödeme ve reklam yayını henüz kapalıdır.</p></div>';
    }
}
R116_PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$o=static fn($k)=>$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));
if($o('home')!=='https://hellomyturkiye.com'||$o('siteurl')!=='https://hellomyturkiye.com'||$o('hmtcb_v13_reservations_v1')!==null)exit(1);
$engine=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name=%s',$wpdb->options),ARRAY_A);
if(($engine['Engine']??'')!=='InnoDB')exit(1);
$n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like('hmtcb_v13_group_').'%'));
if($n!==0){echo "DURDURULDU | MEVCUT_GRUP=$n\n";exit(1);}
$b=getenv('B');$f=$b.'/banner-candidate.php';$s=file_get_contents($f);
$replace=static function(&$s,$a,$z){if(substr_count($s,$a)!==1)throw new RuntimeException('Beklenmeyen anchor: '.substr($a,0,90));$s=str_replace($a,$z,$s);};
try{
$replace($s,"if (!defined('ABSPATH')) { exit; }","if (!defined('ABSPATH')) { exit; }\nrequire_once __DIR__.'/reservation-calendar.php';\nHMT_Banner_Reservations_116::init();");
$replace($s,<<<'OLD'
                $prefix='slot['.$pos.']['.$i.']';
OLD
,<<<'NEW'
                $prefix='slot['.$pos.']['.$i.']';
                if($province==='turkiye'||$i>0){
                    // Paid positions belong to the reservation/payment workflow, not editorial assignments.
                    $kind=$province==='turkiye'?'Kurumsal Gold Sponsor':($i===1?'Aylık Sponsor':'Gold Sponsor');
                    echo '<tr><td>'.($i+1).'</td><td>'.esc_html($id?get_the_title($id):'Takvimden ayır').'</td><td>'.esc_html($kind).'</td><td><a class="button" href="'.esc_url(HMT_Banner_Reservations_116::url()).'">Reklam Takvimi</a>';
                    foreach(['id'=>$id,'verified'=>!empty($v['verified'])?'1':'','start'=>$v['start']??'','end'=>$v['end']??''] as $rk=>$rv)echo '<input type="hidden" name="'.esc_attr($prefix.'['.$rk.']').'" value="'.esc_attr($rv).'">';
                    echo '</td><td>'.esc_html($v['start']??'').'</td><td>'.esc_html($v['end']??'').'</td></tr>';
                    continue;
                }
NEW
);
$replace($s,<<<'OLD'
                $verified=($province==='turkiye'||$i>0) && $id && !empty($r['verified']);
OLD
,<<<'NEW'
                $verified=($province==='turkiye'||$i>0) && $id && !empty($r['verified']);
                if($province==='turkiye'||$i>0){
                    if($id!==$oldid||$verified!==((bool)$oldid&&!empty($old[$i]['verified']))||$start!==(string)($old[$i]['start']??'')||$end!==(string)($old[$i]['end']??''))wp_die('Ücretli kartlar yalnızca reklam takvimi ve ödeme onayı üzerinden yönetilir.');
                    $clean[]=$old[$i]??array('id'=>0,'type'=>$type,'verified'=>false,'start'=>'','end'=>'');
                    continue;
                }
NEW
);
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('Banner aday yazimi');
$f=$b.'/portal-candidate.php';$s=file_get_contents($f);
$replace($s,"&&HMT_Central_Banner_Pilot::campaign_scope('turkiye','home');","&&HMT_Central_Banner_Pilot::campaign_scope('turkiye',\$scope==='cities'?'cities':'home');");
$replace($s,<<<'OLD'
            if($state==='banner_interest_pending'){echo
OLD
,<<<'NEW'
            if($scope!=='membership_plus'&&$state==='banner_interest_reviewed'&&class_exists('HMT_Banner_Reservations_116'))echo '<p><a class="button" href="'.esc_url(HMT_Banner_Reservations_116::url($id)).'">Takvimde Ayır</a></p>';
            if($state==='banner_interest_pending'){echo
NEW
);
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('Portal aday yazimi');
echo "R116_ADAY_OK | REKLAM_TAKVIMI | UCRETLI_ESKI_KAYDETME_KILITLI | INNODB\n";
}catch(Throwable $e){echo 'DURDURULDU | '.$e->getMessage()."\n";exit(1);}
PHP
"$P" -l "$B/reservation-calendar.php"
"$P" -l "$B/banner-candidate.php"
"$P" -l "$B/portal-candidate.php"
"$P" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');require getenv('B').'/reservation-calendar.php';
$c='HMT_Banner_Reservations_116';$now=1000;
$a=$c::slot_key('turkiye','home','top',1,false);
$b=$c::slot_key('turkiye','cities','top',1,false);
$t=$c::slot_key('turkiye','home','top',1,true);
$r=['order'=>11,'key'=>$a,'start'=>'2027-01-01','end'=>'2027-04-01','state'=>'held','hold_until'=>2000];
$expired=$r;$expired['hold_until']=1000;
$released=$r;$released['state']='released';
$checks=[
 $c::end_exclusive('2026-12-25',3)==='2027-03-25',
 $c::end_exclusive('2027-01-31',1)==='2027-02-28',
 $c::end_exclusive('2028-01-31',1)==='2028-02-29',
 $c::overlap('2027-01-01','2027-04-01','2027-03-31','2027-05-01'),
 !$c::overlap('2027-01-01','2027-04-01','2027-04-01','2027-05-01'),
 $c::conflict([$r],$a,'2027-03-01','2027-06-01',$now),
 !$c::conflict([$r],$b,'2027-03-01','2027-06-01',$now),
 !$c::conflict([$r],$t,'2027-03-01','2027-06-01',$now),
 !$c::conflict([$expired],$a,'2027-03-01','2027-06-01',$now),
 !$c::conflict([$released],$a,'2027-03-01','2027-06-01',$now),
 !$c::conflict([$r],$a,'2027-04-01','2027-07-01',$now),
 $c::slot_key('duzce','home','middle',2,false)!==$c::slot_key('duzce','home','middle',3,false),
];
try{$c::end_exclusive('2026-02-30',3);$checks[]=false;}catch(Throwable $e){$checks[]=true;}
if(in_array(false,$checks,true))exit(1);
echo 'R116_TEST_OK | '.count($checks).'/'.count($checks)." | CAKISMA | AY_SONU | TEST_AYRI\n";
PHP
if [ "$MODE" = --check ]; then echo "R116_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/banner-before.php"
cmp -s "$M" "$B/portal-before.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){
 cp -p "$B/banner-before.php" "$B/banner-restore.php" && mv -f "$B/banner-restore.php" "$F"
 cp -p "$B/portal-before.php" "$B/portal-restore.php" && mv -f "$B/portal-restore.php" "$M"
 [ ! -f "$N" ] || rm -f "$N"
 "$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME==='hellomyt_yeni'&&$wpdb->prefix==='wpqu_')$wpdb->delete($wpdb->options,['option_name'=>'hmtcb_v13_reservations_v1','option_value'=>'a:0:{}']);
PHP
 echo "R116_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
cp -p "$F" "$B/module-mode.php"
cat "$B/reservation-calendar.php" >"$B/module-mode.php"
mv -f "$B/module-mode.php" "$N"
mv -f "$B/banner-candidate.php" "$F"
mv -f "$B/portal-candidate.php" "$M"
"$P" -l "$N"
"$P" -l "$F"
"$P" -l "$M"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!class_exists('HMT_Banner_Reservations_116'))exit(1);
$c='HMT_Banner_Reservations_116';
if(has_action('admin_menu',[$c,'menu'])===false||has_action('admin_post_hmt_banner_hold_116',[$c,'handle'])===false)exit(1);
if(!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
$q=$c::request(62412);
if(!$q['test']||$q['scope']!=='city_home'||$q['province']!=='duzce'||$q['slots']!==[3]||$q['amount']!==285000||$q['months']!==3)exit(1);
if(!add_option($c::KEY,[], '', false)||$c::records()!==[])exit(1);
echo "R116_RUNTIME_OK | TEST_TALEBI_62412 | SLOT=3 | FİYAT=2850 | TAKVIM_BOS | MAIL_VE_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F" "$M" "$N"
echo "R116_OK | YEDEK=$B"
