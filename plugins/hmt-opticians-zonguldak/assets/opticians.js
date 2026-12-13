(function(){
'use strict';
if(location.pathname.replace(/\/+$/,'/')!=='/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu')!=='opticians')return;
const base='https://hellomyturkiye.com/hmt-test/',city=base+'sehirler/zonguldak/?hmt_konu=';
const official={ism:'https://zonguldakism.saglik.gov.tr/',eyes:'https://zonguldakataturkdh.saglik.gov.tr/TR-880230/goz-hastaliklari.html',sgk:'https://sgk.gov.tr/Content/Post/29aa9928-48df-47af-9fc6-03c74da9cc0a/Optik-Gormeye-Yardimci-Malzeme-Nedir-Ne-Sekilde-Temin-Edilir-2026-01-09-03-59-14',ed:'https://www.turkiye.gov.tr/arama?aranan=Medula+Optik+Cam+ve+%C3%87er%C3%A7eve+Bilgisi+Sorgulama',mhrs:'https://www.mhrs.gov.tr/',nabiz:'https://enabiz.gov.tr/',gov:'https://www.turkiye.gov.tr/saglik-hizmetleri',titck:'https://titck.gov.tr/faaliyetalanlari/tibbicihaz/satis-merkezleri-ve-uygulama-merkezleri',signup:base+'listeleme-ekle/',login:base+'sign-in-2/'};
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
const btn=(url,text,light=false)=>'<a class="hmt-opt-btn'+(light?' hmt-opt-btn--light':'')+'" href="'+esc(url)+'"'+(/^https?:/.test(url)&&!url.startsWith(base)?' target="_blank" rel="noopener noreferrer"':'')+'>'+esc(text)+' <span aria-hidden="true">↗</span></a>';
const art=id=>'<span class="hmt-opt-art hmt-opt-art--'+id+'" aria-hidden="true"></span>';
const head=(label,title,desc,m='glasses')=>'<div class="hmt-opt-heading hmt-opt-heading--'+m+'"><span class="hmt-opt-heading__tag">'+label+'</span><h2>'+title+'</h2><p>'+desc+'</p></div>';
const sec=(id,html)=>{let e=document.createElement('section');e.id=id;e.className='hmt-opt-section';e.innerHTML=html;return e;};
const feature=(title,desc,tip,m,n)=>'<article class="hmt-opt-feature-card hmt-opt-feature-card--'+m+'">'+art(m)+'<span class="hmt-opt-feature-card__index">'+String(n).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p><div class="hmt-opt-feature-card__tip">'+tip+'</div></article>';
const portal=(title,desc,url,label,m='glasses')=>'<article class="hmt-opt-portal">'+art(m)+'<h3>'+title+'</h3><p>'+desc+'</p>'+btn(url,label,true)+'</article>';
const check=(n,title,desc)=>'<article><span>'+n+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
const faq=(n,title,desc)=>'<article><span>'+String(n).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
function init(){
 const root=document.getElementById('hmtip-topic-guide'),hero=document.querySelector('.hmtip__hero'),list=document.getElementById('hmtfood-list'),more=document.getElementById('hmtmotion-more-guides');
 if(!root||!hero||!list||!more||document.body.classList.contains('hmt-opt-premium'))return;
 const intro=root.querySelector('.hmtfood__intro'),filter=root.querySelector('.hmtfood__filter'),top=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--top)'),bottom=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--bottom)');
 if(!filter)return;
 document.body.classList.add('hmt-opt-premium');hero.classList.add('hmt-opt-hero');
 const img=hero.querySelector('img');
 if(img){img.src=base+'wp-content/uploads/2026/11/hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg';img.alt='Beyaz zemin üzerindeki farklı renk ve modelde dört gözlük çerçevesi';img.removeAttribute('srcset');img.setAttribute('fetchpriority','high');}
 const count=list.querySelectorAll('.hmtfood__card').length;
 const cover=hero.querySelector('.hmtmotion__covertext');
 if(cover)cover.innerHTML='<span class="hmtip__eyebrow">ZONGULDAK · OPTİK VE GÖZLÜK REHBERİ</span><h2>Zonguldak Optikler ve Gözlükçüler</h2><p>Gözlük camı, çerçeve veya kontakt lens arıyorsanız reçete bilgilerinizi ve kullanım ihtiyacınızı belirleyerek başlayın. Zonguldak’taki kayıtlı optik işletmelerinin konumlarına ulaşın; cam türlerini, ölçü alma, teslimat ve satış sonrası hizmet koşullarını karşılaştırın.</p><div class="hmt-opt-hero-stats"><b>'+count+'</b> işletme kaydı <span>·</span> <b>8</b> ilçe filtresi</div><nav class="hmt-opt-hero-actions" aria-label="Zonguldak optik rehberi hızlı bağlantıları">'+btn('#hmtfood-list','İşletmeleri Keşfet')+btn(base+'iletisim/','İşletmeni Tanıt',true)+'</nav>';
 if(intro)intro.remove();
 root.querySelectorAll('.hmtfood__directory-intro,details.hmtfood__supplement').forEach(e=>e.remove());
 const district=document.getElementById('hmtip-district-guide');if(district)district.remove();
 // Show ONE original opticians banner. The bottom hearing-aids banner remains in the source system.
 if(bottom)bottom.remove();
 if(top){top.classList.add('hmt-opt-native-banner');const title=top.querySelector('.hmtcb-zone h2');if(title)title.textContent='Zonguldak Optik İşletmelerini Keşfedin';const lead=top.querySelector('.hmtcb-zone-head p');if(lead)lead.textContent='Vural Optik, Zonguldak Karadeniz Optik ve CCA Optik gibi mevcut rehber kartlarının iletişim ve yol tarifi bilgilerini inceleyin.';}
 const disc=document.createElement('section');disc.id='hmt-opt-find';disc.className='hmt-opt-discovery';
 disc.innerHTML='<div class="hmt-opt-discovery__intro">'+art('glasses')+'<span class="hmt-opt-eyebrow">OPTİK İŞLETME ARAMAYA BURADAN BAŞLAYIN</span><h2>İhtiyacınıza uygun optik mağazasını nasıl bulabilirsiniz?</h2><p>Önce ilçeyi seçip kayıtlı optik mağazalarını karşılaştırın. Her işletmenin adres ve telefon bilgilerini inceleyin; gözlük camı ve çerçeve seçenekleri hakkında doğrudan bilgi alın. Üç kayıt Zonguldak’taki bütün optisyenlik müesseselerinin resmî envanteri değildir.</p><p><strong>Reçeteli gözlük arıyorsanız</strong> göz hastalıkları uzmanının düzenlediği reçeteyi ve önceki gözlüğünüzün bilgilerini hazır bulundurun. Optisyenlik hizmeti, göz hastalıkları muayenesinin veya hekim tarafından yapılan tanının yerine geçmez.</p><div class="hmt-opt-discovery__quick">'+btn('#hmt-opt-sgk','SGK ve Reçete Rehberi')+btn('#hmtfood-list','İşletme Kartlarına Git',true)+'</div></div><div class="hmt-opt-discovery__filter">'+art('route')+'<span class="hmt-opt-eyebrow">İLÇE FİLTRESİ</span><h3>İlçeye göre keşfet</h3><p>Bir ilçe seçin; sadece o ilçede rehbere kayıtlı olan optik işletmeleri gösterilsin.</p></div>';
 filter.classList.add('hmt-opt-filter');filter.querySelectorAll('br').forEach(e=>e.remove());const strong=filter.querySelector('.hmtfood__filter-row > strong');if(strong)strong.remove();disc.querySelector('.hmt-opt-discovery__filter').appendChild(filter);
 if(top)top.before(disc);else list.before(disc);
 const topics=[
 ['Tek odaklı uzak ve yakın gözlük camları','Tek odaklı camlar belirli bir görme mesafesine yönelik reçete değerleriyle hazırlanır. Günlük kullanımınızda araç sürme, okuma veya ekran karşısında çalışma gibi ihtiyaçları optisyene anlatın; cam seçimini reçete ve ölçüler temelinde değerlendirin.','Sorulacaklar: Reçete uyumu, cam malzemesi ve kullanım mesafesi.','lens'],
 ['Progresif ve çok odaklı camlar','Uzak ve yakın görme ihtiyacını bir camda birleştiren tasarımlar farklı görüş alanlarına sahip olabilir. Uygun çerçeve yüksekliği ve odak merkezi ölçüsü önemlidir. İlk kullanımda alışma süreci ve olası düzenlemeleri önceden konuşun.','Sorulacaklar: Uyum ölçümü, alışma süreci, kontrol ve değişim koşulları.','glasses'],
 ['Reçetedeki değerleri anlamak','Sferik değer, silindir, aks ve gözler arasındaki ölçüler, gözlük camının kişiye göre hazırlanmasında kullanılan bilgilerdendir. Bu değerlerin tıbbi yorumunu göz hekiminizden, ürünün teknik uygulanmasını optisyenden öğrenin.','Sorulacaklar: Reçetenin güncelliği ve ölçülerin doğruluğu.','ruler'],
 ['Yüze uygun çerçeve seçimi','Çerçevenin görünüşü kadar burun köprüsü, sap uzunluğu, ağırlığı ve yüzünüze oturuşu da önem taşır. Yanlış oturan çerçeve kayabilir veya kullanım konforunu azaltabilir. Ayarlama ve servis olanağını sorun.','Sorulacaklar: Köprü ölçüsü, sap ayarı, malzeme ve garanti.','glasses'],
 ['İnceltilmiş, kaplamalı ve renk değiştiren camlar','Camların ağırlık, kalınlık, çizilmeye karşı yüzey dayanımı ve ışıkta değişen özellikleri farklı olabilir. Antirefle veya mavi ışık filtresi gibi özellikleri satın alırken vaat edilen yararı, fiyat farkını ve kanıt düzeyini sorun.','Sorulacaklar: Cam indeksi, kaplama koşulları ve yazılı ürün bilgisi.','lens'],
 ['Güneş gözlüklerinde UV koruması','Gözlük camının koyu olması tek başına UV korumasını göstermez. Ürünün UV koruma bilgilerini ve güvenilir satış belgelerini kontrol edin; güneş gözlüğünün numaralı cam gereksinimi varsa reçeteye uygun seçenekleri değerlendirin.','Sorulacaklar: UV koruma işareti, cam türü ve garanti.','sun'],
 ['Kontakt lens ve güvenli kullanım','Kontakt lens kişiye uygun tıbbi değerlendirme ve kullanım eğitimi gerektirir. Lens türü, uygunluğu, değiştirme süresi ve temizlik talimatlarını göz sağlığı uzmanıyla doğrulayın. Lensleri musluk suyuyla yıkamak gibi yanlış uygulamalar enfeksiyon riskini artırabilir.','Sorulacaklar: Reçete, uygunluk, bakım solüsyonu ve takip.','shield'],
 ['Çocuklar için gözlük seçimi','Çocuk gözlüklerinde hafiflik, sağlamlık, burun oturuşu ve çerçevenin doğru merkezlenmesi kullanım kolaylığını etkiler. Çocuğun reçetesine uygun cam ve gerektiğinde takip kontrolü için göz hekimi ve optisyenle görüşün.','Sorulacaklar: Yaşa uygun ölçü, dayanıklılık ve ayar hizmeti.','family']
 ];
 const types=sec('hmt-opt-types',head('GÖZLÜK VE OPTİK ÜRÜNLERİ','Gözlük camı ve çerçeve seçeneklerini tanıyın','Optik ürünler yalnızca model ve fiyat farkıyla ayrılmaz. Reçeteye uygunluk, merkezleme, kullanım konforu ve satış sonrası hizmet, gözlükten beklediğiniz yararı belirler. Bu başlıklar listelenen üç işletmenin hepsinde aynı ürünün bulunduğunu göstermez.','glasses')+'<div class="hmt-opt-guides">'+topics.map((x,i)=>feature(...x,i+1)).join('')+'</div>');if(top)top.before(types);else list.before(types);
 const publicEye=sec('hmt-opt-public',head('GÖZ SAĞLIĞI VE MUAYENE','Zonguldak’ta göz muayenesi için resmî başvuru yolları','Gözlük satın almakla göz hastalığını değerlendirmek aynı işlem değildir. Ani görme değişikliği, ağrı veya yeni başlayan yakınmalarda göz hastalıkları uzmanının değerlendirmesi gerekebilir. Güncel poliklinik ve hekim randevularını resmî kanallardan kontrol edin.','heart')+'<div class="hmt-opt-portal-grid">'+
 portal('Zonguldak Atatürk Devlet Hastanesi · Göz Hastalıkları','Merkezde bulunan göz hastalıkları biriminin resmî hizmet açıklamasını inceleyin. Hekim ve güncel poliklinik randevusunu MHRS’den kontrol edin.',official.eyes,'Göz Hastalıkları Birimi','heart')+
 portal('MHRS · Göz hastalıkları randevusu','Sağlık Bakanlığına bağlı uygun kamu sağlık kuruluşlarında göz hastalıkları muayene seçeneklerini ve uygun randevuları arayın.',official.mhrs,'MHRS Randevu','clock')+
 portal('Zonguldak İl Sağlık Müdürlüğü','İldeki sağlık tesisleri, resmî duyurular ve hizmet birimleri hakkında güncel bilgileri yetkili kurumdan inceleyin.',official.ism,'Resmî İl Sağlık Sitesi','shield')+
 '</div><div class="hmt-opt-publicnote"><strong>İlçelerde göz muayenesi:</strong> Ayrı turistik ilçe kartları açılmıyor. Kamu göz polikliniklerinin hangi hastane ve tarihlerde hizmet verdiğini MHRS’den kontrol edin; her ilçede ayrı göz hastanesi bulunduğu varsayılmaz.</div>');if(top)top.after(publicEye);else types.after(publicEye);
 const choice=sec('hmt-opt-choice',head('SATIN ALMADAN ÖNCE','Gözlük seçerken dört önemli kontrol','Gözlüğünüzü uzun süre rahat kullanabilmek için cam özelliklerini ve fiyatı birlikte değerlendirin. Sipariş verirken sonradan değiştirilmesi güç ölçü ve hizmet ayrıntılarını önceden netleştirin.','ruler')+'<div class="hmt-opt-checklist__grid">'+
 check('I','Reçeteyi ve kullanım amacını doğrulayın','Göz hekiminizin verdiği reçeteyi ve varsa eski cam değerlerini yanınıza alın. Uzak, yakın veya çok odaklı kullanım gereksinimini belirtin.')+
 check('II','Çerçeveyi deneyin, merkezleme ölçüsü alın','Burun, kulak ve şakak bölgesindeki oturuşu kontrol edin. Camın odak noktası ve kişisel ölçülerine göre uygun hazırlama yapılacağını öğrenin.')+
 check('III','Ürün özelliklerini ve toplam bedeli yazılı alın','Camın markası, malzemesi, kaplaması, çerçeve, işçilik ve varsa SGK/ilave ödeme ayrımını yazılı olarak netleştirin.')+
 check('IV','Teslimat ve düzeltme hizmetini sorun','Teslim süresini, adaptasyon dönemi olabilecek cam türlerini, çerçeve ayarını ve garanti/değişim koşullarını mağazadan öğrenin.')+
 '</div>');list.before(choice);
 const sgk=sec('hmt-opt-sgk',head('REÇETE VE SGK HAKLARI','Gözlük camı ve çerçeve desteğini doğru kontrol edin','SGK’nın görmeye yardımcı tıbbi malzeme ödemeleri belirli reçete, sözleşmeli müessese ve güncel Sağlık Uygulama Tebliği koşullarına bağlıdır. Gözlük veya kontakt lens için hak sahipliği ürün türüne göre değişebilir; bu nedenle herhangi bir sabit ödeme tutarı yazmıyoruz.','shield')+'<div class="hmt-opt-portal-grid">'+
 portal('SGK · Optik malzeme temini','Çerçeve, tek veya çok odaklı cam, özel görmeye yardımcı malzeme ve reçeteye ilişkin SGK bilgilendirmesini okuyun.',official.sgk,'SGK Açıklamasını Aç','glasses')+
 portal('e-Devlet · MEDULA Optik sorgulama','Kişisel hesabınızdan cam ve çerçeve kayıt veya hak bilgisi sorgulama hizmetini bulun. Bu bağlantı ürün satışı başlatmaz.',official.ed,'Optik Sorgulama Hizmeti','file')+
 portal('TİTCK · Optisyenlik mevzuatı','Optisyenlik müesseselerinin resmî ruhsatlandırma ve satış/uygulama koşullarına ilişkin kurum bilgilendirmesini inceleyin.',official.titck,'TİTCK Resmî Bilgiler','shield')+
 '</div><div class="hmt-opt-publicnote"><strong>Reçete notu:</strong> Resmî başvuru ve reçete geçerlilik süreleri değişebilir. Gözlük temininden önce güncel şartları SGK ve sözleşmeli optik işletmesinden doğrulayın.</div>');choice.after(sgk);
 list.classList.add('hmt-opt-directory');const listTitle=list.querySelector('h2');if(listTitle)listTitle.textContent='Zonguldak’ta Kayıtlı Optik İşletmeleri';
 // Optikler: only the listing identified by its zng-059 category image gets
 // the editorial label requested by the owner. Other cards and banners stay unchanged.
 const hmt059Card=Array.from(list.querySelectorAll('.hmtfood__card')).find(card =>
   Array.from(card.querySelectorAll('img,source')).some(el =>
     (el.getAttribute('src')||'').includes('zng-059.webp') ||
     (el.getAttribute('srcset')||'').includes('zng-059.webp')
   ) || card.innerHTML.includes('zng-059.webp')
 );
 if(hmt059Card){
   const badge=hmt059Card.querySelector('.hmtfood__listing-label');
   if(badge && /AYLIK\s+ÜYELİK\s+AVANTAJLARI/i.test(badge.textContent.trim())){
     badge.textContent='HELLO MY TÜRKİYE';
   }
 }

 const care=sec('hmt-opt-care',head('KULLANIM VE BAKIM','Gözlük ve lenslerin kullanım ömrünü koruyun','Doğru temizlik, saklama ve zamanında ayarlama yalnızca görünümü değil kullanım konforunu da etkiler. Farklı malzemeler için üretici tavsiyesi değişebileceğinden genel temizlik kurallarını ürün talimatlarıyla birlikte değerlendirin.','case')+'<div class="hmt-opt-guides">'+[
 feature('Gözlük camı temizliği','Önce camda birikmiş toz ve partiküllerin uzaklaştırılmasına dikkat edin. Ürüne uygun mikrofiber bez ve tavsiye edilen temizlik yöntemi kullanın; aşındırıcı malzemeler kaplamayı bozabilir.','Hatırlatma: Cam kaplamasına uygun bakım talimatını isteyin.','lens',1),
 feature('Çerçeve ayarı ve saklama','Gözlüğü sert bir kılıfta saklamak ve tek elle zorlayarak çıkarmamak deformasyonu azaltmaya yardımcı olabilir. Gevşeme veya kayma varsa çerçeveyi kendiniz bükmeden optisyenden ayarlama isteyin.','Hatırlatma: Vidalama ve sap ayarı için servis koşullarını sorun.','case',2),
 feature('Kontakt lens hijyeni ve göz uyarıları','Lens takıp çıkarırken el hijyeni ve önerilen solüsyon önemlidir. Ağrı, belirgin kızarıklık veya görme azalmasında lensi çıkarıp gecikmeden sağlık değerlendirmesi alın.','Hatırlatma: Lensin takılma ve yenilenme programına uyun.','shield',3)
 ].join('')+'</div>');list.after(care);
 const officialSec=sec('hmt-opt-official',head('RESMÎ SAĞLIK İŞLEMLERİ','Göz sağlığı ve kişisel kayıtlar için güvenilir bağlantılar','Muayene ve kişisel tıbbi kayıt işlemlerini optik mağazasından değil ilgili resmî sistemlerden yürütün. Her bağlantı farklı bir işlem içindir; mağaza stok, rezervasyon veya ödeme işlemi burada yapılmaz.','file')+'<div class="hmt-opt-portal-grid">'+
 portal('e-Nabız · Sağlık kayıtları','Mevcut göz muayenesi kayıtlarınız, reçeteleriniz ve tetkik sonuçlarınız için kişisel hesabınızı kullanın.',official.nabiz,'e-Nabız’a Git','file')+
 portal('MHRS · Göz muayenesi','Kamu göz hastalıkları polikliniklerinde uygun randevu arayın ve planlayın.',official.mhrs,'MHRS’ye Git','clock')+
 portal('e-Devlet · Sağlık hizmetleri','SGK ve Sağlık Bakanlığına bağlı elektronik işlemlere resmî hizmetler sayfasından geçin.',official.gov,'e-Devlet Sağlık','shield')+
 portal('Zonguldak İl Sağlık Müdürlüğü','İl ve ilçe kamu sağlık tesislerinin resmî iletişim ve duyurularını takip edin.',official.ism,'İl Sağlık Müdürlüğü','heart')+
 '</div>');care.after(officialSec);
 const emergency=sec('hmt-opt-emer',head('ACİL DURUM VE İLETİŞİM','Görme kaybında acil yardım ile danışma hattını ayırın','Ani görme kaybı, ciddi göz yaralanması veya hayati risk oluşturan durumlar acil tıbbi değerlendirme gerektirir. Rutin optik alışverişi ve reçete görüşmeleri ise acil çağrı hattının konusu değildir.','heart')+'<div class="hmt-opt-emergency-grid">'+
 '<article class="hmt-opt-emergency-card">'+art('heart')+'<span class="hmt-opt-emergency-card__eyebrow">ACİL ÇAĞRI MERKEZİ</span><h3>112</h3><strong>Hayati tehlike ve acil ambulans ihtiyacı</strong><p>Ciddi yaralanma veya acil tıbbi tehlikede 112’yi arayın. Ani görme kaybı veya ciddi göz şikâyetlerinde gecikmeden acil sağlık değerlendirmesi alın.</p>'+btn('tel:112','112’yi Ara',true)+'</article>'+
 '<article class="hmt-opt-emergency-card hmt-opt-emergency-card--184">'+art('shield')+'<span class="hmt-opt-emergency-card__eyebrow">SAĞLIK BAKANLIĞI İLETİŞİM MERKEZİ</span><h3>184 <small>SABİM</small></h3><strong>Sağlık hizmetlerine ilişkin bilgi ve başvurular</strong><p>Sağlık hizmetlerine yönelik öneri, bilgi talebi veya şikâyetleri 184 SABİM üzerinden iletin. Bu hat göz hastalıkları acil müdahale veya optik mağaza sipariş hattı değildir.</p>'+btn('tel:184','184 SABİM’i Ara',true)+'</article>'+
 '</div>');officialSec.after(emergency);
 const questions=[
 ['Optisyenlik müessesesi göz muayenesi yapar mı?','Göz hastalığı tanı ve tedavisi göz sağlığı hekimi tarafından yürütülür. Optik işletmeleri reçeteye uygun cam ve çerçeve temini ve teknik uyarlama hizmetleri sunar.'],
 ['Reçetesiz numaralı gözlük alabilir miyim?','Reçeteli gözlük camı seçimi için güncel hekim reçetesi ve uygun ölçü temel alınmalıdır. Reçete süresi ve SGK koşullarını sözleşmeli optikle kontrol edin.'],
 ['Progresif camların alışma süresi var mı?','Kişiye ve tasarıma göre alışma süreci değişebilir. Ölçü, çerçeve konumu ve kullanım koşulları uygun değilse optisyene geri başvurun.'],
 ['SGK gözlük camı ve çerçeve bedelini karşılar mı?','Hak sahipliği, reçete, ürün türü ve güncel SUT koşullarına bağlıdır. SGK’nın resmî açıklamasını ve e-Devlet MEDULA Optik hizmetini inceleyin.'],
 ['Kontakt lensi reçetesiz seçmek uygun mudur?','Kontakt lens seçimi göz sağlığı değerlendirmesi, uygunluk ve hijyen eğitimi gerektirir. Özellikle ilk kullanımda göz hastalıkları uzmanının görüşünü alın.'],
 ['UV korumalı güneş gözlüğünü nasıl kontrol ederim?','Camın yalnızca koyu renkli olması UV koruması kanıtı değildir. Ürünün teknik koruma bilgisini, üretici belgelerini ve satıcı açıklamasını isteyin.'],
 ['Gözlüğün camında çizik veya çerçevesinde gevşeme olursa ne yapmalıyım?','Ürün bakım ve garanti koşullarını mağazadan öğrenin. Camı aşındırıcı maddeyle temizlemeyin; çerçeve ayarını uygun ekipmanla optisyene yaptırın.'],
 ['Bir ilçedeki tüm optik mağazaları burada listeleniyor mu?','Hayır. Sayfadaki işletmeler kayıtlı profillerle sınırlıdır. Filtre, yalnızca mevcut kayıtları listeler; o ilçedeki tüm müesseseleri temsil etmez.']
 ];
 const faqsec=sec('hmt-opt-faq',head('SIK SORULAN SORULAR','Zonguldak optik ve gözlük rehberi hakkında sorular','Gözlük reçeteleri, cam seçimi, SGK desteği, kontakt lens ve çerçeve bakımı konusunda sık sorulan konuların anlaşılır açıklamaları.','help')+'<div class="hmt-opt-faq-grid">'+questions.map((a,i)=>faq(i+1,...a)).join('')+'</div>');emergency.after(faqsec);
 const related=[
 ['Medikal','medical','Tıbbi cihazlar, hasta bakım ve ortopedik ürünler için işletme rehberi.','shield'],
 ['Sağlık','health','Hastaneler, göz muayenesi dahil kamu sağlık hizmetleri ve MHRS.','heart'],
 ['Eczaneler','pharmacies','Eczane adresleri, ilaç temini ve resmî nöbetçi eczane bilgileri.','pill'],
 ['Özel Klinikler','private_clinics','Özel hastane ve klinik hizmetlerinin iletişim ve başvuru rehberi.','file'],
 ['Diş Sağlığı','dentistry','Ağız ve diş sağlığı merkezleri ile bakım ve tedavi seçenekleri.','tooth'],
 ['Psikoloji','psychology','Psikolojik destek ve ruh sağlığı alanındaki başvuru seçenekleri.','brain'],
 ['İşitme Cihazları','hearing_aids','İşitme cihazı ve uygulama merkezlerinin hizmet ve iletişim rehberi.','hearing']
 ];
 const moreGuides=sec('hmt-opt-related',head('SAĞLIK REHBERLERİ','İhtiyacınıza göre diğer sağlık başlıklarına geçin','Gözlük seçimi ve göz sağlığıyla bağlantılı olabilecek diğer sağlık işletmeleri ve hizmetlerine kendi özgün rehberlerinden ulaşın. Optikler sayfası kendisine yeniden yönlendirme yapmaz.','glasses')+'<nav class="hmt-opt-related-grid" aria-label="İlgili sağlık rehberleri">'+related.map((x,i)=>'<a class="hmt-opt-related-card" href="'+city+x[1]+'">'+art(x[3])+'<span>'+String(i+1).padStart(2,'0')+'</span><h3>'+x[0]+'</h3><p>'+x[2]+'</p><strong>Rehberi Aç ↗</strong></a>').join('')+'</nav>');faqsec.after(moreGuides);
 const register=document.createElement('section');register.className='hmt-opt-register';register.innerHTML='<div><span class="hmt-opt-eyebrow">ZONGULDAK · İŞLETMELER İÇİN</span><h2>Optik işletmenizin rehber kaydını yönetin</h2><p>Optisyenlik müessesenizi rehbere ücretsiz ekleyebilir veya mevcut işletme kartınızı sahiplenmek için başvurabilirsiniz. İşletmenizin iletişim ve faaliyet bilgilerini doğru girin; kayıt doğrulaması yönetici kontrolüne tabidir.</p></div><nav>'+btn(official.signup,'İşletmeni Ücretsiz Ekle',true)+btn(official.login,'İşletme Girişi',true)+'</nav>';more.before(register);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
