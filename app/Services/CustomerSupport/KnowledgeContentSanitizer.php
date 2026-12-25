<?php

namespace App\Services\CustomerSupport;

/**
 * Build 14 Knowledge Base rich-text sanitizer.
 *
 * Article bodies are the only place in Customer Support where stored HTML is
 * rendered instead of escaped, so the HTML has to be reduced to a known-safe
 * subset BEFORE it reaches the database. Nothing existed for this in the
 * project: every other view escapes with esc(), and no HTML purifier is
 * available, so this class is the single gate for article content.
 *
 * Rules enforced here:
 *   - only whitelisted tags survive; unknown tags are unwrapped (their text is
 *     kept) and dangerous tags are dropped with their contents
 *   - only whitelisted attributes survive, so on* handlers and inline style
 *     can never be stored
 *   - href / src must be http, https, mailto or a site-relative path, which
 *     blocks javascript:, data: and vbscript: payloads
 *   - comments and processing instructions are removed
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeContentSanitizer
{
    /** Tags kept, with the attributes each one may keep. */
    const ALLOWED_TAGS = array(
        'p' => array(),
        'br' => array(),
        'hr' => array(),
        'strong' => array(),
        'b' => array(),
        'em' => array(),
        'i' => array(),
        'u' => array(),
        's' => array(),
        'sub' => array(),
        'sup' => array(),
        'ul' => array(),
        'ol' => array(),
        'li' => array(),
        'h2' => array(),
        'h3' => array(),
        'h4' => array(),
        'blockquote' => array(),
        'pre' => array(),
        'code' => array(),
        'table' => array(),
        'thead' => array(),
        'tbody' => array(),
        'tr' => array(),
        'th' => array(),
        'td' => array(),
        'a' => array('href', 'title'),
        'img' => array('src', 'alt', 'title')
    );

    /** Tags removed together with everything inside them. */
    const FORBIDDEN_TAGS = array(
        'script',
        'style',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'form',
        'input',
        'button',
        'select',
        'option',
        'textarea',
        'link',
        'meta',
        'base',
        'svg',
        'math',
        'template',
        'noscript'
    );

    /** Block-level tags that become a line break in the plain-text form. */
    const BLOCK_TAGS = array(
        'p',
        'div',
        'br',
        'hr',
        'ul',
        'ol',
        'li',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'blockquote',
        'pre',
        'table',
        'tr'
    );

    const MAX_CONTENT_BYTES = 262144;

    /**
     * Reduce submitted article HTML to the safe subset.
     *
     * @param string $html
     * @return string
     */
    public function sanitize($html)
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        if (strlen($html) > self::MAX_CONTENT_BYTES) {
            $html = substr($html, 0, self::MAX_CONTENT_BYTES);
        }

        /* Strip anything that could still execute if the DOM pass is skipped. */
        $html = $this->removeForbiddenBlocks($html);

        if (!class_exists('\DOMDocument')) {
            return $this->fallbackSanitize($html);
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML(
            '<!DOCTYPE html><html><head>'
            . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '</head><body>' . $html . '</body></html>'
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return $this->fallbackSanitize($html);
        }

        $bodies = $document->getElementsByTagName('body');

        if ($bodies->length === 0) {
            return $this->fallbackSanitize($html);
        }

        $body = $bodies->item(0);
        $this->cleanChildren($body);

        $output = '';

        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Plain-text version of article HTML.
     *
     * Ticket messages are stored as plain text and rendered with esc(), so
     * "insert content" into a reply must never carry markup across.
     *
     * @param string $html
     * @param int $maxLength 0 for no limit
     * @return string
     */
    public function toPlainText($html, $maxLength = 0)
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $html = $this->removeForbiddenBlocks($html);

        /* List items keep a readable bullet. */
        $html = preg_replace('#<li[^>]*>#i', "\n- ", $html);

        /* Block boundaries become line breaks before tags are stripped. */
        foreach (self::BLOCK_TAGS as $tag) {
            $html = preg_replace('#</?' . $tag . '[^>]*>#i', "\n", $html);
        }

        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(array("\r\n", "\r"), "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/ *\n */', "\n", $text);
        $text = trim($text);

        if ((int) $maxLength > 0 && function_exists('mb_strlen')) {
            if (mb_strlen($text, 'UTF-8') > (int) $maxLength) {
                $text = rtrim(mb_substr($text, 0, (int) $maxLength, 'UTF-8')) . '...';
            }
        } elseif ((int) $maxLength > 0 && strlen($text) > (int) $maxLength) {
            $text = rtrim(substr($text, 0, (int) $maxLength)) . '...';
        }

        return $text;
    }

    /**
     * Short single-line excerpt for lists and search results.
     */
    public function excerpt($html, $maxLength = 180)
    {
        $text = $this->toPlainText($html, 0);
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        $maxLength = max(20, (int) $maxLength);

        if (function_exists('mb_strlen')) {
            if (mb_strlen($text, 'UTF-8') <= $maxLength) {
                return $text;
            }

            return rtrim(mb_substr($text, 0, $maxLength, 'UTF-8')) . '...';
        }

        if (strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(substr($text, 0, $maxLength)) . '...';
    }

    /**
     * Drop forbidden elements together with their contents, before any DOM
     * parsing, so a malformed payload cannot survive by confusing the parser.
     */
    protected function removeForbiddenBlocks($html)
    {
        foreach (self::FORBIDDEN_TAGS as $tag) {
            $html = preg_replace(
                '#<' . $tag . '\b[^>]*>.*?</' . $tag . '\s*>#is',
                '',
                (string) $html
            );

            $html = preg_replace('#</?' . $tag . '\b[^>]*>#i', '', (string) $html);
        }

        /* HTML comments can hide conditional scripts. */
        $html = preg_replace('/<!--.*?-->/s', '', (string) $html);

        return (string) $html;
    }

    /**
     * Used only when the DOM extension is unavailable: keep text and the
     * simplest inline formatting, drop everything else.
     */
    protected function fallbackSanitize($html)
    {
        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4>'
            . '<blockquote><pre><code>';

        $text = strip_tags((string) $html, $allowed);

        return trim((string) preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $text));
    }

    /**
     * Recursively clean the children of one node.
     *
     * @param \DOMNode $node
     */
    protected function cleanChildren($node)
    {
        if (!$node->hasChildNodes()) {
            return;
        }

        /* Snapshot the list: the DOM changes while we walk it. */
        $children = array();

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            $this->cleanNode($child);
        }
    }

    /**
     * @param \DOMNode $child
     */
    protected function cleanNode($child)
    {
        $parent = $child->parentNode;

        if ($parent === null) {
            return;
        }

        if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
            $parent->removeChild($child);

            return;
        }

        if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
            if ($child->nodeType === XML_CDATA_SECTION_NODE) {
                $parent->replaceChild(
                    $child->ownerDocument->createTextNode($child->textContent),
                    $child
                );
            }

            return;
        }

        if ($child->nodeType !== XML_ELEMENT_NODE) {
            $parent->removeChild($child);

            return;
        }

        $tag = strtolower($child->nodeName);

        if (in_array($tag, self::FORBIDDEN_TAGS, true)) {
            $parent->removeChild($child);

            return;
        }

        /* Clean descendants first so unwrapping cannot reintroduce anything. */
        $this->cleanChildren($child);

        if (!array_key_exists($tag, self::ALLOWED_TAGS)) {
            $this->unwrap($child);

            return;
        }

        $this->cleanAttributes($child, $tag);

        if ($tag === 'a' && !$this->cleanUrlAttribute($child, 'href', true)) {
            $this->unwrap($child);

            return;
        }

        if ($tag === 'img' && !$this->cleanUrlAttribute($child, 'src', false)) {
            $parent->removeChild($child);

            return;
        }

        if ($tag === 'a') {
            /* External links open safely; internal links stay in place. */
            $href = (string) $child->getAttribute('href');

            if (stripos($href, 'http://') === 0 || stripos($href, 'https://') === 0) {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    /**
     * Remove every attribute that is not whitelisted for this tag.
     *
     * @param \DOMElement $element
     * @param string $tag
     */
    protected function cleanAttributes($element, $tag)
    {
        $allowed = self::ALLOWED_TAGS[$tag];
        $names = array();

        if ($element->attributes !== null) {
            foreach ($element->attributes as $attribute) {
                $names[] = $attribute->nodeName;
            }
        }

        foreach ($names as $name) {
            if (!in_array(strtolower($name), $allowed, true)) {
                $element->removeAttribute($name);
            }
        }
    }

    /**
     * Validate a URL attribute. Only http, https, site-relative paths and
     * (for links) mailto are accepted.
     *
     * @param \DOMElement $element
     * @param string $attribute
     * @param bool $allowMailto
     * @return bool
     */
    protected function cleanUrlAttribute($element, $attribute, $allowMailto)
    {
        $value = trim((string) $element->getAttribute($attribute));

        if ($value === '') {
            return false;
        }

        /* Collapse whitespace and control characters used to hide schemes. */
        $probe = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $value));

        if (
            strpos($probe, 'javascript:') === 0
            || strpos($probe, 'vbscript:') === 0
            || strpos($probe, 'data:') === 0
            || strpos($probe, 'file:') === 0
        ) {
            return false;
        }

        if (strpos($probe, 'http://') === 0 || strpos($probe, 'https://') === 0) {
            $element->setAttribute($attribute, $value);

            return true;
        }

        if ($allowMailto && strpos($probe, 'mailto:') === 0) {
            $element->setAttribute($attribute, $value);

            return true;
        }

        /* Site-relative path, anchor or query only. */
        if (preg_match('#^(/|\./|\#|\?)[^\s]*$#', $value)) {
            $element->setAttribute($attribute, $value);

            return true;
        }

        return false;
    }

    /**
     * Replace an element with its children, keeping the readable text.
     *
     * @param \DOMNode $element
     */
    protected function unwrap($element)
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
