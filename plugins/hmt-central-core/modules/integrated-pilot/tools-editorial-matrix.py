#!/usr/bin/env python3
"""Read-only province editorial action matrix; no WordPress writes or approvals."""
import argparse,csv,json,pathlib
ROOT=pathlib.Path(__file__).resolve().parent
AUDIENCES={
'places':'turistler;aileler;yerel halk','holiday_planner':'turistler;aileler;engelli ziyaretçiler','events':'aileler;gençler;yerel halk',
'restaurants':'aileler;yerel halk;turistler','accommodation':'aileler;iş seyahati;turistler','beaches':'aileler;turistler;erişilebilirlik',
'transport':'öğrenciler;çalışanlar;turistler','history':'öğrenciler;kültür meraklıları','shopping':'yerel halk;esnaf;turistler',
'education':'öğrenciler;aileler','medical':'yerel halk;yaşlılar;turistler','pharmacies':'yerel halk;aileler;yaşlılar',
'private_clinics':'yerel halk;aileler','dentistry':'aileler;yerel halk','psychology':'gençler;aileler;yerel halk',
'opticians':'yerel halk;yaşlılar','hearing_aids':'yaşlılar;aileler','economy':'çalışanlar;iş arayanlar;yatırımcılar',
'municipality':'yerel halk;yeni taşınanlar;işletmeler','sports':'gençler;aileler;spor meraklıları','about':'her ziyaretçi profili'}
CHECKS={'places':'ulaşım;erişilebilirlik;açılış durumu','holiday_planner':'süre;ulaşım;çocuk dostu seçenekler','events':'tarih;mekân;güncellik',
'restaurants':'gerçek işletme;adres;menü;erişilebilirlik','accommodation':'tesis doğrulama;aile odası;rezervasyon','beaches':'yüzme güvenliği;sezon;erişim',
'transport':'güncel sefer;bağlantılar;erişim','history':'müze açık mı;kaynak;tarih doğrulama','shopping':'gerçek işletme;adres;çalışma saatleri',
'education':'resmî kurum;başvuru;güncellik','medical':'resmî kurum;randevu;acil yönlendirme','pharmacies':'resmî nöbetçi listesi;tarih;adres',
'private_clinics':'ruhsat;hekim;iletişim','dentistry':'kurum;başvuru;randevu','psychology':'resmî başvuru;uzmanlık;gizlilik',
'opticians':'ruhsat;adres;ürün doğrulama','hearing_aids':'yetki;garanti;uyarlama','economy':'güncel istatistik;kaynak;istihdam',
'municipality':'resmî hizmet bağlantısı;ilçe;güncellik','sports':'rota güvenliği;hava;erişim','about':'ilçe bilgisi;resmî kaynak;güncellik'}
def rows(city):
 m=json.loads((ROOT/'data/manifest.json').read_text(encoding='utf-8'))
 if city not in m['routes']: raise ValueError('Unknown province')
 result=[]
 for topic in m['topics']:
  part=m.get('topic_routes',{}).get(topic,{}).get(city,m['routes'][city]); p=ROOT/'data'/topic/f'part-{int(part):02d}.json'
  obj=json.loads(p.read_text(encoding='utf-8')); data=obj.get('cities',{}).get(city,{})
  for lang in ('tr','en'):
   rec=data.get(lang) if isinstance(data,dict) else None
   status=rec.get('editorial_status','draft') if isinstance(rec,dict) else 'missing'
   body=rec.get('content','') if isinstance(rec,dict) else ''
   urls=rec.get('sources',[]) if isinstance(rec,dict) else []
   flags=[]
   if not rec: flags.append('missing_record')
   if len(body)<600: flags.append('short_text_review')
   if not urls: flags.append('source_missing')
   if status!='approved': flags.append('editorial_approval_pending')
   result.append({'province':city,'topic':topic,'language':lang,'status':status,'characters':len(body),
    'source_count':len(urls) if isinstance(urls,list) else 0,'audiences':AUDIENCES.get(topic,'genel'),
    'editorial_checks':CHECKS.get(topic,'kaynak;güncellik'),'review_flags':';'.join(flags)})
 return result
if __name__=='__main__':
 ap=argparse.ArgumentParser();ap.add_argument('--city',default='zonguldak');ap.add_argument('--output',required=True);a=ap.parse_args()
 records=rows(a.city)
 with open(a.output,'w',encoding='utf-8-sig',newline='') as f:
  w=csv.DictWriter(f,fieldnames=records[0].keys());w.writeheader();w.writerows(records)
 print(json.dumps({'rows':len(records),'drafts':sum(x['status']=='draft' for x in records),'approved':sum(x['status']=='approved' for x in records),'short_text_review':sum('short_text_review' in x['review_flags'] for x in records)}))
