# G16-A gerçek kabul testleri (staging)

**Kesin sınır:** Kabul kapsamında **geçerli bir form gönderimi YAPILMAZ** — geçerli gönderim gerçek `pending` başvuru kaydı ve e-posta oluşturur. Reddedilen istekler (403/409/422/429) kayıt ve e-posta ÜRETMEZ; kod satırlarıyla kanıtlıdır (adayda `submit()`: 409 kilidi `wp_mail`'den önce, satır 271→296). Gerçek sahiplik, gerçek işletmelere e-posta, gerçek kişisel veri girişi kabul sırasında hiçbir adımda oluşmaz.

**Önbellek ön koşulu:** Herhangi bir kabul adımına başlamadan önce staging yanıtlarında `ETag`/`X-Gws-Cache`/`X-LiteSpeed-Cache`/`X-Cache` başlıkları OLMAMALIDIR. Varsa test durur, hosting'e bildirilir (G15 kaydının 11. bölümü).

## A. Otomatik anonim testler — `staging-verify.sh` (yalnız GET)

```sh
sh staging-verify.sh
# EN sayfa yayımlandıktan sonra:
sh staging-verify.sh --claim-en '<EN başvuru URL>'
```

| # | Denetim | Beklenen |
|---|---|---|
| A1 | 6 hedef sayfa (home TR, restoranlar TR/EN, konaklama TR/EN, sağlık TR) | HTTP 200, tam sayfa önbellek başlığı yok |
| A2 | Bağlantı dili | TR sayfalarda `İşletmeni Sahiplen`, EN sayfalarda `Claim this business`; tersi yok |
| A3 | **İşletme kimlikleri** | Restoranlar TR ve EN sayfalarından toplanan `data-listing-id` kümeleri **birebir eşit** (aynı gerçek Directorist kayıtları) |
| A4 | Form dili | TR başvuru formu: `claim_language=tr`; EN sayfa yayımlıysa EN formu `claim_language=en` |
| A5 | Oturum açma yönlendirmesi | Formdaki `redirect_to` aynı dilin başvuru URL'ini ve `listing_id` parametresini korur |
| A6 | G15 nokta kontrolü | home TR: tek `rel="canonical"`, noindex aktif (374 testi tekrar edilmez) |
| A7 | Sonuç satırı | `RESULT checks=N required=N passed=N failed=0` |

## B. Kontrollü tarayıcı testleri (operator oturumuyla; kayıt/e-posta ÜRETMEZ)

| # | Adım | Beklenen | Güvenlik gerekçesi (aday kodu) |
|---|---|---|---|
| B1 | Oturum kapalıyken `admin-post.php`'ye boş POST (`action=hmt_claim_submit`) | Oturum açma sayfasına yönlendirme (`auth_redirect`); kayıt/e-posta yok | `submit()` giriş denetimi en başta |
| B2 | Oturum açıkken nonce alanı bozulmuş/eksik gönderim | 403 — TR oturumda `Doğrulama başarısız.`, EN oturumda `Verification failed.` | nonce 403'ü `wp_mail`'den önce |
| B3 | Oturum açıkken **onaylı işletmeye** başvuru (ana sayfadaki 5 `İşletme sahibi doğrulandı` kartından biri) | 409 — `İşletme sahipliği zaten doğrulanmış veya incelemede.`; kayıt yok, e-posta yok | 409 kilidi başvuru oluşturmadan ve `wp_mail`'den önce (satır 271→296) |
| B4 | Oturum açıkken eksik/kısa açıklamalı gönderim | 422 yerelleştirilmiş doğrulama hatası; kayıt/e-posta yok | doğrulama 422'si kayıt öncesi |
| B5 | `redirect_to` uçtan uca | Kart → başvuru formu → (gerekirse) oturum açma → geri dönüş aynı dil + aynı `listing_id` | `page_url($id,$lang)` korunur |

B3'teki gönderim **onaylı** bir işletmeye yapılır; yeni `pending` kaydı oluşamaz. Hiçbir test, gerçek bir başvuru oluşturmaz.

## C. Vitrin koruması — dar önce/sonra karşılaştırma (fotoğraf, sıralama, sponsor)

**Kurulumdan ÖNCE** (snapshot'lar kalıcı bir dizine, web kökü dışına kaydedilir):

```sh
mkdir -p /home/hellomyt/hmt-g16a-kanit/once
for u in "sehirler/zonguldak/" "sehirler/zonguldak/?hmt_konu=restaurants" "en/cities/zonguldak/?hmt_konu=restaurants" "sehirler/zonguldak/?hmt_konu=accommodation" "en/cities/zonguldak/?hmt_konu=accommodation" "sehirler/zonguldak/?hmt_konu=health"; do
  f=$(echo "$u" | tr '/?=&' '____'); curl -s -A "HMT-G16A-kanit/1.0" "https://staging.hellomyturkiye.com/$u" -o "/home/hellomyt/hmt-g16a-kanit/once/$f.html"; sleep 5
done
sha256sum /home/hellomyt/hmt-g16a-kanit/once/*.html
```

**Kurulumdan SONRA** aynı komutlar `.../sonra/` dizinine; sonra dar fark:

```sh
diff -u /home/hellomyt/hmt-g16a-kanit/once/…html /home/hellomyt/hmt-g16a-kanit/sonra/…html > vitrin-fark.patch
```

**Beklenen:** Fark yalnız sahiplenme işaretlemesini içerir (`hmtfood__claim` bağlantıları, `hmt-claim-verified` işaretleri). Şunlar DEĞİŞMEMELİ:
- fotoğraf URL'leri (`wp-content/uploads/…`), kart sıralaması,
- sponsor/HELLO MY ÖNERİYOR rozetleri ve sınıfları,
- `data-listing-id` sayıları/kümeleri (kurulum yalnız bağlantı metni/hedefini yerelleştirir),
- Tienne ve bordo-krem tasarım işaretleri (`Tienne`, `#A3263A`, `#FFF8F4` yalnız başvuru sayfası CSS'inde).

## D. Geri dönüş davranışı (EN sayfa yok/taslak)

1. EN sayfası Taslak iken (eşleştirme olsun ya da olmasın): EN kartlardaki tüm sahiplenme bağlantıları **TR** başvuru URL'ine gider; `listing_id` korunur; uydurma EN URL'i olmaz.
2. `staging-verify.sh` EN bağlantı href'lerini raporlar — beklenen: `isletme-sahiplen-basvuru` (TR slug) içerdikleri.
3. EN sayfa yayımlandıktan sonra: EN bağlantılar EN başvuru URL'ine gider (Polylang kılavuzu §3).

## E. Kanıt saklama

- Tüm çıktılar (`staging-verify-results.txt`, `vitrin-fark.patch`, tarayıcı test ekran dökümleri, hash listeleri) `/home/hellomyt/hmt-g16a-kanit/` altında saklanır ve depoya aktarılır.
- Kişisel veri (telefon, e-posta, ad) kanıtlara yazılmaz; ekran dökümlerinden maskelenir.
- Kabul sonucu özeti: `checks / passed / failed` + B testleri sonucu + vitrin fark özeti; G16-A kaydına işlenir.
