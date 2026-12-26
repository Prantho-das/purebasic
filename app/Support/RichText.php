<?php

namespace App\Support;

/**
 * Cleans HTML from the admin rich-text editor before it is stored.
 *
 * Allow-list: paragraphs, line breaks, bold/italic/underline/strike, sub/superscript, headings (h2–h4), lists,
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
        'sub' => [], 'sup' => [],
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

    /** True if the text holds HTML tags (older rows of some tables are plain text with line breaks). */
    public static function isHtml($text)
    {
        return (bool) preg_match('#<\s*/?\s*[a-z][a-z0-9]*\b[^>]*>#i', (string) $text);
    }

    /**
     * Safe HTML for showing a field that may be rich text or older plain text: HTML is cleaned,
     * plain text is escaped with its line breaks kept (blank lines start a new paragraph).
     */
    public static function show($text)
    {
        $text = (string) $text;
        if (self::isHtml($text)) {
            return (string) self::clean($text);
        }
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return '';
        }
        $paras = preg_split('/\n\s*\n/', $text);
        return implode('', array_map(function ($p) {
            return '<p>' . nl2br(e(trim($p)), false) . '</p>';
        }, $paras));
    }

    /**
     * Safe HTML for an exam question or explanation. Besides the editor's HTML this understands the
     * older ways they were typed: inline tags with plain line breaks, and the two characters \n as a
     * line break, with "src:uploads/..." on its own line as a picture.
     */
    public static function question($text)
    {
        $html = self::questionEditable($text);
        $html = preg_replace_callback('#(^|>|\\\\n)\s*src:([^<>"\'\\\\]+?)\s*(?=<|\\\\n|$)#', function ($m) {
            return $m[1] . '<img src="/' . ltrim($m[2], '/ ') . '" alt="">';
        }, $html);
        return str_replace('\n', '<br>', $html);
    }

    /** The same text for the rich-text editor: the typed \n and src: marks stay as they are. */
    public static function questionEditable($text)
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        // Only real formatting tags count: "<10%" or "<name@mail.com>" is text.
        $tags = implode('|', array_merge(array_keys(self::ALLOWED), array_keys(self::RENAME), self::DROP_WITH_CONTENT, ['span', 'font']));
        $tag = '/?(?:' . $tags . ')(?:\s[^>]*)?/?>';
        if (!preg_match('#<' . $tag . '#i', $text)) {
            return nl2br(e($text, false), false);
        }
        // Next to tags, any other "<" (SG <1.012) is text too; the HTML parser would swallow what follows it.
        $text = preg_replace('#<(?!' . $tag . '|!--)#i', '&lt;', $text);
        if (!preg_match('#<(p|div|h[1-6]|ul|ol|table|blockquote)\b#i', $text)) {
            $text = nl2br($text, false);
        }
        return (string) self::clean($text);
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
                    // no usable address: keep the words, drop the link
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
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

    // ----- exam options: one line of plain text with bold / italic / underline / sub / superscript ----------------

    /** Formatting an exam option may keep. Options are stored as plain text with only these bare tags. */
    const OPTION_TAGS = ['b', 'i', 'u', 'sub', 'sup'];
    const OPTION_RENAME = ['strong' => 'b', 'em' => 'i'];

    /**
     * The option editor's HTML as stored: text (entities decoded, so "< 5 mm" stays as typed), the allowed
     * tags without attributes, and a line break as the literal "\n" the exam pages already split on.
     */
    public static function cleanOption($html)
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div id="rt-root">' . $html . '</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('rt-root');
        $out = $root ? self::optionNode($root) : '';

        $out = str_replace("\xC2\xA0", ' ', $out);
        $out = preg_replace('/[ \t\r\n]+/', ' ', $out);
        // Drop empty or touching tags: <b></b>, <b> </b> → " ", </b><b> → ""
        do {
            $before = $out;
            $out = preg_replace('#<(b|i|u|sub|sup)>(\s*)</\1>#', '$2', $out);
            $out = preg_replace('#</(b|i|u|sub|sup)><\1>#', '', $out);
        } while ($out !== $before);
        $out = preg_replace('#^(\\\\n|\s)+|(\\\\n|\s)+$#', '', $out);
        return trim($out);
    }

    private static function optionNode(\DOMNode $node)
    {
        $s = '';
        foreach (iterator_to_array($node->childNodes) as $c) {
            if ($c->nodeType === XML_TEXT_NODE || $c->nodeType === XML_CDATA_SECTION_NODE) {
                $s .= $c->nodeValue;
                continue;
            }
            if ($c->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $tag = strtolower($c->nodeName);
            $tag = self::OPTION_RENAME[$tag] ?? $tag;
            if ($tag === 'br') {
                $s .= '\n';
            } elseif (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                continue;
            } elseif (in_array($tag, self::OPTION_TAGS, true)) {
                $inner = self::optionNode($c);
                $s .= $inner === '' ? '' : '<' . $tag . '>' . $inner . '</' . $tag . '>';
            } elseif (in_array($tag, ['p', 'div', 'li'], true)) {
                $inner = self::optionNode($c);
                $s .= ($s !== '' && $inner !== '' ? '\n' : '') . $inner;
            } else {
                $s .= self::optionNode($c);
            }
        }
        return $s;
    }

    /**
     * Safe HTML for (a part of) an option: everything is escaped, then only the bare allowed tags come back,
     * and they are balanced so a part such as "<b>A" (the pages split "A. text" on the first dot) cannot
     * make the rest of the page bold.
     */
    public static function option($text)
    {
        $s = e((string) $text);
        $s = preg_replace_callback('#&lt;(/?)(b|i|u|sub|sup)&gt;#i', function ($m) { return '<' . $m[1] . strtolower($m[2]) . '>'; }, $s);
        $parts = preg_split('#(</?(?:b|i|u|sub|sup)>)#', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        $open = [];
        foreach ($parts as $p) {
            if (preg_match('#^<(/?)(b|i|u|sub|sup)>$#', $p, $m)) {
                if ($m[1] === '') {
                    $open[] = $m[2];
                    $out .= $p;
                } elseif (in_array($m[2], $open, true)) {
                    while ($open) {          // close whatever was opened inside it first
                        $t = array_pop($open);
                        $out .= '</' . $t . '>';
                        if ($t === $m[2]) break;
                    }
                }                            // a closing tag with nothing open is dropped
            } else {
                $out .= $p;
            }
        }
        while ($open) {
            $out .= '</' . array_pop($open) . '>';
        }
        return $out;
    }

    /**
     * [before, after] the first dot, as the review pages split "A. text", with formatting that spans the dot
     * kept on both sides ("<b>A. text</b>" gives "<b>A</b>" and "<b> text</b>"). Without a
     * dot it returns [text], like explode().
     */
    public static function splitFirstDot($text)
    {
        $text = (string) $text;
        $parts = explode('.', $text, 2);
        if (count($parts) < 2) {
            return [$text];
        }
        $open = [];
        preg_match_all('#<(/?)(b|i|u|sub|sup)>#', $parts[0], $m, PREG_SET_ORDER);
        foreach ($m as $t) {
            if ($t[1] === '') {
                $open[] = $t[2];
            } elseif (($i = array_search($t[2], array_reverse($open, true), true)) !== false) {
                array_splice($open, $i, 1);
            }
        }
        $reopen = implode('', array_map(function ($t) { return '<' . $t . '>'; }, $open));
        $close = implode('', array_map(function ($t) { return '</' . $t . '>'; }, array_reverse($open)));
        return [$parts[0] . $close, $reopen . $parts[1]];
    }

    /** The option's words only (no formatting), e.g. for the mobile app or a length check. */
    public static function optionPlain($text)
    {
        return preg_replace('#</?(b|i|u|sub|sup)>#i', '', (string) $text);
    }
}
