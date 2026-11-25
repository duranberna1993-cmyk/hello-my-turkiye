# HMT Zonguldak denetim aracı doğrulaması

25 Kasım 2026 · Salt okunur arşiv incelemesi ve yerel sentetik test

**Karar:** Araç, kapsam envanteri ve ölçüm bütünlüğü için kullanılabilir. Tek başına Zonguldak’ın teknik kabulüne veya ağ ve SEO bulgularının siteye atfedilmesine yeterli değil. Arşivdeki tam denetimin sonucu `passed=false`. Canlı siteye ve `/hmt-test/` adresine yeni istek gönderilmedi.

## Dayanak ve kapsam

GitHub devam kaydı, `dev/hmt-site-audit-bartin` dalındaki [0f4b79d](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/0f4b79df7537a3becf7e6e6b3d71c9f85d282ffa) commit’idir. Oradaki 46 adres / 184 kayıt önceki işin envanteridir. Bu rapordaki 44 adres, Tatil Planlayıcı ve Hastaneler kapsam dışı bırakılarak kullanılan farklı koşunun envanteridir. Diğer dalların son kayıtları da kontrol edildi. Kod denetimi, HMT-LOCAL-AUDIT-PILOT-STABLE üzerine HMT-LOCAL-AUDIT-44-GUNCELLEME arşivi uygulanarak yapıldı. Kaynak sürümü paket içinde `1.0.0-rc.1` olarak görünüyor. Koşu verisinde kod SHA’sı yok. Hesapların kaynakla eşleşmesi doğrulandı, koşuyu çalıştıran dosyaların birebir aynı olduğu bağımsız olarak doğrulanamadı.

Rapor, CSV ve ilerleme JSON’u aynı koşu kimliğini taşıyor: `2026-11-25T10-36-17.550Z-46f42485-df33-4d62-9c42-7584dbeb3f20`. JSON zamanı İstanbul saatiyle 14.03.24. Kaynak ZIP’lerde testler ve envanter var. Bu koşuya ait ekran görüntülerinin dosyaları ve sayfa başına `initial-response.html`, `rendered.html`, `browser-evidence.json` bulunamadı. 570 ekran görüntüsü yolu (220 açılış, 350 ekran/tam sayfa) kayıtta mevcut. Görsel kararlar bu nedenle aday düzeyinde tutuldu.

| Gösterge | Yeniden hesaplanan sonuç |
| --- | --- |
| Görünüm | 22 TR + 22 EN = 44 benzersiz kayıt. 43 tamamlandı, 1 başarısız, başlanmamış görünüm yok. |
| Ölçüm | 44 × 4 = 176 plan. 1440, 768 ve 320 px için 44’er, 390 px için 43 kayıt. 175 tamamlanmış viewport, 1 denenmiş fakat başarısız viewport. |
| Bulgu | 176 bilgi + 44 güvenlik özeti + 19 şüpheli + 1 ölçülemedi = 240. 0 `confirmed`. |
| Güvenlik | 296 sayfa-içi benzersiz URL/metot/neden kaydı. 176 script, 88 stylesheet, 32 görsel. Koşu genelinde 29 farklı URL. Aynı kaynak farklı sayfalarda yeniden sayılabiliyor. |
| Ağ/kaynak adayı | 18 `failedRequests` + 0 HTTP kaynak hatası. 14 ECONNRESET, 3 ERR_ABORTED, 1 disposed. |
| CSV | Başlık dışında 953 satır. Sayfa bulguları mevcut her viewport’a tekrar yazılıyor. CSV satırı, ölçüm veya bağımsız bulgu adedi olarak kullanılmamalı. |

## Bulgular ve kök nedenler

