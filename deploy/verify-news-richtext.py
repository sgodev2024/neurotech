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
 import re,html
 slug='giai-ma-cong-thuc-4-thanh-phan-ho-tro-cham-soc-sun-khop-tu-premium-glucosamine'
 data=json.loads(get('/api/cms/storefront/'))['data'];article=next(a for a in data['content'] if a['slug']==slug)
 rich=article['bodyHtml'];assert rich.count('<p')>=20;assert rich.count('<img')==2
 for key in ['body','summary','title']:assert not re.search(r'&(?:[a-zA-Z]+|#[0-9]+);',article[key]),key
 page=get('/tin-tuc/'+slug+'/');assert 'data-news-page="detail"' in page
 assert '&amp;agrave;' not in page and '&amp;nbsp;' not in page
 images=re.findall(r'<img[^>]+src="([^"]+)"',rich)
 for image in images:assert image in page or html.escape(image,quote=True) in page
 assert '<script' not in rich and 'javascript:' not in rich.lower()
 print(json.dumps({'passed':True,'paragraphs':rich.count('<p'),'bodyImages':len(images),'vietnameseEntitiesDecoded':True,'articleRendersRichText':True}))
finally:
 try:client.open(urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'}),timeout=30).close()
 finally:
  if f.exists():f.unlink()
