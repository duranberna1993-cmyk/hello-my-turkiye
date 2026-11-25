# Zonguldak Diş Sağlığı TR / 390 px — saha sonucu

25 Kasım 2026, Türkiye saatiyle 15.42. Saha çalışması yalnız onaylanan Diş Sağlığı TR adresinde yürütüldü. `npm run target -- zonguldak-dentistry-tr 390 --authorize-staging`. Araç 1.0.0-rc.2, Git `87e6322f4b5ed5ea98c81ce3f65eda5b22ac1fd0`, Chromium 158.0.8127.0. Her koşu bir görünüm ve bir viewport planladı.

**Sonuç başarısız.** Her iki bağımsız HTTP isteği 200 döndü ve ilk HTML alındı. Tarayıcı 390 px ölçümü iki denemede de navigasyon aşamasında durdu.

| Deneme | Bağımsız HTTP | Tarayıcı / 390 px | Kayıt |
| --- | --- | --- | --- |
| rc.1 arşivi | 200 | 45 saniye `page.goto` zaman aşımı | Sayfanın viewport’lara ayrılmamış listesinde 13 ECONNRESET vardı. |
| rc.2 ilk deneme | 200 | Chromium taşımasında DNS çözümleme hatası `EAI_AGAIN`. Ana istek `net::ERR_FAILED` ile sonlandı. | rc.2 DNS hatasını araç sayacına yazdı. Ham hata, bağlantı katmanında DNS çözümlemesine işaret ediyor. |
| rc.2 ikinci deneme | 200 | Çalışma ortamının mevcut HTTPS proxy’si tarayıcı başlatma ayarına eklendi. Tarayıcı rotası HTTP 503 döndürdü. | Bir HTTP hata kaydı, sıfır güvenlik engeli, bağlantı, araç, context kapanışı ve iptal. 503’ün proxy’den mi yoksa kaynak sunucudan mı geldiği kayıttan kesinleşmedi. |

45 saniyelik zaman aşımı tekrarlanmadı. Navigasyon iki farklı nedenle daha erken sonlandı. Bu, normal saha ölçümünde önceki zaman aşımının tamamen giderildiğini göstermiyor. İkinci çalıştırmada proxy ayarı yalnız çalışma ortamında uygulandı, rc.2 kaynakları ve kapsam kuralları değişmedi. Bu iki denemeden sonra yeni istek yapılmadı.

## Bağımsız HTTP 200 kanıtı

- Title: **Zonguldak Diş Sağlığı Rehberi | Klinikler ve Kamu Diş Merkezleri**. Tek H1: **Zonguldak**. Açıklama etiketi mevcut.
- Canonical, ölçülen Diş Sağlığı TR adresiyle eşleşiyor. Hreflang içinde TR ve EN Diş Sağlığı adresleri var. EN bağlantısı ziyaret edilmedi. Robots değeri `nofollow, noindex`.
- Open Graph başlık, adres ve kapak görseli mevcut. Twitter kartı ve başlığı ikişer değer içeriyor. Twitter görseli ve Open Graph görseli aynı. Bu gözlem yalnız bağımsız ilk HTML’den.
- HTML, 7 görsel kaynak kaydı içeriyor. Yüklenme ve görünürlük doğrulanamadı.

## Eksik tarayıcı kanıtları

Tarayıcı başarılı ana doküman yanıtını alamadığından tarayıcı ilk HTML’si, render DOM, SEO karşılaştırması, ilk yükleme kareleri ve PNG oluşmadı. JSON’da sıfır bozuk PNG, kontrol edilecek PNG bulunmadığını ifade ediyor. SVG kaynak dosyası, Tienne Bold/Regular glif kullanımı, bordo-krem renklerin gerçek görünümü, motif uyumu, mobil taşma ve eski tasarım parlaması ölçülemedi.

Eklerde her iki denemenin HTML/JSON/CSV raporu, bağımsız ilk HTML/SEO ve tarayıcı hata kaydı var. İlk HTML’nin paylaşım kopyalarında WordPress istek doğrulama değerleri maskelendi. İlk HTML dosyalarını çevrimdışı inceleyin, çünkü arşivdeki HTML dış kaynak referansları içerebilir. WordPress kodu, veri, eklenti ve tasarım değiştirilmedi. Tam tarama başlatılmadı.

Kanıt ZIP SHA-256: `df5f69131545a40a274def70a4e12d359b64a4be69852a693f49f4c58a5efb94`
