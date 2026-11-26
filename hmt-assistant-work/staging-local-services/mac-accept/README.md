# HMT Asistan MacBook kabul aracı

ZIP'i İndirilenler'e aç. Terminal'de mevcut Playwright proje dizininden tek komut çalıştır.

```bash
bash "$HOME/Downloads/HMT-Asistan-Mac-Kabul/run.sh"
```

Önceki Jakarta CSS kanıtı bilinen konumundaysa yeniden kullanılır. Başka yere taşındıysa `HMT_JAKARTA_CSS` değişkenini o dosyaya ayarlayabilirsin. Chromium farklı yoldaysa `HMT_CHROMIUM_PATH` mevcut çalıştırılabilir dosyayı gösterir. Kurulum ve bağımlılık indirme yapılmaz.

Yalnız Zonguldak staging sayfası, izinli statik kaynaklar ve asistanın tam REST POST adresi kullanılır. Yönlendirmeler, WebSocket, service worker ve diğer belge/API hedefleri engellenir. Affiliate butonları gerçek Chromium tıklamasıyla sınanır. Tıklanan izleme adresi REST yanıtıyla birebir karşılaştırılır ve varış navigasyonu durdurulur. Harici sağlayıcı sayfası açılmaz.

320, 390, 768 ve 1440 px için taşma ve sohbet paneli boyut kontrolü, dört PNG ve JSON özeti çıkar. 390 px'de üç sohbet isteğiyle iki affiliate, dil, şehir seçimi, aynı sekmede yenileme/hafıza, ilçe rehber bağlantısı ve temizleme sınanır. Aktif kampanya sıralamasının kaynağı ayrı WordPress doğrulamasıdır. Sonuç dosyası takip URL'si, istek gövdesi veya gizli anahtar saklamaz. Klasör varsa üzerine yazılmaz. Staging yönetim ayarları değiştirilmez.
