'use client';
import Link from 'next/link';
import type {Product} from '../../lib/content';
import {money} from '../../lib/cart.mjs';
import styles from './CartPage.module.css';

type Row={id:number;qty:number;priceSeen:number;unit:string;product?:Product};
export default function CartPage({rows,loading,busy,error,onUpdate}:{rows:Row[];loading:boolean;busy:boolean;error:string;onUpdate:(id:number,qty?:number)=>void}){
 const count=rows.reduce((sum,row)=>sum+row.qty,0),subtotal=rows.reduce((sum,row)=>sum+(row.product?.price??row.priceSeen)*row.qty,0);
 const unavailable=rows.some(row=>!row.product);
 return <main className={styles.page} data-cart-page="redesigned"><div className={styles.container}>
  <nav className={styles.breadcrumb} aria-label="Đường dẫn"><Link href="/">Trang chủ</Link><span>/</span><span>Giỏ hàng</span></nav>
  <header className={styles.header}><div><p className={styles.eyebrow}>NEUROTECH CARE</p><h1>Giỏ hàng của bạn<span>{count}</span></h1><p>Kiểm tra sản phẩm trước khi tiếp tục thanh toán.</p></div><ol className={styles.steps} aria-label="Các bước đặt hàng"><li aria-current="step"><b>1</b>Giỏ hàng</li><li><b>2</b>Thanh toán</li><li><b>3</b>Hoàn tất</li></ol></header>
  {error&&<p role="alert" className={styles.error}>{error}</p>}
  {loading?<div className={styles.empty} role="status"><span className={styles.bag}>◌</span><h2>Đang tải giỏ hàng…</h2></div>:!rows.length?<section className={styles.empty}><svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.2" aria-hidden="true"><path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/></svg><h2>Giỏ hàng đang trống</h2><p>Khám phá và lựa chọn sản phẩm phù hợp với bạn.</p><Link href="/san-pham" className={styles.primary}>Khám phá sản phẩm <span>→</span></Link></section>:<div className={styles.layout}>
   <section className={styles.products} aria-label="Sản phẩm trong giỏ" aria-busy={busy}><div className={styles.listHeader}><h2>Sản phẩm đã chọn <span>({rows.length})</span></h2><span>Thành tiền</span></div>
    {rows.map(row=><article className={styles.row} key={row.id}><Link href={row.product?.path||'/san-pham'} className={styles.image}><img src={row.product?.images[0]||'/brand/logo-480.png'} alt={row.product?.name||'Neurotech Care'}/></Link><div className={styles.detail}><span className={styles.brand}>NEUROTECH CARE</span><h3>{row.product?<Link href={row.product.path}>{row.product.name}</Link>:'Sản phẩm không còn được xuất bản'}</h3>{row.unit&&<p className={styles.unit}>Quy cách: {row.unit}</p>}<span className={styles.unitPrice}>Đơn giá: {money(row.product?.price??row.priceSeen)}</span><div className={styles.controls}><div className={styles.quantity} role="group" aria-label={'Số lượng '+(row.product?.name||'sản phẩm')}><button type="button" disabled={busy||row.qty<=1||!row.product} aria-label={'Giảm số lượng '+row.product?.name} onClick={()=>onUpdate(row.id,row.qty-1)}>−</button><span aria-live="polite">{row.qty}</span><button type="button" disabled={busy||!row.product||row.qty>=(row.product.available??999)} aria-label={'Tăng số lượng '+row.product?.name} onClick={()=>onUpdate(row.id,row.qty+1)}>+</button></div><button type="button" className={styles.remove} disabled={busy} onClick={()=>onUpdate(row.id)} aria-label={'Xóa '+(row.product?.name||'sản phẩm')}><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg>Xóa</button></div></div><strong className={styles.lineTotal}>{money((row.product?.price??row.priceSeen)*row.qty)}</strong></article>)}
    <div className={styles.listFooter}><Link href="/san-pham">← Tiếp tục mua sắm</Link><span>{count} sản phẩm trong giỏ</span></div>
   </section>
   <aside className={styles.summary}><p className={styles.eyebrow}>ĐƠN HÀNG CỦA BẠN</p><h2>Tóm tắt giỏ hàng</h2><dl><div><dt>Tạm tính ({count} sản phẩm)</dt><dd>{money(subtotal)}</dd></div></dl><div className={styles.total}><span>Tổng tiền hàng</span><strong>{money(subtotal)}</strong></div>{unavailable?<p role="status" className={styles.error}>Vui lòng xóa sản phẩm không còn được xuất bản để tiếp tục.</p>:busy?<button className={styles.primary} disabled>Đang cập nhật…</button>:<Link href="/thanh-toan" className={styles.primary}>Tiến hành thanh toán <span>→</span></Link>}<Link href="/chinh-sach-thanh-toan" className={styles.policy}>Chính sách mua hàng & thanh toán ↗</Link></aside>
  </div>}
 </div></main>;
}
