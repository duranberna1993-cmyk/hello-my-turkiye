#!/usr/bin/env python3
"""Read public HMT responses in bounded batches and write structured evidence."""

import argparse
from collections import Counter
from datetime import datetime, timezone
from html.parser import HTMLParser
import json
import re
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urldefrag, urljoin, urlsplit
from urllib.request import HTTPRedirectHandler, Request, build_opener


class Page(HTMLParser):
    def __init__(self, url):
        super().__init__()
        self.url = url
        self.head = False
        self.lang = ''
        self.classes = []
        self.metadata = {'head': {}, 'other': {}}
        self.headings = []
        self.assets = []
        self.links = set()
        self.fragments = set()
        self.ids = set()
        self.images = Counter()
        self.schema = []
        self.fonts = set()
        self.capture = None
        self.chunks = []

    def add_meta(self, name, value):
        self.metadata['head' if self.head else 'other'].setdefault(name, []).append(value)

    def handle_starttag(self, tag, attributes):
        attrs = {key: value or '' for key, value in attributes}
        if attrs.get('id'):
            self.ids.add(attrs['id'])
        if tag == 'html':
            self.lang = attrs.get('lang', '')
        elif tag == 'head':
            self.head = True
        elif tag == 'body':
            self.classes = attrs.get('class', '').split()
        elif tag == 'meta':
            name = (attrs.get('name') or attrs.get('property') or '').lower()
            if name in ('description', 'robots', 'googlebot', 'viewport') or name.startswith(('og:', 'twitter:')):
                self.add_meta(name, attrs.get('content', ''))
        elif tag in ('title', 'h1', 'h2', 'h3', 'style') or (
            tag == 'script' and attrs.get('type') == 'application/ld+json'
        ):
            self.capture, self.chunks = tag, []
        if tag == 'link':
            rel = attrs.get('rel', '').lower().split()
            href = attrs.get('href', '')
            if 'canonical' in rel or ('alternate' in rel and attrs.get('hreflang')):
                name = 'canonical' if 'canonical' in rel else 'hreflang:' + attrs['hreflang'].lower()
                self.add_meta(name, urljoin(self.url, href) if href else '')
            if 'stylesheet' in rel and href:
                self.assets.append(['css', attrs.get('id', ''), urljoin(self.url, href)])
        if tag == 'script' and attrs.get('src'):
            self.assets.append(['js', attrs.get('id', ''), urljoin(self.url, attrs['src'])])
        if tag == 'a' and 'href' in attrs:
            href = attrs['href'].strip()
            if href and not href.startswith('#'):
                self.links.add(urldefrag(urljoin(self.url, href))[0])
            elif href.startswith('#') and len(href) > 1:
                self.fragments.add(href[1:])
            else:
                self.images['placeholder_links'] += 1
        if tag == 'img':
            self.images['total'] += 1
            if 'alt' not in attrs:
                self.images['missing_alt_attribute'] += 1
            elif not attrs['alt']:
                self.images['empty_alt_attribute'] += 1
            if not attrs.get('width') or not attrs.get('height'):
                self.images['missing_dimension_attributes'] += 1

    def handle_data(self, data):
        if self.capture:
            self.chunks.append(data)

    def handle_endtag(self, tag):
        if tag == 'head':
            self.head = False
        if tag != self.capture:
            return
        value = ''.join(self.chunks)
        if tag == 'title':
            self.add_meta(tag, ' '.join(value.split()))
        elif tag == 'script':
            try:
                payload = json.loads(value)
                entries = payload.get('@graph', [payload]) if isinstance(payload, dict) else payload
                if isinstance(entries, list):
                    self.schema.extend(entry.get('@type') for entry in entries if isinstance(entry, dict) and '@type' in entry)
            except ValueError:
                self.schema.append(None)
        elif tag == 'style':
            self.fonts.update(item.strip() for item in re.findall(r'font-family\s*:\s*([^;}]+)', value, re.I))
        else:
            self.headings.append([tag, ' '.join(value.split())])
        self.capture, self.chunks = None, []

    def result(self, headers):
        head = self.metadata['head']
        issues = []
        for name in ('title', 'description', 'canonical', 'og:title', 'og:description', 'og:image'):
            if not any(head.get(name, [])):
                issues.append('missing:' + name)
        for name, values in head.items():
            if len(values) > 1:
                issues.append('multiple:' + name)
        if sum(tag == 'h1' for tag, _ in self.headings) != 1:
            issues.append('h1_count')
        if None in self.schema:
            issues.append('invalid_json_ld')
        plugins = sorted({match.group(1) for _, _, url in self.assets if (match := re.search(
            r'/wp-content/plugins/([^/]+)/', urlsplit(url).path))})
        themes = sorted({match.group(1) for _, _, url in self.assets if (match := re.search(
            r'/wp-content/themes/([^/]+)/', urlsplit(url).path))})
        return {
            'lang': self.lang, 'body_classes': self.classes, 'metadata': self.metadata,
            'robots_headers': headers.get_all('X-Robots-Tag', []),
            'headings': self.headings, 'assets': self.assets, 'asset_plugins': plugins, 'asset_themes': themes,
            'links': sorted(self.links), 'unresolved_fragments': sorted(self.fragments - self.ids),
            'images_and_placeholders': dict(self.images), 'schema_types': self.schema,
            'inline_font_families': sorted(self.fonts), 'observations': issues,
        }


