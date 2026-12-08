import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { loadSpec } from '../contracts/spec.ts';
import { loadPage, txt } from './dom.ts';
import { LAST_MODIFIED, extractMisc } from './misc.ts';

const misc = extractMisc();
const contact = loadPage('gigastack-technology-contact.html');

test('sitemap lists the 48 website routes with the fixed date; 404 and thank-you are not indexable', () => {
  assert.equal(misc.sitemap.length, 48);
  assert.equal(new Set(misc.sitemap.map((e) => e.path)).size, 48);
  assert.ok(misc.sitemap.every((e) => e.lastModified === LAST_MODIFIED));
  assert.deepEqual(
    misc.sitemap.filter((e) => !e.indexable).map((e) => e.path),
    ['/404', '/contact/thank-you'],
  );
});

test('redirects are the two rows on the CMS SEO screen', () => {
  assert.deepEqual(misc.redirects, [
    { from: '/our-services', to: '/services', type: 301 },
    { from: '/blog', to: '/insights', type: 301 },
  ]);
});

test('enquiry fixtures: a valid request, LD- reference, and contact-page messages in the 422', () => {
  assert.equal(misc.enquiry.request.service, 'web-design');
  assert.equal(misc.enquiry.request.website, '');
  assert.match(misc.enquiry.created.reference, /^LD-\d{4,}$/);
  assert.equal(misc.enquiry.invalid.status, 422);
  assert.equal(misc.enquiry.invalid.title, 'Some information needs another check.');
  assert.deepEqual(misc.enquiry.invalid.errors.service, ['Choose a service, or “Not sure yet”']);
  assert.equal(misc.enquiry.tooMany.title, 'Too many attempts. Please wait and try again.');
});

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));

test('EnquiryRequest labels, hints, options and city list match the contact form', { skip: !existsSync(DIST) && 'run pnpm contracts:bundle first' }, () => {
  const p = loadSpec(DIST).components.schemas.EnquiryRequest.properties;
  const opts = (sel: string) =>
    Object.fromEntries(
      [...contact.querySelectorAll(`${sel} option`)].filter((o) => o.getAttribute('value')).map((o) => [o.getAttribute('value'), txt(o)]),
    );
  assert.deepEqual(p.budget['x-enum-labels'], opts('#f-budget'));
  assert.deepEqual(p.service['x-enum-labels'], opts('#f-service'));
  assert.deepEqual(p.service.enum, Object.keys(opts('#f-service')));
  assert.deepEqual(
    p.budget.enum.filter((x: unknown) => x !== null),
    Object.keys(opts('#f-budget')),
  );
  assert.deepEqual(
    p.city['x-suggestions'],
    [...contact.querySelectorAll('#city-list option')].map((o) => o.getAttribute('value')),
  );
  const fields = { name: 'f-name', email: 'f-email', company: 'f-company', phone: 'f-phone', city: 'f-city', budget: 'f-budget', service: 'f-service', message: 'f-message' };
  for (const [k, id] of Object.entries(fields)) {
    const label = contact.querySelector(`label[for=${id}]`)!.cloneNode(true) as Element;
    for (const s of label.querySelectorAll('span')) s.remove();
    assert.equal(p[k]['x-label'], txt(label), k);
    const el = contact.getElementById(id)!;
    if (el.getAttribute('placeholder')) assert.equal(p[k]['x-placeholder'], el.getAttribute('placeholder'), k);
    const hint = contact.getElementById(`${id}-hint`);
    if (hint) assert.equal(p[k]['x-hint'], txt(hint), k);
  }
  assert.equal(p.message.maxLength, Number(contact.getElementById('f-message')!.getAttribute('maxlength')));
  assert.equal(p.city.maxLength, 60);
});
