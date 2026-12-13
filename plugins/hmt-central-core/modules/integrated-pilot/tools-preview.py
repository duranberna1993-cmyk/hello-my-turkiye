#!/usr/bin/env python3
"""Offline editorial preview. Never writes WordPress data or changes approvals."""
import argparse, html, json, pathlib, sys
ROOT = pathlib.Path(__file__).resolve().parent

def render(city, lang):
    manifest = json.loads((ROOT/'data/manifest.json').read_text(encoding='utf-8'))
    if city not in manifest['routes'] or lang not in ('tr','en'):
        raise ValueError('Unknown province or language')
    cards=[]; statuses={'draft':0,'approved':0,'missing':0}
    for topic in manifest['topics']:
        part = manifest.get('topic_routes',{}).get(topic,{}).get(city,manifest['routes'][city])
        path=ROOT/'data'/topic/f'part-{int(part):02d}.json'
        payload=json.loads(path.read_text(encoding='utf-8'))
        record=payload.get('cities',{}).get(city,{}).get(lang)
        status=record.get('editorial_status','draft') if isinstance(record,dict) else 'missing'
        if status not in statuses: status='draft'
        statuses[status]+=1
        esc=lambda v: html.escape(str(v),quote=True)
        if record:
            sources=''.join(f'<li><a href="{esc(u)}" rel="noopener noreferrer">{esc(u)}</a></li>' for u in record.get('sources',[]) if isinstance(u,str) and u.startswith('https://'))
            body=f'<h3>{esc(record.get("title",""))}</h3><p>{esc(record.get("summary",""))}</p><p>{esc(record.get("content",""))}</p><details><summary>Sources / Kaynaklar</summary><ul>{sources}</ul></details>'
        else: body='<p>Missing / Henüz içerik yok</p>'
        cards.append(f'<section><small>{esc(topic)} · {esc(lang.upper())} · {esc(status)}</small>{body}</section>')
    name=manifest.get('provinces',{}).get(city,city)
    style='body{font:16px/1.6 system-ui,sans-serif;max-width:960px;margin:40px auto;padding:0 18px;color:#242424}section{border:1px solid #ddd;border-radius:10px;margin:18px 0;padding:20px}small{color:#b20b1b;font-weight:700}p{white-space:pre-wrap;overflow-wrap:anywhere}a{overflow-wrap:anywhere}header{border-bottom:4px solid #d71920} .warning{background:#fff1f1;padding:12px;border-left:4px solid #d71920}'
    doc=f'<!doctype html><html lang="{esc(lang)}"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{esc(name)} editorial preview</title><style>{style}</style><header><h1>{esc(name)} · {esc(lang.upper())}</h1><p class="warning">EDITORIAL PREVIEW ONLY — NOT FOR PUBLICATION / SADECE EDİTÖR ÖNİZLEMESİ</p><p>Draft: {statuses["draft"]} · Approved: {statuses["approved"]} · Missing: {statuses["missing"]}</p></header>{"".join(cards)}</html>'
    return doc,statuses

def main():
    p=argparse.ArgumentParser();p.add_argument('--city',default='zonguldak');p.add_argument('--lang',choices=['tr','en'],default='tr');p.add_argument('--output',required=True)
    a=p.parse_args()
    try: doc,status=render(a.city,a.lang)
    except (ValueError,OSError,KeyError,json.JSONDecodeError) as e: p.error(str(e))
    pathlib.Path(a.output).write_text(doc,encoding='utf-8')
    print(json.dumps({'city':a.city,'lang':a.lang,'status':status},ensure_ascii=False))
if __name__=='__main__':main()