def in_scope(url, base):
    candidate, root = urlsplit(url), urlsplit(base)
    if candidate.scheme != root.scheme or candidate.netloc != root.netloc:
        return False
    if root.path == '/':
        return not (candidate.path == '/hmt-test' or candidate.path.startswith('/hmt-test/'))
    return candidate.path == root.path.rstrip('/') or candidate.path.startswith(root.path)


class RequestScope(HTTPRedirectHandler):
    def __init__(self, base):
        super().__init__()
        self.base = base

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if not in_scope(newurl, self.base):
            raise HTTPError(req.full_url, code, 'Redirect outside audit scope', headers, fp)
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def read(opener, url, parse_html):
    req = Request(url, headers={'User-Agent': 'HMT-ReadOnly-Audit/1.0', 'Accept': 'text/html,*/*;q=0.1'})
    try:
        with opener.open(req, timeout=18) as response:
            row = {'url': url, 'effective_url': response.url, 'http': response.status}
            if parse_html and response.headers.get_content_type() == 'text/html':
                body = response.read(4_000_001)
                if len(body) > 4_000_000:
                    return {**row, 'error': 'HTML exceeds 4 MB'}
                page = Page(response.url)
                page.feed(body.decode(response.headers.get_content_charset() or 'utf-8', 'replace'))
                page.close()
                row.update(page.result(response.headers))
            return row
    except HTTPError as error:
        with error:
            return {'url': url, 'http': error.code, 'error': str(error.reason)}
    except (URLError, TimeoutError, OSError, ValueError) as error:
        return {'url': url, 'error': str(error)}


def inventory(opener, base, offset, limit, delay):
    result = {'base': base, 'offset': offset, 'pages': [], 'batches': []}
    for number in range(offset + 1, offset + limit + 1):
        query = urlencode({'per_page': 100, 'page': number, 'orderby': 'id', 'order': 'asc',
                           '_fields': 'id,slug,link,parent,template'})
        endpoint = urljoin(base, 'wp-json/wp/v2/pages?' + query)
        req = Request(endpoint, headers={'User-Agent': 'HMT-ReadOnly-Audit/1.0', 'Accept': 'application/json'})
        try:
            with opener.open(req, timeout=18) as response:
                rows = json.load(response)
                result['wp_total'] = int(response.headers['X-WP-Total'])
                result['wp_batches'] = int(response.headers['X-WP-TotalPages'])
                if not isinstance(rows, list):
                    raise ValueError('WordPress did not return a page list')
                result['pages'].extend(rows)
                result['batches'].append({'batch': number, 'http': response.status, 'rows': len(rows)})
        except HTTPError as error:
            with error:
                result['batches'].append({'batch': number, 'http': error.code})
            break
        except (URLError, TimeoutError, OSError, TypeError, ValueError) as error:
            result['batches'].append({'batch': number, 'error': str(error)})
            break
        if number >= result['wp_batches']:
            break
        time.sleep(delay)
    return result


