# Zonguldak Diş Sağlığı — görünür H1 / CSS pilotu (27.11.2026)

**Yerel kısmi Chromium kabulü; kurulum yok, yayın kapıları kapalı, canlı NO-GO.** Mevcut SEO 0.2.8 çift onay mekanizması değiştirilmedi.

İki benzersiz eski TR/EN ham HTML örneğinde Astra'nın gizli H1'i yerine görünür kapak başlığının H1 olarak üretilmesi denenmiştir. H1'e `hmt-seo-topic-heading` sınıfı verilmiştir. Önceki yardımcının 27/27 yerel kontrolü ayrı kabul niteliğindedir.

## Arşiv Core CSS için denenmiş minimal seçici değişiklikleri

`modules/integrated-pilot/assets/motion-city.css` SHA-256 `5fea28a03c476848a68707bbdfd410b65947e841162b377834d2be2375a8cd2f`:

```diff
-.hmtip--motion .hmtmotion__cover h2
+.hmtip--motion .hmtmotion__cover :is(h2,h1:where(.hmt-seo-topic-heading))
-.hmtip--topic .hmtmotion__cover h2
+.hmtip--topic .hmtmotion__cover :is(h2,h1:where(.hmt-seo-topic-heading))
```

`modules/integrated-pilot/assets/province.css` SHA-256 `37a493108af2c96be3bb371e0aabff8350bcf423efa750d589b9226f59f40573`:

```diff
-.hmtip__hero h2
+.hmtip__hero :is(h2,h1:where(.hmt-seo-topic-heading))
```

Deklarasyonlar değişmez; özgüllük korunur. Eski H2 seçicileri çalışmaya devam eder. Bunlar yalnız arşiv dosyalarına karşı denenmiştir; kurulu dosyaların hash'i doğrulanmamıştır.

## Gerçek yerel ölçüm

Yerel Chromium, JavaScript kapalı, dış ağ istekleri engelli, iki Core CSS dosyası yerel olarak sağlandı; arşiv HTML'nin inline CSS'i korundu. Dört varyant (önce, stil yaması olmadan H1, stil yamasıyla aynı metin, stil yamasıyla yeni gerçek metin), 2 dil × 4 genişlik = 32 tarayıcı yüklemesi, 8 karşılaştırma.

| Dil | Genişlik | Yamasız farklı stil sayısı | Yamalı farklı stil sayısı | Görünür tek H1 | Yatay taşma |
|---|---:|---:|---:|---|---|
| TR | 320 | 7 | 0 | Evet | Yok |
| TR | 390 | 7 | 0 | Evet | Yok |
| TR | 768 | 7 | 0 | Evet | Yok |
| TR | 1440 | 7 | 0 | Evet | Yok |
| EN | 320 | 7 | 0 | Evet | Yok |
| EN | 390 | 7 | 0 | Evet | Yok |
| EN | 768 | 7 | 0 | Evet | Yok |
| EN | 1440 | 7 | 0 | Evet | Yok |

24 hesaplanmış stil özelliği karşılaştırıldı. Aynı metinle başlık konum/ebat eşitliği 8/8. Yamasız farklar font-size, line-height, letter-spacing, color, margin-top, margin-bottom, overflow-wrap.

## Kalan engel

36 farklı dış CSS URL yolu bu kısmi offline testte sağlanmadı. Gerçek Tienne font dosyası ve görseller de yüklenmedi. Kurulu Core, Tasarım Merkezi ve Diş Sağlığı CSS dosyaları; güncel ham HTML ve gerçek Chromium matrisi gerekli. GitHub Diş Sağlığı CSS kaynağında kapak H2'ye bağlı kurallar (masaüstü, mobil, text-shadow) bulundu, fakat bu ölçüme dahil değil. Dolayısıyla 8/8 sonucu görsel staging kabulü veya FOUC/CLS kanıtı değildir.

Geri alma: aday seçici değişikliklerini tersine çevir; aday H1 yardımcısını runtime'a bağlama. Canlı, diğer konular, işletmeler, Tatil Planlayıcı, Hastaneler ve OpenCode Registry dalına dokunulmadı.
