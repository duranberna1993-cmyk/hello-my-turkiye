# HMT MacBook Görsel Kabul 1.1.3

Bu yardımcı yalnız Zonguldak Diş Sağlığı TR/EN belgelerini 390, 768 ve 1440 px genişlikte ölçer. Etkinleştirme, WordPress yönetimi veya diğer sayfaları tarama işlevi yoktur. 9F teknik kabulünü tekrarlamaz. 9G arşivindeki 54 PNG'nin tamamı viewport karesidir. Ayrı tam sayfa veya bölüm karesi bulunmadı. Mac'e özel başka bir dosya bu oturumda erişilebilir değildi.

## Mac komutları

Playwright kurulu mevcut proje klasöründen çalıştırın. Chromium için önceki çalışmada kullanılan kurulum yeterlidir.

```bash
HMT_VISUAL="$HOME/Downloads/HMT-MacBook-Gorsel-Kabul-1.1.3"
export NODE_PATH="$PWD/node_modules"
export HMT_JAKARTA_CSS="$HOME/HMT-CDN-Teshis-1795638880199/jakarta.css"
node --test "$HMT_VISUAL/visual.test.mjs"
HMT_VISUAL_EVIDENCE="$(mktemp -d "$HOME/HMT-9H-Gorsel.XXXXXXXX")"
```

Aşağıdaki görsel koşular saha ölçümü planlandığında çalıştırılır. Pilot ayrı açık onay gerektirir. Aynı kanıt dizinini üç aşamada kullanın. Dizin varsa aşamanın üzerine yazılmaz. Yanlış etkinlik durumunda belge işareti kontrolü kare alımını engeller.

```bash
node "$HMT_VISUAL/visual.mjs" baseline "$HMT_VISUAL_EVIDENCE"
node "$HMT_VISUAL/visual.mjs" pilot "$HMT_VISUAL_EVIDENCE"
node "$HMT_VISUAL/visual.mjs" rollback "$HMT_VISUAL_EVIDENCE"
```

Her aşama, taze tarayıcı bağlamı, 900 px viewport yüksekliği, 1× ölçek, azaltılmış hareket, devre dışı screenshot animasyonları ve aynı kaydırma hazırlığını kullanır. Çerez paneli tıklanmadan yalnız karelerde gizlenir. Font ve görünür görseller beklenir; yüklenmeyenler raporlanır. Motifler hero, işaretli motif bölümleri, rehber başlığı ve footer kareleri üzerinden incelenir. Kenar taşan süslemeler için tam sayfa kareyi kullanın.

`not_found` hedef seçiciye uyan DOM öğesi bulunmadığı, `not_captured` öğe bulunduğu halde görüntü alınamadığı anlamına gelir. Bunlar görsel kabul sonucu yerine kanıt durumudur. Beklenmeyen bir şablon varsa tam sayfadan seçici kapsamını elle doğrulayın. İngilizce işletme kartı eksikliği ve Eğitim görsel meta farkı açık bulgu olarak kalır. Eğitim bu araçta taranmaz.

1.1.2'nin HTTPS/GET, staging yol, CDN pin, yönlendirme, AJAX ve WebSocket sınırları korunur. Belge kuralı daha dardır ve yalnız seçilen ana çerçeveye izin verir. CDN taşıması değişmedi. Yerelde dört çevrimdışı test geçti; araç bu turda gerçek Chromium saha koşusunda çalıştırılmadı.