def main():
    cli = argparse.ArgumentParser(description=__doc__)
    cli.add_argument('--base', required=True, choices=['https://hellomyturkiye.com/', 'https://hellomyturkiye.com/hmt-test/'])
    source = cli.add_mutually_exclusive_group(required=True)
    source.add_argument('--seeds', type=argparse.FileType())
    source.add_argument('--wp-inventory', action='store_true', help='List published pages via WordPress REST')
    cli.add_argument('--output', required=True, type=argparse.FileType('w', encoding='utf-8'))
    cli.add_argument('--offset', type=int, default=0)
    cli.add_argument('--limit', type=int, choices=range(1, 101), metavar='1-100', default=40)
    cli.add_argument('--link-limit', type=int, choices=range(0, 51), metavar='0-50', default=0)
    cli.add_argument('--delay', type=float, default=1.0)
    cli.add_argument('--dashboard-output', type=argparse.FileType('w', encoding='utf-8'),
                     help='Write compact JSON for import into HMT Merkezî Kayıt')
    args = cli.parse_args()
    if args.offset < 0 or not 0.5 <= args.delay <= 60:
        cli.error('offset must be non-negative and delay must be within 0.5–60 seconds')
    opener = build_opener(RequestScope(args.base))
    started = datetime.now(timezone.utc).isoformat()
    if args.wp_inventory:
        if args.dashboard_output or args.link_limit:
            cli.error('dashboard output and link checks require a URL seed list')
        result = inventory(opener, args.base, args.offset, args.limit, args.delay)
        json.dump({'schema': 1, 'started_utc': started, **result}, args.output, ensure_ascii=False, indent=2)
        args.output.write('\n')
        return
    seeds = list(dict.fromkeys(urljoin(args.base, line.strip()) for line in args.seeds if line.strip() and not line.startswith('#')))
    batch = seeds[args.offset:args.offset + args.limit]
    if not batch or any(not in_scope(url, args.base) for url in batch):
        cli.error('batch must contain only URLs inside the selected environment')
    pages = []
    for url in batch:
        row = read(opener, url, True)
        pages.append(row)
        print(f"{row.get('http', 'error')} {url}", file=sys.stderr)
        time.sleep(args.delay)
        if row.get('http') in (429, 503):
            break
    targets = sorted({url for page in pages for url in page.get('links', []) if in_scope(url, args.base)
                      and not urlsplit(url).query and '/wp-' not in urlsplit(url).path})
    link_checks = []
    if pages[-1].get('http') not in (429, 503):
        for url in (url for url in targets if url not in batch):
            if len(link_checks) >= args.link_limit:
                break
            row = read(opener, url, False)
            link_checks.append(row)
            time.sleep(args.delay)
            if row.get('http') in (429, 503):
                break
    json.dump({'schema': 1, 'base': args.base, 'started_utc': started, 'seed_count': len(seeds),
               'offset': args.offset, 'pages': pages, 'link_checks': link_checks},
              args.output, ensure_ascii=False, indent=2)
    args.output.write('\n')
    if args.dashboard_output:
        records = []
        for page in pages:
            head = page.get('metadata', {}).get('head', {})
            records.append({
                'url': page['url'],
                'http': page.get('http', 0),
                'noindex': ('noindex' in ','.join(head.get('robots', []) + page.get('robots_headers', [])).lower()
                            if 'metadata' in page else None),
                'central_typography': any(asset_id == 'hmt-registry-typography-css'
                                          for _, asset_id, _ in page.get('assets', [])),
                'observations': page.get('observations', []),
            })
        json.dump({'schema': 1, 'base': args.base, 'started_utc': started, 'pages': records},
                  args.dashboard_output, ensure_ascii=False, indent=2)
        args.dashboard_output.write('\n')


if __name__ == '__main__':
    main()
