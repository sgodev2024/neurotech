'use client';
import {useEffect,useState,type CSSProperties} from 'react';
import type {CmsData} from '../../lib/cms';
import styles from './FloatingContacts.module.css';

const labels:Record<string,string>={zalo:'Zalo',messenger:'Messenger',hotline:'Hotline',hotline_2:'Hotline 2',hotline_3:'Hotline 3',telegram:'Telegram',instagram:'Instagram',youtube:'YouTube',tiktok:'TikTok',fanpage:'Facebook',whatsapp:'WhatsApp',viber:'Viber',contact:'Liên hệ',map:'Bản đồ'};
function Icon({id}:{id:string}){
 if(id==='zalo')return <span className={styles.zalo}>Zalo</span>;
 if(id==='messenger')return <svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 3C8.8 3 3 8.4 3 15c0 3.7 1.8 7 4.7 9.2V29l4.5-2.5c1.2.3 2.5.5 3.8.5 7.2 0 13-5.4 13-12S23.2 3 16 3Z"/><path fill="#9c36ee" d="m8 19 7-8 5 4 5-4-7 9-5-4z"/></svg>;
 if(id.startsWith('hotline')||id==='whatsapp'||id==='viber')return <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.24c1.1.37 2.3.56 3.6.56a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.6 21 3 13.4 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.19 2.5.56 3.6a1 1 0 0 1-.24 1Z"/></svg>;
 if(id==='fanpage')return <b className={styles.letter}>f</b>;
 if(id==='youtube')return <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="5" fill="currentColor"/><path d="m10 8 6 4-6 4Z" fill="#e52222"/></svg>;
 if(id==='telegram')return <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m2 11 19-8-4 18-6-5-3 3 1-6 9-7-11 6Z"/></svg>;
 return <b>{id==='tiktok'?'♪':id==='instagram'?'◎':'↗'}</b>;
}
const bounded=(value:unknown,min:number,max:number,fallback:number)=>typeof value==='number'&&Number.isFinite(value)?Math.min(max,Math.max(min,value)):fallback;
export default function FloatingContacts({config}:{config?:CmsData['contactChannels']}){
 const [scrolled,setScrolled]=useState(false);
 useEffect(()=>{const update=()=>setScrolled(window.scrollY>300);update();window.addEventListener('scroll',update,{passive:true});return()=>window.removeEventListener('scroll',update);},[]);
 const items=(config?.items||[]).filter(x=>labels[x.id]&&/^(https?:\/\/|tel:|mailto:|viber:\/\/|\/(?!\/))/i.test(x.url)).slice(0,5);
 if(!items.length)return null;
 const o=config?.options||{},hotline=items.find(x=>x.id.startsWith('hotline'));
 const style={'--contact-scale':bounded(o.size_scale,.6,1.6,1),'--contact-bottom':bounded(o.bottom_offset,0,80,0)+'%'} as CSSProperties;
 return <aside aria-label="Liên hệ nhanh" data-floating-contacts data-contact-count={items.length} className={[styles.root,o.location==='left'?styles.left:styles.right,o.show_desktop===false?styles.hideDesktop:'',o.show_mobile===false?styles.hideMobile:'',o.effects_enabled!==false?styles.effects:''].join(' ')} style={style}>
  <nav className={styles.panel} aria-label="Kênh hỗ trợ">{items.map(item=><a key={item.id} className={styles.item} href={item.url} aria-label={item.name||labels[item.id]} {...(/^https?:/i.test(item.url)?{target:'_blank',rel:'noopener noreferrer'}:{})}><span className={styles.icon} data-kind={item.id}><Icon id={item.id}/></span><span className={styles.label}>{labels[item.id]}</span></a>)}</nav>
  {o.hotline_bar_enabled&&hotline&&<a className={styles.hotline} href={hotline.url}>{hotline.url.replace(/^tel:/,'')}</a>}
  {scrolled&&<button type="button" className={styles.top} aria-label="Lên đầu trang" onClick={()=>window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})}>↑</button>}
 </aside>;
}
