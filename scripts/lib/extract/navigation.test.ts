import { test } from 'node:test';
import assert from 'node:assert/strict';
import { loadPage } from './dom.ts';
import { extractNavigation, fixtureFor, routeFor } from './navigation.ts';

const nav = extractNavigation();
const PREFIX = 'gigastack-technology-service-';
const slugOf = (href: string) => href.slice(PREFIX.length, -'.html'.length);

test('mega menu has 5 pillars and 27 sub-services', () => {
  assert.equal(nav.megaMenu.pillars.length, 5);
  assert.equal(
    nav.megaMenu.pillars.reduce((n, p) => n + p.children.length, 0),
    27,
  );
});

test('sub-service hrefs equal the 404 nav links as /services/<pillar>/<slug>', () => {
  const doc = loadPage('gigastack-technology-404.html');
  const expected = [...doc.querySelectorAll('.site-header .mega-col')].flatMap((col) => {
    const pillar = slugOf(col.querySelector('a.mega-title')!.getAttribute('href')!);
    return [...col.querySelectorAll('.mega-list a')].map((a) => `/services/${pillar}/${slugOf(a.getAttribute('href')!)}`);
  });
  const actual = nav.megaMenu.pillars.flatMap((p) => p.children.map((c) => c.href));
  assert.equal(expected.length, 27);
  assert.deepEqual(actual, expected);
});

test('pillar hrefs are /services/<pillar>', () => {
  assert.deepEqual(
    nav.megaMenu.pillars.map((p) => p.href),
    ['web-design', 'web-development', 'digital-marketing', 'branding', 'mobile-app-development'].map((s) => `/services/${s}`),
  );
});

test('legal links are privacy and terms', () => {
  assert.deepEqual(
    nav.legal.map((l) => l.href),
    ['/privacy-policy', '/terms'],
  );
});

test('header items follow the main nav, Services as the mega menu', () => {
  assert.deepEqual(
    nav.header.items.map((i) => [i.label, i.href, i.display]),
    [
      ['Services', '/services', 'mega'],
      ['Case Studies', '/case-studies', 'link'],
      ['Insights', '/insights', 'link'],
      ['About Us', '/about', 'link'],
      ['Contact Us', '/contact', 'link'],
    ],
  );
});

test('routeFor maps every reference file to its website route', () => {
  assert.equal(routeFor('gigastack-technology-home.html'), '/');
  assert.equal(routeFor('gigastack-technology-thank-you.html'), '/contact/thank-you');
  assert.equal(routeFor('gigastack-technology-service-branding.html'), '/services/branding');
  assert.equal(routeFor('gigastack-technology-service-cms.html'), '/services/web-development/cms');
  assert.equal(routeFor('gigastack-technology-case-study-d2c-skincare.html'), '/case-studies/d2c-skincare');
  assert.equal(routeFor('gigastack-technology-insight-service-pages.html'), '/insights/service-pages');
  assert.equal(routeFor('gigastack-technology-404.html'), '/404');
  assert.throws(() => routeFor('index.html'));
});

test('navigation feeds no page-level fixture', () => {
  assert.equal(fixtureFor('gigastack-technology-404.html'), null);
});
