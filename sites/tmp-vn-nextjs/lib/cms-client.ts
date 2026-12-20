export class CmsError extends Error{constructor(message:string,public status:number,public errors?:Record<string,string[]>){super(message);}}
export async function cmsRequest<T=any>(path:string,options:{method?:string;body?:unknown;key?:string}={}):Promise<T>{
 const method=options.method||'GET';
 if(method!=='GET')await csrf();
 const headers:Record<string,string>={Accept:'application/json'};
 if(method!=='GET'){headers['Content-Type']='application/json';const raw=document.cookie.split('; ').find(x=>x.startsWith('XSRF-TOKEN='))?.slice(11);if(raw)headers['X-XSRF-TOKEN']=decodeURIComponent(raw);}
 if(options.key)headers['Idempotency-Key']=options.key;
 const response=await fetch('/api/cms/'+path,{method,headers,credentials:'same-origin',cache:'no-store',body:options.body===undefined?undefined:JSON.stringify(options.body)});
 const payload=await response.json().catch(()=>({message:'Phản hồi CMS không hợp lệ.'}));
 if(!response.ok)throw new CmsError(payload.message||payload.error?.message||'Không thể thực hiện yêu cầu.',response.status,payload.errors||payload.error?.field_errors);
 return payload;
}
async function csrf(){const r=await fetch('/api/cms/csrf-cookie',{credentials:'same-origin',cache:'no-store'});if(!r.ok)throw new CmsError('Không khởi tạo được phiên bảo mật CMS.',r.status);}
