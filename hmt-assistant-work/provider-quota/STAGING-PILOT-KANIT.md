# HMT Asistan kontrollü staging pilotu

## 27 Kasım 2026 TSİ — staging WordPress 0.2.3, yerel cevap modu

Cloudflare kontrol paneli ilgili hesabın Workers Free planını ve ayrı `hmt-asistan-staging` Worker'ında `c7162e04` sürümüne %100 trafik gösterdi. Cloudflare ayarlarında `HMT_STAGE_COMPOSE_ENABLED=0` görüldü. Bu oturumda Cloudflare'da değişiklik veya model çağrısı yapılmadı.

cPanel PHP 8.3.37 ortamında staging home, siteurl, gerçek dizin ve staging tablo öneki doğrulandı. Kurulu 0.2.2 eklenti ağacı, staging yapılandırması ve ilgili seçenekler web kökü dışındaki özel `hmt-asistan-022-rollback.dnt6FmHo` dizinine alındı. Üç dosya SHA-256 manifestine göre geçti. Eklenti arşivi izole dizine açıldı ve tam ağaç kurulu sürümle aynı bulundu. Yapılandırma kopyası kaynakla aynı. Eklenti arşivi SHA-256 `c73608dbfd16df3f6bf92fc9fbf4ac33bef5886eb9410a37456e0de741e629c0`. Ham kopyalar GitHub'a yüklenmedi.

PHP 8.3.37'de sözdizimi ve bağlayıcı testleri geçti. Yalnız staging asistan eklentisinin giriş PHP dosyası atomik olarak 0.2.3'e yükseltildi. Kurulu aday SHA-256 `d4dbf1d11b82a76d6c4c817e816eb4d1c8100c324b58a635bef6e4fdf506759c`. PHP bootstrap, etkin eklenti sürümü, AI kapalıyken yerel dönüş ve yabancı origin REST 403 geçti. Gerçek yerel backend kontrolü Türkçe ve İngilizce rehber, Düzce kalkış/Zonguldak varış, Bilet.com otobüs ve normal `Book a tour` akışıyla GetYourGuide için 5/5. İlk GetYourGuide yardımcı işlev denemesinde geçersiz `activity` anahtarı kullanıldığı için sonuç FAIL idi. Gerçek sohbet girişinden çözülen `tour` sözleşmesi PASS. Canlı site, SEO, harita, Tatil Planlayıcı ve Worker dağıtımı değiştirilmedi.

Gerilemede özel arşiv manifestini doğrula. Arşivden yalnız eski `hmt-asistan-sohbet.php` giriş dosyasını çıkarıp staging yoluna atomik olarak geri koy ve `staging-chat-smoke.php` ile 0.2.2 AI_OFF kontrolünü çalıştır. Eklenti seçenekleri ve WordPress yapılandırması dağıtımda değiştirilmedi. Tam SQL geri yüklemesi gerekmez.

Gerçek staging katalog denetimi 81 TR / 80 EN, 20 konu anahtarı, her dilde toplam 20 doğrulanmış il-konu eşleşmesi ve sıfır denetim hatası döndürdü. Malatya TR 6071, EN 6072. İngilizce sayfa yayımlanmış, `/hmt-test/en/cities/malatya/` yolunda ve karşılıklı Polylang eşleşmesi var. Merkezî registry EN ID sonuç değeri 0. Malatya verisi değiştirilmedi. Katalog çıktısı yeni kayıt yansıma testi yerine geçmez. 320/390/768/1440 px Chromium kabulü açık.


## 26 Kasım 2026 saha kabulü ve aday kontrolleri

**Yayın kararı: NO-GO.** Aşağıdaki MacBook saha kanıtları, daha eski dağıtım bekliyor ifadelerinin yerini alır.

