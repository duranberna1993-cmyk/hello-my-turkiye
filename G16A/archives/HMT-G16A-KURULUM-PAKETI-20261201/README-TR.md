# HMT-G16-A — İngilizce işletme sahiplenme sistemi güvenli kurulum paketi — v2 (1 Aralık 2026, inceleme düzeltmeleri)

**Kapsam:** Yalnız TEK sunucu dosyası değişir: `wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php` (BEFORE `e700e0d9…` → AFTER `023e310d…`).

**Kesin yasaklar (bu paket hiçbir koşulda dokunmaz):**
- Staging `.htaccess` (hosting `STAGING NO-CACHE` kuralı korunur; preflight hash'i doğrular: `53fc17e8…`)
- Canlı site, veritabanı, WP-CLI, wp-config, diğer eklentiler
- TR başvuru sayfası 9229 içeriği (yalnız Polylang adımında çevirisi eşlenir, sayfa değişmez)
- Vitrin verileri: 73 işletme kimliği, sıralamalar, fotoğraflar, sponsor ve HELLO MY ÖNERİYOR statüleri
- G15 V7 kaynakları; 374 G15 kabul testi tekrar edilmez

**V2 inceleme düzeltmeleri (özet):**
- `preflight.sh`, `install.sh`, `rollback.sh`: çözümlenmiş web kökü **yalnız** `/home/hellomyt/public_html/hmt-test`; canlı kök, alternatif yol, `..` traversal ve sembolik bağ sapması reddedilir. Yedek dizini `/home/hellomyt/hmt-g15-backups` altında, **bütün `public_html` ağacının dışında**.
- `rollback.sh` üç durumlu: hedef BEFORE → işlem yok; AFTER → doğrulanmış BEFORE yedeğinden atomik geri yükleme; bilinmeyen hash → **kesinlikle üzerine yazmaz, STOP**.
- `preflight.sh`: `curl` ve PHP lint **zorunlu**; PHP 8.3 tam yolu `/opt/cpanel/ea-php83/root/usr/bin/php`; HTTP bağlantı hatası veya 200 dışı PASS sayılmaz; önbellek denetimi gerçek normal-URL GET yanıtından yapılır.
- `staging-verify.sh`: gerçek GET ile HTTP durum, son staging kaynağı, `noindex` ve önbellek başlıkları doğrulanır; istekler arası ≥5 sn; 503/bağlantı/önbellek sorununda DURUR ve kalan kontroller NOT_TESTED olur; her koşu benzersiz çalışma dizini kullanır; kartlar TR/EN **kart bazında** karşılaştırılır; anonim başvuru sayfasında `claim_language` **aranmaz** (giriş kapısı beklenir), `claim_language` oturumlu formda doğrulanır (tarayıcı testi B6); EN başvuru URL'ine geçerli `listing_id` eklenir/eşlenir.
- Aday v2, builder üzerinden yeniden üretildi (elle düzenleme yok): submit() 409/429/500 kullanıcı mesajları iki dilli; korumalı iki fonksiyon byte-identical.

## Hash sözleşmesi

| Durum | Dosya | SHA-256 |
|---|---|---|
| BEFORE (sunucu orijinali) | hmt-isletme-sahiplenme.php | `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5` |
| AFTER (kurulacak aday v2) | hmt-isletme-sahiplenme.php | `023e310d2c06cad15acea0a5f7224782ff31e71b032b80f4d9dabb7ae7dffdf3` |
| Staging .htaccess (dokunulmaz) | .htaccess | `53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e` |
| Builder | build-g16a-candidate.php | `455e4e9c8372e8dd014e3ff259d60f943446dd554e8d0387de79d82f42b3033b` |

> Önceki sürümdeki aday hash'i `dbce5b5c…` **geçersizdir**; yerine `023e310d…` kullanılır (45.332 bayt). Ayrıntı: `G16A/candidate/DEGERLENDIRME-KANITLARI.txt`.

## Dosya listesi

| Dosya | İçerik |
|---|---|
| `files/install/wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php` | Kurulacak aday v2 (AFTER) |
| `SHA256-BEFORE.txt` / `SHA256-AFTER.txt` | Önce/sonra hash manifesti |
| `SHA256SUMS.txt` | Paketin tamamının hash'i |
| `CHANGED-FILES.tsv` / `NEW-FILES.txt` | 1 değişen dosya; 0 yeni dosya |
| `preflight.sh` | Kurulum öncesi salt okunur kontroller (yazma yapmaz; curl + PHP 8.3 lint zorunlu) |
| `install.sh` | Güvenli kurulum: katı yol kapıları + hash kapıları + public_html dışı yedek + atomik yazma |
| `rollback.sh` | Üç durumlu hash kontrollü geri dönüş (BEFORE=no-op / AFTER=restore / bilinmeyen=STOP) |
| `staging-verify.sh` | Anonim gerçek HTTP kabul çekirdeği v2 (yalnız GET, ≥5 sn, kart bazında parite) |
| `POLYLANG-TR-EN-SAYFA-KILAVUZU.md` | EN sayfası oluşturma/eşleştirme + geri dönüş (AYRI adım; staging kapsam sınırıyla) |
| `KABUL-TESTLERI.md` | Gerçek kabul testleri v2 (otomatik + kontrollü + BLOCKED işaretleri) |

## Kurulum sırası (cPanel Terminal)

Paketi cPanel Dosya Yöneticisi ile `/home/hellomyt/` altına (web kökü DIŞINA) yükleyip açın, sonra:

```sh
cd /home/hellomyt/HMT-G16A-KURULUM-PAKETI-20261201

# 0) Paket bütünlüğü (ZIP'i indirdiğiniz yerde): sha256sum <zip>
#    Paylaşılan ZIP SHA-256 ile eşleşmeli.

# 1) Kurulum öncesi salt okunur kontroller (curl + PHP 8.3 lint zorunlu)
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

`install.sh` her aşamada hash kapılıdır ve **fail-closed** davranır: katı yol kapılarından biri tutmazsa, BEFORE/AFTER/.htaccess hash'lerinden biri eşleşmezse veya zorunlu PHP 8.3 lint geçmezse hiçbir dosya yazılmaz. Yazma sonrası hash tutmazsa otomatik geri dönüş denenir; başarısızsa açıkça raporlanır.

## Geri dönüş

```sh
sh rollback.sh --backup-dir '<install.sh çıktısındaki dizin>' --yes
```
- Hedef zaten BEFORE ise **hiçbir işlem yapmaz** (no-op).
- Hedef AFTER ise yedek BEFORE hash'i ile yeniden doğrulanır ve atomik restore yapılır.
- Hedef bilinmeyen hash taşıyorsa **üzerine yazmaz, STOP** verir (elle inceleme gerekir).
- Yedek yalnız `/home/hellomyt/hmt-g15-backups` altından ve `public_html` dışından kabul edilir. `.htaccess` ve Polylang sayfalarına dokunmaz.
- Depodaki kalıcı kaynak: `dev/hmt-g16a-claim-en` dalı (`G16A/candidate/` fark raporu + kanıtlar).
- Polylang EN sayfası/eşlemesi için geri dönüş: `POLYLANG-TR-EN-SAYFA-KILAVUZU.md` §4 (taslağa alma yeterli; kod değişikliği gerekmez).

## Kurulumdan sonra beklentiler

- Kartlarda sahiplenme bağlantıları dile göre `İşletmeni Sahiplen` / `Claim this business`; TR ve EN sayfalarda **aynı gerçek Directorist `listing_id`**.
- EN çeviri yok/taslak/yayımlanmamışsa: EN bağlantılar güvenli biçimde TR başvuru sayfasına düşer (kod: publish + karşılıklı çeviri koruması).
- Staging yanıtlarında `ETag`/`X-Gws-Cache`/`X-LiteSpeed-Cache`/`X-Cache` başlıkları YOK; tüm sayfalarda `noindex` aktif.
- `staging-verify.sh` kart bazında TR/EN pariteyi (sıra, kimlik, listing_id, sponsor rozeti, detay hedefi) ve bağlantı dili/`listing_id` bütünlüğünü doğrular; fotoğraf URL farkı mevcut asimetri olarak BİLGİ raporlanır ve `KABUL-TESTLERI.md` §C önce/sonra farkıyla korunur.

**Not:** Bu paketle hiçbir geçerli form gönderimi yapılmaz; reddedilen gönderimlerin kayıt/e-posta üretmediği sayaçlarla kanıtlanır, güvenle tetiklenemeyen 429/500/e-posta yolları BLOCKED olarak işaretlenir (bkz. `KABUL-TESTLERI.md` B).
