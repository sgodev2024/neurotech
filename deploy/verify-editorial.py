import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
with client.open('https://neurotechcare.vn/',timeout=30) as r:
 assert r.status==200
 html=r.read().decode()
for marker in ['nc-editorial','nc-editorial-feature','nc-editorial-grid','nc-video-heading','nt-video-list']:
 assert marker in html,marker
assert html.count('class="nc-editorial-card"')==4
assert html.count('class="nt-video-item')==8
assert 'aria-controls="news-panel"' in html
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'featuredArticle':True,'secondaryArticles':4,'videoItems':8,'tabsPresent':True,'temporarySessionLoggedOut':True}))
