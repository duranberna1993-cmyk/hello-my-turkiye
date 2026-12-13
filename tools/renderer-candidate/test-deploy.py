"""Offline file transaction using original blobs. Never execute against staging."""
import tempfile,json,subprocess,sys
from pathlib import Path
import deploy as d

with tempfile.TemporaryDirectory() as tmp:
    d.PACKAGE=Path(sys.argv[1]).resolve()
    records=json.loads((d.PACKAGE/'manifest.json').read_text())['files']
    d.PLUGINS=Path(tmp)/'content'
    d.BACKUPS=Path(tmp)
    d.PHP=sys.argv[2]
    for rel,old,new in records:
        p=d.target(rel)
        p.parent.mkdir(exist_ok=True,parents=True)
        if old:
            p.write_bytes(subprocess.check_output(['git','show',d.BASE+':'+rel]))
    subprocess.run(['sha256sum','-c','--quiet','SHA256SUMS'],cwd=str(d.PACKAGE),check=True)
    def state(i):
        for row in records:
            d.require(d.digest(d.target(row[0]))==row[i],row[0])
    def fail():
        state(2)
        raise ValueError('simulated acceptance failure')
    d.install(records,False,fail)
    state(1)
    # The dry-run above linted the hash-pinned payload. Test the file transaction separately.
    d.lint=lambda p: None
    try:
        d.install(records, True, fail)
        raise AssertionError('no rollback')
    except ValueError as err:
        if str(err)!='simulated acceptance failure': raise
    state(1)
    conflict=d.target(records[-1][0])
    conflict.write_bytes(b'concurrent')
    try:
        d.install(records,True,fail)
        raise AssertionError('baseline mismatch accepted')
    except RuntimeError as err:
        if 'mismatch' not in str(err): raise
    print('PASS dry run, injected failure, rollback, concurrent drift')
