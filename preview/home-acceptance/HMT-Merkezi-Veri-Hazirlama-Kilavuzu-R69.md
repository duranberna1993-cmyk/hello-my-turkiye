# Hello My Türkiye — Merkezî veri hazırlama kılavuzu (R69)
## Amaç
81 il; 15 ana konu + 7 Sağlık & Yaşam alt konusu; her biri TR/EN. Ortak motor ve ortak tasarım kullanılır. Şehir özel PHP/CSS/JS, eklenti, sayfa ID'si, staging/preview URL'si, eski /hmt-test/ yolları veya şehirye özgü çalışma şartı eklenmez.
Bu kılavuz **yeni veri hazırlamak** içindir; kod kurulumu veya içerik yayınlama yetkisi vermez.

## Referansı edin
HMT Merkezî Veri Aktarımı panelinden onaylı bir il/konunun JSON referansını indir. Zonguldak tüm konuların örneğidir; Bartın/Bolu/Düzce de kabul edilen konu verilerinde örnek olabilir. Referansın alanlarını ve ortak yerleşimini kullan; metnini, görselini, işletmesini, ilçe adını, rotasını ya da medyaya ait sayısal ID'yi farklı ile kopyalama. Eski referanslar bazı doğrulama alanlarını içermeyebilir; yeni pakette aşağıdaki zorunlu alanları tamamla.

## Taşıma zarfı (tek JSON)
```json
{
  "schema": "hmt-multi-city-v1",
  "datasets": [
    {
      "topic": "places",
      "province": "<registry-il-slug>",
      "payload": {
        "schema": "hmt-places-city-v1",
        "province": "<registry-il-slug>",
        "records": []
      }
    }
  ]
}
```
Bu boş örnek yalnız yapı açıklamak içindir, yüklenebilir gerçek içerik değildir. Bir dosya birden fazla il ve konu içerebilir; il/konu çiftini tekrarlama. Her payload kendi mevcut konu biçimini kullanır. Registry'deki gerçek il slug'ı, ilçe adları ve iki dil çifti esas alınır. Türkiye çapında tek dosya şart değil: 8 MiB dosya, 1 MiB il/konu yeni içerik, 1215 zarf grubu, 6500 gezi kaydı, 81 gezi il grubu ve 12 saniye önizleme bütçeleri vardır. Büyük işi küçük konu/il gruplarına ayır ve hosting'i yorma.

## Konu anahtarları ve yeni veri
| Anahtar | Yapı / zorunlu kısımlar |
|---|---|
| places | hmt-places-city-v1, province, records, mevcut referansın editorial alanları |
| holiday_planner | Referansın city, names, planner, layout, keywords, areas, routes, topic alanları ve rota doğrulayıcısı. Gerçek iki dilli rota ve yer kimlikleri. |
| events | hmt-events-city-v1, province ve tr/en; hero_title, hero_lead, cards |
| restaurants | tr/en ayrı native JSON; iki tarafta province, language, hero, editorial, schema_version=1 |
| accommodation | tr/en ayrı native JSON; province, language, hero, editorial |
| beaches | Kıyı: hmt-beaches-city-v1, province, coastal=true, tr/en hero/featured; Registry kıyı listesini kullan. İç il: hmt-inland-nature-v1, province, coastal=false, record_ids (önceden mevcut olan aynı ile ait nature kategori kayıtları). |
| transport | schema=1, province, tr/en; her dil 15 özgün kimlikli sections (id,title,paras,tag,icon,links), 6 faqs, 4 tips, 6 facts, 9 photos; name,summary,intro,lead |
| history | hmt-history-city-v1, province, tr/en, sections |
| shopping | tr/en ayrı native JSON; province, language, hero, chapters |
| education | province, schema_version ve tr/en sections; referanstaki gerçek bölüm biçimi |
| economy | meta.city veya meta.city_slug, section_A_hero, section_osb, section_sanayi; mevcut çift dil biçimi |
| municipality | meta.province, section_A_hero, section_C_direct_services, section_G_municipalities; mevcut çift dil biçimi |
| sports | meta.province, section_A_hero, section_branches, section_facilities, section_districts; mevcut çift dil biçimi |
| about | meta.province, section_A_hero, section_intro, section_history, section_districts; mevcut çift dil biçimi |
| health, medical, pharmacies, private_clinics, psychology, opticians, hearing_aids, dentistry | hmt-health-layout-v1, province, topic, tr, en ve yeni içerik için gerçek HTTPS sources dizisi. Referanstaki ilgili şablon biçimine uy; ilçeler yalnız ilgili ilin sağlık verisine ait. |

### Gezilecek yerler
Her gerçek nokta tek kayıt. Zorunlu: id, name, district, category, description_tr, description_en. Yeni kayıt ili belirgin olsun; sabit benzersiz ASCII kimlik kullan (yeni il örneği: il plaka numarası + places + sıra; mevcut ilde mevcut kayıtların kimlik düzenini koru). En az bir doğrulanmış HTTPS source veya source_urls/admission_url. Varsa transport_url HTTPS ve gerçekten doğrulanmış olmalı. Uydurma mesafe, ücret, açık olma saati, erişim veya fotoğraf kimliği ekleme. Kategori mevcut referans ve Registry ile uyumlu olsun. Fotoğraf yoksa boş bırak; başka ile ait fotoğraf kullanılmaz.

