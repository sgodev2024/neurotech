import {NextRequest,NextResponse} from 'next/server';
import {backendOrigin} from './lib/cms-contract.mjs';

const maintenanceHtml=`<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website đang bảo trì | Neurotech Care</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f5f8;color:#0b263d;font:18px/1.6 Arial,sans-serif}main{max-width:600px;padding:48px 24px;text-align:center}h1{font-size:clamp(28px,6vw,42px);line-height:1.2}p{color:#586878}a{display:inline-block;background:#d9272e;color:white;padding:12px 24px;border-radius:8px;text-decoration:none}small{display:block;margin-top:28px}</style></head><body><main><img src="/brand/logo-480.png" alt="Neurotech Care" width="240" style="max-width:70%;height:auto"><h1>Website đang bảo trì</h1><p>Chúng tôi đang cập nhật hệ thống để phục vụ bạn tốt hơn. Vui lòng quay lại sau ít phút.</p><a href="">Thử lại</a><small>Neurotech Care</small></main></body></html>`;

export async function proxy(request:NextRequest){
 const origin=backendOrigin(process.env.CMS_BACKEND_URL);
 if(!origin)return NextResponse.next();
 let unavailable=false;
 try{
  // Laravel verifies the encrypted session and active admin role; cookie presence alone grants nothing.
  const response=await fetch(origin+'/admin/maintenance-access',{cache:'no-store',headers:{Accept:'application/json',Cookie:request.headers.get('cookie')||''},signal:AbortSignal.timeout(5000)});
  if(!response.ok)throw Error('Site status unavailable');
  const payload=await response.json();
  if(typeof payload?.data?.maintenance!=='boolean')throw Error('Invalid site status');
  unavailable=payload.data.maintenance&&payload.data.adminAccess!==true;
 }catch{unavailable=true;}
 if(unavailable)return new NextResponse(maintenanceHtml,{status:503,headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'private, no-store, max-age=0','Retry-After':'300','X-Robots-Tag':'noindex, nofollow'}});
 const response=NextResponse.next();
 response.headers.set('Cache-Control','private, no-store, max-age=0');
 response.headers.set('Vary','Cookie');
 return response;
}

// APIs retain Laravel's JSON maintenance response; CMS and static assets remain accessible.
export const config={matcher:['/((?!api/|_next/|brand/|assets/|directory/|quality/|admin(?:/|$)|auth/|backend/|build/|storage/|upload(?:/|$)|filemanager-browse(?:/|$)|favicon.ico|cms-logo.svg).*)']};
