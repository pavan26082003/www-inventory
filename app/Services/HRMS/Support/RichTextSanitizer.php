<?php

namespace App\Services\HRMS\Support;

/**
 * HRMS-owned HTML sanitizer for recruitment-authored rich text.
 *
 * The browser editor is an authoring aid only. This service remains the
 * authoritative server-side boundary before HTML is persisted or rendered.
 * PHP 7.4 compatible.
 */
class RichTextSanitizer
{
    /** @var array<int,string> */
    private $allowedTags = array(
        'div','p','br','h1','h2','h3','h4','strong','b','em','i','u','s','strike',
        'ol','ul','li','blockquote','table','thead','tbody','tfoot','tr','th','td',
        'a','span','hr','pre','code','sub','sup'
    );

    /** @var array<int,string> */
    private $allowedStyleProperties = array(
        'color','background-color','font-family','font-size','font-style','font-weight',
        'line-height','text-align','text-decoration','letter-spacing','white-space',
        'word-break','overflow-wrap','margin','margin-top','margin-right','margin-bottom',
        'margin-left','padding','padding-top','padding-right','padding-bottom','padding-left',
        'border','border-top','border-right','border-bottom','border-left','border-color',
        'border-style','border-width','border-collapse','width','max-width','min-width',
        'height','max-height','vertical-align','display','page-break-before','page-break-after'
    );

