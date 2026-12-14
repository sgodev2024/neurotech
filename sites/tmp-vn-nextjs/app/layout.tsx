import type {Metadata} from 'next';
import './globals.css';
export const metadata:Metadata={title:'Dược phẩm Thái Minh',description:'Dược phẩm Thái Minh – Tiên phong khoa học, chăm sóc trọn đời',robots:{index:false,follow:false}};
export default function RootLayout({children}:{children:React.ReactNode}) {return <html lang="vi" data-scroll-behavior="smooth"><body>{children}</body></html>;}
