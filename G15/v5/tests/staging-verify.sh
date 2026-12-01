#!/bin/sh
# HMT-G15 V5 read-only staging verifier.
#
# It only performs sequential GET requests. It never logs in, writes, uploads or
# changes server state. Requests are spaced by 5 seconds so LiteSpeed/staging
# does not answer with HTTP 503 under a burst. On HTTP 503 the run stops and all
# unfinished checks are recorded as NOT_TESTED; HTML that could not be fetched is
# never counted as a content failure.
#
# Every checked page must satisfy all mandatory checks:
#   * HTTP 200 and the final redirected URL remains on the staging origin
#   * robots noindex
#   * canonical link on the exact staging origin
#   * both hreflang="tr" and hreflang="en" links on the exact staging origin
#   * /hmt-test appears only in real HTML link/resource URLs (if it appears)
# A missing mandatory check is a failure, never a skip. PASS is printed only
# when all 374 mandatory checks ran and none failed.
#
# The URL argument must be https://staging.hellomyturkiye.com (no credentials,
# path, query or fragment). The live origin is rejected before any request.
#
# Successful results are appended to HMT_VERIFY_LOG (default:
# staging-verify-results.txt in the current directory). Each line is:
#   STATUS<TAB>check name<TAB>detail
#
# Usage:
#   HMT_BASIC_AUTH='user:pass' sh staging-verify.sh https://staging.hellomyturkiye.com
#   HMT_VERIFY_LOG=/path/results.txt sh staging-verify.sh https://staging.hellomyturkiye.com
set -eu
BASE=${1:-}
[ -n "$BASE" ] || { echo "usage: sh staging-verify.sh https://staging.hellomyturkiye.com" >&2; exit 2; }
command -v python3 >/dev/null 2>&1 || { echo 'python3 is required' >&2; exit 2; }
exec python3 - "$BASE" <<'PY'
import base64
import os
import re
import sys
import time
from datetime import datetime, timezone
from urllib.error import HTTPError, URLError
from urllib.parse import parse_qs, urljoin, urlparse
from urllib.request import Request, urlopen

EXPECTED_HOST = 'staging.hellomyturkiye.com'
REQUIRED_CHECKS = 374
REQUEST_DELAY = 5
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
log_path = os.environ.get('HMT_VERIFY_LOG', 'staging-verify-results.txt')
try:
    log = open(log_path, 'a', encoding='utf-8')
except OSError as exc:
    sys.exit(f'REFUSED: cannot open results file {log_path}: {exc}')

failures = 0
checks = 0
not_tested = 0

def record(status, name, detail=''):
    log.write(f'{status}\t{name}\t{detail.replace(chr(10), " ")}\n')
    log.flush()

def check(name, condition, detail=''):
    global checks, failures
    checks += 1
    if condition:
        record('PASS', name)
    else:
        failures += 1
        record('FAIL', name, detail)
        print(f'FAIL {name} {detail}')

def mark_not_tested(name, reason):
    global not_tested
    not_tested += 1
    record('NOT_TESTED', name, reason)

def same_origin(url):
    try:
        u = urlparse(url)
        port = u.port
    except ValueError:
        return False
    return u.scheme == 'https' and u.hostname == EXPECTED_HOST and port in (None, 443)

def fetch(url):
    headers = {'User-Agent': 'HMT-G15-read-only-verifier/3.0'}
    if auth:
        headers['Authorization'] = 'Basic ' + base64.b64encode(auth.encode()).decode()
    req = Request(url, headers=headers)
    try:
        with urlopen(req, timeout=40) as res:
            body = res.read().decode('utf-8', 'replace')
            final = res.geturl()
            return res.status, body, same_origin(final), final
    except HTTPError as exc:
        final = exc.geturl() if hasattr(exc, 'geturl') else url
        return exc.code, '', same_origin(final), final
    except (URLError, OSError) as exc:
        return 0, '', False, str(exc)

def path_for(lang, topic=None):
    path = '/sehirler/zonguldak/' if lang == 'tr' else '/en/cities/zonguldak/'
    return path + (f'?hmt_konu={topic}' if topic else '')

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

