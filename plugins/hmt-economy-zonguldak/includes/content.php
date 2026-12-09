<?php
if (!defined('ABSPATH')) {exit;}
function hmt_econ_out_link($url,$text,$class='hmt-econ-link') {
    return '<a class="'.esc_attr($class).'" target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">'.esc_html($text).'<span aria-hidden="true"> ↗</span></a>';
}
function hmt_econ_hero(){
    $cover = hmt_econ_cover('tr');
    $base=home_url('/sehirler/zonguldak/?hmt_konu=economy');
    ob_start(); ?>
<section class="hmt-econ-hero" aria-label="Zonguldak ekonomi ve sanayi rehberi giriş">
    <img class="hmt-econ-hero__photo" src="<?php echo esc_url($cover['url']); ?>" width="<?php echo (int) $cover['width']; ?>" height="<?php echo (int) $cover['height']; ?>" loading="eager" fetchpriority="high" decoding="async" alt="<?php echo esc_attr($cover['alt']); ?>">
    <div class="hmt-econ-hero__shade" aria-hidden="true"></div>
    <div class="hmt-econ-hero__content">
        <span class="hmt-econ-eyebrow">ZONGULDAK · EKONOMİ &amp; ÜRETİM</span>
        <h2>Zonguldak Ekonomi &amp; OSB</h2>
        <p class="hmt-econ-hero__claim">Kömürden çeliğe, Filyos’tan geleceğe.</p>
        <p class="hmt-econ-hero__intro">Taşkömürü madenciliğinden Karadeniz Ereğli’nin çelik tesislerine; Çaycuma’nın OSB’lerinden Filyos’un enerji ve lojistik altyapısına kadar Zonguldak’ın üretim dünyasını gerçek verilerle keşfedin.</p>
        <nav class="hmt-econ-hero__actions" aria-label="Ekonomi rehberi hızlı bağlantılar">
            <a href="#hmt-econ-rakamlar">Resmî rakamları incele</a>
            <a href="#hmt-econ-osb" class="hmt-econ-hero__action--light">OSB’leri keşfet</a>
            <a href="#hmt-econ-kurumlar" class="hmt-econ-hero__action--ghost">Kurum ve oda bağlantıları</a>
        </nav>
    </div>
    <details class="hmt-econ-hero__license"><summary aria-label="Kapak fotoğrafı bilgileri" title="Fotoğraf bilgisi"><span aria-hidden="true">i</span></summary><p>Fotoğraf: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_Demir.jpg" target="_blank" rel="noopener noreferrer">Dr. Blofeld</a> · <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a></p></details>
</section>
<?php return ob_get_clean();
}
function hmt_econ_article(){
    // One district-by-district view: the OSB facts live inside their real district.
    // Status describes OSBÜK's designation, not the number of active factories.
    $district_economy=array(
        array('Merkez','Madencilik ve şehir ticareti','TTK işletmeleri, kamu kurumları ve liman bağlantıları şehrin iş hayatında öne çıkar. İlçe ekonomisi yalnızca fabrika üretiminden oluşmaz.',array()),
        array('Karadeniz Ereğli','Demir-çelik ve yan sanayi','Erdemir, metal işleme, üretim tedariki ve liman bağlantıları güçlü sanayi ağının temelidir.',array(
            array('Karadeniz Ereğli OSB','İŞLETMEDE','Demir-çelik ve imalat yan sanayisi için organize üretim alanı.','https://www.zeosb.org.tr')
        )),
        array('Çaycuma','İmalat, Filyos ve seracılık','Sanayi üretimi, Filyos Limanı ve enerji lojistiğiyle birleşir. Sera bölgesinde tarıma dayalı üretim ayrı bir yatırım alanıdır.',array(
            array('Çaycuma OSB','İŞLETMEDE','İmalat ve tedarik sanayi firmalarının organize üretim alanı.','https://www.cayorsan.org.tr'),
            array('Çaycuma Sera TDİOSB','İŞLETMEDE','Fabrika OSB’sinden farklı bir ihtisas alanı; 2026’da ilk Avrupa ihracatı duyuruldu.','https://caycumaseraosb.org.tr/')
        )),
        array('Alaplı','Üretim ve yerel ticaret','İmalat ve metal işleme faaliyeti, yerel tedarik ve ticaret ile birlikte gelişir.',array(
            array('Alaplı OSB','İŞLETMEDE','Mevcut organize sanayi alanı; her parselde faal fabrika bulunduğu anlamına gelmez.','https://www.alapli.gov.tr/alapli-osb')
        )),
        array('Devrek','Atölye ve yerel üretim','Devrek bastonu ve el sanatları, küçük üretim atölyeleri, tarım ve ilçe ticareti öne çıkar.',array()),
        array('Gökçebey','Seramik ve yeni sanayi alanı','Çanakçılar/Creavit ile seramik sağlık gereçleri üretimi; planlanan OSB ise henüz faal bir fabrika bölgesi değildir.',array(
            array('Gökçebey OSB','PLANLAMA','OSBÜK listesinde planlama aşamasında; faal fabrika veya istihdam rakamı iddia edilmez.','https://osbuk.org/view/osb/osbliste.php')
        )),
        array('Kilimli','Maden ve enerji','Taşkömürü madenciliği ve buna bağlı iş kolları ilçe ekonomik yapısının belirgin parçalarıdır.',array()),
        array('Kozlu','Taşkömürü ve hizmetler','Madencilik ve il merkezine bağlı ticaret ile hizmetler ilçenin çalışma hayatını şekillendirir.',array())
    );
    $institutions=array(
       array('Zonguldak Ticaret ve Sanayi Odası','Oda sicili, yatırım, ihracat ve teşvik duyuruları','https://www.ztso.org.tr/'),
       array('Karadeniz Ereğli Ticaret ve Sanayi Odası','İlçe sanayisi ve üye işletmeler','https://ereglitso.org.tr/'),
       array('Çaycuma Ticaret ve Sanayi Odası','OSB, dış ticaret ve Çaycuma iş dünyası','https://caycumatso.org.tr/'),
       array('Alaplı Ticaret ve Sanayi Odası','Sanayi, ticaret ve OSB duyuruları','https://www.alaplitso.org.tr/'),
       array('Devrek Ticaret ve Sanayi Odası','İlçe ticareti, üreticiler ve oda hizmetleri','https://www.devrektso.org.tr/'),
       array('BAKKA — Batı Karadeniz Kalkınma Ajansı','Yatırım destekleri ve bölgesel ekonomi analizleri','https://bakka.gov.tr/'),
       array('OSBÜK','Organize sanayi bölgelerinin resmî durumu','https://osbuk.org/view/osb/osbliste.php'),
       array('Türkiye Taşkömürü Kurumu','Kamu işletmesi, madencilik ve üretim verileri','https://www.taskomuru.gov.tr/'),
       array('KOSGEB','KOBİ girişimcilik ve destek programları','https://www.kosgeb.gov.tr/'),
       array('İŞKUR','İş ilanları, mesleki eğitim ve iş arama','https://www.iskur.gov.tr/'),
    );
    $source=array(
       array('Sanayi ve Teknoloji Bakanlığı · Zonguldak İl Sanayi Durum Raporu 2021','https://www.sanayi.gov.tr/assets/pdf/plan-program/67_ZONGULDAK_ISDR_2021.pdf'),
       array('BAKKA · Batı Karadeniz Sanayi Envanteri (2022 verileri)','https://bakka.gov.tr/bolgemiz/bati-karadeniz'),
       array('OSBÜK · Organize sanayi bölgeleri güncel listesi','https://osbuk.org/view/osb/osbliste.php'),
       array('TTK · 2025 yılı gerçekleşen üretim','https://www.taskomuru.gov.tr/ttk/yillik-uretim/08/'),
       array('Erdemir · Kurumsal kapasite bilgisi','https://www.erdemir.com.tr/kurumsal/kurumsal-alt-sayfa'),
       array('Tatmetal · Üretim kapasitesi ve ürünler','https://www.tatmetal.com/tr/kurumsal/hakkimizda'),
       array('Creavit · Gökçebey ve Devrek tesisleri','https://www.creavit.com.tr/iletisim/'),
       array('TÜİK · İl Bazında GSYH 2024','https://veriportali.tuik.gov.tr/tr/press/53930'),
       array('TÜİK 2024 il GSYH tutarını aktaran yerel yayın','https://www.elmas67.com/zonguldakin-il-bazinda-gayrisafi-yurt-ici-hasila-verileri-aciklandi'),
       array('TÜİK · Yıllık GSYH 2024 Türkiye toplamı','https://veriportali.tuik.gov.tr/tr/press/54187'),
       array('Ulaştırma Bakanlığı · Filyos Limanı','https://aygm.uab.gov.tr/projeler/filyos-limani/'),
       array('Tarım ve Orman Bakanlığı · Çaycuma Sera OTB 2026 ihracatı','https://www.tarimorman.gov.tr/Haber/7149/Zonguldak-Caycuma-Sera-Otbden-Avrupaya-Ilk-Ihracat'),
    );
    ob_start(); ?>
<div class="hmt-econ-editorial" id="hmt-econ-main" role="region" aria-label="Zonguldak ekonomisi hakkında ayrıntılı rehber">
  <section class="hmt-econ-section hmt-econ-section--stats" id="hmt-econ-rakamlar" aria-labelledby="hmt-econ-stats-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">RESMÎ VERİLERLE</span><h2 id="hmt-econ-stats-heading">Rakamlarla Zonguldak sanayisi</h2><p>Zonguldak sanayisinin ölçeğini altı temel göstergeyle tanıyın.</p></div>
    <div class="hmt-econ-stats-grid" aria-label="Yılları belirtilmiş altı sanayi ve ekonomi göstergesi">
      <article class="hmt-econ-stat"><strong>627</strong><span>Sanayi işletmesi</span><small>Sanayi sicili, 2021 · Bakanlık</small></article>
      <article class="hmt-econ-stat"><strong>36.160</strong><span>Sanayi çalışanı</span><small>Sanayi sicili, 2021 · Bakanlık</small></article>
      <article class="hmt-econ-stat"><strong>%49,5</strong><span>Bölgedeki sanayi tesisi payı</span><small>2022 · Zonguldak / TR81 bölgesi</small></article>
      <article class="hmt-econ-stat"><strong>703.861 ton</strong><span>TTK yıllık üretimi</span><small>Gerçekleşen üretim, 2025 · TTK</small></article>
      <article class="hmt-econ-stat"><strong>215,2 milyar TL</strong><span>İl GSYH büyüklüğü</span><small>Cari fiyatlarla 2024 · TÜİK il bülteni</small></article>
      <article class="hmt-econ-stat"><strong>≈ %0,48</strong><span>Türkiye GSYH'sindeki payı</span><small>2024 · İl/ülke GSYH oranı</small></article>
    </div>
    <p class="hmt-econ-fineprint hmt-econ-fineprint--short">Rakamlar 2021–2025 arasında farklı resmî veri setlerine dayanır; <strong>sanayi işletmesi</strong> ile <strong>fabrika</strong> birebir aynı tanım değildir. Her rakamın yılı kartında gösterilir.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-section--district-economy" id="hmt-econ-osb" aria-labelledby="hmt-econ-osb-heading">
    <span id="hmt-econ-ilceler" class="hmt-econ-anchor" aria-hidden="true"></span>
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">8 İLÇE · SANAYİ VE TİCARET</span><h2 id="hmt-econ-osb-heading">İlçeler, OSB'ler ve üretim</h2><p>Madencilikten demir-çeliğe, seracılıktan liman hizmetlerine: ilçelerin üretim alanlarını ve OSB bağlantılarını bir arada keşfedin.</p></div>
    <div class="hmt-econ-district-economy-grid" aria-label="İlçe bazında ekonomi ve organize sanayi bölgeleri">
    <?php foreach ($district_economy as $i=>$district): ?>
      <article class="hmt-econ-district-economy-card">
        <div class="hmt-econ-district-economy-card__head"><span class="hmt-econ-district-economy-card__number"><?php echo sprintf('%02d',$i+1); ?></span><div><h3><?php echo esc_html($district[0]); ?></h3><strong><?php echo esc_html($district[1]); ?></strong></div></div>
        <p><?php echo esc_html($district[2]); ?></p>
        <?php if (!empty($district[3])): ?><div class="hmt-econ-district-economy-card__osbs" aria-label="İlçedeki organize sanayi bölgeleri">
          <?php foreach($district[3] as $zone): ?><div class="hmt-econ-district-economy-card__zone"><div><b><?php echo esc_html($zone[0]); ?></b><small class="<?php echo $zone[1]==='PLANLAMA'?'is-planning':'is-active'; ?>"><?php echo esc_html($zone[1]); ?></small></div><p><?php echo esc_html($zone[2]); ?></p><?php echo hmt_econ_out_link($zone[3], 'OSB bilgileri'); ?></div><?php endforeach; ?>
        </div><?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  </section>

  <section class="hmt-econ-section" id="hmt-econ-sanayi" aria-labelledby="hmt-econ-sanayi-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">MADEN · ÇELİK · SERAMİK</span><h2 id="hmt-econ-sanayi-heading">Zonguldak'ın üretim omurgası</h2><p>İlin ekonomik kimliğini belirleyen kurum ve fabrikaları, üretim alanlarıyla birlikte tanıyın.</p></div>
    <div class="hmt-econ-company-grid" aria-label="Zonguldak sanayi kuruluşları">
      <article class="hmt-econ-company hmt-econ-company--photo"><img src="<?php echo esc_url(hmt_econ_editorial_photo(content_url('uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-baglik-kapi.jpg'),'zonguldak','ekonomi-erdemir-kapi')); ?>" loading="lazy" width="2272" height="1350" alt="Karadeniz Ereğli Erdemir fabrika Bağlık Kapı girişi ve tabela fotoğrafı"><div class="hmt-econ-company__inner"><span>ÖZEL ŞİRKET · KARADENİZ EREĞLİ</span><h3>Erdemir</h3><p>Yassı çelik, levha ve kaplamalı sac üreten entegre tesis. Şirketin açıklamasına göre yaklaşık <strong>4 milyon ton ham çelik</strong> ve <strong>5 milyon ton nihai ürün</strong> yıllık kapasitesi bulunuyor.</p><?php echo hmt_econ_out_link('https://www.erdemir.com.tr/kurumsal/kurumsal-alt-sayfa','Erdemir resmî sitesi'); ?><small class="hmt-econ-company__credit">Fotoğraf: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_-_panoramio.jpg" target="_blank" rel="noopener noreferrer">Allen Turner</a> · <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a></small></div></article>
      <article class="hmt-econ-company"><span>KAMU İKTİSADİ TEŞEBBÜSÜ · ZONGULDAK</span><h3>Türkiye Taşkömürü Kurumu (TTK)</h3><p>Taşkömürü havzasındaki üretim ve maden işletmeciliğinin köklü kamu kurumu. TTK, <strong>2025 üretimini 703.861 ton</strong> olarak açıklıyor.</p><?php echo hmt_econ_out_link('https://www.taskomuru.gov.tr/ttk/yillik-uretim/08/','TTK üretim verileri'); ?></article>
      <article class="hmt-econ-company"><span>ÖZEL ŞİRKET · KARADENİZ EREĞLİ</span><h3>Tatmetal Çelik</h3><p>Soğuk haddelenmiş, galvanizli ve boyalı yassı çelik alanında üretim yapıyor. Şirketin kurumsal açıklamasında <strong>1,5 milyon tonu aşan kapasite</strong> belirtiliyor.</p><?php echo hmt_econ_out_link('https://www.tatmetal.com/tr/kurumsal/hakkimizda','Tatmetal resmî sitesi'); ?></article>
      <article class="hmt-econ-company"><span>ÖZEL ŞİRKET · GÖKÇEBEY</span><h3>Çanakçılar / Creavit</h3><p>Gökçebey'deki üretim tesisiyle seramik sağlık gereçleri ve banyo ürünleri alanında faaliyet gösteriyor. Devrek üretim tesisi ve tesis bilgileri firmanın kendi sayfasından incelenebilir.</p><?php echo hmt_econ_out_link('https://www.creavit.com.tr/iletisim/','Creavit resmî sitesi'); ?></article>
    </div>
    <p class="hmt-econ-fineprint">Kapasite gerçekleşen yıllık üretim değildir. Özel şirketler kamu fabrikası gibi tanıtılmamıştır; TTK kamu kuruluşudur.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-story" id="hmt-econ-filyos" aria-labelledby="hmt-econ-filyos-heading">
    <div class="hmt-econ-story__text"><span class="hmt-econ-kicker">KARADENİZ'E AÇILAN KAPI</span><h2 id="hmt-econ-filyos-heading">Filyos: liman, enerji ve lojistik</h2>
    <p>Çaycuma'daki Filyos Limanı 2021'de hizmete alındı. Karadeniz doğal gazının karaya çıkarılması ve enerji tesisleriyle bölgenin lojistik rolü güçleniyor. Limanın her bölümünün ticari yük taşımacılığına açık olduğunu varsaymıyoruz; TPAO kullanım düzeni ve yeni projeler resmî kaynaklardan takip edilmeli.</p>
    <div class="hmt-econ-actions"><?php echo hmt_econ_out_link('https://aygm.uab.gov.tr/projeler/filyos-limani/','Filyos Limanı resmî proje ve görselleri'); ?><?php echo hmt_econ_out_link('https://bakka.gov.tr/bolgemiz/bati-karadeniz/sanayisiyle-bati-karadeniz','Filyos Endüstri Bölgesi bilgisi'); ?></div>
    </div><figure class="hmt-econ-story__media"><img src="<?php echo esc_url(hmt_econ_editorial_photo(content_url('uploads/2026/11/hmt-zonguldak-ekonomi-ttk-liman-gercek-fotograf-scaled.jpg'),'zonguldak','ekonomi-ttk-liman')); ?>" width="2560" height="1700" loading="lazy" alt="Zonguldak eski sanayi limanının gerçek fotoğrafı; Filyos Limanı değildir"><figcaption>Tarihî Zonguldak Limanı (Filyos değil) · <a href="https://commons.wikimedia.org/wiki/File:Zonguldak_harbour_area_7904.jpg" target="_blank" rel="noopener noreferrer">Dosseman</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a></figcaption></figure>
  </section>

  <section class="hmt-econ-section" id="hmt-econ-istihdam" aria-labelledby="hmt-econ-istihdam-heading"><div class="hmt-econ-section-head"><span class="hmt-econ-kicker">HANGİ SEKTÖRLER ÖNE ÇIKIYOR?</span><h2 id="hmt-econ-istihdam-heading">Sanayi istihdamında ağırlık imalatta</h2><p>Sanayi ve Teknoloji Bakanlığı'nın 2021 il sanayi raporunda yer alan 36.160 kayıtlı sanayi çalışanının dağılımı:</p></div>
    <div class="hmt-econ-bars" role="group" aria-label="2021 sanayi çalışanı dağılımı">
      <div><div class="hmt-econ-bar__label"><strong>İmalat</strong><span>24.441 kişi · %67,59</span></div><div class="hmt-econ-bar__track"><i style="width:67.59%"></i></div></div>
      <div><div class="hmt-econ-bar__label"><strong>Madencilik</strong><span>10.129 kişi · %28,01</span></div><div class="hmt-econ-bar__track"><i style="width:28.01%"></i></div></div>
      <div><div class="hmt-econ-bar__label"><strong>Enerji</strong><span>1.590 kişi · %4,40</span></div><div class="hmt-econ-bar__track"><i style="width:4.4%"></i></div></div>
    </div>
    <p class="hmt-econ-fineprint"><strong>2021 sanayi çalışanları</strong> esas alınmıştır; tüm il istihdamının dağılımı değildir.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-section--chambers" id="hmt-econ-kurumlar" aria-labelledby="hmt-econ-kurumlar-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">SANAYİ İÇİN SOMUT ÇALIŞMALAR</span><h2 id="hmt-econ-kurumlar-heading">Ticaret ve sanayi odaları</h2><p>Beş odanın yalnız iletişim bilgilerini değil; yatırım, sanayi alanı ve yerel üretim için takip ettikleri önemli çalışmaları inceleyin.</p></div>
    <?php
    $chambers=array(
      array('Zonguldak Ticaret ve Sanayi Odası','MERKEZ · FİLYOS VADİSİ','Filyos çevresindeki lojistik merkez, serbest bölge, sera OSB ve Girişim Sanayi Sitesi çalışmalarını yatırımcı görüşmeleriyle gündemde tutuyor. Bunlar farklı aşamalardaki projelerdir; hepsi tamamlanmış tesis değildir.','https://www.ztso.org.tr/ztsonun-girisimleriyle-uluslararasi-yatirim-temaslari-bati-karadenize-yayiliyor','https://www.ztso.org.tr/'),
      array('Karadeniz Ereğli Ticaret ve Sanayi Odası','EREĞLİ · DEMİR-ÇELİK','Aydınlar Demir Çelik İhtisas OSB için kuruluş süreci ve yatırımcı ön talebi üzerinde çalışıyor. 2026–2030 stratejik planında imalatın rekabet gücü, ihracat ve lojistik öne çıkıyor.','https://www.ereglitso.org.tr/haber/2240-baskan-arslan-keles-gazeticelerle-bir-araya-geldi','https://www.ereglitso.org.tr/'),
      array('Çaycuma Ticaret ve Sanayi Odası','ÇAYCUMA · SERA VE LOJİSTİK','BAKKA desteğiyle hazırlanan fizibilitenin ardından gelişen 56 hektarlık Sera OSB, bölgenin tarıma dayalı sanayi yatırımlarından biri. Oda, Filyos Vadisi ve yeni yatırım alanlarını da çalışmalarında ele alıyor.','https://www.caycumatso.org.tr/sera-osb','https://www.caycumatso.org.tr/'),
      array('Alaplı Ticaret ve Sanayi Odası','ALAPLI · OSB VE YAT İMALATI','Alaplı OSB’de sanayi yatırımlarının geliştirilmesini destekliyor. Ahşap yat ve tekne imalatı sektörünün ihtiyaçları ile üretim alanlarına ilişkin çalışmalar da oda raporlarında yer alıyor.','https://www.alaplitso.org.tr/','https://www.alaplitso.org.tr/'),
      array('Devrek Ticaret ve Sanayi Odası','DEVREK · SANAYİ SİTESİ','Modern Dönüşüm Sanayi Sitesi için 2026’da yatırımcı bilgilendirme toplantısı düzenledi. Devrek Kireni gibi coğrafi işaretli yerel ürünler de üreticinin markalaşması açısından çalışmalarında yer alıyor.','https://www.devrektso.org.tr/Haberler/tabid/7497/articleType/ArticleView/articleId/81554/Devrek-Modern-Donusum-Sanayi-Sitesinde-Bilgilendirme-Toplantisi-Gerceklestirildi.aspx','https://www.devrektso.org.tr/')
    );
    ?>
    <div class="hmt-econ-chambers" aria-label="Beş ticaret ve sanayi odasının somut projeleri">
      <?php foreach($chambers as $i=>$ch): ?>
      <article class="hmt-econ-chamber"><span class="hmt-econ-chamber__region"><?php echo esc_html($ch[1]); ?></span><h3><?php echo esc_html($ch[0]); ?></h3><p><?php echo esc_html($ch[2]); ?></p><nav class="hmt-econ-chamber__links" aria-label="<?php echo esc_attr($ch[0]); ?> bağlantıları"><?php echo hmt_econ_out_link($ch[3],'Projeyi incele'); ?><?php echo hmt_econ_out_link($ch[4],'Odanın web sitesi','hmt-econ-link hmt-econ-link--outline'); ?></nav></article>
      <?php endforeach; ?>
    </div>
    <div class="hmt-econ-support"><div><span class="hmt-econ-kicker">DOĞRU KURUMA ULAŞIN</span><h3>Yatırım ve iş hayatı için resmî kapılar</h3><p>Destek ve başvurular için ilanı yayımlayan kurumun güncel şartlarını kontrol edin.</p></div><nav aria-label="Yatırım ve iş başvuru kurumları">
      <?php echo hmt_econ_out_link('https://bakka.gov.tr/','BAKKA · Yatırım danışmanlığı'); ?>
      <?php echo hmt_econ_out_link('https://www.kosgeb.gov.tr/','KOSGEB · KOBİ destekleri'); ?>
      <?php echo hmt_econ_out_link('https://www.iskur.gov.tr/','İŞKUR · İş ve meslek eğitimi'); ?>
      <?php echo hmt_econ_out_link('https://osbuk.org/view/osb/osbliste.php','OSBÜK · OSB iletişimleri'); ?>
    </nav></div>
  </section>

  <section class="hmt-econ-section hmt-econ-section--actions" id="hmt-econ-sss" aria-labelledby="hmt-econ-sss-heading"><div class="hmt-econ-section-head"><span class="hmt-econ-kicker">İŞİNİZİ KOLAYLAŞTIRAN BAĞLANTILAR</span><h2 id="hmt-econ-sss-heading">Üretim, iş ve yatırım için nereden başlamalı?</h2><p>Fabrika ve istihdam rakamlarını tekrar etmek yerine, ihtiyacınıza göre doğrudan başvurabileceğiniz resmî kurumları seçin.</p></div><div class="hmt-econ-faq hmt-econ-action-grid">
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">01 · İSTİHDAM</span><h3>İş ilanı veya mesleki eğitim mi arıyorsunuz?</h3><p>Güncel açık iş ilanlarını, işbaşı eğitimlerini ve meslek danışmanlığı hizmetlerini İŞKUR üzerinden takip edin.</p><?php echo hmt_econ_out_link('https://www.iskur.gov.tr/','İŞKUR resmî sitesi'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">02 · GİRİŞİMCİLİK</span><h3>KOBİ kurmak veya işletmenizi büyütmek mi istiyorsunuz?</h3><p>Girişimcilik, kapasite geliştirme ve işletme desteklerinin kapsamını ve güncel başvuru koşullarını KOSGEB'den inceleyin.</p><?php echo hmt_econ_out_link('https://www.kosgeb.gov.tr/','KOSGEB destekleri'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">03 · YATIRIM YERİ</span><h3>OSB'de fabrika yeri araştırıyor musunuz?</h3><p>Tahsis edilebilir parsel ve altyapı bilgisi için ilgili OSB yönetimiyle görüşün; bölge durumunu OSBÜK listesinden kontrol edin.</p><?php echo hmt_econ_out_link('https://osbuk.org/view/osb/osbliste.php','OSB ve iletişim bilgileri'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">04 · BÖLGESEL YATIRIM</span><h3>Filyos çevresinde bir proje mi planlıyorsunuz?</h3><p>Liman, lojistik, üretim ve yatırım olanaklarını BAKKA'nın bölgesel analizleri ve destek programları üzerinden araştırın.</p><?php echo hmt_econ_out_link('https://bakka.gov.tr/','BAKKA yatırım bilgileri'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">05 · DIŞ PAZAR</span><h3>Ürünlerinizi ihracata açmak mı istiyorsunuz?</h3><p>İhracat işlemleri, pazar araştırması ve destek programları için Ticaret Bakanlığı kaynaklarından başlayın; ilgili ticaret odasıyla görüşün.</p><?php echo hmt_econ_out_link('https://www.ticaret.gov.tr/','Ticaret Bakanlığı'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">06 · YEREL MARKA</span><h3>Ürününüz için marka veya coğrafi işaret mi düşünüyorsunuz?</h3><p>Marka, tasarım ve coğrafi işaret başvuru süreçleri için Türk Patent ve Marka Kurumunun kılavuzlarına ulaşın.</p><?php echo hmt_econ_out_link('https://www.turkpatent.gov.tr/','TÜRKPATENT başvuruları'); ?></article>
  </div></section>

</div>
<?php return ob_get_clean();
}
