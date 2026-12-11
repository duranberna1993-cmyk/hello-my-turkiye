# 11 Aralık 2026 staging eklenti sadeleştirmesi

## Uygulama ve geri dönüş

Staging üzerinde kurulu/etkin/MU sayısı **82/71/3 → 80/69/3**. VibeCode `b2c6409` paketindeki 28 kaynak, işlem öncesi ve sonrası GitHub dosyalarıyla SHA-256 düzeyinde eşleşti.

- `hmt-svg-map-init-guard` eski `interactive-svg-map` sağlayıcısının tek başlangıç dosyasını koşullu değiştiriyordu. Sağlayıcı dizini yoktu ve korumanın PHP kaynağı GitHub ile eşleşti. Kapatıldıktan sonra Chrome’da merkezî harita 81/81 çizildi, Bartın araması sonuç verdi ve şehir kartı açıldı. Ardından koruma dizini arşive taşındı.
- `hmt-hospital-15-demo` yalnız tekil `hmt_konu=hospital` prototipini oluşturuyordu. Kaynak SHA-256 eşleşti. Kapatıldıktan sonra Chrome’da demo çıktısı kalktı, Zonguldak TR Sağlık ana sayfasındaki hastane içeriği ve ayrı EN hastane rehberi korundu. Ardından demo dizini arşive taşındı. Eski tekil URL şehir sayfasına düşüyor.

Geri dönüş kökü `/home/hellomyt/HMT-PLUGIN-AUDIT.GP3iSvRI/`. Her eklenti altında `source/` kaynak kopyası, `removed/` geri taşınabilir özgün dizin ve `active-before.json` etkin eklenti kaydı vardır. İki işlem birlikte geri alınacaksa önce Hastane Demo, sonra harita koruması geri yüklenir. Her adımda arşiv dizini aynı eklenti yoluna alınır, önceki etkin liste aynı dizindeki kayıtla ve `change.php` kontrolüyle geri yüklenir. Staging kökü, kaynak SHA-256 ve beklenen etkin liste eşleşmeden işlem yapılmaz.

## Performans

Aynı beş adrese girişsiz birer HTTPS GET. Her iki turda da HTTP 200. LiteSpeed hit/miss başlığı gözlenmedi.

| Adres | Önce TTFB | Sonra TTFB |
| --- | ---: | ---: |
| Ana sayfa | 19,06 sn | 8,78 sn |
| Şehirler TR | 8,05 sn | 8,92 sn |
| Şehirler EN | 12,18 sn | 12,25 sn |
| Bartın Sağlık TR | 12,97 sn | 10,11 sn |
| Bartın Alışveriş EN | 16,07 sn | 14,02 sn |
| **Ortalama** | **13,67 sn** | **10,82 sn** |

Güzel Hosting’in önceki ortalaması 12,77 sn. Bu denetimdeki tek örnekli tur, hız farkını iki kaldırmaya atfetmek için yeterli değil.

Üç ayrı staging HTTP profil isteğinde ölçülenler. Faz ve callback süreleri kapsayıcıdır, birbirine eklenmez.

| Rota | PHP | Bootstrap | SQL | Banner enqueue | Çıktı tamponu |
| --- | ---: | ---: | --- | ---: | ---: |
| Ana sayfa | 10,40 sn | 5,20 sn | 660 sorgu, 4,76 sn | 3,08 sn | 4 |
| Bartın Sağlık TR | 9,43 sn | 3,79 sn | 662 sorgu, 4,50 sn | 3,45 sn | 9 |
| Bartın Alışveriş EN | 16,01 sn | 4,84 sn | 949 sorgu, 6,05 sn | 3,85 sn | 10 |

Alışveriş EN’de Central Core `the_content` çağrıları 4,53 sn tuttu. Aynı metinli SQL tekrarları 5–6. WordPress HTTP API dış isteği bu üç profilde görülmedi. Autoload 734 kayıt, 286.365 bayt. Örnek anda vadesi gelen 6 cron olayı vardı, iş süreleri ölçülmedi. WordPress object-cache drop-in’i yok. PHP Memcached uzantısı var. PHP Redis uzantısının varlığı bir Redis servisini doğrulamaz. SEO Source Audit staging uygulama bayrağı kapalı. LiteSpeed ve Memcached ayarları değiştirilmedi. Geçici HTTP profil dosyası ve erişim anahtarı kaldırıldı.

Alışveriş profilinde Ekonomi, Belediyecilik, Spor ve Hakkında kapak dönüştürücüleri de çıktı tamponu açtı. Bunların bir bölümü ortak 15 rehber kartlarını hazırlıyor olabilir. Tarayıcıda çıktı eşdeğerliği gösterilmeden işlevsiz sayılmadı. Central Banner kurulu ana dosyası VibeCode dalındaki GitHub kopyasından farklı olduğu için ölçüldü ve değiştirilmedi.

## Chrome ve kalan bağımlılıklar

Bartın Sağlık ailesi (8 konu), Konaklama, Restoranlar ve Alışveriş için **22 TR/EN masaüstü görünümü** açıldı. İki dil, iki banner konumu, footer ve yatay taşma yokluğu her sayfada kontrol edildi. Konaklama, Restoranlar, Alışveriş, Psikoloji, Optik, İşitme ve Medikal filtreleri iki dilde tıklanıp sonuçları görüldü. Görsel örnekler alındı. Filtre etiketi Restoranlar EN’de “Merkez” kaldı ve Psikoloji EN kapağı 8 ilçe filtresi yazarken listede dört ilçe var. Bu ayrı içerik bulgularına dokunulmadı.

27 HMT dışı / üçüncü taraf eklentinin kurulu PHP kaynak ve bootstrap kancaları tarandı. Sunucu denetim dizininde `inventory.json`, `third-party.json`, `third-party.tsv`, `http-profile.jsonl`, `before.tsv` ve `after.tsv` bulunur. Contact Form 7 iki yayımlanmış içerikte kullanılıyor. Code Snippets’ta 48 kaydın 18’i etkin, WPCode’da bir yayımlanmış kayıt var. Elementor’un en az bir yayımlanmış builder sayfası var ve Essential Addons ön yüzde hook çalıştırıyor. WPForms için yayımlanmış içerikte doğrudan eşleşme bulunmadı. Widget, seçenek ve yönetim akışlarının tümü için kullanım dışı kararı verilmedi.

OpenCode’un kaynak denetimi Eğitim üçlüsü, Alışveriş çifti, Bartın 21 Konu Pilotu ve G17-A/B’yi geçiş adayı olarak doğruladı. Eğitim görselleri/SEO, Alışveriş ilk HTML’i, pilot şehir bağları ve MU katmanlarının SEO/font/izin bağlantısı işlevleri için tam eşdeğerlik kurulmadı. Bu eklentiler, mevcut merkezî HMT bileşenleri, Registry V2, Directorist, Polylang, iki harita sistemi, Footer Bridge, SEO, Asistan, Seyahat Merkezi ve Tatil Planlayıcı korundu. Çoğul `hospitals` rotası, özellikle EN Sağlık içeriği aynı ana sayfaya güvenle taşınıncaya kadar korundu. Canlı siteye değişiklik yapılmadı.

Staging ile `b2c6409` karşılaştırmasında **12/12** aday PHP dosyası eşleşti. Karşılaştırma üç eğitim girişini, üç alışveriş kaynağını ve native bridge’i, Bartın pilot girişini, ortak Sağlık yardımcı sınıfını ve üç MU dosyasını kapsadı. Bu eşleşme eklentilerin birbirinin çıktısını karşılamasını doğrulamıyor.
