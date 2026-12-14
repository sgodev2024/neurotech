export const money = value => new Intl.NumberFormat('vi-VN').format(value)+'đ';
export function quantity(value){return Math.max(1,Math.min(99,Math.floor(Number(value)||1)));}
export function addItem(cart,item){const found=cart.find(x=>x.id===item.id);return found?cart.map(x=>x.id===item.id?{...x,qty:quantity(x.qty+item.qty)}:x):[...cart,{...item,qty:quantity(item.qty)}];}
export function totals(cart){const subtotal=cart.reduce((n,x)=>n+x.price*quantity(x.qty),0);const shipping=subtotal===0||subtotal>=500000?0:15000;return {subtotal,shipping,total:subtotal+shipping};}
export function validPhone(phone){return /^(0[35789]\d{8}|\+84[35789]\d{8})$/.test(phone.replace(/[\s.-]/g,''));}
