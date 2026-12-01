# G16-A gerçek kabul testleri (staging) — v2 (inceleme düzeltmeleri)

**Kesin sınır:** Kabul kapsamında **geçerli bir form gönderimi YAPILMAZ** — geçerli gönderim gerçek `pending` başvuru kaydı ve e-posta oluşturur. Reddedilen istekler (403/409/422/429) kayıt ve e-posta ÜRETMEZ; aday kodda doğrulama sırası bunu garanti eder (`submit()`: nonce/uygunluk 403 ve doğrulanmış/incelemede 409, kayıt eklemeden ve `wp_mail` çağrılarından ÖNCE; 409-kilidi ofseti 969 < ilk `wp_mail` ofseti 3384). Gerçek sahiplik, gerçek işletmelere e-posta ve gerçek kişisel veri girişi kabul sırasında hiçbir adımda oluşmaz.

**Önbellek ön koşulu:** Herhangi bir kabul adımına başlamadan önce staging yanıtlarında `ETag`/`X-Gws-Cache`/`X-LiteSpeed-Cache`/`X-Cache` başlıkları OLMAMALIDIR. `staging-verify.sh` bunu her gerçek GET yanıtından denetler; görülürse DURUR ve kalan kontroller NOT_TESTED kalır (hosting'e bildirilir — G15 kaydının 11. bölümü).

## A. Otomatik anonim testler — `staging-verify.sh` (yalnız GET; istekler arası ≥5 sn)

```sh
sh staging-verify.sh
# EN sayfa yayımlandıktan sonra (URL'de listing_id yoksa betik geçerli
# restaurants listing_id'sini otomatik ekler):
sh staging-verify.sh --claim-en '<EN başvuru URL>'
```

V2 denetim mimarisi: her istek tek bir normal URL GET'idir (`curl -sS -L -D hdr -o body -w '%{http_code} %{url_effective}'`); sonuçlar benzersiz bir çalışma dizininde saklanır (eski `/tmp` kanıtlarıyla karışmaz).

| # | Denetim | Beklenen |
|---|---|---|
| A1 | Sayfa kümesi | home TR/EN, restoranlar TR/EN, konaklama TR/EN, sağlık ana konusu + 6 alt konu (health, dentistry, hearing_aids, opticians, pharmacies, private_clinics, psychology) TR/EN |
| A2 | Gerçek GET durumu | HTTP 200; bağlantı hatası / 200 dışı / 503 = FAIL ve durma (503 → kalanlar NOT_TESTED) |
| A3 | Son kaynak | `url_effective` staging alanından (`https://staging.hellomyturkiye.com/…`); farklı alan/ortam FAIL |
| A4 | noindex + önbellek | Her sayfada `noindex` aktif; hiçbirinde tam sayfa önbellek başlığı yok |
| A5 | Bağlantı dili | TR sayfalarda `İşletmeni Sahiplen`, EN sayfalarda `Claim this business`; tersi dil metni sayfada 0 |
| A6 | **Kart bazında TR/EN parite** | Sayfa çiftlerinde sıra, `data-listing-id`/kart kimliği, `listing_id`, sponsor rozeti ve `/directory/…` detay hedefi BİREBİR aynı; fotoğraf URL farkı (mevcut TR uploads / EN plugin görsel asimetrisi) BİLGİ olarak raporlanır ve kurulumdan etkilenmez (§C anlık görüntü farkıyla kanıtlanır) |
| A7 | Kart içi sahiplenme bağlantısı | Her işletme kartında `listing_id` var; bağlantılı kartlarda href `listing_id` taşıyor; etiket sayfa diliyle aynı |
| A8 | Ana sayfa konu kartları | 15 `hmtip-topic-*` kartının sırası ve kimlikleri TR=EN |
| A9 | **Anonim başvuru (TR)** | `?listing_id=<gerçek id>` ile: anonimde `claim_language` ALANI YOK (form yerine giriş kapısı), `redirect_to` var ve aynı `listing_id`'yi koruyor |
| A10 | **Anonim başvuru (EN, --claim-en)** | EN başvuru URL'i geçerli `listing_id` taşır (yoksa otomatik eklenir ve raporlanır); anonimde `claim_language` yok, `redirect_to` `listing_id` korur |
| A11 | Sonuç satırı | `RESULT attempted=N passed=N failed=0 not_tested=0` (durma varsa `not_tested>0` ve exit≠0) |
| A12 | G15 nokta kontrolü | Home TR noindex aktif (A4 içinde); 374 G15 testi tekrar edilmez |

**Not (inceleme bulgusu 5):** Anonim yanıtta form render edilmediği için `claim_language` **aranmaz**; aday kodda `form()` 247–251 anonim kullanıcıya giriş bağlantısı döndürür, `claim_language` yalnız oturumlu formdadır (256. satır). Oturumlu doğrulama B6'dır.

## B. Kontrollü tarayıcı testleri (operator oturumuyla; kayıt/e-posta ÜRETMEZ)

Her reddedilen gönderimden ÖNCE ve SONRA, "kayıt/e-posta yok" savı **kesin olarak** şu üç sayaçla doğrulanır ve dökümü alınır:
1. Eklentinin yönetim sayfasındaki başvuru listesi satır sayısı (bekleyenler dahil) — değişmemeli.
2. Yönetici e-posta kutusundaki ilgili bildirim sayısı — değişmemeli.
3. Başvuruda bulunan test hesabının e-posta kutusu — yeni ileti yok.

| # | Adım | Beklenen | Güvenlik gerekçesi (aday kodu) |
|---|---|---|---|
| B1 | Oturum kapalıyken `admin-post.php`'ye boş POST (`action=hmt_claim_submit`) | Giriş sayfasına yönlendirme (`auth_redirect`); kayıt/e-posta yok | `submit()` giriş denetimi en başta; sayaçlar önce/sonra aynı |
| B2 | Oturum açıkken nonce alanı bozulmuş/eksik gönderim | 403 — TR oturumda `Doğrulama başarısız.`, EN oturumda `Verification failed.` | nonce 403'ü kayıt ve `wp_mail`'den önce; sayaçlar aynı |
| B3 | Oturum açıkken **onaylı işletmeye** başvuru (ana sayfadaki doğrulanmış kartlardan biri) | 409 — TR: `İşletme sahipliği zaten doğrulanmış veya incelemede.`, EN: `Business ownership is already verified or under review.` | 409 kilidi kayıt eklemeden ve `wp_mail`'den önce (ofset 969 < 3384); sayaçlar aynı |
| B4 | Oturum açıkken eksik/kısa açıklamalı gönderim | 422 yerelleştirilmiş doğrulama hatası | 422 kayıt öncesi; sayaçlar aynı |
| B5 | `redirect_to` uçtan uca | Kart → başvuru formu → (gerekirse) giriş → geri dönüş aynı dil + aynı `listing_id` | `page_url($id,$lang)` korunur |
| B6 | **Oturumlu formda `claim_language`** (TR 9229 ve EN sayfa) | TR formda gizli alan `claim_language=tr`, EN formda `claim_language=en`; alan adı, doğrulama sırası, nonce değişmemiş | `form()` oturumlu dal (256. satır); anonimde bu alan yoktur (A9/A10) |
| B7 | Günlük sınır 429 canlı tetikleme | **BLOCKED** — 429'a ulaşmak doğrulamayı geçen istekler gerektirir; ilk geçerli istek gerçek kayıt oluşturur. Yalnız kod yolu kanıtı: rate kontrolü 429, kayıt ve `wp_mail`'den önce | Gerçek başvuru oluşturmama kuralı |
| B8 | Kayıt hatası 500 canlı tetikleme | **BLOCKED** — DB yazımını güvenle başarısız kılmak mümkün değil (veritabanına dokunulmaz). Yalnız kod yolu: 500 mesajı kayıt sonrası, `wp_mail`'den önce | Veritabanına müdahale yasağı |
| B9 | EN işletme sahiplenme e-postası (gerçek gönderim) | **BLOCKED** — gerçek e-posta gönderimi yasak; EN/TR konu-gövde seçimi kod incelemesiyle (aday fark raporu) doğrulanır | Gerçek kişilere e-posta yasağı |

B3'teki gönderim **onaylı** bir işletmeye yapılır; yeni `pending` kaydı oluşamaz. B1–B4 ve B6 hiçbir adımda gerçek başvuru, sahiplik veya e-posta üretmez.

## C. Vitrin koruması — dar önce/sonra karşılaştırma (fotoğraf, sıralama, sponsor)

Kurulumdan ÖNCE (snapshot'lar kalıcı bir dizine, web kökü dışına):

```sh
mkdir -p /home/hellomyt/hmt-g16a-kanit/once
for u in "sehirler/zonguldak/" "sehirler/zonguldak/?hmt_konu=restaurants" "en/cities/zonguldak/?hmt_konu=restaurants" "sehirler/zonguldak/?hmt_konu=accommodation" "en/cities/zonguldak/?hmt_konu=accommodation" "sehirler/zonguldak/?hmt_konu=health"; do
  f=$(echo "$u" | tr '/?=&' '____'); curl -s -A "HMT-G16A-kanit/1.0" "https://staging.hellomyturkiye.com/$u" -o "/home/hellomyt/hmt-g16a-kanit/once/$f.html"; sleep 5
done
sha256sum /home/hellomyt/hmt-g16a-kanit/once/*.html
```

Kurulumdan SONRA aynı komutlar `.../sonra/` dizinine; sonra dar fark:

```sh
diff -u /home/hellomyt/hmt-g16a-kanit/once/…html /home/hellomyt/hmt-g16a-kanit/sonra/…html > vitrin-fark.patch
```

**Beklenen:** Fark yalnız sahiplenme işaretlemesini içerir (`hmtfood__claim` bağlantıları, `hmt-claim-verified` işaretleri). Şunlar DEĞİŞMEMELİ:
- fotoğraf URL'leri (`wp-content/uploads/…` ve plugin `…-art/*.webp` aynen), kart sıralaması,
- sponsor/HELLO MY ÖNERİYOR rozetleri ve sınıfları,
- `data-listing-id` sayıları/kümeleri (kurulum yalnız bağlantı metni/hedefini yerelleştirir),
- Tienne ve bordo-krem tasarım işaretleri (`Tienne`, `#A3263A`, `#FFF8F4` yalnız başvuru sayfası CSS'inde).

`staging-verify.sh` A6, aynı pariteyi kart bazında kurulumdan SONRA da bağımsız olarak yeniden doğrular (TR=EN sıra, kimlik, rozet, detay hedefi).

## D. Geri dönüş davranışı (EN sayfa yok/taslak)

1. EN sayfası Taslak iken (eşleştirme olsun ya da olmasın): EN kartlardaki tüm sahiplenme bağlantıları **TR** başvuru URL'ine gider; `listing_id` korunur; uydurma EN URL'i olmaz.
2. `staging-verify.sh` EN kart href'lerini TSV'de raporlar — beklenen: `isletme-sahiplen-basvuru` (TR slug) + `listing_id`.
3. EN sayfa yayımlandıktan sonra: EN bağlantılar EN başvuru URL'ine gider (Polylang kılavuzu §3) ve `--claim-en` ile A10 doğrulanır.

## E. Kanıt saklama

- `staging-verify.sh` çıktıları: `--out` dosyası + benzersiz çalışma dizini (`RUNDIR`: `cards-*.tsv`, `hdr-*.txt`, `body-*.html`, `parity-*.txt`, `redirect-*.txt`). Çalışma dizini yolu raporun başına ve sonuna yazılır; eski `/tmp` kanıtlarıyla karışmaz.
- Tüm çıktılar `staging-verify-results.txt`, `vitrin-fark.patch`, tarayıcı ekran dökümleri ve hash listeleri `/home/hellomyt/hmt-g16a-kanit/` altında saklanır ve depoya aktarılır.
- Kişisel veri (telefon, e-posta, ad) kanıtlara yazılmaz; ekran dökümlerinden maskelenir.
- Kabul sonucu özeti: `attempted / passed / failed / not_tested` + B testleri sonucu (BLOCKED işaretleriyle) + vitrin fark özeti; G16-A kaydına işlenir.
