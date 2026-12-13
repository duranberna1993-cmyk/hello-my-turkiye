(function () {
  'use strict';
  if (location.pathname.replace(/\/+$/, '/') !== '/hmt-test/sehirler/zonguldak/' ||
      new URLSearchParams(location.search).get('hmt_konu') !== 'health') return;

  const base = 'https://hellomyturkiye.com/hmt-test/';
  const city = base + 'sehirler/zonguldak/?hmt_konu=';
  const ism = 'https://zonguldakism.saglik.gov.tr/';
  const urls = {
    mhrs: 'https://www.mhrs.gov.tr/', nabiz: 'https://enabiz.gov.tr/',
    devlet: 'https://www.turkiye.gov.tr/saglik-bakanligi',
    kamu: 'https://zonguldakism.saglik.gov.tr/TR-42468/kamu-hastaneleri.html',
    ozel: 'https://zonguldakism.saglik.gov.tr/TR-42471/ozel-hastaneler.html',
    aile: 'https://zonguldakism.saglik.gov.tr/TR-42469/aile-sagligi-merkezleri.html',
    ozellik: 'https://zonguldakism.saglik.gov.tr/TR-113283/ozellikli-hizmetler.html',
    universite: 'https://hastane.beun.edu.tr/',
    evde: 'https://zonguldakataturkdh.saglik.gov.tr/TR-1492399/evde-saglik-hizmetleri.html',
    sgk: 'https://www.sgk.gov.tr/',
    kayit: base + 'listeleme-ekle/',
    giris: base + 'sign-in-2/'
  };
  const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  const link = (url, label, type = '') => `<a class="hmt-health-btn ${type}" href="${escapeHtml(url)}"${/^https?:/.test(url) && !url.startsWith(base) ? ' target="_blank" rel="noopener noreferrer"' : ''}>${label}<span aria-hidden="true">${/^https?:/.test(url)?' ↗':' →'}</span></a>`;
  const heading = (tag, title, intro, motif='shield') => `<div class="hmt-health-heading hmt-health-heading--${motif}"><span class="hmt-health-heading__tag">${tag}</span><h2>${title}</h2>${intro ? `<p>${intro}</p>` : ''}<span class="hmt-health-heading__ornament" aria-hidden="true"></span></div>`;
  const art = name => `<span class="hmt-health-art hmt-health-art--${name}" aria-hidden="true"></span>`;
  const specialty = [
    ['Kardiyoloji','Kalp ve dolaşım sistemini ilgilendiren değerlendirmeler.'],
    ['İç Hastalıkları','Yetişkinlerde birçok hastalığın ilk uzman değerlendirmesi.'],
    ['Ortopedi','Kemik, eklem ve hareket sistemi yakınmaları.'],
    ['Nöroloji','Sinir sistemi ve nörolojik yakınmaların değerlendirilmesi.'],
    ['Göz Hastalıkları','Görme sağlığı ve göz muayenesi.'],
    ['Kulak Burun Boğaz','İşitme, burun, boğaz ve ilgili muayeneler.'],
    ['Dermatoloji','Cilt, saç ve tırnak hastalıkları.'],
    ['Fizik Tedavi','Hareket işlevi ve rehabilitasyon gereksinimleri.']
  ];
  const topics = [
    ['Hastaneler', 'hospitals', 'Kamu, üniversite ve özel hastane rehberi.', 'hospital'],
    ['Eczaneler', 'pharmacies', 'Eczane seçeneklerine ve nöbet bilgilerine erişim.', 'pill'],
    ['Özel Klinikler', 'private_clinics', 'Özel muayene ve sağlık kuruluşları.', 'shield'],
    ['Diş Sağlığı', 'dentistry', 'Ağız ve diş sağlığı hizmetleri.', 'care'],
    ['Psikoloji', 'psychology', 'Ruh sağlığı ve danışmanlık hizmetleri.', 'heart'],
    ['Medikal', 'medical', 'Tıbbi cihazlar, ortopedi ve bakım malzemeleri.', 'medical-cross'],
    ['Optikler', 'opticians', 'Gözlük ve optik hizmetleri.', 'monitor'],
    ['İşitme Cihazları', 'hearing_aids', 'İşitme ve cihaz uygulama merkezleri.', 'hearing']
  ];
  const districts = {
    'Merkez': {
      preview:'Hastaneler, üniversite sağlık hizmetleri ve aile hekimliği seçenekleri.',
      text:'Merkezde kamu hastaneleri, Zonguldak Atatürk Devlet Hastanesi, aile sağlığı merkezleri ve diğer kurumlar için seçenekler bulunur. Poliklinik randevusu arıyorsanız önce MHRS kaydını, üniversite hastanesine başvuracaksanız kurumun kendi yönlendirmesini kontrol edin.',
      destination:'Zonguldak Merkez, Zonguldak, Türkiye',badge:'KAMU VE ÜNİVERSİTE SAĞLIĞI'
    },
    'Karadeniz Ereğli': {
      preview:'Devlet hastanesi, diş sağlığı birimleri ve özel sağlık seçenekleri.',
      text:'Karadeniz Ereğli’de devlet hastanesi ve ağız-diş sağlığı hizmetlerine ek olarak özel hastane seçenekleri de bulunur. Aradığınız branşın güncel hizmetini, randevu yöntemini ve muayene yerini seçtiğiniz kurumdan doğrulayın.',
      destination:'Karadeniz Ereğli Merkez, Zonguldak, Türkiye',badge:'HASTANE VE DİŞ SAĞLIĞI'
    },
    'Çaycuma': {
      preview:'İlçe hastanesi, aile sağlığı ve poliklinik başvuru yolları.',
      text:'Çaycuma’da sağlık ihtiyacınıza göre devlet hastanesi ile aile sağlığı merkezlerini ayrı ayrı değerlendirin. İlçe dışına sevk veya ileri tetkik gerektiğinde ilgili sağlık profesyonelinin yönlendirmesini izleyin; yolculuk öncesi randevunuzu kontrol edin.',
      destination:'Çaycuma Merkez, Zonguldak, Türkiye',badge:'İLÇE HASTANESİ'
    },
    'Alaplı': {
      preview:'İlçe devlet hastanesi ve birinci basamak sağlık hizmetleri.',
      text:'Alaplı’da aile hekimiyle takip edilen işlemler ile hastane polikliniği gerektiren başvuruları ayırın. Uzman muayenesi ve tetkik hizmeti için mevcut branş ve randevu imkânını resmî sistemden denetleyin.',
      destination:'Alaplı Merkez, Zonguldak, Türkiye',badge:'İLÇE SAĞLIK HİZMETLERİ'
    },
    'Devrek': {
      preview:'Hastane başvuruları, aile hekimliği ve takip işlemleri.',
      text:'Devrek’te planlı poliklinik muayeneleri için ilçe hastanesinin güncel randevu seçeneklerine bakın. Aile hekimliği, ilaç takibi ve sağlık raporuna ilişkin ilk başvuruların farklı süreçleri olabileceğini göz önünde bulundurun.',
      destination:'Devrek Merkez, Zonguldak, Türkiye',badge:'MUAYENE VE TAKİP'
    },
    'Gökçebey': {
      preview:'İlçe devlet hastanesi ve aile sağlığı merkezi seçenekleri.',
      text:'Gökçebey’de ilçe devlet hastanesi ve aile sağlığı birimlerinin hizmetlerini karşılaştırın. Özellikle başka ilçede uzman muayenesi planlıyorsanız önce randevu, ulaşım ve gerekli belgeleri kontrol edin.',
      destination:'Gökçebey Merkez, Zonguldak, Türkiye',badge:'YEREL SAĞLIK ERİŞİMİ'
    },
    'Kilimli': {
      preview:'Aile sağlığı ve merkez hastanelerine erişim için başlangıç.',
      text:'Kilimli’de aile hekimliği ve birinci basamak sağlık hizmetlerinden başlayabilirsiniz. Uzman poliklinik ya da tetkik için Zonguldak merkezdeki hastaneleri değerlendirirken hekim yönlendirmesini ve MHRS kayıtlarını esas alın.',
      destination:'Kilimli Merkez, Zonguldak, Türkiye',badge:'AİLE SAĞLIĞI'
    },
    'Kozlu': {
      preview:'Üniversite hastanesine ve çevre sağlık kuruluşlarına ulaşım.',
      text:'Kozlu, Zonguldak Bülent Ecevit Üniversitesi Hastanesine ulaşım açısından önemli bir ilçedir. Üniversite hastanesine başvuru ve gerekli belgeler için kurumun resmî sayfasını, diğer sağlık ihtiyaçları için aile sağlığı ve ilgili hastane seçeneklerini kontrol edin.',
      destination:'Kozlu Merkez, Zonguldak, Türkiye',badge:'ÜNİVERSİTE HASTANESİ'
    }
  };
  function medicalSection() {
    return `
      <section class="hmt-health-section hmt-health-start" id="hmt-health-start">
        ${heading('SAĞLIKTA İLK ADIM', 'Hangi sağlık hizmetine ihtiyacınız var?', 'Zonguldak’ta doğru birime ulaşmak için sağlık ihtiyacınızın türünü belirleyin. Rutin takip, uzman muayenesi, acil yardım ve özel sağlık hizmetleri farklı başvuru süreçleri gerektirir.', 'heart')}
        <div class="hmt-health-routing">
          <a class="hmt-health-route hmt-health-route--family" href="#hmt-health-family">${art('family')}<span>01 · GÜNLÜK TAKİP</span><h3>Aile Hekimliği</h3><p>Rutin kontroller, koruyucu hizmetler ve kayıtlı olduğunuz birime ulaşma yolları.</p><strong>Nasıl Başvurulur? ↗</strong></a>
          <a class="hmt-health-route hmt-health-route--hospital" href="#hmt-health-hospitals">${art('hospital')}<span>02 · MUAYENE</span><h3>Hastane & Poliklinik</h3><p>Uzmanlık alanı, kurum ve randevu seçimini doğru sırayla planlayın.</p><strong>Hastaneleri İncele ↗</strong></a>
          <a class="hmt-health-route hmt-health-route--emergency" href="#hmt-health-emergency">${art('pulse')}<span>03 · ACİL DURUM</span><h3>112 Acil Yardım</h3><p>Hayati tehlike oluşturan durumlarda acil yardım hattı ve başvuru bilgileri.</p><strong>Acil Bilgileri Gör ↗</strong></a>
          <a class="hmt-health-route hmt-health-route--private" href="#hmt-health-private">${art('shield')}<span>04 · SEÇENEKLER</span><h3>Özel Sağlık Kuruluşları</h3><p>Özel hastaneleri, ilgili branşları ve hizmet koşullarını kurumdan doğrulayın.</p><strong>Kuruluşları Keşfet ↗</strong></a>
        </div>
      </section>
      <section class="hmt-health-section hmt-health-hospitals" id="hmt-health-hospitals">
        ${heading('ZONGULDAK’TA HASTANELER','Kamu, üniversite ve özel hastaneleri tanıyın','İlçe, ihtiyaç duyulan branş ve randevu yöntemine göre hastane seçmek zaman kazandırır. Kurumların güncel hizmet ve adres bilgilerini resmî kanallarından inceleyin.','hospital')}
        <div class="hmt-health-hospital-grid">
          <article class="hmt-health-hospital hmt-health-hospital--state">${art('hospital')}<span class="hmt-health-hospital__tag">KAMU HASTANELERİ</span><h3>Devlet hastaneleri</h3><p>Atatürk, Karadeniz Ereğli, Çaycuma, Devrek, Alaplı ve Gökçebey gibi kamu kurumlarının listesine ulaşın. Branş ve poliklinik hizmetlerini hastaneden teyit edin.</p>${link(urls.kamu,'Kamu Hastanelerini Gör')}</article>
          <article class="hmt-health-hospital hmt-health-hospital--university">${art('pulse')}<span class="hmt-health-hospital__tag">ÜNİVERSİTE HASTANESİ</span><h3>Bülent Ecevit Üniversitesi Hastanesi</h3><p>Kozlu’daki üniversite hastanesinin poliklinikleri, başvuru yöntemleri, iletişim ve yerleşke bilgileri için kurumun kendi sayfasından ilerleyin.</p>${link(urls.universite,'Üniversite Hastanesine Git')}</article>
          <article class="hmt-health-hospital hmt-health-hospital--private" id="hmt-health-private">${art('shield')}<span class="hmt-health-hospital__tag">ÖZEL HASTANELER</span><h3>Özel sağlık kuruluşları</h3><p>Özel hastaneleri değerlendirirken branş, doktor, SGK anlaşması, olası ilave ücret ve randevu yöntemini doğrudan kurumdan öğrenin.</p>${link(urls.ozel,'Özel Hastaneleri İncele')}</article>
        </div>
      </section>
      <section class="hmt-health-feature hmt-health-feature--first" aria-label="Zonguldak sağlık kuruluşları tanıtım seçkisi">
        <div class="hmt-health-feature__head"><span>HELLO MY TÜRKİYE · SAĞLIK KURULUŞLARI</span><h2>Şehirdeki sağlık kuruluşlarını keşfedin</h2><p>Özel sağlık hizmetlerini araştırırken kuruluşların konumunu, ilgili branşı ve başvuru koşullarını karşılaştırın.</p></div>
        <div class="hmt-health-feature__grid">
          <article class="hmt-health-business"><div class="hmt-health-business__media"><img loading="lazy" src="${base}wp-content/uploads/2026/11/zng-050-level-hospital-resepsiyon.jpg" alt="Özel Zonguldak Level Hastanesi resepsiyon alanı"><span class="hmt-health-business__badge">MERKEZ · ÖZEL HASTANE</span></div><div class="hmt-health-business__body">${art('hospital')}<h3>Özel Zonguldak Level Hastanesi</h3><p>Merkezdeki özel hastane seçeneklerinden biri. Branş ve randevu bilgilerini resmî kurum kayıtları üzerinden kontrol edin.</p>${link(urls.ozel,'Kurum Bilgilerini Gör')}</div></article>
          <article class="hmt-health-business"><div class="hmt-health-business__media"><img loading="lazy" src="${base}wp-content/uploads/2026/11/zng-052-anadolu-hastanesi.jpg" alt="Özel Ereğli Anadolu Hastanesi görseli"><span class="hmt-health-business__badge">EREĞLİ · ÖZEL HASTANE</span></div><div class="hmt-health-business__body">${art('heart')}<h3>Özel Ereğli Anadolu Hastanesi</h3><p>Karadeniz Ereğli’deki özel hastane alternatiflerinden biri. Sunulan uzmanlık ve kabul koşullarını teyit ederek ilerleyin.</p>${link(urls.ozel,'Kurum Bilgilerini Gör')}</div></article>
          <article class="hmt-health-business"><div class="hmt-health-business__media hmt-health-business__media--symbol">${art('pulse')}<span class="hmt-health-business__badge">EREĞLİ · ÖZEL HASTANE</span></div><div class="hmt-health-business__body">${art('shield')}<h3>Özel Ereğli Echomar Hastanesi</h3><p>Karadeniz Ereğli’deki özel hastane seçenekleri arasındadır. Güncel muayene, branş ve iletişim bilgilerini kontrol edin.</p>${link(urls.ozel,'Kurum Bilgilerini Gör')}</div></article>
        </div>
      </section>
      <section class="hmt-health-section hmt-health-family" id="hmt-health-family">
        ${heading('AİLE HEKİMLİĞİ','Aile sağlığı merkezleri: İlk başvuru noktanız','Rutin sağlık takiplerinin ve koruyucu hizmetlerin önemli bir bölümü aile sağlığı merkezlerinden başlar. Kayıtlı olduğunuz aile hekimini ve adres bilgisini öğrenerek doğru birime başvurun.','family')}
        <div class="hmt-health-split"><div class="hmt-health-split__main">${art('family')}<h3>Aile hekiminizle hangi işlemleri planlayabilirsiniz?</h3><p>Yaşa ve duruma uygun koruyucu hizmetler, aşılama takipleri, düzenli kontroller ve sağlık danışmanlığı gibi işlemler için kendi aile sağlığı biriminizin sunduğu hizmetleri öğrenin.</p><p>Rapor türleri ve özel muayene ihtiyaçları farklı başvuru süreçleri gerektirebilir; yalnızca kurumun verebildiği hizmetler için başvuru yapın.</p>${link(urls.aile,'Aile Sağlığı Merkezlerini Gör')}</div><aside class="hmt-health-split__aside"><span>YOLA ÇIKMADAN ÖNCE</span><h3>Üç bilgiyi kontrol edin</h3><ul><li>Kayıtlı olduğunuz aile hekimliği birimi</li><li>Adres ve çalışma saatleri</li><li>Gereken belge veya randevu koşulu</li></ul>${link(urls.devlet,'e-Devlet Hizmetleri')}</aside></div>
      </section>
      <section class="hmt-health-section hmt-health-specialties" id="hmt-health-specialties">
        ${heading('UZMANLIK ALANLARI','Aradığınız polikliniği doğru branşta bulun','Hastane seçmeden önce hangi uzmanlık alanının ihtiyacınızla ilişkili olduğunu öğrenin. Bu kısa tanıtımlar tanı koymak için değil, randevu ekranındaki branş isimlerini anlamanız içindir.','pulse')}
        <div class="hmt-health-specialty-grid">${specialty.map((s,i)=>`<article class="hmt-health-specialty"><span>${String(i+1).padStart(2,'0')}</span><h3>${s[0]}</h3><p>${s[1]}</p></article>`).join('')}</div>
        <div class="hmt-health-inline-cta">${art('file')}<p><strong>Poliklinik randevusu:</strong> Kurum ve branş seçimi için MHRS ekranını kullanın. İlgili uzmanlık alanı her hastanede bulunmayabilir.</p>${link(urls.mhrs,'MHRS’de Randevu Ara')}</div>
      </section>
      <section class="hmt-health-section hmt-health-family-life" id="hmt-health-mother-child">
        ${heading('AİLE VE YAŞAM','Kadın sağlığı, gebelik ve çocuk takipleri','Yaşamın farklı dönemlerinde ihtiyaç duyulan hizmetleri anlaşılır biçimde ayırın. Muayene, gebelik takibi, çocuk sağlığı ve aşılama işlemleri için doğru kurum ve randevu yolunu öğrenin.','family')}
        <div class="hmt-health-paired">
          <article class="hmt-health-paired__card hmt-health-paired__card--mother">${art('heart')}<span>KADIN SAĞLIĞI VE GEBELİK</span><h3>Gebelikten doğum sonrasına uzanan takip</h3><p>Kadın hastalıkları muayenesi, gebelik kontrolleri, doğum hizmetleri ve doğum sonrası izlem birbirinden farklı süreçlerdir. Başvuracağınız kuruluşun ilgili birimini ve varsa randevu yöntemini kontrol edin.</p>${link(urls.mhrs,'Kadın Sağlığı Randevusu')}</article>
          <article class="hmt-health-paired__card hmt-health-paired__card--child">${art('family')}<span>ÇOCUK SAĞLIĞI VE AŞILAR</span><h3>Bebeklikten ergenliğe sağlık takibi</h3><p>Büyüme-gelişme izlemeleri, çocuk sağlığı muayeneleri ve ulusal aşı programları yaşa göre değişir. Kayıtlı aile hekiminiz ve çocuk sağlığı birimleri güncel başvuru konusunda yardımcı olur.</p>${link(urls.aile,'Aile Sağlığı Bilgileri')}</article>
        </div>
      </section>
      <section class="hmt-health-section hmt-health-complex" id="hmt-health-special-services">
        ${heading('ÖZELLİKLİ HİZMETLER','Özel donanım gerektiren sağlık hizmetleri','Diyaliz, onkoloji, palyatif bakım ve diğer özellikli hizmetler her sağlık kuruluşunda sunulmaz. İlgili birimlerin hangi kurumlarda bulunduğunu resmî tesis listesinden kontrol edin.','shield')}
        <div class="hmt-health-mini-grid"><article>${art('pulse')}<h3>Diyaliz hizmetleri</h3><p>Hizmet veren merkezin koşulları, seans düzeni ve yönlendirmeler kişisel tedavi planına göre belirlenir.</p></article><article>${art('heart')}<h3>Onkoloji birimleri</h3><p>Tanı, tedavi ve takip aşamaları için uzman hekim ve gerekli donanım bulunan kuruma yönelin.</p></article><article>${art('homecare')}<h3>Palyatif bakım</h3><p>İleri bakım gereksinimleri ve hasta yakınlarına yönelik destek için uygun birimin kapsamını öğrenin.</p></article></div>
        <div class="hmt-health-center-link">${link(urls.ozellik,'Özellikli Sağlık Hizmetlerini Gör')}</div>
      </section>
      <section class="hmt-health-section hmt-health-home" id="hmt-health-homecare">
        ${heading('EVDE SAĞLIK VE ERİŞİM','Evde sağlık, yaşlı ve engelli bireylere destek','Sağlık kuruluşuna gitmekte zorlanan bireyler için evde sağlık hizmeti, uygunluk değerlendirmesine bağlıdır. Evde sağlık ile sürekli özel bakım hizmetlerinin birbirinden farklı olduğunu bilerek başvurun.','homecare')}
        <div class="hmt-health-home-layout"><div><h3>Evde Sağlık İletişim Merkezi</h3><p>Evde sağlık talebinde hangi birimin yardımcı olacağını ve başvuru koşullarını öğrenmek için ulusal iletişim hattını kullanabilirsiniz. Değerlendirme ve hizmetin kapsamı ilgili sağlık birimince belirlenir.</p><div class="hmt-health-home__phone"><strong>444 38 33</strong><span>Evde Sağlık Hizmetleri İletişim Merkezi</span></div><div class="hmt-health-home__actions">${link('tel:4443833','Evde Sağlık Hattını Ara')}${link(urls.evde,'Başvuru Bilgilerini İncele','hmt-health-btn--secondary')}</div></div><aside>${art('family')}<h3>Bakım verenler için hazırlık</h3><p>Hastanın mevcut raporları, takip eden sağlık kuruluşu, adres bilgisi ve başvuru amacı önceden hazırlanabilir. Tıbbi cihaz ve evde bakım ekipmanları için ilgili uzmanların önerilerini izleyin.</p></aside></div>
      </section>
      <section class="hmt-health-section hmt-health-labs" id="hmt-health-labs">
        ${heading('TETKİK VE BELGELER','Tahliller, görüntüleme ve sağlık raporları','Farklı tetkiklerin hazırlık koşulları ve sonuç süreçleri farklı olabilir. Randevu, işlem yeri, sonuç görüntüleme ve rapor başvurularını birbirinden ayırın.','file')}
        <div class="hmt-health-mini-grid"><article>${art('monitor')}<h3>Kan ve laboratuvar tetkikleri</h3><p>Numune öncesi açlık, ilaç kullanımı veya özel hazırlık gerekip gerekmediğini ilgili sağlık kuruluşundan öğrenin.</p></article><article>${art('pulse')}<h3>MR, BT ve ultrason</h3><p>Görüntüleme için randevu koşulları, yer bilgisi ve varsa ön hazırlık talimatları kuruma göre değişebilir.</p></article><article>${art('file')}<h3>Sağlık kurulu ve raporlar</h3><p>Ehliyet, iş, spor ve engellilik raporlarının gereklilikleri farklıdır. Başvuru öncesi istenen belgeleri öğrenin.</p></article></div>
      </section>
      <section class="hmt-health-section hmt-health-digital" id="hmt-health-digital">
        ${heading('DİJİTAL SAĞLIK İŞLEMLERİ','Resmî sistemlere doğrudan ulaşın','Randevu, tahlil sonuçları, raporlar ve kurum bilgileri için doğru dijital kanalı kullanın. Bu sayfa şifre ya da kişisel sağlık verisi istemez; sizi ilgili resmî hizmete yönlendirir.','monitor')}
        <div class="hmt-health-digital-grid">
          <article>${art('file')}<span>RANDEVU</span><h3>MHRS</h3><p>Uygun hastane ve branş randevularını arayın, mevcut randevularınızı yönetin.</p>${link(urls.mhrs,'MHRS’ye Git')}</article>
          <article>${art('heart')}<span>SAĞLIK KAYITLARI</span><h3>e-Nabız</h3><p>Mevcutsa tahlil, görüntüleme, reçete ve sağlık raporlarınıza kişisel hesabınızdan ulaşın.</p>${link(urls.nabiz,'e-Nabız’a Git')}</article>
          <article>${art('shield')}<span>KAMU İŞLEMLERİ</span><h3>e-Devlet</h3><p>Aile hekimi bilgileri ve Sağlık Bakanlığının elektronik hizmetlerine erişin.</p>${link(urls.devlet,'e-Devlet’e Git')}</article>
          <article>${art('hospital')}<span>ZONGULDAK</span><h3>İl Sağlık Müdürlüğü</h3><p>Sağlık tesisleri, aile sağlığı merkezleri ve kurumsal duyuruları inceleyin.</p>${link(ism,'İl Sağlık Müdürlüğü')}</article>
        </div>
      </section>
      <section class="hmt-health-section hmt-health-emergency" id="hmt-health-emergency">
        ${heading('ACİL DURUM VE RANDEVU','Hangi durumda hangi numarayı aramalısınız?','Acil yardım hattı ile hastane randevu hattının görevleri farklıdır. Doğru numarayı seçmek için aşağıdaki açıklamaları dikkate alın.','pulse')}
        <div class="hmt-health-hotline-grid"><article class="hmt-health-hotline hmt-health-hotline--emergency">${art('pulse')}<span>ACİL YARDIM</span><h3>112</h3><p>Hayati tehlike ve acil yardım gereken durumlarda 112 Acil Çağrı Merkezi aranır. Bu hat hastane randevusu veya işletme danışması için kullanılmaz.</p>${link('tel:112','112’yi Ara')}</article><article class="hmt-health-hotline hmt-health-hotline--appointment">${art('file')}<span>HASTANE RANDEVUSU</span><h3>182</h3><p>Alo 182, MHRS hastane randevuları içindir. Acil çağrı hattı değildir; hayati tehlike durumunda 112’yi arayın.</p>${link('tel:182','182’yi Ara')}</article></div>
      </section>
      <section class="hmt-health-section hmt-health-prevent" id="hmt-health-prevention">
        ${heading('KORUYUCU SAĞLIK','Günlük yaşamda sağlığı destekleyen alışkanlıklar','Koruyucu sağlık hizmetleri ve günlük alışkanlıklar, uzun vadeli sağlık takibinin parçalarıdır. Yaşınıza ve durumunuza uygun tarama ya da takip için sağlık profesyonellerinin önerilerini esas alın.','heart')}
        <div class="hmt-health-prevent-grid"><article>${art('family')}<h3>Düzenli kontrol</h3><p>Rutin sağlık değerlendirmesi ve uygun taramalar için aile hekiminizle iletişim kurun.</p></article><article>${art('pulse')}<h3>Hareket ve yaşam</h3><p>Hareket, uyku ve beslenme alışkanlıkları için kişisel sağlık durumunuza uygun bir plan izleyin.</p></article><article>${art('shield')}<h3>Aşılama ve korunma</h3><p>Güncel ulusal aşı takvimini ve gerekli koruyucu hizmetleri kayıtlı sağlık biriminizle görüşün.</p></article><article>${art('heart')}<h3>Sağlık danışmanlığı</h3><p>Tütün kullanımını bırakma desteği ve diğer yaşam alışkanlıkları için resmî sağlık hizmetlerini araştırın.</p></article></div>
      </section>
      <section class="hmt-health-section hmt-health-rights" id="hmt-health-rights">
        ${heading('HASTA HAKLARI VE SGK','Sağlık hizmeti alırken bilmeniz gerekenler','Kamu ve özel kuruluşlarda başvuru, ücret, rapor, sevk ve geri ödeme koşulları farklı olabilir. Hasta haklarıyla ilgili resmî başvuru kanallarını öğrenerek işleminizi güvenle planlayın.','shield')}
        <div class="hmt-health-rights__layout"><article><h3>Hasta hakları ve başvuru kanalları</h3><p>Sağlık kuruluşlarının hasta hakları birimleri, hizmetle ilgili bilgi ve başvurular için ilk kurumsal kanallardandır. Yasal haklar ve başvuru süreçleri için Sağlık Bakanlığı sistemlerini inceleyin.</p>${link(urls.devlet,'Resmî Başvuru Hizmetleri')}</article><article><h3>SGK, rapor ve ilave ücretler</h3><p>Genel sağlık sigortası, anlaşmalı kuruluşlar, sağlık raporları ve özel hastanelerdeki ilave ücret koşulları hizmet türüne göre değişir. Kesin tutarı kurumdan ve SGK’dan öğrenin.</p>${link(urls.sgk,'SGK Hizmetlerini İncele')}</article></div>
      </section>
    `;
  }
  function relatedBlock() {
    return `<section class="hmt-health-section hmt-health-related" id="hmt-health-related">
      ${heading('İLGİLİ SAĞLIK REHBERLERİ','İhtiyacınıza uygun sağlık rehberine geçin','Zonguldak sağlık alanındaki diğer konu sayfalarını yeniden okumadan, aradığınız hizmete ait ayrıntılı rehbere geçin.','shield')}
      <div class="hmt-health-related-grid">${topics.map((t,i)=>`<a class="hmt-health-related-card" href="${city+t[1]}">${art(t[3])}<span class="hmt-health-related-card__index">${String(i+1).padStart(2,'0')}</span><h3>${t[0]}</h3><p>${t[2]}</p><span class="hmt-health-related-card__action">Rehberi Aç ↗</span></a>`).join('')}</div>
    </section>`;
  }
  function faqBlock() {
    const questions = [
      ['Zonguldak’ta hastane randevusunu nasıl alabilirim?','MHRS’nin internet sitesi üzerinden il, hastane ve branş seçerek uygun randevu arayabilirsiniz. Alo 182 de randevu hattıdır. Üniversite hastanelerinin randevu yöntemleri için kurum sayfasını kontrol edin.'],
      ['Kayıtlı aile hekimimi nereden öğrenebilirim?','e-Devlet üzerinden aile hekimi bilgisi sorgulama hizmetini kullanabilirsiniz. Aile sağlığı merkezinin güncel adresini İl Sağlık Müdürlüğünden doğrulayın.'],
      ['Acil durumda 182’yi arayabilir miyim?','Hayır. 182 randevu hattıdır. Hayati tehlike ve acil yardım gereken durumlarda 112 Acil Çağrı Merkezi aranır.'],
      ['Tahlil ve görüntüleme sonuçlarımı nerede görebilirim?','Kayıtlı sonuçlar uygun olması hâlinde e-Nabız hesabınızda görüntülenebilir. Bazı işlemler için ilgili hastanenin sonuç veya bilgilendirme kanalını kullanmanız gerekebilir.'],
      ['Evde sağlık hizmetine nasıl başvurulur?','Evde Sağlık İletişim Merkezi 444 38 33 üzerinden başvuru yollarını öğrenebilirsiniz. Hizmetin uygunluğu ve kapsamı ilgili sağlık birimi tarafından değerlendirilir.'],
      ['Sağlık kurulu raporu için hangi kuruma başvurulur?','İstenen raporun türüne göre yetkili sağlık kuruluşu ve belgeler değişir. Başvurudan önce ilgili hastanenin sağlık kurulu biriminden güncel koşulları öğrenin.'],
      ['Özel hastanede SGK geçerli midir?','Anlaşma, kapsam ve ilave ücretler kuruma ve hizmete göre değişebilir. Ödeme öncesi ilgili hastaneden yazılı bilgi alın ve SGK’nın güncel koşullarını inceleyin.'],
      ['Başka ilçedeki hastaneye gitmem gerekir mi?','Aradığınız branş ve hizmet kendi ilçenizde bulunmuyorsa diğer ilçelerdeki uygun kuruluşları değerlendirebilirsiniz. Ancak sevk ve tıbbi yönlendirme gerektiren konularda hekiminizin değerlendirmesini esas alın.'],
      ['Nöbetçi eczaneleri nereden öğrenebilirim?','Nöbetçi eczane listeleri değişebilir. Eczaneler rehberindeki güncel resmî sorgulama bağlantısını kullanın; eski bir ekran görüntüsüne güvenmeyin.'],
      ['Zonguldak’ta özel hastaneler hangileridir?','İl Sağlık Müdürlüğünün güncel listesinde Level, Ereğli Anadolu ve Echomar gibi özel hastane kayıtları bulunur. Adres, birim ve hizmetlerin güncelliğini kurumdan teyit edin.']
    ];
    return `<section class="hmt-health-section hmt-health-faq" id="hmt-health-faq">${heading('SIK SORULANLAR','Zonguldak sağlığı hakkında merak edilenler','Randevu, sağlık kayıtları, aile hekimi, SGK ve acil yardım gibi işlemler hakkında kısa ve yararlı cevaplar.','file')}<div class="hmt-health-faq-grid">${questions.map((q,i)=>`<details class="hmt-health-faq-card"><summary><span>${String(i+1).padStart(2,'0')}</span><strong>${q[0]}</strong><i aria-hidden="true">+</i></summary><p>${q[1]}</p></details>`).join('')}</div></section>`;
  }
  function endBlock(){
    return `<section class="hmt-health-register" aria-label="Sağlık işletmeleri kayıt başvurusu"><div>${art('shield')}<span>ZONGULDAK · SAĞLIK İŞLETMELERİ</span><h2>İşletmeniz sağlık rehberinde yerini alsın</h2><p>Sağlık alanındaki işletmenizi ücretsiz ekleyin veya mevcut işletme kaydınızı geliştirin. Yayın ve sahiplenme işlemleri site yönetiminin kontrolündedir.</p></div><div class="hmt-health-register__buttons">${link(urls.kayit,'İşletmeni Ücretsiz Ekle')}${link(urls.giris,'İşletme Girişi','hmt-health-btn--outline')}</div></section>`;
  }
  function bottomBanner(){
    return `<section class="hmt-health-feature hmt-health-feature--bottom" aria-label="Zonguldak sağlık rehberleri ve işlemler"><div class="hmt-health-feature__head"><span>HELLO MY TÜRKİYE · SAĞLIK REHBERİ</span><h2>Sağlık hizmetlerine giden doğru bağlantılar</h2><p>İhtiyacınıza göre uygun rehbere geçin, resmî kurumu bulun ve konumunu kontrol edin.</p></div><div class="hmt-health-feature__grid"><article class="hmt-health-business"><div class="hmt-health-business__media hmt-health-business__media--symbol">${art('hospital')}<span class="hmt-health-business__badge">KAMU HASTANELERİ</span></div><div class="hmt-health-business__body">${art('hospital')}<h3>Hastaneler & Poliklinikler</h3><p>Devlet hastanesi, üniversite hastanesi ve özel kurum türleri arasında aradığınız hizmete göre seçim yapın.</p>${link(city+'hospitals','Hastane Rehberi')}</div></article><article class="hmt-health-business"><div class="hmt-health-business__media hmt-health-business__media--symbol hmt-health-business__media--family">${art('family')}<span class="hmt-health-business__badge">AİLE SAĞLIĞI</span></div><div class="hmt-health-business__body">${art('family')}<h3>Aile Hekimi & Koruyucu Hizmetler</h3><p>Kaydınızın bulunduğu aile hekimliği birimini ve ilçelerdeki aile sağlığı merkezlerini inceleyin.</p>${link(urls.aile,'Aile Sağlığı Merkezleri')}</div></article><article class="hmt-health-business"><div class="hmt-health-business__media hmt-health-business__media--symbol hmt-health-business__media--digital">${art('file')}<span class="hmt-health-business__badge">DİJİTAL HİZMETLER</span></div><div class="hmt-health-business__body">${art('shield')}<h3>Randevu & Sağlık Kayıtları</h3><p>MHRS, e-Nabız ve diğer resmî platformlarla randevunuzu ve belgelerinizi güvenli şekilde yönetin.</p>${link(urls.mhrs,'MHRS Randevu')}</div></article></div></section>`;
  }
  function districtRewrite(){
    const section=document.getElementById('hmtip-district-guide'); if(!section)return;
    section.classList.add('hmt-health-districts');
    const title=section.querySelector('#hmt-district-title');
    if(title){title.classList.remove('hmt-ds-motif');title.removeAttribute('style');title.removeAttribute('data-hmt-ds-motif');title.textContent='Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri';}
    const intro=section.querySelector(':scope > p'); if(intro)intro.textContent='Her ilçede hastane, aile sağlığı ve muayene seçenekleri farklıdır. İlçe kartlarını açarak başvuru yolunu, resmi sağlık birimlerini ve merkeze ulaşım bağlantısını inceleyin.';
    for(const card of section.querySelectorAll('details.hmtmotion__district-card')){
      const name=card.querySelector('summary h3')?.textContent?.trim();
      const entry=districts[name];if(!entry)continue;
      card.classList.add('hmt-health-district');
      const sum=card.querySelector('summary');const sp=sum.querySelector('p'); if(sp){sp.innerHTML=`<span class="hmt-health-district-preview">${entry.preview}</span>`;}
      else sum.insertAdjacentHTML('beforeend',`<p><span class="hmt-health-district-preview">${entry.preview}</span></p>`);
      sum.insertAdjacentHTML('afterbegin', `<span class="hmt-health-district__emblem" aria-hidden="true"></span>`);
      const body=card.querySelector('.hmtmotion__district-body');
      if(body){const map='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(entry.destination);body.innerHTML=`<span class="hmt-health-district__badge">${entry.badge}</span><p>${entry.text}</p><div class="hmt-health-district__links">${link(map,'İlçe Merkezine Yol Tarifi')}${link(urls.aile,'Aile Sağlığı Merkezleri','hmt-health-btn--secondary')}${link(urls.mhrs,'MHRS Randevu','hmt-health-btn--secondary')}</div>`;}
    }
  }
  function boot(){
    if(!document.body.classList.contains('page-id-6984'))return;
    const topic=document.getElementById('hmtip-topic-guide'), hero=document.querySelector('.hmtip__hero');
    if(!topic || !hero ||document.body.classList.contains('hmt-health-premium'))return;
    document.body.classList.add('hmt-health-premium');
    hero.classList.add('hmt-health-hero');
    const img=hero.querySelector('img');
    if(img){img.src=base+'wp-content/uploads/2026/11/hmt-zonguldak-medikal-hero.jpg';img.alt='Hastane ortamında kullanılan tıbbi cihazlar ve sağlık ekipmanları';}
    const cover=hero.querySelector('.hmtmotion__covertext');
    if(cover){cover.innerHTML=`<span class="hmt-health-hero__eyebrow">ZONGULDAK · SAĞLIK & YAŞAM</span><h2>Zonguldak Sağlık Rehberi</h2><p>Hastanelerden aile hekimliğine, randevu ve tahlil işlemlerinden acil yardım hizmetlerine kadar Zonguldak’ta sağlık hizmetlerine ulaşmanın yollarını keşfedin.</p><span class="hmt-health-hero__stats">8 ilçe <b>·</b> Sağlık kurumları <b>·</b> 8 özel rehber</span><nav class="hmt-health-hero__actions" aria-label="Sağlık hizmetlerine hızlı erişim"><a href="#hmt-health-hospitals">Hastaneleri Keşfet</a><a href="${urls.mhrs}" target="_blank" rel="noopener noreferrer">MHRS Randevu ↗</a><a href="tel:112">112 Acil Yardım</a></nav>`;}
    // Keep original shared district component in its native location, but place
    // related healthcare topics, FAQs and compact registration AFTER the district guide.
    topic.innerHTML=medicalSection();
    districtRewrite();
    const districtSection=document.getElementById('hmtip-district-guide');
    if(districtSection) districtSection.insertAdjacentHTML('afterend',relatedBlock()+faqBlock()+endBlock());
    else topic.insertAdjacentHTML('beforeend',relatedBlock()+faqBlock()+endBlock());
    const more=document.getElementById('hmtmotion-more-guides');
    if(more)more.insertAdjacentHTML('afterend',bottomBanner());
    if(more){const heading=more.querySelector('.hmtmotion__discover-intro p');if(heading)heading.textContent='Sağlık rehberinden çıkıp Zonguldak’ın diğer konularını keşfetmek için 21 konu bağlantısını kullanın.';}
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot,{once:true});else boot();
})();
