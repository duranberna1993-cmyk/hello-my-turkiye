# HMT Devir Notu — c78d2f3

**Tarih:** 14 Aralık 2026
**Dal:** `dev/hmt-contract-driven-20261213`
**Kaynak commit:** `c78d2f3`
**İnceleme türü:** Salt okunur. Kod, paket, test veya sunucu işlemi yapılmadı.

---

## 1. Kapsam ayrımı

- **İlk kabul kapsamı:** Yalnızca **Bolu, Adana ve Bartın Alışveriş TR/EN** sayfaları.
- **Nihai hedef:** **81 ilin tamamı ve 23 ortak sayfa türünün tamamı** mevcut merkezî tasarım sistemine bağlanacak.

İlk kabul, nihai hedefin tamamlandığı anlamına gelmez. Üç il, üç farklı mevcut sayfa yolunu temsil eder; bunların doğrulanması diğer 78 ilin veya diğer 22 sayfa türünün tamamlandığını göstermez.

---

## 2. Ortak tasarımı şu an il/konu seçimine bağlayan koşul

**Dosya:** `plugins/hmt-design-center/includes/topic-renderer.php`
**Fonksiyon:** `hmt_dc_renderer_mode($city, $topic)` (c78d2f3, satır 21–25)

```php
return ($modes[$key] ?? '') === 'shared' ? 'shared' : 'legacy';
```

`$modes` = `hmt_dc_topic_renderer_modes` seçeneği, anahtar `il|konu`. Kayıt yoksa `legacy` döner; `hmt_dc_renderer_active()` ve `hmt_dc_renderer_scope()` buna bağlıdır.

---

## 3. 81 ilde varsayılan açma için en küçük nokta

1. **Ana nokta:** `hmt_dc_renderer_mode()` içinde kayıt yoksa `shared` döndür.
2. **Etkin olması için bitişik iki nokta:**
   - `hmt_dc_renderer_scope()` başındaki `!hmt_dc_renderer_modes()` erken çıkışı kaldırılmalı; yoksa seçenek boşken kapsam hiç hesaplanmaz.
   - `hmt_dc_renderer_save_mode()` içinde `legacy` seçimi `unset()` yerine açıkça `legacy` kaydedilmeli; yoksa geri alma kaydı silinir ve varsayılan yeniden açar.

---

## 4. Tek yerden geri alma

`hmt_dc_renderer_mode()` içinde ilk kontrol olarak tek ana anahtar:

- **Seçenek:** `hmt_dc_renderer_master`
- **Geri alma:** değeri `legacy` yap.
- **Tekrar açma:** `shared`.

Böylece 81 il × 23 tür tek noktadan kapatılır; `hmt_dc_topic_renderer_modes` kayıtları silinmez.

---

## 5. Tasarım açılımı ile içerik doğrulamasının ayrılması

- **Tasarım açılımı:** `hmt_dc_renderer_mode()` / `hmt_dc_renderer_active()`.
- **İçerik doğrulaması:** `hmt_dc_renderer_source()` (genel türler), `hmt_dc_shop_shared_scope()` + `hmt_dc_shop_ready()` (Alışveriş).
- İçerik doğrulaması il/konu/dil, TR/EN çifti, yayın durumu, şifre ve içerik varlığını ayrıca kontrol eder; yanlış il verisini açmaz.
- **Düzeltilmesi gereken içerik yan etkisi:** `hmt_dc_renderer_content()` Alışveriş dalında kapsam yoksa ve imzalı önizleme değilse `return $content;` eski tasarımı geri getirir. Ortak mod açıkken bu dal tasarımı koruyan bir "kullanılamıyor" durumuna dönmeli; eski sayfa yalnız veritabanında kalmalı.
- Eksik içerik: ortak tasarım + dürüst hazırlık durumu. Başka ilin içeriği: hiçbir koşulda.

---

## 6. Gerçek staging bulguları

### Bolu Alışveriş TR/EN
- Gizli sekmede ikisi de eski tasarımı gösteriyor; ortak renderer fiilen devrede değil.
- Eski HTML/CSS doğrudan WordPress sayfalarında: TR `#1559`, EN `#1561`. Kısa kod yok.
- EN sayfası Polylang'da TR'nin doğru eşi, ancak Registry'deki EN il kökünün altında değil. Yalnız "EN kökü altında ara" mantığı bu sayfayı bulamaz; çözüm Polylang çifti üzerinden olmalı.
- **Mevcut URL korunacak.**

### Adana Alışveriş TR/EN
- Sayfalar `[hmt_alt_sayfa]` kullanıyor.
- Kısa kodu `hmt-sistem.php` içindeki `hmt_render_subpage_silo_template()` karşılıyor (satır 1019–1073).
- Envanterde bu kısa kod **4.506 kayıtta** var; topluca kapatılmayacak.
- Bağlanacaksa yalnız Alışveriş kapsamında, diğer kayıtlar etkilenmeden yapılmalı.

### Bartın Alışveriş TR/EN
- İl sayfasında `?hmt_konu=shopping` ile açılıyor.
- Ayrı WordPress alt sayfası bulunmaması, konunun eksik olduğu anlamına gelmez; gerçek renderer il köküdür.
- Entegre il kökü + `hmt_konu` özel olarak ele alınmalı.

**Üç yol:** Bolu = fiziksel TR/EN çifti + doğrudan HTML/CSS; Adana = fiziksel sayfa + `[hmt_alt_sayfa]`; Bartın = il kökü + `?hmt_konu=shopping`.

---

## 7. Kısa TR/EN kabul listesi

**Mevcut il ana sayfası (TR ve EN ayrı):**
- URL ve canonical değişmemiş; hreflang doğru.
- Header/footer bir kez; yatay kayma yok.
- 15 konu kartı bir kez; eski 21 konu bloğu yok.
- İlçe kartları bir kez ve yalnız o ilin ilçeleri.
- Banner bir kez; Tatil Planlayıcı ve işletme listeleri çalışıyor.
- İçerik eksikse ortak tasarım korunuyor; başka ilin metni/fotoğrafı yok.

**Ayrı konu sayfası (TR ve EN ayrı):**
- Doğru il/konu/dil; TR/EN çifti Polylang ile doğrulanmış.
- Tek hero; bölüm sayısı ve başlıkları il verisinden; sabit 7 yok.
- Her bölümün görsel yuvası var; görsel yoksa bölüm bozulmuyor.
- 15 konu navigasyonu bir kez; ilçe bölümü bir kez.
- Yalnız o ilin içeriği, fotoğrafları, ilçeleri ve işletmeleri.
- Eski sayfa içeriği veritabanında duruyor; önizleme noindex/no-store.
- Renderer kaydı/geri alma sonrası hedefli TR/EN önbellek temizliği çalışıyor.

---

## 8. Durum

**BEKLİYOR:** Üç ilin altı gerçek TR/EN sayfasında ortak tasarımın fiilen açılması ve görsel/işlevsel kabul. Bu not bir kabul iddiası değildir.
