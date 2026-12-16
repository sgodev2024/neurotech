'use client';
import {useState} from 'react';
import Link from 'next/link';
import type {Product} from '../../lib/content';
import {cmsRequest} from '../../lib/cms-client';
export default function ProductPurchase({product,onCartChange}:{product:Product;onCartChange:(count:number)=>void}){
 const [busy,setBusy]=useState(false),[message,setMessage]=useState(''),[added,setAdded]=useState(false);
 async function buy(){
  if(busy)return;setAdded(false);
  if(product.sellMode==='DEMO'||!product.backendId){setMessage('Sản phẩm demo, hiện chưa mở bán.');return;}
  if(!product.price||product.sellMode!=='PUBLIC_PRICE'){setMessage('Vui lòng xem chi tiết để được tư vấn sản phẩm.');return;}
  if(!product.available||['OUT_OF_STOCK','DISCONTINUED'].includes(product.status||'')){setMessage('Sản phẩm hiện chưa có sẵn để đặt mua.');return;}
  setBusy(true);setMessage('');
  try{const response=await cmsRequest<{data:{qty:number}[]}>('cart',{method:'POST',body:{sku:product.sku,quantity:1}});onCartChange(response.data.reduce((n,item)=>n+item.qty,0));setAdded(true);setMessage('Đã thêm 1 sản phẩm vào giỏ hàng.');}catch(error){setMessage(error instanceof Error?error.message:'Chưa thể thêm vào giỏ hàng. Vui lòng thử lại.');}finally{setBusy(false);}
 }
 return <div className="nc-purchase"><div className="nc-purchase-actions"><Link href={product.path} className="nc-purchase-detail">Xem chi tiết</Link><button type="button" className="nc-purchase-buy" disabled={busy} onClick={buy} aria-label={'Đặt mua '+product.name}>{busy?'Đang thêm…':'Đặt mua'}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden="true"><path d="M3 4h2l2 12h12l2-9H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></button></div>{message&&<p className="nc-purchase-message" role="status">{message}{added&&<> <Link href="/gio-hang">Xem giỏ hàng →</Link></>}</p>}</div>;
}
