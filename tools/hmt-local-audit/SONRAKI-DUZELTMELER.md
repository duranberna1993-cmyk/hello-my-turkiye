# Sonraki araç düzeltmeleri

## Açık — EAI_AGAIN sınıflandırması

Diş Sağlığı TR / 390 px saha kaydında `route.fetch: getaddrinfo EAI_AGAIN` hatası `tool` olarak sayıldı. `src/browser.ts` içindeki `requestErrorOutcome()` geçici DNS çözümleme hatasını `connection` olarak sınıflandırmalı. URL izinleri, context kapanışı ve iptal önceliği korunmalı. Loopback regresyonunda sentetik `EAI_AGAIN` ile `connection=1`, `tool=0` ve route'un sonuçlandırıldığı doğrulanmalı. Bu kayıt kaynak kodunu değiştirmez.

[Saha kanıtı](../../reference/zonguldak-audit-validation/field-dentistry-tr-390/SAHA-RAPORU.md)
