# HMT Asistan ücretsiz kota ve WordPress bağlantısı güncellemesi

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
