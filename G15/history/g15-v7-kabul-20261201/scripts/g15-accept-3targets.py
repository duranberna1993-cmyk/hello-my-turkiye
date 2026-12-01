import re, time, hashlib, json, sys
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

BASE = 'https://staging.hellomyturkiye.com'
UA = 'HMT-G15-read-only-verifier/3.0'
targets = [
    ('home-tr', '/sehirler/zonguldak/', '13b9eb067822f17230e1cf3c0117e6a1a25cf30bcf4b21a024090df3e885ebd3'),
    ('restaurants-tr', '/sehirler/zonguldak/?hmt_konu=restaurants', '87ab17552ccea8e7121476d681cf3466f70619950dc7dcea7ff03428365925ef'),
    ('restaurants-en', '/en/cities/zonguldak/?hmt_konu=restaurants', 'b953e9c5be8fc668066ac38c441b57730e3db2a5b43414edb6bc2872b23c2e70'),
]

def attrs(tag):
    return {k.lower(): v for k, v in re.findall(r'([A-Za-z][\w:-]*)\s*=\s*"([^"]*)"', tag)}

def fetch(url):
    req = Request(url, headers={'User-Agent': UA})
    try:
        with urlopen(req, timeout=40) as res:
            return res.status, dict(res.headers), res.read(), res.geturl()
    except HTTPError as e:
        return e.code, dict(e.headers), b'', e.geturl()
    except (URLError, OSError) as e:
        return 0, {}, str(e).encode(), url

ok = True
for i, (name, path, expected) in enumerate(targets):
    if i: time.sleep(5)
    status, headers, body, final = fetch(BASE + path)
    sha = hashlib.sha256(body).hexdigest()
    open(f'/tmp/g15acc-{name}.html', 'wb').write(body)
    open(f'/tmp/g15acc-{name}.headers.txt', 'w').write(f'status={status} final={final}\n' + '\n'.join(f'{k}: {v}' for k, v in headers.items()))
    html = body.decode('utf-8', 'replace')
    canon = [attrs(t).get('href','') for t in re.findall(r'<link\b[^>]*>', html, re.I) if attrs(t).get('rel','').lower() == 'canonical']
    hl = {}
    for t in re.findall(r'<link\b[^>]*>', html, re.I):
        a = attrs(t)
        if a.get('hreflang'): hl.setdefault(a['hreflang'].lower(), []).append(a.get('href',''))
    robots = [attrs(t).get('content','') for t in re.findall(r'<meta\b[^>]*>', html, re.I) if attrs(t).get('name','').lower() == 'robots']
    print('==', name, 'status=', status, 'sha_match=', sha == expected)
    print(' sha256:', sha)
    for k in ('Server','X-Gws-Cache','X-Cache','X-LiteSpeed-Cache','ETag','Cache-Control','X-LiteSpeed-Cache-Control'):
        v = headers.get(k) or headers.get(k.lower())
        if v: print(f' {k}: {v}')
    print(' robots:', robots)
    print(' canonical count:', len(canon), canon)
    print(' hreflang counts:', {k: len(v) for k, v in hl.items()}, json.dumps(hl))
    if name == 'home-tr':
        for topic in ['restaurants','accommodation','transport','shopping','health','education','beaches']:
            b = re.search(r'<article\b[^>]*\bid="hmtip-topic-'+topic+r'"[^>]*>([\s\S]*?)</article>', html, re.I)
            m = None
            if b:
                m = re.search(r'<img\b[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"[^>]*\bsrc="([^"]+)"', b.group(1), re.I) or re.search(r'<img\b[^>]*\bsrc="([^"]+)"[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"', b.group(1), re.I)
            print(f' card {topic}:', m.group(1) if m else 'MISSING')
    else:
        m = re.search(r'<(?:header|section|div)\b[^>]*\bclass="[^"]*\b(?:hmtip__hero|hmt-dc-food-hero|hmtmotion__cover)\b[^"]*"[^>]*>', html, re.I)
        img = re.search(r'<img\b[^>]*\bsrc="([^"]+)"', html[m.end():], re.I) if m else None
        print(' hero container:', m.group(0)[:90] if m else 'MISSING')
        print(' hero src:', img.group(1) if img else 'MISSING')
    dup = len(canon) > 1 or any(len(v) > 1 for v in hl.values())
    page_ok = status == 200 and sha == expected and not dup and len(canon) == 1
    ok = ok and page_ok
    print(' PAGE_OK:', page_ok)
print('THREE_TARGET_RESULT:', 'OK' if ok else 'FAIL')
sys.exit(0 if ok else 1)