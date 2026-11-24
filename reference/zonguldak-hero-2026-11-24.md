# Zonguldak ana giriş – 24 Kasım 2026

**Kapsam:** Yalnızca /hmt-test/sehirler/zonguldak/ TR ana sayfa #6984. Konu sayfaları ve Tatil Planlayıcı kapsam dışıdır.

**Değişiklik öncesi sayfa blokları:**

```html
<!-- wp:shortcode -->
[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]
<!-- /wp:shortcode -->
```

**Resim:** WordPress medya #9658, 1400×933 gerçek Zonguldak merkez-liman fotoğrafı.

**Geri alma:** WordPress #6984 sayfasının en son eklenen core/html bloğunu kaldır; ilk core/shortcode bloğunu kesinlikle koru.

**Düzenleme bloğu:**

```html
<!-- wp:html -->
<style id="hmt-zonguldak-hero-20261124">
body.page-id-6984 .hmtip .hmtip__hero.hmtmotion__cover { isolation:isolate; }
body.page-id-6984 .hmtip .hmtip__hero.hmtmotion__cover > img { object-fit:cover!important;object-position:center 46%;filter:none!important;opacity:1!important;mix-blend-mode:normal!important; }
body.page-id-6984 .hmtip .hmtip__hero.hmtmotion__cover::after {background:linear-gradient(90deg,rgba(13,17,20,.56),rgba(13,17,20,.10))!important;}
body.page-id-6984 .hmtip .hmtmotion__covertext {position:relative;z-index:2;background:transparent!important;border:0!important;box-shadow:none!important;backdrop-filter:none!important;}
body.page-id-6984 .hmtip .hmtmotion__covertext .hmt-hero-slogan {display:table!important;max-width:100%;width:auto;padding:10px 18px;margin:0 0 16px;background:rgba(122,27,49,.79)!important;border:1px solid rgba(255,248,244,.48);border-radius:5px;color:#FFF8F4!important;font:700 clamp(12px,1.6vw,17px)/1.45 "Tienne",Georgia,serif!important;letter-spacing:.095em;box-shadow:0 8px 24px rgba(19,9,15,.18);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);}
body.page-id-6984 .hmtip .hmtmotion__covertext h2 {font-family:"Tienne",Georgia,serif!important;color:#FFF8F4!important;text-shadow:0 3px 16px rgba(0,0,0,.62);background:transparent!important;}
body.page-id-6984 .hmtip .hmtmotion__covertext > p {font-family:"Tienne",Georgia,serif!important;color:#FFF8F4!important;max-width:790px;line-height:1.65;text-shadow:0 2px 12px rgba(0,0,0,.74);background:transparent!important;}
body.page-id-6984 .hmtip .hmt-hero-actions {display:flex;gap:13px;flex-wrap:wrap;align-items:center;margin-top:24px;}
body.page-id-6984 .hmtip .hmt-hero-actions a {font-family:"Tienne",Georgia,serif!important;color:#FFF8F4!important;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center;min-height:46px;line-height:1.3;text-align:center;transition:transform .2s ease,background-color .2s ease,border-color .2s ease;}
body.page-id-6984 .hmtip .hmt-hero-actions .hmt-hero-login {background:#A3263A!important;border:1px solid #c88794!important;padding:12px 23px;border-radius:5px;font-weight:700;box-shadow:0 5px 18px rgba(28,8,15,.24);}
body.page-id-6984 .hmtip .hmt-hero-actions .hmt-hero-login:hover {background:#812136!important;}
body.page-id-6984 .hmtip .hmt-hero-actions a:hover {transform:translateY(-2px);}
body.page-id-6984 .hmtip .hmt-hero-actions a:focus-visible {outline:3px solid #FFF8F4;outline-offset:3px;}
@media(max-width:640px) {
 body.page-id-6984 .hmtip .hmtmotion__covertext .hmt-hero-slogan {padding:8px 12px;letter-spacing:.055em;}
 body.page-id-6984 .hmtip .hmtmotion__covertext > p {font-size:clamp(14px,3.4vw,17px)!important;line-height:1.55;}
 body.page-id-6984 .hmtip .hmt-hero-actions {gap:9px;}
 body.page-id-6984 .hmtip .hmt-hero-actions a {min-height:44px;padding:10px 14px!important;}
}
@media(prefers-reduced-motion:reduce){body.page-id-6984 .hmtip .hmt-hero-actions a {transition:none!important;transform:none!important;}}
</style>
<script id="hmt-zonguldak-hero-script-20261124">
(function(){
"use strict";
var PHOTO="https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-zonguldak-ulasim-gercek-37291183.jpg";
var LOGIN="https://hellomyturkiye.com/hmt-test/sign-in-2/";
var DESC="Karadeniz’in kıyısında taşkömürünün mirası, antik kentler, yeşil vadiler ve sekiz ilçede yaşanan bir şehir. Zonguldak’ı doğası, kültürü ve insanıyla keşfedin.";
function apply(){
 if(location.pathname.replace(/\/+$/,"/")!=="/hmt-test/sehirler/zonguldak/" || new URLSearchParams(location.search).has("hmt_konu")) return;
 if(!document.body.classList.contains("page-id-6984")) return;
 var hero=document.querySelector(".hmtip .hmtip__hero.hmtmotion__cover");
 if(!hero) return;
 var content=hero.querySelector(".hmtmotion__covertext");
 if(!content) return;
 var img=hero.querySelector("img");
 if(img && img.getAttribute("src")!==PHOTO){
   img.removeAttribute("srcset");img.removeAttribute("sizes");
   img.src=PHOTO;img.alt="Zonguldak kent merkezi, liman ve Karadeniz kıyısı";
   img.width=1400;img.height=933;img.setAttribute("fetchpriority","high");
 }
 var eyebrow=content.querySelector(".hmt-hero-slogan,.hmtip__eyebrow");
 if(!eyebrow){eyebrow=document.createElement("span");content.insertBefore(eyebrow,content.firstChild);}
 eyebrow.textContent="KARA ELMASIN BAŞKENTİ";
 eyebrow.classList.add("hmt-hero-slogan");
 var title=content.querySelector("h2,h1");if(title) title.textContent="Zonguldak";
 var description=content.querySelector("p");
 if(!description){description=document.createElement("p");if(title)title.insertAdjacentElement("afterend",description);else content.appendChild(description);}
 description.textContent=DESC;
 var explore=Array.from(content.querySelectorAll("a")).find(function(a){return a.getAttribute("href")==="#hmtip-profile" || a.textContent.toLocaleLowerCase("tr-TR").includes("şehri keşfet");});
 if(!explore){explore=document.createElement("a");explore.className="hmtmotion__button";content.appendChild(explore);}
 explore.href="#hmtip-profile";explore.textContent="Şehri keşfet ↓";
 var actions=content.querySelector(".hmt-hero-actions");
 if(!actions){actions=document.createElement("div");actions.className="hmt-hero-actions";explore.parentNode.insertBefore(actions,explore);}
 actions.appendChild(explore);
 var login=Array.from(actions.querySelectorAll("a")).find(function(a){return a.getAttribute("href")===LOGIN;});
 if(!login){login=document.createElement("a");actions.appendChild(login);}
 login.href=LOGIN;login.textContent="İşletme Girişi";login.className="hmt-hero-login";
}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",apply,{once:true});else apply();
window.addEventListener("load",apply,{once:true});
})();
</script>
<!-- /wp:html -->
```