| Sınıf | Sonuç |
| --- | --- |
| Kanıtlanmış site hataları | Arşiv, 44 tarayıcı oturumunun her sayfa kaydında 3 geçersiz SVG niteliği mesajı içeriyor. `width` ve `height` için `undefined`, `transform` için `NaN` (132 kayıt). Tarama koşullarında geçersiz nitelik kanıtlandı. Kaynak bileşen ve normal oturumda kullanıcıya etkisi açık. Kayıtlı viewport’larda sayfa geneli taşma veya kaynak HTTP 4xx/5xx kanıtı bulunmadı. |
| Site hatası adayları | **Eğitim TR:** `og:image` ve `twitter:image`, `hmt-zonguldak-egitim-hero-8617741.jpg` adresinden `hmt-zonguldak-education-banner-beun.jpeg` adresine değişmiş. 15 görselden 3 kaynak/ALT çifti farklı. Başlık, H1, canonical, hreflang ve robots farkı yok. EN’de fark yok. Ham istemci ve tarayıcı farklı istek yaptığından JS değişimi, sunucu/cache varyantı ve yükleme zamanlaması henüz ayrıştırılmadı. Diğer beş SEO adayında sadece görsel listesi farklı. |
| Denetim aracı hataları | `browser.ts` guard’ında `route.fetch` veya `route.fulfill` hata verince `catch` mesajı kaydediyor ve route’u sonuçlandırmıyor. Bloklayan script veya ana doküman beklemede kalabilir. Viewport açılışı `try` dışında olduğundan tarayıcı açılış hatası kısmi sayfa kanıtını kaybettirebilir. `createReport` ara raporda hiç denenmemiş görünümü de `failedCount` içine katıyor. `cli.ts`, ham HTTP ve SEO’yu tarayıcı alanlarının üzerine yazıyor, SEO bulgu metnini yeniden oluşturmuyor. İncelenen arşivde metin ile liste arasında ayrışma saptanmadı. |
| Ağ ve bağlantı | **Diş Sağlığı TR:** Ham HTTP 200, 1440/768/320 px tamamlandı, 390 px `page.goto` 45 saniyede zaman aşımına uğradı. Sayfanın dört viewport’a ait birleşik listesinde 13 ECONNRESET var. Bunların tümünü 390 px’e bağlayacak etiket mevcut değil. Diğer reset Etkinlik TR’de. Restoran TR’de 1, Eğitim TR’de 2 ERR_ABORTED var. Zonguldak ana sayfa TR’deki tek “Request context disposed” araç yaşam döngüsü adayıdır. |
| Güvenlik nedeniyle engellenen | Arşivdeki 296 kayıt politika kararı. Kaynak HTTP hatası kategorisine taşınmamalı. Engellenen kaynaklar 30 kırık görsel kaydının bazısını ve render farklarını etkileyebilir. Bu 30 kayıt ayrı listede, 18 sayacına dahil değil. |
| Görsel doğrulama gerektiren | **Mobil:** 175 ölçümde belge genişliği taşması 0. Buna rağmen 9 mobil satırda viewport dışı öğe adayı var. Eğitim TR’de dekoratif `media-shine`, Deniz & Plajlar TR’de tablo, Konaklama TR’de kapak metni, Spor TR’de açılır bilgi öğeleri, Hakkında TR’de H3, ana sayfa EN’de hareketli fotoğraf ve altyazı adayları. Kırpma, yerel yatay kaydırma, animasyon ve gerçek görünür içerik ayrımı için ekran görüntüsü/piksel kontrolü gerekir. |

### En küçük geri alınabilir araç değişiklikleri

