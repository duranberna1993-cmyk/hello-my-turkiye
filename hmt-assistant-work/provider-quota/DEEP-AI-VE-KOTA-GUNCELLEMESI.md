# HMT Asistan ücretsiz kota ve WordPress bağlantısı güncellemesi

## 27 Kasım 2026 TSİ — sağlayıcı durumunun yeniden kontrolü

Cloudflare kontrol panelinde hedef staging Worker'ı barındıran hesaba ait Workers Free etkin plan olarak doğrulandı. Ayrı staging Worker'da `c7162e04` %100 etkin ve compose değişkeni 0. Kota testi veya üretim isteği tekrarlanmadı.

AI Studio staging projesi seçiliyken hedef `gemini-3.1-flash-lite` modelinin proje RPM/TPM/RPD kaydı hâlâ görünmüyor. Tabloda yalnız Genie 4 için 0/0 görüldü. Gemini profili doldurulmadı. Model çağrısı yapılmadı. WordPress 0.2.3 yalnız yerel cevap modunda dağıtıldı. [Staging kurulum ve geri alma kanıtı](STAGING-PILOT-KANIT.md).


## 26 Kasım 2026 Gemini teşhisi ve profil yönetimi

MacBook'ta model bilgisi GET isteği HTTP 200 ve 0,39 saniye. Sağlayıcının bildirdiği sürüm `3.1-flash-lite-05-2026`, yetenek `generateContent`. İlk iki üretim çağrısı sırasıyla yaklaşık 30 saniye ve 60,17 saniyede istemci `socket.timeout` ile sonlandı. Bir üretim HTTP yanıtı alınmadı. Bu kanıt, anahtarın model bilgisini okuyabildiğini gösterir. Üretim kotası, yetkisi veya sağlayıcıdaki zaman aşımı nedeni belirlenemedi. AI Studio'da seçilen projede hedef modelin RPM/TPM/RPD değerleri görünmüyor. Başka modelin 0/0 değeri hedef modele uygulanamaz. Önceki başka proje ekranından görülen değerler bu proje için kullanılmadı.

Resmî Google belgesi 3.1 Flash-Lite için varsayılan thinking seviyesinin zaten `minimal` olduğunu ve kota sınırlarının proje/model bazında değiştiğini belirtiyor. Aday adaptör `generationConfig.thinkingConfig.thinkingLevel=minimal` değerini açıkça gönderiyor, 15 saniyelik isteği koruyor ve zaman aşımını 504 olarak sınıflandırıyor. Başarısız veya kesilmiş cevap bir kez Cloudflare'a düşebilir. Ayrı atomik rezervasyon ve zaman aşımında iade yapılmaması değişmedi. Bu tur 8 ayrı etkilenen Node testi geçti. GitHub kodu yeni adaydır. Deployed Worker bu kaynak değişikliğini henüz içermiyor.

Mevcut Google proje ve anahtar korunuyor. Cloud Billing'in proje için bağlı hesap olmadığı önceki doğrulamadan biliniyor. Gerçek Worker içinde anahtar SHA-256 hesaplanır ve özel profildeki değerle eşleşmeden çağrı ayrılmaz. Testte eşleşme ve yanlış parmak izi reddi doğrulandı. Gerçek gizli anahtar ile profil eşlemesi bu oturumda yapılmadı. Hedef proje kotası doğrulanmadığı için Gemini profili oluşturulmadı ve yeni üretim çağrısı gönderilmedi.

**24 saatlik yenileme.** Mevcut fail-closed süre korunur. Her sağlayıcı ayrı yenilenebilir. Yetkili operatör planı ve hesabı güncel kanıttan doğrular. Gemini için ayrıca aynı proje numarası, gerçek model limitleri ve kayıtlı Secret eşleşmesi kontrol edilir. Cloudflare için doğru hesap, güncel Workers Free aboneliği ve Workers AI kullanımı doğrulanır. Ancak sonra `checkedAt` yenilenir. Süreyi ilerleten bir cron, manuel bayrak veya eski ekran görüntüsü doğrulama yerine geçmemeli. Otomasyon ancak yetkili, resmî hesap sorguları aynı bilgileri gerçekten sağlayabiliyorsa düşünülebilir. Kanıt yoksa profil zamanında sona erer ve uygulama yerel cevaba döner.

