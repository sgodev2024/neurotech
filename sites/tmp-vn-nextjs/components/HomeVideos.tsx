'use client';
import {useEffect,useRef,useState} from 'react';
import demoVideos from '../data/home-videos.json';
import type {CmsContent} from '../lib/cms';
export default function HomeVideos({content=[]}:{content?:CmsContent[]}){
 const live=content.filter(c=>c.type==='video'&&c.videoUrl);const videos=live.length?live.map(c=>({title:c.title,url:c.videoUrl!,image:c.image||'/brand/logo-480.png'})):demoVideos;
 const [selected,setSelected]=useState(0),[playing,setPlaying]=useState(false),[height,setHeight]=useState(430);
 const left=useRef<HTMLDivElement>(null);const video=videos[selected];
 useEffect(()=>{if(!left.current)return;const observer=new ResizeObserver(([entry])=>setHeight(Math.ceil(entry.contentRect.height)));observer.observe(left.current);return()=>observer.disconnect();},[]);
 if(!video)return null;
 return <section className="section-videos-v2 nt-video-section" aria-labelledby="home-video-title" onClick={e=>e.stopPropagation()}><div className="nc-video-heading"><div><p className="nc-section-eyebrow">GÓC NHÌN & CÂU CHUYỆN</p><h2 id="home-video-title" className="section-videos-v2__title">Video nổi bật</h2></div><span>Khám phá qua từng thước phim</span></div><div className="nt-video-layout"><div className="nt-video-feature" ref={left}><div className="nt-video-player">{playing?<iframe key={video.url} src={video.url+'?autoplay=1&rel=0'} title={video.title} allow="autoplay; encrypted-media; picture-in-picture" allowFullScreen/>:<button className="nt-video-cover" onClick={()=>setPlaying(true)} aria-label={'Phát video '+video.title}><img src={video.image} alt={video.title}/><span className="nt-video-play" aria-hidden="true">▶</span></button>}</div><h3>{video.title}</h3></div><div className="nt-video-list" style={{'--video-list-height':height+'px'} as React.CSSProperties} role="list" aria-label="Danh sách video">{videos.map((item,i)=><div role="listitem" key={item.url}><button className={'nt-video-item'+(selected===i?' is-selected':'')} aria-pressed={selected===i} onClick={()=>{setSelected(i);setPlaying(false);}}><img src={item.image} alt="" loading="lazy"/><span><small>{selected===i?'ĐANG CHỌN':'VIDEO'}</small>{item.title}</span></button></div>)}</div></div></section>;
}
