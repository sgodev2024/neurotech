'use client';
import {useState} from 'react';
import Link from 'next/link';
import type {CmsContent} from '../lib/cms';
export default function NewsSection({articles}:{articles:CmsContent[]}){
 const [tab,setTab]=useState(0);
 const tabs=['Tin tức - Sự kiện','Hoạt động cộng đồng','Tin tức nội bộ'];
 const group=(a:CmsContent)=>a as CmsContent & {newsGroup?:number;newsGroups?:number[];homeOrders?:Record<string,number>};
 const items=articles.filter(a=>group(a).newsGroups?.length?group(a).newsGroups!.includes(tab):(group(a).newsGroup??0)===tab).sort((a,b)=>(group(a).homeOrders?.[tab]??999)-(group(b).homeOrders?.[tab]??999));
 const [featured,...others]=items;
 return <section className="nt-news"><h2 className="title-global-v2">Tin tức cập nhật</h2><div className="nt-news-heading"><div role="tablist" aria-label="Chuyên mục tin tức">{tabs.map((label,i)=><button key={label} role="tab" aria-selected={tab===i} onClick={()=>setTab(i)}>{label}</button>)}</div><Link href="/tin-tuc">Xem tất cả <span aria-hidden="true">›</span></Link></div><div role="tabpanel">{featured?<><article className="nt-news-feature"><Link href={'/tin-tuc/'+featured.slug}>{featured.image&&<img src={featured.image} alt={featured.title}/>}</Link><div><h3><Link href={'/tin-tuc/'+featured.slug}>{featured.title}</Link></h3><p>{featured.summary}</p></div></article><div className="nt-news-small">{others.slice(0,4).map(a=><article key={a.id}><h3><Link href={'/tin-tuc/'+a.slug}>{a.title}</Link></h3><Link href={'/tin-tuc/'+a.slug}>{a.image&&<img src={a.image} alt={a.title} loading="lazy"/>}</Link></article>)}</div></>:<p>Chưa có bài viết trong chuyên mục này.</p>}</div></section>;
}
