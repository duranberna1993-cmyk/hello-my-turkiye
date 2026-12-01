#!/bin/sh
# HMT-G15 V5 read-only staging verifier.
#
# It only performs GET requests. It never logs in, writes, uploads or changes
# server state. Every checked page must satisfy all mandatory checks:
#   * HTTP 200
#   * robots noindex
#   * canonical link on the exact staging origin
#   * both hreflang="tr" and hreflang="en" links on the exact staging origin
# A missing mandatory check is a failure, never a skip. PASS is printed only
# when the exact required number of checks ran and none failed.
#
# The URL argument must be https://staging.hellomyturkiye.com (no credentials,
# path, query or fragment). The live origin is rejected before any request.
#
# Usage:
#   HMT_BASIC_AUTH='user:pass' sh staging-verify.sh https://staging.hellomyturkiye.com
set -eu
BASE=${1:-}
[ -n "$BASE" ] || { echo "usage: sh staging-verify.sh https://staging.hellomyturkiye.com" >&2; exit 2; }
command -v python3 >/dev/null 2>&1 || { echo 'python3 is required' >&2; exit 2; }
exec python3 - "$BASE" <<'PY'
import base64
import os
import re
import sys
from urllib.error import HTTPError, URLError
from urllib.parse import parse_qs, urljoin, urlparse
from urllib.request import Request, urlopen

EXPECTED_HOST = 'staging.hellomyturkiye.com'
raw_base = sys.argv[1].strip()
parsed = urlparse(raw_base)
try:
    parsed_port = parsed.port
except ValueError:
    sys.exit('REFUSED: base URL has an invalid port')
if parsed.scheme != 'https':
    sys.exit('REFUSED: base URL must use https')
if parsed.hostname != EXPECTED_HOST or parsed_port not in (None, 443):
    sys.exit(f'REFUSED: base URL host must be exactly {EXPECTED_HOST}')
if parsed.username or parsed.password or parsed.params or parsed.query or parsed.fragment:
    sys.exit('REFUSED: base URL must not contain credentials, parameters, query or fragment')
if parsed.path not in ('', '/'):
    sys.exit('REFUSED: base URL must be the origin only')
base = f'https://{EXPECTED_HOST}'
auth = os.environ.get('HMT_BASIC_AUTH', '')
failures = []
checks = 0

def fetch(url):
    headers = {'User-Agent': 'HMT-G15-read-only-verifier/2.0'}
    if auth:
        headers['Authorization'] = 'Basic ' + base64.b64encode(auth.encode()).decode()
    req = Request(url, headers=headers)
    with urlopen(req, timeout=40) as res:
        return res.status, res.read().decode('utf-8', 'replace')

def get(url):
    try:
        return fetch(url)
    except HTTPError as exc:
        print(f'FETCH HTTP {exc.code} {url}')
        return exc.code, ''
    except (URLError, OSError) as exc:
        print(f'FETCH ERROR {url} {exc}')
        return 0, ''

def check(name, condition, detail=''):
    global checks
    checks += 1
    if not condition:
        failures.append(f'{name}: {detail}')
        print(f'FAIL {name} {detail}')

def path_for(lang, topic=None):
    path = '/sehirler/zonguldak/' if lang == 'tr' else '/en/cities/zonguldak/'
    return path + (f'?hmt_konu={topic}' if topic else '')

def url_for(lang, topic=None):
    return base + path_for(lang, topic)

def attrs(tag):
    return {k.lower(): v for k, v in re.findall(r'([A-Za-z][\w:-]*)\s*=\s*"([^"]*)"', tag)}

def link_href(html, key, value):
    for tag in re.findall(r'<link\b[^>]*>', html, re.I):
        a = attrs(tag)
        if a.get(key, '').lower() == value.lower() and a.get('href'):
            return a['href']
    return ''

def canonical_href(html):
    return link_href(html, 'rel', 'canonical')

def hreflang_href(html, lang):
    return link_href(html, 'hreflang', lang)

def absolute_ok(href, expected_lang, topic=None):
    if not href:
        return False
    u = urlparse(urljoin(base + '/', href))
    try:
        u_port = u.port
    except ValueError:
        return False
    if u.scheme != 'https' or u.hostname != EXPECTED_HOST or u_port not in (None, 443):
        return False
    if u.path != path_for(expected_lang, topic).split('?')[0]:
        return False
    if topic:
        if parse_qs(u.query).get('hmt_konu') != [topic]:
            return False
    elif u.query:
        return False
    return True

