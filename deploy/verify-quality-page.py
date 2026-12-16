import json,socket,http.cookiejar,urllib.request
from pathlib import Path
from urllib.parse import urlencode
original=socket.getaddrinfo
socket.getaddrinfo=lambda h,p,*a,**kw:original('127.0.0.1' if h=='neurotechcare.vn' else h,p,*a,**kw)
s=json.loads(Path('deploy/admin-preview-test-session.json').read_text());jar=http.cookiejar.CookieJar();jar.set_cookie(http.cookiejar.Cookie(0,s['name'],s['value'],None,False,'neurotechcare.vn',False,False,'/',True,True,None,True,None,None,{}));client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
with client.open('https://neurotechcare.vn/dam-bao-chat-luong/',timeout=30) as r:
 assert r.status==200
 html=r.read().decode()
assert 'data-quality-page="neurotech"' in html
assert html.count('<h1')==1
assert html.count('data-site-header="neurotech"')==1
for marker in ['Tra cứu tài liệu','phieu-kiem-nghiem','Số lô hoặc mã mẫu','Dữ liệu tham khảo từ bản demo.']:
 assert marker in html,marker
with client.open('https://neurotechcare.vn/quality/catalog.json',timeout=30) as r:
 records=json.load(r);assert len(records)>0
 lots=sum(len(p['lots']) for p in records);assert lots>0
request=urllib.request.Request('https://neurotechcare.vn/admin/logout',data=urlencode({'_token':s['csrf']}).encode(),headers={'Referer':'https://neurotechcare.vn/admin/config/website-status'});client.open(request,timeout=30).close()
print(json.dumps({'passed':True,'qualityPage':True,'singleHeading':True,'records':len(records),'testReports':lots,'temporarySessionLoggedOut':True}))
