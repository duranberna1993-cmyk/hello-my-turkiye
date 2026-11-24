(function(){
'use strict';
if(location.pathname.replace(/\/+$/,'/')!=='/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu')!=='private_clinics')return;
const base='https://hellomyturkiye.com/hmt-test/', city=base+'sehirler/zonguldak/?hmt_konu=';
const links={private:'https://zonguldakism.saglik.gov.tr/TR-42471/ozel-hastaneler.html', ism:'https://zonguldakism.saglik.gov.tr/', nabiz:'https://enabiz.gov.tr/', mhrs:'https://www.mhrs.gov.tr/', public:'https://www.turkiye.gov.tr/saglik-bakanligi', sgk:'https://www.sgk.gov.tr/', register:base+'listeleme-ekle/', login:base+'sign-in-2/'};
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]});}
function btn(href,label,light){return '<a class="hmt-clinic-btn'+(light?' hmt-clinic-btn--light':'')+'" href="'+esc(href)+'"'+(/^https?:/.test(href)&&!href.startsWith(base)?' target="_blank" rel="noopener noreferrer"':'')+'>'+esc(label)+' <span aria-hidden="true">↗</span></a>';}
function art(type){return '<span class="hmt-clinic-art hmt-clinic-art--'+type+'" aria-hidden="true"></span>';}
function heading(tag,title,description,type){return '<div class="hmt-clinic-heading hmt-clinic-heading--'+type+'"><span class="hmt-clinic-heading__tag">'+tag+'</span><h2>'+title+'</h2><p>'+description+'</p><span class="hmt-clinic-heading__ornament" aria-hidden="true"></span></div>';}
function section(id,html,classes){const s=document.createElement('section');s.id=id;s.className='hmt-clinic-section'+(classes?' '+classes:'');s.innerHTML=html;return s;}
function feature(name,description,tip,motif,index){return '<article class="hmt-clinic-feature-card hmt-clinic-feature-card--'+motif+'">'+art(motif)+'<span class="hmt-clinic-feature-card__index">'+String(index).padStart(2,'0')+'</span><h3>'+name+'</h3><p>'+description+'</p><div class="hmt-clinic-feature-card__tip">'+tip+'</div></article>';}
function officialCard(name,description,href,label,motif){return '<article class="hmt-clinic-portal">'+art(motif)+'<h3>'+name+'</h3><p>'+description+'</p>'+btn(href,label,true)+'</article>';}
function infoCard(n,h,description){return '<article><span>'+n+'</span><h3>'+h+'</h3><p>'+description+'</p></article>';}
function faqCard(n,question,answer){return '<article><span>'+String(n).padStart(2,'0')+'</span><h3>'+question+'</h3><p>'+answer+'</p></article>';}
function ready(){
const root=document.getElementById('hmtip-topic-guide'),cover=document.querySelector('.hmtip__hero'),directory=document.getElementById('hmtfood-list'),more=document.getElementById('hmtmotion-more-guides');
if(!root || !cover || !directory || !more){return;}
if(document.body.classList.contains('hmt-clinic-premium'))return;
const intro=root.querySelector('.hmtfood__intro'),filter=root.querySelector('.hmtfood__filter');
const top=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--top)'),bottom=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--bottom)');
if(!filter || !top)return;
document.body.classList.add('hmt-clinic-premium');
cover.classList.add('hmt-clinic-hero');
const image=cover.querySelector('img');
if(image){image.src=base+'wp-content/uploads/2026/11/hmt-zonguldak-ozel-klinikler-giris-pexels-sparkphotopro-10711075.jpg';image.alt='Klinik ortamında çalışan sağlık personeli, temsili fotoğraf';image.removeAttribute('srcset');image.setAttribute('fetchpriority','high');}
const coverText=cover.querySelector('.hmtmotion__covertext');
if(coverText)coverText.innerHTML='<span class="hmtip__eyebrow">ZONGULDAK · ÖZEL KLİNİKLER VE SAĞLIK KURULUŞLARI</span><h2>Zonguldak Özel Klinikler ve Özel Hastaneler</h2><p>Zonguldak’ta özel sağlık kuruluşu ararken yalnızca konuma değil, ihtiyaç duyduğunuz uzmanlık alanına ve kurumun hizmet kapsamına da bakın. Kayıtlı hastanelerin iletişim bilgilerini inceleyin; randevu, ücret ve hekim uygunluğunu doğrudan kurumdan doğrulayın.</p><div class="hmt-clinic-hero-stats"><b>3</b> işletme kaydı <span>·</span> <b>8</b> ilçe filtresi</div><nav class="hmt-clinic-hero-actions" aria-label="Özel klinikler hızlı bağlantılar">'+btn('#hmtfood-list','İşletmeleri Keşfet',false)+btn(links.register,'İşletmeni Ücretsiz Ekle',true)+'</nav>';
if(intro)intro.remove();
root.querySelectorAll('.hmtfood__directory-intro,details.hmtfood__supplement').forEach(function(el){el.remove()});
const oldDistrict=document.getElementById('hmtip-district-guide');if(oldDistrict)oldDistrict.remove();
if(bottom)bottom.remove();
top.classList.add('hmt-clinic-native-banner');
const bannerHeader=top.querySelector('.hmtcb-zone h2');if(bannerHeader)bannerHeader.textContent='Zonguldak’taki Özel Sağlık Kuruluşlarını İnceleyin';
const bannerLead=top.querySelector('.hmtcb-zone-head p');if(bannerLead)bannerLead.textContent='Rehberimizde kayıtlı üç özel hastanenin profil, telefon ve yol tarifi bilgilerine göz atın. Hizmet ve randevu durumunu kurumla teyit edin.';
const discovery=document.createElement('section');discovery.id='hmt-clinic-find';discovery.className='hmt-clinic-discovery';
discovery.innerHTML='<div class="hmt-clinic-discovery__intro">'+art('route')+'<span class="hmt-clinic-eyebrow">ÖZEL SAĞLIK KURUMU ARAMAYA BURADAN BAŞLAYIN</span><h2>Size uygun klinik veya hastaneyi nasıl seçebilirsiniz?</h2><p>Önce bulunduğunuz ilçeyi seçerek kayıtlı kuruluşları daraltın. Kartlarda adres, telefon ve yol tarifi bilgilerini bulabilirsiniz. Buradaki üç kayıt özel hastanelere aittir; tüm bağımsız klinikleri veya Zonguldak’taki her uzmanlık alanını kapsamaz.</p><p><strong>İlk görüşmeden önce</strong> aradığınız branşın, hekimin ve randevu türünün kurumda sunulup sunulmadığını öğrenin. Kurum adının bu listede bulunması, belirli bir tedavinin veya işlemin yapılabildiğini garanti etmez.</p><div class="hmt-clinic-discovery__quick">'+btn(links.private,'Resmî Özel Hastane Listesi')+btn('#hmtfood-list','İşletme Kartlarına Git',true)+'</div></div><div class="hmt-clinic-discovery__filter">'+art('shield')+'<span class="hmt-clinic-eyebrow">İLÇE FİLTRESİ</span><h3>İlçeye göre keşfet</h3><p>İlçenizi seçin; yalnızca rehberde kayıtlı özel sağlık kuruluşları listelensin.</p></div>';
filter.classList.add('hmt-clinic-filter');filter.querySelectorAll('br').forEach(function(e){e.remove()});const oldStrong=filter.querySelector('.hmtfood__filter-row > strong');if(oldStrong)oldStrong.remove();
discovery.querySelector('.hmt-clinic-discovery__filter').appendChild(filter);
top.before(discovery);

