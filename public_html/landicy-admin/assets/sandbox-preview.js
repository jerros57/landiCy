// SPDX-License-Identifier: AGPL-3.0-or-later
(() => {
  'use strict';
  const model = window.LANDICY_SNAPSHOT;
  const virtual = 'https://snapshot.invalid/';
  const panel = new URL(location.href);
  const proxy = new URL(model.prefix, panel);
  const assetNames = new Map(Object.entries(model.assets).map(([name, value]) => [value, name]));

  function resolve(input, base = model.path) {
    try {
      let value = String(input);
      if (value.startsWith('null/')) value = value.slice(4);
      const candidate = new URL(value, panel);
      if (candidate.searchParams.get('action') === 'import-file') {
        if (candidate.origin !== proxy.origin || candidate.pathname !== proxy.pathname ||
            candidate.searchParams.get('id') !== proxy.searchParams.get('id')) return null;
        return { path: candidate.searchParams.get('file'), hash: candidate.hash };
      }
      const url = new URL(value, virtual + base);
      if (url.origin !== new URL(virtual).origin && url.origin !== panel.origin) return null;
      return { path: decodeURIComponent(url.pathname.slice(1)), hash: url.hash };
    } catch {
      return null;
    }
  }

  const memory = new Map();
  const storage = {
    getItem: key => memory.get(String(key)) ?? null,
    setItem: (key, value) => memory.set(String(key), String(value)),
    removeItem: key => memory.delete(String(key)),
    clear: () => memory.clear(),
    key: index => [...memory.keys()][index] ?? null,
    get length() { return memory.size; }
  };
  for (const key of ['localStorage', 'sessionStorage']) {
    try { Object.defineProperty(window, key, { value: storage }); } catch {}
  }

  function embeddedAsset(value, base) {
    if (value.startsWith('data:')) return value;
    const target = resolve(value, base);
    return target && Object.hasOwn(model.assets, target.path) ? model.assets[target.path] : null;
  }

  function embeddedCss(value, base) {
    return value.replace(/url\(\s*(["']?)(.*?)\1\s*\)/gis, (_, quote, url) => {
      const asset = embeddedAsset(url, base);
      return asset ? `url("${asset}")` : 'none';
    });
  }

  function rewriteElement(element, base) {
    for (const attribute of ['src', 'poster', 'data-lcy-light-src', 'data-lcy-dark-src']) {
      const value = element.getAttribute(attribute);
      if (!value) continue;
      const asset = embeddedAsset(value, base);
      if (asset && asset !== value) element.setAttribute(attribute, asset);
      if (asset && attribute === 'src') element.dataset.lcyPreviewAsset = assetNames.get(asset);
    }
    if (element.hasAttribute('style')) {
      const before = element.getAttribute('style');
      const after = embeddedCss(before, base);
      if (after !== before) element.setAttribute('style', after);
    }
    if (element.tagName === 'STYLE') {
      const before = element.textContent;
      const after = embeddedCss(before, base);
      if (after !== before) element.textContent = after;
    }
    if (element.matches('link[rel~="stylesheet"]')) {
      const target = resolve(element.getAttribute('href'), base);
      if (target && Object.hasOwn(model.resources, target.path) && target.path.endsWith('.css')) {
        const style = element.ownerDocument.createElement('style');
        style.textContent = embeddedCss(model.resources[target.path], target.path);
        element.replaceWith(style);
      }
    }
  }

  function rewrite(node, base = model.path) {
    if (node.nodeType !== 1) return;
    rewriteElement(node, base);
    for (const element of node.querySelectorAll('img,source,video,style,link[rel~="stylesheet"],[style],[data-lcy-light-src],[data-lcy-dark-src]')) {
      rewriteElement(element, base);
    }
  }

  function themeVariants() {
    const root = document.documentElement.dataset.landicyTheme;
    const dark = document.body?.dataset.theme === 'dark' || root === 'dark' ||
      (root === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
    for (const image of document.querySelectorAll('img[data-lcy-light-src][data-lcy-dark-src]')) {
      const asset = embeddedAsset(image.getAttribute(dark ? 'data-lcy-dark-src' : 'data-lcy-light-src'), model.path);
      if (asset && image.getAttribute('src') !== asset) image.setAttribute('src', asset);
      if (asset) image.dataset.lcyPreviewAsset = assetNames.get(asset);
    }
  }

  // Expand only the requested resource. Images remain stored once in the resource map.
  window.fetch = async input => {
    const target = resolve(input instanceof Request ? input.url : input);
    if (!target || !Object.hasOwn(model.resources, target.path)) throw new TypeError('Solo recursos de la copia privada.');
    const css = target.path.endsWith('.css');
    let contents = model.resources[target.path];
    if (css) {
      contents = embeddedCss(contents, target.path);
    } else {
      const parsed = new DOMParser().parseFromString(contents, 'text/html');
      rewrite(parsed.documentElement, target.path);
      contents = '<!doctype html>\n' + parsed.documentElement.outerHTML;
    }
    return new Response(contents, { status: 200, headers: { 'Content-Type': css ? 'text/css; charset=utf-8' : 'text/html; charset=utf-8' } });
  };
  try { history.pushState = () => {}; history.replaceState = () => {}; } catch {}

  new MutationObserver(records => {
    for (const record of records) {
      if (record.type === 'attributes') rewrite(record.target);
      for (const node of record.addedNodes) rewrite(node);
    }
    themeVariants();
  }).observe(document.documentElement, {
    subtree: true, childList: true, attributes: true,
    attributeFilter: ['src', 'poster', 'style', 'data-lcy-light-src', 'data-lcy-dark-src', 'data-theme', 'data-landicy-theme']
  });
  rewrite(document.documentElement);
  themeVariants();

  function scrollToFragment(fragment) {
    try { document.getElementById(decodeURIComponent(fragment.slice(1)))?.scrollIntoView(); } catch {}
  }
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link) return;
    event.preventDefault();
    const target = resolve(link.getAttribute('href') || '');
    if (!target || !model.files.includes(target.path) || !/\.html?$/i.test(target.path)) return;
    if (target.hash && target.path === model.path) scrollToFragment(target.hash);
    else parent.postMessage({ type: 'landicy-preview-page', path: target.path, hash: target.hash }, '*');
  }, true);
  document.addEventListener('submit', event => event.preventDefault(), true);
  const ready = () => document.fonts.ready.then(() => scrollToFragment(location.hash));
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
  else ready();
  delete window.LANDICY_SNAPSHOT;
})();
