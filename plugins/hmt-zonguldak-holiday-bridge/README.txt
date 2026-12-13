HMT Zonguldak Tatil Planlayıcı Köprüsü — FINAL 1.0.0
==================================================
Yalnızca Zonguldak TR il kökü (#6984) üzerindeki /sehirler/zonguldak/?hmt_konu=holiday_planner adresine eklenir.
HMT Central Core 5.3.5 ile çalışan 0.2.0 entegrasyon kancaları korunmuştur.
Düzce #392, eski HMT Tatil Planlayıcı Final snippet ve tüm diğer iller değişmez.

Değişiklikler:
- 30 gün ve kısa planlarda ilçe grupları korunurken rota içi öncelik sırası tercihlere uyar.
- Gün başlıklarında o günün gerçek rota kategorisi gösterilir.
- Yeme-içme için yalnızca doğrulanmamış fiyat/işletme iddiaları yerine bölge/çarşı temelli önceliklendirme kullanılır.
- Bütçe ile konaklama türü ayrı, gerçek fiyat filtresi yok ve bu durum ziyaretçiye açıklanır.
- Gün aç/kapat, hata mesajı, ekran okuyucu duyurusu ve klavye odağı iyileştirildi.
- JS yalnızca doğrulanan sayfada, WordPress footer'da yüklenir; sayfa içerik script'i gerekmez.

KURULUM: Mevcut hmt-zonguldak-holiday-bridge eklentisi üzerine yükleyin (ayrı kopya kurmayın).
Güncelleme öncesinde 0.2.0 paketini ve bir site yedeğini koruyun. LiteSpeed'de yalnızca ilgili URL cache temizleyin.
Gerçek sitedeki 1, 4, 14 ve 30 günlük planları TR mobil + masaüstünde test edin.
GERİ ALMA: Hatalı yeni eklentiyi devre dışı bırakın veya mevcut 0.2.0 ZIP ile üzerini değiştirin.
ÖNEMLİ: Bu araç rezervasyon, dinamik fiyat, gerçek yol süresi, müze saatleri veya mevsim uygunluğu doğrulamaz.
