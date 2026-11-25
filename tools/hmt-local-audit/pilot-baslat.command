#!/bin/bash
set -euo pipefail

cd "$(dirname "$0")"

echo "HMT Yerel Denetim — Zonguldak pilot"
echo "Salt okunur tarama; WordPress'e herhangi bir değişiklik yapılmaz."
echo

if ! command -v node >/dev/null 2>&1; then
  echo "Node.js 20 veya üstü gerekli. Önce kurulum.command çalıştırın."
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
echo "Devam etmek için pilot taramasını açıkça onaylayın."
read -r -p "Yalnızca inventory-pilot.json sayfalarını tara? [e/H] " answer

case "$answer" in
  e|E|evet|EVET)
    npm run pilot
    ;;
  *)
    echo "Pilot başlatılmadı."
    ;;
esac

read -r -p "Çıkmak için Return tuşuna basın..."
