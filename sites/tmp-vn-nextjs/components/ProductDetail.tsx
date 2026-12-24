'use client';
import {useEffect,useState} from 'react';
import Link from 'next/link';
import type {Product} from '../lib/content';
import {money} from '../lib/cart.mjs';
import {cmsRequest} from '../lib/cms-client';
import ProductInformation from './product/ProductInformation';
import styles from './ProductDetail.module.css';

export default function ProductDetail({product,products,onCartChange}:{product:Product;products:Product[];onCartChange:(count:number)=>void}){
 const [image,setImage]=useState(0);
 const [variant,setVariant]=useState(0);
 const [quantity,setQuantity]=useState(1);
 const [busy,setBusy]=useState(false);
 const [message,setMessage]=useState('');
 const [added,setAdded]=useState(false);
 const [zoom,setZoom]=useState(false);
 const [ratingFilter,setRatingFilter]=useState(0);
 const demo=product.sellMode==='DEMO'||!product.backendId;
 const gallery=[
  ...(product.videos||[]).map(video=>({type:'video' as const,url:video.url,poster:video.poster||''})),
  ...(product.images.length?product.images:['/brand/logo-480.png']).map(url=>({type:'image' as const,url,poster:''})),
 ];
 const selectedMedia=gallery[image]||gallery[0];
 const options=product.variants||[];
 const price=demo&&options[variant]?.price?options[variant].price:product.price;
 const unit=demo&&options[variant]?.name?options[variant].name:product.unit;
 const available=!demo&&product.sellMode==='PUBLIC_PRICE'&&product.price>0&&(product.available||0)>0&&!['OUT_OF_STOCK','DISCONTINUED'].includes(product.status||'');
 const maxQuantity=available?Math.min(99,product.available||1):99;
 const related=products.filter(p=>p.path!==product.path).sort((a,b)=>Number(b.categorySlug===product.categorySlug)-Number(a.categorySlug===product.categorySlug)).slice(0,4);
 const packaging=options.length?options.map(v=>v.name).join(', '):unit;
 const facts=Object.entries(product.attributes||{}).filter(([,value])=>Boolean(value)).slice(0,5);
 const priceRows=demo&&options.length?options:[{id:product.sku||product.path,name:unit||product.name,price}];
 useEffect(()=>{
  if(!zoom)return;
  const close=(event:KeyboardEvent)=>{if(event.key==='Escape')setZoom(false);};
  document.addEventListener('keydown',close);
  const previous=document.body.style.overflow;
  document.body.style.overflow='hidden';
  return()=>{document.removeEventListener('keydown',close);document.body.style.overflow=previous;};
 },[zoom]);
 async function buy(){
  if(busy)return;
  setAdded(false);
  if(demo){setMessage('Sản phẩm tham khảo, hiện chưa mở bán.');return;}
  if(!available){setMessage('Sản phẩm hiện chưa có sẵn để đặt mua.');return;}
  setBusy(true);setMessage('');
  try{
   const response=await cmsRequest<{data:{qty:number}[]}>('cart',{method:'POST',body:{sku:product.sku,quantity}});
   onCartChange(response.data.reduce((total,line)=>total+line.qty,0));
   setAdded(true);setMessage('Đã thêm sản phẩm vào giỏ hàng.');
  }catch(error){setMessage(error instanceof Error?error.message:'Chưa thể thêm vào giỏ hàng.');}
  finally{setBusy(false);}
 }
 function moveImage(direction:number){setImage(current=>(current+direction+gallery.length)%gallery.length);}
 return <main className={styles.page} data-product-detail="neurotech">
  <div className={styles.container}>
   <nav className={styles.breadcrumb} aria-label="Đường dẫn"><Link href="/">Trang chủ</Link><span>›</span><Link href="/san-pham">Sản phẩm</Link><span>›</span><span>{product.name}</span></nav>
   <div className={styles.sheet}>
    <div className={styles.overview}>
     <section className={styles.gallery} aria-label="Hình ảnh sản phẩm">
      <div className={styles.mainImage}>
       {selectedMedia.type==='video'?<video key={selectedMedia.url} className={styles.productVideo} controls playsInline preload="auto" onLoadedMetadata={event=>{const video=event.currentTarget;if(video.currentTime===0&&video.duration>0.1)video.currentTime=0.1;}} aria-label={'Video giới thiệu '+product.name} onError={()=>setMessage('Không tải được video. Vui lòng thử lại sau.')}><source src={selectedMedia.url}/>Trình duyệt chưa hỗ trợ phát video.</video>:<button className={styles.imageButton} onClick={()=>setZoom(true)} aria-label="Phóng to hình ảnh sản phẩm"><img src={selectedMedia.url} alt={product.name}/></button>}
       {gallery.length>1&&<><button className={styles.previous} onClick={()=>moveImage(-1)} aria-label="Ảnh trước">‹</button><button className={styles.next} onClick={()=>moveImage(1)} aria-label="Ảnh sau">›</button></>}
       {selectedMedia.type==='image'&&<button className={styles.zoomHint} onClick={()=>setZoom(true)} aria-label="Phóng to ảnh">⌕</button>}
      </div>
      <div className={styles.thumbnails}>{gallery.map((media,index)=><button key={media.url+index} aria-label={(media.type==='video'?'Xem video ':'Xem ảnh ')+(index+1)} aria-pressed={image===index} onClick={()=>{setImage(index);setZoom(false);}}>{media.type==='video'?<video className={styles.videoThumbnail} src={media.url} muted playsInline preload="metadata" aria-hidden="true" onLoadedMetadata={event=>{const video=event.currentTarget;if(video.duration>0.1)video.currentTime=0.1;}}/>:<img src={media.url} alt={product.name+' — ảnh '+(index+1)}/>}{media.type==='video'&&<span className={styles.videoBadge}>▶ Video</span>}</button>)}</div>
     </section>
     <section className={styles.info}>
      <h1>{product.name}</h1>
      <dl className={styles.facts}>
       {packaging&&<div><dt>Quy cách SP</dt><dd>{packaging}</dd></div>}
       {product.brand&&<div><dt>Thương hiệu</dt><dd>{product.brand}</dd></div>}
       {facts.map(([label,value])=><div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}
       <div><dt>Có bán tại</dt><dd>Đặt hàng trực tuyến tại Neurotech Care. <a href="#mua-o-dau">Tìm điểm phân phối gần bạn ↓</a></dd></div>
      </dl>
      <a className={styles.reviewLink} href="#danh-gia">Xem đánh giá sản phẩm</a>
      {options.length>0&&<div className={styles.variants} aria-label="Quy cách đóng gói">{options.map((option,index)=><button key={option.id} aria-pressed={variant===index} onClick={()=>setVariant(index)}>{option.name}</button>)}</div>}
      <div className={styles.priceBox}><strong>{price?money(price):'Liên hệ tư vấn'}</strong>{unit&&<span>({unit})</span>}</div>
      <div className={styles.purchaseBox}>
       <div className={styles.quantityRow}><label htmlFor="product-quantity">Chọn số lượng</label><div className={styles.quantity}>
        <button aria-label="Giảm số lượng" disabled={quantity<=1||busy} onClick={()=>setQuantity(value=>value-1)}>‹</button>
        <input id="product-quantity" aria-label="Số lượng sản phẩm" type="number" min="1" max={maxQuantity} value={quantity} onChange={event=>setQuantity(Math.max(1,Math.min(maxQuantity,Math.trunc(Number(event.target.value)||1))))}/>
        <button aria-label="Tăng số lượng" disabled={busy||quantity>=maxQuantity} onClick={()=>setQuantity(value=>value+1)}>›</button>
       </div></div>
       <div className={styles.buyActions}><button className={styles.buy} disabled={busy} onClick={buy}>{busy?'Đang thêm…':'Thêm vào giỏ hàng'}</button><a href="#mua-o-dau" className={styles.findStore}>Tìm điểm phân phối</a></div>
       {message&&<p className={styles.message} role="status">{message}{added&&<> <Link href="/gio-hang">Xem giỏ hàng →</Link></>}</p>}
       <div className={styles.delivery}><div><h2>Giao hàng</h2><p>{product.shippingFee!=null?'Phí giao hàng: '+money(product.shippingFee):'Phí giao hàng được xác nhận theo đơn hàng.'}</p></div><div><h2>Thanh toán</h2><Link href="/chinh-sach-thanh-toan">Xem chính sách mua hàng và thanh toán →</Link></div></div>
      </div>
      <p className={styles.disclaimer}>Thực phẩm bảo vệ sức khỏe không phải là thuốc và không có tác dụng thay thế thuốc chữa bệnh.</p>
     </section>
    </div>
    <nav className={styles.sectionTabs} aria-label="Mục lục sản phẩm"><a href="#mua-o-dau">Mua ở đâu</a><a href="#quy-cach-gia">Quy cách và giá</a><a href="#thong-tin-san-pham">Thông tin sản phẩm</a><a href="#cau-hoi">Câu hỏi thường gặp</a><a href="#danh-gia">Đánh giá</a></nav>
    <section id="mua-o-dau" className={styles.panel}>
     <h2>Mua {product.name} ở đâu?</h2>
     <div className={styles.storeLayout}><div><div className={styles.storeOptions}><div><h3>Mua trực tuyến</h3><p>Chọn số lượng và thêm sản phẩm vào giỏ hàng.</p><button onClick={()=>document.getElementById('product-quantity')?.focus()}>Đặt mua sản phẩm ↑</button></div><div><h3>Tìm điểm phân phối</h3><p>Tra cứu địa chỉ và thông tin liên hệ tại khu vực của bạn.</p><Link href="/nha-thuoc">Xem hệ thống phân phối →</Link></div></div></div><aside className={styles.storeNotice}><h3>Lưu ý khi mua sản phẩm</h3><p>Kiểm tra đúng tên sản phẩm, hình ảnh và quy cách trên bao bì khi mua hàng.</p></aside></div>
    </section>
    <section id="quy-cach-gia" className={styles.panel}><h2>Quy cách và giá {product.name}</h2><div className={styles.tableWrap}><table><thead><tr><th>Quy cách</th><th>Giá tại Neurotech Care</th></tr></thead><tbody>{priceRows.map(row=><tr key={row.id}><td>{row.name}</td><td>{row.price?money(row.price):'Liên hệ tư vấn'}</td></tr>)}</tbody></table></div></section>
    <ProductInformation product={product}/>
    <section className={styles.panel}><h2>Mua hàng tại Neurotech Care</h2><div className={styles.storeOptions}><div><h3>Thông tin chất lượng</h3><p>Tìm hiểu cam kết và tài liệu chất lượng sản phẩm.</p><Link href="/dam-bao-chat-luong">Đảm bảo chất lượng →</Link></div><div><h3>Chính sách hỗ trợ</h3><p>Tham khảo điều kiện mua hàng và đổi trả sản phẩm.</p><Link href="/chinh-sach-doi-tra-va-hoan-tien">Chính sách đổi trả →</Link></div></div></section>
    <section id="cau-hoi" className={styles.panel}><h2>Câu hỏi thường gặp về {product.name}</h2>
     <details open><summary>{product.name} giá bao nhiêu?</summary><p>{price?'Giá sản phẩm hiện tại là '+money(price)+(unit?' cho '+unit:'')+'.':'Vui lòng liên hệ để được tư vấn giá sản phẩm.'}</p></details>
     <details><summary>Tôi có thể mua sản phẩm ở đâu?</summary><p>Bạn có thể đặt mua trực tuyến tại Neurotech Care hoặc <Link href="/nha-thuoc">tra cứu hệ thống phân phối</Link>.</p></details>
     <details><summary>Làm thế nào để đặt mua sản phẩm?</summary><p>Chọn số lượng, bấm “Thêm vào giỏ hàng”, sau đó điền thông tin nhận hàng tại trang thanh toán.</p></details>
    </section>
    <section id="danh-gia" className={styles.reviews}><h2>Đánh giá từ khách hàng</h2><div className={styles.reviewSummary}><div><strong>Chưa có đánh giá</strong><p>Chưa có đánh giá được công bố cho sản phẩm này.</p></div><div className={styles.ratingBars}>{[5,4,3,2,1].map(star=><div key={star}><span>{star} ★</span><i/><span>(0)</span></div>)}</div></div><div className={styles.ratingFilters} role="group" aria-label="Lọc đánh giá">{[0,5,4,3,2,1].map(star=><button key={star} aria-pressed={ratingFilter===star} onClick={()=>setRatingFilter(star)}>{star?star+' ★':'Tất cả'}</button>)}</div><p className={styles.emptyReviews} role="status">{ratingFilter?'Chưa có đánh giá '+ratingFilter+' sao.':'Chưa có đánh giá để hiển thị.'}</p></section>
    {related.length>0&&<section className={styles.related}><h2>Sản phẩm liên quan</h2><div className={styles.relatedGrid}>{related.map(item=><article key={item.path}><Link href={item.path}><img src={item.images[0]||'/brand/logo-480.png'} alt={item.name} loading="lazy"/><h3>{item.name}</h3></Link><strong>{item.price?money(item.price):'Liên hệ tư vấn'}</strong><p>{item.unit}</p><Link className={styles.relatedLink} href={item.path}>Xem ngay</Link></article>)}</div></section>}
   </div>
  </div>
  {zoom&&<div className={styles.lightbox} role="dialog" aria-modal="true" aria-label="Ảnh sản phẩm" onClick={()=>setZoom(false)}><button autoFocus aria-label="Đóng ảnh" onClick={()=>setZoom(false)}>×</button><img src={selectedMedia.url} alt={product.name}/></div>}
 </main>;
}
