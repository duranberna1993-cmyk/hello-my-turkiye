# HMT Zonguldak — 21 Konu Tasarım Denetimi ve Merkezîleştirme

**Tarih:** 21 Kasım 2026  
**Referans:** Zonguldak > Gezilecek Yerler (onaylanan Tienne + bordo çizgili dekor + 42 görsel + iki vitrin)  
**Kapsam:** `/hmt-test/sehirler/zonguldak/`, `?hmt_konu=<topic>` (21 rota), İngilizce kök; sadece tasarım katmanı.  
**Veri sağlayıcıları ve işlevler:** Aynen korunur.  
**Test kanıtı:** WordPress bağlı API üzerinden ziyaretçi sayfası başlıkları / HTTP 200 ve ZIP kaynak kodu. CSS'nin gerçek tarayıcıda computed-style ile testi henüz yapılmadı.

## 1. Kaynak envanteri (etkin sistem)

| Katman | Kaynak | Ne üretir | Merkezde nasıl ele alındı |
|---|---|---|---|
| Tema | Astra | Dış container genişliği, tema header/footer | Sadece Zonguldak scoped CSS ile uyumlu tam genişlik; tema değiştirilmez |
| İl/konu HTML | HMT Central Core 5.3.5 / Integrated Pilot | Ana sayfa, 21 konu, rehber açıklamaları, ilçe ve footer | Markup ve içerik değişmez; `.hmtip`, `.hmtmotion` tasarım sınıfları merkezden yönetilir |
| İşletmeler | Directorist 8.11.3 ve HMT konu rehberi köprüsü | İşletme kayıtları, kart verileri | Veri, listeleme, medya bağı korunur; sadece görünüm sınıfları eşlenir |
| İki merkezi vitrin | HMT Merkezi Banner 0.4.4 | Üst-alt işletme seçkileri, sponsor/editorial alanlar | Eklenti çalışmaya devam eder; `.hmtcb-*` font, dekor, renk ve boşlukları merkezden yönetilir |
| Gezi havuzu | HMT Zonguldak Gezilecek Yerler Veri Köprüsü 1.4.0 | 42 gezi yeri, görseller, mesafe ve butonlar | `.hmtplaces42-*` görsel kuralları merkezde; veri ve seçim JS değişmez |
| Tatil Planlayıcı | HMT Zonguldak Tatil Planlayıcı Köprüsü 1.0.0 | Planlayıcı kısa kod, 1–30 gün akışı | Kod, rota, kullanıcı verisi, hesaplama değiştirilmez; yalnız dış rehber konteyneri stillendirilir |
| Eski yazı katmanı | HMT Tienne Font Kontrolü 2.0.0 | Genel Tienne CSS | CSS özdeş biçimde merkezde kopyalandı; eski eklenti pasifleştirilebilir |
| Eski genişlik katmanı | HMT Responsive Tam Genişlik ve Bordo Dekor 1.1.0 | Fullwidth, çoklu ekran ve temel dekor CSS | CSS özdeş biçimde merkezde kopyalandı; eski eklenti pasifleştirilebilir |
| Eski gezi editörü | HMT Gezi İki Açıklama Düzeni 1.4.0 | Üç paragrafı tasarım kapsayıcısına; iki rehber kartını yan yana düzenler | DOM adaptörü merkezde yedeklendi ve fonksiyon çakışması önlendi; eski eklenti pasifleştirilebilir |
| Eski gezi dekor/sıra | HMT Gezi Bütün Sayfa Dekoru 2.1.0 | İkonlar, köşe vurgusu ve tam üst bannerın girişten sonraya alınması | İşlevli DOM adaptörü merkezde yedeklendi; eski eklenti pasifleştirilebilir |
| Zonguldak ana sayfa | WordPress sayfa #6984'te gömülü `[hmt_integrated_province]` + 21 kompakt kart JS | 21 konu kartı ve yönlendirme | Sayfa içeriği değiştirilmedi; `.hmt-z-topicnav-*` görünümü merkez CSS kapsamına alındı |
| İngilizce ana sayfa | WordPress #6985 | EN tasarım ve bağlantılar | Aynı Zonguldak görsel kapsamına dâhil; çeviri verileri değiştirilmez |

