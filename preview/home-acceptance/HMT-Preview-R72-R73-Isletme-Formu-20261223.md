# HMT R72–R73 — Haritasız işletme formu ve ilk kayıtta ayrıntılar
23.12.2026 Preview. Staging / canlı değişmedi. Önceki 707 yayınlanmış işletme, 1 pending kayıt, mevcut koordinatlar, medya ve taksonomiler değiştirilmedi.

## R72
Kullanıcı açıkça onayladı: kayıt/düzenleme formunda harita ve Haritada Bul kaldırılacak; il/ilçe ve açık adres, işletme profilinde yol tarifi; mevcut koordinatlar ve Türkiye şehir haritası korunacak. Eski Nominatim doğrudan tarayıcı sorgusu, ücretsiz hizmet sınırları ve tekrarlı il/ilçe sorgusu nedeniyle güvenilir değildi. Harita API veya yeni ücretli servis kurulmadı.
- Directorist submission_form_fields ve single_listings_contents filtrelerinde yalnız map alanı çıkarılır, adres ve diğer alanlar korunur. Açık adres native template yerine güvenli düz input, harici otomatik adres sorgusu yok. Eski koordinat zorunluluk denetimi kaldırıldı. R19 profil yön tarifi gerçek açık adres + il/ilçe, adres yoksa geçerli eski koordinat; eski varsayılan koordinat reddedilir.
- R72_FORM_PROFIL_8_8_OK | YOL_TARIFI_3_3_OK | DB_YAZIM_YOK. Kullanıcı R73 ile birlikte gerçek form kabulü verdi. Yeni gerçek işletmenin gönderimi henüz test edilmedi.
- Yedek /home/hellomyt/HMT-R72-ADDRESS-ONLY.LpzPZQbF
- hmt-business-map-r15.php 0c82ac2c8618adf1c44bdd75c701e3c74d9945b5be868dc7c657b917316f3e93 -> 13f72b4c8e45e9d06af3e5e994f609ac39b275c529f0250a23684aac937c84be
- hmt-business-form-polish-r15.php 19db8662f13ffddb37ea03382d4bd8f9c6166099794960ef3ea6280300b52f63 -> eba5c45b9d76208be9d6cca036d76ff0f61e012825b1b0785f8a553318c36dcd
- hmt-business-r19.php 52d47f84a09df578df9842f65e8e2a8a35b366c11a1e7359c66adfe186e129e5 -> bb0a8fce33f9a7ce061b8f92803319ce1d3b0d0ec40f9f0f98d3e70475d293d9
- MU hmt-profile-templates/r72-business-address.php yeni; 389d44abfbee64061d98ceccfddecc3dc7a9f1f1df1579a9b59de635517902a3.

## R73
Kullanıcı ilk yeni işletme formunda ayrıntıların bulunmadığını belirtti. Kök neden: R18 wp_footer yalnız edit ve yetkili kayıt şartına bağlı, sadece directorist_update_listing_data filtresi vardı. Mevcut detay JSON (14 ortak alan, 13 grup, 10 tür kuralı) yeniden kullanıldı; yeni ve düzenleme için aynı doğrulayıcı, ayrı nonce, mevcut R20 yetki/pending koruması. Kategori seçimine göre TR/EN detay alanları açılır, yeni işletme için izinli ayrıntılar meta_input içinde saklanır; eski düzenlemede mevcut alanlar korunur.
- R73_266_KONU_DIL_OK | YENI_TR_EN_VE_EDIT_OK | YETKISIZ_3_3_RED | DB_YAZIM_YOK; PHP lint geçti. Kullanıcı "tamamdir sirada ne var" dedi.
- Yedek /home/hellomyt/HMT-R73-NEW-BUSINESS-DETAILS.r1fLNVvR.
- hmt-business-details-r18.php ed636a5c898b55ee0885f9e73f3947156287d9aa1a4aeea676e8db6521856b19 -> bc0af056ad3ef84bb684f6161d9c0b65deec4003335d286f77fac57c2d2b776f.
- Form görsel kabulü ile izole mantık testi, gerçek kayıt gönderme / sahiplenme / e-posta doğrulama kabulü yerine geçmez.

## Sonraki kabul
Geçici ve belirgin test kaydı ile yeni ilan yalnız pending, ayrıntılar ve medya saklama, başka kullanıcı düzenleme reddi, gerçek sahiplenme onayı ve geri alma. Test verisi gerçek kayıtlarla karışmamalı; mail dışa gönderimi ve ödeme olmayacak. Üretim, toplu kayıt yönetimi ve temiz canlıya geçiş ayrıca kabul edilir.
