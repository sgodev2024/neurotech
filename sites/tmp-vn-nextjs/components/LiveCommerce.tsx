'use client';
import {useEffect,useRef,useState,type FormEvent} from 'react';
import Link from 'next/link';
import NewsSection from './NewsSection';
import HomeSections from './HomeSections';
import ProductCatalogue from './ProductCatalogue';
import ProductDetail from './ProductDetail';
import CartPage from './cart/CartPage';
import CheckoutPage from './cart/CheckoutPage';
import {NewsListing,NewsDetail} from './news/NewsPages';
import parse,{Element,domToReact,type DOMNode,type HTMLReactParserOptions,attributesToProps} from 'html-react-parser';
import type {Product} from '../lib/content';
import type {CmsContent,CmsData} from '../lib/cms';
import {cmsRequest} from '../lib/cms-client';
import {checkoutPayload} from '../lib/cms-contract.mjs';
import {money,quantity,validPhone} from '../lib/cart.mjs';
type Line={id:number;qty:number;priceSeen:number;unit:string};
type Total={subtotal:number;shipping:number|null;total:number|null;token:string};
const normalize=(s:string)=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d').toLowerCase();
function SafeContent({html}:{html:string}){const options:HTMLReactParserOptions={replace(n){if(!(n instanceof Element))return;const tag=n.name;if(['script','style','iframe','object','embed','form','input','button','meta','link','svg','math','base','template'].includes(tag))return <></>;const attrs:Record<string,string>={};for(const [k,v] of Object.entries(n.attribs)){if(k.startsWith('on')||!['href','src','alt','title','width','height','colspan','rowspan'].includes(k))continue;if(['href','src'].includes(k)&&!(/^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(v)))continue;attrs[k]=v;}return <>{ReactElement(tag,attributesToProps(attrs),domToReact(n.children as DOMNode[],options))}</>;}};return <div className="cms-rich-content">{parse(html,options)}</div>;}
import {createElement} from 'react';
function ReactElement(tag:string,attrs:any,children:any){return ['img','br','hr','wbr','source'].includes(tag)?createElement(tag,attrs):createElement(tag,attrs,children);}
function Cards({products}:{products:Product[]}){return <div className="clone-product-grid">{products.map(p=><article className="clone-product-card" key={p.sku}><Link href={p.path}>{p.images[0]&&<img src={p.images[0]} alt={p.name}/>}<h2>{p.name}</h2></Link><p>{p.price?money(p.price):'Liên hệ tư vấn'}</p><small>{p.sellMode==='DEMO'?'Sản phẩm tham khảo':p.unit}</small><Link href={p.path} className="clone-button">Xem chi tiết</Link></article>)}</div>;}
export default function LiveCommerce({route,cms,onCartChange,homeHero}:{route:string;cms:CmsData;homeHero?:string;onCartChange:(n:number)=>void}){
 const [error,setError]=useState(''),[busy,setBusy]=useState(false),[qty,setQty]=useState(1),[keyword,setKeyword]=useState(''),[sort,setSort]=useState(''),[page,setPage]=useState(1),[notice,setNotice]=useState('');
 useEffect(()=>{setKeyword(new URLSearchParams(location.search).get('keyword')||'');},[]);
 const product=cms.products.find(p=>p.path===route);const article=cms.content.find(c=>c.slug===route.slice(1)||c.slug===route.split('/').pop());
 async function add(){if(!product?.sku)return;setBusy(true);setError('');try{const r=await cmsRequest<{data:Line[]}>('cart',{method:'POST',body:{sku:product.sku,quantity:qty}});onCartChange(r.data.reduce((s,l)=>s+l.qty,0));setNotice('Đã thêm sản phẩm vào giỏ hàng.');}catch(e){setError(e.message);}finally{setBusy(false);}}
 if(cms.error)return <main className="clone-workflow"><h1>Không kết nối được CMS</h1><p role="alert">{cms.error}</p><p>Không sử dụng giá hay sản phẩm mẫu khi CMS chưa phản hồi.</p><button className="clone-button" onClick={()=>location.reload()}>Thử lại</button></main>;
 if(route==='/gio-hang'||route==='/thanh-toan')return <LiveCart paymentMethods={cms.paymentMethods||[]} products={cms.products} checkout={route==='/thanh-toan'} onCartChange={onCartChange}/>;
 if(route==='/dat-hang-thanh-cong')return <OrderResult/>;
 if(product)return <ProductDetail product={product} products={cms.products} onCartChange={onCartChange}/>;
 if(article?.type==='article'&&route.startsWith('/tin-tuc/'))return <NewsDetail article={article} articles={cms.content.filter(c=>c.type==='article')}/>;
 if(article&&route!=='/'&&route!=='/tin-tuc')return <main className="clone-workflow"><p className="clone-breadcrumb"><Link href="/">Trang chủ</Link> / {article.title}</p><h1>{article.title}</h1>{article.image&&/^(https?:\/\/|\/assets\/)/.test(article.image)&&<img src={article.image} alt={article.title}/>}<SafeContent html={article.bodyHtml||article.body||''}/></main>;
 if(route==='/tin-tuc'||route.startsWith('/tin-tuc/'))return <NewsListing articles={cms.content.filter(c=>c.type==='article')}/>;
 if(route==='/')return <main><HomeSections section="hero"/><div className="container cms-home"><NewsSection articles={cms.content.filter(c=>c.type==='article')}/><HomeSections section="videos"/><section><h2 className="title-global-v2">Sản phẩm nổi bật</h2><Cards products={cms.products.slice(0,8)}/><p className="cms-home-more"><Link className="clone-button secondary" href="/san-pham">Xem tất cả sản phẩm</Link></p></section><HomeSections section="banners"/><HomeSections section="brands"/></div></main>;
 if(!['/','/san-pham','/tim-kiem'].includes(route)&&!route.startsWith('/danh-muc/'))return <main className="clone-workflow"><h1>Nội dung chưa được xuất bản</h1><p>Trang này chưa có nội dung tương ứng trong CMS.</p><Link href="/">Về trang chủ</Link></main>;
 return <ProductCatalogue cms={cms} route={route} onCartChange={onCartChange}/>;
}
function LiveCart({products,checkout,onCartChange,paymentMethods}:{products:Product[];checkout:boolean;onCartChange:(n:number)=>void;paymentMethods:string[]}){
 const [lines,setLines]=useState<Line[]>([]),[loading,setLoading]=useState(true),[busy,setBusy]=useState(false),[error,setError]=useState(''),[preview,setPreview]=useState<Total|null>(null),[payment,setPayment]=useState(paymentMethods[0]||'');const key=useRef('');
 function apply(rows:Line[]){setLines(rows);onCartChange(rows.reduce((n,x)=>n+x.qty,0));}
 useEffect(()=>{cmsRequest('cart').then(r=>apply(r.data)).catch(e=>setError(e.message)).finally(()=>setLoading(false));},[]);
 // Cart IDs are database IDs; hydrate by SKU from a deliberately exposed public product ID.
 const enriched=lines.map(l=>({...l,product:products.find(p=>(p as any).backendId===l.id)}));
 async function update(id:number,qty?:number){setBusy(true);setError('');setPreview(null);key.current='';try{const r=await cmsRequest('cart/items/'+id,{method:qty===undefined?'DELETE':'PATCH',body:qty===undefined?{}:{qty}});apply(r.data);}catch(e){setError(e.message);}finally{setBusy(false);}}
 async function submit(e:FormEvent<HTMLFormElement>){e.preventDefault();if(busy)return;setError('');const f=Object.fromEntries(new FormData(e.currentTarget));if(!validPhone(String(f.phone||''))){setError('Số điện thoại không hợp lệ.');return;}if(enriched.some(l=>!l.product?.sku)){setError('Giỏ hàng có sản phẩm không còn được xuất bản. Vui lòng xóa sản phẩm đó.');return;}const payload=checkoutPayload(enriched.map(l=>({sku:l.product!.sku,qty:l.qty})),f,payment);setBusy(true);try{if(!preview){const r=await cmsRequest('checkout/preview',{method:'POST',body:payload});setPreview(r.data);key.current=crypto.randomUUID();}else{if(!key.current)key.current=crypto.randomUUID();const r=await cmsRequest('orders',{method:'POST',key:key.current,body:{...payload,preview_token:preview.token,selected_cart_item_ids:lines.map(l=>l.id)}});onCartChange(0);location.assign('/dat-hang-thanh-cong/?order='+encodeURIComponent(r.data.id));}}catch(e){setError(e.message);if([409,419].includes(e.status))setPreview(null);}finally{setBusy(false);}}
 const subtotal=enriched.reduce((n,l)=>n+(l.product?.price??l.priceSeen)*l.qty,0);
 if(!checkout)return <CartPage rows={enriched} loading={loading} busy={busy} error={error} onUpdate={update}/>;
 return <CheckoutPage rows={enriched} loading={loading} busy={busy} error={error} preview={preview} payment={payment} paymentMethods={paymentMethods} onPayment={setPayment} onChange={()=>{setPreview(null);key.current='';}} onSubmit={submit}/>;
}
function OrderResult(){const [order,setOrder]=useState<any>(null),[error,setError]=useState('');useEffect(()=>{const id=new URLSearchParams(location.search).get('order');if(!id){setError('Chưa có mã đơn hàng.');return;}cmsRequest('orders/'+encodeURIComponent(id)).then(r=>setOrder(r.data)).catch(e=>setError(e.message));},[]);return <main className="clone-workflow"><h1>{order?'Đã tiếp nhận đơn hàng':'Thông tin đơn hàng'}</h1>{error&&<p role="alert">{error}</p>}{order&&<><p>Mã đơn: <b>{order.id}</b></p><p>Trạng thái: {order.status}</p><p>Tổng tiền: {order.total===null?'Chờ xác nhận phí giao hàng':money(order.total)}</p><p>Thanh toán: {order.payment==='paid'?'Đã thanh toán':'Chưa thanh toán'}</p>{order.bankTransfer&&<section><h2>Thông tin chuyển khoản</h2>{order.bankTransfer.accounts.map((a:any,i:number)=><p key={i}>{a.bankName} · {a.accountNumber} · {a.accountName}</p>)}<p>Nội dung: {order.bankTransfer.reference}</p></section>}</>}<Link href="/san-pham" className="clone-button">Tiếp tục mua hàng</Link></main>;}
