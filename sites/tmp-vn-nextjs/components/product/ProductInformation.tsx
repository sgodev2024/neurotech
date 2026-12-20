'use client';
import {createElement,useState} from 'react';
import parse,{Element,domToReact,type DOMNode,type HTMLReactParserOptions,attributesToProps} from 'html-react-parser';
import type {Product} from '../../lib/content';
import styles from '../ProductDetail.module.css';

export default function ProductInformation({product}:{product:Product}){
 const [expanded,setExpanded]=useState(false);
 const headings:{id:string;title:string}[]=[];
 let headingIndex=0;
 const options:HTMLReactParserOptions={replace(node){
  if(!(node instanceof Element))return;
  if(['script','style','iframe','object','embed','svg','math','form','input','button','textarea','select','link','meta','base','template'].includes(node.name))return <></>;
  const attributes:Record<string,string>={};
  for(const [key,value] of Object.entries(node.attribs)){
   if(['alt','title','colspan','rowspan'].includes(key))attributes[key]=value;
   if(['href','src'].includes(key)&&/^(https?:\/\/|\/(?!\/)|#|mailto:|tel:)/i.test(value))attributes[key]=value;
  }
  if(['h2','h3','h4'].includes(node.name)){
   const id='product-section-'+headingIndex++;
   attributes.id=id;
   const text=(n:DOMNode):string=>'data' in n?n.data:'children' in n?(n.children as DOMNode[]).map(text).join(''):'';
   headings.push({id,title:text(node)});
  }
  if(['img','br','hr','source','wbr'].includes(node.name))return createElement(node.name,attributesToProps(attributes));
  return createElement(node.name,attributesToProps(attributes),domToReact(node.children as DOMNode[],options));
 }};
 const content=product.descriptionHtml?parse(product.descriptionHtml,options):<p>{product.description||'Nội dung chi tiết đang được cập nhật.'}</p>;
 return <section className={styles.information} id="thong-tin-san-pham">
  <nav className={styles.contents} aria-label="Nội dung sản phẩm"><h2>Thông tin sản phẩm</h2>{headings.length?headings.map(h=><a key={h.id} href={'#'+h.id} onClick={()=>setExpanded(true)}>{h.title}</a>):<a href="#product-content">Mô tả sản phẩm</a>}</nav>
  <div><article className={styles.richContent} id="product-content"><div className={styles.descriptionViewport} data-collapsed={!expanded}>{content}</div></article><button type="button" className={styles.expand} aria-expanded={expanded} onClick={()=>setExpanded(value=>!value)}>{expanded?'Thu gọn ▲':'Xem thêm ▼'}</button></div>
 </section>;
}
