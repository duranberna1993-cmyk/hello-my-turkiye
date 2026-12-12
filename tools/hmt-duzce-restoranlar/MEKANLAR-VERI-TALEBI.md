# Düzce işletme verisi — okunur dışa aktarım talebi

**Durum:** Birol onayı olmadan çalıştırılmayacak. Bu dosya yalnızca talebi ve salt okunur SQL'i içerir.

## Neden gerekli

Düzce'de Directorist `at_biz_dir` restoran kaydı **0**. Gerçek Düzce işletmeleri eski `mekanlar`
yazı türünde duruyor; REST API yalnızca `id / slug / title` veriyor. Adres, ilçe, telefon, kategori ve
fotoğraf kamuya kapalı olduğu için doğrulama yapılamıyor.

Doğrulanmadan hiçbir işletme kartı üretilmeyecek; uydurma işletme, puan, fiyat veya çalışma saati
yazılmayacak.

## İstenen çıktı

Aşağıdaki üç sorgunun sonucu CSV veya JSON olarak, **salt okunur** verilebilir.

```sql
-- 1) Yazı türü ve durum dağılımı
SELECT post_type, post_status, COUNT(*) AS adet
FROM wp_posts
WHERE post_type IN ('mekanlar', 'at_biz_dir')
GROUP BY post_type, post_status;

-- 2) Düzce'ye ait mekanlar kayıtları
SELECT p.ID, p.post_title, p.post_name, p.post_status, p.post_date, p.post_content
FROM wp_posts p
WHERE p.post_type = 'mekanlar'
  AND p.post_status = 'publish'
  AND (p.post_title LIKE '%Düzce%' OR p.post_name LIKE '%duzce%' OR p.post_name LIKE '%konuralp%'
       OR p.post_name LIKE '%akcakoca%' OR p.post_name LIKE '%golyaka%' OR p.post_name LIKE '%kaynasli%'
       OR p.post_name LIKE '%yigilca%' OR p.post_name LIKE '%cumayeri%' OR p.post_name LIKE '%cilimli%'
       OR p.post_name LIKE '%gumusova%')
ORDER BY p.ID;

-- 3) Bu kayıtların meta ve taksonomi bağlantıları
SELECT pm.post_id, pm.meta_key, pm.meta_value
FROM wp_postmeta pm
INNER JOIN wp_posts p ON p.ID = pm.post_id
WHERE p.post_type = 'mekanlar';

SELECT tr.object_id, tt.taxonomy, t.name, t.slug
FROM wp_term_relationships tr
INNER JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
INNER JOIN wp_terms t ON t.term_id = tt.term_id
INNER JOIN wp_posts p ON p.ID = tr.object_id
WHERE p.post_type = 'mekanlar';
```

Tablo öneki `wp_` değilse gerçek önek kullanılmalı.

## Kapanmış işletme kontrolü

Adres/telefon doğrulaması yapılmadan kayıt aktarılmayacak. Kapanmış işletmeler aktifmiş gibi
gösterilmeyecek; şüpheli kayıtlar ayrı listede sunulacak.

## Aktarım kuralı (onaydan sonra)

- Mükerrer işletme oluşturulmayacak: ad + ilçe + adres eşleşen kayıtlar birleştirilecek.
- Mevcut işletme ID'leri mümkün olduğunca korunacak.
- Başka illerin işletmeleri Düzce'ye taşınmayacak.
- İşletmelerin mevcut özgün fotoğrafları korunacak; ikame görsel kullanılmayacak.
- Sponsor / önerilen statüler kendiliğinden atanmayacak.
