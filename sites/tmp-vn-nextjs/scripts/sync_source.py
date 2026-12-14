"""Read-only migration of publicly linked tmp.vn content. Never submits source forms."""
import concurrent.futures, hashlib, json, re, time, urllib.request, urllib.parse
from pathlib import Path
from bs4 import BeautifulSoup, Comment

ROOT=Path(__file__).resolve().parents[1]
BASE='https://tmp.vn'
HEADERS={'User-Agent':'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36'}
DATA=ROOT/'data'; PUBLIC=ROOT/'public'; RAW=DATA/'raw'
for p in [DATA, PUBLIC, RAW, DATA/'pages']: p.mkdir(parents=True,exist_ok=True)
assets={}; failures={}; pages={}; seen=set()

def fetch(url):
    for attempt in range(3):
        try:
            with urllib.request.urlopen(urllib.request.Request(url,headers=HEADERS),timeout=35) as r: return r.read(),r.headers.get('Content-Type','')
        except Exception:
            if attempt==2: raise
            time.sleep(.5*(attempt+1))

def route(url):
    u=urllib.parse.urlsplit(urllib.parse.urljoin(BASE,url))
    if u.hostname not in ['tmp.vn','www.tmp.vn']: return None
    if re.search(r'\.(?:webp|jpg|jpeg|png|gif|svg|pdf|js|css|xml|zip|woff2?|ttf|mp4)$',u.path,re.I): return None
    if any(x in u.path for x in ['/cdn-cgi/','/storage/','/themes/','/api/','/admin','/cart/','/checkout/','/logout']): return None
    qs=urllib.parse.parse_qs(u.query)
    if qs: return None # Source emits an unbounded next-page link with identical content; React paginates locally.
    return (u.path.rstrip('/') or '/') + ('?'+urllib.parse.urlencode({k:v[0] for k,v in qs.items()}) if qs else '')

def asset_url(url):
    if not url or url.startswith(('data:','#','javascript:')): return url
    full=urllib.parse.urljoin(BASE,url)
    u=urllib.parse.urlsplit(full)
    if u.hostname not in ['tmp.vn','www.tmp.vn','cdnjs.cloudflare.com']: return full
    ext=Path(u.path).suffix.lower()
    if ext not in ['.css','.png','.jpg','.jpeg','.webp','.gif','.svg','.ico','.woff','.woff2','.ttf','.eot','.pdf']: return full
    name='/assets/'+hashlib.sha256(full.encode()).hexdigest()[:16]+ext
    assets[full]=name
    return name

def transform(node):
    for x in list(node.find_all(['script','noscript','base'])): x.decompose()
    for x in node.find_all(string=lambda t:isinstance(t,Comment)): x.extract()
    for x in node.find_all(True):
        for a in list(x.attrs):
            if a.lower().startswith('on') or a.startswith(('v-',':','@')) or a in ['nonce','integrity','crossorigin','fetchpriority']: del x[a]
        if x.name=='a' and x.get('href','').startswith('/cdn-cgi/l/email-protection'):
            encoded=x.get('data-cfemail') or (x.select_one('[data-cfemail]') or {}).get('data-cfemail')
            if encoded:
                try:
                    b=bytes.fromhex(encoded); email=''.join(chr(c^b[0]) for c in b[1:]);x['href']='mailto:'+email;x.clear();x.string=email
                except: pass
        if x.get('type')=='hidden' and x.get('name') in ['_token','csrf-token']: x.decompose(); continue
        if x.name=='a' and x.get('href'):
            h=x['href']; u=urllib.parse.urlsplit(urllib.parse.urljoin(BASE,h))
            if u.hostname in ['tmp.vn','www.tmp.vn']: x['href']=(u.path or '/')+('?' + u.query if u.query else '')+('#'+u.fragment if u.fragment else '')
            if h.startswith('javascript:'): x['href']='#'
            if x.get('target')=='_blank': x['rel']='noopener noreferrer'
        if x.name=='form': x['action']='#'; x['data-local-form']='true'; x.attrs.pop('method',None)
        if x.name=='img':
            if x.get('data-src'): x['src']=x['data-src']
            x.attrs.pop('srcset',None); x.attrs.pop('data-srcset',None)
            x['loading']='lazy'; x['decoding']='async'
        if x.get('data-images'):
            try: x['data-images']=json.dumps([asset_url(u) for u in json.loads(x['data-images'])])
            except: pass
        for a in ['src','poster','data-src','data-image']:
            if x.get(a): x[a]=asset_url(x[a])
        if x.get('style'): x['style']=re.sub(r'url\([\"\']?([^\)\"\']+)[\"\']?\)',lambda m:'url('+asset_url(m[1])+')',x['style'])
        if x.name=='a' and re.search(r'\.(?:pdf|webp|jpg|jpeg|png|gif|svg)(?:\?|$)',x.get('href',''),re.I): x['href']=asset_url(x['href'])
        if x.name=='a' and x.get('href','').startswith('/dam-bao-chat-luong/lo'):
            parent=x.find_parent(class_='pkn-row');x['href']='/dam-bao-chat-luong#'+(parent.get('id','phieu-kiem-nghiem') if parent else 'phieu-kiem-nghiem')
    return str(node)

