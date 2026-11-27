import {test} from 'node:test';
import assert from 'node:assert/strict';
import {homeParityIssues} from './home-parity.mjs';

function page(lang) {
  const layer={hero:{image:'cover'},homePhotos:['1','2','3','4','5'],
    homeQuestions:Array.from({length:4},(_,i)=>lang+' '+i),
    banners:['middle','bottom'].map(placement=>({placement,businesses:[1,2,3].map(id=>({href:'/business/'+id,title:'Business '+id}))}))};
  return {initial:structuredClone(layer),rendered:structuredClone(layer)};
}
test('localized FAQs pass with identical photos and business placement',()=>{
  assert.deepEqual(homeParityIssues(page('tr'),page('en')),[]);
});
test('changed cover, reordered listings and absent profile photos block acceptance',()=>{
  const en=page('en');
  en.rendered.hero.image='other';
  en.initial.banners[0].businesses.reverse();
  en.rendered.homePhotos.pop();
  assert.deepEqual(new Set(homeParityIssues(page('tr'),en)),new Set(['home-cover-changes-after-load','home-pair-cover','home-pair-business-order','home-pair-profile-photos']));
});
test('missing rows or untranslated FAQ block acceptance',()=>{
  assert.deepEqual(homeParityIssues(page('tr'),undefined),['home-pair-incomplete']);
  assert.deepEqual(homeParityIssues(page('tr'),page('tr')),['home-pair-faq']);
});
