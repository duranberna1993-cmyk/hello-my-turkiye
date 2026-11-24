(function () {
'use strict';
if (location.pathname.replace(/\/+$/, '/') !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu') !== 'psychology') return;
const base = 'https://hellomyturkiye.com/hmt-test/';
const city = base + 'sehirler/zonguldak/?hmt_konu=';
const official = {
 mhrs:'https://www.mhrs.gov.tr/',nabiz:'https://enabiz.gov.tr/',gov:'https://www.turkiye.gov.tr/saglik-bakanligi',
 sgk:'https://www.sgk.gov.tr/',ism:'https://zonguldakism.saglik.gov.tr/',
 ataturk:'https://zonguldakataturkdh.saglik.gov.tr/TR-880170/ruh-sagligi-ve-hastaliklari.html',
 trsm:'https://zonguldakataturkdh.saglik.gov.tr/TR-1490830/toplum-ruh-sagligi-merkezi-site-ek-bina.html',
 signup:base+'listeleme-ekle/',login:base+'sign-in-2/'
};
const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
const btn=(href,name,secondary=false)=>'<a class="hmt-psy-btn'+(secondary?' hmt-psy-btn--light':'')+'" href="'+esc(href)+'"'+(/^https?:/.test(href)&&!href.startsWith(base)?' target="_blank" rel="noopener noreferrer"':'')+'>'+esc(name)+' <span aria-hidden="true">↗</span></a>';
const motif=n=>'<span class="hmt-psy-art hmt-psy-art--'+n+'" aria-hidden="true"></span>';
const head=(label,name,desc,icon='tooth')=>'<div class="hmt-psy-heading hmt-psy-heading--'+icon+'"><span class="hmt-psy-heading__tag">'+label+'</span><h2>'+name+'</h2><p>'+desc+'</p></div>';
const section=(id,content,extra='')=>{const e=document.createElement('section');e.id=id;e.className='hmt-psy-section '+extra;e.innerHTML=content;return e;};
const feature=(title,desc,tip,icon,i)=>'<article class="hmt-psy-feature-card hmt-psy-feature-card--'+icon+'">'+motif(icon)+'<span class="hmt-psy-feature-card__index">'+String(i).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p><div class="hmt-psy-feature-card__tip">'+tip+'</div></article>';
const check=(n,title,desc)=>'<article><span>'+n+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
const portal=(title,desc,url,buttonText,icon='tooth')=>'<article class="hmt-psy-portal">'+motif(icon)+'<h3>'+title+'</h3><p>'+desc+'</p>'+btn(url,buttonText,true)+'</article>';
const faq=(n,title,desc)=>'<article><span>'+String(n).padStart(2,'0')+'</span><h3>'+title+'</h3><p>'+desc+'</p></article>';
function init(){
 const root=document.getElementById('hmtip-topic-guide'),hero=document.querySelector('.hmtip__hero'),list=document.getElementById('hmtfood-list'),more=document.getElementById('hmtmotion-more-guides');
 if(!root||!hero||!list||!more||document.body.classList.contains('hmt-psy-premium'))return;
 const intro=root.querySelector('.hmtfood__intro'),filter=root.querySelector('.hmtfood__filter'),top=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--top)'),bottom=root.querySelector('.hmtcb-topic-placement:has(.hmtcb-zone--bottom)');
 if(!filter)return;
 document.body.classList.add('hmt-psy-premium');
 hero.classList.add('hmt-psy-hero');
 const img=hero.querySelector('img');
 if(img){img.src=base+'wp-content/uploads/2026/11/hmt-zonguldak-psikoloji-hero-yesil-beyin.png';img.alt='İnsan profili içinde dişliler ve bilim sembolleri bulunan yeşil zeminli psikoloji illüstrasyonu';img.removeAttribute('srcset');img.setAttribute('fetchpriority','high');}
 const cover=hero.querySelector('.hmtmotion__covertext');
 const count=list.querySelectorAll('.hmtfood__card').length;
 if(cover){cover.innerHTML='<span class="hmtip__eyebrow">ZONGULDAK · PSİKOLOJİ VE RUH SAĞLIĞI</span><h2>Zonguldak Psikoloji ve Psikolojik Destek Rehberi</h2><p>Bir psikolog, psikolojik danışman veya ruh sağlığı uzmanına başvurmayı düşünüyorsanız aradığınız destek türünü ve uzmanın yetkinliğini öğrenerek başlayın. İlçeye göre kayıtlı merkezleri inceleyin; görüşme şekli, gizlilik, ücret ve randevu koşullarını doğrudan kurumdan doğrulayın.</p><div class="hmt-psy-hero-stats"><b>'+count+'</b> işletme kaydı <span>·</span> <b>8</b> ilçe filtresi</div><nav class="hmt-psy-hero-actions" aria-label="Psikoloji hızlı bağlantılar">'+btn('#hmtfood-list','İşletmeleri Keşfet')+btn(base+'iletisim/','İşletmeni Tanıt',true)+'</nav>';}
 if(intro)intro.remove();
 root.querySelectorAll('.hmtfood__directory-intro,details.hmtfood__supplement').forEach(e=>e.remove());
 const district=document.getElementById('hmtip-district-guide');if(district)district.remove();
 if(bottom)bottom.remove();
 if(top){top.classList.add('hmt-psy-native-banner');const bannerTitle=top.querySelector('.hmtcb-zone h2');if(bannerTitle)bannerTitle.textContent='Zonguldak’taki Psikolojik Destek İşletmelerini Keşfedin';}
 const disc=document.createElement('section');disc.id='hmt-psy-find';disc.className='hmt-psy-discovery';
 disc.innerHTML='<div class="hmt-psy-discovery__intro">'+motif('brain')+'<span class="hmt-psy-eyebrow">DOĞRU DESTEKLE BAŞLAYIN</span><h2>Size uygun psikolojik destek hizmetini nasıl bulabilirsiniz?</h2><p>Önce hangi konuda görüşmek istediğinizi belirleyin. Yetişkin, çocuk-ergen, aile veya çift görüşmeleri ile klinik değerlendirme farklı uzmanlıklar ve çalışma biçimleri gerektirebilir. Burada yer alan kayıtlar Zonguldak’taki tüm ruh sağlığı hizmetlerinin resmî envanteri değildir.</p><p><strong>İlk görüşmeden önce</strong> uzmanın eğitimini, yetki ve mesleki unvanını, çalışma yöntemini ve gizlilik koşullarını sorabilirsiniz. Psikolojik danışmanlık ile tıbbi tanı, reçete ve psikiyatri değerlendirmesi aynı hizmet değildir.</p><div class="hmt-psy-discovery__quick">'+btn('#hmt-psy-public','Kamu Ruh Sağlığı Hizmetleri')+btn('#hmtfood-list','Kayıtlı İşletmeler',true)+'</div></div><div class="hmt-psy-discovery__filter">'+motif('route')+'<span class="hmt-psy-eyebrow">İLÇE FİLTRESİ</span><h3>İlçeye göre keşfet</h3><p>İlçenizi seçin; yalnızca rehberde kayıtlı olan işletmeler listelensin.</p></div>';
 filter.classList.add('hmt-psy-filter');filter.querySelectorAll('br').forEach(e=>e.remove());const strong=filter.querySelector('.hmtfood__filter-row > strong');if(strong)strong.remove();
 disc.querySelector('.hmt-psy-discovery__filter').appendChild(filter);
 if(top)top.before(disc);else list.before(disc);

 const topics=[
 ['Bireysel psikolojik danışmanlık','Kişinin yaşamındaki güçlükleri, ilişkilerini ve duygusal tepkilerini daha iyi anlamaya yönelik görüşmeler; hedeflerin ve yöntemin birlikte belirlendiği bir süreçtir. Görüşme sayısı ve yaklaşım kişinin ihtiyacına göre farklılaşabilir.','Sorulacaklar: Uzmanın yetkinliği, yöntem ve görüşme aralığı.','conversation'],
 ['Stres, kaygı ve günlük yaşam','Yoğun çalışma temposu, belirsizlik veya değişen yaşam koşulları stresin artmasına neden olabilir. Psikolojik destek, baş etme alışkanlıklarını anlamayı ve uygun becerileri geliştirmeyi amaçlayabilir. Belirtilerin tıbbi değerlendirme gerektirip gerektirmediği ayrıca ele alınmalıdır.','Sorulacaklar: Destek hedefi ve uygun uzman yönlendirmesi.','brain'],
 ['Çocuk ve ergenlerde psikolojik destek','Okul uyumu, akran ilişkileri, sınav kaygısı, ergenlik dönemi çatışmaları ve davranış değişimleri yaşa özgü değerlendirme gerektirir. Çocuklarla çalışacak uzmanın eğitimini ve ebeveynin sürece nasıl dahil edileceğini sorun.','Sorulacaklar: Yaş grubu, aile görüşmesi ve gizlilik sınırları.','family'],
 ['Aile ve çift görüşmeleri','Aile içi roller, iletişim güçlüğü ve ilişki çatışmalarında görüşmenin kapsamı yalnız bir kişinin şikâyetinden ibaret değildir. Katılımcıların beklentilerinin, sınırların ve çalışma biçiminin baştan konuşulması faydalıdır.','Sorulacaklar: Kimlerin katılacağı, yöntem ve görüşme koşulları.','conversation'],
 ['Yas, kayıp ve zorlayıcı yaşantılar','Yakın kaybı, ayrılık, afet veya kaza gibi olaylar insanların duygu ve işlevselliğini farklı şekillerde etkileyebilir. Destek ararken travmayla çalışma deneyimini, güvenli yaklaşımı ve gerektiğinde başka sağlık hizmetine yönlendirmeyi değerlendirin.','Sorulacaklar: Uzmanın deneyimi ve destek sürecinin güvenliği.','heart'],
 ['Psikolojik değerlendirme ve ölçekler','Görüşme, gözlem ve uygun ölçme araçları belirli sorulara yanıt aramak için kullanılabilir. Her test her amaç için uygun değildir; ölçme aracının niteliği, kim tarafından uygulandığı ve sonuçların nasıl yorumlandığı açıklanmalıdır.','Sorulacaklar: Testin amacı, uygulayıcı yetkinliği ve sonuç görüşmesi.','file'],
 ['Online ve yüz yüze görüşme','Uzaktan görüşmeler ulaşımı kolaylaştırabilir; ancak mahrem bir ortam, teknik güvenlik ve uygun iletişim koşulları gerekir. Bazı durumlarda yüz yüze sağlık değerlendirmesi veya farklı bir hizmet daha uygun olabilir.','Sorulacaklar: Görüşme ortamı, acil durum planı ve veri gizliliği.','monitor'],
 ['Psikolog, psikolojik danışman ve psikiyatrist','Unvanlar ve mesleki yetkiler aynı değildir. Psikiyatrist tıp doktorudur; tıbbi tanı ve gerektiğinde ilaç tedavisi değerlendirir. Psikolog ve psikolojik danışmanın çalışma alanlarını, eğitimini ve yetkisini hizmet öncesinde doğrulayın.','Sorulacaklar: Meslek unvanı, eğitim, çalışma kapsamı.','shield']
 ];
 const types=section('hmt-psy-types',head('PSİKOLOJİ VE DANIŞMANLIK ALANLARI','Hangi destek türü hangi ihtiyaca yöneliktir?','Psikoloji hizmetleri tek bir görüşme türünden oluşmaz. Farklı yaşam dönemleri, başvuru nedenleri ve değerlendirme gereksinimleri için seçilen yaklaşım değişebilir. Buradaki konular kayıtlı işletmelerin tamamında sunulduğu anlamına gelmez.','brain')+'<div class="hmt-psy-guides">'+topics.map((v,i)=>feature(...v,i+1)).join('')+'</div>');
 if(top)top.before(types);else list.before(types);
 const publicPsych=[
 ['Zonguldak Atatürk Devlet Hastanesi · Psikiyatri','Zonguldak Merkez','Ruh Sağlığı ve Hastalıkları polikliniğinin resmî hizmet açıklamasını okuyun. Güncel hekim ve muayene randevusu için MHRS üzerinden kontrol edin.',official.ataturk,'Psikiyatri Birimini Aç','brain'],
 ['Atatürk Devlet Hastanesi · Toplum Ruh Sağlığı Merkezi','Zonguldak Merkez','Belirli ruhsal hastalıkları olan bireylere yönelik toplum temelli takip ve destek hizmetlerini tanıyın. Başvuru ve kabul koşullarını kurumdan öğrenin; genel psikolog randevu hattı değildir.',official.trsm,'TRSM Resmî Bilgileri','heart'],
 ['Zonguldak İl Sağlık Müdürlüğü','İl genelinde','İl ve ilçelerdeki kamu sağlık tesisleri ve güncel duyurular için resmî kurumu inceleyin. Psikiyatri branşını ve hizmet verilen hastaneyi MHRS üzerinden doğrulayın.',official.ism,'İl Sağlık Müdürlüğü','shield']
 ];
 const publicSec=section('hmt-psy-public',head('KAMU RUH SAĞLIĞI HİZMETLERİ','Zonguldak’ta kamu kurumlarından destek almak','Ruh sağlığı ve hastalıkları poliklinikleri tıbbi değerlendirme ve takip hizmeti verir. Psikolojik destek ve toplum ruh sağlığı hizmetlerinin kapsamı farklıdır. Resmî kurum sayfaları ve kamu randevu sistemleri üzerinden doğru başvuru yerini öğrenin.','brain')+'<div class="hmt-psy-portal-grid">'+publicPsych.map(v=>portal(v[0],'<strong>'+v[1]+'</strong> · '+v[2],v[3],v[4],v[5])).join('')+'</div><div class="hmt-psy-notice"><p><strong>İlçeler için:</strong> Ayrı bir “Zonguldak İlçelerini Keşfet” turizm bölümü oluşturulmaz. İlçe filtresi kayıtlı işletmeleri seçer; kamu hastanelerinin psikiyatri randevularını MHRS’den kontrol edin. Her ilçede bağımsız bir ruh sağlığı merkezi bulunduğu varsayılmaz.</p></div>');
 if(top)top.after(publicSec);else types.after(publicSec);
 const choice=section('hmt-psy-choice',head('İLK GÖRÜŞMEYE HAZIRLIK','Destek almadan önce dört önemli kontrol','Doğru uzmanı seçmek yalnızca yakın bir adres bulmak değildir. Görüşme amacını, meslek unvanını, yöntemini, randevu düzenini ve gizlilik koşullarını birlikte değerlendirin.','conversation')+'<div class="hmt-psy-checklist__grid">'+[
 check('I','Uzmanın eğitim ve yetkinliği','Psikolog, klinik psikolog, psikolojik danışman veya psikiyatrist unvanlarını aynı kabul etmeyin. İlgili eğitim ve mesleki yetkiyi doğrulayın.'),
 check('II','Hedef ve görüşme biçimi','İlk görüşmenin amacı, ortalama süresi, online veya yüz yüze çalışma yöntemi ve seans aralığı hakkında bilgi alın.'),
 check('III','Ücret ve iptal koşulları','Görüşme bedelini, olası paket koşullarını, iptal/değişiklik süresini ve ödeme belgesini açıkça öğrenin.'),
 check('IV','Gizlilik ve yönlendirme','Kişisel bilgilerin nasıl korunduğunu ve tıbbi değerlendirme ya da acil destek gerektiren durumlarda nasıl yönlendirme yapıldığını sorun.')
 ].join('')+'</div>');
 list.before(choice);
 list.classList.add('hmt-psy-directory');const title=list.querySelector('h2');if(title)title.textContent='Zonguldak’ta Kayıtlı Psikoloji İşletmeleri';
 // Edit only the displayed category label on psychology listing with zng-056 image.
 const recommendedCard=Array.from(list.querySelectorAll('.hmtfood__card')).find(card =>
   card.querySelector('img[src*="zng-056"],source[srcset*="zng-056"],a[href*="hmt-zng-056"]') ||
   card.innerHTML.includes('zng-056.webp')
 );
 if (recommendedCard) {
   const label=recommendedCard.querySelector('.hmtfood__listing-label');
   if(label && /aylık\s+üyelik\s+avantajları/i.test(label.textContent.trim())) {
     label.textContent='HELLO MY ÖNERİYOR';
   }
 }
 const rights=section('hmt-psy-rights',head('MAHREMİYET VE GÜVENLİ DESTEK','Görüşme sürecinde bilmeniz gerekenler','Görüşmenin güvenli, saygılı ve açık sınırlarla yürütülmesi önemlidir. Kişisel sağlık ve danışmanlık bilgilerinin korunması, hizmet kapsamının şeffaf anlatılması ve gerektiğinde uygun kuruma yönlendirme yapılması sürecin temel parçalarıdır.','shield')+'<div class="hmt-psy-guides">'+[
 feature('Gizlilik ve kişisel verilerin korunması','Görüşme notlarının ve paylaşılan bilgilerin nasıl tutulduğunu, kimin erişebileceğini ve gizliliğin hangi durumlarda yasal olarak sınırlandırılabileceğini öğrenin.','Hatırlatma: Mahremiyet sorularını ilk görüşmede açıkça sorun.','shield',1),
 feature('Şeffaf çalışma ve mesleki sınırlar','Görüşmenin amacı, sunulan hizmetin kapsamı, kullanılan yöntem ve görüşme dışında nasıl iletişim kurulacağı önceden anlaşılmalıdır. Belirsiz tedavi garantilerine güvenmeyin.','Hatırlatma: Kesin iyileşme vaadi profesyonel yaklaşımın ölçütü değildir.','conversation',2),
 feature('Gerektiğinde tıbbi değerlendirme','Uyku, iştah, dikkat, duygu durum veya günlük işlevsellikteki değişimler bazen tıbbi değerlendirme gerektirebilir. İlgili uzmanlar gerektiğinde psikiyatri ve diğer sağlık birimlerine yönlendirebilir.','Hatırlatma: Tıbbi tanı ve ilaç konularında hekime başvurun.','brain',3)
 ].join('')+'</div>');
 list.after(rights);
 const officialSec=section('hmt-psy-official',head('RESMÎ SAĞLIK BAĞLANTILARI','Doğru işlemler için resmî sistemler','Kamu psikiyatri randevusu, kişisel sağlık kayıtları ve Zonguldak kamu sağlık kurumları hakkında bilgi için resmî hizmetlerden yararlanın. Bu bağlantılar özel psikolog seansı rezervasyonu oluşturmaz.','file')+'<div class="hmt-psy-portal-grid">'+[
 portal('MHRS · Kamu psikiyatri randevuları','Sağlık Bakanlığına bağlı uygun kamu sağlık kuruluşlarında psikiyatri branşına ilişkin randevuları arayın. Özel danışmanlık seansı için kullanılmaz.',official.mhrs,'MHRS’ye Git','clock'),
 portal('e-Nabız · Sağlık kayıtları','Hesabınızda mevcut olan sağlık raporlarını, tetkikleri ve tıbbi kayıtları güvenli biçimde inceleyin.',official.nabiz,'e-Nabız’a Git','file'),
 portal('e-Devlet · Sağlık işlemleri','Kamu kurumlarının elektronik sağlık hizmetlerine kişisel hesabınız üzerinden erişin.',official.gov,'e-Devlet Sağlık Hizmetleri','shield'),
 portal('Zonguldak İl Sağlık Müdürlüğü','Sağlık tesisleri, kurum bilgileri ve güncel resmî duyuruları inceleyin.',official.ism,'Resmî Kurum Sitesi','heart')
 ].join('')+'</div>');
 rights.after(officialSec);
 const emergency=section('hmt-psy-emergency',head('ACİL DESTEK VE SAĞLIK İLETİŞİMİ','Acil tehlikeyle genel bilgi başvurusunu ayırın','Kişinin kendisine veya başkasına zarar verme riski, acil tıbbi tehlike veya ambulans gerektiren bir durum söz konusuysa 112 aranmalıdır. Sağlık hizmetleriyle ilgili soru, görüş ve şikâyetler ise 184 SABİM üzerinden iletilebilir.','heart')+'<div class="hmt-psy-emergency-grid">'+
 '<article class="hmt-psy-emergency-card">'+motif('heart')+'<span class="hmt-psy-emergency-card__eyebrow">ACİL ÇAĞRI MERKEZİ</span><h3>112</h3><strong>Hayati tehlike ve acil müdahale</strong><p>Kendine zarar verme konusunda yakın ve ciddi tehlike, hayati risk veya acil ambulans ihtiyacında 112’yi arayın. Bu hat terapi veya randevu danışma hattı değildir.</p>'+btn('tel:112','112’yi Ara',true)+'</article>'+ 
 '<article class="hmt-psy-emergency-card hmt-psy-emergency-card--184">'+motif('shield')+'<span class="hmt-psy-emergency-card__eyebrow">SAĞLIK BAKANLIĞI İLETİŞİM MERKEZİ</span><h3>184 <small>SABİM</small></h3><strong>Sağlık hizmetlerine ilişkin bilgi ve başvuru</strong><p>Sağlık kurumlarıyla ilgili soru, talep, görüş ve şikâyetlerinizi iletin. 184, psikolojik kriz müdahalesi veya ambulans hattı değildir.</p>'+btn('tel:184','184 SABİM’i Ara',true)+'</article></div><div class="hmt-psy-notice"><p><strong>Randevu notu:</strong> Kamu psikiyatri poliklinikleri için '+btn(official.mhrs,'MHRS’yi Aç',true)+' bağlantısını kullanın. Özel psikolog veya danışmanlık merkezleri kendi randevu kanallarını kullanabilir.</p></div>');
 officialSec.after(emergency);
 const questions=[
 ['Psikolog ile psikiyatrist arasındaki fark nedir?','Psikiyatrist tıp hekimidir ve tıbbi değerlendirme, gerektiğinde ilaç tedavisi uygulayabilir. Psikolog ve psikolojik danışmanların yetkileri ve çalışma alanları eğitimlerine ve ilgili düzenlemelere bağlıdır.'],
 ['İlk görüşmede neler konuşulur?','Başvuru nedeniniz, beklentileriniz, görüşme düzeni, mahremiyet koşulları ve uygun çalışma yöntemi ele alınabilir. Rahat olmadığınız konuları ve sorularınızı açıkça ifade edebilirsiniz.'],
 ['Çocuk veya ergen için nasıl uzman seçilir?','İlgili yaş grubuyla çalışmaya yönelik eğitim, deneyim ve ebeveynin süreçteki rolü sorulmalıdır. Gerekirse çocuk psikiyatrisi değerlendirmesine yönlendirme yapılabilir.'],
 ['Online görüşme herkese uygun mudur?','Teknik erişim ve gizlilik uygun olsa bile bazı durumlarda yüz yüze veya tıbbi değerlendirme gerekebilir. Uzmanla koşulları görüşün.'],
 ['Kaygı, uyku veya duygu durum şikâyetinde nereye başvurmalıyım?','Yakınmaların sıklığı, şiddeti ve günlük yaşamı etkileme biçimi önemlidir. Uygun ruh sağlığı uzmanı veya hekim değerlendirmesi için başvurabilirsiniz.'],
 ['Seansların sayısı ve ücretleri sabit midir?','Hayır. Kullanılan yöntem, ihtiyaç, kurum koşulları ve görüşme süresi değişebilir. Ücret ve iptal koşullarını önceden sorun.'],
 ['Psikolojik değerlendirme testi tanı koyar mı?','Tek bir test her durumu açıklamaz. Ölçme araçları yetkin kişilerce uygun amaçla uygulanmalı ve gerektiğinde diğer değerlendirmelerle birlikte yorumlanmalıdır.'],
 ['Acil kendine zarar verme tehlikesinde ne yapmalıyım?','Acil ve ciddi tehlikede 112’yi arayın; kişiyi mümkünse yalnız bırakmayın ve güvenli bir ortamda profesyonel acil yardım isteyin.']
 ];
 const faqs=section('hmt-psy-faq',head('SIK SORULAN SORULAR','Psikolojik destek hakkında merak edilenler','Uzman seçimi, ilk görüşme, online destek ve kamu sağlık başvuruları konusunda sık sorulan soruların yanıtları.','help')+'<div class="hmt-psy-faq-grid">'+questions.map((v,i)=>faq(i+1,...v)).join('')+'</div>');
 emergency.after(faqs);
 const guides=[
 ['Medikal','medical','Tıbbi cihazlar, ortopedik ürünler ve evde bakım malzemeleri rehberi.','shield'],
 ['Sağlık','health','Hastaneler, aile sağlığı, kamu randevuları ve sağlık hizmetleri.','heart'],
 ['Eczaneler','pharmacies','Eczane adresleri, ilaç temini ve nöbetçi eczane resmî bağlantıları.','pill'],
 ['Özel Klinikler','private_clinics','Özel hastane ve klinik türleri, başvuru ve iletişim seçenekleri.','file'],
 ['Diş Sağlığı','dentistry','Ağız ve diş muayenesi, kamu merkezleri ve diş tedavileri rehberi.','tooth'],
 ['Optikler','opticians','Gözlük, cam ve optik işletmelerinin adres ve iletişim bilgileri.','monitor'],
 ['İşitme Cihazları','hearing_aids','İşitme cihazı uygulama merkezleri ve satış sonrası destek.','hearing']
 ];
 const related=section('hmt-psy-related',head('SAĞLIK REHBERLERİ','İhtiyacınıza göre diğer sağlık başlıklarına geçin','Ruh sağlığı alanının yanında ihtiyaç duyabileceğiniz tıbbi hizmet ve işletme rehberlerine ayrı bağlantılardan ulaşın. Psikoloji sayfası kendisine bağlantı vermez.','brain')+'<nav class="hmt-psy-related-grid" aria-label="Diğer sağlık rehberleri">'+guides.map((v,i)=>'<a class="hmt-psy-related-card" href="'+city+v[1]+'">'+motif(v[3])+'<span>'+String(i+1).padStart(2,'0')+'</span><h3>'+v[0]+'</h3><p>'+v[2]+'</p><strong>Rehberi Aç ↗</strong></a>').join('')+'</nav>');
 faqs.after(related);
 const reg=document.createElement('section');reg.className='hmt-psy-register';reg.innerHTML='<div><span class="hmt-psy-eyebrow">ZONGULDAK · İŞLETMELER İÇİN</span><h2>Psikoloji işletmenizin rehber kaydını yönetin</h2><p>Psikoloji veya danışmanlık alanında faaliyet gösteren işletmenizi ücretsiz ekleyebilir ya da mevcut kaydınızı sahiplenmek için başvurabilirsiniz. Yayınlanan mesleki yetkinlik ve iletişim bilgilerinin doğruluğu kontrol edilmelidir.</p></div><nav>'+btn(official.signup,'İşletmeni Ücretsiz Ekle',true)+btn(official.login,'İşletme Girişi',true)+'</nav>';
 more.before(reg);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
}());