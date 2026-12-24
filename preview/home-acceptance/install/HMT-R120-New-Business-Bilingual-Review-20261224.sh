#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 1;; esac
cd "$HOME/public_html";[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php
N=wp-content/plugins/hmt-directorist-konu-senkronu/new-business-review.php
M=wp-content/plugins/hmt-isletme-sahiplenme/includes/membership-portal.php
printf '%s  %s\n' \
 '886c022e181669096689a6dd51b83f383ab5a57a96dd7c482859434f34e0e71b' "$F" \
 '0343c441bbeb1ddba6f178cad8492cc132f8879398aec8a22c20cc5ad3febc2f' "$M" | sha256sum -c -
[ -f "$F" ] && [ ! -L "$F" ] && [ -f "$M" ] && [ ! -L "$M" ] && [ ! -e "$N" ] && [ ! -L "$N" ]
B=$(mktemp -d "$HOME/HMT-R120-NEW-BUSINESS.XXXXXXXX")
export F N M B
cp -p "$F" "$B/bridge-before.php";cp -p "$F" "$B/bridge-candidate.php"
cp -p "$M" "$B/portal-before.php";cp -p "$M" "$B/portal-candidate.php"
cat >"$B/new-business-review.php" <<'R120_PHP'
<?php
defined('ABSPATH')||exit;
/** New-business review: one TR source, one EN presentation, no automatic publishing. */
final class HMT_New_Business_Review_120 {
    const PAGE='hmt-new-business-review';
    const SOURCE='_hmt_listing_translation_source';
    private static $approving=false;
    public static function init(): void {
        add_action('admin_menu',[__CLASS__,'menu'],25);
        add_action('admin_post_hmt_new_business_review_120',[__CLASS__,'handle']);
        add_filter('wp_insert_post_data',[__CLASS__,'publish_guard'],1001,4);
        add_filter('get_post_metadata',[__CLASS__,'shared_meta'],20,5);
        add_filter('directorist_update_listing_data',[__CLASS__,'protect_edit'],1001,3);
        add_action('admin_notices',[__CLASS__,'notice']);
    }
    public static function menu(): void {
        add_submenu_page('edit.php?post_type=at_biz_dir','HMT Yeni İşletme Onayı','HMT Yeni İşletme Onayı','manage_options',self::PAGE,[__CLASS__,'page']);
    }
    private static function url(int $id=0): string {
        $args=['post_type'=>'at_biz_dir','page'=>self::PAGE];if($id)$args['listing']=$id;
        return add_query_arg($args,admin_url('edit.php'));
    }
    public static function pending_pair(int $id): ?array {
        if($id<1||!function_exists('pll_get_post')||!function_exists('pll_get_post_language'))return null;
        $tr=(int)pll_get_post($id,'tr');$en=(int)pll_get_post($id,'en');
        if(!$tr||!$en||$tr===$en||!in_array($id,[$tr,$en],true))return null;
        foreach(['tr'=>$tr,'en'=>$en] as $l=>$i){
            $p=get_post($i);
            if(!$p||$p->post_type!=='at_biz_dir'||!in_array($p->post_status,['pending','draft','publish'],true)||$p->post_password!==''||pll_get_post_language($i,'slug')!==$l)return null;
        }
        if((int)pll_get_post($tr,'en')!==$en||(int)pll_get_post($en,'tr')!==$tr||(int)get_post_meta($en,self::SOURCE,true)!==$tr||get_post_meta($tr,self::SOURCE,true))return null;
        return ['tr'=>$tr,'en'=>$en];
    }
    public static function shared_keys(): array {
        // Only public business facts/media. Never account, ownership, payment or editorial rights.
        return ['_address','_phone','_email','_website','_manual_lat','_manual_lng','_listing_img','_listing_prv_img','_thumbnail_id','_hmt_r19_photo_roles','_hmt_business_details_r18'];
    }
    public static function shared_meta($value,$id,$key,$single,$type) {
        if($value!==null||!is_string($key)||!in_array($key,self::shared_keys(),true)||get_post_type((int)$id)!=='at_biz_dir')return $value;
        $source=(int)get_post_meta((int)$id,self::SOURCE,true);
        if(!$source||$source===(int)$id||!in_array((string)get_post_meta($source,'_hmt_new_business_review_v1',true),['prepared','approved'],true))return $value;
        $pair=self::pending_pair((int)$id);
        if(!$pair||$pair['tr']!==$source||$pair['en']!==(int)$id)return $value;
        if((int)get_post_field('post_author',$source)!==(int)get_post_field('post_author',(int)$id))return $value;
        // WP's metadata short circuit expects an array even when the caller requests a single value.
        return get_post_meta($source,$key,false);
    }
    public static function protect_edit($data,$posted,$fields) {
        $id=absint($data['ID']??$posted['listing_id']??0);
        if($id&&get_post_meta($id,self::SOURCE,true)&&get_post_meta($id,'_hmt_new_business_review_v1',true)&&!current_user_can('manage_options'))throw new RuntimeException('İşletmenizi Türkçe ana kaydından düzenleyin.',403);
        return $data;
    }
    private static function new_candidate(int $id): bool {
        $p=get_post($id);
        if(!$p||$p->post_type!=='at_biz_dir'||!in_array($p->post_status,['pending','draft'],true)||$p->post_password!==''||get_post_meta($id,'_hmt_claim_verified_user_id',true))return false;
        $uid=(int)$p->post_author;
        return $uid>0&&get_userdata($uid)&&!user_can($uid,'manage_options');
    }
    public static function publish_guard($data,$postarr,$unsanitized,$update) {
        if(self::$approving||($data['post_type']??'')!=='at_biz_dir'||!in_array($data['post_status']??'',['publish','future'],true))return $data;
        $id=absint($postarr['ID']??0);
        if($id&&self::new_candidate($id))$data['post_status']='pending';
        return $data;
    }
    public static function notice(): void {
        if(!current_user_can('manage_options')||!isset($_GET['post'])||!is_scalar($_GET['post']))return;
        $id=absint($_GET['post']);if(!self::new_candidate($id))return;
        echo '<div class="notice notice-warning"><p>Yeni işletmenin Türkçe ve İngilizce kayıtları birlikte onaylanmalıdır. <a href="'.esc_url(self::url($id)).'">HMT Yeni İşletme Onayı</a></p></div>';
    }
    public static function term_map(int $id,string $lang): array {
        if(!in_array($lang,['tr','en'],true)||!function_exists('pll_get_term')||!function_exists('pll_get_term_language'))throw new RuntimeException('Terim dil sistemi hazır değil.');
        $other=$lang==='tr'?'en':'tr';$out=[];
        foreach(['at_biz_dir-category','at_biz_dir-location'] as $tax){
            $terms=wp_get_object_terms($id,$tax,['lang'=>'']);
            if(is_wp_error($terms)||!$terms)throw new RuntimeException('Kategori veya konum eksik.');
            $source=[];
            foreach($terms as $term){
                $tid=(int)$term->term_id;
                if(pll_get_term_language($tid,'slug')!==$lang)throw new RuntimeException('Kaynak terim dili yanlış.');
                $source[$tid]=true;
                if($term->parent)$source[(int)$term->parent]=true;
            }
            $translated=[];
            foreach(array_keys($source) as $tid){
                $t=get_term($tid,$tax);$pair=(int)pll_get_term($tid,$other);$q=$pair?get_term($pair,$tax):null;
                if(!$t||is_wp_error($t)||!$q||is_wp_error($q)||pll_get_term_language($tid,'slug')!==$lang||pll_get_term_language($pair,'slug')!==$other||(int)pll_get_term($pair,$lang)!==(int)$tid)throw new RuntimeException('Kategori veya konum çeviri eşleşmesi eksik: '.$tid);
                if($t->parent&&(int)pll_get_term((int)$t->parent,$other)!==(int)$q->parent)throw new RuntimeException('Terim üst kategori eşleşmesi hatalı.');
                $translated[$pair]=true;
            }
            $out[$tax]=[$lang=>array_values(array_map('intval',array_keys($source))),$other=>array_values(array_map('intval',array_keys($translated)))];
        }
        return $out;
    }
    private static function set_terms(int $id,array $map,string $l): void {
        foreach($map as $tax=>$langs){
            $ids=$langs[$l];$r=wp_set_object_terms($id,$ids,$tax,false);
            if(is_wp_error($r))throw new RuntimeException('Kategori veya konum kaydedilemedi.');
            $actual=wp_get_object_terms($id,$tax,['fields'=>'ids','lang'=>'']);
            if(is_wp_error($actual))throw new RuntimeException('Terimler doğrulanamadı.');
            $actual=array_map('intval',$actual);sort($actual);sort($ids);if($actual!==$ids)throw new RuntimeException('Terim eşleşmesi doğrulanamadı.');
        }
    }
    private static function set_meta(int $id,string $key,$val): void {
        update_post_meta($id,$key,$val);
        if(get_post_meta($id,$key,true)!==$val&&(string)get_post_meta($id,$key,true)!==(string)$val)throw new RuntimeException('İşletme bilgisi kaydedilemedi.');
    }
    private static function transaction(array $ids,callable $fn) {
        global $wpdb;
        $ids=array_values(array_unique(array_map('intval',$ids)));sort($ids);
        if(!$ids||count($ids)>2||$wpdb->query('START TRANSACTION')===false)throw new RuntimeException('İnceleme kilidi açılamadı.');
        try{
            $ph=implode(',',array_fill(0,count($ids),'%d'));
            $locked=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID IN ($ph) ORDER BY ID FOR UPDATE",...$ids));
            if(array_map('intval',$locked)!==$ids)throw new RuntimeException('İşletme kilitlenemedi.');
            foreach($ids as $i)clean_post_cache($i);
            $result=$fn();
            if($wpdb->query('COMMIT')===false)throw new RuntimeException('İnceleme kaydı tamamlanamadı.');
            foreach($ids as $i)clean_post_cache($i);
            return $result;
        }catch(Throwable $e){$wpdb->query('ROLLBACK');foreach($ids as $i)clean_post_cache($i);throw $e;}
    }
    public static function prepare(int $id): array {
        if(!current_user_can('manage_options'))throw new RuntimeException('Yetki yok.');
        if(!self::new_candidate($id))throw new RuntimeException('Yeni bekleyen işletme bulunamadı.');
        if($pair=self::pending_pair($id))return $pair;
        return self::transaction([$id],static function()use($id){
            if(!self::new_candidate($id))throw new RuntimeException('Başvuru durumu değişti.');
            if($pair=self::pending_pair($id))return $pair;
            $src=get_post($id);$lang=pll_get_post_language($id,'slug');
            if(!in_array($lang,['tr','en'],true)||!function_exists('pll_set_post_language')||!function_exists('pll_save_post_translations'))throw new RuntimeException('Dil sistemi hazır değil.');
            $other=$lang==='tr'?'en':'tr';
            if(pll_get_post($id,$other)||get_post_meta($id,self::SOURCE,true))throw new RuntimeException('Mevcut dil bağlantısı incelenmeli.');
            $map=self::term_map($id,$lang);
            $shared=[];foreach(self::shared_keys() as $k)if(metadata_exists('post',$id,$k))$shared[$k]=get_post_meta($id,$k,true);
            $new=wp_insert_post(['post_type'=>'at_biz_dir','post_status'=>'pending','post_author'=>(int)$src->post_author,'post_title'=>$src->post_title,'post_name'=>sanitize_title($src->post_title).'-'.$id.'-'.$other,'post_content'=>'','post_excerpt'=>'','post_password'=>'','comment_status'=>'closed','ping_status'=>'closed'],true);
            if(is_wp_error($new)||!$new)throw new RuntimeException('İkinci dil hazırlanamadı.');
            $new=(int)$new;
            pll_set_post_language($new,$other);
            $pair=$lang==='tr'?['tr'=>$id,'en'=>$new]:['tr'=>$new,'en'=>$id];
            pll_save_post_translations($pair);
            self::set_terms($pair['tr'],$map,'tr');self::set_terms($pair['en'],$map,'en');
            // Copy shared facts only to the primary record when EN was the original submission.
            if($lang==='en')foreach($shared as $k=>$v)update_post_meta($pair['tr'],$k,$v);
            // Keep the translation as one presentation record, not a second business.
            self::set_meta($pair['en'],self::SOURCE,$pair['tr']);
            self::set_meta($pair['tr'],'_hmt_new_business_review_v1','prepared');
            self::set_meta($pair['tr'],'_hmt_new_business_original_id',$id);
            self::set_meta($pair['en'],'_hmt_new_business_review_v1','prepared');
            if(self::pending_pair($id)!==$pair||(int)get_post_field('post_author',$new)!==(int)$src->post_author||get_post_status($new)!=='pending'||get_post_status($id)==='publish')throw new RuntimeException('İki dilde güvenli bekleme doğrulanamadı.');
            clean_post_cache($new);
            return $pair;
        });
    }
    private static function is_test(int $uid,string $name): bool {
        $u=get_userdata($uid);
        return !$u||preg_match('/^hmt-test/i',$u->user_login)===1||preg_match('/\.example$/i',$u->user_email)===1||preg_match('/^HMT TEST(?:\b|$)/i',$name)===1;
    }
    public static function approve(int $id,string $tr_text,string $en_text): void {
        if(!current_user_can('manage_options'))throw new RuntimeException('Yetki yok.');
        $pair=self::pending_pair($id);if(!$pair)throw new RuntimeException('Önce iki dili hazırlayın.');
        self::transaction(array_values($pair),static function()use($pair,$tr_text,$en_text){
            if(self::pending_pair($pair['tr'])!==$pair||!self::new_candidate($pair['tr'])||!self::new_candidate($pair['en']))throw new RuntimeException('İki bekleyen kayıt doğrulanamadı.');
            $p=get_post($pair['tr']);$uid=(int)$p->post_author;
            if((int)get_post_field('post_author',$pair['en'])!==$uid||self::is_test($uid,$p->post_title))throw new RuntimeException('Test fişi veya tutarsız hesap yayınlanamaz.');
            if(($tr_text==='')!==($en_text===''))throw new RuntimeException('Tanıtım metni varsa iki dilde de hazırlanmalıdır.');
            $map=self::term_map($pair['tr'],'tr');self::set_terms($pair['tr'],$map,'tr');self::set_terms($pair['en'],$map,'en');
            foreach($pair as $i){
                self::set_meta($i,'_hmt_claim_verified_user_id',$uid);
                self::set_meta($i,'_hmt_claim_verified_at',current_time('mysql',true));
                self::set_meta($i,'_hmt_new_business_review_v1','approved');
                self::set_meta($i,'_hmt_new_business_verified_by',get_current_user_id());
            }
            self::$approving=true;
            try{
                foreach(['tr'=>$tr_text,'en'=>$en_text] as $l=>$txt){
                    $r=wp_update_post(['ID'=>$pair[$l],'post_status'=>'publish','post_content'=>wp_slash($txt)],true);
                    if(is_wp_error($r)||!$r||get_post_status($pair[$l])!=='publish')throw new RuntimeException('İki dilde yayınlama başarısız.');
                }
            }finally{self::$approving=false;}
            if(!HMT_Membership_Portal_108::owns($pair,$uid))throw new RuntimeException('Ortak işletme sahibi doğrulanamadı.');
        });
    }
    public static function handle(): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki yok.','',403);
        $id=isset($_POST['listing'])&&is_scalar($_POST['listing'])?absint($_POST['listing']):0;
        check_admin_referer('hmt_new_business_review_120_'.$id);
        $decision=isset($_POST['decision'])&&is_string($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
        try{
            if($decision==='prepare'){$pair=self::prepare($id);$id=$pair['tr'];}
            elseif($decision==='approve'&&!empty($_POST['verified'])){
                $tr=isset($_POST['text_tr'])&&is_string($_POST['text_tr'])?sanitize_textarea_field(wp_unslash($_POST['text_tr'])):'';
                $en=isset($_POST['text_en'])&&is_string($_POST['text_en'])?sanitize_textarea_field(wp_unslash($_POST['text_en'])):'';
                if(strlen($tr)>20000||strlen($en)>20000)throw new RuntimeException('Tanıtım metni çok uzun.');
                self::approve($id,$tr,$en);
            }else throw new RuntimeException('İşlem veya bağımsız sahiplik doğrulaması eksik.');
        }catch(Throwable $e){wp_die(esc_html($e->getMessage()),'Yeni işletme incelemesi',['response'=>409,'back_link'=>true]);}
        wp_safe_redirect(add_query_arg('hmt_saved','1',self::url($id)));exit;
    }
    public static function page(): void {
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>HMT Yeni İşletme Onayı</h1><p>Yeni işletmeler iki dilde tek işletme olarak hazırlanır. Gerçek işletmeyi ve başvuranın yetkisini doğrulamadan yayınlamayın. İngilizce tanıtım boşsa Türkçe tanıtım da yayınlanmaz. Test kayıtları hiçbir koşulda yayınlanamaz.</p>';
        if(isset($_GET['hmt_saved']))echo '<div class="notice notice-success"><p>İşlem tamamlandı.</p></div>';
        $id=isset($_GET['listing'])&&is_scalar($_GET['listing'])?absint($_GET['listing']):0;
        if($id&&self::new_candidate($id)){
            $pair=self::pending_pair($id);$p=get_post($id);
            echo '<h2>'.esc_html(get_the_title($id)).' #'.absint($id).'</h2><p>Başvuran hesap: '.esc_html(get_userdata((int)$p->post_author)->user_login).'</p>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_new_business_review_120"><input type="hidden" name="listing" value="'.absint($id).'">';wp_nonce_field('hmt_new_business_review_120_'.$id);
            if(!$pair){echo '<input type="hidden" name="decision" value="prepare"><p>Henüz iki dil bağlı değil; terimlerin doğru eşleriyle ikinci bekleyen kayıt oluşturulur.</p>';submit_button('Türkçe ve İngilizce kayıtları hazırla');}
            else{
                echo '<p><b>TR #'.absint($pair['tr']).' · EN #'.absint($pair['en']).'</b> — ikisi de incelemede.</p>';
                if(self::is_test((int)$p->post_author,$p->post_title))echo '<p><strong>TEST: Yayınlama kapalı.</strong></p>';
                else{
                    echo '<input type="hidden" name="decision" value="approve"><p><label>Türkçe tanıtım<br><textarea name="text_tr" rows="5" class="large-text">'.esc_textarea(wp_strip_all_tags(get_post_field('post_content',$pair['tr']))).'</textarea></label></p><p><label>İngilizce tanıtım<br><textarea name="text_en" rows="5" class="large-text">'.esc_textarea(wp_strip_all_tags(get_post_field('post_content',$pair['en']))).'</textarea></label></p><p><label><input type="checkbox" required name="verified" value="1"> İşletmenin gerçekliği, başvuranın yetkisi, ortak bilgiler ve iki dilde içerik bağımsız olarak doğrulandı.</label></p>';submit_button('İki dilde onayla ve yayınla');
                }
            }
            echo '</form>';
        }
        echo '<h2>Bekleyen yeni işletmeler</h2><table class="widefat striped"><thead><tr><th>İşletme</th><th>Dil durumu</th><th>İşlem</th></tr></thead><tbody>';
        $rows=get_posts(['post_type'=>'at_biz_dir','post_status'=>['pending','draft'],'posts_per_page'=>100,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>self::SOURCE,'compare'=>'NOT EXISTS']],'lang'=>'','suppress_filters'=>true]);
        foreach($rows as $p){if(!self::new_candidate((int)$p->ID))continue;$pair=self::pending_pair((int)$p->ID);
            echo '<tr><td>'.esc_html($p->post_title).' #'.absint($p->ID).(self::is_test((int)$p->post_author,$p->post_title)?' · TEST':'').'</td><td>'.($pair?'TR ve EN hazır':'Dil eşleştirmesi bekliyor').'</td><td><a class="button" href="'.esc_url(self::url((int)$p->ID)).'">İncele</a></td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
R120_PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_')exit(1);
if($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
foreach([$wpdb->posts,$wpdb->postmeta,$wpdb->terms,$wpdb->term_taxonomy,$wpdb->term_relationships] as $t){
 $v=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name=%s',$t),ARRAY_A);
 if(($v['Engine']??'')!=='InnoDB'){echo "DURDURULDU | TABLO=$t\n";exit(1);}
}
$b=getenv('B');$f=$b.'/bridge-candidate.php';$s=file_get_contents($f);
$a="if (!defined('ABSPATH')) { exit; }";
if(substr_count($s,$a)!==1)exit(1);
$s=str_replace($a,$a."\nrequire_once __DIR__.'/new-business-review.php';\nHMT_New_Business_Review_120::init();",$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
$f=$b.'/portal-candidate.php';$s=file_get_contents($f);
$a=<<<'OLD'
            $id=(int)$id;$pair=self::pair($id);$key=$pair?'pair-'.$pair['tr']:'listing-'.$id;
OLD;
$z=<<<'NEW'
            $id=(int)$id;$pair=self::pair($id);
            if(!$pair&&class_exists('HMT_New_Business_Review_120'))$pair=HMT_New_Business_Review_120::pending_pair($id);
            $key=$pair?'pair-'.$pair['tr']:'listing-'.$id;
NEW;
if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$z,$s);
if(file_put_contents($f,$s)!==strlen($s))exit(1);
echo "R120_ADAY_OK | TEK_ISLETME_IKI_DIL | BEKLEYEN_YAYIN_KORUMA | KATEGORI_KONUM\n";
PHP
"$P" -l "$B/new-business-review.php";"$P" -l "$B/bridge-candidate.php";"$P" -l "$B/portal-candidate.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com')exit(1);
require getenv('B').'/new-business-review.php';
$c='HMT_New_Business_Review_120';$id=62415;$u=get_user_by('login','hmt-test-20261224');
if(!$u||get_post_status($id)!=='pending'||(int)get_post_field('post_author',$id)!==(int)$u->ID||$c::pending_pair($id)!==null||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))exit(1);
$map=$c::term_map($id,'tr');$ok=0;
foreach(['at_biz_dir-category'=>['tr'=>[301353,304620],'en'=>[301358,304622]],'at_biz_dir-location'=>['tr'=>[13075,13091],'en'=>[303880,303883]]] as $tax=>$expected)foreach($expected as $l=>$ids){
 $actual=$map[$tax][$l]??[];sort($actual);sort($ids);if($actual!==$ids)exit(1);$ok++;
}
$r=$c::publish_guard(['post_type'=>'at_biz_dir','post_status'=>'publish'],['ID'=>$id],[],true);
if($r['post_status']!=='pending')exit(1);$ok++;
echo "R120_TEST_OK | $ok/5 | TEST_62415_BEKLEMEDE | CANLI_ISLETME_YAZILMADI\n";
PHP
if [ "$MODE" = --check ];then echo "R120_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/bridge-before.php";cmp -s "$M" "$B/portal-before.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){
 cp -p "$B/bridge-before.php" "$B/b.php" && mv -f "$B/b.php" "$F"
 cp -p "$B/portal-before.php" "$B/p.php" && mv -f "$B/p.php" "$M"
 [ ! -f "$N" ] || rm -f "$N"
 echo "R120_GERI_ALINDI | YEDEK=$B"
}
trap rollback EXIT
cp -p "$F" "$B/module-mode.php";cat "$B/new-business-review.php" >"$B/module-mode.php"
mv -f "$B/module-mode.php" "$N"
mv -f "$B/bridge-candidate.php" "$F";mv -f "$B/portal-candidate.php" "$M"
"$P" -l "$F";"$P" -l "$N";"$P" -l "$M"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
$c='HMT_New_Business_Review_120';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!class_exists($c)||has_action('admin_menu',[$c,'menu'])===false||has_filter('wp_insert_post_data',[$c,'publish_guard'])===false||has_action('admin_post_hmt_new_business_review_120',[$c,'handle'])===false||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||get_post_status(62415)!=='pending'||$c::pending_pair(62415)!==null)exit(1);
echo "R120_RUNTIME_OK | YENI_ISLETME_INCELEME | TEST_YAYINDA_DEGIL | MAIL_KORUMA_AKTIF\n";
PHP
trap - EXIT
sha256sum "$F" "$M" "$N"
echo "R120_OK | YEDEK=$B"
