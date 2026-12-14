// Exercises the real Next.js proxy and Laravel database using the local test SKU only.
import assert from 'node:assert/strict';
import fs from 'node:fs';
const origin=process.env.INTEGRATION_FRONTEND||'http://localhost:3100';
assert.ok(['localhost','127.0.0.1'].includes(new URL(origin).hostname),'Local test only');
const cookies=new Map(),checks=[];
async function request(endpoint,{method='GET',body,key,csrf=true,jar=cookies,source=origin}={}){
 const headers={Accept:'application/json',Cookie:[...jar].map(([k,v])=>k+'='+v).join('; ')};
 if(method!=='GET'){headers['Content-Type']='application/json';headers.Origin=source;if(csrf&&jar.has('XSRF-TOKEN'))headers['X-XSRF-TOKEN']=decodeURIComponent(jar.get('XSRF-TOKEN'));}
 if(key)headers['Idempotency-Key']=key;
 const r=await fetch(origin+'/api/cms/'+endpoint+'/',{method,headers,body:body===undefined?undefined:JSON.stringify(body),signal:AbortSignal.timeout(30000)});
 for(const cookie of r.headers.getSetCookie()){const [pair]=cookie.split(';'),i=pair.indexOf('=');jar.set(pair.slice(0,i),pair.slice(i+1));}
 const text=await r.text();let json;try{json=JSON.parse(text);}catch{json={message:text.slice(0,100)};}
 return {status:r.status,json};
}
const storefront=await request('storefront');assert.equal(storefront.status,200,JSON.stringify(storefront.json));const p=storefront.json.data.products.find(x=>x.sku==='TMP-INTEGRATION-TEST');assert.ok(p,'Run the isolated Laravel integration fixture first');checks.push('Published CMS product and article returned');
assert.equal((await request('cart',{method:'POST',body:{sku:p.sku,quantity:1},csrf:false})).status,419);checks.push('Missing CSRF rejected');
assert.equal((await request('csrf-cookie')).status,204);assert.ok(cookies.has('XSRF-TOKEN'));
assert.equal((await request('cart',{method:'POST',body:{sku:p.sku,quantity:1},source:'https://other.example'})).status,403);checks.push('Cross-origin mutation rejected');
let r=await request('cart',{method:'POST',body:{sku:p.sku,quantity:2}});assert.equal(r.status,200,JSON.stringify(r.json));assert.equal(r.json.data.find(x=>x.id===p.id).qty,2);checks.push('Session cart add and read');
assert.equal((await request('cart/items/'+p.id,{method:'PATCH',body:{qty:999}})).status,409);checks.push('Stock enforcement');
const body={items:[{sku:p.sku,quantity:2}],shipping_method:'delivery',payment_method:'COD',delivery_address:'Test integration address, Test ward, Test city',contact:{name:'Khách kiểm thử tích hợp',phone:'0912345678',email:'integration@example.invalid'},consent:true};
assert.equal((await request('checkout/preview',{method:'POST',body:{...body,payment_method:'BANK'}})).status,422);checks.push('Disabled payment rejected');
r=await request('checkout/preview',{method:'POST',body});assert.equal(r.status,200,JSON.stringify(r.json));const totals=r.json.data;assert.equal(totals.subtotal,p.price*2);assert.equal(totals.shipping,p.shippingFee*2);checks.push('Server-priced checkout preview');
const idempotency=crypto.randomUUID();const orderPayload={...body,preview_token:totals.token,selected_cart_item_ids:[p.id],total:1,price:1};
const order=await request('orders',{method:'POST',body:orderPayload,key:idempotency});assert.equal(order.status,201,JSON.stringify(order.json));assert.equal(order.json.data.total,totals.total);assert.equal(order.json.data.mock,false);checks.push('Real test order created; browser total ignored');
const repeat=await request('orders',{method:'POST',body:orderPayload,key:idempotency});assert.equal(repeat.status,201,JSON.stringify(repeat.json));assert.equal(repeat.json.data.id,order.json.data.id);checks.push('Duplicate submit returns same order');
const after=await request('storefront');assert.equal(after.json.data.products.find(x=>x.sku===p.sku).available,p.available-2);checks.push('Stock decremented once');
assert.equal((await request('orders/'+order.json.data.id)).status,200);assert.equal((await request('orders/'+order.json.data.id,{jar:new Map()})).status,404);checks.push('Order visible only to owning session');
assert.equal((await request('cart')).json.data.length,0);checks.push('Purchased cart lines removed');
const html=await fetch(origin+'/san-pham/san-pham-kiem-thu-cms/');assert.equal(html.status,200);assert.ok((await html.text()).includes('Sản phẩm kiểm thử tích hợp CMS'));checks.push('Dynamic CMS slug served without snapshot');
const report={passed:true,checks,orderId:order.json.data.id,checkedAt:new Date().toISOString()};fs.writeFileSync(new URL('../data/cms-integration-test.json',import.meta.url),JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
