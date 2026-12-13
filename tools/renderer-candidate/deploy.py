"""Source-only staging delta. Defaults to dry-run. No activation or SQL writes."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

HOME = Path('/home/hellomyt')
ROOT = HOME / 'public_html/hmt-test'
PLUGINS = ROOT / 'wp-content'
PHP = '/opt/cpanel/ea-php83/root/usr/bin/php'
BACKUPS = HOME / 'hmt-deploy-backups'
PACKAGE = Path(__file__).resolve().parent
BASE = '14819da918c95c77565e9b23d143fb39efb83e5e'


def require(ok, reason):
    if not ok:
        raise RuntimeError(str(reason))


def digest(p):
    require(not p.is_symlink(), p)
    if not p.exists():
        return None
    require(p.is_file(), p)
    return hashlib.sha256(p.read_bytes()).hexdigest()


def identity():
    require(ROOT.resolve() == ROOT and Path.home() == HOME, 'staging path')
    result = subprocess.run([PHP, '-r', """
    if(PHP_VERSION_ID<80300 || PHP_VERSION_ID>=80400) exit(1);
    $_SERVER['SERVER_NAME']=$_SERVER['HTTP_HOST']='staging.hellomyturkiye.com';
    $_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/';
    require '/home/hellomyt/public_html/hmt-test/wp-load.php';
    if(realpath(ABSPATH)!=='/home/hellomyt/public_html/hmt-test'
      || realpath(WP_PLUGIN_DIR)!==realpath(ABSPATH).'/' . 'wp-content/plugins'
      || DB_NAME!=='hellomyt_hmttest'||$wpdb->prefix!=='wpjm_'||(string)get_option('blog_public')!=='0'
      ||get_option('home')!=='https://staging.hellomyturkiye.com'||get_option('siteurl')!==get_option('home'))exit(2);
    echo "HMT-STAGING-OK";
    """], check=True,stdout=subprocess.PIPE)
    require(result.stdout.endswith(b'HMT-STAGING-OK'), 'WordPress boot')


def lint(p):
    if p.suffix == '.php':
        subprocess.run([PHP, '-l', str(p)], check=True, stdout=subprocess.PIPE)
    elif p.suffix == '.json':
        json.loads(p.read_text())


def target(rel):
    p = PLUGINS / rel
    require(rel.startswith('plugins/') and '..' not in Path(rel).parts and p.resolve() == p, rel)
    return p


def replace(p, src, before, after):
    require(digest(p) == before, 'concurrent change '+str(p))
    if after is None:
        p.unlink()
    else:
        require(digest(src) == after, src)
        fd, name = tempfile.mkstemp(dir=str(p.parent), prefix='.hmt-')
        os.close(fd)
        try:
            shutil.copyfile(str(src), name)
            os.chmod(name, p.stat().st_mode & 0o777 if p.exists() else 0o644)
            require(digest(Path(name)) == after and digest(p) == before, p)
            os.replace(name, str(p))
        finally:
            if os.path.exists(name):
                os.unlink(name)


def restore(records, backup):
    pending = []
    for rel, old, new in reversed(records):
        p = target(rel)
        current = digest(p)
        if current == old:
            continue
        require(current == new and digest(backup / rel) == old, 'rollback conflict '+rel)
        pending.append((rel, old, new))
    for rel, old, new in pending:
        replace(target(rel), backup / rel, new, old)
        require(digest(target(rel)) == old, rel)
    print('SOURCE_ROLLBACK_OK')


def install(records, apply, verify):
    for rel, old, new in records:
        require(digest(target(rel)) == old, '14819da mismatch '+rel)
        src = PACKAGE / 'payload' / rel
        require(digest(src) == new and new, rel)
        lint(src)
    print('DRY_RUN_OK',len(records))
    if not apply:
        return
    backup = Path(tempfile.mkdtemp(dir=str(BACKUPS), prefix='shopping-'))
    print('BACKUP',backup,flush=True)
    for rel, old, new in records:
        if old:
            dest = backup / rel
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(str(target(rel)), str(dest))
            require(digest(dest) == old, dest)
    (backup / 'journal.json').write_text(json.dumps(records))
    written = []
    try:
        for rel, old, new in records:
            replace(target(rel), PACKAGE / 'payload' / rel, old, new)
            written.append((rel, old, new))
        for rel, old, new in records:
            require(digest(target(rel)) == new, rel)
            lint(target(rel))
        verify()
    except BaseException:
        restore(written, backup)
        raise
    print('SOURCE_APPLIED HTTP_ACCEPTANCE_PENDING')


def main():
    args = sys.argv[1:] or ['--check']
    require(args in (['--check'],['--apply']) or (len(args)==2 and args[0]=='--restore'),'mode')
    require(HOME in PACKAGE.parents and HOME/'public_html' not in PACKAGE.parents,'private package only')
    os.umask(0o077)
    subprocess.run(['sha256sum','-c','SHA256SUMS'],cwd=str(PACKAGE),check=True)
    m = json.loads((PACKAGE/'manifest.json').read_text())
    require(m['base']==BASE and len(m['files'])==13,'manifest')
    require(BACKUPS.resolve()==BACKUPS and BACKUPS.is_dir(),'backup path')
    with (BACKUPS/'shopping.lock').open('a') as lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        identity()
        if args[0]=='--restore':
            b=Path(args[1]).resolve()
            require(b.parent==BACKUPS and b.name.startswith('shopping-'),'backup')
            require(json.loads((b/'journal.json').read_text())==m['files'],'wrong backup')
            restore(m['files'],b)
            identity()
        else:
            install(m['files'],args[0]=='--apply',identity)


if __name__=='__main__':
    main()
