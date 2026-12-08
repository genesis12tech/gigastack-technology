import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { cmsNone, findGaps, resolvePointer, screenFields, uncoveredText, unsetFields, type FieldMap } from './contract-gaps.ts';
import { loadSpec } from './contracts/spec.ts';

const SAMPLE = `# reference/cms audit

## gigastack-technology-widget-editor.html

- Title: Widget
- Role: Content Editor
- Noun: widget
- States: default

### Fields

| Section | Field | Type | Required | Limit | Options/Accept | Min–Max | Pattern |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Basics | Title | text | yes | 60 |  |  |  |
| Basics | Summary | textarea |  |  |  |  |  |
| Look | Overlay | range |  |  |  | 0–70 |  |

### Repeaters

(none)

### Buttons

Save
`;

const spec = {
  components: {
    schemas: {
      Widget: {
        type: 'object',
        properties: {
          title: { type: 'string', maxLength: 80 },
          look: { $ref: '#/components/schemas/Look' },
        },
      },
      Look: { type: 'object', properties: { overlay: { type: 'integer', minimum: 0, maximum: 70 } } },
    },
  },
};

test('screenFields parses every row of a field table', () => {
  const rows = screenFields(SAMPLE);
  assert.equal(rows.length, 3);
  assert.deepEqual(
    rows.map((r) => [r.screen, r.key, r.required, r.limit]),
    [
      ['widget-editor', 'Basics / Title', true, 60],
      ['widget-editor', 'Basics / Summary', false, null],
      ['widget-editor', 'Look / Overlay', false, null],
    ],
  );
  assert.deepEqual([rows[2].min, rows[2].max], [0, 70]);
});

test('screenFields turns a repeater into a list row plus one row per field', () => {
  const md = SAMPLE.replace(
    '### Repeaters\n\n(none)',
    '### Repeaters\n\n- Results * (`res`): min 0, max unlimited, 1 shown initially; fields: Value (text), Label (text)',
  );
  const rows = screenFields(md).filter((r) => r.section === 'Results');
  assert.deepEqual(
    rows.map((r) => [r.key, r.type, r.min, r.max, r.required]),
    [
      ['Results / (list)', 'repeater', 0, null, true],
      ['Results / Value', 'text', null, null, false],
      ['Results / Label', 'text', null, null, false],
    ],
  );
});

test('screenFields keeps duplicate labels apart', () => {
  const md = SAMPLE.replace('| Basics | Summary | textarea |', '| Basics | Title | color |');
  assert.deepEqual(
    screenFields(md).map((r) => r.key),
    ['Basics / Title [text]', 'Basics / Title [color]', 'Look / Overlay'],
  );
});

test('resolvePointer follows $ref, and returns null for a pointer that does not resolve', () => {
  assert.equal(resolvePointer(spec, 'Widget#/properties/look/properties/overlay')?.maximum, 70);
  assert.equal(resolvePointer(spec, 'Widget#/properties/nope'), null);
  assert.equal(resolvePointer(spec, 'Nope#/properties/title'), null);
});

test('findGaps flags an unmapped row, a dangling pointer and a limit mismatch', () => {
  const rows = screenFields(SAMPLE);
  const map: FieldMap = {
    'widget-editor': {
      'Basics / Title': 'Widget#/properties/title',
      'Look / Overlay': 'Widget#/properties/look/properties/missing',
    },
  };
  const gaps = findGaps(rows, map, spec);
  assert.deepEqual(
    gaps.unmapped.map((r) => r.key),
    ['Basics / Summary'],
  );
  assert.equal(gaps.danglingPointers.length, 1);
  assert.ok(gaps.danglingPointers[0].includes('Widget#/properties/look/properties/missing'));
  assert.deepEqual(
    gaps.limitMismatches.map((m) => [m.pointer, m.kind, m.screen, m.spec]),
    [['Widget#/properties/title', 'maxLength', 60, 80]],
  );
});

test('findGaps: cms-only rows and screens, aliases, and matching limits are not gaps', () => {
  const rows = screenFields(SAMPLE);
  const ok: FieldMap = {
    _sameAs: { 'widget-editor': 'widget-base' },
    'widget-base': {
      'Basics / Title': 'cms-only',
      'Basics / Summary': 'cms-only',
      'Look / Overlay': 'Widget#/properties/look/properties/overlay',
    },
  };
  assert.deepEqual(findGaps(rows, ok, spec), { unmapped: [], danglingPointers: [], limitMismatches: [] });
  assert.deepEqual(findGaps(rows, { 'widget-editor': 'cms-only' }, spec).unmapped, []);
});

test('cmsNone lists x-cms: none pointers; unsetFields lists leaves no pointer reaches', () => {
  const s = {
    components: {
      schemas: {
        Page: {
          type: 'object',
          properties: {
            title: { type: 'string' },
            notes: { type: 'array', 'x-cms': 'none', items: { type: 'string' } },
            hero: { $ref: '#/components/schemas/Hero' },
            image: { $ref: '#/components/schemas/Media' },
          },
        },
        Hero: { type: 'object', properties: { headline: { type: 'string' }, eyebrow: { type: 'string' } } },
        Media: { type: 'object', properties: { url: { type: 'string' } } },
      },
    },
  };
  assert.deepEqual(cmsNone(s), ['Page#/properties/notes']);
  const map: FieldMap = { editor: { 'Basics / Title': 'Page#/properties/title', 'Hero / Headline': 'Page#/properties/hero/properties/headline' } };
  assert.deepEqual(unsetFields(s, map, ['Page'], ['Media']), ['Page#/properties/hero/properties/eyebrow', 'Page#/properties/image']);
});

test('uncoveredText returns <main> text that no fixture string holds', () => {
  assert.deepEqual(uncoveredText('<main><p>Hello world</p></main>', { a: 'Hello' }), ['Hello world']);
  assert.deepEqual(uncoveredText('<main><p>Hello world</p></main>', { a: 'Hello world' }), []);
});

test('uncoveredText skips script, style, svg, short text and anything outside <main>', () => {
  const html =
    '<header>Header text</header><main><script>var x = 1;</script><style>p{}</style>' +
    '<svg><text>Chart label</text></svg><span>01</span><h2>Our <em>story</em> so far</h2></main>';
  assert.deepEqual(uncoveredText(html, {}), ['Our', 'story', 'so far']);
  assert.deepEqual(uncoveredText(html, { h: 'Our story so far' }), []);
  // An allow callback can accept a text node.
  assert.deepEqual(uncoveredText(html, {}, (t) => t !== 'story'), ['story']);
});

test('the committed field map resolves in the bundled spec and covers the content screens', () => {
  const map = JSON.parse(readFileSync(new URL('../../packages/contracts/field-map.json', import.meta.url), 'utf8')) as FieldMap;
  const audit = readFileSync(new URL('../../docs/audit-cms.md', import.meta.url), 'utf8');
  const gaps = findGaps(screenFields(audit), map, loadSpec());
  assert.deepEqual(gaps.danglingPointers, []);
  for (const s of ['site-settings', 'page-editor-homepage', 'legal-editor-privacy', 'service-editor-web-design', 'service-editor-cms', 'case-study-editor-accounting', 'article-editor', 'seo-panel', 'lead-detail']) {
    assert.ok(map[s] !== undefined || (map._sameAs as Record<string, string> | undefined)?.[s], `${s} is in the field map`);
  }
});
