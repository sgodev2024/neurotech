import 'server-only';
import {cache} from 'react';
import demo from '../data/demo-storefront.json';
import {withDemoSections} from './demo-storefront.mjs';
import {headers} from 'next/headers';
import {backendOrigin,mapProduct,mediaUrl} from './cms-contract.mjs';
export type CmsContent={id:string;type:string;slug:string;title:string;body:string;bodyHtml?:string;videoUrl?:string;topic?:string;categoryId?:number;summary?:string;image?:string};
export type CmsData={enabled:boolean;business?:{company_name?:string;legal_representative?:string;address?:string;warehouse?:string;phone?:string;email?:string;tax_code?:string;copyright?:string};paymentMethods?:string[];contactChannels?:{items:{id:string;name:string;url:string}[];options:{size_scale?:number;location?:string;bottom_offset?:number;effects_enabled?:boolean;show_desktop?:boolean;show_mobile?:boolean;hotline_bar_enabled?:boolean}};sliders?:{id:number;image:string;alt:string}[];products:ReturnType<typeof mapProduct>[];categories:{id?:number;parentId?:number;name:string;slug:string}[];content:CmsContent[];error?:string};
export function configured(){return Boolean(process.env.CMS_BACKEND_URL);}
export const cmsData=cache(async function():Promise<CmsData>{
 if(!configured())return {enabled:false,products:[],categories:[],content:[]};
 try{const origin=backendOrigin(process.env.CMS_BACKEND_URL)!;const response=await fetch(origin+'/api/v1/storefront',{cache:'no-store',headers:{Accept:'application/json',Cookie:(await headers()).get('cookie')||''},signal:AbortSignal.timeout(12000)});if(!response.ok)throw Error('CMS HTTP '+response.status);const {data}=await response.json();if(!Array.isArray(data?.products)||!Array.isArray(data?.content))throw Error('Invalid CMS contract');return withDemoSections({enabled:true,business:data.settings?.business,paymentMethods:data.settings?.paymentMethods||[],contactChannels:data.settings?.contactChannels,sliders:(data.sliders||[]).map(s=>({...s,image:mediaUrl(s.image,process.env.CMS_MEDIA_URL||origin)})).filter(s=>s.image),products:data.products.map(p=>mapProduct(p,process.env.CMS_MEDIA_URL||origin)),categories:data.categories||[],content:data.content.map(c=>({...c,image:c.image?mediaUrl(c.image,process.env.CMS_MEDIA_URL||origin):undefined}))},demo);}
 catch(error){console.error('CMS storefront unavailable:',error instanceof Error?error.message:'unknown');return {enabled:true,products:[],categories:[],content:[],error:'Không kết nối được CMS. Vui lòng thử lại sau.'};}
});
