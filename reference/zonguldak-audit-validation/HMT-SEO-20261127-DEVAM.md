# HMT merkezi SEO — 27 Kasım 2026 devam kaydı

## Durum
Kurulu staging sürümü 0.2.7. Eski 0.1.0 pasif. 0.2.7 ana dosyası kullanıcı tarafından sağlandı; 7 includes dosyasının tam sürümü alınamadı. GitHub, dosya kütüphanesi ve önceki görüşmeler kontrol edildi. cPanel açık sekmesi canlı site eklenti dizinini gösteriyordu; normal sohbet ile klasör değiştirme veya dosya indirme mümkün olmadı. 0.2.5 kaynakları 0.2.7 olarak kullanılmadı. Staging veya canlı WordPress'e yeni kod dağıtılmadı.

## Yerel adaylar ve testler
- H1 bağımsız yardımcı bileşeni: 22/22 PHP kontrolü. Hook kaydı yok; mevcut onay zinciri ve gerçek renderer kanıtı olmadan uygulanmaz.
- H1 ve schema kabul denetimi: 14/14 Python birim testi. Aynı JSON-LD kimliğinde alan çakışması ve uyumlu tekrarlar ayrılır. 8 eski ham HTML dosyası, 2 benzersiz hash; yeni HTTP/Chromium kabulü değil.
- Yeni metadata profil karşılaştırması: 8/8 Python birim testi. Doğrulanmış şehir/konu/dil kapsamı ve gözden geçirilmiş metin gerekir. Altı alan: title, description, og:title, og:description, twitter:title, twitter:description. Yanlış metin veya tekrar başarısızdır; farklı geçerli editoryal metin için profil incelemesi gerekir. Yayın onayı üretmez.
- 0.1.0 eski Diş Sağlığı profiliyle 390 px eski raw ve DOM arşivlerinin karşılaştırması: TR raw ve DOM her biri 5/6; Twitter title başarısız. EN raw ve DOM her biri 1/6; sadece title başarılı. Bu geçmiş arşiv kanıtıdır; mevcut 0.2.7 gerçek kabulü değildir.

## Kalan engel ve bir sonraki adım
Kurulu 0.2.7 tam dosya ağacını ve geri dönüş kopyasını doğrula. Mevcut güvenlik kapılarını değiştirmeden dar kapsamlı metadata düzeltmesi ve renderer/H1 entegrasyonu, ardından gerçek TR/EN sunucu ve tarayıcı kabulü. Schema kimlik ilişkileri kaynak düzeyinde çözülmeli. Zonguldak diğer konular, Bartın ve 81 il yayılımı henüz açık. Eski 0.1.0 aktif 9H görsel kabulü ayrı açık. Work veya Codex başlatılmadı. Kullanıcıdan yeni manuel işlem istenmedi.
