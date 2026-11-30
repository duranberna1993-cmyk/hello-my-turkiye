<?php
/**
 * Plugin Name: HMT Zonguldak Eğitim — İzole Tasarım ve SEO
 * Description: Sadece Zonguldak TR Eğitim (?hmt_konu=education); mevcut merkezî bannerı dördüncü eğitim bölümünün altına taşır. Diğer konular ve HMT Core değişmez.
 * Version: 1.2.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
final class HMT_Zonguldak_Egitim_Isolated {
 const VERSION='1.2.0'; const PAGE=6984;
 const TITLE='Zonguldak Eğitim Rehberi | Okullar, Üniversite ve Kurslar';
 const DESC='Zonguldak eğitim rehberi: anaokulları, liseler, Bülent Ecevit Üniversitesi, mesleki eğitim, kurslar, rehberlik, sınavlar ve kütüphaneler.';
 const FOCUS='Zonguldak eğitim rehberi';
 private static $head_buf=null;
 public static function boot(){
  add_filter('the_content',[__CLASS__,'render'],999999);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],1200);
  add_filter('rank_math/frontend/title',[__CLASS__,'title'],999999);
  add_filter('rank_math/frontend/description',[__CLASS__,'desc'],999999);
  add_filter('rank_math/frontend/canonical',[__CLASS__,'canonical'],999999);
  add_filter('rank_math/opengraph/url',[__CLASS__,'canonical'],999999);
  add_filter('rank_math/opengraph/facebook/og_title',[__CLASS__,'title'],999999);
  add_filter('rank_math/opengraph/facebook/og_description',[__CLASS__,'desc'],999999);
  add_filter('rank_math/opengraph/facebook/og_image',[__CLASS__,'image'],999999);
  add_filter('rank_math/opengraph/twitter/title',[__CLASS__,'title'],999999);
  add_filter('rank_math/opengraph/twitter/description',[__CLASS__,'desc'],999999);
  add_filter('rank_math/opengraph/twitter/image',[__CLASS__,'image'],999999);
  add_filter('get_canonical_url',[__CLASS__,'canonical'],999999);
  add_filter('document_title_parts',[__CLASS__,'title_parts'],999999);
  add_filter('get_post_metadata',[__CLASS__,'focus_keyword'],10,4);
  add_action('wp_head',[__CLASS__,'head_before'],-999999);
  add_action('wp_head',[__CLASS__,'head_after'],999999);
  add_action('wp_head',[__CLASS__,'schema'],999998);
 }
 public static function target(){
  if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('education'); }
  return !is_admin() && is_page(self::PAGE) && isset($_GET['hmt_konu'])
   && is_string($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))==='education';
 }
 public static function assets(){if(!self::target())return;
  // Reuse the actual current Deniz & Plajlar stylesheet; do not edit its source plugin.
  wp_enqueue_style('hmt-edu-beaches-parity', content_url('/plugins/hmt-design-center/assets/beaches-editorial.css'), [], '1.6.3');
  wp_enqueue_style('hmt-edu-one',plugins_url('assets/education.css',__FILE__),['hmt-edu-beaches-parity'],self::VERSION);
  wp_enqueue_script('hmt-edu-one',plugins_url('assets/education.js',__FILE__),[],self::VERSION,true);
 }
 private static function data(){
  $lang=function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
  $file=$lang==='en' ? 'content-en.json' : 'content.json';
  $p=plugin_dir_path(__FILE__).$file;
  $d=is_readable($p)?json_decode(file_get_contents($p),true):null;
  return is_array($d)&&count($d['sections']??[])===8?$d:null;
 }
 private static function photo($key){$d=self::data();if(!$d||empty($d['photos'][$key]))return '';return content_url('/uploads/2026/11/'.$d['photos'][$key]);}
 private static function balanced($html,$off,$tag){
  if($off===false||!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',substr($html,$off),$a,PREG_OFFSET_CAPTURE))return false;
  $depth=0;foreach($a[0] as $m){if(stripos($m[0],'</'.$tag)===0){--$depth;if($depth===0)return substr($html,$off,$m[1]+strlen($m[0]));}else{$depth++;}if($depth<0)return false;}
  return false;
 }
 private static function extract($html,$tag,$keys){
  if(!preg_match_all('~<'.preg_quote($tag,'~').'\b[^>]*>~i',$html,$a,PREG_OFFSET_CAPTURE))return false;
  foreach($a[0] as $m){$valid=true;foreach($keys as $key){if(strpos($m[0],$key)===false){$valid=false;break;}}if($valid)return self::balanced($html,$m[1],$tag);}return false;
 }
 private static function btn($label,$url,$external=true){return '<a class="hmted-btn hmt-beach-direction" href="'.esc_url($url).'"'.($external?' target="_blank" rel="noopener noreferrer"':'').'>'.esc_html($label).' <span aria-hidden="true">↗</span></a>';}
 private static function heading($title,$eyebrow,$motif='book'){
  return '<div class="hmt-beach-heading hmted-heading" data-hmted-motif="'.esc_attr($motif).'"><span class="hmt-beach-heading-art" aria-hidden="true"></span><div><span class="hmt-beach-kicker">'.esc_html($eyebrow).'</span><h2>'.esc_html($title).'</h2></div></div>';
 }
 private static function section($s,$index){
  list($slug,$number,$title,$kicker,$sub,$p1,$p2,$action,$motif)=$s;
  $out='<article class="hmt-beach-place hmted-card hmted-reveal" id="hmted-'.esc_attr($slug).'" data-hmted-motif="'.esc_attr($motif).'">';
  // Photos have gentle zoom/reveal only, never Beaches fan/spread/tilt deck animation.
  $en=hmt_g15_lang()==='en';
  $alt=$en?'Real classroom photograph illustrating '.$title:$title.' konusuyla ilgili gerçek eğitim fotoğrafı';
  $out.='<div class="hmt-beach-photo-wrap hmted-pic"><img class="hmt-beach-photo hmted-photo" src="'.esc_url(self::photo($slug)).'" alt="'.esc_attr($alt).'" loading="lazy" decoding="async" width="1600" height="1067"><span class="hmt-beach-img-motif" aria-hidden="true"></span></div>';
  $out.='<div class="hmt-beach-place-body hmted-card-body"><span class="hmt-beach-kicker">'.esc_html($number).' · '.esc_html($kicker).'</span><h3>'.esc_html($title).'</h3><p class="hmt-beach-area">'.esc_html($sub).'</p><p class="hmt-beach-text">'.esc_html($p1).'</p><p class="hmt-beach-note">'.esc_html($p2).'</p><div class="hmt-beach-card-actions hmted-actions">'.self::btn($action[0],$action[1]).'</div></div></article>';
  return $out;
 }
 private static function hero(){
   $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
   $alt=$en?'A real classroom in Zonguldak with a teacher and students':'Öğretmen ve öğrencilerin bulunduğu gerçek sınıf ortamı';
   $out='<header class="hmted-hero" aria-labelledby="hmted-title"><img class="hmted-hero-photo" src="'.esc_url(self::photo('hero')).'" alt="'.esc_attr($alt).'" decoding="async" fetchpriority="high">';
   if($en){
    $out.='<span class="hmted-hero-glow" aria-hidden="true"></span><div class="hmted-hero-inner"><span class="hmted-eyebrow">HELLO MY TÜRKİYE · ZONGULDAK</span><h2 id="hmted-title">Zonguldak Education Guide</h2><p>Explore education in Zonguldak from the first school day to university, vocational training and lifelong learning.</p><div class="hmted-hero-actions"><a href="#hmted-preschool">Explore schools <span aria-hidden="true">↓</span></a><a href="#hmted-university">Discover the university <span aria-hidden="true">↓</span></a><a href="#hmted-courses">See courses <span aria-hidden="true">↓</span></a></div></div><span class="hmted-hero-orn" aria-hidden="true"></span></header>';
   }else{
    $out.='<span class="hmted-hero-glow" aria-hidden="true"></span><div class="hmted-hero-inner"><span class="hmted-eyebrow">HELLO MY TÜRKİYE · ZONGULDAK</span><h2 id="hmted-title">Zonguldak Eğitim Rehberi</h2><p>İlk okul heyecanından üniversite yıllarına, meslek edinmekten yeni bir beceri öğrenmeye kadar Zonguldak’ın eğitim dünyasına yakından bakın. Aileler, öğrenciler ve öğrenmeye devam eden herkes için doğru başlangıç noktaları burada.</p><div class="hmted-hero-actions"><a href="#hmted-preschool">Okulları Keşfet <span aria-hidden="true">↓</span></a><a href="#hmted-university">Üniversiteyi Tanı <span aria-hidden="true">↓</span></a><a href="#hmted-courses">Kurslara Göz At <span aria-hidden="true">↓</span></a></div></div><span class="hmted-hero-orn" aria-hidden="true"></span></header>';
   }
   return $out;
 }
 private static function guide($banner){
  $d=self::data();
  $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
  $lang_attr=$en?'en':'tr';
  $guide_label=$en?'Zonguldak education guide':'Zonguldak eğitim rehberi';
  $intro_title=$en?'Many ways to learn':'Öğrenmek İçin Birçok Yol Var';
  $intro_kicker=$en?'AT EVERY STAGE OF EDUCATION':'EĞİTİMİN HER AŞAMASINDA';
  $intro_text=$en?'Choosing a school, preparing for university or learning a new profession begins with different questions. Explore the information and official starting points that fit your circumstances.':'Bir okul seçmek, üniversiteye hazırlanmak ya da yeni bir meslek öğrenmek farklı sorularla başlar.';
  $options_title=$en?'Education options in Zonguldak':'Zonguldak’ta Eğitim Seçenekleri';
  $options_kicker=$en?'FROM PRESCHOOL TO WORK':'OKUL ÖNCESİNDEN MESLEK HAYATINA';
  $out='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide hmted" id="hmtip-topic-guide" lang="'.$lang_attr.'" aria-label="'.$guide_label.'"><!-- HMT Education Isolated v1.2.0 -->';
  $out.=self::hero();
  $out.='<section class="hmt-beach-intro hmted-intro hmted-reveal">'.self::heading($intro_title,$intro_kicker,'book').'<p class="hmt-beach-lead">'.$intro_text.'</p></section>';
  $out.='<nav class="hmted-quick" aria-label="'.($en?'Education guide quick links':'Eğitim rehberi hızlı bağlantıları').'">';
  foreach($d['sections'] as $s)$out.='<a href="#hmted-'.esc_attr($s[0]).'">'.esc_html($s[2]).'</a>';
  $out.='</nav>';
  $out.=self::heading($options_title,$options_kicker,'graduation');
  $out.='<div class="hmt-beach-place-grid hmted-grid hmted-grid--first">';
  foreach($d['sections'] as $i=>$s){
   $out.=self::section($s,$i);
   if($i===3 && $banner){
    $out.='</div><div class="hmted-midbanner" aria-label="'.($en?'Local business listings':'Yerel işletme tanıtımları').'">'.$banner.'</div>';
    $out.=self::heading($en?'Keep Learning':'Öğrenmeye Devam Et',$en?'FROM COURSES TO LIBRARIES':'KURSLARDAN KÜTÜPHANELERE','lightbulb');
    $out.='<div class="hmt-beach-place-grid hmted-grid hmted-grid--second">';
   }
  }
  $out.='</div>';
  $out.='<section class="hmt-beach-safety hmted-guidance hmted-reveal">'.self::heading($en?'Plan for School, Campus and Daily Life':'Okul, Kampüs ve Günlük Yaşamı Birlikte Planlayın',$en?'MAKE EDUCATION EASIER':'EĞİTİMDE YOLUNUZU KOLAYLAŞTIRIN','graduation').'<p class="hmt-beach-lead">'.($en?'When choosing an institution, also consider transport, accommodation and social life. These details shape everyday life for students and families.':'Bir eğitim kurumuna karar verirken ulaşım, konaklama ve sosyal yaşam seçeneklerini de göz önünde bulundurun. Öğrenciler ve veliler için bu ayrıntılar günlük hayatı doğrudan etkiler.').'</p><div class="hmted-guidance-links">'.self::btn($en?'Zonguldak transport':'Zonguldak Ulaşım',hmt_g15_canonical('transport'),false).self::btn($en?'Zonguldak accommodation':'Zonguldak Konaklama',hmt_g15_canonical('accommodation'),false).'</div></section>';
  $out.='<section class="hmt-beach-faq hmted-faq">'.self::heading($en?'Education in Zonguldak: Quick Answers':'Zonguldak Eğitim Hakkında Kısa Yanıtlar',$en?'FREQUENT QUESTIONS':'EN ÇOK MERAK EDİLENLER','book');
  $q=$en?[
   ['Where can I find university programmes and campus locations?','Use Zonguldak Bülent Ecevit University’s prospective-student pages to review programmes and campus maps.'],
   ['Where can I follow school registration and placement notices?','Check current official notices from the Provincial Directorate of National Education and the Ministry of National Education.'],
   ['How can I find out when public education courses open?','Course dates and capacity change by term. Check the relevant public education centre’s latest notices and application rules.']
  ]:[
   ['Üniversite bölümlerini ve yerleşkeleri nereden görebilirim?','Zonguldak Bülent Ecevit Üniversitesinin aday öğrenci sayfasından bölüm bilgilerini ve yerleşke haritalarını inceleyebilirsiniz.'],
   ['Okul kayıt ve tercih duyurularını nereden takip edebilirim?','Kayıt, nakil ve tercih bilgileri için Zonguldak İl Millî Eğitim Müdürlüğü ile MEB’in güncel resmî duyurularını takip edin.'],
   ['Halk eğitimi kurslarının açılış tarihlerini nasıl öğrenebilirim?','Kurs ve kontenjan bilgileri dönemsel olarak değişir. İlgili halk eğitimi merkezinin duyurularını ve başvuru koşullarını kontrol edin.']
  ];
  foreach($q as $v)$out.='<details><summary>'.esc_html($v[0]).'</summary><p>'.esc_html($v[1]).'</p></details>';
  return $out.'</section></section>';
 }
 public static function render($content){if(!self::target()||strpos($content,'HMT Education Isolated')!==false)return $content;
  if(!self::data())return $content;
  $guide=self::extract($content,'section',['id="hmtip-topic-guide"']);
  $banner=self::extract($content,'div',['hmtcb-topic-placement','data-hmtcb-topic="education"','data-hmtcb-placement="top"']);
  if(!$guide || !$banner || strpos($content,'id="hmtip-district-guide"')===false || strpos($content,'hmtmotion__compact-guide')===false || substr_count($content,$guide)!==1 || substr_count($content,$banner)!==1) return $content;
  $replacement=self::guide($banner);
  $s=str_replace($banner,'',$content);
  $s=str_replace($guide,$replacement,$s);
  // Safety: the original footer, districts and 21 topic navigation are untouched.
  if(strpos($s,'id="hmtip-district-guide"')===false||strpos($s,'hmtmotion__compact-guide')===false||substr_count($s,'data-hmtcb-placement="top"')!==1) return $content;
  return $s;
 }
 public static function title($old){if(!self::target())return $old;$en=hmt_g15_lang()==='en';return $en?'Zonguldak Education Guide | Schools, University and Courses':self::TITLE;}
 public static function desc($old){if(!self::target())return $old;$en=hmt_g15_lang()==='en';return $en?'Zonguldak education guide: schools, Bülent Ecevit University, vocational training, courses, guidance, examinations and libraries.':self::DESC;}
 public static function image($old){return self::target()?self::photo('hero'):$old;}
 public static function canonical($old){return self::target()?hmt_g15_canonical('education'):$old;}
 public static function title_parts($parts){if(self::target())$parts['title']=self::title($parts['title']??'');return $parts;}
 public static function focus_keyword($value,$object_id,$meta_key,$single){if(self::target()&&(int)$object_id===self::PAGE&&$meta_key==='rank_math_focus_keyword'){$focus=hmt_g15_lang()==='en'?'Zonguldak education guide':self::FOCUS;return $single?$focus:[$focus];}return $value;}
 public static function head_before(){if(!self::target() || self::$head_buf!==null)return;self::$head_buf=ob_get_level();ob_start();}
 public static function head_after(){if(self::$head_buf===null || ob_get_level()!==self::$head_buf+1){self::$head_buf=null;return;}
  $h=(string)ob_get_clean();self::$head_buf=null;
  $en=hmt_g15_lang()==='en';$title=self::title('');$description=self::desc('');
  $image=self::photo('hero');$image_alt=$en?'A classroom in Zonguldak with a teacher and students':'Zonguldak eğitim rehberi için gerçek sınıf fotoğrafı';
  $tags=['description'=>$description,'og:title'=>$title,'og:description'=>$description,'og:url'=>self::canonical(''),'og:image'=>$image,'og:image:secure_url'=>$image,'og:image:alt'=>$image_alt,'twitter:title'=>$title,'twitter:description'=>$description,'twitter:image'=>$image,'twitter:card'=>'summary_large_image'];
  $seen=[];$h=preg_replace_callback('~<meta\b[^>]*>~i',function($m)use($tags,&$seen){$tag=$m[0];
   if(!preg_match('~\b(?:name|property)\s*=\s*([\'"])(.*?)\1~i',$tag,$a))return $tag;
   $key=strtolower($a[2]);if($key==='og:image:width'||$key==='og:image:height')return '';
   if(!array_key_exists($key,$tags))return $tag;
   if(isset($seen[$key]))return '';$seen[$key]=true;
   return '<meta '.(strpos($key,'og:')===0?'property':'name').'="'.esc_attr($key).'" content="'.esc_attr($tags[$key]).'">';
  },$h);
  foreach($tags as $key=>$value)if(!isset($seen[$key]))$h.='<meta '.(strpos($key,'og:')===0?'property':'name').'="'.esc_attr($key).'" content="'.esc_attr($value).'">';
  $can=self::canonical('');$was=false;
  $h=preg_replace_callback('~<link\b[^>]*>~i',function($m)use($can,&$was){if(!preg_match('~\brel\s*=\s*([\'"])canonical\1~i',$m[0]))return $m[0];if($was)return '';$was=true;return '<link rel="canonical" href="'.esc_url($can).'">';},$h);
  if(!$was)$h.='<link rel="canonical" href="'.esc_url($can).'">';
  echo $h;
 }
 public static function schema(){if(!self::target())return;$d=self::data();if(!$d)return;$url=self::canonical('');$items=[];
  $anchors=['preschool'=>'hmtedu2-okul-oncesi','secondary'=>'hmtedu2-koklu-liseler','university'=>'hmtedu2-universite','vocational'=>'hmtedu2-mesleki-teknik','courses'=>'hmtedu2-halk-egitimi','special'=>'hmtedu2-ozel-egitim','exam'=>'hmtedu2-sinavlar-burslar','library'=>'hmtedu2-kutuphaneler-bilim'];
  foreach($d['sections'] as $i=>$s)$items[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$s[2],'url'=>$url.'#'.($anchors[$s[0]]??'hmted-'.$s[0])];
  $schema=['@context'=>'https://schema.org','@type'=>'ItemList','name'=>hmt_g15_lang()==='en'?'Education Guide Topics in Zonguldak':'Zonguldak Eğitim Rehberi Konuları','inLanguage'=>hmt_g15_lang()==='en'?'en':'tr-TR','itemListElement'=>$items];
  echo '<script type="application/ld+json">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>';
 }
}
HMT_Zonguldak_Egitim_Isolated::boot();
