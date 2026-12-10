# HMT Sağlık ve Yaşam · 81 il

## Veri sözleşmesi

| Bilgi | Mevcut kaynak | Kural |
| --- | --- | --- |
| Şehir ve dil | Registry `data/registry.json` | İl anahtarı, TR/EN adları, doğrulanmış sayfa çifti, `shared_guide`, yerel ilçeler |
| Konu | Core ve Registry konu katalogları | `health`, `pharmacies`, `private_clinics`, `dentistry`, `psychology`, `opticians`, `hearing_aids`, `medical` |
| Sağlık metni ve kurum bilgisi | Core `data/<konu>/<il>.json` veya doğrulanmış merkezî içerik | Dosya kökünde `province` ve `topic`, ardından `tr` ve `en` nesneleri. Eski `health-directory.json` kayıtları mevcut biçimleriyle okunur. `editorial_status: approved`, `content`, isteğe bağlı `summary`, `sections`, `sources`. Bölüm anahtarları `heading`, `paragraphs`, isteğe bağlı `links` dizisi. Bağlantılar `label` ve doğrulanmış HTTPS `url` içerir. Kayıt kendi bağlamıyla eşleşmelidir. |
| İşletmeler | Directorist ve mevcut il katalogları `data/candidates/{il}.json` | Yayımlanmış Directorist birincil kayıtları varsa o il ve konu için kullanılır. Birincil kayıt bulunmadığında mevcut şehir kataloğu kullanılır. Mevcut `id`, `topic`, `title`, `district`, `category` ve doğrulama durumu. Directorist bağı varsa doğru `listing_id`. İletişim ve fotoğraf yalnız doğrulanmış kayıttan. |
| Tasarım ve SEO | Tasarım Merkezi, Registry ve mevcut Core/Rank Math bağlantıları | İl ve konu kapağını Tasarım Merkezi’nden seçin. Canonical ve hreflang doğrulanmış şehir sayfası çifti ve konu yolundan üretilir. |

Yeni il eklemek için Registry’de mevcut il kaydının yayınlanmış Polylang sayfa çiftini ve ilçelerini doğrulayın. Mevcut ortak sayfa akışını `shared_guide` verisiyle etkinleştirin. İl metnini TR/EN olarak merkezî havuza veya `data/<konu>/<il>.json` dosyasına, işletmeleri Directorist’e ve kapakları Tasarım Merkezi’ne ekleyin. Şehirler aynı Core dizinini ve kart bileşenini kullanır. Doğrulanmış içerik olmadığında diline uygun hazırlık mesajı gösterilir. İşletme kaydı bulunmadığında boş liste veya mevcut rehber bildirimi gösterilir.

Daha önce yayımlanan TUR15A editoryal düzenleri dört Bartın dosyasında korunur. Bu dosyalar kurulu sürümün parçasıdır. Yeni il içerik girişi için bu editoryal dosyalar zorunlu değildir. Mevcut eski sağlık yayınları kendi kaynaklarıyla çalışmaya devam eder.

## Kurulum ve geri dönüş

### Aday (TUR15A üstü delta)

