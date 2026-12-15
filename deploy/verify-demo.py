import json,urllib.request,urllib.error,http.cookiejar,socket
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def get(path):
 with client.open('https://neurotechcare.vn'+path,timeout=30) as r:return r.read().decode()
demo=json.loads(Path('sites/tmp-vn-nextjs/data/demo-storefront.json').read_text())
home=get('/');catalog=get('/san-pham/');product=get(demo['products'][0]['path']+'/');article=get('/tin-tuc/'+demo['content'][0]['slug']+'/')
assert demo['products'][0]['name'] in home
assert '38' in catalog
assert 'Chưa mở bán' in product
assert demo['content'][0]['title'] in article
assert 'demo' not in json.dumps(json.loads(get('/api/cms/storefront/'))['data']['products'])
req=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(req,timeout=30).close()
print(json.dumps({'passed':True,'demoProducts':len(demo['products']),'demoArticles':len(demo['content']),'homeCatalogProductArticle':True,'databaseCatalogueUnmodified':True}))