const services=[
['Dahiliye ve genel sağlık değerlendirmesi','İç hastalıkları poliklinikleri, çeşitli yakınmaların ilk uzman değerlendirmesi ve kronik hastalık takiplerinde başvurulan alanlardan biridir. Uzmanlık dalı ile hekimin muayene günlerini önceden teyit edin.','Sorulacaklar: Uzman hekim, muayene randevusu ve takip düzeni.','file'],
['Kardiyoloji ve kalp-damar izlemi','Kalple ilgili şikâyetlerin uzman değerlendirmesi ve gerekli görülen tetkiklerin planlanması kardiyoloji alanına girer. EKG, EKO veya efor testi gibi işlemlerin her kurumda aynı kapsamda olmadığını unutmayın.','Sorulacaklar: Branş, tetkik altyapısı ve sonuç görüşmesi.','heart'],
['Dermatoloji ve cilt sağlığı','Cilt, saç ve tırnakla ilgili sorunlarda dermatoloji uzmanlığını araştırın. Estetik amaçlı işlemlerle tıbbi tanı ve tedaviyi ayırın; işlem öncesi hekim, yetki ve olası riskler hakkında bilgi alın.','Sorulacaklar: Uzmanlık, uygulama kapsamı ve kontrol randevusu.','shield'],
['Kadın hastalıkları ve gebelik izlemi','Kadın sağlığı muayeneleri, gebelik kontrolleri ve doğuma ilişkin değerlendirmeler farklı hizmetlerdir. Muayenenin hangi binada yapıldığını ve doğum hizmeti gereksiniminde kurumun altyapısını öğrenin.','Sorulacaklar: Muayene, izlem ve doğum hizmeti ayrımı.','family'],
['Çocuk sağlığı ve hastalıkları','Bebeklik, çocukluk ve ergenlik dönemi hastalıklarının muayene ve takibi için çocuk sağlığı uzmanına başvurulur. Yaş grubuna uygun hekim ve güncel randevu seçeneklerini kontrol edin.','Sorulacaklar: Yaş kabulü, uzman hekim ve kontrol planı.','heart'],
['Ortopedi ve hareket sistemi','Kemik, eklem, kas ve bağlarla ilgili şikâyetlerde ortopedi birimi değerlendirilebilir. Cerrahi gerektiren işlemler, rehabilitasyon ve görüntüleme imkânları kurumdan kuruma değişir.','Sorulacaklar: Muayene, görüntüleme ve yönlendirme imkânı.','monitor'],
['Fizik tedavi ve rehabilitasyon','Hareket kabiliyeti, ağrı ve işlevsel iyileşmeye ilişkin programlar uzman değerlendirmesiyle planlanır. Seans süresi, ekipman, uzman kadro ve rehabilitasyonun uygulandığı birimi önceden öğrenin.','Sorulacaklar: Hekim değerlendirmesi, seans ve fiziki erişim.','family'],
['Göz, KBB ve tanısal hizmetler','Göz hastalıkları, kulak burun boğaz muayeneleri ve laboratuvar veya görüntüleme hizmetleri ayrı birimlerdir. İhtiyacınız olan tetkikin aynı yerde yapılıp yapılmadığını önceden sorun.','Sorulacaklar: Branş, cihaz, sonuç süresi ve ek ücret.','clock']
];
const types=section('hmt-clinic-types',heading('KLİNİK TÜRLERİ VE UZMANLIKLAR','Hangi sağlık hizmetini nerede aramalısınız?','Özel sağlık kurumları aynı hizmetleri sunmaz. Muayene alanlarını tanımak doğru branşa ulaşmayı kolaylaştırır; aşağıdaki başlıklar mevcut üç hastanede bu branşların bulunduğu iddiası değildir.','shield')+'<div class="hmt-clinic-guides">'+services.map(function(v,i){return feature(v[0],v[1],v[2],v[3],i+1)}).join('')+'</div>','hmt-clinic-types');
top.before(types);

