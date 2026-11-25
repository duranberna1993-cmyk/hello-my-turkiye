# Görev 8 — staging Türkiye ana sayfası otomatik saha kabulü

25 Kasım 2026 · **Uygulanabilir kontroller geçti** · Aday HMT Interactive SVG Map Başlatma Koruması 0.1.0

Tek tarayıcı dokümanı `https://hellomyturkiye.com/hmt-test/` ve HTTP **200**. Chromium, izinli GET yanıtlarıyla beslendi. Yönlendirmeler izlenmedi. Diğer doküman navigasyonları ağa çıkmadan yerel HTTP 204 ile karşılandı. Hedef sayfaların HTTP durumları bu nedenle ölçülmedi. Yazma istekleri engellendi. Fla-shop CDN’inden yalnız Raphael ve Türkiye harita kodu, staging’den ana sayfanın izinli statik kaynakları ve ilgili Fla-shop harita verisi istendi.

| Ölçüm | 1440 px | 768 px | 390 px |
| --- | ---: | ---: | ---: |
| Harita SVG genişliği | 706 px | 702 px | 324 px |
| İl yolu | 81 | 81 | 81 |
| Ayarla eşleşen il dolgu rengi | 81/81 | 81/81 | 81/81 |
| Farklı dolgu rengi | 34 | 34 | 34 |
| Adana hover rengi | #2E3F50 | #2E3F50 | #2E3F50 |

Adana üzerinde gerçek fare hareketi üç viewport’ta yapılandırılmış hover rengini üretti. Fare ayrılınca il rengi #F01818’e döndü. 1440 px’de bağlantılı **28 ilin** SVG yollarına ayrı tıklama olayı gönderildi. **28/28** tarayıcı navigasyon hedefi Fla-shop ayarındaki adresle birebir eşleşti. Tümü staging adresiydi ve ağ isteği gönderilmeden engellendi. Örnek olarak bağlantı atanmamış Adıyaman’a tıklama bir navigasyon oluşturmadı. Toplam 53 il için harita yapılandırmasında bağlantı boş.

Yakınlaştırma bağlantılarının artı ve eksi öğeleri DOM’da mevcut, fakat üç genişlikte de görünür değildi. Bu yüzden kullanıcıya açık zoom için **uygulanamaz** kaydı düşüldü. Görünürlük ve harita tasarımı değiştirilmedi.

Yeni başlatıcı `/hmt-test/wp-content/plugins/hmt-svg-map-init-guard/assets/interactive-map.js?ver=0.1.0` **HTTP 200**, her ölçümde tek script. Özgün başlatıcı etiketi 0. SVG `undefined` veya `NaN` hatası 0. Zararlı olmayan başka konsol mesajları bu hata ölçütüne dahil edilmedi.

Diş Sağlığı TR bağımsız Mac saha testi kullanıcı tarafından tamamlandı olarak bildirildi. Ana sayfanın yukarıdaki otomatik koşusunda gerileme görülmedi. Geri alma uygulanmadı. WordPress, canlı site, harita tasarımı ve Fla-shop imzası değiştirilmedi.

## Tekrar çalıştırma

`home-acceptance.mjs` dosyasını yerel diskten, mevcut Playwright kurulumu ile çalıştırın. `HMT_CHROMIUM` yalnız Playwright’ın kullandığı mevcut Chromium dışında bir yürütülebilir dosya seçilecekse gerekir.

```bash
HMT_PLAYWRIGHT_MODULE="$HOME/HMT-Dis-Sagligi-390.UQnRwb/HMT-LOCAL-AUDIT-1.0.0-rc.2/node_modules/playwright" node home-acceptance.mjs
```

Komut `home-evidence/home-acceptance.json` dosyasını yazar. [Bu koşunun özet kanıtları](HOME-KANIT.json) 81 ilin renk kaydını, 28 tıklamanın beklenen/gözlenen adresini, ağ durumlarını ve ölçümleri içerir.