Resmî kaynaklar [Google thinking](https://ai.google.dev/gemini-api/docs/thinking) · [Google proje/model limitleri](https://ai.google.dev/gemini-api/docs/rate-limits) · [Cloudflare Workers AI Free sınırları](https://developers.cloudflare.com/workers-ai/platform/pricing/).

## Önceki kayıt

26 Kasım 2026 TSİ. **Nihai kabul açık.**

Atomik dış kota rezervasyonu, harici hak servisi ve hesabın tek tüketiciye ayrılması ön koşulları kaldırıldı. Kullanım, sağlayıcının ücretsiz hesabındaki gerçek durdurma noktası ve uygulamanın tek bir SQLite Durable Object içindeki daha düşük tavanları ile sınırlandırılır. Sağlayıcı planı ve Google anahtarının bağlı olduğu proje ayrı doğrulanmalıdır.

| Katman | Uygulama adayı |
| --- | --- |
| WordPress mesaj rezervasyonu | Kurulu InnoDB mesaj işlemi ve 5/50/200 kuralları korunur. |
| AI rezervasyonu | Kayar 60 saniyede iki sağlayıcı toplam 10 deneme. Yedek motor için ayrıca rezervasyon. Zaman aşımında iade yok. |
| Gemini | 200 yerel deneme/gün, 180.000 tahmini token/60 saniye ve 2.000.000 tahmini token/gün. Günlük sayaç iki Pasifik saat farkı için de sınırı uygular. AI Studio hesabında 15 RPM, 250.000 giriş TPM, 500 RPD gözlendi. |
| Cloudflare | 20 yerel deneme/gün ve 6.000 tahmini Neuron/gün. Workers Free hesap eşiği 10.000 Neuron/gün, reset 00:00 UTC. Kullanılan alias için herkese açık fiyat tablosunda birebir satır yok. Kodda belirlenen ağırlık emniyet amaçlı tahmindir. Sağlayıcı ölçümü veya fiyat garantisi değildir. Workers Free sağlayıcı güvenlik sınırıdır. |
| Dağıtım doğrulaması | En fazla 24 saat geçerli özel dağıtım profili, tam model, staging kapsamı, ücretsiz ve faturalandırması kapalı hesap. Google profili ayrıca proje numarası ve gizli bağın doğrulanmış parmak izi ister. Eksik kanıt çağrıyı kapatır. Profil tek başına sağlayıcı tarafından doğrulanmış sayılmaz. |
| WordPress bağlayıcısı | 0.2.3 adayı yalnız ayrı sunucu kimliği ve doğrulanmış rehber içeriği varsa Worker'a istek gönderir. Model, doğrulanmış cevaba kısa bir giriş yazabilir. İşletme sırası, gerçek bağlantılar, affiliate verisi ve gezi durakları WordPress çıktısında kalır. Model arızasında kurulu yerel mekanizma kullanılır. |
| Model ücret ve kapsam ayrımı | `wrangler.toml` SQLite sınıfını ve rota açmayan ayrı staging paketini tanımlar. Mevcut Worker'a bağlanacak tercih edilen dağıtım, gerçek staging sınırı, özel kimlikler ve sürümlü yedek doğrulandıktan sonra yapılabilir. |

Yerel sonuç **9/9**. Eşzamanlı üst sınır, kayar pencere, günlük sınır, Neuron bütçe tahmini, eksik ve yanlış profil, ayrı WordPress kimliği, tek yedek denemesi ve iki motor da kapalıyken dış çağrı yapılmaması geçti. Node sözdizimi geçti. WordPress bağlayıcısı için PHP doğrulaması ve gerçek staging dağıtımı tamamlanmadı. Kurulu 0.2.2 için önceki 11/11 gerçek REST kabulü korunur.

Gerçek Cloudflare model yanıtı ve simüle Gemini hatasından gerçek Cloudflare yanıtına geçiş önceki kontrollü 2/2 koşusunda doğrulandı. Yeni kota adayına ait konuşma üretimi veya gerçek Gemini çağrısı yapılmadı. Gemini gizli anahtarının ücretsiz, faturalandırması kapalı projeye bağlı olduğunu kanıtlayacak IAM eşleşmesi yok. Canlı sağlayıcı güvenlik durumu doğrulanmadan yeni WordPress bağlayıcısı açılmadı.

Bu güncellemede WordPress/Worker dağıtımı, ödeme, tema, site verisi ve ayrı içerik Worker'ı değişmedi. Geri alma gerekmedi. Yerel paket staging'de kurulacaksa önce önceki Worker sürümü ve yapılandırma bağları ile staging WordPress eklentisi doğrulanmış geri alma noktası olarak saklanmalı. Gerilemede yeni WordPress bağlayıcısının gizli yapılandırmasını kaldırmak yerel cevaba geri döndürür.

- [Gerçek sağlayıcı kanıtı](worker-probe-2026-11-26.json)
- [Google Gemini kota belgeleri](https://ai.google.dev/gemini-api/docs/rate-limits)
- [Cloudflare Workers AI fiyatlandırması](https://developers.cloudflare.com/workers-ai/platform/pricing/)
- [SQLite Durable Objects ücretsiz planı](https://developers.cloudflare.com/durable-objects/platform/pricing/)
