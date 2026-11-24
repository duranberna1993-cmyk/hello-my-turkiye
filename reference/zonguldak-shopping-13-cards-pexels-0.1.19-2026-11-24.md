# HMT Zonguldak Alışveriş — 04–13 içerik ve Pexels görselleri (0.1.19)
**Tarih:** 24 Kasım 2026 · **Hedef:** yalnız `/hmt-test/sehirler/zonguldak/?hmt_konu=shopping`

## Tamamlanan teknik değişiklik
- Kullanıcının istediği 04–13 arasındaki **10 yeni alışveriş rehberi bölümü** orijinal **01–03 editoryal bölümünün içine** sunucu tarafında PHP ile eklendi. İşletme listesi, filtreler, bannerlar ve 8 ilçe navigasyonu korunur.
- Orijinal `hmt-shopping-zonguldak 0.2.0` eklentisine dokunulmadı. Sadece bağımsız `hmt-shopping-native-bridge` eklentisi **0.1.18 → 0.1.19** yükseltildi; `/hmt-test` WordPress'e `overwrite=true` ile yüklendi ve **active** olarak doğrulandı.
- PHP `hmt_shop_native_additional_chapters()` fonksiyonu medya kayıtlarını önce doğrular ve kaybolmuş medya varsa yeni kartları yazmaz. Var olan `hmtshop-avm`, `hmtshop-zanaat`, `hmtshop-pazar` işaretleri ve `Zonguldak’ın Alışveriş İşletmeleri` başlığı arasına, beklenen tek HTML eşleşmesinde kartları enjekte eder. Tekrar çalıştırmada kartları çoğaltmaz.
- Krem `#FFF8F4`, bordo `#A3263A`, Tienne ve ortak SVG motif standardı korunmuştur. 3 sütun >1020px, 2 sütun 651–1020px, 1 sütun <=650px; son 13. kart genişlik dolduran kapanış bannerı olarak ayarlanmıştır.

## Pexels'ten WordPress medya kütüphanesine bizzat alınan 10 fotoğraf
Bunlar gerçek fotoğraflardır fakat **Zonguldak'taki özgül işletme veya mekânın fotoğrafı oldukları iddia edilmiyor**. Hiçbir sayfa kartında fotoğraf kaynağı, kredi veya temsili görsel altyazısı gösterilmez. Alternatif metin yalnız içeriği tarif eder.

| Bölüm | Konu | WP medya ID | Gerçek görsel |
|---|---|---:|---|
| 04 | Taze balık tezgâhları | 9846 | Balık tezgâhı |
| 05 | Tescilli ürünler | 9847 | Türkiye'de hasat edilmiş fındık |
| 06 | Madenci temalı hediyelikler | 9848 | Madenci bareti ve maden lambaları |
| 07 | Kadın kooperatifleri | 9849 | El işi üretimi yapan kadınlar |
| 08 | Orman ve doğal ürünler | 9850 | Kestane satış tezgâhı |
| 09 | Sahaf ve antikacı | 9851 | Sahaf dükkânı ve eski kitaplar |
| 10 | Bakır/ahşap/sepet | 9852 | Bakır eşyalar ve örgü sepetler |
| 11 | Fırın/pastane | 9853 | Baklava vitrini |
| 12 | Kışlık ürünler | 9854 | Turşu kavanozları |
| 13 | Güvenli alışveriş | 9855 | Kartlı ödeme |

## İçerik doğruluğu
- Kullanıcının 05'teki **Alaplı fındığı** ifadesi yöresel üretim bağlamında korundu ancak coğrafi işaret tescilli olarak sunulmadı; TÜRKPATENT'te doğrulanan örnekler **Karadeniz Ereğli Osmanlı Çileği** ve **Devrek Beyaz Baklavası**.
- Kullanıcının 11'deki “Ereğli beyaz baklava” ifadesi **Devrek beyaz baklavası** olarak düzeltildi.
- 13'te AVM saatleri yaklaşık bilgi olarak anlatıldı; işletmeye göre değişebileceği açıklandı.

## Sunucu ve bağımsız görünüm testleri
- WordPress URL `?hmt_konu=shopping&hmt_refresh=119`: **HTTP 200**, tek H1 `Zonguldak Alışveriş Rehberi`; başlık 01–13 tamamı görünür; 3 yerel işletme ve ilçeler korunur; eksik görsel alt metni **0**. 8/8 PHP QA koşulu **yes**.
- `?hmt_konu=restaurants`, `holiday_planner` ve `education`: **HTTP 200** ve 04/13 başlıkları sızmadı.
- WP medya #9846–#9855 başarıyla yüklenmiş, resimlerin gerçek boyutları ve kaynakları media-create dönüşünde doğrulanmıştır.
- `php -l`: syntax OK; `unzip -t`: ZIP sağlam.
- Bağımsız Chromium **yerel HTML test düzeneği**, CSS ve uzun Türkçe metinlerle: 1440px **3 sütun**, 1020 ve 820px **2 sütun**, 390px **1 sütun**, her 4 viewportta scrollWidth <= viewport; toplam 13 kart. Son 13 numara 1440px'de satır boyunca **1170px**. Bu bir **yerel düzen testi**, gerçek WordPress fotoğraflı ekranın görsel kabulü değildir.
- WordPress screenshot servisi 1440 ve 390 için **ready** döndürdü, ama pikselleri açılamadı; gerçek kullanıcı tarayıcısı görsel olarak incelenmedi, butonlara gerçek tıklama yapılmadı.

## Geri alma ve kaynak
- İndirilebilir ZIP `/mnt/data/hmt-shopping-native-bridge-0.1.19.zip` bu konuşmaya eklidir.
- Yalnız `hmt-shopping-native-bridge` eklentisi 0.1.18 ZIP ile overwrite=true geri yüklenebilir veya devre dışı bırakılabilir. Eski `hmt-shopping-zonguldak` 0.2.0 değiştirilmedi. Canlı WordPress'e dağıtım yok.
