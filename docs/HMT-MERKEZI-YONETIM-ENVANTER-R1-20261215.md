# Merkezi yönetim — kaynak envanteri R1
15 Aralık 2026. Salt okunur kaynak incelemesi; kurulum veya tam kabul değildir.
Temel: 180614 staging kaynak arşivi ve Tarih Boş Tasarım R1 adayının doğrulanan SHA-256 değeri ccdf41bb174fe328ab70c0308b85b7827519d3fdf7b255c0a541f688ad4aa00d. Arşiv sonrasındaki tüm kurulu dosyaların birebir eşitliği henüz doğrulanmadı.

## Merkezi panel
hmt-design-center/includes/central-content-management.php:
- 423–498: kapak ve bölüm fotoğrafı adaptörleri, mevcut farklı option kayıt sahipleri.
- 925–994: metin bölüm listesi salt okunur; görsel listesi sağlayıcılar üzerinden.
- 1169–1201: JSON kaynağı ve bölüm kimlikleri. Başlıktan türetilen kimlikler metin değişince kayabilir; mevcut fotoğrafı yeniden eşlemeden kullanma.
- 1300–1363: tek panelde Görseller, Metinler, SEO, Tasarım; Metinler yalnız home, shopping, places için etkin özel form.
- 1538–1724: Alışveriş ve Gezilecek Yerler yazıcıları.
- 1725: diğer Metinler alanları planlanan sekme, gerçek kayıt formu değil.
- 2282: Tasarım sekmesi bölüm görseli kaydı; page-standard.php:79 okuyucu, city/topic/section bazında hmt_dc_saved_topic_images.
- Metin option: hmt_dc_text_overrides. Mevcut home, shopping, places anahtarlarını değiştirme. Yeni option deposu kurma.
- Görseller sekmesindeki history medya adaptörü hmt_history_media_overrides kullanıyor; Tasarım bölüm görseli ise mevcut topic_images.sections.history alanını kullanıyor. İkisini körlemesine birleştirme veya birini silme. Bolu hero ve narrative_03 kaydı 1702 korunmalı.
- Tasarım panelinde eski renderer etkin etiketi ile gerçek ortak sorgu renderer'ı farklı olabiliyor; yönetim özelliğini etkinleştirmek için renderer modunu toplu değiştirme.

## Sayfa türleri ve yönetim açığı (kaynak düzeyi)
| Tür | Mevcut sahip / aday bağ | Metinler sekmesi |
|---|---|---|
| Türkiye ana / Şehirler / ilçe sayfaları | Ayrı kök/harita/ilçe yönetim sahipleri; gerçek kapsam ve adresleri envanterle | Ayrı hedefler eksik; genel şehir formuna zorlanmaz |
| Şehir ana sayfa | hmt-zonguldak-home-refine/includes/home-fields.php (hmth_panel_form, hmt_dc_text_overrides) | Var, korunur |
| Gezilecek Yerler | hmt-zonguldak-places-data/includes/places-card-management.php, hmt_pcm_panel, mevcut fotoğraf deposu | Var, korunur |
| Tatil Planlayıcı | hmt-zonguldak-holiday-bridge; mevcut 1–30 gün motoru | Motor ve veri yönetimi kapsam dışı; mevcut SEO/tasarım korunur |
| Etkinlikler | hmt-events-editorial-only, hmt_events_shared_city_data ve render_shared | Eksik bağlantı |
| Restoranlar | hmt-design-center/includes/restaurants-editorial.php, integrated-pilot restaurant experience, Directorist | Editoryal metin bağlantısı eksik; katalog korunur |
| Konaklama | hmt-design-center/includes/accommodation-editorial.php, topic commerce / Directorist | Editoryal metin bağlantısı eksik; katalog korunur |
| Deniz/Plajlar / iç il su-doğa | hmt-design-center/includes/beaches-editorial.php, mevcut kıyı/iç il ayrımı | Eksik bağlantı |
| Ulaşım | hmt-zonguldak-ulasim-rehberi | Eksik bağlantı |
| Tarih & Kültür | integrated-pilot topic_shortcode, history-media.php, hmt-zonguldak-tarih-veri | Eksik bağlantı; R1 yalnız boş ortak sorgu yerleşimi, dolu ve fiziksel doğrulama gerekli |
| Alışveriş | shopping-editorial.php, shopping-source.php ve mevcut chapter formu | Var; bölüm ekleme/sıralama yeteneği ayrıca doğrulanmalı |
| Eğitim | hmt-zonguldak-egitim-editorial, hmtedu2_render_city_html | Eksik bağlantı |
| Sağlık + 8 alt konu | integrated-pilot/includes/health-guide.php, özel sağlık modülleri ve Directorist | Editoryal metin bağlantısı eksik; katalog ve sağlık alt konu navigasyonu korunur |
| Ekonomi & OSB | hmt-economy-zonguldak | Eksik bağlantı |
| Belediyecilik | hmt-municipality-zonguldak | Eksik bağlantı |
| Spor | hmt-sports-zonguldak | Eksik bağlantı |
| Hakkında | hmt-zonguldak-about-guide (şehir); hmt-about-editorial ayrı Türkiye sayfası | Eksik bağlantı |

Bu tablo, dosya sahiplerini gösterir; tüm illerde tüm URL'ler için çalıştıkları veya tek renderer oldukları iddiası değildir. SEO ve tasarım sekmelerinin bulunması her alanın gerçek çıktı kabulünün tamamlandığını kanıtlamaz.

## Uygulama sırası
1. Kurulu kaynak SHA ve mevcut option kayıtlarının yalnız yapı/sayı envanteri; veri ve parola çıktısı yok. Sunucu Python yok; salt okunur PHP CLI, SHORTINIT, staging kimliği ve noindex.
2. Mevcut panelde ortak metin formu/alan sözleşmesi; her mevcut renderer'ın gerçekten okuduğu alanlara adaptör. Varsayılan kayıt yokken çıktı aynen korunur. Tek genel HTML yeniden yazma filtresi yok.
3. Editoryal bölüm kimliği ve mevcut medya eşleşmesi: en az 5, yapay üst sınır yok; TR/EN aynı sabit kimlik, şehir bazında bağımsız metin. Kaynak kimliği belirsizse otomatik göç yok. Kataloglara editoryal minimum dayatılmaz.
4. Kök ve ilçe sayfalarını kendi mevcut yönetim sahiplerine bağla; mevcut ortak bileşenlerin ayarları ve işletme yönetimi kendi kayıt sahibine yönlendirilir.
5. Yalnız değişen alanlar için gerçek HTTP TR/EN ve fiziksel/sorgu adresi kontrolü; değiştirilmemiş çıktıda regresyon yok. Canlıya geçiş yok.

Kullanıcı kararı: mevcut sayfa yapıları değişmeyecek; yönetim bağlantıları tamamlanacak. Henüz uygulama kodu değiştirilmedi.
