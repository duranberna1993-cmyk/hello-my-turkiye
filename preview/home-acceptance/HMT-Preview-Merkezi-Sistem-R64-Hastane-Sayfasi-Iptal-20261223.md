# R64 – Sağlık düzeni ve Hastaneler sayfası kararı

**Kullanıcının kesin kararı:** 81 ilin hiçbirinde bağımsız Hastaneler sayfası olmayacak. Özel hastane işletme kategorisi Sağlık & Yaşam içinde korunacak; kamu/üniversite hastaneleri onaylı sağlık içeriğinde yalnızca kurum bilgisi olarak kalabilir. Sağlık sayfalarında turistik ilçe açıklamaları gösterilmeyecek; yalnız konuya özgü doğrulanmış sağlık ilçe içeriği kalır.

R63 denemesi 4 dosya/8 test ile kurulmuş ancak kullanıcı ayrı Hastaneler sayfasını istemedi. R64 ile provider ve CSS devre dışı bırakılıp web kökü dışında yedeğe taşındı; merkezi route ve Registry giriş dosyası R62 kabulündeki hash'e geri döndü. Eski doğrulanmış hastane query adresi 302 ile aynı ilin kendi dilindeki Sağlık adresine gider; canlı SEO kararı ileride. Zonguldak TR/EN ayrı kartı kaldırıldı, yedi sağlık alt rehberi yeniden numaralandırıldı; mevcut hastane bilgi bölümü korunuyor. EN nav ayrı linki kaldırıldı. Sağlık, Medikal, Eczaneler tasarımlarındaki doğrulanmış ilçeler korunur; fallback turistik ilçe bloğu kaldırılır. Kullanıcı görsel kontrol sonrası "tmm" dedi.

R64: 4/4 mantık testi, PHP lint, 6 güncellenen dosya, 2 kaldırılan provider/asset. Preview noindex/parola, Staging ve canlı dokunulmadı. Yedek `$HOME/HMT-R64-HEALTH-NO-HOSPITAL.Tq4PxvGF`; R63 geçici deneme yedeği `$HOME/HMT-R63-HOSPITAL.Bl4Mv2kq`.

## Güncel hash
- hmt-central-registry.php b4bec8a5aeded14f9a975f4aa234061afe75807bd0d92b8a31e1de2944cec4e8
- hmt-route-policy.php a53206274ad5e53e6bf4ab338ac463e05d0d943e4fe0729af23272295dc90b21
- class-hmt-health-first-content.php 0073fcb81acc2317a76f042b110292db5128bff3a4dc626b71c091d11f30cfb9
- class-hmt-guide-navigation.php 152e89ecfa692ee7be8e0004de07ff00a4641ff56ba5214bf169234523ed9553
- Zonguldak sağlık TR ca59b970ddc0fca5870f583aad3d494d870e2618ba16e490df06671afc096b76
- Zonguldak sağlık EN ff2d78ee3e5c0eee3eb0d0417c2ea30e86cc73f34d36fea8dbdcc4def4b4b0f8

Sonraki: Bolu EN gönderilen gerçek sayfa menüsünde kabul edilmiş bazı konular (Alışveriş, Eğitim, Sağlık vb.) yanlışlıkla pasif görünüyordu. Ortak 15 konu kartı URL/erişim durumunu gerçek veri ve kabul kayıtlarıyla düzelt; gerçek eksik içerik için "hazırlanıyor" durumunu koru. Eski URL'ler SEO envanterinde ele alınacak. 
