# Hello My Türkiye — Preview merkezî sistem devir kaydı R40–R50
23 Aralık 2026 · Türkiye saati. Bu belge kurulum paketi veya canlı yayın onayı değildir.

## Kesin proje kuralı
Tek mevcut merkezî motor; 81 il aynı konu şablonlarını kullanır, yalnız il ve dil verileri değişir. Staging yalnız onaylı veri/tasarım okuma kaynağıdır. Preview geliştirme ve kabul ortamıdır; uygulama çalışma koşulu değildir. Canlıya hiçbir yazma yapılmadı. Noindex ve parola koruması korundu. Yeni şehir özel eklenti yok. Eski sistem ancak işlevleri ve veri aktarımı doğrulandıktan sonra kaldırılabilir.

## Kurulum ve örnek kabul durumu
| Etap | Sonuç | Kapsam |
|---|---|---|
| R40–41 | Salt okunur envanter | Etkin HMT kaynakları; 181 dosya / yaklaşık 3 MB kaynak raporu. |
| R42 | 5/5 dosya, 8/8 mantık, kullanıcı örnekleri kabul | Ulusal ana sayfa/Şehirler, gerçek dinamik WordPress rol ID ve TR/EN eşleşmeleri; sabit sayfa ID yerine Registry. |
| R43 | 4/4 dosya, 8/8 mantık, kullanıcı örnekleri kabul | Ortak header/footer, kurumsal rol CSS ve dinamik bağlantılar. 97 sabit CSS seçicisi dönüştürüldü. |
| R44 | 3/3 dosya, 8/8 mantık, kullanıcı örnekleri kabul | 15 kart, doğrulanmış il/konu/dil rotası, doğru bağlantı sahipliği. Eksik hedefler hazır değil olarak kalır. |
| R45 | 3/3 dosya, 8/8 mantık, kullanıcı örnekleri kabul | Ortak üçlü üst/alt banner; otomatik fotoğraf senkronu kapandı; gerçek kayıt ve durum doğrulaması. |
| R46 | 7/7 dosya, 8/8 mantık, kullanıcı örnekleri kabul | Tasarım Merkezi doğrulanmış rota kullanır; yazı, renk, motif, eski 21 kart override kaldırıldı. |
| R47B | 3/3 dosya, 8/8 mantık | Ortak alt sayfa geçişi alan adı ve noindex şartından ayrıldı. Zonguldak, Bartın ve Bolu doğru veri gösterdi; Bartın Eğitim ve Düzce katalog özgün şablonları eksik bulundu. |
| R48 | 15 dosya, 9/9 mantık, kullanıcı Bartın/Zonguldak/Bolu Eğitim'i onayladı | Onaylı Eğitim şablonu mevcut Design Center içine alındı, yerel veri JSON olarak okundu. Zonguldak TR/EN 8 bölüm, 4 istatistik, 4 FAQ taşındı. 9 gerekli fotoğraf eklendi; Bolu 8 boş görsel alanı korundu. |
| R49 | 5 dosya, 8/8 mantık, kullanıcı örnekleri kabul | Konaklama ve ortak işletme kartları: yayımlanmış, doğru şehir/konu Directorist kayıtları; ilçe filtre kimlikleri veriden; eski aday işletme vitrinleri kapalı. |
| R50 | 2/2 dosya, 9/9 mantık; görsel kabul bekleniyor | Restoranlar doğrulanmış ortak rota ve yayınlı işletme kayıtları; yerel restoran JSON kaynakları; genel tasarım ve kart filtreleri tek sağlayıcı. |

## Kanıtlar ve açık işler
R47 veri karşılaştırmasında iki ortamda 215'er seçilmiş JSON dosyası vardı: 214 aynı, tek fark Preview'de önceki Zonguldak Tatil Planlayıcı düzenlemesiydi (korundu). Bu envanter tüm site arşivi değildir. Staging ve Preview'de 80 ortak biçimde anasayfa profili, bir eski biçimde yerel anasayfa verisi bulundu; eski 80 katılım seçeneğinden sadece ikisi işaretliydi. R47B geçici `shared_guide` uyum alanını doğrulanmış rota + mevcut veri biçimine bağlar; ileride tek veri sözleşmesi tamamlandığında eski alan ve şehirye özel kaynaklar kaldırılacak.

R48 doğrulamasında özgün eğitim, etkinlik, belediyecilik, spor, hakkında, alışveriş, sağlık ve ekonomi gibi sağlayıcıların bir bölümü Preview'e henüz aktarılmamıştı. Bu nedenle genel şablon görünümü tek başına kabul sayılmaz. Yeni ayrı eklentileri etkinleştirmek yerine onaylı renderer ve verileri mevcut merkezî katmana taşımak gerekir.

