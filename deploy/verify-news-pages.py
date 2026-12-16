import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
routes=['/tin-tuc/','/tin-tuc/hoi-thao-tap-huan-co-van-hoc-duong-mo-hinh-tien-phong-cham-soc-suc-khoe-tinh-than-hoc-sinh/']
for path in routes:
 with client.open('https://neurotechcare.vn'+path,timeout=30) as r:
  assert r.status==200
  html=r.read().decode()
 assert html.count('data-site-header="neurotech"')==1
 if path=='/tin-tuc/':
  assert 'data-news-page="listing"' in html
  assert 'Tìm bài viết' in html
  assert 'Phân trang bài viết' in html
 else:
  assert 'data-news-page="detail"' in html
  assert 'Chia sẻ bài viết' in html
  assert 'bai-viet-lien-quan' in html
  assert html.count('<h1')==1
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'newsListing':True,'requestedArticleDetail':True,'singleArticleHeading':True,'sharedHeader':True,'temporarySessionLoggedOut':True}))
