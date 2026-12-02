# HMT Directorist Konu Senkronu — v1.3.3 Kurulum Rehberi (2026-12-02)

Kapsam: Yalnızca **staging** (https://staging.hellomyturkiye.com). Canlı siteye kurulum bu paketin konusu değildir.

Paket, staging'de kurulu v1.3.2 (ana PHP `c288b2fc…`, şablon `29e2ffd2…`) üzerine 4 dosyalık bir güncellemedir:
EN `/en/business-directory/` sayfasının boş çıkmasına yol açan v1.3.2 hatasını düzeltir; TR çıktısı byte-birebir korunur.

## Paket içeriği

| Dosya | Açıklama |
|---|---|
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php` | Ana PHP (v1.3.3) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/includes/all-businesses-zonguldak.php` | Şablon (i18n'li) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/assets/all-businesses-zonguldak.css` | CSS (3 seçici EKLEME) |
| `aday/wp-content/plugins/hmt-directorist-konu-senkronu/assets/all-businesses-zonguldak.js` | JS (1 satır dil uzantısı) |
| `KURULUM.sh` | cPanel uyumlu kurulum betiği (dry-run / kurulum / dogrula / rollback) |
| `SHA256SUMS.txt` | Aday dosyaların SHA-256 değerleri |
| `FARK-GUNCEL-SUNUCU-VS-V133.diff` | Güncel sunucu ↔ v1.3.3 tam fark (235 satır) |

## Aday hash'leri (kurulum sonrası beklenen)

```
d16f88f1  hmt-directorist-konu-senkronu.php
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
2. **Dry-run** — hiçbir dosyayı değiştirmez; hash kapısı + `php -l` sonuçlarını gösterir:
   ```
   ./KURULUM.sh dry-run
   ```
   Beklenen: `KAPI: OK`, lint hatasız, `DRY-RUN: degisiklik YAPILMADI`.
3. **Kurulum**:
   ```
   ./KURULUM.sh kurulum
   ```
   Beklenen: `KAPI: OK` → lint → yedek (zaman damgalı dizin + manifest) → kopyalama → sonrası hash doğrulama → `KURULUM_TAMAM (4 dosya, hash dogrulandi)`.
   Betik; kapı uyuşmazlığında, lint hatasında veya sonrası hash uyuşmazlığında **hiçbir dosyayı değiştirmeden durur**.
4. EN sayfayı **yayımlayın** (taslak kalsa EN katalog boş görünür — bu beklenen davranıştır):
   WP Admin → Sayfalar → “Business Directory” (1918'in Polylang EN eşleniği) → Yayımla.
5. Odaklı salt-okuma doğrulama (aşağıdaki liste).
6. Son doğrulama:
   ```
   ./KURULUM.sh dogrula
   ```
   Beklenen: `DOGRULA: TUM DOSYALAR v1.3.3 (hash OK)`.

## Odaklı doğrulama listesi (tarayıcı, salt-okuma)

1. **TR değişmedi:** `https://staging.hellomyturkiye.com/tum-listelemeler/` — kart sayısı kurulum öncesiyle aynı, breadcrumb `/sehirler/zonguldak/`, claim linkleri `/isletme-sahiplen-basvuru/?listing_id=…`, “İşletmeni Sahiplen →”, “İşletme Detayı” metni. (Kurulum öncesi kart sayısını not edin.)
2. **EN kartlar:** `https://staging.hellomyturkiye.com/en/business-directory/` — “BASIC DIRECTORY ENTRY / Call / Open map / Visit website / View Details” EN etiketleri; kategori/isim filtreleri İngilizce; hero/başlık/breadcrumb İngilizce; breadcrumb hedefi `/en/cities/zonguldak/`.
3. **EN claim linkleri:** birkaç kartta claim href `/en/claim-your-business/?listing_id=<aynı listing_id>`; doğrudan açınca G16-A claim sayfası.
4. **Arama/filtre iki dilde:** TR sayfada arama → “X işletme”; EN sayfada arama → “X businesses”; boş aramada iki dilde diline uygun boş mesaj.
5. **Taslak/güvenli boşluk:** EN sayfa taslakken (yayımlamadan önce test edildiyse) katalog boş; shortcode'u eşlenmemiş bir taslak sayfaya konursa çıktı boş.
6. **Gövde sınıfı:** EN sayfa kaynağında `body` etiketinde `hmt-directory-page` sınıfı; sayfa başlığı gizli, arka plan krem.
7. **1924 dokunulmadı:** `/kobi-rehberi/` (page 1924) görünümü değişmedi.

## Geri dönüş

```
./KURULUM.sh rollback <YEDEK_DIZINI>
```
`<YEDEK_DIZINI>`: kurulum çıktısında yazan `$BASE/hmt-g17a-v133-preflight.…` tam yolu. Betik 4 dosyayı yedekten geri kopyalar, `c288b2fc / 29e2ffd2 / ecb4d022 / b2e72448` hash'lerini doğrular ve `ROLLBACK_TAMAM` yazar.

## Sınırlar

- WP-CLI gerekmez/kullanılmaz; cPanel bash uyumlu (`/dev/fd`, process substitution yok).
- Veritabanı değişikliği yok; G16-A claim eklentisi değiştirilmiyor; korunan sistemler (Tatil Planlayıcı, Hastaneler, Harita, Asistan, Seyahat Merkezi, affiliate) kapsam dışı.
- Staging önbelleği kalıcı olarak kapalı (`.htaccess`); canlı önbellek bu paketi ilgilendirmez.
