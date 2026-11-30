/* HMT Zonguldak Events content -- only ?hmt_konu=events on page 6984. */
(function(){
  'use strict';
  const path = window.location.pathname.replace(/\/+$/, '/');
  if (path !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu') !== 'events') return;
  const external = (text,url) => `<a class="hmt-es-button" href="${url}" target="_blank" rel="noopener noreferrer" aria-label="${text} yeni sekmede açılır">${text}<span aria-hidden="true"> ↗</span></a>`;
  const internal = (text,url) => `<a class="hmt-es-button hmt-es-button--internal" href="${url}">${text}<span aria-hidden="true"> →</span></a>`;
  const festivals = [
    ['Kdz. Ereğli Sevgi, Barış, Dostluk Festivali','Genellikle temmuz · Organizatör: Kdz. Ereğli Belediyesi'],
    ['Devrek Baston ve Kültür Festivali','Genellikle haziran–temmuz · Organizatör: Devrek Belediyesi'],
    ['Çaycuma Yoğurt ve Kültür-Sanat Festivali','Geleneksel takvimde haziran sonu · Yerel belediye duyuruları takip edilmeli'],
    ['Filyos Kültür, Sanat ve Denizcilik Festivali','Genellikle temmuz · Filyos Belediyesi duyuruları takip edilmeli'],
    ['Bölüklü Yayla ve Bal Şenlikleri','Genellikle temmuz · Gümeli/Alaplı bölgesindeki yerel duyurular takip edilmeli']
  ];
  const markup=()=>`<section class="hmt-events-sections" id="hmt-events-five-sections" aria-labelledby="hmt-es-h" data-hmt-es-version="0.3.2">
  <header class="hmt-es-heading"><p class="hmt-es-eyebrow">ZONGULDAK · ETKİNLİK & DENEYİMLER</p><h2 id="hmt-es-h">Şehrin Ritmine Katıl</h2><p>Ziyaret tarihine, ilgi alanına ve bulunduğun ilçeye göre Zonguldak'ta neler yapabileceğini keşfet. Konser, festival, kültür, doğa ve madencilik mirası için hazırladığımız rehberden sana uygun seçeneğe geç.</p></header>
  <div class="hmt-es-grid">
    <article class="hmt-es-card hmt-es-card--calendar hmt-es-card--wide">
      <span class="hmt-es-card-decoration" aria-hidden="true">✧</span><span class="hmt-es-category">01 · GÜNCEL PROGRAMLAR</span><h3>Zonguldak'ta Bu Hafta Neler Var?</h3>
      <p>Bu hafta ya da hafta sonu Zonguldak'ta konser, tiyatro, çocuk gösterisi veya sergi mi arıyorsunuz? Etkinlik programlarını tek bir duyuruyla sınırlamayın: şehir genelindeki biletli organizasyonları ve belediyelerin ücretsiz kültür-sanat programlarını birlikte inceleyin. Merkez, Karadeniz Ereğli ve Çaycuma'da farklı salonlarda etkinlikler düzenlenebiliyor.</p>
      <p><strong>Hangi etkinlik size uygun?</strong> Bilet platformlarından gün ve salon seçebilir, resmî duyurulardan halka açık programları görebilirsiniz. Burada henüz tarihleri doğrulanmış canlı bir etkinlik listesi bulunmadığı için geçmiş gösterileri “bu hafta” diye sunmuyoruz.</p>
      <div class="hmt-es-links">${external('Zonguldak Konser & Etkinlikleri','https://www.bubilet.com.tr/zonguldak')}${external('Biletinial Zonguldak','https://biletinial.com/tr-tr/SehrineOzel/zonguldak')}${external('Zonguldak Belediyesi Duyuruları','https://www.zonguldak.bel.tr/haberler')}${external('İl Kültür Müdürlüğü','https://zonguldak.ktb.gov.tr/TR-92813/duyurular.html')}</div>
    </article>
    <article class="hmt-es-card hmt-es-card--festival">
      <span class="hmt-es-card-decoration" aria-hidden="true">✺</span><span class="hmt-es-category">02 · YEREL GELENEKLER</span><h3>Zonguldak Festivalleri ve Geleneksel Şenlikler</h3>
      <p>Devrek'te baston ustalığı, Karadeniz Ereğli'de müzik ve sahne etkinlikleri, Çaycuma'da yöresel üretim ve Filyos'ta denizcilik kültürü, Zonguldak'ın festival takvimine ayrı renkler katar. Bu organizasyonlarda sadece konser değil, yerel tatlarla, el sanatlarıyla ve ilçe halkının gelenekleriyle karşılaşabilirsiniz.</p>
      <ul class="hmt-es-festivals">${festivals.map(f=>`<li><strong>${f[0]}</strong><span>${f[1]}</span></li>`).join('')}</ul>
      <p class="hmt-es-note">Bu aylar geçmiş yılların genel dönemleridir; kesin program değildir. Festival yapılacağı yıl tarih ve yer bilgisi organizatörün ilanıyla netleşir.</p>
      <div class="hmt-es-links">${external('Ereğli Festival Duyuruları','https://www.kdzeregli.bel.tr/ara/?arama=Festival')}${external('Devrek Belediyesi','https://www.devrek.bel.tr/')}${external('Çaycuma Belediyesi','https://caycuma.bel.tr/')}</div>
    </article>
    <article class="hmt-es-card hmt-es-card--stage">
      <span class="hmt-es-card-decoration" aria-hidden="true">✦</span><span class="hmt-es-category">03 · SAHNE & SANAT</span><h3>Kültür, Sanat ve Sahne Etkinlikleri</h3>
      <p>Zonguldak'ta tiyatro izlemek, yeni bir sergi gezmek veya konserle akşamı değerlendirmek isteyenler için kültür merkezleri ve belediye salonları önemli seçenekler sunar. Devlet Tiyatroları'nın turne duyurularını, şehirde sahnelenen özel tiyatro oyunlarını, söyleşileri ve yerel sanatçı buluşmalarını takip ederek ziyaretinizi kültür-sanatla zenginleştirebilirsiniz.</p>
      <p>Bir oyun seçerken yalnızca bilet fiyatına değil, sahneleneceği salonun konumuna, başlama saatine ve çocuklar için uygunluk bilgisine de bakın. Devlet Tiyatroları turnelerinde bilet satış noktası şehirden şehre değişebilir.</p>
      <div class="hmt-es-links">${external('Devlet Tiyatroları Turneleri','https://www.devtiyatro.gov.tr/turneler')}${external('Zonguldak Tiyatro Biletleri','https://biletinial.com/tr-tr/tiyatro/zonguldak')}${external('Ereğli Etkinlik Takvimi','https://kdzeregli.bel.tr/etkinlikler')}</div>
    </article>
    <article class="hmt-es-card hmt-es-card--nature">
      <span class="hmt-es-card-decoration" aria-hidden="true">⌁</span><span class="hmt-es-category">04 · YEŞİL & MAVİ</span><h3>Doğa, Macera ve Açık Hava Deneyimleri</h3>
      <p>Gümeli'nin yaylaları, Harmankaya Şelaleleri, Süzek Kanyonu çevresi ve Karadeniz kıyıları; yürüyüş, fotoğraf ve doğayla baş başa kalmak isteyenlere farklı seçenekler sunuyor. Hava ve parkur koşullarına uygun bir yer seçip ayrıntılı gezi bilgilerine veya kendi tatil planınıza geçebilirsiniz.</p>
      <div class="hmt-es-links">${internal('Zonguldak Gezilecek Yerler','https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=places')}${internal('Tatil Planlayıcı & Rotalar','https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner')}</div>
    </article>
    <article class="hmt-es-card hmt-es-card--mine">
      <span class="hmt-es-card-decoration" aria-hidden="true">◆</span><span class="hmt-es-category">05 · KARAELMAS HAFIZASI</span><h3>Madencilik Mirası ve Yeraltı Deneyimleri</h3>
      <p>Zonguldak'ın kimliği, taşkömürünün çevresinde büyüyen emek ve üretim kültürüyle şekillendi. Ocaklardan limana uzanan kömür taşımacılığı, demiryolu ve endüstri yapıları yalnızca geçmişin izleri değil, şehrin mahallelerini ve gündelik yaşamını da anlatan parçalar. Madencilik tarihini merak ediyorsanız Maden Müzesi'ne kısaca uğrayabilir; ardından kentin eski üretim ve kıyı dokusunu güvenli, ziyarete açık noktalardan gözlemleyebilirsiniz.</p>
      <div class="hmt-es-links">${internal('Gezilecek Yerler Rehberine Git','https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=places')}${external('Zonguldak Kültür Rehberi','https://zonguldak.ktb.gov.tr/')}</div>
    </article>
  </div>
  <div class="hmt-es-photo-grid" aria-label="Etkinlikleri keşfet görselleri">
    <figure class="hmt-es-photo"><img src="https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-events-pixabay-festival-768x512.jpg" loading="lazy" width="768" height="512" alt="Açık hava konserinde ışıklar ve izleyiciler; temsili fotoğraf"><figcaption><span>FESTİVALLER</span><strong>Birlikte yaşanan anlar</strong><small>Konser ve şenlik atmosferi</small></figcaption></figure>
    <figure class="hmt-es-photo"><img src="https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-events-pixabay-tiyatro-768x415.jpg" loading="lazy" width="768" height="415" alt="Kırmızı tiyatro perdesi; temsili kültür ve sanat görseli"><figcaption><span>KÜLTÜR & SANAT</span><strong>Sahnenin ışıkları</strong><small>Tiyatro ve gösteriler</small></figcaption></figure>
    <figure class="hmt-es-photo"><img src="https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-events-pixabay-orman-768x512.jpg" loading="lazy" width="768" height="512" alt="Orman içindeki yürüyüş yolu; temsili doğa görseli"><figcaption><span>DOĞA & KEŞİF</span><strong>Şehrin yeşil yüzü</strong><small>Yürüyüş ve açık hava</small></figcaption></figure>
  </div>
</section>`;
  const isIntro = el => el?.id==='hmt-events-editorial-intro';
  function topBannerRoot(){
    const intro=document.getElementById('hmt-events-editorial-intro');
    if(!intro) return null;
    // A nearby first showcase, not the later footer showcase.
    let next=intro.nextElementSibling;
    for(let i=0;i<3 && next;i++,next=next.nextElementSibling){
      if(next.querySelectorAll('h3').length>=2 && /Yerel İşletme Seçkisi/.test(next.textContent||'') && !/Zonguldak İlçelerini Keşfet|21 konuya göz at/.test(next.textContent||'')) return next;
    }
    return null;
  }
  function apply(){
    if(document.getElementById('hmt-events-five-sections')) return true;
    const banner=topBannerRoot();
    if(!banner || !banner.parentNode) return false;
    const dom=document.createElement('div');dom.innerHTML=markup().trim();
    banner.parentNode.insertBefore(dom.firstElementChild,banner.nextSibling);
    return true;
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',apply,{once:true}); else apply();
  window.addEventListener('load',apply,{once:true});
})();
