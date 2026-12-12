# Düzce Restoranlar — tam işletme aktarım adayı

**Durum:** Hazırlandı, uygulanmadı. Staging kurulumu için Birol onayı gerekir.
**Dal:** `dev/hmt-duzce-restoranlar-20261212`

## 1. Kapsam

350 eski `mekanlar` kaydı (ID 571–948) için salt okunur envanter ve Directorist V3 aktarım adayı.
Yeni sistem kurulmadı; mevcut Directorist V3 kayıt kapıları hedef alındı.

## 2. Dosyalar

| Dosya | İçerik |
|---|---|
| `kaynak/mekanlar-sayfa-{1..4}.json` | Staging REST ham yanıtları (salt okunur kopya) |
| `envanter-uret.py` | Envanteri ve adayı üreten betik |
| `mekanlar-envanter.json` | 350 kayıt: kimlik, slug, başlık, durum, mükerrer ve il şüphesi işaretleri |
| `aktarim-adayi.json` | Kayıt başına Directorist hedefi ve eksik alan kapıları |
| `ortak-vitrin-etiket-duzeltmesi.patch` | Ortak vitrin etiket düzeltmesi — **uygulanmadı** |
| `MEKANLAR-VERI-TALEBI.md` | Eksik alanlar için salt okunur SQL talebi |

## 3. Kanıtlananlar

- 350 kayıt, ID 571–948, dört REST sayfası.
- REST'te adres, telefon, ilçe, kategori ve fotoğraf yok: `featured_media` 350/350 sıfır,
  `taxonomies` boş, `acf` boş, `content` boş, `media?parent` boş.
- Tam ad mükerreri: 0.
- Yer eki sonrası ortak ad: 3 grup — `happy moon's` (610, 643), `merkez lokantası`
  (845, 897, 902, 925), `usta döner` (879, 926).
- Başka il adı şüphesi: 22 kayıt.
- Veri bloğu: 10 (B01 = ID 571–735, 165 kayıt).

## 4. Aktarım adayının kuralları

- Hedef: `at_biz_dir`, durum `draft`, dil `tr`.
- Konum: `at_biz_dir-location` il slug `duzce`; kategori: `at_biz_dir-category` slug `restoranlar`.
- Yasak meta: `_hmt_listing_translation_source` boş bırakılır; böylece EN sayfa aynı TR kayıtlarından
  beslenir ve mükerrer EN işletme kaydı oluşmaz.
- Ticari statü: yok. Hiçbir kayda sponsor, önerilen veya üyelik statüsü atanmaz.
- Mükerrer: birleştirme kararı elle verilir; mevcut kimlik korunur.
- Başka il şüphesi: ilçe doğrulanmadan aktarım yapılmaz.
- Her kayıtta `engel`: ilçe, adres, telefon, kategori, fotoğraf — SQL kapısı.

## 5. Kapılar (sıra)

1. Birol: salt okunur SQL dışa aktarımı (`MEKANLAR-VERI-TALEBI.md`).
2. Sekiz ilçe doğrulaması ve başka il şüphesi elemesi.
3. Kapanmış işletme kontrolü.
4. Mükerrer birleştirme kararı.
5. Fotoğraf eşleştirme — özgün görsel; ikame görsel yok.
6. Ortak vitrin patch'i için ayrı onay.
7. Kurulum: `kur.sh --onay`.

## 6. Otomatik etiket kök nedeni

`zonguldak-restaurant-experience.php` içinde `real_showcase()` `$kind` parametresini doğrudan etikete
çeviriyor; `paid()` ve `editorial()` yardımcıları tanımlı ama hiç çağrılmıyor. Ortak şehir dalında
`$kind` değeri `records[0..4]` sıra indeksinden geliyor. Bu yüzden sıradaki ilk iki kayıt, doğrulanmış
ticari statüsü olmasa da "HELLO MY ÖNERİYOR" ve "AYLIK ÜYELİK AVANTAJLARI" etiketi alıyor. Kart
üzerindeki etiketler ise doğrulamalı `HMT_Zonguldak_Listing_Tier_300::resolve()` çıktısından geliyor.

Patch, ortak şehir dalında vitrin seçimini `resolve()` modeline bağlar: `MODEL_HMT` → editorial,
`MODEL_SPONSOR` → sponsor, `MODEL_MONTHLY` → monthly; doğrulanmış kayıt yoksa vitrin kartı basılmaz.
Zonguldak dalı (sabit ZNG kimlikleri ve `legacy_grant`) değiştirilmez; çözüm 81 il için aynıdır.

## 7. Uygulanmayanlar

- Staging'e hiçbir şey kurulmadı; canlıya dokunulmadı; noindex kaldırılmadı.
- Mükerrer EN sayfaları silinmedi.
- Registry'ye dokunulmadı; paket `registry.json` içermez.
- Ortak vitrin patch'i üretildi, uygulanmadı.
