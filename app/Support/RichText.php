<?php

namespace App\Support;

/**
 * Cleans HTML from the admin rich-text editor before it is stored.
 *
 * Allow-list: paragraphs, line breaks, bold/italic/underline/strike, headings (h2–h4), lists,
 * quotes, simple tables and links (http, https, mailto, tel only). Every other attribute is
 * dropped (no style, class, on* handlers). script/style/iframe/form elements are removed with
 * their content; any other tag is unwrapped and its text kept. External links open in a new tab
 * with rel="noopener noreferrer".
 *
 * Stored HTML is printed unescaped on public pages, so this runs on every save: an admin with a
 * limited role must not be able to plant script that runs in a super admin's browser.
 */
class RichText
{
    const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href'], 'hr' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
    ];

    const RENAME = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'strike' => 's', 'del' => 's', 'div' => 'p'];

    const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button',
        'textarea', 'select', 'option', 'svg', 'math', 'meta', 'link', 'base', 'title', 'head', 'noscript', 'template',
        'video', 'audio', 'source', 'canvas', 'img', 'picture',
    ];

    /** Clean HTML; null when nothing visible is left. */
    public static function clean($html)
    {
        $html = trim((string) $html);
        if ($html === '') {
            return null;
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div id="rt-root">' . $html . '</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('rt-root');
        if (!$root) {
            return null;
        }
        self::walk($root, $doc);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim(preg_replace('#(<p>(\s|&nbsp;|<br>)*</p>\s*)+$#', '', $out));
        $visible = trim(html_entity_decode(strip_tags($out), ENT_QUOTES, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0");
        return $visible === '' ? null : $out;
    }

    /** Plain text of stored rich text (for previews and search). */
    public static function plain($html, $limit = null)
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ' ', (string) $html)), ENT_QUOTES, 'UTF-8')));
        return $limit && mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . '…' : $text;
    }

    private static function walk(\DOMNode $node, \DOMDocument $doc)
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction || $child instanceof \DOMCdataSection) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof \DOMElement)) {
                continue;   // text
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }
            if (isset(self::RENAME[$tag])) {
                $child = self::rename($child, self::RENAME[$tag], $doc);
                $tag = self::RENAME[$tag];
            }
            self::walk($child, $doc);

            if (!array_key_exists($tag, self::ALLOWED)) {
                // unwrap: keep the children, drop the tag
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $keep = self::ALLOWED[$tag];
            foreach (iterator_to_array($child->attributes) as $attr) {
                if (!in_array(strtolower($attr->name), $keep, true)) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $href = trim((string) $child->getAttribute('href'));
                if (!preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
                    $child->removeAttribute('href');
                } elseif (preg_match('#^https?://#i', $href)) {
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
            foreach (['colspan', 'rowspan'] as $a) {
                if ($child->hasAttribute($a) && !ctype_digit($child->getAttribute($a))) {
                    $child->removeAttribute($a);
                }
            }
        }
    }

    private static function rename(\DOMElement $el, $to, \DOMDocument $doc)
    {
        $new = $doc->createElement($to);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);
        return $new;
    }
}