const choose=section('hmt-clinic-choice',heading('KURUM SEÇİM REHBERİ','Özel hastane ile bağımsız klinik arasındaki fark','Özel hastaneler çok sayıda branş ve birimi barındırabilir; bağımsız muayenehane veya polikliniklerin yetki, kadro ve işlem kapsamı farklıdır. Doğru kurumu seçerken tabeladan çok ihtiyacınıza uygun hizmeti araştırın.','file')+
'<div class="hmt-clinic-checklist__grid">'+
infoCard('I','Kurumun türünü ve yetkisini öğrenin','Özel hastane, tıp merkezi, poliklinik ve muayenehane farklı kuruluş türleridir. Ruhsat ve hizmet kapsamıyla ilgili resmî kayıtları karşılaştırın.')+
infoCard('II','Hekim ve branş bilgisini netleştirin','Randevudan önce uzmanlık alanını, hekimin o gün görevde olup olmadığını ve ilk muayene ile kontrol süreçlerini sorun.')+
infoCard('III','Tetkikin nerede yapılacağını sorun','Laboratuvar, ultrason, MR veya başka bir inceleme gerekiyorsa işlemin aynı kuruluşta mı, ayrı bir merkezde mi yapılacağını öğrenin.')+
infoCard('IV','Erişim ve takip koşullarını değerlendirin','Ulaşım, engelli erişimi, sonuçların teslim yöntemi ve kontrol muayenesinin süresi de kurum seçiminin parçasıdır.')+
'</div>','hmt-clinic-checklist');
directory.before(choose);