Devam: R50 görsel kabul; diğer özel konu şablonları (Gezilecek Yerler, Etkinlikler, Belediyecilik, Spor, Hakkında, Alışveriş, Sağlık ve Ekonomi), Ulaşım, Tatil Planlayıcı, harita/asistan, veri aktarımı ve gerçek SEO/301 kabulü. Hastaneler için önceki kapsam koruması. Ayrıca OpenCode'un eski toplu veri aktarımı raporu, şablonlar tamamlandıktan sonra incelenecek. Canlıya uygunluk ancak gerçek TR/EN sayfa ve işlev kabulü ile tamamlanır.

## SHA-256 manifestleri
Aşağıdaki satırlar sunucu terminali çıktısından alınan eski/yeni dosya hash'leridir. R43–45 son hash'leri bu turda çıktıda yer almamış olduğundan gerektiğinde mevcut yedek manifestinden alınmalıdır. Her kurulum öncesi dosya yedeği ve hash kontrolü yapıldı. Yalnız küçük kapsamlı PHP 8.3/bounded shell adımları kullanıldı.

### R42
```
hmt-central-core/core/class-hmt-central-core.php|2341569910472e649ea740590e831909b41b43879151262f9d99abdd325372dd|04804cc0929f9a8d56e9e13efd1e964df042ef36c0f4c3b46c78a8c5c28e6dff
hmt-central-core/hmt-central-core.php|dae3bcca0036da1600aa1a17027ab1804349ca471d6c50fefb5c4dee1bb42e94|94c591826742b955b2158ba9b02c4915784740433e226ff555fbd9a7990fbe1e
hmt-central-registry/includes/class-hmt-registry.php|2f0d3d87da1df4213d15931dd9a95a5bf74fe591f5a016426c952f4681c74847|490c68bdf6c6e96c11e7a3a77a3ed5d7ff1a362e5fb43e9db821d86a74bfc6e8
hmt-shared-design-shell/includes/home.php|ee45ea9421565661e3731d9e0f4020aa5ed307625db1b37590de3f6f3a1b9c0a|c196f902cedbd1a0257318533b05c2418a1561db30fe3ae816a7015e3f9f475e
hmt-shared-design-shell/includes/cities.php|c1d34116159adead54af24f041f80505fcbe6dcc2b568f0c6e5b222b6518634b|ca8f83389e1d29e4c06854ba83d6c4d9377627bf949325bd2f4d09e8011c8434
```

### R46
```
hmt-design-center/hmt-design-center.php|014abfae1f714ce5526fec9390b8c6d7b9726c47ce89ff71fd1fe6296005a66d|90407d89a1fda6c5f85c325ad5f9f3a25562bdbd9a89841acdee27910e040c46
hmt-design-center/assets/center.css|e17828789954b1059d43ac8ee5cb2f536a685cdc621cf43eb385f0b18ca052b9|047aa2e4834fb7ba99647faafd33dd8e7a39dc659ce6afc641dac3403ea876d8
hmt-design-center/legacy/editorial.php|51abbd54b51ca54f627467e3680cea84e6d1f8a8007e1185e9b83a0ba7eef6cc|69ac6438926c0cf4b333ac0c77c65967cf27169aed7a6bf66202165e16c2e379
hmt-design-center/legacy/ornament.php|0302ae678aa41f233b365a27e596540ab3634f64461c1df8c8c98dde1a57c84a|3b6598044939040dc2d655e125712208e69b0088ce86bc4e05cca69c41e833cd
hmt-shared-design-shell/includes/home.php|c196f902cedbd1a0257318533b05c2418a1561db30fe3ae816a7015e3f9f475e|57e4e81f3a17f33e038703d2d1c68ae05c408b7bbfdb46535afdf8a221826eec
hmt-shared-design-shell/assets/home.css|31e45a879b330c23fc79b554c29c80a2bc0e574d918b4af2675d9ee23c663785|d2e443244821e2dffc84ff61dab0719994e077cb1b53e8e4d81ec9c6c5de8e48
hmt-central-registry/assets/guide-navigation.css|2a6cb2a63a7346481abe42a919ccc0616092cde6f38907b932ab31de4c7c42e0|91137a1b3608449d5679c6b80234126541625f4eb11c114e251d040b88934e31
```

### R47
```
hmt-central-core/includes/hmt-route-policy.php|bb44512cb74d76903eec1c52470653e86ee0572a5d795ca5715821598c79b65f|a53206274ad5e53e6bf4ab338ac463e05d0d943e4fe0729af23272295dc90b21
hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php|2bfa0dc9e70ef18c7ad70dc96033a7514580a893111d549cdd396d09e9a096a8|26070e9eef3439c239e4737d19fbccd5c751535070f4791e5a3f68ccde7bee19
hmt-central-registry/includes/class-hmt-registry.php|490c68bdf6c6e96c11e7a3a77a3ed5d7ff1a362e5fb43e9db821d86a74bfc6e8|e2e6407b7a743dca8db263e35d2af8a0a7435bf5df2276b0b5870055f5a86056
```

