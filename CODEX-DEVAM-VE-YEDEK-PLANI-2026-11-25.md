# Hello My Türkiye — Codex devam ve yedek planı
**Hazırlanma:** 25 Kasım 2026  
**Kaynak:** Doğrulanmış Codex devri [7409ad3](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/7409ad39dcca261714a69f8ced8c4ee698618441) ve [HMT-DEVAM-RAPORU.md](HMT-DEVAM-RAPORU.md)  
**Çalışma dalı:** `dev/hmt-site-audit-bartin`  
**Kapsam:** Yalnız `https://hellomyturkiye.com/hmt-test/`. Canlı WordPress'e dağıtım yok.

> Bu dosya **Codex devam planının yedeğidir**, **WordPress dosyaları ve veritabanının tam yedeği değildir**. Tam sunucu/veritabanı yedeğinin doğrulandığına ilişkin kanıt yok; canlı ortama geçmeden önce ayrıca eksiksiz yedek ve geri yükleme testi gerekir.

## 1. Son doğrulanmış durum
- HMT Merkezî Kayıt **0.4.17**, `/hmt-test` üzerinde etkin olduğu Codex tarafından doğrulandı.
- **46 ayrı Zonguldak TR/EN adresi** için dört ekran genişliğinde (1440, 768, 390, 320 px) toplam **184 Chromium yerleşim kaydı** mevcut.
- **23 dil çifti** incelendi. İngilizceye **21 kapak, 4 bölüm görseli, 37 işletme kartı ve 21 sosyal paylaşım görseli** Türkçe onaylı karşılıkları doğrulanarak eşleştirildi. İngilizce tarafında **92 son ölçüm** raporlandı.
- **7 bağlantı** düzeltildi: TR Spor, TR Hakkında ve EN ana sayfadaki beş hizmet kartı.
- TR Tatil Planlayıcı'nın **1 ve 30 günlük** akışları dört genişlikte kontrol edildi. Planlayıcının kodu, verisi, tasarımı değiştirilmedi.
- Teknik Denetim'e 46 sayfalık tablo ve medya eşleştirmeleri eklendi; PHP testinde **mevcut 62 kayıtla birlikte** görüntülendi. Gerçek yetkili WP yönetici tarayıcı görünümü henüz onaylanmadı.
- Son işlevsel kod commit'i **23286f5**; son rapor/yedek commit'i **7409ad3**.
- Kayıtlar: `HMT-DEVAM-RAPORU.md`, `reference/zonguldak-tr-en-gorsel-denetimi.md`; ham kanıtlar Codex çalışma alanında `/workspace/hmt-calisma/zonguldak-qa/`. Ham ZIP/JSON dosyalarının GitHub'a yüklendiği **doğrulanmadı**. Çalışma ortamı kaybolmadan bunlar ayrıca güvenli bir yere kopyalanmalı.

## 2. Sıradaki Codex oturumu — kesin işlem sırası

### P1-A — Teknik Denetim yönetici ekranı (önce salt okunur)
1. Başlangıç noktası: bu dalın son güncel hâli, devir raporu ve `hmt-central-registry/includes/class-hmt-registry-audit.php`.
2. `HMT_Registry_Audit::render()` ve medya tablosu için `render_zonguldak_images()` çıktısını **yetkili /hmt-test WordPress oturumunda** aç: `/hmt-test/wp-admin/tools.php?page=hmt-central-registry#hmt-audit`.
3. **Eski 62 kayıt, yeni 46 adreslik ayrı tablo ve medya tablosunun üçünün de** kaybolmadan mevcut olduğunu doğrula. Ekran görüntüsü/test kanıtı al, rapora işle.
4. **İçe aktarma düğmesine basma**, eski teknik denetim anlık görüntüsünü üzerine yazma. Giriş sorunu varsa kullanıcıdan parolayı sohbet içinde isteme; yönetici görünümü doğrulanamadı olarak açık kaydet.

### P1-B — Directorist CSS 503
1. Önceki sürüm sorgulu CSS isteğini ve önceki 34 varlık hatasını mümkün olduğunca aynı koşullarda yeniden ölç.
2. Ağ/zaman damgası, yanıt kodu, yeniden deneme, CDN önbelleği ve sunucu loglarıyla nedeni ayırt et.
3. Kök neden kanıtlanmadıysa **çözüldü** deme. Gereksiz önbellek silme veya canlı değişiklik yapma.
4. Düzeltme uygulanacaksa yalnız testte, kapsamı dar, geri alınabilir olsun; tekrar test et.

