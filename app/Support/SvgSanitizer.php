<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * SVG files can carry scripts. Uploaded SVGs (logo, favicon) are rebuilt with
 * only drawing elements and attributes: no <script>, no event handlers, no
 * external or javascript: links, no <foreignObject> with embedded HTML.
 */
class SvgSanitizer
{
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textpath', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'filter',
        'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'fecomposite', 'feflood', 'femerge', 'femergenode', 'image', 'style',
    ];

    /** The cleaned SVG, or null when the file is not a usable SVG. */
    public static function clean(string $svg): ?string
    {
        if (trim($svg) === '' || strlen($svg) > 1_000_000 || preg_match('/<!ENTITY/i', $svg)) {
            return null;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $ok || ! $dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
            return null;
        }

        $xpath = new DOMXPath($dom);
        foreach (iterator_to_array($xpath->query('//*')) as $node) {
            /** @var DOMElement $node */
            if (! in_array(strtolower($node->localName), self::ELEMENTS, true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }

            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = strtolower(preg_replace('/\s+/', '', $attr->nodeValue));

                $isLink = in_array($name, ['href', 'xlink:href', 'src'], true);
                if (str_starts_with($name, 'on')
                    || ($isLink && ! str_starts_with($value, '#') && ! str_starts_with($value, 'data:image/'))
                    || str_contains($value, 'javascript:')
                    || str_contains($value, 'expression(')) {
                    $node->removeAttributeNode($attr);
                }
            }

            if (strtolower($node->localName) === 'style' && preg_match('/@import|url\s*\(\s*[\'"]?\s*(https?:|\/\/|javascript:)/i', $node->textContent)) {
                $node->parentNode?->removeChild($node);
            }
        }

        return $dom->saveXML($dom->documentElement);
    }
}
