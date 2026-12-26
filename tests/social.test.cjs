const test=require('node:test');
const assert=require('node:assert/strict');
const {score,fold}=require('../public/assets/js/social.js');

test('Taste Match rounds rings first; missing denominator stays unknown',()=>{
 const a={genre:['Pop'],artists:['A'],tracks:[1,2,3]};
 const b={...a,tracks:[2,3]};
 assert.equal(score(a,b).total,89);
 assert.equal(score({...a,genre:[]},{...b,genre:[]}).total,null);
 assert.equal(fold('Đông Thuỷ'),'dong thuy');
});
