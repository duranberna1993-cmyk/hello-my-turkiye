# HMT Zonguldak Belediyecilik & Projeler 1.0.3

Sadece `/hmt-test/sehirler/zonguldak/?hmt_konu=municipality` görünümünde çalışır. ID 6984 ortak şablon kısa kodu değiştirilmez. Hazır HMT Sağlık/Eczaneler tasarımının Tienne, bordo #A3263A, krem kart, gölge, 4/2/1 responsive grid ve mevcut SVG motifleri kullanılır. İlçe sayfası açılmaz, 81 ilde etkinleşmez.

## Mimari
- `template_redirect` output-buffer ile ilk HTML çıktısına gerçek linkli, server-rendered belediyecilik rehberi eklenir. 3 yerleşim çapasından herhangi biri eksikse dönüşüm yapılmaz; eski site korunur.
- Orijinal HMT Central Banner üst-alt kayıtları, 15 ana konu bağlantıları, footer ve ortak şehir şablonu tutulur. Sadece alt banner 15 ana konunun üstüne taşınır.
- Yeni görünüm başarıyla enjekte edilirse `body.hmtmun-live` eklenir ve sadece o durumda turistik eski kapak/ilçe kopyaları gizlenir.
- SEO yalnızca `?hmt_konu=municipality` sayfasına title/description/canonical/OG/Twitter/CollectionPage uygulanır. Ortak WordPress sayfasındaki Rank Math focus keyword meta yazılmaz; konuya özgü focus ifadesi "Zonguldak belediyeleri" olarak dokümante edilir.

## Kullanılan gerçek fotoğraflar (mevcut WordPress Medya)
- Hero: #9658 `hmt-zonguldak-ulasim-gercek-37291183.jpg` kent merkezi/liman/kıyı.
- Kent ulaşım kartı: #9660 `hmt-zonguldak-belediye-halk-otobusleri-gercek-2026.jpg`.
Orijinal medya kayıtları, hak sahipliği ve alt bilgileri değiştirilmez.

## Resmî bilgi kaynakları (sayfada uzun dipnot olarak sergilenmez)
- Zonguldak Belediyesi: https://www.zonguldak.bel.tr/ ; https://www.zonguldak.bel.tr/e-belediye ; https://www.zonguldak.bel.tr/projeler ; https://www.zonguldak.bel.tr/otobus-saatleri
- 2026 İmar Revizyonu: https://www.zonguldak.bel.tr/haberler/revizyon-imar-planlari-degerlendirme-toplantisi-gerceklestirildi
- E-devlet il rehberi: https://www.turkiye.gov.tr/zonguldak-belediyeleri
- Çaycuma projeler: https://caycuma.bel.tr/projeler/ ; Nisan 2026 Varagel ve ÇAYBEL forum: https://caycuma.bel.tr/projeler-tam-not-aldi/
- Kdz Ereğli: https://www.kdzeregli.bel.tr/ ve ebelediyem.kdzeregli.bel.tr (2026 yenileme).
- Devrek: https://ebelediye.devrek.bel.tr/ (evrak, ödeme, nikah, ruhsat).
- Kozlu: https://www.kozlu.bel.tr/proje-calismalarimiz (proje *çalışmaları*, tamamlandı iddiası yok).
- Gökçebey, Kilimli, Alaplı: belediye siteleri ve resmî e-devlet sayfaları.
- İl Özel İdaresi: https://zonguldakozelidare.gov.tr/

## Test ve geri alma
- PHP syntax, URL/8 ilçe kontrolü, ekran boyutları, WordPress server-head and meta.
- CSS işlevleri yalnız `body.hmtmun-live` içinde; diğer 21 görünüm etkilenmez.
- Geri alma: WordPress'te sadece `hmt-municipality-zonguldak` eklentisini devre dışı bırak. DB kayıtları, banner işletmeleri ve başka il/sayfaların içeriği değiştirilmez.

## 1.0.2 — Başkanın resmî fotoğrafı ve özgeçmiş
- Zonguldak Belediyesi resmî başkan sayfası: https://www.zonguldak.bel.tr/baskan. Fotoğraf WordPress medya #9783, dosya: hmt-zonguldak-belediye-baskani-tahsin-erdem-resmi-portre.png.
- Üst akış: Giriş fotoğrafı → Tahsin Erdem biyografi kartı → belediye işlem kartları.
- Önceki 1.0.1 hizmet ve kurum kartları korunmuştur. Etki yalnızca ?hmt_konu=municipality.

## 1.0.3 — Başlık/açıklama hizalama ve mükerrer eski bilgi kartlarını temizleme (24.11.2026)
- `.hmtfood__directory-intro` eski genel başlığını site kapsamına dokunmadan yalnız bu konu için aynı konumda tek sunucu tarafı `.hmtmun-context` bileşeniyle değiştirir. “Belediyecilik & Projeler · Zonguldak” başlığı ile e-Devlet bilgilendirme açıklaması birlikte merkezlenir.
- Yalnız eski “Hangi kurumdan bilgi alınır?” ve “Projeleri takip etmek” açıklama kartları sunucu HTML dönüşümünden ayıklanır; resmî bağlantılı yeni iki kart korunur. Banner, Belediye Başkanı, 6 işlem kartı, 8 ilçe ve 15 konu bölümleri değiştirilmez.
- Yerel Chromium 1440/768/390: her başlık bir kez; merkez hizalama; taşma 0; 2 bilgi kartı, 2 banner, 8 ilçe, 6 işlem kartı korunmuş. PHP lint başarılı.
- WordPress'te eklenti 1.0.3 etkin. Sunucu HTML denetiminde eski başlık tekrarları kalmadı (h3 listesinde her biri bir kez), HTTP 200, konu canonical doğru.
- Geri dönüş için WordPress'te önceki `hmt-municipality-zonguldak` 1.0.2 ZIP sürümünü yüklemek veya sadece bu eklentiyi kapatmak yeterlidir.
