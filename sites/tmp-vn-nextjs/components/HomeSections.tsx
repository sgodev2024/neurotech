'use client';
import {useState} from 'react';
import HomeVideos from './HomeVideos';
import HomeCarousels from './HomeCarousels';
import parse,{Element} from 'html-react-parser';
import sections from '../data/home-sections.json';
export default function HomeSections({section}:{section:keyof typeof sections}){
 const [slide,setSlide]=useState(0);
 const options={replace(node:any){if(node instanceof Element){if(['script','iframe','form','style'].includes(node.name))return <></>;for(const key of Object.keys(node.attribs)){if(key.startsWith('on'))delete node.attribs[key];}if(node.name==='a'&&node.attribs.href?.startsWith('javascript:'))node.attribs.href='#';}}};
 if(section==='banners')return <HomeCarousels kind="categories"/>;
 if(section==='brands')return <HomeCarousels kind="brands"/>;
 if(section==='videos')return <HomeVideos/>;
 if(section==='hero'){
  const images=Array.from(sections.hero.matchAll(/<img[^>]*src="([^"]+)"[^>]*>/g)).map(m=>m[1]);
  return <section className="nt-source-hero" aria-label="Banner nổi bật">{images[slide]&&<img src={images[slide]} alt="Banner giới thiệu sản phẩm"/>}{images.length>1&&<div className="nt-hero-dots">{images.map((_,i)=><button key={i} aria-label={'Banner '+(i+1)} aria-pressed={slide===i} onClick={()=>setSlide(i)}/>)}</div>}</section>;
 }
 return <div className={'nt-source-section nt-source-'+section}>{parse(sections[section],options)}</div>;
}
