<?php
if (!defined('ABSPATH')) { exit; }

function hmtmun_link($label,$url,$class='hmtmun-link') {
    return '<a class="'.esc_attr($class).'" href="'.esc_url($url).'"'.(strpos($url,'http')===0?' target="_blank" rel="noopener noreferrer"':'').'>'.esc_html($label).' <span aria-hidden="true">↗</span></a>';
}
function hmtmun_title($kicker,$title,$desc='') {
    return '<header class="hmtmun-heading"><span class="hmtmun-kicker">'.esc_html($kicker).'</span><h2>'.esc_html($title).'</h2>'.($desc?'<p>'.esc_html($desc).'</p>':'').'</header>';
}
function hmtmun_hero() {
    $base='https://www.zonguldak.bel.tr/';
    $hero=content_url('uploads/2026/11/hmt-zonguldak-ulasim-gercek-37291183.jpg');
    return '<section class="hmtmun-hero" aria-label="Zonguldak belediyecilik ve yerel hizmetler giriş">'
      .'<img class="hmtmun-hero-photo" src="'.esc_url($hero).'" alt="Zonguldak kent merkezi, limanı ve kıyı görünümü" width="1920" height="1280" loading="eager" fetchpriority="high" decoding="async">'
      .'<div class="hmtmun-hero-overlay" aria-hidden="true"></div>'
      .'<div class="hmtmun-hero-content"><span class="hmtmun-eyebrow">ZONGULDAK · YEREL YAŞAM</span>'
      .'<h2>Zonguldak Belediyecilik &amp; Projeler</h2>'
      .'<p class="hmtmun-hero-lead">İmar işlemlerinden belediye duyurularına, sosyal hizmetlerden ilçe projelerine: doğru kurumu bulun, resmî işlemlere doğrudan ulaşın.</p>'
      .'<div class="hmtmun-hero-meta"><span>8 ilçe merkezi</span><span>Resmî kurum bağlantıları</span></div>'
      .'<nav class="hmtmun-hero-actions" aria-label="Belediyecilik hızlı bağlantılar">'
      .hmtmun_link('E-Belediye işlemleri',$base.'e-belediye','hmtmun-btn')
      .hmtmun_link('İlçe belediyelerini bul','#hmtmun-ilceler','hmtmun-btn hmtmun-btn--light')
      .'</nav></div></section>';
}
/** A single centered version of the native page heading and its introductory note. */
function hmtmun_context(){
  return '<section class="hmtmun-context hmtmun-section" aria-labelledby="hmtmun-context-title">'
     .'<h2 id="hmtmun-context-title">Belediyecilik &amp; Projeler · Zonguldak</h2>'
     .'<p>e-Devlet Kapısı’nda Zonguldak Belediyesi için imar, evrak, ödeme ve su aboneliği gibi hizmet başlıkları bulunur. Çevrim içi işlem seçenekleri ve başvuru koşulları değişebileceğinden, işleminizi belediyenin veya e-Devlet’in güncel resmî sayfasından kontrol edin. İlçe belediyelerinin hizmetleri kendi kurum sayfalarında yer alır.</p>'
     .'</section>';
}
/** Official Zonguldak municipal mayor profile. Static PHP HTML: no layout flashing. */
function hmtmun_mayor(){
  $photo=content_url('uploads/2026/11/hmt-zonguldak-belediye-baskani-tahsin-erdem-resmi-portre.png');
  $official='https://www.zonguldak.bel.tr/baskan';
  return '<section class="hmtmun-mayor hmtmun-section" id="hmtmun-baskan" aria-labelledby="hmtmun-mayor-name">'
   .'<figure class="hmtmun-mayor-portrait"><img src="'.esc_url($photo).'" width="531" height="709" loading="lazy" decoding="async" alt="Zonguldak Belediye Başkanı Tahsin Erdem’in resmî portresi"><figcaption>Fotoğraf: Zonguldak Belediyesi</figcaption></figure>'
   .'<div class="hmtmun-mayor-bio"><span class="hmtmun-kicker">ZONGULDAK BELEDİYE BAŞKANI</span><h2 id="hmtmun-mayor-name">Tahsin Erdem</h2>'
   .'<p class="hmtmun-mayor-role">31 Mart 2024 yerel seçimlerinin ardından göreve başladı.</p>'
   .'<p>15 Haziran 1964’te Zonguldak’ta doğan Tahsin Erdem, ilk ve ortaöğrenimini kentte tamamladı. Dokuz Eylül Üniversitesi Muhasebe Bölümünden mezun oldu ve uzun yıllar mali müşavir olarak çalıştı.</p>'
   .'<p>Zonguldak Serbest Muhasebeci Mali Müşavirler Odasında yöneticilik yaptı; Zonguldak Belediye Meclis Üyeliği ve Grup Başkanvekilliği görevlerinde bulundu. 2019’da meslek odası başkanlığına seçildi. Evli ve iki çocuk babasıdır.</p>'
   .'<div class="hmtmun-mayor-facts"><span><b>Doğum</b> 15 Haziran 1964 · Zonguldak</span><span><b>Eğitim</b> Dokuz Eylül Üniversitesi</span><span><b>Meslek</b> Mali müşavir</span></div>'
   .'<div class="hmtmun-mayor-actions">'.hmtmun_link('Başkanın resmî özgeçmişi',$official).hmtmun_link('Belediye iletişim','https://www.zonguldak.bel.tr/iletisim/','hmtmun-link hmtmun-link--light').'</div>'
   .'</div></section>';
}

