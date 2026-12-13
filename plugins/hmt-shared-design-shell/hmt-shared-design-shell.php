<?php
/**
 * Plugin Name: HMT Ortak Tasarım Kabuğu — 5 Kurumsal Sayfa
 * Description: Zonguldak referans tasarımıyla ortak üst/alt gezinme. HMT Tasarım Merkezi renk ayarlarını okur; içerikleri, formları, KVKK metnini ve çerez yönetimini değiştirmez.
 * Version: 1.3.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
const HMT_SHELL_VERSION = '1.3.0';
require_once __DIR__ . '/includes/cities.php';
require_once __DIR__ . '/includes/home.php';
function hmt_shell_targets(): array {return array(1200,1202,3,2412,2408);}
function hmt_shell_id(): int {
 if (is_admin() || !function_exists('is_page') || !is_page()) return 0;
 $id=(int)get_queried_object_id();
 return in_array($id,hmt_shell_targets(),true) || HMT_Shell_Cities::language($id) ? $id : 0;
}
function hmt_shared_chrome_enabled(): bool {return (bool)hmt_shell_id();}
function hmt_shell_language(int $id): string {
 $pages=array(1200=>'/en/about-us/',1202=>'/en/contact-us/',3=>'/en/privacy-policy/',2412=>'/en/cookie-policy/',2408=>'/en/terms-and-conditions/');
 return home_url($pages[$id]??'/en/');
}
function hmt_shell_header(int $id): string {
 $home=esc_url(home_url('/'));$city=esc_url(home_url('/sehirler/'));$zong=esc_url(home_url('/sehirler/zonguldak/'));
 $tr=esc_url(get_permalink($id));$en=esc_url(hmt_shell_language($id));
 $labels=array(1200=>'Hakkımızda bölümünü keşfet',1202=>'İletişim bölümünü keşfet',3=>'Gizlilik metnini oku',2412=>'Çerez politikasını oku',2408=>'Kullanım koşullarını oku');
 $label=esc_html($labels[$id]??'Sayfayı incele');
 $brand='<a class="hmtmotion__brand" href="'.$home.'"><span aria-hidden="true">81</span><strong>HELLO MY<br>TÜRKİYE</strong></a>';
 return '<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-header" aria-label="Hello My Türkiye ortak üst menüsü"><div class="hmtmotion__bar">'
  .$brand.'<nav aria-label="Rehber bölümleri"><a href="'.$city.'">Şehirler</a><a href="'.$zong.'">Şehir rehberine dön</a><a href="#hmt-shell-main">'.$label.'</a></nav>'
  .'<div class="hmtmotion__languages" aria-label="Diller"><a lang="tr" hreflang="tr" href="'.$tr.'" aria-current="true">Türkçe</a><a lang="en" hreflang="en" href="'.$en.'">English</a></div></div></section>';
}
function hmt_shell_footer(int $id): string {
 $home=esc_url(home_url('/'));$city=esc_url(home_url('/sehirler/'));
 $add=esc_url(home_url('/listeleme-ekle/'));$account=esc_url(home_url('/kontrol-paneli/'));
 $tr=esc_url(get_permalink($id));$en=esc_url(hmt_shell_language($id));$search_id='hmtmotion-search-'.$id;
 return '<section class="hmtip hmtip--motion hmtip--topic hmt-shell-motion-chrome hmt-shell-motion-bottom" aria-label="Hello My Türkiye ortak alt menüsü">'
 .'<footer class="hmtmotion__footer"><div class="hmtmotion__footergrid"><div>'
 .'<a class="hmtmotion__brand" href="'.$home.'"><span aria-hidden="true">81</span><strong>HELLO MY<br>TÜRKİYE</strong></a>'
 .'<p>İnsanları Türkiye genelindeki doğrulanmış işletmelerle buluşturan ulusal bir platform.</p>'
 .'<div class="hmtmotion__languages" aria-label="Diller"><a lang="tr" hreflang="tr" href="'.$tr.'" aria-current="true">Türkçe</a><a lang="en" hreflang="en" href="'.$en.'">English</a></div></div>'
 .'<nav aria-label="Hızlı Erişim"><h3>Hızlı Erişim</h3><ul><li><a href="'.$home.'">Keşfet</a></li><li><a href="'.$city.'">Şehirler</a></li></ul>'
 .'<form action="'.$home.'" method="get" role="search" class="hmtmotion__search"><label for="'.$search_id.'">Türkiye’de ara</label><div><input id="'.$search_id.'" name="s" type="search" required><button type="submit">Ara</button></div></form></nav>'
 .'<div><h3>İşletmeler İçin</h3><p>İşletmenizi Hello My Türkiye’ye ekleyin ve Türkiye’yi keşfeden ziyaretçilere ulaşın.</p>'
 .'<div class="hmtmotion__buttons"><a class="hmtmotion__button" href="'.$add.'">İşletmeni Ücretsiz Ekle</a><a class="hmtmotion__button hmtmotion__button--outline" href="'.$account.'">İşletme Girişi</a></div></div></div>'
 .'<div class="hmtmotion__footerline">81 İL. SINIRSIZ KEŞİF.</div></footer></section>';
}
// Hide Astra heading only on the 3 legal pages (about/contact already handle theirs).
add_filter('astra_the_title_enabled',function($enabled){return hmt_shell_id() ? false : $enabled;},PHP_INT_MAX);
add_filter('body_class',function($classes){if(hmt_shell_id()){$classes[]='hmt-shared-shell-active';$classes[]='hmt-dc-active';if(HMT_Shell_Cities::language(hmt_shell_id()))$classes[]='hmt-cities-active';}return $classes;},300);
add_action('wp_enqueue_scripts',function(){if(!hmt_shell_id())return;
 wp_enqueue_style('hmt-shared-shell-tienne','https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap',array(),null);
 wp_enqueue_style('hmt-shared-motion-core',plugins_url('modules/integrated-pilot/assets/motion-city.css', WP_PLUGIN_DIR.'/hmt-central-core/hmt-central-core.php'),array(),'1.3.3');
 wp_enqueue_style('hmt-shared-shell',plugin_dir_url(__FILE__).'assets/shell.css',array('hmt-shared-motion-core'),HMT_SHELL_VERSION);
 // Reuse actual Design Center source instead of redefining an approximation.
 if(function_exists('hmt_dc_base_style'))wp_add_inline_style('hmt-shared-shell',hmt_dc_base_style());
 $master=WP_PLUGIN_DIR.'/hmt-design-center/assets/center.css';
 if(is_readable($master))wp_add_inline_style('hmt-shared-shell',file_get_contents($master));
 wp_enqueue_script('hmt-shared-ornament',plugin_dir_url(__FILE__).'assets/ornament.js',array(),HMT_SHELL_VERSION,true);
 if (HMT_Shell_Cities::language(hmt_shell_id())) {
   wp_enqueue_style('hmt-shared-cities-panels',plugins_url('assets/restaurant-ornaments.css', WP_PLUGIN_DIR.'/hmt-design-center/hmt-design-center.php'),array('hmt-shared-shell'),'1.0.1-cities');
   wp_enqueue_style('hmt-shared-cities',plugin_dir_url(__FILE__).'assets/cities.css',array('hmt-shared-cities-panels'),(string) filemtime(__DIR__.'/assets/cities.css'));
   wp_enqueue_script('hmt-shared-cities',plugin_dir_url(__FILE__).'assets/cities.js',array(),'1.0.0',true);
 }
 $settings=function_exists('hmt_dc_settings')?(array)hmt_dc_settings():array();
 $accent=sanitize_hex_color($settings['accent']??'#a3263a')?:'#a3263a';
 $paper=sanitize_hex_color($settings['paper']??'#f7f3eb')?:'#f7f3eb';
 $ink=sanitize_hex_color($settings['ink']??'#28252a')?:'#28252a';
 wp_add_inline_style('hmt-shared-shell',':root{--hmt-shell-accent:'.$accent.';--hmt-shell-paper:'.$paper.';--hmt-shell-ink:'.$ink.';}');
},999);
// Earlier About/Contact page-specific plugins append copies at priority 49;
// strip only those two known wrapper nodes, never content, never consent markup.
add_filter('the_content',function($content){
 $id=hmt_shell_id();if(!$id||!is_main_query()||!in_the_loop())return $content;
 $cities_lang = HMT_Shell_Cities::language($id);
 if ($cities_lang) return HMT_Shell_Cities::render($id, $cities_lang, (string) $content);
 if(strpos($content,'class="hmt-shell-page"')!==false)return $content;
 // The old cookie page contains literal Markdown link syntax and a copied
 // Markdown heading fragment. Normalize ONLY those two presentation mistakes
 // at render time; preserve the legal source text in the database.
 if($id===2412){
   $content=str_replace('[https://www.kvkk.gov.tr](https://www.kvkk.gov.tr)',
     '<a class="hmt-kvkk-official" href="https://www.kvkk.gov.tr/" target="_blank" rel="noopener noreferrer">Kişisel Verileri Koruma Kurumu (KVKK) – Resmî Site</a>', $content);
   $content=str_replace('2. Çerez Nedir? ## 1. Çerez Politikası Neleri Kapsar?',
     '2. Çerez Nedir?', $content);
   $content=str_replace('🇹🇷 Türkçe', 'Türkçe', $content);
   $content=str_replace('🇬🇧 English', 'English', $content);
 }
 if($id===1200||$id===1202){
   $content=preg_replace('~<nav\s+class="hma-site-header"\s+id="hma-site-header"[\s\S]*?</nav>~iu','',$content,1);
   $content=preg_replace('~<footer\s+class="hma-site-footer"\s+id="hma-site-footer"[\s\S]*?</footer>~iu','',$content,1);
 }
 // Historic legal templates have their own header and footer. Hide them with
 // CSS rather than deleting DOM nodes: their old JS references these elements.
 return '<div class="hmt-shell-page" data-hmt-shell="v1.2"><div class="hmt-shell-top">'.hmt_shell_header($id).'</div><div class="hmt-shell-content" id="hmt-shell-main">'.$content.'</div>'.hmt_shell_footer($id).'</div>';
},100);

/* Keep SEO for all five pages in a single, auditable register.
 * Existing about/contact SEO is not overwritten. Legal body text and robots unchanged.
 */
