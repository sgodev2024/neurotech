from pathlib import Path
import concurrent.futures,json,urllib.request,hashlib,re
script=Path('sites/tmp-vn-nextjs/scripts/sync_source.py').resolve()
ns={'__file__':str(script)}
exec(script.read_text(encoding='utf-8').split("queue=['/'")[0],ns)
root=script.parents[1];raw=(root/'data/raw/home-current.html').read_text(encoding='utf-8');key=hashlib.sha256(b'/').hexdigest()[:20]
(root/'data/raw'/(key+'.html')).write_text(raw,encoding='utf-8')
entry,_=ns['get_page']('/')
# Refresh CSS/font/image dependencies referenced by this page only.
done=set()
while set(ns['assets'])-done:
 batch=[(u,n) for u,n in ns['assets'].items() if u not in done];done.update(u for u,n in batch)
 with concurrent.futures.ThreadPoolExecutor(max_workers=5) as pool:list(pool.map(ns['download'],batch))
print(json.dumps({'home':entry['key'],'assets':len(done),'failures':ns['failures']}))
