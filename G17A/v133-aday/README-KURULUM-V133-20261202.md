# HMT Directorist Konu Senkronu — v1.3.3-R2 Kurulum Rehberi (2026-12-02)

Kapsam: Yalnızca **staging** (`/home/hellomyt/public_html/hmt-test`, https://staging.hellomyturkiye.com). Canlı site (`/home/hellomyt/public_html`, BAŞKA site) bu betikle fiziksel olarak yazılamaz: hedef kapısı yolu birebir doğrular ve `/public_html/wp-content/...` altını reddeder.

Paket, staging'de kurulu v1.3.2 (ana PHP `c288b2fc…`, şablon `29e2ffd2…`) üzerine 4 dosyalık bir güncellemedir:
EN `/en/business-directory/` sayfasının boş çıkmasına yol açan v1.3.2 hatasını düzeltir; TR çıktısı byte-birebir korunur.

## Paket içeriği

| Dosya | Açıklama |
|---|---|
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php` | Ana PHP (v1.3.3-R2) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/includes/all-businesses-zonguldak.php` | Şablon (i18n'li) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/assets/all-businesses-zonguldak.css` | CSS (3 seçici EKLEME) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/assets/all-businesses-zonguldak.js` | JS (1 satır dil uzantısı) |
| `KURULUM.sh` | cPanel uyumlu kurulum betiği (dry-run / kurulum / dogrula / rollback), hedef kapısı + hash zinciri + otomatik geri dönüş |
| `SHA256SUMS.txt` | Aday dosyaların SHA-256 değerleri |
| `FARK-GUNCEL-SUNUCU-VS-V133.diff` | Güncel sunucu ↔ v1.3.3-R2 tam fark |

## Aday hash'leri (kurulum sonrası beklenen)

```
3101dc8d  hmt-directorist-konu-senkronu.php
f0b55944  includes/all-businesses-zonguldak.php
e35180fe  assets/all-businesses-zonguldak.css
fd965d6c  assets/all-businesses-zonguldak.js
```

(Güncel sunucu ön-değerleri: `c288b2fc` / `29e2ffd2` / `ecb4d022` / `b2e72448`. Betik bu kapıyı kendisi doğrular.)

## Kurulum adımları (cPanel Terminal, WP-CLI yok)

1. ZIP'i sunucuda açın, `KURULUM.sh`'yi çalıştırılabilir yapın:
   ```
   chmod +x KURULUM.sh
   ```
2. **Dry-run** — hiçbir dosyayı değiştirmez; hedef kapısı, aday hash kapısı, PHP 8.3 sürüm kapısı, `php -l` ve ön hash kapısını gösterir:
   ```
   ./KURULUM.sh dry-run
   ```
   Beklenen sıra: `HEDEF_KAPISI_GECTI` → `ADAY_KAPISI_GECTI` → `PHP: … 8.3` → `LINT_GECTI` → `ON_KAPISI_GECTI` → `DRY_RUN_TAMAM`.
3. **Kurulum**:
   ```
   ./KURULUM.sh kurulum
   ```
   Akış: hedef kapısı → aday hash kapısı (kopyalamadan önce) → lint → ön hash kapısı → yedek (zaman damgalı dizin + manifest) → **yedek hash kapısı** → kopyalama → sonrası hash doğrulama → `KURULUM_TAMAM (4 dosya, hash dogrulandi)`.
   Herhangi bir kapıda uyuşmazlık varsa betik **kopyalama yapmadan durur**. Kopyalama veya sonrası hash hatasında kısmi kurulum bırakılmaz: **doğrulanmış yedekten otomatik geri dönüş** yapılır (`OTOMATIK_GERI_DONUS_TAMAM`).
   Not: kurulum modunda ikinci bir parametre verilse bile yedek adımı **atlanmaz**.
4. EN sayfayı **yayımlayın** (taslak kalsa EN katalog boş görünür — bu beklenen davranıştır):
   WP Admin → Sayfalar → “Business Directory” (1918'in Polylang EN eşleniği) → Yayımla.
5. Odaklı salt-okuma doğrulama (aşağıdaki liste).
6. Son doğrulama:
   ```
   ./KURULUM.sh dogrula
   ```
   Beklenen: `DOGRULA_TAMAM (4 dosya v1.3.3-R2 hash'leri uyuyor)`.

## Odaklı doğrulama listesi (tarayıcı, salt-okuma)

1. **TR değişmedi:** `https://staging.hellomyturkiye.com/tum-listelemeler/` — kart sayısı kurulum öncesiyle aynı, breadcrumb `/sehirler/zonguldak/`, claim linkleri `/isletme-sahiplen-basvuru/?listing_id=…`, “İşletmeni Sahiplen →”, “İşletme Detayı” metni. (Kurulum öncesi kart sayısını not edin.)
2. **EN kartlar:** `https://staging.hellomyturkiye.com/en/business-directory/` — “BASIC DIRECTORY ENTRY / Call / Open map / Visit website / View Details” EN etiketleri; kategori/isim filtreleri İngilizce; hero/başlık/breadcrumb İngilizce; breadcrumb hedefi `/en/cities/zonguldak/`.
3. **EN claim linkleri:** birkaç kartta claim href `/en/claim-your-business/?listing_id=<aynı listing_id>`; doğrudan açınca G16-A claim sayfası.
4. **Arama/filtre iki dilde:** TR sayfada arama → “X işletme”; EN sayfada arama → “X businesses”; boş aramada iki dilde diline uygun boş mesaj.
5. **Taslak/güvenli boşluk:** EN sayfa taslakken (yayımlamadan önce test edildiyse) katalog boş; shortcode'u eşlenmemiş bir taslak sayfaya konursa çıktı boş.
6. **Gövde sınıfı:** EN sayfa kaynağında `body` etiketinde `hmt-directory-page` sınıfı; sayfa başlığı gizli, arka plan krem.
7. **1924 dokunulmadı:** `/tum-listelemeler-2/` (page 1924) görünümü değişmedi.

## Geri dönüş

```
./KURULUM.sh rollback <YEDEK_DIZINI>
```
`<YEDEK_DIZINI>` **zorunludur**; parametre verilmezse betik yeni yedek oluşturmaz ve hiçbir işlem yapmadan durur. Değer: kurulum çıktısında yazan `$BASE/hmt-g17a-v133-r2-preflight.…` tam yolu. Betik önce yedekteki 4 dosyanın beklenen orijinal hash'lerini (`c288b2fc / 29e2ffd2 / ecb4d022 / b2e72448`) doğrular; uyuşmazsa rollback yapmaz. Uyuyorsa geri kopyalar, hash'leri yeniden doğrular ve `ROLLBACK_TAMAM` yazar.

## Tasarım notu (G17-B'ye ertelendi)

Mevcut rehber CSS'inde Georgia ve system-ui font aileleri kullanılıyor; Tienne standardıyla uyumlu değil. Bu fark bilinçli olarak **G17-B tasarım aşamasına** bırakıldı; bu pakette tasarım değişikliği yapılmadı.

## Sınırlar

- Hedef kapısı: betik yalnız `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-directorist-konu-senkronu` dizinine yazar; fiziksel yol birebir eşleşmezse veya canlı ağaç (`/home/hellomyt/public_html/wp-content/...`) hedeflenirse durur.
- PHP 8.3 sürüm kapısı zorunludur (ea-php83 öncelikli); `php -l` gerçek çıkış kodu (rc=0) denetlenir.
- WP-CLI gerekmez/kullanılmaz; cPanel bash uyumlu (`/dev/fd`, process substitution yok).
- Veritabanı değişikliği yok; G16-A claim eklentisi değiştirilmiyor; korunan sistemler (Tatil Planlayıcı, Hastaneler, Harita, Asistan, Seyahat Merkezi, affiliate) kapsam dışı.
- Staging önbelleği kalıcı olarak kapalı (`.htaccess`); canlı önbellek bu paketi ilgilendirmez.