function hmt_shell_seo_registry(): array {
 return array(
  1200=>array('title'=>'Hakkımızda | Hello My Türkiye – 81 İl, Sınırsız Keşif','description'=>'Hello My Türkiye hakkında bilgi alın. 81 il hedefimiz, şehir rehberlerimiz, yerel yaşam, gezi planlama ve işletme keşfi yaklaşımımızı tanıyın.','focus'=>'Hello My Türkiye hakkında, Hello My Türkiye, 81 il gezi rehberi, Türkiye şehir rehberi'),
  1202=>array('title'=>'İletişim | Hello My Türkiye – Reklam ve İş Birliği','description'=>'Hello My Türkiye iletişim sayfasından sorularınızı iletin. Reklam, iş birliği, işletme kaydı ve şehir rehberi içerik düzeltmeleri için bize ulaşın.','focus'=>'Hello My Türkiye iletişim, işletme kaydı, reklam ve iş birliği'),
  3=>array('title'=>'Gizlilik Politikası ve KVKK | Hello My Türkiye','description'=>'Hello My Türkiye gizlilik politikası ve KVKK aydınlatma metni: kişisel verilerin işlenmesi, haklarınız ve veri güvenliği hakkında bilgi alın.','focus'=>'Hello My Türkiye gizlilik politikası, KVKK aydınlatma metni, kişisel verilerin korunması'),
  2412=>array('title'=>'Çerez Politikası | Hello My Türkiye','description'=>'Hello My Türkiye çerez politikası: fonksiyonel ve analitik çerezler, onay yönetimi, gizlilik ve çerez tercihleri hakkında bilgi edinin.','focus'=>'Hello My Türkiye çerez politikası, çerez tercihleri, çerez yönetimi'),
  2408=>array('title'=>'Kullanım Koşulları | Hello My Türkiye','description'=>'Hello My Türkiye kullanım koşulları: web sitesi kullanımı, fikri mülkiyet, hesaplar, üçüncü taraf bağlantılar ve kullanıcı sorumluluklarını inceleyin.','focus'=>'Hello My Türkiye kullanım koşulları, site kullanım şartları, üyelik kuralları')
 );
}
function hmt_shell_current_seo(): ?array {$id=hmt_shell_id();$v=hmt_shell_seo_registry();return $v[$id]??null;}
function hmt_shell_seed_seo(): void {
 if(get_option('hmt_shell_seo_seed_110'))return;
 foreach(hmt_shell_seo_registry() as $id=>$seo){
   $post=get_post($id);if(!$post||$post->post_type!=='page')continue;
   // About and Contact own their SEO values in established scoped plugins.
   if(in_array($id,array(1200,1202),true))continue;
   update_post_meta($id,'rank_math_title',$seo['title']);
   update_post_meta($id,'rank_math_description',$seo['description']);
   update_post_meta($id,'rank_math_focus_keyword',$seo['focus']);
   update_post_meta($id,'rank_math_facebook_title',$seo['title']);
   update_post_meta($id,'rank_math_facebook_description',$seo['description']);
   update_post_meta($id,'rank_math_twitter_title',$seo['title']);
   update_post_meta($id,'rank_math_twitter_description',$seo['description']);
   update_post_meta($id,'_thinkrank_focus_keyword',explode(', ',$seo['focus'])[0]);
   update_post_meta($id,'_thinkrank_focus_keywords',explode(', ',$seo['focus']));
 }
 update_option('hmt_shell_seo_seed_110',1,false);
}
register_activation_hook(__FILE__,'hmt_shell_seed_seo');
add_action('init','hmt_shell_seed_seo',98);
add_filter('rank_math/frontend/title',function($value){$s=hmt_shell_current_seo();return $s?$s['title']:HMT_Shell_Cities::seo($value,'seo_title');},110);
add_filter('pre_get_document_title',function($value){$s=hmt_shell_current_seo();return $s?$s['title']:HMT_Shell_Cities::seo($value,'seo_title');},110);
add_filter('rank_math/frontend/description',function($value){$s=hmt_shell_current_seo();return $s?$s['description']:HMT_Shell_Cities::seo($value,'meta_description');},110);
add_filter('rank_math/frontend/canonical',function($value){$id=hmt_shell_id();return $id&&!HMT_Shell_Cities::language($id)?get_permalink($id):$value;},110);
foreach(array('facebook/og_title','twitter/twitter_title') as $suffix){
 add_filter('rank_math/opengraph/'.$suffix,function($value){$s=hmt_shell_current_seo();return $s?$s['title']:HMT_Shell_Cities::seo($value,'seo_title');},110);
}
foreach(array('facebook/og_description','twitter/twitter_description') as $suffix){
 add_filter('rank_math/opengraph/'.$suffix,function($value){$s=hmt_shell_current_seo();return $s?$s['description']:HMT_Shell_Cities::seo($value,'meta_description');},110);
}
// Other SEO plugins may print stale descriptions; for legal pages only, remove
// duplicate HTML meta descriptions after their original filters have run.
add_action('wp_head',function(){if(!in_array(hmt_shell_id(),array(3,2412,2408),true))return;ob_start();$GLOBALS['hmt_shell_seo_head_level']=ob_get_level();},-99990);
add_action('wp_head',function(){
 $id=hmt_shell_id();$lvl=$GLOBALS['hmt_shell_seo_head_level']??0;
 if(!$id||!in_array($id,array(3,2412,2408),true)||!$lvl||ob_get_level()!==$lvl)return;
 $head=ob_get_clean();unset($GLOBALS['hmt_shell_seo_head_level']);
 $head=preg_replace_callback('~<meta\b[^>]*>~iu',function($m){return preg_match('~\bname\s*=\s*["\']description["\']~iu',$m[0])?'':$m[0];},$head);
 echo $head; $s=hmt_shell_current_seo();if($s)echo '<meta name="description" content="'.esc_attr($s['description']).'">' . "\n";
},PHP_INT_MAX);
