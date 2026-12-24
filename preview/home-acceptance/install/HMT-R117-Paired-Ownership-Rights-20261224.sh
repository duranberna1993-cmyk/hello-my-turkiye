#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
T=wp-content/plugins/hmt-central-core/modules/integrated-pilot/includes/zonguldak-listing-tier.php
C=wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
M=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
printf '%s  %s\n' \
 '3d505e9a3b3c5e66c73caeb9cb9daf8c140573d67f774c63422cc53a7eb1cafe' "$T" \
 'ada7f0afbea1f655fa08f9d9a21f979dff0be1d3f5f82b5b4c121ee490fe0b50' "$C" \
 '0b96f7c6752742a0a14e05bf83688c49f38cfb9b3d2080ee4caff55c1011d4cf' "$M" | sha256sum -c -
for f in "$T" "$C" "$M";do [ -f "$f" ] && [ ! -L "$f" ] || exit 1;done
B=$(mktemp -d "$HOME/HMT-R117-PAIRED-OWNERSHIP.XXXXXXXX")
export T C M B
cp -p "$T" "$B/tier-before.php";cp -p "$T" "$B/tier-candidate.php"
cp -p "$C" "$B/claim-before.php";cp -p "$C" "$B/claim-candidate.php"
cp -p "$M" "$B/portal-before.php";cp -p "$M" "$B/portal-candidate.php"
cat >"$B/helpers.txt" <<'R117_HELPERS'
    private static function claim_pair($listing_id): ?array {
        if(!class_exists('HMT_Membership_Portal_108'))return null;
        $pair=HMT_Membership_Portal_108::pair((int)$listing_id);
        if(!$pair)return null;
        foreach($pair as $id){$p=get_post($id);if(!$p||$p->post_password!=='')return null;}
        return $pair;
    }
    private static function raw_verified($id): int {
        return (int)get_post_meta((int)$id,self::META_VERIFIED,true);
    }
    private static function eligible_pair(array $pair,int $uid=0): bool {
        $a=self::raw_verified($pair['tr']);$b=self::raw_verified($pair['en']);
        if($a||$b)return $a>0&&$a===$b&&HMT_Membership_Portal_108::owns($pair,$a);
        foreach($pair as $id){
            $author=(int)get_post_field('post_author',$id);
            if($author&&$author!==$uid&&!user_can($author,'manage_options'))return false;
        }
        return true;
    }
    private static function is_eligible($listing_id) {
        $pair=self::claim_pair($listing_id);
        return $pair&&self::eligible_pair($pair,get_current_user_id());
    }
    private static function verified_user($listing_id) {
        $pair=self::claim_pair($listing_id);
        if(!$pair)return 0;
        $owner=self::raw_verified($pair['tr']);
        return $owner>0&&HMT_Membership_Portal_108::owns($pair,$owner)?$owner:0;
    }
    private static function pending_for_listing($listing_id) {
        $pair=self::claim_pair($listing_id);if(!$pair)return 0;
        $claim_id=(int)get_post_meta($pair['tr'],'_hmt_claim_pending_request_id',true);
        return $claim_id && get_post_type($claim_id)===self::CPT
            && get_post_status($claim_id)==='private'
            && get_post_meta($claim_id,'_hmt_claim_status',true)==='pending' ? $claim_id : 0;
    }
    private static function my_pending($listing_id,$user_id) {
        $claim=self::pending_for_listing($listing_id);
        return $claim&&(int)get_post_field('post_author',$claim)===(int)$user_id?$claim:0;
    }
    private static function checked_meta(int $id,string $key,$value): void {
        update_post_meta($id,$key,$value);
        if((string)get_post_meta($id,$key,true)!==(string)$value)throw new RuntimeException('Başvuru bilgisi kaydedilemedi.');
    }
    private static function invalidate_pair(array $pair): void {
        foreach($pair as $id){clean_post_cache($id);wp_cache_delete($id,'post_meta');}
        if(class_exists('HMT_Zonguldak_Listing_Tier_300'))HMT_Zonguldak_Listing_Tier_300::flush_cache();
    }
    private static function claim_transaction(int $id,callable $fn) {
        global $wpdb;
        $pair=self::claim_pair($id);
        if(!$pair)throw new RuntimeException('Doğrulanmış Türkçe ve İngilizce işletme eşleşmesi bulunamadı.');
        if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('İşletme kilidi açılamadı.');
        try{
            $ids=array_values($pair);sort($ids,SORT_NUMERIC);
            $locked=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID IN (%d,%d) ORDER BY ID FOR UPDATE",$ids[0],$ids[1]));
            if(array_map('intval',$locked)!==$ids)throw new RuntimeException('İşletme kayıtları kilitlenemedi.');
            self::invalidate_pair($pair);
            if(self::claim_pair($id)!==$pair)throw new RuntimeException('İşletme eşleşmesi değişti.');
            $result=$fn($pair);
            if($wpdb->query('COMMIT')===false)throw new RuntimeException('İşlem tamamlanamadı.');
            self::invalidate_pair($pair);return $result;
        }catch(Throwable $e){$wpdb->query('ROLLBACK');self::invalidate_pair($pair);throw $e;}
    }
    private static function update_owner(int $id,int $uid): void {
        global $wpdb;
        if($wpdb->update($wpdb->posts,['post_author'=>$uid],['ID'=>$id],['%d'],['%d'])===false)throw new RuntimeException('İşletme yetkisi devredilemedi.');
        clean_post_cache($id);
        if((int)get_post_field('post_author',$id)!==$uid)throw new RuntimeException('İşletme yetkisi doğrulanamadı.');
    }