    /**
     * @param array<int,string> $allowedMergeFields
     * @param array<string,mixed> $options
     */
    public function sanitize(string $html, array $allowedMergeFields = array(), array $options = array()): string
    {
        $html = trim($html);
        $maxLength = isset($options['max_length']) ? max(1000, (int) $options['max_length']) : 500000;
        if ($html === '') {
            throw new \InvalidArgumentException((string) ($options['required_message'] ?? 'Rich text content is required.'));
        }
        if (strlen($html) > $maxLength) {
            throw new \InvalidArgumentException('Rich text content is too large.');
        }
        if (!class_exists('DOMDocument')) {
            $clean = $this->sanitizeWithoutDom($html);
            if ($clean === '' || trim(strip_tags($clean)) === '') {
                throw new \InvalidArgumentException('Rich text content has no safe text.');
            }
            $this->assertKnownMergeFields($clean, $allowedMergeFields);
            return $clean;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8"><div data-erp-rich-root="1">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        if (!$loaded) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            throw new \InvalidArgumentException('Rich text HTML is invalid.');
        }

        $xpath = new \DOMXPath($dom);
        $this->removeUnsafeElements($xpath);
        $this->unwrapUnknownElements($dom, $xpath);
        $this->sanitizeAttributes($xpath);
        $this->removeComments($xpath);

        $root = $xpath->query('//*[@data-erp-rich-root="1"]')->item(0);
        $clean = '';
        if ($root) {
            foreach ($root->childNodes as $child) {
                $clean .= $dom->saveHTML($child);
            }
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $clean = trim($clean);
        if ($clean === '' || trim(strip_tags($clean)) === '') {
            throw new \InvalidArgumentException('Rich text content has no safe text.');
        }
        $this->assertKnownMergeFields($clean, $allowedMergeFields);
        return $clean;
    }

    /** @param array<int,string> $allowedMergeFields */
    public function sanitizeSubject(string $subject, array $allowedMergeFields = array(), int $maxLength = 240): string
    {
        $subject = trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags($subject)) ?? '');
        if ($subject === '') {
            throw new \InvalidArgumentException('Template subject is required.');
        }
        if (strlen($subject) > $maxLength) {
            throw new \InvalidArgumentException('Template subject is too long.');
        }
        $this->assertKnownMergeFields($subject, $allowedMergeFields);
        return $subject;
    }

    /** @param array<int,string> $allowedMergeFields */
    public function assertKnownMergeFields(string $content, array $allowedMergeFields): void
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $content, $matches);
        if (empty($matches[1])) {
            return;
        }
        $allowed = array_fill_keys(array_values(array_unique($allowedMergeFields)), true);
        $unknown = array();
        foreach ((array) $matches[1] as $field) {
            if (!isset($allowed[$field])) {
                $unknown[$field] = true;
            }
        }
        if (!empty($unknown)) {
            throw new \InvalidArgumentException(
                'Unsupported merge field(s): ' . implode(', ', array_keys($unknown)) . '.'
            );
        }
    }

    private function removeUnsafeElements(\DOMXPath $xpath): void
    {
        $tags = array(
            'script','style','iframe','object','embed','form','input','button','textarea','select',
            'option','meta','link','base','svg','math','video','audio','canvas','picture','source'
        );
        foreach ($tags as $tag) {
            $nodes = $xpath->query('//' . $tag);
            if (!$nodes) {
                continue;
            }
            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                if ($node && $node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }
    }

    private function unwrapUnknownElements(\DOMDocument $dom, \DOMXPath $xpath): void
    {
        $nodes = $xpath->query('//*');
        if (!$nodes) {
            return;
        }
        $toUnwrap = array();
        foreach ($nodes as $node) {
            if (!($node instanceof \DOMElement)) {
                continue;
            }
            if ($node->getAttribute('data-erp-rich-root') === '1') {
                continue;
            }
            if (!in_array(strtolower($node->tagName), $this->allowedTags, true)) {
                $toUnwrap[] = $node;
            }
        }
        foreach ($toUnwrap as $node) {
            if (!$node->parentNode) {
                continue;
            }
            while ($node->firstChild) {
                $node->parentNode->insertBefore($node->firstChild, $node);
            }
            $node->parentNode->removeChild($node);
        }
    }

    private function sanitizeAttributes(\DOMXPath $xpath): void
    {
        $nodes = $xpath->query('//*');
        if (!$nodes) {
            return;
        }
        foreach ($nodes as $node) {
            if (!($node instanceof \DOMElement) || !$node->hasAttributes()) {
                continue;
            }
            $remove = array();
            foreach ($node->attributes as $attribute) {
                $name = strtolower((string) $attribute->name);
                $value = trim((string) $attribute->value);
                if ($name === 'data-erp-rich-root') {
                    continue;
                }
                if (strpos($name, 'on') === 0 || strpos($name, 'xmlns') === 0 || strpos($name, 'xlink') === 0) {
                    $remove[] = $attribute->name;
                    continue;
                }
                if (!in_array($name, array('href','title','colspan','rowspan','scope','style'), true)) {
                    $remove[] = $attribute->name;
                    continue;
                }
                if ($name === 'href' && !$this->isSafeHref($value)) {
                    $remove[] = $attribute->name;
                    continue;
                }
                if (in_array($name, array('colspan','rowspan'), true)) {
                    $span = (int) $value;
                    if ($span < 1 || $span > 20) {
                        $remove[] = $attribute->name;
                    } else {
                        $node->setAttribute($attribute->name, (string) $span);
                    }
                    continue;
                }
                if ($name === 'scope' && !in_array(strtolower($value), array('row','col','rowgroup','colgroup'), true)) {
                    $remove[] = $attribute->name;
                    continue;
                }
                if ($name === 'style') {
                    $safeStyle = $this->sanitizeStyle($value);
                    if ($safeStyle === '') {
                        $remove[] = $attribute->name;
                    } else {
                        $node->setAttribute($attribute->name, $safeStyle);
                    }
                }
            }
            foreach ($remove as $name) {
                $node->removeAttribute($name);
            }
            if (strtolower($node->tagName) === 'a' && $node->hasAttribute('href')) {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private function removeComments(\DOMXPath $xpath): void
    {
        $comments = $xpath->query('//comment()');
        if (!$comments) {
            return;
        }
        for ($i = $comments->length - 1; $i >= 0; $i--) {
            $comment = $comments->item($i);
            if ($comment && $comment->parentNode) {
                $comment->parentNode->removeChild($comment);
            }
        }
    }

    private function isSafeHref(string $href): bool
    {
        if ($href === '' || preg_match('/[\x00-\x1F\x7F]/', $href)) {
            return false;
        }
        if (preg_match('/^\{\{\s*[a-zA-Z0-9_]+\s*\}\}$/', $href)) {
            return true;
        }
        return (bool) preg_match('#^(?:https?://|mailto:|tel:|\#|/)#i', $href);
    }

    private function sanitizeStyle(string $style): string
    {
        $safe = array();
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (!in_array($property, $this->allowedStyleProperties, true) || $value === '') {
                continue;
            }
            if (preg_match('/(?:url\s*\(|expression\s*\(|@import|javascript:|vbscript:|behavior\s*:|var\s*\()/i', $value)) {
                continue;
            }
            if (strlen($value) > 160) {
                continue;
            }
            $safe[] = $property . ':' . $value;
        }
        return implode(';', $safe);
    }
    /**
     * Conservative fallback for PHP builds where ext-dom is unavailable.
     * It preserves the same limited document vocabulary and strips all
     * unapproved attributes. DOM remains the preferred path when installed.
     */
    private function sanitizeWithoutDom(string $html): string
    {
        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? '';
        $unsafeTags = 'script|style|iframe|object|embed|form|input|button|textarea|select|option|meta|link|base|svg|math|video|audio|canvas|picture|source';
        $html = preg_replace('#<(' . $unsafeTags . ')\b[^>]*>.*?</\1\s*>#is', '', $html) ?? '';
        $html = preg_replace('#<(' . $unsafeTags . ')\b[^>]*/?>#is', '', $html) ?? '';
        $html = strip_tags($html, '<' . implode('><', $this->allowedTags) . '>');

        $self = $this;
        $html = preg_replace_callback(
            '/<\s*(\/?)\s*([a-zA-Z0-9]+)([^>]*)>/s',
            function (array $match) use ($self): string {
                $closing = $match[1] === '/';
                $tag = strtolower($match[2]);
                if (!in_array($tag, $self->allowedTags, true)) {
                    return '';
                }
                if ($closing) {
                    return '</' . $tag . '>';
                }

                $attributes = array();
                preg_match_all(
                    '/([a-zA-Z_:][-a-zA-Z0-9_:.]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/',
                    (string) $match[3],
                    $attributeMatches,
                    PREG_SET_ORDER
                );
                foreach ($attributeMatches as $attribute) {
                    $name = strtolower((string) ($attribute[1] ?? ''));
                    $value = (string) (($attribute[2] ?? '') !== '' ? $attribute[2] : (($attribute[3] ?? '') !== '' ? $attribute[3] : ($attribute[4] ?? '')));
                    if (strpos($name, 'on') === 0 || !in_array($name, array('href','title','colspan','rowspan','scope','style'), true)) {
                        continue;
                    }
                    if ($name === 'href' && !$self->isSafeHref($value)) {
                        continue;
                    }
                    if (in_array($name, array('colspan','rowspan'), true)) {
                        $span = (int) $value;
                        if ($span < 1 || $span > 20) {
                            continue;
                        }
                        $value = (string) $span;
                    }
                    if ($name === 'scope' && !in_array(strtolower($value), array('row','col','rowgroup','colgroup'), true)) {
                        continue;
                    }
                    if ($name === 'style') {
                        $value = $self->sanitizeStyle($value);
                        if ($value === '') {
                            continue;
                        }
                    }
                    $attributes[] = $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                }
                if ($tag === 'a' && array_search('rel="noopener noreferrer"', $attributes, true) === false) {
                    $attributes[] = 'rel="noopener noreferrer"';
                }
                $suffix = in_array($tag, array('br','hr'), true) ? '>' : '>';
                return '<' . $tag . (empty($attributes) ? '' : ' ' . implode(' ', $attributes)) . $suffix;
            },
            $html
        ) ?? '';

        return trim($html);
    }

}