function hmtmun_service_cards() {
    $cards=array(
      array('file','Belediye borcu ve ödeme','Zonguldak Belediyesi için borç sorgulama ve ödeme kanallarına gidin.','https://www.zonguldak.bel.tr/e-belediye','E-Belediye aç'),
      array('shield','e-Devlet belediye hizmetleri','İl ve ilçe belediyelerinin e-Devlet üzerinden sunduğu işlemleri karşılaştırın.','https://www.turkiye.gov.tr/zonguldak-belediyeleri','e-Devlet’e geç'),
      array('route','İmar ve plan duyuruları','İmar plan değişikliği, askı belgeleri ve uygulama duyurularını resmî kaynaktan okuyun.','https://www.zonguldak.bel.tr/dokumanlar/kategori/10','İmar duyurularını gör'),
      array('care','Otobüs hatları ve saatleri','Zonguldak Belediyesi’nin yayımladığı toplu taşıma hat ve sefer bilgilerini kontrol edin.','https://www.zonguldak.bel.tr/otobus-saatleri','Sefer saatlerini gör'),
      array('family','Sosyal destek ve tesisler','Kent Lokantası, Halk Ekmek ve diğer belediye hizmetlerini resmî proje sayfalarından inceleyin.','https://www.zonguldak.bel.tr/projeler','Hizmetleri keşfet'),
      array('monitor','Çözüm merkezi ve talepler','Belediye hizmetlerine dair bildirim ve başvurular için resmî iletişim kanallarını kullanın.','https://www.zonguldak.bel.tr/','444 06 67 · Belediye sitesi'),
    );
    $out='<section class="hmtmun-section hmtmun-section--first" id="hmtmun-islemler" aria-label="Belediye işlemleri">'.hmtmun_title('ÖNCE İŞİNİZİ HALLEDİN','Belediye işlemlerine doğrudan ulaşın','İlgili hizmeti seçin; sonuçları ve işlem şartlarını belediyenin veya e-Devlet’in resmî sayfasında kontrol edin.').'<div class="hmtmun-services-grid">';
    foreach ($cards as $i=>$x) {
      $out.='<article class="hmtmun-service"><span class="hmtmun-art hmtmun-art--'.esc_attr($x[0]).'" aria-hidden="true"></span><span class="hmtmun-number">'.sprintf('%02d',$i+1).'</span><h3>'.esc_html($x[1]).'</h3><p>'.esc_html($x[2]).'</p>'.hmtmun_link($x[4],$x[3]).'</article>';
    }
    return $out.'</div></section>';
}
function hmtmun_projects() {
   $projects=array(
      array('UYGULAMADA','Kent Lokantası','Uygun fiyatlı yemek hizmetiyle sosyal belediyecilik uygulamalarından biri. Konum, saat ve koşulları kurumdan doğrulayın.','https://www.zonguldak.bel.tr/projeler/kent-lokantasi','Projeyi incele','care'),
      array('UYGULAMADA','Halk Ekmek','Belediyenin ekonomik ekmek erişimini destekleyen büfe uygulaması; güncel satış noktaları için resmî duyuruları izleyin.','https://www.zonguldak.bel.tr/projeler/halk-ekmek','Projeyi incele','family'),
      array('PLANLAMA SÜRECİ','İmar planı revizyonu','2026 yılında paydaşlarla değerlendirilen revizyon imar planı çalışmaları. Parsel bazlı karar için askı dosyaları esas alınmalı.','https://www.zonguldak.bel.tr/haberler/revizyon-imar-planlari-degerlendirme-toplantisi-gerceklestirildi','Resmî açıklama','file'),
      array('KENT HİZMETİ','Halk otobüsleri','Şehir içi ulaşım hizmeti ve güncel sefer bilgileri. Sadece resmî hat ve saat sayfasını temel alın.','https://www.zonguldak.bel.tr/otobus-saatleri','Saatleri kontrol et','route'),
   );
   $photo=content_url('uploads/2026/11/hmt-zonguldak-belediye-halk-otobusleri-gercek-2026.jpg');
   $out='<section class="hmtmun-section" id="hmtmun-projeler" aria-label="Belediye proje ve hizmetleri">'.hmtmun_title('KENTTEKİ SOMUT HİZMETLER','Zonguldak’ta belediye çalışmaları','Hizmete sunulan uygulamalarla henüz planlama sürecindeki çalışmaları birbirinden ayırarak inceleyin.')
   .'<div class="hmtmun-project-layout"><div class="hmtmun-project-grid">';
   foreach($projects as $p){$out.='<article class="hmtmun-project"><span class="hmtmun-project-state">'.esc_html($p[0]).'</span><span class="hmtmun-art hmtmun-art--'.esc_attr($p[5]).'" aria-hidden="true"></span><h3>'.esc_html($p[1]).'</h3><p>'.esc_html($p[2]).'</p>'.hmtmun_link($p[4],$p[3]).'</article>';}
   $out.='</div><figure class="hmtmun-project-photo"><img src="'.esc_url($photo).'" width="1920" height="1280" loading="lazy" decoding="async" alt="Zonguldak Belediyesi’nin 2026 halk otobüslerinden gerçek fotoğraf"><figcaption><strong>Kent ulaşımı</strong><span>Belediye hizmetlerini güncel duyurulardan takip edin.</span>'.hmtmun_link('Halk otobüsleri','https://zonguldak.bel.tr/projeler/halk-otobusleri').'</figcaption></figure></div></section>';
   return $out;
}
function hmtmun_districts(){
   $d=array(
     array('Merkez','Kent Lokantası, Halk Ekmek, imar ilanları ve 444 06 67 çözüm merkezi için il belediyesinin kanallarını kullanın.','https://www.zonguldak.bel.tr/','https://www.zonguldak.bel.tr/e-belediye','E-Belediye'),
     array('Karadeniz Ereğli','Kıyı ve kültür hizmetleri, imar duyuruları ile 2026’da yenilenen e-belediye hizmetlerini ilçe belediyesinden takip edin.','https://www.kdzeregli.bel.tr/','https://ebelediyem.kdzeregli.bel.tr/','E-Belediye'),
     array('Çaycuma','Varagel ulaşım uygulaması ve ÇAYBEL geri dönüşüm çalışmaları, belediyenin proje ve duyuru sayfalarında yer alıyor.','https://caycuma.bel.tr/','https://caycuma.bel.tr/projeler/','Projeler'),
     array('Alaplı','İlçe içi altyapı, ruhsat, meclis ve belediye hizmetleri için resmî duyurular ile e-Devlet kanalını kullanın.','https://www.alapli.bel.tr/','https://www.turkiye.gov.tr/alapli-belediyesi','e-Devlet'),
     array('Devrek','Borç ve ödeme, evrak takibi, işyeri ruhsatı, nikâh ve imar sorgulaması için çevrim içi belediye portalı bulunuyor.','https://www.devrek.bel.tr/','https://ebelediye.devrek.bel.tr/','E-Belediye'),
     array('Gökçebey','Kentsel projeler ve yerel duyuruları ilçenin resmî proje sayfasında inceleyebilirsiniz.','https://www.gokcebey.bel.tr/','https://www.gokcebey.bel.tr/HOME/INDEX/PROJELERIMIZ','Projeler'),
     array('Kilimli','Yol ve altyapı çalışmalarıyla ilgili geçici trafik düzenlemeleri için duyuruları; su ve sicil işlemleri için e-belediyeyi kullanın.','https://www.kilimli.bel.tr/','https://online.kilimli.bel.tr/ebelediye/pages/main/index.xhtml','E-Belediye'),
     array('Kozlu','Yol düzenlemesi, park ve kent altyapısına ilişkin proje çalışmalarını belediyenin ayrı proje listesinden izleyin.','https://www.kozlu.bel.tr/','https://www.kozlu.bel.tr/proje-calismalarimiz','Proje çalışmaları'),
   );
   $out='<section class="hmtmun-section" id="hmtmun-ilceler" aria-label="Zonguldak ilçe belediyeleri">'.hmtmun_title('8 İLÇE · RESMÎ BELEDİYE BAĞLANTILARI','Belediyenizi seçin, hizmete ulaşın','İlçe bilgileri bu tek Zonguldak sayfasında; belediyenin güncel hizmetleri için doğrudan kendi resmî sistemine geçebilirsiniz.').'<div class="hmtmun-district-grid">';
   foreach($d as $i=>$x){
    $out.='<article class="hmtmun-district"><div class="hmtmun-district-top"><span class="hmtmun-art hmtmun-art--'.(['file','route','care','family','monitor','shield','route','file'][$i]).'" aria-hidden="true"></span><small>'.sprintf('%02d',$i+1).' / 08</small></div><h3>'.esc_html($x[0]).'</h3><p>'.esc_html($x[1]).'</p><div class="hmtmun-district-actions">'.hmtmun_link('Belediyenin sitesi',$x[2]).hmtmun_link($x[4],$x[3],'hmtmun-link hmtmun-link--light').'</div></article>';
   }
   return $out.'</div></section>';
}
function hmtmun_help(){
 $url='https://zonguldakozelidare.gov.tr/';
 $out='<section class="hmtmun-help" aria-label="Belediye ile İl Özel İdaresi ayrımı"><span class="hmtmun-art hmtmun-art--shield" aria-hidden="true"></span><div><span class="hmtmun-kicker">DOĞRU KURUMA BAŞVURUN</span><h2>Mahalle hizmeti mi, köy hizmeti mi?</h2><p>Belediye sınırlarındaki imar, temizlik ve yerel işlemler için ilgili belediyeyi; köy yolları ve kırsal altyapı gibi konularda yetkili kurumu belirlemek için Zonguldak İl Özel İdaresini kontrol edin. Görev dağılımı hizmete ve yerleşime göre değişebilir.</p></div>'.hmtmun_link('İl Özel İdaresi',$url,'hmtmun-btn').'</section>';
 return $out;
}


