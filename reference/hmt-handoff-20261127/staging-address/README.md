# Bağımsız staging adresine geçiş

28 Kasım 2026. **SSL ve uygulama bekleniyor.** Yeni web adresi https://staging.hellomyturkiye.com/. Fiziksel kök /public_html/hmt-test olarak kalıyor. Hosting staging veritabanının hellomyt_hmttest olduğunu bildirdi. Gerçek bağlantı, etkin seçenekler ve tablo öneki yeniden ölçülmedi.

## Kaynaklar ve yerel yama

| Kanıt | Kapsam |
| --- | --- |
| [Adres envanteri](address-inventory.csv) | Eklenti arşivinden 1.112 birinci taraf veya harita dosyası, yerel Git anlık görüntüsünden 196 dosya, güncel dal ucundan alınan 6 kaynak ve 3 doğrulanmış kurulu pilot dosyası. Dosya, kullanım sınıfı ve satır kaydı |
| [Kaynak hash listesi](source.sha256) | Core arşiv kopyası ile 75c9b2f referansındaki kurulu sağlık renderer’ı ve Directorist köprüsü |
| [Hedefli yama](staging-core-pilot.patch) ve [aday hash’leri](candidate.sha256) | Mevcut Core sınıfında adres denetimi, sağlık renderer’ı ve Directorist köprüsünde kullanım |
| [Yerel testler](staging-scope.test.php) ve [sonuç](php-test-results.txt) | PHP 8.3 WASM 26/26. WordPress işlevleri fixture üzerinden sağlandı. Tam WordPress veya tarayıcı çalışması yok |
| [Saha aracı uyarlaması](staging-field.patch) | Mevcut aracın dar HTTPS profili. Üç Chromium belge hedefi, dokuz ölçüm. [13/13 çevrimdışı kaynak/rota kapsam kontrolü](browser-scope-results.txt) |
| [Sunucu ön kontrolü](preflight.php) | Yalnız WP-CLI. Fiziksel kök, bağlı DB, tek site, ham/etkin seçenekler, önek, çerez yolları ve nesne önbelleği. Sunucuda çalıştırılmadı |

Eklenti arşivi SHA-256 değeri 055f7577a606e129a2f83e75547cc43a3ccb0fceab027a8cd4975e946c4f9629, devir manifestiyle eşleşti. Yerel Git anlık görüntüsü 5c227d7ca5b72bd5a76eb319f60200de81ea1bb6 eski ve çalışma ağacında önceki değişiklikler var. Envanter yalnızca bu commit’in kayıtlı dosyalarını ve 63dd97b dal ucundan seçili kaynakları kullanıyor. Uzak dalın tamamı ve etkin eklenti listesi yeniden alınamadı. Arşiv tema, MU eklentileri, wp-config.php, drop-in, web sunucusu kuralları ve DB değerlerini eksiksiz temsil etmiyor.

Fiziksel kök ve mutlak dosya referansları korunur. home_url(), site_url(), plugins_url() ve content_url() ile üretilen web adresleri etkin ayar ve filtreler doğruysa yeni tabanı izler. Sabit web yolları, saklı veri, istek güvenlik koşulları ve test referansları ayrı değerlendirilir. Eşleşme tek başına değişiklik gereksinimi göstermez.

## Adres bağımlılıkları ve kapılar

