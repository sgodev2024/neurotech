"""Verify CMS maintenance toggle and restore the initial setting."""
import urllib.request,urllib.error,http.cookiejar,socket,json,re
from urllib.parse import urlencode
from pathlib import Path
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
base='https://neurotechcare.vn'
def make():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
admin=make();guest=make();checks=[]
def request(client,path,data=None):
 req=urllib.request.Request(base+path,data=urlencode(data).encode() if data else None)
 try:
  with client.open(req,timeout=30) as r:return r.status,r.read().decode(errors='replace'),r.headers
 except urllib.error.HTTPError as r:return r.code,r.read().decode(errors='replace'),r.headers
status,body,_=request(guest,'/api/cms/site-status/');initial=json.loads(body)['data']
_,body,_=request(admin,'/admin/login');token=re.search(r'name="_token"[^>]*value="([^"]+)"',body).group(1)
credentials=json.loads(Path('deploy/admin-credentials.json').read_text());status,body,_=request(admin,'/admin/login',{'_token':token,**credentials});assert status==200
_,body,_=request(admin,'/admin/config/website-status');token=re.search(r'name="_token"[^>]*value="([^"]+)"',body).group(1)
def toggle(value):
 status,_,_=request(admin,'/admin/config/website-status',{'_token':token,'maintenance_mode':int(value),'search_indexing_enabled':int(initial['indexable'])});assert status==200
try:
 toggle(True)
 for path in ['/','/san-pham/','/tin-tuc/','/gio-hang/','/trang-khong-ton-tai/']:
  status,body,headers=request(guest,path);assert status==503,(path,status);assert 'Website đang bảo trì' in body;assert 'no-store' in headers['Cache-Control'];assert headers['Retry-After']=='300';checks.append('Maintenance 503 '+path)
 assert request(guest,'/api/cms/storefront/')[0]==503;checks.append('Sales API suspended')
 assert request(guest,'/admin/login')[0]==200;assert request(admin,'/admin/config/website-status')[0]==200;checks.append('CMS remains accessible')
 toggle(False)
 for path in ['/','/san-pham/','/gio-hang/']:
  status,body,_=request(guest,path);assert status==200,(path,status);assert '<h1>Website đang bảo trì</h1>' not in body;checks.append('Reopened 200 '+path)
finally:toggle(initial['maintenance'])
assert json.loads(request(guest,'/api/cms/site-status/')[1])['data']==initial
report={'passed':True,'checks':checks,'restoredMaintenance':initial['maintenance'],'indexingUnchanged':True};Path('deploy/maintenance-smoke-report.json').write_text(json.dumps(report,indent=2));print(json.dumps(report,indent=2))