1. **Route yaşam döngüsü.** Her aktif route’u bir kez sonuçlandır. `catch` içinde etkin route’u `abort("failed")` ile kapat. Kapanış başlamışsa bu durumu ayrı kaydet. Context kapanmadan kontrollü biçimde bekleyen işlemleri sonlandır. İstekleri URL, viewport ve aşama ile eşleştir. Network sayaçlarında HTTP, reset, iptal, güvenlik ve context kapanışını ayrı göster.
2. **Durum ve kanıt.** Her planlanan viewport için `pending`, `completed` veya `failed` satırı ve hata aşaması tut. Context açılışını da viewport korumasına al. Ham HTTP, tarayıcı HTTP ve viewport durumlarını ayrı alanlarda sakla. Koşu raporuna kod SHA’sı ve Playwright/Chromium sürümlerini ekle.
3. **SEO.** Tarayıcının kendi ilk yanıtını DOM ile karşılaştır; bağımsız ham HTTP’yi ayrı ölçüm olarak ver. Farkları ve bulgu metnini aynı çift üzerinden bir kez üret. OG/Twitter görsel URL’lerini ayrı anahtarlar halinde göster. Böylece yanıt varyantı ile DOM değişimi ayrılabilir.
4. **SVG ve taşma.** Konsolda SVG nitelik hataları için ayrı kategori ekle ve kaynak konumunu kaydet. Belge taşmasını ve viewport dışındaki öğeleri ayrı göster, kırpıcı/yerel kaydırılan üst öğeyi ve dekoratif öğe işaretini adaya ekle. Ekran görüntüleri üzerinden görsel doğrulama kalsın.

## Yerel testleri çalıştırma

Aşağıdaki testler, mevcut aracı import eder. Sentetik taşıma 127.0.0.1’e gider. Navigasyon URL kuralları üretim kodunda değerlendirilir. Chromium dış ağ erişimi için kapalı bir loopback proxy kullanır. CLI’nin kabul fonksiyonu, giriş noktası çağrısı çıkarılan geçici bir kopyadan yüklenir. Test, üretim dosyalarına yama uygulamaz.

```sh
# STABLE paketini açın, üzerine 44-GUNCELLEME içeriğini çıkartın.
npm install --ignore-scripts
npm run typecheck
node --import tsx --test src/*.test.ts
./node_modules/.bin/tsc --noEmit false --outDir dist
cp /path/to/offline-validation.test.mjs dist/
node --test dist/offline-validation.test.mjs
# Chromium standart konum dışında ise HMT_CHROMIUM ile yürütülebilir dosyayı belirtin.
python3 report-reconciliation.test.py /path/to/archived-report
```

## Test sonuçları ve kanıtları

**Son çalıştırma:** Typecheck geçti. Mevcut testler 28/28, yeni Node test grupları 3/3, Python rapor çapraz kontrolü geçti. Yeni gruplarda atlanan test yok. Chromium grubu 43,4 saniye sürdü.

Node 24.22.3, TypeScript 5.9.3, Playwright 1.65.1, Chromium 158.0.8127.0. Tarayıcı, sistemdeki Chromium sarmalayıcısının çalıştırılabilir dosyası eksik olduğu için yerelde sağlanan Chromium ile çalıştırıldı. TypeScript üretim komutuyla derlendi ve Playwright testi derlenmiş dosyaları yükledi. Birim testleri için Node’un `--import tsx` yolu kullanıldı.