### R48
```
plugins/hmt-design-center/includes/education-editorial.php|ABSENT|522f99cf88da42aa714500bc65d4f04f170e2d641c470d67a6de1e7b46b44ea2
plugins/hmt-design-center/assets/education-editorial.css|ABSENT|b408afead06861be27735ca036ede2cfa8ddd14abebe06f8c3b543dfef2bae40
plugins/hmt-design-center/assets/education-editorial.js|ABSENT|a3c0df8cb77ed3d980a84da839f77f508f3ccf738e6ca720f5bc77bd3c51d3f1
plugins/hmt-design-center/hmt-design-center.php|90407d89a1fda6c5f85c325ad5f9f3a25562bdbd9a89841acdee27910e040c46|c8c7ddb936fbe3a90c289d8ccd8e21c9ac17f11c59bb2acb5ea4b4c482187bef
plugins/hmt-design-center/includes/central-content-management.php|dd2f5a0304ff61e29b577c546d17df67bf55526920fdcfac884953f34ec2fd28|778f6cb57eee3f6f10150c4b8751595d4a95fcece4040e3ea5a0c527412daa91
plugins/hmt-central-core/modules/integrated-pilot/data/education/zonguldak.json|ABSENT|3a1e9c9a23ab6cb22831f250432e7cb5171bcac2576e97e352e1cb72cd63b3fb
uploads/2026/11/hmt-zonguldak-egitim-hero-8617741.jpg|ABSENT|bc6afa43b4379d37f11352770021654ace09e5daa32f6aa011bca84957b7b772
uploads/2026/11/hmt-zonguldak-education-child.webp|ABSENT|e0f9306bc2b2d575bf47b9b1cd913a3f9146568f2e80794d8cf551ee43f1db51
uploads/2026/11/hmt-zonguldak-education-classroom.jpeg|ABSENT|378e4179b79176b8cefe0d4f6f2c90e734f7108261ef70243404a6954a43be9f
uploads/2026/11/hmt-zonguldak-egitim-university-7972502.jpg|ABSENT|58eb039d451178f448be1b9c7eed0b74067a46f4a7480725b3cd22979d12cfd1
uploads/2026/11/hmt-zonguldak-egitim-vocational-14382529.jpg|ABSENT|2675fb24e575586c3a65e5a2c261eb0eda3907085eb7b3d9846ceabb2e4cd384
uploads/2026/11/hmt-zonguldak-egitim-courses-7983560.jpg|ABSENT|8ef9a462dcd18a9d64891cb46f0d1d54929d3d7602354d60da3438067afdde82
uploads/2026/11/hmt-zonguldak-egitim-special-5212350.jpg|ABSENT|f28e497e24d9a8ae82b57b7133ee8cfda23f5201c1cf7e5049cf5d27420f56ff
uploads/2026/11/hmt-zonguldak-egitim-exam-37811262.jpg|ABSENT|e2d5394a50eea4a6971097124b63599dab9fa6d99ef7ccaeeac046e122235300
uploads/2026/11/hmt-zonguldak-egitim-library-9572545.jpg|ABSENT|c5ffa2894843eb8f6bc3b3205c7e5f8dbfc52c8c1790c0200d1cb0fba3e9a4c0
```

### R49
```
hmt-central-core/modules/integrated-pilot/includes/zonguldak-topic-commerce.php|f7ebba2321866ee21a99f2c65611f0dbc03b8775199e336ef968a8d3c5c44b1b|21790a70955e516a3dc073fabefe950c042536c968c9a7c528d878f97bb25958
hmt-design-center/includes/accommodation-editorial.php|e48822e693911093bfff4ed63c8b58766c889905534700dccbf67f2f53ea63fe|6e9691175ee0447a797982d28ee9e4f6e287ce53ce9cc097c6fa4a17dcca86b3
hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php|eecdd6e674dd425557a8de2c8a1b6938e5960279a198f34601479ea6bbf77bce|004de1e187e9eff63db23512daff6ae6a9107cc48b92042af2d2fc4e2679bd75
hmt-design-center/data/accommodation/zonguldak.json|db352436c2c720843efeee8b87dce5a7bfe946a78c5630d6b5466ae327c0b5a7|4c0789f602e2cf7ea7a7e3d02a2ecb87ff5ea94818157eb791a3cb0a8a7c3537
hmt-design-center/data/accommodation/zonguldak.en.json|e1d94b4fee55b0d472df72754a02e55f36403b74f9e86c5c991f13e93c9f2b79|413f471552f6112c2cfe3003c02577c73996944909e09fb7d45e561040ee0208
```

### R50
```
hmt-central-core/modules/integrated-pilot/includes/zonguldak-restaurant-experience.php|f16e5edf21f116f2b5fa81a21776783f256fa7c82f59ddfe9b42b31a42854e7e|8b0dd27329fb261fb95936ee0c40184112cd47025561bacfc6289b2c730113ec
hmt-design-center/includes/restaurants-editorial.php|68af0f1c786e187af4f216f66ca5065a7663a6db293e029dabf324afd304484a|ca47c7fd9a1493231295d7d2c7190ed59621c44b3e6eef9f1f5cd0aae6bb6e28
```
