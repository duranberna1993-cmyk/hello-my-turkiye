# Görev 8 — staging ön kontrolleri ve bağımsız Mac kabulü

**Durum: Kurulum engelli, saha kabulü bekliyor.** 25 Kasım 2026. Kullanıcı yalnız staging siteye paket için yükleme/etkinleştirme ve iki saha hedefi için açık onay verdi.

| Ön kontrol | Sonuç |
| --- | --- |
| Paket | HMT Interactive SVG Map Başlatma Koruması 0.1.0. Doğrulanmış ZIP SHA-256: `b90c5c79f3ef7159d1eaa0aff07115f5acedc35bfe9f7a1816b46ba0a2d6abbb`. Son malzeme hazırlama özeti Görev 6 özetiyle eşleşti. |
| WordPress | Staging URL `https://hellomyturkiye.com/hmt-test/`, WordPress kimliği `258759328`. Interactive SVG Map **3.0.0** etkin. Aday mevcut eklenti listesinde yok. |
| Türkiye ana sayfası | Başlangıçta özgün `interactive-map.js?ver=2.0.0` HTML’de. Ekrandaki Türkiye haritası `#vmap` değil, Fla-shop `#map-container-0` içinde **81 SVG bölge yolu**, birden çok il dolgusu var. Bu bulgu gerçek haritanın kendi seçicisiyle test edilmesini gerektiriyor. Bağlantı ve etkileşim temeli tam ölçülmedi. |
| Diş Sağlığı TR (390 px) | Özgün başlatıcı HTML’de. Görünür JQVMap yok. Bu bağlı tarayıcı örneğinde SVG hata kaydı dönmedi. Önceki bağımsız Mac kanıtındaki üç hata ayrı referans olarak korunuyor. |
| Kurulum | WordPress bağlantısı, çalıştırma ortamı bulunmadığından yerel ZIP aktarımını başlatamadı. Tarayıcıda doğru staging yükleme formu açık. Arşiv tarayıcıya seçilebilir yerel dosya olarak alınamadı, kurulum düğmesi kullanılmadı. Aday yüklenmedi veya etkinleştirilmedi. |
| Geri alma | Değişiklik yapılmadığından gerekmedi. Canlı site, tema, içerik ve mevcut eklentiler değiştirilmedi. |

## Mac komutları

Aday ZIP Mac’te `İndirilenler` klasörüne kaydedilince:

```bash
cd "$HOME/Downloads"
printf '%s  %s\n' \
  'b90c5c79f3ef7159d1eaa0aff07115f5acedc35bfe9f7a1816b46ba0a2d6abbb' \
  'HMT-SVG-Map-Init-Guard-0.1.0.zip' | shasum -a 256 -c -
unzip -p HMT-SVG-Map-Init-Guard-0.1.0.zip hmt-svg-map-init-guard/RELEASE-COMMIT
```

Beklenen commit `7fe1afd5c7b0844203d6a1c6478e3a79b2d886ae`. Ayrı kurulum kaydı ve etkin durum doğrulandıktan sonra, kurulu rc.2 denetim aracında:

```bash
cd "$HOME/HMT-Dis-Sagligi-390.UQnRwb/HMT-LOCAL-AUDIT-1.0.0-rc.2"
npm run target -- zonguldak-dentistry-tr 390 --authorize-staging
```

Dizin taşındıysa yalnız yerel yolu değiştir. Kurulu Chromium kullanılacaksa önceki Mac koşusundaki `HMT_CHROMIUM` değeri kullanılabilir. Komut bir adet Diş Sağlığı 390 px koşusu üretir. `runs/` altındaki o koşunun HTML/JSON/CSV, ölçüm ve PNG dosyalarını sakla. İstenirse `npm run verify-evidence -- runs/<koşu>` ile çevrimdışı denetle. CLI çıkışının başarılı olması tek başına başlatıcı değişimini kanıtlamaz. JSON istek kayıtlarında aday URL’nin 200 döndüğünü, özgün başlatıcının eş zamanlı yüklenmediğini ve üç ilgili SVG hata satırının bulunmadığını kontrol et.

