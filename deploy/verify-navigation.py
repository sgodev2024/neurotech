import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
demo=json.loads(Path('sites/tmp-vn-nextjs/data/demo-storefront.json').read_text());routes=['/','/san-pham/','/danh-muc/tieu-hoa/',demo['products'][0]['path']+'/','/tin-tuc/','/tin-tuc/'+demo['content'][0]['slug']+'/','/gio-hang/','/dam-bao-chat-luong/','/nha-thuoc/','/tich-diem/']
for path in routes:
 with client.open('https://neurotechcare.vn'+path,timeout=30) as r:
  assert r.status==200,(path,r.status)
  html=r.read().decode()
 assert html.count('data-site-header="neurotech"')==1,path
 assert 'class="header-v2"' not in html,path
 assert 'class="clone-header"' not in html,path
 assert 'menu-san-pham' in html,path
 assert 'site-content' in html,path
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'routesChecked':len(routes),'singleSharedHeader':True,'legacyHeaderRemoved':True,'temporarySessionLoggedOut':True}))
