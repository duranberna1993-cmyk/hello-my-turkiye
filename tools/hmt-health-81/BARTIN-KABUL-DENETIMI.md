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

### Ortak renderer ile ortak editoryal içeriğin ayrımı — gerçek durum

| Katman | Yaşadığı yer | Merkezden değişince tüm şehirlerde güncellenir mi? |
| --- | --- | --- |
| Renderer (PHP), CSS, tasarım kabuğu, kart/motif bileşenleri | `class-hmt-health-first-content.php`, `health-guides.css`, `hmtip-topic-guide` | **Evet** — tek kaynak, tüm shared_guide şehirlerine anında yansır |
| Genel editoryal metinler (rehber bölümleri, başlıklar, SSS) | **Her şehrin kendi JSON kopyasında** (`health-layouts/<şehir>/<konu>/{tr,en}.json`; Zonguldak bespoke plugin JSON) | **Hayır** — bugün tek noktadan değiştirilemez; her şehrin JSON'u ayrı güncellenmeli |
| Şehir verisi (ad, ilçe, kurum, resmî linkler) | Şehir JSON + `registry.json` | Zaten şehir bazlı tasarım; ortaklaştırılmaz |
| Kapak/bölüm fotoğrafları | Tasarım Merkezi + `__HMT_KEEP_CURRENT_COVER__` | **Evet** — mevcut merkezî fotoğraf yönetimi |

Bu, bilinen bir sınırlamadır: genel bir sağlık açıklaması merkezî olarak düzeltildiğinde Bartın ve gelecekteki şehirlerin JSON dosyalarına ayrıca uygulanması gerekir. Tek şehirli aşamada etkisi sınırlıdır; ikinci/üçüncü shared_guide şehri eklenmeden önce tek noktadan ortak içerik katmanı (renderer'daki şehir-bağımsız metin birleşimi) gerekecektir. Bu yeni mimari geliştirmesidir ve bu turda kullanıcı talebiyle yapılmamıştır.

## 3. İçerik paritesi — gerçek guide/after envanteri (referans → Bartın)

Her konu için Zonguldak referans JSON (`hmt-health-zonguldak/health-sections*.json`, `<konu>-zonguldak/first-render*.json`) ile Bartın JSON'unun `guide`/`after` blokları blok blok karşılaştırıldı: bölüm id'leri, `<h2>`, `<h3>`, `<article>` ve bağlantı sayıları.

| Konu / Dil | guide | after | h2 | h3 | article | Bağlantı | Eksik id | Fazla id |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| health TR | 13/13 | — | 13/13 | 42/42 | 34/34 | birebir | yok | yok |
| health EN | 13/13 | — | 13/13 | 42/42 | 34/34 | birebir | yok | yok |
| pharmacies TR | 8/8 | 6/6 | 6/6 + 3/3 | 20/20 + 15/15 | 19/19 + 8/8 | 13/13 + 9/9 | yok | yok |
| pharmacies EN | 8/8 | 6/6 | 6/6 + 3/3 | 20/20 + 15/15 | 19/19 + 8/8 | 13/13 + 9/9 | yok | yok |
| private_clinics TR | 11/11 | 2/2 | 9/9 + 1/1 | 40/40 | 32/32 | 19/19 | yok | yok |
| private_clinics EN | 11/11 | 2/2 | 9/9 + 1/1 | 40/40 | 32/32 | 19/19 | yok | yok |
| dentistry TR | 11/11 | 2/2 | 9/9 + 1/1 | 39/43 | 31/35 | 18/23 | yok | yok |
| dentistry EN | 11/11 | 2/2 | 9/9 + 1/1 | 39/43 | 31/35 | 18/23 | yok | yok |
| psychology TR | 11/11 | 2/2 | 9/9 + 1/1 | 40/40 | 32/32 | 19/19 | yok | yok |
| psychology EN | 11/11 | 2/2 | 9/9 + 1/1 | 40/40 | 32/32 | 19/19 | yok | yok |
| opticians TR | 12/12 | 2/2 | 10/10 + 1/1 | 43/43 | 35/35 | 21/21 | yok | yok |
| opticians EN | 12/12 | 2/2 | 10/10 + 1/1 | 43/43 | 35/35 | 21/21 | yok | yok |
| hearing_aids TR | 12/12 | 2/2 | 10/10 + 1/1 | 43/43 | 35/35 | 21/21 | yok | yok |
| hearing_aids EN | 12/12 | 2/2 | 10/10 + 1/1 | 43/43 | 35/35 | 21/21 | yok | yok |
| medical TR | 4/4 | 5/5 | 3/3 + 3/3 | 14/14 + 8/8 | 14/14 + 8/8 | 7/7 + 9/9 | yok | yok |
| medical EN | 4/4 | 5/5 | 3/3 + 3/3 | 14/14 + 8/8 | 14/14 + 8/8 | 7/7 + 9/9 | yok | yok |

**Tek içerik farkı — dentistry `hmt-den-public` (kasıtlı şehir verisi farkı):** Zonguldak referansı 6 kamu kurumu kartı içerir (Zonguldak Ağız ve Diş Sağlığı Merkezi, Karadeniz Ereğli ADSM, Çaycuma DH, Gökçebey DH, Devrek DH, Alaplı DH). Bartın'da doğrulanmış kamu kaydı 2 karttır: Şehit Cem Kanbur Ağız ve Diş Sağlığı Merkezi (bartinism.saglik.gov.tr) + MHRS randevu bağlantısı. Bölüm iskeleti (id, class, kart yapısı) korunmuştur; Zonguldak kurumları Bartın'a kopyalanmamıştır — kullanıcı kuralı gereği doğru davranış, içerik kaybı değildir.

**medical `top` alanı:** tek satırlık başlıktır; sayı farkı yalnızca şehir adı uzunluğudur ("Bartın'da öne çıkan medikal işletmeler").

## 4. Editoryal denetim taramaları (tüm 14 Bartın dosyası)
- Şehir sızıntısı / editoryal not / test ifadesi taraması: TEMİZ (0 eşleşme)
- TR yazım (d/t uyumu: Bartın’da): TEMİZ

## 5. Doğrulama sonuçları
- 12/12 layout, `shared_layout` sözleşmesi kopyasıyla PASS: shape (strip'li), `__HMT_KEEP_CURRENT_COVER__`, ilçe kayıtları (registry Bartın ilçeleri), token beyaz listesi, EN required_i18n.
- `validate_city_districts` artık boş/geçersiz registry ilçe verisinde doğrulamayı atlatmaz (bilinmeyen şehir → false).
- `render_overview` ortak şehirlerde registry hatasında sabit Zonguldak başlığı kullanmaz (nötr genel başlığa düşer).
- PHP CLI sandbox'ta yok: lint ve birim testler NOT RUN. Sunucu komutları: `/opt/cpanel/ea-php83/root/usr/bin/php -l <dosya>` ve `/opt/cpanel/ea-php83/root/usr/bin/php tools/hmt-health-81/test-shared-layout.php`
