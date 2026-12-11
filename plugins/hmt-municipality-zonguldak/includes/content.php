<?php
if (!defined('ABSPATH')) { exit; }

function hmtmun_link($label,$url,$class='hmtmun-link') {
    return '<a class="'.esc_attr($class).'" href="'.esc_url($url).'"'.(strpos($url,'http')===0?' target="_blank" rel="noopener noreferrer"':'').'>'.esc_html($label).' <span aria-hidden="true">↗</span></a>';
}
function hmtmun_title($kicker,$title,$desc='') {
    return '<header class="hmtmun-heading"><span class="hmtmun-kicker">'.esc_html($kicker).'</span><h2>'.esc_html($title).'</h2>'.($desc?'<p>'.esc_html($desc).'</p>':'').'</header>';
}
/** Use the same verified cover in the municipal guide and its metadata. */
function hmtmun_cover() {
    $lang = function_exists('hmt_g15_lang') && hmt_g15_lang() === 'en' ? 'en' : 'tr';
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'municipality', $lang);
    $image = $selected > 0 ? wp_get_attachment_image_src($selected, 'full') : false;
    if ($image && $selected !== 9660) {
        $alt = trim((string) get_post_meta($selected, '_wp_attachment_image_alt', true));
        return [$image, $alt ?: ($lang === 'en' ? 'Municipal services in Zonguldak' : 'Zonguldak’ta belediye hizmetleri')];
    }
    $image = $image ?: wp_get_attachment_image_src(9660, 'full');
    $image = $image ?: [content_url('uploads/2026/11/hmt-zonguldak-belediye-halk-otobusleri-gercek-2026.jpg'), 1920, 1280];
    return [$image, $lang === 'en' ? 'Zonguldak Municipality public buses' : 'Zonguldak Belediyesi halk otobüsleri'];
}

