# G16-A v3 — sunucu kabul kaydı (2026-12-02)

Bu kayıt, operatörün staging sunucusunda yaptığı v3 kurulumunu ve kabul
sonuçlarını depoya geçirir. Kurulu eklenti dosyası bu kayıtla DEĞİŞTİRİLMEDİ.

## Kurulum gerçekleri (operatör raporu)

- Kurulu aday: `hmt-isletme-sahiplenme.php`
  SHA-256 `dc5d61ef7c967ccf1bc5ae6d9a549c92ee4e6a28daa83df4355e219046d924a6`
  (repo adayı v3 ile birebir aynı; kurulum sonrası dosyaya dokunulmadı).
- Geri dönüş yedeği:
  `/home/hellomyt/hmt-g15-backups/hmt-g16a-preflight.20261201T205228Z`
  (yedek hash = kurulu v2 `023e310d…dffdf3`; rollback.sh bu yedekle çalışır).

## Kabul sonuçları

| Kontrol | Sonuç |
|---|---|
| 64/64 EN sahiplenme bağlantısı | Önceki kabulde DOĞRULANDI (tekrar edilmedi) |
| TR/EN işletme seçim ekranları | ÇALIŞIYOR |
| Geçersiz kimlik uyarıları | ÇALIŞIYOR |
| TR/EN giriş yönlendirmeleri (listing 9153) | DOĞRULANDI |
| v3 doğrulayıcı ham sonuç | 41 PASS / 6 FAIL |
| 6 FAIL'in açıklaması | Kayıtlı HTML üzerinde DOM incelemesiyle açıklandı: 5'i sayfanın başka formundan, 1'i URL kodlama kontrolünden kaynaklanan yanlış-pozitif |
| Gerçek POST | **TAMAMLANMADI — PASS OLARAK İŞARETLENMEZ** |
| E-posta senaryoları | **TAMAMLANMADI — PASS OLARAK İŞARETLENMEZ** |
| Sunucu tarafı güvenlik senaryoları (nonce/403/409/429 akışı) | **TAMAMLANMADI — PASS OLARAK İŞARETLENMEZ** |

Tamamlanmamış senaryolar için kabullenebilir yol: kontrollü tarayıcı testi
(KABUL-TESTLERI.md B6–B9 planına uygun) — gerçek işletmeye geçerli başvuru
gönderilmeden; operatör onayı olmadan çalıştırılmaz.

## Yerel betik düzeltmesi (depo)

- `install.sh` ve `preflight.sh` içindeki PHP sürüm kontrolündeki
  `PHP_MAJOR_VERSION.*100` yazım hatası `PHP_MAJOR_VERSION*100` olarak
  düzeltildi (yalnız yerel paket betikleri; kurulu dosyaya etkisi yok).
  php-wasm 8.3 ile sonuç 803 olarak doğrulandı, `sh -n` temiz.
- Güncellenen SHA256SUMS.txt:
  - install.sh `e67538cd…aaee7c`
  - preflight.sh `8e492245…81bccce`
- Yeniden üretilen paket ZIP:
  `~/Downloads/HMT-G16A-V3-GUNCELLEME-20261201.zip`
  SHA-256 `28d1c2c4908a3b03f204d417a809abbba5062d3f066b409c3134ed5ade851700`
  (kurulum operatörün kendi yerel kopyalarıyla yapıldı; kurulu dosya hash'i
  yukarıdakiyle aynıdır; eski ZIP hash'i `7ea07d97…` geçersizdir).

## Sınırlar

- Sunucuda kurulum/rollback çalıştırılmadı (yalnız kayıt + yerel betik).
- `.htaccess` (hash `53fc17e8…`), veritabanı, wp-config, canlı site, Tatil
  Planlayıcı, Hastaneler, Harita ve Asistan sistemlerine dokunulmadı.
