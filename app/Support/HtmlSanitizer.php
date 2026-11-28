<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list HTML sanitizer for admin-edited rich text (policy pages).
 *
 * Keeps basic formatting, lists, links and tables. Removes scripts, styles,
 * event handlers, inline styles/classes and any link that is not http(s),
 * mailto, tel or a relative URL. Unknown tags are unwrapped (their text is kept).
 */
class HtmlSanitizer
{
    /** Allowed tags => allowed attributes. */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'sub' => [], 'sup' => [], 'span' => [], 'code' => [], 'pre' => [],
        'blockquote' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href', 'title', 'target'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'figure' => [], 'figcaption' => [],
    ];

    /** Tags removed together with everything inside them. */
    private const DROP = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option', 'svg', 'math',
        'template', 'noscript', 'head', 'meta', 'link', 'title', 'base', 'img',
        'video', 'audio', 'source', 'canvas',
    ];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="utf-8"?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementsByTagName('div')->item(0);
        if (! $root) {
            return '';
        }

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                // Comments, CDATA, processing instructions.
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unwrap: keep the children, drop the element itself.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (! in_array(strtolower($attr->name), $allowed, true)) {
                $el->removeAttribute($attr->name);
            }
        }

        foreach (['colspan', 'rowspan'] as $span) {
            if ($el->hasAttribute($span) && ! ctype_digit($el->getAttribute($span))) {
                $el->removeAttribute($span);
            }
        }

        if ($el->tagName !== 'a') {
            return;
        }

        if ($el->hasAttribute('href') && ! self::isSafeUrl($el->getAttribute('href'))) {
            $el->removeAttribute('href');
        }

        if ($el->hasAttribute('target')) {
            if ($el->getAttribute('target') === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            } else {
                $el->removeAttribute('target');
            }
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        // Browsers ignore whitespace and control characters inside schemes.
        do {
            $previous = $url;
            $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } while ($url !== $previous);

        $normalized = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', $url));

        if ($normalized === '') {
            return false;
        }

        if (! preg_match('/^([a-z][a-z0-9+.\-]*):/', $normalized, $m)) {
            return true; // Relative URL, anchor or path.
        }

        return in_array($m[1], ['http', 'https', 'mailto', 'tel'], true);
    }
}