function hmtmun_hero() {
    $base='https://www.zonguldak.bel.tr/';
    [$image, $alt] = hmtmun_cover();
    return '<section class="hmtmun-hero" aria-label="Zonguldak belediyecilik ve yerel hizmetler giriş">'
      .'<img class="hmtmun-hero-photo" src="'.esc_url($image[0]).'" alt="'.esc_attr($alt).'" width="'.(int)$image[1].'" height="'.(int)$image[2].'" loading="eager" fetchpriority="high" decoding="async">'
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
  $photo=hmtmun_editorial_photo(content_url('uploads/2026/11/hmt-zonguldak-belediye-baskani-tahsin-erdem-resmi-portre.png'),'zonguldak','mayor-portre');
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
   $photo=hmtmun_editorial_photo(content_url('uploads/2026/11/hmt-zonguldak-belediye-halk-otobusleri-gercek-2026.jpg'),'zonguldak','proje-halk-otobusu');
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
function hmtmun_english_html($html){
  $pairs=[
    'ZONGULDAK · YEREL YAŞAM'=>'ZONGULDAK · LOCAL LIFE',
    'Zonguldak Belediyecilik & Projeler'=>'Zonguldak Municipal Services & Projects',
    'İmar işlemlerinden belediye duyurularına, sosyal hizmetlerden ilçe projelerine: doğru kurumu bulun, resmî işlemlere doğrudan ulaşın.'=>'From planning applications and municipal notices to social services and district projects: find the right authority and reach official services directly.',
    '8 ilçe merkezi'=>'Eight district municipalities','Resmî kurum bağlantıları'=>'Official authority links',
    'E-Belediye işlemleri'=>'Online municipal services','İlçe belediyelerini bul'=>'Find your district municipality',
    'Belediyecilik & Projeler · Zonguldak'=>'Municipal Services & Projects · Zonguldak',
    'e-Devlet Kapısı’nda Zonguldak Belediyesi için imar, evrak, ödeme ve su aboneliği gibi hizmet başlıkları bulunur. Çevrim içi işlem seçenekleri ve başvuru koşulları değişebileceğinden, işleminizi belediyenin veya e-Devlet’in güncel resmî sayfasından kontrol edin. İlçe belediyelerinin hizmetleri kendi kurum sayfalarında yer alır.'=>'The e-Government Gateway lists services for Zonguldak Municipality, including planning, documents, payments and water subscriptions. Online options and application rules may change, so check the municipality’s or e-Government’s current official pages. District municipalities publish their services on their own websites.',
    'ZONGULDAK BELEDİYE BAŞKANI'=>'MAYOR OF ZONGULDAK',
    '31 Mart 2024 yerel seçimlerinin ardından göreve başladı.'=>'He took office following the local elections of 31 March 2024.',
    '15 Haziran 1964’te Zonguldak’ta doğan Tahsin Erdem, ilk ve ortaöğrenimini kentte tamamladı. Dokuz Eylül Üniversitesi Muhasebe Bölümünden mezun oldu ve uzun yıllar mali müşavir olarak çalıştı.'=>'Born in Zonguldak on 15 June 1964, Tahsin Erdem completed his primary and secondary education in the city. He graduated in Accounting from Dokuz Eylül University and worked as a certified public accountant for many years.',
    'Zonguldak Serbest Muhasebeci Mali Müşavirler Odasında yöneticilik yaptı; Zonguldak Belediye Meclis Üyeliği ve Grup Başkanvekilliği görevlerinde bulundu. 2019’da meslek odası başkanlığına seçildi. Evli ve iki çocuk babasıdır.'=>'He served in the leadership of the Zonguldak Chamber of Certified Public Accountants and as a member and deputy group chair of the Zonguldak Municipal Council. He was elected chair of the professional chamber in 2019. He is married and has two children.',
    'Doğum'=>'Born','15 Haziran 1964 · Zonguldak'=>'15 June 1964 · Zonguldak','Eğitim'=>'Education','Dokuz Eylül Üniversitesi'=>'Dokuz Eylül University','Meslek'=>'Profession','Mali müşavir'=>'Certified public accountant',
    'Başkanın resmî özgeçmişi'=>'Official mayor biography','Belediye iletişim'=>'Municipality contact',
    'ÖNCE İŞİNİZİ HALLEDİN'=>'START WITH YOUR TASK','Belediye işlemlerine doğrudan ulaşın'=>'Go directly to municipal services',
    'İlgili hizmeti seçin; sonuçları ve işlem şartlarını belediyenin veya e-Devlet’in resmî sayfasında kontrol edin.'=>'Choose a service and check the result and requirements on the municipality’s or e-Government’s official website.',
    'Belediye borcu ve ödeme'=>'Municipal bills and payments','Zonguldak Belediyesi için borç sorgulama ve ödeme kanallarına gidin.'=>'Find bill enquiry and payment services for Zonguldak Municipality.',
    'E-Belediye aç'=>'Open online services','e-Devlet belediye hizmetleri'=>'Municipal services on e-Government','İl ve ilçe belediyelerinin e-Devlet üzerinden sunduğu işlemleri karşılaştırın.'=>'Compare services offered by provincial and district municipalities through e-Government.',
    'e-Devlet’e geç'=>'Go to e-Government','İmar ve plan duyuruları'=>'Planning notices','İmar plan değişikliği, askı belgeleri ve uygulama duyurularını resmî kaynaktan okuyun.'=>'Read planning amendments, public-display documents and implementation notices from the official source.',
    'İmar duyurularını gör'=>'View planning notices','Otobüs hatları ve saatleri'=>'Bus routes and timetables','Zonguldak Belediyesi’nin yayımladığı toplu taşıma hat ve sefer bilgilerini kontrol edin.'=>'Check public transport routes and timetables published by Zonguldak Municipality.',
    'Sefer saatlerini gör'=>'View timetables','Sosyal destek ve tesisler'=>'Social support and facilities','Kent Lokantası, Halk Ekmek ve diğer belediye hizmetlerini resmî proje sayfalarından inceleyin.'=>'Explore Kent Lokantası, Halk Ekmek and other municipal services on official project pages.',
    'Hizmetleri keşfet'=>'Explore services','Çözüm merkezi ve talepler'=>'Service centre and requests','Belediye hizmetlerine dair bildirim ve başvurular için resmî iletişim kanallarını kullanın.'=>'Use official contact channels for service reports and requests.',
    '444 06 67 · Belediye sitesi'=>'444 06 67 · Municipality website',
    'UYGULAMADA'=>'IN SERVICE','Kent Lokantası'=>'Kent Lokantası community restaurant','Uygun fiyatlı yemek hizmetiyle sosyal belediyecilik uygulamalarından biri. Konum, saat ve koşulları kurumdan doğrulayın.'=>'An affordable dining service and a social-municipality initiative. Confirm its location, hours and conditions with the authority.',
    'Projeyi incele'=>'View project','Halk Ekmek'=>'Public Bread','Belediyenin ekonomik ekmek erişimini destekleyen büfe uygulaması; güncel satış noktaları için resmî duyuruları izleyin.'=>'Municipal kiosks support access to affordable bread; follow official notices for current sales locations.',
    'PLANLAMA SÜRECİ'=>'PLANNING','İmar planı revizyonu'=>'Revised zoning plan','2026 yılında paydaşlarla değerlendirilen revizyon imar planı çalışmaları. Parsel bazlı karar için askı dosyaları esas alınmalı.'=>'Revision work on the zoning plan was discussed with stakeholders in 2026. Consult the public-display documents for plot-level decisions.',
    'Resmî açıklama'=>'Official statement','KENT HİZMETİ'=>'CITY SERVICE','Halk otobüsleri'=>'Municipal buses','Şehir içi ulaşım hizmeti ve güncel sefer bilgileri. Sadece resmî hat ve saat sayfasını temel alın.'=>'Local transport service and current timetable information. Refer to the official route and timetable page.',
    'Saatleri kontrol et'=>'Check timetable','Kent ulaşımı'=>'City transport','Belediye hizmetlerini güncel duyurulardan takip edin.'=>'Follow current municipal service notices.','Halk otobüsleri'=>'Municipal buses',
    '8 İLÇE · RESMÎ BELEDİYE BAĞLANTILARI'=>'EIGHT DISTRICTS · OFFICIAL MUNICIPAL LINKS',
    'Belediyenizi seçin, hizmete ulaşın'=>'Choose your municipality and find a service',
    'İlçe bilgileri bu tek Zonguldak sayfasında; belediyenin güncel hizmetleri için doğrudan kendi resmî sistemine geçebilirsiniz.'=>'District information is gathered on this Zonguldak page; go directly to each municipality’s official system for current services.',
    'Kent Lokantası, Halk Ekmek, imar ilanları ve 444 06 67 çözüm merkezi için il belediyesinin kanallarını kullanın.'=>'Use the provincial municipality’s channels for Kent Lokantası, Public Bread, planning notices and its 444 06 67 service centre.',
    'Kıyı ve kültür hizmetleri, imar duyuruları ile 2026’da yenilenen e-belediye hizmetlerini ilçe belediyesinden takip edin.'=>'Check with the district municipality for coastal and cultural services, planning notices and online municipal services renewed in 2026.',
    'Varagel ulaşım uygulaması ve ÇAYBEL geri dönüşüm çalışmaları, belediyenin proje ve duyuru sayfalarında yer alıyor.'=>'The Varagel transport service and ÇAYBEL recycling initiatives are described on the municipality’s project and notice pages.',
    'İlçe içi altyapı, ruhsat, meclis ve belediye hizmetleri için resmî duyurular ile e-Devlet kanalını kullanın.'=>'Use official notices and e-Government for local infrastructure, permits, council and municipal services.',
    'Borç ve ödeme, evrak takibi, işyeri ruhsatı, nikâh ve imar sorgulaması için çevrim içi belediye portalı bulunuyor.'=>'The online municipal portal provides bill payment, document tracking, business permits, marriage and planning enquiries.',
    'Kentsel projeler ve yerel duyuruları ilçenin resmî proje sayfasında inceleyebilirsiniz.'=>'Explore urban projects and local notices on the district’s official project page.',
    'Yol ve altyapı çalışmalarıyla ilgili geçici trafik düzenlemeleri için duyuruları; su ve sicil işlemleri için e-belediyeyi kullanın.'=>'Check notices for temporary traffic changes caused by road and infrastructure work; use online municipal services for water and registry matters.',
    'Yol düzenlemesi, park ve kent altyapısına ilişkin proje çalışmalarını belediyenin ayrı proje listesinden izleyin.'=>'Follow road, park and urban infrastructure projects in the municipality’s project list.',
    'Belediyenin sitesi'=>'Municipal website','Projeler'=>'Projects','E-Belediye'=>'Online municipal services','e-Devlet'=>'e-Government','Proje çalışmaları'=>'Project work',
    'DOĞRU KURUMA BAŞVURUN'=>'CONTACT THE RIGHT AUTHORITY','Mahalle hizmeti mi, köy hizmeti mi?'=>'A neighbourhood service or a village service?',
    'Belediye sınırlarındaki imar, temizlik ve yerel işlemler için ilgili belediyeyi; köy yolları ve kırsal altyapı gibi konularda yetkili kurumu belirlemek için Zonguldak İl Özel İdaresini kontrol edin. Görev dağılımı hizmete ve yerleşime göre değişebilir.'=>'For planning, cleaning and local services within municipal boundaries, contact the relevant municipality. For village roads and rural infrastructure, check with Zonguldak Special Provincial Administration. Responsibilities vary by service and location.',
    'İl Özel İdaresi'=>'Special Provincial Administration',
    'Hangi kurumdan bilgi alınır?'=>'Which authority should I contact?','Bulunduğunuz ilçe için belediyenin güncel duyurularını kontrol edin. Su, yol veya mahalle hizmetlerinde açık adresi ve olay saatini bildirmeniz doğru birime ulaşmayı kolaylaştırır.'=>'Check current notices from your district municipality. For water, road or neighbourhood services, provide the exact address and time of the issue to help reach the right department.',
    'Projeleri takip etmek'=>'Following municipal projects','Projenin duyuru tarihini, bulunduğu mahalleyi ve uygulama aşamasını kontrol edin. Yol ve durak düzenlemeleri değişebilir; hareket etmeden önce güncel belediye duyurusuna bakın.'=>'Check the announcement date, neighbourhood and implementation stage of a project. Road and bus-stop arrangements may change, so review current municipal notices before travelling.',
    'Resmî iletişim'=>'Official contact','Güncel duyurular'=>'Current notices',
    'GÜNLÜK İŞLEMLER VE TAKİP'=>'EVERYDAY SERVICES AND NOTICES','Belediye hizmetlerini kolayca bulun'=>'Find municipal services easily',
    'Duyuruları ve başvuru şartlarını işlemi yapacağınız kurumun güncel sayfasından doğrulayın.'=>'Verify current notices and application requirements on the website of the authority handling your request.',
    'Su, kanalizasyon ve kesinti duyuruları'=>'Water, sewerage and outage notices','Abonelik devri veya isim değişikliği için e-Devlet hizmeti var. Su arızaları, kesinti ve yol çalışmaları için belediyenin güncel duyurularını izleyin.'=>'An e-Government service is available for subscription transfers or name changes. Follow municipal notices for water faults, outages and road work.',
    'Abonelik başvurusu'=>'Subscription application','Duyurular'=>'Notices',
    'Meclis kararları ve ihaleler'=>'Council decisions and tenders','Meclis gündemi, kararları ve komisyon belgeleri belediyenin doküman arşivinde; kamu alımı ilanları EKAP üzerinden araştırılabilir.'=>'Find council agendas, decisions and committee documents in the municipal archive; search public procurement notices through EKAP.',
    'Meclis belgeleri'=>'Council documents','EKAP ihale arama'=>'Search EKAP tenders',
    'Emlak vergisi ve işyeri ruhsatı'=>'Property tax and business permits','Emlak vergisinin genel dönemleri Mart–Mayıs ve Kasım’dır. Beyan, muafiyet, ÇTV ve işyeri açma ruhsatı için belediye kayıtlarını kontrol edin.'=>'Property tax is generally collected in March–May and November. Check municipal records for declarations, exemptions, environmental cleaning tax and business-opening permits.',
    'E-Belediye'=>'Online municipal services','e-Devlet işlemleri'=>'e-Government services',
    'Kentsel dönüşüm ve afet hazırlığı'=>'Urban renewal and disaster readiness','Riskli yapı işlemlerinde yetkili kurumun koşullarını araştırın. Mahallenize en yakın resmî afet toplanma alanını AFAD’ın e-Devlet sorgulamasından öğrenin.'=>'Check the responsible authority’s requirements for risky-building procedures. Find the nearest official disaster assembly area through AFAD’s e-Government enquiry.',
    'Toplanma alanı sorgula'=>'Find an assembly area','Belediye duyuruları'=>'Municipal notices',
    'Atık, geri dönüşüm ve sokak hayvanları'=>'Waste, recycling and street animals','Atık pil, elektronik atık, iri hacimli eşya ve sahipsiz hayvan bildiriminde uygulama ile kabul koşulları belediyeden belediyeye değişir. Başvuru birimini teyit edin.'=>'Rules for batteries, electronic waste, bulky items and reports about stray animals differ by municipality. Confirm the responsible department.',
    'İlgili birimi sor'=>'Ask the relevant department','Çevre duyuruları'=>'Environment notices',
    'Kurslar, spor okulları ve nikâh'=>'Courses, sports schools and civil marriages','Kültür-sanat kursları, çocuk atölyeleri, spor okulları ile nikâh tarihi ve evrak koşulları için güncel belediye ilanlarını ve evlendirme birimini kontrol edin.'=>'Check current municipal notices and the civil registry for arts courses, children’s workshops, sports schools, marriage dates and document requirements.',
    'Kayıt ve ilanlar'=>'Registration and notices','Evlendirme birimi'=>'Civil registry',
    'KENT YAŞAMINDA EN ÇOK ARANANLAR'=>'POPULAR CITY SERVICES','Diğer başvuru ve kent hizmetleri'=>'Other applications and city services',
    'Yerel hizmetin bulunmadığı ilçelerde doğru kuruma ulaşmak için resmî yönlendirmeleri kullanın.'=>'Use official referrals to reach the right authority when a local service is not available in your district.',
    'Cenaze ve mezarlık işlemleri'=>'Funeral and cemetery services','Defin belgesi, cenaze nakli ve mezarlık işlemleri için belediyenin mezarlık birimine başvurun. Güncel vefat ilanları ayrıca yayımlanıyor.'=>'Contact the municipal cemetery department for burial documents, funeral transport and cemetery services. Current death notices are published separately.',
    'Mezarlık birimi'=>'Cemetery department','Vefat ilanları'=>'Death notices',
    'Semt pazarları ve zabıta'=>'Neighbourhood markets and municipal police','Pazar yeri, pazar günleri, yer tahsisi ve etiket denetimleriyle ilgili bilgileri belediyenin zabıta biriminden teyit edin.'=>'Confirm market locations, days, stall allocation and price-label inspections with the municipal police department.',
    'Pazar duyuruları'=>'Market notices','Zabıtaya ulaşın'=>'Contact municipal police',
    'Otoparklar ve sahil tesisleri'=>'Parking and coastal facilities','Belediye işletmesindeki otopark, plaj veya sosyal tesis varsa güncel kullanım şartlarını ve ücret tarifelerini ilgili kurumdan doğrulayın.'=>'If a car park, beach or social facility is municipally operated, confirm current access conditions and fees with the authority.',
    'Tarifeler ve belgeler'=>'Fees and documents','Tesis bilgisi'=>'Facility information',
    'Yaşlı, engelli ve evde destek'=>'Support for older people, disabled people and home care','Evde temizlik, hasta nakli ve sosyal yardım türleri her belediyede aynı değildir. İlçenizdeki sosyal hizmet başvuru koşullarını kurumdan öğrenin.'=>'Home cleaning, patient transport and social assistance differ between municipalities. Ask your local authority about eligibility and applications.',
    'Sosyal yardım birimi'=>'Social support department','İlçe e-hizmetleri'=>'District online services',
    'Gençlik, kütüphane ve internet'=>'Youth, libraries and internet','Etüt, gençlik merkezi, belediye kütüphanesi veya ücretsiz Wi-Fi noktası bulunup bulunmadığını; çalışma saatlerini ve kayıt şartlarını resmî duyurulardan kontrol edin.'=>'Check official notices for study rooms, youth centres, municipal libraries or free Wi-Fi, including opening hours and registration requirements.',
    'Etkinlik ve ilanlar'=>'Events and notices','Bilgi isteyin'=>'Request information',
    'CİMER, Açık Kapı ve bilgi edinme'=>'CİMER, Open Door and information requests','Kamu kurumlarına dilekçe ve bilgi edinme taleplerini CİMER’den iletebilirsiniz. Açık Kapı ise valilik ve kaymakamlık talepleri için ayrı bir başvuru kanalıdır.'=>'Submit petitions and information requests to public authorities through CİMER. Open Door is a separate channel for requests to governorates and district governorates.',
    'CİMER başvurusu'=>'CİMER application','Açık Kapı'=>'Open Door',
    'Hal fiyatları ve kırsal destekler'=>'Wholesale market prices and rural support','Günlük hal fiyatı veya fide, tohum ve ekipman desteği duyurusu varsa ilgili belediye ve Tarım ve Orman İl Müdürlüğünün ilanlarından inceleyin.'=>'Check municipal and Provincial Directorate of Agriculture and Forestry notices for wholesale prices or seedling, seed and equipment support.',
    'İl Tarım Müdürlüğü'=>'Provincial Agriculture Directorate','Belediye duyuruları'=>'Municipal notices',
    'Tabela, reklam ve işgaliye'=>'Signage, advertising and occupation permits','Tabela ve reklam vergisi, kaldırım önü kullanım izni ve işgaliye için ruhsat, zabıta ve mali hizmetler birimlerinden adresinize göre şartları öğrenin.'=>'Ask licensing, municipal police and finance departments about signage and advertising tax, pavement use and occupation permits for your address.',
    'E-Belediye'=>'Online municipal services','Yetkili birimi bulun'=>'Find the responsible department'
  ];
  $html=preg_replace_callback('~>([^<>]+)<~u',function($m)use($pairs){
    $text=html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
    return isset($pairs[$text])?'>'.esc_html($pairs[$text]).'<':$m[0];
  },$html);
  foreach($pairs as $tr=>$en){$html=str_replace(esc_attr($tr),esc_attr($en),$html);}
  return str_replace('Zonguldak belediye hizmetleri ve başvuru rehberi','Zonguldak municipal services and applications guide',$html);
}

function hmtmun_pick($val, $lang = 'tr', $default = '') {
    if (is_array($val)) {
        if (isset($val[$lang]) && is_scalar($val[$lang])) {
            return (string) $val[$lang];
        }
        if (isset($val['tr']) && is_scalar($val['tr'])) {
            return (string) $val['tr'];
        }
        if (isset($val['en']) && is_scalar($val['en'])) {
            return (string) $val['en'];
        }
        return $default;
    }
    return is_scalar($val) ? (string) $val : $default;
}

function hmtmun_clean_label($label) {
    return trim((string) preg_replace('/\s*↗\s*$/u', '', (string) $label));
}

function hmtmun_editorial_photo($url, $city, $identity) {
    if (!is_string($url) || $url === '' || !function_exists('hmt_dc_cm_editorial_context') || !function_exists('hmt_dc_cm_editorial_key')) { return $url; }
    $context = hmt_dc_cm_editorial_context('municipality', $identity, 0, array('city' => sanitize_key((string) $city), 'topic' => 'municipality', 'size' => 'large', 'mode' => 'id'));
    if (hmt_dc_cm_editorial_key($context) === '') { return $url; }
    $id = (int) apply_filters('hmt_editorial_image_id', 0, $context);
    if ($id > 0 && class_exists('HMT_IP_Motion_City') && HMT_IP_Motion_City::public_image_attachment($id)) {
        $src = wp_get_attachment_image_url($id, 'large');
        if (is_string($src) && $src !== '') { return $src; }
    }
    return $url;
}

function hmtmun_central_photos($city = 'zonguldak', $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $out = array();
    if ($city === '' || $city === 'zonguldak') {
        $out[] = array('identity' => 'mayor-portre', 'src' => content_url('uploads/2026/11/hmt-zonguldak-belediye-baskani-tahsin-erdem-resmi-portre.png'), 'alt' => 'Zonguldak Belediye Başkanının resmî portresi');
        $out[] = array('identity' => 'proje-halk-otobusu', 'src' => content_url('uploads/2026/11/hmt-zonguldak-belediye-halk-otobusleri-gercek-2026.jpg'), 'alt' => 'Zonguldak Belediyesi halk otobüsleri');
        return $out;
    }
    $data = hmtmun_shared_data($city);
    if (!is_array($data)) { return $out; }
    $m = hmtmun_safe_url($data['section_B_mayor_card']['left_column']['photo_url'] ?? '');
    if ($m !== '') { $out[] = array('identity' => 'mayor-portre', 'src' => $m, 'alt' => hmtmun_pick($data['section_B_mayor_card']['left_column']['alt'] ?? '', $lang)); }
    $r = hmtmun_safe_url($data['section_F_municipal_works_showcase']['right_showcase_card']['photo_url'] ?? '');
    if ($r !== '') { $out[] = array('identity' => 'proje-gosterim', 'src' => $r, 'alt' => hmtmun_pick($data['section_F_municipal_works_showcase']['right_showcase_card']['alt'] ?? '', $lang)); }
    return $out;
}

function hmtmun_safe_url($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if ($url === '#belediyeler') {
        return '#hmtmun-ilceler';
    }
    if ($url[0] === '#' || $url[0] === '/' || preg_match('~^https?://~i', $url)) {
        return $url;
    }
    return '';
}

function hmtmun_shared_data($city) {
    static $cache = array();
    $safe = function_exists('sanitize_key')
        ? sanitize_key((string) $city)
        : preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $city));
    if ($safe === '') {
        return null;
    }
    if (array_key_exists($safe, $cache)) {
        return $cache[$safe];
    }
    $base = defined('WP_PLUGIN_DIR') ? WP_PLUGIN_DIR : dirname(__DIR__, 2);
    $path = $base . '/hmt-central-core/modules/integrated-pilot/data/municipality/' . $safe . '.json';
    if (!is_file($path) || !is_readable($path)) {
        $cache[$safe] = null;
        return null;
    }
    $raw = file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded) || empty($decoded['section_A_hero'])) {
        $cache[$safe] = null;
        return null;
    }
    $cache[$safe] = $decoded;
    return $decoded;
}

