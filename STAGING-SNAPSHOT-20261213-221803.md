# Staging kaynak görüntüsü — 2026-12-13 22:18:03

**Bu dal nihai kabul edilmiş üretim dalı değildir.** Staging'deki dört eklentinin
kaynak anlık görüntüsüdür ve yalnız kaynak bütünlüğü/karşılaştırma için tutulur.

- **Arşiv:** `HMT-ORTAK-TASARIM-KAYNAK-20261213-221803.tar.gz`
- **Arşiv SHA-256:** `7053a86899f73b2152652b8f228db09c7fc7dec1f93a2f4950f35f3ce74f1afa`
- **Kaynak:** `https://staging.hellomyturkiye.com` (`hellomyt_hmttest`)
- **Kapsam:** `hmt-central-core`, `hmt-central-registry`, `hmt-design-center`,
  `hmt-shared-design-shell`
- **Dosya sayısı:** 582 (SHA-256 envanteri:
  `STAGING-SNAPSHOT-20261213-221803.sha256`)

## Yöntem ve sınırlar

- Arşivdeki dosyalar mevcut dalın üzerine kopyalandı.
- **Arşivde bulunmayan dosyalar silinmedi.** Bu dal bir "overlay" görüntüdür;
  yıkıcı bir ayna değildir. Git'te olup arşivde olmayan dosyalar (özellikle
  medya) staging'de silinmiş sayılmaz.
- Arşiv tam sunucu yedeği değildir: WordPress veritabanı, tema, diğer
  eklentiler ve büyük medya dosyaları kapsam dışıdır.
- Gizli anahtar/parola taraması yapıldı; bulgu yok.
- Bu görüntüdeki 2 yeni ve 9 değişik dosyanın hiçbiri erişilebilir Git
  commit'lerinde birebir bulunmuyor.
