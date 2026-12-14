import json,re
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1];DATA=ROOT/'data';PUBLIC=ROOT/'public'
index=json.loads((DATA/'index.json').read_text(encoding='utf-8'));missing={};broken={};patched=0
for entry in index.values():
 f=DATA/'pages'/(entry['key']+'.json');s=f.read_text(encoding='utf-8')
 for url in set(re.findall(r'/assets/[a-zA-Z0-9_.-]+',s)):
  if not (PUBLIC/url.lstrip('/')).exists():missing[url]=missing.get(url,0)+1;s=s.replace(url,'/assets/unavailable.svg');patched+=1
 # Any internal application link must resolve to a migrated route; queries and fragments stay local.
 page=json.loads(s)
 for link in re.findall(r'href="(/[^"#?]*)',page['html']):
  path=link.rstrip('/') or '/'
  if not path.startswith(('/assets/','/cdn-cgi/')) and path not in index and path not in ['/thanh-toan','/tim-kiem','/dat-hang-thanh-cong','/tat-ca-trang']:broken[path]=broken.get(path,0)+1
 f.write_text(s,encoding='utf-8')
report={'sourcePages':len(index),'products':sum(bool(x.get('product')) for x in index.values()),'missingAssetsReplaced':missing,'brokenInternalLinks':broken,'patchedReferences':patched}
(DATA/'audit-report.json').write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8');print(json.dumps(report,ensure_ascii=False))
if broken:raise SystemExit(1)