TUR15A kurulu baseline'ın üzerindeki delta: 2 değişen dosya (`CHANGED.txt`: `class-hmt-health-first-content.php`, `bartin/dentistry/en.json`) + 12 yeni dosya (`CREATED.txt`: Bartın health/pharmacies/psychology/opticians/hearing_aids/medical TR/EN JSON'ları). `BASE.sha256` doğrulanmış TUR15A sunucu durumudur (kurulum öncesi çakışma kontrolü ve geri dönüş hedefi), `CANDIDATE.sha256` kurulum sonrası beklenen 22 dosyalık durumdur, `REQUIRED.sha256` korunması gereken mevcut sunucu dosyalarını tanımlar, `TEST-DEPS.sha256` PHP testlerinin çalışma zamanında gerçekten okuduğu 11 dosyayı (Registry/Guide sınıfları, `registry.json`, `guide-navigation.json`, `health-directory.json` ve üç Zonguldak referans JSON'u) repo durumunda sabitler.

Manifest kapsamları: `SHA256SUMS` paketin 20 dosyasını bütünüyle doğrular; `PAYLOAD.sha256` yalnız payload/'taki 14 dosyayı; `BACKUP.sha256` yalnız BACKUP-original'daki 2 değişen dosyayı (hash'ler BASE'teki eski sunucu değerleridir); `BASE.sha256` kurulum öncesi sunucu baseline'ını ve geri dönüş sonrası tam durumu; `CANDIDATE.sha256` kurulum sonrası 22 dosyalık tam durumu; `REQUIRED.sha256` korunması gereken mevcut dosyaları; `TEST-DEPS.sha256` test bağımlılıklarını tanımlar.

Paketi hazırlama (sunucuda, repo klonundan): `bash hazirla.sh <repo-kökü>` — önce SHA256SUMS ile paket bütünlüğü, sonra payload/ oluşturma, PHP 8.3 CLI lint ve PAYLOAD.sha256 doğrulaması.

Kurulum: `bash kur.sh <repo-kökü>`. Sıra: (1) repo kökü ve test dosyaları var mı; (2) kurulum kilidi; (3) SHA256SUMS paket bütünlüğü; (4) WordPress bootstrap'ından bağımsız fiziksel staging kimliği (`staging-fiziksel.sh`: yol `/home/hellomyt/public_html/hmt-test`, wp-load/wp-config/wp-content var, `DB_NAME=hellomyt_hmttest`, `$table_prefix='wpjm_'`, canlı kök `/home/hellomyt/public_html` korunur); (5) INSTALLED/BACKUP yokluğu; (6) BASE ve REQUIRED sunucu doğrulaması; (7) oluşturulacak 12 dosyanın yokluğu; (8) `staging.php` ile normal WordPress bootstrap kontrolü; (9) payload PHP 8.3 lint; (10) PAYLOAD.sha256; (11) repo↔payload birebir (cmp); (12) test dosyalarının SHA256SUMS'taki kopyalarla aynılığı; (13) TEST-DEPS.sha256 repo doğrulaması; (14) zorunlu kabul kapısı: gerçek PHP 8.3 ile `test-shared-layout.php` ve `test-local.php` (FAIL satırı veya sıfırdan farklı çıkışta kurulum başlamaz); (15) ayrı yedek + BACKUP.sha256 (BASE'teki eski sunucu hash'leri); (16) atomik değişim, hata ve kesinti sinyalinde otomatik geri dönüş, INSTALLED işareti. Betikler /dev/fd ve process substitution kullanmaz; WP-CLI kullanılmaz.

Geri dönüş: `bash geri-al.sh` — CANDIDATE+REQUIRED doğrulaması, BACKUP.sha256 doğrulamalı restore, BASE doğrulaması ve restore sonrası `staging.php` bootstrap kontrolü.

Kesilen kurulumdan kurtarma: `bash kurtar.sh` — INSTALLED işaretine veya CANDIDATE durumuna bağımlı değildir; önce WordPress bootstrap'sız fiziksel staging kimliğini doğrular. Değişen dosyaların güncel hash'i BASE veya CANDIDATE durumunda değilse (üçüncü hash = başka çalışma) hiçbir dosyanın üzerine yazılmaz, `CONFLICT` raporu verilir ve kurtarma sıfır olmayan çıkışla biter. Yeni dosyalardan yalnızca içerikleri aday hash'iyle birebir eşleşenler silinir; eşleşmeyen dosya `KEEP` ile bildirilir ve tam geri dönüş PASS'i verilmez. Temiz kurtarmada: BACKUP.sha256 doğrulamalı restore, 12 oluşturulan dosyanın tamamının kaldırıldığının doğrulanması, BASE doğrulaması, `staging.php` bootstrap kontrolü, INSTALLED kaldırma.

`HMT_PHP` ortam değişkeni yalnız izole test ortamlarında alternatif PHP 8.3 CLI yolu seçmek içindir; sunucuda varsayılan `/opt/cpanel/ea-php83/root/usr/bin/php` kullanılır.

Yerel matris için repo kökünde `php tools/hmt-health-81/test-local.php` çalıştırılır. Matris mevcut Registry envanterini ve test amaçlı Polylang eşlerini kullanır. 81 ilde gerçek yayına alınmış içerik veya 1.296 canlı sayfa anlamına gelmez.
