#!/usr/bin/env bash
set -euo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply) ;; *) exit 2;; esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/includes/profile-review.php
[ -f "$F" ] && [ ! -L "$F" ]
printf '%s  %s\n' '7d0337c50336525ea8eb04f3f0ef3a07a60908da95dd3c9afd480577b4dc9b08' "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R124-PROFILE-MEDIA.XXXXXXXX")
export B
cp -p "$F" "$B/original.php"
cat > "$B/candidate.php" <<'PHP'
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
        add_action('admin_post_hmt_profile_photo_124',[HMT_Profile_Media_124::class,'preview']);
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
            $v['media']=[];foreach(['_listing_img','_listing_prv_img','_thumbnail_id','_hmt_r19_photo_roles'] as $mk)$v['media'][$mk]=self::raw($id,$mk);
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
        if(array_key_exists('hours',$v)){if(!is_string($v['hours'])||strlen($v['hours'])>2000)self::fail('Saat alanı geçersiz.');$out['hours']=HMT_Profile_Media_124::normalize_hours($v['hours']);}
        return $out;
    }
    public static function display(array $b): array {
        $v=[];foreach(self::META as $k=>$m)$v[$k]=(string)$b['tr'][$k];
        $common=$b['tr']['details']['common']??[];
        foreach(self::SOCIAL as $k)$v[$k]=is_scalar($common[$k]??'')?(string)($common[$k]??''):'';
        $v['hours']=is_scalar($common['hours']??'')?(string)($common['hours']??''):'';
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
        $rid=0;$photo_stage=[];
        try{
            self::lock_rows($p);if(self::pair_for($id,$uid)!==$p)self::fail('İşletme sahipliği değişti.');
            if((int)self::raw($id,self::LOCK)>0)self::fail('Bu işletme için inceleme bekleyen değişiklik var.');
            $base=self::baseline($p);
            if(!is_string($_POST['base']??null)||!hash_equals(self::fingerprint($base),$_POST['base']))self::fail('Profil değişti; sayfayı yenileyin.');
            $before=self::display($base);$raw=wp_unslash($_POST['fields']);
            $raw['hours']=($_POST['hours_edit']??'')==='1'?HMT_Profile_Media_124::hours(is_array($_POST['hours']??null)?wp_unslash($_POST['hours']):[]):$before['hours'];
            // Existing unsupported/legacy values remain intact unless the user explicitly edits them.
            $selected=[];foreach($before as $k=>$v){if(!is_string($raw[$k]??null))self::fail('Alan eksik.');$selected[$k]=$raw[$k]!==$v?$raw[$k]:'';}
            $clean=self::normalize($selected);$changes=[];
            foreach($before as $k=>$v)if($raw[$k]!==$v&&$clean[$k]!==$v)$changes[$k]=$clean[$k];
            $photo_stage=HMT_Profile_Media_124::stage($_FILES['hmt_photos_124']??null,$id);
            if(!$changes&&!$photo_stage)self::fail('Değişiklik bulunamadı.');
            $meta=['_hmt_profile_root'=>(string)$id,'_hmt_profile_owner'=>(string)$uid,'_hmt_profile_state'=>'pending','_hmt_profile_base'=>self::fingerprint($base),'_hmt_profile_before'=>$before,'_hmt_profile_changes'=>$changes];
            if($photo_stage){$meta['_hmt_profile_photos_124']=$photo_stage;$meta['_hmt_profile_media_before_124']=['tr'=>$base['tr']['media'],'en'=>$base['en']['media']];}
            $rid=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_title'=>'HMT Profil güncelleme #'.$id,'post_author'=>$uid,'meta_input'=>wp_slash($meta)],true);
            if(is_wp_error($rid)||!$rid)self::fail('Talep kaydedilemedi.');
            foreach($meta as $k=>$v)if(self::raw($rid,$k)!==$v)self::fail('Talep doğrulanamadı.');
            self::set($id,self::LOCK,(string)$rid);
            if($wpdb->query('COMMIT')===false)self::fail('Talep tamamlanamadı.');
            wp_cache_delete($id,'post_meta');
        }catch(RuntimeException $e){$wpdb->query('ROLLBACK');wp_cache_delete($id,'post_meta');HMT_Profile_Media_124::discard($photo_stage);wp_die(esc_html($e->getMessage()),'',422);}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete($id,'post_meta');HMT_Profile_Media_124::discard($photo_stage);wp_die('Talep kaydedilemedi.','',500);}
        $u=self::url($id,$l);wp_safe_redirect($u?add_query_arg('hmt_profile_sent','1',str_replace('#hmt-profile-review-123','',$u)).'#hmt-profile-review-123':home_url('/'));exit;
    }
    private static function label(string $k,string $l): string {
        $labels=['address'=>['Adres','Address'],'phone'=>['Telefon','Phone'],'website'=>['Web sitesi','Website'],'whatsapp'=>['WhatsApp','WhatsApp'],'instagram'=>['Instagram','Instagram'],'facebook'=>['Facebook','Facebook'],'youtube'=>['YouTube','YouTube'],'linkedin'=>['LinkedIn','LinkedIn'],'description_tr'=>['Türkçe açıklama','Turkish description'],'description_en'=>['İngilizce açıklama','English description'],'hours'=>['Çalışma saatleri','Opening hours']];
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
        $o.='<h3>'.esc_html(get_the_title($pairs[$id][$l])).'</h3><form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_profile_submit_123"><input type="hidden" name="listing" value="'.esc_attr($id).'"><input type="hidden" name="lang" value="'.esc_attr($l).'"><input type="hidden" name="base" value="'.esc_attr(self::fingerprint($base)).'">'.wp_nonce_field('hmt_profile_submit_123_'.$id,'_wpnonce',true,false);
        $o.='<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:12px">';
        foreach($v as $k=>$value){
            if($k==='hours')continue;
            $long=str_starts_with($k,'description_');
            $o.='<label style="display:block;font-weight:700;color:#842032">'.esc_html(self::label($k,$l));
            $attr=' name="fields['.esc_attr($k).']" style="display:block;width:100%;padding:10px;border:1px solid #dbc7b6;border-radius:6px;background:#fff;color:#342622"';
            $o.=$long?'<textarea rows="5"'.$attr.'>'.esc_textarea($value).'</textarea>':'<input type="text"'.$attr.' value="'.esc_attr($value).'">';
            $o.='</label>';
        }
        $o.='</div>'.HMT_Profile_Media_124::hours_form($v['hours'],$l);
        $limit=HMT_Profile_Media_124::limit($id);
        if($limit>0)$o.='<fieldset style="margin:16px 0;padding:16px;border:1px solid #dbc7b6;border-radius:9px"><legend>'.esc_html($t('Yeni işletme fotoğrafları','New business photos')).'</legend><input type="file" name="hmt_photos_124[]" accept="image/jpeg,image/png,image/webp"'.($limit>1?' multiple':'').'><p>'.esc_html($t('En fazla '.$limit.' fotoğraf; her biri 3 MB. İlk fotoğraf yeni kapak olur. Onaydan önce özel alanda tutulur. Eski medya dosyaları silinmez.','Up to '.$limit.' photos, 3 MB each. The first becomes the new cover. Photos stay private until approval. Existing media files are not deleted.')).'</p></fieldset>';
        return $o.'<p>'.esc_html($t('Plus alanları yalnızca üyelik haklarına göre görünür; diğer mevcut alanlar korunur.','Plus fields are displayed only according to membership rights; other existing fields are preserved.')).'</p><button type="submit" style="padding:12px 20px;background:#a3263a;color:white;border:0;border-radius:7px">'.esc_html($t('İncelemeye gönder','Submit for review')).'</button></form></section>';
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
            foreach($changes as $k=>$v){$a=$before[$k]??'';if($k==='hours'){$a=HMT_Profile_Media_124::hours_label($a);$v=HMT_Profile_Media_124::hours_label($v);}
                echo '<tr><td>'.esc_html(self::label($k,'tr')).'</td><td>'.nl2br(esc_html($a)).'</td><td>'.nl2br(esc_html($v)).'</td></tr>';}
            echo '</tbody></table>';
            $photos=get_post_meta($rid,'_hmt_profile_photos_124',true);
            if(is_array($photos)&&$photos){echo '<p>'.esc_html(count($photos).' yeni fotoğraf').'</p>';if($state==='pending')foreach($photos as $i=>$f){$url=wp_nonce_url(add_query_arg(['action'=>'hmt_profile_photo_124','request'=>$rid,'index'=>$i],admin_url('admin-post.php')),'hmt_profile_photo_'.$rid.'_'.$i);echo '<a class="button" target="_blank" rel="noopener" href="'.esc_url($url).'">'.esc_html('Fotoğraf '.($i+1)).'</a> ';}}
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
        $created=[];$photos=[];
        global $wpdb;if($wpdb->query('START TRANSACTION')===false)wp_die('İşlem başlatılamadı.','',500);
        try{
            self::lock_rows($p);
            if((int)self::raw($id,self::LOCK)!==$rid||self::raw($rid,'_hmt_profile_state')!=='pending')self::fail('Talep sonuçlanmış veya geçersiz.');
            if($decision==='approved'&&self::pair_for($id,$uid)!==$p)self::fail('Sahiplik değişti.');
            $photos=self::raw($rid,'_hmt_profile_photos_124');if($photos==='')$photos=[];if(!is_array($photos))self::fail('Fotoğraf kaydı geçersiz.');
            if($decision==='approved'){
                $base=self::baseline($p);
                if(!hash_equals((string)self::raw($rid,'_hmt_profile_base'),self::fingerprint($base)))self::fail('Yayındaki profil değişmiş. Talebi reddedip yeniden isteyin.');
                $changes=self::raw($rid,'_hmt_profile_changes');if(!is_array($changes)||(!$changes&&!$photos))self::fail('Değişiklik yok.');
                // Revalidate all changed fields; preserve nonselected existing values.
                $fields=array_fill_keys(array_keys(self::display($base)),'');
                foreach($changes as $k=>$v){if(!array_key_exists($k,$fields)||!is_string($v))self::fail('Alan geçersiz.');$fields[$k]=$v;}
                $normal=self::normalize($fields);foreach($changes as $k=>$v)if($normal[$k]!==$v)self::fail('Alan doğrulanamadı.');
                $new_media=$photos?HMT_Profile_Media_124::approve($photos,$id,$uid,$created):[];
                foreach(['tr','en'] as $l){
                    $pid=(int)$p[$l];$details=$base[$l]['details'];$common=$details['common']??[];$details_changed=false;
                    foreach(self::META as $key=>$meta)if(array_key_exists($key,$changes))self::set($pid,$meta,$changes[$key]);
                    // A verified changed address must not continue using stale map coordinates.
                    if(array_key_exists('address',$changes)){self::set($pid,'_manual_lat','');self::set($pid,'_manual_lng','');}
                    foreach(array_merge(self::SOCIAL,['hours']) as $k)if(array_key_exists($k,$changes)){$common[$k]=$changes[$k];$details_changed=true;}
                    foreach(['tr','en'] as $ll){$k='description_'.$ll;if(array_key_exists($k,$changes)){$common[$k]=$changes[$k];$details_changed=true;}}
                    if($details_changed){$details['common']=$common;self::set($pid,'_hmt_business_details_r18',$details);}
                    $k='description_'.$l;
                    if(array_key_exists($k,$changes)){
                        $n=wp_update_post(wp_slash(['ID'=>$pid,'post_content'=>$changes[$k]]),true);
                        if(is_wp_error($n)||$n!==$pid||(string)get_post_field('post_content',$pid,'raw')!==$changes[$k])self::fail('Açıklama güncellenemedi.');
                    }
                    if($new_media){
                        $ids=HMT_Profile_Media_124::display_ids($new_media,hmt_r19_images($pid),HMT_Profile_Media_124::limit($id));
                        $roles=$base[$l]['media']['_hmt_r19_photo_roles'];$roles=is_array($roles)?$roles:[];
                        $roles['cover']=$ids[0];$roles['logo']=in_array(absint($roles['logo']??0),$ids,true)?absint($roles['logo']):0;
                        self::set($pid,'_listing_img',$ids);self::set($pid,'_listing_prv_img',(string)$ids[0]);self::set($pid,'_thumbnail_id',(string)$ids[0]);self::set($pid,'_hmt_r19_photo_roles',$roles);
                    }
                    if(get_post_status($pid)!=='publish')self::fail('Yayın korunamadı.');
                }
            }
            self::set($rid,'_hmt_profile_state',$decision);
            self::set($rid,'_hmt_profile_decided_at',current_time('mysql',true));
            if(!delete_post_meta($id,self::LOCK,(string)$rid)||self::raw($id,self::LOCK)!=='')self::fail('Talep kilidi temizlenemedi.');
            if($wpdb->query('COMMIT')===false)self::fail('İşlem tamamlanamadı.');
            foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');
        }catch(RuntimeException $e){$wpdb->query('ROLLBACK');foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');HMT_Profile_Media_124::cleanup_created($created);wp_die(esc_html($e->getMessage()),'',422);}catch(Throwable $e){$wpdb->query('ROLLBACK');foreach($p as $pid)clean_post_cache($pid);wp_cache_delete($rid,'post_meta');HMT_Profile_Media_124::cleanup_created($created);wp_die('İşlem tamamlanamadı.','',500);}
        HMT_Profile_Media_124::discard($photos);
        wp_safe_redirect(self::admin_url());exit;
    }
}

