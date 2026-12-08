import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { JSDOM } from 'jsdom';
import { loadPage, media, txt } from './dom.ts';

const IMAGES = new URL('../../../apps/web/public/images/', import.meta.url);

test('txt keeps the curly apostrophe of the 404 heading', () => {
  const doc = loadPage('gigastack-technology-404.html');
  assert.equal(txt(doc.querySelector('h1')), 'This page isn’t available');
});

test('txt collapses ASCII whitespace runs only and keeps decoded entities and nbsp', () => {
  const doc = new JSDOM('<p id="p">  a \n\t b&nbsp;c &amp; d&#8217;s  </p>').window.document;
  assert.equal(txt(doc.getElementById('p')), 'a b\u00a0c & d\u2019s');
  assert.equal(txt(null), '');
});

test('txt trims only ASCII whitespace at the ends, keeping an edge U+00A0', () => {
  const doc = new JSDOM('<p id="p">\n&nbsp;a&nbsp; \t</p>').window.document;
  assert.equal(txt(doc.getElementById('p')), '\u00a0a\u00a0');
});

test('media of the first home <img> points at an extracted image with real dimensions', () => {
  const doc = loadPage('gigastack-technology-home.html');
  const m = media(doc.querySelector('img')!);
  assert.match(m.url, /^\/images\/[0-9a-f]{16}\.(png|jpg|webp|gif|svg)$/);
  assert.ok(m.width > 0, `width ${m.width}`);
  assert.ok(m.height > 0, `height ${m.height}`);
  assert.equal(typeof m.alt, 'string');
  assert.deepEqual(m.srcset, []);
  assert.ok(existsSync(new URL(m.url.slice('/images/'.length), IMAGES)), `${m.url} missing from apps/web/public/images`);
});

test('loadPage strips nothing: data URIs stay in the DOM for media()', () => {
  const doc = loadPage('gigastack-technology-404.html');
  assert.match(doc.querySelector('img')!.getAttribute('src') ?? '', /^data:image\//);
});
