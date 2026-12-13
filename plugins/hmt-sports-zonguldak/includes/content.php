<?php
if(!defined('ABSPATH'))exit;
function hmts_icon_svg($name){
 $known=array('ball','swim','run','medal','racket','dumbbell','heart','stadium','trophy','whistle','canoe','compass','file');
 if(!in_array($name,$known,true))$name='ball';
 $path=__DIR__.'/../assets/motifs/'.$name.'.svg';
 $svg=is_readable($path)?file_get_contents($path):'';
 return '<span class="hmts-icon hmts-icon--'.esc_attr($name).'" aria-hidden="true">'.$svg.'</span>';
}
function hmts_link($label,$url,$variant='hmts-link'){
 $ext=(strpos($url,'https://')===0||strpos($url,'http://')===0);
 return '<a class="'.esc_attr($variant).'" href="'.esc_url($url).'"'.($ext?' target="_blank" rel="noopener noreferrer"':'').'>'.esc_html($label).' <span aria-hidden="true">↗</span></a>';
}
function hmts_heading($tag,$title,$lead=''){
 return '<header class="hmts-heading"><span class="hmts-kicker">'.esc_html($tag).'</span><h2>'.esc_html($title).'</h2>'.($lead?'<p>'.esc_html($lead).'</p>':'').'</header>';
}
function hmts_tile($row,$i=0,$variant='hmts-tile'){
 $icon=$row[0];$title=$row[1];$desc=$row[2];$url=$row[3]??'';$label=$row[4]??'Bilgi al';$small=$row[5]??'';
 return '<article class="'.esc_attr($variant).'"'.($small?' data-sport="'.esc_attr($small).'"':'').'>'.hmts_icon_svg($icon)
  .'<h3>'.esc_html($title).'</h3><p>'.esc_html($desc).'</p>'.($url?hmts_link($label,$url):'').'</article>';
}
/** Unobtrusive, accessible credit disclosure for imagery that requires attribution. */
function hmts_photo_info($kind){
 $icon='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M12 11v6M12 7.5h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
 $en=function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en';
 if($kind==='gym'){
  $body=$en?'Photo: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_Spor_Salonu_i%C3%A7_g%C3%B6r%C3%BCn%C3%BC%C5%9F.jpg" target="_blank" rel="noopener noreferrer">TurkishDustbin / Wikimedia Commons</a>. License: <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a>. Cropped for this card.':'Görsel: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_Spor_Salonu_i%C3%A7_g%C3%B6r%C3%BCn%C3%BC%C5%9F.jpg" target="_blank" rel="noopener noreferrer">TurkishDustbin / Wikimedia Commons</a>. Lisans: <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a>. Kart için kırpılmıştır.';
 }elseif($kind==='pool'){
  $body=$en?'Image source: <a href="https://yuzmehavuzu.beun.edu.tr/" target="_blank" rel="noopener noreferrer">Zonguldak Bülent Ecevit University</a>.':'Görsel kaynağı: <a href="https://yuzmehavuzu.beun.edu.tr/" target="_blank" rel="noopener noreferrer">Zonguldak Bülent Ecevit Üniversitesi</a>.';
 }else{
  $body=$en?'Event photo source: <a href="https://www.guluc.bel.tr/portal/gueluec-belediyespor-kano-kuerek-kuluebue-yaris-etkinligi" target="_blank" rel="noopener noreferrer">Gülüç Municipality</a>.':'Etkinlik görseli kaynağı: <a href="https://www.guluc.bel.tr/portal/gueluec-belediyespor-kano-kuerek-kuluebue-yaris-etkinligi" target="_blank" rel="noopener noreferrer">Gülüç Belediyesi</a>.';
 }
 return '<details class="hmts-photo-info"><summary aria-label="'.($en?'Image source information':'Görsel kaynak bilgisi').'" title="'.($en?'Image information':'Görsel bilgisi').'">'.$icon.'</summary><div class="hmts-photo-info-pop">'.$body.'</div></details>';
}
function hmts_media_url($file){return content_url('/uploads/2026/11/'.$file);}
function hmts_central_cover($img, $lang){
 if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'topic_hero_url')) {
  $hero=HMT_IP_Motion_City::topic_hero_url('zonguldak','sports',$lang,'');
  if (is_string($hero) && $hero !== '') {return $hero;}
 }
 return $img;
}
function hmts_hero(){
 $img=hmts_central_cover(hmts_media_url('hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg'),'tr');
 return '<section class="hmts-hero" aria-label="Zonguldak spor rehberi giriş">'
  .'<img class="hmts-hero-img" src="'.esc_url($img).'" width="1600" height="900" loading="eager" decoding="async" fetchpriority="high" alt="Atletizm pistinde koşan sporcu; Zonguldak tesisi olmayan temsilî fotoğraf">'
  .'<div class="hmts-hero-shade" aria-hidden="true"></div><div class="hmts-hero-text"><span class="hmts-eyebrow">HELLO MY TÜRKİYE · ZONGULDAK SPOR</span>'
  .'<h2>Zonguldak’ta Sporun İçinde Olun</h2><p>Çocuğunuz için kurs, kendiniz için tesis veya tuttuğunuz takım için maç bilgisi mi arıyorsunuz? Zonguldak’ın spor salonlarını, ücretsiz eğitim programlarını, kulüplerini ve Karadeniz’e özgü spor deneyimlerini doğru kurumlarla birlikte keşfedin.</p>'
  .'<nav class="hmts-hero-actions" aria-label="Spor rehberi hızlı erişim">'
  .hmts_link('Spor Kursları','#kurslar','hmts-btn').hmts_link('Spor Tesisleri','#tesisler','hmts-btn hmts-btn--light').hmts_link('Maç ve Fikstür','#fikstur','hmts-btn').hmts_link('Hızlı Başvuru','#basvurular','hmts-btn hmts-btn--light').'</nav>'
  .'</div></section>';
}
function hmts_branches(){
 $cards=array(
  array('ball','Futbol','Altyapı ve amatör futbol kulüplerinden saha kullanımına kadar Zonguldak’taki seçenekleri inceleyin.','#hmts-kulupler','Futbol kulüpleri'),
  array('swim','Yüzme','BEUN havuzu ve duyurulan yüzme eğitimleri için seans, yaş grubu ve kayıt bilgisini bulun.','#tesisler','Yüzme tesisleri'),
  array('ball','Basketbol & voleybol','Salon sporlarını, antrenman imkânlarını ve güncel okul sporları organizasyonlarını görün.','#fikstur','Salon sporları'),
  array('run','Atletizm & koşu','Stadyumun atletizm alanını, koşu güzergâhlarını ve duyurulan yarışmaları araştırın.','#hmts-doga','Koşu ve doğa'),
  array('medal','Güreş & dövüş sporları','Güreş, karate, taekwondo ve diğer branşlarda GSB spor okulu duyurularını takip edin.','#kurslar','Kurslar'),
  array('racket','Tenis & raket sporları','Tenis, badminton ve masa tenisi için tesis ve eğitmen programlarını inceleyin.','#tesisler','Tesisler'),
  array('dumbbell','Fitness & egzersiz','Üniversite ve diğer spor salonlarının kullanım şartlarını karşılaştırın.','#hmts-universite','Fitness olanakları'),
  array('heart','Engelsiz spor','Uyarlanmış spor etkinlikleri, eğitimler ve erişilebilir tesisler için güncel başvuru kanallarına ulaşın.','#kurslar','Engelsiz programlar'),
 );
 $out='<section class="hmts-section" id="hmts-branslar" aria-label="Zonguldak spor branşları">'.hmts_heading('BRANŞINI SEÇ · SPORA BAŞLA','Hangi Sporu Yapmak İstersiniz?','İlgilendiğiniz branştan doğrudan kursa, tesise veya ilgili spor organizasyonuna geçin.').'<div class="hmts-grid hmts-grid--four">';
 foreach($cards as $i=>$row)$out.=hmts_tile($row,$i);
 return $out.'</div></section>';
}
function hmts_courses(){
 $cards=array(
  array('medal','GSB Spor Okulları','Zonguldak’ta dönemsel olarak futbol, yüzme, cimnastik, atletizm ve farklı branşlarda ücretsiz eğitimler duyuruluyor. Açık kayıtları ve yaş sınırlarını Spor Bilgi Sistemi’nden kontrol edin.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Spor Bilgi Sistemi'),
  array('run','Çocuk ve Gençlik Programları','Antrenman saatleri, kontenjan ve yaş grupları dönemden döneme değişir. Zonguldak Gençlik ve Spor İl Müdürlüğünün en son duyurularından uygun programa ulaşın.','https://zonguldak.gsb.gov.tr/','Güncel kurs duyuruları'),
  array('heart','GSB Engelsiz Spor Okulları','Engelli çocuk ve gençlere yönelik uygun branşları, eğitmen desteğini ve tesis olanaklarını öğrenin. Başvuru koşulları için İl veya İlçe Müdürlüğüyle görüşün.','https://zonguldak.gsb.gov.tr/Sayfalar/2028/39/iletisim.aspx','İl Müdürlüğü iletişim'),
 );
 $out='<section class="hmts-section" id="kurslar" aria-label="Ücretsiz spor okulları ve başvurular">'.hmts_heading('SPORA İLK ADIM','Ücretsiz Spor Okulları ve Kurs Başvuruları','GSB Spor Okulları ve Engelsiz Spor Okulları için doğru başvuru kanalına ulaşın. Program ve kontenjanlar dönemsel olarak değişebilir.').'<div class="hmts-grid hmts-grid--three">';
 foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 return $out.'</div><div class="hmts-hint"><strong>Başvuru notu</strong> e-Devlet / Spor Bilgi Sistemi üzerinden veya yetkili Gençlik ve Spor İl/İlçe Müdürlüklerinin duyurduğu yöntemle başvuru yapılabilir. Eğitimlerin güncel olup olmadığını duyurudan kontrol edin.</div></section>';
}
function hmts_facilities(){
 $pool=hmts_editorial_photo(hmts_media_url('hmt-beun-yuzme-havuzu-resmi-gorsel.png'),'zonguldak','spor-tesis-beun-havuz');
 $gym=hmts_editorial_photo(hmts_media_url('hmt-zonguldak-eregli-erdemir-spor-salonu-gercek-commons.jpg'),'zonguldak','spor-tesis-erdemir-salonu');
 $cards=array(
  array('stadium','Karaelmas Kemal Köksal Stadyumu','Merkez · Yayla Mahallesi, Kapuz Caddesi','Zonguldak’ın futbol belleğinin merkezindeki stadyum; karşılaşmalar ve organizasyonlar için kullanılır. Maç takvimi ile tribün erişimini resmî kaynaklardan kontrol edin.','https://okuldisiogrenme.eba.gov.tr/mekan-detay/zonguldak-kemal-koksal-stadyumu-ve-genclik-spor-il-mudurlugu-9491','Stadyum ve yol tarifi',''),
  array('stadium','Fener Sporcu Fabrikası','Merkez · Yayla Mahallesi, Fener Caddesi','Fener bölgesindeki kapalı salonlarda okul sporları ve farklı branşlarda antrenmanlar düzenlenir. Seans ve müsabaka programı İl Müdürlüğü duyurularına göre değişir.','https://zonguldak.gsb.gov.tr/Sayfalar/2969/479/Okulsportal.aspx','Fener spor programları',''),
  array('swim','BEUN Kapalı Yarı Olimpik Havuz','Merkez · İncivez, BEUN','Üniversitenin 25 metrelik, altı kulvarlı kapalı havuzunda yüzme programları yürütülüyor. Seans, kurs ön kaydı ve kullanım koşullarını üniversitenin kendi sayfasından öğrenin.','https://yuzmehavuzu.beun.edu.tr/','Havuz ve seans bilgisi',$pool),
  array('ball','Erdemir Spor Salonu','Karadeniz Ereğli · Erdemir Spor Salonu','Ereğli’nin salon sporları geçmişini yansıtan basketbol müsabakası fotoğrafı bu tesiste çekildi. Tesisin bugünkü etkinlik ve kullanım koşullarını ilgili kurumlardan doğrulayın.','https://www.google.com/maps/search/?api=1&query=Erdemir+Spor+Salonu+Karadeniz+Eregli','Konumu incele',$gym),
 );
 $out='<section class="hmts-section" id="tesisler" aria-label="Zonguldak spor tesisleri">'.hmts_heading('GERÇEK TESİSLER · KONUM VE BAŞVURU','Zonguldak Spor Tesislerini Keşfedin','Konumu belirli tesisleri resmî bilgi ve gerçek fotoğraflarla tanıyın. Tesisler arasında rezervasyon, giriş ve ücret koşulları farklılık gösterebilir.').'<div class="hmts-grid hmts-grid--two hmts-facilities-grid">';
 foreach($cards as $i=>$c){
 $out.='<article class="hmts-facility">';
 if($c[6]){$alt=$i===3?'Erdemir Spor Salonu tribünlerinde basketbol karşılaşması, 2011 tarihli gerçek fotoğraf':'Zonguldak Bülent Ecevit Üniversitesi kapalı yüzme havuzu';$out.='<div class="hmts-facility-photo"><img src="'.esc_url($c[6]).'" loading="lazy" decoding="async" alt="'.esc_attr($alt).'" width="1200" height="700">'.hmts_photo_info($i===3?'gym':'pool').'</div>';}
 else{$out.='<div class="hmts-facility-band">'.hmts_icon_svg('stadium').'<span>'.($i===0?'STADYUM · FUTBOL':'KAPALI SALON · ÇOK BRANŞ').'</span></div>';}
 $out.='<div class="hmts-facility-body"><span class="hmts-location">'.esc_html($c[2]).'</span><h3>'.esc_html($c[1]).'</h3><p>'.esc_html($c[3]).'</p>'.hmts_link($c[5],$c[4]);$out.='</div></article>';
 }
 return $out.'</div></section>';
}
function hmts_university(){
 $cards=array(
  array('swim','BEUN yüzme ve fitness','İncivez’deki havuzun ve BEUNFİT alanlarının seans ve üyelik koşulları üniversitenin tesis sayfalarında yayımlanır.','https://yuzmehavuzu.beun.edu.tr/','Tesis ve program'),
  array('medal','Öğrenci toplulukları','BEUN öğrencileri, Sağlık Kültür ve Spor Daire Başkanlığına bağlı toplulukları ve spor etkinliklerini kampüs yaşamı duyurularından takip edebilir.','https://beun.edu.tr/tr/page/kampuste-sosyal-yasam','Kampüs yaşamını incele'),
  array('ball','Yurt ve gençlik etkinlikleri','Yurt turnuvaları, gençlik merkezleri ve dönemsel spor faaliyetleri için GSB duyurularını kontrol edin. Tesis kullanımı ve katılım şartları programa göre belirlenir.','https://zonguldak.gsb.gov.tr/','Gençlik duyuruları'),
 );
 $out='<section class="hmts-section" id="hmts-universite" aria-label="Üniversite ve gençlik sporu">'.hmts_heading('KAMPÜSTE HAREKET','Üniversite ve Gençlik Sporu','BEUN öğrencileri ve Zonguldak’a yeni gelen gençler için kampüs spor alanları, öğrenci toplulukları ve gençlik etkinlikleri.').'<div class="hmts-grid hmts-grid--three">';
 foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 return $out.'</div></section>';
}
function hmts_clubs(){
 $cards=array(
  array('trophy','Zonguldak Spor Futbol Kulübü A.Ş.','TFF’de güncel adı Zonguldak Spor Futbol Kulübü A.Ş. olarak yer alır. Önceki unvanı Zonguldak Kömürspor Sportif Hizmetleri A.Ş.’dir. Kırmızı-lacivertli takımın güncel lig bilgilerini TFF üzerinden takip edin.','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28','TFF kulüp kaydı'),
  array('ball','Zonguldak Amatör Spor Kulüpleri','Şehrin mahalle ve ilçe takımlarını, gençlik altyapısını, yerel lig fikstürlerini ve ASKF duyurularını inceleyin.','https://www.zonguldakaskf.com/','Zonguldak ASKF'),
  array('medal','Diğer Branşlarda Kulüpler','Basketbol, voleybol, yüzme, atletizm ve mücadele sporlarındaki spor kulüpleri için İl Müdürlüğü ve branş federasyonlarının güncel kayıtlarını kullanın.','https://zonguldak.gsb.gov.tr/','Spor birimlerine ulaşın'),
 );
 $out='<section class="hmts-section" id="hmts-kulupler" aria-label="Zonguldak spor kulüpleri">'.hmts_heading('KIRMIZI-LACİVERT GELENEK','Zonguldak’ın Spor Kulüpleri ve Futbol Hafızası','Madenci kentin takım kültüründen amatör liglere ve farklı branşlardaki spor kulüplerine uzanan güncel bir rehber.').'<div class="hmts-grid hmts-grid--three">';
 foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div><aside class="hmts-story">'.hmts_icon_svg('trophy').'<div><span class="hmts-kicker">ŞEHRİN SPOR HAFIZASI</span><h3>Madenci kentinin futbol kültürü</h3><p>Zonguldak futbol geleneği, kömür işçileriyle özdeşleşen tribün ruhu ve 1. Lig’de mücadele edilen yıllarıyla kentin ortak belleğinde yer tutuyor. Tarihî kulüp kimliği ile bugünkü tüzel kulüp adını karıştırmadan, karşılaşma ve kulüp kayıtları için TFF’ye yönlendiriyoruz.</p></div>'.hmts_link('TFF resmî kayıt','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28').'</aside></section>';
 return $out;
}
function hmts_fixtures(){
 $cards=array(
 array('ball','Zonguldakspor maçları (Zonguldak Spor FK)','Lig, maç tarihi, rakip ve skor bilgilerini Türkiye Futbol Federasyonunun güncel fikstüründen kontrol edin.','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28','TFF maç bilgileri'),
 array('whistle','Amatör lig fikstürleri','Süper Amatör, 1. Amatör ve yaş grubu müsabakalarını Zonguldak ASKF’nin 2026–2027 sezon listelerinden takip edin.','https://zonguldakaskf.com/sezonlar/10/2026-2027%20SEZONU','ASKF fikstürü'),
 array('medal','Okul sporları ve turnuvalar','Voleybol, basketbol, kros, atletizm ve farklı branşlardaki okul müsabakalarının yer ve saatlerini resmî duyurularla öğrenin.','https://zonguldak.gsb.gov.tr/Sayfalar/2969/479/Okulsportal.aspx','Okul sporları takvimi')
 );
 $out='<section class="hmts-section" id="fikstur" aria-label="Zonguldak maç fikstürleri">'.hmts_heading('MAÇ GÜNÜ · GÜNCEL BİLGİ','Maçlar, Ligler ve Spor Etkinlikleri','Sabit ve zamanla eskiyen maç listeleri yerine TFF, ASKF ve GSB’nin güncel fikstürlerini kullanın.').'<div class="hmts-grid hmts-grid--three">';
 foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 return $out.'</div></section>';
}
function hmts_outdoors(){
 $kayak=hmts_editorial_photo('https://www.guluc.bel.tr/portal/uploads/images/202510/image_750x415_68fc99071056e.jpg','zonguldak','spor-doga-guluc');
 $cards=array(
 array('canoe','Gülüç’te kano ve kürek','Karadeniz Ereğli yakınındaki Gülüç’te belediye destekli kano-kürek faaliyetleri ve yarış organizasyonları yapılıyor. Katılım ve antrenman bilgileri için Gülüç Belediyesi duyurularına bakın.','https://www.guluc.bel.tr/portal/gueluec-belediyespor-kano-kuerek-kuluebue-yaris-etkinligi','Gülüç kano-kürek faaliyetleri'),
 array('swim','Yelken ve deniz sporları','Karadeniz Ereğli ve kıyı çevresindeki yelken, deniz sporları ve ilgili federasyon kulüp duyurularını inceleyin. Eğitim almadan, hava ve deniz koşullarını kontrol etmeden suya çıkmayın.','https://zonguldak.gsb.gov.tr/','Branş ve kulüp bilgisi'),
 array('run','Trekking ve doğa yürüyüşleri','Harmankaya Şelaleleri ve ormanlık rotalar yürüyüş için seçenekler sunar. Parkurun zorluk derecesini, yağış durumunu ve erişim koşullarını yola çıkmadan araştırın.','#hmts-ilceler','İlçelere göre keşfet'),
 array('compass','Mağaracılık ve güvenli keşif','Gökgöl gibi ziyaretçi mağaraları ile teknik mağaracılık aynı faaliyet değildir. Teknik etkinliklere yalnızca yetkin ekip ve uygun ekipmanla katılın.','https://zonguldak.gsb.gov.tr/','İlgili spor kurumları')
 );
 $out='<section class="hmts-section" id="hmts-doga" aria-label="Karadeniz su ve doğa sporları">'.hmts_heading('KARADENİZ’İN SPOR ROTASI','Karadeniz’de Su Sporları ve Doğada Hareket','Gülüç’te kürek, kıyıda deniz sporları, ormanlarda trekking: Zonguldak’a özgü aktivitelere doğru kurumlarla ulaşın.');
 $out.='<figure class="hmts-nature-photo"><img loading="lazy" decoding="async" width="750" height="415" src="'.esc_url($kayak).'" alt="Gülüç Belediyesi tarafından düzenlenen gerçek kano ve kürek etkinliğinde denizdeki kanocular"><figcaption><strong>Gülüç’te kano-kürek etkinliği</strong></figcaption>'.hmts_photo_info('guluc').'</figure>';
 $out.='<div class="hmts-grid hmts-grid--two">';foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 return $out.'</div></section>';
}
function hmts_applications(){
 $cards=array(
 array('medal','GSB kurs başvurusu','GSB Spor Okulları ve Engelsiz Spor Okulları başvuruları için e-Devlet Spor Bilgi Sistemi’ni kullanın.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','e-Devlet Spor Bilgi Sistemi'),
 array('file','Sporcu lisansı ve vize','E-lisans, kulüp tescili ve vize işlemleri için Spor Bilgi Sistemi ile güncel sporcu lisansı düzenlemelerini kontrol edin. Gerekli sağlık belgeleri branşa göre değişebilir.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Lisans işlemleri'),
 array('swim','Yüzme kursu ve havuz seansı','BEUN yüzme havuzunun güncel haftalık programını ve kurs duyurularını tesisin resmî sayfasından inceleyin.','https://yuzmehavuzu.beun.edu.tr/havuz.html','BEUN kullanım programı'),
 array('whistle','Kulüp seçimi ve müsabaka kaydı','Altyapı seçmeleri ve amatör lig katılım bilgileri için ilgili kulüp, Zonguldak ASKF ve spor federasyonlarıyla görüşün.','https://www.zonguldakaskf.com/','ASKF duyuruları'),
 );
 $out='<section class="hmts-section" id="basvurular" aria-label="Sporcu başvuruları ve hızlı işlemler">'.hmts_heading('HANGİ İŞLEM İÇİN NEREYE?','Hızlı Başvuru ve Sporcu İşlemleri','Kursa kayıt, sporcu lisansı, havuz seansı ve kulüp başvurusu için uygun resmî hizmet kanalını seçin.').'<div class="hmts-grid hmts-grid--two">';
 foreach($cards as $i=>$c)$out.=hmts_tile($c,$i);
 return $out.'</div></section>';
}
function hmts_faq(){
 $cards=array(
 array('Kurslara kimler katılabilir?','Yaş sınırı, kontenjan ve başvuru koşulları her programa göre değişir. GSB Spor Okulları duyurusunda branş ve yaş aralığını kontrol edin.','https://zonguldak.gsb.gov.tr/','Güncel koşullar'),
 array('Spor tesisleri ücretli mi?','GSB’nin ücretsiz eğitimleri ile üniversite veya özel tesis kullanımının koşulları farklı olabilir. Başvurmadan önce ücret ve üyelik koşullarını tesisten teyit edin.','https://yuzmehavuzu.beun.edu.tr/','Örnek tesis bilgisi'),
 array('Sporcu lisansı için ne gerekir?','Belgeler branşa, yaşa ve işlem türüne göre değişebilir. Sağlık raporu ve lisans süreçlerini ilgili federasyon ile Spor Bilgi Sistemi’nden kontrol edin.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Spor Bilgi Sistemi'),
 array('Yüzme havuzuna nasıl kayıt olunur?','Tesisin güncel seans, ön kayıt, sağlık ve hijyen şartlarına bakın. Tüm tesislerde aynı tahlil zorunluluğu varmış gibi varsaymayın.','https://yuzmehavuzu.beun.edu.tr/havuz.html','BEUN havuz kuralları'),
 array('Bir spor kulübüne nasıl katılırım?','Yaş grubu, deneme antrenmanı ve lisans için kulübün doğrulanmış iletişim kanallarını kullanın. Amatör kulüplere ASKF’den ulaşabilirsiniz.','https://www.zonguldakaskf.com/takimlar','Takımlar ve kulüpler'),
 array('Engelsiz spor programlarını nereden bulurum?','İlgili Gençlik ve Spor Müdürlüğünden yaşa, engel durumuna ve branşa uygun tesis/program seçeneklerini öğrenin.','https://zonguldak.gsb.gov.tr/','GSB iletişim'),
 );
 $out='<section class="hmts-section" id="hmts-sorular" aria-label="Spora başlama ve tesisler hakkında sorular">'.hmts_heading('PRATİK BİLGİLER','Spora Başlamadan Önce Bilmeniz Gerekenler','En çok sorulan konulara kısa yanıtlar ve doğrudan resmî işlem bağlantıları.').'<div class="hmts-grid hmts-grid--two">';
 foreach($cards as $i=>$c){$out.='<article class="hmts-answer"><span class="hmts-answer-index">'.sprintf('%02d',$i+1).'</span><h3>'.esc_html($c[0]).'</h3><p>'.esc_html($c[1]).'</p>'.hmts_link($c[3],$c[2]).'</article>';}
 return $out.'</div></section>';
}
function hmts_districts(){
 $names=array('Merkez','Karadeniz Ereğli','Çaycuma','Alaplı','Devrek','Gökçebey','Kilimli','Kozlu');
 $desc=array(
 'Karaelmas Kemal Köksal Stadyumu, Fener Sporcu Fabrikası ve BEUN tesisleri için merkezden başlayın.',
 'Amatör futbol ve Gülüç’te kano-kürek faaliyetleri için Ereğli çevresi duyurularını inceleyin.',
 'Filyos çevresi ve Çaycuma’daki okul sporları, gençlik merkezi ve saha programlarını ilçe müdürlüğünden öğrenin.',
 'İlçe spor okulları, amatör futbol takımları ve spor salonu duyurularına yerel kurumlar üzerinden ulaşın.',
 'Kulüp faaliyetleri, gençlik etkinlikleri ve spor salonu kullanımını ilçe müdürlüğünden kontrol edin.',
 'Yerel kulüplerin amatör lig faaliyetleri ile ilçedeki spor imkânlarını güncel resmî kayıtlardan inceleyin.',
 'İlçenin futbol ve salon sporları faaliyetlerine yönelik duyuruları İl/İlçe Müdürlüklerinden öğrenin.',
 'Sahil çevresindeki yürüyüş seçenekleri ve ilçeye yakın spor tesisleri için güncel erişim koşullarını kontrol edin.'
 );
 $out='<section class="hmts-section" id="hmts-ilceler" aria-label="Zonguldak ilçelerinde spor">'.hmts_heading('8 İLÇE · TEK ZONGULDAK REHBERİ','İlçenizde Spor Yapabileceğiniz Yerleri Bulun','Her ilçe için yeni sayfa açmadan, mevcut Zonguldak rehberi içinde sporla ilgili başlangıç noktalarını gösteriyoruz.').'<div class="hmts-grid hmts-grid--four">';
 foreach($names as $i=>$name){$out.='<article class="hmts-district">'.hmts_icon_svg(array('stadium','canoe','ball','racket','run','medal','ball','swim')[$i]).'<span class="hmts-district-no">'.sprintf('%02d / 08',$i+1).'</span><h3>'.esc_html($name).'</h3><p>'.esc_html($desc[$i]).'</p>'.hmts_link('GSB il ve ilçe duyuruları','https://zonguldak.gsb.gov.tr/').'</article>';}
 return $out.'</div></section>';
}
function hmts_english_guide(){
 $img=hmts_central_cover(hmts_media_url('hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg'),'en');
 $out='<section class="hmts-hero" aria-label="Zonguldak sports guide introduction"><img class="hmts-hero-img" src="'.esc_url($img).'" width="1600" height="900" loading="eager" decoding="async" fetchpriority="high" alt="Runner on an athletics track; illustrative photograph, not a Zonguldak facility"><div class="hmts-hero-shade" aria-hidden="true"></div><div class="hmts-hero-text"><span class="hmts-eyebrow">HELLO MY TÜRKİYE · ZONGULDAK SPORTS</span><h2>Get Active in Zonguldak</h2><p>Looking for a course for your child, a facility for yourself or match information for your team? Explore Zonguldak’s sports halls, free training programmes, clubs and Black Sea activities through the relevant official organisations.</p><nav class="hmts-hero-actions" aria-label="Sports guide quick links">'.hmts_link('Sports courses','#kurslar','hmts-btn').hmts_link('Sports facilities','#tesisler','hmts-btn hmts-btn--light').hmts_link('Matches and fixtures','#fikstur','hmts-btn').hmts_link('Quick applications','#basvurular','hmts-btn hmts-btn--light').'</nav></div></section>';
 $branches=[
  ['ball','Football','Explore youth teams, amateur clubs and local pitches.','#hmts-kulupler','Football clubs'],
  ['swim','Swimming','Find sessions, age groups and registration information for the BEUN pool and announced courses.','#tesisler','Swimming facilities'],
  ['ball','Basketball and volleyball','See indoor-sport venues, training options and current school competitions.','#fikstur','Indoor sports'],
  ['run','Athletics and running','Check the stadium athletics area, running routes and announced races.','#hmts-doga','Running and outdoors'],
  ['medal','Wrestling and martial arts','Follow Youth and Sports Directorate notices for wrestling, karate, taekwondo and other disciplines.','#kurslar','Courses'],
  ['racket','Tennis and racket sports','Look for facilities and coaching in tennis, badminton and table tennis.','#tesisler','Facilities'],
  ['dumbbell','Fitness and exercise','Compare use conditions at university and other sports centres.','#hmts-universite','Fitness options'],
  ['heart','Inclusive sport','Find current programmes, accessible facilities and application channels.','#kurslar','Inclusive programmes']
 ];
 $out.='<section class="hmts-section" id="hmts-branslar" aria-label="Sports in Zonguldak">'.hmts_heading('CHOOSE A SPORT · GET STARTED','Which Sport Would You Like to Try?','Go directly from a sport to a relevant course, facility or organiser.').'<div class="hmts-grid hmts-grid--four">';
 foreach($branches as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div></section>';
 $courses=[
  ['medal','GSB Sports Schools','Free seasonal training may be announced in football, swimming, gymnastics, athletics and other sports. Check open registration, age limits and capacity in the Sports Information System.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Sports Information System'],
  ['run','Children and youth programmes','Training times, capacity and age groups vary. Use the latest notices from the Provincial Directorate of Youth and Sports.','https://zonguldak.gsb.gov.tr/','Current course notices'],
  ['heart','Inclusive GSB Sports Schools','Ask about suitable disciplines, coaching support and facilities for children and young people with disabilities. Confirm application conditions with the relevant directorate.','https://zonguldak.gsb.gov.tr/Sayfalar/2028/39/iletisim.aspx','Contact the directorate']
 ];
 $out.='<section class="hmts-section" id="kurslar" aria-label="Free sports courses and applications">'.hmts_heading('YOUR FIRST STEP','Free Sports Schools and Courses','Reach the right channel for GSB Sports Schools and Inclusive Sports Schools. Programmes and capacity may change by season.').'<div class="hmts-grid hmts-grid--three">';
 foreach($courses as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div><div class="hmts-hint"><strong>Application note</strong> Apply through the e-Government Sports Information System or as instructed by an authorised provincial or district directorate. Check the latest notice to confirm that registration is open.</div></section>';
 $pool=hmts_editorial_photo(hmts_media_url('hmt-beun-yuzme-havuzu-resmi-gorsel.png'),'zonguldak','spor-tesis-beun-havuz');$gym=hmts_editorial_photo(hmts_media_url('hmt-zonguldak-eregli-erdemir-spor-salonu-gercek-commons.jpg'),'zonguldak','spor-tesis-erdemir-salonu');
 $facilities=[
  ['Karaelmas Kemal Köksal Stadium','Central · Yayla Neighbourhood, Kapuz Avenue','A central part of Zonguldak’s football history, used for matches and sporting events. Confirm fixtures and spectator access through official sources.','https://okuldisiogrenme.eba.gov.tr/mekan-detay/zonguldak-kemal-koksal-stadyumu-ve-genclik-spor-il-mudurlugu-9491','Stadium and directions',''],
  ['Fener Sports Centre','Central · Yayla Neighbourhood, Fener Avenue','Indoor halls in the Fener area host school sports and training in different disciplines. Sessions and competitions follow Directorate notices.','https://zonguldak.gsb.gov.tr/Sayfalar/2969/479/Okulsportal.aspx','Fener sports programmes',''],
  ['BEUN Indoor Semi-Olympic Pool','Central · İncivez, BEUN','The university’s 25-metre, six-lane indoor pool runs swimming programmes. Check sessions, pre-registration and conditions on the university website.','https://yuzmehavuzu.beun.edu.tr/','Pool and session information',$pool],
  ['Erdemir Sports Hall','Karadeniz Ereğli · Erdemir Sports Hall','This photograph of a basketball match reflects Ereğli’s indoor-sport history. Verify current events and access with the relevant organisation.','https://www.google.com/maps/search/?api=1&query=Erdemir+Spor+Salonu+Karadeniz+Eregli','View location',$gym]
 ];
 $out.='<section class="hmts-section" id="tesisler" aria-label="Sports facilities in Zonguldak">'.hmts_heading('REAL VENUES · LOCATION AND ACCESS','Explore Zonguldak Sports Facilities','Meet venues with known locations and real photographs. Booking, entry and fees may differ by facility.').'<div class="hmts-grid hmts-grid--two hmts-facilities-grid">';
 foreach($facilities as $i=>$c){$out.='<article class="hmts-facility">';if($c[5]){$alt=$i===3?'Basketball match in Erdemir Sports Hall, genuine photograph from 2011':'Indoor swimming pool at Zonguldak Bülent Ecevit University';$out.='<div class="hmts-facility-photo"><img src="'.esc_url($c[5]).'" loading="lazy" decoding="async" alt="'.esc_attr($alt).'" width="1200" height="700">'.hmts_photo_info($i===3?'gym':'pool').'</div>';}else{$out.='<div class="hmts-facility-band">'.hmts_icon_svg('stadium').'<span>'.($i===0?'STADIUM · FOOTBALL':'INDOOR HALL · MULTI-SPORT').'</span></div>';}$out.='<div class="hmts-facility-body"><span class="hmts-location">'.esc_html($c[1]).'</span><h3>'.esc_html($c[0]).'</h3><p>'.esc_html($c[2]).'</p>'.hmts_link($c[4],$c[3]).'</div></article>';}
 $out.='</div></section>';
 $university=[
  ['swim','BEUN swimming and fitness','Session and membership conditions for the İncivez pool and BEUNFİT facilities are published by the university.','https://yuzmehavuzu.beun.edu.tr/','Facilities and programmes'],
  ['medal','Student organisations','BEUN students can follow sports clubs and events through the university’s Health, Culture and Sports Department and campus-life notices.','https://beun.edu.tr/tr/page/kampuste-sosyal-yasam','Explore campus life'],
  ['ball','Youth and residence activities','Check Youth and Sports Directorate notices for residence tournaments, youth centres and seasonal sports. Participation and venue conditions vary.','https://zonguldak.gsb.gov.tr/','Youth notices']
 ];
 $out.='<section class="hmts-section" id="hmts-universite" aria-label="University and youth sports">'.hmts_heading('ACTIVE ON CAMPUS','University and Youth Sports','Campus facilities, student organisations and youth activities for BEUN students and young people new to Zonguldak.').'<div class="hmts-grid hmts-grid--three">';
 foreach($university as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div></section>';
 $clubs=[
  ['trophy','Zonguldak Spor Football Club A.Ş.','The Turkish Football Federation lists the current legal name as Zonguldak Spor Futbol Kulübü A.Ş.; its former title was Zonguldak Kömürspor Sportif Hizmetleri A.Ş. Follow current league details through the federation.','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28','TFF club record'],
  ['ball','Zonguldak Amateur Sports Clubs','Explore district and neighbourhood teams, youth development, local fixtures and Amateur Sports Clubs Federation notices.','https://www.zonguldakaskf.com/','Zonguldak ASKF'],
  ['medal','Clubs in other sports','For basketball, volleyball, swimming, athletics and combat-sport clubs, use current records from the Directorate and relevant federations.','https://zonguldak.gsb.gov.tr/','Contact sports organisations']
 ];
 $out.='<section class="hmts-section" id="hmts-kulupler" aria-label="Sports clubs in Zonguldak">'.hmts_heading('A RED-AND-NAVY TRADITION','Zonguldak Sports Clubs and Football Heritage','A current guide to the mining city’s team culture, amateur leagues and clubs in other sports.').'<div class="hmts-grid hmts-grid--three">';
 foreach($clubs as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div><aside class="hmts-story">'.hmts_icon_svg('trophy').'<div><span class="hmts-kicker">THE CITY’S SPORTING MEMORY</span><h3>Football culture in a mining city</h3><p>Zonguldak’s football tradition is part of the city’s shared memory, from stands associated with coal workers to years in Türkiye’s First League. We distinguish the historic club identity from today’s legal name and link to the TFF for current fixtures and records.</p></div>'.hmts_link('Official TFF record','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28').'</aside></section>';
 $fixtures=[
  ['ball','Zonguldakspor fixtures','Check league, match date, opponent and score in the Turkish Football Federation’s current fixture list.','https://www.tff.org/Default.aspx?kulupID=2434&pageID=28','TFF match information'],
  ['whistle','Amateur league fixtures','Follow Super Amateur, First Amateur and age-group competitions in Zonguldak ASKF’s current season lists.','https://zonguldakaskf.com/sezonlar/10/2026-2027%20SEZONU','ASKF fixtures'],
  ['medal','School sports and tournaments','Find official notices for school volleyball, basketball, cross-country, athletics and other competitions.','https://zonguldak.gsb.gov.tr/Sayfalar/2969/479/Okulsportal.aspx','School sports calendar']
 ];
 $out.='<section class="hmts-section" id="fikstur" aria-label="Sports fixtures in Zonguldak">'.hmts_heading('MATCH DAY · CURRENT INFORMATION','Matches, Leagues and Sports Events','Use current TFF, ASKF and Youth and Sports Directorate schedules instead of static fixture lists that can become outdated.').'<div class="hmts-grid hmts-grid--three">';
 foreach($fixtures as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div></section>';
 $kayak=hmts_editorial_photo('https://www.guluc.bel.tr/portal/uploads/images/202510/image_750x415_68fc99071056e.jpg','zonguldak','spor-doga-guluc');
 $outdoor=[
  ['canoe','Canoeing and rowing in Gülüç','Canoeing and rowing activities and events supported by the municipality take place in Gülüç, near Karadeniz Ereğli. Check participation and training information with Gülüç Municipality.','https://www.guluc.bel.tr/portal/gueluec-belediyespor-kano-kuerek-kuluebue-yaris-etkinligi','Gülüç canoe and rowing'],
  ['swim','Sailing and water sports','Check club and federation notices for sailing and other water sports around Karadeniz Ereğli and the coast. Do not go on the water without training and checking weather and sea conditions.','https://zonguldak.gsb.gov.tr/','Club and discipline information'],
  ['run','Trekking and nature walks','Harmankaya Waterfalls and forest routes offer walking options. Check route difficulty, rainfall and access before setting out.','#hmts-ilceler','Explore by district'],
  ['compass','Caving and safe exploration','A visitor cave such as Gökgöl is not the same as technical caving. Take part in technical trips only with a qualified team and suitable equipment.','https://zonguldak.gsb.gov.tr/','Relevant sports organisations']
 ];
 $out.='<section class="hmts-section" id="hmts-doga" aria-label="Water and outdoor sports on the Black Sea">'.hmts_heading('THE BLACK SEA SPORTS ROUTE','Water Sports and Outdoor Activity on the Black Sea','Rowing in Gülüç, coastal water sports and forest trekking—reach the right organisations for Zonguldak activities.').'<figure class="hmts-nature-photo"><img loading="lazy" decoding="async" width="750" height="415" src="'.esc_url($kayak).'" alt="Canoeists on the water at a genuine canoe and rowing event organised by Gülüç Municipality"><figcaption><strong>Canoeing and rowing in Gülüç</strong></figcaption>'.hmts_photo_info('guluc').'</figure><div class="hmts-grid hmts-grid--two">';
 foreach($outdoor as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div></section>';
 $applications=[
  ['medal','Apply for GSB courses','Use the e-Government Sports Information System for GSB Sports Schools and Inclusive Sports Schools.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','e-Government Sports Information System'],
  ['file','Athlete licence and renewal','Check the Sports Information System and current athlete-licence rules for e-licences, club registration and renewals. Required health documents may vary by sport.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Licence services'],
  ['swim','Swimming course and pool sessions','Review the current weekly schedule and course notices on the BEUN swimming pool’s official website.','https://yuzmehavuzu.beun.edu.tr/havuz.html','BEUN pool schedule'],
  ['whistle','Join a club or register for a competition','Contact the relevant club, Zonguldak ASKF or sports federation for youth trials and amateur-league participation.','https://www.zonguldakaskf.com/','ASKF notices']
 ];
 $out.='<section class="hmts-section" id="basvurular" aria-label="Athlete applications and quick services">'.hmts_heading('WHICH SERVICE DO YOU NEED?','Quick Applications and Athlete Services','Choose the official service for course registration, an athlete licence, a pool session or a club application.').'<div class="hmts-grid hmts-grid--two">';
 foreach($applications as $i=>$c)$out.=hmts_tile($c,$i);
 $out.='</div></section>';
 $faq=[
  ['Who can join the courses?','Age limits, capacity and eligibility vary by programme. Check the age range and sport in the GSB Sports Schools notice.','https://zonguldak.gsb.gov.tr/','Current conditions'],
  ['Do sports facilities charge a fee?','Free GSB training and access to university or private facilities may have different conditions. Confirm fees and membership requirements before applying.','https://yuzmehavuzu.beun.edu.tr/','Example facility information'],
  ['What is needed for an athlete licence?','Documents vary by sport, age and application type. Check health-document and licence requirements with the relevant federation and Sports Information System.','https://www.turkiye.gov.tr/gsb-spor-bilgi-sistemi','Sports Information System'],
  ['How do I register for the swimming pool?','Check the facility’s current sessions, pre-registration, health and hygiene rules. Do not assume every facility requires the same medical test.','https://yuzmehavuzu.beun.edu.tr/havuz.html','BEUN pool rules'],
  ['How can I join a sports club?','Use the club’s verified contact channels to ask about age groups, trial training and licences. Amateur clubs can be found through ASKF.','https://www.zonguldakaskf.com/takimlar','Teams and clubs'],
  ['Where can I find inclusive sports programmes?','Ask the relevant Youth and Sports Directorate about programmes and facilities suitable for age, accessibility needs and discipline.','https://zonguldak.gsb.gov.tr/','Youth and Sports Directorate']
 ];
 $out.='<section class="hmts-section" id="hmts-sorular" aria-label="Questions about starting sports and using facilities">'.hmts_heading('PRACTICAL INFORMATION','What to Know Before You Start','Short answers to common questions, with direct links to official services.').'<div class="hmts-grid hmts-grid--two">';
 foreach($faq as $i=>$c)$out.='<article class="hmts-answer"><span class="hmts-answer-index">'.sprintf('%02d',$i+1).'</span><h3>'.esc_html($c[0]).'</h3><p>'.esc_html($c[1]).'</p>'.hmts_link($c[3],$c[2]).'</article>';
 $out.='</div></section>';
 $names=['Central','Karadeniz Ereğli','Çaycuma','Alaplı','Devrek','Gökçebey','Kilimli','Kozlu'];
 $desc=[
  'Start in the centre for Karaelmas Kemal Köksal Stadium, Fener Sports Centre and BEUN facilities.',
  'Check Ereğli-area notices for amateur football and canoeing and rowing activities in Gülüç.',
  'Ask the district directorate about school sports, youth centres and pitches around Filyos and Çaycuma.',
  'Find district sports schools, amateur football teams and sports hall notices through local organisations.',
  'Check the district directorate for clubs, youth activities and sports hall access.',
  'Explore local amateur-league activity and sports options through current official records.',
  'Ask provincial or district directorates about football and indoor sports notices.',
  'Check current access for coastal walks and sports facilities near the district.'
 ];
 $out.='<section class="hmts-section" id="hmts-ilceler" aria-label="Sports across Zonguldak districts">'.hmts_heading('EIGHT DISTRICTS · ONE ZONGULDAK GUIDE','Find Sports Near You','This guide points to starting places for sports in each district without opening separate pages.').'<div class="hmts-grid hmts-grid--four">';
 foreach($names as $i=>$name)$out.='<article class="hmts-district">'.hmts_icon_svg(['stadium','canoe','ball','racket','run','medal','ball','swim'][$i]).'<span class="hmts-district-no">'.sprintf('%02d / 08',$i+1).'</span><h3>'.esc_html($name).'</h3><p>'.esc_html($desc[$i]).'</p>'.hmts_link('Provincial and district GSB notices','https://zonguldak.gsb.gov.tr/').'</article>';
 return $out.'</div></section>';
}