/** Two concise editorial guidance cards. The legacy generic block stays hidden. */
function hmtmun_advice(){
  $items=array(
    array('file','Hangi kurumdan bilgi alınır?','Bulunduğunuz ilçe için belediyenin güncel duyurularını kontrol edin. Su, yol veya mahalle hizmetlerinde açık adresi ve olay saatini bildirmeniz doğru birime ulaşmayı kolaylaştırır.','https://www.zonguldak.bel.tr/iletisim/','Resmî iletişim'),
    array('route','Projeleri takip etmek','Projenin duyuru tarihini, bulunduğu mahalleyi ve uygulama aşamasını kontrol edin. Yol ve durak düzenlemeleri değişebilir; hareket etmeden önce güncel belediye duyurusuna bakın.','https://www.zonguldak.bel.tr/duyurular','Güncel duyurular'),
  );
  $out='<section class="hmtmun-section hmtmun-section--advice" id="hmtmun-bilgi" aria-label="Doğru başvuru ve proje takibi"><div class="hmtmun-advice-grid">';
  foreach($items as $x){$out.='<article class="hmtmun-advice-card"><span class="hmtmun-art hmtmun-art--'.esc_attr($x[0]).'" aria-hidden="true"></span><h3>'.esc_html($x[1]).'</h3><p>'.esc_html($x[2]).'</p>'.hmtmun_link($x[4],$x[3]).'</article>';}
  return $out.'</div></section>';
}

