#!/usr/bin/env python3
"""Düzce Restoranlar TR/EN — salt okunur denetim.

WordPress, WP-CLI veya veritabanı gerektirmez; yalnızca JSON ve betik dosyalarını okur.
Kullanım: python3 denetim.py [HMT_ROOT]
HMT_ROOT verilmezse paket içindeki payload/ denetlenir.
"""
import json
import os
import re
import sys

PKG = os.path.dirname(os.path.abspath(__file__))
ROOT = sys.argv[1].rstrip('/') if len(sys.argv) > 1 else ''
BASE = ROOT if ROOT else os.path.join(PKG, 'payload')

DC = os.path.join(BASE, 'plugins/hmt-design-center/data/restaurants')
SHARD = os.path.join(BASE, 'plugins/hmt-central-core/modules/integrated-pilot/data/restaurants/part-02.json')

errors = []
notes = []

BANNED_KEYS = {'directorist_id', 'listing_id', 'at_biz_dir', 'phone', 'telephone',
               'rating', 'ratings', 'review', 'reviews', 'price', 'prices',
               'hours', 'opening_hours'}
FOREIGN = ('zonguldak', 'bartin', 'bartın')


def read_json(path):
    if not os.path.isfile(path):
        errors.append('OKUNAMADI: ' + path)
        return None
    try:
        with open(path, encoding='utf-8') as handle:
            return json.load(handle)
    except ValueError as exc:
        errors.append('GEÇERSİZ JSON: %s (%s)' % (path, exc))
        return None


def walk_keys(node, path, lang):
    if isinstance(node, dict):
        for key, value in node.items():
            if str(key).lower() in BANNED_KEYS:
                errors.append('%s: yasak anahtar: %s/%s' % (lang, path, key))
            walk_keys(value, path + '/' + str(key), lang)
    elif isinstance(node, list):
        for index, value in enumerate(node):
            walk_keys(value, '%s[%d]' % (path, index), lang)


def is_https(url):
    return isinstance(url, str) and url.startswith('https://') and re.match(r'^https://[^/\s]+', url)


tr = read_json(os.path.join(DC, 'duzce.json'))
en = read_json(os.path.join(DC, 'duzce.en.json'))
pool = read_json(SHARD)

if tr and en:
    for lang, data in (('tr', tr), ('en', en)):
        if data.get('schema_version') != 1:
            errors.append('%s: schema_version 1 değil' % lang)
        if data.get('province') != 'duzce':
            errors.append('%s: province duzce değil' % lang)
        if data.get('language') != lang:
            errors.append('%s: language alanı %s değil' % (lang, lang))
        ed = data.get('editorial') or {}
        if not ed.get('specialties'):
            errors.append('%s: specialties boş' % lang)
        if len(ed.get('districts') or []) != 8:
            errors.append('%s: 8 ilçe bekleniyor' % lang)
        if len(ed.get('featured_dishes') or []) != 3:
            errors.append('%s: featured_dishes tam 3 öğe olmalı' % lang)
        for source in data.get('sources') or []:
            url = source.get('url') if isinstance(source, dict) else source
            if not is_https(url):
                errors.append('%s: https olmayan kaynak: %s' % (lang, url))
        raw = json.dumps(data, ensure_ascii=False).lower()
        for foreign in FOREIGN:
            if foreign in raw:
                errors.append('%s: yabancı şehir referansı: %s' % (lang, foreign))
        walk_keys(data, '', lang)

    if sorted(tr['editorial']) != sorted(en['editorial']):
        errors.append('TR/EN editorial anahtarları farklı')
    if [s.get('url') for s in tr.get('sources', [])] != [s.get('url') for s in en.get('sources', [])]:
        errors.append('TR/EN kaynak URL listesi farklı')
    if [d.get('id') for d in tr['editorial'].get('featured_dishes', [])] != \
       [d.get('id') for d in en['editorial'].get('featured_dishes', [])]:
        errors.append('TR/EN featured_dishes id listesi farklı')
    for section in ('specialties', 'districts', 'tips', 'routes', 'faqs'):
        if len(tr['editorial'].get(section, [])) != len(en['editorial'].get(section, [])):
            errors.append('TR/EN %s sayısı farklı' % section)
else:
    notes.append('Tasarım Merkezi dosyaları okunamadı; denetim eksik.')

if pool:
    duzce = (pool.get('cities') or {}).get('duzce')
    if not isinstance(duzce, dict):
        errors.append('part-02.json: duzce kaydı yok')
    else:
        for lang in ('tr', 'en'):
            rec = duzce.get(lang)
            if not isinstance(rec, dict):
                errors.append('part-02.json: duzce.%s boş' % lang)
                continue
            if rec.get('editorial_status') != 'approved':
                errors.append('duzce.%s: editorial_status approved değil' % lang)
            if not rec.get('title') or not rec.get('content'):
                errors.append('duzce.%s: title/content boş' % lang)
            if not rec.get('sources'):
                errors.append('duzce.%s: sources yok' % lang)
            if rec.get('sections'):
                errors.append('duzce.%s: sections dolu — işletme verisi eklenmemeli' % lang)
            for url in rec.get('sources') or []:
                if not is_https(url):
                    errors.append('duzce.%s: https olmayan kaynak' % lang)
            walk_keys(rec, 'duzce.' + lang, lang)
    if pool.get('topic') != 'restaurants' or pool.get('part') != 2:
        errors.append('part-02.json: topic/part beklenen değerde değil')
    for city, value in (pool.get('cities') or {}).items():
        if city != 'duzce' and value != {'tr': None, 'en': None}:
            errors.append('part-02.json: %s kaydı değişmiş (yalnızca duzce doldurulmalı)' % city)
else:
    notes.append('part-02.json okunamadı; denetim eksik.')

for script in ('hazirla.sh', 'kur.sh', 'geri-al.sh'):
    path = os.path.join(PKG, script)
    if not os.path.isfile(path):
        errors.append('SCRIPT YOK: ' + script)
        continue
    with open(path, encoding='utf-8') as handle:
        code = '\n'.join(line for line in handle.read().splitlines()
                         if line.strip() and not line.lstrip().startswith('#'))
    for banned in ('wp-cli', 'wp ', 'mysql', 'INSERT', 'UPDATE ', 'DELETE ', 'link('):
        if banned.lower() in code.lower():
            errors.append('%s: yasak komut: %s' % (script, banned))

if ROOT:
    reg = os.path.join(ROOT, 'plugins/hmt-central-registry/data/registry.json')
    if os.path.isfile(reg):
        try:
            with open(reg, encoding='utf-8') as handle:
                data = json.load(handle)
            districts = ((data.get('provinces') or {}).get('duzce') or {}).get('districts') or []
            if len(districts) != 8:
                errors.append('registry.json: duzce 8 ilçe içermiyor')
        except ValueError as exc:
            errors.append('registry.json geçersiz: %s' % exc)
        notes.append('shared_guide çalışma zamanında hmt_registry_shared_provinces option\'ı ile açılır.')
    else:
        notes.append('registry.json okunamadı.')

for note in notes:
    print('NOT: ' + note)
if errors:
    for error in errors:
        print('HATA: ' + error)
    print('DENETİM BAŞARISIZ (%d hata)' % len(errors))
    sys.exit(1)
print('DENETİM BAŞARILI')
