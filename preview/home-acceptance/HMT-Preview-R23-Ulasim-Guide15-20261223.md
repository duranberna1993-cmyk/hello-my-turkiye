# HMT Preview — R23 Düzce Ulaşım fotoğrafları ve 15 ortak konu kartı

22–23 Aralık 2026, Türkiye saati. Önceki [R22 devir kaydı](HMT-Preview-R22-Isletme-Aktarim-Devir-20261222.md) devamıdır. Değişiklikler yalnız Preview üzerinde yapıldı; Staging kaynakları salt okunur, canlıya dokunulmadı. Work/Codex kullanılmadı. Kullanıcı terminal sonuçlarıyla doğrulandı.

## 1. Düzce Ulaşım — 5 eksik fotoğraf

Tarayıcı DOM/ağ çıktısı: önce 2 HTTP 404; sayfanın aşağısındaki 3 tembel yüklenen görsel de sonradan 404 verdi. İlk iki dosya aktarımından sonra diğer üçü ayrıca bulundu. 20 img öğesinin bir kısmı WP emoji ve yönetici avatarı; gerçek fotoğrafların tamamına bakılmalıdır. Alt etiketler ve yerel kaynak yolları korundu.

| uploads göreli yol | Doğrulanan staging kaynak SHA-256 |
| --- | --- |
| 2026/11/hmt-zonguldak-ulasim-kullanici-havalimani.webp | a946cc04bdd944bdea32e84fa3c1a79aae2e00ea7a16aabab1867b9992e76f04 |
| 2026/12/duzce-akcakoca-ceneviz-kalesi.webp | 0a2f681ceb64f8000ed51b6d28512d583a27b442962c98278a105d19e5aa0de7 |
| 2026/12/duzce-guzeldere-selalesi.jpeg | cf2f7cdde05c27b7c7bacc7b69ca16612cfbace7dc7ad5f53d2fd482df5bf3d6 |
| 2026/11/hmt-ulasim-taksi-gercek-turkiye-pexels-7487218.jpg | 8f92f48f3df5b243e0a36b50c9630d302d3fc6af289c68326368c2d806caf9c8 |
| 2026/11/hmt-ulasim-arac-kiralama-anahtar-teslim-pexels-97079.jpg | 6cc558ae3425d460b0a31e117287ea78f89f820df178b81e7d2040180ad6da34 |

Çaycuma Havalimanı görseli Düzce ulaşım içeriğinin bölgesel aktarma seçeneği olarak onaylı referansıdır; başka şehrin fotoğrafının yanlışlıkla atanması değildir. Taksi ve araç kiralama görselleri kaynakta temsili olarak etiketlenmiştir.

İki aşamada PREVIEW OK, DUZCE_2_FOTO_OK ve DUZCE_3_FOTO_OK çıktı. Kaynakların varlığı, gerçek dosya yolları ve boyut sınırı kontrol edildi; mevcut hedefe yazma yasaklandı. Geçici kopya ile kaynak ve hedef byte karşılaştırması başarılı. Yalnız beş yeni eksik dosya, 0644; veritabanı veya başka fotoğraf değişmedi. Geri alma gerekirse yalnız eklenen bu dosyalar hash eşleşiyorsa kaldırılabilir; mevcut dosyalar etkilenmez. Kullanıcı 23 Aralık 00.09'da tüm fotoğrafları kabul etti.

## 2. 15 konu kartı — kök neden ve çözüm

Staging tarayıcı DOM: `hmt-guide15__grid`, `hmt-guide15__card`, konuya özel SVG, alt açıklama ve Sağlık & Yaşam. Preview DOM: `hmtmotion__compact-topics`, yıldız simgeli discover-card ve bazı kartlarda pending nokta. Kaynak dosya karşılaştırması ile Preview'deki `$allow_main15` koşulunun yalnız ana sayfayı (`$topic === ''`) kabul ettiği, eski menüde eksik linkler olduğunda yeni işleyicinin ayrıca geri çekilebildiği görüldü. Yeni görsel kod mevcut; yeniden yazılmadı.

Değişen tek kaynak: `wp-content/plugins/hmt-central-registry/includes/class-hmt-guide-navigation.php`.
- Staging SHA-256 (değişmedi): `b0fd123b9a36a2f723969874579a5c52578cbb271f0ed9312d2bc1fc2bb7d372`.
- Preview eski SHA-256: `53ad5067c22946c16c776baa30a3af22f641edb2b002675c4fd8fc4ae7e7c47e`.
- Preview kurulu SHA-256: `36dc3e4cdb331d67eece81fae1031fa64268b4212a45fe4d429edf345ba8aeb8`.