def html_urls(html):
    urls = []
    for tag in re.findall(r'<(?:a|link|img|script|source|video|audio|iframe|form|use|image|object|embed|base)\b[^>]*>', html, re.I):
        a = attrs(tag)
        for key in ('href', 'src', 'action', 'poster', 'data-src', 'data'):
            value = a.get(key, '').strip()
            if value:
                urls.append(value)
        if a.get('srcset'):
            for part in a['srcset'].split(','):
                token = part.strip().split()
                if token:
                    urls.append(token[0])
    for tag in re.findall(r'<meta\b[^>]*>', html, re.I):
        a = attrs(tag)
        key = (a.get('property') or a.get('name') or '').lower()
        if key in ('og:url', 'og:image', 'twitter:image') and a.get('content'):
            urls.append(a['content'].strip())
    css = '\n'.join(re.findall(r'<style\b[^>]*>([\s\S]*?)</style>', html, re.I))
    css += '\n' + '\n'.join(re.findall(r'\bstyle\s*=\s*"([^"]*)"', html, re.I))
    for value in re.findall(r'url\(\s*[\'"]?([^\'")\s]+)', css, re.I):
        urls.append(value)
    return urls

def hmt_test_urls(html):
    hits = []
    for href in html_urls(html):
        try:
            path = urlparse(urljoin(base + '/', href)).path
        except ValueError:
            continue
        if path == '/hmt-test' or path.startswith('/hmt-test/') or '/hmt-test/' in path:
            hits.append(href)
    return hits

def url_path(url):
    return urlparse(url).path

home_topics = ['places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches', 'transport',
               'history', 'shopping', 'education', 'health', 'economy', 'municipality', 'sports', 'about']
thematic = {'places': 'places.webp', 'holiday_planner': 'holiday_planner.webp',
            'economy': 'economy.webp',
            # V7: these five topics now use the user-approved cover identity centrally
            # (motion-city approved_cover), matching the approved subpage heroes exactly.
            # The card==hero equality check above remains mandatory and unchanged; only
            # the expected basename moves from the old thematic WebP to the approved photo.
            'restaurants': 'hmt-zonguldak-temsili-turk-mutfagi-karisik-izgara-pexels-1536x1024.jpg',
            'accommodation': 'zonguldak-konaklama-kapagi-karadeniz-otel-terasi.png',
            'transport': 'hmt-zonguldak-kent-sahil-pexels.jpg',
            'shopping': 'hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg',
            'health': 'hmt-zonguldak-medikal-hero.jpg'}
