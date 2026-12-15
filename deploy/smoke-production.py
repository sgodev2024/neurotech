"""Read pages and exercise session/validation only; never create orders or fixtures."""
import urllib.request, urllib.error, http.cookiejar, socket, json, re
from pathlib import Path
original=socket.getaddrinfo
socket.getaddrinfo=lambda host,port,*a,**kw: original('127.0.0.1' if host=='neurotechcare.vn' else host,port,*a,**kw)
base='https://neurotechcare.vn';checks=[]
jar=http.cookiejar.CookieJar();opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def request(path,body=None,headers=None):
 req=urllib.request.Request(base+path,data=body,headers=headers or {})
 try:
  with opener.open(req,timeout=30) as r:return r.status,r.read().decode('utf-8',errors='replace'),r.geturl()
 except urllib.error.HTTPError as r:return r.code,r.read().decode('utf-8',errors='replace'),r.geturl()
def check(ok,label):
 if not ok:raise RuntimeError(label)
 checks.append(label)
for path in ['/','/san-pham/','/tin-tuc/','/gio-hang/','/admin/login','/cms-logo.svg','/auth/css/style.css','/api/cms/site-status/']:
 status,html,url=request(path);check(status==200,'HTTP 200 '+path)
status,html,_=request('/api/cms/storefront/');data=json.loads(html)['data'];check(not data['products'] and not data['content'],'Production catalogue clean; no local fixtures')
status,_,_=request('/api/cms/cart/',b'{}',{'Content-Type':'application/json','Origin':base});check(status==419,'Mutation without CSRF rejected with 419')
status,_,_=request('/api/cms/cart/',b'{}',{'Content-Type':'application/json','Origin':'https://other.invalid'});check(status==403,'Cross-origin mutation rejected with 403')
status,_,_=request('/api/cms/csrf-cookie/');check(status==204,'CSRF session initialized')
from urllib.parse import unquote,urlencode
xsrf=next(unquote(c.value) for c in jar if c.name=='XSRF-TOKEN')
status,html,_=request('/api/cms/cart/',b'{}',{'Content-Type':'application/json','Origin':base,'X-XSRF-TOKEN':xsrf,'Accept':'application/json'});check(status==422,'Valid CSRF reaches backend validation without creating data')
status,html,_=request('/admin/login');token=re.search(r'name="_token"[^>]*value="([^"]+)"',html).group(1)
credentials=json.loads(Path('deploy/admin-credentials.json').read_text())
status,html,url=request('/admin/login',urlencode({'_token':token,**credentials}).encode(),{'Content-Type':'application/x-www-form-urlencoded'});check(status==200 and '/admin/login' not in url,'Production admin login')
for path in ['/admin/product','/admin/category','/admin/news','/admin/order','/admin/config']:
 status,html,_=request(path);check(status==200,'Authenticated CMS '+path)
 for asset in set(re.findall(r'(?:src|href)="(https://neurotechcare\.vn/(?:backend|build|auth)/[^"?]+)',html)):
  status,_,_=request(asset.replace(base,''));check(status==200,'CMS asset '+asset.replace(base,''))
report={'passed':True,'checks':checks,'ordersCreated':0,'fixturesCreated':False}
Path('deploy/production-smoke-report.json').write_text(json.dumps(report,indent=2))
print(json.dumps(report,indent=2))