const finance=section('hmt-clinic-finance',heading('RANDEVU, ÜCRET VE GÜVENCE','Muayene öncesi mali ve idari ayrıntıları öğrenin','Özel sağlık kuruluşlarında fiyatlar ve sigorta kapsamı sunulan hizmete göre değişir. Randevu oluştururken toplam ücretin hangi işlemleri içerdiğini açıkça öğrenmek sonradan yaşanabilecek belirsizlikleri azaltır.','shield')+
'<div class="hmt-clinic-guides">'+[
feature('SGK anlaşması ve kapsam','Kurumun ve başvuracağınız branşın SGK ile anlaşma durumunu, ilave ücret ihtimalini ve güncel koşulları doğrudan kurumdan ve SGK’dan kontrol edin.','Kontrol: Anlaşma, katılım payı ve olası ilave ücretler.','shield',1),
feature('Tamamlayıcı veya özel sağlık sigortası','Poliçenizin muayene, tetkik ve ayakta tedavi kapsamını sigorta şirketiyle teyit edin. Anlaşmalı kurum olması her işlemin otomatik karşılandığı anlamına gelmez.','Kontrol: Poliçe, provizyon ve istisnalar.','file',2),
feature('Tetkik ve kontrol ücretleri','İlk muayeneye ek görüntüleme, laboratuvar, girişimsel işlem ya da kontrol muayenesi için ayrıca ücret istenip istenmeyeceğini yazılı olarak sorun.','Kontrol: Paket kapsamı, fiyat belgesi ve fatura.','monitor',3)
].join('')+'</div><div class="hmt-clinic-sgk"><strong>SGK ve ödeme bilgileri:</strong> Geri ödeme, başvuru ve ilave ücret kuralları değişebilir. Güncel şartlar için '+btn(links.sgk,'SGK Resmî Bilgi',true)+' bağlantısını kullanın. Bu sayfa fiyat teklifi veya sigorta provizyonu sunmaz.</div>','hmt-clinic-finance');
directory.before(finance);

const listTitle=directory.querySelector('h2');if(listTitle)listTitle.textContent='Zonguldak’ta Kayıtlı Özel Hastaneler';
directory.classList.add('hmt-clinic-directory');
const rights=section('hmt-clinic-rights',heading('HASTA HAKLARI VE GÜVENLİ HİZMET','Muayene sırasında nelere dikkat etmelisiniz?','Sağlık hizmeti alırken bilgilendirilmek, tıbbi işlemin amacını ve olası risklerini anlamak, kişisel verilerin korunmasını istemek ve gerekli belgeleri edinmek önemlidir. Özel kuruluşlarda da hasta hakları ve resmî başvuru yolları geçerlidir.','heart')+
'<div class="hmt-clinic-guides">'+[
feature('Aydınlatılmış onam ve bilgilendirme','Önerilen tetkik veya işlemin gerekçesini, alternatifleri ve olası sonuçları anlaşılır biçimde sorun. İmzalayacağınız belgeleri okumadan karar vermeyin.','Hatırlatma: Kişiye özel tıbbi kararı hekimle değerlendirin.','file',1),
feature('Sağlık kayıtları ve mahremiyet','Tahlil sonuçları, raporlar ve muayene verileri özel nitelikli kişisel verilerdir. Sonuçların teslim yöntemiyle verilerinizin kimlerle paylaşılacağını öğrenin.','Hatırlatma: Belgelerinizi yalnızca güvenilir kanallarla paylaşın.','shield',2),
feature('Şikâyet ve hasta hakları başvurusu','Önce kurumun hasta hakları birimiyle görüşebilir, sağlık hizmetleriyle ilgili bildirimlerinizi 184 SABİM ve ilgili resmî kanallara iletebilirsiniz.','Hatırlatma: Başvuru tarihi ve belgeleri saklayın.','heart',3)
].join('')+'</div>','hmt-clinic-rights');
directory.after(rights);

