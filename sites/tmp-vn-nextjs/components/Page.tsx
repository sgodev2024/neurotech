import {content,index,products} from '../lib/content';
import Website from './Website';
import {cmsData,type CmsData} from '../lib/cms';
export default async function Page({route,cms:given}:{route:string;cms?:CmsData}) {
 const cms=given||await cmsData();
 const page=content(route)||{...content('/')!,path:route,title:route==='/thanh-toan'?'Thanh toán':route==='/dat-hang-thanh-cong'?'Đặt hàng thành công':'Tìm kiếm'};
 const routes=cms.enabled?[{path:'/',title:'Trang chủ'},{path:'/san-pham',title:'Sản phẩm'},{path:'/tin-tuc',title:'Tin tức'},...cms.products.map(p=>({path:p.path,title:p.name})),...cms.categories.map(c=>({path:'/danh-muc/'+c.slug,title:c.name})),...cms.content.map(c=>({path:c.type==='article'?'/tin-tuc/'+c.slug:'/'+c.slug,title:c.title}))]:Object.values(index()).map(x=>({path:x.path,title:x.title}));
 return <>{page.css.map(href=><link key={href} rel="stylesheet" href={href}/>)}<style dangerouslySetInnerHTML={{__html:page.styles}}/><Website key={route} page={page} cms={cms} products={cms.enabled?cms.products:products()} routes={routes}/></>;
}