| Alan | Kaynak bulgusu | Geçiş şartı |
| --- | --- | --- |
| Sağlık ve EN katalog | Registry renderer’ı eski home değerine, Directorist köprüsü eski istek yoluna ve iki adres seçeneğine bağlı | Üç kaynak hash’ini sunucuda doğrula. Mevcut Core sözleşmesi eski ve yeni tabanı tanır. 6984/6985, Polylang, şehir, konu ve taslak şartları korunuyor |
| Directorist hakları | Sahiplenme eklentisi home yolunu, fotoğraf köprüsü eski tabanı kontrol ediyor | Etkin kaynakları doğrula ve gerekli adres kontrollerini Core sözleşmesine bağla. İşletme giriş, detay, sahiplenme, ücretsiz ve sponsorlu kurallarını aynı kayıt kimlikleriyle doğrula |
| Navigasyon ve banner | Footer köprüsü, Merkezi Banner ve Banner Planlayıcı eski tabanı koşul olarak okuyor. Registry navigasyonu ve katalog JSON’u eski adreslere referans veriyor | Gerçek TR/EN URL’leri merkezi eşleme üzerinden üretilmeli. Şehir kökleri, dil geçişi, ilçe butonları, keşif alanı, arama, header ve footer yeni adresle doğrulanmalı |
| SEO ve Polylang | Registry SEO, SEO Kaynak Denetimi ve merkezi konu SEO’su eski tabana bağlı. Profil resolver’ı eski yol biçimini doğruluyor | Canonical ve karşılıklı hreflang yeni origin’de olmalı. Mevcut yöntem, rota, sorgu, izin ve kaynak hash kapılarını koru. Kalıcı SEO bayraklarına dokunma. Polylang URL modu ve etkin domain ayarını ayrıca oku |
| Görseller ve ilk HTML | Sağlık JSON/JS’de ve Eğitim, Belediye, Tarih, Etkinlik kaynaklarında eski web yolları var | Doğrulanmış şablonlarda medya kimliği veya WordPress URL API’leri. İlk HTML kapak, Tienne 400/700, motif ve banner karşılaştırması. Gerçek HTTP alt kaynağı, eski origin veya mixed content kabul edilmez |
| Harita, Asistan ve Seyahat Merkezi | SVG guard, Asistan sohbet ve veri köprüsü ve Travel Hub eski home şartına bağlı. Harita JSON/JS eski bağlantılar içeriyor | Etkinse adres değişimi işlevleri devre dışı bırakabilir. Yalnız merkezi, yetkileri koruyan uyumluluk ve karşılaştırmalı kabul ile ilerle. Bu yama bu modüllere dokunmuyor. Genel home_url filtresiyle eski origin’i taklit etme |
| Tatil Planlayıcı, Hastaneler ve affiliate | Planlayıcı ve Hastaneler kaynakları arşivde. Etkin içerik, ortam ve özel seçeneklerin uyumu henüz kanıtlanmadı | Korunan kod ve tasarımı aynen bırak. Yönetim, checkout veya işletme formu göndermeden provider hostname ve mevcut izleme parametrelerini gözle. Bilet.com/GetYourGuide hedeflerini toplu dönüşüme katma |
| REST, AJAX ve giriş | Bazı kaynaklarda eski /hmt-test web öneki veya host sabiti var | WordPress URL API’leri, yeni origin nonce, yetkili oturum, doğrulanmış CORS ve varsa staging Worker izin listesiyle kontrol et. Canlı Worker ayarları dışarıda |

WP-CLI bulunmayan cPanel için [korunan sistemler ve PHP CLI eki](PROTECTED-SYSTEMS.md) uygulanabilir ön kontrol yolunu tarif eder.

## SSL sonrası sıra

