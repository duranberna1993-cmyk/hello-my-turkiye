#!/bin/bash
set -euo pipefail

cd "$(dirname "$0")"

echo "HMT Yerel Denetim — macOS kurulumu"
echo "Bu işlem WordPress'e veya canlı siteye yazmaz."

if ! command -v node >/dev/null 2>&1; then
  echo "Node.js bulunamadı. Node.js 20 veya üstünü yükleyip tekrar deneyin."
  read -r -p "Çıkmak için Return tuşuna basın..."
  exit 1
fi

NODE_MAJOR="$(node -p 'Number(process.versions.node.split(".")[0])')"
if [ "$NODE_MAJOR" -lt 20 ]; then
  echo "Node.js 20 veya üstü gerekli. Bulunan sürüm: $(node --version)"
  read -r -p "Çıkmak için Return tuşuna basın..."
  exit 1
fi

ARCH="$(uname -m)"
case "$ARCH" in
  arm64|x86_64)
    echo "Mac mimarisi destekleniyor: $ARCH"
    ;;
  *)
    echo "Desteklenmeyen Mac mimarisi: $ARCH"
    read -r -p "Çıkmak için Return tuşuna basın..."
    exit 1
    ;;
esac

npm ci
npx playwright install chromium
npm run typecheck
npm test

echo
echo "Kurulum ve yerel kontroller tamamlandı."
echo "Pilot için pilot-baslat.command dosyasını çalıştırın."
read -r -p "Çıkmak için Return tuşuna basın..."
