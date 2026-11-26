# HMT SEO 0.2.6 — 26 Kasım 2026

## Gerçek durum
- /hmt-test üzerinde HMT SEO Kaynak Denetimi 0.2.5 aktif; 0.1.0 eski SEO sahibi pasif. Core 5.3.5, Merkezî Kayıt 0.4.17, Rank Math 1.0.283, ThinkRank 2.24.0 ve asistan 0.2.0 aktif olarak önceki bağlantı kontrolünde görüldü.
- 0.2.6 yerel adaydır; dağıtılmadı. ZIP SHA256 `1cab0d3046b334fc3227410eaaf6e1d8bc16c006319345560084a85284e63f64`.
- Önceki MacBook `HMT-SEO-Baseline-Kanit.zip` arşivinden TR/EN 320/390/768/1440 ham HTML dosyaları yeniden işlendi. Gerçek sunucuya yeni istek ve tarayıcı kabulü yapılmadı. Dört genişlikte her dilin ham HTML hash'i aynı; sekiz dosya iki benzersiz HTML içeriğini temsil eder.

## Kök neden ve değişiklik
EN sayfasında Rank Math `og:type=article`, ThinkRank `og:type=website` üretiyor. 0.2.5 güvenli head motoru bu alanı tekilleştirmiyordu. 0.2.6 class-safe-head.php KEYS listesine `og:type` ekler ve doğrulanmış konu sayfası için `website` üretir. Eklenti sürümü ve yönetim ekranı 0.2.6. Onay regresyonuna çift og:type örneği eklendi. Mevcut staging/TTL/kaynak/hero onay kapıları kaldırılmadı.

## Test kanıtı
- 8 PHP dosyası lint; onay/head regresyonu 24/24 ek kontrol, dahil edilen profil regresyonu 26/26.
- 8/8 arşiv HTML replay: 12 hedef meta alanı tekil; head sonrası tüm baytlar, JSON-LD, robots ve canonical korunuyor; OG/Twitter açıklamaları meta description ile eşit. Profiller önceki Diş Sağlığı 0.1.0 GitHub profiles.php dosyasından alındı. Bu doğrudan dönüşüm testidir; gerçek kaynak resolver/WordPress onay zinciri test edilmedi.
- TR ham hash `6f3ff05651396985d7045ab9f0094603b962b97e90a0d77469a1a6320fd5ec48`; EN `455758af3757bf3b41d63402a22addfe2ffa821d0e78d30513e7a97637b2c39e`.

## Açık işler
1. 0.1.0 gerçek aktif 9H görsel kabulü ve geri dönüş kanıtı.
2. Merkezî Kayıt boşken doğrulanmış Core havuzunu ve gerçek renderer/medya kaynağını bağlayan güvenli kaynak adaptörü. Kaynak doğrulaması atlanmamalı.
3. Görünür H1 ve Schema çakışmaları, EN article metadata kalıntıları ve EN işletme listesinin eksikliği ayrı renderer incelemesi. 0.2.6 bunları düzeltmez.
4. Güncel TR/EN dört viewport gerçek HTTP/Chromium kabulü. 0.2.6 onay kapıları ve geri dönüş doğrulanmadan aktif head dönüşümü yok.
5. Zonguldak diğer konular, sonra Bartın; 81 il dağıtımı henüz yok.

Normal sohbetten Codex oturumu kontrol edilemiyor; container ağında site DNS çözümlenemedi. Kullanıcıdan tekrar manuel test istenmedi. Bu rapor ayrı audit dalındadır; asistanın çalışma dalına ve canlı siteye müdahale edilmedi.
