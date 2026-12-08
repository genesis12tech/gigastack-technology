import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
  auditPage,
  extractImages,
  groupTemplates,
  renderWebsiteAudit,
} from './website-audit.ts';

// 1x1 images: real bytes so the hash is computed over decoded data.
const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
const JPG = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

const page = (body: string) => `<!doctype html><html><head><title>T</title></head><body>${body}</body></html>`;

test('extracts img src and inline style url() images', () => {
  const html = page(
    `<img src="data:image/png;base64,${PNG}" alt=""><div style="background:url(data:image/jpeg;base64,${JPG})"></div>`,
  );
  const images = extractImages(html);
  assert.equal(images.length, 2);
  assert.deepEqual(images.map((i) => i.ext).sort(), ['jpg', 'png']);
  for (const i of images) assert.match(i.hash, /^[0-9a-f]{16}$/);
});

test('extracts images from <style> blocks', () => {
  const html = `<html><head><style>.h{background:url("data:image/png;base64,${PNG}")}</style></head><body></body></html>`;
  assert.equal(extractImages(html).length, 1);
});

test('dedupes identical images across pages', () => {
  const html = page(`<img src="data:image/png;base64,${PNG}"><img src="data:image/png;base64,${PNG}">`);
  const images = extractImages(html);
  assert.equal(images.length, 1);
  assert.equal(images[0].occurrences, 2);
});

test('collects h1-h3 in document order', () => {
  const a = auditPage('x.html', page('<h2>B</h2><h1>A</h1><h4>skip</h4><h3>C</h3>'));
  assert.deepEqual(a.headings, [
    { level: 2, text: 'B' },
    { level: 1, text: 'A' },
    { level: 3, text: 'C' },
  ]);
});

test('classifies links', () => {
  const a = auditPage('x.html', page('<a href="/about">About</a><a href="#x">Skip</a><a href="https://example.com">Ext</a>'));
  assert.deepEqual(
    a.links.map((l) => [l.href, l.internal]),
    [['/about', true], ['#x', true], ['https://example.com', false]],
  );
});

test('counts data attributes', () => {
  const a = auditPage('x.html', page('<div data-theme="a"></div><div data-theme="b" data-consent></div>'));
  assert.deepEqual(a.dataAttributes, { 'data-consent': 1, 'data-theme': 2 });
});

test('records scripts and their inline size', () => {
  const a = auditPage('x.html', page('<script src="/a.js"></script><script>let x=1;</script>'));
  assert.deepEqual(a.scripts, [{ src: '/a.js' }, { inlineBytes: 8 }]);
});

test('groups template variants', () => {
  const groups = groupTemplates(['service-a.html', 'service-b.html', 'about.html']);
  assert.equal(groups.get('service-a.html'), 'service');
  assert.equal(groups.get('service-b.html'), 'service');
  assert.equal(groups.get('about.html'), 'about');
});

test('render is deterministic', () => {
  const p1 = auditPage('b.html', page(`<h1>B</h1><img src="data:image/png;base64,${PNG}">`));
  const p2 = auditPage('a.html', page('<h1>A</h1>'));
  const out1 = renderWebsiteAudit([p1, p2]);
  assert.equal(out1, renderWebsiteAudit([p2, p1]));
  assert.ok(out1.indexOf('## a.html') < out1.indexOf('## b.html'));
});

test('ignores the site prefix that every page but index.html shares', () => {
  const g = groupTemplates(['site-about.html', 'site-home.html', 'index.html']);
  assert.deepEqual([...g.values()], ['about', 'home', 'index']);
});

test('keeps service variants of different lengths in one group', () => {
  const g = groupTemplates(['site-service-cms.html', 'site-service-web-design.html', 'site-service-web-dev.html', 'site-about.html']);
  assert.deepEqual([...g.values()], ['service', 'service', 'service', 'about']);
});

test('separates a list page from its two-word detail family', () => {
  const g = groupTemplates(['site-case-studies.html', 'site-case-study-a.html', 'site-case-study-b.html', 'site-about.html']);
  assert.deepEqual([...g.values()], ['case-studies', 'case-study', 'case-study', 'about']);
});

test('names a single-page group by its full name', () => {
  const g = groupTemplates(['site-thank-you.html', 'site-about.html']);
  assert.deepEqual([...g.values()], ['thank-you', 'about']);
});
