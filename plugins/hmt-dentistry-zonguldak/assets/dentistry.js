(function () {
'use strict';
if (location.pathname.replace(/\/+$/, '/') !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu') !== 'dentistry') return;
const base = 'https://hellomyturkiye.com/hmt-test/';
const city = base + 'sehirler/zonguldak/?hmt_konu=';
const official = {
  mhrs:'https://www.mhrs.gov.tr/',nabiz:'https://enabiz.gov.tr/',
  gov:'https://www.turkiye.gov.tr/saglik-bakanligi',
  sgk:'https://www.sgk.gov.tr/',ism:'https://zonguldakism.saglik.gov.tr/',
  public:'https://zonguldakism.saglik.gov.tr/TR,42468/kamu-hastaneleri.html',
  merkez:'https://zonguldakadsm.saglik.gov.tr/',
  eregli:'https://karadenizeregliadsm.saglik.gov.tr/',
  caycuma:'https://caycumadh.saglik.gov.tr/TR-1008916/agiz-ve-dis-sagligi.html',
  gokcebey:'https://gokcebeydh.saglik.gov.tr/TR-285296/tibbi-birimler-ve-ozellikli-hizmetler.html',
  devrek:'https://devrekdh.saglik.gov.tr/',alapli:'https://alaplidh.saglik.gov.tr/',
  signup:base+'listeleme-ekle/',login:base+'sign-in-2/'
};
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
const btn=(href,name,secondary=false)=>'<a class="hmt-dental-btn'+(secondary?' hmt-dental-btn--light':'')+'" href="'+esc(href)+'"'+(/^https?:/.test(href)&&!href.startsWith(base)?' target="_blank" rel="noopener noreferrer"':'')+'>'+esc(name)+' <span aria-hidden="true">↗</span></a>';
const motif=n=>'<span class="hmt-dental-art hmt-dental-art--'+n+'" aria-hidden="true"></span>';
const head=(label,name,desc,icon='tooth')=>'<div class="hmt-dental-heading hmt-dental-heading--'+icon+'"><span class="hmt-dental-heading__tag">'+label+'</span><h2>'+name+'</h2><p>'+desc+'</p></div>';
const section=(id,content,extra='')=>{const e=document.createElement('section');e.id=id;e.className='hmt-dental-section '+extra;e.innerHTML=content;return e;};
const feature=(title,desc,tip,icon,i)=>'<article class="hmt-dental-feature-card hmt-dental-feature-card--'+icon+'">'+motif(icon)+'<span class="hmt-dental-feature-card__index">'+String(i).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p><div class="hmt-dental-feature-card__tip">'+tip+'</div></article>';
const check=(n,title,desc)=>'<article><span>'+n+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
const portal=(title,desc,url,buttonText,icon='tooth')=>'<article class="hmt-dental-portal">'+motif(icon)+'<h3>'+title+'</h3><p>'+desc+'</p>'+btn(url,buttonText,true)+'</article>';
const faq=(n,title,desc)=>'<article><span>'+String(n).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
function init(){
 const root=document.getElementById('hmtip-topic-guide'),hero=document.querySelector('.hmtip__hero'),list=document.getElementById('hmtfood-list'),more=document.getElementById('hmtmotion-more-guides');
 if(!root||!hero||!list||!more||document.body.classList.contains('hmt-dental-premium'))return;
 const intro=root.querySelector('.hmtfood__intro'),filter=root.querySelector('.hmtfood__filter'),top=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--top)'),bottom=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--bottom)');
 if(!filter||!top)return;
 document.body.classList.add('hmt-dental-premium');
 hero.classList.add('hmt-dental-hero');
 const img=hero.querySelector('img');
 if(img){img.src=base+'wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg';img.alt='Smile yazısı ve diş bakım ekipmanlarını gösteren temsili gerçek fotoğraf';img.removeAttribute('srcset');img.setAttribute('fetchpriority','high');}
 const cover=hero.querySelector('.hmtmotion__covertext');
 if(cover){cover.innerHTML='<span class="hmtip__eyebrow">ZONGULDAK · AĞIZ VE DİŞ SAĞLIĞI</span><h2>Zonguldak Diş Sağlığı ve Diş Klinikleri</h2><p>Ağız ve diş sağlığı hizmetine ihtiyaç duyduğunuzda özel kliniklerin kayıtlarına, kamu ağız ve diş sağlığı merkezlerine ve tedavi seçeneklerine tek rehberden ulaşın. Muayene, randevu, hekim ve ücret bilgilerini başvuracağınız kurumdan doğrulayın.</p><div class="hmt-dental-hero-stats"><b>3</b> işletme kaydı <span>·</span> <b>8</b> ilçe filtresi</div><nav class="hmt-dental-hero-actions" aria-label="Diş sağlığı hızlı bağlantılar">'+btn('#hmtfood-list','İşletmeleri Keşfet')+btn(base+'iletisim/','İşletmeni Tanıt',true)+'</nav>';}
 if(intro)intro.remove();
 root.querySelectorAll('.hmtfood__directory-intro,details.hmtfood__supplement').forEach(e=>e.remove());
 const district=document.getElementById('hmtip-district-guide');if(district)district.remove();
 if(bottom)bottom.remove();
 top.classList.add('hmt-dental-native-banner');
 const bannerTitle=top.querySelector('.hmtcb-zone h2');if(bannerTitle)bannerTitle.textContent='Zonguldak Diş Sağlığı İşletmelerini Keşfedin';
 const disc=document.createElement('section');disc.id='hmt-den-find';disc.className='hmt-dental-discovery';
 disc.innerHTML='<div class="hmt-dental-discovery__intro">'+motif('tooth')+'<span class="hmt-dental-eyebrow">DİŞ HEKİMİ VE KLİNİK ARAMAYA BURADAN BAŞLAYIN</span><h2>Size uygun diş sağlığı kuruluşunu nasıl bulabilirsiniz?</h2><p>Önce bulunduğunuz ilçeyi seçin. İşletme kartlarında adres, telefon ve yol tarifi bağlantılarını inceleyin. Rehberde görünen üç kayıt bütün Zonguldak diş hekimlerini veya kliniklerini kapsamaz.</p><p><strong>Randevu oluşturmadan önce</strong> diş hekiminin uzmanlık alanını, ihtiyacınız olan işlemin yapılıp yapılmadığını ve ücret bilgisini doğrudan kurumdan öğrenin. Kamu merkezleri için ayrı resmî yönlendirmeler aşağıda bulunuyor.</p><div class="hmt-dental-discovery__quick">'+btn('#hmt-den-public','Kamu Diş Merkezleri')+btn('#hmtfood-list','İşletme Kartlarına Git',true)+'</div></div><div class="hmt-dental-discovery__filter">'+motif('route')+'<span class="hmt-dental-eyebrow">İLÇE FİLTRESİ</span><h3>İlçeye göre keşfet</h3><p>Seçiminiz yalnızca bu rehberdeki kayıtlı işletmeleri filtreler.</p></div>';
 filter.classList.add('hmt-dental-filter');filter.querySelectorAll('br').forEach(e=>e.remove());const strong=filter.querySelector('.hmtfood__filter-row > strong');if(strong)strong.remove();
 disc.querySelector('.hmt-dental-discovery__filter').appendChild(filter);
 top.before(disc);

 const topics=[
 ['Düzenli diş muayenesi ve koruyucu bakım','Çürük veya diş eti sorunları belirti vermeden ilerleyebilir. Rutin muayenede ağız içi değerlendirme, kişiye uygun bakım ve gerekli görülen görüntüleme hekim tarafından planlanır.','Sorulacaklar: Kontrol aralığı ve önerilen koruyucu işlemler.','tooth'],
 ['Diş taşı temizliği ve diş eti sağlığı','Diş taşı birikimi, diş eti kanaması veya şişlik gibi belirtilerde periodontal değerlendirme gerekebilir. Diş taşı temizliği ile diş eti tedavisi her zaman aynı işlem değildir.','Sorulacaklar: Diş eti değerlendirmesi, temizlik ve takip planı.','shield'],
 ['Dolgu ve çürük tedavisi','Diş çürüğünün boyutu, komşu dokular ve dişin durumu tedavi seçimini etkiler. Dolgu türünü veya gerekebilecek ek işlemleri hekimin muayene ve görüntüleme sonucunda açıklamasını isteyin.','Sorulacaklar: İşlem kapsamı, malzeme ve kontrol zamanı.','file'],
 ['Kanal tedavisi ve kök sağlığı','Dişin iç dokusunu ilgilendiren sorunlarda kanal tedavisi değerlendirilebilir. Ağrının nedeni her zaman aynı değildir; kanal tedavisi, dolgu ya da çekim kararı ancak klinik muayeneyle verilir.','Sorulacaklar: Seans sayısı, görüntüleme ve son restorasyon.','monitor'],
 ['İmplant ve protez seçenekleri','Eksik dişlerin tamamlanmasında implant, köprü veya hareketli protez gibi farklı seçenekler bulunur. Kemik yapısı, genel sağlık durumu, bakım gereksinimi ve uzun dönem maliyet birlikte değerlendirilmelidir.','Sorulacaklar: Plan, aşamalar, garanti ve bakım gereklilikleri.','tooth'],
 ['Ortodonti ve diş dizilimi','Diş çapraşıklığı ve kapanış sorunları için sabit ya da şeffaf aparey gibi yöntemler gündeme gelebilir. Tedavi süresi, uygunluk, takip ve pekiştirme planı kişiye göre değişir.','Sorulacaklar: Uzmanlık, tedavi planı ve kontrol sıklığı.','route'],
 ['Çocuk diş hekimliği','Süt dişleri ve kalıcı dişlerin gelişiminde yaşa uygun muayene, koruyucu uygulamalar ve doğru ağız bakım alışkanlıkları önemlidir. Çocuk hastalarda uygulanacak yöntemi ilgili diş hekimi belirler.','Sorulacaklar: Yaş kabulü, koruyucu bakım ve izlem.','family'],
 ['Yirmilik diş ve ağız cerrahisi','Gömülü dişler, çekim gereksinimi veya bazı çene sorunları cerrahi değerlendirme isteyebilir. İşlem öncesinde görüntüleme, ilaç geçmişi ve iyileşme süreci hakkında bilgi alın.','Sorulacaklar: Cerrahi değerlendirme, işlem sonrası bakım ve kontrol.','shield']
 ];
 const types=section('hmt-den-types',head('TEDAVİLERİ VE UZMANLIKLARI TANIYIN','Diş sağlığında hangi hizmet ne işe yarar?','Rutin muayeneden ileri tedavilere kadar diş hekimliğinin farklı uygulamalarını tanıyın. Bu başlıklar listelenen üç işletmenin her hizmeti sunduğu anlamına gelmez.','tooth')+'<div class="hmt-dental-guides">'+topics.map((v,i)=>feature(...v,i+1)).join('')+'</div>');
 top.before(types);
 const publicDental=[
 ['Zonguldak Ağız ve Diş Sağlığı Merkezi','Merkez','Zonguldak Merkez’deki kamu diş sağlığı kuruluşunun resmî sayfasından hekim, hizmet ve güncel randevu bilgilerine erişin.',official.merkez,'Resmî Merkez Sayfası','tooth'],
 ['Karadeniz Ereğli Ağız ve Diş Sağlığı Merkezi','Karadeniz Ereğli','Karadeniz Ereğli’de kamu ağız ve diş sağlığı hizmeti için resmî merkeze ulaşın; güncel konum ve hekim programını kontrol edin.',official.eregli,'Ereğli ADSM Resmî Sitesi','shield'],
 ['Çaycuma Devlet Hastanesi — Ağız ve Diş Sağlığı','Çaycuma','Çaycuma Devlet Hastanesinin ağız ve diş sağlığı birimi hakkındaki resmî bilgileri ve muayene koşullarını öğrenin.',official.caycuma,'Diş Sağlığı Birimini Aç','file'],
 ['Gökçebey İlçe Devlet Hastanesi — Diş Hekimliği','Gökçebey','Hastanenin resmî birimler sayfasında ağız ve diş sağlığı hizmetini inceleyin; hekim ve çalışma günlerini ayrıca teyit edin.',official.gokcebey,'Resmî Birimler Sayfası','monitor'],
 ['Devrek Devlet Hastanesi','Devrek','Devrek’te diş hekimliği randevusu veya sevk gereksinimi için hastanenin güncel birimler ve hekim listesini kontrol edin; burada bağımsız diş hastanesi bulunduğu iddia edilmez.',official.devrek,'Hastanenin Resmî Sitesi','route'],
 ['Alaplı Devlet Hastanesi','Alaplı','Alaplı’da ağız ve diş sağlığı hizmeti ya da yönlendirme koşullarını resmî hastane sayfasından teyit edin; uygun birim bilgisi için MHRS’ye de bakın.',official.alapli,'Hastanenin Resmî Sitesi','family']
 ];
 const publicSec=section('hmt-den-public',head('ZONGULDAK KAMU DİŞ SAĞLIĞI REHBERİ','İl ve ilçelerdeki kamu diş sağlığı hizmetlerine ulaşın','Zonguldak Merkez ve Karadeniz Ereğli’deki ağız ve diş sağlığı merkezlerini, ayrıca diş hekimliği hizmeti doğrulanmış ilçe devlet hastanelerini bir arada inceleyin. Diğer hastanelerde branş uygunluğunu resmî sayfadan teyit edin.','tooth')+'<div class="hmt-dental-portal-grid">'+publicDental.map(v=>portal(v[0],'<strong>'+v[1]+'</strong> · '+v[2],v[3],v[4],v[5])).join('')+'</div><div class="hmt-dental-sgk"><strong>İlçe bilgisi:</strong> Bu bölüm kamu kurumlarını bir araya getirir; Zonguldak İlçelerini Keşfet isimli ayrı bir turizm bölümü açılmaz. <strong>Kilimli ve Kozlu</strong> için doğrulanmış bağımsız bir kamu diş hastanesi adı eklemiyoruz. Randevu ve hizmet yeri için '+btn(official.mhrs,'MHRS’de Kontrol Et',true)+' bağlantısını kullanın.</div>');
 top.after(publicSec);

 const choice=section('hmt-den-choice',head('RANDEVUDAN ÖNCE DÖRT KONTROL','Diş tedavisinde doğru soruları sorun','Diş tedavisi yalnızca tek bir fiyat veya işlem adından ibaret değildir. Hekim değerlendirmesi, tedavi planı, kullanılan malzemeler ve kontrol süreci birbirini tamamlar.','file')+'<div class="hmt-dental-checklist__grid">'+[
 check('I','Muayene ve görüntüleme','Diş muayenesinin, röntgenin veya üç boyutlu görüntülemenin hizmet kapsamına girip girmediğini önceden öğrenin.'),
 check('II','Tedavi planının aşamaları','Önerilen işlemin kaç seans süreceğini, alternatifleri ve işlem sonrasında nelerin takip edileceğini sorun.'),
 check('III','Fiyat, sigorta ve belgeler','SGK/özel sigorta koşullarını; muayene, laboratuvar, protez ve kontrol bedellerinin dahil olup olmadığını yazılı teyit edin.'),
 check('IV','Ulaşım ve takip','İşlem sonrası kontrol ihtiyacını, hekime ulaşma yolunu, adresi ve hareket kısıtlılığı için erişim olanaklarını değerlendirin.')
 ].join('')+'</div>');
 list.before(choice);
 list.classList.add('hmt-dental-directory');const listTitle=list.querySelector('h2');if(listTitle)listTitle.textContent='Zonguldak’ta Kayıtlı Diş Sağlığı İşletmeleri';

 const rights=section('hmt-den-rights',head('GÜVENLİ TEDAVİ VE HASTA HAKLARI','Bilgilendirilmiş karar ve sağlıklı takip','Diş hekimliği uygulamalarında işlemin gerekçesini anlamak, olası riskleri konuşmak ve kişisel kayıtların korunmasına dikkat etmek önemlidir.','shield')+'<div class="hmt-dental-guides">'+[
 feature('İşlem öncesi bilgilendirme','Gerekli işlem, uygulanacak yöntemin sınırları ve alternatifler konusunda hekimin açıklamasını isteyin. İşlemden önce imzaladığınız onam belgelerini dikkatle okuyun.','Hatırlatma: Kişiye özel tanı ve karar diş hekimine aittir.','file',1),
 feature('Hijyen ve sterilizasyon','Klinik ortamında alet sterilizasyonu ve enfeksiyon önleme uygulamaları önemlidir. Hijyen veya kullanılan malzemeler hakkında merak ettiklerinizi açıkça sorun.','Hatırlatma: Paket bütünlüğü, işlem alanı ve bilgilendirme.','shield',2),
 feature('Tedavi sonrası bakım ve takip','Diş tedavisinin ardından bakım önerileri, olası sorunlarda başvuru yöntemi ve kontrol randevusu konusunda yazılı veya anlaşılır bilgi alın.','Hatırlatma: Şiddetli ağrı veya şişlikte değerlendirmeyi geciktirmeyin.','heart',3)
 ].join('')+'</div>');
 list.after(rights);
 const officialSec=section('hmt-den-official',head('RESMÎ SAĞLIK İŞLEMLERİ','Doğru sağlık sistemine güvenilir bağlantıdan geçin','Kamu diş sağlığı randevuları, kişisel sağlık kayıtları ve sigorta bilgileri için resmî sistemler arasında ihtiyacınıza göre seçim yapın.','file')+'<div class="hmt-dental-portal-grid">'+[
 portal('MHRS · Kamu randevusu','Kamu ağız ve diş sağlığı merkezleri ile uygun hastanelerdeki muayene randevularını arayın. Özel klinik randevusu yerine geçmez.',official.mhrs,'MHRS’ye Git','clock'),
 portal('e-Nabız · Sağlık kayıtları','Mevcutsa tahlil, görüntüleme, reçete ve sağlık kayıtlarınızı kişisel hesabınızdan inceleyin.',official.nabiz,'e-Nabız’a Git','monitor'),
 portal('SGK · Ödeme ve kapsam','Kamu veya özel sağlık hizmetlerinde ödeme koşulları, katılım payları ve hak sahipliği için güncel resmî bilgileri kontrol edin.',official.sgk,'SGK Bilgilerine Git','shield'),
 portal('İl Sağlık Müdürlüğü','Zonguldak’taki kamu hastanelerini, ağız ve diş sağlığı merkezlerini ve resmî duyuruları inceleyin.',official.ism,'İl Sağlık Müdürlüğü','tooth')
 ].join('')+'</div>');
 rights.after(officialSec);
 const emergency=section('hmt-den-emergency',head('ACİL SAĞLIK VE İLETİŞİM','Acil yardımla sağlık danışmasını ayırın','Hayati tehlike oluşturan durumlarda 112; sağlık hizmetleri hakkında soru, görüş ve şikâyetler için 184 SABİM ayrı amaçlarla hizmet verir.','heart')+'<div class="hmt-dental-emergency-grid">'+
 '<article class="hmt-dental-emergency-card">'+motif('heart')+'<span class="hmt-dental-emergency-card__eyebrow">ACİL ÇAĞRI MERKEZİ</span><h3>112</h3><strong>Hayati tehlike ve ambulans ihtiyacı</strong><p>Kontrol edilemeyen kanama, nefes alma güçlüğü veya yaşamı tehdit eden acil bir durumda 112’yi arayın. Bu hat diş muayenesi randevusu için değildir.</p>'+btn('tel:112','112’yi Ara',true)+'</article>'+
 '<article class="hmt-dental-emergency-card hmt-dental-emergency-card--184">'+motif('shield')+'<span class="hmt-dental-emergency-card__eyebrow">SAĞLIK BAKANLIĞI İLETİŞİM MERKEZİ</span><h3>184 <small>SABİM</small></h3><strong>Sağlık hizmetiyle ilgili soru ve başvuru</strong><p>Sağlık hizmetleri hakkında soru, öneri veya şikâyetlerinizi iletmek için kullanın. 184, ambulans veya diş hekimi randevu hattı değildir.</p>'+btn('tel:184','184 SABİM’i Ara',true)+'</article></div><p class="hmt-dental-sgk">Diş ağrısı, şişlik ve enfeksiyon şüphesinde kendi kendinize antibiyotik başlamayın; en kısa sürede diş hekimi tarafından değerlendirme alın. Kamu muayene randevusu için '+btn(official.mhrs,'MHRS’yi Aç',true)+' bağlantısını kullanabilirsiniz.</p>');
 officialSec.after(emergency);
 const faqItems=[
 ['Diş sağlığı için hangi kuruma başvurmalıyım?','Muayene ve tedavi için kamu ağız ve diş sağlığı merkezlerini veya özel diş hekimliği kuruluşlarını inceleyebilirsiniz. İhtiyacınız olan branş ve randevu durumunu kurumdan öğrenin.'],
 ['Kamu diş hekimi randevusunu nasıl alırım?','MHRS internet sitesi veya Alo 182 üzerinden uygun kamu sağlık kuruluşlarındaki randevuları arayabilirsiniz. Her birimde her işlem veya branşın bulunduğu varsayılmamalıdır.'],
 ['Dolgu, kanal tedavisi veya çekim gerektiğine kim karar verir?','Şikâyetler ve dişin durumu muayene, gerekirse görüntüleme ve diş hekiminin değerlendirmesiyle birlikte ele alınır.'],
 ['İmplant fiyatları neden farklıdır?','Uygulamanın aşamaları, kullanılan sistem, ek cerrahi gereksinimi ve protez seçenekleri toplam bedeli etkileyebilir. Yazılı tedavi planı isteyin.'],
 ['Özel kliniklerde SGK veya sigorta geçerli midir?','Sözleşme, poliçe, branş ve işlem şartları değişebilir. Hizmet almadan önce kurumdan, SGK’dan veya sigorta şirketinden teyit alın.'],
 ['Çocuklar için ayrı bir diş hekimi var mı?','Çocuk diş hekimliği ve koruyucu uygulamalar yaşa özel yaklaşım gerektirebilir. İlgili hekim ve yaş kabulünü sağlık kurumundan öğrenin.'],
 ['Diş ağrısı için antibiyotik kullanmalı mıyım?','Diş ağrısının her nedeni antibiyotik gerektirmez. Muayene olmadan ilaç başlamayın; şiddetli yakınmada gecikmeden diş hekimine başvurun.'],
 ['Bu rehberdeki üç işletme bütün klinikleri kapsıyor mu?','Hayır. Listede bulunan işletmeler rehbere kayıtlı örneklerdir; Zonguldak’taki tüm kamu ve özel diş sağlığı kuruluşlarının tam envanteri değildir.']
 ];
 const faqs=section('hmt-den-faq',head('SIK SORULAN SORULAR','Diş sağlığıyla ilgili merak edilenler','Tedaviye hazırlıktan randevu ve ödeme süreçlerine kadar sorulan başlıca konuları kolayca gözden geçirin.','help')+'<div class="hmt-dental-faq-grid">'+faqItems.map((x,i)=>faq(i+1,...x)).join('')+'</div>');
 emergency.after(faqs);
 const guides=[
 ['Medikal','medical','Tıbbi cihazlar, ortopedik ürünler ve evde bakım malzemeleri için işletme rehberi.','shield'],
 ['Sağlık','health','Hastaneler, aile hekimliği, kamu randevuları ve sağlık hizmetleri rehberi.','heart'],
 ['Eczaneler','pharmacies','Eczane adresleri, ilaç temini ve resmî nöbetçi liste bağlantıları.','pill'],
 ['Özel Klinikler','private_clinics','Özel hastaneler, klinik türleri ve başvuru bilgileri için yerel rehber.','file'],
 ['Psikoloji','psychology','Psikolojik danışmanlık ve ruh sağlığı alanındaki yerel rehber.','family'],
 ['Optikler','opticians','Gözlük, cam ve optik işletmelerinin konum ve iletişim bilgileri.','monitor'],
 ['İşitme Cihazları','hearing_aids','İşitme cihazı merkezleri, uygulama ve satış sonrası destek.','hearing']
 ];
 const related=section('hmt-den-related',head('SAĞLIK REHBERLERİ','İhtiyacınıza göre diğer sağlık başlıklarına geçin','Diş sağlığını tamamlayan diğer sağlık konularını ayrı rehberlerde inceleyebilirsiniz. Bu bölümde Diş Sağlığı yerine Özel Klinikler bağlantısı bulunur.','heart')+'<nav class="hmt-dental-related-grid" aria-label="İlgili sağlık rehberleri">'+guides.map((x,i)=>'<a class="hmt-dental-related-card" href="'+city+x[1]+'">'+motif(x[3])+'<span>'+String(i+1).padStart(2,'0')+'</span><h3>'+x[0]+'</h3><p>'+x[2]+'</p><strong>Rehberi Aç ↗</strong></a>').join('')+'</nav>');
 faqs.after(related);
 const reg=document.createElement('section');reg.className='hmt-dental-register';reg.innerHTML='<div><span class="hmt-dental-eyebrow">ZONGULDAK · İŞLETMELER İÇİN</span><h2>Diş sağlığı işletmenizin rehber kaydını yönetin</h2><p>Yeni bir işletme kaydı oluşturabilir veya mevcut profilinize ilişkin sahiplenme başvurusu yapabilirsiniz. Bilgilerin doğruluğu yayından önce kontrol edilir.</p></div><nav>'+btn(official.signup,'İşletmeni Ücretsiz Ekle',true)+btn(official.login,'İşletme Girişi',true)+'</nav>';
 more.before(reg);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
}());
