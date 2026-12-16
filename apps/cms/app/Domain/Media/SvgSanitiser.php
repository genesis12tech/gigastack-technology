<?php

namespace App\Domain\Media;

use DOMDocument;
use DOMElement;

/**
 * Decides whether an uploaded SVG is a plain drawing that can be stored and served as it is (C7 settings
 * logos and favicon). It refuses rather than cleans: scripts, event handlers, embedded HTML, style sheets
 * that import or call out, links that leave the document (anything but #… or a data: image) and any
 * DOCTYPE or entity.
 */
final class SvgSanitiser
{
    public const string MESSAGE = 'This SVG contains scripts or external links. Export a plain SVG and try again.';

    private const array FORBIDDEN_ELEMENTS = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'handler', 'listener'];

    public static function check(string $svg): bool
    {
        if (trim($svg) === '' || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg) === 1) {
            return false;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (! $loaded || $root === null || strtolower((string) $root->localName) !== 'svg') {
            return false;
        }

        foreach ($document->getElementsByTagName('*') as $element) {
            if (! self::isPlain($element)) {
                return false;
            }
        }

        return true;
    }

    private static function isPlain(DOMElement $element): bool
    {
        $name = strtolower((string) $element->localName);
        if (in_array($name, self::FORBIDDEN_ELEMENTS, true)) {
            return false;
        }
        if ($name === 'style' && ! self::isPlainCss($element->textContent)) {
            return false;
        }

        foreach ($element->attributes ?? [] as $attribute) {
            $attributeName = strtolower((string) $attribute->localName);
            $value = trim($attribute->value);
            if (str_starts_with($attributeName, 'on') || stripos($value, 'javascript:') !== false) {
                return false;
            }
            if ($attributeName === 'href' && ! self::isLocalReference($value)) {
                return false;
            }
            if ($attributeName === 'style' && ! self::isPlainCss($value)) {
                return false;
            }
        }

        return true;
    }

    /** #id, or an image embedded as data (not an SVG, which could carry its own script). */
    private static function isLocalReference(string $href): bool
    {
        return str_starts_with($href, '#') || preg_match('~^data:image/(png|jpe?g|gif|webp)[;,]~i', $href) === 1;
    }

    /** CSS that only points inside the document: no @import, and url() only to #ids or data images. */
    private static function isPlainCss(string $css): bool
    {
        if (stripos($css, '@import') !== false || stripos($css, 'expression(') !== false) {
            return false;
        }
        preg_match_all('/url\(\s*[\'"]?([^\'")]*)/i', $css, $matches);

        foreach ($matches[1] as $target) {
            if (! self::isLocalReference(trim($target))) {
                return false;
            }
        }

        return true;
    }
}
