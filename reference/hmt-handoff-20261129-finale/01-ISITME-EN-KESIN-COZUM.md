# İşitme EN — Kesin çözüm

**Kurulum:** `staging.hellomyturkiye.com`, fiziksel kök `/home/hellomyt/public_html/hmt-test`, DB `hellomyt_hmttest`, önek `wpjm_`. EN şehir #6985, TR #6984. Rota `/en/cities/zonguldak/?hmt_konu=hearing_aids`.

**İlk ret:** `wp_enqueue_scripts` öncelik 2000’de `source_path()` doğru EN JSON’u buldu, `load_layout()` null döndü. `the_content` içinde ana loop’taki 38.624 baytlık Core içeriğine de aynı ret uygulandı; giriş, çıkış ve son gözlemde tasarım işareti yoktu. Boş içerikle loop dışında görülen ayrı `guard=false` çağrısı asıl sayfa render’ı değildi.

**CLI / HTTP farkı:** CLI EN bağlamında `LOAD_LAYOUT=PASS` gözlenmişti. Anahtarlı HTTP, LiteSpeed PHP 8.3.37, DOM etkin ve aynı kaynak hash’leriyle false döndü. Reflection iki İşitme callback’inin doğru dosya ve kaynakla kaydını gösterdi. Disk hash’i ve OPcache gözlemi tek başına bytecode kanıtı sayılmadı. HTTP içinde ikinci ölçümde iki token çözülmeden kaldı. JSON ayrıştırması, şema ve i18n geçti.

| Slug | Web isteğinde `url_to_postid()` | Gerçek TR sayfası | Doğrulanmış EN çevirisi |
| --- | ---: | ---: | ---: |
| iletisim | 1535 | 1202 | 1535 |
| listeleme-ekle | 2780 | 1917 | 2780 |

Aktif EN HTTP bağlamında URL üzerinden çözüm zaten EN kimliği veriyordu. Kod bunu TR başlangıcı sanıyordu. `pll_get_post($en_id, 'tr')` sonucu gerçek TR kimliği olunca geri eşleme ilk kimliğe eşit çıkmıyor ve token korunuyordu. `pll_home_url('tr')` ile oluşturulan aynı URL de web ölçümünde EN kimliğine gitti. Hangi Polylang iç filtresinin dönüşü yaptığı ayrıca izlenmedi. Daha erken görülen `sign-in-2` sorunu bu kurulumda zaten giderilmişti.

## Değişen satırlar

| Yeni dosyada | İşlev |
| --- | --- |
| 170 | `load_layout()`, `replace_links()` çağrısına konuyu geçirir. |
| 215 | İsteğe bağlı `$topic` mevcut çağrılarla uyumu korur. EN dışındaki erken dönüş aynıdır. |
| 233–237 | Sayfa token’ı callback’i `$topic` alır; eski URL çözümü diğer konular için devam eder. |
| 238–249 | Sadece `hearing_aids` ve iki slug. `get_page_by_path()` ile gerçek sayfa kaydı bulunur. Kimlik, yayımlanmış/parolasız durum ve TR dili doğrulanır. Uyuşmazsa belirteç kalır. |
| 250–255 | Mevcut karşılıklı Polylang çeviri koşulu korunur. |
| 256–263 | Sadece dar kapsam için EN kaydın sayfa türü, yayımlanmış/parolasız oluşu ve EN dili ayrıca doğrulanır. |
| Son adım | Mevcut permalink ve URL kaçış mantığı kullanılır. Başarılı yüklemede normal CSS ve SSR yolu açılır. |

Tam kaynak ve gerçek diff pakette. Eski SHA-256 `2c799e5781a54ac56be0a33692bd9dc5b2791d5ceed8e9502f075adba2e5a351`. Kurulu SHA-256 `fc7d062d46e275fbf07ddd4254bb30e41e95fd96e3c8cfcdbc5d5017501ca360`. İşitme EN JSON SHA-256 `92e5e4bf8b0029bc75ffa09de0637ee177d56fade851d21ba0f67881c87c7f30`. JSON, katalog, üyelik ve sahiplenme kayıtları bu düzeltmede değiştirilmedi.

`teshis-kodlari/` iki tam PHP probunu ve geçici çalıştırma sarmalayıcısını içerir. `testler/01-*` ve `02-*` önceki gerçek çalışma zamanı kayıtlarıdır. Bu devirde yeniden alınmadılar.