## WordPress staging uygulaması ve doğrulama

- **Uygulama:** 2026-11-24 15:17 (Türkiye saati), WordPress sayfa #6984'te `core/shortcode` (indeks 0) korunarak `core/html` (indeks 1) eklendi. WordPress blok ekleme yanıtı `_content_warnings: []`.
- **Geri okuma:** Sayfa `publish`; iki blok mevcut; özel CSS ve JS hem ham hem WordPress REST render içeriğinde korunmuş.
- **Görsel kaydı:** WordPress medya #9658; 1400×933, kaynak `hmt-zonguldak-ulasim-gercek-37291183.jpg`.
- **Hedef sayfalar:** Giriş #1934 (`/hmt-test/sign-in-2/`) yayımlanmış; ücretsiz ekleme #1917 (`/hmt-test/listeleme-ekle/`) yayımlanmış. İkinci sayfada Directorist ekleme formu mevcut. Giriş sayfasında giriş kısa kodu bulunuyor.
- **Bağlantı:** `#hmtip-profile` hedefi orijinal kısa kod render içeriğinde mevcut.
- **AÇIK KABUL:** Gerçek masaüstü/mobil tarayıcı görüntüsü, JS çalıştırma sonucu, fare/dokunma ve uçtan uca tıklama testleri bu oturumda yapılmadı; tamamlandı olarak işaretlenemez. Firecrawl kredi engeli, Browser yetki bağlamı engeli, doğrudan web ve container DNS erişim engeli. Yayına dağıtım ve diğer sayfalarda değişiklik yapılmadı.

## Kullanıcının seçtiği görsel – 24 Kasım 2026, 15:25 TRT

- Kullanıcının konuşmada yüklediği Zonguldak kıyı panoraması WordPress test kütüphanesine aktarıldı. Medya **#9812**, **2048 × 1365**, dosya: `hmt-zonguldak-ana-kapak-neslihan.jpg`.
- 6984 sayfasındaki ikinci **core/html** bloğunda yalnızca önceki `hmt-zonguldak-ulasim-gercek-37291183.jpg` referansı yeni görselle değiştirildi. Görsel genişlik/yükseklik değerleri 2048/1365 oldu.
- Sayfa değişiklik zamanı `2026-11-24T15:25:11`. WordPress `_content_warnings: []` döndürdü.
- **Geri okuma başarılı:** Düzenlenebilir blokta yeni resim URL'si var; eski URL yok. Render edilmiş içerikte yeni URL var. Orijinal kısa kod, bordo şeffaf slogan, krem yazılar, #hmtip-profile ve işletme girişi bağlantıları korunuyor.
- **Önemli:** Görsel Core'un ilk çıktısındaki eski img üzerine sayfa HTML bloğu içindeki JavaScript ile DOMContentLoaded'da uygulanır. Tarayıcıda görsel sonuç ve mobil kabul testi ayrı hâlâ açık; bunlar yapılmadan tam görsel kabul denmez.
- Geri almak için ikinci HTML bloktaki resim URL'sini bir önceki kaynağa döndürmek yeterli; ilk shortcode bloğuna dokunmayın. Canlı ortama dağıtım yapılmadı.
