import { test } from 'node:test';
import assert from 'node:assert/strict';
import { fileURLToPath } from 'node:url';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { loadPage, txt } from './dom.ts';
import { LAST_MODIFIED, extractMisc } from './misc.ts';

const misc = extractMisc();
const contact = loadPage('gigastack-technology-contact.html');

test('sitemap lists the 47 website routes (no /404) with the fixed date; thank-you is not indexable', () => {
  assert.equal(misc.sitemap.length, 47);
  assert.equal(new Set(misc.sitemap.map((e) => e.path)).size, 47);
  assert.ok(!misc.sitemap.some((e) => e.path === '/404'));
  assert.ok(misc.sitemap.every((e) => e.lastModified === LAST_MODIFIED));
  assert.deepEqual(
    misc.sitemap.filter((e) => !e.indexable).map((e) => e.path),
    ['/contact/thank-you'],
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

test('EnquiryRequest labels, hints, options and city list match the contact form', () => {
  const p = loadSpec(DIST).components.schemas.EnquiryRequest.properties;
  const opts = (sel: string) =>
    Object.fromEntries(
      [...contact.querySelectorAll(`${sel} option`)].filter((o) => o.getAttribute('value')).map((o) => [o.getAttribute('value'), txt(o)]),
    );
  assert.deepEqual(p.budget['x-enum-labels'], opts('#f-budget'));
  assert.deepEqual(p.service['x-enum-labels'], opts('#f-service'));
  assert.deepEqual(p.service.enum, Object.keys(opts('#f-service')));
  assert.deepEqual(
    p.budget.enum.filter((x: unknown) => x !== null && x !== ''),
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

test('a request built exactly like the contact page data() with untouched optional fields validates', () => {
  // data(): every field is val(n) (trimmed, "" when blank); a bare "+91" phone becomes "".
  const body = {
    name: 'Alex Morgan',
    email: 'alex@harbourline.in',
    company: '',
    phone: '',
    city: '',
    budget: '',
    service: 'web-design',
    message: 'We need a clearer website for our accounting practice.',
    website: '',
  };
  const r = validateFixture(loadSpec(DIST), 'createEnquiry/request.json', body);
  assert.deepEqual(r.errors, []);
  const nulls = { ...body, company: null, phone: null, city: null, budget: null, website: null, sourcePage: null };
  assert.deepEqual(validateFixture(loadSpec(DIST), 'createEnquiry/request.json', nulls).errors, []);
  assert.equal(validateFixture(loadSpec(DIST), 'createEnquiry/request.json', { ...body, phone: '12' }).ok, false);
});

test('secured operations document 401 and 403; getHealth is public with 200 only', () => {
  const spec = loadSpec(DIST);
  for (const [path, item] of Object.entries<Record<string, any>>(spec.paths)) {
    for (const op of Object.values<any>(item)) {
      if (op.operationId === 'getHealth') {
        assert.deepEqual(op.security, [], path);
        assert.deepEqual(Object.keys(op.responses), ['200'], path);
      } else {
        assert.deepEqual(op.security, [{ bearerAuth: [] }], path);
        assert.ok(op.responses['401'] && op.responses['403'], `${path} needs 401 and 403`);
      }
    }
  }
});
