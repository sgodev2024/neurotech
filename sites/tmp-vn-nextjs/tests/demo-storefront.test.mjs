import test from 'node:test';
import assert from 'node:assert/strict';
import {withDemoSections} from '../lib/demo-storefront.mjs';
test('CMS sections replace demo independently without mixing demo products into a live catalogue',()=>{
 const demo={products:[{sku:'demo'}],categories:[{slug:'demo'}],content:[{type:'article',slug:'demo'}]};
 const empty={products:[],categories:[],content:[]};
 assert.deepEqual(withDemoSections(empty,demo).products,demo.products);
 const products={...empty,products:[{sku:'published'}]};
 assert.deepEqual(withDemoSections(products,demo).products,products.products);
 assert.deepEqual(withDemoSections(products,demo).content,demo.content);
 const articles={...empty,content:[{type:'article',slug:'published'}]};
 assert.deepEqual(withDemoSections(articles,demo).content,articles.content);
 assert.deepEqual(withDemoSections(articles,demo).products,demo.products);
});
