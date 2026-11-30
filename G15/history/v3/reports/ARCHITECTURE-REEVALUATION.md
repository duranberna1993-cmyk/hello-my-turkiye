# §4 Mimari yeniden değerlendirme — V1'deki yeni eklentiler V2'de KALDIRILDI

## V1'de ne yapılmıştı
`hmt-g15-parity`, `hmt-g15-home-parity` yeni paylaşılan eklentiler eklenmişti + `routed_topic` + `hmt-zonguldak-egitim-gorsel`.

## Neden kaldırıldı (V2)
- **"Mevcut merkezî sistem içinde çözülebilen sorunlar için yeni eklenti oluşturma."** Görev yükü `hmt-central-core` + satellite'ler + `hmt-central-banner` + `hmt-central-registry` + Polylang + SEO ile zaten var; sorun **(a) kırık içerik zinciri (eksik kaynak)** ve **(b) satellite TR-only kapıları**. Bunlar mevcut eklentilerde çözülür; yeni eklenti **gereksiz**.
- **"Yeni eklenti zorunluysa mevcut renderer, SEO, Polylang ve merkezî kayıt sistemiyle çakışmadığını kanıtla."** Kanıtlanamaz: `class-hmt-core-bridge-adapter.php`, `manifest.json`, `hmt-central-registry` eksikleri, satellite EN kaynağı, gerçek runtime, staging **yok**. Kanıtlanamayan yeni eklenti **eklenmez**.
- **§3 gerçek çözüm kaynak istiyor → dur.** 

## V2 minimal güvenli çekirdek düzeltme
Yalnızca **mevcut** `hmt-central-core/.../hmt-integrated-pilot.php` `routed_topic()` `sanitize_key(wp_unslash(...hmt_konu))` (kapsam kontrolü == içerik araması; korunan bozulmaz; `hmt_bridge_content` önceliği değişmez; `matches_requested_scope` korunur). **Yeni eklenti yok.**

## Korunan + renderer + SEO + Polylang + merkezî kayıt (dokunulmaz)
`hmt-central-core` (kaynak + eksikler sunucuda), `hmt-central-registry`, `hmt-central-banner`, `hmt-design-center`, satellites, `HMT_IP_Motion_City`, `HMT_IP_Zonguldak_SEO`, `HMT_IP_Pools_100`, `HMT_IP_Topic_Pages`, `hmt-zonguldak-home-refine`, `hmt-events-*`, `hmt-zonguldak-*`, Polylang `pll_*`, RankMath/ThinkRank, `hmt-central-banner`, işletme... **çakışma: minimal tek `sanitize_key`; kaynak diğer filtreleri değiştirmez; korunan sisteme dokunmaz.** Çakışma tam kanıtı staging runtime + eksik kaynak (STOP).

## 81 il ortak mimari
Değişiklik şehir özel **sabit** eklemez; `routed_topic` zaten `province`/`city`,`topic`,`lang`,`hmt_konu`,Polylang jenerik. V2 minimal `sanitize_key`. Şehir/konu/dil ayrı. 81 il için ayrı kod üretilmez; **ortak mimari korunur.**

## V1 artefaktları
V1 `HMT-G15-ADAY.zip` saklanır ama **kurulum için kabul edilmedi**; V2 `HMT-G15-ADAY-V2.zip` düzeltilmiş. (V1 analiz/rapor korunur.)
