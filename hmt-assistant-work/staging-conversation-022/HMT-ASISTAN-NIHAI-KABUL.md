# HMT Asistan nihai kabul durumu

## 27 Kasım 2026 TSİ — DeepAI sonrası staging kabulü

**Canlı yayın NO-GO.** Sohbet 0.2.3 ve Veri Köprüsü 0.1.8 staging'de. Ziyaretçi AI ve compose kapalı bırakıldı. Görev başında dalın `27ca90651480d18f5dd341bedd568b4226eb5c27` ile aynı olduğu GitHub karşılaştırmasıyla doğrulandı.

| Görev | Durum | Kanıt |
| --- | --- | --- |
| Malatya EN | **BAŞARILI** | Canlı staging kaynak zinciri `HMT_Registry::catalog()` → eklentinin `data/registry.json` → `verified_page_id()`. Malatya satırında yalnız TR 6071 vardı. EN 6072 yayında, slug malatya, üst sayfa 1519, dil EN ve Polylang bağlantısı karşılıklı. Tek `pages.en=6072` girdisi eklendi. Yeni PHP süreci **81 TR / 81 EN ve Malatya EN 6072** doğruladı. |
| Merkezî güncellik | **BAŞARILI** | Kurulu staging resolver ve sohbet zinciri 7/7. Onaylı kayıt eklendiğinde görünür, güncellemede eski metin düşer, kaldırma ve taslak kayıt görünmez, şehir/dil/konu ayrımı korunur. İlk testte büyük harfli fixture bölüm anahtarının doğrulamayı geçmediği saptandı; gerçek şema şartına uygun küçük harfli fixture ile geçti. Harici nesne önbelleği etkin olduğu için fixture yalnız PHP sürecindeki mevcut WordPress `pre_option` filtresinden beslendi. Filtre `finally` ile kaldırıldı, kalıcı seçenek yokluğu doğrulandı. Gerçek kalıcı kayıt yazma işlemi yapılmadı. |
| Ücretsiz profil süresi | **BAŞARILI** | Mevcut kota kodu 24 saat sınırında rezervasyonu reddeder ve transaction içinde tekrar denetler. Hedefli mevcut test 1/1, sıfır sağlayıcı isteği. Ziyaretçi sohbet hafızasından bağımsız. |
| Gemini ve gerçek iki motorlu ziyaretçi zinciri | **ENGEL NEDENİYLE YAPILAMADI** | `gen-lang-client-0823186900` için hedef modelin ücretsiz RPM/TPM/RPD değerleri önceki yetkili AI Studio görünümünde yok. Worker Secret ile proje bağı bağımsız doğrulanmadı. Metadata HTTP 200 korunuyor, zaman aşımı veya üretim denemesi tekrarlanmadı. Önceki gerçek Cloudflare ve gerçek 10/20 kota kanıtları geçerli. |
| 320/390/768/1440 Chromium | **ENGEL NEDENİYLE YAPILAMADI** | Bu oturumdan MacBook Playwright çalıştırılamadı ve önceki ortak origin otomasyon erişim sınırı aşılmadı. Mevcut araç artık gönderilen POST'a karşılık gelen yeni asistan düğümü ve tekrar etkinleşen gönder düğmesini bekliyor. Affiliate tam takip adresi ve tıklama kontrolleri korunuyor. Dört genişlikte aç/kapa ve giriş odağı ile 390 px'de iki günlük rota ve bilinmeyen soru kontrolleri eklendi. Yerel sözdizimi ve araç güvenlik testleri 2/2. Gerçek cihaz klavyesi ölçülmedi. |

- [Uygulanan katalog yaması](../provider-quota/malatya-en-registry.patch) `bb43fef`. Önce SHA-256 `1bec3ab15901145cf413ecfcf6b2ba7bf5f1b88b460c8e11d0d2076227ce2799`. Sonra `3a06d859d1eae39f80efad145bf5faf25def1f37b6d6576d0e62a86455688607`. Web kökü dışındaki `hmt-registry-malatya.6BTy7XG4` yedeğinin eski ve yeni JSON manifesti doğrulandı. Geri alma yalnız eski JSON'u staging registry yoluna atomik geri koyup 81 TR / 80 EN ve Malatya EN 0 değerlerini doğrulamaktır.
- [Staging veri yenileme testi](../provider-quota/staging-content-refresh.test.php) `a8197d9`.
- [MacBook kabul aracı](../staging-local-services/mac-accept/accept.mjs) `4ca1966`.

