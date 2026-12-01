# G16-A — Polylang TR/EN başvuru sayfası oluşturma, eşleştirme ve geri dönüş kılavuzu

**Kural: TR başvuru sayfası (ID 9229, slug `isletme-sahiplen-basvuru`) değiştirilmez.** Eklenti `hmt_claim_page_id` seçeneğini (9229) okur; EN çözümlemesi yalnız Polylang çevirisi üzerinden yapılır. Bu kılavuzdaki işlemler sayfa içeriklerine dokunmaz; yalnız yeni EN sayfası ve çeviri ilişkisi oluşturur.

Bu adım kurulumdan SONRA, ayrı bir adım olarak uygulanır. Her alt adımın sonunda doğrulaması vardır.

## 1. EN sayfası oluşturma (WP Yönetim Paneli)

1. `Sayfalar → Yeni Ekle` (Dil: **English** seçiliyken).
2. Başlık: `Claim your business` — Slug: `claim-your-business` (öneri; değişebilir).
3. Gövde: **yalnız** `[hmt_claim_listing_form]` kısa kodu. Başka içerik eklmez (TR 9229 gövdesiyle parite).
4. Şablon/meta alanlarına TR sayfadan başka bir şey kopyalanmaz.
5. Sayfayı **Taslak (Draft)** olarak kaydedin (önce taslak; yayınlama 3. adımın doğrulamasından sonra).

Doğrulama: sayfa editöründe dil kutusunda "English", çeviri ilişkisi henüz boş.

## 2. Polylang eşleştirme

1. `Sayfalar → Tüm Sayfalar → 9229 (İşletmeni Sahiplen – Başvuru)` düzenle (TR sayfa; **içerik değişmez, yalnız dil kutusu kullanılır**).
2. Polylang dil kutusunda "Çeviriler" bölümünde **English** alanına 1. adımdaki taslak sayfayı seçin.
3. Güncelle.

Doğrulama (editörde):
- EN sayfasında çeviri olarak 9229 görünüyor (karşılıklı `TR→EN` ve `EN→TR`).
- `wp-admin → Sayfalar` listesinde iki sayfa birbirine çeviri olarak bağlı.

## 3. Yayınlama ve anonim doğrulama

1. EN sayfasını **Yayımla**.
2. Oturum KAPALI bir tarayıcıda (anonim):
   - Zonguldak EN katalog kartlarındaki bağlantı: `Claim this business →` ve hedef EN başvuru URL'i (`/claim-your-business/` veya seçtiğiniz slug) ve `?listing_id=N`.
   - EN başvuru sayfası formu İngilizce; gizli alan `claim_language=en`.
   - TR kartlar ve TR form etkilenmemiş olmalı (`İşletmeni Sahiplen`, `claim_language=tr`).
3. `staging-verify.sh --claim-en <EN URL>` çıktısında `claim-en` satırları PASS.

**Kontrollü pencere notu (PATCH-AND-TESTS.md ile uyumlu):** staging erişim koruması doğrulanamıyorsa EN sayfası geçici yayınlama yerine Taslakta bırakılır; anonim EN rota testleri BLOCKED işaretlenir, oturumlu önizleme ile yetinilir.

## 4. Geri dönüş yöntemi (sırayla; kod/.htaccess değişikliği GEREKMEZ)

Eklenti EN sayfasını yalnız **yayımlanmış + karşılıklı çeviri eşlenmiş** durumda kullanır; aksi her durumda TR sayfaya güvenli düşer. Bu yüzden geri dönüş üç basit CMS işlemidir:

| Sıra | İşlem | Etki |
|---|---|---|
| 1 (yeterli) | EN sayfayı **Taslak'a al** (veya yayınlamadan geri çek) | Tüm EN sahiplenme bağlantıları ve formları otomatik TR'ye düşer; TR davranışı değişmez |
| 2 (gerekirse) | 9229 düzenle → Polylang kutusunda çeviri ilişkisini **ayır (detach)** | EN çözümlemesi kapanır; iki sayfa bağımsız kalır; silme gerekmez |
| 3 (nadir) | EN sayfasını **Çöp Kutusu'na taşı** | Yalnız 1–2 yetmediyse; ilişkiyi önce ayırın |

Geri dönüş sonrası doğrulama: `staging-verify.sh` — EN kart bağlantıları TR başvuru URL'ine gider (fallback PASS), `claim-en` adımları atlanır/bloke olur (beklenen durum).

## 5. Kesin yasaklar

- `hmt_claim_page_id` seçeneği değiştirilmez; 9229 silinmez/taslaklaştırılmaz.
- Eklenti dosyasına elle müdahale yapılmaz (kaynak sözleşmesi hash kapılıdır).
- EN sayfasında TR sayfadan içerik kopyalanmaz; gövde yalnız kısa kod olur.
- Bu kılavuzdaki işlemler canlı sitede uygulanmaz; yalnız staging.
