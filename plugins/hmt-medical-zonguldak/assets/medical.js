(function () {
  'use strict';
  if (window.location.pathname.replace(/\/+$/, '/') !== '/hmt-test/sehirler/zonguldak/' ||
      new URLSearchParams(window.location.search).get('hmt_konu') !== 'medical') { return; }

  const site = 'https://hellomyturkiye.com/hmt-test/';
  const topics = site + 'sehirler/zonguldak/?hmt_konu=';
  const districts = {
    'Merkez': {
      preview: 'Merkez çarşısı ve kayıtlı firmalardan başlayın.',
      text: 'Gazipaşa Caddesi ve merkez çarşısındaki kayıtlı medikal işletmelerden başlayın. Aradığınız cihazın modelini, ölçüsünü ve stok durumunu yola çıkmadan önce telefonla teyit edin.',
      destination: 'Zonguldak Merkez, Zonguldak, Türkiye'
    },
    'Karadeniz Ereğli': {
      preview: 'İlçedeki ürün gruplarını ve servis ağını karşılaştırın.',
      text: 'Murtaza ve Müftü mahallelerindeki medikal kayıtlarını karşılaştırın. Ortopedik destek ürünü ya da özel cihaz arıyorsanız işletmenin ürün grubunu ve teslim koşullarını önceden sorun.',
      destination: 'Karadeniz Ereğli Merkez, Zonguldak, Türkiye'
    },
    'Çaycuma': {
      preview: 'Evde bakım ve tıbbi malzeme seçeneklerini araştırın.',
      text: 'Çay Mahallesi çevresindeki medikal işletme kayıtlarını inceleyin. Evde bakım malzemesi veya belirli bir cihaz için ürünün mevcut olup olmadığını önceden öğrenin.',
      destination: 'Çaycuma Merkez, Zonguldak, Türkiye'
    },
    'Devrek': {
      preview: 'Özel ürünlerde stok ve teslim süresini önceden sorun.',
      text: 'Önce ilçedeki güncel işletme seçeneklerini kontrol edin. Aradığınız ürün bulunmazsa Merkez ya da Çaycuma firmalarını telefonla arayıp teslimat seçeneklerini karşılaştırın.',
      destination: 'Devrek Merkez, Zonguldak, Türkiye'
    },
    'Kozlu': {
      preview: 'Yakın ilçelerdeki medikal kayıtlarla karşılaştırın.',
      text: 'Kozlu’daki sağlık ve bakım ihtiyaçları için ilçe merkezindeki seçenekleri araştırın. Özel cihazlarda Zonguldak Merkez işletmelerinin stok ve servis koşullarını telefonla karşılaştırın.',
      destination: 'Kozlu Merkez, Zonguldak, Türkiye'
    },
    'Kilimli': {
      preview: 'Gitmeden ürün ve ulaşım bilgilerini teyit edin.',
      text: 'Günlük bakım malzemeleri için ilçedeki güncel seçenekleri kontrol edin. Uygun kayıt yoksa Merkez’deki medikal firmalarla görüşerek gereksiz yolculuktan kaçının.',
      destination: 'Kilimli Merkez, Zonguldak, Türkiye'
    },
    'Alaplı': {
      preview: 'Özel ihtiyaçlarda Ereğli seçeneklerini de inceleyin.',
      text: 'Temel medikal ihtiyaçlarda ilçe merkezini; özel ölçü veya cihaz gerektiren ürünlerde Karadeniz Ereğli kayıtlarını karşılaştırın. Teslim ve iade koşullarını önceden öğrenin.',
      destination: 'Alaplı Merkez, Zonguldak, Türkiye'
    },
    'Gökçebey': {
      preview: 'Çaycuma ve Merkez kayıtlarıyla seçenekleri genişletin.',
      text: 'İlçe merkezindeki seçeneklerin ardından özel cihaz arayışında Çaycuma ve Zonguldak Merkez işletmeleriyle iletişime geçebilirsiniz. Ürün uyumluluğunu ve stok durumunu teyit edin.',
      destination: 'Gökçebey Merkez, Zonguldak, Türkiye'
    }
  };

  function makeSection(className, id, html) {
    const section = document.createElement('section');
    section.className = className;
    section.id = id;
    section.innerHTML = html;
    return section;
  }

  function mount() {
    const root = document.querySelector('.hmtip--topic');
    const main = root && root.querySelector('.hmtfood');
    const districtSection = root && root.querySelector('#hmtip-district-guide');
    const more = root && root.querySelector('#hmtmotion-more-guides');
    const topBanner = root && root.querySelector('.hmtcb-topic-placement[data-hmtcb-topic="medical"][data-hmtcb-placement="top"]');
    const bottomBanner = root && root.querySelector('.hmtcb-topic-placement[data-hmtcb-topic="medical"][data-hmtcb-placement="bottom"]');
    if (!root || !main || !districtSection || !more || !topBanner || !bottomBanner || document.body.classList.contains('hmt-zng-medical-v2')) { return; }
    document.body.classList.add('hmt-zng-medical-v2');

    const cover = root.querySelector('.hmtip__hero.hmtmotion__cover');
    if (cover) {
      cover.classList.add('hmt-medical-cover-v2');
      const title = cover.querySelector('.hmtmotion__covertext h2');
      const lead = cover.querySelector('.hmtmotion__covertext h2 + p');
      if (title) title.textContent = 'Zonguldak Medikal Rehberi';
      if (lead) lead.textContent = 'Solunum destek cihazlarından ortopedik ürünlere, evde bakım ekipmanlarından günlük sağlık ihtiyaçlarına: Zonguldak’ta nelere dikkat etmeniz gerektiğini ve kayıtlı firmalara nasıl ulaşacağınızı keşfedin.';
      const eyebrow = cover.querySelector('.hmtip__eyebrow');
      if (eyebrow) eyebrow.textContent = 'ZONGULDAK · SAĞLIK VE MEDİKAL';
      // User-provided blue medical cover, uploaded to WordPress media library as #9755.
      const coverImage = cover.querySelector('img');
      if (coverImage) {
        const blueMedicalCover = 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/zonguldak-medikal-mavi-kapak.jpg';
        coverImage.removeAttribute('srcset');
        coverImage.removeAttribute('data-srcset');
        coverImage.removeAttribute('sizes');
        coverImage.setAttribute('data-src', blueMedicalCover);
        coverImage.setAttribute('src', blueMedicalCover);
        coverImage.alt = 'Mavi medikal teknoloji simgeleriyle Zonguldak Medikal Rehberi';
      }
    }

    // Move the existing statistics + both real links into the photographic hero.
    // Remove the duplicated large 'local guide' intro after moving its useful elements.
    const intro = main.querySelector('.hmtfood__intro');
    if (intro && cover) {
      const coverText = cover.querySelector('.hmtmotion__covertext');
      const stats = intro.querySelector('.hmtfood__stats');
      const actions = intro.querySelector('.hmtfood__intro-actions');
      if (coverText && stats && actions) {
        const action = actions.querySelector('a:last-child');
        if (action) { action.href = site + 'listeleme-ekle/'; action.textContent = 'İşletmeni Ücretsiz Ekle'; }
        const previousReadLink = coverText.querySelector('.hmtmotion__button');
        if (previousReadLink) {
          const parent = previousReadLink.parentElement;
          if (parent && parent.tagName === 'P' && parent.textContent.trim() === previousReadLink.textContent.trim()) parent.remove();
          else previousReadLink.remove();
        }
        const bar = document.createElement('div');
        bar.className = 'hmt-medical-hero-discover';
        bar.append(stats, actions);
        coverText.append(bar);
        intro.remove();
      }
    }

    // Separate decorated filter groups: keep the original filter buttons, data attributes
    // and listeners intact to preserve real WordPress/Directorist filtering.
    const filters = main.querySelector('.hmtfood__filter');
    if (filters) {
      filters.classList.add('hmt-medical-filter-board');
      filters.querySelectorAll('.hmtfood__filter-row').forEach(function (group, index) {
        group.classList.add('hmt-medical-filter-group', index === 0 ? 'hmt-medical-filter-group--district' : 'hmt-medical-filter-group--service');
        const heading = group.querySelector('strong');
        if (heading && !group.querySelector('.hmt-medical-filter-group__icon')) {
          const seal = document.createElement('span');
          seal.className = 'hmt-medical-filter-group__icon';
          seal.setAttribute('aria-hidden', 'true');
          heading.before(seal);
        }
      });
    }
    // Two existing Central Banner zones keep the same real businesses and 3 cards each,
    // but receive distinct editorial titles so headings never repeat on this topic.
    const topBannerTitle = topBanner.querySelector('h2');
    if (topBannerTitle) topBannerTitle.textContent = 'Zonguldak’ta öne çıkan medikal işletmeler';
    const bottomBannerTitle = bottomBanner.querySelector('h2');
    if (bottomBannerTitle) bottomBannerTitle.textContent = 'Sağlık ve medikal alanında diğer işletmeler';

    const directoryIntro = main.querySelector('.hmtfood__directory-intro');
    if (directoryIntro) {
      const title = directoryIntro.querySelector('h2');
      if (title) { title.textContent = 'Zonguldak’ta medikal firma aramaya nereden başlamalı?'; }
      const paragraphs = directoryIntro.querySelectorAll('h2 ~ p');
      if (paragraphs[0]) { paragraphs[0].textContent = 'Önce ilçenizi ve aradığınız ürün grubunu seçerek güncel işletme kayıtlarını daraltın. Medikal malzeme ile ortopedik ürün sunan firmaların hizmet alanları farklı olabilir.'; }
      if (paragraphs[1]) { paragraphs[1].textContent = 'Aşağıdaki firma kartlarında adres, telefon ve harita bağlantılarını kullanabilirsiniz. Listede görünmek, bir işletmenin belirli ürünü sattığı veya stokta bulundurduğu anlamına gelmez.'; }
    }
    // The editorial explanation and both ORIGINAL functional filter groups form
    // one accessible discovery panel. Move nodes rather than cloning buttons:
    // the Directorist filter listeners, aria-pressed state and data attributes survive.
    if (directoryIntro && filters) {
      const panel = document.createElement('section');
      panel.className = 'hmt-medical-discovery';
      panel.setAttribute('aria-labelledby', 'hmt-medical-discovery-title');
      const heading = directoryIntro.querySelector('h2');
      if (heading) heading.id = 'hmt-medical-discovery-title';
      directoryIntro.classList.add('hmt-medical-discovery__intro');
      directoryIntro.querySelectorAll(':scope > p').forEach(function (paragraph) {
        if (!paragraph.textContent.trim()) paragraph.remove();
      });
      const prose = document.createElement('div');
      prose.className = 'hmt-medical-discovery__prose';
      directoryIntro.querySelectorAll(':scope > p').forEach(function (paragraph) { prose.append(paragraph); });
      directoryIntro.append(prose);
      filters.classList.add('hmt-medical-discovery__filters');
      const existingHint = document.createElement('p');
      existingHint.className = 'hmt-medical-discovery__filter-heading';
      existingHint.textContent = 'İlçe ve hizmet türünü seçerek medikal işletmeleri keşfedin';
      filters.before(panel);
      panel.append(directoryIntro, existingHint, filters);
    }
    const directoryTitle = main.querySelector('.hmtfood__section-head h2');
    if (directoryTitle) { directoryTitle.textContent = 'Zonguldak Medikal İşletmeleri'; }
    // Respect the three explicitly requested, visible directory label types.
    // Do not change Directorist payment / subscription records or banner labels.
    const medicalDisplayLabels = [
      { name: 'hacettepe medikal', label: 'ÜCRETLİ TANITIM' },
      { name: 'ereğli medikal', label: 'AYLIK TANITIM' },
      { name: 'kardeşler tıbbi malzeme', label: 'ÜCRETLİ TANITIM' }
    ];
    main.querySelectorAll('.hmtfood__card').forEach(function (card) {
      const heading = card.querySelector('h3, h4, .hmtfood__card-title, .hmtfood__name');
      const label = card.querySelector('.hmtfood__listing-label');
      if (!heading || !label) { return; }
      const businessName = heading.textContent.replace(/\s+/g, ' ').trim().toLocaleLowerCase('tr-TR');
      const display = medicalDisplayLabels.find(function (entry) {
        return businessName.includes(entry.name);
      });
      if (!display) { return; }
      label.textContent = display.label;
      label.setAttribute('aria-label', display.label);
    });

    const oldGuide = main.querySelector('.hmtfood__supplement');
    if (oldGuide) { oldGuide.hidden = true; oldGuide.setAttribute('aria-hidden', 'true'); }

    // Multi-chapter editorial, based on places / beaches / accommodation / transport reference systems.
    // No invented stores, medical outcomes, product stock, or clinic claims.
    const guide = makeSection('hmt-medical-chapters', 'hmt-medical-quick-guide', [
      '<header class="hmt-medical-chapters__intro"><span class="hmt-medical-eyebrow">MEDİKAL ÜRÜNLERİ TANIYIN</span><h2>İhtiyacınız olan ürünü doğru yerden arayın</h2><p>Medikal ürünler aynı başlık altında toplansa da kullanım amacı ve satış sonrası desteği birbirinden farklıdır. Zonguldak’taki işletmeleri incelemeden önce hangi hizmete ihtiyaç duyduğunuzu belirleyin.</p></header>',
      '<div class="hmt-medical-scenes" aria-label="Medikal ürün alanları">',
      '<article class="hmt-medical-scene hmt-medical-scene--breath"><span class="hmt-medical-scene__symbol" aria-hidden="true">01</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">SOLUNUM DESTEĞİ</span><h3>Solunum cihazlarında model ve uygulama desteği</h3><p>CPAP, BPAP ve oksijen destek sistemlerinde cihaz türü, maske uyumu ve bakım malzemeleri önemlidir. Yeni bir cihaza karar vermeden önce hekimin belirlediği ihtiyaçları, uyumlu aksesuarları ve teknik servis kapsamını yetkili satıcıyla görüşün.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Cihaz modeli, uygulama desteği, maske seçenekleri, bakım ve servis.</p></div></article>',
      '<article class="hmt-medical-scene hmt-medical-scene--mobility"><span class="hmt-medical-scene__symbol" aria-hidden="true">02</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">ORTEZ VE HAREKET DESTEĞİ</span><h3>Ortopedik ürünlerde ölçü ve kişiye uygunluk</h3><p>Ortez, korse, yürümeye yardımcı ekipman veya tekerlekli sandalye ararken yalnızca ürün fotoğrafına bakmayın. Uygun ölçü, ayarlanabilirlik, taşıma kolaylığı ve ürünün kullanım amacına uyumu hakkında bilgi alın. Gerekiyorsa uzman değerlendirmesini esas alın.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Ölçü, deneme imkânı, uyumlu parçalar, teslim ve garanti koşulları.</p></div></article>',
      '<article class="hmt-medical-scene hmt-medical-scene--home"><span class="hmt-medical-scene__symbol" aria-hidden="true">03</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">EVDE BAKIM</span><h3>Evde bakım ekipmanlarında kurulum ve erişilebilirlik</h3><p>Hasta yatağı, basınç azaltıcı yatak, banyo-tuvalet yardımcısı veya transfer ekipmanı seçerken evin ölçülerini, kapı geçişlerini ve bakım veren kişinin kullanımını düşünün. Büyük ürünlerin nakliyesi, kurulumu ve olası bakım hizmetini önceden netleştirin.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Evin ölçüleri, kurulum, kullanım eğitimi, teslimat ve servis.</p></div></article>',
      '<article class="hmt-medical-scene hmt-medical-scene--monitor"><span class="hmt-medical-scene__symbol" aria-hidden="true">04</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">EVDE ÖLÇÜM</span><h3>Tansiyon ve kan şekeri takibinde doğru ekipman</h3><p>Tansiyon cihazı seçerken manşon ölçüsü ve cihazın kullanım kolaylığına; kan şekeri ölçüm cihazında ise uyumlu test çubuğu ve sarf malzemesine dikkat edin. Sonuçların yorumlanması ve takip sıklığı için sağlık profesyonelinin önerileri esas alınmalıdır.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Manşon boyu, test çubuğu uyumu, kalibrasyon ve sarf tedariki.</p></div></article>',
      '<article class="hmt-medical-scene hmt-medical-scene--nebulizer"><span class="hmt-medical-scene__symbol" aria-hidden="true">05</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">NEBULİZATÖR VE AKSESUARLAR</span><h3>Nebulizatör alırken hazne ve maske uyumuna bakın</h3><p>Nebulizatörler, uygun biçimde reçetelenmiş ilaçların solunum yoluyla uygulanması için kullanılan cihazlardır. Cihaz ve aksesuar seçimi tedavi planına uygun olmalıdır. Maske veya ağızlık, temizleme yöntemi ve yedek parça bulunabilirliğini öğrenin.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Aksesuar uyumu, temizleme yönergesi, garanti ve yedek parça.</p></div></article>',
      '<article class="hmt-medical-scene hmt-medical-scene--care"><span class="hmt-medical-scene__symbol" aria-hidden="true">06</span><div class="hmt-medical-scene__content"><span class="hmt-medical-scene__tag">GÜNLÜK BAKIM VE SARF</span><h3>Bakım ve sarf malzemelerinde hijyen ve kullanım amacı</h3><p>Yara bakım ürünleri, medikal eldiven, koruyucu örtü ve benzeri sarf malzemelerinin birbirinden farklı kullanım amaçları vardır. Ambalaj bütünlüğünü, son kullanma tarihini ve üretici talimatlarını inceleyin; klinik bakım gerektiren durumlarda sağlık personeline danışın.</p><p class="hmt-medical-scene__hint">Sorulacaklar: Ambalaj, kullanım amacı, ürün ölçüsü ve saklama koşulları.</p></div></article>',
      '</div>'
    ].join(''));
    topBanner.before(guide); // Device guide belongs before the upper 3-card business banner.

    const checklist = makeSection('hmt-medical-checklist', 'hmt-medical-checklist', [
      '<header class="hmt-medical-checklist__head"><span class="hmt-medical-eyebrow">SATIN ALMADAN ÖNCE</span><h2>Güvenli ve bilinçli bir seçim için dört kontrol</h2><p>Doğru ürün yalnızca fiyat karşılaştırmasıyla bulunmaz. İşletme yetkisi, ürün kaydı, kurulum ve sonrasındaki destek de kararın parçasıdır.</p></header>',
      '<div class="hmt-medical-checklist__grid">',
      '<article class="hmt-medical-checklist__item"><span class="hmt-medical-checklist__no">I</span><h3>Ürün adını ve ölçüsünü netleştirin</h3><p>Reçete veya uzman önerisi varsa yanınızda bulundurun. Mevcut cihazla uyumlu parça alacaksanız marka ve model numarasını not edin.</p></article>',
      '<article class="hmt-medical-checklist__item"><span class="hmt-medical-checklist__no">II</span><h3>Yetki ve ürün kaydını doğrulayın</h3><p>Ürün türüne göre gerekli satış yetkisini sorun. Kapsama giren tıbbi cihazlar için Ürün Takip Sistemi (ÜTS) ve resmî kanallardaki bilgileri kontrol edin.</p></article>',
      '<article class="hmt-medical-checklist__item"><span class="hmt-medical-checklist__no">III</span><h3>Fiyatla birlikte hizmeti karşılaştırın</h3><p>Teklifin aksesuar, kurulum, eğitim, nakliye veya ilk bakım hizmetlerini içerip içermediğini yazılı olarak öğrenin.</p></article>',
      '<article class="hmt-medical-checklist__item"><span class="hmt-medical-checklist__no">IV</span><h3>Teslim sonrası desteği sorun</h3><p>Garanti belgesini, Türkçe kullanım talimatını, faturayı ve teknik servis iletişimini isteyin. İade ve değişim şartlarını ürün türüne göre teyit edin.</p></article>',
      '</div>',
      '<p class="hmt-medical-checklist__notice">Bu rehber işletme keşfi ve ürün kontrolü içindir; kişiye özel tıbbi değerlendirme veya ürün reçetesi yerine geçmez.</p>'
    ].join(''));
    topBanner.after(checklist); // The 4 checks start directly below the upper banner.

    const portal = makeSection('hmt-medical-portals', 'hmt-medical-official', [
      '<header class="hmt-medical-portals__head"><span class="hmt-medical-eyebrow">RESMÎ SAĞLIK İŞLEMLERİ</span><h2>Doğru sağlık hizmetine resmî kanaldan ulaşın</h2><p>Muayene randevusu, sağlık kayıtları, tıbbi cihaz sorgulama ve geri ödeme bilgileri için güvenilir resmî sistemler burada. Bu bağlantılar bir medikal ürün satış veya rezervasyon işlemi başlatmaz.</p></header>',
      '<div class="hmt-medical-portals__grid">',
      '<article class="hmt-medical-portal hmt-medical-portal--mhrs"><span class="hmt-medical-portal__icon" aria-hidden="true">✚</span><h3>MHRS · Hekim randevusu</h3><p>Sağlık Bakanlığına bağlı uygun sağlık kuruluşlarında muayene randevusu arayın ve yönetin.</p><a class="hmt-medical-button" href="https://www.mhrs.gov.tr/" target="_blank" rel="noopener noreferrer">MHRS’ye Git ↗</a></article>',
      '<article class="hmt-medical-portal hmt-medical-portal--enabiz"><span class="hmt-medical-portal__icon" aria-hidden="true">♡</span><h3>e-Nabız · Sağlık kayıtları</h3><p>Mevcutsa tahlil, görüntüleme, reçete ve sağlık raporlarınıza güvenli kişisel hesabınızdan erişin.</p><a class="hmt-medical-button" href="https://enabiz.gov.tr/" target="_blank" rel="noopener noreferrer">e-Nabız’a Git ↗</a></article>',
      '<article class="hmt-medical-portal hmt-medical-portal--uts"><span class="hmt-medical-portal__icon" aria-hidden="true">✓</span><h3>ÜTS · Ürün ve firma sorgulama</h3><p>Kapsamdaki tıbbi cihazlar ve ilgili firmalar için Ürün Takip Sistemi kayıtlarını inceleyin.</p><a class="hmt-medical-button" href="https://utsuygulama.saglik.gov.tr/UTS/" target="_blank" rel="noopener noreferrer">ÜTS Sorgulama ↗</a></article>',
      '<article class="hmt-medical-portal hmt-medical-portal--edevlet"><span class="hmt-medical-portal__icon" aria-hidden="true">▤</span><h3>e-Devlet · Resmî hizmetler</h3><p>Sağlık Bakanlığı ve ilgili kurumların sunduğu elektronik kamu hizmetlerine ulaşın.</p><a class="hmt-medical-button" href="https://www.turkiye.gov.tr/saglik-bakanligi" target="_blank" rel="noopener noreferrer">e-Devlet Hizmetleri ↗</a></article>',
      '</div>',
      '<div class="hmt-medical-portal-footer"><div><strong>SGK ve tıbbi malzeme desteği</strong><p>Reçete, sağlık raporu, cihaz türü ve güncel Sağlık Uygulama Tebliği koşullarına göre geri ödeme değişebilir. Satın almadan önce resmî koşulları kontrol edin.</p></div><a class="hmt-medical-button" href="https://www.sgk.gov.tr/Content/Post/27975768-7895-4236-8c5a-6b97abb17afb/Tibbi-Cihaz-Nedir-Nasil-Temin-Edilir-2025-03-12-02-22-22" target="_blank" rel="noopener noreferrer">SGK Bilgilendirmesi ↗</a></div>',
      '<div class="hmt-medical-urgent"><div><span class="hmt-medical-urgent__label">ACİL DURUM</span><strong>Hayati tehlikede 112</strong><p>112 Acil Çağrı Merkezi, acil yardım içindir; medikal işletme veya randevu danışma hattı değildir.</p></div><a href="tel:112" class="hmt-medical-button hmt-medical-button--light">112’yi Ara</a><div><span class="hmt-medical-urgent__label">RANDEVU HATTI</span><strong>MHRS Alo 182</strong><p>182, MHRS randevu hattıdır; acil çağrı numarası değildir.</p></div><a href="tel:182" class="hmt-medical-button hmt-medical-button--light">182’yi Ara</a></div>'
    ].join(''));
    checklist.after(portal); // Official portals and SGK follow the upper banner / checks.

    // Registration is a concise ribbon, not a full-page two-column application manual.
    const register = makeSection('hmt-medical-register', 'hmt-medical-business-register', [
      '<div class="hmt-medical-register__text"><span class="hmt-medical-eyebrow">ZONGULDAK · İŞLETMELER İÇİN</span><h2>İşletmeniz rehberde yerini alsın</h2><p>Medikal işletmenizi ücretsiz ekleyin veya mevcut işletme kartınızı sahiplenmek için başvurun. Başvurular yönetici kontrolünden geçer.</p></div>',
      '<div class="hmt-medical-register__actions"><a class="hmt-medical-register__primary" href="' + site + 'listeleme-ekle/">İşletmeni Ücretsiz Ekle</a><a href="' + site + 'isletme-sahiplen-basvuru/">Mevcut Kaydı Sahiplen</a></div>'
    ].join(''));
    // Registration moves lower: directly BEFORE related health guides, after the districts + FAQ.

    districtSection.classList.add('hmt-medical-districts-v2');
    const districtHeading = districtSection.querySelector('h2');
    if (districtHeading) { districtHeading.textContent = '8 ilçede medikal ihtiyaçlar için yol haritanız'; }
    const districtDescription = districtSection.querySelector('h2 + p');
    if (districtDescription) { districtDescription.textContent = 'Her ilçede aynı ürün veya hizmet bulunmayabilir. Aşağıdaki ilçe kartlarından aramaya nereden başlayacağınızı öğrenin; kesin adres ve yol tarifini kayıtlı işletmenin profilinden kontrol edin.'; }
    districtSection.querySelectorAll('.hmtmotion__district-card').forEach(function (card) {
      const title = card.querySelector('summary h3');
      const body = card.querySelector('.hmtmotion__district-body');
      const item = title && districts[title.textContent.trim()];
      if (!item || !body) { return; }
      const summary = card.querySelector('summary');
      if (summary) {
        const summaryP = summary.querySelector('p');
        if (summaryP) {
          summaryP.classList.add('hmt-medical-district__preview');
          summaryP.textContent = item.preview || 'Medikal ürün ararken stok, hizmet ve teslimat koşullarını teyit edin.';
        }
        const monogram = document.createElement('span');
        monogram.className = 'hmt-medical-district__seal';
        monogram.setAttribute('aria-hidden', 'true');
        monogram.textContent = '✚';
        summary.prepend(monogram);
      }
      const copy = body.querySelector('p');
      if (copy) { copy.textContent = item.text; }
      const route = body.querySelector('a.hmtmotion__button');
      if (route) {
        route.href = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(item.destination);
        route.textContent = 'Yol Tarifi Al';
        route.setAttribute('aria-label', title.textContent.trim() + ' ilçe merkezine yol tarifi al');
      }
    });

    const faq = makeSection('hmt-medical-faq', 'hmt-medical-faq', [
      '<header class="hmt-medical-faq__head"><span class="hmt-medical-eyebrow">MERAK EDİLENLER</span><h2>Medikal ürün ararken sık sorulan sorular</h2><p>Firmaya gitmeden önce en çok ihtiyaç duyabileceğiniz kısa yanıtlar.</p></header>',
      '<div class="hmt-medical-faq__grid">',
      '<article><h3>Her medikal işletmede aynı cihaz bulunur mu?</h3><p>Hayır. İşletmelerin ürün grupları ve stokları değişebilir. Özellikle solunum destek cihazları, özel ölçülü ortezler ve büyük bakım ekipmanları için önceden arayın.</p></article>',
      '<article><h3>ÜTS kaydı neden önemlidir?</h3><p>Ürün Takip Sistemi, kapsamına giren tıbbi cihazların kayıt bilgilerini sorgulamak için kullanılır. Kayıt ve satış yetkisi konusunda resmî kaynaklara başvurun.</p></article>',
      '<article><h3>SGK desteği her üründe geçerli midir?</h3><p>Hayır. Ürün, rapor, reçete ve güncel mevzuata göre şartlar farklılaşabilir. Başvuru öncesinde SGK ve yetkili satıcıdan güncel bilgi alın.</p></article>',
      '<article><h3>İlçemde ürün yoksa ne yapabilirim?</h3><p>Önce işletme kartlarını ve iletişim kanallarını kontrol edin. Komşu ilçelerdeki firmalardan stok, teslimat ve gerekiyorsa kurulum koşullarını sorun.</p></article>',
      '<article><h3>Medikal cihaz kiralanabilir mi?</h3><p>Bazı ekipmanlarda kiralama seçeneği bulunabilir; her firma bu hizmeti sunmaz. Sözleşme, bakım sorumluluğu, depozito ve teslim/geri alma koşullarını yazılı öğrenin.</p></article>',
      '<article><h3>İnternetten alınan medikal üründe neye dikkat edilmeli?</h3><p>Satıcının kurumsal bilgilerini ve ürünün açıklamasını doğrulayın. Hijyen, kişisel kullanım ve tıbbi cihaz mevzuatına bağlı değişim/iade şartlarını satın almadan önce inceleyin.</p></article>',
      '<article><h3>Hasta yatağı kurulumu için ne hazırlamalıyım?</h3><p>Yatağın konulacağı odanın ölçüsü, kapı ve asansör genişliği ile elektrik bağlantısı gibi koşulları paylaşın. Teslimat ve kurulumu satıcıyla planlayın.</p></article>',
      '<article><h3>Yedek parça ya da servis için kiminle görüşülür?</h3><p>Satın alma belgesi üzerindeki marka-model ve varsa seri numarasını hazırlayın. Yetkili servis ağı ve garanti kapsamını satıcıdan veya üreticiden doğrulayın.</p></article>',
      '</div>'
    ].join(''));
    // FAQ is moved to the former lower-banner location after the 21-topic guide.

    const related = makeSection('hmt-medical-related', 'hmt-medical-related-guides', [
      '<header class="hmt-medical-related__heading"><span class="hmt-medical-eyebrow">SAĞLIK REHBERLERİ</span><h2>İhtiyacınıza göre diğer sağlık rehberleri</h2><p>Medikal ürün arayışınızı tamamlayan Zonguldak sağlık başlıklarına hızlıca geçin.</p></header>',
      '<nav class="hmt-medical-related__grid" aria-label="İlgili Zonguldak sağlık rehberleri">',
      '<a class="hmt-medical-related__item" href="' + topics + 'health"><strong>Sağlık</strong><span>Hastaneler, aile hekimliği, randevu ve kamu sağlık hizmetlerine ulaşın.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'pharmacies"><strong>Eczaneler</strong><span>Eczane adreslerini inceleyin ve güncel nöbetçi bilgisi için resmî listeye geçin.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'private_clinics"><strong>Özel Klinikler</strong><span>Özel hastane ve kliniklerin iletişim bilgileriyle başvuru koşullarını keşfedin.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'dentistry"><strong>Diş Sağlığı</strong><span>Ağız ve diş muayenesi, tedavi süreçleri ve sağlık kuruluşları rehberine ulaşın.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'psychology"><strong>Psikoloji</strong><span>Psikolojik destek, görüşme türleri ve uzman seçimiyle ilgili rehberi inceleyin.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'opticians"><strong>Optikler</strong><span>Gözlük camı, çerçeve ve optik işletmelerinin konum bilgilerini karşılaştırın.</span></a>',
      '<a class="hmt-medical-related__item" href="' + topics + 'hearing_aids"><strong>İşitme Cihazları</strong><span>İşitme cihazı merkezleri, uygulama ve satış sonrası destek rehberini açın.</span></a>',
      '</nav>'
    ].join(''));
    // Replace original FAQ with lower banner; put FAQ after 21 topics.
    // Exchange related health guides and business registration.
    more.before(related);
    related.after(register);
    related.before(bottomBanner);
    more.after(faq);
    bottomBanner.classList.add('hmt-medical-bottom-banner');
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mount, {once:true}); }
  else { mount(); }
})();