| Kontrol | Sonuç ve kanıt kaynağı |
| --- | --- |
| Ayrı Worker ve gerçek SQLite Durable Object | MacBook dağıtım kaydı. Wrangler 4.168.0, derleme 0.2.3-quota. Son güvenli dağıtım `c7162e04-9e33-431e-8dcc-b22b3070f104`. |
| Staging sırları | MacBook kaydına göre Gemini anahtarı ve test belirteci Cloudflare Secret alanında. Cloudflare Free profil verisi tanımlandı. Değerler alınmadı ve rapora yazılmadı. Compose kimliği tanımlanmadı. |
| Gerçek kota | 30 eşzamanlı rezervasyon, 10 HTTP 200 ve 20 HTTP 429. İlk koşuda 30 HTTP 403. MacBook kaydında Error 1010 tanısı ve uygulama kimliğini bildiren User-Agent ile sonraki başarılı koşu var. |
| Gerçek Cloudflare | Yeni staging Worker üzerinde bir HTTP 200 ve Türkçe model cevabı. Önceki Worker'ın gerçek 2/2 kanıtı ayrıca korunuyor. |
| Güvenli kapatma | Test sonrası HTTP 503 `YAPAY_ZEKA_KAPALI`. Ziyaretçi sohbeti kapalı. Son durum MacBook saha kanıtı. |
| WordPress | Bu tur staging WordPress bağlantısı, Sohbet 0.2.2 ve Veri Köprüsü 0.1.8 sürümlerini aktif gösterdi. Önceki REST 11/11 korundu. |
| PHP 0.2.3 adayı | Mevcut izole PHP 8.2.33 CLI. Üç dosyada sözdizimi başarılı. 13/13 bağlayıcı, güvenlik ve ziyaretçi kotası testi. Özgün yedi test korundu. Yeni kontroller çıplak alan adı, sır sızıntısı, yabancı origin, JSON içerik türü, büyük gövde ve 5/50/200 işlem rollback. Gerçek WordPress veritabanı kabulü değildir. |

Değişiklikler `worker.mjs` ve `quota.test.mjs` için `34c4b35` / `59ecc51`, `wordpress-chat-023.php` ve `connector.test.php` için `768dc38` / `d54c7ec`. PHP aday ana dosyası SHA-256 `d4dbf1d11b82a76d6c4c817e816eb4d1c8100c324b58a635bef6e4fdf506759c`. Bu yerel aday hash'idir. Kurulu 0.2.2 yedeği değildir.

Bu tur yeni dağıtım yapılmadı. WordPress'i değiştirmeden önce gerçek 0.2.2 eklenti dizininin ve mevcut yapılandırmanın web kökü dışında geri yüklenebilir yedeği, SHA-256 manifesti ve izinleri doğrulanmalı. Geri almada bu yedek, WordPress AI anahtarı kapalı durumda geri konur. Worker için mevcut güvenli sürüme dön, ayrı Worker'da AI ve compose anahtarlarını kapalı tut. Cloudflare hesabının güncel abonelik ekranı bu oturumda oturum açma gerektirdi. Kullanıcının Free ekranı ayrı kanıt, bağımsız güncel abonelik teyidi açık.

81 il canlı katalog koşusu, Malatya EN Polylang eşleşmesi, yeni kayıt yansıması, 320/390/768/1440 px ziyaretçi kabulü ve gerçek Gemini → Cloudflare senaryosu açık. Eski kapsam kanıtı ve mevcut MacBook tarayıcı aracı korunuyor.

## Önceki kayıt

26 Kasım 2026 TSİ. **Nihai kabul açık.**

## Gerçek ön kontroller

| Alan | Sonuç |
| --- | --- |
| Google AI Studio | Asistana ayrılmış `HMT Asistan Staging` projesi oluşturuldu. Proje kimliği `gen-lang-client-0823186900`. Proje listesi `Ücretsiz seviye` ve `Faturalandırmayı ayarlayın` gösteriyor. Bir ödeme hesabı bağlanmadı. Bu kanıt AI Studio proje kimliği ve plan ekranına aittir. Google Cloud proje kartındaki proje numarası `1032622541590`. Kullanıcı hizmet şartlarını kabul ettikten sonra Google Cloud Bağlı Hesap ekranı, bu projeye bir faturalandırma hesabı bağlanmadığını doğruladı. Yeni anahtar bağlantısı açık. |
| Mevcut Worker | Cloudflare panelinde mevcut `hmt-asistan` dağıtımı `9e386adf`, %100 trafik, `workers.dev` adresi açık. Özel alan adı ve rota listeleri boş. Mevcut adresin hangi istemcilerde kullanıldığını panel kanıtlamaz. Yeni aday bu nedenle ayrı `hmt-asistan-staging` ve SQLite Durable Object adıyla hazırlandı. |
| WordPress geri dönüş | Önceki dağıtım raporundaki web kökü dışı manifest ve 0.2.0 yedek kanıtı korunuyor. Yeni dağıtım öncesinde kurulu 0.2.2 ana dosyası ve mevcut bağların yeni hash'li geri dönüş kopyası alınmalı. Bu turda sunucu yedeği yeniden okunmadı ve kurulu dosya değiştirilmedi. |
| Kontrollü sağlayıcı testleri | Önceki gerçek Cloudflare 2/2 ve kurulu WordPress REST 11/11 korunuyor. Bu turda yeni sağlayıcı çağrısı yapılmadı. |

