# G15 aktarım ve bütünlük durumu — 30 Kasım 2026

**G15_INTEGRITY_PASS — G15 kaynak aktarımı ve zorunlu SHA-256 başlangıç kapısı kabul edildi. Copilot gerçek geliştirmeye başlayabilir.**

Denetlenen kaynak aktarım commit: `8b790b111f7cc44d36eb90458798d78d9cc911ef`.

## GitHub yapısal denetimi
- GitHub recursive tree eksiksiz (`truncated=false`): G15 altında 1318 dosya.
- original/plugins: 583/583, v4/plugins: 583/583. Her iki manifestin yolları ağaçla eksiksiz eşleşti.
- İlk 123 kaynak manifestinin SHA-256 kayıtları birleşik orijinal manifestle 123/123 eşleşti.
- Orijinal ve V4 arasında 15 farklı Git blob; değişen dosya kümesi SHA-256 manifest farkıyla aynı. Diğer 568 blob aynı.
- 5/5 arşiv, V1–V4 geçmişi, raporlar, testler ve görev belgesi mevcut.

## MacBook gerçek SHA-256 kabulü
Kullanıcının 30 Kasım 2026 tarihli Terminal çıktısı: `git archive 8b790b111f7cc44d36eb90458798d78d9cc911ef G15` ile çıkarılan dosyalar üzerinde `shasum -a 256 -c` kontrolleri, `set -e` ve `set -o pipefail` ile başarıyla tamamlandı.

```text
archives/HMT-G15-ADAY.zip: OK
archives/HMT-G15-ADAY-V2.zip: OK
archives/HMT-G15-ADAY-V3.zip: OK
archives/HMT-G15-ADAY-V4.zip: OK
archives/HMT-G15-EK-KAYNAK.tar.gz: OK
ORIGINAL 583/583 PASS
V4 583/583 PASS
G15_INTEGRITY_PASS
/Users/suki/HMT-G15-VERIFY.yY2H8XiZ
```

Toplam 1171/1171 arşiv ve kaynak dosyası kontrolü başarılı. `f4e5813bbc0950e60539e6a270fed85a35b89b40` commit'inde devir raporundaki eksik dört hash karakteri düzeltildi; arşivler ve kaynaklar değiştirilmedi. Bu kabul kullanıcı tarafından sağlanan gerçek Terminal çıktısına dayanır; ChatGPT MacBook üzerinde komutu doğrudan çalıştırmadı.

## Copilot devam talimatı
G15-GOREV.md ve G15/DEVIR-VE-DENETIM.md belgelerini oku. Yukarıdaki başlangıç kapısı tamamlanmıştır; aynı kontrolleri gereksiz tekrarlama. Kaynaklar değişmedikçe yerel checkout veya arşiv hash hesabı yapamaman geliştirmeyi engellemez. Yeni bütünlük uyuşmazlığı varsa dur ve somut kanıtı bildir. `original/manifests/extra-sha256.txt` boş; boş manifest ayrı bir PASS değildir. İlk 123 kaynak arşivinin özgün tar dosyası, eğitim görsel assets ve gerçek Mac baseline ham kanıtları mevcut değil; eksikleri uydurma. G15-GOREV.md kapsamındaki gerçek kod geliştirmesine başla. V4'ü kurma. Orijinal kaynakları ve arşivleri koru, geliştirmeyi ayrı aday ağacında commit et.

Main, G16-A, sunucu, veritabanı ve korunan sistemler değiştirilmeyecek. Bu kayıt WordPress kabulü veya kurulum onayı değildir.
