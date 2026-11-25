# Görev 9B — Merkezî SEO kurulum öncesi doğrulama

25 Kasım 2026 · Aday 0.1.0 / [ffd1a76](https://github.com/duranberna1993-cmyk/hello-my-turkiye/commit/ffd1a76c2940984d582e0e0bad0715b2201aab30) · **Yerel uyumluluk geçti. Sunucudaki PHP byte eşitliği ve gerçek hook izi açık.**

## Kaynak araması ve kanıt derecesi

- Çalışma dosyaları ve **30 ZIP** tarandı. Diş Sağlığı PHP’si içeren tek ZIP 1.0.0. Kitaplıkta isimle bulunan tek Diş Sağlığı ZIP’i de 1.0.0. Jetpack yedek durum sorgusu staging `258759328` için veri sunmadı (`no_site_found`). Daha önce staging WordPress eklenti düzenleyicisi salt okunur kaynak isteğini reddetti.
- GitHub’da iki aday dizin altı dalda sorgulandı. **1.0.1 PHP’si bulundu.** [Kaynak](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/ffd1a76c2940984d582e0e0bad0715b2201aab30/plugins/hmt-dentistry-zonguldak/hmt-dentistry-zonguldak.php), denetim, merkezî geliştirme ve saha geliştirme dallarında aynı blob `04dc155487f53b4b4a50a5d196704a34a3b4c2fa`. SHA-256 `e4224a6c8de626eeab07b06c21e676ba9b3f324284d1202fc3222f93992c328b`.
- Staging envanterinde Diş Sağlığı **1.0.1**, Rank Math **1.0.283**, ThinkRank **2.23.1**, Merkezî Kayıt **0.4.17** ve SVG Map koruması **0.1.0** etkin. Merkezî SEO adayı kurulu/etkin değil.
- Önceden alınan kurulu `dentistry.css?ver=1.0.1` Git blob `a665a33955dfc952d01c58f94d47e9a0b1bbb75e` ile bayt düzeyinde eşleşti. Diş Sağlığı TR arşiv HTML’sindeki dokuz maddelik, konuya özel JSON-LD, GitHub 1.0.1 PHP callback’inden yerelde üretilen şemayla yapısal olarak tamamen eşleşti. Bu güçlü bir davranış eşleşmesi. **Sunucudaki PHP dosyasının birebir kopyası alınamadı.** CSS ve çıktının eşleşmesi PHP dosya hash’ini ya da bütün etkin hook’ların sırasını kanıtlamaz.

## Renderer ve çıktı sırası

| Katman | Kaynaktan ve kayıtlı çıktıdan doğrulanan |
| --- | --- |
| Merkezî Kayıt konu SEO | `hmt-central-registry.php:44` üzerinde `wp` öncelik **20** ile konu kaydını kurar. `includes/class-hmt-topic-seo.php` Rank Math ve ThinkRank canonical ile Polylang hreflang’ı konuya eşler. Açıklama çıktı denetimi `wp_head` öncelik **0**. |
| Diş Sağlığı 1.0.1, GitHub | `hmt_dentistry_zonguldak_target()` **11–14** yalnız 6984 ve `dentistry`. Rank Math title/description/canonical filtreleri **21–23**, öncelik **99**. Konu şeması `wp_head` **24–43**, öncelik **50**. `template_redirect` **45**, öncelik **0** ile `hmt_dentistry_zonguldak_clean_head()` tamponunu açar. Callback **46–66** seçili metaları temizleyip konu meta ve canonical’ı tekrar yazar. Twitter title/card ve OG locale/site adı filtreden geçmeye devam ettiği için tekrarlar açık kalır. |
| Diş Sağlığı TR gerçek çıktı | 1.0.1 kaynak **69–75** üzerinden `plugins_loaded` varsayılan **10** ile `HMT_Registry_Health_First_Content::register()` ve `first-render.json` bağlanır. [Merkezî renderer](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/ffd1a76c2940984d582e0e0bad0715b2201aab30/hmt-central-registry/includes/class-hmt-health-first-content.php) **8–26** doğrulanmış ana içerikte `the_content` öncelik **PHP_INT_MAX**. Başarıyla dönüşürse istemci JS’si dequeue edilir. Kayıtlı TR HTML’de `data-hmt-guide-first="dentistry"`, manifestle eşleşen kapak ve ALT, üç mevcut Core işletme kartı ve yüklenmeyen fallback `dentistry.js` gözlendi. |
| EN gerçek çıktı | 6985, Dolayısıyla TR'ye özgü 1.0.1 callback’i ve renderer koşulu çalışmaz. Kayıtlı EN HTML’de first-render işareti ve Diş Sağlığı şema bloğu yok, Core hareketli hero var. Doğru kapak mevcut, ALT İngilizce. Dizin 0 kart. |
| Rank Math ve ThinkRank | Mac/HTTP çıktı işaretleri iki üreticinin aynı yanıta yazdığını gösterdi. Açıklama, canonical ve sosyal son etiketler TR'de legacy temizleyicinin sözleşmesine uyuyor. Kullanıcıya açık tekrarlanan etiketlerin kaynak blokları ayrıldı. Kurulu WordPress’te tüm callback’ler, öncelikler ve etkin eklentilerin gerçek runtime sırası izlenmedi. |
| Merkezi aday | `template_redirect` **-10000** ile dış tampon. TR’de GitHub 1.0.1’in **0** callback’i içte kalır, içten dışa flush sırasında önce Diş Sağlığı temizler, sonra aday son çıktıyı normalleştirir. EN’de aday tek konu tamponu. Bu sıra yerel PHP regresyonuyla geçti. Sunucudaki gerçek runtime için henüz ölçüm yok. |

## Uyumluluk kontrolleri

- PHP 7.4 yerelde **GitHub 1.0.1 dosyasının kendisi** ile aday beraber yüklendi. Hook öncelikleri, TR’de çift/EN’de tek tampon, iç-dış temizleme, konu şeması ve `nofollow, noindex` geçti. Ayrı testte beş kapsam dışı bağlam byte düzeyinde değişmedi. Bu test eklenti kaynaklarını çağırır, WordPress çalışma ortamını minimal stub ile taklit eder.
- Rank Math ve ThinkRank için devre dışı bırakma ya da genel filtre kaldırma kodu yok. Aday merkezî il → konu → dil profil tablosundan çalışıyor. Yeni il için ayrı eklenti gerekmez. Her yeni rota için sayfa/dil eşlemesi ayrı kanıtlanıp profile eklenmeli.
- İşletme adları ve kimlikleri adayda sabit değil. Mevcut `hmtfood__card` HTML’sinden okunur. Deneme kopyasında bir kart başlığı değiştirildiğinde ItemList de değişti. Bu, mevcut renderer/merkezî veri hattının **dolaylı** tüketimidir. Aday veritabanını sorgulamaz, yeni veri deposu açmaz veya EN için kayıt uydurmaz. Core arşivindeki `includes/integrations.php:21–47` Directorist yayımlanmış kayıt ve kategori/konum sorgusunu gösterir. Kurulu sitede kartların bu çağrıdan mı yoksa başka etkin merkezî veri köprüsünden mi geldiğine dair runtime stack elde edilmedi.
- Karşılıklı TR/EN hreflang, canonical, test robots, ayrı kapak ve konu şeması için önceki gerçek HTML tekrarları yeniden geçti. Tasarım için aynı yerel karşılaştırma, 390/768/1440 px’de hero başlığının H2→H1 olmasına rağmen ölçülen kutu ve tipografi eşitliğini gösterdi. Gövde, iki başlık etiketi dışındaki byte’larda aynı. Gerçek kurulu adayın tarayıcı kabulü değildir.

## Eksik sunucu kopyası için kesin göreli yol

cPanel **Dosya Yöneticisi**’nde ana alan adının belge kökünden:

```text
hmt-test/wp-content/plugins/hmt-dentistry-zonguldak/
hmt-test/wp-content/plugins/hmt-dentistry-zonguldak/hmt-dentistry-zonguldak.php
hmt-test/wp-content/plugins/hmt-dentistry-zonguldak/first-render.json
```

cPanel’de doğrulanan belge kökü `public_html` ise tam gösterilen yolların başına `public_html/` gelir. `/hmt-test/` kurulum kökünden gidilirse yol doğrudan `wp-content/plugins/hmt-dentistry-zonguldak/` ile başlar. Fiziksel sunucu kullanıcı dizini tahmin edilmedi. Sadece **İndir** kullanın. Dosya Yöneticisi klasörü doğrudan indiremiyorsa içindeki PHP ve JSON’u tek tek indirin. Sunucuda arşiv yaratmak, dosyayı düzenlemek, izin değiştirmek, eklentiyi etkinleştirmek veya yedeği geri yüklemek gerekmez. PHP dosyasının yerel `shasum -a 256 hmt-dentistry-zonguldak.php` sonucunu yukarıdaki GitHub özetiyle karşılaştırın. JSON referansı SHA-256 `4308de24724f0729ba28784b0b3310c282944b3dd154c805b15f7e36181f1c42`.

**Kurulum kararı:** Aday GitHub 1.0.1 ile yerelde uyumlu ve staging çıktıları o sürümle tutarlı. Sunucu PHP hash’i ve gerçek hook zinciri henüz doğrulanmadığı için kurulum öncesi kapı açık kalıyor. Bu görevde WordPress’e paket yüklenmedi, etkinleştirme yapılmadı ve kapsam dışı sayfalara istek gönderilmedi.
