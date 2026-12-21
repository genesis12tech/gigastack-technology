import { test } from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { loadSpec, validateFixture } from '../contracts/spec.ts';
import { loadPage, txt } from './dom.ts';
import { JSDOM } from 'jsdom';
import { channelKind, extractPage, fixtureFor, matchPicks, seoFromHead } from './pages.ts';
import { extractSettings } from './settings.ts';

const DIST = fileURLToPath(new URL('../../../packages/contracts/dist/openapi.json', import.meta.url));
const IMAGES = new URL('../../../apps/web/public/images/', import.meta.url);
const home = extractPage('home');
const about = extractPage('about');
const contact = extractPage('contact');
const h1 = (file: string) => txt(loadPage(file).querySelector('main h1'));

test('contact carries the thank-you page copy, noindex', () => {
  const ty = contact.thankYou;
  assert.equal(ty.heading, 'Your enquiry was received');
  assert.equal(ty.thanks, 'Thanks. Your project details are saved with us.');
  assert.equal(ty.thanksNamed, 'Thanks, {name}. Your project details are saved with us.');
  assert.equal(ty.referenceTemplate, 'Reference: {reference}');
  assert.equal(ty.nextSteps.heading, 'What happens next');
  assert.deepEqual(ty.nextSteps.steps, [
    { title: 'A senior team member reads your enquiry', text: null },
    { title: 'We reply by email with next steps', text: 'Usually a few questions or a time for a short call.' },
    { title: 'We agree scope before any work starts', text: null },
  ]);
  assert.deepEqual(ty.button, { label: 'Explore our services', href: '/services' });
  assert.deepEqual(ty.link, { label: 'See case studies', href: '/case-studies' });
  assert.equal(ty.seo.metaTitle, 'Enquiry received');
  assert.equal(ty.seo.noindex, true);
  const spec = loadSpec(DIST);
  assert.deepEqual(validateFixture(spec, 'getPage/contact.json', contact).errors, []);
});

test('home has exactly 3 insights and at most 2 featured case studies', () => {
  assert.equal(home.insights.length, 3);
  assert.ok(home.featuredCaseStudies.length <= 2);
  assert.deepEqual(
    home.featuredCaseStudies.map((c) => c.slug),
    ['accounting-firm', 'logistics-saas'],
  );
});

test('hero headline equals the page <h1>, character for character', () => {
  assert.equal(home.hero.headline, h1('gigastack-technology-home.html'));
  assert.equal(home.hero.headline, 'Turning ideas into digital impact.');
  assert.equal(home.hero.highlight, 'digital impact.');
  assert.equal(about.hero.headline, h1('gigastack-technology-about.html'));
  assert.equal(contact.hero.headline, h1('gigastack-technology-contact.html'));
});

test('a hand-built home page with 2 insights fails validation', () => {
  const spec = loadSpec(DIST);
  assert.deepEqual(validateFixture(spec, 'getPage/home.json', home).errors, []);
  const bad = { ...home, insights: home.insights.slice(0, 2) };
  const r = validateFixture(spec, 'getPage/home.json', bad);
  assert.equal(r.ok, false);
  assert.ok(r.errors.some((e) => e.startsWith('/insights must NOT have fewer than 3 items')), r.errors.join('; '));
  const four = { ...home, insights: [...home.insights, home.insights[0]] };
  assert.equal(validateFixture(spec, 'getPage/home.json', four).ok, false);
  const three = { ...home, featuredCaseStudies: [...home.featuredCaseStudies, home.featuredCaseStudies[0]] };
  assert.equal(validateFixture(spec, 'getPage/home.json', three).ok, false);
});

test('about and contact validate; a page with the wrong key is rejected', () => {
  const spec = loadSpec(DIST);
  assert.deepEqual(validateFixture(spec, 'getPage/about.json', about).errors, []);
  assert.deepEqual(validateFixture(spec, 'getPage/contact.json', contact).errors, []);
  assert.equal(validateFixture(spec, 'getPage/about.json', { ...about, key: 'home' }).ok, false);
});

test('about: team and who we work with from the reference; the founder note stays null until written', () => {
  assert.deepEqual(
    about.team.items.map((c) => c.title),
    ['Strategy and UX', 'Design and brand', 'Development', 'Digital marketing'],
  );
  assert.equal(about.team.head.heading, 'The team behind your project');
  assert.equal(about.founderNote, null);
  assert.deepEqual(
    about.audience.items.map((c) => c.title),
    ['Professional services', 'B2B and SaaS companies', 'E-commerce and D2C brands', 'Startups'],
  );
  assert.equal(about.fitCheck.goodFit.heading, 'We’re a great fit if');
  assert.equal(about.fitCheck.poorFit.items.length, 3);
  const spec = loadSpec(DIST);
  const photo = { url: '/images/founder.webp', width: 640, height: 640, alt: 'The founder at the studio', srcset: [] };
  const note = { quote: 'Why we started.', name: 'A. Founder', role: 'Founder, Gigastack Technology', photo };
  assert.deepEqual(validateFixture(spec, 'getPage/about.json', { ...about, founderNote: note }).errors, []);
  assert.equal(validateFixture(spec, 'getPage/about.json', { ...about, founderNote: { ...note, quote: '' } }).ok, false);
  const { photo: _photo, ...noPhoto } = note;
  assert.equal(validateFixture(spec, 'getPage/about.json', { ...about, founderNote: noPhoto }).ok, false);
});

