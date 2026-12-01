import re, time, sys
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError
from urllib.parse import urljoin

BASE = 'https://staging.hellomyturkiye.com'
UA = 'HMT-G15-read-only-verifier/3.0'
pages = [('home', 'tr', None), ('home', 'en', None)]
for t in ['restaurants', 'accommodation', 'transport', 'shopping', 'health', 'education']:
    for lang in ('tr', 'en'):
        pages.append((t, lang, t))

def path_for(lang, topic):
    p = '/sehirler/zonguldak/' if lang == 'tr' else '/en/cities/zonguldak/'
    return p + (f'?hmt_konu={topic}' if topic else '')

def fetch(url):
    req = Request(url, headers={'User-Agent': UA})
    try:
        with urlopen(req, timeout=40) as res:
            return res.status, res.read().decode('utf-8', 'replace')
    except HTTPError as e:
        return e.code, ''
    except (URLError, OSError) as e:
        return 0, str(e)

def card_cover(html, topic):
    block = re.search(r'<article\b[^>]*\bid="hmtip-topic-' + re.escape(topic) + r'"[^>]*>([\s\S]*?)</article>', html, re.I)
    if not block:
        return ''
    img = re.search(r'<img\b[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"[^>]*\bsrc="([^"]+)"', block.group(1), re.I)
    if not img:
        img = re.search(r'<img\b[^>]*\bsrc="([^"]+)"[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"', block.group(1), re.I)
    return img.group(1) if img else ''

def hero_cover(html, page_url):
    hero = re.search(r'<(?:header|section|div)\b[^>]*\bclass="[^"]*\b(?:hmtip__hero|hmts-hero|hmta-hero|hmtedu2-hero|hmtmotion__cover)\b[^"]*"[^>]*>', html, re.I)
    if not hero:
        return ''
    img = re.search(r'<img\b[^>]*\bsrc="([^"]+)"', html[hero.end():], re.I)
    return urljoin(page_url, img.group(1)) if img else ''

first = True
for name, lang, topic in pages:
    if not first:
        time.sleep(5)
    first = False
    url = BASE + path_for(lang, topic)
    status, body = fetch(url)
    out = f'/tmp/g15v7-{name}-{lang}.html'
    if status == 200:
        open(out, 'w').write(body)
    print(f'{name} {lang} status={status}')
    if status != 200:
        print('STOP: non-200; aborting further requests')
        sys.exit(1)
    if topic is None:
        for t in ['restaurants', 'accommodation', 'transport', 'shopping', 'health', 'education', 'beaches']:
            print(f'  card {t}: {card_cover(body, t)}')
    else:
        print(f'  hero: {hero_cover(body, url)}')
print('DONE')