health_topics = ['health', 'medical', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids']
health_only = [t for t in health_topics if t not in home_topics]

def planned_checks(name, kind, topic):
    names = [
        f'{name}: HTTP 200 with final URL on staging origin',
        f'{name}: robots noindex',
        f'{name}: canonical on staging origin and correct route',
        f'{name}: hreflang tr on staging origin and correct route',
        f'{name}: hreflang en on staging origin and correct route',
    ]
    if kind == 'home':
        names += [
            f'{name}: 15 cards',
            f'{name}: first-HTML slogan',
            f'{name}: no /hmt-test in HTML links or resource URLs',
        ]
    elif kind == 'subpage':
        names += [f'{name}: card equals own subpage hero']
        if topic in thematic:
            names += [f'{name}: thematic cover {thematic[topic]}']
        if topic in health_topics:
            names += [f'{name}: health topic shell', f'{name}: health one cover']
        names += [
            f'{name}: first-HTML slogan',
            f'{name}: no /hmt-test in HTML links or resource URLs',
        ]
    elif kind == 'health_only':
        names += [f'{name}: health topic shell', f'{name}: health one cover']
    return names

plan = []
for lang in ('tr', 'en'):
    plan.append({'name': f'home {lang}', 'lang': lang, 'topic': None, 'kind': 'home',
                 'url': base + path_for(lang), 'checks': planned_checks(f'home {lang}', 'home', None)})
    for topic in home_topics:
        name = f'{topic} {lang}'
        plan.append({'name': name, 'lang': lang, 'topic': topic, 'kind': 'subpage',
                     'url': base + path_for(lang, topic), 'checks': planned_checks(name, 'subpage', topic)})
    for topic in health_only:
        name = f'health {topic} {lang}'
        plan.append({'name': name, 'lang': lang, 'topic': topic, 'kind': 'health_only',
                     'url': base + path_for(lang, topic), 'checks': planned_checks(name, 'health_only', topic)})

required = sum(len(page['checks']) for page in plan)
if required != REQUIRED_CHECKS:
    sys.exit(f'REFUSED: internal plan is {required} checks, expected {REQUIRED_CHECKS}')

started = datetime.now(timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')
log.write(f'# HMT-G15 staging verifier\n# started_utc={started}\n# base={base}\n# delay_seconds={REQUEST_DELAY}\n')
log.flush()

try:
    home_state = {}
    stopped = False
    requests_sent = 0
    for page in plan:
        if stopped:
            for name in page['checks']:
                mark_not_tested(name, 'HTTP 503 stop; request not sent')
            continue
        if requests_sent > 0:
            time.sleep(REQUEST_DELAY)
        requests_sent += 1
        status, body, final_ok, final_url = fetch(page['url'])
        http_ok = status == 200 and final_ok
        detail = f'status={status} final={final_url}'
        check(page['checks'][0], http_ok, detail)
        if not http_ok:
            if status == 503:
                reason = 'HTTP 503; HTML unavailable'
            elif status == 0:
                reason = 'HTTP request failed; HTML unavailable'
            elif status != 200:
                reason = f'HTTP {status}; HTML unavailable'
            else:
                reason = 'final URL left staging origin; HTML not accepted'
            for name in page['checks'][1:]:
                mark_not_tested(name, reason)
            if status == 503:
                stopped = True
                print('HTTP 503 received — no further requests; unfinished checks recorded as NOT_TESTED.')
            continue

        check(page['checks'][1], noindex(body), 'missing noindex meta')
        canonical = canonical_href(body)
        check(page['checks'][2], absolute_ok(canonical, page['lang'], page['topic']), canonical or 'missing')
        tr_href = hreflang_href(body, 'tr')
        en_href = hreflang_href(body, 'en')
        check(page['checks'][3], absolute_ok(tr_href, 'tr', page['topic']), tr_href or 'missing')
        check(page['checks'][4], absolute_ok(en_href, 'en', page['topic']), en_href or 'missing')

        if page['kind'] == 'home':
            cards = {topic: card_cover(body, topic) for topic in home_topics}
            slogan = '81 İL. SINIRSIZ KEŞİF.' if page['lang'] == 'tr' else '81 PROVINCES. ENDLESS DISCOVERY.'
            check(page['checks'][5], all(cards.values()), str({k: bool(v) for k, v in cards.items()}))
            check(page['checks'][6], slogan in body)
            hits = hmt_test_urls(body)
            check(page['checks'][7], not hits, ', '.join(hits))
            home_state[page['lang']] = (True, cards)
        elif page['kind'] == 'subpage':
            home_ok, cards = home_state.get(page['lang'], (False, {}))
            name = page['name']
            topic = page['topic']
            header = hero_cover(body, page['url'])
            if home_ok:
                card = cards.get(topic, '')
                check(page['checks'][5], bool(card) and bool(header) and url_path(card) == url_path(header),
                      f'card={card} header={header}')
            else:
                mark_not_tested(page['checks'][5], 'home HTML unavailable')
            index = 6
            if topic in thematic:
                if home_ok:
                    card = cards.get(topic, '')
                    check(page['checks'][index], url_path(card).endswith('/' + thematic[topic]), card)
                else:
                    mark_not_tested(page['checks'][index], 'home HTML unavailable')
                index += 1
            if topic in health_topics:
                check(page['checks'][index], 'hmtip--motion' in body and 'hmtip__hero' in body)
                check(page['checks'][index + 1], bool(header))
                index += 2
            slogan = '81 İL. SINIRSIZ KEŞİF.' if page['lang'] == 'tr' else '81 PROVINCES. ENDLESS DISCOVERY.'
            check(page['checks'][index], slogan in body)
            hits = hmt_test_urls(body)
            check(page['checks'][index + 1], not hits, ', '.join(hits))
        else:
            header = hero_cover(body, page['url'])
            check(page['checks'][5], 'hmtip--motion' in body and 'hmtip__hero' in body)
            check(page['checks'][6], bool(header))

    result_line = (f'RESULT checks={checks} required={required} passed={checks - failures} '
                   f'failed={failures} not_tested={not_tested} skipped=0 requests={requests_sent}')
    print(result_line)
    record('SUMMARY', 'run', result_line)
    if checks + not_tested != required:
        failures += 1
        print(f'FAIL check accounting mismatch evaluated={checks} not_tested={not_tested} required={required}')
    if failures or not_tested or checks != required:
        print(f'NOT PASSED — results appended to {log_path}')
        sys.exit(1)
    print('STAGING READ-ONLY VERIFY OK')
    print(f'Results appended to {log_path}')
finally:
    log.close()
PY
