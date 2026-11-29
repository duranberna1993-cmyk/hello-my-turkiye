# Teşhis, kurulum ve geri dönüş

**Bu paket tekrar dağıtım talimatı değildir.** İşitme EN düzeltmesi staging’de kurulu. Kutudan çıkan doğrulanmış yeni dosyayı yalnız ilgili staging hash’i değişmiş ve kullanıcı tekrar kurulum onayı vermişse kullanın.

## Geçici teşhis

Sadece cPanel hesabında ve staging kimliği doğrulandıktan sonra çalıştırın. `bash teshis-kodlari/staging-http-teshis.sh 01-http-probe.php` çağrıların ve render’ın gerçek web bağlamını inceler. `02-load-layout-probe.php` ilk ret yükleyiciyse token/çeviri/yapıyı ayırır. Anahtar kurulum anında güvenli rastgele üretilir ve yalnız istek başlığında taşınır. Özel günlük ve geçici anahtar web kökü dışında 0700 dizindedir. Probu sadece tam host, fiziksel kök, DB, önek, EN rota ve İşitme konusu açar. Başlık/URL çapraz yönlendirme yok, genel cache yönetimi yok. `trap` geçici MU dosyasını ve özel dizini temizler. Yarıda kesilirse sadece bu koşuda oluşturulan `zz-hmt-hear-diag-*.php` ve eşleşen özel dizini kaldırın. Dağıtılan pakette kullanılabilir bir anahtar bulunmaz.

## Kaynak kontrolü ve değişiklik

- Çalışan renderer'ı sunucuda `sha256sum` ile ölç. Eski hash `2c799e57…a351`, kurulu hash `fc7d062d…a360`. Tam değerler 01’de.
- Yeni değişiklik için özel dizine `cp -p` ile yedek al, lint et, hash’i doğrula, aynı dosya sisteminde atomik yer değiştirme yap. Gerçek EN/TR GET başarısızsa geri dön.
- Değişimden önce `patch --dry-run < patchler/isitime-en-renderer.diff` ancak doğru eski kaynak çalışma kopyasında anlamlıdır. Diff etiketleri tek dosya adını taşır. Zaten yeni hash’te olan dosyaya uygulanmaz.

## Sunucudaki doğrulanmış yedeğe geri dönüş

Yalnız geri dönüş yetkisi verilirse cPanel Terminal’de:

```bash
(
  set -eu
  umask 077
  r=/home/hellomyt/public_html/hmt-test
  d=/home/hellomyt/hmt-hearing-en-fix.M9NqASxI
  f="$r/wp-content/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php"
  o="$d/renderer.before.php"
  cd "$r"
  test "$(pwd -P)" = "$r"
  test ! -L "$f"
  printf '%s  %s\n' \
    fc7d062d46e275fbf07ddd4254bb30e41e95fd96e3c8cfcdbc5d5017501ca360 "$f" \
    2c799e5781a54ac56be0a33692bd9dc5b2791d5ceed8e9502f075adba2e5a351 "$o" | sha256sum -c
  php -l "$o"
  t=$(mktemp "$d/rollback.XXXXXXXX")
  trap 'rm -f -- "$t"' EXIT
  cp -p -- "$o" "$t"
  mv -f -- "$t" "$f"
  sha256sum "$f"
)
```

Bu geri dönüş 29 Kasım İşitme EN çözümünü geri alır. Ortak önbelleği temizlemez, servis yeniden başlatmaz, veritabanına yazmaz.
