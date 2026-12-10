<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Allow-list sanitizer for lesson content written by staff.
 * Keeps structural tags only and strips every attribute except safe href on links.
 */
final class HtmlSanitizer
{
    private const TAGS = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'strong', 'em', 'b', 'i', 'u', 'sub', 'sup', 'blockquote', 'br', 'hr', 'table', 'caption', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'span', 'aside', 'figure', 'figcaption', 'img', 'pre', 'code'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('root') ?? $doc->documentElement;
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'template'], true)) {
                    $node->removeChild($child);
                    continue;
                }
                self::walk($child);
                if (!in_array($tag, self::TAGS, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $href = $tag === 'a' ? $child->getAttribute('href') : '';
                $src = $tag === 'img' ? $child->getAttribute('src') : '';
                $alt = $tag === 'img' ? $child->getAttribute('alt') : '';
                $span = in_array($tag, ['td', 'th'], true) ? [$child->getAttribute('colspan'), $child->getAttribute('rowspan')] : ['', ''];
                if ($tag === 'img' && !preg_match('#^(/[A-Za-z0-9_-]+)*/medias/[0-9]+$#', $src)) {
                    // Only images uploaded through the platform (served after an access check) are kept.
                    $node->removeChild($child);
                    continue;
                }
                while ($child->attributes->length) {
                    $child->removeAttribute($child->attributes->item(0)->nodeName);
                }
                if ($tag === 'img') {
                    $child->setAttribute('src', $src);
                    $child->setAttribute('alt', mb_substr($alt, 0, 200));
                    $child->setAttribute('loading', 'lazy');
                }
                foreach (['colspan' => $span[0], 'rowspan' => $span[1]] as $attr => $n) {
                    if ($n !== '' && ctype_digit($n) && (int) $n > 1 && (int) $n < 50) {
                        $child->setAttribute($attr, $n);
                    }
                }
                if ($tag === 'a') {
                    if (preg_match('#^(https?://|/|mailto:)#i', $href)) {
                        $child->setAttribute('href', $href);
                        $child->setAttribute('rel', 'noopener noreferrer');
                    }
                }
            } elseif ($child instanceof \DOMComment) {
                $node->removeChild($child);
            }
        }
    }
}
