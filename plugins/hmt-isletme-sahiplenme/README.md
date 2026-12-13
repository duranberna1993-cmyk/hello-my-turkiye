# HMT İşletme Sahiplenme – Yönetici Onaylı 1.0.0

**Yalnızca** `https://hellomyturkiye.com/hmt-test/` üzerinde etkinleştirilmek üzere hazırlanmıştır. Ana siteye kurulmaz. Bu, Directorist'in ücretli *Claim Listing* eklentisi değildir; HMT'ye özel bağımsız, ücretsiz başvuru/onay iş akışıdır. Directorist `at_biz_dir` kaydı ve WordPress `post_author` alanıyla entegre olur.

## Kurulum

1. Test WordPress yedeğini alın.
2. `https://hellomyturkiye.com/hmt-test/wp-admin/` → Eklentiler → Yeni Ekle → Eklenti Yükle → bu ZIP'i kurun ve etkinleştirin.
3. Etkinleşince `/hmt-test/isletme-sahiplen-basvuru/` sayfası otomatik oluşur (`[hmt_claim_listing_form]`).
4. Normal Zonguldak işletme rehberi kartlarında `İşletmemi Sahiplen` linki bu sayfaya ilgili **Directorist işletme ID'si** ile gider. Mevcut bannerlar değişmez.
5. Başvuran kullanıcı `/hmt-test/sign-in-2/` sayfasından giriş yapar; işletme ilişkisini, telefonunu ve yetki açıklamasını doldurur.
6. Yönetici: WordPress → Directorist/İşletme Kayıtları → **HMT Sahiplenme** menüsünden bekleyen talepleri görür. Önce işletmeyi bağımsız yoldan doğrular, ardından doğrulama kutusunu işaretleyip **Sahipliği Onayla ve İşletmeyi Devret** der.
7. Onayla birlikte Directorist `post_author` doğrulanan kullanıcıya geçer, `_hmt_claim_verified_user_id` kaydedilir, normal karttaki `İşletmemi Sahiplen` yazısı kalkar ve `İşletme sahibi doğrulandı` görünür. Aynı kayıt ikinci kez sahiplenilemez. Red veya yanlış onayı geri alma işlemleri desteklenir.

## Güvenlik ve veri

- Başvurular yalnızca oturum açmış hesaplardan alınır. WordPress nonce + giriş kontrolü + yönetici yetkisi + ikinci onay kutusu vardır.
- Her işletme için tek bekleyen başvuru kilidi; hesap başına günlük 5 başvuru sınırı vardır.
- Başvuru telefon/kanıt bilgileri, halka açık rehberde değil, erişime kapalı `hmt_owner_claim` kayıtlarında tutulur.
- Otomatik sahiplik devri **yoktur**. İşletme sahibi yetkisi yönetici tarafından kontrol edilmelidir.
- İleti bildirimleri `wp_mail()` kullanır. WP Mail SMTP yapılandırmasının gerçek gönderim testi ayrı yapılmalıdır.
- Önceki Directorist işletmeleri, sahiplik kayıtları, 42 tanıtım seçimi ve bannerlar değiştirilmez; ücret veya ödeme kaydı oluşturulmaz.
- **Önemli:** Sahipliği henüz onaylanmamış Directorist detayında varsayılan `Author Info` site yöneticisi adını gösterebilir. Bu WordPress kayıt yazarıdır, doğrulanmış işletme sahibi değildir. Directorist → Directory Builder → Single Page Layout → `Author Info` bloğunu gerekirse ayrıca kapatın; bu eklenti alanı otomatik değiştirmez.

## Pilot ve gelecek genişleme

- Zonguldak'taki mevcut normal HMT kartları otomatik bağlanır. `/hmt-test/` path kilidi yanlış kurulumları önler.
- Gelecekteki il şablonlarında `hmt_claim_link_for_listing($directorist_id, 'tr')` ile aynı sahiplenme kimliğini kullanabilirsiniz.
- Bu modül **henüz resmi Directorist Claim Listing uzantısıyla birlikte kullanılacak şekilde test edilmemiştir**. Aynı anda iki farklı sahiplenme akışı etkinleştirmeyin.
- Ücretsiz sahiplenme ile reklam/sponsorluk ayrı kavramlardır. Ödeme yapıldığı iddiası oluşmaz.

## Geri alma

- Eklenti devre dışı bırakılırsa yeni sahiplenme bağlantısı formu kapanır; işleme alınmış Directorist sahiplikleri ve başvuru kayıtları otomatik silinmez.
- Yanlış onay, yönetici talep ekranından **Sahipliği Geri Al** ile kayıt daha önceki kullanıcı hesabına döndürülerek geri alınabilir.

## İlk kabul testleri

- Eklenti etkin ve başvuru sayfası 200 dönüyor mu?
- Normal kart linki `/isletme-sahiplen-basvuru/?listing_id=...` açıyor mu?
- Üye olmadan form yerine giriş bağlantısı çıkıyor mu?
- Test üyesi başvurunca yönetici menüsünde *pending* görüyor mu? E-posta gönderimi çalışıyor mu?
- Yönetici doğrulama kutusu olmadan onaylayamıyor mu?
- Onaylandıktan sonra `post_author` başvurana geçip kartta bağlantı kalkıyor mu?
- Bannerlar, 12 konu, Tatil Planlayıcı ve diğer sayfalar değişmeden kalıyor mu?

PHP 7.4+, WordPress/Directorist çalışır kurulum gerektirir. Ön testler PHP sözdizimi ve örnek kart HTML'i üzerinde yapılmıştır; **gerçek başvuru–onay uçtan uca testi kurulumu takip etmelidir**.