## Yeni güvenlik kanıtı

- JavaScript regresyonu **13/13**. Acil kapatma hem Worker hem Durable Object üzerinde varsayılan kapalı. WordPress bağlayıcısı ayrıca açıkça etkinleştirilir ve yalnız ayrı staging Worker adresine gider.
- Özel, kimlik doğrulamalı `/test-quota` yalnız pilotta çalışır. Atomik rezervasyonu gerçek Durable Object'te model çağrısı yapmadan denemek için hazırlanmıştır. 30 eşzamanlı yerel çağrıda 10 rezervasyon ve 20 ret görüldü. Dağıtılmış Durable Object testi açık.
- `/test-fallback` ancak gerçek Gemini adaptör yanıtı alındıktan sonra 503 simüle eder. Simülasyondan önce Gemini kendi kotasını kullanmış olur. Cloudflare ayrı rezervasyon alır. Üretim akışında servis veya kota hatasında en fazla bir Cloudflare denemesi var.
- Kota kaydı model adı anahtarı, zaman ve tahmini kullanım değerini saklıyor. Kimlik bilgisi ve sohbet içeriği yalnız çağrı girdisinde kullanılır ve kota deposuna yazılmaz.
- WordPress 0.2.3 için izole bağlantı betiği eklendi. PHP bulunmadığı için bu turda sözdizimi ve PHP kabulü çalıştırılmadı. Staging'ye bağlama kapalı.

## Staging son kabulü

Önce Cloudflare'daki mevcut dağıtım kimliğini ve kurulu staging WordPress 0.2.2 yedeğini kaydet. Yeni up-to-date Free plan kayıtlarıyla `wrangler.toml` yapılandırmasını ayrı Worker'a uygula. Pilot sırasında `HMT_STAGE_COMPOSE_ENABLED=0` kalır. `GEMINI_API_KEY` yalnız Cloudflare Encrypted Secret'a konur. `HMT_FREE_PROFILE` içinde ilgili Google proje numarası, gizli bağın SHA-256 eşleşmesi ve güncel Free plan kontrolü yer alır. Bu parmak izi veya kimlik bilgileri GitHub'a yazılmaz.

Gerçek rezervasyon testini yalnız yeni staging Worker üzerinde, test kimliğiyle yürüt. 30 eşzamanlı istekten HTTP 200 ve 429 sayımlarını al. Kayar dakika geçtikten sonra önce gerçek Gemini cevabını ve Google proje kullanımına yansımasını doğrula. Ardından `/test-fallback` ile iki model denemesini ve gerçek Cloudflare yanıtını doğrula. WordPress 0.2.3 PHP ve site testi tamamlanınca yalnız staging bağlantısını aç.

Acil durdurma için ayrı Worker'da `HMT_AI_ENABLED=0` ve staging WordPress'te `HMT_ASISTAN_AI_ENABLED=false` kullanılır. WordPress yerel cevap yolunda kalır. Gerekirse staging 0.2.2 dosyasını yedekten geri koy. Mevcut Worker bu pilot sırasında yerinde bırakılır.

## Veri ve tarayıcı

`staging-registry-audit.php` yalnız CLI ve doğrulanmış staging dizininde çalışır. Merkezî katalogdan 81 ili alır, Türkçe/İngilizce sayfa eşleşmelerini ve sohbetin eriştiği doğrulanmış konu kapsamını raporlar. Malatya EN için registry, karşılıklı Polylang ilişkisi ve yayımlanmış tam slug adayları ayrı gösterilir. Betik bu turda staging'de çalışmadı. Önceki 81 TR / 80 EN kanıtı korunuyor. Gerçek yeni kayıt yansımasına ilişkin önce/sonra kanıtı alınmadı.

MacBook'ta mevcut Playwright projesinin kökünden `bash "$HOME/Downloads/HMT-Asistan-Mac-Kabul/run.sh"`. Araç 320, 390, 768 ve 1440 px ekranlar ile dil, şehir, hafıza, temizleme ve affiliate tıklamalarını kapsar. Bu tur için gerçek tarayıcı ölçümü yok.
