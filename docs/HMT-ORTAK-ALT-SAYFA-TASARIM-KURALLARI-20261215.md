# HMT — ortak alt sayfa tasarım kuralları

15 Aralık 2026 — Birol Duran tarafından verilen tasarım talimatı. Bu belge karar kaydıdır; kod uygulaması veya görsel kabul değildir.

## Bağlayıcı iki yeni kural

1. Bütün şehirlerin konu alt sayfalarında Restoranlar sayfasındaki yeni işletme çağrı alanının ortak biçimi kullanılacak: `HELLO MY TÜRKİYE · İŞLETMELER`, şehir ve konuya uygun başlık, kısa açıklama, `İşletmeni ücretsiz ekle` ve `Mevcut kaydını sahiplen` bağlantıları. Örnekteki hedefler `/listeleme-ekle/` ve `/isletme-sahiplen-basvuru/`; İngilizce karşılıkları mevcut doğrulanmış Polylang eşleşmelerinden alınacak. Metin şehir ve konuya göre değişir, görsel biçim merkezîdir. Bir sayfada tek çağrı alanı; mevcut uygun alan yeniden kullanılır. İşletme çağrısı mevcut üçlü vitrinlerin yerine geçmez.
2. `KEŞFETMEYE DEVAM ET` başlıklı 15 konu kartı bütün alt sayfalarda bir kez, doğrudan ortak footer öncesinde bulunacak. Alt üçlü vitrin bu kartların üstünde kalacak. Kartların konusu, görsel düzeni ve sayısı ortak; bağlantılar şehir ve dile göre doğrulanacak.

## R1 sonrası açık bulgular (açık Chrome sekmelerinin metin/bağlantı incelemesi)

- Bolu Etkinlikler: temsili fotoğraflar ve yinelenen başlıklar.
- Bolu Restoranlar: Zonguldak adlı temsili kapak; 9 ilçe yerine yalnız Merkez.
- Bolu Konaklama: ilçe alanları eksik, filtre yalnız Merkez.
- Bolu Tarih ve Kültür: gerçek içerik şablon bölümleri yerine yalnız hazırlık mesajı.
- İç il Bolu'nun kartında Deniz & Plajlar / Karadeniz kıyıları yerine Doğa & Su Rotaları gösterilmeli; kıyı ayrımı Registry üzerinden.
- Çerez yönetimi bağlantıları Düzce adresini gösteriyor; bağlam doğru şehir/sayfa olmalı.
- Veri yokken düzenlenebilir fotoğraf alanları ve konuya özgü ortak iskelet korunmalı; başka ilin fotoğrafı/verisi kullanılmamalı.
- Görsel boyut, renk, mobil hizalama bu metin incelemesinden doğrulanamaz. Fiziksel URL ve görsel kabul açık.

## Koruma ve uygulama

Tek merkezî bileşen/ortak şablon; şehirye özel PHP/CSS/JS veya eklenti yok. Mevcut SEO, Polylang, Directorist, URL, veriler ve onaylı Zonguldak/Tatil Planlayıcı davranışı korunacak. Bu iki yeni kuralın korunmuş sayfalarda uygulanması gerekirse ayrı kontrollü kabul yapılacak; planner motoru değiştirilmeyecek. Staging dışında uygulama yok. Hosting üzerinde Python kesinlikle yasak; WP-CLI mevcut değil; Bash ve PHP CLI 8.3 izinli. Yoğun/paralel HTTP testi yok. R1 beş dosya kurulu, 36/36 örnek teknik kontrol başarılı kullanıcı çıktısı ile bildirildi; son staging kaynakları GitHub ile eşitlenmeden eski kaynak üzerine uygulama yapılmamalı.
