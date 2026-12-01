# HMT-G15 V5 — Tam Aday Fark Paketi (2026-12-01)

Bu paket `G15/original` ile `G15/v5` arasındaki **37 dosyalık** doğrulanmış farkı taşır:
**31 değiştirilmiş + 6 yeni, 0 silinmiş.** Kaynak sayıları: original 583, V5 589.

> Bu paket hazırlanırken **hiçbir sunucuya kurulum yapılmadı**, canlı site, staging
> ve veritabanına dokunulmadı. Aşağıdaki komutlar yalnızca yetkili staging
> ortamında, operatör tarafından çalıştırılmak üzeredir.

## İçerik

| Yol | Açıklama |
|---|---|
| `files/install/plugins/` | Kurulacak 37 dosya (31 güncel + 6 yeni) |
| `files/rollback/plugins/` | Geri dönüş için 31 özgün dosya |
| `SHA256-BEFORE.txt` | Sunucuda kurulum öncesi beklenen 31 hash |
| `SHA256-AFTER.txt` | Kurulum sonrası beklenen 37 hash |
| `SHA256-PAYLOAD.txt` | Paket içindeki 37 dosyanın hash'i |
| `NEW-FILES.txt` | Kurulumda eklenen 6 dosya (rollback'te silinir) |
| `CHANGED-FILES.tsv` | Durum + eski/yeni SHA-256 |
| `install.sh` | Gerçek sunucu hash doğrulamalı güvenli kurulum |
| `rollback.sh` | 31 dosyayı geri koyan, 6 yeni dosyayı silen geri dönüş |
| `staging-verify.sh` | Salt okunur staging kabul doğrulayıcı |

## Sabit üretim yolları

| Amaç | Kesin yol |
|---|---|
| Canlı kök (reddedilir) | `/home/hellomyt/public_html` |
| Staging web kökü | `/home/hellomyt/public_html/hmt-test` |
| Eklenti dizini | `/home/hellomyt/public_html/hmt-test/wp-content/plugins` |
| Yedek kökü | `/home/hellomyt/hmt-g15-backups` |

`install.sh` ve `rollback.sh` bu yolları sabit bilir. Web kökü kanonikleştirildikten
sonra **tam olarak** staging köküne eşit olmalıdır; canlı kök ve sembolik bağlantıyla
staging ağacının dışına çıkan hedefler reddedilir. Yedekler `public_html` içinde
olamaz; yedek yolu `/home/hellomyt/hmt-g15-backups` altında kalmalıdır.

## Güvenlik kuralları (betikler zorunlu kılar)

- Kurulumdan **önce** 31 dosyanın sunucudaki SHA-256 değeri `SHA256-BEFORE.txt`
  ile birebir eşleşmelidir. Tek fark varsa **hiçbir dosya yazılmaz**.
- 6 yeni dosyanın sunucuda **bulunmaması** gerekir; varsa kurulum reddedilir.
- Hedef dosya veya üst dizini sembolik bağlantıyla `wp-content/plugins` dışına
  çıkıyorsa kurulum ve rollback reddeder.
- Yedek kökü ve yedek dizini `public_html` dışında olmalıdır. Mevcut yedeğin
  üzerine **asla** yazılmaz; yedek yeni bir dizin olarak oluşturulur.
- Yedek oluşturulduktan sonra 31 yedek dosyasının hash'i, web köküne herhangi bir
  yazma yapılmadan önce doğrulanır.
- Paket 37 dosyasının hash'i preflight'ta, her dosya yazıldıktan hemen sonra ve
  kurulum sonunda tekrar doğrulanır.
- Yalnızca listelenen dosyalar tek tek `cp + mv` ile yazılır; eklenti klasörü
  toptan değiştirilmez veya silinmez.
- `--plugins` tam olarak `<web-root>/wp-content/plugins` olmalıdır.
- Değişen/yeni PHP dosyaları kurulum öncesi **PHP 8.3** `-l` sözdizimi kontrolünden
  geçer. PHP 8.3 değilse kurulum reddedilir. WP-CLI kullanılmaz.
- Kurulum ortasında yazma veya hash hatası olursa doğrulanmış yedekten otomatik
  rollback başlar. Otomatik rollback başarısız olursa bu **gizlenmez**; çıkış kodu
  `9` ve "INSTALLATION IS INCOMPLETE" mesajı verilir.
- Ağ, SSH, veritabanı, `wp-config.php` veya gizli bilgi erişimi yoktur.
- Rollback öncesi yedek hash'leri, hedef yollar ve sunucu durumu doğrulanır; 6 yeni
  dosya yalnızca kurulum sonrası hash'i hâlâ eşleşiyorsa silinir.
- Eksik ara dizinli yedek yolu (`/home/hellomyt/hmt-g15-backups/a/b/c` gibi)
  kanonikleştirilirken ara bileşenler kaybolmaz; tüm ara dizinler oluşturulur.

## Kurulum (yalnızca staging)

Paketi web kökünün dışına çıkarın; web kökü içinde çalıştırmayın.

```sh
# 1) Paket bütünlüğü (zip'i aktardıktan sonra)
shasum -a 256 HMT-G15-V5-FULL-DIFF-20261201.zip
# veya: sha256sum HMT-G15-V5-FULL-DIFF-20261201.zip

# 2) Paket içi 37 dosya hash'i (salt okunur)
cd HMT-G15-V5-FULL-DIFF-20261201
(cd files/install/plugins && sha256sum -c ../../../SHA256-PAYLOAD.txt)

# 3) Yazmadan tüm sunucu hash'lerini ve PHP 8.3 sözdizimini doğrula
sh install.sh \
  --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/20261201T120000Z \
  --php-bin "$(command -v php8.3)" \
  --dry-run

# 4) Kurulum (önizleme temizse)
sh install.sh \
  --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/20261201T120000Z \
  --php-bin "$(command -v php8.3)" \
  --yes
```

`--backup` verilmezse `/home/hellomyt/hmt-g15-backups/<UTC-stamp>` kullanılır.
Yedek yolu mevcutsa kurulum yazma yapmadan reddedilir; yeni bir zaman damgası
seçin. Başarılı kurulumun son satırları yedek yolunu ve rollback komutunu yazar.

## Geri dönüş

```sh
sh rollback.sh \
  --web-root /home/hellomyt/public_html/hmt-test \
  --plugins /home/hellomyt/public_html/hmt-test/wp-content/plugins \
  --backup /home/hellomyt/hmt-g15-backups/20261201T120000Z \
  --yes
```

Rollback 31 özgün dosyayı yedekten geri koyar, 6 yeni dosyayı siler ve
`SHA256-BEFORE.txt` hash'lerini yeniden doğrular. Kurulum sırasında hata olursa
`install.sh` bu rollback'i otomatik çağırır; rollback de başarısız olursa çıkış
kodu `9` ile bunu açıkça bildirir.

## Gerçek staging kabulü (salt okunur)

```sh
# Sunucudaki 37 dosyanın hash'i (kurulum sonrası)
cd /home/hellomyt/public_html/hmt-test/wp-content/plugins
sha256sum -c /path/to/HMT-G15-V5-FULL-DIFF-20261201/SHA256-AFTER.txt

# HTTP + noindex + doğru staging alan adı + canonical + hreflang + 15 kart/alt
# sayfa kapağı + sağlık 8 sayfa
HMT_BASIC_AUTH='user:pass' sh staging-verify.sh https://staging.hellomyturkiye.com
```

`staging-verify.sh` yalnızca GET yapar; yazma, giriş veya yapılandırma değişikliği
yoktur. Taban URL **tam olarak** `https://staging.hellomyturkiye.com` olmalıdır;
canlı alan adı, farklı alt alan adı, kimlik bilgisi, yol, sorgu veya fragment
reddedilir. Basic auth gerekmiyorsa değişkeni boş bırakın.

Zorunlu kabul koşulları (her sayfada):

- HTTP 200
- `robots` meta içinde `noindex`
- `canonical` bağlantısı tam staging origin'inde ve doğru TR/EN rotasında
- `hreflang="tr"` ve `hreflang="en"` bağlantılarının ikisi de tam staging
  origin'inde, doğru dil rotasında ve `hmt_konu` değerini koruyor

Zorunlu bir kontrol atlanırsa PASS verilmez. Betik toplam **374** zorunlu kontrol
çalıştırır; sayı tutmazsa veya herhangi biri başarısızsa çıkış kodu `1` olur.

Tek tek salt okunur kontroller:

```sh
BASE=https://staging.hellomyturkiye.com
curl -sS -o /tmp/hmt-home.html -w '%{http_code}\n' "$BASE/sehirler/zonguldak/"
curl -sS -o /tmp/hmt-sports.html -w '%{http_code}\n' "$BASE/sehirler/zonguldak/?hmt_konu=sports"
curl -sS -o /tmp/hmt-sports-en.html -w '%{http_code}\n' "$BASE/en/cities/zonguldak/?hmt_konu=sports"
grep -o '<link[^>]*rel="canonical"[^>]*>' /tmp/hmt-sports.html
grep -o '<link[^>]*hreflang="[a-z]*"[^>]*>' /tmp/hmt-sports-en.html
grep -o '<meta[^>]*name="robots"[^>]*>' /tmp/hmt-sports.html
grep -o 'hmtip__cardcover[^>]*src="[^"]*"' /tmp/hmt-home.html | head -20
```

## Yerel güvenlik testi kanıtı (bu paket için gerçekten çalıştırıldı)

- `sh -n install.sh rollback.sh staging-verify.sh`: **OK**.
- `/tmp` altında 31 özgün dosyalık staging fixture'ı, PHP 8.3 lint sarmalayıcısı:
  - `install.sh --dry-run`: preflight OK, **yazma yok**.
  - `install.sh`: **37/37 AFTER hash OK**.
  - `rollback.sh`: **31/31 BEFORE hash OK**, 6 yeni dosya silindi.
  - Kurulum ortasında 10. dosyadan sonra hata enjeksiyonu: otomatik rollback
    görünür şekilde çalıştı, **31/31 BEFORE hash** geri geldi, 6 yeni dosya
    kaldırıldı, çıkış kodu `7`.
  - Rollback betiği zorla başarısız yapıldığında: çıkış kodu `9`,
    "AUTOMATIC ROLLBACK FAILED" ve "INSTALLATION IS INCOMPLETE" mesajı verildi.
- Negatif testler (hepsi yazma yapmadan reddetti):
  - canlı kök; `public_html` içindeki yedek; yedek kökünün kendisi; mevcut yedek;
  - hedef dosya sembolik bağlantısı; `plugins` dışına çıkan sembolik üst dizin;
  - PHP 8.3 olmayan sürüm; bozuk PHP sözdizimi (yedek oluşturulmadı);
  - rollback'te canlı kök, yedek kökü dışı, hedef sembolik bağlantısı ve
    kurcalanmış yedek.
  - Üç seviyeli eksik yedek dizini (`hmt-g15-backups/a/b/c`) korunarak oluşturuldu
    ve rollback başarılı oldu.
- `staging-verify.sh` yerel sentetik mock: **374/374 PASS**. `noindex`, canonical,
  `hreflang="en"` ve canlı alan adlı canonical senaryolarının her biri **46**
  zorunlu kontrolü başarısız saydı ve çıkış kodu `1` verdi. Canlı alan adı,
  farklı alt alan adı, yol, kimlik bilgisi ve `http` taban URL'leri istek
  yapılmadan reddedildi.
- **406 parite ve 72 Chromium testi bu turda tekrarlanmadı** (kaynak paketi kabul
  edilmişti; yalnızca değişen güvenlik betikleri hedefli test edildi).

## Gerçek ortam durumu

- Gerçek WordPress, staging HTTP, Polylang veritabanı ve Directorist işletme/
  katalog kabulü **NOT_PERFORMED**.
- 73 işletme ve 12 katalog verisi değiştirilmedi.
- Bu belgedeki hiçbir sayı gerçek staging sonucu değildir; gerçek staging
  sonuçları yalnızca yukarıdaki salt okunur komutlarla üretilir.
