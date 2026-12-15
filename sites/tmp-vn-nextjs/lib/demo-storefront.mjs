// Replace each demo section completely once CMS publishes that section.
export function withDemoSections(live,demo){
 const products=live.products.length?live.products:demo.products;
 const articles=live.content.filter(c=>c.type==='article');
 return {...live,products,categories:live.products.length||live.categories.length?live.categories:demo.categories,
 content:articles.length?live.content:[...live.content,...demo.content.filter(c=>!live.content.some(x=>x.slug===c.slug))]};
}
