"""Read-only public directory snapshot, cached per district. Four concurrent requests."""
import concurrent.futures,json,re,time,urllib.request,urllib.parse
from pathlib import Path
from bs4 import BeautifulSoup
ROOT=Path(__file__).resolve().parents[1];DATA=ROOT/'data';PUBLIC=ROOT/'public/directory';CACHE=DATA/'raw/directory'
for p in [PUBLIC,CACHE]:p.mkdir(parents=True,exist_ok=True)
index=json.loads((DATA/'index.json').read_text(encoding='utf-8'))
soup=BeautifulSoup((DATA/'raw'/(index['/nha-thuoc']['key']+'.html')).read_text(encoding='utf-8'),'html.parser')
provinces=[{'id':x['value'],'name':x.get_text(strip=True)} for x in soup.select('#provinceIdInput option[value]') if x['value']]
(PUBLIC/'provinces.json').write_text(json.dumps(provinces,ensure_ascii=False),encoding='utf-8')
def get(url):
 for n in range(3):
  try:
   with urllib.request.urlopen(urllib.request.Request(url,headers={'User-Agent':'Mozilla/5.0'}),timeout=40) as r:return r.read().decode('utf-8')
  except:
   if n==2:raise
   time.sleep(1+n)
def geo(p):
 f=PUBLIC/('geo-'+p['id']+'.json')
 if f.exists():return p,json.loads(f.read_text(encoding='utf-8'))
 j=json.loads(get('https://tmp.vn/districts/'+p['id']));f.write_text(json.dumps(j,ensure_ascii=False),encoding='utf-8');return p,j
def district(arg):
 p,d=arg;f=CACHE/(str(d['id'])+'.json')
 if f.exists():return p,json.loads(f.read_text(encoding='utf-8'))
 b=BeautifulSoup(get('https://tmp.vn/nha-thuoc?'+urllib.parse.urlencode({'provinceId':p['id'],'districtId':d['id']})),'html.parser');rows=[]
 for x in b.select('.system-store-item'):
  name=x.select_one('.system-store-item__name');address=x.select_one('.system-store-item__address');phone=x.select_one('a[href^="tel:"]');maps=x.select_one('a[href*="google.com/maps"]')
  if not name or not address:continue
  url=maps.get('href','') if maps else ''; m=re.search(r'destination=([^&]+)',url);coords=[]
  if m:
   try:coords=[float(v) for v in m[1].split(',')]
   except:pass
  rows.append({'name':name.get_text(' ',strip=True),'address':address.get_text(' ',strip=True).removeprefix('Địa chỉ: '),'phone':phone.get_text(strip=True) if phone else '', 'maps':url,'coords':coords,'provinceId':p['id'],'districtId':str(d['id']),'products':list(dict.fromkeys(urllib.parse.urlsplit(a['href']).path for a in x.select('.product-store-item a[href]')))})
 f.write_text(json.dumps(rows,ensure_ascii=False),encoding='utf-8');return p,rows
errors={};jobs=[];stores={p['id']:[] for p in provinces}
with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
 for future in concurrent.futures.as_completed([pool.submit(geo,p) for p in provinces]):
  try:
   p,ds=future.result();jobs.extend((p,d) for d in ds)
  except Exception as e:errors['geo-'+str(len(errors))]=str(e)
 print('Districts:',len(jobs),flush=True)
 futures={pool.submit(district,arg):arg for arg in jobs}
 count=0
 for future in concurrent.futures.as_completed(futures):
  try:p,rows=future.result();stores[p['id']].extend(rows)
  except Exception as e:
   province,district=futures[future];errors[province['id']+'/'+str(district['id'])]=str(e)
  count+=1
  if count%25==0:print('Districts completed:',count,'Stores:',sum(map(len,stores.values())),flush=True)
for pid,rows in stores.items():
 unique=list({(r['name'],r['address'],r['phone']):r for r in rows}.values());(PUBLIC/('stores-'+pid+'.json')).write_text(json.dumps(unique,ensure_ascii=False),encoding='utf-8')
(PUBLIC/'report.json').write_text(json.dumps({'provinces':len(provinces),'districts':len(jobs),'stores':sum(map(len,stores.values())),'errors':errors,'syncedAt':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime())},ensure_ascii=False,indent=2),encoding='utf-8')
print('Directory snapshot complete',flush=True)
