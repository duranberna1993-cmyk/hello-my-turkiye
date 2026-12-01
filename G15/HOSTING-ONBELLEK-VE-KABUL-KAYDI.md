# G15 — Hosting önbellek yönetimi ve V7 gerçek kabul kaydı (1 Aralık 2026)

**DURUM: G15 KAPANDI — V7 gerçek HTTP kabulü başarılı (374/374 PASS, 0 FAIL, 0 NOT_TESTED; 46/46 mükerrer etiket taraması temiz). Kullanıcı onayı: 1 Aralık 2026.**

## 1. Güzel Hosting merkezi önbellek yöntemi (hosting destek cevabı)

- Önbelleğe alma: yanıt başlığı `X-LiteSpeed-Cache-Control: public, max-age=SANIYE`
- URL bazlı geçersiz kılma: yanıt başlığı `X-LiteSpeed-Purge: /ilgili-sayfa/`
- Birden fazla adres virgülle ayrılabilir.
- **Uygulama öncesi doğrulanacak:** GWS edge katmanının bu başlıkları uygulayıp uygulamadığı ve sorgu parametreli URL varyantlarının (`?hmt_konu=…`) purge kapsamı. 2026-12-01 teşhisi, önbellek anahtarının tam URL olduğunu ve sorgu varyantlarının ayrı girdi olarak saklandığını kanıtladı.
- 81 il merkezi mimarisi için hedef: şehir içeriği/kapak/SEO değişiminde ilgili şehrin TR/EN ana sayfa ve konu rotaları merkezi olarak purge edilmeli; kapsam prefix/wildcard olmalı. Kullanıcı talimatı gereği şimdilik yeni önbellek yönetim kodu geliştirilmiyor.

## 2. Katman topolojisi (kanıtlı)

- `staging.hellomyturkiye.com` ve `hellomyturkiye.com` aynı IP'de: 46.45.136.67 (Güzel Hosting, ns1/ns2.guzelhosting.com). Ayrım vhost bazlı.
- İki önbellek katmanı: `Server: gws` edge (`X-Gws-Cache`) + LiteSpeed (`X-LiteSpeed-Cache`). İkisi de tam URL anahtarlı saklama yapıyor.
- LiteSpeed Cache WP eklentisi yok; önbellek sunucu düzeyinde.
- ETag biçimi: hex Unix zaman damgası + boyut. Örnek: `W/"6b0e8af6-12906"` → 2026-12-01T08:53:10Z.

## 3. V7 kurulu durum

- Commit: `44bafa6d84adce24de15df9a2f1e6e1dd79b0fd2` (dev/hmt-g15-copilot). Beş dosyanın SHA-256 AFTER değerleri sunucuda doğrulandı.
- Geri dönüş yedeği: `/home/hellomyt/hmt-g15-backups/hmt-g15-v7-preflight.NdyXCJ0r`.
- Kök neden kanıtı (1 Aralık teşhisi): normal URL yanıtları kurulum öncesi HTML ile bayt bayt eşitti; cache-bust ile taze üretim V7'nin tüm kapak/SEO hedeflerini karşılıyordu. Kod sorunu yok; sorun bayat tam sayfa önbellekti.

## 4. Doğru V7 taban çizgileri (taze üretim SHA-256)

| Sayfa | SHA-256 |
|---|---|
| Zonguldak TR ana sayfa | `13b9eb067822f17230e1cf3c0117e6a1a25cf30bcf4b21a024090df3e885ebd3` |
| Restoranlar TR | `87ab17552ccea8e7121476d681cf3466f70619950dc7dcea7ff03428365925ef` |
| Restoranlar EN | `b953e9c5be8fc668066ac38c441b57730e3db2a5b43414edb6bc2872b23c2e70` |

## 5. Hosting kalıcı çözümü (ikinci inceleme, 1 Aralık 2026)

- Güzel Hosting ikinci incelemesinde gerçek nedeni doğruladı: **ilk önbellek kuralı yalnızca kök isteklerini kapsıyordu.** WordPress yönlendirmeleri nedeniyle alt yollar ve sorgu parametreli adresler (`?hmt_konu=…`) kapsam dışında kalıyordu.
- Hosting, staging `.htaccess` yapılandırmasında tam sayfa önbelleğinden sunumu **tamamen devre dışı bıraktı** ve mevcut önbellek kayıtlarını temizledi. Canlı siteye müdahale edilmedi.
- Bu, önceki gözlemleri açıklar: ilk "temizlendi" cevabından sonra normal URL'lerin eski girdi döndürmeye devam etmesi (kural kök kapsamındaydı); sonraki doğrulamada ETag/önbellek başlıklarının kaybolması ve doğru V7 HTML'in gelmesi.
- **Korunması gereken yapılandırma:** staging `.htaccess` içindeki hosting tarafından uygulanan tam sayfa önbellek devre dışı bırakma kuralı gelecekteki tüm dağıtımlarda korunmalıdır; paket kurulum/rollback betikleri `.htaccess` dosyasına dokunmaz (V7 paketi yalnız 5 PHP dosyası değiştirir). Kuralın birebir metni salt okunur inceleme ile bu kayda eklenecektir (bkz. §7).
- Kullanıcı talimatı: `.htaccess` değiştirilmeyecek.

