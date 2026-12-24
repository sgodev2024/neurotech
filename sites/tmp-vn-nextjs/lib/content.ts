import fs from 'node:fs';
import path from 'node:path';
export type Variant = {id:string;name:string;price:number};
export type Product = {name:string;path:string;price:number;variants:Variant[];images:string[];videos?:{url:string;mimeType?:string;poster?:string}[];structured:Record<string,unknown>[];backendId?:number;sku?:string;categorySlug?:string;available?:number;description?:string;descriptionHtml?:string;brand?:string;attributes?:Record<string,string>;shippingFee?:number|null;unit?:string;sellMode?:string;status?:string};
export type PageData = {path:string;title:string;description:string;html:string;styles:string;css:string[];product:Product|null};
type Entry={key:string;path:string;title:string;product:Product|null};
export function index():Record<string,Entry> {return JSON.parse(fs.readFileSync(path.join(process.cwd(),'data/index.json'),'utf8'));}
export function content(route:string):PageData|undefined {const item=index()[route];return item?JSON.parse(fs.readFileSync(path.join(process.cwd(),'data/pages',item.key+'.json'),'utf8')):undefined;}
export function products():Product[] {return Object.values(index()).flatMap(x=>x.product?[x.product]:[]);}
export const extraRoutes=['/thanh-toan','/dat-hang-thanh-cong','/tim-kiem','/tat-ca-trang'];
