import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
with client.open('https://neurotechcare.vn/san-pham/',timeout=30) as r:
 assert r.status==200
 html=r.read().decode()
for marker in ['nc-catalog','nc-catalog-toolbar','nc-catalog-sidebar','nc-catalog-grid','nc-catalog-pagination']:
 assert marker in html,marker
assert html.count('class="nc-product"')==12
assert 'clone-catalog-layout' not in html
assert 'nc-catalog-note' not in html
assert 'aria-haspopup="listbox"' in html
assert 'catalogue-sort-options' in html
assert '<select' not in html
assert html.count('class="nc-purchase-buy"')==12
assert html.count('class="nc-purchase-detail"')==12
with client.open('https://neurotechcare.vn/danh-muc/tieu-hoa/',timeout=30) as r:
 category=r.read().decode();assert r.status==200;assert 'nc-catalog' in category
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'productCardsPerPage':12,'toolbarAndPagination':True,'categoryPage':True,'temporarySessionLoggedOut':True}))
