'use client';
import {useEffect,useState,type FormEvent,type ReactNode} from 'react';
import parse,{Element,domToReact,type DOMNode,type HTMLReactParserOptions} from 'html-react-parser';
import Link from 'next/link';
import type {PageData,Product,Variant} from '../lib/content';
import {money,quantity,addItem,totals,validPhone} from '../lib/cart.mjs';
import Pharmacies from './Pharmacies';
import Quality from './Quality';
import LiveCommerce from './LiveCommerce';
import HomeVideos from './HomeVideos';
import HomeCarousels from './HomeCarousels';
import BrandFooter from './BrandFooter';
import NewsSection from './NewsSection';
import {SourceNews,SourceProducts} from './SourceHomeSlots';
import type {CmsData} from '../lib/cms';
import {cmsRequest} from '../lib/cms-client';

type CartItem={id:string;path:string;name:string;image:string;variant:string;price:number;qty:number};
type Route={path:string;title:string};
const CATEGORIES=[['Tiêu hóa','tieu-hoa'],['Tiết niệu','tiet-nieu'],['Xương khớp','xuong-khop'],['Tuần hoàn','mau-tuan-hoan'],['Hô hấp','ho-hap-xoang'],['Bồi bổ cơ thể','vitamin-khoang-chat'],['Trà','tra-thao-duoc'],['Tóc','cham-soc-toc-da-dau'],['Khác','san-pham-khac']];
const nav=[['Trang chủ','/'],['Giới thiệu','/gioi-thieu'],['Sản phẩm','/san-pham'],['Tin tức','/tin-tuc'],['Đảm bảo chất lượng','/dam-bao-chat-luong'],['Tích điểm','/tich-diem'],['Hệ thống phân phối','/nha-thuoc'],['Liên hệ','/lien-he']];
const about=[['Về chúng tôi','/gioi-thieu-chung'],['Lĩnh vực hoạt động','/linh-vuc-hoat-dong'],['Thành tựu đạt được','/thanh-tuu-dat-duoc']];

function Header({page,count,logo,categories}:{page:PageData;count:number;logo:string;categories?:{name:string;slug:string}[]}){
 const [open,setOpen]=useState(false),[search,setSearch]=useState('');
 return <header className="clone-header"><div className="clone-top"><div className="clone-top-inner"><span>NEUROTECH CARE</span><span>JAPAN PREMIUM FOR A BETTER LIFE</span></div></div><div className="clone-nav"><Link href="/" aria-label="Neurotech Care"><img src={logo} alt="Neurotech Care — Japan premium for a better life" width="192" height="52"/></Link><button className="clone-mobile-toggle" aria-label="Mở menu" aria-expanded={open} onClick={()=>setOpen(!open)}>☰</button><nav className={open?'is-open':''} aria-label="Điều hướng chính">{nav.map(([name,url])=><div className="clone-nav-item" key={url}><a className={page.path===url||url!=='/'&&page.path.startsWith(url)?'active':''} href={url}>{name}{['/san-pham','/gioi-thieu'].includes(url)&&<span className="clone-chevron">⌄</span>}</a>{url==='/san-pham'&&<div className="clone-dropdown">{(categories?.map(c=>[c.name,c.slug])||CATEGORIES).map(([label,slug])=><Link key={slug} href={'/danh-muc/'+slug}>{label}</Link>)}</div>}{url==='/gioi-thieu'&&<div className="clone-dropdown">{about.map(([label,path])=><Link key={path} href={path}>{label}</Link>)}</div>}</div>)}<form className="clone-mobile-search" action="/tim-kiem"><input aria-label="Tìm sản phẩm" name="keyword" placeholder="Tìm sản phẩm ..." value={search} onChange={e=>setSearch(e.target.value)}/><button type="submit">Tìm</button></form></nav></div></header>;
}

function ProductCards({products}:{products:Product[]}){
 return <div className="clone-product-grid">{products.map(p=><article className="clone-product-card" key={p.path}><Link href={p.path}><img src={p.images?.[0]} alt={p.name} loading="lazy"/><h2>{p.name}</h2></Link><p>{money(p.variants?.[0]?.price||p.price)}</p><small>{p.variants?.[0]?.name||'Xem quy cách sản phẩm'}</small><Link className="clone-button" href={p.path}>Xem ngay</Link></article>)}</div>;
}