/** R124: structured hours and private photo staging for review. */
final class HMT_Profile_Media_124 {
    const MAX_BYTES=3145728;
    const MAX_PIXELS=12000000;
    public static function hours(array $days): string {
        if(count($days)!==7)throw new RuntimeException('7 günlük çalışma saati gerekli.');
        $out=[];
        for($i=0;$i<7;$i++){
            $r=$days[$i]??null;if(!is_array($r)||!in_array($r['state']??null,['closed','open','all'],true))throw new RuntimeException('Çalışma günü durumu geçersiz.');
            $d=['state'=>$r['state']];
            if($d['state']==='open'){
                foreach(['open','close'] as $k){$v=$r[$k]??null;if(!is_string($v)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$v))throw new RuntimeException('Saat biçimi geçersiz.');$d[$k]=$v;}
                if($d['open']===$d['close'])throw new RuntimeException('24 saat açık seçeneğini kullanın.');
            }
            $out[]=$d;
        }
        return json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    }
    public static function normalize_hours(string $s): string {
        if($s==='')return '';
        $a=json_decode($s,true);if(!is_array($a))throw new RuntimeException('Çalışma saati biçimi geçersiz.');
        return self::hours($a);
    }
    public static function hours_label(string $s): string {
        $a=json_decode($s,true);if(!is_array($a))return $s;
        $names=['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'];$out=[];
        foreach($names as $i=>$n){$r=$a[$i]??[];$st=$r['state']??'';$out[]=$n.': '.($st==='closed'?'Kapalı':($st==='all'?'24 saat':($st==='open'?($r['open']??'').'–'.($r['close']??''):'Belirtilmedi')));}
        return implode("\n",$out);
    }
    public static function hours_form(string $s,string $l): string {
        $en=$l==='en';$a=json_decode($s,true);$a=is_array($a)?$a:[];
        $days=$en?['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']:['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'];
        $o='<fieldset style="margin:16px 0;padding:16px;border:1px solid #dbc7b6;border-radius:9px"><legend>'.esc_html($en?'Opening hours':'Çalışma saatleri').'</legend><label><input type="checkbox" name="hours_edit" value="1"> '.esc_html($en?'Change opening hours (otherwise keep current hours)':'Çalışma saatlerini değiştir (işaretlenmezse mevcut saatler korunur)').'</label>';
        if($s!==''&&!$a)$o.='<p>'.esc_html(($en?'Current hours: ':'Mevcut saatler: ').$s).'</p>';
        foreach($days as $i=>$day){$r=$a[$i]??[];$st=$r['state']??'closed';
            $o.='<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:6px 0"><b style="min-width:115px">'.esc_html($day).'</b><select name="hours['.$i.'][state]">';
            foreach(['closed'=>($en?'Closed':'Kapalı'),'open'=>($en?'Open':'Açık'),'all'=>($en?'24 hours':'24 saat')] as $key=>$text)$o.='<option value="'.esc_attr($key).'"'.selected($st,$key,false).'>'.esc_html($text).'</option>';
            $o.='</select><input type="time" name="hours['.$i.'][open]" value="'.esc_attr($r['open']??'09:00').'"><input type="time" name="hours['.$i.'][close]" value="'.esc_attr($r['close']??'18:00').'"></div>';
        }
        return $o.'</fieldset>';
    }
    public static function limit(int $id): int {
        if(!function_exists('hmt_r118_topic')){
            $f=WP_CONTENT_DIR.'/mu-plugins/hmt-profile-templates/profile-access.php';
            if(!is_file($f))return 0;require_once $f;
        }
        $topic=hmt_r118_topic($id);
        if($topic===''||$topic==='health')return 0;
        $st=HMT_Zonguldak_Listing_Tier_300::status_for_listing($id,$topic,'tr');
        return min(5,max(0,(int)($st['photo_limit']??0)));
    }
    private static function root(bool $create): string {
        $home=dirname(untrailingslashit(ABSPATH));$p=$home.'/HMT-PROFILE-PHOTO-QUEUE';
        if(realpath($home)!==$home||is_link($p))throw new RuntimeException('Özel fotoğraf alanı doğrulanamadı.');
        if(!is_dir($p)&&$create&&!mkdir($p,0700)&&!is_dir($p))throw new RuntimeException('Özel fotoğraf alanı açılamadı.');
        if(!is_dir($p)||realpath($p)!==$p||(fileperms($p)&0077)!==0)throw new RuntimeException('Özel fotoğraf alanı güvenli değil.');
        return $p;
    }
    private static function path(array $file): string {
        $n=$file['name']??'';
        if(!is_string($n)||!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$n))throw new RuntimeException('Fotoğraf dosyası geçersiz.');
        $p=self::root(false).'/'.$n;
        if(!is_file($p)||is_link($p)||realpath($p)!==$p)throw new RuntimeException('Fotoğraf bulunamadı.');
        return $p;
    }
    public static function manifest(array $f): bool {
        return is_string($f['name']??null)&&preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$f['name'])===1&&
            in_array($f['mime']??null,['image/jpeg','image/png','image/webp'],true)&&is_int($f['size']??null)&&$f['size']>0&&$f['size']<=self::MAX_BYTES&&
            is_int($f['w']??null)&&is_int($f['h']??null)&&$f['w']>=100&&$f['h']>=100&&$f['w']*$f['h']<=self::MAX_PIXELS&&
            is_string($f['sha']??null)&&preg_match('/^[a-f0-9]{64}$/D',$f['sha'])===1;
    }
    private static function checked(array $f): string {
        if(!self::manifest($f))throw new RuntimeException('Fotoğraf kaydı bozuk.');
        $p=self::path($f);
        if(filesize($p)!==$f['size']||!hash_equals($f['sha'],hash_file('sha256',$p)))throw new RuntimeException('Fotoğraf doğrulaması başarısız.');
        return $p;
    }
    public static function stage($files,int $root): array {
        if($files===null)return [];
        if(!is_array($files)||!is_array($files['error']??null)||!is_array($files['tmp_name']??null)||!is_array($files['size']??null))throw new RuntimeException('Fotoğraf isteği geçersiz.');
        $errs=$files['error'];if(count($errs)>5)throw new RuntimeException('En fazla beş fotoğraf.');
        $num=0;foreach($errs as $err)if($err!==UPLOAD_ERR_NO_FILE)$num++;
        if(!$num)return [];
        if($num>self::limit($root))throw new RuntimeException('Üyelik fotoğraf sınırı aşıldı.');
        $out=[];
        try{
            foreach($errs as $i=>$err){
                if($err===UPLOAD_ERR_NO_FILE)continue;
                $p=$files['tmp_name'][$i]??null;$sz=$files['size'][$i]??0;
                if($err!==UPLOAD_ERR_OK||!is_string($p)||!is_uploaded_file($p)||!is_int($sz)||$sz<=0||$sz>self::MAX_BYTES||filesize($p)!==$sz)throw new RuntimeException('Fotoğraf yüklenemedi veya 3 MB sınırı aşıldı.');
                $info=@getimagesize($p);$mime=is_array($info)?($info['mime']??''):'';
                $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
                if(!$ext||!class_exists('finfo')||(new finfo(FILEINFO_MIME_TYPE))->file($p)!==$mime)throw new RuntimeException('Yalnızca JPEG, PNG ve WebP fotoğrafları kabul edilir.');
                $f=['name'=>bin2hex(random_bytes(24)).'.'.$ext,'mime'=>$mime,'size'=>$sz,'w'=>(int)$info[0],'h'=>(int)$info[1],'sha'=>hash_file('sha256',$p)];
                if(!self::manifest($f))throw new RuntimeException('Fotoğraf boyutları geçersiz.');
                $target=self::root(true).'/'.$f['name'];
                if(file_exists($target)||!move_uploaded_file($p,$target))throw new RuntimeException('Özel fotoğraf kaydı yapılamadı.');
                $out[]=$f;if(!chmod($target,0600))throw new RuntimeException('Fotoğraf erişimi korunamadı.');
                self::checked($f);
            }
            return $out;
        }catch(Throwable $e){self::discard($out);throw $e;}
    }
    public static function discard(array $files): void {
        foreach($files as $f){try{$p=self::path($f);if(is_file($p)&&!is_link($p))unlink($p);}catch(Throwable $e){}}
    }
    public static function preview(): void {
        if(!current_user_can('manage_options'))wp_die('Yetki yok.','',403);
        $id=isset($_GET['request'])&&is_string($_GET['request'])?absint($_GET['request']):0;$i=isset($_GET['index'])&&is_string($_GET['index'])?absint($_GET['index']):0;
        check_admin_referer('hmt_profile_photo_'.$id.'_'.$i);
        if(get_post_type($id)!==HMT_Profile_Review_123::CPT||get_post_status($id)!=='private'||get_post_meta($id,'_hmt_profile_state',true)!=='pending')wp_die('Fotoğraf bulunamadı.','',404);
        $files=get_post_meta($id,'_hmt_profile_photos_124',true);$f=is_array($files)?($files[$i]??null):null;
        try{if(!is_array($f))throw new RuntimeException();$p=self::checked($f);}catch(Throwable $e){wp_die('Fotoğraf bulunamadı.','',404);}
        nocache_headers();header('X-Content-Type-Options: nosniff');header('Content-Type: '.$f['mime']);header('Content-Length: '.filesize($p));header('Content-Disposition: inline');readfile($p);exit;
    }
    public static function approve(array $files,int $root,int $uid,array &$created): array {
        if(!current_user_can('manage_options')||!$files||count($files)>self::limit($root))throw new RuntimeException('Fotoğraf üyelik hakkı değişti.');
        require_once ABSPATH.'wp-admin/includes/image.php';
        $uploads=wp_upload_dir();$path=$uploads['path']??'';
        if(!empty($uploads['error'])||!is_dir($path)||realpath($path)!==$path||is_link($path)||!str_starts_with($path,trailingslashit($uploads['basedir'])))throw new RuntimeException('Medya dizini doğrulanamadı.');
        $ids=[];
        foreach($files as $f){
            $src=self::checked($f);$stem='hmt-business-'.$root.'-'.bin2hex(random_bytes(12));
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$f['mime']];
            $dest=$path.'/'.$stem.'.'.$ext;
            if(file_exists($dest))throw new RuntimeException('Fotoğraf hedefi çakışıyor.');
            $created[]=['dir'=>$path,'stem'=>$stem,'id'=>0];$j=count($created)-1;
            $editor=wp_get_image_editor($src);if(is_wp_error($editor))throw new RuntimeException('Fotoğraf açılamadı.');
            if($f['w']>1600||$f['h']>1600){$resize=$editor->resize(1600,1600,false);if(is_wp_error($resize))throw new RuntimeException('Fotoğraf boyutlandırılamadı.');}
            $saved=$editor->save($dest,$f['mime']);if(is_wp_error($saved)||($saved['path']??'')!==$dest||!is_file($dest))throw new RuntimeException('Fotoğraf hazırlanamadı.');
            $att=wp_insert_attachment(['post_mime_type'=>$f['mime'],'post_title'=>get_the_title($root),'post_status'=>'inherit','post_author'=>$uid,'post_parent'=>$root],$dest,$root,true);
            if(is_wp_error($att)||!$att)throw new RuntimeException('Medya kaydı oluşturulamadı.');
            $created[$j]['id']=(int)$att;
            $filter=static fn($sizes)=>array_intersect_key($sizes,array_fill_keys(['thumbnail','medium','medium_large','large'],true));
            add_filter('intermediate_image_sizes_advanced',$filter,PHP_INT_MAX);
            try{$meta=wp_generate_attachment_metadata($att,$dest);}finally{remove_filter('intermediate_image_sizes_advanced',$filter,PHP_INT_MAX);}
            if(!is_array($meta)||empty($meta['width'])||!wp_update_attachment_metadata($att,$meta)&&get_post_meta($att,'_wp_attachment_metadata',true)!==$meta)throw new RuntimeException('Medya boyutları doğrulanamadı.');
            if(!wp_attachment_is_image($att)||!wp_get_attachment_image_url($att,'large'))throw new RuntimeException('Medya doğrulanamadı.');
            $ids[]=(int)$att;
        }
        return $ids;
    }
    public static function cleanup_created(array $created): void {
        foreach($created as $r){
            $d=$r['dir']??'';$s=$r['stem']??'';
            if(is_string($d)&&realpath($d)===$d&&!is_link($d)&&is_string($s)&&preg_match('/^hmt-business-[1-9][0-9]*-[a-f0-9]{24}$/D',$s)){
                foreach(glob($d.'/'.$s.'*')?:[] as $f){if(dirname($f)===$d&&is_file($f)&&!is_link($f))unlink($f);}
            }
            if(!empty($r['id']))clean_post_cache((int)$r['id']);
        }
    }
    public static function display_ids(array $new,array $old,int $limit): array {
        if($limit<1||$limit>5||count($new)>$limit)throw new RuntimeException('Fotoğraf hakkı geçersiz.');
        return array_slice(array_values(array_unique(array_filter(array_map('absint',array_merge($new,$old))))),0,$limit);
    }
}
PHP
cat > "$B/media-test.php" <<'PHP'
<?php

