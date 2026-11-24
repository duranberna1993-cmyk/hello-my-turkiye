// Read-only Chromium checks of a small, explicit list of public HMT URLs.
const { readFileSync, writeFileSync } = require('node:fs');
const { chromium, request } = require('playwright');

const [base, seedFile, output] = process.argv.slice(2);
const environments = ['https://hellomyturkiye.com/', 'https://hellomyturkiye.com/hmt-test/'];
if (!environments.includes(base) || !seedFile || !output) {
    throw new Error('Usage: node browser-audit.cjs BASE SEEDS_FILE OUTPUT_JSON');
}
const root = new URL(base);
const replay = process.env.HMT_AUDIT_VERIFIED_PROXY === '1';
const widths = [1440, 768, 390, 320];
const fontHosts = new Set(['fonts.googleapis.com', 'fonts.gstatic.com']);

function inScope(url) {
    if (url.origin !== root.origin || url.username || url.password
        || /\/(?:wp-admin(?:\/|$)|wp-login\.php|xmlrpc\.php)/.test(url.pathname)) {
        return false;
    }
    return root.pathname === '/'
        ? url.pathname !== '/hmt-test' && !url.pathname.startsWith('/hmt-test/')
        : url.pathname.startsWith(root.pathname);
}

function collectLayout() {
    const displayed = element => {
        const rect = element.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0 && getComputedStyle(element).visibility !== 'hidden';
    };
    const font = selector => {
        const element = [...document.querySelectorAll(selector)].find(displayed);
        return element ? getComputedStyle(element).fontFamily : null;
    };
    const consent = document.querySelector('.cmplz-cookiebanner:not(.cmplz-dismissed)');
    return {
        overflow: Math.max(0, document.documentElement.scrollWidth - innerWidth),
        h1: [...document.querySelectorAll('h1')].map(node => ({
            text: node.textContent.trim(),
            visible: displayed(node),
        })),
        fonts: {
            body: font('body'),
            heading: font('main h1, main h2'),
            paragraph: font('main p'),
            control: font('main button, main select'),
            footer: font('footer a'),
        },
        centralTypography: Boolean(document.getElementById('hmt-registry-typography-css')),
        consentRight: consent && displayed(consent) ? consent.getBoundingClientRect().right : null,
        imagesWithLoadErrors: [...document.images].filter(image =>
            displayed(image) && image.complete && image.currentSrc && !image.naturalWidth).length,
    };
}

async function checkPlanner(page, url) {
    if (!url.pathname.endsWith('/sehirler/zonguldak/') || url.searchParams.get('hmt_konu') !== 'holiday_planner') {
        return null;
    }
    const ready = await page.locator('.hmtz-planner[data-hmtz-ready="1"]').count();
    if (!ready) {
        return { ready: false };
    }
    const days = [];
    for (const value of ['1', '30']) {
        await page.locator('#hmtZDays').selectOption(value);
        await page.locator('#hmtZCreatePlanBtn').evaluate(button => button.click());
        days.push(await page.locator('#hmtZPlanResult .hmtz-day').count());
    }
    return { ready: true, days, passed: days[0] === 1 && days[1] === 30 };
}

async function run() {
    const seeds = [...new Set(readFileSync(seedFile, 'utf8').split(/\r?\n/)
        .map(line => line.trim()).filter(line => line && !line.startsWith('#'))
        .map(line => new URL(line, root).href))];
    if (!seeds.length || seeds.length > 12 || seeds.some(seed => !inScope(new URL(seed)))) {
        throw new Error('Use 1–12 public URLs from the selected environment');
    }
    if (replay && !process.env.HTTPS_PROXY) {
        throw new Error('Verified proxy mode requires HTTPS_PROXY and a trusted CA');
    }
    const upstream = replay ? await request.newContext({ proxy: { server: process.env.HTTPS_PROXY } }) : null;
    const browser = await chromium.launch({ executablePath: process.env.HMT_AUDIT_CHROMIUM || undefined });
    const results = { base, startedUtc: new Date().toISOString(), network: replay ? 'verified_proxy' : 'direct', rows: [] };
    try {
        const context = await browser.newContext({ serviceWorkers: 'block' });
        const responses = new Map();
        await context.route('**/*', async route => {
            const current = route.request();
            const url = new URL(current.url());
            if (current.method() !== 'GET' || (!inScope(url)
                && (url.protocol !== 'https:' || !fontHosts.has(url.hostname)))) {
                await route.abort('blockedbyclient');
                return;
            }
            if (!upstream) {
                await route.continue();
                return;
            }
            try {
                if (!responses.has(url.href)) {
                    const response = await upstream.get(url.href, {
                        headers: { 'user-agent': current.headers()['user-agent'] },
                        maxRedirects: 0,
                        timeout: 18000,
                    });
                    try {
                        const headers = response.headers();
                        for (const name of ['set-cookie', 'content-encoding', 'content-length', 'transfer-encoding']) {
                            delete headers[name];
                        }
                        const payload = { status: response.status(), headers, body: await response.body() };
                        if (payload.status < 400) {
                            responses.set(url.href, payload);
                        }
                        await route.fulfill(payload);
                    } finally {
                        await response.dispose();
                    }
                } else {
                    await route.fulfill(responses.get(url.href));
                }
            } catch {
                await route.abort('failed').catch(() => {});
            }
        });

        for (const seed of seeds) {
            for (const width of widths) {
                const page = await context.newPage();
                const row = { url: seed, width, consoleErrors: [], failingAssets: [] };
                page.on('pageerror', error => row.consoleErrors.push(error.message.slice(0, 250)));
                page.on('response', response => {
                    const asset = new URL(response.url());
                    if (inScope(asset) && response.status() >= 400) {
                        row.failingAssets.push([response.status(), asset.pathname]);
                    }
                });
                try {
                    await page.setViewportSize({ width, height: 900 });
                    const response = await page.goto(seed, { waitUntil: 'load', timeout: 40000 });
                    row.http = response?.status() ?? null;
                    if (row.http === 200) {
                        row.layout = await page.evaluate(collectLayout);
                        row.planner = await checkPlanner(page, new URL(seed));
                    }
                } catch (error) {
                    row.error = error.message.split('\n')[0];
                } finally {
                    await page.close();
                }
                results.rows.push(row);
                writeFileSync(output, JSON.stringify(results, null, 2) + '\n');
                if ([429, 503].includes(row.http)) {
                    return;
                }
            }
        }
    } finally {
        await browser.close();
        await upstream?.dispose();
    }
}

run().catch(error => {
    console.error(error.message);
    process.exitCode = 1;
});
