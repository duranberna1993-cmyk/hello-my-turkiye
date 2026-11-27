import assert from 'node:assert/strict';
import {test} from 'node:test';
import {permits,restaurantTargets,visualTargets} from './session.mjs';
test('restaurant baseline opens only the two exact staging GET routes in its own mode',()=>{
  for (const url of Object.values(restaurantTargets)) {
    assert.ok(permits(url,'GET',true,'document',true));
    assert.equal(permits(url,'GET',true,'document'),false);
    assert.equal(permits(url,'POST',true,'document',true),false);
    assert.equal(permits(url+'&other=1','GET',true,'document',true),false);
    assert.equal(permits(url.replace('/hmt-test',''),'GET',true,'document',true),false);
  }
  assert.equal(permits(visualTargets['dentistry-en'],'GET',true,'document',true),false);
  for(const topic of ['holiday_planner','hospitals','education']) {
    assert.equal(permits(visualTargets['home-tr']+'?hmt_konu='+topic,'GET',true,'document',true),false);
  }
});
