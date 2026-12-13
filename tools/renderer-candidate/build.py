import hashlib,json,subprocess,sys,tarfile,tempfile
from pathlib import Path
from deploy import BASE
ROOT=Path(__file__).resolve().parents[2]
def git(*args):
    return subprocess.check_output(['git',*args],cwd=str(ROOT))
def sha(b):
    return hashlib.sha256(b).hexdigest()
ref='df4a6095e8617c4d66d6da8d3c962500f46a41a6'
files=git('diff','--name-only',BASE,ref,'--','plugins').decode().splitlines()
files=[f for f in files if '/tests/' not in f and '/reports/' not in f]
files.sort(key=lambda f:(not f.endswith(('shopping-source.php','.json')), f.endswith('shopping-editorial.php'), f))
with tempfile.TemporaryDirectory() as tmp:
    folder=Path(tmp)/'HMT-shopping-candidate'
    rows=[]
    for f in files:
        p=folder/'payload'/f
        p.parent.mkdir(parents=True,exist_ok=True)
        data=git('show',ref+':'+f)
        p.write_bytes(data)
        old=sha(git('show',BASE+':'+f)) if git('ls-tree',BASE,'--',f) else None
        rows.append([f,old,sha(data)])
    if len(rows)!=12: raise ValueError('unexpected payload')
    (folder/'manifest.json').write_text(json.dumps(dict(base=BASE,source=ref,files=rows),indent=2))
    (folder/'deploy.py').write_bytes(Path(__file__).with_name('deploy.py').read_bytes())
    (folder/'SHA256SUMS').write_text(''.join(sha(p.read_bytes())+'  '+str(p.relative_to(folder))+'\n' for p in sorted(folder.rglob('*')) if p.is_file()))
    dest=Path(sys.argv[1])
    with tarfile.open(str(dest),'x:gz') as archive:
        archive.add(str(folder),arcname=folder.name)
    print(sha(dest.read_bytes()),dest)
