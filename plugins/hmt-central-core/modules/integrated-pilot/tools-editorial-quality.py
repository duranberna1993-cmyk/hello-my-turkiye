#!/usr/bin/env python3
"""Read-only editorial triage; heuristics are NOT factual verification or approval."""
import argparse, json, pathlib, re, urllib.parse
ROOT=pathlib.Path(__file__).resolve().parent
AUDIENCES={'families':['aile','çocuk','family','child'],'students':['öğrenci','üniversite','student','university'],'residents':['yerel','mahalle','belediye','resident','municipal'],'visitors':['ziyaret','gezi','turist','visit','travel','tourist'],'business':['işletme','esnaf','girişim','yatırım','business','invest','entrepreneur'],'accessibility':['erişilebilir','engelli','tekerlekli','accessible','disability','wheelchair']}

def audit(city='zonguldak'):
 manifest=json.loads((ROOT/'data/manifest.json').read_text(encoding='utf-8'))
 if city not in manifest['routes']: raise ValueError('unknown city')
 entries=[]
 for topic in manifest['topics']:
  part=manifest.get('topic_routes',{}).get(topic,{}).get(city,manifest['routes'][city]);path=ROOT/'data'/topic/f'part-{int(part):02d}.json'
  shard=json.loads(path.read_text(encoding='utf-8'))
  for lang in ('tr','en'):
   record=shard['cities'][city][lang]
   if not isinstance(record,dict):
    entries.append({'topic':topic,'lang':lang,'status':'missing','issues':['missing_record'],'audience_mentions':[]});continue
   text=' '.join(str(record.get(k,'')) for k in ('title','summary','content')).lower()
   sources=record.get('sources',[])
   issues=[]
   if len(record.get('summary','').strip())<80: issues.append('short_summary_under_80_chars')
   if len(record.get('content','').strip())<600: issues.append('short_body_under_600_chars')
   if not isinstance(sources,list) or not sources: issues.append('missing_sources')
   elif any(not isinstance(u,str) or urllib.parse.urlsplit(u).scheme!='https' or not urllib.parse.urlsplit(u).netloc for u in sources):issues.append('invalid_source_url')
   if record.get('editorial_status')!='approved':issues.append('not_approved')
   audiences=[a for a,words in AUDIENCES.items() if any(re.search(r'(?<!\w)'+re.escape(w),text) for w in words)]
   if not audiences:issues.append('no_explicit_audience_cue')
   entries.append({'topic':topic,'lang':lang,'status':record.get('editorial_status','unknown'),'summary_chars':len(record.get('summary','')),'body_chars':len(record.get('content','')),'sources_count':len(sources) if isinstance(sources,list) else 0,'audience_mentions':audiences,'issues':issues})
 return {'schema':'hmt-editorial-triage-v1','city':city,'disclaimer':'Keyword matches are prompts for human review, not proof of audience utility, source accuracy, or editorial readiness.','entries':entries,'totals':{'records':len(entries),'with_issues':sum(bool(e['issues']) for e in entries),'short_body':sum('short_body_under_600_chars' in e['issues'] for e in entries),'approved':sum(e['status']=='approved' for e in entries)}}

def main():
 p=argparse.ArgumentParser();p.add_argument('--city',default='zonguldak');p.add_argument('--output',required=True);a=p.parse_args()
 report=audit(a.city);path=pathlib.Path(a.output);path.write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n',encoding='utf-8');print(json.dumps(report['totals'],ensure_ascii=False))
if __name__=='__main__':main()
