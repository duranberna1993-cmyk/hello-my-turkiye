<?php
if (!defined('ABSPATH')) exit;
function hmta_link($text,$url,$class='hmta-link'){
 $external=(strpos($url,'https://')===0 || strpos($url,'http://')===0);
 return '<a class="'.esc_attr($class).'" href="'.esc_url($url).'"'.($external?' target="_blank" rel="noopener noreferrer"':'').'>'.esc_html($text).'<span aria-hidden="true"> ↗</span></a>';
}
function hmta_icon($kind){
 $accepted=array('mine','waves','lighthouse','leaf','baston','calendar','compass','factory','cave');
 if(!in_array($kind,$accepted,true))$kind='waves';
 $path=__DIR__.'/../assets/motifs/'.$kind.'.svg';
 return '<span class="hmta-icon" aria-hidden="true">'.(is_readable($path)?file_get_contents($path):'').'</span>';
}
function hmta_heading($tag,$heading,$intro='',$symbol='waves'){
 return '<header class="hmta-heading hmta-heading--'.esc_attr($symbol).'"><span class="hmta-overline">'.esc_html($tag).'</span><h2>'.esc_html($heading).'</h2>'.($intro?'<p>'.esc_html($intro).'</p>':'').'</header>';
}
function hmta_media_url($file){return content_url('/uploads/2026/11/'.$file);}
function hmta_card($symbol,$heading,$copy,$href='',$linkText='Keşfet'){
 return '<article class="hmta-card">'.hmta_icon($symbol).'<h3>'.esc_html($heading).'</h3><p>'.esc_html($copy).'</p>'.($href?hmta_link($linkText,$href):'').'</article>';
}
function hmta_photo($url,$alt,$kind='',$caption='',$cls='',$city=''){
 if($kind!==''&&function_exists('hmt_dc_cm_editorial_context')&&function_exists('hmt_dc_cm_editorial_key')){
  $ctx=hmt_dc_cm_editorial_context('about','hakkinda-'.$kind,0,array('city'=>sanitize_key($city!==''?$city:'zonguldak'),'topic'=>'about','size'=>'large','mode'=>'id'));
  if(hmt_dc_cm_editorial_key($ctx)!==''){
   $id=(int)apply_filters('hmt_editorial_image_id',0,$ctx);
   if($id>0&&class_exists('HMT_IP_Motion_City')&&HMT_IP_Motion_City::public_image_attachment($id)){
    $src=wp_get_attachment_image_url($id,'large');
    if(is_string($src)&&$src!=='')$url=$src;
   }
  }
 }
 $notice='';
 $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
 $meta=array(
  'madenci'=>array('Dosseman / Wikimedia Commons','https://commons.wikimedia.org/wiki/User:Dosseman','https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0'),
  'port'=>array('Dosseman / Wikimedia Commons','https://commons.wikimedia.org/wiki/User:Dosseman','https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0'),
  'filyos'=>array('Makalp / Wikimedia Commons','https://commons.wikimedia.org/wiki/User:Makalp','https://creativecommons.org/licenses/by-sa/3.0/','CC BY-SA 3.0'),
  'eregli'=>array('Rehber / Wikimedia Commons','https://commons.wikimedia.org/wiki/User:Rehber','https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0'),
  'devrek'=>array('Vikiçizer / Wikimedia Commons','https://commons.wikimedia.org/wiki/File:Devrek_bastonu.JPG','https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0')
 );
 if(isset($meta[$kind])){
  $p=$meta[$kind];
  $notice='<details class="hmta-license"><summary aria-label="'.($en?'Photo licence information':'Fotoğraf lisans bilgisi').'" title="'.($en?'Photo information':'Fotoğraf bilgisi').'">ⓘ</summary><div class="hmta-license__box">'.'<a href="'.esc_url($p[1]).'" target="_blank" rel="noopener noreferrer">'.esc_html($p[0]).'</a> · <a href="'.esc_url($p[2]).'" target="_blank" rel="noopener noreferrer">'.esc_html($p[3]).'</a>. '.($en?'Cropped for this card.':'Fotoğraf kart için kırpılmıştır.').'</div></details>';
 }
 return '<figure class="hmta-photo '.esc_attr($cls).'"><img src="'.esc_url($url).'" loading="lazy" decoding="async" alt="'.esc_attr($alt).'" width="1400" height="840">'.($caption?'<figcaption>'.esc_html($caption).'</figcaption>':'').$notice.'</figure>';
}
function hmta_central_cover($cover, $lang){
 if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'topic_hero_url')) {
  $hero=HMT_IP_Motion_City::topic_hero_url('zonguldak','about',$lang,'');
  if (is_string($hero) && $hero !== '') {return $hero;}
 }
 return $cover;
}
function hmta_hero(){
 $cover=hmta_central_cover(hmta_media_url('hmt-zonguldak-ulasim-gercek-37291183.jpg'),'tr');
 return '<section class="hmta-hero" aria-label="Zonguldak hakkında giriş"><img src="'.esc_url($cover).'" alt="Zonguldak şehir merkezi, liman ve Karadeniz kıyısı panoraması" width="1920" height="1280" fetchpriority="high" loading="eager" decoding="async"><span class="hmta-shade" aria-hidden="true"></span><div class="hmta-hero__text"><span class="hmta-hero__tag">HELLO MY TÜRKİYE · 67 ZONGULDAK</span><h2>Zonguldak Hakkında: Kara Elmasın Karadeniz Şehri</h2><p>Bir yanda taşkömürü havzasının güçlü hafızası, diğer yanda denize açılan yeşil yamaçlar… Zonguldak’ın geçmişini, sekiz ilçesini, yerel kültürünü ve kent yaşamını tanıyın.</p><nav class="hmta-actions" aria-label="Zonguldak hakkında hızlı erişim">'.hmta_link('Şehrin hikâyesi','#hmta-tarih','hmta-button').hmta_link('İlçeler','#hmtip-district-guide','hmta-button hmta-button--light').hmta_link('Yerel kültür','#hmta-kultur','hmta-button').'</nav></div></section>';
}
function hmta_intro(){
 $out='<section class="hmta-section" id="hmta-kisaca">'.hmta_heading('ZONGULDAK’I TANIYIN','Kömürün Mirası, Denizin Nefesi','Türkiye’nin Batı Karadeniz kıyısındaki bu şehir, sanayi tarihiyle doğal yaşamın yan yana görülebildiği kendine özgü bir yerleşimdir.','lighthouse');
 $out.='<div class="hmta-facts">';
 foreach(array(
  array('67','İl plaka kodu'),array('8','Merkez dâhil ilçe'),array('1924','Vilayet oluş yılı'),array('1848','Kömür üretiminin başlangıcı kabul edilen yıl')
 ) as $f)$out.='<div class="hmta-fact"><strong>'.esc_html($f[0]).'</strong><span>'.esc_html($f[1]).'</span></div>';
 $out.='</div><div class="hmta-feature"><div><span class="hmta-overline">KENTİN İKİ YÜZÜ</span><h3>Madenci kenti, liman şehri</h3><p>Zonguldak’ı anlamak için yalnızca maden ocaklarına ya da sahil manzarasına bakmak yetmez. Liman çevresindeki sanayi belleği, kıyıdaki gündelik yaşam ve ormanlık tepeler, kentin kimliğini birlikte oluşturur.</p><p>Ziyaret için hazırlık yapıyorsanız tarih ve kültür rehberinden müzeleri, gezi rehberinden doğal alanları inceleyebilir; ulaşım ve konaklama bağlantılarından planınızı tamamlayabilirsiniz.</p>'.hmta_link('Tarih ve kültür rehberi','?hmt_konu=history').'</div>'.hmta_photo(hmta_media_url('hmt-tarih-zonguldak-liman-dosseman.jpg'),'Zonguldak limanında taşkömürü ve sanayi mirasının izlerini taşıyan gerçek kıyı fotoğrafı','port').'</div></section>';
 return $out;
}
function hmta_history(){
 $out='<section class="hmta-section" id="hmta-tarih">'.hmta_heading('YÜZYILLARIN İZİ','Antik Kıyılardan Madencilik Kentine','Zonguldak’ın öyküsü Ereğli ve Filyos’un antik limanlarından taşkömürünün şekillendirdiği sanayi kentine uzanır. Tarihleri, dönemleri ve bugünkü izlerini birlikte okuyun.','mine');
 $events=array(
 ['ANTİK ÇAĞ','Herakleia Pontike ve Tios','Bugünkü Karadeniz Ereğli, antik Herakleia Pontike’nin mirasını taşır. Çaycuma’ya bağlı Filyos’taki Tios ise Karadeniz kıyısının antik kentlerinden biridir. Cehennemağzı Mağaraları, Herakles anlatısıyla da anılır.'],
 ['1829','Uzun Mehmet anlatısı','Türkiye Taşkömürü Kurumu, 1829 yılını Uzun Mehmet’in Zonguldak Havzasında taşkömürünü keşfettiğinin kabul edildiği yıl olarak aktarır. Bu anlatı kentin kömürle kurduğu kültürel bağın parçasıdır.'],
 ['1848–1867','Havzanın dönüşümü','Taşkömürü üretiminin başlangıç yılı 1848 kabul edilir. 1867 tarihli Dilaver Paşa Nizamnamesi ise havzadaki maden işçiliğini ve çalışma yaşamını düzenleyen tarihî metinlerdendir.'],
 ['1924','Cumhuriyet’in ilk vilayetlerinden biri','Zonguldak 1 Nisan 1924 tarihinde vilayet oldu. Sonraki yıllarda madencilik, demir-çelik sanayisi, demiryolu ve liman kenti büyütmeye devam etti.']
 );
 $out.='<div class="hmta-history-grid">';foreach($events as $e)$out.='<article class="hmta-timeline"><span>'.esc_html($e[0]).'</span><h3>'.esc_html($e[1]).'</h3><p>'.esc_html($e[2]).'</p></article>';
 $out.='</div><div class="hmta-feature hmta-feature--reverse">'.hmta_photo(hmta_media_url('hmt-tarih-madenci-aniti-hero-dosseman.jpg'),'Zonguldak Madenciler Anıtı ve madencilik mirasını yansıtan taş kabartmalar','madenci').'<div><span class="hmta-overline">KÖMÜRÜN İNSAN HİKÂYESİ</span><h3>Madenciliğin kent hafızasındaki yeri</h3><p>Taşkömürü Zonguldak’a iş, göç, mahalle kültürü ve güçlü bir dayanışma geleneği kazandırdı. Bu mirasın bir yüzü üretim ve teknoloji, diğer yüzü ise emek, dayanışma ve kayıplardır.</p><p>Maden Müzesi, anıtlar ve tarihî işletme alanları şehrin bu yönünü daha yakından anlamak için başlangıç noktalarıdır.</p>'.hmta_link('Mirası ve müzeleri keşfet','?hmt_konu=history').'</div></div></section>';
 return $out;
}
function hmta_geography(){
 $out='<section class="hmta-section" id="hmta-cografya">'.hmta_heading('KARADENİZ’İN COĞRAFYASI','Deniz, Orman ve Derin Vadiler','Zonguldak’ın kuzeyi Karadeniz’e açılır; kuzeydoğusunda Bartın, doğusunda Karabük, güneyinde Bolu ve batısında Düzce bulunur.','leaf');
 $out.='<div class="hmta-grid hmta-grid--three">'.hmta_card('waves','Kıyılar ve Akarsular','Kıyıdaki limanlar, plajlar ve kayalık koylar; Filyos ve Alaplı çaylarının açtığı vadilerle birlikte bölgenin doğal dokusunu belirler.','?hmt_konu=beaches','Deniz ve plajlar').hmta_card('leaf','İklim ve Mevsimler','Karadeniz ikliminde yıl boyunca yağış görülebilir. Yazın kıyılar hareketlenirken ilkbahar ve sonbaharda doğa yürüyüşleri öne çıkar; gezi gününde tahmini kontrol edin.','?hmt_konu=holiday_planner','Gezi planla').hmta_card('cave','Mağaralar ve Ormanlar','Kireçtaşı yapısı Gökgöl ve Cehennemağzı gibi mağaraların oluşmasına elverişlidir. Ormanlar ve vadiler kısa kent gezisinin dışına çıkmak isteyenlere seçenekler sunar.','?hmt_konu=places','Gezilecek yerler').'</div>';
 $out.='<div class="hmta-photo-strip">'.hmta_photo(hmta_media_url('hmt-zonguldak-filyos-korfezi-makalp.jpg'),'Zonguldak Çaycuma Filyos koyu, kıyı yerleşimi ve deniz manzarası','filyos','Filyos kıyısı').hmta_photo(hmta_media_url('hmt-zonguldak-eregli-sahil-panorama-ccby-sa4.jpg'),'Karadeniz Ereğli kıyısının gerçek panoramik görünümü','eregli','Karadeniz Ereğli kıyısı').'</div></section>';
 return $out;
}
function hmta_districts(){
 $districts=array(
 ['Merkez','Limanı, üniversite yaşamı, eğimli sokakları ve madencilik belleğiyle kentin idari ve günlük yaşam merkezidir.'],
 ['Karadeniz Ereğli','Antik Herakleia Pontike, sahil yaşamı, Cehennemağzı Mağaraları ve demir-çelik sanayisiyle öne çıkar.'],
 ['Çaycuma','Filyos Vadisi, tarım alanları, Tios antik kenti ve gelişen ulaşım bağlantıları ilçenin karakterini belirler.'],
 ['Alaplı','Alaplı Çayı çevresi, kıyı yaşamı, fındık tarımı ve yerel üretimiyle Zonguldak’ın batı kapısıdır.'],
 ['Devrek','Coğrafi işaretli baston geleneği, ağaç işçiliği ve ormanlarla çevrili iç kesim dokusuyla tanınır.'],
 ['Gökçebey','Ormanlık vadileri, tarım arazileri ve daha sakin kırsal yaşamıyla ilin iç kesimlerindeki ilçelerindendir.'],
 ['Kilimli','Kıyı yerleşimleri, Çatalağzı çevresindeki enerji altyapısı ve madencilik geçmişiyle öne çıkar.'],
 ['Kozlu','Taşkömürü ocaklarının tarihî izlerini ve kıyıya uzanan mahalleleri bir arada görebileceğiniz ilçedir.']
 );
 $out='<section class="hmta-section" id="hmta-ilceler">'.hmta_heading('SEKİZ İLÇE · SEKİZ KARAKTER','Zonguldak’ın İlçeleri','Zonguldak’ın sekiz ilçesi kıyı yerleşimlerinden orman köylerine, sanayi merkezlerinden zanaat geleneklerine uzanan farklı özellikler taşır.','compass').'<div class="hmta-grid hmta-grid--four">';
 foreach($districts as $i=>$d)$out.='<article class="hmta-district"><span class="hmta-number">'.sprintf('%02d',$i+1).'</span><h3>'.esc_html($d[0]).'</h3><p>'.esc_html($d[1]).'</p></article>';
 return $out.'</div></section>';
}
function hmta_culture(){
 $out='<section class="hmta-section" id="hmta-kultur">'.hmta_heading('ŞEHRİN KENDİNE ÖZGÜ SESİ','Kültür, Zanaat ve Sofra','Deniz kıyısındaki gündelik hayat ile maden havzasında oluşan dayanışma geleneği, Zonguldak’ın kültürüne birlikte yansır.','baston');
 $out.='<div class="hmta-feature"><div><span class="hmta-overline">YEREL EL SANATLARI</span><h3>Devrek bastonu: Ahşaba işlenen gelenek</h3><p>Devrek’te ustaların işlediği bastonlar, yöreye özgü desenleri ve el emeğiyle kentin tanınan kültürel ürünleri arasındadır. Bu gelenek, yalnızca hediyelik eşya değil, kuşaklar boyunca sürdürülen bir zanaat olarak yaşamaktadır.</p><p>Devrek’i ziyaret ederken yerel üretim yapan atölyelerden bastonun yapım aşamalarını öğrenebilir, el işçiliği ile seri üretim ürünleri arasındaki farkı görebilirsiniz.</p>'.hmta_link('Yerel alışveriş rehberi','?hmt_konu=shopping').'</div>'.hmta_photo(hmta_media_url('hmt-zonguldak-devrek-bastonu-gercek-vikicizer-scaled.jpg'),'Zonguldak Devrek’te üretilen geleneksel renkli bastonlar','devrek').'</div>';
 $out.='<div class="hmta-grid hmta-grid--two">'.hmta_card('mine','Madenci kültürü','Madenci ailelerinin belleği, çalışma hayatı, mahalle dayanışması ve anma gelenekleri Zonguldak kimliğinin önemli parçalarıdır.','?hmt_konu=history','Tarih ve kültür').hmta_card('waves','Karadeniz sofrası','Balık ve deniz ürünleri, mısırla hazırlanan lezzetler ve ev mutfağı kültürü ilçelere göre farklılaşır. Yeme içme seçeneklerini restoran rehberinde bulabilirsiniz.','?hmt_konu=restaurants','Restoran rehberi').'</div>';
 return $out.'</section>';
}
function hmta_daily(){
 $out='<section class="hmta-section" id="hmta-yasam">'.hmta_heading('BUGÜNÜN ZONGULDAK’I','Üretim, Eğitim ve Günlük Yaşam','Kömür ve demir-çelik, kentin sanayi belleğinin temelini oluştururken üniversite, ticaret, hizmetler ve Filyos çevresindeki gelişmeler bugünkü ekonomik hareketliliğe katkı sağlıyor.','factory');
 $out.='<div class="hmta-grid hmta-grid--two">'.hmta_card('factory','Çalışma ve üretim','Madencilikten demir-çeliğe, Filyos bağlantılarından küçük işletmelere kadar ekonomik alanların ayrıntılı ve tarihli verilerine Ekonomi & OSB rehberinden ulaşın.','?hmt_konu=economy','Ekonomi ve OSB').hmta_card('compass','Şehirde yaşam ve ulaşım','Eğimli sokaklar, liman çevresi, bölgesel tren hattı, Çaycuma Havalimanı ve ilçeler arası yolculuk seçenekleri için Ulaşım rehberini kullanın.','?hmt_konu=transport','Ulaşım rehberi').'</div></section>';
 return $out;
}
function hmta_faq(){
 $items=array(
 ['Zonguldak neden “kara elmas” şehri olarak bilinir?','Taşkömürü, kentin üretim tarihini, işçi kültürünü ve liman gelişimini şekillendirdiği için Zonguldak “kara elmas” adıyla anılır.'],
 ['Zonguldak’ı ilk kez gezecek biri nereden başlamalı?','Kent merkezinin liman çevresi ve madencilik mirası iyi bir başlangıçtır. İlgi alanınıza göre Ereğli’nin antik izlerini, Filyos’u veya doğal alanları ekleyebilirsiniz.'],
 ['Zonguldak için kaç gün ayırmak gerekir?','Merkez için kısa bir şehir gezisi mümkün olsa da Ereğli, Filyos ve doğal alanları birlikte görmek isteyenlerin rotasını daha geniş zamanla planlaması faydalıdır.'],
 ['Zonguldak’a hangi mevsimde gidilir?','Kıyı gezileri yazın, doğa ve kültür yürüyüşleri ilkbahar ve sonbaharda tercih edilebilir. Karadeniz’de yağış her mevsim görülebildiğinden güncel hava tahminine bakın.']
 );
 $out='<section class="hmta-section" id="hmta-sorular">'.hmta_heading('YOLA ÇIKMADAN','Zonguldak Hakkında Merak Edilenler','Tekrar eden ilçe ve sayı listeleri yerine, ilk kez geleceklerin işine yarayan kısa yanıtlar.','compass').'<div class="hmta-grid hmta-grid--two">';
 foreach($items as $e)$out.='<article class="hmta-answer"><h3>'.esc_html($e[0]).'</h3><p>'.esc_html($e[1]).'</p></article>';
 return $out.'</div></section>';
}
function hmta_english_hero(){
 $cover=hmta_central_cover(hmta_media_url('hmt-zonguldak-ulasim-gercek-37291183.jpg'),'en');
 return '<section class="hmta-hero" aria-label="Introduction to Zonguldak"><img src="'.esc_url($cover).'" alt="Panoramic view of Zonguldak city centre, harbour and Black Sea coast" width="1920" height="1280" fetchpriority="high" loading="eager" decoding="async"><span class="hmta-shade" aria-hidden="true"></span><div class="hmta-hero__text"><span class="hmta-hero__tag">HELLO MY TÜRKİYE · 67 ZONGULDAK</span><h2>About Zonguldak: The Black Sea City of Coal</h2><p>Mining heritage, green hills opening to the sea, eight distinct districts and a living local culture: explore the history, landscape and everyday life of Zonguldak.</p><nav class="hmta-actions" aria-label="Quick links about Zonguldak">'.hmta_link('The city’s story','#hmta-tarih','hmta-button').hmta_link('Districts','#hmta-ilceler','hmta-button hmta-button--light').hmta_link('Local culture','#hmta-kultur','hmta-button').'</nav></div></section>';
}
function hmta_english_intro(){
 $out='<section class="hmta-section" id="hmta-kisaca">'.hmta_heading('DISCOVER ZONGULDAK','A Coal Legacy, a Breath of the Sea','On Türkiye’s western Black Sea coast, industrial history and natural landscapes sit side by side.','lighthouse').'<div class="hmta-facts">';
 foreach([['67','Vehicle registration code'],['8','Districts, including the centre'],['1924','Year it became a province'],['1848','Year associated with the start of coal production']] as $fact)$out.='<div class="hmta-fact"><strong>'.esc_html($fact[0]).'</strong><span>'.esc_html($fact[1]).'</span></div>';
 $out.='</div><div class="hmta-feature"><div><span class="hmta-overline">TWO SIDES OF THE CITY</span><h3>A mining city and a harbour town</h3><p>Zonguldak cannot be understood only through its mines or coastal views. The industrial memory around the harbour, daily life by the shore and wooded hills together shape the city’s identity.</p><p>Planning a visit? Use the history and culture guide for museums, the places guide for natural sites, and the transport and accommodation guides to complete your plans.</p>'.hmta_link('History and culture guide','?hmt_konu=history').'</div>'.hmta_photo(hmta_media_url('hmt-tarih-zonguldak-liman-dosseman.jpg'),'The harbour of Zonguldak, showing the city’s coal and industrial heritage','port').'</div></section>';
 return $out;
}
function hmta_english_history(){
 $events=[
  ['ANCIENT PERIOD','Herakleia Pontike and Tios','Today’s Karadeniz Ereğli carries the legacy of ancient Herakleia Pontike. Tios, at Filyos in Çaycuma, is another ancient settlement on the Black Sea. Cehennemağzı Caves are also associated with the story of Heracles.'],
  ['1829','The story of Uzun Mehmet','The Turkish Hard Coal Enterprise cites 1829 as the accepted year in which Uzun Mehmet discovered hard coal in the Zonguldak basin. The account is part of the city’s cultural connection with coal.'],
  ['1848–1867','The basin takes shape','1848 is accepted as the beginning of hard-coal production. The 1867 Dilaver Pasha Regulation is among the historical texts that shaped mine labour and working life in the basin.'],
  ['1924','One of the Republic’s first provinces','Zonguldak became a province on 1 April 1924. Mining, iron and steel, railways and the harbour continued to shape the growing city.']
 ];
 $out='<section class="hmta-section" id="hmta-tarih">'.hmta_heading('LAYERS OF HISTORY','From Ancient Shores to a Mining City','Zonguldak’s story reaches from the ancient harbours of Ereğli and Filyos to the industrial city shaped by hard coal. Consider the dates, periods and traces that remain today.','mine').'<div class="hmta-history-grid">';
 foreach($events as $event)$out.='<article class="hmta-timeline"><span>'.esc_html($event[0]).'</span><h3>'.esc_html($event[1]).'</h3><p>'.esc_html($event[2]).'</p></article>';
 $out.='</div><div class="hmta-feature hmta-feature--reverse">'.hmta_photo(hmta_media_url('hmt-tarih-madenci-aniti-hero-dosseman.jpg'),'The Zonguldak Miners’ Monument and stone reliefs reflecting the mining heritage','madenci').'<div><span class="hmta-overline">THE HUMAN STORY OF COAL</span><h3>Mining in the city’s memory</h3><p>Hard coal brought work, migration, neighbourhood culture and a strong tradition of solidarity to Zonguldak. This legacy includes production and technology, as well as labour, solidarity and loss.</p><p>The Mining Museum, monuments and historic industrial sites are useful starting points for understanding this side of the city.</p>'.hmta_link('Explore heritage and museums','?hmt_konu=history').'</div></div></section>';
 return $out;
}
function hmta_english_geography(){
 $out='<section class="hmta-section" id="hmta-cografya">'.hmta_heading('THE BLACK SEA LANDSCAPE','Sea, Forests and Deep Valleys','Zonguldak faces the Black Sea to the north, with Bartın to the northeast, Karabük to the east, Bolu to the south and Düzce to the west.','leaf').'<div class="hmta-grid hmta-grid--three">'
 .hmta_card('waves','Coasts and rivers','Harbours, beaches and rocky coves meet valleys shaped by the Filyos and Alaplı rivers. Together they define much of the region’s natural landscape.','?hmt_konu=beaches','Coast and beaches')
 .hmta_card('leaf','Climate and seasons','Rain is possible throughout the year in the Black Sea climate. The coast is busier in summer, while spring and autumn suit nature walks; check the forecast for your travel dates.','?hmt_konu=holiday_planner','Plan a visit')
 .hmta_card('cave','Caves and forests','The limestone landscape supports caves such as Gökgöl and Cehennemağzı. Forests and valleys offer options beyond a short city-centre visit.','?hmt_konu=places','Places to visit')
 .'</div><div class="hmta-photo-strip">'.hmta_photo(hmta_media_url('hmt-zonguldak-filyos-korfezi-makalp.jpg'),'Filyos Bay in Çaycuma, Zonguldak, with its coastal settlement and sea view','filyos','Filyos coast').hmta_photo(hmta_media_url('hmt-zonguldak-eregli-sahil-panorama-ccby-sa4.jpg'),'A genuine panoramic view of the Karadeniz Ereğli coast','eregli','Karadeniz Ereğli coast').'</div></section>';
 return $out;
}
function hmta_english_districts(){
 $districts=[
  ['Central','The administrative and everyday centre, known for its harbour, university life, steep streets and mining memory.'],
  ['Karadeniz Ereğli','Known for ancient Herakleia Pontike, coastal life, Cehennemağzı Caves and iron and steel industry.'],
  ['Çaycuma','The Filyos Valley, agricultural land, ancient Tios and expanding transport links shape the district.'],
  ['Alaplı','The Alaplı River, coastal life, hazelnut farming and local production mark Zonguldak’s western gateway.'],
  ['Devrek','Known for its geographically indicated walking-stick craft, woodwork and forested inland landscape.'],
  ['Gökçebey','One of the inland districts, with wooded valleys, farmland and a quieter rural character.'],
  ['Kilimli','Coastal settlements, energy infrastructure around Çatalağzı and a mining past define the district.'],
  ['Kozlu','Historic hard-coal mine traces and neighbourhoods reaching the coast can be found side by side.']
 ];
 $out='<section class="hmta-section" id="hmta-ilceler">'.hmta_heading('EIGHT DISTRICTS · EIGHT CHARACTERS','Districts of Zonguldak','The province’s eight districts range from coastal settlements and industrial centres to forest villages and craft traditions.','compass').'<div class="hmta-grid hmta-grid--four">';
 foreach($districts as $i=>$district)$out.='<article class="hmta-district"><span class="hmta-number">'.sprintf('%02d',$i+1).'</span><h3>'.esc_html($district[0]).'</h3><p>'.esc_html($district[1]).'</p></article>';
 return $out.'</div></section>';
}
function hmta_english_culture(){
 return '<section class="hmta-section" id="hmta-kultur">'.hmta_heading('THE CITY’S DISTINCTIVE VOICE','Culture, Craft and Food','Everyday life on the coast and the solidarity shaped in the mining basin both inform Zonguldak’s culture.','baston')
 .'<div class="hmta-feature"><div><span class="hmta-overline">LOCAL CRAFTS</span><h3>Devrek bastons: a tradition carved in wood</h3><p>Made by local masters, Devrek bastons are among the region’s best-known cultural products, recognised for their patterns and handwork. More than souvenirs, they represent a craft sustained across generations.</p><p>When visiting Devrek, ask local workshops about the making process and see the difference between hand-carved work and mass-produced items.</p>'.hmta_link('Local shopping guide','?hmt_konu=shopping').'</div>'.hmta_photo(hmta_media_url('hmt-zonguldak-devrek-bastonu-gercek-vikicizer-scaled.jpg'),'Traditional colourful walking sticks made in Devrek, Zonguldak','devrek').'</div>'
 .'<div class="hmta-grid hmta-grid--two">'.hmta_card('mine','Mining culture','The memories of mining families, working life, neighbourhood solidarity and traditions of remembrance are important parts of Zonguldak’s identity.','?hmt_konu=history','History and culture').hmta_card('waves','Black Sea cuisine','Fish and seafood, dishes made with corn and home cooking vary across the districts. Find places to eat in the restaurant guide.','?hmt_konu=restaurants','Restaurant guide').'</div></section>';
}
function hmta_english_daily(){
 return '<section class="hmta-section" id="hmta-yasam">'.hmta_heading('ZONGULDAK TODAY','Industry, Education and Everyday Life','Coal and iron and steel underpin the city’s industrial memory, while the university, trade, services and developments around Filyos contribute to its present-day economy.','factory')
 .'<div class="hmta-grid hmta-grid--two">'.hmta_card('factory','Work and production','Find dated, detailed information on mining, iron and steel, Filyos connections and smaller businesses in the Economy and Industrial Zones guide.','?hmt_konu=economy','Economy and industry').hmta_card('compass','City life and transport','Use the transport guide for steep streets, the harbour area, regional rail, Çaycuma Airport and travel between districts.','?hmt_konu=transport','Transport guide').'</div></section>';
}
function hmta_english_faq(){
 $questions=[
  ['Why is Zonguldak known as the “city of black diamonds”?','Hard coal shaped the city’s production history, workers’ culture and harbour development, earning Zonguldak the name “city of black diamonds.”'],
  ['Where should a first-time visitor begin?','The city-centre harbour and mining heritage make a good starting point. Add Ereğli’s ancient sites, Filyos or natural areas according to your interests.'],
  ['How many days should I plan for Zonguldak?','A short city visit is possible, but allow more time if you also want to see Ereğli, Filyos and natural sites.'],
  ['When is a good time to visit?','Coastal visits are popular in summer; spring and autumn can suit nature and cultural walks. Check the current forecast, as rain is possible in every season.']
 ];
 $out='<section class="hmta-section" id="hmta-sorular">'.hmta_heading('BEFORE YOU SET OUT','Frequently Asked Questions About Zonguldak','Short answers to practical questions from first-time visitors.','compass').'<div class="hmta-grid hmta-grid--two">';
 foreach($questions as $question)$out.='<article class="hmta-answer"><h3>'.esc_html($question[0]).'</h3><p>'.esc_html($question[1]).'</p></article>';
 return $out.'</div></section>';
}
