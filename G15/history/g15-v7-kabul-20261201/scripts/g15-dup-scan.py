import re, time, json
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

BASE = 'https://staging.hellomyturkiye.com'
UA = 'HMT-G15-read-only-verifier/3.0'
home_topics = ['places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches', 'transport',
               'history', 'shopping', 'education', 'health', 'economy', 'municipality', 'sports', 'about']
health_only = ['medical', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids']

def path_for(lang, topic=None):
    p = '/sehirler/zonguldak/' if lang == 'tr' else '/en/cities/zonguldak/'
    return p + (f'?hmt_konu={topic}' if topic else '')

plan = []
for lang in ('tr', 'en'):
    plan.append((f'home {lang}', lang, None))
    for t in home_topics: plan.append((f'{t} {lang}', lang, t))
    for t in health_only: plan.append((f'health {t} {lang}', lang, t))
assert len(plan) == 46

def attrs(tag):
    return {k.lower(): v for k, v in re.findall(r'([A-Za-z][\w:-]*)\s*=\s*"([^"]*)"', tag)}

rows = []
fail = 0
for i, (name, lang, topic) in enumerate(plan):
    if i: time.sleep(5)
    url = BASE + path_for(lang, topic)
    req = Request(url, headers={'User-Agent': UA})
    try:
        with urlopen(req, timeout=40) as res:
            status = res.status
            html = res.read().decode('utf-8', 'replace')
    except (HTTPError, URLError, OSError) as e:
        status = getattr(e, 'code', 0)
        html = ''
    canon = [attrs(t).get('href', '') for t in re.findall(r'<link\b[^>]*>', html, re.I)
             if attrs(t).get('rel', '').lower() == 'canonical']
    hl = {}
    for t in re.findall(r'<link\b[^>]*>', html, re.I):
        a = attrs(t)
        if a.get('hreflang'): hl.setdefault(a['hreflang'].lower(), []).append(a.get('href', ''))
    descs = re.findall(r'<meta\b[^>]*name="description"[^>]*>', html, re.I)
    ok = status == 200 and len(canon) == 1 and all(len(v) == 1 for v in hl.values()) and 'tr' in hl and 'en' in hl
    if not ok: fail += 1
    row = {'name': name, 'status': status, 'canonical_count': len(canon),
           'hreflang_counts': {k: len(v) for k, v in hl.items()}, 'description_meta_count': len(descs), 'ok': ok}
    rows.append(row)
    print(('OK  ' if ok else 'FAIL'), name, json.dumps(row))
json.dump(rows, open('/tmp/g15-dup-scan-results.json', 'w'), indent=1)
print(f'DUP_SCAN_RESULT pages={len(rows)} fail={fail}')
print('DUPLICATE TAG SCAN', 'OK' if fail == 0 else 'FAIL')