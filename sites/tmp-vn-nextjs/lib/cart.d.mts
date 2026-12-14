export function money(value:number):string;
export function quantity(value:unknown):number;
export function addItem<T extends {id:string;qty:number}>(cart:T[],item:T):T[];
export function totals(cart:{price:number;qty:number}[]):{subtotal:number;shipping:number;total:number};
export function validPhone(phone:string):boolean;
