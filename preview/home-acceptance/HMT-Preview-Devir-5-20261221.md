# HMT – 21 Aralık 2026 | Preview devir 5 (Dot)
 
Önceki dört devir raporunu tamamlar; güncel çalışan kopyayı baştan kurma. Yalnız Preview değiştirildi; staging kaynak olarak okundu, canlıya yazılmadı. Noindex korunmuştur. Bu depo kaydı gizli yapılandırma, veritabanı, kullanıcı verisi ve sunucu yedeklerini içermez.

## Yapılan ve doğrulananlar
1. Footer Bridge dosyası pasif, İngilizce gizlilik sayfası eski sabit #3'e bağlı ve ortak kabuk aynı eski kimliği kullanıyordu. İki dosya için kesin kaynak SHA-256, PHP lint, yedek ve yeni SHA-256 kontrolü ile yama uygulandı. Kullanıcı Footer Bridge'i etkinleştirdi ve footer'ın göründüğünü teyit etti. Gizlilik kimliği WordPress seçeneğinden okunur. Taşınabilir ön yüz dili ve TR/EN doğrulanmış işletme giriş çifti için mevcut filtre kullanıldı; yönetim güvenlik kapıları değiştirilmedi. Tüm kurumsal sayfaların, işletme giriş formunun, EN ve mobil görünümlerin ayrıntılı kabulü tamamlanmadı.
2. Türkiye ana sayfasının staging ve Preview ekran görüntülerinde altı keşif kartından üçü eksikti. Kök neden: kodda sabit görsel yolları var ve fotoğraf/URL yoksa kart gizleniyor. Ortak tasarım veya içerik yeniden yazılmadı. Yalnız aşağıdaki yedi mevcut kaynak dosya SHA-256 eşleşmesiyle seçici aktarıldı. Kullanıcı altı kartın geri geldiğini onayladı. 4.149.646 bayt, mevcut medya veya DB kaydı üzerine yazılmadı. Sabit görsel dosyalarının varlığı, daha sonraki aktarım manifestinde ayrıca kontrol edilmeli.
3. Harita eklentisi frontend/cities.json: 81 farklı yerel görsel, image_id=0 ve hmt_cmap_city_overrides iki ortamda da boş. Dolayısıyla önceki il kapaklarının aktarımı harita fotoğrafı anlamına gelmez. 81/81 dosya kaynakla birebir aynı, toplam 13.124.962 bayt. 81 dosyada ve bir ilgili dizinde eksik okuma/geçiş izinleri düzeltildi; yeni fotoğraf kopyalanmadı. Kullanıcı fotoğrafların geldiğini teyit etti. Önceki kısa kontrol isim değişikliği olan sekiz kayıtta güvenle durmuş, siteye yazmamıştı. Özgün sekiz ad: antalya-kaleici.jpg, bartin.jpg, bolu-yedigoller.jpg, canakkale-sehitler-abidesi.jpg, duzce-panorama.jpg, edirne-selimiye.jpg, karaman-merkez.jpg, zonguldak.jpg.
4. Harita Keşfet düğmesi eksikti: central-bridge PHP ve map.js eski staging URL koşulunu kullanıyordu. Üç dosyaya aşağıdaki izole taşınabilirlik yaması uygulandı. PHP lint ve uygulama sonu SHA-256 geçti. Düğmenin gerçek tarayıcı kabulü henüz yapılmadı. Kullanıcı farklı raporu iletti; bu nedenle gerçek sonuç bekleniyor. map.js statik index'te sürümsüz çağrılıyor; önce sert yenileme yap, gerekirse kontrollü önbellek sürümleme. REST yalnız aynı site kaynağından okunur; önceki doğrulanmış il/dil/üst sayfa koşulları, parola/host/path doğrulamaları ve yazma kilitleri korunur.
5. Asistan: hmt-asistan-sohbet 0.2.3 ve hmt-asistan-veri-koprusu 0.1.8 staging'de aktif, Preview'de dosyaları yok. Ana sayfa asistan alanı mevcut sohbet bileşenleri görünür olmadığında gizleniyor. Her iki eklentide staging'e özel çalışma koşulları var; sohbet eklentisi etkinleştirme sırasında veritabanı tablosu oluşturuyor. Körlemesine kurma veya genel güvenlik koşullarını kaldırma. Kaynak kapsamını, REST yetkilendirmesini, hız/kota korumalarını ve ayrı güvenli sağlayıcı yapılandırmasını önce doğrula. API anahtarları, kullanıcı kayıtları ve mesajlar taşınmayacak. Gerçek AI isteği gönderilmedi.

## Aktarılan sabit medya kaynakları
Yollar wp-content/uploads/ altına göre görecelidir. Liste yalnız bugün eklenen yedi dosyadır; 594 şehir anlatım fotoğrafı ayrı önceki aktarım.
 
