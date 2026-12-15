# Gezilecek Yerler R1 — staging teknik kabulü (15.12.2026)

Kaynak adayı: 4b6ade38d4a1d4ab53369bd0cb4a8da78f7beff8. Ortak navigasyon düzeltmesi: f63d34ff9a7e5fe6ecbdcbaa2ffb974cdee19a6c. Kullanıcının cPanel terminal çıktısına göre kurulum tamamlandı ve geri alınmadı.

- R1 üç hedef dosya kaynak/aday/kurulu SHA-256 kontrolleri başarılı; PHP lint ve JSON kontrolü başarılı. Navigasyon SHA-256 e93331081fae294e533ba8999d125f5c77b893187e581e34c2ec4a2de834f051 korundu.
- Düzce TR 358: https://staging.hellomyturkiye.com/sehirler/duzce/duzce-gezilecek-yerler/ ; EN doğrulanmış kök 1723: https://staging.hellomyturkiye.com/en/cities/duzce/?hmt_konu=places . EN 5037 taslak, diğer taslaklar değiştirilmedi.
- TR/EN gerçek HTTP: her dilde 76 gezi kartı, 15 konu kartı, 76 doğru fotoğraf eşleşmesi. 76/76 fotoğraf HTTP erişimi başarılı. Panel kayıt envanteri 76/76 ve bellekte il/dil izolasyonu başarılı.
- İlk R1 çalıştırması Python 3.6 subprocess capture_output/text uyumsuzluğunda güvenle geri alındı; stdout/stderr PIPE ve universal_newlines=True ile ikinci çalıştırma başarılı. Uygulama kaynaklarında bu nedenle değişiklik olmadı.
- Kurulum geri dönüş yedeği: HMT-PLACES-R1-APPLY.Cz5X0Jji; önceki navigasyon/renderer yedeği: HMT-PLACES-NAV-FIX.QH1ykKsV. Fotoğraf yedekleri ayrı tutulmalı.
- Kalan kabul: gerçek yetkili Tasarım Merkezi formundan kart metni kayıt ve geri dönüş; tarayıcıda görsel insan kabulü. Diğer iller için regresyon kabulü bu terminal çıktısıyla kanıtlanmadı. R1 sözleşmesi candidate statüsünde. Tatil Planlayıcı ve il ana sayfaları kapsam dışı.
