import assert from 'node:assert/strict';
import { test } from 'node:test';
import { permits, visualTargets } from './session.mjs';

const root='https://hellomyturkiye.com';
test('only the four explicitly named documents can load', () => {
  assert.equal(Object.keys(visualTargets).length,4);
  for (const url of Object.values(visualTargets)) assert.ok(permits(url,'GET',true,'document'));
  for (const url of [
    root+'/sehirler/zonguldak/',root+'/hmt-test/',root+'/hmt-test/wp-admin/',
    visualTargets['home-tr']+'?hmt_konu=holiday_planner',
    visualTargets['home-tr']+'?hmt_konu=hospitals',
    visualTargets['dentistry-en']+'&x=1',
  ]) assert.equal(permits(url,'GET',true,'document'),false);
});
test('asset limits reject writes, AJAX, production and other hosts', () => {
  const asset=root+'/hmt-test/wp-content/plugins/hmt-central-banner/assets/banner.css';
  assert.ok(permits(asset,'GET',false,'stylesheet'));
  assert.equal(permits(asset,'POST',false,'stylesheet'),false);
  assert.equal(permits(asset,'GET',false,'xhr'),false);
  assert.equal(permits(asset.replace('/hmt-test',''),'GET',false,'stylesheet'),false);
  assert.equal(permits(asset.replace('hellomyturkiye.com','example.org'),'GET',false,'stylesheet'),false);
});
