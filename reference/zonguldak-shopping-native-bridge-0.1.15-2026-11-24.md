# HMT Zonguldak Shopping — Native Bridge 0.1.15, 24.11.2026

**Ortam:** yalnız WordPress `/hmt-test`; hedef `/sehirler/zonguldak/?hmt_konu=shopping`.

## Kullanıcı düzeltme istekleri
1. `ZONGULDAK YEREL REHBER`, `3 işletme kaydı · 8 ilçe` ve aynı intro içindeki `İşletmeleri keşfet / İşletmeni tanıt` tekrar bloğunu kaldır.
2. `İlçeye göre keşfet` ve `Hizmet türü` filtrelerini koru.
3. Kullanıcının kendi fotoğrafıyla kurulu üst kapaktan sonra gelen, `https://images.pexels.com/photos/15068211/...` fotoğrafını, tekrar eden `HELLO MY TÜRKİYE · ZONGULDAK` metnini ve `Temsili alışveriş görseli` yazısını içeren ikinci `hmtshop-hero` bloğunu kaldır. Altındaki gerçek giriş açıklaması ve `AVM ve çarşılar / El sanatları / Yöresel ürünler` nav bağlantılarını koru; filtre ve editoryal rehberi ortak bir kart yüzeyi olarak birleştir.
4. `01 · Şehrin alışveriş noktaları`, `02 · Ustaların izinde`, `03 · Karadeniz'in bereketi` içindeki figür/kart kaymalarını düzelt; resimleri 4:3 oranlı sabit crop yapan, taşmayan grid ve 780px altında tek sütun olarak düzenle.

## Orijinal HTML'ye göre kesin eşleşen sınıflar
- `<div class="hmtfood__intro">...` ardından `<nav class="hmtfood__filter">`.
- `<section class="hmtshop-guide hmtshop-opening"> <header class="hmtshop-hero">...` ardından yararlı açıklama ve bölüm nav.
- `<section id="hmtip-topic-guide" class="hmtshop-guide hmtshop-editorial">` içinde `<article id="hmtshop-avm" class="hmtshop-chapter hmtshop-diamond">`, `<article id="hmtshop-zanaat" class="hmtshop-chapter hmtshop-weave">` ve `<article id="hmtshop-pazar" ...>`. Her birinde `.hmtshop-copy` ve doğrudan `figure img` var.
- Bu sınıflar normal sayfayı değiştiren tahminlerden değil, **0.1.14 sürümünde özel QA parametresiyle alınan WordPress ziyaretçi HTML'sinden** elde edildi.

## Uygulama
- `hmt-shopping-native-bridge` **0.1.15** ZIP, `overwrite=true` ile /hmt-test WordPress'teki mevcut bağımsız köprü eklentisinin üzerine yüklendi; **active=true** olarak doğrulandı.
- Mevcut `hmt-shopping-zonguldak` **0.2.0** eklentisi ve `hmt-central-core`, Tasarım Merkezi değişmedi. Sayfa #6984'te ilave HTML bloğu oluşturulmadı.
- PHP, yalnız shopping konusunun sunucuda oluşmuş HTML'sini işliyor. Kaldırılacak intro ve stock hero için içeriğe özgü guard var; eşleşme yoksa dokunmaz. Filtreler, bannerlar, gerçek işletmeler ve başka konular korunur.
- CSS sadece `body.hmt-shop-native` altında etkindir. `hmtshop-opening` ve filtre arası birleşik krem kart; figürlerde aspect-ratio 4/3, object-fit cover ve mobil tek sütun, kaymaları önlemek için width/min-width/transform kuralları.
- Kullanıcının seçtiği #9821 gerçek fotoğrafı üst girişte korunur. Rank Math OG resim de #9821. Test ortamının `noindex,nofollow` politikası korunur.

## Kabul/test kanıtı (WordPress sunucu çıktısı)
QA URL: `?hmt_konu=shopping&hmtshop_probe=qa-20261124`. Sonuçların **7/7'si yes**:
- `intro_removed`, `filters_kept`, `duplicated_photo_removed`, `guide_nav_kept`, `business_list_kept`, `chapters_kept`, `original_3_cards_kept`.
Normal `?hmt_konu=shopping` HTTP **200**, H1 yalnız `Zonguldak Alışveriş Rehberi`, tanılama H6 başlıkları **yok**. Devrek Bastonevi, Aynur Abla ve Hafize Ana işletmeleri ile Zonguldak ilçeleri listesi korunmuş. Görsel alt metni eksik **0**. Son sunucu çıktısı yaklaşık **1348 kelime**.
- `restaurants`, `holiday_planner` ve `education` konu URL'leri ayrı test edildi: her biri HTTP 200, shopping başlığı bu sayfalara taşınmıyor.
- WordPress screenshot servisi: masaüstü 1440x3800 ve mobil 390x3800 `status=ready`, ancak **görüntü bitleri uygulama üzerinden açılamadığı için görsel kabul tamamlandı denmez**. Gerçek buton tıklama/hover testi de yapılamadı.
- Python tinycss2: CSS parse hatası 0. PHP CLI syntax: no syntax errors.

## Kalan açık konular
- Ekran görüntülerinde 01/02/03 resimleri fiilen hizalı mı, metin taşması var mı: gerçek tarayıcı kabulü gerekir.
- İki ayrı `Yerel İşletme Seçkisi` başlığı bağımsız işletme/bannner katmanlarından geldiği için bu dar kapsamda kaldırılmadı.
- Ziyaretçi bağlantılarının gerçek tıklama ve etkileşim kontrolleri tamamlanmadı.

## Geri alma
Sadece **HMT Zonguldak Alışveriş — Native Editorial Bridge** eklentisini devre dışı bırak veya önceki kaynak ZIP `hmt-shopping-native-bridge-0.1.12.zip` üzerinden `overwrite=true` kur. Diğer eklentileri ve Zonguldak sayfa #6984 içeriğini değiştirme.

**Kaynak ZIP:** Bu konuşmanın çıktı dosyası `/mnt/data/hmt-shopping-native-bridge-0.1.15.zip`; doğrudan kullanıcıya link verilir. Kodu kullanıcıdan tekrar istemeyin.