/** R124: structured hours and private photo staging for review. */
final class HMT_Profile_Media_124 {
    const MAX_BYTES=3145728;
    const MAX_PIXELS=12000000;
    public static function hours(array $days): string {
        if(count($days)!==7)throw new RuntimeException('7 günlük çalışma saati gerekli.');
        $out=[];
        for($i=0;$i<7;$i++){
            $r=$days[$i]??null;if(!is_array($r)||!in_array($r['state']??null,['closed','open','all'],true))throw new RuntimeException('Çalışma günü durumu geçersiz.');
            $d=['state'=>$r['state']];
            if($d['state']==='open'){
                foreach(['open','close'] as $k){$v=$r[$k]??null;if(!is_string($v)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$v))throw new RuntimeException('Saat biçimi geçersiz.');$d[$k]=$v;}
                if($d['open']===$d['close'])throw new RuntimeException('24 saat açık seçeneğini kullanın.');
            }
            $out[]=$d;
        }
        return json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    }
    public static function normalize_hours(string $s): string {
        if($s==='')return '';
        $a=json_decode($s,true);if(!is_array($a))throw new RuntimeException('Çalışma saati biçimi geçersiz.');
        return self::hours($a);
    }
    public static function hours_label(string $s): string {
        $a=json_decode($s,true);if(!is_array($a))return $s;
        $names=['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'];$out=[];
        foreach($names as $i=>$n){$r=$a[$i]??[];$st=$r['state']??'';$out[]=$n.': '.($st==='closed'?'Kapalı':($st==='all'?'24 saat':($st==='open'?($r['open']??'').'–'.($r['close']??''):'Belirtilmedi')));}
        return implode("\n",$out);
    }
    public static function hours_form(string $s,string $l): string {
        $en=$l==='en';$a=json_decode($s,true);$a=is_array($a)?$a:[];
        $days=$en?['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']:['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'];
        $o='<fieldset style="margin:16px 0;padding:16px;border:1px solid #dbc7b6;border-radius:9px"><legend>'.esc_html($en?'Opening hours':'Çalışma saatleri').'</legend><label><input type="checkbox" name="hours_edit" value="1"> '.esc_html($en?'Change opening hours (otherwise keep current hours)':'Çalışma saatlerini değiştir (işaretlenmezse mevcut saatler korunur)').'</label>';
        if($s!==''&&!$a)$o.='<p>'.esc_html(($en?'Current hours: ':'Mevcut saatler: ').$s).'</p>';
        foreach($days as $i=>$day){$r=$a[$i]??[];$st=$r['state']??'closed';
            $o.='<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:6px 0"><b style="min-width:115px">'.esc_html($day).'</b><select name="hours['.$i.'][state]">';
            foreach(['closed'=>($en?'Closed':'Kapalı'),'open'=>($en?'Open':'Açık'),'all'=>($en?'24 hours':'24 saat')] as $key=>$text)$o.='<option value="'.esc_attr($key).'"'.selected($st,$key,false).'>'.esc_html($text).'</option>';
            $o.='</select><input type="time" name="hours['.$i.'][open]" value="'.esc_attr($r['open']??'09:00').'"><input type="time" name="hours['.$i.'][close]" value="'.esc_attr($r['close']??'18:00').'"></div>';
        }
        return $o.'</fieldset>';
    }
    public static function limit(int $id): int {
        if(!function_exists('hmt_r118_topic')){
            $f=WP_CONTENT_DIR.'/mu-plugins/hmt-profile-templates/profile-access.php';
            if(!is_file($f))return 0;require_once $f;
        }
        $topic=hmt_r118_topic($id);
        if($topic===''||$topic==='health')return 0;
        $st=HMT_Zonguldak_Listing_Tier_300::status_for_listing($id,$topic,'tr');
        return min(5,max(0,(int)($st['photo_limit']??0)));
    }
    private static function root(bool $create): string {
        $home=dirname(untrailingslashit(ABSPATH));$p=$home.'/HMT-PROFILE-PHOTO-QUEUE';
        if(realpath($home)!==$home||is_link($p))throw new RuntimeException('Özel fotoğraf alanı doğrulanamadı.');
        if(!is_dir($p)&&$create&&!mkdir($p,0700)&&!is_dir($p))throw new RuntimeException('Özel fotoğraf alanı açılamadı.');
        if(!is_dir($p)||realpath($p)!==$p||(fileperms($p)&0077)!==0)throw new RuntimeException('Özel fotoğraf alanı güvenli değil.');
        return $p;
    }
    private static function path(array $file): string {
        $n=$file['name']??'';
        if(!is_string($n)||!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$n))throw new RuntimeException('Fotoğraf dosyası geçersiz.');
        $p=self::root(false).'/'.$n;
        if(!is_file($p)||is_link($p)||realpath($p)!==$p)throw new RuntimeException('Fotoğraf bulunamadı.');
        return $p;
    }
    public static function manifest(array $f): bool {
        return is_string($f['name']??null)&&preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$f['name'])===1&&
            in_array($f['mime']??null,['image/jpeg','image/png','image/webp'],true)&&is_int($f['size']??null)&&$f['size']>0&&$f['size']<=self::MAX_BYTES&&
            is_int($f['w']??null)&&is_int($f['h']??null)&&$f['w']>=100&&$f['h']>=100&&$f['w']*$f['h']<=self::MAX_PIXELS&&
            is_string($f['sha']??null)&&preg_match('/^[a-f0-9]{64}$/D',$f['sha'])===1;
    }
    private static function checked(array $f): string {
        if(!self::manifest($f))throw new RuntimeException('Fotoğraf kaydı bozuk.');
        $p=self::path($f);
        if(filesize($p)!==$f['size']||!hash_equals($f['sha'],hash_file('sha256',$p)))throw new RuntimeException('Fotoğraf doğrulaması başarısız.');
        return $p;
    }
    public static function stage($files,int $root): array {
        if($files===null)return [];
        if(!is_array($files)||!is_array($files['error']??null)||!is_array($files['tmp_name']??null)||!is_array($files['size']??null))throw new RuntimeException('Fotoğraf isteği geçersiz.');
        $errs=$files['error'];if(count($errs)>5)throw new RuntimeException('En fazla beş fotoğraf.');
        $num=0;foreach($errs as $err)if($err!==UPLOAD_ERR_NO_FILE)$num++;
        if(!$num)return [];
        if($num>self::limit($root))throw new RuntimeException('Üyelik fotoğraf sınırı aşıldı.');
        $out=[];
        try{
            foreach($errs as $i=>$err){
                if($err===UPLOAD_ERR_NO_FILE)continue;
                $p=$files['tmp_name'][$i]??null;$sz=$files['size'][$i]??0;
                if($err!==UPLOAD_ERR_OK||!is_string($p)||!is_uploaded_file($p)||!is_int($sz)||$sz<=0||$sz>self::MAX_BYTES||filesize($p)!==$sz)throw new RuntimeException('Fotoğraf yüklenemedi veya 3 MB sınırı aşıldı.');
                $info=@getimagesize($p);$mime=is_array($info)?($info['mime']??''):'';
                $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
                if(!$ext||!class_exists('finfo')||(new finfo(FILEINFO_MIME_TYPE))->file($p)!==$mime)throw new RuntimeException('Yalnızca JPEG, PNG ve WebP fotoğrafları kabul edilir.');
                $f=['name'=>bin2hex(random_bytes(24)).'.'.$ext,'mime'=>$mime,'size'=>$sz,'w'=>(int)$info[0],'h'=>(int)$info[1],'sha'=>hash_file('sha256',$p)];
                if(!self::manifest($f))throw new RuntimeException('Fotoğraf boyutları geçersiz.');
                $target=self::root(true).'/'.$f['name'];
                if(file_exists($target)||!move_uploaded_file($p,$target))throw new RuntimeException('Özel fotoğraf kaydı yapılamadı.');
                $out[]=$f;if(!chmod($target,0600))throw new RuntimeException('Fotoğraf erişimi korunamadı.');
                self::checked($f);
            }
            return $out;
        }catch(Throwable $e){self::discard($out);throw $e;}
    }
    public static function discard(array $files): void {
        foreach($files as $f){try{$p=self::path($f);if(is_file($p)&&!is_link($p))unlink($p);}catch(Throwable $e){}}
    }
    public static function preview(): void {
        if(!current_user_can('manage_options'))wp_die('Yetki yok.','',403);
        $id=isset($_GET['request'])&&is_string($_GET['request'])?absint($_GET['request']):0;$i=isset($_GET['index'])&&is_string($_GET['index'])?absint($_GET['index']):0;
        check_admin_referer('hmt_profile_photo_'.$id.'_'.$i);
        if(get_post_type($id)!==HMT_Profile_Review_123::CPT||get_post_status($id)!=='private'||get_post_meta($id,'_hmt_profile_state',true)!=='pending')wp_die('Fotoğraf bulunamadı.','',404);
        $files=get_post_meta($id,'_hmt_profile_photos_124',true);$f=is_array($files)?($files[$i]??null):null;
        try{if(!is_array($f))throw new RuntimeException();$p=self::checked($f);}catch(Throwable $e){wp_die('Fotoğraf bulunamadı.','',404);}
        nocache_headers();header('X-Content-Type-Options: nosniff');header('Content-Type: '.$f['mime']);header('Content-Length: '.filesize($p));header('Content-Disposition: inline');readfile($p);exit;
    }
    public static function approve(array $files,int $root,int $uid,array &$created): array {
        if(!current_user_can('manage_options')||!$files||count($files)>self::limit($root))throw new RuntimeException('Fotoğraf üyelik hakkı değişti.');
        require_once ABSPATH.'wp-admin/includes/image.php';
        $uploads=wp_upload_dir();$path=$uploads['path']??'';
        if(!empty($uploads['error'])||!is_dir($path)||realpath($path)!==$path||is_link($path)||!str_starts_with($path,trailingslashit($uploads['basedir'])))throw new RuntimeException('Medya dizini doğrulanamadı.');
        $ids=[];
        foreach($files as $f){
            $src=self::checked($f);$stem='hmt-business-'.$root.'-'.bin2hex(random_bytes(12));
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$f['mime']];
            $dest=$path.'/'.$stem.'.'.$ext;
            if(file_exists($dest))throw new RuntimeException('Fotoğraf hedefi çakışıyor.');
            $created[]=['dir'=>$path,'stem'=>$stem,'id'=>0];$j=count($created)-1;
            $editor=wp_get_image_editor($src);if(is_wp_error($editor))throw new RuntimeException('Fotoğraf açılamadı.');
            if($f['w']>1600||$f['h']>1600){$resize=$editor->resize(1600,1600,false);if(is_wp_error($resize))throw new RuntimeException('Fotoğraf boyutlandırılamadı.');}
            $saved=$editor->save($dest,$f['mime']);if(is_wp_error($saved)||($saved['path']??'')!==$dest||!is_file($dest))throw new RuntimeException('Fotoğraf hazırlanamadı.');
            $att=wp_insert_attachment(['post_mime_type'=>$f['mime'],'post_title'=>get_the_title($root),'post_status'=>'inherit','post_author'=>$uid,'post_parent'=>$root],$dest,$root,true);
            if(is_wp_error($att)||!$att)throw new RuntimeException('Medya kaydı oluşturulamadı.');
            $created[$j]['id']=(int)$att;
            $filter=static fn($sizes)=>array_intersect_key($sizes,array_fill_keys(['thumbnail','medium','medium_large','large'],true));
            add_filter('intermediate_image_sizes_advanced',$filter,PHP_INT_MAX);
            try{$meta=wp_generate_attachment_metadata($att,$dest);}finally{remove_filter('intermediate_image_sizes_advanced',$filter,PHP_INT_MAX);}
            if(!is_array($meta)||empty($meta['width'])||!wp_update_attachment_metadata($att,$meta)&&get_post_meta($att,'_wp_attachment_metadata',true)!==$meta)throw new RuntimeException('Medya boyutları doğrulanamadı.');
            if(!wp_attachment_is_image($att)||!wp_get_attachment_image_url($att,'large'))throw new RuntimeException('Medya doğrulanamadı.');
            $ids[]=(int)$att;
        }
        return $ids;
    }
    public static function cleanup_created(array $created): void {
        foreach($created as $r){
            $d=$r['dir']??'';$s=$r['stem']??'';
            if(is_string($d)&&realpath($d)===$d&&!is_link($d)&&is_string($s)&&preg_match('/^hmt-business-[1-9][0-9]*-[a-f0-9]{24}$/D',$s)){
                foreach(glob($d.'/'.$s.'*')?:[] as $f){if(dirname($f)===$d&&is_file($f)&&!is_link($f))unlink($f);}
            }
            if(!empty($r['id']))clean_post_cache((int)$r['id']);
        }
    }
    public static function display_ids(array $new,array $old,int $limit): array {
        if($limit<1||$limit>5||count($new)>$limit)throw new RuntimeException('Fotoğraf hakkı geçersiz.');
        return array_slice(array_values(array_unique(array_filter(array_map('absint',array_merge($new,$old))))),0,$limit);
    }
}
PHP
chmod --reference="$F" "$B/candidate.php"
"$P" -l "$B/candidate.php"
"$P" -l "$B/media-test.php"
cat > "$B/test.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))exit(1);
global $wpdb;
foreach([$wpdb->posts,$wpdb->postmeta,$wpdb->options] as $table){$r=$wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$table),ARRAY_A);if(!$r||strtolower($r['Engine']??'')!=='innodb')exit(1);}
if(get_posts(['post_type'=>HMT_Profile_Review_123::CPT,'post_status'=>'private','fields'=>'ids','posts_per_page'=>1,'meta_key'=>'_hmt_profile_state','meta_value'=>'pending','suppress_filters'=>true])){echo "BEKLEYEN_ESKI_TALEP_VAR\n";exit(1);}
if(!class_exists('HMT_Profile_Media_124'))require getenv('B').'/media-test.php';
$t=0;$test=static function($label,$pass)use(&$t){if(!$pass){echo "R124_TEST_RED | $label\n";exit(1);}$t++;};
$reject=static function(callable $f){try{$f();return false;}catch(RuntimeException $e){return true;}};
$days=array_fill(0,7,['state'=>'closed']);$days[0]=['state'=>'open','open'=>'09:00','close'=>'18:00'];$days[1]=['state'=>'all'];$j=HMT_Profile_Media_124::hours($days);
$test('7 gün',count(json_decode($j,true))===7);
$test('gece açık',HMT_Profile_Media_124::hours(array_replace($days,[0=>['state'=>'open','open'=>'20:00','close'=>'02:00']]))!=='');
$test('saat doğrulama',$reject(fn()=>HMT_Profile_Media_124::hours(array_replace($days,[0=>['state'=>'open','open'=>'29:00','close'=>'18:00']]))));
$test('eksik gün reddi',$reject(fn()=>HMT_Profile_Media_124::hours(array_slice($days,0,6))));
$test('normalize',HMT_Profile_Media_124::normalize_hours($j)===$j);
$f=['name'=>str_repeat('a',48).'.jpg','mime'=>'image/jpeg','size'=>10000,'w'=>800,'h'=>600,'sha'=>str_repeat('a',64)];
$test('foto manifest',HMT_Profile_Media_124::manifest($f));
$test('sahte yol reddi',!HMT_Profile_Media_124::manifest(array_replace($f,['name'=>'../../test.jpg'])));
$test('yüksek piksel reddi',!HMT_Profile_Media_124::manifest(array_replace($f,['w'=>10000,'h'=>10000])));
$test('3MB sınırı',!HMT_Profile_Media_124::manifest(array_replace($f,['size'=>4000000])));
$test('sahte mime reddi',!HMT_Profile_Media_124::manifest(array_replace($f,['mime'=>'text/html'])));
$test('standart kapak',HMT_Profile_Media_124::display_ids([101],[10,11],1)===[101]);
$test('plus galeri',HMT_Profile_Media_124::display_ids([101,102],[10,11,12,13],5)===[101,102,10,11,12]);
$test('foto sınırı',$reject(fn()=>HMT_Profile_Media_124::display_ids([101,102],[],1)));
$test('test yayında değil',get_post_status(62415)==='pending'&&get_post_status(62416)==='pending');
$test('mevcut profil yayında',get_post_status(10909)==='publish'&&get_post_status(10910)==='publish');
if($t!==15)exit(1);
echo "R124_TEST_OK | $t/15 | GERCEK_FOTO_YUKLENMEDI | MEVCUT_PROFIL_YAZILMADI\n";
PHP
"$P" "$B/test.php"
if [ "$MODE" = --check ];then echo "R124_CHECK_OK | CANLIYA_YAZILMADI | YEDEK=$B";exit 0;fi
cmp -s "$F" "$B/original.php"
rollback(){ cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"; echo "R124_GERI_ALINDI | YEDEK=$B"; }
trap rollback EXIT
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
"$P" "$B/test.php"
"$P" <<'PHP'
<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Profile_Media_124')||has_action('admin_post_hmt_profile_photo_124',[HMT_Profile_Media_124::class,'preview'])===false)exit(1);
$days=array_fill(0,7,['state'=>'closed']);$j=HMT_Profile_Media_124::hours($days);
$v=['address'=>'Test','phone'=>'','website'=>'','whatsapp'=>'','instagram'=>'','facebook'=>'','youtube'=>'','linkedin'=>'','description_tr'=>'','description_en'=>'','hours'=>$j];
if(HMT_Profile_Review_123::normalize($v)['hours']!==$j)exit(1);
echo "R124_RUNTIME_OK | SAATLER_AKTIF | OZEL_FOTO_INCELEME | MAIL_KORUMA_AKTIF\n";
PHP
trap - EXIT
sha256sum "$F"
echo "R124_OK | YEDEK=$B"
