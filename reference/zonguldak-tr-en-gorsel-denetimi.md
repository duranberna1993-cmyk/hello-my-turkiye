# Zonguldak Türkçe ve İngilizce görsel denetimi

25 Kasım 2026 · Yalnızca `/hmt-test` · 23 dil çifti

İngilizce Zonguldak sayfalarında eski kapakları, bölüm ve işletme kartı görsellerini, Open Graph ve Twitter önizleme görsellerini Türkçe sayfalardaki karşılıklarıyla kıyasladık. Kapak ve paylaşım için mevcut Türkçe editoryal seçimi esas aldık. İşletme kartlarında aynı işletmeye ait doğrulanmış fotoğraf aradık. Türkçe referanstaki temsilî yemek fotoğraflarını ve kapak çizimlerini İngilizce erişilebilir metinlerde de temsilî olarak tanımladık.

Önceki İngilizce kapak, bölüm ve kart görselleri eklenti paketi dosyasıydı ve WordPress medya kimliği yoktu. Eski sosyal görsel `Unknown-1.jpeg` medya kimliği **#1364**. Yeni kimlikler staging WordPress medya kataloğundan doğrulandı. Kaynakta iki galeri yerleşimine yazılan aynı eşleştirme tabloda bir kez sayılır.

Merkezî Kayıt 0.4.17, ilk HTML üzerinde yalnız doğrulanan Zonguldak EN kök ve konu yollarındaki ilgili alanları değiştirir. İngilizce gövde metni ve şablon korunur. İki galeri açıklaması ve değişen görsellerin alternatif metni yeni fotoğrafı İngilizce tanımlar. Türkçe görseller, Bartın ve canlı WordPress bu dağıtımın kapsamında yer almadı. [Merkezî eşleştirme](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/e8aec37) · [İngilizce alt metin](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/d1122e2) · [Tarayıcıda doğrulanan kapaklar](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/23286f5)

Chromium’da 23 İngilizce URL’nin her biri 1440, 768, 390 ve 320 px’de tekrar açıldı. 92 son ölçümde yatay taşma görülmedi ve eşleşen 62 gövde görseli kaynağı görüntülendi. İlk HTML’de 21 paylaşım görselinin Open Graph ve Twitter etiketleri doğrulandı. Özel Klinikler’in ilk masaüstü isteği 503 döndürdü ve aynı 1440 px denemesi başarılı oldu. Üç kapak için hedef görsel ilk DOM, ilk animasyon karesi ve son karede aynı kaldı. Paylaşım platformlarında dış önizleme gönderimi yapılmadı.

## Sayfa çiftleri