R117_HELPERS
cat >"$B/submit.txt" <<'R117_SUBMIT'
        try{
            $claim=self::claim_transaction($id,static function($pair)use($id,$uid,$relation,$phone,$evidence){
                if(!self::eligible_pair($pair,$uid)||self::verified_user($id)||self::pending_for_listing($id))throw new RuntimeException('İşletme sahipliği zaten doğrulanmış veya incelemede.');
                $canonical=(int)$pair['tr'];
                $claim=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Sahiplenme talebi – '.get_the_title($canonical).' – '.current_time('mysql')],true);
                if(is_wp_error($claim)||!$claim)throw new RuntimeException('Başvuru oluşturulamadı.');
                foreach(['_hmt_claim_listing_id'=>$canonical,'_hmt_claim_requested_listing_id'=>$id,'_hmt_claim_user_id'=>$uid,'_hmt_claim_status'=>'pending','_hmt_claim_relation'=>$relation,'_hmt_claim_phone'=>$phone,'_hmt_claim_evidence'=>$evidence] as $key=>$value)self::checked_meta((int)$claim,$key,$value);
                // A single canonical lock, serialized by the two listing row locks.
                if(!add_post_meta($canonical,'_hmt_claim_pending_request_id',(int)$claim,true))throw new RuntimeException('İşletme için bekleyen talep var.');
                return (int)$claim;
            });
        }catch(Throwable $e){wp_die(esc_html(self::text($lang,'Başvuru yapılamadı: '.$e->getMessage(),'The application could not be submitted. Please review the listing.')),'',409);}
