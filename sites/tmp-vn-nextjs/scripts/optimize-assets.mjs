import fs from 'node:fs/promises';
import sharp from 'sharp';
const root=new URL('../public/assets/',import.meta.url);let before=0,after=0,count=0;
for(const name of await fs.readdir(root)){
 if(!/\.(webp|jpe?g|png)$/i.test(name))continue;
 const url=new URL(name,root),input=await fs.readFile(url);before+=input.length;
 if(input.length<180000){after+=input.length;continue;}
 try{const image=sharp(input,{limitInputPixels:150000000}).rotate().resize({width:2200,height:4400,fit:'inside',withoutEnlargement:true});const output=await (/\.webp$/i.test(name)?image.webp({quality:83,effort:4}):/\.png$/i.test(name)?image.png({compressionLevel:9,palette:true,quality:90}):image.jpeg({quality:85,mozjpeg:true})).toBuffer();if(output.length<input.length){await fs.writeFile(url,output);after+=output.length;count++;}else after+=input.length;}catch{after+=input.length;}
}
console.log(JSON.stringify({optimized:count,beforeMB:(before/1e6).toFixed(1),afterMB:(after/1e6).toFixed(1)}));
