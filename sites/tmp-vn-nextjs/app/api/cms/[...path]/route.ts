import {NextRequest,NextResponse} from 'next/server';
import {backendOrigin,isAllowedEndpoint} from '../../../../lib/cms-contract.mjs';
export const runtime='nodejs';
export const dynamic='force-dynamic';
async function proxy(req:NextRequest,{params}:{params:Promise<{path:string[]}>}){
 const segments=(await params).path;
 if(segments.some(x=>x==='.'||x==='..'||/[\\/?#]/.test(x)))return NextResponse.json({message:'Invalid path'},{status:400});
 const endpoint=segments.join('/'),csrf=endpoint==='csrf-cookie'&&req.method==='GET';
 if(!csrf&&!isAllowedEndpoint(endpoint,req.method))return NextResponse.json({message:'Endpoint not available'},{status:404});
 const origin=backendOrigin(process.env.CMS_BACKEND_URL);if(!origin)return NextResponse.json({message:'CMS chưa được cấu hình.'},{status:503});
 if(!['GET','HEAD'].includes(req.method)){
  const publicOrigin=backendOrigin(process.env.CMS_FRONTEND_ORIGIN)||req.nextUrl.origin;
  const requestOrigin=req.headers.get('origin');if(!requestOrigin||requestOrigin!==publicOrigin)return NextResponse.json({message:'Origin mismatch'},{status:403});
  if(!req.headers.get('content-type')?.startsWith('application/json'))return NextResponse.json({message:'JSON required'},{status:415});
 }
 try{
  const target=new URL(csrf?'/sanctum/csrf-cookie':endpoint.startsWith('addresses/')?'/api/'+endpoint:'/api/v1/'+endpoint,origin);target.search=req.nextUrl.search;
  const headers=new Headers({Accept:'application/json','X-Requested-With':'XMLHttpRequest'});
  for(const key of ['cookie','content-type','x-xsrf-token','idempotency-key']){const value=req.headers.get(key);if(value)headers.set(key,value);}
  // Laravel treats this as its own server-side request; CSRF still validates the session/token pair.
  let body:Uint8Array|undefined;if(!['GET','HEAD'].includes(req.method)){const bytes=new Uint8Array(await req.arrayBuffer());if(bytes.length>262144)return NextResponse.json({message:'Payload too large'},{status:413});body=bytes;}
  const upstream=await fetch(target,{method:req.method,headers,body:body as BodyInit,redirect:'manual',cache:'no-store',signal:AbortSignal.timeout(20000)});
  const response=new NextResponse(upstream.body,{status:upstream.status,headers:{'Content-Type':upstream.headers.get('content-type')||'application/json','Cache-Control':'private, no-store','X-Content-Type-Options':'nosniff'}});
  for(const cookie of upstream.headers.getSetCookie()){
   // Bind Laravel cookies to the frontend host. Never copy its Domain attribute.
   const scoped=cookie.replace(/;\s*Domain=[^;]+/ig,'').replace(/;\s*Path=[^;]+/ig,'; Path=/');response.headers.append('Set-Cookie',scoped);
  }
  return response;
 }catch{return NextResponse.json({message:'Không kết nối được máy chủ CMS.'},{status:502});}
}
export {proxy as GET,proxy as POST,proxy as PATCH,proxy as DELETE};