Canlı dağıtım, Worker değişikliği, ücretli hizmet ve şehir sayfası içeriği değişikliği yapılmadı.

## 27 Kasım 2026 TSİ — staging WordPress 0.2.3 kabulü

**Canlı yayın NO-GO.** Cloudflare Workers Free panelden yeniden doğrulandı. Ayrı staging Worker `c7162e04` etkin ve compose kapalı. AI Studio hedef Gemini modeline ait proje kotasını hâlâ göstermiyor. Gerçek Gemini ve iki motorlu ziyaretçi kabulü açık.

Staging 0.2.2 dosyaları ile ilgili yapılandırma için web kökü dışında hash doğrulamalı ve izole açma denetiminden geçen geri dönüş noktası alındı. PHP 8.3.37 sözdizimi ve bağlayıcı kabulünden sonra yalnız `/hmt-test` Sohbet 0.2.3 giriş dosyası kuruldu. AI kapalı, giriş dosyasının sürümü ve canlıya kapalı staging kapsamı doğrulandı. Gerçek PHP backend'de beş hedefli yerel/affiliate kontrolü geçti. Önceki 11/11 REST, kota 13/13, Cloudflare 2/2 ve MacBook gerçek kota 10/20 kanıtları korunuyor.

Staging katalog denetiminde 81 TR, 80 EN, 20 konu anahtarı ve her dilde toplam 20 doğrulanmış il-konu eşleşmesi görüldü. Malatya EN 6072 yayımlanmış ve TR 6071 ile karşılıklı Polylang eşleşmesi var. Merkezî registry Malatya EN için 0 döndü. Yeni kayıt yansıması ve dört genişlikte tarayıcı kabulü açık.

- [Staging yedeği, kurulum, geri alma ve katalog kanıtı](../provider-quota/STAGING-PILOT-KANIT.md)
- [Ücretsiz plan ve Gemini kota kanıtı](../provider-quota/DEEP-AI-VE-KOTA-GUNCELLEMESI.md)


## 26 Kasım 2026 gerçek staging dağıtımı ve PHP kabulü

**Canlı yayın: NO-GO.** MacBook kanıtı, ayrı staging Worker 0.2.3-quota ve gerçek SQLite Durable Object dağıtımını doğruluyor. Son güvenli Worker sürümü `c7162e04-9e33-431e-8dcc-b22b3070f104`, Wrangler 4.168.0. 30 eşzamanlı gerçek testte 10 HTTP 200 ve 20 HTTP 429. Yeni Worker'da Cloudflare modeli HTTP 200 Türkçe yanıt döndürdü. Test sonu HTTP 503 `YAPAY_ZEKA_KAPALI` ve ziyaretçi sohbeti kapalı. Önceki WordPress REST 11/11, Cloudflare 2/2 ve kota 13/13 korundu.

Staging WordPress bağlantısı aktif Sohbet 0.2.2 ve Veri Köprüsü 0.1.8 gösterdi. 0.2.3 adayında izole PHP 8.2.33 sözdizimi ve güvenlik kabulü 13/13; aday kurulu değil. Aday kaynak ve test değişiklikleri `34c4b35`, `59ecc51`, `768dc38`, `d54c7ec`. Yeni bakım dağıtımı veya WordPress değişikliği yapılmadı.

Gemini model GET başarılı. İki üretim çağrısı zaman aşımında, sağlayıcı üretim HTTP cevabı yok. Hedef modelin proje kotası doğrulanmadı. Gerçek anahtar-profil eşlemesi ve sağlayıcı geçişi açık. Yeni AI adaptörü 15 saniye sınırını koruyor, zaman aşımı ve kesilmiş metni doğru ayırıyor. Etkilenen yerel regresyonlar geçti. Canlı WordPress, eski Worker, harita, Tatil Planlayıcı ve SEO etkilenmedi.

Staging WordPress kurulumundan önce mevcut 0.2.2 dosyaları ve yapılandırmasının doğrulanmış geri dönüş yedeği gerekiyor. Güncel Cloudflare planının bağımsız teyidi, merkezi kayıt/Polylang kontrolleri ve gerçek tarayıcı kabulü tamamlanmadı.

