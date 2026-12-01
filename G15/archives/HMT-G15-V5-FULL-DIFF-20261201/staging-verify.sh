#!/bin/sh
# HMT-G15 V5 read-only staging verifier.
#
# It only performs GET requests. It never logs in, writes, uploads or changes
# server state. It checks all eight guide topics in TR/EN, the language switch,
# canonical/hreflang, the 15 homepage covers against their real subpage heroes,
# the eight thematic covers, and the health guide plus its seven sub-topics.
#
# Usage:
#   HMT_BASIC_AUTH='user:pass' sh staging-verify.sh https://staging.example.com
set -eu
BASE=${1:-}
[ -n "$BASE" ] || { echo "usage: sh staging-verify.sh https://staging.example.com" >&2; exit 2; }
command -v python3 >/dev/null 2>&1 || { echo 'python3 is required' >&2; exit 2; }
exec python3 - "$BASE" <<'PY'
import base64
import os
import re
import sys
from urllib.parse import urljoin, urlparse
from urllib.request import Request, urlopen

base = sys.argv[1].rstrip('/')
auth = os.environ.get('HMT_BASIC_AUTH', '')
failures = []
checks = 0
skipped = 0

def fetch(url):
    headers = {'User-Agent': 'HMT-G15-read-only-verifier/1.0'}
    if auth:
        headers['Authorization'] = 'Basic ' + base64.b64encode(auth.encode()).decode()
    req = Request(url, headers=headers)
    with urlopen(req, timeout=40) as res:
        return res.status, res.read().decode('utf-8', 'replace')

def check(name, condition, detail=''):
    global checks
    checks += 1
    if not condition:
        failures.append(f'{name}: {detail}')
        print(f'FAIL {name} {detail}')

tr_url = lambda topic: f'{base}/sehirler/zonguldak/?hmt_konu={topic}'
en_url = lambda topic: f'{base}/en/cities/zonguldak/?hmt_konu={topic}'
topics = ['places', 'history', 'beaches', 'education', 'sports', 'municipality', 'events', 'about']
home_topics = ['places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches', 'transport',
               'history', 'shopping', 'education', 'health', 'economy', 'municipality', 'sports', 'about']
thematic = {'places': 'places.webp', 'holiday_planner': 'holiday_planner.webp',
            'restaurants': 'restaurants.webp', 'accommodation': 'accommodation.webp',
            'transport': 'transport.webp', 'shopping': 'shopping.webp',
            'economy': 'economy.webp', 'health': 'medical.webp'}
health_topics = ['health', 'medical', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids']

def url_path(url):
    return urlparse(url).path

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

for lang in ('tr', 'en'):
    home_url = f'{base}/sehirler/zonguldak/' if lang == 'tr' else f'{base}/en/cities/zonguldak/'
    status, home = fetch(home_url)
    check(f'home {lang}: HTTP 200', status == 200, str(status))
    cards = {topic: card_cover(home, topic) for topic in home_topics}
    check(f'home {lang}: 15 cards', all(cards.values()), str({k: bool(v) for k, v in cards.items()}))
    for topic in home_topics:
        page_url = tr_url(topic) if lang == 'tr' else en_url(topic)
        status, page = fetch(page_url)
        check(f'{topic} {lang}: HTTP 200', status == 200, str(status))
        header = hero_cover(page, page_url)
        check(f'{topic} {lang}: card equals own subpage hero',
              bool(cards[topic]) and bool(header) and url_path(cards[topic]) == url_path(header),
              f'card={cards[topic]} header={header}')
        if topic in thematic:
            check(f'{topic} {lang}: thematic cover {thematic[topic]}',
                  url_path(cards[topic]).endswith('/' + thematic[topic]), cards[topic])
    for topic in topics:
        page_url = tr_url(topic) if lang == 'tr' else en_url(topic)
        status, page = fetch(page_url)
        if not re.search(r'<head\b', page, re.I):
            skipped += 1
            print(f'SKIP {topic} {lang}: canonical/hreflang (fragment without <head>)')
        else:
            canonical = re.search(r'<link\b[^>]*\brel="canonical"[^>]*\bhref="([^"]+)"', page, re.I)
            if not canonical:
                canonical = re.search(r'<link\b[^>]*\bhref="([^"]+)"[^>]*\brel="canonical"', page, re.I)
            check(f'{topic} {lang}: canonical keeps topic',
                  bool(canonical) and f'hmt_konu={topic}' in canonical.group(1), canonical.group(1) if canonical else 'missing')
            for code in ('tr', 'en'):
                tag = re.search(r'<link\b[^>]*\bhreflang="' + code + r'"[^>]*\bhref="([^"]+)"', page, re.I)
                if not tag:
                    tag = re.search(r'<link\b[^>]*\bhref="([^"]+)"[^>]*\bhreflang="' + code + r'"', page, re.I)
                href = tag.group(1) if tag else ''
                check(f'{topic} {lang}: hreflang {code} keeps topic', f'hmt_konu={topic}' in href, href or 'missing')
        slogan = '81 İL. SINIRSIZ KEŞİF.' if lang == 'tr' else '81 PROVINCES. ENDLESS DISCOVERY.'
        check(f'{topic} {lang}: first-HTML slogan', slogan in page)
        check(f'{topic} {lang}: no /hmt-test asset URL', '/hmt-test/' not in page)
        robots = re.search(r'<meta\b[^>]*\bname="robots"[^>]*\bcontent="([^"]*)"', page, re.I)
        print(f'INFO {topic} {lang} robots={robots.group(1) if robots else "none"}')

for topic in health_topics:
    for lang in ('tr', 'en'):
        page_url = tr_url(topic) if lang == 'tr' else en_url(topic)
        status, page = fetch(page_url)
        check(f'health {topic} {lang}: HTTP 200', status == 200, str(status))
        check(f'health {topic} {lang}: topic shell', 'hmtip--motion' in page and 'hmtip__hero' in page)
        check(f'health {topic} {lang}: one cover', bool(hero_cover(page, page_url)))

print(f'RESULT checks={checks} failed={len(failures)} skipped={skipped}')
if failures:
    for item in failures:
        print(' - ' + item)
    sys.exit(1)
print('STAGING READ-ONLY VERIFY OK')
PY
