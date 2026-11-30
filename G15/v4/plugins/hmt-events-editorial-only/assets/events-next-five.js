/* HMT Zonguldak Events 6–10, append only after existing section; never run on another topic. */
(function(){
  'use strict';
  const path=window.location.pathname.replace(/\/+$/, '/');
  if (path !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu') !== 'events') return;
  const base='https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=';
  const imgbase='https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/';
  const link=(label,href,isOutside=false)=>`<a class="hmt-e2-link ${isOutside?'hmt-e2-link--external':''}" href="${href}"${isOutside?' target="_blank" rel="noopener noreferrer"':''}>${label} <span aria-hidden="true">${isOutside?'↗':'→'}</span></a>`;
  const image=(file,alt)=>`<img loading="lazy" decoding="async" src="${imgbase+file}" width="768" height="512" alt="${alt}">`;
  const card=(num,cls,label,title,photo,alt,paragraphs,details,links)=>`<article class="hmt-e2-card hmt-e2-card--${cls}">
   <div class="hmt-e2-media"><span class="hmt-e2-corner hmt-e2-corner--a" aria-hidden="true"></span>${image(photo,alt)}<span class="hmt-e2-overlay-label">${label}</span><span class="hmt-e2-corner hmt-e2-corner--b" aria-hidden="true"></span></div>
   <div class="hmt-e2-content"><div class="hmt-e2-topline"><span class="hmt-e2-num">${num}</span><span class="hmt-e2-tag">${label}</span></div><h3>${title}</h3>${paragraphs.map(p=>`<p>${p}</p>`).join('')}<p class="hmt-e2-context"><strong>${details[0]}</strong> ${details[1]}</p><div class="hmt-e2-links">${links.join('')}</div></div>
   <span class="hmt-e2-deco" aria-hidden="true"></span>
  </article>`;
  const html=()=>`<section id="hmt-events-next-five" class="hmt-e2" aria-labelledby="hmt-e2-title" data-hmt-next-version="0.4.2">
    <header class="hmt-e2-intro"><span class="hmt-e2-eyebrow">ZONGULDAK · KEŞFETMEYE DEVAM ET</span><h2 id="hmt-e2-title">Zonguldak'ta Yaşayabileceğiniz Başka Deneyimler</h2><p>Deniz kıyısından el sanatlarına, yöresel sofralardan çocuk atölyelerine kadar Zonguldak'ın farklı yüzlerini tanıyın. Her başlıkta nereden başlayabileceğinizi ve ayrıntılı bilgiyi hangi rehberde bulacağınızı görebilirsiniz.</p><span class="hmt-e2-intro-ornament" aria-hidden="true">✦</span></header>
    <div class="hmt-e2-grid">
    ${card('06','coast','DENİZ · SAHİL · KIYI','Deniz, Sahil ve Kıyı Deneyimleri','hmt-events-kiyi-pixabay-1280-768x512.jpg','Denizde kıyıya ulaşan dalgalar; Zonguldak dışında çekilmiş temsili kıyı fotoğrafı',[
      'Filyos kıyısında tarihle denizin yan yana gelişini görebilir, Karadeniz Ereğli sahilinde yürüyüş yapabilir veya Zonguldak merkezde Fener ve Kapuz çevresinin manzaralarını değerlendirebilirsiniz. Sahil keşfi yalnızca denize girmekten ibaret değildir; gün batımı, fotoğraf, kıyıdaki yerel yaşam ve tarihî dokuyu tanımak için de güzel bir fırsattır.',
      'Denize girmeyi düşünüyorsanız yalnızca izin verilen alanları kullanın. Karadeniz’de dalga ve akıntı koşulları hızla değişebilir; plajların sezonluk hizmetleri ve cankurtaran durumu her zaman aynı değildir.'
    ],['Kimler için?','Sahil yürüyüşü sevenler, fotoğraf meraklıları, çiftler ve çocuklu aileler.'],[
      link('Deniz & Plajlar Rehberi',base+'beaches'),link('Gezilecek Yerleri Gör',base+'places')
    ])}
    ${card('07','craft','EL SANATLARI · YAŞAYAN MİRAS','Geleneksel El Sanatları ve Atölyeler','hmt-events-zanaat-pixabay-1280-768x512.jpg','Ahşabı oyan bir zanaatkârın elleri; Devrek atölyesine ait olmayan temsili fotoğraf',[
      'Devrek bastonu, yalnızca elde taşınan bir eşya değil; ağaç seçimi, desen işleme ve ince işçilikle kuşaktan kuşağa aktarılan bir zanaat. Devrek Bastoncular Çarşısı ve müze çevresindeki örnekleri inceleyerek bu geleneğin neden ilçenin simgesi hâline geldiğini öğrenebilirsiniz.',
      'Karadeniz Ereğli’nin Elpek dokuması ile Çaycuma’nın yerel dokuma gelenekleri de bölgenin gündelik yaşamından izler taşır. Atölyede üretim izlemek ya da uygulamaya katılmak istiyorsanız önce ilgili usta veya kurumdan randevu ve ziyaret imkânını öğrenin; her satış noktası düzenli atölye etkinliği sunmayabilir.'
    ],['Kimler için?','El emeğine ilgi duyanlar, kültür meraklıları ve özgün hatıra arayan gezginler.'],[
      link('Geleneksel El Sanatlarını Tanı','https://zonguldak.ktb.gov.tr/TR-93805/geleneksel-el-sanatlari.html',true),link('Devrek Gezi Noktaları',base+'places'),link('Alışveriş Rehberi',base+'shopping')
    ])}
    ${card('08','food','GASTRONOMİ · YEREL TATLAR','Gastronomi ve Yöresel Lezzet Deneyimleri','hmt-events-yogurt-pixabay-1280-768x512.jpg','Yoğurt ve çilek içeren bir kase; yöresel Çaycuma yoğurdunun birebir fotoğrafı değildir',[
      'Zonguldak’ı tanımanın en keyifli yollarından biri yöresel mutfağına zaman ayırmak. Çaycuma yoğurdu, Karadeniz Ereğli’nin Osmanlı çileği, Devrek simidi ve mısır unuyla hazırlanan malay gibi tatlar farklı ilçelerin üretim ve sofra kültürünü yansıtır. Sadece restoran menülerine değil, pazar ve yerel ürün dükkânlarında karşılaşabileceğiniz mevsimlik lezzetlere de bakabilirsiniz.',
      'Yöresel ürün şenlikleri ve gastronomi etkinlikleri yılın farklı dönemlerinde duyurulabilir. Bir ürünün her mevsim taze olarak bulunacağını veya her işletmede aynı tarifle hazırlanacağını varsaymadan, bulunduğunuz ilçedeki güncel seçenekleri inceleyin.'
    ],['Kimler için?','Yeni tatlar denemek isteyen tatilciler, aileler ve yerel mutfağı merak edenler.'],[
      link('Zonguldak Restoranları',base+'restaurants'),link('Alışveriş & Yerel Ürünler',base+'shopping')
    ])}
    ${card('09','family','AİLE · ÇOCUK · ATÖLYE','Çocuklar ve Aileler İçin Etkinlikler','hmt-events-cocuk-atolye-pixabay-1280-768x497.jpg','Açık havada resim yapan çocuklar; Ereğli Oyuncak Müzesi atölyesinden olmayan temsili görsel',[
      'Çocuklarla geçirilen bir Zonguldak gününü tiyatro, müze ve yaratıcı etkinliklerle renklendirebilirsiniz. Karadeniz Ereğli Oyuncak Müzesi’nin dönemsel atölyeleri, oyun ve öğrenmeyi bir araya getiren seçenekler arasındadır. Zonguldak Belediyesi’nin çocuk gösterileri ve kültür programları da ailelerin takip edebileceği duyuru kanallarıdır.',
      'Atölye programları sürekli açık değildir: çocuğun yaşına uygunluğu, kontenjan, kayıt yöntemi, süre ve ebeveyn katılımı her etkinlikte değişebilir. Özellikle hafta sonu geliyorsanız programın gerçekten ilan edildiğinden emin olmak gezinin daha rahat geçmesini sağlar.'
    ],['Kimler için?','Okul öncesi ve okul çağındaki çocuklarıyla kültürel etkinlik arayan aileler.'],[
      link('Oyuncak Müzesi Atölyeleri','https://oyuncakmuzesi.kdzeregli.bel.tr/detay/1-atolye-calismalari',true),link('Ereğli Etkinlik Takvimi','https://kdzeregli.bel.tr/etkinlikler',true),link('Zonguldak Belediyesi','https://www.zonguldak.bel.tr/haberler',true)
    ])}
    ${card('10','budget','ÜCRETSİZ · BÜTÇE DOSTU','Ücretsiz ve Bütçe Dostu Etkinlikler','hmt-events-butce-dostu-pixabay-1280-768x512.jpg','Parkta bank ve açık hava manzarası; Zonguldak dışında çekilmiş temsili fotoğraf',[
      'Zonguldak’ta iyi vakit geçirmek için her zaman bilet satın almak gerekmez. Fener çevresinde manzara izlemek, kıyıda yürüyüş yapmak veya erişime açık kent noktalarında fotoğraf çekmek düşük bütçeyle planlanabilecek deneyimlerdir. Belediyelerin halka açık tiyatro, sergi ve kültür programları da bütçeyi zorlamadan yeni bir şeyler yaşamak için takip edilebilir.',
      'Her duyurunun ücretsiz olduğu varsayılmamalı: bazı etkinlikler kayıt veya kontenjan gerektirebilir, bazı gezilerde ulaşım ve özel alan giriş ücretleri olabilir. Bu yüzden ücretsiz olduğu açıkça duyurulmuş etkinliklerle yalnızca düşük maliyetli gezi önerilerini ayrı değerlendirin.'
    ],['Kimler için?','Öğrenciler, yerel halk, günübirlik ziyaretçiler ve ekonomik aile gezisi planlayanlar.'],[
      link('Belediye Etkinlik Duyuruları','https://www.zonguldak.bel.tr/haberler',true),link('Ereğli Programları','https://kdzeregli.bel.tr/etkinlikler',true),link('Ücretsiz Keşif Noktaları',base+'places')
    ])}
    </div>
   <p class="hmt-e2-endnote">Fotoğraflar temsili olarak kullanılmıştır. Etkinlik tarihleri, giriş koşulları ve atölye kayıtları ilgili organizatör duyurusuna göre değişebilir.</p>
  </section>`;
  function apply(){
    const firstFive=document.getElementById('hmt-events-five-sections');
    if(!firstFive || !firstFive.parentNode || firstFive.querySelectorAll('.hmt-es-card').length!==5) return false;
    // Server-rendered for search engines; move, do not duplicate, into the correct after-banner position.
    const existing=document.getElementById('hmt-events-next-five');
    if(existing){
      if(firstFive.nextElementSibling!==existing) firstFive.insertAdjacentElement('afterend',existing);
      return true;
    }
    // Compatibility fallback if server rendering is unavailable.
    firstFive.insertAdjacentHTML('afterend',html());
    return true;
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',apply,{once:true}); else apply();
  window.addEventListener('load',apply,{once:true});
})();
