'use client';
import {useEffect,useState} from 'react';
import styles from './HomeSlider.module.css';

export default function HomeSlider({slides}:{slides:{id:number;image:string;alt:string}[]}){
 const [active,setActive]=useState(0),[paused,setPaused]=useState(false);
 useEffect(()=>{if(paused||slides.length<2||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;const timer=setInterval(()=>setActive(i=>(i+1)%slides.length),6000);return()=>clearInterval(timer);},[paused,slides.length]);
 return <section className={styles.hero} aria-label="Banner Neurotech Care" aria-roledescription="carousel" data-cms-slider onMouseEnter={()=>setPaused(true)} onMouseLeave={()=>setPaused(false)} onFocusCapture={()=>setPaused(true)} onBlurCapture={e=>{if(!e.currentTarget.contains(e.relatedTarget))setPaused(false);}}>
  {slides.map((slide,i)=><div key={slide.id} hidden={i!==active}><img className={styles.image} src={slide.image} alt={slide.alt||'Neurotech Care'} loading={i===0?'eager':'lazy'} fetchPriority={i===0?'high':'auto'}/></div>)}
  {slides.length>1&&<><button className={styles.previous} aria-label="Banner trước" onClick={()=>setActive(i=>(i+slides.length-1)%slides.length)}>‹</button><button className={styles.next} aria-label="Banner sau" onClick={()=>setActive(i=>(i+1)%slides.length)}>›</button><div className={styles.dots}>{slides.map((s,i)=><button key={s.id} aria-label={'Xem banner '+(i+1)} aria-current={active===i?'true':undefined} onClick={()=>setActive(i)}/>)}</div></>}
 </section>;
}
