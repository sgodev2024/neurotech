import Page from '../../components/Page';
import {index,extraRoutes,content} from '../../lib/content';
import {cmsData} from '../../lib/cms';
import {notFound} from 'next/navigation';
export const dynamicParams=true;
export const dynamic='force-dynamic';
export function generateStaticParams(){return [...new Set([...Object.keys(index()),...extraRoutes])].filter(x=>x!=='/'&&!x.includes('?')).map(x=>({slug:x.slice(1).split('/')}));}
export async function generateMetadata({params}:{params:Promise<{slug:string[]}>}) {const {slug}=await params;const route='/'+slug.join('/');const live=await cmsData();if(live.enabled){const item=live.products.find(p=>p.path===route)||live.content.find(c=>c.slug===slug.at(-1));return {title:item?('name' in item?item.name:item.title):'Dược phẩm Thái Minh'};}const p=content(route);return {title:p?.title||'Dược phẩm Thái Minh',description:p?.description};}
export default async function Route({params}:{params:Promise<{slug:string[]}>}) {const {slug}=await params;const route='/'+slug.join('/');const cms=await cmsData();const exists=cms.products.some(p=>p.path===route)||cms.categories.some(c=>route==='/danh-muc/'+c.slug)||cms.content.some(c=>route==='/tin-tuc/'+c.slug||route==='/'+c.slug);if(!index()[route]&&!extraRoutes.includes(route)&&!exists)notFound();if(cms.enabled&&!cms.error&&(route.startsWith('/san-pham/')||route.startsWith('/danh-muc/')||route.startsWith('/tin-tuc/'))&&!exists)notFound();return <Page route={route} cms={cms}/>;}