## 6. Kabul doğrulama zaman çizelgesi (1 Aralık 2026)

**Aşama 1 — ilk hosting cevabı sonrası (başarısız):** Normal URL doğrulamasında (cache-bust YOK, 5 sn aralık) üç sayfa da ESKİ girdileri döndürdü — eski ETag'ler (`6b0e8af6`/`6b0e8ed0`/`6b0e8f6e`), `X-Gws-Cache: hit`, `X-LiteSpeed-Cache: hit`, kartlar webp, hreflang konusuz. ~60 sn sonraki tek tekrar denemesinde de değişmedi; SHA-256'lar kurulum öncesi anlık görüntülerle bayt eşitti (`81cd5d61…`/`c07c9c06…`/`3acb4cb2…`). Ön koşul sağlanmadığı için 374 o aşamada çalıştırılmadı. Kanıt: `/tmp/g15acc-{home-tr,restaurants-tr,restaurants-en}.html` + `.headers.txt`. Sonradan anlaşıldı: ilk kural yalnız kök isteklerini kapsıyordu (§5).

**Aşama 2 — kalıcı çözüm sonrası (başarılı):** Üç hedef sayfa normal URL ile yeniden doğrulandı (cache-bust YOK). ETag ve tüm önbellek başlıkları kayboldu; IPv4 ve IPv6 üzerinden ayrı ayrı test edildi, ikisi de doğru V7 HTML'i verdi. İçerik kanıtları:
- Ana sayfa TR: 5 onaylı kart kimliğinin beşi de `/wp-content/uploads/2026/11/…` (restoran JPG, konaklama PNG, ulaşım/alışveriş/sağlık JPG); canonical tek ve konusuz (doğru); hreflang tr/en tekil; noindex aktif.
- Restoranlar TR/EN: canonical ve hreflang tr/en `?hmt_konu=restaurants` koruyor; hero her iki dilde onaylı `hmt-zonguldak-temsili-turk-mutfagi-karisik-izgara-pexels-1536x1024.jpg`; noindex aktif; mükerrer etiket yok.
- Bayt farkı analizi: taze HTML ile doğru baz çizgi arasındaki tek farklar (a) `?ver=`/`?rand=` zaman damgalı varlık sürümleri, (b) önbellek devre dışı olduğundan artık üretilmeyen `<!-- Page cached by LiteSpeed Cache 7.9.4 … -->` yorumu, (c) ThinkRank'in baz çizgideki mükerrer description bloğu (TR restoranlarda 2 description meta vardı; güncel sayfada tek ve doğru description; EN restoran baz çizgideki yanlış genel TR description yerine güncel sayfada doğru EN konu description'ı var). V7 hedeflerinin tamamı içerik düzeyinde doğrulandı.
- Kanıt: `/tmp/g15acc2-{home-tr,restaurants-tr,restaurants-en}.html` + `.headers.txt`, `/tmp/g15v4-home.html`, `/tmp/g15v6-home.html`.

**Aşama 3 — 374 kabul kontrolü (BAŞARILI):** Kurulu V7 paketindeki `staging-verify.sh` ile 46 URL, 5 sn aralık, cache-bust yok. Sonuç: **`RESULT checks=374 required=374 passed=374 failed=0 not_tested=0 skipped=0 requests=46` — STAGING READ-ONLY VERIFY OK.** Günlük: `/tmp/g15v7-acceptance-374.txt` (374 PASS satırı, 0 FAIL, 0 NOT_TESTED; başlangıç 2026-12-01T11:56:53Z). Üç hedef sayfa son doğrulaması (normal URL): üçü de HTTP 200, noindex aktif, canonical/hreflang tekil ve doğru, onaylı kapaklar doğru, önbellek başlığı yok.