### Sağlık
Ana Sağlık & Yaşam ve yedi alt rehber; **hospitals bağımsız konu/sayfa yoktur**. Hastane bilgisi ana Sağlık & Yaşam içindeki doğrulanmış kaynak olarak yer alabilir. Özel hastane işletme kategorisi bununla karıştırılmamalı.
Mevcut düzenin sınıflarını/alanlarını koru. İzinli taşınabilir anahtarlar: {{topic:...}} (8 sağlık konusu), {{page:iletisim}}, {{page:listeleme-ekle}}, {{page:sign-in-2}}, {{page:isletme-sahiplen-basvuru}}, {{media:YYYY/MM/dosya}}, {{asset:motifs/dosya.svg}}, {{shared:...}}, {{listing_count}}, {{district_count}}, {{site}}. Fotoğraf mevcut değilse kapak için __HMT_KEEP_CURRENT_COVER__ kullan. Sağlıkta script, form, iframe, olay işleyicisi, SVG enjeksiyonu veya yeni stil kodu yok. Ortak sınıflar ve mevcut HTML biçimi kullanılacak. İki dil için aynı bölüm düzeni; ilçe kimlikleri Registry ile uyumlu. Sağlık bilgilerini resmî kaynaklardan doğrula; kişiye özel sağlık yönlendirmesi üretme.

## İçerik ve görüntüler
- Türkçe ve doğal İngilizce aynı anlamda; şehir isimleri, ilçeler, işletmeler, hizmetler, tarih ve yerler gerçek kaynaklı. Bilinmeyen bilgiyi uydurma; raporda eksik olarak belirt.
- Seyahat ve yerel içerik ayrı; sahil olmayan ile deniz/plaj verisi kopyalanmaz.
- İl/konu açıklamalarını referans kadar özenli hazırla; ortak tasarımı veriye göre doldur. Gerçek, izinli/uygun haklara sahip görseller; kaynak ve hak durumunu ayrı kaydet. Doğrulanmamış görsel yolunu veya medya ID'sini tahmin etme. Yeni veri için görsel sonradan tamamlanabilir.
- Genel veri düz metindir; HTML veya kod yok (sağlık için mevcut güvenli şablon istisnası). Adresler HTTPS; eski staging/preview/hmt-test veya sabit WordPress ID'si kullanılmaz. Bağımsız il eklentisi üretilmez.
- İçerik üretiminde güncel resmi kaynaklar ve fotoğraf hakları kontrol edilir. Validator'ın geçmesi, kaynakların doğruluğunun bağımsız ispatı değildir.

## Kabul akışı
1. Gerçek referansı kullanıp eksik il/konuya ait JSON hazırla. Önce read-only envanterden mevcut ve eksik konuyu belirle.
2. Panelde önizle; yeni/var/değişik/geçersiz/fotoğraf bekliyor sonuçlarını incele. Mevcut bütün paketler ve onaylı havuz verisi korunur; farklı paket otomatik güncelleme değildir. Yeni gezilecek yerler ayrı kayıt olarak eklenebilir.
3. Yalnız yeni ve doğrulanmış kayıt için kullanıcı kararı ile Kaydet. Sunucu bir işlemde en fazla 6 il/konu grubu işler. Eski verinin silinmesi ya da üzerine yazılması bu sürümün kapsamı değildir.
4. TR/EN ziyaretçi sayfasında aynı ortak tasarım, doğru il/ilçe, 15 konu kartı, banner ve footer, link/fotoğraf ve mobil görünümü gerçek tarayıcıda doğrula. Hata varsa önce kaynağını incele.
5. R69'da 22 konu türünün gerçek mevcut paket indirme ve yükleme önizlemesi başarılı; önceki yeni veri/geri alma testleri izole. İlk gerçek yeni şehir/konu aktarımı ayrıca kabul edilecek. Tamamlanmamış il sayfaları otomatik bitmiş sayılmaz. 

## OpenCode için görev metni
Ekli JSON referansını incele. Yalnız belirlenen eksik il/konulara ait gerçek, kaynaklı TR/EN veriyi üret. Mevcut ana merkez ve tasarıma uyacak geçerli hmt-multi-city-v1 JSON dosyası ver. Her il kendi isim, ilçe, kaynak, içerik ve görsellerini kullanmalı. Şema/kimlik/dil doğrulama raporunu da ver. Mevcut verileri kopyalama veya değiştirme, WordPress/sunucu/GitHub'a yazma, PHP/CSS/JS/eklenti geliştirme; bağımsız Hastaneler sayfası hazırlama. Görsel durumunu ve kaynak doğrulamasını ayrı raporla. Dosya boyutu ve hosting sınırlarına uy. 
