#!/bin/bash
set -euo pipefail
tool_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
export NODE_PATH="${NODE_PATH:-$PWD/node_modules}"
jakarta_default="$HOME/HMT-CDN-Teshis-1795638880199/jakarta.css"
if [[ -z "${HMT_JAKARTA_CSS:-}" && -r "$jakarta_default" ]]; then
  export HMT_JAKARTA_CSS="$jakarta_default"
fi
output="${1:-$HOME/HMT-Asistan-Kabul-$(date +%Y%m%d-%H%M%S)}"
node --test "$tool_dir/scope.test.mjs"
node "$tool_dir/accept.mjs" "$output"
