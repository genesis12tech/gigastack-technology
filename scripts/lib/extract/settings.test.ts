import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { extractSettings, fixtureFor } from './settings.ts';

const tokens = JSON.parse(readFileSync(new URL('../../../packages/tokens/tokens.json', import.meta.url), 'utf8'));
const settings = extractSettings();

test('404 heading and text come from the 404 page, curly quote intact', () => {
  assert.equal(settings.seo.notFound.heading, 'This page isn’t available');
  assert.equal(settings.seo.notFound.text, 'The address may be wrong, or the page is no longer published.');
});

test('404 buttons and text link come from the 404 page (contract gap list, T11)', () => {
  assert.deepEqual(settings.seo.notFound.buttons, [
    { label: 'Back to Homepage', href: '/' },
    { label: 'Explore Services', href: '/services' },
  ]);
  assert.deepEqual(settings.seo.notFound.link, { label: 'Contact Us', href: '/contact' });
});

test('theme.tokens deep-equals packages/tokens/tokens.json', () => {
  assert.deepEqual(settings.theme.tokens, tokens);
});

test('contact channels come from the website footer', () => {
  assert.equal(settings.contact.channels.email, 'hello@gigastacktechnology.in');
  assert.equal(settings.contact.channels.phone, '+91 98300 00000');
  assert.equal(settings.contact.channels.whatsapp, '+91 98300 00000');
});

test('header announcement and footer cta/newsletter sit inside header and footer', () => {
  assert.equal(typeof settings.header.announcement.enabled, 'boolean');
  assert.equal(settings.footer.cta.heading, 'Have a project in mind? Let’s talk it through.');
  assert.equal(typeof settings.footer.newsletter.enabled, 'boolean');
});

test('the 404 page feeds the settings fixture', () => {
  assert.equal(fixtureFor('gigastack-technology-404.html'), 'getSettings/default.json');
  assert.equal(fixtureFor('gigastack-technology-home.html'), null);
});

test('analytics IDs and verification codes are null (the website loads no tags)', () => {
  assert.deepEqual(
    [settings.integrations.analytics.ga4, settings.integrations.analytics.gtm, settings.integrations.analytics.metaPixel],
    [null, null, null],
  );
  assert.deepEqual(settings.integrations.verification, { google: null, bing: null });
});
