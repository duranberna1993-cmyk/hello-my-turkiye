# HMT SEO — kaynak kurtarma incelemesi, 27 Kasım 2026

Kurulu 0.2.7 tam kaynakları hâlâ alınamadı. Arşiv 0.2.5 kaynakları, 0.2.6/0.2.7 belgeleri ve Core 5.3.5 arşivi ile ayrı kaynak inceleme adayı hazırlandı; kurulu sürümün birebir kopyası veya dağıtıma hazır 0.2.8 değildir.

- Onaylı Core özeti salt okunur SEO taslağı üretir; Registry önceliği korunur. Kapak, renderer ve yayın onayı uydurulmaz.
- `og:type` tekilleştirmesi, mevcut head güvenlik kapıları altında çalışır. Robots, Schema, body korunur.
- Yerel PHP: 8 dosya lint, 11 kaynak, 15 metadata, 26 resolver + 24 onay/head, 12 yeni Core taslak kontrolü başarılı. Yeni kontroller gerçek arşiv Core verisi ve sentetik WordPress/Registry fixture kullanır. Gerçek HTTP/DOM kabulü değildir.
- ZIP: HMT-SEO-Kaynak-Kurtarma-Inceleme.zip; SHA256 296441843828616430f0b7529e9ae1daca510a90c221b34223cb6f21b3c674a6. Ana dosya kasıtlı olarak .php.review; WordPress kurulum paketi değildir.
- H1 ve Schema runtime entegrasyonu açık; mevcut 0.2.7 kaynak/yedek karşılaştırılmadan kurulum yapılmaz. Canlı veya staging değişmedi. Work/Codex kullanılmadı.
