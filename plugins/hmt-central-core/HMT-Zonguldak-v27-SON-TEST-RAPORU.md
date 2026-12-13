# HMT Zonguldak — Restoran pilotu v27 / ayrıntılı QA

## Kapsam
Yalnızca `hmt-test` üzerindeki Zonguldak `?hmt_konu=restaurants` restoran pilotu. Bu belge, yerel kaynak kodu ile yapılan otomatik tarayıcı testlerini ve uzaktan alınabilen mevcut test-site özetini ayrı tutar. **v27 henüz gerçek WordPress test ortamına uygulanmadı.**

## Düzeltilen somut sorunlar
1. Her restoran kartına açılıp kapanan, yalnızca kayıtlı adres/telefon/ilçe/kategori bilgisini gösteren **Detaylar** bölümü eklendi.
2. Her kartta ilgili işletme adını URL parametresine taşıyan **İşletmemi sahiplenme talebi** bağlantısı eklendi. Bu, otomatik sahiplenme veya onay değildir; mevcut iletişim sayfasına gider.
3. Restoran pilotunda ayrı `verified_topic_promotions()` çıktısı engellendi; böylece varsa merkezi promosyon bloğunun ikinci kez eklenmesinden kaynaklanabilecek çift vitrin önlendi.
4. Değişen CSS için stil sürümü güncellendi (`1.1.8`); önbellekte eski CSS kullanımı azaltıldı.
5. Benzer sahne kullanan üç işletme kartının temsili fotoğrafı değiştirildi.
6. Sponsorlu, ücretsiz ve bağımsız editoryal seçki net ayrı tutuldu. Başvuru ve gösterim başarı vaadi yok. Sahiplenilmemiş işletmeye ücretli/önerilen etiketi atanmıyor.

## Yerel QA testleri
- Chromium: **320 / 360 / 390 / 768 / 1024 / 1280 / 1536** px.
- Her genişlikte **28/28** `<img>` yükleniyor.
- **20/20** restoran kartı ve **20/20** çalışır yerel `<details>` bilgi alanı.
- **20/20** işletme sahiplenme **talep bağlantısı**; farklı işletme adları URL'de korunuyor.
- İlçe filtresi: Devrek **2** sonuç; yemek kategorisiyle birleşince **0** sonuç ve boş sonuç mesajı; sonra reset **20** sonuç.
- `[hidden]` kartlarının gerçekten `display: none` olduğu kontrol edildi.
- Tüm testlerde yatay taşma yok; JavaScript çalışma hatası **0**.
- **5 PHP** dosyasının syntax testi başarılı; ZIP bütünlük testi başarılı.
- **21/21** konu WebP, **20/20** işletme görsel dosyası mevcut. Benzersiz dosyalar gerçek mekân fotoğrafı olduklarını kanıtlamaz; hepsi ilgili mutfak türüne ait temsili çalışmalardır.
- Görsel yakınlık taramasında üç benzer çift için yeni temsili görseller kullanıldı. pHash uzaklığı <=8 kalan çift yok; bu da her görselin tamamen özgün sahne olduğunu kesin kanıtlamaz.

## Gerçek WordPress durumu / henüz doğrulanmayanlar
- Uzaktan erişilebilen `hmt-test` restoran sayfası HTTP 200 ve 20 restoran başlığı gösteriyor. Ancak bu, **v27'nin orada kurulu olduğu** anlamına gelmiyor.
- Test sitesinin SEO canonical bilgisi hâlâ yalnızca Zonguldak ana sayfasına işaret ediyor; `?hmt_konu=restaurants` korumuyor. Test sitesi `noindex`, ama canlıya geçmeden düzeltme şart.
- 20 restoran kaydının hiçbirinde doğrulanmış **resmî web sitesi** alanı yok; sahte web sitesi linki konmadı.
- 20 restoranın **5** konumu bölge düzeyinde; kesin kapı adresi gibi gösterilmiyor.
- 20 restoranın telefonları kaynak kayıtlarında mevcut, telefonla canlı doğrulama yapılmadı.
- Gerçek üyelik, ödeme, profil sahiplenme/onay, reklam gösterim ve tıklama ölçümü **entegre değil**. Talep linki sadece iletişim sayfasını açar.
- Bilet.com/GetYourGuide linkleri var fakat satış/komisyon dönüşümü test edilmedi.
- Gerçek sunucuda v27 CSS/JS uyumu, temanın etkileri ve tıklama işlemleri **kurulumdan sonra** kontrol edilmeli.

## Yayına geçiş şartı
`hmt-test` üzerinde ayrı WordPress kurulumu olarak v27 dağıtılmalı, 20 restoranın kartları ve 21 konu navigasyonu gerçekte taranmalı, mobil ekran görüntüleri alınmalı, canonical problemi giderilmeli ve ardından kullanıcı onayı alınmalı. Üretim WordPress'e otomatik dağıtım yapılmadı.