**Doğrulanmış font:** Tienne, başlıklar **700 Bold**, açıklamalar **400 Regular**.  
**Tasarımda geçmişten kalan farklı font tanımları:** Core ve Banner kaynaklarında Georgia ve `system-ui` kullanılmış; bu merkez kapsamlı Tienne font kurallarıyla normalleştirilmiştir.  
**Mevcut kaynak renkleri:** Core `#f7f3eb` (kâğıt), `#201d1b` (ana yazı), `#a71724` (kırmızı), `#fffaf2`; onaylı gezi dekorunda `#a3263a` (bordo), `#e5dcd2` (sıcak arka plan), `#f8f5f0` (kart), `#28252a` (yazı). Merkez renk değiştirebilir; mevcut Core değişmez.

## 2. Sayfa sayfa karşılaştırma (ziyaretçi çıktısı + arşiv sınıf eşlemesi)

| Rota | Başlık | Sayfa ailesi | Merkezî tasarım kapsama |
|---|---|---|---|
| `ana sayfa` | Zonguldak | İl / motion | Hero, gezi hikâyesi, 21 konu, ilçe, fotoğraf, iki vitrin, footer |
| `places` | Gezilecek Yerler | Özel içerik / 42 kart | **Referans**: editoryal giriş, bordo köşeler, müze/aile ikonları, 42 kart, iki banner |
| `holiday_planner` | Tatil Planlayıcı | Genel rehber + korumalı planlayıcı | Rehber açıklaması ve banner çevresi; planlayıcı mantığı korumalı |
| `events` | Etkinlik & Deneyimler | Genel rehber | Açıklama, iki rehber kutusu, banner, footer |
| `restaurants` | Restoranlar | İşletme + gastronomi | Sofra açıklamaları, 8 ilçe, yemek kartları, işletmeler, ortaklık alanı |
| `accommodation` | Konaklama | İşletme listesi | Rehber tanıtımı, işletme kartları, banner ve yardımcı alanlar |
| `beaches` | Deniz & Plajlar | Genel rehber | Rehber, kıyı/deniz güvenliği kartları, banner, ilçe |
| `transport` | Ulaşım | İşletme listesi | Ulaşım rehberi, işletmeler, vitrinler, alt alanlar |
| `history` | Tarih & Kültür | Uzun rehber | Müze/antik kent alt bölümleri, notlar, bannerlar |
| `shopping` | Alışveriş | İşletme listesi | Rehber, yerel ürün ve işletme kartları, bannerlar |
| `education` | Eğitim | Genel rehber | Üniversite/okul açıklamaları, uyarı kutuları, banner, ilçe |
| `medical` | Medikal | Sağlık işletmesi | Sektör notları ve işletme kartları |
| `pharmacies` | Eczaneler | Sağlık işletmesi | Eczane giriş rehberi, işletmeler, banner |
| `private_clinics` | Özel Klinikler | Sağlık işletmesi | Kurum rehberi, işletmeler, banner |
| `dentistry` | Diş Sağlığı | Sağlık işletmesi | Klinik rehberi, işletmeler, banner |
| `psychology` | Psikoloji | Sağlık işletmesi | Psikoloji rehberi, işletmeler, banner |
| `opticians` | Optikler | Sağlık işletmesi | Optik rehberi, işletmeler, banner |
| `hearing_aids` | İşitme Cihazları | Sağlık işletmesi | Cihaz rehberi, işletmeler, banner |
| `economy` | Ekonomi & OSB | İşletme listesi | Sanayi/OSB rehberi, işletme seçkileri |
| `municipality` | Belediyecilik & Projeler | Genel rehber | Kurum/duyuru açıklamaları, banner ve ilçeler |
| `sports` | Spor | Genel rehber | Spor rehberi, etkinlik önerileri, banner ve ilçeler |
| `about` | Hakkında | Uzun rehber | Coğrafya, tarih, gündelik yaşam açıklamaları ve bannerlar |

**Bu tabloda geçen sınıflar referans kodları ve kaydedilmiş gerçek sayfa başlıklarıyla eşlenmiştir.** Her kalemin DOM/CSS piksel bazında birebir görsel kabulü değildir. Bağımsız test sayfası üretip tüm alternatif HTML ailelerini tek biçime dönüştürmek yerine, mevcut markup korunmuş ve scoped CSS ile görünüm ortaklaştırılmıştır.

