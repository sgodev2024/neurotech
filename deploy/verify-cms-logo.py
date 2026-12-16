import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
routes=['/admin/product','/admin/config','/admin/order']
for path in routes:
 with client.open('https://neurotechcare.vn'+path,timeout=30) as r:
  assert r.status==200,(path,r.status)
  html=r.read().decode()
 assert 'nc-cms-logo-header' in html,path
 assert 'width="150" height="54"' in html,path
 assert 'style="width: 90%;"' not in html,path
 assert 'https://sgomedia.vn/' not in html,path
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'cmsPagesChecked':len(routes),'logoBounded':True,'legacyLogoLinkRemoved':True,'temporarySessionLoggedOut':True}))
