#!/usr/bin/env bash
set -eu
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 1;;esac
cd "$HOME/public_html"
[ "$(pwd -P)" = "$HOME/public_html" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
DIR=wp-content/plugins/hmt-isletme-sahiplenme/includes
NEW="$DIR/membership-commerce.php"
OLD=864b2a045967f4f67a346d365d783a814055d7b4580ae03a5e47da2fb05b4d1c
[ -f "$F" ] && [ ! -L "$F" ] && [ ! -e "$NEW" ] && [ ! -L "$NEW" ] && [ ! -L "$DIR" ]
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
B=$(mktemp -d "$HOME/HMT-R107-COMMERCE.XXXXXXXX")
export B F
cp -p "$F" "$B/original.php"
cat > "$B/membership-commerce.php" <<'HMT_MODULE'
<?php
/**
 * HMT Annual Membership Commerce administration.
 * No provider credentials or real payment endpoint; test orders cannot activate listings.
 */
defined('ABSPATH') || exit;
final class HMT_Membership_Admin_107 {
    const ORDER='hmt_member_order';
    const PRICE='hmt_business_plus_price_minor_v1';
    const BANNER='hmt_business_banner_prices_minor_v1';
    const PAGE='hmt-membership-commerce';
    const SCOPES=['national_home'=>'Türkiye ana sayfa','cities'=>'Şehirler sayfası','city_home'=>'İl ana sayfası','city_topic'=>'İl konu sayfası'];
    public static function boot(): void {
        add_action('init',[__CLASS__,'register_orders'],8);
        add_action('admin_menu',[__CLASS__,'menu']);
        add_action('admin_post_hmt_membership_price_save',[__CLASS__,'save_prices']);
        add_action('admin_post_hmt_membership_test_new',[__CLASS__,'new_test']);
        add_action('admin_post_hmt_membership_test_result',[__CLASS__,'test_result']);
    }
    public static function register_orders(): void {
        register_post_type(self::ORDER,['labels'=>['name'=>'HMT Üyelik İşlemleri'],'public'=>false,'publicly_queryable'=>false,'show_ui'=>false,'show_in_rest'=>false,'exclude_from_search'=>true,'supports'=>['title'],'rewrite'=>false,'query_var'=>false]);
    }
    public static function parse_price($value,bool $allow_zero=false): ?int {
        if(!is_string($value)||!preg_match('/^(0|[1-9][0-9]{0,6})(?:[.,]([0-9]{1,2}))?$/D',trim($value),$m))return null;
        $v=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
        return ($v===0&&!$allow_zero)||$v>999999999?null:$v;
    }
    public static function next_test_state(string $old,string $choice): ?string {
        if($old!=='test_pending')return null;
        if($choice==='success')return 'test_paid';
        if($choice==='failure')return 'test_failed';
        return null;
    }
    public static function banner_prices(): array {
        $raw=(array)get_option(self::BANNER,[]);
        $v=[];
        foreach(self::SCOPES as $k=>$label){
            $x=$raw[$k]??0;
            $v[$k]=is_scalar($x)&&preg_match('/^[0-9]{1,9}$/D',(string)$x)?(int)$x:0;
        }
        return $v;
    }
    private static function can_test(): bool {
        if(!class_exists('HMT_Zonguldak_Listing_Tier_300')||!function_exists('hmt_membership_pause_mail')||!has_filter('pre_wp_mail','hmt_membership_pause_mail'))return false;
        $o=HMT_Zonguldak_Listing_Tier_300::membership_offer();
        return ($o['live_payment']??null)===false;
    }
    private static function authorize(string $nonce): void {
        if(!current_user_can('manage_options')||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Yetki veya istek doğrulanamadı.','',403);
        check_admin_referer($nonce);
        if(!self::can_test())wp_die('Test koruması etkin değil.','',403);
    }
    private static function admin_url(): string {
        return admin_url('edit.php?post_type=at_biz_dir&page='.self::PAGE);
    }
    private static function redirect(string $result): void {
        wp_safe_redirect(add_query_arg('hmt_result',$result,self::admin_url()));exit;
    }
    public static function menu(): void {
        add_submenu_page('edit.php?post_type=at_biz_dir','HMT Üyelik ve Ödemeler','HMT Üyelik ve Ödemeler','manage_options',self::PAGE,[__CLASS__,'page']);
    }
    public static function save_prices(): void {
        self::authorize('hmt_membership_price_save');
        $value=isset($_POST['plus'])&&is_string($_POST['plus'])?wp_unslash($_POST['plus']):null;
        $plus=self::parse_price($value,false);
        $raw=isset($_POST['banner'])&&is_array($_POST['banner'])?wp_unslash($_POST['banner']):[];
        if($plus===null)wp_die('Plus fiyatını geçerli TL tutarı olarak girin.','',422);
        $banner=[];
        foreach(self::SCOPES as $k=>$label){
            $value=$raw[$k]??null;
            $p=self::parse_price($value,true);
            if($p===null)wp_die('Geçersiz banner fiyatı.','',422);
            $banner[$k]=$p;
        }
        update_option(self::PRICE,$plus,false);
        update_option(self::BANNER,$banner,false);
        if((int)get_option(self::PRICE,0)!==$plus||self::banner_prices()!==$banner)wp_die('Fiyat kaydetme doğrulanmadı.','',500);
        self::redirect('prices_saved');
    }
    public static function new_test(): void {
        self::authorize('hmt_membership_test_new');
        $o=HMT_Zonguldak_Listing_Tier_300::membership_offer();
        $minor=(int)$o['plus_minor'];
        if($minor<1)wp_die('Geçersiz tutar.','',422);
        $meta=['_hmt_order_mode'=>'test','_hmt_order_state'=>'test_pending','_hmt_order_price_minor'=>$minor,'_hmt_order_currency'=>'TRY','_hmt_order_plan'=>'plus','_hmt_order_days'=>365,'_hmt_order_listing_id'=>0];
        $id=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_title'=>'HMT TEST - '.current_time('mysql'),'post_author'=>get_current_user_id(),'meta_input'=>$meta],true);
        if(is_wp_error($id)||!$id)wp_die('Test siparişi kaydedilemedi.','',500);
        foreach($meta as $k=>$v){
            if((string)get_post_meta($id,$k,true)!==(string)$v){wp_delete_post($id,true);wp_die('Test siparişi doğrulanamadı.','',500);}
        }
        self::redirect('test_created');
    }
    public static function test_result(): void {
        $id=isset($_POST['order_id'])&&is_scalar($_POST['order_id'])?absint($_POST['order_id']):0;
        self::authorize('hmt_membership_test_result_'.$id);
        if(get_post_type($id)!==self::ORDER||get_post_status($id)!=='private'||get_post_meta($id,'_hmt_order_mode',true)!=='test'||(string)get_post_meta($id,'_hmt_order_listing_id',true)!=='0')wp_die('Geçerli test siparişi yok.','',404);
        $choice=isset($_POST['choice'])&&is_string($_POST['choice'])?sanitize_key(wp_unslash($_POST['choice'])):'';
        $old=(string)get_post_meta($id,'_hmt_order_state',true);
        $next=self::next_test_state($old,$choice);
        if($next===null||!update_post_meta($id,'_hmt_order_state',$next,$old))wp_die('Test sonucu zaten işlendi veya geçersiz.','',409);
        update_post_meta($id,'_hmt_order_test_result_at',current_time('mysql',true));
        // TEST flow has no listing, no payment provider, no external mail and no entitlement write.
        self::redirect('test_result');
    }
    private static function input_money(int $minor): string {
        return number_format($minor/100,2,',','');
    }
    private static function display_money(int $minor): string {
        return number_format($minor/100,2,',','.').' TL';
    }
    public static function page(): void {
        if(!current_user_can('manage_options'))wp_die('Yetki yok.','',403);
        if(!self::can_test()){echo '<div class="wrap"><h1>HMT Üyelik ve Ödemeler</h1><div class="notice notice-error"><p>Test koruması etkin değil; işlemler durduruldu.</p></div></div>';return;}
        $offer=HMT_Zonguldak_Listing_Tier_300::membership_offer();
        $prices=self::banner_prices();
        $msg=isset($_GET['hmt_result'])&&is_string($_GET['hmt_result'])?sanitize_key(wp_unslash($_GET['hmt_result'])):'';
        $messages=['prices_saved'=>'Fiyatlar kaydedildi. Eski sipariş tutarları değişmedi.','test_created'=>'Test siparişi oluşturuldu; ödeme alınmadı.','test_result'=>'Test sonucu işlendi; gerçek üyeliğe hak tanınmadı.'];
        echo '<div class="wrap"><h1>HMT Üyelik ve Ödemeler</h1><div class="notice notice-warning"><p><strong>TAHSİLAT KAPALI · TEST MODU</strong> — Gerçek kart, API anahtarı veya ücretli hak kullanılmaz. Otomatik bildirimler kapalı.</p></div>';
        if(isset($messages[$msg]))echo '<div class="notice notice-success"><p>'.esc_html($messages[$msg]).'</p></div>';
        echo '<h2>Üyelik ücretleri</h2><p>Standart: 0 TL · Plus: 365 gün · Banner üyelikten bağımsızdır.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_membership_price_save">';
        wp_nonce_field('hmt_membership_price_save');
        echo '<table class="form-table"><tr><th><label for="hmt-plus">Plus yıllık tutar (TL)</label></th><td><input id="hmt-plus" name="plus" inputmode="decimal" required value="'.esc_attr(self::input_money((int)$offer['plus_minor'])).'"></td></tr></table><h2>Banner fiyatları – 30 günlük teklif referansı</h2><p>0 TL girilen konum henüz fiyatlandırılmamıştır ve teklif alınır; ücretsiz reklam hakkı sağlamaz. Her kampanya ayrıca yönetici onayı ve tarih gerektirir.</p><table class="form-table">';
        foreach(self::SCOPES as $k=>$label){
            echo '<tr><th><label for="hmt-banner-'.esc_attr($k).'">'.esc_html($label).'</label></th><td><input id="hmt-banner-'.esc_attr($k).'" name="banner['.esc_attr($k).']" inputmode="decimal" required value="'.esc_attr(self::input_money($prices[$k])).'"></td></tr>';
        }
        echo '</table>';submit_button('Fiyatları Kaydet');echo '</form><hr><h2>Ödeme simülatörü</h2><p>Bu bölüm yalnızca yöneticiye açıktır. PayTR veya başka kuruluşla dış bağlantı kurulmaz. Test siparişi gerçek işletmeye bağlanmaz ve ödeme alınmaz.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_membership_test_new">';
        wp_nonce_field('hmt_membership_test_new');submit_button('Test Plus Siparişi Oluştur','secondary','submit',false);echo '</form>';
        $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>20,'meta_key'=>'_hmt_order_mode','meta_value'=>'test','orderby'=>'date','order'=>'DESC']);
        echo '<h3>Son 20 test siparişi</h3><table class="widefat striped"><thead><tr><th>Sipariş</th><th>Satın alma anındaki fiyat</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>';
        if(!$orders)echo '<tr><td colspan="4">Henüz test siparişi yok.</td></tr>';
        foreach($orders as $p){
            $id=(int)$p->ID;$state=(string)get_post_meta($id,'_hmt_order_state',true);
            $labels=['test_pending'=>'Test bekliyor','test_paid'=>'Test başarılı','test_failed'=>'Test başarısız'];
            echo '<tr><td>#'.esc_html((string)$id).'</td><td>'.esc_html(self::display_money((int)get_post_meta($id,'_hmt_order_price_minor',true))).'</td><td>'.esc_html($labels[$state]??'İncele').'</td><td>';
            if($state==='test_pending'){
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input name="action" type="hidden" value="hmt_membership_test_result"><input name="order_id" type="hidden" value="'.esc_attr((string)$id).'">';
                wp_nonce_field('hmt_membership_test_result_'.$id);
                echo '<button class="button button-secondary" name="choice" value="success">Başarılı Simüle Et</button> <button class="button" name="choice" value="failure">Başarısız Simüle Et</button></form>';
            }else echo 'Sonuçlandı';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
HMT_Membership_Admin_107::boot();
HMT_MODULE
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||get_option('home')!=='https://hellomyturkiye.com'||get_option('siteurl')!=='https://hellomyturkiye.com')exit(1);
if(!has_filter('pre_wp_mail','hmt_membership_pause_mail')||!class_exists('HMT_Zonguldak_Listing_Tier_300')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false||class_exists('HMT_Membership_Admin_107')||post_type_exists('hmt_member_order'))exit(1);
$s=file_get_contents(getenv('F'));
$a="if (!defined('ABSPATH')) { exit; }";
$b=$a."\nrequire_once __DIR__.'/includes/membership-commerce.php';";
if(substr_count($s,$a)!==1||strpos($s,'membership-commerce.php')!==false)exit(1);
$s=str_replace($a,$b,$s);
if(file_put_contents(getenv('B').'/candidate.php',$s)!==strlen($s))exit(1);
echo "R107_ADAY_OK | MAIL_KORUMA_AKTIF | GERCEK_ODEME_KAPALI\n";
PHP
"$P" -l "$B/candidate.php"
"$P" -l "$B/membership-commerce.php"
cat > "$B/test.php" <<'PHP'
<?php
define('ABSPATH',__DIR__.'/');
function add_action(...$args){}
require __DIR__.'/membership-commerce.php';
$c='HMT_Membership_Admin_107';
$cases=[['790',false,79000],['790,50',false,79050],['790.5',false,79050],['0',false,null],['0',true,0],['-10',false,null],['1.000,00',false,null],['10000000',false,null]];
foreach($cases as [$s,$zero,$expect])if($c::parse_price($s,$zero)!==$expect)exit(1);
if($c::next_test_state('test_pending','success')!=='test_paid'||$c::next_test_state('test_pending','failure')!=='test_failed'||$c::next_test_state('test_paid','failure')!==null||$c::next_test_state('test_pending','unknown')!==null)exit(1);
echo "R107_TEST_OK | 12/12 | ODEME_SIMULASYONU\n";
PHP
"$P" -l "$B/test.php"
"$P" "$B/test.php"
if [ "$MODE" = --check ]; then echo "R107_CHECK_OK | YEDEK=$B | CANLIYA_YAZILMADI";exit 0;fi
printf '%s  %s\n' "$OLD" "$F" | sha256sum -c -
[ ! -e "$NEW" ] && [ ! -L "$NEW" ] && [ ! -L "$DIR" ]
mkdir -p "$DIR"
rollback(){
 if [ -f "$NEW" ]; then mv "$NEW" "$B/rollback-membership-commerce.php"; fi
 cp -p "$B/original.php" "$B/restore.php" && mv -f "$B/restore.php" "$F"
}
trap rollback EXIT
cp "$B/membership-commerce.php" "$NEW"
chmod 644 "$NEW"
chmod --reference="$F" "$B/candidate.php"
mv -f "$B/candidate.php" "$F"
"$P" -l "$F"
"$P" -l "$NEW"
"$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni'||!class_exists('HMT_Membership_Admin_107')||!post_type_exists('hmt_member_order')||!has_action('admin_post_hmt_membership_price_save')||!has_action('admin_post_hmt_membership_test_new')||!has_action('admin_post_hmt_membership_test_result')||!has_filter('pre_wp_mail','hmt_membership_pause_mail')||HMT_Zonguldak_Listing_Tier_300::membership_offer()['live_payment']!==false)exit(1);
echo "R107_RUNTIME_OK | FIYAT_PANELI | TEST_SIPARISI | GERCEK_ODEME_KAPALI\n";
PHP
trap - EXIT
sha256sum "$F" "$NEW"
echo "R107_OK | YEDEK=$B"
