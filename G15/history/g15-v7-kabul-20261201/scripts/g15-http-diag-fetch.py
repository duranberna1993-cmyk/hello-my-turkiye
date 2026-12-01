import re, time, json, secrets
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

BASE = 'https://staging.hellomyturkiye.com'
UA = 'HMT-G15-read-only-verifier/3.0'
TAG = secrets.token_hex(4)
targets = [
    ('home-tr', '/sehirler/zonguldak/'),
    ('restaurants-tr', '/sehirler/zonguldak/?hmt_konu=restaurants'),
    ('restaurants-en', '/en/cities/zonguldak/?hmt_konu=restaurants'),
]

def fetch(url):
    req = Request(url, headers={'User-Agent': UA})
    try:
        with urlopen(req, timeout=40) as res:
            return res.status, dict(res.headers), res.read().decode('utf-8', 'replace'), res.geturl()
    except HTTPError as e:
        return e.code, dict(e.headers), '', e.geturl()
    except (URLError, OSError) as e:
        return 0, {}, str(e), url

results = {}
first = True
for name, path in targets:
    for variant, url in (('normal', BASE + path), ('cachebust', BASE + path + ('&' if '?' in path else '?') + 'hmt_diag=' + TAG)):
        if not first:
            time.sleep(5)
        first = False
        status, headers, body, final = fetch(url)
        key = f'{name}-{variant}'
        open(f'/tmp/g15diag-{key}.html', 'w').write(body if isinstance(body, str) else '')
        open(f'/tmp/g15diag-{key}.headers.txt', 'w').write(f'status={status} final={final}\n' + '\n'.join(f'{k}: {v}' for k, v in headers.items()))
        results[key] = {'status': status, 'bytes': len(body), 'final': final}
        print(key, status, len(body))
print('TAG=' + TAG)
json.dump(results, open('/tmp/g15diag-summary.json', 'w'), indent=1)