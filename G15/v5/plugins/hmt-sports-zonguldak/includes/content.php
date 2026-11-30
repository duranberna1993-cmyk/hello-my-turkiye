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
 if($kind==='gym'){
  $body='Görsel: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_Spor_Salonu_i%C3%A7_g%C3%B6r%C3%BCn%C3%BC%C5%9F.jpg" target="_blank" rel="noopener noreferrer">TurkishDustbin / Wikimedia Commons</a>. Lisans: <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a>. Kart için kırpılmıştır.';
 }elseif($kind==='pool'){
  $body='Görsel kaynağı: <a href="https://yuzmehavuzu.beun.edu.tr/" target="_blank" rel="noopener noreferrer">Zonguldak Bülent Ecevit Üniversitesi</a>.';
 }else{
  $body='Etkinlik görseli kaynağı: <a href="https://www.guluc.bel.tr/portal/gueluec-belediyespor-kano-kuerek-kuluebue-yaris-etkinligi" target="_blank" rel="noopener noreferrer">Gülüç Belediyesi</a>.';
 }
 return '<details class="hmts-photo-info"><summary aria-label="Görsel kaynak bilgisi" title="Görsel bilgisi">'.$icon.'</summary><div class="hmts-photo-info-pop">'.$body.'</div></details>';
}
function hmts_hero(){
 $img='https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg';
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
 $pool='https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-beun-yuzme-havuzu-resmi-gorsel.png';
 $gym='https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-eregli-erdemir-spor-salonu-gercek-commons.jpg';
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
 $kayak='https://www.guluc.bel.tr/portal/uploads/images/202510/image_750x415_68fc99071056e.jpg';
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