function hmtmun_city_display_name($data, $city, $lang = 'tr') {
    if (!empty($data['meta']['province_name'])) {
        $n = trim(hmtmun_pick($data['meta']['province_name'], $lang));
        if ($n !== '') {
            return $n;
        }
    }
    $overview_title = hmtmun_pick($data['section_E_overview_and_info_cards']['title'] ?? '', $lang);
    if (strpos($overview_title, '·') !== false) {
        $parts = explode('·', $overview_title);
        $tail = trim((string) end($parts));
        if ($tail !== '') {
            return $tail;
        }
    }
    return ucfirst((string) $city);
}

function hmtmun_shared_cover($data, $city, $lang = 'tr') {
    $sh = hmtmun_shared_texts($lang);
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'municipality', $lang);
    $image = $selected > 0 ? wp_get_attachment_image_src($selected, 'full') : false;
    if ($image && !empty($image[0])) {
        $alt = trim((string) get_post_meta($selected, '_wp_attachment_image_alt', true));
        $city_name = hmtmun_city_display_name($data, $city, $lang);
        return array($image, $alt ?: (isset($sh['cover_alt']) ? str_replace('CITY_NAME', $city_name, (string) $sh['cover_alt']) : ($lang === 'en' ? 'Municipal services in ' . $city_name : $city_name . ' belediye hizmetleri')));
    }
    $bg = $data['section_A_hero']['background_photo'] ?? array();
    $url = hmtmun_safe_url($bg['url'] ?? '');
    $alt = hmtmun_pick($bg['alt'] ?? '', $lang);
    if ($url !== '') {
        return array(array($url, 1920, 1280), $alt);
    }
    return array(null, '');
}