/** Public-service directory: confirmed entrypoints, not an invented live-service feed. */
function hmtmun_practical(){
  $base='https://www.zonguldak.bel.tr/';
  $groups=array(
    array('GÜNLÜK İŞLEMLER VE TAKİP','Belediye hizmetlerini kolayca bulun','Duyuruları ve başvuru şartlarını işlemi yapacağınız kurumun güncel sayfasından doğrulayın.',array(
      array('route','Su, kanalizasyon ve kesinti duyuruları','Abonelik devri veya isim değişikliği için e-Devlet hizmeti var. Su arızaları, kesinti ve yol çalışmaları için belediyenin güncel duyurularını izleyin.','https://www.turkiye.gov.tr/zonguldak-belediyesi-yeni-abonelik-basvurusu','Abonelik başvurusu',$base.'duyurular','Duyurular'),
      array('file','Meclis kararları ve ihaleler','Meclis gündemi, kararları ve komisyon belgeleri belediyenin doküman arşivinde; kamu alımı ilanları EKAP üzerinden araştırılabilir.',$base.'dokumanlar','Meclis belgeleri','https://ekap.kik.gov.tr/EKAP/Ortak/IhaleArama/index.html','EKAP ihale arama'),
      array('monitor','Emlak vergisi ve işyeri ruhsatı','Emlak vergisinin genel dönemleri Mart–Mayıs ve Kasım’dır. Beyan, muafiyet, ÇTV ve işyeri açma ruhsatı için belediye kayıtlarını kontrol edin.',$base.'e-belediye','E-Belediye', 'https://www.turkiye.gov.tr/zonguldak-belediyesi','e-Devlet işlemleri'),
      array('shield','Kentsel dönüşüm ve afet hazırlığı','Riskli yapı işlemlerinde yetkili kurumun koşullarını araştırın. Mahallenize en yakın resmî afet toplanma alanını AFAD’ın e-Devlet sorgulamasından öğrenin.','https://www.turkiye.gov.tr/afet-ve-acil-durum-yonetimi-acil-toplanma-alani-sorgulama','Toplanma alanı sorgula',$base.'duyurular','Belediye duyuruları'),
      array('care','Atık, geri dönüşüm ve sokak hayvanları','Atık pil, elektronik atık, iri hacimli eşya ve sahipsiz hayvan bildiriminde uygulama ile kabul koşulları belediyeden belediyeye değişir. Başvuru birimini teyit edin.',$base.'iletisim/','İlgili birimi sor',$base.'duyurular','Çevre duyuruları'),
      array('family','Kurslar, spor okulları ve nikâh','Kültür-sanat kursları, çocuk atölyeleri, spor okulları ile nikâh tarihi ve evrak koşulları için güncel belediye ilanlarını ve evlendirme birimini kontrol edin.',$base.'duyurular','Kayıt ve ilanlar',$base.'iletisim/','Evlendirme birimi'),
    )),
    array('KENT YAŞAMINDA EN ÇOK ARANANLAR','Diğer başvuru ve kent hizmetleri','Yerel hizmetin bulunmadığı ilçelerde doğru kuruma ulaşmak için resmî yönlendirmeleri kullanın.',array(
      array('family','Cenaze ve mezarlık işlemleri','Defin belgesi, cenaze nakli ve mezarlık işlemleri için belediyenin mezarlık birimine başvurun. Güncel vefat ilanları ayrıca yayımlanıyor.',$base.'iletisim/','Mezarlık birimi',$base.'vefat','Vefat ilanları'),
      array('shield','Semt pazarları ve zabıta','Pazar yeri, pazar günleri, yer tahsisi ve etiket denetimleriyle ilgili bilgileri belediyenin zabıta biriminden teyit edin.',$base.'duyurular','Pazar duyuruları',$base.'iletisim/','Zabıtaya ulaşın'),
      array('route','Otoparklar ve sahil tesisleri','Belediye işletmesindeki otopark, plaj veya sosyal tesis varsa güncel kullanım şartlarını ve ücret tarifelerini ilgili kurumdan doğrulayın.',$base.'dokumanlar','Tarifeler ve belgeler',$base.'iletisim/','Tesis bilgisi'),
      array('care','Yaşlı, engelli ve evde destek','Evde temizlik, hasta nakli ve sosyal yardım türleri her belediyede aynı değildir. İlçenizdeki sosyal hizmet başvuru koşullarını kurumdan öğrenin.',$base.'iletisim/','Sosyal yardım birimi','https://www.turkiye.gov.tr/zonguldak-belediyeleri','İlçe e-hizmetleri'),
      array('monitor','Gençlik, kütüphane ve internet','Etüt, gençlik merkezi, belediye kütüphanesi veya ücretsiz Wi-Fi noktası bulunup bulunmadığını; çalışma saatlerini ve kayıt şartlarını resmî duyurulardan kontrol edin.',$base.'duyurular','Etkinlik ve ilanlar',$base.'iletisim/','Bilgi isteyin'),
      array('file','CİMER, Açık Kapı ve bilgi edinme','Kamu kurumlarına dilekçe ve bilgi edinme taleplerini CİMER’den iletebilirsiniz. Açık Kapı ise valilik ve kaymakamlık talepleri için ayrı bir başvuru kanalıdır.','https://www.cimer.gov.tr/','CİMER başvurusu','https://www.acikkapi.gov.tr/','Açık Kapı'),
      array('care','Hal fiyatları ve kırsal destekler','Günlük hal fiyatı veya fide, tohum ve ekipman desteği duyurusu varsa ilgili belediye ve Tarım ve Orman İl Müdürlüğünün ilanlarından inceleyin.','https://zonguldak.tarimorman.gov.tr/','İl Tarım Müdürlüğü',$base.'duyurular','Belediye duyuruları'),
      array('file','Tabela, reklam ve işgaliye','Tabela ve reklam vergisi, kaldırım önü kullanım izni ve işgaliye için ruhsat, zabıta ve mali hizmetler birimlerinden adresinize göre şartları öğrenin.',$base.'e-belediye','E-Belediye',$base.'iletisim/','Yetkili birimi bulun'),
    ))
  );
  $out='<section class="hmtmun-section hmtmun-practical" id="hmtmun-diger-hizmetler" aria-label="Zonguldak belediye hizmetleri ve başvuru rehberi">';
  foreach($groups as $gi=>$group){
    if($gi){$out.='<div class="hmtmun-practical-divider" aria-hidden="true"></div>';}
    $out.=hmtmun_title($group[0],$group[1],$group[2]).'<div class="hmtmun-practical-grid">';
    foreach($group[3] as $index=>$card){
      $out.='<article class="hmtmun-practical-card"><div class="hmtmun-practical-card-head"><span class="hmtmun-art hmtmun-art--'.esc_attr($card[0]).'" aria-hidden="true"></span><span class="hmtmun-practical-index">'.sprintf('%02d',$index+1).'</span></div><h3>'.esc_html($card[1]).'</h3><p>'.esc_html($card[2]).'</p><div class="hmtmun-practical-actions">'.hmtmun_link($card[4],$card[3]).hmtmun_link($card[6],$card[5],'hmtmun-link hmtmun-link--light').'</div></article>';
    }
    $out.='</div>';
  }
  return $out.'</section>';
}