| Sayfa | Kapak, eski → yeni | Paylaşım, eski → yeni | Bölüm ve kart eşleştirmeleri | Açık durum |
| --- | --- | --- | ---: | --- |
| Ana sayfa · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/) | `about.webp` → `hmt-zonguldak-ana-kapak-neslihan.jpg` **#9812** | #1364 → **#9658** | 2 bölüm · 0 kart | Kapak TR tarayıcısında #9812, paylaşım görseli #9658. Doğa galerisindeki ayrı manzara yuvasına ve üç tanıtım kartına tam TR karşılık bulunamadı. |
| Gezilecek Yerler · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=places) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=places) | İki dilde `places.webp` | #1364, iki dilde aynı | 0 bölüm · 1 kart | İki dilde kapak aynı. Genel paylaşım görseli iki dilde de #1364. Topuz için gerçek işletme fotoğrafı doğrulanmadı. TR yer fotoğraflarının karşılık geldiği ayrı EN fotoğraf yuvaları eksik. |
| Tatil Planlayıcı · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=holiday_planner) | İki dilde `holiday_planner.webp` | #1364, iki dilde aynı | 0 bölüm · 0 kart | İki kapak aynı. Genel paylaşım görseli iki dilde de #1364. İki işletme kartı dâhil rota denetim kapsamındaydı. Planlayıcı kodu, verisi ve tasarımı korundu. |
| Etkinlikler · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=events) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=events) | `events.webp` → `hmt-events-pixabay-festival.jpg` **#9439** | #1364 → **#9439** | 0 bölüm · 2 kart | TR tarayıcıda görülen festival kapağı eşleştirildi. Etkinlik fotoğraflarının tamamı için ayrı EN yuva yok. |
| Restoranlar · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=restaurants) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=restaurants) | `restaurants.webp` → `hmt-zonguldak-temsili-turk-mutfagi-karisik-izgara-pexels-1536x1024.jpg` **#9540** | #1364 → **#9540** | 2 bölüm · 5 kart | İngilizce “Regional meals” ve üç genel tanıtım/hizmet yuvası için birebir karşılık doğrulanmadı. |
| Konaklama · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=accommodation) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=accommodation) | `accommodation.webp` → `zonguldak-konaklama-kapagi-karadeniz-otel-terasi.png` **#9555** | #1364 → **#9555** | 0 bölüm · 5 kart | TR onaylı kapak dijital otel terası görseli. Yeni EN alt metni bu niteliği koruyor. |
| Plajlar · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=beaches) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=beaches) | `beaches.webp` → `hmt-plajlar-hero-zonguldak-kayalik-deniz-pexels-1024x683.jpg` **#9577** | #1364 → **#9577** | 0 bölüm · 2 kart | TR sahil ve plaj fotoğraf destelerinin ayrı EN karşılıkları eksik. |
| Ulaşım · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=transport) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=transport) | `transport.webp` → `hmt-zonguldak-kent-sahil-pexels.jpg` **#9585** | #1364 → **#9585** | 0 bölüm · 0 kart | Üç EN işletme kartının TR referansları sektör temsili. Doğrulanmış işletme fotoğrafı bekliyor. |
| Tarih ve Kültür · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=history) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=history) | `history.webp` → `hmt-tarih-madenci-aniti-hero-dosseman.jpg` **#9685** | #1364 → **#9685** | 0 bölüm · 2 kart | TR tarihî yer fotoğraflarının ayrı EN karşılıkları eksik. |
| Alışveriş · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=shopping) | `shopping.webp` → `hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg` **#9821** | #1364 → **#9821** | 0 bölüm · 3 kart | TR tema bölümlerinin EN karşılığında ayrı yuvalar eksik. |
| Eğitim · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=education) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=education) | `education.webp` → `hmt-zonguldak-education-banner-beun.jpeg` **#9702** | #1364 → **#9676** | 0 bölüm · 1 kart | Kapak TR tarayıcısında #9702, paylaşım görseli #9676. Merkez Taksi için gerçek işletme fotoğrafı doğrulanmadı. TR eğitim bölümü görsellerinin ayrı EN yuvaları eksik. |
| Medikal · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=medical) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=medical) | `medical.webp` → `zonguldak-medikal-mavi-kapak.jpg` **#9755** | #1364 → **#9755** | 0 bölüm · 1 kart | Karaelmas, Ereğli, Çay Karadeniz ve Kardeşler kartları için doğrulanmış gerçek işletme fotoğrafı yok. Paylaşım için TR onaylı güncel kapak kullanıldı. |
| Eczaneler · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=pharmacies) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=pharmacies) | `pharmacies.webp` → `zonguldak-eczaneler-kapak-pexels-shvets-9742765.jpg` **#9732** | #1364 → **#9732** | 0 bölüm · 0 kart | Gökmen, Ada ve Bizim Eczane için TR kartları temsilî. Gerçek işletme fotoğrafı doğrulanmadı. |
| Özel Klinikler · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=private_clinics) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=private_clinics) | `private_clinics.webp` → `hmt-zonguldak-ozel-klinikler-giris-pexels-sparkphotopro-10711075.jpg` **#9736** | #1364 → **#9736** | 0 bölüm · 2 kart | Echomar için TR kartı temsilî. Gerçek işletme fotoğrafı doğrulanmadı. |
| Diş Sağlığı · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry) | `dentistry.webp` → `hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg` **#9741** | #1364 → **#9741** | 0 bölüm · 3 kart | — |
| Psikoloji · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=psychology) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=psychology) | `psychology.webp` → `hmt-zonguldak-psikoloji-hero-yesil-beyin.png` **#9743** | #1364 → **#9743** | 0 bölüm · 2 kart | Kibaroğlu kartı için doğrulanmış gerçek fotoğraf yok. TR onaylı kapak bir beyin çizimi. |
| Optikler · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=opticians) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=opticians) | `opticians.webp` → `hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg` **#9747** | #1364 → **#9747** | 0 bölüm · 1 kart | Vural Optik ve CCA Optik için doğrulanmış gerçek işletme fotoğrafı yok. |
| İşitme Cihazları · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=hearing_aids) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=hearing_aids) | `hearing_aids.webp` → `hmt-zonguldak-isitme-cihazlari-kapak.webp` **#9752** | #1364 → **#9752** | 0 bölüm · 0 kart | A Plus, Herkül ve Ramses için doğrulanmış gerçek işletme fotoğrafı yok. |
| Ekonomi · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=economy) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=economy) | `economy.webp` → `hmt-zonguldak-ekonomi-erdemir-gercek-fotograf-scaled.jpg` **#9759** | #1364 → **#9759** | 0 bölüm · 3 kart | TR bölüm fotoğraflarının tamamı için ayrı EN yuva yok. |
| Belediyecilik · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=municipality) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=municipality) | `municipality.webp` → `hmt-zonguldak-ulasim-gercek-37291183.jpg` **#9658** | #1364 → **#9658** | 0 bölüm · 1 kart | Devrek Bastonevi kartının aynı sayfada TR karşılığı yok. TR belediye başkanı ve ulaşım fotoğraflarının ayrı EN yuvaları eksik. |
| Spor · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=sports) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=sports) | `sports.webp` → `hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg` **#9790** | #1364 → **#9790** | 0 bölüm · 1 kart | Topuz kartı için doğrulanmış gerçek işletme fotoğrafı yok. TR spor tesisi fotoğraflarının ayrı EN yuvaları eksik. |
| Hakkında · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=about) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=about) | `about.webp` → `hmt-zonguldak-ulasim-gercek-37291183.jpg` **#9658** | #1364 → **#9658** | 0 bölüm · 2 kart | TR fotoğraflı tanıtım bölümlerinin ayrı EN yuvaları eksik. |
| Sağlık ana rehberi · [TR](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=health) · [EN](https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=health) | `liman.webp` → `hmt-zonguldak-medikal-hero.jpg` **#9134** | #1364 → **#9134** | 0 bölüm · 0 kart | TR Sağlık ana rehberi, EN sürümden daha fazla görsel yuvası içeriyor. |