function hmtmun_shared_fragments($data, $lang = 'tr') {
    $en = ($lang === 'en');
    $sh = hmtmun_shared_texts($lang);
    $city = (string) ($data['meta']['province'] ?? '');
    $city_name = hmtmun_city_display_name($data, $city, $lang);

    // 1. Hero
    $a = $data['section_A_hero'] ?? array();
    list($cover, $cover_alt) = hmtmun_shared_cover($data, $city, $lang);
    $hero = '<section class="hmtmun-hero" aria-label="' . esc_attr(isset($sh['hero_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['hero_aria']) : ($city_name . ($en ? ' municipal services and local guides' : ' belediyecilik ve yerel hizmetler giriş'))) . '">';
    if ($cover && !empty($cover[0])) {
        $hero .= '<img class="hmtmun-hero-photo" src="' . esc_url($cover[0]) . '" alt="' . esc_attr($cover_alt) . '" width="' . (int) ($cover[1] ?? 1920) . '" height="' . (int) ($cover[2] ?? 1280) . '" loading="eager" fetchpriority="high" decoding="async">';
    }
    $hero .= '<div class="hmtmun-hero-overlay" aria-hidden="true"></div>';
    $hero .= '<div class="hmtmun-hero-content">';
    $eyebrow = hmtmun_pick($a['eyebrow'] ?? '', $lang);
    if ($eyebrow !== '') {
        $hero .= '<span class="hmtmun-eyebrow">' . esc_html($eyebrow) . '</span>';
    }
    $hero .= '<h2>' . esc_html(hmtmun_pick($a['title_h1'] ?? '', $lang)) . '</h2>';
    $hero_desc = hmtmun_pick($a['description'] ?? '', $lang);
    if ($hero_desc !== '') {
        $hero .= '<p class="hmtmun-hero-lead">' . esc_html($hero_desc) . '</p>';
    }
    $badges = $a['badges'][$lang] ?? ($a['badges']['tr'] ?? array());
    if (is_array($badges) && !empty($badges)) {
        $hero .= '<div class="hmtmun-hero-meta">';
        foreach ($badges as $badge) {
            if (is_scalar($badge) && (string) $badge !== '') {
                $hero .= '<span>' . esc_html((string) $badge) . '</span>';
            }
        }
        $hero .= '</div>';
    }
    $hero_btns = $a['buttons'] ?? array();
    if (is_array($hero_btns) && !empty($hero_btns)) {
        $hero .= '<nav class="hmtmun-hero-actions" aria-label="' . esc_attr($sh['hero_actions_aria'] ?? ($en ? 'Municipal quick links' : 'Belediyecilik hızlı bağlantılar')) . '">';
        foreach ($hero_btns as $bi => $btn) {
            $burl = hmtmun_safe_url($btn['url'] ?? '');
            $blbl = hmtmun_clean_label(hmtmun_pick($btn['label'] ?? '', $lang));
            if ($burl !== '' && $blbl !== '') {
                $hero .= hmtmun_link($blbl, $burl, $bi === 0 ? 'hmtmun-btn' : 'hmtmun-btn hmtmun-btn--light');
            }
        }
        $hero .= '</nav>';
    }
    $hero .= '</div></section>';

    // 2. Mayor
    $mayor = '';
    $b = $data['section_B_mayor_card'] ?? array();
    if (!empty($b) && is_array($b)) {
        $left = $b['left_column'] ?? array();
        $right = $b['right_column'] ?? array();
        $m_photo = hmtmun_editorial_photo(hmtmun_safe_url($left['photo_url'] ?? ''), $city, 'mayor-portre');
        $m_cap = hmtmun_pick($left['photo_caption'] ?? '', $lang);
        $m_alt = hmtmun_pick($left['alt'] ?? '', $lang);
        $mayor_style = ($m_photo === '') ? ' style="grid-template-columns:minmax(0,1fr)"' : '';
        $mayor .= '<section class="hmtmun-mayor hmtmun-section" id="hmtmun-baskan" aria-labelledby="hmtmun-mayor-name"' . $mayor_style . '>';
        if ($m_photo !== '') {
            $mayor .= '<figure class="hmtmun-mayor-portrait"><img src="' . esc_url($m_photo) . '" width="531" height="709" loading="lazy" decoding="async" alt="' . esc_attr($m_alt) . '">';
            if ($m_cap !== '') {
                $mayor .= '<figcaption>' . esc_html($m_cap) . '</figcaption>';
            }
            $mayor .= '</figure>';
        }
        $mayor .= '<div class="hmtmun-mayor-bio">';
        $m_eye = hmtmun_pick($right['eyebrow'] ?? '', $lang);
        if ($m_eye !== '') {
            $mayor .= '<span class="hmtmun-kicker">' . esc_html($m_eye) . '</span>';
        }
        $mayor .= '<h2 id="hmtmun-mayor-name">' . esc_html(hmtmun_pick($right['name'] ?? '', $lang)) . '</h2>';
        $m_role = hmtmun_pick($right['role'] ?? '', $lang);
        if ($m_role !== '') {
            $mayor .= '<p class="hmtmun-mayor-role">' . esc_html($m_role) . '</p>';
        }
        $bios = $right['bio_paragraphs'][$lang] ?? ($right['bio_paragraphs']['tr'] ?? array());
        if (is_array($bios)) {
            foreach ($bios as $bp) {
                if (is_scalar($bp) && trim((string) $bp) !== '') {
                    $mayor .= '<p>' . esc_html((string) $bp) . '</p>';
                }
            }
        }
        $facts = $right['info_boxes'] ?? array();
        if (is_array($facts) && !empty($facts)) {
            $mayor .= '<div class="hmtmun-mayor-facts">';
            foreach ($facts as $fact) {
                $fl = hmtmun_pick($fact['label'] ?? '', $lang);
                $fv = hmtmun_pick($fact['value'] ?? '', $lang);
                if ($fl !== '' && $fv !== '') {
                    $mayor .= '<span><b>' . esc_html($fl) . '</b> ' . esc_html($fv) . '</span>';
                }
            }
            $mayor .= '</div>';
        }
        $m_btns = $right['buttons'] ?? array();
        if (is_array($m_btns) && !empty($m_btns)) {
            $mayor .= '<div class="hmtmun-mayor-actions">';
            foreach ($m_btns as $mbi => $mb) {
                $mbu = hmtmun_safe_url($mb['url'] ?? '');
                $mbl = hmtmun_clean_label(hmtmun_pick($mb['label'] ?? '', $lang));
                if ($mbu !== '' && $mbl !== '') {
                    $mayor .= hmtmun_link($mbl, $mbu, $mbi === 0 ? 'hmtmun-link' : 'hmtmun-link hmtmun-link--light');
                }
            }
            $mayor .= '</div>';
        }
        $mayor .= '</div></section>';
    }

    // 3. Services (section_C)
    $services = '';
    $c = $data['section_C_direct_services'] ?? array();
    $s_cards = $c['cards'] ?? array();
    if (is_array($s_cards) && !empty($s_cards)) {
        $s_icons = array('file', 'shield', 'route', 'care', 'family', 'monitor');
        $services .= '<section class="hmtmun-section hmtmun-section--first" id="hmtmun-islemler" aria-label="' . esc_attr($sh['services_aria'] ?? ($en ? 'Municipal services' : 'Belediye işlemleri')) . '">';
        $services .= hmtmun_title(hmtmun_pick($c['eyebrow'] ?? '', $lang), hmtmun_pick($c['title'] ?? '', $lang), hmtmun_pick($c['description'] ?? '', $lang));
        $services .= '<div class="hmtmun-services-grid">';
        foreach ($s_cards as $si => $sc) {
            $icon = $s_icons[$si % count($s_icons)];
            $num = isset($sc['number']) && is_scalar($sc['number']) ? (string) $sc['number'] : sprintf('%02d', $si + 1);
            $surl = hmtmun_safe_url($sc['url'] ?? '');
            $slbl = hmtmun_clean_label(hmtmun_pick($sc['button_label'] ?? '', $lang));
            $services .= '<article class="hmtmun-service"><span class="hmtmun-art hmtmun-art--' . esc_attr($icon) . '" aria-hidden="true"></span><span class="hmtmun-number">' . esc_html($num) . '</span><h3>' . esc_html(hmtmun_pick($sc['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmtmun_pick($sc['description'] ?? '', $lang)) . '</p>';
            if ($surl !== '' && $slbl !== '') {
                $services .= hmtmun_link($slbl, $surl);
            }
            $services .= '</article>';
        }
        $services .= '</div></section>';
    }

    // 4. Context & 5. Advice (section_E)
    $e = $data['section_E_overview_and_info_cards'] ?? array();
    $callout_txt = trim(hmtmun_pick($e['callout_box'] ?? '', $lang));
    $context = '';
    if ($callout_txt !== '' && $callout_txt !== trim($hero_desc)) {
        $context = '<section class="hmtmun-context hmtmun-section" aria-labelledby="hmtmun-context-title">'
            . '<h2 id="hmtmun-context-title">' . esc_html(hmtmun_pick($e['title'] ?? '', $lang)) . '</h2>'
            . '<p>' . esc_html($callout_txt) . '</p></section>';
    }

    $advice = '';
    $e_cards = $e['cards'] ?? array();
    if (is_array($e_cards) && !empty($e_cards)) {
        $a_icons = array('file', 'route');
        $advice .= '<section class="hmtmun-section hmtmun-section--advice" id="hmtmun-bilgi" aria-label="' . esc_attr($sh['advice_aria'] ?? ($en ? 'Official contacts and project tracking' : 'Doğru başvuru ve proje takibi')) . '"><div class="hmtmun-advice-grid">';
        foreach ($e_cards as $ai => $ac) {
            $aurl = hmtmun_safe_url($ac['url'] ?? '');
            $albl = hmtmun_clean_label(hmtmun_pick($ac['button_label'] ?? '', $lang));
            $advice .= '<article class="hmtmun-advice-card"><span class="hmtmun-art hmtmun-art--' . esc_attr($a_icons[$ai % count($a_icons)]) . '" aria-hidden="true"></span><h3>' . esc_html(hmtmun_pick($ac['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmtmun_pick($ac['description'] ?? '', $lang)) . '</p>';
            if ($aurl !== '' && $albl !== '') {
                $advice .= hmtmun_link($albl, $aurl);
            }
            $advice .= '</article>';
        }
        $advice .= '</div></section>';
    }

    // 6. Projects (section_F)
    $projects = '';
    $f = $data['section_F_municipal_works_showcase'] ?? array();
    $f_cards = $f['left_grid_4_cards'] ?? array();
    $f_right = $f['right_showcase_card'] ?? array();
    if (!empty($f_cards)) {
        $p_icons = array('care', 'family', 'file', 'route');
        $has_right = is_array($f_right) && (!empty($f_right['photo_url']) || !empty($f_right['title']));
        $layout_style = $has_right ? '' : ' style="grid-template-columns:1fr"';
        $projects .= '<section class="hmtmun-section" id="hmtmun-projeler" aria-label="' . esc_attr($sh['projects_aria'] ?? ($en ? 'Municipal projects and services' : 'Belediye proje ve hizmetleri')) . '">';
        $projects .= hmtmun_title(hmtmun_pick($f['eyebrow'] ?? '', $lang), hmtmun_pick($f['title'] ?? '', $lang), hmtmun_pick($f['description'] ?? '', $lang));
        $projects .= '<div class="hmtmun-project-layout"' . $layout_style . '><div class="hmtmun-project-grid">';
        foreach ($f_cards as $pi => $pc) {
            $purl = hmtmun_safe_url($pc['url'] ?? '');
            $plbl = hmtmun_clean_label(hmtmun_pick($pc['button_label'] ?? '', $lang));
            $projects .= '<article class="hmtmun-project"><span class="hmtmun-project-state">' . esc_html(hmtmun_pick($pc['badge'] ?? '', $lang)) . '</span><span class="hmtmun-art hmtmun-art--' . esc_attr($p_icons[$pi % count($p_icons)]) . '" aria-hidden="true"></span><h3>' . esc_html(hmtmun_pick($pc['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmtmun_pick($pc['description'] ?? '', $lang)) . '</p>';
            if ($purl !== '' && $plbl !== '') {
                $projects .= hmtmun_link($plbl, $purl);
            }
            $projects .= '</article>';
        }
        $projects .= '</div>';
        if ($has_right) {
            $r_photo = hmtmun_editorial_photo(hmtmun_safe_url($f_right['photo_url'] ?? ''), $city, 'proje-gosterim');
            $r_alt = hmtmun_pick($f_right['alt'] ?? '', $lang);
            $r_btn = $f_right['button'] ?? array();
            $r_burl = hmtmun_safe_url($r_btn['url'] ?? '');
            $r_blbl = hmtmun_clean_label(hmtmun_pick($r_btn['label'] ?? '', $lang));
            $projects .= '<figure class="hmtmun-project-photo">';
            if ($r_photo !== '') {
                $projects .= '<img src="' . esc_url($r_photo) . '" width="1920" height="1280" loading="lazy" decoding="async" alt="' . esc_attr($r_alt) . '">';
            }
            $projects .= '<figcaption><strong>' . esc_html(hmtmun_pick($f_right['title'] ?? '', $lang)) . '</strong><span>' . esc_html(hmtmun_pick($f_right['description'] ?? '', $lang)) . '</span>';
            if ($r_burl !== '' && $r_blbl !== '') {
                $projects .= hmtmun_link($r_blbl, $r_burl);
            }
            $projects .= '</figcaption></figure>';
        }
        $projects .= '</div>';
        $projects .= '</section>';
    }

    // 7. Districts & Town (belde) municipalities (section_G): ONLY short description + website link
    $districts = '';
    $g = $data['section_G_municipalities'] ?? array();
    $d_cards = $g['district_cards'] ?? array();
    $t_cards = $g['town_municipalities_belde_cards'] ?? array();
    if (!empty($d_cards) || !empty($t_cards)) {
        $d_icons = array('file', 'route', 'care', 'family', 'monitor', 'shield', 'route', 'file');
        $districts .= '<section class="hmtmun-section" id="hmtmun-ilceler" aria-label="' . esc_attr(isset($sh['districts_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['districts_aria']) : ($city_name . ($en ? ' district municipalities' : ' ilçe belediyeleri'))) . '">';
        $districts .= hmtmun_title(hmtmun_pick($g['eyebrow'] ?? '', $lang), hmtmun_pick($g['title'] ?? '', $lang), hmtmun_pick($g['description'] ?? '', $lang));
        $render_mun_grid = function ($cards, $extra_margin = false) use ($lang, $en, $d_icons) {
            if (!is_array($cards) || empty($cards)) {
                return '';
            }
            $grid = '<div class="hmtmun-district-grid"' . ($extra_margin ? ' style="margin-top:15px"' : '') . '>';
            $total = count($cards);
            foreach ($cards as $di => $dc) {
                $idx = isset($dc['index']) && is_scalar($dc['index']) ? (string) $dc['index'] : sprintf('%02d / %02d', $di + 1, $total);
                $dname = hmtmun_pick($dc['name'] ?? '', $lang);
                $ddesc = hmtmun_pick($dc['description'] ?? '', $lang);
                $btns = $dc['buttons'] ?? array();
                $first_btn = (is_array($btns) && isset($btns[0])) ? $btns[0] : array();
                $durl = hmtmun_safe_url($first_btn['url'] ?? ($dc['url'] ?? ''));
                $dlbl = hmtmun_clean_label(hmtmun_pick($first_btn['label'] ?? ($sh['district_btn'] ?? ($en ? 'Municipal website' : 'Belediyenin sitesi')), $lang));
                $grid .= '<article class="hmtmun-district"><div class="hmtmun-district-top"><span class="hmtmun-art hmtmun-art--' . esc_attr($d_icons[$di % count($d_icons)]) . '" aria-hidden="true"></span><small>' . esc_html($idx) . '</small></div><h3>' . esc_html($dname) . '</h3><p>' . esc_html($ddesc) . '</p>';
                if ($durl !== '') {
                    $grid .= '<div class="hmtmun-district-actions">' . hmtmun_link($dlbl ?: ($sh['district_btn'] ?? ($en ? 'Municipal website' : 'Belediyenin sitesi')), $durl) . '</div>';
                }
                $grid .= '</article>';
            }
            return $grid . '</div>';
        };
        $districts .= $render_mun_grid($d_cards, false);
        $districts .= $render_mun_grid($t_cards, !empty($d_cards));
        $districts .= '</section>';
    }

    // 8. Help (section_H)
    $help = '';
    $h = $data['section_H_red_banner'] ?? array();
    if (!empty($h) && is_array($h)) {
        $h_btn = $h['button'] ?? array();
        $h_url = hmtmun_safe_url($h_btn['url'] ?? '');
        $h_lbl = hmtmun_clean_label(hmtmun_pick($h_btn['label'] ?? '', $lang));
        $help .= '<section class="hmtmun-help" aria-label="' . esc_attr($sh['help_aria'] ?? ($en ? 'Municipality vs Special Provincial Administration' : 'Belediye ile İl Özel İdaresi ayrımı')) . '"><span class="hmtmun-art hmtmun-art--shield" aria-hidden="true"></span><div><span class="hmtmun-kicker">' . esc_html(hmtmun_pick($h['eyebrow'] ?? '', $lang)) . '</span><h2>' . esc_html(hmtmun_pick($h['title'] ?? '', $lang)) . '</h2><p>' . esc_html(hmtmun_pick($h['description'] ?? '', $lang)) . '</p></div>';
        if ($h_url !== '' && $h_lbl !== '') {
            $help .= hmtmun_link($h_lbl, $h_url, 'hmtmun-btn');
        }
        $help .= '</section>';
    }

    // 9. Practical (section_I & section_J)
    $practical = '';
    $groups = array();
    if (!empty($data['section_I_find_services_easily']['cards'])) {
        $groups[] = $data['section_I_find_services_easily'];
    }
    if (!empty($data['section_J_other_city_services']['cards'])) {
        $groups[] = $data['section_J_other_city_services'];
    }
    if (!empty($groups)) {
        $pr_icons = array('route', 'file', 'monitor', 'shield', 'care', 'family', 'family', 'shield', 'route', 'care', 'monitor', 'file', 'care', 'file');
        $practical .= '<section class="hmtmun-section hmtmun-practical" id="hmtmun-diger-hizmetler" aria-label="' . esc_attr(isset($sh['practical_aria']) ? str_replace('CITY_NAME', $city_name, (string) $sh['practical_aria']) : ($city_name . ($en ? ' municipal services and applications guide' : ' belediye hizmetleri ve başvuru rehberi'))) . '">';
        foreach ($groups as $gi => $grp) {
            if ($gi > 0) {
                $practical .= '<div class="hmtmun-practical-divider" aria-hidden="true"></div>';
            }
            $practical .= hmtmun_title(hmtmun_pick($grp['eyebrow'] ?? '', $lang), hmtmun_pick($grp['title'] ?? '', $lang), hmtmun_pick($grp['description'] ?? '', $lang));
            $practical .= '<div class="hmtmun-practical-grid">';
            foreach ($grp['cards'] as $ci => $card) {
                $icon = $pr_icons[($gi * 6 + $ci) % count($pr_icons)];
                $num = isset($card['number']) && is_scalar($card['number']) ? (string) $card['number'] : sprintf('%02d', $ci + 1);
                $practical .= '<article class="hmtmun-practical-card"><div class="hmtmun-practical-card-head"><span class="hmtmun-art hmtmun-art--' . esc_attr($icon) . '" aria-hidden="true"></span><span class="hmtmun-practical-index">' . esc_html($num) . '</span></div><h3>' . esc_html(hmtmun_pick($card['title'] ?? '', $lang)) . '</h3><p>' . esc_html(hmtmun_pick($card['description'] ?? '', $lang)) . '</p>';
                $cbtns = $card['buttons'] ?? array();
                if (is_array($cbtns) && !empty($cbtns)) {
                    $practical .= '<div class="hmtmun-practical-actions">';
                    foreach ($cbtns as $bi => $cb) {
                        $cbu = hmtmun_safe_url($cb['url'] ?? '');
                        $cbl = hmtmun_clean_label(hmtmun_pick($cb['label'] ?? '', $lang));
                        if ($cbu !== '' && $cbl !== '') {
                            $practical .= hmtmun_link($cbl, $cbu, $bi === 0 ? 'hmtmun-link' : 'hmtmun-link hmtmun-link--light');
                        }
                    }
                    $practical .= '</div>';
                }
                $practical .= '</article>';
            }
            $practical .= '</div>';
        }
        $practical .= '</section>';
    }

    return array(
        'hero'      => $hero,
        'mayor'     => $mayor,
        'services'  => $services,
        'projects'  => $projects,
        'districts' => $districts,
        'help'      => $help,
        'advice'    => $advice,
        'practical' => $practical,
        'context'   => $context,
    );
}

function hmtmun_shared_banner($data, $city, $position, $lang = 'tr') {
    $position = ($position === 'bottom') ? 'bottom' : 'top';
    $lang = ($lang === 'en') ? 'en' : 'tr';
    if (class_exists('HMT_Central_Banner') && method_exists('HMT_Central_Banner', 'render')) {
        $rendered = HMT_Central_Banner::render($city, 'municipality', $position, $lang);
        if (is_string($rendered) && trim($rendered) !== '') {
            if (!($lang === 'en' && strpos($rendered, 'Yerel İşletme Seçkisi') !== false)) {
                return '<div class="hmtcb-topic-placement" data-hmtcb-topic="municipality" data-hmtcb-placement="' . esc_attr($position) . '">' . $rendered . '</div>';
            }
        }
    }
    $d = $data['section_D_local_business_selection_top'] ?? array();
    $cards = $d['cards'] ?? array();
    if (!is_array($cards) || empty($cards)) {
        return '';
    }
    $en = ($lang === 'en');
    $sh = hmtmun_shared_texts($lang);
    $kicker = hmtmun_pick($d['eyebrow'] ?? '', $lang);
    $title = hmtmun_pick($d['title'] ?? '', $lang);
    $desc = hmtmun_pick($d['description'] ?? '', $lang);
    $contact = home_url($en ? '/en/contact-us/' : '/iletisim/');
    $out = '<div class="hmtcb-topic-placement" data-hmtcb-topic="municipality" data-hmtcb-placement="' . esc_attr($position) . '">';
    $out .= '<section class="hmtcb-zone hmtcb-zone--' . esc_attr($position) . '" data-hmtcb-position="' . esc_attr($position) . '" aria-label="' . esc_attr($title) . '">';
    $out .= '<div class="hmtcb-zone-head"><span>' . esc_html($kicker) . '</span><h2>' . esc_html($title) . '</h2><p>' . esc_html($desc) . '</p></div>';
    $out .= '<div class="hmtcb-grid">';
    foreach (array_slice($cards, 0, 3) as $card) {
        $ribbon = hmtmun_pick($card['ribbon'] ?? '', $lang);
        $heading = hmtmun_pick($card['heading'] ?? '', $lang);
        $text = hmtmun_pick($card['text'] ?? '', $lang);
        $btn = hmtmun_pick($card['button'] ?? ($sh['banner_button'] ?? ($en ? 'Learn More' : 'Bilgi Al')), $lang);
        $out .= '<article class="hmtcb-card hmtcb-card--empty"><span class="hmtcb-badge">' . esc_html($ribbon) . '</span><div class="hmtcb-media hmtcb-media--empty">✦</div><div class="hmtcb-body"><h3>' . esc_html($heading) . '</h3><p>' . esc_html($text) . '</p><a class="hmtcb-link" href="' . esc_url($contact) . '">' . esc_html($btn) . '</a></div></article>';
    }
    $out .= '</div></section></div>';
    return $out;
}
