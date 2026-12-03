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
