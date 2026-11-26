# HMT Asistan model, kota ve saha kabulü

26 Kasım 2026 TSİ. **Nihai kabul açık.** Dağıtılmış Worker, gerçek Cloudflare modelini doğrudan ve birincil motor hatası simüle edildiğinde çalıştırdı. Gerçek Gemini üretimi, ziyaretçi sohbetinde motor geçişi ve gerçek tarayıcı kabulü açık.

| Kontrol | Durum | Kanıt |
| --- | --- | --- |
| Google AI Studio planı | Doğrulandı | Seçili proje Free. Gemini 3.1 Flash Lite satırında 15 RPM, 250.000 TPM, 500 RPD. Kontrol anında ekrandaki kullanım göstergeleri 8 RPM, 65,86 bin TPM, 31 RPD. Ekran kullanım göstergelerini ve sınırları raporluyor. Worker anahtarının kimliği için ayrı kanıt gerekiyor. |
| Google proje ve Worker anahtar eşleşmesi | Eksik | Worker secret gizli ve okunamıyor. Yetkili OAuth ile `keys.lookupKey` eşlemesi ve ilişkili projenin billing durumu doğrulanamadı. Model isteği gönderilmedi. |
| Cloudflare ücretsiz planı | Doğrulandı | Hesap ekranı Workers Free, $0. Sağlayıcının 10.000 günlük Neuron eşiğini aşmak için Workers Paid gerekir. Deneme başına Neuron farkı ölçülmedi. |
| Gerçek Cloudflare model çağrısı | 1/1 | Doğrulanmış staging WordPress CLI üzerinden Worker `/test-cloudflare`, HTTP 200, 86 karakter yanıt. |
| Kontrollü yedek motor çağrısı | 1/1 | Aynı Worker `/test-fallback`, HTTP 200, Cloudflare'dan 102 karakter yanıt. Birincil arıza simüle edildi. |
| Kurulu Worker | Doğrulandı | `/` HTTP 200, sürüm alanı `0.1.6`, derleme `0.2.1-conversation`. Model denemeleri bu dağıtımda koştu. Kota adayı dağıtılmadı. |
| WordPress ziyaretçi mesaj kotası | Önceki gerçek kabul korunuyor | Kurulu 0.2.2'de 5/dakika/IP, 50/gün/IP ve 200/gün/site InnoDB işlemi. Önceki staging testi 6 eşzamanlı rezervasyonla 1 geçiş ve 5 ret gösterdi. Model tüketimi ayrı. |
| Model kota adayı | Yerel 7/7 | 30 yerel test isteğinde model adaptörü toplam 10 kez çağrıldı. Dakika sınırı kayar pencerede uygulandı. Adaptör 503 ve yedek ayrı sayıldı. Geçersiz hak, kota bağlantısı kesintisi ve eski manuel bayrak sağlayıcıya erişim açmadı. |
| Türkçe, İngilizce ve bağlam | Önceki gerçek REST 11/11 | 0.2.2 kurulu sürümde İngilizce rehber, Türkçe çok konulu mesajlar ve istekler arası bağlam geçti. Ziyaretçi tarayıcısında yenileme, şehir/dil değişimi ve temizleme ayrıca bekliyor. |
| Merkezî kapsam | Önceki gerçek envanter korunuyor | 81 il ve 21 konu anahtarı. 81 TR ve 80 EN yayımlanmış il sayfası eşleşmesi. Malatya EN eşleşmesi açık. Zonguldak'ın onaylı Core havuzu dil başına 20 konu ve 82 kayıt. Bartın için bu havuzda kayıt yok. İçerik bütünlüğü ya da yeni kayıt yansıması için tüm şehirlerde kabul kanıtı yok. |
| 320 / 390 / 768 / 1440 px ve affiliate tıklamaları | Eksik | Otomatik erişim yetkisi ortak live/staging origin nedeniyle reddedildi. Aynı erişimin başka bir yoldan denenmesi yapılmadı. Mevcut MacBook aracının kapsam ve affiliate kuralları 2/2 yerel testten geçti. |
| WordPress sohbetinde gerçek Gemini ve Cloudflare | Eksik | Çalışan yerel yanıt yolu ve 0.2.2 korundu. Pilot için gerekli sağlayıcı doğrulama servisi bağlı değil. |

