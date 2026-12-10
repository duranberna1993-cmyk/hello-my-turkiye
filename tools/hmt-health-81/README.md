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

Doğrulanmış başlangıç sürümü TUR15A. Paketi staging hesabında web kökü dışında yeni bir klasöre açın. `bash kur.sh` önce paket ve kurulu kaynak özetlerini doğrular, ayrı yedek alır ve PHP 8.3 CLI ile kontrol eder. `bash geri-al.sh` aynı klasördeki yedekten geri döner. Canlı site adresi WordPress doğrulamasından geçemez. WP-CLI ve Bash process substitution kullanılmaz. Dosya içeriği doğrulanan ortak filtre varlığı 0644 olarak sunulur. İlk dosya izni geri dönüş yedeğinde tutulur.

Yerel matris için repo kökünde `php tools/hmt-health-81/test-local.php` çalıştırılır. Matris mevcut Registry envanterini ve test amaçlı Polylang eşlerini kullanır. 81 ilde gerçek yayına alınmış içerik veya 1.296 canlı sayfa anlamına gelmez.
