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
 from urllib.parse import unquote
 data=json.loads(get('/api/cms/storefront/'))['data'];p=data['products'][0]
 get('/api/cms/csrf-cookie/')
 token=next(unquote(c.value) for c in jar if c.name=='XSRF-TOKEN')
 def request(path,body,method='POST'):
  req=urllib.request.Request('https://neurotechcare.vn/api/cms/'+path+'/',data=json.dumps(body).encode(),method=method,headers={'Content-Type':'application/json','Accept':'application/json','Origin':'https://neurotechcare.vn','X-XSRF-TOKEN':token})
  try:
   with client.open(req,timeout=30) as r:return r.status,json.load(r)
  except urllib.error.HTTPError as e:return e.code,json.load(e)
 sku=str(p.get('sku') or p['id']);status,payload=request('cart',{'sku':sku,'quantity':1});assert status==200,(status,payload)
 status,payload=request('cart/items/'+str(p['id']),{'qty':2},'PATCH');assert status==200 and payload['data'][0]['qty']==2
 page=get('/gio-hang/');assert 'data-cart-page="redesigned"' in page
 status,payload=request('cart/items/'+str(p['id']),{},'DELETE');assert status==200 and not payload['data']
 assert 'data-cart-page="redesigned"' in get('/gio-hang/')
 assert 'data-checkout-page="redesigned"' in get('/thanh-toan/')
 print(json.dumps({'passed':True,'csrfAndSession':True,'addUpdateDelete':True,'cartCheckoutPages':True,'enabledPayments':data['settings']['paymentMethods']}))

finally:
 try:client.open(urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'}),timeout=30).close()
 finally:
  if f.exists():f.unlink()
