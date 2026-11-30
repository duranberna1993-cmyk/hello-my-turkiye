/* HMT Events editorial introduction — site changes restricted to one query route. */
(function () {
  'use strict';
  const path = window.location.pathname.replace(/\/+$/, '/');
  if (path !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(window.location.search).get('hmt_konu') !== 'events') return;
  const normalize = s => (s || '').replace(/\s+/g, ' ').replace(/&amp;/g, '&').trim();
  const match = (el, value) => normalize(el.textContent) === value;
  const $headings = () => Array.from(document.querySelectorAll('h1,h2,h3'));
  const editorial = () => `
<section id="hmt-events-editorial-intro" aria-label="Zonguldak etkinlik ve deneyim rehberi" data-hmt-motif-version="0.2.0">
  <div class="hmt-e-motif-surface">
    <div class="hmt-e-motif-mark hmt-e-motif-mark--tl" aria-hidden="true"></div>
    <div class="hmt-e-motif-mark hmt-e-motif-mark--br" aria-hidden="true"></div>
    <div class="hmt-e-motif-ribbon" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="hmt-e-eyebrow"><span class="hmt-e-eyebrow-symbol" aria-hidden="true">✦</span> ŞEHRİN RİTMİNİ KEŞFET · ZONGULDAK</div>
  <h2>Zonguldak'ta Etkinlikler, Festivaller ve Deneyimler</h2>
  <p class="hmt-e-lead">Zonguldak'ta bir gününüzü konserle tamamlayabilir, bir hafta sonunu yerel festivallere ayırabilir, başka bir gün maden kültürünün izinden giderek şehri bambaşka bir açıdan tanıyabilirsiniz. Karadeniz Ereğli'nin sahil yaşamından Devrek'in baston ustalarına, Filyos'un tarihî kıyılarından Gümeli'nin ormanlarına kadar her ilçe kendi hikâyesini sunar.</p>
  <p class="hmt-e-context">Kültür ve sanata meraklıysanız tiyatro, konser, sergi ve söyleşilere; yerel yaşamı tanımak istiyorsanız geleneksel şenliklere, yöresel lezzetlere ve el sanatlarına göz atabilirsiniz. Çocuklu aileler müze ve yaşa uygun atölyeleri, doğaseverler ise mevsime göre sahil yürüyüşlerini, mağara ve yayla keşiflerini değerlendirebilir. Zonguldak'ta yaşayanlar için de hafta sonunu farklılaştıracak pek çok seçenek vardır.</p>
  <p class="hmt-e-context">Bu rehber, yıl boyunca tanıyabileceğiniz deneyimleri belirli tarihlerde düzenlenen etkinliklerden ayrı sunar. Böylece ziyaretiniz sırasında bir festival olmasa bile ilginize, bulunduğunuz ilçeye ve zamanınıza uygun bir keşif bulabilirsiniz.</p>
    <div class="hmt-e-motif-rule" aria-hidden="true"><span></span><i>◆</i><span></span></div>
  </div>
  <div class="hmt-e-grid">
    <div class="hmt-e-panel"><span class="hmt-e-tag">KÜLTÜR · SANAT · ŞEHİR YAŞAMI</span><h3>Kültür ve Sanatla Zonguldak</h3><p>Zonguldak merkezde ve Karadeniz Ereğli'de düzenlenen konserler, tiyatro gösterileri, sergiler ve kültür buluşmaları şehir yaşamının canlı parçalarıdır. Bir akşam tiyatro izlemek, yerel sanatçıları dinlemek veya bir sergiyle Zonguldak'ın farklı yüzünü tanımak istiyorsanız kültür merkezi ve belediye programları iyi bir başlangıçtır. Etkinlik kartlarında tarih, mekân, yaş aralığı ve katılım koşulları doğrulandıkça yer alır; hangi programın size uygun olduğunu kolayca seçebilirsiniz.</p></div>
    <div class="hmt-e-panel"><span class="hmt-e-tag">FESTİVAL · DOĞA · YEREL DENEYİM</span><h3>Şehrin Festivallerinden Doğa Deneyimlerine</h3><p>Devrek Baston ve Kültür Festivali ile Karadeniz Ereğli'nin kültür-sanat buluşmaları, Zonguldak'ın yerel kimliğini tanımanın keyifli yollarıdır. Festivallerin dışında Devrek'te geleneksel baston işçiliğini, merkezde madencilik mirasını, Filyos'ta antik dönem izlerini ve uygun hava koşullarında yayla ile kıyı rotalarını keşfedebilirsiniz. Günübirlik gelenler için kısa şehir deneyimleri, tatilciler için farklı ilçelere yayılan seçenekler ve yerel halk için yeniden keşfedilecek duraklar bir aradadır.</p></div>
  </div>
  <p class="hmt-e-foot">Festival ve gösteri programları yıllara göre değişebilir. Güncel tarih, bilet, yaş sınırı ve erişilebilirlik bilgileri doğrulanmış etkinlik kayıtlarında gösterilir; henüz ilan edilmemiş programlar yaklaşan etkinlik olarak sunulmaz.</p>
</section>`;
  function groupedHeadingContainer(heading, h3a, h3b) {
    let el = heading.parentElement;
    for (let step = 0; step < 7 && el && el !== document.body; step++, el = el.parentElement) {
      if (!el.contains(h3a) || !el.contains(h3b)) continue;
      const hs = Array.from(el.querySelectorAll('h2,h3'));
      const banned = hs.some(h => /İlçelerini Keşfet|21 konuya göz at|Yerel İşletme Seçkisi/.test(normalize(h.textContent)));
      if (!banned && hs.length <= 5 && el.textContent.length < 3900) return el;
    }
    return null;
  }
  function bannerContainer(heading, original) {
    let el=heading.parentElement;
    for (let i=0;i<8 && el && el!==document.body;i++,el=el.parentElement) {
      if (el.contains(original)) break;
      const hs=Array.from(el.querySelectorAll('h2,h3'));
      const otherH2=hs.some(h => h.tagName==='H2' && h!==heading);
      const h3count=hs.filter(h=>h.tagName==='H3').length;
      if (!otherH2 && h3count>=2 && h3count<=4 && el.textContent.length<4500) return el;
    }
    return null;
  }
  function apply() {
    if (document.getElementById('hmt-events-editorial-intro')) return true;
    const hs=$headings();
    const intro=hs.find(el=>el.tagName==='H2' && match(el,'Etkinlik & Deneyimler · Zonguldak'));
    const first=hs.find(el=>el.tagName==='H3' && match(el,'Takvimi nereden takip etmeli?'));
    const second=hs.find(el=>el.tagName==='H3' && match(el,'Boş kalan zamana bir deneyim seçin'));
    if (!intro || !first || !second) return false;
    const old=groupedHeadingContainer(intro,first,second);
    if (!old) { console.warn('[HMT events] Intro grouping not verified; no changes made.'); return false; }
    const topBanner = hs.find(el => el.tagName==='H2' && match(el,'Yerel İşletme Seçkisi') && !!(el.compareDocumentPosition(intro)&Node.DOCUMENT_POSITION_FOLLOWING));
    const bannerRoot=topBanner && bannerContainer(topBanner,old);
    if (!bannerRoot || !bannerRoot.parentNode || old.contains(bannerRoot) || bannerRoot.contains(old)) {
      console.warn('[HMT events] Top banner grouping not verified; no changes made.'); return false;
    }
    const wrapper=document.createElement('div');wrapper.innerHTML=editorial().trim();const newIntro=wrapper.firstElementChild;
    // Transactional: keep original introduction, show the new one before the existing top showcase.
    bannerRoot.parentNode.insertBefore(newIntro,bannerRoot);
    old.hidden=true; old.setAttribute('aria-hidden','true');
    return true;
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',apply,{once:true}); else apply();
  window.addEventListener('load',apply,{once:true});
})();
