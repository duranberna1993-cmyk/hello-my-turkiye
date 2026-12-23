# HMT Preview R85–R87 – Ortak asistan (23 Aralık 2026)

## Kurulum ve kabul
- R85: Asistan Sohbet + Asistan Veri Köprüsü, 7 dosya, mevcut görünüm korundu. Kullanıcı yerel asistanı etkinleştirdi. Harici AI bağlantısı kapalı; API anahtarı/secret aktarılmadı. 324 il/dil/host mantık testi ve yanlış host reddi başarılı. Yedek `$HOME/HMT-R85-ASSISTANT.l8sdpPXl`. Düzeltmeli kurulum commit: 230a8bbd4bb594e0c93fa399cec28e7204916aaf.
- R86: Gerçek kaynağı `source_urls`, `source`, `admission_url` alanlarından okuyan ortak Gezilecek Yerler bağdaştırıcısı; parola korumalı aynı site REST isteğinde same-origin credentials ve origin kontrolü; mevcut ana sayfa gömülü formunun gerçek sohbet başlatıcısına bağlanması. Eski OpenCode/Codex raporundaki EN iş bağlamı adayının uygulanması: [önceki çalışma](https://github.com/duranberna1993-cmyk/hello-my-turkiye/blob/d9105150f306f884328aa1acc37c619f0b847678/ASISTAN/GOREV-01-V4/SON-IKI-KABUL.md).
- R86 kaynak SHA yazım hatasında güvenlik kontrolü kurulumu durdurdu; düzeltilmiş dosya: commit 0673c26b3f8b9b332d813cfa7bdf047a593b8270; SHA256 9ca259da10eeb908b5ce608e368732aca6f961da4d58fe631ca4b42662cbb611. Düzce/Bartın/Bolu 3×2 dil canlı veri dosyası testi 6/6. Harici çağrı yok. Yedek `$HOME/HMT-R86-ASSISTANT-REPLY.tFV6aY62`.
- Kullanıcı tarayıcıda ana sayfaya gömülü soru alanının geldiğini, soru yazınca mevcut yan asistanı açtığını doğruladı. Düzce gezi sorusu Aydınpınar, Samandere ve Balıklı Yaylası kayıtlarını ve doğru TR rehber bağlantısını döndürdü.
- R87: `where to stay` ile sınırlı eski konaklama konu algılaması genişletildi, konaklama sorusunun önceki bilet bağlamına karışması önlendi. 11/11 soru, 2/2 bağlam izole test başarılı. Kurulum commit 012d9c796973a13c8981cbfbcfb2da93214059c8. Yedek `$HOME/HMT-R87-ASSISTANT-INTENT.bsozRN5t`.
- Gerçek tarayıcı kabulü: “Where can I stay in Düzce?” beş mevcut işletme kaydı (Ramada by Wyndham Düzce, Turan Otel, Konsopa Otel, Hızel Otel, Grand Otel Konuralp) ve `/en/cities/duzce/?hmt_konu=accommodation` bağlantısı verdi; fiyat/saat doğrulanamadığını açıkça bildirdi.

## Kurulu kaynak SHA-256
- `hmt-asistan-sohbet/hmt-asistan-sohbet.php` 1ad7a01c37006e8569cb1cc1ee1e131cda3f92cd201102499e419a4e16e2d316
- `hmt-asistan-veri-koprusu/hmt-asistan-veri-koprusu.php` 1a875d2c4d67093a347c0cf1a0836a91b48528117267c55cb07a75b50e4917bf
- `hmt-shared-design-shell/includes/home.php` b8bf6c25b567ea50bc507ba9fc553e08f0390500540730c63cd35a9c684f3bd5

## Sınırlar / kalan
Preview test ortamı parola/noindex koruması aynen saklandı; staging ve canlıya yazılmadı. Kurulum aracı Preview kimlik kontrolü içerir, çalışma kodu mevcut sitenin Registry, veri ve doğrulanmış URL'lerini kullanır. Bu kabul tüm 81 ilin tüm sorularına veya tüm hizmetlerin gerçek tarayıcı işleyişine dair garanti değildir. Eski Türkçe ve İngilizce bilet/rezervasyon, tarih, işletme detayı ve tatil planı kabul senaryoları yerel modda ayrıca sınanacak. Dış AI üretimi (Gemini/Cloudflare) yapılandırılmadı, ücretli istek yapılmadı; ücretsiz kullanım ve yetkilendirme doğrulanmadan etkinleştirilmeyecek. Veri olmayan illerde kayıt uydurulmayacak.