R117_SUBMIT
cat >"$B/decide.txt" <<'R117_DECIDE'
    public static function decide() {
        if(!self::is_test_site()||!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $claim_id=isset($_POST['claim_id'])&&is_scalar($_POST['claim_id'])?absint($_POST['claim_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])&&is_string($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if(!$claim_id||!wp_verify_nonce($nonce,'hmt_claim_decide_'.$claim_id)||get_post_type($claim_id)!==self::CPT||get_post_status($claim_id)!=='private')wp_die('Talep doğrulanamadı.','',403);
        $decision=isset($_POST['decision'])&&is_string($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
        if(!in_array($decision,['approve','decline'],true))wp_die('Karar geçersiz.','',422);
        if($decision==='approve'&&empty($_POST['verified_by_admin']))wp_die('Bağımsız doğrulama yapılmadan sahiplik devredilemez.','',422);
        $listing_id=(int)get_post_meta($claim_id,'_hmt_claim_listing_id',true);
        $uid=(int)get_post_meta($claim_id,'_hmt_claim_user_id',true);
        $note=isset($_POST['admin_note'])&&is_string($_POST['admin_note'])?substr(sanitize_text_field(wp_unslash($_POST['admin_note'])),0,500):'';
        try{
            $status=self::claim_transaction($listing_id,static function($pair)use($claim_id,$listing_id,$uid,$decision,$note){
                clean_post_cache($claim_id);wp_cache_delete($claim_id,'post_meta');
                if((int)$pair['tr']!==$listing_id||get_post_meta($claim_id,'_hmt_claim_status',true)!=='pending'||self::pending_for_listing($listing_id)!==$claim_id||$uid<1||!get_userdata($uid)||!self::eligible_pair($pair,$uid))throw new RuntimeException('Başvuru artık geçerli değil.');
                if($decision==='approve'){
                    if(self::raw_verified($pair['tr'])||self::raw_verified($pair['en']))throw new RuntimeException('İşletmede zaten doğrulanmış sahiplik var.');
                    foreach($pair as $id){
                        $old=(int)get_post_field('post_author',$id);
                        self::update_owner($id,$uid);
                        self::checked_meta($id,self::META_ORIGINAL_AUTHOR,$old);
                        self::checked_meta($id,self::META_VERIFIED,$uid);
                        self::checked_meta($id,self::META_VERIFIED_AT,current_time('mysql',true));
                        self::checked_meta($id,'_hmt_claim_approved_claim_id',$claim_id);
                    }
                    if(!HMT_Membership_Portal_108::owns($pair,$uid))throw new RuntimeException('İki dilde sahiplik doğrulanamadı.');
                }
                $new=$decision==='approve'?'approved':'declined';
                self::checked_meta($claim_id,'_hmt_claim_status',$new);
                if(!delete_post_meta($pair['tr'],'_hmt_claim_pending_request_id',$claim_id))throw new RuntimeException('Başvuru kilidi kaldırılamadı.');
                self::checked_meta($claim_id,'_hmt_claim_reviewed_by',get_current_user_id());
                self::checked_meta($claim_id,'_hmt_claim_reviewed_at',current_time('mysql',true));
                self::checked_meta($claim_id,'_hmt_claim_admin_note',$note);
                return $new;
            });
        }catch(Throwable $e){clean_post_cache($claim_id);wp_die(esc_html($e->getMessage()),'',409);}
        wp_safe_redirect(add_query_arg('hmt_result','Başvuru #'.$claim_id.($status==='approved'?' iki dilde onaylandı':' reddedildi'),self::admin_url()));exit;
    }
    public static function revoke() {
        if(!self::is_test_site()||!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $claim_id=isset($_POST['claim_id'])&&is_scalar($_POST['claim_id'])?absint($_POST['claim_id']):0;
        $nonce=isset($_POST['hmt_claim_nonce'])&&is_string($_POST['hmt_claim_nonce'])?sanitize_text_field(wp_unslash($_POST['hmt_claim_nonce'])):'';
        if(!$claim_id||!wp_verify_nonce($nonce,'hmt_claim_revoke_'.$claim_id)||empty($_POST['revoke_confirm'])||get_post_type($claim_id)!==self::CPT||get_post_status($claim_id)!=='private')wp_die('Geri alma doğrulanamadı.','',403);
        $listing_id=(int)get_post_meta($claim_id,'_hmt_claim_listing_id',true);$uid=(int)get_post_meta($claim_id,'_hmt_claim_user_id',true);
        try{
            self::claim_transaction($listing_id,static function($pair)use($claim_id,$listing_id,$uid){
                clean_post_cache($claim_id);wp_cache_delete($claim_id,'post_meta');
                if($listing_id!==$pair['tr']||get_post_meta($claim_id,'_hmt_claim_status',true)!=='approved'||!HMT_Membership_Portal_108::owns($pair,$uid))throw new RuntimeException('Sahiplik güvenle geri alınamadı.');
                $previous=[];
                foreach($pair as $id){
                    if((int)get_post_meta($id,'_hmt_claim_approved_claim_id',true)!==$claim_id||!metadata_exists('post',$id,self::META_ORIGINAL_AUTHOR))throw new RuntimeException('Asıl sahiplik kaydı eksik.');
                    foreach(['_hmt_premium_plan_active','_hmt_ad_contract_verified','_hmt_advertiser'] as $k)if(in_array((string)get_post_meta($id,$k,true),['1','yes','true'],true))throw new RuntimeException('Önce ticari hakları ve sözleşmeyi çözümleyin.');
                    $previous[$id]=(int)get_post_meta($id,self::META_ORIGINAL_AUTHOR,true);
                    if($previous[$id]&&!get_userdata($previous[$id]))throw new RuntimeException('Önceki hesap artık mevcut değil.');
                }
                foreach($previous as $id=>$owner){
                    self::update_owner((int)$id,$owner);
                    foreach([self::META_VERIFIED,self::META_VERIFIED_AT,self::META_ORIGINAL_AUTHOR,'_hmt_claim_approved_claim_id'] as $k){delete_post_meta($id,$k);if(metadata_exists('post',$id,$k))throw new RuntimeException('Sahiplik bilgisi kaldırılamadı.');}
                }
                self::checked_meta($claim_id,'_hmt_claim_status','revoked');
                self::checked_meta($claim_id,'_hmt_claim_revoked_by',get_current_user_id());
                self::checked_meta($claim_id,'_hmt_claim_revoked_at',current_time('mysql',true));
            });
        }catch(Throwable $e){clean_post_cache($claim_id);wp_die(esc_html($e->getMessage()),'',409);}
        wp_safe_redirect(add_query_arg('hmt_result','İki dilde sahiplik geri alındı: #'.$claim_id,self::admin_url()));exit;
    }
R117_DECIDE
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
$o=static fn($k)=>$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));
if($o('home')!=='https://hellomyturkiye.com'||$o('siteurl')!=='https://hellomyturkiye.com')exit(1);
foreach([$wpdb->posts,$wpdb->postmeta] as $t){$v=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name=%s',$t),ARRAY_A);if(($v['Engine']??'')!=='InnoDB')exit(1);}
foreach(['_hmt_claim_verified_user_id','_hmt_claim_pending_request_id','_hmt_premium_plan_active'] as $k){
 $n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key=%s AND meta_value NOT IN ('','0','false','no')",$k));
 if($n!==0){echo "DURDURULDU | MEVCUT_HAK $k=$n\n";exit(1);}
}
$b=getenv('B');
$replace=static function(&$s,$a,$z){if(substr_count($s,$a)!==1)throw new RuntimeException('Beklenmeyen anchor: '.substr($a,0,110));$s=str_replace($a,$z,$s);};
$block=static function(&$s,$a,$z,$new){if(substr_count($s,$a)!==1||substr_count($s,$z)!==1)throw new RuntimeException('Blok siniri uygun degil: '.$a);$from=strpos($s,$a);$to=strpos($s,$z);if($from>=$to)throw new RuntimeException('Blok sirasi');$s=substr_replace($s,$new,$from,$to-$from);};
try{
$f=$b.'/claim-candidate.php';$s=file_get_contents($f);
$block($s,'    private static function is_eligible($listing_id) {','    private static function link_markup(',file_get_contents($b.'/helpers.txt'));
$block($s,"        \$claim=wp_insert_post(array('post_type'=>self::CPT","        \$rate[]=\$now;",file_get_contents($b.'/submit.txt'));
$block($s,'    public static function decide() {','    public static function styles() {',file_get_contents($b.'/decide.txt'));
$replace($s,'Bu başvuru yalnızca seçtiğin işletmenin yönetim yetkisi içindir.','Bu başvuru seçtiğin işletmenin Türkçe ve İngilizce kayıtlarının ortak yönetim yetkisi içindir.');
$replace($s,'This request applies only to management access for the selected business.','This request covers both Turkish and English listings for the selected business.');
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('Claim aday yazimi');
$f=$b.'/portal-candidate.php';$s=file_get_contents($f);
$block($s,'    public static function owns(array $pair,int $uid): bool {','    private static function safe_mode(): bool {',<<<'NEW'
    public static function owns(array $pair,int $uid): bool {
        if($uid<=0||!isset($pair['tr'],$pair['en'])||$pair['tr']===$pair['en'])return false;
        $verified=self::pair((int)$pair['tr']);
        if(!$verified||$verified!==$pair)return false;
        foreach($pair as $id){
            if((int)get_post_meta($id,'_hmt_claim_verified_user_id',true)!==$uid||(int)get_post_field('post_author',$id)!==$uid)return false;
        }
        return true;
    }

NEW
);
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('Portal aday yazimi');
$f=$b.'/tier-candidate.php';$s=file_get_contents($f);
$replace($s,"'premium_expiry'=>'');","'premium_expiry'=>'','premium_start'=>'');");
$replace($s,<<<'OLD'
            $read = static function($key) use ($id) { return (string) get_post_meta($id, $key, true); };
            self::$meta_cache[$id] = array(
                'claimed' => absint($read('_hmt_claim_verified_user_id')) > 0,
                'premium' => self::bool_value($read('_hmt_premium_plan_active')),
OLD
,<<<'NEW'
            $read = static function($key) use ($id) { return (string) get_post_meta($id, $key, true); };
            $owner=absint($read('_hmt_claim_verified_user_id'));$pair=null;$claimed=false;
            if($owner>0&&class_exists('HMT_Membership_Portal_108')){
                $pair=HMT_Membership_Portal_108::pair($id);
                $claimed=$pair&&HMT_Membership_Portal_108::owns($pair,$owner);
            }
            // A commercial membership belongs to the verified owner of the TR canonical record.
            $canonical=$claimed?(int)$pair['tr']:0;
            $premium_read=static fn($key)=>$canonical?(string)get_post_meta($canonical,$key,true):'';
            self::$meta_cache[$id] = array(
                'claimed' => $claimed,
                'premium' => $claimed && absint($premium_read('_hmt_premium_plan_owner_id'))===$owner && self::bool_value($premium_read('_hmt_premium_plan_active')),
NEW
);
$replace($s,"'premium_expiry' => \$read('_hmt_premium_plan_expiry'),","'premium_expiry' => \$premium_read('_hmt_premium_plan_expiry'),\n                'premium_start' => \$premium_read('_hmt_premium_plan_start'),");
$replace($s,<<<'OLD'
            'claimed' => array_key_exists('ownership_verified',$row)
                ? self::bool_value($row['ownership_verified'])
                : $m['claimed'],
OLD
,<<<'NEW'
            'claimed' => $id>0 ? $m['claimed'] : (array_key_exists('ownership_verified',$row) && self::bool_value($row['ownership_verified'])),
NEW
);
$replace($s,"'premium_expiry' => (string)\$m['premium_expiry'],","'premium_expiry' => (string)\$m['premium_expiry'],\n            'premium_start' => (string)\$m['premium_start'],");
$replace($s,"&& self::date_valid(\$f['premium_expiry']) && \$today <= \$f['premium_expiry'];","&& self::date_active(\$f['premium_start'],\$f['premium_expiry']);");
if(file_put_contents($f,$s)!==strlen($s))throw new RuntimeException('Tier aday yazimi');
echo "R117_ADAY_OK | TEK_TR_EN_SAHIPLIK | KANONIK_PLUS | SURE_BASLANGIC_BITIS | MEVCUT_HAK=0\n";
}catch(Throwable $e){echo "DURDURULDU | ".$e->getMessage()."\n";exit(1);}
PHP
"$P" -l "$B/claim-candidate.php"
"$P" -l "$B/portal-candidate.php"
"$P" -l "$B/tier-candidate.php"
if [ "$MODE" = --check ];then echo "R117_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$T" "$B/tier-before.php";cmp -s "$C" "$B/claim-before.php";cmp -s "$M" "$B/portal-before.php"
rollback(){
 cp -p "$B/tier-before.php" "$B/tier-restore.php" && mv -f "$B/tier-restore.php" "$T"
 cp -p "$B/claim-before.php" "$B/claim-restore.php" && mv -f "$B/claim-restore.php" "$C"
 cp -p "$B/portal-before.php" "$B/portal-restore.php" && mv -f "$B/portal-restore.php" "$M"
 echo "R117_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
mv -f "$B/tier-candidate.php" "$T";mv -f "$B/claim-candidate.php" "$C";mv -f "$B/portal-candidate.php" "$M"
"$P" -l "$T";"$P" -l "$C";"$P" -l "$M"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!class_exists('HMT_Membership_Portal_108')||!class_exists('HMT_Listing_Claims_100'))exit(1);
$t='HMT_Zonguldak_Listing_Tier_300';$p='HMT_Membership_Portal_108';
$tests=0;
foreach([[10909,10910],[10675,10676]] as [$tr,$en]){
 $pair=['tr'=>$tr,'en'=>$en];
 foreach([$tr,$en] as $id){
  if($p::pair($id)!==$pair||$p::owns($pair,1))exit(1);
  $f=$t::flags(['directorist_id'=>$id,'ownership_verified'=>true]);
  if($f['claimed']||$f['premium']||$f['premium_owner_verified'])exit(1);
  $tests++;
 }
}
$m=new ReflectionMethod($t,'date_active');$m->setAccessible(true);
$today=current_time('Y-m-d');$yesterday=(new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');$tomorrow=(new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
if(!$m->invoke(null,$today,$today)||$m->invoke(null,$yesterday,$yesterday)||$m->invoke(null,$tomorrow,$tomorrow))exit(1);
$tests+=3;
if(!has_filter('pre_wp_mail','hmt_membership_pause_mail')||$t::membership_offer()['live_payment']!==false)exit(1);
echo "R117_RUNTIME_OK | TEST=$tests/7 | TR_EN_AYNI_HAK | SAHTE_SAHIPLIK_RED | UCRETSIZ_MEVCUT_KATALOG_KORUNDU | MAIL_VE_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$T" "$C" "$M"
echo "R117_OK | YEDEK=$B"