### P2 — Tasarım/font/ilk HTML ve SEO
1. Tienne font kaynaklarındaki `ğ/Ğ/İ` eksikliği, farklı CSS font aileleri (özellikle TR Ekonomi, Belediyecilik, Spor): `class-hmt-registry-design.php` / `HMT_Registry_Design::register()`. Görünür marka tipografisini bozmadan çöz; lisanslı fontu değiştirme/uydurma.
2. TR Zonguldak ana sayfada ilk HTML **#9658**, JavaScript sonrası görünür kapak **#9812**; Eğitim'de **#9702**, Etkinlikler'de **#9439** referansları. Gerçek görüntüyü koru, görselin sonradan değişme nedenini kanıtla; ilk HTML'de doğru içeriği sunmayı tercih et.
3. **Eksik/görünmez H1**, çift Open Graph/Twitter, kalan meta description ve Schema sahipliği; Rank Math/ThinkRank çakışmaları. İlgili kaynak `class-hmt-topic-seo.php` ve `HMT_Registry_Topic_SEO::register_staging_topic_output()`. Canonical/hreflang ve TR/EN konulu URL'leri regresyonla koru.
4. EN çerez paneli Türkçe; doğru dilde ve çalışır hâlde olduğunu doğrula.
5. EN Tatil Planlayıcı'da 1–30 gün formu gözükmüyor: **yalnız sebebini incele ve raporla**. Korunan planlayıcının kodunu/verisini/tasarımını kullanıcı onayı olmadan değiştirme.
6. Lighthouse/Core Web Vitals, harita/telefon/sahiplenme/form/dış paylaşım uçtan uca testleri henüz açık; kapsam ve kanıtla sıraya al.

### P3 — Eksik görseller
1. `hmt-central-registry/includes/class-hmt-zonguldak-en-images.php`, `HMT_Registry_Zonguldak_En_Images::apply()` ve `replace_social_image()`, `hmt-central-registry/data/zonguldak-en-images.json` ile devam et.
2. Bazı EN sayfalarda TR'ye karşılık gelen ayrı bölüm görsel yuvaları eksik; doğrulanmamış işletme fotoğraflarını başka işletmeye bağlama.
3. Gezilecek Yerler ve Tatil Planlayıcı'daki genel OG görseli iki dilde de hâlâ mevcut. Bunları ancak doğru, onaylı referans doğrulandığında ele al.
4. Yeni bölümler için onaylı Türkçe tasarımı kendiliğinden yeniden tasarlama.

## 3. Dokunulmayacak alanlar
- **Canlı WordPress** ve 81 ile toplu dağıtım: kesinlikle değişiklik yok.
- **Zonguldak'ın onaylı Türkçe tasarım, motif, Tienne, bordo #A3263A / krem #FFF8F4, fotoğraf ve içerik yapısı** korunacak; sadece kanıtlı teknik hatanın dar düzeltmesi.
- **Tatil Planlayıcı**: mevcut kod, veri, tasarım ve davranış korunacak. Regresyon testi yapılabilir.
- **Bartın pilotu**, diğer iller, şehir envanteri ve TR/EN Polylang eşleştirmeleri kapsam dışı; kazara değişiklik yapılmayacak.
- Test edilmemiş hiçbir adım **tamamlandı** olarak raporlanmayacak.

## 4. Her değişiklik sonrası kabul ve raporlama
- İlk HTML, son DOM ve gerçek Chromium ekranını ayrı değerlendir; 1440/768/390/320 px'de kontrol et.
- Yatay taşma, yanlış/kırık görsel, FOUC, motif-buton çakışması, H1/SEO tekrarları, tıklanabilir bağlantı ve TR/EN dil tutarlılığını ölç.
- Her bulgu için **URL, hata, değiştirilen dosya/fonksiyon, önce/sonra kanıtı, test tarihi, sonuç, açık risk ve commit** kaydet.
- Güncel `HMT-DEVAM-RAPORU.md` ile bu kontrol planına geri bağlantı ekle. Her işlevsel değişikliği GitHub commit'ine yaz; sürüm ve geri alma paketini kaydet.
- Tam WordPress dosya + veritabanı yedeği ayrı doğrulanmadan canlı dağıtıma girişme.

## 5. Kopyala-yapıştır Codex başlangıç komutu
> `dev/hmt-site-audit-bartin` dalında en son doğrulanmış devir olan `7409ad3` ve `CODEX-DEVAM-VE-YEDEK-PLANI-2026-11-25.md` dosyasından devam et. Önce yalnız `/hmt-test` Teknik Denetim ekranında eski 62 kayıt, ayrı 46 Zonguldak adresi ve medya tablosunu **salt okunur** doğrula; içe aktarma yapma. Sonra Directorist CSS 503 hatasını yeniden ölç ve kök nedeni kanıtlamaya çalış. Bulguları `HMT-DEVAM-RAPORU.md` dosyasına işle. Canlı site, Zonguldak'ın onaylı tasarımı, Tatil Planlayıcı ve Bartın korunacak. P2/P3 işlerine ancak P1 sonucunu kaydettikten sonra geç. Her şeyden önce güncel dal ile son commit'i karşılaştır, eski commit'e geri alma yapma.`
