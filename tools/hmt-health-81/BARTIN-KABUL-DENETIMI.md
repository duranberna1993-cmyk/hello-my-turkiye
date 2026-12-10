# BARTIN SAĞLIK AİLESİ — KABUL ÖNCESİ KAYNAK DENETİMİ

Dal: `dev/hmt-vibecode-final`, sonraki commit. Referans: Zonguldak özgün sayfa JSON kaynakları.

## 1. Hastaneler kararı — uygulama kanıtı
- Sağlık ailesi: 1 ana sayfa + 7 alt konu. Bartın layoutlarında ayrı Hastaneler alt sayfasına giden kart/bağlantı yok.
- `{{topic:hospitals}}` token sayısı: 0 (0 olmalı)
- `hmt_konu=hospitals` bağlantı sayısı: 0 (0 olmalı)
- Sağlık ana sayfasında hastane bilgilendirme bölümü korundu: `hmt-health-hospitals` bölümü + `hmt-health-private` çapası mevcut (kamu/TRSM/özel kuruluş kartları, Bartın doğrulanmış kaynaklarıyla).
- Eski Hastaneler alt sayfa dosyaları/kayıtları değiştirilmedi (git diff boş).

## 2. 81 il ortak içerik mekanizması (mevcut sistem, yeni sistem yok)
- **Ortak katman:** `hmtip-topic-guide` ortak tasarım kabuğu + `HMT_Registry_Health_First_Content` DOM renderer; Zonguldak referans JSON'u bölüm sırası/iskelet sözleşmesini (same_layout_shape) tanımlar. Genel editoryal içerik (rehber metinleri, SSS, motifler, banner, kart tasarımları) bu ortak katmanda yaşar; 81 şehir için tekrar hazırlanmaz.
- **Şehir katmanı:** `data/health-layouts/<şehir>/<konu>/{tr,en}.json` yalnızca şehre özgü veriyi taşır: şehir adı, ilçe kayıtları (registry doğrulamalı), kurum adları/bağlantıları, hero metinleri. HTML iskeleti serbesttir ama iskelet sözleşmesi referansla birebir denetlenir.
- **Ayrım kuralı:** kalıcı kimlikler (bölüm id'leri) ortak; şehir adı/ilçe/kurum/fotoğraf yalnız şehir JSON'unda; kapaklar `__HMT_KEEP_CURRENT_COVER__` ile merkezî fotoğraf yönetiminde.

## 3. Bölüm envanteri karşılaştırması (referans → Bartın)
- `health/tr`: referans bölüm/çapa 15, Bartın 15; eksik: yok; eklenen: yok
- `health/en`: referans bölüm/çapa 15, Bartın 15; eksik: yok; eklenen: yok
- `pharmacies/tr`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `pharmacies/en`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `psychology/tr`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `psychology/en`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `opticians/tr`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `opticians/en`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `hearing_aids/tr`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `hearing_aids/en`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `medical/tr`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `medical/en`: referans bölüm/çapa 0, Bartın 0; eksik: yok; eklenen: yok
- `hospitals` alt sayfa yönlendirmesi dışında bölüm/çapa kaybı yok. Sağlık kökte `hospitals` içeren çapalar yalnız ana sayfa içi bölüm kimlikleridir (hmt-health-hospitals, hmt-health-private).

## 4. Editoryal denetim taramaları (tüm 14 Bartın dosyası)
- Şehir sızıntısı / editoryal not / test ifadesi taraması: TEMİZ (0 eşleşme)
- TR yazım (d/t uyumu: Bartın’da): TEMİZ

## 5. Doğrulama sonuçları
- 12/12 layout, `shared_layout` sözleşmesi kopyasıyla PASS: shape (strip'li), `__HMT_KEEP_CURRENT_COVER__`, ilçe kayıtları (registry Bartın ilçeleri), token beyaz listesi, EN required_i18n.
- `validate_city_districts` artık boş/geçersiz registry ilçe verisinde doğrulamayı atlatmaz (bilinmeyen şehir → false).
- `render_overview` ortak şehirlerde registry hatasında sabit Zonguldak başlığı kullanmaz (nötr genel başlığa düşer).
- PHP CLI sandbox'ta yok: lint ve birim testler NOT RUN. Sunucu komutları: `/opt/cpanel/ea-php83/root/usr/bin/php -l <dosya>` ve `/opt/cpanel/ea-php83/root/usr/bin/php tools/hmt-health-81/test-shared-layout.php`