| Yol | SHA-256 |
|---|---|
| 2026/11/ihlara-vadisi-kapadokya2.jpeg | 19ec459dd93acdd48f90394d63ad2818d0cafd339afc421a389e1efd5e49c72d |
| 2026/11/testi-kebabi.jpeg | fd24aa05fd3354ffeb65b69807b620456aebcba8f92975b324d09faab4fdc49e |
| 2026/11/oludeniz-babadag-mugla.jpg | 7f79d1bb2c5970a3ad6e23442c453be129136d533489d840c48d8a457e63326d |
| 2026/11/kapadokya.webp | d2e99ccde61a103c70a7ce1cbcb125ceaf658dc13089b6169fd51b427bf9607c |
| 2026/11/avanos-canak-comlek-kapadokya.jpeg | b6aaaf666cf6e3b695ec34bc51163b6ba632a00f9d9c01a856fb1f3da28af7ab |
| 2026/11/hmt-shopping-turkish-market-pexels-30385807.jpg | 30d90a528224b9959e762ca6992a6b30a03ba0fa09e66a938158315f4c8e01ab |
| 2026/11/ihlara-vadisi-kapadokya.jpeg | 66f1ac60b5ae3e36de934fe07a56635828083aee7e3964c384d68fbac194241e |

## Beş uygulama dosyası
Aşağıdaki özetler gerçek terminal uygulamasından. Kaynak anlık görüntüsünün tamamı değildir; tam yeniden üretilebilir yama tarifidir. Önceki kayda veya farklı kaynak sürümüne körlemesine uygulama. Her dosya için önce before_sha256 doğrula, replacement sırasını ve beklenen eşleşme sayısını koru, aday after_sha256 ile eşleşmiyorsa dur, PHP lint ve JS testini yap. Çalışan mevcut dosyaları tekrar yamalama.

| Göreceli eklenti dosyası | Önce SHA-256 | Sonra SHA-256 |
|---|---|---|
| hmt-footer-bridge/hmt-footer-bridge.php | eb4185636a69e797d1ca5094223421655683864d12261563f580d3d5d016c428 | a409a601595f72d9b1baa9b65a548b262c6a94cf37cc63dfaded0ed5dc0787bc |
| hmt-shared-design-shell/hmt-shared-design-shell.php | 83a0ec5d690df3b31c48198b7d3bbada90d91ec74ea502e2ab97dfa8145862e9 | 6902702c69e858066a65a3fc1c59e6c99cbc89d8e451966bc3ce23a6dcd87c69 |
| hmt-central-map/includes/central-bridge.php | d71ab1445e727328809fd1b94a3b3e38dc8044da41525f7b11b8299d879b152d | 7051e5cfc4fc66622afab227ca3bd9bbe307df45e6f7296602bef5184bb3e3bc |
| hmt-central-map/includes/media-security.php | 37b53e391c8effd0916cd12656567ea79d46d2bf1c6e4f9237867a1f514d9220 | 3c7ff972fe6c45485236e5e211610d8a782e39caf469d6c6ba8efa3b0f157a3f |
| hmt-central-map/frontend/map.js | 150c8fea3a3f95d01b1d2572b67be7df0711c44d59a23daf9633b4bbe7aba4b7 | bab26f13de7d3c40e041d472989f5e08418a0b6fb287ffa4730dc92c0df873df |

