# KABUL — Düzce Restoranlar TR/EN

**Dal:** `dev/hmt-duzce-restoranlar-20261212`
**Tarih:** 2026-12-12
**Durum:** Hazır. Staging'e UYGULANMADI. Canlıya dokunulmadı. Noindex kaldırılmadı.

## 1. Teslim edilen dosyalar

| Dosya | Tür | İçerik |
|---|---|---|
| `plugins/hmt-design-center/data/restaurants/duzce.json` | yeni | TR şehir verisi |
| `plugins/hmt-design-center/data/restaurants/duzce.en.json` | yeni | EN şehir verisi |
| `plugins/hmt-central-core/modules/integrated-pilot/data/restaurants/part-02.json` | değişti | `cities.duzce.tr` / `.en` havuz kaydı |
| `plugins/hmt-central-core/modules/integrated-pilot/includes/topic-pages.php` | değişti | yalnız Düzce `restaurants` eşlemesi kaldırıldı (2 satır) |

Düzce'ye özel PHP, CSS, HTML, JS veya eklenti **oluşturulmadı**. Yeni merkezî sistem kurulmadı.

## 2. Veri kanıtları (her iki dilde aynı)

- 7 kaynak (hepsi https, resmî KTB / TÜRKPATENT)
- 9 yöresel lezzet, 8 ilçe, 3 ipucu, 2 rota, 4 SSS, 3 imza lezzet
- İmza lezzet kimlikleri TR/EN birebir aynı: `duzce-koftesi`, `akcakoca-melenguccegi-tatlisi`, `duzce-acikasi`
- 8 ilçe: Merkez / Central district, Akçakoca, Cumayeri, Çilimli, Gölyaka, Gümüşova, Kaynaşlı, Yığılca

## 3. İçerik doğrulaması

Tüm yöresel bilgiler resmî kaynaklardan alındı:

- Düzce Köftesi — Tescil No 308, 28.12.2017, Mahreç, sınır: Düzce ili
- Akçakoca Melengücceği Tatlısı — Tescil No 279, 18.12.2017, Mahreç, sınır: Akçakoca
- Düzce Acıkası — Tescil No 309, 28.12.2017, Mahreç
- Konuralp Pirinci — "Osmanlı Saray Mutfağının Pirinci", 1800'lü yıllar
- Çilimli Siyah Pirinç — C2024/000417, 31.12.2024, Mahreç (TÜRKPATENT)

Uydurma puan, yorum, fiyat, çalışma saati veya işletme **yazılmadı**.

## 4. Denetim

`python3 tools/hmt-duzce-restoranlar/denetim.py` → **DENETİM BAŞARILI**

Kapsam: şema, ilçe sayısı, imza lezzet sayısı, https kaynaklar, TR/EN anahtar + kaynak URL + lezzet kimliği eşleşmesi, şehir izolasyonu, yasak anahtar taraması, havuz kaydı `approved`, part-02'de diğer şehirlerin `null` kalması, betiklerde yasak komut yokluğu.

## 5. Paket testi (yerel replika)

1. `hazirla.sh` → BASE hash doğrulandı, yedek alındı, yeni dosyaların yokluğu doğrulandı.
2. `kur.sh --onay` → 4 dosya kuruldu, hedefte PAYLOAD hash'i doğrulandı.
3. Kurulum sonrası denetim → yalnız `registry.json: duzce 8 ilçe içermiyor` (depo dalı; staging'de 8 ilçe var).
4. `geri-al.sh` → BASE hash birebir geri geldi, iki yeni dosya kaldırıldı.

WP-CLI ve PHP `link()` kullanılmadı.

## 6. Açık engeller

1. **0 işletme:** Düzce'de Directorist `at_biz_dir` restoran kaydı yok. Gerçek işletmeler eski `mekanlar` yazı türünde; adres/ilçe/telefon/kategori/fotoğraf kamuya kapalı. Talep: `MEKANLAR-VERI-TALEBI.md`. Doğrulanmadan kart üretilmeyecek.
2. **Kapak görseli:** Şu an ortak jenerik `9540` (temsili, işletme fotoğrafı değil). Gerçek Düzce fotoğrafı doğrulanınca `hero.image_id` veya `hmt_integrated_topic_hero_image_id` ile atanmalı.
3. **Otomatik etiketleme:** Ortak şehirlerde Core, `records[2..4]` kayıtlarına kendiliğinden "HELLO MY ÖNERİYOR" / "AYLIK ÜYELİK AVANTAJLARI" etiketi basıyor (`zonguldak-restaurant-experience.php`). Ortak PHP değiştirilmedi; merkezî kurallar geçerli.
4. **Mükerrer EN sayfaları:** 9059 ile 8836/8561/7953/7775. Kapatılmadı, silinmedi — yalnız kanıt.
5. **Registry farkı:** Depo dalındaki `registry.json` Düzce için 8 ilçe ve `shared_guide` içermiyor; denetim bunu kapı olarak yakalıyor.

## 7. Kurulum

```bash
export HMT_ROOT=/home/hellomyt/public_html/hmt-test
tools/hmt-duzce-restoranlar/hazirla.sh
tools/hmt-duzce-restoranlar/kur.sh --onay
```

**Birol'un onayı olmadan çalıştırılmayacak.**
