import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
const root=process.cwd(),index=JSON.parse(fs.readFileSync('data/index.json','utf8'));
test('every captured page has a sanitized document and all referenced local assets',()=>{for(const entry of Object.values(index)){const page=JSON.parse(fs.readFileSync(path.join(root,'data/pages',entry.key+'.json'),'utf8'));assert.equal(page.path,entry.path);assert.ok(!/<script\b|<noscript\b|name="_token"|\sonclick=/i.test(page.html),entry.path+' contains legacy script or token');for(const asset of new Set(page.html.match(/\/assets\/[A-Za-z0-9_.-]+/g)||[]))assert.ok(fs.existsSync(path.join(root,'public',asset)),entry.path+' missing '+asset);}});
test('all product variants have valid prices and local product images',()=>{for(const entry of Object.values(index)){const p=entry.product;if(!p)continue;assert.ok(p.price>0,p.path);assert.ok(p.images.length,p.path);for(const v of p.variants)assert.ok(v.price>0,v.name);}});
test('directory product links resolve to actual migrated pages',()=>{const missing=new Set();for(const file of fs.readdirSync('public/directory').filter(x=>x.startsWith('stores-'))){for(const store of JSON.parse(fs.readFileSync(path.join('public/directory',file),'utf8'))){assert.ok(store.name&&store.address);for(const p of store.products)if(!index[p])missing.add(p);}}assert.deepEqual([...missing],[]);});