def noindex(html):
    for tag in re.findall(r'<meta\b[^>]*>', html, re.I):
        a = attrs(tag)
        if a.get('name', '').lower() == 'robots' and 'noindex' in a.get('content', '').lower():
            return True
    return False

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

def url_path(url):
    return urlparse(url).path

def mandatory(name, status, html, lang, topic=None):
    check(f'{name}: HTTP 200', status == 200, str(status))
    check(f'{name}: robots noindex', noindex(html), 'missing noindex meta')
    canonical = canonical_href(html)
    check(f'{name}: canonical on staging origin and correct route',
          absolute_ok(canonical, lang, topic), canonical or 'missing')
    tr_href = hreflang_href(html, 'tr')
    en_href = hreflang_href(html, 'en')
    check(f'{name}: hreflang tr on staging origin and correct route',
          absolute_ok(tr_href, 'tr', topic), tr_href or 'missing')
    check(f'{name}: hreflang en on staging origin and correct route',
          absolute_ok(en_href, 'en', topic), en_href or 'missing')

topics = ['places', 'history', 'beaches', 'education', 'sports', 'municipality', 'events', 'about']
home_topics = ['places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches', 'transport',
               'history', 'shopping', 'education', 'health', 'economy', 'municipality', 'sports', 'about']
thematic = {'places': 'places.webp', 'holiday_planner': 'holiday_planner.webp',
            'restaurants': 'restaurants.webp', 'accommodation': 'accommodation.webp',
            'transport': 'transport.webp', 'shopping': 'shopping.webp',
            'economy': 'economy.webp', 'health': 'medical.webp'}
health_topics = ['health', 'medical', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids']
health_only = [t for t in health_topics if t not in home_topics]

for lang in ('tr', 'en'):
    home_url = url_for(lang)
    status, home = get(home_url)
    name = f'home {lang}'
    mandatory(name, status, home, lang)
    cards = {topic: card_cover(home, topic) for topic in home_topics}
    check(f'{name}: 15 cards', all(cards.values()), str({k: bool(v) for k, v in cards.items()}))
    slogan = '81 İL. SINIRSIZ KEŞİF.' if lang == 'tr' else '81 PROVINCES. ENDLESS DISCOVERY.'
    check(f'{name}: first-HTML slogan', slogan in home)
    check(f'{name}: no /hmt-test asset URL', '/hmt-test/' not in home)

    for topic in home_topics:
        page_url = url_for(lang, topic)
        status, page = get(page_url)
        name = f'{topic} {lang}'
        mandatory(name, status, page, lang, topic)
        header = hero_cover(page, page_url)
        check(f'{name}: card equals own subpage hero',
              bool(cards[topic]) and bool(header) and url_path(cards[topic]) == url_path(header),
              f'card={cards[topic]} header={header}')
        if topic in thematic:
            check(f'{name}: thematic cover {thematic[topic]}',
                  url_path(cards[topic]).endswith('/' + thematic[topic]), cards[topic])
        if topic in health_topics:
            check(f'{name}: health topic shell', 'hmtip--motion' in page and 'hmtip__hero' in page)
            check(f'{name}: health one cover', bool(header))
        check(f'{name}: first-HTML slogan', slogan in page)
        check(f'{name}: no /hmt-test asset URL', '/hmt-test/' not in page)

for topic in health_only:
    for lang in ('tr', 'en'):
        page_url = url_for(lang, topic)
        status, page = get(page_url)
        name = f'health {topic} {lang}'
        mandatory(name, status, page, lang, topic)
        check(f'{name}: health topic shell', 'hmtip--motion' in page and 'hmtip__hero' in page)
        check(f'{name}: health one cover', bool(hero_cover(page, page_url)))

home_health = [t for t in home_topics if t in health_topics]
home_checks = 5 + 3  # mandatory meta + cards + slogan + asset-origin
subpage_checks = 5 + 3  # mandatory meta + cover equality + slogan + asset-origin
health_only_checks = 5 + 2  # mandatory meta + shell + cover
required = 2 * (home_checks + len(home_topics) * subpage_checks + len(thematic) +
                len(home_health) * 2 + len(health_only) * health_only_checks)
print(f'RESULT checks={checks} required={required} failed={len(failures)} skipped=0')
if checks != required:
    failures.append(f'mandatory check count mismatch: ran {checks}, required {required}')
if failures:
    for item in failures:
        print(' - ' + item)
    sys.exit(1)
print('STAGING READ-ONLY VERIFY OK')
PY
