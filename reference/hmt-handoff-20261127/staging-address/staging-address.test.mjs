import assert from 'node:assert/strict';
import test from 'node:test';
import { pathToFileURL } from 'node:url';
import { resolve } from 'node:path';

const sessionPath = process.env.HMT_FIELD_SESSION;
assert.ok(sessionPath, 'HMT_FIELD_SESSION must point to the locally patched session.mjs');
const { permits, stagingOrigin, stagingPilotTargets, visualTargets } = await import(pathToFileURL(resolve(sessionPath)));

const stage = 'stage-pilot';
const hearing = stagingPilotTargets['hearing-en'];
const cases = [
  ['EN hearing', hearing, 'GET', true, 'document', stage, true],
  ['TR hearing', stagingPilotTargets['hearing-tr'], 'GET', true, 'document', stage, true],
  ['EN restaurants', stagingPilotTargets['restaurants-en'], 'GET', true, 'document', stage, true],
  ['HTTPS asset', stagingOrigin+'/wp-content/plugins/example/view.css', 'GET', false, 'stylesheet', stage, true],
  ['old address denied by new profile', visualTargets['home-en'], 'GET', true, 'document', stage, false],
  ['old asset denied by new profile', 'https://hellomyturkiye.com/hmt-test/wp-includes/a.js', 'GET', false, 'script', stage, false],
  ['HTTP blocked', hearing.replace('https:', 'http:'), 'GET', true, 'document', stage, false],
  ['unapproved navigation', hearing.replace('hearing_aids', 'hospital'), 'GET', true, 'document', stage, false],
  ['additional query rejected', hearing+'&preview=1', 'GET', true, 'document', stage, false],
  ['POST rejected', hearing, 'POST', true, 'document', stage, false],
  ['fetch rejected', stagingOrigin+'/wp-content/plugins/example/view.css', 'GET', false, 'fetch', stage, false],
  ['legacy profile unchanged', visualTargets['home-en'], 'GET', true, 'document', false, true],
  ['new address denied by legacy profile', hearing, 'GET', true, 'document', false, false],
];
for (const [name, url, verb, navigation, type, scope, expected] of cases) {
  test(name, () => assert.equal(permits(url, verb, navigation, type, scope), expected));
}
