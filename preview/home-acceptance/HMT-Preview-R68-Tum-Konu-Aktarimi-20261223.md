# R68 – 15 ana konu ve 7 sağlık alt konusu, tek aktarım

R66/R67 Registry aktarım ekranına sağlık + medical, pharmacies, private_clinics, psychology, opticians, hearing_aids, dentistry bağdaştırıcıları eklendi. Sağlık raw layout TR/EN çiftini mevcut Health_First_Content şema/ilçe/i18n doğrulamasıyla işler; yeni veri için kaynak adresleri, HTML güvenlik filtresi, şehirle eşleşen yerel medya, güvenli URL tokenları ve 302 eski hastaneler yönlendirmesi korunuyor. Bağımsız Hastaneler sayfası yok/aktarılmaz. Mevcut onaylı layout dosyası otomatik değiştirilmez. Tekil sağlık layout seçenekleri visitor reader ve ortak route readiness tarafından okunur. 
Kurulum: 3 dosya, gerçek 21 konu paketi atlandı, Zonguldak 8/8 sağlık sözleşmesi doğrulandı. Simüle yeni sağlık verisi/geri alma, kod reddi, route readiness geçti; gerçek sunucu içerik DB'ye yazılmadı (WP HTML sanitizer gerçek yeni veriyle ayrıca test edilebilmeli). Kullanıcı gerçek WordPress önizlemesinde 21/21 mevcut, yeni 0, geçersiz 0, değişik 0, fotoğraf bekliyor 0 doğruladı. R66 Gezilecek Yerler'de 8/8 kayıt korundu. Böylece 22 veri türü tek ekranda; gerçek yeni şehir içeriklerinin araştırılması ve kontrollü uygulaması hâlâ bekliyor, 81 × 15 sayfanın veri olarak tamamlandığı anlamına gelmez.

R68 kurulum commit 7e40646d02b2ae783485de05944d1753dda1a868, yedek `$HOME/HMT-R68-HEALTH-TRANSFER.v0qnaDpS`.
- class-hmt-registry-transfer.php ab1a8085b7a4e2f5a9416bdc58468ab82fa24a434db3e8711b94d8b48a8b5c02
- class-hmt-health-first-content.php d66d177ddd5697f0f7aa36c62b8706ec59d29017164da5f2736b97d9769e59ab
- hmt-route-policy.php 7671f4d3ffd6f78d11aa8104df2703353b70651f15c33cea0c904ed91c00b2dc
Preview noindex/parola korunur; Staging ve canlı değiştirilmedi.

Sonraki: aynı ekrandan mevcut şema/veri referans paketi dışa aktarma, OpenCode'a net paket sözleşmesi, işletme giriş/ekleme/sahiplenme, merkezî arama/harita/asistan ve SEO gerçek kabulü.