**Aşama 4 — 46 URL mükerrer etiket taraması (BAŞARILI):** 46/46 sayfa HTTP 200; her sayfada **tam 1 canonical, tam 1 hreflang tr, tam 1 hreflang en** — mükerrer canonical/hreflang YOK. Kanıt: `/tmp/g15-dup-scan-results.json`. Bilgi notu (kabul kapsamı dışı): 3 EN sayfada (`accommodation en`, `beaches en`, `shopping en`) 2 description meta bulunuyor (ThinkRank + başka üretici); bu, V7 değişikliği değildir ve ileride merkezi SEO çalışmasında ele alınabilir.

**NİHAİ KABUL: G15 V7 GERÇEK HTTP KABULÜ BAŞARILI — 374/374 PASS, 0 FAIL, 0 NOT_TESTED, 46 istek; mükerrer etiket taraması 46/46 temiz.**

## 7. Staging .htaccess koruma kuralı (salt okunur inceleme)

- HTTP üzerinden doğrudan okuma denendi: `GET https://staging.hellomyturkiye.com/.htaccess` → **403** (sunucu dotfile koruması aktif, beklenen davranış). Dosya içeriği buradan okunamıyor.
- Salt okunur inceleme için cPanel Terminal komutu (değişiklik YAPMAZ):
  ```sh
  cat /home/hellomyt/public_html/hmt-test/.htaccess
  ```
- **Operator incelemesi tamamlandı (1 Aralık 2026, cPanel Terminal salt okunur):** dosya SHA-256 `53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e`; hosting koruması **134–141. satırlarda**, kurallar arasında `CacheLookup off` ve `Cache-Control: no-cache` mevcut.
- **Hosting'in uyguladığı kesin koruma kuralı (operator birebir iletimi, 1 Aralık 2026) — gelecekteki tüm dağıtımlarda korunacak birebir metin:**
  ```apache
  # BEGIN STAGING NO-CACHE (destek)
  <IfModule LiteSpeed>
  CacheLookup off
  RewriteEngine On
  RewriteCond %{HTTP_HOST} =staging.hellomyturkiye.com
  RewriteRule .* - [E=Cache-Control:no-cache]
  </IfModule>
  # END STAGING NO-CACHE
  ```
- Gelecek dağıtım öncesi bütünlük denetimi (salt okunur): `sha256sum /home/hellomyt/public_html/hmt-test/.htaccess` çıktısı yukarıdaki hash ile eşleşmeli; eşleşmezse `.htaccess` değişmiştir, kabul testine geçilmeden kullanıcıya bildirilir.
- **Dağıtım kuralı:** V7 ve gelecekteki paketlerin kurulum/rollback betikleri yalnız listelenen PHP dosyalarına dokunur; `.htaccess` hiçbir paketin dosya listesinde değildir ve değiştirilmemelidir. Hosting'in bu kuralı staging'de kalıcıdır; canlı `.htaccess` dosyasına dokunulmamıştır.

## 8. Geçerli kullanıcı yasakları

Cache dosyası silme (grep/rm yöntemi reddedildi), genel önbellek temizliği, yeni eklenti kurulumu, geçici prob yükleme, V7 kod değişikliği, V8 paketi, 374'ün sebepsiz tekrarı, canlı siteye müdahale, `.htaccess` değişikliği, G16-A'ya kendiliğinden geçiş.

## 9. Geri dönüş yedeklerinin konumları

- **Yedek kökü:** `/home/hellomyt/hmt-g15-backups` (web kökü `public_html` tamamen dışında).
- **V7 kurulum öncesi yedeği (sunucuda):** `/home/hellomyt/hmt-g15-backups/hmt-g15-v7-preflight.NdyXCJ0r` — V7 kurulumunun preflight aşamasında alınmış, kurulu V5 durumunun 5 dosyalık yedeği.
- **V5 kurulum yedeği (sunucuda, operator doğrulaması 1 Aralık 2026):** `/home/hellomyt/hmt-g15-backups/hmt-g15-preflight.yPy95Uox`
- **Depo içi kalıcı geri dönüş kaynakları:** `archives/HMT-G15-V5-FULL-DIFF-20261201/files/rollback/` + SHA256 manifestleri (kurulu V5 = V7 BEFORE) ve `archives/HMT-G15-V7-INCREMENTAL-20261201/files/rollback/` + `rollback.sh`. Sunucu yedeği kaybolursa bile paket rollback ağacıyla V5 durumuna dönülebilir.

## 10. G17 açık maddesi — mükerrer meta description

- 46 URL taramasında 3 EN sayfasında **2 adet `<meta name="description">`** bulundu: `accommodation en`, `beaches en`, `shopping en` (ThinkRank bloğu + başka bir üretici). Kanıt: `history/g15-v7-kabul-20261201/acceptance/g15-dup-scan-results.json`.
- Bu bir V7 değişikliği değildir; kabul kapsamı (canonical/hreflang tekilliği) dışındadır ve 374 kabulünü etkilemez.
- **G17 kapsamında incelenecek açık madde:** description üreticilerinin önceliği merkezileştirilmeli, sayfa başına tek description garantilenmeli; TR/EN paritesi korunmalı.