## Bölüm ve işletme kartları

| İngilizce sayfa | Bölüm veya işletme | Önceki paket dosyası → doğrulanmış TR görseli |
| --- | --- | --- |
| Ana sayfa | Wooded hills along the Black Sea coast of Zonguldak | `beaches.webp` → `hmt-zonguldak-yesil-kiyi-pexels-33144855-scaled.jpg` **#9806** |
| Ana sayfa | A representative photograph of hard coal | `history.webp` → `hmt-zonguldak-kara-elmas-komur-pexels-10117133.jpg` **#9805** |
| Gezilecek Yerler | Dedeman Zonguldak | `zng-021.webp` → `hmt-dedeman-zonguldak-resmi-dis-mekan-768x512.jpg` **#9255** |
| Etkinlikler | Büyük Anadolu Ereğli Oteli | `zng-022.webp` → `zng-022-buyuk-anadolu-eregli-otel-768x432.jpg` **#9263** |
| Etkinlikler | Çatı Cafe | `zng-005.webp` → `zng-005-cati-cafe.jpg` **#9266** |
| Restoranlar | Illustrative photograph of a fish dish served with lemon | `fish.webp` → `hmt-zonguldak-temsili-balik-tabagi-pixabay-768x512.jpg` **#9543** |
| Restoranlar | Illustrative photograph of pide served with sides | `pide.webp` → `hmt-zonguldak-temsili-pide-yemek-pexels-768x1365.jpg` **#9542** |
| Restoranlar | Ali Usta Et Lokantası | `zng-001.webp` → `zng-001-ali-usta-et-lokantasi-768x576.jpeg` **#9271** |
| Restoranlar | Botanık Park Köy Kahvaltısı & Izgara | `zng-003.webp` → `zng-003-botanik-park.jpg` **#9265** |
| Restoranlar | Filyos Marina Restaurant | `zng-014.webp` → `hmt-filyos-marina-restaurant-dis-mekan-768x576.jpg` **#9257** |
| Restoranlar | Çatı Cafe | `zng-005.webp` → `zng-005-cati-cafe.jpg` **#9266** |
| Restoranlar | Çaycuma Köy Sofrası | `zng-004.webp` → `zng-004-caycuma-koy-sofrasi.png` **#9272** |
| Konaklama | Büyük Anadolu Ereğli Oteli | `zng-022.webp` → `zng-022-buyuk-anadolu-eregli-otel-768x432.jpg` **#9263** |
| Konaklama | Dedeman Zonguldak | `zng-021.webp` → `hmt-dedeman-zonguldak-resmi-dis-mekan-768x512.jpg` **#9255** |
| Konaklama | Devrek Otel | `zng-024.webp` → `zng-024-devrek-otel-768x588.jpg` **#9273** |
| Konaklama | Otel Perla | `zng-025.webp` → `zng-025-otel-perla-768x466.jpg` **#9264** |
| Konaklama | River Mill Park | `zng-023.webp` → `zng-023-river-mill-park-768x512.jpg` **#9262** |
| Plajlar | Filyos Marina Restaurant | `zng-014.webp` → `hmt-filyos-marina-restaurant-dis-mekan-768x576.jpg` **#9257** |
| Plajlar | Otel Perla | `zng-025.webp` → `zng-025-otel-perla-768x466.jpg` **#9264** |
| Tarih ve Kültür | Devrek Bastonevi ve Hediyelik Eşya | `zng-068.webp` → `zng-068-devrek-bastonevi-urun.jpg` **#9278** |
| Tarih ve Kültür | Çaycuma Köy Sofrası | `zng-004.webp` → `zng-004-caycuma-koy-sofrasi.png` **#9272** |
| Alışveriş | Aynur Abla Yöresel Doğal Organik Ev Ürünleri | `zng-069.webp` → `zng-069-aynur-abla-768x492.jpg` **#9274** |
| Alışveriş | Devrek Bastonevi ve Hediyelik Eşya | `zng-068.webp` → `zng-068-devrek-bastonevi-urun.jpg` **#9278** |
| Alışveriş | Hafize Ana Yöresel Ürünler ve Manda Yoğurdu | `zng-070.webp` → `zng-070-hafize-ana-manda-yogurdu.png` **#9279** |
| Eğitim | Çatı Cafe | `zng-005.webp` → `zng-005-cati-cafe.jpg` **#9266** |
| Medikal | Zonguldak Hacettepe Medikal Sağlık Ürünleri | `zng-042.webp` → `zng-042-hacettepe-medikal-768x444.jpg` **#9268** |
| Özel Klinikler | Özel Ereğli Anadolu Hastanesi | `zng-052.webp` → `zng-052-anadolu-hastanesi.jpg` **#9260** |
| Özel Klinikler | Özel Zonguldak Level Hastanesi | `zng-050.webp` → `zng-050-level-hospital-resepsiyon-768x512.jpg` **#9259** |
| Diş Sağlığı | Armident Ağız ve Diş Sağlığı Polikliniği | `zng-054.webp` → `zng-054-armident-klinik-768x510.jpg` **#9261** |
| Diş Sağlığı | Aryadent Ağız ve Diş Sağlığı Polikliniği | `zng-053.webp` → `zng-053-aryadent-zonguldak-poliklinik-768x1024.jpeg` **#9280** |
| Diş Sağlığı | M.Y. Dental Ağız ve Diş Sağlığı Polikliniği | `zng-055.webp` → `zng-055-my-dental-resmi-galeri-768x576.webp` **#9276** |
| Psikoloji | Elmas Psikoloji | `zng-057.webp` → `zng-057-elmas-psikoloji-768x576.jpg` **#9270** |
| Psikoloji | Selda Sefercik Psikolojik Danışmanlık ve Koçluk Merkezi | `zng-056.webp` → `zng-056-selda-sefercik-resmi-gorsel-768x871.jpg` **#9277** |
| Optikler | Zonguldak Karadeniz Optik | `zng-060.webp` → `zng-060-karadeniz-optik-768x576.jpg` **#9269** |
| Ekonomi | Ereğli Demir ve Çelik Fabrikaları (Erdemir) | `zng-071.webp` → `zng-071-erdemir-fabrika-768x512.jpg` **#9267** |
| Ekonomi | Tatmetal Çelik Sanayi ve Ticaret A.Ş. | `zng-072.webp` → `zng-072-tatmetal-768x433.jpg` **#9275** |
| Ekonomi | Çanakçılar Şirketler Grubu / Creavit | `zng-073.webp` → `hmt-creavit-gokcebey-fabrika-dis-cephesi-768x310.jpg` **#9256** |
| Belediyecilik | Ereğli Demir ve Çelik Fabrikaları (Erdemir) | `zng-071.webp` → `zng-071-erdemir-fabrika-768x512.jpg` **#9267** |
| Spor | Dedeman Zonguldak | `zng-021.webp` → `hmt-dedeman-zonguldak-resmi-dis-mekan-768x512.jpg` **#9255** |
| Hakkında | Dedeman Zonguldak | `zng-021.webp` → `hmt-dedeman-zonguldak-resmi-dis-mekan-768x512.jpg` **#9255** |
| Hakkında | Filyos Marina Restaurant | `zng-014.webp` → `hmt-filyos-marina-restaurant-dis-mekan-768x576.jpg` **#9257** |

Yukarıdaki açık durumlar için yanlış konumu veya işletmeyi çağrıştıracak görsel konmadı. Ayrı EN yuvası bulunmayan Türkçe bölümler, sayfa yapısına ilişkin ayrı karar gerektiriyor.
