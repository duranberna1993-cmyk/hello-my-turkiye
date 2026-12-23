# R65 — Ortak 15 konu gezinmesi (23 Aralık 2026)

Preview, kullanıcı görsel/link kabulünü tamamladı. 8/8 offline mantık testi ve PHP lint geçti. Eski menü yalnız mevcut açık konuyu available sayıyordu; daha önce çizilmiş 15 kartı yeniden denetlemiyordu. Eski fiziksel linkleri önceliyordu. Yeni ortak menü doğrulanmış il/language context'ten, 12 ortak konuya mevcut route-policy, Gezilecek Yerler ve Alışveriş'e mevcut shared provider, Tatil Planlayıcı'ya yalnız mevcut onaylı şehir rota dosyası üzerinden adres oluşturur. Mevcut ortak adresler öncelikli; eski doğrulanmış fiziksel ve legacy linkler fallback olarak korunur. Bolu Tatil Planlayıcı veri dosyası henüz yok; yanlış veri üretilmedi. Diğer 14 konu ortak erişime uygun. Kullanıcı Bolu EN sağlık menüsünü ve yönlendirmeleri kontrol edip "evet tmmdir" dedi.

Ortak işletme daveti invitation_scope eski Staging URL ve blog_public=0 zorunluluğundan çıkarıldı; aynı hmt_verified_guide_request ile çalışır. Parola/noindex ve yönetim güvenliği korunur. Bağımsız Hastaneler sayfası R64'te iptal edilmiştir, yeniden açılmaz; özel hastane kategorisi sağlık içindedir.

Kurulu dosya `hmt-central-registry/includes/class-hmt-guide-navigation.php`
- önce SHA 152e89ecfa692ee7be8e0004de07ff00a4641ff56ba5214bf169234523ed9553
- sonra SHA 9e85e817d91820053e98e2862d33bd457590f766ad6f4a4eb615dff17b15f417
- yedek `$HOME/HMT-R65-TOPIC-NAV.HjQGYMKV`

Staging ve canlıya yazılmadı. Test gerçek tüm 162 HTTP sayfalarının kabulü değildir. Sıradaki: OpenCode'un merkezî veri aktarımı raporu, mevcut Registry ortak yükleme ekranı ve şema; tek dosya, çoklu il/konu/dil, ön kontrol, sadece gerekli medya, mevcut onaylı veriye dokunmama, geri dönüş. Ardından işletme/arama/harita/SEO ve son canlı kabul.
