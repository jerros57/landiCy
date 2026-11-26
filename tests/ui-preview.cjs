// SPDX-License-Identifier: AGPL-3.0-or-later
const fs = require('fs');
const path = require('path');
const http = require('http');
const assert = require('node:assert/strict');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const root = path.resolve(__dirname, '..');
const fixtures = path.resolve(process.env.LANDICY_UI_FIXTURES);
const output = path.resolve(process.env.LANDICY_UI_OUTPUT);
const pages = ['index.html', 'contacto.html', 'recursos.html'];
const errors = [];
let checks = 0;
let privateRequests = 0;
function check(value, label) {
  assert.ok(value, label);
  checks++;
  console.log('PASS ' + label);
}
let admin = fs.readFileSync(process.env.LANDICY_EDITOR_FIXTURE, 'utf8').replaceAll('id=4', 'id=3');
admin = admin.replace(/(<script id="imported-model"[^>]*>)(.*?)(<\/script>)/s, (_, start, json, end) => {
  const model = JSON.parse(json);
  model.site = 3;
  model.path = 'index.html';
  model.pages = pages.map(file => ({ path: file, title: file, slug: file.slice(0, -5) }));
  model.images = ['img/logo-herux.png', 'img/logo-herux-white.png', 'img/herux-footer-mark.png'];
  return start + JSON.stringify(model) + end;
});
const policy = "sandbox allow-scripts; default-src 'none'; script-src 'nonce-fixture-preview-064'; style-src 'unsafe-inline'; img-src data:; font-src data:; connect-src 'none'; base-uri 'none'; form-action 'none'; frame-src 'none'; frame-ancestors 'self'";
const server = http.createServer((request, response) => {
  const url = new URL(request.url, 'http://localhost');
  if (url.pathname.startsWith('/assets/')) {
    const name = path.basename(url.pathname);
    if (!/^[a-z-]+\.(js|css|svg)$/.test(name)) { response.writeHead(404); response.end(); return; }
    response.setHeader('Content-Type', name.endsWith('.js') ? 'text/javascript' : name.endsWith('.css') ? 'text/css' : 'image/svg+xml');
    response.end(fs.readFileSync(path.join(root, 'public_html/landicy-admin/assets', name)));
    return;
  }
  if (url.searchParams.get('action') === 'import-live') {
    const file = url.searchParams.get('file');
    if (!pages.includes(file)) { response.writeHead(404); response.end(); return; }
    response.setHeader('Content-Type', 'text/html; charset=utf-8');
    response.setHeader('Content-Security-Policy', policy);
    response.end(fs.readFileSync(path.join(fixtures, file)));
    return;
  }
  if (url.searchParams.get('action') === 'import-file') {
    const file = url.searchParams.get('file');
    if (!pages.includes(file)) { privateRequests++; response.writeHead(403); response.end(); return; }
    response.setHeader('Content-Type', 'text/html; charset=utf-8');
    response.end(fs.readFileSync(path.join(fixtures, file), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ''));
    return;
  }
  if (url.pathname === '/favicon.ico') { response.writeHead(204); response.end(); return; }
  response.setHeader('Content-Type', 'text/html; charset=utf-8');
  response.end(admin);
});

