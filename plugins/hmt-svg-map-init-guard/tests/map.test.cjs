const assert = require('node:assert/strict');
const path = require('node:path');
const { before, after, test } = require('node:test');
const { chromium } = require(process.env.HMT_PLAYWRIGHT_MODULE || 'playwright');

const original = path.resolve(__dirname, '../reference/interactive-map.original.js');
const candidate = path.resolve(__dirname, '../assets/interactive-map.js');
const config = {
    map: 'turkey', map_zoom: 'true', map_multiselect: 'true', map_tooltip: 'false',
    map_background_color: '#1a1a1a', map_border_color: '#cccccc', map_border_opacity: '0.25',
    map_border_width: '1', map_color: '#ffffff', map_region_hover_color: '#dd3333',
    map_selected_color: '#e31e24'
};

let browser;
before(async () => {
    for (const name of ['HMT_JQUERY_FILE', 'HMT_JQVMAP_FILE']) assert.ok(process.env[name], name);
    browser = await chromium.launch({
        executablePath: process.env.HMT_CHROMIUM || undefined,
        proxy: { server: 'http://127.0.0.1:1' }
    });
});
after(async () => { await browser?.close(); });

async function fixture(t, { html = '<div id="vmap"></div>', data = true, invalidSize = false } = {}) {
    const context = await browser.newContext({ viewport: { width: 390, height: 780 }, serviceWorkers: 'block' });
    t.after(() => context.close());
    await context.route('**/*', route => route.abort());
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });
    await page.setContent('<style>body{margin:0} #vmap{width:100vw;height:300px}</style>' + html);
    await page.addScriptTag({ path: process.env.HMT_JQUERY_FILE });
    await page.addScriptTag({ path: process.env.HMT_JQVMAP_FILE });
    await page.evaluate(({ config, data, invalidSize }) => {
        window.interactivemap = config;
        if (data) {
            jQuery.fn.vectorMap('addMap', 'turkey_en', {
                width: invalidSize ? Infinity : 100,
                height: 50,
                paths: {
                    a: { name: 'Fixture A', path: 'M1,1 L49,1 L49,49 L1,49 Z' },
                    b: { name: 'Fixture B', path: 'M51,1 L99,1 L99,49 L51,49 Z' }
                }
            });
        }
        window.originalOptions = [];
        const vectorMap = jQuery.fn.vectorMap;
        jQuery.fn.vectorMap = function (options) {
            window.originalOptions.push(options);
            return vectorMap.apply(this, arguments);
        };
        window.regions = [];
    }, {config, data, invalidSize});
    return { page, errors };
}

async function run(page, source = candidate) {
    await page.addScriptTag({path: source});
    await page.evaluate(() => new Promise(resolve => jQuery(() => setTimeout(resolve, 0))));
}

async function dimensions(page, width) {
    await page.waitForFunction(expected => document.querySelector('#vmap svg')?.getAttribute('width') === String(expected), width);
    return page.locator('#vmap svg').evaluate(svg => ({
        width: svg.getAttribute('width'),
        height: svg.getAttribute('height'),
        transform: svg.querySelector('g').getAttribute('transform')
    }));
}

test('original reproduces invalid SVG and guarded initializer skips absent container', async t => {
    const old = await fixture(t, {html: '<main>Without map</main>'});
    await run(old.page, original);
    assert.ok(old.errors.some(message => /undefined/.test(message)));
    assert.ok(old.errors.some(message => /NaN/.test(message)));
    const guard = await fixture(t, {html: '<main>Without map</main>'});
    await run(guard.page);
    assert.equal(await guard.page.evaluate(() => originalOptions.length), 0);
    assert.deepEqual(guard.errors, []);
});

test('valid container keeps original options, drawing, click and zoom', async t => {
    const old = await fixture(t);
    const guard = await fixture(t);
    await run(old.page, original);
    await run(guard.page);
    assert.deepEqual(await guard.page.evaluate(() => originalOptions), await old.page.evaluate(() => originalOptions));
    assert.deepEqual(await dimensions(guard.page, 390), await dimensions(old.page, 390));
    for (const f of [old, guard]) {
        await f.page.evaluate(() => jQuery('#vmap').on('regionClick.jqvmap', (_event, code) => window.regions.push(code)));
        await f.page.locator('#vmap path').first().click();
        assert.deepEqual(await f.page.evaluate(() => ({regions, selected: jQuery('#vmap').data('mapObject').selectedRegions})),
            {regions: ['a'], selected: ['a']});
        await f.page.locator('.jqvmap-zoomin').click();
        assert.ok(await f.page.evaluate(() => jQuery('#vmap').data('mapObject').zoomCurStep > 1));
        assert.deepEqual(f.errors, []);
    }
    assert.deepEqual(await dimensions(guard.page, 390), await dimensions(old.page, 390));
});

test('duplicate targets, missing map data and non-finite map data do not initialize', async t => {
    for (const options of [{html: '<div id="vmap"></div><div id="vmap"></div>'}, {data: false}, {invalidSize: true}]) {
        const {page, errors} = await fixture(t, options);
        await run(page);
        assert.equal(await page.evaluate(() => originalOptions.length), 0);
        assert.deepEqual(errors, []);
    }
});

test('hidden, zero-sized, and visibility-hidden containers wait then initialize once', async t => {
    for (const mode of ['display', 'zero', 'visibility']) {
        const style = {display: 'display:none', zero: 'width:0;height:0', visibility: 'visibility:hidden'}[mode];
        const {page, errors} = await fixture(t, {html: '<div id="wrapper"><div id="vmap"></div></div>'});
        await page.locator(mode === 'zero' ? '#vmap' : '#wrapper').evaluate((node, css) => { node.style.cssText = css; }, style);
        await run(page);
        await run(page);
        assert.equal(await page.evaluate(() => originalOptions.length), 0);
        await page.locator(mode === 'zero' ? '#vmap' : '#wrapper').evaluate(node => { node.style.cssText = ''; });
        await dimensions(page, 390);
        await run(page);
        assert.equal(await page.evaluate(() => originalOptions.length), 1);
        assert.equal(await page.locator('#vmap svg').count(), 1);
        assert.deepEqual(errors, []);
    }
});

test('repeating initializer on valid map keeps original instance and responsive behavior', async t => {
    const {page, errors} = await fixture(t);
    await run(page);
    await page.evaluate(() => { window.instance = jQuery('#vmap').data('mapObject'); });
    await run(page);
    for (const width of [1440, 768, 390]) {
        await page.setViewportSize({width, height: 800});
        const svg = await dimensions(page, width);
        assert.equal(svg.height, '300');
        assert.doesNotMatch(svg.transform, /NaN|undefined|Infinity/);
    }
    assert.ok(await page.evaluate(() => instance === jQuery('#vmap').data('mapObject')));
    assert.equal(await page.evaluate(() => originalOptions.length), 1);
    assert.deepEqual(errors, []);
});