```json
[
  {
    "path": "hmt-footer-bridge/hmt-footer-bridge.php",
    "before_sha256": "eb4185636a69e797d1ca5094223421655683864d12261563f580d3d5d016c428",
    "after_sha256": "a409a601595f72d9b1baa9b65a548b262c6a94cf37cc63dfaded0ed5dc0787bc",
    "replacements": [
      {
        "old": "function hmt_footer_bridge_target(): bool {",
        "updated": "function hmt_footer_bridge_portable_lang(): string {\n    if (is_admin() || !is_page() || !class_exists('HMT_Central_Core')\n        || !method_exists('HMT_Central_Core', 'frontend_render_allowed')\n        || !HMT_Central_Core::frontend_render_allowed()\n        || !function_exists('pll_get_post_language')) return '';\n    $lang = pll_get_post_language((int) get_queried_object_id(), 'slug');\n    return in_array($lang, array('tr','en'), true) ? $lang : '';\n}\nfunction hmt_footer_bridge_privacy_id(): int {\n    return (int) get_option('wp_page_for_privacy_policy', 3) ?: 3;\n}\nfunction hmt_footer_bridge_target(): bool {",
        "count": 1
      },
      {
        "old": "    if (is_admin()) return false;\n    if (hmt_footer_bridge_shared_lang()",
        "updated": "    if (is_admin()) return false;\n    if (hmt_footer_bridge_portable_lang() !== '') return true;\n    if (hmt_footer_bridge_shared_lang()",
        "count": 1
      },
      {
        "old": "array(6984, 1200, 1202, 3, 2412, 2408)",
        "updated": "array(6984, 1200, 1202, hmt_footer_bridge_privacy_id(), 2412, 2408)",
        "count": 1
      },
      {
        "old": "    if ($lang === 'en') {\n        $pages = array",
        "updated": "    if ($lang === 'en') {\n        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return array();\n        $pages = array",
        "count": 1
      },
      {
        "old": "'Privacy Policy'=>3,",
        "updated": "'Privacy Policy'=>hmt_footer_bridge_privacy_id(),",
        "count": 1
      },
      {
        "old": "add_filter('the_content', static function($html){",
        "updated": "// Verified bilingual login routes on the portable frontend.\nadd_filter('hmt_ip_business_action_url', static function($url, $key, $lang) {\n    if ($key !== 'dashboard' || !in_array($lang, array('tr','en'), true)\n        || hmt_footer_bridge_portable_lang() === ''\n        || in_array($_GET['hmt_konu'] ?? '', array('holiday_planner','hospitals'), true)\n        || is_user_logged_in()\n        || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return $url;\n    $tr = get_page_by_path('sign-in-2', OBJECT, 'page');\n    if (!$tr || $tr->post_status !== 'publish' || $tr->post_password !== ''\n        || pll_get_post_language($tr->ID, 'slug') !== 'tr') return $url;\n    $id = $lang === 'en' ? (int) pll_get_post($tr->ID, 'en') : (int) $tr->ID;\n    $p = $id ? get_post($id) : null;\n    if (!$p || $p->post_type !== 'page' || $p->post_status !== 'publish' || $p->post_password !== ''\n        || pll_get_post_language($id, 'slug') !== $lang\n        || ($lang === 'en' && (int) pll_get_post($id, 'tr') !== (int) $tr->ID)) return $url;\n    $link = get_permalink($id);\n    return is_string($link) && strpos($link, trailingslashit(home_url('/'))) === 0 ? $link : $url;\n}, 20, 3);\nadd_filter('the_content', static function($html){",
        "count": 1
      },
      {
        "old": "    return hmt_footer_bridge_target() ? hmt_footer_bridge_apply((string)$html) : $html;",
        "updated": "    $portable_lang = hmt_footer_bridge_portable_lang();\n    if ($portable_lang !== '') return hmt_footer_bridge_apply((string)$html, $portable_lang);\n    return hmt_footer_bridge_target() ? hmt_footer_bridge_apply((string)$html) : $html;",
        "count": 1
      }
    ]
  },
  {
    "path": "hmt-shared-design-shell/hmt-shared-design-shell.php",
    "before_sha256": "83a0ec5d690df3b31c48198b7d3bbada90d91ec74ea502e2ab97dfa8145862e9",
    "after_sha256": "6902702c69e858066a65a3fc1c59e6c99cbc89d8e451966bc3ce23a6dcd87c69",
    "replacements": [
      {
        "old": "function hmt_shell_targets(): array {return array(1200,1202,3,2412,2408);}",
        "updated": "function hmt_shell_privacy_id(): int {return (int)get_option('wp_page_for_privacy_policy',3) ?: 3;}\nfunction hmt_shell_targets(): array {return array(1200,1202,hmt_shell_privacy_id(),2412,2408);}",
        "count": 1
      },
      {
        "old": "3=>'/en/privacy-policy/'",
        "updated": "hmt_shell_privacy_id()=>'/en/privacy-policy/'",
        "count": 1
      },
      {
        "old": "3=>'Gizlilik metnini oku'",
        "updated": "hmt_shell_privacy_id()=>'Gizlilik metnini oku'",
        "count": 1
      },
      {
        "old": "$account=esc_url(home_url('/kontrol-paneli/'));",
        "updated": "$account=esc_url(home_url('/sign-in-2/'));",
        "count": 1
      },
      {
        "old": "3=>array('title'=>'Gizlilik Politikası ve KVKK",
        "updated": "hmt_shell_privacy_id()=>array('title'=>'Gizlilik Politikası ve KVKK",
        "count": 1
      },
      {
        "old": "array(3,2412,2408)",
        "updated": "array(hmt_shell_privacy_id(),2412,2408)",
        "count": 2
      }
    ]
  },
  {
    "path": "hmt-central-map/includes/central-bridge.php",
    "before_sha256": "d71ab1445e727328809fd1b94a3b3e38dc8044da41525f7b11b8299d879b152d",
    "after_sha256": "7051e5cfc4fc66622afab227ca3bd9bbe307df45e6f7296602bef5184bb3e3bc",
    "replacements": [
      {
        "old": "function hmt_cmap_central_url($id, $lang) {",
        "updated": "// Local, read-only map URLs are permitted on explicitly enabled frontend sites,\n// including REST; management and write locks remain separate.\nfunction hmt_cmap_public_base_url() {\n    if ((string) get_option('hmt_frontend_render_enabled', '0') === '1') {\n        $home = rtrim((string) get_option('home'), '/');\n        $site = rtrim((string) get_option('siteurl'), '/');\n        $parts = wp_parse_url($home);\n        $request_host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));\n        if ($home === $site && is_array($parts)\n            && ($parts['scheme'] ?? '') === 'https'\n            && !empty($parts['host'])\n            && strtolower($parts['host']) === $request_host\n            && empty($parts['path'])\n            && !isset($parts['user']) && !isset($parts['pass'])\n            && !isset($parts['port']) && !isset($parts['query']) && !isset($parts['fragment'])) {\n            return $home;\n        }\n    }\n    return (is_callable(['HMT_Central_Core', 'staging_base_url']) ? HMT_Central_Core::staging_base_url() : null) ?? 'https://hellomyturkiye.com/hmt-test';\n}\nfunction hmt_cmap_central_url($id, $lang) {",
        "count": 1
      },
      {
        "old": "    $base = (is_callable(['HMT_Central_Core', 'staging_base_url']) ? HMT_Central_Core::staging_base_url() : null) ?? 'https://hellomyturkiye.com/hmt-test';",
        "updated": "    $base = hmt_cmap_public_base_url();",
        "count": 1
      }
    ]
  },
  {
    "path": "hmt-central-map/includes/media-security.php",
    "before_sha256": "37b53e391c8effd0916cd12656567ea79d46d2bf1c6e4f9237867a1f514d9220",
    "after_sha256": "3c7ff972fe6c45485236e5e211610d8a782e39caf469d6c6ba8efa3b0f157a3f",
    "replacements": [
      {
        "old": "    $base = (is_callable(['HMT_Central_Core', 'staging_base_url']) ? HMT_Central_Core::staging_base_url() : null) ?? 'https://hellomyturkiye.com/hmt-test';",
        "updated": "    $base = hmt_cmap_public_base_url();",
        "count": 1
      }
    ]
  },
  {
    "path": "hmt-central-map/frontend/map.js",
    "before_sha256": "150c8fea3a3f95d01b1d2572b67be7df0711c44d59a23daf9633b4bbe7aba4b7",
    "after_sha256": "bab26f13de7d3c40e041d472989f5e08418a0b6fb287ffa4730dc92c0df873df",
    "replacements": [
      {
        "old": "    const migrated = location.origin === \"https://staging.hellomyturkiye.com\";\n    const origin = migrated ? location.origin : \"https://hellomyturkiye.com\";\n    const path = migrated ? /^\\/(?:sehirler|en\\/cities)\\/[^/]+\\/$/ : /^\\/hmt-test\\/(?:sehirler|en\\/cities)\\/[^/]+\\/$/;",
        "updated": "    const origin = location.origin;\n    const legacy = location.pathname.startsWith(\"/hmt-test/\");\n    const path = legacy ? /^\\/hmt-test\\/(?:sehirler|en\\/cities)\\/[a-z0-9-]+\\/$/ : /^\\/(?:sehirler|en\\/cities)\\/[a-z0-9-]+\\/$/;",
        "count": 1
      },
      {
        "old": "credentials: \"omit\",",
        "updated": "credentials: \"same-origin\",",
        "count": 1
      }
    ]
  }
]
```

