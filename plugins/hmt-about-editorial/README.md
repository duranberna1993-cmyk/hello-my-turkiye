# HMT Hakkımızda — Editoryal Tasarım & SEO 1.0.1

Yalnızca WordPress test sayfası ID **1200**, `/hmt-test/hakkimizda/` için.

## İşlev
- Mevcut Arial tasarımını Tienne başlık, krem-bordo renk ve keşif/pusula/81 il motifleriyle değiştirir.
- Sayfa içeriğini ilk kurulumda bir defa günceller; eski içerik `hmt_about_original_content_1200` WordPress option olarak saklanır.
- Astra teması H1 tekrarını yalnızca bu sayfada engeller.
- Rank Math ve ThinkRank odak/meta alanlarını düzenler, yanlış genel meta açıklaması yerine sayfa içeriğine uygun metin kullanır.
- `robots` noindex ayarlarını **değiştirmez**. Hiçbir canlı `/hakkimizda/` sayfasına müdahale etmez.
- Site içinden varlığı doğrulanmış şehirler, işletme kayıt, sahiplenme ve iletişim sayfalarına bağlantılar sağlar.
- WordPress medya kütüphanesinde zaten bulunan görselleri kullanır, dış stok görseline bağımlı değildir.

## Dikkat
Eklentiyi kapatmak, güncellenmiş post içeriğini otomatik geri almaz. İhtiyaç halinde yedek option üzerinden manuel geri yükleme yapılmalıdır.

- Tienne için sayfaya özel Google Fonts stil kaydı eklendi; font başarısız olduğunda Georgia yedeği çalışır.
