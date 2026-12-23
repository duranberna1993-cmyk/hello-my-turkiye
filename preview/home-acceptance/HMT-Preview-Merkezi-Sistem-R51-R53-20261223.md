# Hello My Türkiye — R51–R53 merkezî sistem devam kaydı
23 Aralık 2026, Türkiye saati. Önceki R40–R50 kaydını tamamlar. Bu belge kurulum paketi veya canlı yayın onayı değildir.

## Kabul
- R50 Restoranlar: kullanıcı örnek sayfaları görsel olarak kabul etti.
- R51 Gezilecek Yerler: 5/5 dosya, 10/10 izole örnek mantık testi, kullanıcı görsel kabulü. Mevcut 212 kayıt (Zonguldak 42, Bartın 31, Bolu 63, Düzce 76) korundu; Zonguldak kayıtları ortak `hmt-places-city-v1` veri biçimine dönüştürüldü, 42 mevcut görsel korundu. Ortak yayın rotası, kart ve medya okuyucuları, Tasarım Merkezi ve seçim JS'i aynı biçimi kullanır. Önceki 3 il dosyasına yazılmadı. Eski kaynak henüz silinmedi.
- R52 Ulaşım: 2/2 dosya, 10/10 izole örnek mantık testi, kullanıcı dört il sayfasını kabul etti. Ön kontrol eksik 7 fotoğrafta yazmadan durdu; yalnız gerekli 7 fotoğraf (1.409.983 bayt) aktarıldı, toplam 10/10 mevcut. Zonguldak TR/EN 15 bölüm, 6 SSS, 9 içerik fotoğrafı, 1 kapak ortak veri biçimine taşındı. Bartın/Bolu/Düzce veri dosyaları değişmedi. Ortak rota ve yayınlı işletme kataloğu, bilet formu korundu.
- R53 Tatil Planlayıcı: 1/1 dosya, 9/9 izole örnek mantık testi; kullanıcı tarayıcı kabulü verdi. Zonguldak 30, Bartın 30, Düzce 33 toplam 93 rota; 1–30 gün korunuyor. Önceki Preview/DB/noindex çalışma şartı ortak doğrulanmış ziyaretçi rotasıyla değiştirildi; ülke çapındaki yeni çoklu şehir planlayıcı ayrı iş. Rota JSON dosyaları değiştirilmedi.

## Kaynak ve veri manifestleri
R51 (terminalden):
```
hmt-zonguldak-places-data/hmt-zonguldak-places-data.php | 247958728531626e08f2ee7e6814863a7d04b302f646c7b997456845b0a0b1a7 | d0d304ce9fd6d21bbc33a6fcfccda941dd58aea00af16f0d6ebd75cb4b5e8772
hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php | 26070e9eef3439c239e4737d19fbccd5c751535070f4791e5a3f68ccde7bee19 | 5961f3f7dbe2edb3bf8ab0358306beb5931bfb11648b6937f59501c185cccc1c
hmt-design-center/includes/central-content-management.php | 778f6cb57eee3f6f10150c4b8751595d4a95fcece4040e3ea5a0c527412daa91 | ad19abb8f905464057d43b165882f20922eee05caf337b7288d5f9812cc34578
hmt-zonguldak-places-data/assets/places-interactions.js | 50d6f6f6ca4b1057fddcf8463966b0b5ab5b1fe82d296b38bf41c3b9f014ecfc | 0de05d3a296f000c78ed61af0fa9887a5fd85852b2755cc6e833da2ddc84b097
hmt-central-core/modules/integrated-pilot/data/places/zonguldak.json | ABSENT | 6f4497ef88fecb88a3523b2b38bb4882656a8ab16a1bfc0ff04937b0a54fbecc
```
R52:
```
hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php | 238d7a79d6aca25ad0bffb19a46a5468660c252ab44e543457dd273b037caa09 | 4129fbc26d211c9a3b86fcf0c020be47d633dcbc32906f59490d2fa906369568
hmt-zonguldak-ulasim-rehberi/data/provinces/zonguldak.json | ABSENT | 1a762a7309b0db1a3611c30f0f4cc7e280fe5f2a73bf06efa18864c21b491abb
```
R53: hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php: eski 39d25f951cb4847bc3340b0dedb9e29db69fb447a195a8f27d65d28322ed7a2b; yeni hash terminalde OK olarak doğrulandı, sayısal değer çıktı verilmedi. Bir sonraki envanterde okunmalı.
R53 korunmuş rota dosyaları:
```
zonguldak.json | ab3a92907880aaf2eea7dfb6a6186136c5427ae931dc4c5ca75c3530638e3f5c
bartin.json | 813a50fd4a3d4dc11c69e1bafe87556a58946d2e50b7d50da0ea6614353c7d5e
duzce.json | 310a7542fbb7491f2475c71ab0bede7ed353799062ea6687b19793bc21f1f828
```

## Toplu veri aktarımı
20 Aralık OpenCode'un iki Gezilecek Yerler inceleme raporu okundu. Yerel önizlemede 8 kayıt (4 Düzce, 4 Bartın) aynı kimlikle zaten var/atla; gerçek WP yükleme yapılmamış. Öneri mevcut Registry transfer ekranını çoklu il ve kayıt türlerini destekleyecek şekilde genişletmek, önizleme ve açık onay, kimlik ve ilçe doğrulaması, mevcut kart/fotoğraf koruması, tekrar yüklemede kopyasızlık. Preview'de transfer sınıfı bugün yok (salt okunur doğrulama). Şablonları ortak veri okuyucularına bağladıktan sonra mevcut Registry içinde güvenli seçici yükleme geliştirilecek; 81 il için ayrı kurulum kodları olmayacak. Diğer konuların kendi veri sözleşmeleri aynı aktarım akışına bağlanabilir.

## Kalan
Alışveriş, Etkinlikler, Belediyecilik, Spor, Hakkında, Sağlık ve Ekonomi özgün tasarımları, Tarih ve Deniz/Plajlar'ın kapsamlı kontrolü, harita/asistan, işletme işlevleri, toplu aktarım, SEO/301, tüm gerçek TR/EN sayfalarla kabul ve doğrulanan eski bağımlılıkların kaldırılması. Canlıya yazılmadı; Preview gizlilik/noindex koruması kaldırılmadı.