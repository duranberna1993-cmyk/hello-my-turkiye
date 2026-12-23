# R56 / R56B Belediyecilik & Projeler — ortak sistem (23.12.2026)
Kullanıcı belediye sayfalarının genel tasarımını beğendi, banner eksikliğini bildirdi; R56B sonrası üst-alt bannerların geldiğini ve tamam olduğunu teyit etti.

## Teknik sonuç
- R56: 17/17 dosya, 2 PHP lint, 8/8 izole mantık testi geçti. Zonguldak 6 hizmet / 4 proje / 8 ilçe / 14 başvuru ve 2 bilgi kartı; Bartın 6 hizmet / 4 proje / 8 ilçe ve belde kartı, Bolu 6 hizmet / 6 proje / 9 ilçe. TR/EN içerik karşılığı korunuyor. Düzce onaylı belediyecilik verisi yok; başka ilin içeriği verilmez.
- Onaylı native Zonguldak metin/çeviri ve resmi bağlantılar mevcut municipality JSON şemasına ayrıştırıldı. Mevcut il ve belde verileri, fotoğraflar, belediye başkanı biyografisi saklandı. Belediye başkanları/güncel projeler yayın öncesi resmi kaynaktan yeniden doğrulanmalı; bu aktarım mevcut onaylı verinin korunmasıdır, yeni güncellik doğrulaması değil.
- Ortak Design Center renderer, verified guide request, veri ile iki dil; eski il veya ortam özel çalışma kapısı yok. Eski belediye eklentisi kurulmadı. H1 gerçek konu başlığı; generic eski görünüm sadece başarılı ortak render varsa gizlenir. Ortak CSS sağlık eklentisinden bağımsız 8 orijinal motif içeriyor. 
- Üç eksik fotoğraf: Zonguldak başkan portresi ve halk otobüsü, Bolu hakkinda fotoğrafı. Başka fotoğraf toplu alınmadı. Bartın eski referans URL'si semantik bir etikete dönüştürüldü; Bolu eski staging fotoğraf URL'si yerel yola çevrildi. Harici Bartın fotoğraf bağlantıları eski onaylı verideki gibi bırakıldı.
- R56B banner düzeltmesi: merkezî Banner'ın 1100 filtresinden sonra 1101'de yalnız eksik üst/alt konumu mevcut public render metoduyla doldurur. Gerçek kayıtlar ve global etkinlik ayarı korunur, yedek/fake banner üretmez, tekrar eklenmez; farklı konu reddi geçti. Banner çekirdeği değişmedi.
- Preview kimlik/noindex korundu; Staging salt okunur, canlıya dokunulmadı. Yedekler `$HOME/HMT-R56-MUNICIPALITY.3sK6NHEK` ve `$HOME/HMT-R56B-MUNICIPALITY-BANNER.HWUY46zD`. Bu belge kurulum dosyası değildir.

## Güncel SHA-256
| Dosya (wp-content/plugins altında) | SHA |
|---|---|
| hmt-design-center/hmt-design-center.php | d88e73adfd7e3606d83e96c783f91ae557842f96b10cd132ce9cb8f27f9fc9f4 |
| hmt-design-center/includes/municipality-editorial.php | fcc6fdb1e72efc44eba2d1a33eb389a2f36b2651ec87835aa767ccabed88ad96 |
| hmt-design-center/assets/municipality-editorial.css | 95a2b52817dc74ae4300cb03938fe43051bbed26aa4409620e1919063f6cedf5 |
| hmt-central-core/modules/integrated-pilot/data/municipality/zonguldak.json | 8ca155189d790162442af5852b34e5dd9d0cbf03c47f29f7fb8078226592546a |
| hmt-central-core/modules/integrated-pilot/data/municipality/bartin.json | aa7e9795d0ce7d369c93d9723fecd08c3a256032fe9a9843eeaca9ea2209a750 |
| hmt-central-core/modules/integrated-pilot/data/municipality/bolu.json | c38370fe82d34ed875edaae9dece382639cf8ea55fc1967ddb6a394443aafc06 |
| hmt-central-banner/hmt-central-banner.php (değişmedi) | 17f1cab6d04bdf7a0200e0822fb7a5ef49ef2188d52d3b08e9a51b9ed1039b30 |

Sırada Spor ortak sistemi; önceki R54/R55/R56 kabulünü koru. Nihai 81 il, TR/EN, SEO, URL ve canlı değerlendirmesi eksiksiz yapılacak.
