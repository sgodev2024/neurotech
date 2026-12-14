"""Snapshot all public lab-result metadata; retain source URLs for older documents."""
import concurrent.futures,json,urllib.request,urllib.parse,time
from pathlib import Path
from bs4 import BeautifulSoup
ROOT=Path(__file__).resolve().parents[1];DATA=ROOT/'data';PUBLIC=ROOT/'public/quality';CACHE=DATA/'raw/quality'
for p in [PUBLIC,CACHE]:p.mkdir(parents=True,exist_ok=True)
idx=json.loads((DATA/'index.json').read_text(encoding='utf-8'));assets=json.loads((DATA/'assets.json').read_text(encoding='utf-8'))
soup=BeautifulSoup((DATA/'raw'/(idx['/dam-bao-chat-luong']['key']+'.html')).read_text(encoding='utf-8'),'html.parser')
def local(u):
 f=assets.get(u)
 return f if f and (ROOT/'public'/f.lstrip('/')).exists() else u
def get(url):
 for n in range(3):
  try:
   req=urllib.request.Request(url,headers={'User-Agent':'Mozilla/5.0','X-Requested-With':'XMLHttpRequest'})
   with urllib.request.urlopen(req,timeout=30) as r:return BeautifulSoup(r.read().decode('utf-8'),'html.parser')
  except:
   if n==2:raise
   time.sleep(1)
def product(row):
 pid=row['id'].removeprefix('sp-');name=row.select_one('.pkn-row__name').get_text(' ',strip=True);f=CACHE/(pid+'.json')
 if f.exists():return json.loads(f.read_text(encoding='utf-8'))
 lots={};page=1
 while True:
  s=get('https://tmp.vn/dam-bao-chat-luong/lo?'+urllib.parse.urlencode({'sp':pid,'page':page}));cards=s.select('a.pkn-card');fresh=0
  for c in cards:
   key=c.get('data-pkn-batch')
   if not key or key in lots:continue
   img=c.select_one('img');lots[key]={'id':key,'batch':c.get('data-batch-number',''),'sample':c.get('data-sample-code',''),'month':c.get('data-month',''),'image':local(c['href']),'thumb':local(img['src']) if img else local(c['href']),'type':c.get('data-file-type','image')};fresh+=1
  nextlink=next((a for a in s.select('a[data-pkn-page]') if urllib.parse.parse_qs(urllib.parse.urlsplit(a.get('href','')).query).get('page')==[str(page+1)]),None)
  if not fresh or not nextlink:break
  page+=1
 pub=row.select_one('[data-pkn-publication]');cert=[local(u) for u in json.loads(pub.get('data-images','[]'))] if pub else []
 result={'id':pid,'name':name,'certificates':cert,'lots':list(lots.values())};f.write_text(json.dumps(result,ensure_ascii=False),encoding='utf-8');print('Quality',pid,len(lots),flush=True);return result
rows=soup.select('details.pkn-row');result=[];errors=[]
with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
 for f in concurrent.futures.as_completed([pool.submit(product,row) for row in rows]):
  try:result.append(f.result())
  except Exception as e:errors.append(str(e))
# Preserve every product's latest public cards even if older pagination is rate limited.
known={p['id'] for p in result}
for row in rows:
 pid=row['id'].removeprefix('sp-')
 if pid in known:continue
 lots=[]
 for c in row.select('a.pkn-card'):
  img=c.select_one('img');lots.append({'id':c.get('data-pkn-batch',''),'batch':c.get('data-batch-number',''),'sample':c.get('data-sample-code',''),'month':c.get('data-month',''),'image':local(c['href']),'thumb':local(img['src']) if img else local(c['href']),'type':c.get('data-file-type','image')})
 pub=row.select_one('[data-pkn-publication]');cert=[local(u) for u in json.loads(pub.get('data-images','[]'))] if pub else []
 result.append({'id':pid,'name':row.select_one('.pkn-row__name').get_text(' ',strip=True),'certificates':cert,'lots':lots,'partial':True})
(PUBLIC/'catalog.json').write_text(json.dumps(sorted(result,key=lambda p:p['name']),ensure_ascii=False),encoding='utf-8')
(PUBLIC/'report.json').write_text(json.dumps({'products':len(result),'lots':sum(len(p['lots']) for p in result),'errors':errors},ensure_ascii=False,indent=2),encoding='utf-8');print('Quality snapshot complete',flush=True)
