# HMT Integrated Pilot 2.1 — Güvenli içe aktarma

Bu sürümde veri aktarımı önce tüm değişen JSON dosyalarını ve yedeklerini geçici dosyalara hazırlar. Bir dosya yazımı başarısız olursa önceden değişen dosyalar eski baytlarıyla geri alınır. Var olan kayıtlara yazma reddi, taslakların yayına çıkmaması, 81 il / 21 konu yapısı ve önceki 21 taslak korunur.

**Sınır:** WordPress canlı ortamı ve eşzamanlı yazıcılar test edilmedi. Yedeklerin adlandırılması `.json.bak` şeklindedir. Bu araç yalnızca çevrimdışı paket dosyalarına yazar.
