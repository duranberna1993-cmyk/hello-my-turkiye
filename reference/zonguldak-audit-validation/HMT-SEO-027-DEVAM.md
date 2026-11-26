# HMT SEO 0.2.7 — 26 Kasım 2026

0.2.7 /hmt-test üzerinde WordPress eklenti yükleme ve etkinleştirme aracının başarılı yanıtıyla kuruldu. Önceki 0.2.5 pasife alındı, aynı eklenti dizini güncellendi, 0.2.7 etkinleştirildi. Eski 0.1.0 konu sahibi pasif bırakıldı. Canlıya dağıtım yapılmadı.

## Kaynak eşleştirmesi
Merkezî Kayıt'ta yayınlanabilir kayıt yoksa Core 5.3.5 hash doğrulamalı onaylı havuzdan salt okunur meta taslağı. Registry önceliği korunur. Core taslağı kapak, tarih ve renderer kanıtı uydurmaz, yayın resolver'ına geçemez. Varsayılan head uygulama kapıları korunur.

## Kanıt
- 8 PHP lint başarılı; mevcut 15 metadata, 11 kaynak, 26 profil, 24 onay/head ve yeni 11 Core taslak kontrolü: toplam 87/87. WordPress test doubles ve gerçek arşiv Core kodu/verisi.
- Arşiv Diş Sağlığı 8 HTML kaydında (her dilde dört kopya) TR özel hero ve Core özet/bölüm başlıkları yok; EN Core özeti ve iki bölüm başlığı var. Yeni sunucu taraması değildir.
- ZIP SHA256: `686b0776929a1f98c71e525361903bfd34faf709a438f1cd7f4beb8a074f59dd`.
- Önceki 0.2.5 kurulum ZIP'i bütünlüğü doğrulandı; SHA256 `ec14ce389279c533c341fa7a37760f9839e7d48dd9a87e05d0005f1b1f1ad021`. Kurulu dosya hash'leri doğrudan okunmadı. Geri dönüş yalnız bu eklentiyi pasifleştir, eski ZIP'i yeniden yükle ve etkinleştir.

## Açık kabul
Gerçek yönetim ekranı/HTTP/Chromium ölçümü, TR özel renderer ve kapak adaptörü, görünür H1/Schema, 0.1.0 9H aktif/rollback görsel kabulü, Zonguldak diğer konular ve Bartın pilotu. Asistan, harita, Tatil Planlayıcı, Rank Math/ThinkRank ayarları değiştirilmedi. Bu rapor ayrı SEO audit dalındadır. Work/Codex görevi başlatılmadı.