def get_page(path):
    key=hashlib.sha256(path.encode()).hexdigest()[:20]
    f=RAW/(key+'.html')
    if f.exists(): raw=f.read_text(encoding='utf-8')
    else:
        b,ct=fetch(BASE+path)
        if 'html' not in ct: return None,[]
        raw=b.decode('utf-8',errors='replace'); f.write_text(raw,encoding='utf-8')
    soup=BeautifulSoup(raw,'html.parser')
    links=list(dict.fromkeys(filter(None,[route(x['href']) for x in soup.select('a[href]')])))
    title=soup.title.get_text(' ',strip=True) if soup.title else 'Dược phẩm Thái Minh'
    desc=soup.select_one('meta[name="description"]')
    styles='\n'.join(x.get_text() for x in soup.select('style'))
    styles=re.sub(r'url\([\"\']?([^\)\"\']+)[\"\']?\)',lambda m:'url('+asset_url(m[1])+')',styles)
    css=[asset_url(x['href']) for x in soup.select('link[rel="stylesheet"][href]')]
    body=soup.body
    if not body: return None,links
    product=None
    ld=[]
    for x in soup.select('script[type="application/ld+json"]'):
        try: ld.append(json.loads(x.get_text()))
        except: pass
    if path.startswith('/san-pham/'):
        product={'name':soup.h1.get_text(' ',strip=True) if soup.h1 else title,'path':path,'structured':ld}
        product['variants']=list({x.get('data-value'): {'id':x.get('data-value'),'name':x.get_text(' ',strip=True),'price':int(re.sub(r'\D','',x.get('data-price_format','0')) or '0')} for x in soup.select('.variant-item')}.values())
        meta=soup.find('meta',property='product:price:amount')
        product['price']=float(meta['content']) if meta else 0
        prod=next((x for x in ld if x.get('@type')=='Product'),{})
        imgs=prod.get('image',[]); imgs=[imgs] if isinstance(imgs,str) else imgs
        product['images']=[asset_url(u) for u in imgs]
    body_html=transform(body).removeprefix('<body>').removesuffix('</body>')
    item={'path':path,'title':title,'description':desc.get('content','') if desc else '', 'html':body_html,'styles':styles,'css':css,'product':product}
    (DATA/'pages'/(key+'.json')).write_text(json.dumps(item,ensure_ascii=False),encoding='utf-8')
    return {'key':key,'path':path,'title':title,'product':product},links

def download(item):
    url,name=item; f=PUBLIC/name.lstrip('/')
    if f.exists(): return
    try:
        b,ct=fetch(url)
        if name.endswith('.css'):
            css=b.decode('utf-8',errors='replace')
            css=re.sub(r'url\([\"\']?([^\)\"\']+)[\"\']?\)',lambda m:'url('+asset_url(urllib.parse.urljoin(url,m[1]))+')',css)
            b=css.encode()
        f.parent.mkdir(parents=True,exist_ok=True); f.write_bytes(b)
    except Exception as e: failures[url]=str(e)

queue=['/','/san-pham','/gioi-thieu','/tin-tuc','/dam-bao-chat-luong','/tich-diem','/nha-thuoc','/gio-hang','/thanh-toan']
with concurrent.futures.ThreadPoolExecutor(max_workers=5) as pool:
    while queue:
        batch=[p for p in dict.fromkeys(queue) if p not in seen]; queue=[]
        if not batch: break
        seen.update(batch)
        for p,f in zip(batch,[pool.submit(get_page,p) for p in batch]):
            try:
                item,links=f.result()
                if item: pages[p]=item
                queue.extend(x for x in links if x not in seen)
            except Exception as e: failures[p]=str(e)
        (DATA/'index.json').write_text(json.dumps(pages,ensure_ascii=False),encoding='utf-8')
        print(f'Pages: {len(pages)}; queued: {len(set(queue))}; assets: {len(assets)}',flush=True)
    done=set()
    while set(assets)-done:
        batch=[(u,n) for u,n in list(assets.items()) if u not in done]; done.update(u for u,n in batch)
        list(pool.map(download,batch)); print(f'Assets: {len(done)}; failures: {len(failures)}',flush=True)
(DATA/'assets.json').write_text(json.dumps(assets,ensure_ascii=False,indent=2),encoding='utf-8')
(DATA/'migration-report.json').write_text(json.dumps({'pages':len(pages),'assets':len(assets),'failures':failures,'source':BASE,'syncedAt':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime())},ensure_ascii=False,indent=2),encoding='utf-8')
print('Migration complete',flush=True)