const digital=section('hmt-clinic-official',heading('RESMÎ SAĞLIK BAĞLANTILARI','Güvenilir işlemler için doğrudan resmî kanallara geçin','Özel hastane listeleri, kişisel sağlık kayıtları, kamu hastanesi randevuları ve genel sağlık hizmetleri için doğru sistemi kullanın. Her bağlantı farklı bir amaca hizmet eder; bu sayfadan doğrudan muayene rezervasyonu veya ödeme yapılmaz.','file')+
'<div class="hmt-clinic-portal-grid">'+
officialCard('Zonguldak İl Sağlık Müdürlüğü','Zonguldak’taki resmî sağlık tesisi duyurularını ve ildeki özel hastaneler envanterini inceleyin.',links.private,'Özel Hastaneler Listesi','shield')+
officialCard('e-Nabız','Mevcut sağlık kayıtlarınıza, tahlil ve görüntüleme sonuçlarınıza kişisel hesabınız üzerinden erişin.',links.nabiz,'e-Nabız’a Git','monitor')+
officialCard('MHRS ve Alo 182','Sağlık Bakanlığına bağlı uygun kamu sağlık kuruluşlarındaki muayene randevularını yönetin; özel hastane randevusu yerine geçmez.',links.mhrs,'MHRS’ye Git','clock')+
officialCard('e-Devlet Sağlık Hizmetleri','Sağlık Bakanlığıyla ilgili elektronik kamu hizmetlerine ve kişisel işlemlere resmî kapıdan ulaşın.',links.public,'e-Devlet’e Git','file')+
'</div><div class="hmt-clinic-sgk"><strong>Kurumların güncel listesi:</strong> Özel sağlık kuruluşlarının faaliyet ve hizmet bilgileri değişebilir. '+btn(links.ism,'Zonguldak İl Sağlık Müdürlüğü',true)+' sayfasını kontrol edin.</div>','hmt-clinic-official');
rights.after(digital);

const emergency=section('hmt-clinic-emergency',heading('ACİL SAĞLIK VE İLETİŞİM','Acil yardım ve sağlık başvuruları farklı hatlarda','Hayati tehlike varsa özel hastane randevusu aramak yerine 112 Acil Çağrı Merkezi’ne başvurun. Sağlık hizmetlerinin işleyişiyle ilgili soru, öneri ve şikâyetler için 184 SABİM ayrı bir iletişim kanalıdır.','heart')+
'<div class="hmt-clinic-emergency-grid">'+
'<article class="hmt-clinic-emergency-card">'+art('heart')+'<span class="hmt-clinic-emergency-card__eyebrow">ACİL ÇAĞRI MERKEZİ</span><h3>112</h3><strong>Hayati tehlike ve ambulans ihtiyacı</strong><p>Acil tıbbi müdahale gerektiren durumlarda 112’yi arayın. Bulunduğunuz yeri ve hastanın durumunu açıkça anlatın. 112, klinik randevu hattı değildir.</p>'+btn('tel:112','112’yi Ara',true)+'</article>'+
'<article class="hmt-clinic-emergency-card hmt-clinic-emergency-card--184">'+art('shield')+'<span class="hmt-clinic-emergency-card__eyebrow">SAĞLIK BAKANLIĞI İLETİŞİM MERKEZİ</span><h3>184 <small>SABİM</small></h3><strong>Sağlık hizmetleriyle ilgili bilgi ve başvuru</strong><p>Sağlık sistemiyle ilgili soru, talep, öneri, teşekkür ve şikâyetleri 184 SABİM’e iletebilirsiniz. 184, ambulans veya özel klinik randevu numarası değildir.</p>'+btn('tel:184','184 SABİM’i Ara',true)+'</article>'+
'</div><p class="hmt-clinic-official-note">Kamu hastanesi randevuları için <a href="tel:182">Alo 182</a> veya <a href="'+links.mhrs+'" target="_blank" rel="noopener noreferrer">MHRS</a> kullanılabilir. Özel sağlık kuruluşlarının kendi randevu kanallarını kurumdan öğrenin.</p>','hmt-clinic-emergency');
digital.after(emergency);

