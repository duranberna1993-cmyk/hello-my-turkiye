# Düzce işletme verisi — okunur dışa aktarım talebi

**Durum:** Birol onayı olmadan çalıştırılmayacak. Bu dosya yalnızca talebi ve salt okunur SQL'i içerir.

## Neden gerekli

Düzce'de Directorist `at_biz_dir` restoran kaydı **0**. Gerçek Düzce işletmeleri eski `mekanlar`
yazı türünde duruyor.

Staging REST API'sinden 350 kaydın kimliği alındı (ID 571–948, dört sayfa). Ancak REST yanıtında
adres, telefon, ilçe, kategori ve fotoğraf **yok**:

- `featured_media`: 350 kaydın tamamında `0`
- `taxonomies?type=mekanlar`: boş
- `acf`: boş
- `content`: boş
- `media?parent=<id>`: boş

Bu alanlar olmadan hiçbir işletme kartı üretilmeyecek; uydurma işletme, puan, fiyat veya çalışma
saati yazılmayacak.

## İstenen çıktı

Aşağıdaki sorguların sonucu CSV veya JSON olarak, **salt okunur** verilebilir. Tablo öneki `wp_`
değilse gerçek önek kullanılmalı.

```sql
-- 1) Yazı türü ve durum dağılımı
SELECT post_type, post_status, COUNT(*) AS adet
FROM wp_posts
WHERE post_type IN ('mekanlar', 'at_biz_dir')
GROUP BY post_type, post_status;

-- 2) 350 kaydın tamamı (ID 571-948), durum ayrımı olmadan
SELECT p.ID, p.post_title, p.post_name, p.post_status, p.post_date, p.post_modified,
       p.post_parent, p.post_content
FROM wp_posts p
WHERE p.post_type = 'mekanlar'
  AND p.ID BETWEEN 571 AND 948
ORDER BY p.ID;

-- 3) Hangi meta anahtarları gerçekten dolu?
SELECT pm.meta_key, COUNT(*) AS adet, SUM(pm.meta_value <> '') AS dolu
FROM wp_postmeta pm
INNER JOIN wp_posts p ON p.ID = pm.post_id
WHERE p.post_type = 'mekanlar'
GROUP BY pm.meta_key
ORDER BY dolu DESC, adet DESC;

-- 4) Bu kayıtların dolu meta değerleri
SELECT pm.post_id, pm.meta_key, pm.meta_value
FROM wp_postmeta pm
INNER JOIN wp_posts p ON p.ID = pm.post_id
WHERE p.post_type = 'mekanlar'
  AND pm.meta_value <> '';

-- 5) Taksonomi bağlantıları
SELECT tr.object_id, tt.taxonomy, t.name, t.slug
FROM wp_term_relationships tr
INNER JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
INNER JOIN wp_terms t ON t.term_id = tt.term_id
INNER JOIN wp_posts p ON p.ID = tr.object_id
WHERE p.post_type = 'mekanlar';

-- 6) Görsel bağlantıları
SELECT pm.post_id, pm.meta_key, pm.meta_value AS attachment_id
FROM wp_postmeta pm
INNER JOIN wp_posts p ON p.ID = pm.post_id
WHERE p.post_type = 'mekanlar'
  AND pm.meta_key IN ('_thumbnail_id', 'featured_image', '_hmt_cover_image_id');

SELECT a.ID, a.post_parent, a.guid, a.post_title, a.post_mime_type, a.post_status
FROM wp_posts a
WHERE a.post_type = 'attachment'
  AND a.post_parent IN (SELECT ID FROM wp_posts WHERE post_type = 'mekanlar');

SELECT post_id, meta_value
FROM wp_postmeta
WHERE meta_key = '_wp_attachment_image_alt'
  AND post_id IN (SELECT ID FROM wp_posts WHERE post_type = 'attachment'
                  AND post_parent IN (SELECT ID FROM wp_posts WHERE post_type = 'mekanlar'));

-- 7) Mükerrer denetimi için normalize ad grupları
SELECT LOWER(TRIM(post_title)) AS ad, COUNT(*) AS adet,
       GROUP_CONCAT(ID ORDER BY ID) AS kimlikler
FROM wp_posts
WHERE post_type = 'mekanlar' AND post_status = 'publish'
GROUP BY ad
HAVING adet > 1
ORDER BY adet DESC;
```

## Kapanmış işletme kontrolü

Adres/telefon doğrulaması yapılmadan kayıt aktarılmayacak. Kapanmış işletmeler aktifmiş gibi
gösterilmeyecek; şüpheli kayıtlar ayrı listede sunulacak.

## Envanterde işaretlenen kapılar

- **Başka il adı şüphesi: 22 kayıt.** Başlıkta Gaziantep, Bolu Dağı, Mengen, Hatay, Adana, Bafra,
  İzmir, Akçaabat, İstanbul geçiyor. İlçe alanı doğrulanmadan Düzce'ye aktarılmayacak.
- **Yer eki sonrası ortak ad: 3 grup.** `happy moon's` (610, 643), `merkez lokantası`
  (845, 897, 902, 925), `usta döner` (879, 926). Birleştirme kararı elle verilecek.
- **Tam ad mükerreri: 0.**

## Aktarım kuralı (onaydan sonra)

- Mükerrer işletme oluşturulmayacak: ad + ilçe + adres eşleşen kayıtlar birleştirilecek.
- Mevcut işletme ID'leri mümkün olduğunca korunacak.
- Başka illerin işletmeleri Düzce'ye taşınmayacak.
- İşletmelerin mevcut özgün fotoğrafları korunacak; ikame görsel kullanılmayacak.
- Sponsor / önerilen statüler kendiliğinden atanmayacak.
