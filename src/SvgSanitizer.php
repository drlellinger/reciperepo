<?php
declare(strict_types=1);

namespace Recipe;

use DOMAttr;
use DOMDocument;
use DOMElement;

/**
 * Lässt von einer SVG-Grafik nur Zeichenelemente und unbedenkliche Attribute übrig,
 * damit sie ohne Skripte und externe Verweise ins PDF eingebettet werden kann.
 */
final class SvgSanitizer
{
    private const MAX_BYTES = 8388608;
    private const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';
    private const FRAGMENT_PATTERN = '/\A#[A-Za-z_][A-Za-z0-9_.:-]*\z/';
    private const LOCAL_URL_PATTERN = '/\Aurl\(\s*#[A-Za-z_][A-Za-z0-9_.:-]*\s*\)\z/i';
    private const EMBEDDED_IMAGE_PATTERN = '/\Adata:image\/(?:png|jpeg|gif|webp);base64,(.*)\z/is';
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'path', 'circle', 'rect', 'ellipse', 'line', 'polyline', 'polygon', 'image',
        'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern',
        'use', 'symbol', 'title', 'desc', 'text', 'tspan',
    ];
    private const ALLOWED_ATTRIBUTES = [
        'xmlns', 'xmlns:xlink', 'version', 'viewbox', 'width', 'height', 'preserveaspectratio',
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'stroke-opacity', 'opacity', 'transform', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
        'cx', 'cy', 'r', 'rx', 'ry', 'points', 'offset', 'stop-color', 'stop-opacity',
        'gradientunits', 'gradienttransform', 'spreadmethod', 'clip-path', 'clip-rule',
        'mask', 'patternunits', 'patterntransform', 'id', 'href', 'xlink:href', 'font-family',
        'font-size', 'font-weight', 'text-anchor', 'letter-spacing', 'dominant-baseline',
    ];

    /**
     * Liefert die bereinigte Grafik als data-URI oder null, wenn die Daten kein SVG sind.
     */
    public function dataUri(string $svg): ?string
    {
        $document = $this->load($svg);
        $root = $document?->documentElement;
        if (!$root instanceof DOMElement
            || strtolower($root->localName) !== 'svg'
            || $root->namespaceURI !== self::SVG_NAMESPACE) {
            return null;
        }

        $this->sanitizeElement($root);
        $safeSvg = $document->saveXML($root);

        return is_string($safeSvg) ? 'data:image/svg+xml;base64,' . base64_encode($safeSvg) : null;
    }

    private function load(string $svg): ?DOMDocument
    {
        if ($svg === '' || strlen($svg) > self::MAX_BYTES || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg) === 1) {
            return null;
        }

        $document = new DOMDocument();
        $document->resolveExternals = false;
        $document->substituteEntities = false;
        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        return $loaded && $document->doctype === null ? $document : null;
    }

    private function sanitizeElement(DOMElement $element): void
    {
        for ($index = $element->attributes->length - 1; $index >= 0; $index--) {
            $attribute = $element->attributes->item($index);
            if ($attribute instanceof DOMAttr && !$this->isSafeAttribute($attribute)) {
                $element->removeAttributeNode($attribute);
            }
        }

        $child = $element->firstChild;
        while ($child !== null) {
            $next = $child->nextSibling;
            if ($child instanceof DOMElement && in_array(strtolower($child->localName), self::ALLOWED_ELEMENTS, true)) {
                $this->sanitizeElement($child);
            } elseif ($child->nodeType !== XML_TEXT_NODE) {
                $element->removeChild($child);
            }
            $child = $next;
        }
    }

    /**
     * Verweise sind nur auf Elemente derselben Grafik oder auf eingebettete Rasterbilder erlaubt.
     */
    private function isSafeAttribute(DOMAttr $attribute): bool
    {
        $name = strtolower($attribute->nodeName);
        $value = trim($attribute->nodeValue ?? '');
        if (!in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
            return false;
        }

        if (in_array($name, ['href', 'xlink:href'], true)
            && preg_match(self::FRAGMENT_PATTERN, $value) !== 1
            && !$this->isEmbeddedImage($value)) {
            return false;
        }

        return stripos($value, 'url(') === false || preg_match(self::LOCAL_URL_PATTERN, $value) === 1;
    }

    private function isEmbeddedImage(string $value): bool
    {
        if (preg_match(self::EMBEDDED_IMAGE_PATTERN, $value, $match) !== 1) {
            return false;
        }

        $base64Image = preg_replace('/\s+/', '', $match[1]);

        return is_string($base64Image) && base64_decode($base64Image, true) !== false;
    }
}
