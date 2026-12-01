# HMT G16-A v3 — küçük, geri alınabilir güncelleme paketi (2026-12-01)

**Kapsam: TEK dosya, TEK davranış dalı.**
`wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php`

- ÖNCE (staging'de kurulu v2): `023e310d2c06cad15acea0a5f7224782ff31e71b032b80f4d9dabb7ae7dffdf3`
- SONRA (v3): `dc5d61ef7c967ccf1bc5ae6d9a549c92ee4e6a28daa83df4355e219046d924a6` (47.525 bayt)

## Ne değişiyor

Yalnızca `form()` içindeki "işletme seçilmemiş / geçersiz kimlik" dalı:

1. **İşletme seçilmemiş** (`listing_id` yok): TR/EN uyumlu, bordo-krem ve Tienne
   tasarım dilini kullanan tanıtım ekranı (`data-hmt-claim-state="select"`):
   başlık, kısa açıklama, 3 adımlı akış özeti ve **İşletme Rehberine Git**
   düğmesi. Eski tek cümlelik hata paragrafı kaldırıldı.
2. **Geçersiz işletme kimliği** (`listing_id=abc`, yayında olmayan/olmayan kayıt):
   aynı tanıtım düzeni + `role="alert"` uyarı (`data-hmt-claim-state="invalid"`)
   + rehbere dönüş düğmesi.
3. **Geçerli işletme**: form, giriş/oturum kapısı, `redirect_to`, nonce,
   güvenlik akışı **bayt düzeyinde v2 ile aynı** (diff'te yok).
4. Rehber bağlantısı dile duyarlı çözücüyle üretilir
   (`site_page_url('tum-listelemeler', ...)`); Polylang EN çevirisi varsa EN
   rehber, yoksa TR rehber. Sabit il/ilçe metni yoktur — 81 il aynı akışı kullanır.
5. Yeni CSS eklenmedi: tüm sınıflar mevcut bordo-krem/Tienne stil bloğundan gelir.

## Kapsam dışı (DEĞİŞMEDİ)

Sahiplenme güvenliği (nonce, yarış/kilit, oran sınırı, yönetici onayı, e-posta
alıcıları), işletme kimlikleri, kataloglar, korumalı fonksiyonlar
(`strict_new_topic_en_claim_route`, `english_catalog_pilot`), `.htaccess`.
Kurulum **tek dosya** yazar; veritabanı, wp-config, WP-CLI, başka eklenti yok.

## Doğrulama (kurulum öncesi, bu paketle yapıldı)

- Builder orijinal sunucu dosyasından (SHA-256 `e700e0d9…`, hash kapısı zorunlu)
  üretti; iki bağımsız üretim **bayt-eşit**; `php -l` temiz (8.3).
- Korumalı fonksiyonlar bayt-eşit (builder kapısı PASS).
- v2→v3 farkı: **tek hunk, +11/−3 satır**, yalnız `form()` dalı.
- Davranış koşumu (php-wasm 8.3, stub harness): **26/26 PASS** — TR/EN seçim,
  boş/metin/dizi/yayında-değil kimlik, geçerli anonim kapı, geçerli oturumlu form,
  `claim_language` yalnız oturumlu formda, "Zonguldak" kelimesi yok.
- Bu paketin doğrulayıcısı yerel sahte sunucuda **47/47 PASS** (6 GET, ≥5 sn aralık).

## Sunucuda sıra

```sh
sh preflight.sh                       # yalnız okuma; hash + php -l + önbellek yok
sh install.sh --dry-run               # plan; yazma yok
sh install.sh --yes                   # tek dosya atomik yazım + yedek
sh claim-screens-verify.sh \
   --claim-en en/isletme-sahiplen-basvuru/ \
   --listing-id 9153                  # yalnız DEĞİŞEN ekranlar; form gönderimi yok
```

- EN slug farklıysa `--claim-en` değerini gerçek EN sahiplenme yoluyla verin;
  verilmezse yalnız TR ekranları denetlenir.
- `--listing-id`, geçerli-işletme regresyon korumasıdır (yalnız anonim giriş
  kapısını okur). Verilmezse bu kontrol atlanır; hiçbir form gönderilmez.
- Çıktılar `claim-screens-verify-results.txt` dosyasına yazılır; `RESULT
  attempted/passed/failed/not_tested` satırı kanıttır.

## Geri dönüş (tri-state)

Kurulum çıktısındaki yedek diziniyle:

```sh
sh rollback.sh --backup-dir /home/hellomyt/hmt-g15-backups/hmt-g16a-preflight.<ZAMAN> --yes
```

- Hedef zaten v2 ise: **NO-OP**, yazma yok.
- Hedef v3 ve yedek v2 doğrulandıysa: atomik geri yükleme.
- Yedek/hash tanınmıyorsa: **STOP**, hiç yazmaz.

## Sınırlar

- Sunucuya kurulum bu paketle **yapılmadı**; canlı site, Tatil Planlayıcı,
  Hastaneler, Harita ve Asistan kapsam dışıdır ve değiştirilmez.
- `.htaccess` dosyasına dokunulmaz (hash kapısı `53fc17e8…`).
- Başarılı G15/G16-A v2 testleri (374, 64/64, 9/9, 108/108) **tekrarlanmaz**.
