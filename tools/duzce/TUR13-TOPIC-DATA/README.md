# TUR 13 — DÜZCE KONU VERİ ADAYLARI

Kaynak: `tools/duzce/TUR13-DUZCE-EDITORIAL-SOURCES.json` (commit adef030; 21 kaynak sayfa,
82 gezilecek yer kaydı, 185 fotoğraf referansı). Üretim: mekanik segmentasyon (chrome
filtresi + başlık hizalama); hiçbir olgu, istatistik veya işletme uydurulmadı.

## Durum

Bu dosyalar **adaydır**: runtime `data/` dizinine kopyalanmamıştır, shared_guide açılmamıştır,
sunucuya kurulum yapılmamıştır. ChatGPT bağımsız denetimi ve kullanıcı onayı sonrası
`plugins/hmt-central-core/modules/integrated-pilot/data/` altına Bartın deseniyle taşınır.

## Dosyalar ve Bartın sözleşmesi karşılıkları

| Dosya | Bartın sözleşmesi | TR bölümler | Kalıcı ID deseni |
|---|---|---|---|
| history.json | `data/history/bartin.json` (hmt-history-city-v1) | 120 bölüm | `81-history-NNN` |
| transport.json | `data/transport/part-01.json` cities.bartin (shard) | 45 bölüm | `81-transport-NNN` |
| shopping.json | `data/shopping/part-01.json` cities.bartin (shard) | 33 bölüm | `81-shopping-NNN` |
| education.json | `data/education/bartin.json` (hmt-education-city-v2) | 40 bölüm | `81-education-NNN` |
| events.json | `data/events/bartin.json` (hmt-events-city-v1) | 6 panel + 31 deneyim bölümü | `81-events-NNN` |
| beaches.json | `data/beaches/bartin.json` (hmt-beaches-city-v1, coastal) | 53 story | `81-beaches-story-NNN` |
| sports.json | `data/sports/bartin.json` (sayfa şeması, {tr,en} ikili alanlar) | 14 branş kartı + 76 kaynak bölümü | `81-sports-NNN` |
| about.json | `data/about/bartin.json` (sayfa şeması) | 65+ kaynak bölümü | `81-about-NNN` |
| economy.json | `data/economy/bartin.json` (sayfa şeması) | kaynak bölümleri | `81-economy-NNN` |
| municipality.json | `data/municipality/bartin.json` (sayfa şeması, plate 81) | kaynak bölümleri | `81-municipality-NNN` |
| places.json | `data/places/bartin.json` (hmt-places-city-v1) | 82 kayıt | `81-places-RNNN` |
| restaurants.json | bilinçli boş (kaynak gövdesi yok; işletme uydurulmaz) | — | — |
| accommodation.json | bilinçli boş (kaynak gövdesi yok; işletme uydurulmaz) | — | — |

## Kalıcı kimlik kuralları

- Kayıt kimlikleri dosyada dondurulmuştur (`81-<topic>-NNN`); TR ve EN aynı kimliği kullanır
  (en aynasında id korunur). Sıra numarası, başlık, dosya adı, dil ve fotoğraf URL'si kimlik değildir.
- Kimlikler editoryal kabulden sonra **yeniden üretilemez**; kaynak sırası değişse bile mevcut
  ID'ler sabit kalır, yeni kayıtlar yeni ID alır.
- Panel ile renderer aynı kimlik alanını kullanır (Bartın'da `id` alanının tüketildiği sağlayıcı
  zinciriyle uyumlu).

## TR/EN eşitlik durumu

- **Tur 13 son aşama güncellemesi:** TR özgün metinlerin tamamı EN'ye çevrildi; dolu TR / boş EN
  çifti kalmadı (doğrulama taraması: 0). Tüm 11 dosyada `tur13_candidate_meta.en_status:
  translated_pending_review` (editoryal onay bekler; uydurma içerik yoktur).
- places.json, Bartın'ın gerçek sözleşmesine dönüştürüldü: `{schema, province, total, records[],
  editorial}`; record alanları `{id, name, district, category, description_tr, description_en,
  source_row, distance_as_written, photo_candidate, photo_shared_by_source_rows, verified}`.
  Kategori dağılımı: history 5, museum 1, culture 10, nature 66. `81-places-RNNN` kimlikleri korundu.
- history/events/beaches/education kök şema alanları Bartın verisiyle karşılaştırılarak tamamlandı
  (`schema`, `province`, beaches `coastal:true`, education `faq/numbers/seo/travel` — değer
  uydurulmadan Bartın türlerinde boş).
- economy/sports/about/municipality renderer'ın tükettiği gerçek alanlara yerleştirildi
  (`section_A_hero`, facilities 7 kart, rakamlar 8 stats, osb 5 district, sanayi 9 İSO kartı,
  about facts/events/cards/districts, municipality B/C/F/G/H/I bölümleri); `meta`'ya renderer
  alanları eklendi (`city_slug/city_name/languages`, municipality `province/plate:81`).
- Etkinlik kartları (`tr.cards`) bilinçli boştur: Düzce kaynağında tarih/mekân içeren gerçek
  etkinlik kaydı yoktur; uydurma yapılmaz. Paneller ve 31 deneyim bölümü TR+EN doludur.

## Doğrulanmamış içerik işaretlemesi

- Tüm dosyalarda `content_status: unverified_source_segmentation`; kaynak durumu
  `published_in_export_unverified_facts` aynen taşınır.
- `photo_references` içindeki 185 fotoğraf referansı `verified:false` ile korunur; renderer
  `image_file` alanına, medya repo dizinine yerleştirilip içerik/lisans onayı verilmeden yazılmaz.
- Sayısal yapılar (economy stats/bars, plaj tesis öznitelikleri, etkinlik tarih/durum kartları)
- Diğer bilinçli boşlar: sports hero background_photo ve kart icon/url'leri, economy filyos
  photo_*, about feature/photo_strip, municipality B left_column (başkan fotoğrafı yok),
  E callout_box+cards, F left_grid/right_showcase, G/I button URL'leri (yalnız `duzce.bel.tr`
  resmî alan adı kaynakta URL yokken kullanılmıştır), history hero image_file (doğrulanmış kapak
  fotoğrafı yok), restaurants/accommodation stub'ları.
  bağımsız doğrulama olmadığından bilinçli boştur; metinler `source_sections` altında aynen saklanır.
- Chrome (sayfa mobilyası) metinleri 5+ sayfada tekrar eden 11 dize olarak filtrelenmiştir;
  emoji süslemeleri bölüm `source_motifs` alanında ayrı tutulur.

## Kapsam dışı

- Sağlık işletme/dizin kayıtları (medical, pharmacies, private_clinics, dentistry, psychology,
  opticians, hearing_aids): sonraki aşama — kaynak notuna göre ayrı özel dışa aktarımda.
- Tatil Planlayıcı, Directorist, Polylang: dokunulmadı.
- Zonguldak ve Bartın veri dosyaları: değiştirilmedi.
