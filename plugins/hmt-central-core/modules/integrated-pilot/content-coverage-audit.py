#!/usr/bin/env python3
"""Read-only audit of 81 x 21 x 2 records. No WordPress or network access."""
import json, sys, pathlib, urllib.parse, collections
root = pathlib.Path(__file__).resolve().parent
manifest=json.loads((root/'data/manifest.json').read_text(encoding='utf-8'))
counts=collections.Counter(); issues=[]; topics={}
shard_cache={}
def load_shard(shard):
    if shard not in shard_cache:
        try: shard_cache[shard]=json.loads(shard.read_text(encoding='utf-8'))
        except (ValueError,OSError) as e: shard_cache[shard]=e
    value=shard_cache[shard]
    if isinstance(value,Exception): raise value
    return value
for topic in manifest['topics']:
    status=collections.Counter()
    for city, default in manifest['routes'].items():
        part=manifest.get('topic_routes',{}).get(topic,{}).get(city,default)
        shard=root/'data'/topic/f'part-{int(part):02d}.json'
        if not shard.is_file(): issues.append(f'Missing shard {topic}/{part}');continue
        try: data=load_shard(shard)
        except (ValueError,OSError) as e: issues.append(f'Unreadable shard {topic}/{part}: {e}');continue
        row=data.get('cities',{}).get(city)
        if not isinstance(row,dict):issues.append(f'Missing city {topic}/{city}');continue
        for lang in ('tr','en'):
            record=row.get(lang)
            counts['slots']+=1
            if record is None:status['empty']+=1;counts['empty']+=1;continue
            if not isinstance(record,dict):issues.append(f'Bad record {topic}/{city}/{lang}');continue
            state=record.get('editorial_status','unknown')
            status[state]+=1;counts[state]+=1
            if state not in ('draft','approved'):
                issues.append(f'Unknown status {topic}/{city}/{lang}: {state}')
            if not str(record.get('title','')).strip() or not str(record.get('content','')).strip():
                issues.append(f'Missing title/content {topic}/{city}/{lang}')
            sources=record.get('sources')
            if not isinstance(sources,list) or not sources:
                issues.append(f'Missing sources {topic}/{city}/{lang}')
            else:
                for source in sources:
                    try: p=urllib.parse.urlparse(source)
                    except (TypeError,ValueError):p=None
                    if p is None or p.scheme!='https' or not p.hostname:
                        issues.append(f'Invalid source URL {topic}/{city}/{lang}')
            if state=='approved' and not record.get('reviewed_by'):
                issues.append(f'Approved without reviewer {topic}/{city}/{lang}')
    topics[topic]=dict(status)
report={'counts':dict(counts),'by_topic':topics,'issues':issues,'passed':not issues}
print(json.dumps(report,ensure_ascii=False,indent=2))
sys.exit(0 if not issues else 1)