async function run() {
  fs.mkdirSync(output, { recursive: true });
  await new Promise(resolve => server.listen(18959, '127.0.0.1', resolve));
  const browser = await chromium.launch({ executablePath: process.env.BROWSER_EXECUTABLE, headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 1500, height: 1000 } });
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('http://127.0.0.1:18959/');
    await page.frameLocator('#imported-canvas').locator('h1').waitFor();
    await page.getByRole('button', { name: 'Vista previa con JS', exact: true }).click();
    const preview = page.frameLocator('#imported-preview-frame');
    await preview.locator('.h-mosaic').waitFor();
    const settle = () => preview.locator('body').evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    await settle();
    check(await preview.locator('.logo-img').getAttribute('data-lcy-preview-asset') === 'img/logo-herux.png', 'Light header logo uses its declared asset');
    check(await preview.locator('.footer-logo-img').getAttribute('data-lcy-preview-asset') === 'img/herux-footer-mark.png', 'Legacy theme preserves the fixed white footer logo');
    for (const selector of ['.logo-img', '.footer-logo-img']) {
      await preview.locator(selector).evaluate(image => image.decode());
      check(await preview.locator(selector).evaluate(image => image.naturalWidth > 0), 'Logo renders ' + selector);
    }
    await preview.locator('body').evaluate(() => document.fonts.ready);
    check(await preview.locator('body').evaluate(() => [...document.fonts].every(font => font.status === 'loaded')), 'Local typography and brand icons load');
    await page.screenshot({ path: path.join(output, 'preview-desktop.png') });
    await preview.locator('#theme-toggle').click();
    await settle();
    await preview.locator('.logo-img').evaluate(image => image.decode());
    check(await preview.locator('.logo-img').evaluate(image => image.getAttribute('src') === image.getAttribute('data-lcy-dark-src') && image.naturalWidth > 0), 'Dark header logo loads');
    check(await preview.locator('.footer-logo-img').getAttribute('data-lcy-preview-asset') === 'img/herux-footer-mark.png', 'Footer remains white in dark mode');
    await preview.locator('#theme-toggle').click();
    await settle();
    check(await preview.locator('.footer-logo-img').getAttribute('data-lcy-preview-asset') === 'img/herux-footer-mark.png', 'Footer remains white after returning to light');
    const safety = await preview.locator('body').evaluate(async body => {
      let parentBlocked = false;
      let networkBlocked = false;
      try { parent.document.body.dataset.escaped = 'yes'; } catch { parentBlocked = true; }
      try { await fetch('https://external.invalid/not-in-copy'); } catch { networkBlocked = true; }
      localStorage.setItem('synthetic-test', 'yes');
      const header = await (await fetch('null/components/header.html')).text();
      const css = await fetch('css/styles.css');
      const cssText = await css.text();
      const image = document.createElement('img');
      image.id = 'proxy-logo-test';
      image.src = '?action=import-file&id=3&file=img%2Flogo-herux.png';
      body.append(image);
      return { parentBlocked, networkBlocked, memory: localStorage.getItem('synthetic-test'), component: header.includes('data:image/png;base64,'), cssType: css.headers.get('Content-Type'), cssFont: cssText.includes('data:font/woff2;base64,') };
    });
    await settle();
    await preview.locator('#proxy-logo-test').evaluate(image => image.decode());
    check(await preview.locator('#proxy-logo-test').getAttribute('data-lcy-preview-asset') === 'img/logo-herux.png', 'Images inserted with private proxy URLs resolve without cookies');
    check(safety.parentBlocked && await page.locator('body').getAttribute('data-escaped') === null, 'Opaque preview cannot access the administrator');
    check(safety.networkBlocked, 'External fetch remains blocked');
    check(safety.memory === 'yes', 'Ephemeral sandbox storage works');
    check(safety.component, 'Fetched components embed their logos on demand');
    check(safety.cssType.startsWith('text/css') && safety.cssFont, 'Fetched CSS embeds its local fonts with correct MIME type');
    await preview.getByRole('link', { name: 'Blog', exact: true }).click();
    await preview.locator('.resource-card').first().waitFor();
    check(await page.locator('#imported-preview-frame').getAttribute('src').then(src => src.includes('file=recursos.html')), 'Preview navigates between attached pages');
    await preview.getByRole('link', { name: 'Consultoría', exact: true }).click();
    await preview.locator('#servicios').waitFor();
    await preview.locator('body').evaluate(() => document.fonts.ready);
    await settle();
    check(await page.locator('#imported-preview-frame').getAttribute('src').then(src => src.includes('file=index.html') && src.endsWith('#servicios')), 'Cross-page links preserve the requested section');
    const source = await page.locator('#imported-preview-frame').getAttribute('src');
    await preview.locator('body').evaluate(() => parent.postMessage({ type: 'landicy-preview-page', path: '../config.php', hash: '#invalid' }, '*'));
    await settle();
    check(await page.locator('#imported-preview-frame').getAttribute('src') === source, 'Parent refuses paths outside the attached page list');
    await page.getByRole('button', { name: 'Volver a editar', exact: true }).click();
    for (const [mode, width] of [['mobile', 390], ['tablet', 768]]) {
      await page.locator('#imported-' + mode).click();
      await page.getByRole('button', { name: 'Vista previa con JS', exact: true }).click();
      await preview.locator('.h-mosaic').waitFor();
      check(Math.abs((await page.locator('#imported-preview-frame').boundingBox()).width - width) <= 1, 'Preview respects ' + mode + ' viewport');
      check(await preview.locator('body').evaluate(body => body.scrollWidth <= innerWidth + 1), 'Preview has no horizontal overflow at ' + width);
      if (mode === 'mobile') await page.screenshot({ path: path.join(output, 'preview-mobile.png') });
      await page.getByRole('button', { name: 'Volver a editar', exact: true }).click();
    }
    check(privateRequests === 0, 'Opaque preview makes no authenticated resource requests');
    check(errors.length === 0, 'No JavaScript errors in editor or preview');
    fs.writeFileSync(path.join(output, 'PREVIEW-RESULTS.json'), JSON.stringify({ checks, errors, opaque_origin: true, privateRequests }, null, 2));
  } finally {
    await browser.close();
    server.close();
  }
}
run().catch(error => { console.error(error); server.close(); process.exitCode = 1; });