function Catalog({products,title,category}:{products:Product[];title:string;category?:string}){
 const [keyword,setKeyword]=useState(''),[sort,setSort]=useState('default'),[current,setCurrent]=useState(1);
 useEffect(()=>{setKeyword(new URLSearchParams(location.search).get('keyword')||'');},[]);
 const norm=(s:string)=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').toLowerCase();
 let result=products.filter(p=>norm(p.name).includes(norm(keyword)));
 if(category)result=result.filter(p=>JSON.stringify(p.structured).includes('/danh-muc/'+category));
 result=[...result].sort((a,b)=>sort==='asc'?(a.variants?.[0]?.price||a.price)-(b.variants?.[0]?.price||b.price):sort==='desc'?(b.variants?.[0]?.price||b.price)-(a.variants?.[0]?.price||a.price):sort==='name'?a.name.localeCompare(b.name,'vi'):0);
 const pages=Math.ceil(result.length/12);
 return <main className="clone-workflow clone-catalog"><p className="clone-breadcrumb"><Link href="/">Trang chủ</Link> / {title}</p><h1>{title}</h1><div className="clone-catalog-layout"><aside><h3>Danh mục sản phẩm</h3><Link href="/san-pham">Tất cả sản phẩm</Link>{CATEGORIES.map(([name,slug])=><Link className={slug===category?'active':''} href={'/danh-muc/'+slug} key={slug}>{name}</Link>)}</aside><section><div className="clone-filters"><input aria-label="Tìm sản phẩm" placeholder="Tìm sản phẩm ..." value={keyword} onChange={e=>{setKeyword(e.target.value);setCurrent(1);}}/><select aria-label="Sắp xếp sản phẩm" value={sort} onChange={e=>setSort(e.target.value)}><option value="default">Sắp xếp mặc định</option><option value="asc">Giá: thấp đến cao</option><option value="desc">Giá: cao đến thấp</option><option value="name">Tên sản phẩm A–Z</option></select></div><p>Tìm thấy {result.length} sản phẩm</p>{result.length?<ProductCards products={result.slice((current-1)*12,current*12)}/>:<div className="clone-empty">Không tìm thấy sản phẩm phù hợp. Hãy thử tên khác.</div>}<div className="clone-pagination">{Array.from({length:pages},(_,n)=><button className={current===n+1?'active':''} onClick={()=>{setCurrent(n+1);window.scrollTo({top:100,behavior:'smooth'});}} key={n}>{n+1}</button>)}</div></section></div></main>;
}

