# Hello My Türkiye 5.2.0

Bu paket HMT Central Core 5.1.0'ın güncellemesidir. Ortak hareketli tasarım il bazında kullanılabilir. İlk görsel pilot Zonguldak'tır. İl rehberi üst menü, fotoğraflı kapak, şehir tanıtımı, ilçe düğmeleri, iki fotoğraf hareketi, konu kartları, işletme alanı ve üç bölümlü alt bilgi içerir. Türkçe ve İngilizce dil düğmeleri mevcut Polylang sayfalarını açar. Alt bilgide ulusal WordPress araması bulunur. Şehirler, etkinlikler ve işletme eylemleri, karşılığı doğrulanan sayfalara açılır.

## Ortak içerik

- HMT Core'un 21 konu anahtarı ve 81 il kimliği kullanılır. İçerik il, konu ve dile göre okunur. İl sayfası kaydın özetini, konu sayfası ayrıntısını ve kaynağını gösterir.
- Mevcut HMT Merkezi Veri modülündeki il geneli kaydın özeti, metni ve kaynağı tek yerden yönetilir. Onaylı merkezi kayıt, paketteki hazır içeriğe göre önceliklidir. Onaylı kaydın içeriği değiştiğinde yeni sürüm editör onayına girer.
- Paketle gelen 42 Zonguldak kaydı 21 konu × 2 dil için taslaktır. Ortak havuz 81 ili destekler. Diğer 80 ilin içerik araştırması, toplu aktarımı ve WordPress sayfa eşleştirmesi devam eden proje kapsamındadır. Havuz dosyalarının mevcut toplu işleme aracı `modules/integrated-pilot/tools-import.py` üzerinden kullanılabilir.
- Directorist'in kayıt ve yönetim sayfaları, eklentinin kendi sayfa ayarlarından ve Polylang eşlemesinden okunur. İşletme listesinin görünmesi için Zonguldak konum terimi mevcut HMT konum eşlemesinde yapılandırılır. Sponsorlu tekliflerin gösterimi mevcut doğrulanmış teklif sağlayıcısına ve izinli alan adlarına bağlıdır.

## Kurulum ve önizleme

Eklenti klasörü `hmt-central-core` olan mevcut 5.1.0 kurulumunu bu paketle güncelleyin. Tek başına kurulu eski HMT Integrated Pilot, Central Core'un içindeki aynı modülle beraber etkin tutulmamalıdır. Mevcut Hello My Turkiye ana sayfa eklentisi, HMT Merkezi Veri ve Polylang ayrı görevlerine devam eder.

Yeni bir WordPress sayfasını taslak olarak kaydedip Kısa Kod bloğuna aşağıdaki kodu ekleyin. WordPress yönetici oturumu ile **Önizle** kullanın.

```text
[hmt_integrated_province province="zonguldak" lang="tr" layout="motion" preview="yes"]
```

İngilizce önizleme için `lang="en"`. Yönetim panelindeki **Araçlar → HMT Konu Sayfaları** ekranı, Zonguldak için mevcut konu sayfası kimliklerini doğrular ve gerekli konu taslaklarının hazırlanmasını sağlar. Paket etkinleştirilirken sayfa veya menü değişikliği uygulanmaz. Hareketli şablon, yerleştirildiği sayfanın içindeki üst menüyü ve alt bilgiyi oluşturur. Astra'nın genel site menüsünü yönetmez. Önizleme fotoğraflarının kredileri sayfanın altındadır. Ziyaretçi sayfası için yayımlanabilir fotoğraflar medya kütüphanesinden mevcut şehir profili sağlayıcısıyla tanımlanır.
