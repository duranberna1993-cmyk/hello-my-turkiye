# G15 aktarım durumu — 30 Kasım 2026

**GitHub kaynak aktarımı: yapısal kabul PASS. Copilot geliştirmesi, aşağıdaki yerel bütünlük ön kontrolünden sonra başlayabilir.**

Denetlenen aktarım commit: `8b790b111f7cc44d36eb90458798d78d9cc911ef`.

- GitHub recursive tree eksiksiz (`truncated=false`): G15 altında 1318 dosya.
- original/plugins: 583/583, v4/plugins: 583/583. Her iki SHA-256 manifestinin dosya yolları GitHub ağacıyla eksiksiz eşleşiyor; ek veya eksik yol yok.
- İlk 123 kaynak manifestinin SHA-256 kayıtları birleşik orijinal manifestle 123/123 eşleşiyor.
- Orijinal ve V4 arasında 15 farklı Git blob; değişen dosya kümesi SHA-256 manifest farkıyla birebir aynı. Diğer 568 blob aynı.
- 5/5 arşiv mevcut; arşiv manifest yolları eşleşiyor. V1–V4 geçmişi, raporlar, testler ve görev belgesi mevcut.
- Önceki MacBook arşiv ve kaynak SHA-256 doğrulaması devir kaydında PASS olarak bildirildi. Bu GitHub denetimi tüm uzak dosyaların byte düzeyinde SHA-256 yeniden hesaplaması değildir.

## Copilot için zorunlu başlangıç kapısı
G15-GOREV.md ve G15/DEVIR-VE-DENETIM.md belgelerini oku. Checkout üzerinde arşivlerin 5 SHA-256 kaydını, original/plugins altındaki 583 ve v4/plugins altındaki 583 manifest kaydını doğrula. `original/manifests/extra-sha256.txt` boş: ek arşivdeki 488 dosyanın doğrulamasında boş manifesti PASS sayma; arşiv ve birleşik manifest üzerinden doğrula. İlk 123 kaynak arşivinin özgün tar dosyası, eğitim görsel assets ve gerçek Mac baseline ham kanıtları mevcut değil; ayrıntılar devir belgesinde. Eksikleri uydurma. Bütünlük uyuşmazlığı varsa dur ve bildir. Başarılı ön kontrolden sonra G15-GOREV.md kapsamındaki gerçek geliştirmeyi yap; V4 kurulumunu yapma.

Main, G16-A, sunucu, veritabanı ve korunan sistemler değiştirilmeyecek. Bu kayıt bir WordPress kabulü veya kurulum onayı değildir.
