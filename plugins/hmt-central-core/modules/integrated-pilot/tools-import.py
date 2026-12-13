#!/usr/bin/env python3
"""Offline, explicit, reviewed HMT pool importer. Never touches WordPress."""
import argparse, json, pathlib, re, sys, tempfile, os, shutil
from urllib.parse import urlsplit
ROOT = pathlib.Path(__file__).resolve().parent / 'data'

def load(path):
    with open(path, encoding='utf-8') as f: return json.load(f)

def validate(entry, manifest):
    errors=[]
    city,topic,lang= (entry.get(k) for k in ('city','topic','lang'))
    if city not in manifest['routes']: errors.append('unknown city')
    if topic not in manifest['topics']: errors.append('unknown topic')
    if lang not in ('tr','en'): errors.append('invalid language')
    for k in ('title','summary','content'):
        if not isinstance(entry.get(k),str) or not entry[k].strip(): errors.append('missing '+k)
    sources=entry.get('sources')
    if not isinstance(sources,list) or not sources: errors.append('missing sources')
    else:
        for url in sources:
            if not isinstance(url,str) or urlsplit(url).scheme!='https' or not urlsplit(url).hostname or urlsplit(url).username or urlsplit(url).password:
                errors.append('invalid HTTPS source');break
    if entry.get('editorial_status') not in ('draft','approved'): errors.append('invalid editorial_status')
    if entry.get('editorial_status')=='approved' and not entry.get('reviewed_by'):
        errors.append('approval requires reviewed_by')
    if any('<script' in str(entry.get(k,'')).lower() for k in ('title','summary','content')): errors.append('HTML script forbidden')
    return errors

def run(input_path, apply):
    manifest=load(ROOT/'manifest.json')
    items=load(input_path)
    if not isinstance(items,list): raise ValueError('input must be an array')
    seen=set(); changes={}; errors=[]
    for i,item in enumerate(items):
        if not isinstance(item,dict): errors.append(f'{i}: record not object');continue
        err=validate(item,manifest)
        key=(item.get('city'),item.get('topic'),item.get('lang'))
        if key in seen: err.append('duplicate in batch')
        seen.add(key)
        if err: errors.append(f'{i}: '+', '.join(err));continue
        city,topic,lang=key
        part=manifest.get('topic_routes',{}).get(topic,{}).get(city,manifest['routes'][city])
        path=ROOT/topic/f'part-{int(part):02d}.json'
        if not path.is_file(): errors.append(f'{i}: shard missing');continue
        if path not in changes: changes[path]=load(path)
        shard=changes[path]
        if shard.get('topic')!=topic or shard.get('part')!=int(part) or city not in shard.get('cities',{}):
            errors.append(f'{i}: shard routing mismatch');continue
        if shard['cities'][city].get(lang) is not None:
            errors.append(f'{i}: existing record; refusing overwrite');continue
        record={k:item[k] for k in ('title','summary','content','sources','editorial_status')}
        if 'reviewed_by' in item: record['reviewed_by']=item['reviewed_by']
        shard['cities'][city][lang]=record
    if errors:
        for e in errors: print('ERROR',e,file=sys.stderr)
        return 1
    print(f'VALID: {len(items)} records; {len(changes)} shard files; mode={"APPLY" if apply else "DRY-RUN"}')
    if not apply:return 0
    # Stage ALL new files and backups before replacing ANY existing shard.
    # If any replacement fails, restore every previously replaced shard.
    staged={}; backups={}; replaced=[]
    try:
        for path in changes:
            backup=path.with_suffix('.json.bak')
            if backup.exists(): raise ValueError(f'backup already exists: {backup}')
        for path,data in changes.items():
            blob=(json.dumps(data,ensure_ascii=False,indent=2)+'\n').encode('utf-8')
            original=path.read_bytes()
            with tempfile.NamedTemporaryFile(dir=path.parent,delete=False) as f:
                staged[path]=pathlib.Path(f.name)
                f.write(blob)
                f.flush(); os.fsync(f.fileno())
            with tempfile.NamedTemporaryFile(dir=path.parent,delete=False) as f:
                backups[path]=pathlib.Path(f.name)
                f.write(original)
                f.flush(); os.fsync(f.fileno())
        for path in changes:
            os.replace(staged[path],path)
            replaced.append(path)
        # Backups remain available for operator recovery after success.
        for path in changes:
            os.replace(backups[path],path.with_suffix('.json.bak'))
    except Exception:
        # Restore the exact original bytes, including if a backup rename fails.
        for path in reversed(replaced):
            restore=backups.get(path)
            if restore is not None and restore.exists():
                os.replace(restore,path)
            elif path.with_suffix('.json.bak').exists():
                shutil.copyfile(path.with_suffix('.json.bak'),path)
        raise
    finally:
        for temp in list(staged.values())+list(backups.values()):
            if temp.exists():temp.unlink()
    return 0

if __name__=='__main__':
    ap=argparse.ArgumentParser()
    ap.add_argument('input',type=pathlib.Path)
    ap.add_argument('--apply',action='store_true',help='write to local package; never to WordPress')
    a=ap.parse_args()
    try:sys.exit(run(a.input,a.apply))
    except (ValueError, OSError, json.JSONDecodeError) as e:print('ERROR',e,file=sys.stderr);sys.exit(2)