- [MacBook saha kanıtı, aday hash'i ve geri alma](../provider-quota/STAGING-PILOT-KANIT.md)
- [Gemini teşhisi ve 24 saatlik ücretsiz profil yönetimi](../provider-quota/DEEP-AI-VE-KOTA-GUNCELLEMESI.md)

## Önceki kayıt

## Ayrı staging pilotu ve Google projesi

26 Kasım 2026 TSİ. **Nihai kabul açık.** Google AI Studio'da yalnız asistan için `HMT Asistan Staging` projesi oluşturuldu. Proje kimliği `gen-lang-client-0823186900`. Proje ekranı Ücretsiz seviye ve Faturalandırmayı ayarlayın gösterdi. Google Cloud proje kartında numara `1032622541590`. Kullanıcının Google Cloud oturum işlemi sonrasında Bağlı Hesap ekranı, bu projeye bir faturalandırma hesabı bağlanmadığını doğruladı. Kimlik bilgisi oluşturma ve Cloudflare Secret'a güvenli teslim açık.

Mevcut `hmt-asistan` Worker'ın Cloudflare panelindeki yüzde 100 dağıtımı `9e386adf`. `workers.dev` adresi açık ve özel rota yok. İstemci kapsamı bilinmediğinden mevcut Worker korundu. Ayrı `hmt-asistan-staging` adayında hem Worker hem Durable Object üzerinde acil kapatma, ziyaretçi bağlantısından önce özel rezervasyon testi ve iki motorun ayrı rezervasyonu uygulandı. Yerel testler **13/13**. Önceki gerçek WordPress REST **11/11** ve Cloudflare **2/2** kanıtları korunuyor.

- [Staging pilot kanıtı ve geri alma](../provider-quota/STAGING-PILOT-KANIT.md)
- [Staging 81 il ve Malatya Polylang denetim betiği](../provider-quota/staging-registry-audit.php)
- [WordPress PHP bağlantı regresyonu](../provider-quota/connector.test.php)

Dağıtılmış SQLite, Gemini kullanımı ve gerçek WordPress ziyaretçi akışı bu turda doğrulanmadı. Staging PHP ve MacBook tarayıcı kabulü koşulmadı.

## Ücretsiz kota ve yapay zekâ bağlantısı güncellemesi

26 Kasım 2026 TSİ. Dış hak servisi ve sağlayıcıdan atomik rezervasyon gereksinimi kaldırıldı. Atomik SQLite Durable Object, yerel kullanım bütçeleri ve sağlayıcıların ücretsiz hesap sınırı model akışını keser. Kota ve WordPress bağlantı regresyonları yerel Worker testinde 9/9 geçti. WordPress 0.2.3 bağlayıcısı ve kota Worker'ı aday olarak kaydedildi. Adayların gerçek staging dağıtımı, PHP bağlayıcı kabulü ve Gemini anahtarının ücretsiz projeye bağı açık.

Gerçek Cloudflare 2/2 ve kurulu WordPress REST 11/11 kanıtı geçerli. 320, 390, 768 ve 1440 px Chromium kabulü ve gerçek Gemini → Cloudflare geçişi tamamlanmadı. Ortak staging/canlı origin için otomatik tarayıcı erişim engeli devam etti. Mevcut MacBook paketinin kabul koşusu gerekiyor. Yerel WordPress yanıtları etkin; ücretli hesaba geçiş veya kurulu sürüm değişikliği yapılmadı.

- [Güncel kota, bağlantı ve geri alma raporu](../provider-quota/DEEP-AI-VE-KOTA-GUNCELLEMESI.md)
- [Gerçek Cloudflare model yanıtı kanıtı](../provider-quota/worker-probe-2026-11-26.json)

## Önceki model ve kota kabulü kaydı

26 Kasım 2026 TSİ. **Nihai kabul açık.** Mevcut Worker'da Cloudflare doğrudan model denemesi ve simüle edilmiş Gemini arızası sonrası gerçek Cloudflare yanıtı HTTP 200 ile geçti. Kota adayının 7/7 yerel regresyonu geçti. Gizli Gemini anahtarının ücretsiz projeyle ilişkisi, ziyaretçi sohbetinde gerçek model geçişi ve dört genişlikte tarayıcı kabulü açık. Önceki kurulu WordPress REST 11/11 kanıtı korunuyor.

- [Güncel model ve kota raporu](../provider-quota/HMT-ASISTAN-MODEL-VE-KOTA-KABUL.md)
- [Gerçek Worker kanıtı](../provider-quota/worker-probe-2026-11-26.json)

## Önceki staging kabul kaydı

26 Kasım 2026 TSİ · **Kısmi kabul. Kurulu WordPress REST 11/11, gerçek AI ve tarayıcı kabulü açık.**

- Önce: staging Sohbet 0.2.0, Veri Köprüsü 0.1.8. Hazırlanan 0.2.1 kaynak kopyası kurulu değildi. Sonra: Sohbet 0.2.2 ve Veri Köprüsü 0.1.8 aktif, Rank Math ve ThinkRank etkin. 0.2.2 dağıtım hash'i `b71974b0e5583d1e6b6b716ccabedcafebefb466ffa20ae7bb0f403cfd720dd3`.
- Worker herkese açık durum JSON'unda sürüm alanı 0.1.6, derleme alanı 0.2.1-conversation. Bu yalnız dağıtımın açık durum yanıtı. Gerçek Gemini veya Cloudflare yanıtı ve kota geçişi test edilmedi. Worker dağıtımı değiştirilmedi.
- Kök nedenler: 0.2.0 konuşmada seyahat rollerini ve çok konulu niyeti güvenle birleştirmiyordu. 0.2.1 adayında süre ve gezi arasına diğer talepler girdiğinde plan algısı kayboldu. 0.2.2 bu niyeti düzeltir; kalkış ve varış ayrımı, son kullanıcı bağlamı ve sınırlı yazım varyantları ile birlikte kullanır. İşletmelerin seçimi ve önceliği WordPress'te kalır. Bölge ve türü doğrulanmış yer kayıtları varsa genel program oluşturucu bunları tekrar etmeden gruplar. Zonguldak için önceki onaylı rehberden doğrulanan rota alternatifi var. Yapılandırılmış kayıtlarla 81 il için saha planı kanıtı yok.
- Gerçek staging WordPress REST: dokuz kullanıcı örneği, İngilizce tarih rehberi ve doğrulanmamış model çağrısının yokluğu, 11/11. İlk aday koşusunda çok konulu plan başarısızdı; düzeltme sonrası hedefli tekrar ve kurulu sürüm koşusu geçti. JS sözdizimi kontrolü geçti. Önceki başarılı kabul kayıtları korundu.
- Bilet.com uçak ve otobüs için mevcut ortaklık URL'si ve referrer korunuyor. Mevcut GetYourGuide ve WordPress affiliate ayarları değiştirilmedi. Ana sayfa URL'si dışındaki taşıyıcı derin bağlantıları ve hizmete özel satış/attribution doğrulanmadı. Fiyat ve müsaitlik üretilmiyor.
- WordPress 5/50/200 sınırları ve mevcut InnoDB transaction devam ediyor. 0.2.0 manuel plana göre Worker çağırabiliyordu. 0.2.2 staging sohbet yolunda bu çağrı kaldırıldı. Hesap anahtarı ve ücretsiz sağlayıcı bütçe rezervasyonu kanıtlanmadan motorlar etkinleştirilmeyecek. 10 AI/dakika ve eşzamanlı sağlayıcı rezervasyonu canlı olarak sınanmadı.
- Tarayıcı kısıtı aşılmadı. 320/390/768/1440 gerçek kabul, tam locale/hafıza arayüzü, sağlayıcı yanıt ve geçişi, yeni veri eklenmesinin uçtan uca kanıtı ve tam 81 il içerik kabulü açık. Önceki Mac kabul aracı bu çalışma dizininde korunuyor: ../staging-local-services/mac-accept.
- Geri alma: web kökü dışındaki 0700 özel yedekte önceki sohbet eklentisi ve SHA-256 manifesti doğrulandı. Yalnız sohbet ana PHP dosyası değişti; geri alma gerekirse önceki 0.2.0 PHP atomik olarak yerine konur, yerel servis ve köprü dosyaları korunur. Canlı site, SEO, harita, Tatil Planlayıcı ve içerik Worker'ı değiştirilmedi.
