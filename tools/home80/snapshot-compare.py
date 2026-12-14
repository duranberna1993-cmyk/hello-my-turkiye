#!/usr/bin/env python3
"""Read-only visitor snapshot for province homes.

Fetches public pages from the configured staging origin (never logs in, never
posts) and writes one TSV row per province/language. It does not use a browser
session and does not change the site.

  python3 tools/home80/snapshot-compare.py --origin https://staging.hellomyturkiye.com \
      --registry plugins/hmt-central-registry/data/registry.json --out docs/home80-snapshot.tsv
"""
import argparse, json, os, re, sys, time, urllib.request

FIELDS = ['stories', 'story_photos', 'guide_links', 'guide_pending', 'real_biz_cards',
          'empty_biz_cards', 'district_cards', 'route_cards', 'faq_items', 'video', 'footer_tags']

def analyze(html):
    out = {}
    out['stories'] = len(re.findall(r'<article[^>]*class="[^"]*hmth-story\b[^"]*"[^>]*id="hmth-story-', html))
    out['story_photos'] = len(re.findall(r'class="hmth-story-photo"', html))
    sec = re.search(r'<section[^>]*id="hmtip-topics"[^>]*>.*?</section>', html, re.S)
    if sec:
        g = sec.group(0)
        out['guide_links'] = len(re.findall(r'<a[^>]*class="hmt-guide15__card(?:"|\s)', g))
        out['guide_pending'] = len(re.findall(r'<span[^>]*class="[^"]*hmt-guide15__card--pending', g))
    else:
        out['guide_links'] = out['guide_pending'] = 0
    out['real_biz_cards'] = len(re.findall(r'<article class="hmtcb-card(?![^"]*--empty)[^"]*"', html))
    out['empty_biz_cards'] = len(re.findall(r'<article class="hmtcb-card[^"]*--empty[^"]*"', html))
    out['district_cards'] = len(re.findall(r'class="hmtmotion__district-card"', html))
    routes = re.search(r'id="hmtip-routes".*?</section>', html, re.S)
    out['route_cards'] = len(re.findall(r'<article class="hmtip__profilecard hmtmotion__story">', routes.group(0))) if routes else 0
    out['faq_items'] = len(re.findall(r'class="hmth-faq-item"', html))
    out['video'] = len(re.findall(r'<video\b', html))
    out['footer_tags'] = len(re.findall(r'<footer\b', html, re.I))
    return out

def fetch(origin, page_id, cache):
    path = os.path.join(cache, f'{page_id}.html')
    if os.path.isfile(path) and os.path.getsize(path) > 0:
        return open(path, encoding='utf-8', errors='replace').read()
    url = f'{origin}/?p={page_id}'
    req = urllib.request.Request(url, headers={'User-Agent': 'HMT read-only audit'})
    with urllib.request.urlopen(req, timeout=45) as response:
        html = response.read().decode('utf-8', errors='replace')
    with open(path, 'w', encoding='utf-8') as handle:
        handle.write(html)
    time.sleep(0.3)
    return html

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--origin', required=True)
    parser.add_argument('--registry', default='plugins/hmt-central-registry/data/registry.json')
    parser.add_argument('--out', default='docs/home80-snapshot.tsv')
    parser.add_argument('--cache', default='/tmp/hmt-home80-snapshot')
    parser.add_argument('--cities', default='', help='comma separated slugs; empty means all 81')
    args = parser.parse_args()
    catalog = json.load(open(args.registry, encoding='utf-8'))['provinces']
    wanted = [c.strip() for c in args.cities.split(',') if c.strip()] or list(catalog)
    os.makedirs(args.cache, exist_ok=True)
    rows = []
    for city in wanted:
        if city not in catalog:
            print(f'unknown city: {city}', file=sys.stderr)
            continue
        for lang in ('tr', 'en'):
            page_id = catalog[city].get('pages', {}).get(lang)
            if not page_id:
                continue
            try:
                data = analyze(fetch(args.origin.rstrip('/'), page_id, args.cache))
            except Exception as error:
                print(f'{city} {lang}: {error}', file=sys.stderr)
                continue
            rows.append([city, lang] + [data.get(field, 0) for field in FIELDS])
    with open(args.out, 'w', encoding='utf-8') as handle:
        handle.write('\t'.join(['city', 'lang'] + FIELDS) + '\n')
        for row in rows:
            handle.write('\t'.join(map(str, row)) + '\n')
    print(f'{len(rows)} rows -> {args.out}')

if __name__ == '__main__':
    main()