## 3. Yeni tasarım yönetim ilkesi

- **Tek görsel kontrol eklentisi:** `hmt-design-center` → WP Yönetim > **HMT Tasarım Merkezi**.
- **Tek onaylı font:** Tienne Regular + Bold; diğer tüm CSS kaynaklarındaki Georgia / system-ui yükleri görünüm düzeyinde geçersiz kılınır.
- **Ortak değişkenler:** bordo vurgu, koyu bordo, sayfa zemini, rehber zemini, kart zemini, metin rengi, çizgi kalınlığı, süs köşe boyu, doku seviyesi, köşe yarıçapı, sayfa boşlukları ve kart gölgesi.
- **Bileşen aileleri:** Core `hmtmotion-*`, işletme `hmtfood-*`, banner `hmtcb-*`, gezi `hmtplaces42-*`, ana sayfa `hmt-z-topicnav-*`.
- **Güvenlik:** Sayfa verisi ve WordPress Core/Polylang bağlantıları değişmez. Eski tasarım eklentileri silinmez; deaktive edilip kolay geri yüklenebilir. Master, DOM adaptörleri aynı kaynakla taşır. Son ayar geçmişi tutulur.
- **81 il hedefi:** Merkez mimarisi genişletilebilir; bu sürüm yalnız Zonguldak #6984/#6985 ve gerçek alt sayfalarına uygulanır. 80 il etkin değildir.

## 4. Kabul ve sınırlar

- WP HTTP 200, tek başına CSS'nin görsel olarak kusursuz olduğunu doğrulamaz.
- Bannerların aynı içerik ve aynı sayıda kaldığı, dinamik scriptin başka sayfalara sızmadığı ve ekranda yatay taşma olmadığı için gerçek tarayıcı ve mobil kontrolü ayrıca gereklidir.
- Planlayıcı algoritması, Directorist verileri ve reklam durumları burada denetlenmez; yalnız tasarım uyumluluğu kapsamındadır.
- Zonguldak pilotu kabul edilmeden 81 ile otomatik dağıtım yapılmaz.

## 5. Uygulama ve devir sonrası gerçek WordPress testleri

- **Merkez aktif:** `hmt-design-center` v1.0.2.
- **Yedek olarak pasif bırakılan görsel eklentiler:** Tienne font v2.0.0, tam genişlik/dekor v1.1.0, Gezilecek Yerler giriş v1.4.0, Gezilecek Yerler dekor/sıra v2.1.0. Dosyaları silinmedi.
- **Aynen çalışan veri kaynakları:** HMT Central Core, Merkezi Banner v0.4.4, Directorist, 42 yer köprüsü v1.4.0, Tatil Planlayıcı Köprüsü v1.0.0.
- **Test edilmiş rotalar:** Zonguldak ana sayfası, EN ana sayfa, 21 TR konu, EN Gezilecek Yerler, EN Restoranlar: HTTP 200. İlk toplu turda zaman aşımı yaşanan üç konu tekil yeniden çağrıda 200 döndü.
- **Konu başlık sayıları (ziyaretçi özetine göre):** places 68, holiday_planner 26, events 25, restaurants 39, accommodation 47, beaches 25, transport 38, history 34, shopping 30, education 25, medical 33, pharmacies 30, private_clinics 30, dentistry 30, psychology 30, opticians 30, hearing_aids 30, economy 30, municipality 25, sports 25, about 32.
- **Ana sayfa başlık sayıları:** TR 36, EN 49; EN places 19, EN restaurants 24. Bunlar görsel kalite puanı değil, içerik kaybı için basit regresyon sinyalidir.
- **Merkezî okuma testi:** `[hmt_design_center_audit]` ile etkinlik, kaynak devri, adaptör varlığı ve başlangıç tasarım değişkenleri okundu.
- **Sınır:** Son yükleme sonrası tüm mobil/desktop CSS computed-style, yatay taşma ve piksel eşleşmesi gerçek tarayıcıda doğrulanmadı. Kullanıcı görsel onayı tamamlanmadan 81 ile dağıtım yapılmamalıdır.
