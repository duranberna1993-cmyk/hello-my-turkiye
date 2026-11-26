import {test} from 'node:test';
import assert from 'node:assert/strict';
import {stageRequest,affiliateHost} from './accept.mjs';
const site='https://hellomyturkiye.com',stage=site+'/hmt-test';
const doc=stage+'/sehirler/zonguldak/';
const rest=stage+'/wp-json/hmt-chat/v1/message';
test('only the staging main document, chat POST and staging static assets are reachable',()=>{
 assert.equal(stageRequest(doc,'GET','document',true),true);
 assert.equal(stageRequest(doc,'GET','document',false),false);
 assert.equal(stageRequest(doc+'?hmt_konu=holiday_planner','GET','document',true),false);
 assert.equal(stageRequest(doc.replace('/hmt-test',''),'GET','document',true),false);
 assert.equal(stageRequest(rest,'POST','fetch'),true);
 assert.equal(stageRequest(rest+'?extra=1','POST','fetch'),false);
 assert.equal(stageRequest(rest,'GET','fetch'),false);
 assert.equal(stageRequest(stage+'/wp-json/other','POST','xhr'),false);
 assert.equal(stageRequest(stage+'/wp-content/plugins/hmt-asistan-sohbet/chat.js?ver=0.1.5','GET','script'),true);
 assert.equal(stageRequest(site+'/wp-content/plugins/live.js','GET','script'),false);
 assert.equal(stageRequest(stage+'/wp-content/plugins/%2foutside.js','GET','script'),false);
});
test('affiliate acceptance requires the exact HTTPS provider and a tracked link',()=>{
 assert.equal(affiliateHost('https://www.bilet.com/?referrer=test','www.bilet.com'),true);
 assert.equal(affiliateHost('https://www.getyourguide.com/?partner_id=test','www.getyourguide.com'),true);
 for(const url of ['https://www.bilet.com/','http://www.bilet.com/?x=1','https://www.bilet.com.evil.test/?x=1','https://test@www.bilet.com/?x=1','https://www.bilet.com:500/?x=1'])
  assert.equal(affiliateHost(url,'www.bilet.com'),false);
});
