"""Read-only slider API/media/rendering check; uses a dedicated admin test session."""
import json,urllib.request,http.cookiejar,socket
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
f=Path('deploy/admin-preview-test-session.json')
s=json.loads(f.read_text());jar=http.cookiejar.CookieJar()
jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}))
client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def get(path):
 with client.open('https://neurotechcare.vn'+path,timeout=30) as r:return r.read().decode()
try:
 data=json.loads(get('/api/cms/storefront/'))['data'];config=data['settings']['contactChannels'];items=config['items'];assert len(items)<=5
 checks=[]
 for path in ['/','/san-pham/','/tin-tuc/']:
  html=get(path);present='data-floating-contacts' in html
  assert present==bool(items),(path,len(items),present)
  if items:
   assert 'data-contact-count="'+str(len(items))+'"' in html
   for item in items:assert item['url'].replace('&','&amp;') in html or item['url'] in html
  checks.append({'path':path,'matchesCms':True})
 print(json.dumps({'passed':True,'publishedContacts':len(items),'options':config['options'],'pages':checks}))
finally:
 try:client.open(urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'}),timeout=30).close()
 finally:
  if f.exists():f.unlink()