## Sonraki sıra
- Haritada Düzce ve İstanbul Keşfet bağlantısı, doğru il ve dil; sürümsüz statik JS nedeniyle gerekirse önbellek kontrolü.
- Asistanın ve merkezî aramanın bağımlılıklarını güvenli şekilde tamamla; gerçek hizmet yapılandırması ayrı. İki sistemin ön yüz ve yönetim kurallarını ayır, güvenliği kaldırma.
- Ulusal Ana Sayfa ve Şehirler TR/EN kabulüne devam. İl kapakları, İlçe, 15 konu, banner, foto/video ve Tasarım Merkezi yönetimini gerçek görünümde kontrol et. Önceki 162 sayfayı, 594 içeriği veya onaylı diğer veri ve fotoğrafları yeniden taşıma.
- OpenCode R2.1'i salt okunur kaynak referansı olarak sakla. R3 karşılaştırması yalnız eksik/farklı/hatalı izin/yanlış dil veya kimlikleri listelemeli; bilinçli Preview değişikliğini staging sürümüyle ezmemeli. R2.1'den kapsam dışı işlevlere dair kesin iddia çıkarma. 84 URL raporu yeniden taranmayacak.
- Canlıya geçiş ve gerçek işletme aktarımı bu aşamada onaylanmadı. Parola koruması ayrıca ziyaretçi oturumu kapalı gerçek tarayıcıda doğrulanmalı; gizli bilgiyi depoya koyma.
