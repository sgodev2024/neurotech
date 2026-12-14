import fs from 'node:fs';
import assert from 'node:assert/strict';
const root=new URL('../',import.meta.url),base='http://localhost:8088',front='http://localhost:3118';
const credentials=JSON.parse(fs.readFileSync(new URL('local-runtime/docker-admin.json',root),'utf8'));
const jar=new Map();const checks=[];
async function request(path,options={}){
 const headers=new Headers(options.headers||{});headers.set('Cookie',[...jar].map(([k,v])=>k+'='+v).join('; '));
 const r=await fetch(new URL(path,base),{...options,headers,redirect:'manual',signal:AbortSignal.timeout(30000)});
 for(const c of r.headers.getSetCookie()){const p=c.split(';')[0],i=p.indexOf('=');jar.set(p.slice(0,i),p.slice(i+1));}
 return r;
}
let r=await request('/admin/login');assert.equal(r.status,200);let html=await r.text();let token=html.match(/name="_token"[^>]*value="([^"]+)"/)?.[1];assert.ok(token,'Login CSRF token');
r=await request('/admin/login',{method:'POST',body:new URLSearchParams({_token:token,email:credentials.email,password:credentials.password})});assert.equal(r.status,302);assert.ok(!r.headers.get('location')?.endsWith('/admin/login'));checks.push('CMS admin login with regenerated session');
for(const path of ['/admin/product','/admin/category','/admin/news','/admin/order','/admin/config']){r=await request(path);assert.equal(r.status,200,path);html=await r.text();assert.ok(!html.includes('Server Error'),path);token=html.match(/name="csrf-token" content="([^"]+)"/)?.[1]||token;checks.push('CMS page '+path);}
const asset=html.match(/(?:src|href)="(http:\/\/localhost:8088\/build\/assets\/[^\"]+)"/)?.[1];assert.ok(asset,'Vite build asset referenced');assert.equal((await fetch(asset)).status,200);checks.push('CMS compiled Vite assets served');
const store=await (await fetch(base+'/api/v1/storefront')).json();const p=store.data.products.find(p=>p.sku==='TMP-INTEGRATION-TEST');assert.ok(p);
const publication=async published=>{const r=await request('/admin/product/'+p.id+'/publication',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify({published})});assert.equal(r.status,200,await r.text());};
try{await publication(false);const r=await fetch(front+'/san-pham/'+p.slug+'/');assert.equal(r.status,404);checks.push('Unpublished product removed from frontend immediately');}finally{await publication(true);}
assert.equal((await fetch(front+'/san-pham/'+p.slug+'/')).status,200);checks.push('Republished product restored without frontend rebuild');
const form=new FormData();form.set('_token',token);form.set('CKEditorFuncNum','1');form.set('upload',new Blob([Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=','base64')],{type:'image/png'}),'docker-local-test.png');
r=await request('/upload',{method:'POST',body:form});assert.equal(r.status,200);const uploaded=(await r.text()).match(/(?:http:\/\/localhost:8088)?\/storage\/images\/[^'"\s]+/)?.[0];assert.ok(uploaded);assert.equal((await fetch(new URL(uploaded,base))).status,200);checks.push('Authenticated image upload and persistent storage URL');
const report={passed:true,checks,checkedAt:new Date().toISOString()};fs.writeFileSync(new URL('docker/admin-smoke-report.json',root),JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
