'use client';
import type {FormEvent} from 'react';
import Link from 'next/link';
import type {Product} from '../../lib/content';
import {money} from '../../lib/cart.mjs';
import styles from './CheckoutPage.module.css';

type Row={id:number;qty:number;priceSeen:number;unit:string;product?:Product};
type Preview={subtotal:number;shipping:number|null;total:number|null;token:string};
type Props={rows:Row[];loading:boolean;busy:boolean;error:string;preview:Preview|null;payment:string;paymentMethods:string[];onPayment:(value:string)=>void;onChange:()=>void;onSubmit:(event:FormEvent<HTMLFormElement>)=>void};
export default function CheckoutPage({rows,loading,busy,error,preview,payment,paymentMethods,onPayment,onChange,onSubmit}:Props){
 const count=rows.reduce((sum,row)=>sum+row.qty,0),subtotal=preview?.subtotal??rows.reduce((sum,row)=>sum+(row.product?.price??row.priceSeen)*row.qty,0);
 const unavailable=rows.some(row=>!row.product);
 return <main className={styles.page} data-checkout-page="redesigned"><div className={styles.container}>
  <nav className={styles.breadcrumb} aria-label="Đường dẫn"><Link href="/">Trang chủ</Link><span>/</span><Link href="/gio-hang">Giỏ hàng</Link><span>/</span><span>Thanh toán</span></nav>
  <header className={styles.header}><div><p className={styles.eyebrow}>NEUROTECH CARE</p><h1>Hoàn tất đơn hàng</h1><p>Điền thông tin nhận hàng và kiểm tra đơn hàng của bạn.</p></div><ol className={styles.steps} aria-label="Các bước đặt hàng"><li><b>✓</b><Link href="/gio-hang">Giỏ hàng</Link></li><li aria-current="step"><b>2</b>Thanh toán</li><li><b>3</b>Hoàn tất</li></ol></header>
  {loading?<div className={styles.empty} role="status">Đang tải thông tin đơn hàng…</div>:!rows.length?<div className={styles.empty}><h2>Giỏ hàng đang trống</h2><p>Hãy chọn sản phẩm trước khi tiến hành thanh toán.</p><Link className={styles.primary} href="/san-pham">Khám phá sản phẩm →</Link></div>:<form className={styles.layout} onSubmit={onSubmit} onChange={onChange} aria-busy={busy}>
   <div className={styles.forms}>
    <section className={styles.card}><div className={styles.sectionTitle}><span>01</span><div><h2>Thông tin nhận hàng</h2><p>Các trường có dấu * là bắt buộc.</p></div></div><fieldset disabled={busy} className={styles.fields}>
     <div className={styles.twoColumns}><label>Họ và tên <em>*</em><input name="name" required autoComplete="name" maxLength={120} placeholder="Nhập họ và tên người nhận"/></label><label>Số điện thoại <em>*</em><input name="phone" required type="tel" inputMode="numeric" maxLength={10} pattern="[0-9]{10}" title="Vui lòng nhập đúng 10 chữ số" onInput={e=>{e.currentTarget.value=e.currentTarget.value.replace(/[^0-9]/g,'').slice(0,10);}} autoComplete="tel" placeholder="Số điện thoại liên hệ"/></label></div>
     <label>Email <span className={styles.optional}>(không bắt buộc)</span><input name="email" type="email" autoComplete="email" maxLength={255} placeholder="email@example.com"/></label>
     <div className={styles.twoColumns}><label>Tỉnh / Thành phố <em>*</em><input name="province" required autoComplete="address-level1" placeholder="Nhập tỉnh / thành phố"/></label><label>Phường / Xã <em>*</em><input name="ward" required autoComplete="address-level2" placeholder="Nhập phường / xã"/></label></div>
     <label>Địa chỉ nhận hàng <em>*</em><input name="address" required autoComplete="street-address" placeholder="Số nhà, tên đường, tòa nhà…" maxLength={800}/></label>
     <label>Ghi chú đơn hàng <span className={styles.optional}>(không bắt buộc)</span><textarea name="note" rows={3} maxLength={5000} placeholder="Lưu ý về địa chỉ hoặc thời gian nhận hàng…"/></label>
    </fieldset></section>
    <section className={styles.card}><div className={styles.sectionTitle}><span>02</span><div><h2>Phương thức thanh toán</h2><p>Chọn cách thanh toán phù hợp với bạn.</p></div></div><fieldset className={styles.methods} disabled={busy}><legend className={styles.srOnly}>Phương thức thanh toán</legend>
     {paymentMethods.filter(method=>['COD','BANK'].includes(method)).map(method=><label key={method} className={styles.method} data-selected={payment===method}><input type="radio" name="payment_method" value={method} checked={payment===method} onChange={()=>onPayment(method)} required/><span className={styles.paymentIcon} aria-hidden="true">{method==='COD'?'₫':'▤'}</span><span><strong>{method==='COD'?'Thanh toán khi nhận hàng':'Chuyển khoản ngân hàng'}</strong><small>{method==='COD'?'Thanh toán cho đơn vị giao hàng khi nhận sản phẩm.':'Thông tin tài khoản và nội dung chuyển khoản sẽ hiển thị sau khi đặt hàng.'}</small></span></label>)}
     {!paymentMethods.length&&<p className={styles.warning} role="status">Chưa có phương thức thanh toán được kích hoạt. Vui lòng liên hệ để được hỗ trợ.</p>}
    </fieldset></section>
    <Link href="/gio-hang" className={styles.back}>← Quay lại giỏ hàng</Link>
   </div>
   <aside className={styles.summary}><div className={styles.summaryHeader}><div><p className={styles.eyebrow}>ĐƠN HÀNG CỦA BẠN</p><h2>Tóm tắt đơn hàng <span>({count})</span></h2></div><Link href="/gio-hang">Chỉnh sửa</Link></div><div className={styles.items}>{rows.map(row=><article className={styles.item} key={row.id}><div className={styles.image}><img src={row.product?.images[0]||'/brand/logo-480.png'} alt={row.product?.name||'Neurotech Care'}/><span>{row.qty}</span></div><div><h3>{row.product?.name||'Sản phẩm không còn được xuất bản'}</h3><p>{row.unit}</p><strong>{money((row.product?.price??row.priceSeen)*row.qty)}</strong></div></article>)}</div>
    <dl className={styles.totals}><div><dt>Tạm tính</dt><dd>{money(subtotal)}</dd></div><div><dt>Phí giao hàng</dt><dd className={styles.shipping}>{preview&&preview.shipping!==null?money(preview.shipping):'Chờ xác nhận'}</dd></div></dl><div className={styles.total}><span>{preview?.total!=null?'Tổng thanh toán':'Tổng tiền hàng'}</span><strong>{money(preview?.total??subtotal)}</strong></div>{(!preview||preview.shipping===null)&&<p className={styles.feeNote}>Chưa bao gồm phí giao hàng. Phí giao hàng sẽ được xác nhận riêng.</p>}
    {preview&&<div className={styles.verified} role="status"><b>✓ Giá và tồn kho đã được kiểm tra</b><span>Vui lòng kiểm tra thông tin rồi xác nhận đặt hàng.</span></div>}
    <label className={styles.consent}><input type="checkbox" name="consent" required disabled={busy}/><span>Tôi đã đọc và đồng ý với <Link href="/chinh-sach-thanh-toan">chính sách mua hàng và thanh toán</Link>.</span></label>
    {(error||unavailable)&&<p role="alert" className={styles.error}>{error||'Vui lòng quay lại giỏ hàng và xóa sản phẩm không còn được xuất bản.'}</p>}
    <button className={styles.primary} type="submit" disabled={busy||!paymentMethods.length||unavailable}>{busy?'Đang xử lý…':preview?'Xác nhận đặt hàng':'Kiểm tra đơn hàng'}<span aria-hidden="true">→</span></button><p className={styles.submitNote}>{preview?'Đơn hàng chỉ được tạo khi bạn bấm xác nhận.':'Giá, tồn kho và phí giao hàng sẽ được kiểm tra trước khi xác nhận.'}</p>
   </aside>
  </form>}
 </div></main>;
}
