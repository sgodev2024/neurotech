import test from 'node:test';
import assert from 'node:assert/strict';
import {addItem,totals,quantity,validPhone} from '../lib/cart.mjs';
test('same product and variant merge; other variant stays separate',()=>{const a={id:'gold#30',price:190000,qty:2};let cart=addItem([],a);cart=addItem(cart,{...a,qty:1});cart=addItem(cart,{...a,id:'gold#120',qty:1});assert.equal(cart.length,2);assert.equal(cart[0].qty,3);});
test('shipping boundary and empty basket',()=>{assert.deepEqual(totals([]),{subtotal:0,shipping:0,total:0});assert.equal(totals([{price:499999,qty:1}]).shipping,15000);assert.equal(totals([{price:500000,qty:1}]).shipping,0);assert.equal(totals([{price:190000,qty:2}]).total,395000);});
test('quantity is bounded and integral',()=>{assert.equal(quantity(-4),1);assert.equal(quantity(200),99);assert.equal(quantity('bad'),1);assert.equal(quantity(2.9),2);});
test('checkout validates local and international Vietnamese phone numbers',()=>{assert.ok(validPhone('0912 345 678'));assert.ok(validPhone('+84912345678'));assert.equal(validPhone('123'),false);assert.equal(validPhone('099999999999'),false);});