function Cart({cart,setCart,checkout}:{cart:CartItem[];setCart:(c:CartItem[])=>void;checkout:boolean}){
 const [error,setError]=useState(''),[payment,setPayment]=useState('cod');
 const sum=totals(cart);
 function submit(e:FormEvent<HTMLFormElement>){e.preventDefault();const f=new FormData(e.currentTarget);if(!validPhone(String(f.get('phone')))){setError('Vui lòng nhập số điện thoại Việt Nam hợp lệ.');return;}if(!cart.length){setError('Giỏ hàng đang trống.');return;}const order={id:'TM-'+Date.now().toString(36).toUpperCase(),items:cart,totals:sum,payment,createdAt:new Date().toISOString()};sessionStorage.setItem('tm-last-order',JSON.stringify(order));setCart([]);location.assign('/dat-hang-thanh-cong/');}
 return <main className="clone-workflow"><p className="clone-breadcrumb"><Link href="/">Trang chủ</Link> / <Link href="/gio-hang">Giỏ hàng</Link>{checkout?' / Thanh toán':''}</p><h1>{checkout?'Thông tin thanh toán':'Giỏ hàng của bạn'}</h1>{!cart.length?<div className="clone-empty"><span className="clone-cart-icon">🛒</span><h2>Giỏ hàng đang trống</h2><p>Khám phá sản phẩm chăm sóc sức khỏe của Thái Minh.</p><Link href="/san-pham" className="clone-button">Tiếp tục mua hàng</Link></div>:<div className="clone-checkout-grid"><div>{cart.map(item=><article key={item.id} className="clone-cart-row"><Link href={item.path}><img src={item.image} alt={item.name}/></Link><div><Link href={item.path}><h3>{item.name}</h3></Link><p>{item.variant}</p><strong>{money(item.price)}</strong><div className="clone-qty"><button aria-label={'Giảm số lượng '+item.name} onClick={()=>setCart(cart.map(x=>x.id===item.id?{...x,qty:quantity(x.qty-1)}:x))}>−</button><input aria-label={'Số lượng '+item.name} type="number" min="1" max="99" value={item.qty} onChange={e=>setCart(cart.map(x=>x.id===item.id?{...x,qty:quantity(e.target.value)}:x))}/><button aria-label={'Tăng số lượng '+item.name} onClick={()=>setCart(cart.map(x=>x.id===item.id?{...x,qty:quantity(x.qty+1)}:x))}>+</button></div></div><div><b>{money(item.price*item.qty)}</b><button className="clone-remove" onClick={()=>setCart(cart.filter(x=>x.id!==item.id))}>Xóa sản phẩm</button></div></article>)}{checkout?<form className="clone-checkout-form" onSubmit={submit}><h2>Thông tin nhận hàng</h2><div className="clone-field-grid"><label>Họ và tên *<input name="name" autoComplete="name" required minLength={2}/></label><label>Số điện thoại *<input name="phone" autoComplete="tel" type="tel" required/></label></div><label>Email<input name="email" type="email" autoComplete="email"/></label><label>Địa chỉ nhận hàng *<input name="address" autoComplete="street-address" required minLength={8}/></label><div className="clone-field-grid"><label>Tỉnh / Thành phố *<input name="province" autoComplete="address-level1" required/></label><label>Phường / Xã *<input name="ward" autoComplete="address-level2" required/></label></div><label>Ghi chú đơn hàng<textarea name="note" rows={3}/></label><h2>Phương thức thanh toán</h2><label className="clone-radio"><input type="radio" name="payment" checked={payment==='cod'} onChange={()=>setPayment('cod')}/> Thanh toán khi nhận hàng (COD)</label><label className="clone-radio"><input type="radio" name="payment" checked={payment==='bank'} onChange={()=>setPayment('bank')}/> Chuyển khoản ngân hàng</label>{payment==='bank'&&<p>Thông tin chuyển khoản sẽ được xác nhận khi kết nối dịch vụ thanh toán.</p>}<p className="clone-demo-note">Đơn hàng thử nghiệm chỉ lưu trong phiên trình duyệt này.</p><label className="clone-radio"><input type="checkbox" required/> Tôi đồng ý với <Link href="/chinh-sach-thanh-toan">chính sách mua hàng và thanh toán</Link>.</label>{error&&<p role="alert" className="clone-error">{error}</p>}<button className="clone-button" type="submit">Đặt hàng thử nghiệm</button></form>:<Link href="/san-pham">Tiếp tục mua hàng</Link>}</div><aside className="clone-order-summary"><h2>Thông tin đơn hàng</h2><p>Tạm tính <b>{money(sum.subtotal)}</b></p><p>Phí vận chuyển <b>{sum.shipping?money(sum.shipping):'Miễn phí'}</b></p><hr/><p className="clone-total">Tổng cộng <b>{money(sum.total)}</b></p><small>Miễn phí vận chuyển cho đơn hàng từ 500.000đ.</small>{!checkout&&<Link href="/thanh-toan" className="clone-button">Tiến hành thanh toán</Link>}</aside></div>}</main>;
}

function Success(){const [order,setOrder]=useState<{id:string;totals:{total:number}}|null>(null);useEffect(()=>{try{setOrder(JSON.parse(sessionStorage.getItem('tm-last-order')||'null'));}catch{}},[]);return <main className="clone-workflow clone-empty"><div className="clone-success-icon">✓</div><h1>{order?'Đã ghi nhận đơn hàng thử nghiệm':'Thông tin đơn hàng'}</h1>{order?<><p>Mã đơn hàng: <strong>{order.id}</strong></p><p>Tổng thanh toán: <b>{money(order.totals.total)}</b></p><p>Đây là luồng thử nghiệm. Đơn hàng chưa được gửi tới Thái Minh.</p></>:<p>Chưa có đơn hàng trong phiên này.</p>}<Link href="/san-pham" className="clone-button">Tiếp tục mua hàng</Link></main>;}

