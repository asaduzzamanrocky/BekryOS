<?php

namespace App\Rules;

use Closure;
use DOMDocument;
use DOMElement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * An SVG is a document that can run scripts when opened directly, so only plain
 * drawings are accepted. Anything outside the allow-list is refused rather than
 * cleaned up. Files that are not SVG are left to the other rules.
 */
class SafeSvg implements ValidationRule
{
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line',
        'polyline', 'polygon', 'text', 'tspan', 'lineargradient', 'radialgradient', 'stop',
        'clippath', 'mask', 'symbol', 'use', 'style',
    ];

    public static function isSvg(UploadedFile $file): bool
    {
        return in_array($file->getMimeType(), ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml'], true)
            || strtolower($file->getClientOriginalExtension()) === 'svg';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! self::isSvg($value)) {
            return;
        }

        if (! $this->isSafe((string) $value->get())) {
            $fail(__('This SVG contains scripts, links or other unsupported content. Export it as a plain SVG or use a PNG.'));
        }
    }

    private function isSafe(string $source): bool
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)|<\?(?!xml\s)/i', $source) === 1) {
            return false;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $source !== '' && $document->loadXML($source, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || strtolower((string) $document->documentElement?->localName) !== 'svg') {
            return false;
        }

        foreach ($document->getElementsByTagName('*') as $element) {
            if (! $this->isSafeElement($element)) {
                return false;
            }
        }

        return true;
    }

    private function isSafeElement(DOMElement $element): bool
    {
        $name = strtolower((string) $element->localName);

        if (! in_array($name, self::ELEMENTS, true)) {
            return false;
        }

        if ($name === 'style' && ! $this->isSafeCss($element->textContent)) {
            return false;
        }

        foreach ($element->attributes as $attribute) {
            $key = strtolower((string) $attribute->localName);
            $value = (string) $attribute->nodeValue;

            if (str_starts_with($key, 'on')
                || ($key === 'href' && ! str_starts_with(trim($value), '#'))
                || ! $this->isSafeCss($value)) {
                return false;
            }
        }

        return true;
    }

    private function isSafeCss(string $value): bool
    {
        return preg_match('/javascript:|@import|expression\(|\\\\|url\(\s*["\']?(?!["\'#\s])/i', $value) !== 1;
    }
}