const frequently=[
['Özel klinik ile özel hastane aynı şey midir?','Hayır. Özel hastaneler, tıp merkezleri, poliklinikler ve muayenehaneler farklı kuruluş türleridir. Branş, yataklı hizmet ve işlem yetkileri aynı olmayabilir.'],
['Bu sayfadaki üç işletme bütün Zonguldak klinikleri mi?','Hayır. Rehberde şu anda üç özel hastane işletme kaydı bulunuyor. Kayıt sayısı ilde faaliyet gösteren bütün özel kuruluşların resmî sayısı değildir.'],
['Randevuyu doğrudan buradan alabilir miyim?','Hayır. İşletme kartlarından kurumun telefon veya resmî sayfasına giderek randevu koşullarını öğrenebilirsiniz. MHRS bağlantısı kamu randevuları içindir.'],
['SGK anlaşması her muayeneyi karşılar mı?','Hayır. Branş, işlem ve güncel sözleşme kapsamı belirleyicidir. Muayeneden önce SGK kapsamını ve varsa ek ücretleri yazılı olarak sorun.'],
['Hekimin uzmanlık alanını nasıl kontrol ederim?','Kurumun resmî hekim kadrosunu ve randevu bilgisini kontrol edin. Gerekirse doktorun uzmanlık dalını ve o gün görevde olduğunu kurumdan teyit edin.'],
['Tahlil sonucunu nereden görebilirim?','Kurumun sunduğu sonuç sistemi ve mevcut kayıtlar için e-Nabız kullanılabilir. Her özel kurum verisinin aynı anda e-Nabız’da görüneceği garanti edilemez.'],
['Muayene sonrası kontrol ve rapor ayrı ücretli olabilir mi?','Kuruma, muayenenin kontrol süresini, rapor ücretini ve olası ek tetkik bedellerini önceden sorun. Koşullar yapılan işlem ve kuruma göre değişebilir.'],
['Acil bir sağlık durumunda ne yapmalıyım?','Hayati tehlike veya ambulans ihtiyacında 112’yi arayın. 184 SABİM sağlık hizmetleriyle ilgili iletişim kanalıdır; acil müdahale numarası değildir.']
];
const faq=section('hmt-clinic-faq',heading('SIK SORULAN SORULAR','Özel sağlık kuruluşları hakkında merak edilenler','Branş seçimi, randevu, ücret, rapor ve doğru kurum bilgisi konusunda en sık karşılaşılan sorulara kısa ve açık yanıtlar.','help')+
'<div class="hmt-clinic-faq-grid">'+frequently.map(function(f,i){return faqCard(i+1,f[0],f[1])}).join('')+'</div>','hmt-clinic-faq');
emergency.after(faq);

const guides=[
['Medikal','medical','Tıbbi cihazlar, ortopedik ürünler ve evde bakım malzemeleri için işletme rehberi.','shield'],
['Sağlık','health','Hastaneler, aile hekimliği, kamu randevuları ve sağlık hizmetleri rehberi.','heart'],
['Eczaneler','pharmacies','Eczane adresleri, ilaç temini ve resmî nöbetçi liste bağlantıları.','pill'],
['Diş Sağlığı','dentistry','Ağız ve diş muayenesi, klinikler ve diş tedavisiyle ilgili yerel rehber.','file'],
['Psikoloji','psychology','Psikolojik destek ve ruh sağlığı alanında danışmanlık seçenekleri.','family'],
['Optikler','opticians','Gözlük, cam ve optik işletmelerinin konum ve iletişim bilgileri.','monitor'],
['İşitme Cihazları','hearing_aids','İşitme cihazı merkezleri, uygulama ve satış sonrası destek.','hearing']
];
const related=section('hmt-clinic-related',heading('SAĞLIK REHBERLERİ','İhtiyacınıza göre diğer sağlık başlıklarına geçin','Özel sağlık kuruluşlarını araştırırken gerek duyabileceğiniz medikal, eczane, diş sağlığı ve diğer hizmetleri kendi ayrıntılı rehberlerinde inceleyin.','heart')+
'<nav class="hmt-clinic-related-grid" aria-label="İlgili Zonguldak sağlık rehberleri">'+guides.map(function(v,i){return '<a class="hmt-clinic-related-card" href="'+city+v[1]+'">'+art(v[3])+'<span>'+String(i+1).padStart(2,'0')+'</span><h3>'+v[0]+'</h3><p>'+v[2]+'</p><strong>Rehberi Aç ↗</strong></a>'}).join('')+'</nav>','hmt-clinic-related');
faq.after(related);

const register=document.createElement('section');register.className='hmt-clinic-register';register.innerHTML='<div><span class="hmt-clinic-eyebrow">ZONGULDAK · İŞLETMELER İÇİN</span><h2>Sağlık kuruluşunuzun rehber kaydını yönetin</h2><p>İşletmenizi ücretsiz ekleyebilir veya mevcut işletme kartınızı sahiplenmek için başvuru yapabilirsiniz. Bilgiler yayımlanmadan önce kontrol edilebilir.</p></div><nav>'+btn(links.register,'İşletmeni Ücretsiz Ekle',true)+btn(links.login,'İşletme Girişi',true)+'</nav>';
more.before(register);
// Keep original three business records, original top banner and all 21 topic links.
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
