# Hello My Türkiye — Merkezi Tasarım Geçiş Planı

> ÇALIŞMA DALI: audit/central-design-81-il
>
> Bu belge yalnız mimari inceleme amaçlıdır. **Canlı WordPress'e otomatik dağıtım yapılmaz.**

## Amaç ve kapsam
81 il ve her ilde 21 konuyu aynı merkezi görsel sistemle yönetmek. Referans: [Zonguldak Deniz & Plajlar](https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=beaches). Onay/test ortamı: [Birol (sayfa ID 9596)](https://hellomyturkiye.com/hmt-test/sehirler/bartin/bartin-21-konu-sistem-pilotu/?hmt_konu=transport).

## Yedek envanteri ve inceleme başlangıcı (23.11.2026)
- **HMT Central Core 5.3.5** — kurulu sürüme ait kullanıcı yedeği: `HMT-Central-Core-5.3.5-Zonguldak.zip`. Ayrı 5.3.9 *test* arşivleri de var; bunları canlı sürüm sanmayın.
- **HMT Tasarım Merkezi 1.6.1** — `HMT-Tasarim-Merkezi-v1.6.1-30-Desen-Merkezi.zip`.
- **Birol pilot 0.3.12** — `HMT-Birol-Ulasim-v0.3.12-Gonderilen-15-Bolum.zip`. Eklenti dizin adı tarihsel olarak `hmt-bartin-21-pilot`; güncel WP sayfa başlığı **Birol**. Kullanıcıdan önceki kaynak kodu tekrar istemeyin.
- **Banner Rezervasyon Motoru 0.1.1** — `HMT Reklam Rezervasyon Motoru 0.1.1 Canli Test.zip`.
- **HMT Merkezi Banner 0.4.4**, **Directorist 8.12**, Directorist Konu Rehberi Köprüsü 1.3.2 — kaynak yedeği / entegrasyon sözleşmesi ayrıca doğrulanacak.

Bu ZIP'ler henüz GitHub'a kaynak dosya olarak aktarılmış değildir. Bu belge **kod incelemesinin tamamlandığı anlamına gelmez**.

## Tek yetkili modül sınırları
| Sahip | Sorumluluk |
| --- | --- |
| Central Core | 81 il kimliği, 21 konu anahtarları, TR/EN sayfa eşleştirmeleri |
| Tasarım Merkezi | ortak header, full-width hero, tipografi, tokenlar, motif, animasyon, kart düzeni, 21 konu navigasyonu, footer |
| Banner sistemi | reklam yeri, zaman, onay, reklam etiketi, işletme sıralaması |
| Directorist | gerçek işletme kayıtları, konumlar, fotoğraflar, detay bağlantıları |
| Pilot | Birol'a özgü test içerikleri, veri ve kabul testleri; kalıcı ikinci tasarım merkezi değil |

## Kabul koşulları
1. Zonguldak Deniz & Plajlar ve çalışan Tatil Planlayıcı **değişmeyecek**.
2. Birol'da 21 konu aynı ortak tasarımı kullanacak. Kullanıcının sağladığı Zonguldak Ulaşım içeriği pilot test metni olarak kalabilir; Bartın verisi olarak sunulmayacak.
3. Tam genişlikli hero, üst gezinme, TR/EN, 21 konu, gerçek işletme kartları, iki banner vitrini ve koyu footer aynı tasarım değişkenlerini kullanacak. HTML/CSS tekrarları ortadan kalkacak.
4. 390px ve 1440px test, yatay taşma yok; mobil menü, hover/touch hareketleri ve bağlantılar işlevsel.
5. Directorist sorguları ve reklam rezervasyonları ile kart görünümünün sorumluluğu birbirinden ayrılacak. Yanlış sponsor etiketi gösterilmeyecek.
6. İlçeler ayrı sayfa açılmadan il rehberi içinde düğmelerle sunulacak.
7. Testler ve geri dönüş planı onaylanmadan 81 ile dağıtım veya canlı deploy yapılmayacak.

## Güvenlik ve kaynak aktarımı
- Depo **private**. Kaynakları eklemeden önce sırlar, anahtarlar, .env, wp-config.php, oturum verileri, ziyaretçi/kullanıcı dökümleri ve özel iletişim bilgileri taranmalı.
- Fotoğraf ve diğer ikili medya dosyaları telif/lisans denetiminden önce eklenmemeli.
- İlk öncelik ilgili PHP/CSS/JS ve güvenli örnek JSON şemalarıdır. Hassas veya müşteri verili JSON örnekleri atlanmalıdır.
- Hedef dizinler: `plugins/hmt-central-core/`, `plugins/hmt-design-center/`, `plugins/hmt-bartin-21-pilot/`, `plugins/hmt-banner-planlayici/`, `integrations/`.
- GitHub'da kaynak sürüm kontrolü, WordPress'te ise mevcut çalışan canlı eklentiler ayrı tutulmalı.

## İş sırası
1. Arşivlerden güvenli kaynakları topla, sürüm envanteri çıkar.
2. Hook, shortcode, enqueue, veri kaynağı, CSS global selector ve sınıf bağımlılık haritası.
3. Ortak görsel bileşenlerin **tek sahipli** API tasarımı.
4. Yalnız Birol için branch/PR üzerinden kontrollü prototip ve test.
5. Kullanıcı onayı sonrası dağıtım planı.

Bağlı görev: [Merkezi tasarım mimarisi #1](https://github.com/duranberna1993-cmyk/hello-my-turkiye/issues/1).