test('CTA band: home keeps its straight apostrophe; about uses the Settings default; contact has none', () => {
  assert.equal(home.ctaBand?.heading, "Have a project in mind? Let's talk it through.");
  assert.equal(home.ctaBand?.highlight, "Let's talk it through.");
  const settingsBand = extractSettings().footer.cta;
  assert.notDeepEqual(home.ctaBand, settingsBand);
  assert.ok(home.ctaBand && !('enabled' in home.ctaBand));
  assert.equal(home.ctaBand?.buttonLabel, null); // same label as Settings
  assert.equal(about.ctaBand, null);
  assert.equal(txt(loadPage('gigastack-technology-about.html').querySelector('main .cta-band h2')), settingsBand.heading);
  assert.equal(contact.ctaBand, null);
  assert.equal(loadPage('gigastack-technology-contact.html').querySelector('main .cta-band'), null);
});

test('titles are the breadcrumb labels; curly quotes survive', () => {
  assert.equal(about.title, 'About Us');
  assert.equal(contact.title, 'Contact Us');
  assert.equal(home.title, 'Homepage');
  assert.equal(contact.nextSteps.steps[0].text, 'You’ll see a confirmation page with your reference.');
});

test('every image url exists in apps/web/public/images', () => {
  const urls = [
    home.hero.image,
    about.hero.image,
    ...home.featuredCaseStudies.map((c) => c.image),
    ...home.insights.map((i) => i.image),
  ].map((m) => m!.url);
  for (const u of urls) assert.ok(existsSync(new URL(u.replace('/images/', ''), IMAGES)), u);
});

test('insight cards carry an ISO date and read time', () => {
  assert.deepEqual(
    home.insights.map((i) => [i.slug, i.publishedOn, i.readTimeMinutes]),
    [
      ['enquiry-form-fixes', '2026-10-14', 6],
      ['mobile-performance', '2026-10-02', 8],
      ['service-pages', '2026-09-21', 5],
    ],
  );
});

test('fixtureFor maps the three page files and the thank-you page, nothing else', () => {
  assert.equal(fixtureFor('gigastack-technology-home.html'), 'getPage/home.json');
  assert.equal(fixtureFor('gigastack-technology-about.html'), 'getPage/about.json');
  assert.equal(fixtureFor('gigastack-technology-contact.html'), 'getPage/contact.json');
  assert.equal(fixtureFor('gigastack-technology-thank-you.html'), 'getPage/contact.json');
  assert.equal(fixtureFor('gigastack-technology-terms.html'), null);
  assert.equal(fixtureFor('gigastack-technology-services.html'), null);
});

test('SEO: titles drop the Settings pattern suffix; home head values over 60/160 fall back to Settings', () => {
  assert.equal(about.seo.metaTitle, 'About Us — technology that creates opportunities');
  assert.equal(contact.seo.metaTitle, 'Contact Us — discuss a project');
  assert.equal(home.seo.metaTitle, null);
  assert.equal(home.seo.metaDescription, null);
  assert.equal(
    about.seo.metaDescription,
    loadPage('gigastack-technology-about.html').querySelector('meta[name=description]')!.getAttribute('content'),
  );
});

test('showCtaBand follows the reference page: home and about true, contact false', () => {
  assert.equal(home.showCtaBand, true);
  assert.equal(about.showCtaBand, true);
  assert.equal(contact.showCtaBand, false);
  const spec = loadSpec(DIST);
  const { showCtaBand: _, ...noFlag } = about;
  assert.equal(validateFixture(spec, 'getPage/about.json', noFlag).ok, false);
  assert.equal(validateFixture(spec, 'getPage/home.json', { ...home, ctaBand: { ...home.ctaBand, enabled: true } }).ok, false);
});

test('over-limit or off-pattern SEO values throw on any page but home', () => {
  const head = (title: string, description: string) => {
    const doc = new JSDOM('<!doctype html><html><head><title></title><meta name="description"></head></html>').window.document;
    doc.querySelector('title')!.textContent = title;
    doc.querySelector('meta')!.setAttribute('content', description);
    return doc as Document;
  };
  const long = 'x'.repeat(161);
  assert.throws(() => seoFromHead(head('Short | Gigastack Technology', long)), /description/);
  assert.throws(() => seoFromHead(head('y'.repeat(61) + ' | Gigastack Technology', 'ok')), /title/);
  assert.throws(() => seoFromHead(head('No pattern suffix', 'ok')), /title/);
  assert.equal(seoFromHead(head('No pattern suffix', long), { home: true }).metaDescription, null);
});

test('channel kinds: mailto, tel, wa.me/whatsapp; anything else throws', () => {
  assert.equal(channelKind('mailto:a@b.in'), 'email');
  assert.equal(channelKind('tel:+919830000000'), 'phone');
  assert.equal(channelKind('https://wa.me/919830000000'), 'whatsapp');
  assert.equal(channelKind('https://api.whatsapp.com/send?phone=91'), 'whatsapp');
  assert.throws(() => channelKind('https://t.me/gigastack'), /channel/);
});

test('featured picks are matched to cards by text', () => {
  assert.deepEqual(matchPicks(['Logistics SaaS'], ['A clearer website for an accounting firm', 'A launch site for a logistics SaaS']), [1]);
  assert.throws(() => matchPicks(['Unknown'], ['A', 'B']), /match/);
});
