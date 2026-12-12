# Düzce Restoranlar — 50 işletme kurulum paketi

**Durum:** Veri tamam. Staging'e uygulanmadı, canlıya dokunulmadı.
**Dal:** `dev/hmt-duzce-restoranlar-20261212`

## 1. Paket içeriği

| Dosya | Rol |
|---|---|
| `secim-uret.py` | Seçim ve importer satırlarını tek komutla üretir |
| `kaynak/duzce-legacy-business-recovery-20261212.json` | ChatGPT envanteri, sha256 `331cc0eeaa9238fef9d23747ab92144d1109af319cc69ac093485deb3258216b` |
| `kaynak/duzce-legacy-export-20261212.json` | `export-legacy.php` çıktısı, sha256 `e3501169ed3bca8974679ca29b7c9f41d21ceaca972435ceda419ed4e8588488` |
| `secim-50.json` | 50 seçili kayıt, kural, eski kategori ve kanıt |
| `import-rows.json` | Kabul edilmiş importer satır formatı — 50 satır, tamamı `rows` |
| `payload/`, `kur.sh`, `PAYLOAD.sha256` | Mevcut TR/EN sayfa paketi |

## 2. Seçim

224 `duzce_text_match_review` kaydından 50'si. Kural: fotoğrafı olanlar önce, ilçeler sırayla (her ilçeden
birer), başka il adı ve olası eski kimlik eşleşmesi olmayanlar önce, `legacy_id` artan.

Her satırda ilçe, adres ve telefon dolu; `hold` yok.

## 3. Fotoğraf

350 eski kaydın hiçbirinde fotoğraf yok: `attachments` 0, `_thumbnail_id` yok, `mekan_fotografi` yedi
kayıtta var ama değeri boş. `media_id_candidate` 50 satırın tamamında `null`. İkame görsel
kullanılmayacak; fotoğraf sonradan gerçek medya ile eklenir.

## 4. Uygulama sırası (onaydan sonra)

1. İl ve ilçe term çiftlerini doğrula. Konaklama kurulumundan kalıcı kalan çiftler:
   13075↔303880 Düzce, 13091↔303883 Merkez, 13077↔303885 Akçakoca, 13079↔303887 Cumayeri,
   13081↔303889 Çilimli, 13083↔303891 Gölyaka, 13085↔303893 Gümüşova, 13087↔303895 Kaynaşlı,
   13089↔303897 Yığılca. `restoranlar` kategori termi ayrıca doğrulanacak.
2. Mevcut Directorist V3 importer ile create-only aktarım: ücretsiz basic kayıt, TR asıl kayıt ve
   Polylang karşılıklı EN eşleşmesi. Eski post ID'leri kaynak referansı olarak korunur.
3. Hiçbir kayda sponsor, önerilen veya üyelik statüsü atanmaz.
4. Yedek, hash ve geri alma; kabul yalnız gerçek HTTP kontrolüyle.

## 5. Açık kapılar

- **Kapanmış işletme kontrolü:** adres ve telefon eski kayıttan geliyor; güncel faaliyet doğrulanmadı.
- **Konuralp ve Beyköy:** 17 kayıt sekiz ilçe dışında; otomatik eşlenmedi, seçim dışı kaldı.
- **Eski kategori metni:** 18 farklı değer `secim-50.json` içinde kanıt olarak duruyor; Directorist
  kategori termine eşleme kararı ayrı.
- **Mükerrer EN sayfaları** silinmedi; Registry'ye dokunulmadı.

## 6. Uygulanmayanlar

- Staging'e hiçbir şey kurulmadı; canlıya dokunulmadı; noindex kaldırılmadı.
- ChatGPT'nin Konaklama dosyaları değiştirilmedi; yalnız salt okunur incelendi.
- Yeni eklenti, yeni importer veya Düzce'ye özel PHP/CSS/JS yazılmadı.
