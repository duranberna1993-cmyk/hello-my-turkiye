#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")"
export TEST_DIR=$(mktemp -d "$PWD/fixture-XXXXXXXX")
mkdir -p "$TEST_DIR/data/shopping"
trap 'rm -f "$TEST_DIR"/data/shopping/fixture-ready{,.en}.json; rmdir "$TEST_DIR"/data/shopping "$TEST_DIR"/data "$TEST_DIR"' EXIT
python3 - <<'PY'
import json,pathlib,os
for suffix in ['','.en']:
 d=dict(province='fixture-ready',cover_id=88,hero={k:'test' for k in ['title','summary','kicker','cta_primary','cta_secondary']},chapters=[dict(id='test-'+str(i),title='chapter',paragraphs=['test'],media_id=i+1) for i in range(7)])
 (pathlib.Path(os.environ['TEST_DIR'])/('data/shopping/fixture-ready'+suffix+'.json')).write_text(json.dumps(d))
PY
"${PHP_BIN:-php}" shopping-selection.php