Yapılan kod değişiklikleri:
1. `$portable_topic15` koşulu `!$staging && !$physical && !$places_root`, `$province !== 'zonguldak'`, boş olmayan ve hospitals dışındaki konu, mevcut `HMT_Central_Core::frontend_render_allowed()`, sayfanın doğru dilde doğrulanmış il kök ID'si ile birebir eşleşmesi, pozitif translation_id ve mevcut navigation capability ile sınırlı. Mevcut `$allow_main15` koşuluna bu güvenli rota eklenir.
2. Mevcut ob_start closure yakalamasına parametre eklenir ve `replace(..., bool $portable_topic15 = false)` fonksiyonuna taşınır; diğer çağıranların davranışı aynı.
3. Var olan Recovery dalının öncesinde portable rota için sadece doğru 15 kart sayısı, `hmtmotion__compact-topics`, 15 `hmtmotion__discover-card-mark`, kendi kök URL'si şartı sağlanırsa eski blok değiştirilir. Mevcut `legacy_links` ile aynı host, kök ve dil kapsamındaki bağlantılar korunur. Boş/ilgisiz bağlantı kümesinde eski HTML bırakılır. Yeni `self::render` ile mevcut SVG ve alt açıklamalar gösterilir; doğrulanmamış URL üretilmez. Eksik linklerin kartları `Rehber hazırlanıyor / Guide in preparation` olarak kalır.

Kodun kesin eklenen portable dalı:

```php
        if ($portable_topic15 && $allow_main15) {
            if (count($config['main']) !== 15
                || strpos($old, 'hmtmotion__compact-topics') === false
                || substr_count($old, 'class="hmtmotion__discover-card-mark"') !== 15) return $html;
            $root = (int) HMT_Registry::verified_page_id($province, $lang);
            if (!$root || get_permalink($root) !== $base) return $html;
            $urls = self::legacy_links($old, $base, $config['main'], $province, $lang);
            if (empty($urls)) return $html;
            $new = self::render($id, $province, $lang, $topic, $config['main'], $urls, $catalogue);
            return substr_replace($html, $new, $start, $end - $start);
        }
```

Yeni işleyici yalnız mevcut güvenlik kapısı ve kayıtlı ortak kök sorgu rotalarına bağlıdır. Fiziksel alt sayfalar, Zonguldak, hastaneler ve ana sayfa tasarımı için genişletilmedi. Tüm 81 ilin tüm alt sayfaları kabul edildi diye raporlanmamalı; kapsam dahilindeki ortak rotalarda tek merkezî çözüm, diğer rotalarda ayrı kabul gerekli. Eksik içerik bağlantıları seçici aktarım sırasında çözülür; tasarım değişiklikleri ile veri aktarımı bağımsızdır.

Kurulum: bir dosya orijinali web kökü dışında yedeklendi, aday PHP 8.3 lint başarılı, eski hash yeniden kontrol edildi, izin/sahip/kullanıcı/dosya sistemi eşitliği doğrulandı, aday atomik değiştirildi, son lint ve hash başarılı. Terminal `GUIDE15_PREVIEW_OK` 00.14. Kullanıcı TR/EN Düzce Ulaşım kontrol bağlantılarından sonra 00.15'te "tammadir" dedi. Bu kullanıcı kabulüdür; bağımsız tüm ülke tarayıcı testi yapılmadı. Önceki yedekten yalnız değiştirilmiş tek dosyayı (güncel hash uyuşuyorsa) geri al. Güncel kurulu dosyanın tam içeriği burada saklanmadı; belgenin kendisi sunucu/DB yedeği değildir.

## 3. Sıradaki

- R22'de kalan EN Tatil Planlayıcı gerçek plan üretimi (Zonguldak TR dört günlük plan ve 30 rota daha önce kabul edildi).
- Diğer onaylı konu içerikleri ve gerekli medyanın staging ile seçici, dar kapsam karşılaştırması. Kartların `pending` olması gerçek hedef hazır değilse doğru; hedef aktifleşince bağlantı kabulü yap.
- İşletme, arama/asistan, affiliate, banner ve kalan modül kabulü; 162 ana sayfa, TR/EN, SEO/301 ve canlı uyumluluğu. Aynı başarılı fotoğraf/kart işini yeniden yapma.
- Yeni Preview dosyaları ve veritabanı eşleşen güncel yedeğini güvenle al; 20 Aralık arşivi son değişiklikleri içermez. Staging ve canlıya dokunma.
