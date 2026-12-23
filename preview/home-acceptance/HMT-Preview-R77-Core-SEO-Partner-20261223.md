# HMT R77 — Core'un ortam bağımsız SEO/partner koşulları
23.12.2026 yalnız Preview, noindex korunmuştur.
- HMT Integrated Pilot'daki staging_seo() ve staging_base_path/url çağrıları kaldırıldı. Önceki Staging'e özel canonical/hreflang/Directorist root eşleme davranışı geçerli genel HMT_Central_Core::frontend_render_allowed() iznini kullanır. Bu izin mevcut HTTPS site/host ve açık frontend kontrolüdür, belirli alan adına bağlı değildir.
- bulk_home_has_source artık Zonguldak adı değil, Registry'de mevcut homepage verisi ve ortak renderer kaynağına bakar. Zonguldak'ın kendi onaylı ana sayfa verisi halen eski referans kaynağından gelir; bu kaynak sonraki ortaklaştırmanın konusudur.
- Mevcut Bilet.com/GetYourGuide partner adresleri ve onaylı eski gösterim kapsamı data/partner-offers.json içine taşındı. Ortak loader şehir ve konu verisini okur, Staging koşulu ve hard-coded şehir fallback'i yok. Yeni şehirde kapsam ekleme veri işi; yeni harici çağrı/ödeme yok.
- R77_PORTABLE_SEO_2_2 | ONAYLI_PARTNER_KAPSAM_3_3 | DB_YAZIM_YOK. Lint geçti.
- Gerçek kullanıcı tarayıcı kabulü: /en/cities/zonguldak/?hmt_konu=places&hmt_check=R77; tek canonical kendi dilinde ?hmt_konu=places, tr/en doğru alternate, robots noindex,nofollow, partner bölümü 1. x-default ve tüm il/konu SEO kabulü sonraki toplu SEO aşamasında.
- Yedek /home/hellomyt/HMT-R77-CORE-PORTABLE.hKMJViZB
- hmt-integrated-pilot.php ced7102feb6ff7745f4e25d010b1594df7e78416291843be83c958882599e54f -> 428dff57813f1ab2ee6beb76015d1801703f1bfec9eb6cb844cc60d2ccf186f1
- data/partner-offers.json yeni faddf5b2558605d694b4e9f6374f032bb15d68b6db536023f7ed37de74a0991a.
- Kalan: Core özel Zonguldak ana sayfa/ilçe/hero, Design Center fotoğraf ve eski sayfa kimlikleri, işletme detay profil eski resolver, kalan runtime özel koşulları. Asistan sonra. Canlıya dokunulmadı.
