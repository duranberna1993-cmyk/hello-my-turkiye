# HMT-G16-A — İngilizce işletme sahiplenme sistemi güvenli kurulum paketi (1 Aralık 2026)

**Kapsam:** Yalnız TEK sunucu dosyası değişir: `wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php` (BEFORE `e700e0d9…` → AFTER `dbce5b5c…`).

**Kesin yasaklar (bu paket hiçbir koşulda dokunmaz):**
- Staging `.htaccess` (hosting `STAGING NO-CACHE` kuralı korunur; preflight hash'i doğrular: `53fc17e8…`)
- Canlı site, veritabanı, WP-CLI, wp-config, diğer eklentiler
- TR başvuru sayfası 9229 içeriği (yalnız Polylang adımında çevirisi eşlenir, sayfa değişmez)
- Vitrin verileri: 73 işletme kimliği, sıralamalar, fotoğraflar, sponsor ve HELLO MY ÖNERİYOR statüleri
- G15 V7 kaynakları; 374 G15 kabul testi tekrar edilmez

## Hash sözleşmesi

| Durum | Dosya | SHA-256 |
|---|---|---|
| BEFORE (sunucu orijinali) | hmt-isletme-sahiplenme.php | `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5` |
| AFTER (kurulacak aday) | hmt-isletme-sahiplenme.php | `dbce5b5c7ed8e16245ad01a4ce2563ed6b1bde9d4999185d6ca6e1a75307cc7a` |
| Staging .htaccess (dokunulmaz) | .htaccess | `53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e` |

## Dosya listesi

| Dosya | İçerik |
|---|---|
| `files/install/wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php` | Kurulacak aday (AFTER) |
| `SHA256-BEFORE.txt` / `SHA256-AFTER.txt` | Önce/sonra hash manifesti |
| `SHA256SUMS.txt` | Paketin tamamının hash'i |
| `CHANGED-FILES.tsv` / `NEW-FILES.txt` | 1 değişen dosya; 0 yeni dosya |
| `preflight.sh` | Kurulum öncesi salt okunur kontroller (yazma yapmaz) |
| `install.sh` | Güvenli kurulum: hash kapıları + web kökü dışı yedek + atomik yazma |
| `rollback.sh` | Hash kontrollü geri dönüş (sunucu yedeğinden) |
| `staging-verify.sh` | Anonim gerçek HTTP kabul çekirdeği (yalnız GET, 5 sn aralık) |
| `POLYLANG-TR-EN-SAYFA-KILAVUZU.md` | EN sayfası oluşturma/eşleştirme + geri dönüş yöntemi (AYRI adım) |
| `KABUL-TESTLERI.md` | Gerçek kabul testleri (otomatik + kontrollü) |

## Kurulum sırası (cPanel Terminal)

Paketi cPanel Dosya Yöneticisi ile `/home/hellomyt/` altına (web kökü DIŞINA) yükleyip açın, sonra:

```sh
cd /home/hellomyt/HMT-G16A-KURULUM-PAKETI-20261201

# 0) Paket bütünlüğü (ZIP'i indirdiğiniz yerde): sha256sum <zip>
#    Paylaşılan ZIP SHA-256 ile eşleşmeli.

# 1) Kurulum öncesi salt okunur kontroller
sh preflight.sh

# 2) Kurulum öncesi vitrin snapshot'ları (karşılaştırma kanıtı için — bkz. KABUL-TESTLERI.md Bölüm C)

# 3) Yazmadan plan
sh install.sh --dry-run

# 4) Kurulum
sh install.sh --yes
#    Çıktıdaki geri dönüş komutunu ve yedek dizinini kaydedin.

# 5) Polylang EN sayfası oluşturma ve eşleştirme — AYRI adım (kılavuza göre)

# 6) Kabul testleri
sh staging-verify.sh
#    + KABUL-TESTLERI.md'deki kontrollü tarayıcı testleri
```

## Geri dönüş

```sh
sh rollback.sh --backup-dir '<install.sh çıktısındaki dizin>' --yes
```
- Yedek hash'i BEFORE ile doğrulanmadan restore yapmaz; `.htaccess` ve Polylang sayfalarına dokunmaz.
- Depodaki kalıcı kaynak: `dev/hmt-g16a-claim-en` dalı (`G16A/candidate/` fark raporu + kanıtlar).
- Polylang EN sayfası/eşlemesi için geri dönüş: `POLYLANG-TR-EN-SAYFA-KILAVUZU.md` §4 (taslağa alma yeterli; kod değişikliği gerekmez).

## Kurulumdan sonra beklentiler

- Kartlarda sahiplenme bağlantıları dile göre `İşletmeni Sahiplen` / `Claim this business`; TR ve EN sayfalarda **aynı gerçek Directorist `listing_id`**.
- EN çeviri yok/taslak/yayımlanmamışsa: EN bağlantılar güvenli biçimde TR başvuru sayfasına düşer (kod: publish + karşılıklı çeviri koruması).
- Staging yanıtlarında `ETag`/`X-Gws-Cache`/`X-LiteSpeed-Cache`/`X-Cache` başlıkları YOK.
