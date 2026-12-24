#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 2;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
D=wp-content/plugins/hmt-isletme-sahiplenme/includes
F="$D/membership-portal.php"
G=wp-content/mu-plugins/hmt-business-ownership-r20.php
N="$D/profile-review.php"
for f in "$F" "$G";do [ -f "$f" ] && [ ! -L "$f" ];done
[ ! -e "$N" ] && [ ! -L "$N" ]
printf '%s  %s\n' 'cd0ef7d13202059a5300753cd55d776341140dc079de2b15f6ce2b7e902c3463' "$F" '3ecf4aaacc12ba8898f6625d08f9445429438739bc329f49cd887181115ec7cb' "$G" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R123-PROFILE-REVIEW.XXXXXXXX")
export B
cp -p "$F" "$B/portal-original.php";cp -p "$F" "$B/portal-candidate.php"
cp -p "$G" "$B/guard-original.php";cp -p "$G" "$B/guard-candidate.php"
cat > "$B/profile-review.php" <<'PHP'
<?php
defined('ABSPATH') || exit;
/** Existing verified listings remain public while profile changes are reviewed. */
final class HMT_Profile_Review_123 {
    const CPT='hmt_profile_change';
    const LOCK='_hmt_profile_pending_123';
    const PAGE='hmt-profile-review';
    const META=['address'=>'_address','phone'=>'_phone','website'=>'_website'];
    const SOCIAL=['whatsapp','instagram','facebook','youtube','linkedin'];
    public static function boot(): void {
        add_action('init',[__CLASS__,'register'],9);
        add_action('admin_menu',[__CLASS__,'menu']);
        add_action('admin_post_hmt_profile_submit_123',[__CLASS__,'submit']);
        add_action('admin_post_hmt_profile_decide_123',[__CLASS__,'decide']);
        add_action('template_redirect',[__CLASS__,'native_redirect'],1);
    }
    public static function register(): void {
        register_post_type(self::CPT,['labels'=>['name'=>'HMT Profil Değişiklikleri'],'public'=>false,'publicly_queryable'=>false,'show_ui'=>false,'show_in_rest'=>false,'exclude_from_search'=>true,'supports'=>['title'],'rewrite'=>false,'query_var'=>false]);
    }
    private static function fail(string $s): void {throw new RuntimeException($s);}
    private static function safe(): bool {return function_exists('hmt_membership_pause_mail')&&has_filter('pre_wp_mail','hmt_membership_pause_mail')!==false;}
    public static function pair_for(int $id,int $uid): ?array {
        if(!$id||!$uid)return null;
        $p=HMT_Membership_Portal_108::pair($id);
        if(!$p||!HMT_Membership_Portal_108::owns($p,$uid))return null;
        $u=get_user_by('id',$uid);
        if(!$u||preg_match('/^hmt-test/i',$u->user_login)||preg_match('/\.(example|test|invalid)$/i',$u->user_email))return null;
        return $p;
    }
    public static function url(int $id,string $lang): string {
        $pair=self::pair_for($id,get_current_user_id());if(!$pair)return '';
        $u=HMT_Membership_Portal_108::page_url('kontrol-paneli',$lang);
        return $u?add_query_arg('hmt_profile_edit',$pair['tr'],$u).'#hmt-profile-review-123':'';
    }
    public static function native_redirect(): void {
        if(is_admin()||!is_user_logged_in()||current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='GET')return;
        $path=wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH);
        if(!is_string($path))return;
        foreach(['tr','en'] as $l){
            $u=HMT_Membership_Portal_108::page_url('listeleme-ekle',$l);
            $base=$u?wp_parse_url($u,PHP_URL_PATH):'';
            if(!$base||!preg_match('~^'.preg_quote(trailingslashit($base),'~').'edit/([1-9][0-9]*)/?$~D',$path,$m))continue;
            if(($dest=self::url((int)$m[1],$l))!==''){nocache_headers();wp_safe_redirect($dest,302);exit;}
        }
    }
    private static function raw(int $id,string $k) {
        global $wpdb;
        $rows=$wpdb->get_col($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key=%s LIMIT 2",$id,$k));
        if(!is_array($rows)||count($rows)>1)self::fail('Profil alanı tekil değil.');
        if(!$rows)return '';
        $v=$rows[0];if(is_serialized($v))return unserialize($v,['allowed_classes'=>false]);
        return $v;
    }
    private static function details(int $id): array {
        $v=self::raw($id,'_hmt_business_details_r18');
        if($v==='')return [];
        if(!is_array($v))self::fail('Profil ayrıntısı doğrulanamadı.');
        if(isset($v['common'])&&!is_array($v['common']))self::fail('Ortak profil ayrıntısı doğrulanamadı.');
        return $v;
    }
    public static function baseline(array $pair): array {
        $r=[];
        foreach(['tr','en'] as $l){
            $id=(int)$pair[$l];$p=get_post($id);
            if(!$p||$p->post_status!=='publish'||$p->post_type!=='at_biz_dir')self::fail('Yayındaki işletme bulunamadı.');
            $v=['content'=>$p->post_content,'details'=>self::details($id),'lat'=>self::raw($id,'_manual_lat'),'lng'=>self::raw($id,'_manual_lng')];
            foreach(self::META as $key=>$meta){
                $raw=self::raw($id,$meta);if(!is_scalar($raw))self::fail('Profil alanı doğrulanamadı.');
                $v[$key]=(string)$raw;
            }
            $r[$l]=$v;
        }
        return $r;
    }
    private static function text($s,int $max,bool $long=false): string {
        if(!is_string($s)||strlen($s)>$max*4)self::fail('Alan uzunluğu geçersiz.');
        $v=$long?sanitize_textarea_field($s):sanitize_text_field($s);
        if(mb_strlen($v,'UTF-8')>$max)self::fail('Alan çok uzun.');
        return $v;
    }
    private static function link($s): string {
        $v=self::text($s,500);if($v==='')return '';
        $p=wp_parse_url($v);
        if(!is_array($p)||!in_array(strtolower($p['scheme']??''),['https','http'],true)||empty($p['host'])||isset($p['user'])||isset($p['pass'])||!filter_var($v,FILTER_VALIDATE_URL))self::fail('Bağlantı http veya https olmalı.');
        return esc_url_raw($v,['http','https']);
    }
    public static function normalize(array $v): array {
        $out=[];
        $out['address']=self::text($v['address']??null,500);
        foreach(['phone','whatsapp'] as $k){
            $n=self::text($v[$k]??null,30);
            if($n!==''&&(!preg_match('/^[+0-9 ().-]{6,30}$/D',$n)||strlen(preg_replace('/\D/','',$n))<6))self::fail('Telefon numarası geçersiz.');
            $out[$k]=$n;
        }
        foreach(['website','instagram','facebook','youtube','linkedin'] as $k)$out[$k]=self::link($v[$k]??null);
        foreach(['description_tr','description_en'] as $k)$out[$k]=self::text($v[$k]??null,3500,true);
        return $out;
    }
    public static function display(array $b): array {
        $v=[];foreach(self::META as $k=>$m)$v[$k]=(string)$b['tr'][$k];
        $common=$b['tr']['details']['common']??[];
        foreach(self::SOCIAL as $k)$v[$k]=is_scalar($common[$k]??'')?(string)($common[$k]??''):'';
        foreach(['tr','en'] as $l){
            $p=$b[$l];$text=trim(wp_strip_all_tags((string)$p['content']));
            if($text==='')$text=(string)($p['details']['common']['description_'.$l]??'');
            $v['description_'.$l]=sanitize_textarea_field($text);
        }
        return $v;
    }
    private static function fingerprint(array $base): string {return hash('sha256',serialize($base));}
    public static function changed(array $before,array $after): array {
        $out=[];foreach($after as $k=>$v)if(!array_key_exists($k,$before)||$before[$k]!==$v)$out[$k]=$v;
        return $out;
    }
    private static function lock_rows(array $pair): void {
        global $wpdb;$ids=array_values(array_map('intval',$pair));sort($ids);
        foreach($ids as $id){if((int)$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID=%d FOR UPDATE",$id))!==$id)self::fail('İşletme kilidi doğrulanamadı.');wp_cache_delete($id,'posts');wp_cache_delete($id,'post_meta');}
    }
    private static function set(int $id,string $key,$value): void {
        update_post_meta($id,$key,wp_slash($value));
        if(self::raw($id,$key)!==$value)self::fail('Profil kaydı doğrulanamadı.');
    }
    public static function submit(): void {
        if(!is_user_logged_in()||($_SERVER['REQUEST_METHOD']??'')!=='POST'||!self::safe())wp_die('İstek kapalı.','',403);
        $id=isset($_POST['listing'])&&is_scalar($_POST['listing'])?absint($_POST['listing']):0;
        check_admin_referer('hmt_profile_submit_123_'.$id);
        $uid=get_current_user_id();$l=($_POST['lang']??'')==='en'?'en':'tr';
        $p=self::pair_for($id,$uid);if(!$p||$p['tr']!==$id)wp_die('Yetki yok.','',403);
        if(!is_array($_POST['fields']??null))wp_die('Alanlar bulunamadı.','',422);
        global $wpdb;if($wpdb->query('START TRANSACTION')===false)wp_die('İşlem başlatılamadı.','',500);
        $rid=0;
        try{
            self::lock_rows($p);if(self::pair_for($id,$uid)!==$p)self::fail('İşletme sahipliği değişti.');
            if((int)self::raw($id,self::LOCK)>0)self::fail('Bu işletme için inceleme bekleyen değişiklik var.');
            $base=self::baseline($p);
            if(!is_string($_POST['base']??null)||!hash_equals(self::fingerprint($base),$_POST['base']))self::fail('Profil değişti; sayfayı yenileyin.');
            $before=self::display($base);$raw=wp_unslash($_POST['fields']);
            // Existing unsupported/legacy values remain intact unless the user explicitly edits them.
            $selected=[];foreach($before as $k=>$v){if(!is_string($raw[$k]??null))self::fail('Alan eksik.');$selected[$k]=$raw[$k]!==$v?$raw[$k]:'';}
            $clean=self::normalize($selected);$changes=[];
            foreach($before as $k=>$v)if($raw[$k]!==$v&&$clean[$k]!==$v)$changes[$k]=$clean[$k];
            if(!$changes)self::fail('Değişiklik bulunamadı.');
            $meta=['_hmt_profile_root'=>(string)$id,'_hmt_profile_owner'=>(string)$uid,'_hmt_profile_state'=>'pending','_hmt_profile_base'=>self::fingerprint($base),'_hmt_profile_before'=>$before,'_hmt_profile_changes'=>$changes];
            $rid=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_title'=>'HMT Profil güncelleme #'.$id,'post_author'=>$uid,'meta_input'=>wp_slash($meta)],true);
            if(is_wp_error($rid)||!$rid)self::fail('Talep kaydedilemedi.');
            foreach($meta as $k=>$v)if(self::raw($rid,$k)!==$v)self::fail('Talep doğrulanamadı.');
            self::set($id,self::LOCK,(string)$rid);
            if($wpdb->query('COMMIT')===false)self::fail('Talep tamamlanamadı.');
            wp_cache_delete($id,'post_meta');
        }catch(RuntimeException $e){$wpdb->query('ROLLBACK');wp_cache_delete($id,'post_meta');wp_die(esc_html($e->getMessage()),'',422);}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete($id,'post_meta');wp_die('Talep kaydedilemedi.','',500);}
        $u=self::url($id,$l);wp_safe_redirect($u?add_query_arg('hmt_profile_sent','1',str_replace('#hmt-profile-review-123','',$u)).'#hmt-profile-review-123':home_url('/'));exit;
    }
    private static function label(string $k,string $l): string {
        $labels=['address'=>['Adres','Address'],'phone'=>['Telefon','Phone'],'website'=>['Web sitesi','Website'],'whatsapp'=>['WhatsApp','WhatsApp'],'instagram'=>['Instagram','Instagram'],'facebook'=>['Facebook','Facebook'],'youtube'=>['YouTube','YouTube'],'linkedin'=>['LinkedIn','LinkedIn'],'description_tr'=>['Türkçe açıklama','Turkish description'],'description_en'=>['İngilizce açıklama','English description']];
        return $labels[$k][$l==='en'?1:0]??$k;
    }
    public static function dashboard(string $l): string {
        if(!is_user_logged_in()||!self::safe())return '';
        $uid=get_current_user_id();$ids=get_posts(['post_type'=>'at_biz_dir','post_status'=>'publish','author'=>$uid,'fields'=>'ids','posts_per_page'=>100,'suppress_filters'=>true,'lang'=>'','no_found_rows'=>true]);
        $pairs=[];foreach($ids as $i){$p=self::pair_for((int)$i,$uid);if($p)$pairs[$p['tr']]=$p;}
        if(!$pairs)return '';
        $t=static fn($a,$b)=>$l==='en'?$b:$a;
        $o='<section id="hmt-profile-review-123" style="box-sizing:border-box;width:min(1430px,calc(100% - 36px));margin:0 auto 20px;padding:22px;border:1px solid #d9bca8;border-radius:12px;background:#fff8f4;font-family:Tienne,Georgia,serif"><h2 style="color:#842032">'.esc_html($t('İşletme profilini güncelle','Update business profile')).'</h2><p>'.esc_html($t('Yönetici onaylayana kadar mevcut profiliniz yayında kalır.','Your current profile stays published until changes are approved.')).'</p><div style="display:flex;flex-wrap:wrap;gap:10px">';
        foreach($pairs as $root=>$p)$o.='<a class="button" href="'.esc_url(self::url($root,$l)).'">'.esc_html(get_the_title($p[$l])).'</a>';
        $o.='</div>';
        $id=isset($_GET['hmt_profile_edit'])&&is_string($_GET['hmt_profile_edit'])?absint($_GET['hmt_profile_edit']):0;
        if(!isset($pairs[$id]))return $o.'</section>';
        if((int)get_post_meta($id,self::LOCK,true)>0)return $o.'<p>'.esc_html($t('Değişiklik talebiniz inceleniyor.','Your changes are under review.')).'</p></section>';
        try{$base=self::baseline($pairs[$id]);$v=self::display($base);}catch(Throwable $e){return $o.'<p>'.esc_html($t('Profil alanları şu anda düzenlemeye uygun değil.','Profile fields are temporarily unavailable.')).'</p></section>';}
        $o.='<h3>'.esc_html(get_the_title($pairs[$id][$l])).'</h3><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_profile_submit_123"><input type="hidden" name="listing" value="'.esc_attr($id).'"><input type="hidden" name="lang" value="'.esc_attr($l).'"><input type="hidden" name="base" value="'.esc_attr(self::fingerprint($base)).'">'.wp_nonce_field('hmt_profile_submit_123_'.$id,'_wpnonce',true,false);
        $o.='<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:12px">';
        foreach($v as $k=>$value){
            $long=str_starts_with($k,'description_');
            $o.='<label style="display:block;font-weight:700;color:#842032">'.esc_html(self::label($k,$l));
            $attr=' name="fields['.esc_attr($k).']" style="display:block;width:100%;padding:10px;border:1px solid #dbc7b6;border-radius:6px;background:#fff;color:#342622"';
            $o.=$long?'<textarea rows="5"'.$attr.'>'.esc_textarea($value).'</textarea>':'<input type="text"'.$attr.' value="'.esc_attr($value).'">';
            $o.='</label>';
        }
        return $o.'</div><p>'.esc_html($t('Plus alanları yalnızca üyelik haklarına göre görünür; fotoğraf, çalışma saatleri ve diğer mevcut alanlar korunur.','Plus fields are displayed only according to membership rights; existing photos, opening hours and other fields are preserved.')).'</p><button type="submit" style="padding:12px 20px;background:#a3263a;color:white;border:0;border-radius:7px">'.esc_html($t('İncelemeye gönder','Submit for review')).'</button></form></section>';
    }
    public static function menu(): void {add_submenu_page('edit.php?post_type=at_biz_dir','HMT Profil Güncellemeleri','HMT Profil Güncellemeleri','manage_options',self::PAGE,[__CLASS__,'page']);}
    private static function admin_url(): string {return admin_url('edit.php?post_type=at_biz_dir&page='.self::PAGE);}
    public static function page(): void {
        if(!current_user_can('manage_options'))return;
        $ids=get_posts(['post_type'=>self::CPT,'post_status'=>'private','fields'=>'ids','posts_per_page'=>50,'orderby'=>'ID','order'=>'DESC','suppress_filters'=>true]);
        echo '<div class="wrap"><h1>HMT Profil Güncellemeleri</h1><p>Yayındaki işletmeler bu talepler incelenirken korunur. Adres değişirse eski harita koordinatları kaldırılır; yeni adres doğrulanmalıdır.</p>';
        foreach($ids as $rid){
            $state=(string)get_post_meta($rid,'_hmt_profile_state',true);
            $root=(int)get_post_meta($rid,'_hmt_profile_root',true);
            echo '<hr><h2>#'.esc_html($rid).' · '.esc_html(get_the_title($root)).' · '.esc_html($state).'</h2>';
            $before=get_post_meta($rid,'_hmt_profile_before',true);$changes=get_post_meta($rid,'_hmt_profile_changes',true);
            if(!is_array($before)||!is_array($changes))continue;
            echo '<table class="widefat striped"><thead><tr><th>Alan</th><th>Mevcut</th><th>Talep</th></tr></thead><tbody>';
            foreach($changes as $k=>$v)echo '<tr><td>'.esc_html(self::label($k,'tr')).'</td><td>'.nl2br(esc_html($before[$k]??'')).'</td><td>'.nl2br(esc_html($v)).'</td></tr>';
            echo '</tbody></table>';
            if($state==='pending'&&self::safe()){
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_profile_decide_123"><input type="hidden" name="request" value="'.esc_attr($rid).'">';
                wp_nonce_field('hmt_profile_decide_123_'.$rid);
                echo '<p><label><input type="checkbox" name="confirmed" value="1"> İşletme, değişiklikler ve reklam mevzuatına uygunluğu kontrol ettim.</label></p><button class="button button-primary" name="decision" value="approved">Onayla ve iki dili güncelle</button> <button class="button" name="decision" value="rejected">Reddet</button></form>';
            }
        }
        if(!$ids)echo '<p>Henüz profil değişikliği talebi yok.</p>';
        echo '</div>';
    }
    public static function decide(): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST'||!self::safe())wp_die('Yetki yok.','',403);
        $rid=isset($_POST['request'])&&is_scalar($_POST['request'])?absint($_POST['request']):0;
        check_admin_referer('hmt_profile_decide_123_'.$rid);
        $decision=$_POST['decision']??'';
        if(!in_array($decision,['approved','rejected'],true)||($decision==='approved'&&($_POST['confirmed']??'')!=='1'))wp_die('Karar geçersiz.','',422);
        if(get_post_type($rid)!==self::CPT||get_post_status($rid)!=='private')wp_die('Talep yok.','',404);
        $id=(int)get_post_meta($rid,'_hmt_profile_root',true);$uid=(int)get_post_meta($rid,'_hmt_profile_owner',true);
        $p=$decision==='approved'?self::pair_for($id,$uid):HMT_Membership_Portal_108::pair($id);
        if(!$p||$p['tr']!==$id)wp_die('İşletme eşleşmesi doğrulanamadı.','',409);
        global $wpdb;if($wpdb->query('START TRANSACTION')===false)wp_die('İşlem başlatılamadı.','',500);
        try{
            self::lock_rows($p);
            if((int)self::raw($id,self::LOCK)!==$rid||self::raw($rid,'_hmt_profile_state')!=='pending')self::fail('Talep sonuçlanmış veya geçersiz.');
            if($decision==='approved'&&self::pair_for($id,$uid)!==$p)self::fail('Sahiplik değişti.');
            if($decision==='approved'){
                $base=self::baseline($p);
                if(!hash_equals((string)self::raw($rid,'_hmt_profile_base'),self::fingerprint($base)))self::fail('Yayındaki profil değişmiş. Talebi reddedip yeniden isteyin.');
                $changes=self::raw($rid,'_hmt_profile_changes');if(!is_array($changes)||!$changes)self::fail('Değişiklik yok.');
                // Revalidate all changed fields; preserve nonselected existing values.
                $fields=array_fill_keys(array_keys(self::display($base)),'');
                foreach($changes as $k=>$v){if(!array_key_exists($k,$fields)||!is_string($v))self::fail('Alan geçersiz.');$fields[$k]=$v;}
                $normal=self::normalize($fields);foreach($changes as $k=>$v)if($normal[$k]!==$v)self::fail('Alan doğrulanamadı.');
                foreach(['tr','en'] as $l){
                    $pid=(int)$p[$l];$details=$base[$l]['details'];$common=$details['common']??[];$details_changed=false;
                    foreach(self::META as $key=>$meta)if(array_key_exists($key,$changes))self::set($pid,$meta,$changes[$key]);
                    // A verified changed address must not continue using stale map coordinates.
                    if(array_key_exists('address',$changes)){self::set($pid,'_manual_lat','');self::set($pid,'_manual_lng','');}
                    foreach(self::SOCIAL as $k)if(array_key_exists($k,$changes)){$common[$k]=$changes[$k];$details_changed=true;}
                    foreach(['tr','en'] as $ll){$k='description_'.$ll;if(array_key_exists($k,$changes)){$common[$k]=$changes[$k];$details_changed=true;}}
                    if($details_changed){$details['common']=$common;self::set($pid,'_hmt_business_details_r18',$details);}
                    $k='description_'.$l;
                    if(array_key_exists($k,$changes)){
                        $n=wp_update_post(wp_slash(['ID'=>$pid,'post_content'=>$changes[$k]]),true);
                        if(is_wp_error($n)||$n!==$pid||(string)get_post_field('post_content',$pid,'raw')!==$changes[$k])self::fail('Açıklama güncellenemedi.');
                    }
                    if(get_post_status($pid)!=='publish')self::fail('Yayın korunamadı.');
                }
            }
            self::set($rid,'_hmt_profile_state',$decision);
            self::set($rid,'_hmt_profile_decided_at',current_time('mysql',true));
            if(!delete_post_meta($id,self::LOCK,(string)$rid)||self::raw($id,self::LOCK)!=='')self::fail('Talep kilidi temizlenemedi.');
            if($wpdb->query('COMMIT')===false)self::fail('İşlem tamamlanamadı.');
            foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');
        }catch(RuntimeException $e){$wpdb->query('ROLLBACK');foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');wp_die(esc_html($e->getMessage()),'',422);}catch(Throwable $e){$wpdb->query('ROLLBACK');foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');wp_die('İşlem tamamlanamadı.','',500);}
        wp_safe_redirect(self::admin_url());exit;
    }
}
PHP
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",'home'))!=='https://hellomyturkiye.com')exit(1);
foreach([$wpdb->posts,$wpdb->postmeta,$wpdb->options] as $table){$r=$wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$table),ARRAY_A);if(!$r||strtolower($r['Engine']??'')!=='innodb')exit(1);}
$patch=static function($file,$pairs){$s=file_get_contents($file);foreach($pairs as [$a,$b]){if(substr_count($s,$a)!==1)exit(1);$s=str_replace($a,$b,$s);}if(file_put_contents($file,$s)!==strlen($s))exit(1);};
$B=getenv('B');
$a=<<<'OLD'
defined('ABSPATH') || exit;
OLD;
$b=$a."\nrequire_once __DIR__.'/profile-review.php';";
$c=<<<'OLD'
add_shortcode('hmt_membership_portal',[__CLASS__,'render']);
OLD;
$d='HMT_Profile_Review_123::boot();'."\n        ".$c;
$e=<<<'OLD'
$open=false;foreach(['tab','active_tab','dashboard_tab','view']
OLD;
$f='$out.=HMT_Profile_Review_123::dashboard($l);'."\n        ".$e;
$patch($B.'/portal-candidate.php',[[$a,$b],[$c,$d],[$e,$f]]);
$a=<<<'OLD'
return is_user_logged_in()&&$p&&$p->post_type==='at_biz_dir'&&(hmt_r20_staff()||(int)$p->post_author===get_current_user_id());
OLD;
$b=<<<'NEW'
return is_user_logged_in()&&$p&&$p->post_type==='at_biz_dir'&&(hmt_r20_staff()||($p->post_status!=='publish'&&(int)$p->post_author===get_current_user_id()));
NEW;
$c=<<<'OLD'
if($edit)echo '<a href="'.esc_url(trailingslashit($edit).'edit/'.$id.'/').'">'.esc_html($en?'Edit business':'İşletmeyi düzenle').'</a>';
OLD;
$d=<<<'NEW'
$target=$p->post_status==='publish'?(class_exists('HMT_Profile_Review_123')?HMT_Profile_Review_123::url($id,$en?'en':'tr'):''):($edit?trailingslashit($edit).'edit/'.$id.'/':'');
        if($target)echo '<a href="'.esc_url($target).'">'.esc_html($en?'Edit business':'İşletmeyi düzenle').'</a>';
NEW;
$e=<<<'OLD'
if($update&&$id&&!hmt_r20_can_edit($id))return $data;
OLD;
$f=<<<'NEW'
if($update&&$id&&!hmt_r20_can_edit($id))throw new RuntimeException('Published business changes require HMT profile review.',403);
NEW;
$g=<<<'OLD'
function hmt_r20_page_url($key,$en){
OLD;
$h=<<<'NEW'
add_filter('map_meta_cap',static function($caps,$cap,$uid,$args){
    if(!in_array($cap,['edit_post','delete_post'],true)||empty($args[0]))return $caps;
    $p=get_post((int)$args[0]);
    if($p&&$p->post_type==='at_biz_dir'&&$p->post_status==='publish'&&!user_can($uid,'manage_options'))return ['do_not_allow'];
    return $caps;
},999,4);
function hmt_r20_page_url($key,$en){
NEW;
$patch($B.'/guard-candidate.php',[[$a,$b],[$c,$d],[$e,$f],[$g,$h]]);
echo "R123_ADAY_OK | YAYIN_KORUMA | TR_EN_INCELEME | YENI_EKLENTI_YOK\n";
PHP
"$P" -l "$B/profile-review.php"
"$P" -l "$B/portal-candidate.php"
"$P" -l "$B/guard-candidate.php"
cat > "$B/test.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))exit(1);
if(!class_exists('HMT_Profile_Review_123'))require getenv('B').'/profile-review.php';
$t=0;$test=static function($label,$pass)use(&$t){if(!$pass){echo "R123_TEST_RED | $label\n";exit(1);}$t++;};
$reject=static function(callable $f){try{$f();return false;}catch(RuntimeException $e){return true;}};
$v=['address'=>'Örnek Cadde 1','phone'=>'05555555555','website'=>'https://example.invalid','whatsapp'=>'05555555555','instagram'=>'','facebook'=>'','youtube'=>'','linkedin'=>'','description_tr'=>'Örnek açıklama','description_en'=>'Sample description'];
$n=HMT_Profile_Review_123::normalize($v);
$test('form alanları',count($n)===10&&$n['address']===$v['address']&&$n['phone']===$v['phone']);
$test('zararlı URL reddi',$reject(fn()=>HMT_Profile_Review_123::normalize(array_replace($v,['website'=>'javascript:alert(1)']))));
$test('yanlış telefon reddi',$reject(fn()=>HMT_Profile_Review_123::normalize(array_replace($v,['phone'=>'geçersiz']))));
$test('değişiklik farkı',HMT_Profile_Review_123::changed($n,array_replace($n,['phone'=>'05555555556']))===['phone'=>'05555555556']);
$u=get_user_by('login','hmt-test-20261224');if(!$u)exit(1);
$test('test hesabı gerçek işletme değiştiremez',HMT_Profile_Review_123::pair_for(10909,(int)$u->ID)===null);
$test('test işletmesi yayınlanmadı',get_post_status(62415)==='pending'&&get_post_status(62416)==='pending');
$test('mevcut işletme yayında',get_post_status(10909)==='publish'&&get_post_status(10910)==='publish');
$test('fiyat motoru değişmedi',HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']===false);
if($t!==8)exit(1);
echo "R123_TEST_OK | 8/8 | GERCEK_PROFIL_YAZILMADI\n";
PHP
"$P" "$B/test.php"
if [ "$MODE" = --check ];then echo "R123_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/portal-original.php"
cmp -s "$G" "$B/guard-original.php"
[ ! -e "$N" ] && [ ! -L "$N" ]
rollback(){ cp -p "$B/portal-original.php" "$B/portal-restore.php" && mv -f "$B/portal-restore.php" "$F"; cp -p "$B/guard-original.php" "$B/guard-restore.php" && mv -f "$B/guard-restore.php" "$G"; if [ -f "$N" ] && cmp -s "$N" "$B/profile-review.php";then rm -f "$N";fi; echo "R123_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
cp -p "$B/profile-review.php" "$B/module-install.php";chmod --reference="$F" "$B/module-install.php";mv "$B/module-install.php" "$N"
mv -f "$B/portal-candidate.php" "$F";mv -f "$B/guard-candidate.php" "$G"
"$P" -l "$N";"$P" -l "$F";"$P" -l "$G"
"$P" "$B/test.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Profile_Review_123')||!post_type_exists(HMT_Profile_Review_123::CPT)||has_action('admin_post_hmt_profile_submit_123',[HMT_Profile_Review_123::class,'submit'])===false)exit(1);
$u=get_user_by('login','hmt-test-20261224');if(!$u)exit(1);$uid=(int)$u->ID;wp_set_current_user($uid);
if(hmt_r20_can_edit(10909)||!hmt_r20_can_edit(62415)||!in_array('do_not_allow',map_meta_cap('edit_post',$uid,10909),true))exit(1);
wp_set_current_user(0);
echo "R123_RUNTIME_OK | YAYINDA_NATIVE_DUZENLEME_RED | BEKLEYEN_KAYIT_KORUNDU | YETKISIZ_RED\n";
PHP
trap - EXIT
sha256sum "$F" "$G" "$N"
echo "R123_OK | YEDEK=$B"