## Ana sayfa kabulü — Mac Chromium

1. DevTools Network ve Console’u aç. Disable cache ve Preserve log seçili olsun. Yalnız `https://hellomyturkiye.com/hmt-test/` adresini aç. Network’te `hmt-svg-map-init-guard/assets/interactive-map.js?ver=0.1.0` tek ve başarılı olmalı. Özgün başlatıcıyla birlikte yüklenirse kabul verme. Fla-shop kaynakları özgün kalmalı.
2. Responsive görünümde **1440 → 768 → 390 → 1440 px** ölç. `#map-container-0` içinde bir harita ve 81 il yolunu doğrula. Önce/sonra il dolgularını, harita boyutunu ve ekran görüntüsünü karşılaştır. Hover, il tıklaması, varsa görünür yakınlaştırma/uzaklaştırma kontrolü ve yeniden boyutlandırmayı dene. Haritada yeni özellik bekleme. Özgün davranışı ölç.
3. Bağlantı hedefini diğer il veya konu sayfasına gitmeden yakala. DevTools Network request blocking ile izinli iki doküman dışındaki sayfa navigasyonunu engelle veya Elements/Sources ile bağlantı hedefini oku. Örnek hedefler, il renkleri, tıklama ve zoom sonuçlarıyla ilgili hataları kaydet. SVG `width/height=undefined` ve `scale(NaN)` hata kayıtları olmamalı. Mac kabulü iki hedef birlikte geçince tamamlanır.
4. Gerileme varsa yalnız yeni korumayı staging’de devre dışı bırakıp özgün başlatıcı ve Fla-shop haritasının dönmesini doğrula. Diğer eklentiyi kapatma. [Geri alma prosedürü](GOREV-8-STAGING-KURULUM-VE-GERI-ALMA.md).

Tam tarama çalıştırılmaz. Gerçek saha kabulü yapılmadan durum başarılıya çevrilmez.

## Sonraki kayıt — staging etkinleştirildi, bağımsız Mac kabulü bekliyor

Kullanıcı ZIP'i staging yönetiminden kurdu. WordPress bağlantısı, etkinleştirme öncesi site `258759328` üzerinde aday **0.1.0**'ı kurulu/pasif ve özgün Interactive SVG Map **3.0.0**'ı etkin olarak doğruladı. Yalnız `hmt-svg-map-init-guard/hmt-svg-map-init-guard` etkinleştirildi. WordPress sonucu `activated`, `active=true`.

- Diş Sağlığı TR 390 px ön kontrolünde `#vmap` sayısı 0, aday `assets/interactive-map.js?ver=0.1.0` HTML'de tek. Özgün başlatıcı HTML'de yok, JQVMap motoru ve Türkiye veri kaynakları korunuyor. Bağlı tarayıcının konsolunda ilgili SVG undefined/NaN mesajı saptanmadı.
- Staging ana sayfasında aday başlatıcı HTML'de tek ve özgün motor/veri kaynakları korunuyor. Fla-shop haritası 81 bölge yolu oluşturdu. Başlangıçla aynı 34 il dolgu rengi ve örnek ilk beş yol rengi gözlendi. İlgili SVG konsol hatası görülmedi.
- Aktif ana sayfa sekmesinde 1440 / 768 / 390 px ölçüldü. Harita SVG genişlikleri sırasıyla 706 / 687 / 309 px. Her ölçümde 81 yol bulundu ve geçici viewport ayarı sıfırlandı.
- Bu kontrol DOM script URL’lerini ve konsol kaydını doğruladı. Aday JS'nin ağ yanıtı, şehir bağlantılarının hedefleri, tıklama ve zoom işlevleri bağımsız Mac kabulünde ayrıca kontrol edilecek. Etkinleştirme sonrası gerileme gözlenmediği için geri alma uygulanmadı. Görev 8 henüz kabul edilmiş sayılmaz.

Bağımsız Mac kabulünde yukarıdaki doğrulama komutları ve iki hedefle sınırlı saha adımları uygulanır. Bir gerilemede yalnız yeni koruma eklentisi staging’de devre dışı bırakılır.
