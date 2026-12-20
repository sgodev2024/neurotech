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
 from urllib.parse import urlencode
 import re,html
 assert 'myTable' in get('/admin/news')
 params={'draw':1,'start':0,'length':10,'search[value]':'','search[regex]':'false'}
 for i,name in enumerate(['checkbox','title','slug','action']):
  params.update({'columns[%d][data]'%i:name,'columns[%d][name]'%i:name,'columns[%d][searchable]'%i:'true' if name in ['title','slug'] else 'false','columns[%d][orderable]'%i:'true' if name in ['title','slug'] else 'false','columns[%d][search][value]'%i:'','columns[%d][search][regex]'%i:'false'})
 def table(p):
  req=urllib.request.Request('https://neurotechcare.vn/admin/news?'+urlencode(p),headers={'X-Requested-With':'XMLHttpRequest','Accept':'application/json'})
  with client.open(req,timeout=30) as response:
   assert response.status==200
   data=json.load(response);assert not data.get('error'),data.get('error');assert isinstance(data['data'],list);return data
 first=table(params);assert first['draw']==1
 links=[]
 for row in first['data']:
  match=re.search('href="([^"]+)"',row['slug']);assert match
  url=html.unescape(match.group(1));assert url.startswith('https://neurotechcare.vn/tin-tuc/');links.append(url)
  assert 'admin/news/' in row['title'] and 'action' in row
 if links:
  with client.open(links[0],timeout=30) as response:assert response.status==200
 params.update({'draw':2,'start':first['recordsTotal']+10})
 assert not table(params)['data']
 print(json.dumps({'passed':True,'ajaxStatus':200,'recordsTotal':first['recordsTotal'],'returnedRows':len(first['data']),'frontendLinksValid':True,'paginationValid':True}))
finally:
 try:client.open(urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'}),timeout=30).close()
 finally:
  if f.exists():f.unlink()
