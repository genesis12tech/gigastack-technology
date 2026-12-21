// Shared DOM helpers for the fixture extractors. Reads reference/website (never writes it).
import { createHash } from 'node:crypto';
import { existsSync, readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';

export const WEBSITE_DIR = new URL('../../../reference/website/', import.meta.url);
export const CMS_DIR = new URL('../../../reference/cms/', import.meta.url);

export type Media = {
  url: string;
  width: number;
  height: number;
  alt: string;
  srcset: { url: string; width: number }[];
};

const cache = new Map<string, Document>();

/** Parses a reference/website page (by file name) once and returns its document. Scripts are not run. */
export function loadPage(file: string, dir: URL = WEBSITE_DIR): Document {
  const key = new URL(file, dir).href;
  const cached = cache.get(key);
  if (cached) return cached;
  const doc: Document = new JSDOM(readFileSync(new URL(file, dir), 'utf8')).window.document;
  cache.set(key, doc);
  return doc;
}

/**
 * textContent with ASCII whitespace runs collapsed to one space and ASCII whitespace trimmed at the
 * ends. Entities are already decoded by the parser; curly quotes and U+00A0 are kept as they are.
 */
export function txt(el: Element | null | undefined): string {
  return (el?.textContent ?? '').replace(/[ \t\n\r\f]+/g, ' ').replace(/^ | $/g, '');
}

/** Like txt() but null when the element is missing or its text is empty. */
export function txtOrNull(el: Element | null | undefined): string | null {
  const t = txt(el);
  return t === '' ? null : t;
}

const EXT: Record<string, string> = { png: 'png', jpeg: 'jpg', jpg: 'jpg', webp: 'webp', gif: 'gif', 'svg+xml': 'svg' };
const DATA_URI = /^data:image\/(png|jpe?g|webp|gif|svg\+xml);base64,([A-Za-z0-9+/=]+)$/;

function dimensions(b: Buffer, ext: string): { width: number; height: number } {
  if (ext === 'png') return { width: b.readUInt32BE(16), height: b.readUInt32BE(20) };
  if (ext === 'gif') return { width: b.readUInt16LE(6), height: b.readUInt16LE(8) };
  if (ext === 'jpg') {
    let i = 2;
    while (i < b.length) {
      if (b[i] !== 0xff) throw new Error('Corrupt JPEG marker');
      const marker = b[i + 1];
      const len = b.readUInt16BE(i + 2);
      // SOF0-3, 5-7, 9-11, 13-15 carry the frame size.
      if (marker >= 0xc0 && marker <= 0xcf && ![0xc4, 0xc8, 0xcc].includes(marker)) {
        return { height: b.readUInt16BE(i + 5), width: b.readUInt16BE(i + 7) };
      }
      i += 2 + len;
    }
    throw new Error('JPEG without a SOF marker');
  }
  if (ext === 'webp') {
    const chunk = b.toString('ascii', 12, 16);
    if (chunk === 'VP8X') return { width: 1 + b.readUIntLE(24, 3), height: 1 + b.readUIntLE(27, 3) };
    if (chunk === 'VP8 ') return { width: b.readUInt16LE(26) & 0x3fff, height: b.readUInt16LE(28) & 0x3fff };
    if (chunk === 'VP8L') {
      const bits = b.readUInt32LE(21);
      return { width: (bits & 0x3fff) + 1, height: ((bits >> 14) & 0x3fff) + 1 };
    }
  }
  throw new Error(`Cannot read dimensions of a ${ext} image`);
}

const IMAGES_DIR = new URL('../../../apps/web/public/images/', import.meta.url);
/** The CMS's WebP widths (apps/cms MediaAsset::WIDTHS); it makes copies only narrower than the original. */
const SRCSET_WIDTHS = [480, 960, 1600, 2400];

/**
 * The WebP copies kept beside an extracted image as <hash>-w<width>.webp, listed as the CMS lists the
 * copies it makes, so the mock serves the same responsive sizes the live site gets (NFR-01).
 */
function srcset(hash: string, width: number): Media['srcset'] {
  return SRCSET_WIDTHS.filter((w) => w < width)
    .map((w) => ({ url: `/images/${hash}-w${w}.webp`, width: w }))
    .filter((s) => existsSync(new URL(s.url.slice('/images/'.length), IMAGES_DIR)));
}

/**
 * Media object for an <img> whose src is a base64 data URI. The file name uses the same
 * sha256/16 hash as scripts/lib/website-audit.ts extractImages, so it exists in apps/web/public/images.
 */
export function media(img: Element): Media {
  const src = img.getAttribute('src') ?? '';
  const m = DATA_URI.exec(src);
  if (!m) throw new Error(`media(): <img> src is not a base64 data URI: ${src.slice(0, 40)}`);
  const bytes = Buffer.from(m[2], 'base64');
  const ext = EXT[m[1]];
  const hash = createHash('sha256').update(new Uint8Array(bytes)).digest('hex').slice(0, 16);
  const size = dimensions(bytes, ext);
  return { url: `/images/${hash}.${ext}`, ...size, alt: img.getAttribute('alt') ?? '', srcset: srcset(hash, size.width) };
}
