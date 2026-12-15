import type {Metadata} from 'next';
import './globals.css';
export const metadata:Metadata={title:'Neurotech Care',description:'Neurotech Care — Japan premium for a better life',icons:{icon:'/brand/icon-48.png',apple:'/brand/icon-180.png'},robots:{index:false,follow:false}};
export default function RootLayout({children}:{children:React.ReactNode}) {return <html lang="vi" data-scroll-behavior="smooth"><body>{children}</body></html>;}