## 11. Proje kuralı — staging .htaccess korunması

- **KURAL (kalıcı):** Güzel Hosting'in staging `.htaccess` içinde uyguladığı tam sayfa önbellek devre dışı bırakma yapılandırması **gelecekteki bütün dağıtımlarda korunacaktır.** Hiçbir paket, betik veya görev bu dosyayı değiştirmeyecek; kurulum/rollback dosya listelerine `.htaccess` eklenmeyecek. Dağıtım öncesi kontrol: staging yanıtlarında `ETag`/`X-Gws-Cache`/`X-LiteSpeed-Cache`/`X-Cache` başlıkları bulunmamalıdır; bulunuyorsa kabul testine geçilmez, hosting'e bildirilir.
- Canlı `.htaccess` dosyasına da dokunulmaz; canlı önbellek yapılandırması hosting yönetimidir.

## 12. 81 il mimarisi için merkezi önbellek yönetimi bilgisi

- **Canlı site önbelleği aktiftir** (1 Aralık HEAD kanıtı: `hellomyturkiye.com` → `X-Gws-Cache: hit`, `X-LiteSpeed-Cache: hit`, `Server: gws`). Canlı ve staging aynı IP/vhost altyapısını paylaşır; önbellek anahtarı host + tam URL'dir.
- Hosting'in açıkladığı yönetim başlıkları (staging'de doğrulandı, canlıda uygulama öncesi ayrıca doğrulanmalı):
  - Önbelleğe alma: `X-LiteSpeed-Cache-Control: public, max-age=SANIYE`
  - URL bazlı geçersiz kılma: `X-LiteSpeed-Purge: /ilgili-sayfa/` (virgülle çoklu adres)
- **Doğrulanmadan canlıda kullanılmayacak noktalar:** GWS edge katmanının bu başlıkları uygulayıp uygulamadığı; sorgu parametreli varyantların (`?hmt_konu=…`) purge kapsamı; canlı TTL değerleri.
- **81 il hedef mimarisi:** şehir içeriği/kapak/SEO değişimi `hmt-central-core` içinde tek olay noktasından tetiklenir; o şehrin TR/EN ana sayfa + 15 ana konu + 7 sağlık alt konusu rotaları prefix/wildcard kapsamıyla purge edilir. Canlıda purge, merkezi staging kapısından bağımsız ayrı bir canlı anahtarıyla ve yalnız ilgili şehir rotalarıyla sınırlı olmalıdır. Şimdilik yeni önbellek yönetim kodu geliştirilmiyor (kullanıcı talimatı).
- Staging dersleri: kök-kapsamlı önbellek kuralları WordPress alt yollarını/sorgu varyantlarını kapsamaz; tam sayfa önbellek test ortamında kalıcı devre dışı bırakılmalıdır.

## 13. Kalıcı kanıt dizini (depoda)

`history/g15-v7-kabul-20261201/` — 48 dosya, `SHA256SUMS.txt` manifesti:
- `acceptance/` — 374 kontrol günlüğü (`g15v7-acceptance-374.txt`, 374 PASS/0 FAIL) ve 46 URL mükerrer etiket taraması (`g15-dup-scan-results.json`, 46/46 temiz).
- `targets-final/` — kalıcı çözüm sonrası üç hedef sayfanın normal URL HTML + başlıkları (doğru V7 içeriği, önbellek başlığı yok).
- `targets-stale-phase/` — ilk hosting cevabı sonrası bayat HTML kanıtları (eski ETag'ler).
- `diagnosis/` — kök neden teşhisi: normal vs cache-bust HTML + başlıkları, IPv4/IPv6 karşılaştırması.
- `preinstall-snapshots/` — V7 kurulumu öncesi 14 sayfa anlık görüntüsü (bayt eşitliği kanıtının referansları).
- `scripts/` — teşhis ve doğrulama betikleri (salt okunur GET, 5 sn aralık).

## 14. G16-A orijinal kaynak doğrulaması (operator, 1 Aralık 2026)

- Orijinal sahiplenme eklentisi (salt okunur cPanel doğrulaması): `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php` — SHA-256 `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`; G16-A builder sözleşmesiyle birebir eşleşti.
- G16-A aday üretimi ve kabulü ayrı dalda (`dev/hmt-g16a-claim-en`) yürütülür; G15 kapsamı ve G15 testleri etkilenmez, tekrar edilmez.