Gerçek Worker denemelerinde yalnız iki model isteği gönderildi. [Ayıklanmış model kanıtı](worker-probe-2026-11-26.json) ve [kullanılan doğrulama betiği](probe.php) gizli anahtar, ziyaretçi metni veya model yanıt gövdesi içermez.

## Kota değişikliğinin sınırı

`worker.mjs` 0.2.2-quota, `quota.mjs` ile her sağlayıcı denemesinden önce staging'e ait tek bir Durable Object üzerinden atomik rezervasyon yapar. Gemini ve Cloudflare birlikte kayar 60 saniyede en fazla 10 deneme yapar. İlave yerel tavan sağlayıcı başına günde 20 denemedir. Sağlayıcı reddi veya zaman aşımı sonrasında yerel rezervasyon iade edilmez. WordPress mesaj kotası bundan bağımsızdır. Test ve içerik oluşturma yollarında aynı rezervasyon uygulanır. WordPress oluşturma rotası ayrı bir sunucu kimliği ister. Sentetik regresyonlar `node --test quota.test.mjs` ile çalışır.

Aday hazır olmayan modüller için çağrıyı durdurur. `HMT_INFERENCE_QUOTA` Durable Object bağlantısı ve `HMT_FREE_ENTITLEMENT` özel servis bağlantısı gerekir. Bağlanacak servis, Gemini için Google IAM üzerinden anahtar/proje ilişkisini ve faturalandırmanın devre dışı olduğunu, Cloudflare için hedef Workers AI hesabının Workers Free olduğunu doğrulamalı. İki sağlayıcıda da paid çağrı engeli, aynı kaynakların harici tüketimi ve staging'e özel kullanım ayrıca kanıtlanmalı. Sağlayıcı kullanımını yerel deneme adedinden çıkarmak geçerli bir yöntem değildir. Canlı hesapla konuşma ve Neuron/token rezervasyonu bu adayda uygulanmış sayılmaz.

Mevcut Gemini anahtarı yazma sırasında alınmış yetkili kayıtla eşleştirilemiyorsa güvenli alternatif, faturalandırması kapalı ve staging'e ayrılmış projeye ait ayrı bir anahtarı OAuth/IAM ile doğrulayıp yalnız staging Worker secret olarak bağlamaktır. Anahtarın kendisi kullanıcı mesajında, raporlarda veya GitHub'da paylaşılmaz.

## Tarayıcı ve geri alma

Mevcut MacBook aracı Playwright proje dizininden `bash "$HOME/Downloads/HMT-Asistan-Mac-Kabul/run.sh"` ile çalışır. Dört genişlik, affiliate tıklamaları, dil, şehir, yenileme/hafıza ve temizleme için gerçek Chromium kanıtı üretir. Bu çalışma sırasında MacBook koşusu yapılmadı.

WordPress, sağlayıcı ayarları ve Worker dağıtımında bu çalışma sırasında değişiklik yapılmadı. Operasyonel geri alma gerekmedi. Yeni dosyalar geliştirme dalında bağımsız ek olarak duruyor. Önceki kurulu WordPress sürümü ve geri alma kanıtları [önceki nihai kabulde](../staging-conversation-022/HMT-ASISTAN-NIHAI-KABUL.md), gerçek veri ve kapsam kanıtları [staging kabulünde](../staging-local-services/STAGING-KABUL.md) bulunuyor.

[Google API Keys lookup](https://docs.cloud.google.com/api-keys/docs/reference/rest/v2/keys/lookupKey) · [Gemini API fiyatlandırması](https://ai.google.dev/gemini-api/docs/pricing) · [Cloudflare Workers AI fiyatlandırması](https://developers.cloudflare.com/workers-ai/platform/pricing/)
