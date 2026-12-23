# R80 – 81 il ortak ana sayfa yönetimi
- Preview üzerinde kuruldu; Staging/canlı değiştirilmedi.
- Ana sayfa yönetimi: Zonguldak ayrı kapsam/istisna değil. HMT Registry stored_province özel Zonguldak bypass'ı kaldırıldı. Önceki 80 shared overrides ve bulk pairs kayıtlarına dokunulmadı.
- Eski aç/kapat geçiş düğmesinin yerini 81 ilin doğrulanmış kaynak/sayfa çifti durum paneli aldı. Eski seçim verileri uyumluluk için korunuyor. Yönetim güvenliği: yetki, nonce ve doğrulanmış TR/EN Polylang karşılıklı eşleşmesi; HTTPS yerel site adresi ve render opt-in. Site özel hostname/noindex şartı yok. Yanlış host red testi başarılı. 
- İlçe tamamlayıcısı ortak, mevcut kayıtlar korunuyor.
- R80_TEST_OK | IL=81/81 | FARKLI_HOST=2/2 | YANLIS_HOST_RED_OK (aday, gerçek Registry verileri, örnek host ve ID'lerle). PHP lint başarılı; R80_OK.
- Kurulu dosyalar: hmt-zonguldak-home-refine/includes/home-fields.php 87c6d58185631718b03b6c0bc37d1d8731c9287ec1c016ba07fd6bd8843127cd; hmt-central-registry/includes/class-hmt-registry.php e661334fb2e65e725608b295f41dfe2888701b19e2237808dd656482ef417306.
- Yedek HMT-R80-ADMIN-81.WYCPH9wh; installer commit 2e0754bbe514ef7d59b7db913ab872ddb5c922ee SHA 528b34bc84070ab7e54f7ea09289e2f50a15698557e71f0033f44146b8e2182a.
- Gerçek yönetim paneli görsel kontrolü henüz raporlanmadı. R81: etkin alt sayfa kaynaklarında hmt_g15 legacy kapsam çağıranlarının envanteri; yürütülmeyen eski kodlar kanıtla ayrıştırılacak, mevcut veri/URL/şablon korunacak.