1. **TLS ve izolasyon.** Hosting bildirimi sonrası yeni origin’de sertifika adı ve zinciri normal doğrulamayla kontrol et. İlk HTTP yönlendirmesini takip etmeden hedefi incele. Eski staging adresine dönüş, seçenekler eskiyken beklenir. Yeni hostun belge kökü ve noindex başlığı teyit edilmelidir. Yeni origin izin kapısı reddederse ölçümü durdur.
2. **Kimlik ve yedek.** Staging’e ait mutlak WordPress yolunu ve HMT_EXPECTED_WP_ROOT değişkenini doğrula. Salt okunur WP-CLI ön kontrolünde bağlı veritabanı, tablo öneki ve ham/etkin seçenekler eşleşmeli. WP_HOME, WP_SITEURL, options filtreleri, MU eklentileri, Polylang, tema ve drop-in kaynağını kontrol et. CLI bootstrap etkin eklentileri çalıştırabileceği için ilk kimlik kontrolünde asgari bootstrap kullan. Yalnız değişecek dosyaları SHA-256 ve izinleriyle özel dizine al. Home, siteurl, rewrite_rules, permalink_structure, blog_public ve değişecek kesin ayar/kayıtları özel geri alma kopyasına al. Yedek ve değerleri GitHub’a gönderme.
3. **Uyumluluk ve yazma kapsamı.** Etkin ortam kapıları ve kaynak yolları doğrulandıktan sonra en küçük yamaları aynı staging penceresinde test et. Saklı literal URL değişikliği gerekiyorsa yalnız doğrulanmış staging tablo/sütun listesiyle WP-CLI search-replace dry-run, precise ve skip-columns=guid kullan. Tam eski tabanı hedefle. Geniş alan adı REPLACE, all-tables ve serileştirilmiş veriye ham SQL REPLACE kullanma. Gerçek yazmadan önce etkilenmiş PK’leri, mevcut değerleri ve geri dönüşünü kaydet. Canlı URL’ler, gizli değerler, kullanıcı ve affiliate kayıtları toplu değişime girmez.
4. **Adres ve rewrite.** Kontrol süresince staging yazmalarını koordine et. Önce Core ve bağımlı kaynaklar hash ile doğrulanmalı. Ham ve etkin adresleri tutarlı biçimde aynı staging tabanına taşı ve hemen tekrar oku. Yarım geçişte ilk değişikliği geri al. Staging’de WP-CLI yumuşak rewrite flush ile başla. .htaccess değişecekse sadece staging dosyası/vhost ve doğrulanmış RewriteBase kullan. Canlı vhost ve kök .htaccess değişmez.
5. **Eski test alias’ı.** Yalnız eski hostta tam /hmt-test kökü veya alt yolu ve yalnız GET/HEAD için, hedef host sabit olacak şekilde öneki bir kez kaldır. Sorgu ve kodlama korunmalı. /hmt-test-other veya üretim yolları kapsam dışı. Yönetim, login, AJAX, REST, POST ve özel önizleme isteklerini genel yönlendirmeye katma. Yeni origin’de yeniden başlat ve eski alias üzerinden yazmayı açık bırakma. Önce 302 ile doğrula. 301 kalıcı önbellek etkisi nedeniyle ayrı kabul gerektirir.
6. **Çerez ve önbellek.** Yeni staging çerezlerinin host-only, HTTPS ve uygun path olduğunu temiz profilde kontrol et. Eski üst alan çerezlerini değerlerini yazdırmadan denetle. Yeni oturumda giriş ve REST nonce’u doğrula. Nesne önbelleğinde staging prefix/grubunu ve drop-in’i kontrol et. LiteSpeed sadece staging hedef URL/tag temizliği. OPcache yalnız değişen dosyalar ve hedefli web SAPI doğrulaması. Genel purge/reset ve servis restart yok.
7. **Gerçek kabul.** Yeni origin’de yönetim, giriş, REST/AJAX okuma, index engeli ve cache izolasyonunu kontrol et. İşitme Cihazları TR/EN üç kayıt (9214–9216). Restoranlar TR/EN 20 kayıt (9153–9171, 9189). Dört HTTPS ve dokuz Chromium ölçümü. İşitme TR/EN dört genişlikte, Restoranlar EN 390 px. Saha aracı için hazırlanan staging-field.patch, 63dd97b alan testine uygulanır. Yeni baseline modu HMT_BASELINE_SCOPE=stage-pilot ile seçilir. Mevcut CDN izinleri ve yönlendirme yasağı korunur. Chromium aracı üzerinden yapılan kayıt, görsel ve kaynak incelemesi tamamlanana kadar yalnız yakalama olarak sayılır. Eski origin, HTTP ve yönlendirme izlenmez. Önbelleksiz kabul için 200 ile sunucudan MISS/BYPASS/DYNAMIC veya doğrulanmış eşdeğer kanıt gerekir. İlk HTML/DOM, sıra, filtre, hak, bağlantı, görünüm ve konsol ayrı kaydedilir. Canlıya yeni istek yerine dosya ve DB sınırı ile yazma kaydı kullan.
8. **Geri dönüş.** Önce eski alias yönlendirmesini kaldır. Aynı DB kimliği altında eski seçenek çiftini, yalnız değişen kayıtları ve staging rewrite/yapılandırma dosyalarını geri koy. Core ve ilgili yamaları birlikte eski SHA-256’lara döndür. Sadece staging cache girdilerini geçersiz kıl. Eski yönetim, noindex ve dosya hash’lerini doğrula. Mevcut tarayıcı güvenlik kapısı geri dönüşte de uygulanır.

**Geçiş kararı NO-GO.** SSL, etkin ayar/kaynak teyidi, korunan sistemlerin adres uyumluluğu ve gerçek kabul bekliyor. Önceki sekiz CLI kontrolü tekrarlanmadı. Gerçek HTTP 0/4 ve Chromium 0/9.

- [WP-CLI search-replace](https://developer.wordpress.org/cli/commands/search-replace/)
- [WP-CLI rewrite flush](https://developer.wordpress.org/cli/commands/rewrite/flush/)
- [LiteSpeed hedefli temizleme](https://docs.litespeedtech.com/lscache/lscwp/toolbox/)
