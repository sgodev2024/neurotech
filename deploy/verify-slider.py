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
 data=json.loads(get('/api/cms/storefront/'))['data'];slides=data['sliders'];assert slides,'CMS has no sliders to verify'
 home=get('/');assert 'data-cms-slider' in home
 for slide in slides:
  assert slide['image'].replace('&','&amp;') in home or slide['image'] in home
  with client.open(slide['image'],timeout=30) as response:
   assert response.status==200 and response.headers.get('Content-Type','').startswith('image/')
 print(json.dumps({'passed':True,'cmsSlides':len(slides),'allImagesAccessible':True,'homepageUsesCmsSlider':True}))
finally:
 try:client.open(urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'}),timeout=30).close()
 finally:
  if f.exists():f.unlink()