export default function Website({page,products,routes,cms}:{page:PageData;products:Product[];routes:Route[];cms?:CmsData}){
 const [liveCount,setLiveCount]=useState(0);
 useEffect(()=>{if(cms?.enabled)cmsRequest('cart').then(r=>setLiveCount(r.data.reduce((n,x)=>n+x.qty,0))).catch(()=>{});},[cms?.enabled]);
 const [cart,setCartState]=useState<CartItem[]>([]),[ready,setReady]=useState(false),[qty,setQty]=useState(1),[variant,setVariant]=useState<Variant|undefined>(page.product?.variants?.[0]),[toast,setToast]=useState(''),[modal,setModal]=useState<{title:string;images?:string[];video?:string}|null>(null);
 const logo='/brand/logo-480.png';
 const setCart=(c:CartItem[])=>{setCartState(c);localStorage.setItem('tm-cart-v1',JSON.stringify(c));};
 useEffect(()=>{try{const c=JSON.parse(localStorage.getItem('tm-cart-v1')||'[]');if(Array.isArray(c))setCartState(c.filter(x=>typeof x.name==='string'&&x.price>=0&&x.qty>0));}catch{}setReady(true);},[]);
 useEffect(()=>{if(!toast)return;const id=setTimeout(()=>setToast(''),5000);return()=>clearTimeout(id);},[toast]);
 useEffect(()=>{if(!modal)return;const close=(e:KeyboardEvent)=>{if(e.key==='Escape')setModal(null);};document.addEventListener('keydown',close);const previous=document.body.style.overflow;document.body.style.overflow='hidden';return()=>{document.removeEventListener('keydown',close);document.body.style.overflow=previous;};},[modal]);
 const add=()=>{const p=page.product;if(!p)return;const price=variant?.price||p.price;if(!price){setToast('Sản phẩm này cần liên hệ tư vấn giá.');return;}setCart(addItem(cart,{id:p.path+'#'+(variant?.id||'default'),path:p.path,name:p.name,image:p.images[0],variant:variant?.name||'Quy cách tiêu chuẩn',price,qty}));setToast('Đã thêm sản phẩm vào giỏ hàng.');};
 const options:HTMLReactParserOptions={replace(node){if(!(node instanceof Element))return;const a=node.attribs,c=(a.class||'').split(' ');
  if(page.path!=='/'&&c.includes('header-v2'))return <Header page={page} logo={logo} categories={cms?.enabled?cms.categories:undefined} count={cms?.enabled?liveCount:cart.reduce((n,x)=>n+x.qty,0)}/>;
  if(['script','noscript'].includes(node.name))return <></>;
  if(c.includes('section-videos-v2'))return <HomeVideos/>;
  if(c.includes('home-banners-v2'))return <HomeCarousels kind="categories"/>;
  if(c.includes('section-home-brands-v2'))return <HomeCarousels kind="brands"/>;
  if(page.path==='/'&&c.includes('news-v2')&&cms)return <NewsSection articles={cms.content.filter(x=>x.type==='article')}/>;
  if(page.path==='/'&&c.includes('featured-products'))return <SourceProducts products={cms?.products||products}/>;
  if(node.name==='footer'||c.includes('footer-v2'))return <BrandFooter/>;
  if(c.includes('footer-v2__more'))return <></>;

  if(c.includes('product-where-to-buy__finder'))return <Pharmacies compact products={products} product={page.product?.path}/>;
  if(a.id==='phieu-kiem-nghiem')return <Quality show={(title,images)=>setModal({title,images})}/>;
  if(node.name==='main'){
   if(cms?.enabled&&page.path!=='/'&&!['/nha-thuoc','/dam-bao-chat-luong','/tich-diem','/tat-ca-trang'].includes(page.path))return <LiveCommerce  route={page.path} cms={cms} onCartChange={setLiveCount}/>;
   if(page.path==='/nha-thuoc')return <Pharmacies products={products}/>;
   if(page.path==='/gio-hang'||page.path==='/thanh-toan')return ready?<Cart cart={cart} setCart={setCart} checkout={page.path==='/thanh-toan'}/>:<main className="clone-workflow">Đang tải giỏ hàng…</main>;
   if(page.path==='/dat-hang-thanh-cong')return <Success/>;
   if(page.path==='/san-pham'||page.path==='/tim-kiem'||page.path.startsWith('/danh-muc/')){const cat=page.path.split('/')[2];return <Catalog products={products} title={cat?CATEGORIES.find(x=>x[1]===cat)?.[0]||'Sản phẩm':page.path==='/tim-kiem'?'Tìm kiếm sản phẩm':'Sản phẩm'} category={cat}/>;}
   if(page.path==='/tat-ca-trang')return <main className="clone-workflow"><h1>Tất cả trang</h1><p>{routes.length} trang đã chuyển sang Next.js</p><ul>{routes.map(r=><li key={r.path}><Link href={r.path}>{r.title}</Link></li>)}</ul></main>;
  }
  if(c.includes('form-add-to-cart'))return <div className="clone-purchase"><label>Chọn số lượng</label><div className="clone-qty"><button aria-label="Giảm số lượng" onClick={()=>setQty(quantity(qty-1))}>−</button><input aria-label="Số lượng sản phẩm" type="number" min="1" max="99" value={qty} onChange={e=>setQty(quantity(e.target.value))}/><button aria-label="Tăng số lượng" onClick={()=>setQty(quantity(qty+1))}>+</button></div><div className="clone-purchase-actions"><button className="clone-button" onClick={add}>Thêm vào giỏ hàng</button><a className="clone-button secondary" href="#mua-o-dau">Tìm nhà thuốc</a></div></div>;
  if(c.includes('variant-item')){const v=page.product?.variants?.find(x=>x.id===a['data-value']);if(v)return <button className={'variant-item '+(variant?.id===v.id?'active':'')} onClick={()=>setVariant(v)} type="button">{v.name}</button>;}
  if(c.includes('product-detail__detail--right__price')&&variant)return <p className={a.class}>{money(variant.price)} <span>({variant.name})</span></p>;
  if(c.includes('tmp-popup')||c.includes('overlay-body')||a.id==='pkn-viewer')return <></>;
  if(cms?.enabled&&node.name==='a'&&a.href?.startsWith('/danh-muc/')&&!cms.categories.some(c=>a.href.replace(/\/$/,'')==='/danh-muc/'+c.slug))return <Link href="/san-pham">{domToReact(node.children as DOMNode[],options)}</Link>;
  if(node.name==='a'&&a.href?.startsWith('/')&&!a.href.startsWith('//')&&!a.href.startsWith('/assets/'))return <Link {...safeAttributes(a)} href={a.href}>{domToReact(node.children as DOMNode[],options)}</Link>;
 }};

 function onClick(e:React.MouseEvent<HTMLDivElement>){const t=e.target as HTMLElement;
  if(t.closest('.header-v2-mb__actions--item--bar'))document.querySelector('.header-v2-mb-menu')?.classList.toggle('source-menu-open');
  const submenu=t.closest('.has-sub-menu__icon');if(submenu)submenu.parentElement?.classList.toggle('source-submenu-open');
  if(t.closest('.header-v2-mb__actions--item--search'))document.querySelector('.header-v2-mb')?.classList.toggle('source-search-open');
  const tab=t.closest<HTMLElement>('[data-target]');if(tab&&tab.dataset.target?.startsWith('#')){const target=document.querySelector(tab.dataset.target);if(target){tab.parentElement?.querySelectorAll('.active').forEach(x=>x.classList.remove('active'));tab.classList.add('active');target.parentElement?.querySelectorAll(':scope > .active').forEach(x=>x.classList.remove('active'));target.classList.add('active');}}
  const tablink=t.closest<HTMLElement>('[data-tab-title]');if(tablink){const id=tablink.dataset.tabTitle;document.querySelectorAll('.tablinks').forEach(x=>x.classList.toggle('active',x===tablink));document.querySelectorAll<HTMLElement>('.tabcontent').forEach(x=>{const active=x.id===id||x.dataset.tabContent===id;x.classList.toggle('active',active);x.style.display=active?'block':'none';});}
  const pub=t.closest<HTMLElement>('[data-images]');if(pub){try{setModal({title:pub.dataset.product||'Tài liệu sản phẩm',images:JSON.parse(pub.dataset.images||'[]')});}catch{}}
  const batch=t.closest<HTMLAnchorElement>('a.pkn-card');if(batch){e.preventDefault();setModal({title:(batch.dataset.product||'Phiếu kiểm nghiệm')+' · Lô '+batch.dataset.batchNumber,images:[batch.href]});}
  const gallery=t.closest<HTMLElement>('.slider-single img,.gallery-global img');if(gallery){setModal({title:page.product?.name||'Hình ảnh',images:page.product?.images?.length?page.product.images:[(gallery as HTMLImageElement).src]});}
  const more=t.closest<HTMLElement>('[class*="view-more"], [class*="read-more"],.show-more,.btn-show-more,#info_more');if(more&&!more.closest('a')){const box=more.parentElement;if(box){box.classList.toggle('clone-expanded');more.setAttribute('aria-expanded',String(box.classList.contains('clone-expanded')));const text=more.querySelector('span');if(text)text.textContent=box.classList.contains('clone-expanded')?'Thu gọn':'Xem thêm';}}
  const rating=t.closest<HTMLElement>('.btn-filter-rating');if(rating){document.querySelectorAll('.btn-filter-rating').forEach(x=>x.classList.toggle('active',x===rating));setToast('Đang xem đánh giá '+(rating.dataset.rating==='all'?'tất cả số sao':rating.dataset.rating+' sao')+'. Dữ liệu đánh giá trực tiếp cần kết nối API.');}
  const arrow=t.closest<HTMLElement>('.arrow-slider');if(arrow){const right=arrow.className.includes('right');const track=arrow.parentElement?.querySelector<HTMLElement>('.slider-single,.slider,.news-v2__list-another,[class*="__list"]');track?.scrollBy({left:(right?1:-1)*track.clientWidth*.8,behavior:'smooth'});}
  const video=t.closest<HTMLElement>('[data-iframe],.video-facade,[data-video-url],[data-video-id],.video-play,.play-video');if(video){const url=video.dataset.iframe||video.dataset.src||video.dataset.videoUrl||video.dataset.videoId;setModal({title:video.dataset.title||'Video Dược phẩm Thái Minh',video:url||'https://www.youtube.com/@duocphamthaiminhofficial269'});}
 }
 function onSubmit(e:FormEvent<HTMLDivElement>){const f=e.target as HTMLFormElement;if(!f.matches('form[data-local-form]'))return;e.preventDefault();const values=new FormData(f);if(values.has('keyword')){location.assign('/tim-kiem/?keyword='+encodeURIComponent(String(values.get('keyword'))));return;}
  if(f.classList.contains('td-form-tich-ma')){const code=String(values.get('code')||'').trim(),phone=String(values.get('phone_number')||'');if(code.length<5||!validPhone(phone)){setToast('Vui lòng nhập mã cào và số điện thoại hợp lệ.');return;}setToast('Thông tin hợp lệ. Cần kết nối API tích điểm Thái Minh để kiểm tra mã và cộng điểm.');return;}
  if(f.classList.contains('pkn-find__form')){const q=String(values.get('q')||'').trim().toLowerCase();if(!q){setToast('Vui lòng nhập số lô hoặc mã mẫu.');return;}let hits=0;document.querySelectorAll<HTMLDetailsElement>('.pkn-row').forEach(row=>{const match=row.textContent?.toLowerCase().includes(q)||false;row.hidden=!match;if(match){hits++;row.open=true;}});setToast(hits?'Đã tìm thấy '+hits+' sản phẩm có mã phù hợp.':'Không tìm thấy số lô trong dữ liệu đã đồng bộ.');return;}
  if(page.path==='/nha-thuoc'){setToast('Dữ liệu tồn kho nhà thuốc cần kết nối API phân phối. Vui lòng liên hệ 1800 1032 để được hỗ trợ.');return;}
  setToast('Đã kiểm tra biểu mẫu. Chức năng này cần kết nối dịch vụ xử lý.');
 }
 return <><div className={page.path==='/'?'clone-site source-home':'clone-site'} onClick={onClick} onSubmit={onSubmit}>{parse(page.html,options)}</div>{toast&&<div className="clone-toast" role="status"><span>{toast}</span>{toast.startsWith('Đã thêm')&&<Link href="/gio-hang">Xem giỏ hàng</Link>}<button aria-label="Đóng thông báo" onClick={()=>setToast('')}>×</button></div>}{modal&&<div className="clone-modal-backdrop" onClick={()=>setModal(null)}><section className="clone-modal" role="dialog" aria-modal="true" aria-label={modal.title} onClick={e=>e.stopPropagation()}><button className="clone-modal-close" aria-label="Đóng" autoFocus onClick={()=>setModal(null)}>×</button><h2>{modal.title}</h2>{modal.images?.map(src=><img key={src} src={src} alt={modal.title}/>)}{modal.video&&(modal.video.startsWith('https://www.youtube.com/embed/')?<iframe className="clone-video" src={modal.video+'?autoplay=1'} title={modal.title} allow="autoplay; encrypted-media; picture-in-picture" allowFullScreen/>:<a className="clone-button" href={modal.video} target="_blank" rel="noreferrer">Xem video trên YouTube</a>)}</section></div>}<footer className="clone-credit"><Link href="/tat-ca-trang">Danh sách trang</Link><span>Neurotech Care</span></footer></>;
}
function safeAttributes(a:Record<string,string>):Record<string,string>{const out:Record<string,string>={};for(const [key,value] of Object.entries(a)){if(key==='class')out.className=value;else if(['id','title','target','rel','role','tabIndex'].includes(key)||key.startsWith('aria-')||key.startsWith('data-'))out[key]=value;}return out;}
