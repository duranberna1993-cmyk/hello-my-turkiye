# Düzce Restoranlar — 50 işletme kurulum paketi

**Durum:** Veri kapısı açık. Staging'e uygulanmadı, canlıya dokunulmadı.
**Dal:** `dev/hmt-duzce-restoranlar-20261212`

## 1. Paket içeriği

| Dosya | Rol |
|---|---|
| `secim-uret.py` | Seçim ve importer satırlarını tek komutla üretir |
| `kaynak/duzce-legacy-business-recovery-20261212.json` | ChatGPT envanteri, sha256 `331cc0eeaa9238fef9d23747ab92144d1109af319cc69ac093485deb3258216b` |
| `secim-50.json` | 50 seçili kayıt, kural ve kanıt |
| `import-rows.json` | Kabul edilmiş importer satır formatı — şu an 50 satırın tamamı `held_rows` |
| `payload/`, `kur.sh`, `PAYLOAD.sha256` | Mevcut TR/EN sayfa paketi (değişmedi) |

## 2. Seçim

224 `duzce_text_match_review` kaydından 50'si. Kural: fotoğrafı olanlar, sonra başlığında başka il
adı geçmeyenler, sonra `legacy_id` artan. Seçilen aralık: ID 572–778.

Envanterde `featured_media_rest` 224 kaydın tamamında `0`; fotoğraf önceliği export çıktısı
geldiğinde uygulanır ve liste aynı komutla yeniden üretilir.

## 3. Kesin engel

Adres, telefon, ilçe ve fotoğraf yalnız `export-legacy.php` çıktısında bulunur. Çıktı hiçbir dalda
yok; araç staging'de henüz çalıştırılmamış. Bu alanlar olmadan satırlar `hold` kalır ve aktarım
yapılmaz.

## 4. Kapıyı açacak komut (yetkili staging operatörü)

```bash
mkdir -p /home/hellomyt/hmt-export/docs /home/hellomyt/hmt-export/tools/hmt-duzce-accommodation
# docs/duzce-legacy-business-recovery-20261212.json ve
# tools/hmt-duzce-accommodation/export-legacy.php bu yapıya kopyalanır
cd /home/hellomyt/hmt-export
/opt/cpanel/ea-php83/root/usr/bin/php tools/hmt-duzce-accommodation/export-legacy.php \
  > /home/hellomyt/hmt-duzce-legacy-export.json
```

Araç salt okunurdur (`START TRANSACTION READ ONLY`, rollback), yalnız kamuya açık işletme alanlarını
ve görsel bağlantılarını verir; parola, e-posta, sahip ve oturum anahtarları dışarı aktarılmaz.

## 5. Çıktı gelince

```bash
python3 tools/hmt-duzce-restoranlar/secim-uret.py \
  --envanter tools/hmt-duzce-restoranlar/kaynak/duzce-legacy-business-recovery-20261212.json \
  --export /home/hellomyt/hmt-duzce-legacy-export.json \
  --limit 50 \
  --out-secim tools/hmt-duzce-restoranlar/secim-50.json \
  --out-rows tools/hmt-duzce-restoranlar/import-rows.json
```

Beklenen: fotoğrafı olanlar öne geçer, ilçe/adres/telefon dolur, `rows` 50 ve `held_rows` yalnız
gerçekten eksik veya şüpheli kayıtlar olur.

## 6. Uygulama sırası (onaydan sonra)

1. İl ve ilçe term çiftlerini doğrula. Konaklama kurulumundan kalıcı kalan çiftler:
   13075↔303880 Düzce, 13091↔303883 Merkez, 13077↔303885 Akçakoca, 13079↔303887 Cumayeri,
   13081↔303889 Çilimli, 13083↔303891 Gölyaka, 13085↔303893 Gümüşova, 13087↔303895 Kaynaşlı,
   13089↔303897 Yığılca. `restoranlar` kategori termi ayrıca doğrulanacak.
2. Mükerrer ve olası eski kimlik eşleşmeleri elle karara bağlanır; kimlikler korunur.
3. Kapanmış işletme kontrolü.
4. Mevcut Directorist V3 importer ile create-only aktarım: ücretsiz basic kayıt, TR asıl kayıt ve
   Polylang karşılıklı EN eşleşmesi. Eski post ID'leri kaynak referansı olarak korunur.
5. Hiçbir kayda sponsor, önerilen veya üyelik statüsü atanmaz.
6. Yedek, hash ve geri alma; kabul yalnız gerçek HTTP kontrolüyle.

## 7. Uygulanmayanlar

- Staging'e hiçbir şey kurulmadı; canlıya dokunulmadı; noindex kaldırılmadı.
- ChatGPT'nin Konaklama dosyaları değiştirilmedi; yalnız salt okunur incelendi.
- Yeni eklenti, yeni importer veya Düzce'ye özel PHP/CSS/JS yazılmadı.
- Mükerrer EN sayfaları silinmedi; Registry'ye dokunulmadı.
