# Görev 9D · Mac kabul aracı 1.1.1

[1.1.0 başlangıç teşhisi](../v1.1.0/BASLANGIC-KABUL-TESHISI.md) sonrasında yalnız Mac kabul aracı güncellendi.

- Tam üç HTTPS CSS URL'si yalnız GET ve stylesheet olarak kabul edilir. WOFF2 URL'si, doğrulanmış aile/ağırlık ve font-face CSS kurallarından ölçüm bağlamına özel türetilir. CSS gövdesi sınırlandırılır. Font MIME tipi, imzası ve uzunluğu denetlenir.
- Yalıtılmış Node HTTPS taşıması yalnız sabit User-Agent, Accept ve Accept-Encoding başlıkları gönderir. Ayrı bir çerez deposu kullanmaz ve tarayıcı çerezlerini, kimlik bilgilerini veya Referer'ı almaz. CDN cevaplarından tarayıcıya yalnız gerekli içerik türü ve font CORS başlığı aktarılır. HTTP yönlendirmesi takip edilmez.
- Plus Jakarta Sans için 400,,600 sorgusu aynen korunur ve gerçek CDN HTTP durumu kaydedilir. Bu sürümle gerçek CDN yanıtı ölçülmedi.
- Aynı ölçümde ağ ve SEO sonuçları ayrı yazılır. Eğitim TR görsel meta farkı açık bulgudur. Pilot ve geri almada kapsam dışı ilk HTML/DOM imzaları kendi başlangıç imzalarıyla ve X-Robots-Tag değeriyle karşılaştırılır. Diş Sağlığı sıkı SEO kontrolleri korunur.
- Beş yeni çevrimdışı güvenlik ve regresyon testi ile iki mevcut URL testi geçti. Chromium tabanlı mevcut sentetik senaryolar bu sürümde yeniden çalıştırılmadı. Gerçek Mac saha başlangıcı yapılmadı.
- 1.1.0 paketine veya 18 eski ölçüm kanıtına müdahale edilmedi. WordPress ve yedekler değiştirilmedi. SEO 0.1.0 etkinleştirilmedi.

Mac'te 1.1.1 ile yeni kanıt dizinine pasif başlangıç ölçümü alınmalı. Eski 1.1.0 kanıtı ayrı korunmalı.
