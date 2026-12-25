<?php
/**
 * Allowlist sanitizer for rich-text blog content (and anything else authored
 * in the admin panel). Parses the fragment with DOMDocument, drops every tag
 * and attribute that is not explicitly allowed, and only permits safe URL
 * schemes. Output is safe to echo into a public page.
 */
final class HtmlSanitizer
{
    private const TAGS = [
        'p', 'br', 'hr', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'a', 'img', 'figure', 'figcaption', 'div', 'span',
    ];

    /** Tags removed together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'link', 'meta', 'base', 'noscript'];

    /** Per-tag attributes; every tag may also carry a filtered style. */
    private const ALLOWED_ATTRS = [
        'a'   => ['href', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];

    /** style may only carry text-align — the editor's alignment buttons. */
    private const STYLE_RE = '/^\s*(text-align\s*:\s*(left|right|center|justify)\s*;?\s*)+$/i';

    public static function clean(?string $html): string
    {
        $html = trim((string)$html);
        if ($html === '') return '';

        // DOMDocument needs a single root; wrap, parse, then unwrap.
        $wrapped = '<?xml encoding="UTF-8"><div id="__san">' . $html . '</div>';
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__san');
        if (!$root) return '';

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private static function cleanChildren(DOMNode $node): void
    {
        // Snapshot: nodes are removed/moved while walking.
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->nodeName);
                if (in_array($tag, self::DROP, true)) {
                    $node->removeChild($child);
                    continue;
                }
                if (!in_array($tag, self::TAGS, true)) {
                    // Sanitize descendants first, then unwrap: keep children, drop the tag.
                    self::cleanChildren($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                self::cleanAttributes($child, $tag);
                self::cleanChildren($child);
            } elseif (!$child instanceof DOMText) {
                // Comments, PIs, doctypes: never part of article HTML.
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];
        $remove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            if ($name === 'style') {
                $clean = self::cleanStyle($attr->nodeValue);
                if ($clean === null) $remove[] = $attr->nodeName;
                else $attr->nodeValue = $clean;
                continue;
            }
            if (!in_array($name, $allowed, true)) {
                $remove[] = $attr->nodeName;
                continue;
            }
            if ($name === 'href' || $name === 'src') {
                if (self::safeUrl($attr->nodeValue, $name === 'href') === false) {
                    $remove[] = $attr->nodeName;
                }
            } elseif (in_array($name, ['width', 'height'], true)) {
                if (!preg_match('/^\d{1,4}$/', $attr->nodeValue)) $remove[] = $attr->nodeName;
            }
        }
        foreach ($remove as $name) $el->removeAttribute($name);
    }

    /** Returns the sanitized style value, or null when it carries anything else. */
    private static function cleanStyle(string $style): ?string
    {
        $style = trim($style);
        return $style !== '' && preg_match(self::STYLE_RE, $style) ? $style : null;
    }

    private static function safeUrl(string $url, bool $isHref): string|false
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES, 'UTF-8'));
        if ($url === '') return false;
        if (preg_match('/[\x00-\x20]/', $url)) return false;
        $lower = strtolower($url);
        foreach (['javascript:', 'vbscript:', 'data:', 'file:'] as $bad) {
            if (str_starts_with($lower, $bad)) return false;
        }
        if ($isHref) {
            if (str_starts_with($url, '#')) return $url;
            return preg_match('#^(https?://|mailto:|tel:|/)#i', $url) ? $url : false;
        }
        // Images: absolute URLs, site-relative paths and the file endpoint only.
        return preg_match('#^(https?://|/|api/v1/file\.php\?|assets/)#i', $url) ? $url : false;
    }
}
