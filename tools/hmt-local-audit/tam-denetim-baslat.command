#!/bin/bash
set -euo pipefail

cd "$(dirname "$0")"

echo "HMT Yerel Denetim — tam denetim"
echo "Tam tarama yalnızca pilot teknik olarak kabul edildiyse başlayabilir."
echo "Siteye yazma yapılmaz; kapsam dışı URL'ler engellenir."
echo

if [ ! -f inventory-full.json ]; then
  echo "inventory-full.json bulunamadı."
  echo "Tam tarama envanteri kullanıcı tarafından ayrıca sağlanmalıdır."
  read -r -p "Çıkmak için Return tuşuna basın..."
  exit 1
fi

if [ ! -d node_modules ]; then
  echo "Bağımlılıklar bulunamadı. Önce kurulum.command çalıştırın."
  read -r -p "Çıkmak için Return tuşuna basın..."
  exit 1
fi

npm run typecheck
npm test

echo
echo "Pilot kabul raporu ve envanter CLI tarafından doğrulanacaktır."
read -r -p "Tam kapsamı açıkça başlatmak istiyor musunuz? [e/H] " answer

case "$answer" in
  e|E|evet|EVET)
    npm run full -- inventory-full.json
    ;;
  *)
    echo "Tam denetim başlatılmadı."
    ;;
esac

read -r -p "Çıkmak için Return tuşuna basın..."
