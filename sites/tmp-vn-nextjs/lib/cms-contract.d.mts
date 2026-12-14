import type {Product} from './content';
export function backendOrigin(value?:string):string|null;
export function mediaUrl(value:string,origin:string):string;
export function mapProduct(p:any,origin:string):Product;
export function isAllowedEndpoint(path:string,method:string):boolean;
export function checkoutPayload(cart:any[],fields:any,payment:string):any;