| Test | Kanıt |
| --- | --- |
| Arşiv sayacı | Python çapraz kontrolü, 3 rapor biçimini aynı kimlik ve viewport kümesine bağladı. 44 görünüm, 175 kayıt ve 953 CSV veri satırı. |
| URL ve kapsam | 44 izinli envanter adresi geçti. Canlı kök, Bartın, Hastaneler, Tatil Planlayıcı, HTTP, dış origin ve izin verilmeyen kaynak türü reddedildi. Mevcut 28 test, diğer URL, envanter, SEO ve kabul örneklerini de geçti. |
| Ham HTTP yönlendirme | Aynı görünümde son eğik çizgi yönlendirmesi tek adımda 200 döndü. Kapsam dışı hedefte 1 loopback isteği oluştu, ikinci istek çıkmadı. |
| Ham HTTP zaman aşımı ve reset | Kod 30.000 ms sinyal istedi. Fixture süresi 200 ms’ye indirildi ve `TimeoutError` oluştu. Soket sunucu tarafında kapatıldığında fetch taşıma hatası döndürdü. |
| Playwright yönlendirme ve reset | `maxRedirects: 0` doğrulandı. Dış hedef ve aynı kapsamlı statik hedef engellendi. Aynı kapsamlı hedef loopback’e ulaşmadı. Ayrı script soket reseti kayda girdi ve açık kalan route navigasyon zaman aşımına yol açtı. |
| ERR_ABORTED | Chromium, sentetik iptal edilen görsel için `ERR_ABORTED` kaydetti. Dört viewport tamamlandığı için sayfa teknik olarak `completed` kaldı. |
| Disposed ve zaman aşımı | Kapatılmış Playwright istek context’inin hata mesajı test adaptöründe arşivdeki biçime eşlendi. 390 px ana isteği açık kaldı ve navigation timeout oldu. Test 45.000 ms varsayılanını doğrulayıp beklemeyi 2.500 ms’ye kısalttı. HTTP 200 kalan sayfa için sadece 1440/768/320 satırları yazıldı. |
| SVG | Yerel Chromium genişlik/yükseklik `undefined` ve dönüşüm `NaN` mesajlarını üretti. Araç üç mesajı konsolda sakladı, SVG’ye özel bulgu üretmedi. |
| Gerçek/dekoratif taşma | 390 px’de kırpılmış motif aday listesine girdi, belge 390 px kaldı. 320 px’de gerçek içerik belgeyi 430 px’e genişletti ve taşma işaretlendi. Üretilen 390 px PNG başlığı doğrulandı. |
| İlk HTML ve DOM | Aynı tarayıcı yanıtında başlık `İlk`, DOM’da `Render` oldu. Yalnız `title` farkı döndü. Aynı HTML karşılaştırmasında fark yok. |
| Kabul durumu | Asıl CLI fonksiyonu dört genişliğin tamamını kabul etti. Başarısız viewport, hiç denenmemiş sayfa ve tekrarlı genişliği reddetti. Denenmemiş sayfa ara raporda bir başarısız olarak sayıldı. |

## Teknik kabul için açık işler

- Diş Sağlığı TR’nin 390 px kanıtı eksik. Arşivdeki 570 PNG referansının dosyaları, aynı tarayıcı yanıtından ham HTML/DOM çiftleri, istek aşaması ve viewport’a göre kaynak kayıtları alınmalı.
- Normal ve kısıtlı bağımlılıklarla görsel karşılaştırma, SVG kaynak satırı, Eğitim TR sosyal paylaşım görseli, mobil adaylar ve yüklenemeyen görseller ayrıca kontrol edilmeli. Tienne, bordo-krem, motif, ilk kare ve animasyon kabulü piksel kanıtına bağlı. Açılış kareleri mevcut araçta DOMContentLoaded sonrasında başlıyor. Standart CLS/INP ölçülmüyor, LCP yaklaşık.
- Sıradaki görev, önce yalnız denetim aracında route sonuçlandırma, yaşam döngüsü ve durum alanlarını düzeltip çevrimdışı regresyonu çalıştırmak. Ardından arşiv kanıtlarıyla Diş Sağlığı TR, SVG, Eğitim ve mobil adayları yeniden değerlendirmek. Gerekli kanıt arşivden çıkmazsa, ayrıca yetkilendirilecek hedefli Zonguldak kabul koşusunda önce eksik 390 px’i, ardından 44 × 4 matrisi tamamlamak.

## Arşiv bütünlüğü

| Dosya | SHA-256 |
| --- | --- |
| HMT-LOCAL-AUDIT-PILOT-STABLE.zip | `80efd5d1ffa5c7722a6002f6d552220f22b72af615cac17f3a1d8cdb670f8821` |
| HMT-LOCAL-AUDIT-44-GUNCELLEME.zip | `affc37326470a7ceafb3dd93fe288bbf23a0a866b8a9302a8d0673d054b02f0f` |
| progress.json | `944ef6eb2efc01ad5c4e9d2a7b4fe126acf764b52daab1cc843d6808bb820dfb` |
| report.html | `a22d70ee1382c9eb1864ade7b6c81b97c5a88e99c6b50d9e504f7d2f2ddcf6df` |
| report.csv | `e730a46289ff5c86a53ca8fb7c1b545f3409239f55c6598559287edb4af9b17f` |
