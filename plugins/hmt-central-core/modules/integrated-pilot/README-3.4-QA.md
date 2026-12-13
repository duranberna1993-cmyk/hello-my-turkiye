# HMT 3.4 — Şehir kartı kapsam (scope) koruması ve WordPress benzeri testler

- Zonguldak 21 konu kartının TR ve EN dillerinde üretimi yerel WordPress mock ortamında test edilir.
- Sağlayıcı city/topic/lang metadata döndürüyorsa istenen kapsamla uyuşmayan kayıt gösterilmez (fail-closed).
- Metadata vermeyen eski sağlayıcılar geriye dönük uyumluluk için desteklenir; bu durumda kaynak sağlayıcının kendisinin doğru kapsamı uygulaması gerekir.
- Yayınlanmamış, yanlış türde, yanlış dilde veya açık eşleştirmesi olmayan sayfalara bağlantı üretilmez.
- Önizleme yalnızca yönetici yetkisiyle mümkündür.
- 42 taslak korunur, otomatik yayın onayı verilmez; gerçek WordPress testi henüz yapılmamıştır.
