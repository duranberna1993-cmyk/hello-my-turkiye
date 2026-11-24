# Zonguldak Alışveriş — 01/02/03 Üçlü Banner Kart Düzeni
Tarih: 24 Kasım 2026. Test alanı: https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=shopping

## Uygulama
- Orijinal **HMT Zonguldak Alışveriş — Native Editorial Bridge v0.1.15** ZIP dosyası açıldı; yalnız bu eklentinin `assets/shop-native.css` dosyasına 3 sütunlu banner-kart düzeni eklendi. PHP sürüm etiketi `0.1.16` yapıldı. Güncellenen ZIP orijinal klasör adıyla oluşturuldu, WordPress /hmt-test ortamına overwrite=true ile yüklendi.
- Hedef: `body.hmt-shop-native section.hmtshop-editorial`, tam olarak 01/02/03 bölümlerini içeren mevcut üst konteyner. HTML, işletme kayıtları ve fotoğraflar değiştirilmedi.
- >1000px: `repeat(3,minmax(0,1fr))`; 651–1000px: `repeat(2,minmax(0,1fr))`; <=650px: 1 sütun.
- Her `.hmtshop-chapter`: eşit yükseklikli esnek kart, üst görsel `16/10` oranında, `object-fit:cover`, alt açıklamalar ve en sonda bordo buton (`margin-top:auto`); Tienne ve krem `#FFF8F4`, bordo `#A3263A`.
- Eski CSS'teki ayrı satırlarda sağ-sol fotoğraf yerleşimi `grid-column/grid-row:auto!important` ve `order` ile yalnızca bu üç kartta devre dışı bırakıldı.
- PHP syntax: no errors; CSS tinycss2 syntax: 0 errors; ZIP bütünlüğü doğrulandı.

## WordPress test
- `hmt-shopping-native-bridge` **0.1.16 active**, özgün `hmt-shopping-zonguldak` **0.2.0 active** olarak geri okundu.
- Shopping URL WordPress ziyaretçi çıktısı HTTP 200: tek H1 `Zonguldak Alışveriş Rehberi`, üç bölüm başlığı, Devrek Bastonevi, Aynur Abla, Hafize Ana ve ilçe başlıkları korundu; eksik görsel alt metni 0.
- WordPress ekran görüntüsü servisleri 1440px ve 390px için 'ready' dedi, ama ekran görüntüsü pikselleri bu çalışma ortamına indirilemedi. Gerçek görsel hizalama ve tıklamalar bu nedenle **görsel olarak teyit edilmedi**.
- Canlı dağıtım yapılmadı. Diğer konu şablonları, Zonguldak ana sayfası ve Tatil Planlayıcı değiştirilmedi.
- Geri alma: yalnız `hmt-shopping-native-bridge` eklentisini daha önceki **v0.1.15** ZIP ile `overwrite=true` yükle veya gerektiğinde yalnız köprü eklentisini devre dışı bırak.

## ZIP
- `hmt-shopping-native-bridge-0.1.16.zip` konuşma indirilebilir eki ve aynı sürüm WordPress test eklentisi.
