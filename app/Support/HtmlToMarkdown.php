<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Small, dependency-free HTML -> Markdown converter used to answer `Accept: text/markdown`.
 * It keeps headings, paragraphs, lists, links, emphasis, tables and image alt text, and drops
 * navigation, scripts, styles, forms, icons and other chrome that costs tokens but carries no content.
 */
class HtmlToMarkdown
{
    private const DROP = ['script', 'style', 'noscript', 'svg', 'nav', 'footer', 'form', 'button', 'iframe', 'select',
        'textarea', 'input', 'template', 'head', 'canvas', 'video', 'audio', 'dialog'];

    public function convert(string $html, ?string $baseUrl = null): string
    {
        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementsByTagName('main')->item(0) ?? $doc->getElementsByTagName('body')->item(0);
        if (! $root) {
            return '';
        }

        $this->baseUrl = $baseUrl ? rtrim($baseUrl, '/') : null;
        $text = $this->children($root);

        // Tidy whitespace: no trailing spaces, max one blank line between blocks.
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text) . "\n";
    }

    private ?string $baseUrl = null;

    private function children(DOMNode $node, int $listDepth = 0): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= $this->node($child, $listDepth);
        }

        return $out;
    }

    private function node(DOMNode $node, int $listDepth): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = preg_replace('/\s+/u', ' ', $node->textContent);

            return $text === ' ' && false ? '' : $text;
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, self::DROP, true) || $node->hasAttribute('hidden') || $node->getAttribute('aria-hidden') === 'true') {
            return '';
        }

        switch ($tag) {
            case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                $text = $this->inline($node);

                return $text === '' ? '' : "\n\n" . str_repeat('#', (int) $tag[1]) . ' ' . $text . "\n\n";

            case 'p':
                $text = $this->inline($node);

                return $text === '' ? '' : "\n\n" . $text . "\n\n";

            case 'br':
                return "  \n";

            case 'hr':
                return "\n\n---\n\n";

            case 'strong': case 'b':
                $t = $this->inline($node);

                return $t === '' ? '' : '**' . $t . '**';

            case 'em': case 'i':
                // Icon fonts use empty <i class="fas ..."> elements
                $t = $this->inline($node);

                return $t === '' ? '' : '*' . $t . '*';

            case 'a':
                $text = $this->inline($node);
                $href = trim($node->getAttribute('href'));
                if ($text === '') {
                    return '';
                }
                if ($href === '' || $href[0] === '#' || str_starts_with($href, 'javascript:')) {
                    return $text;
                }

                return '[' . $text . '](' . $this->absolute($href) . ')';

            case 'img':
                $alt = trim($node->getAttribute('alt'));

                return $alt === '' ? '' : '![' . $alt . '](' . $this->absolute($node->getAttribute('src')) . ')';

            case 'ul': case 'ol':
                return "\n\n" . $this->listItems($node, $tag === 'ol', $listDepth) . "\n\n";

            case 'li':
                return $this->inline($node);

            case 'blockquote':
                $inner = trim($this->children($node, $listDepth));

                return $inner === '' ? '' : "\n\n> " . str_replace("\n", "\n> ", $inner) . "\n\n";

            case 'table':
                return "\n\n" . $this->table($node) . "\n\n";

            case 'pre':
                return "\n\n```\n" . trim($node->textContent) . "\n```\n\n";

            case 'code':
                return '`' . trim($node->textContent) . '`';

            case 'div': case 'section': case 'article': case 'main': case 'header': case 'aside': case 'figure': case 'figcaption': case 'details': case 'summary': case 'address':
                $inner = $this->children($node, $listDepth);

                return "\n" . $inner . "\n";

            default:
                return $this->children($node, $listDepth);
        }
    }

    /** Inline rendering: children flattened onto one line. */
    private function inline(DOMNode $node): string
    {
        $text = $this->children($node);
        $text = preg_replace('/\s+/u', ' ', str_replace("  \n", ' ', $text));

        return trim($text);
    }

    private function listItems(DOMElement $list, bool $ordered, int $depth): string
    {
        $lines = [];
        $i = 1;
        foreach ($list->childNodes as $li) {
            if (! $li instanceof DOMElement || strtolower($li->tagName) !== 'li') {
                continue;
            }

            // Text of the item itself, nested lists rendered beneath it
            $text = '';
            $nested = '';
            foreach ($li->childNodes as $c) {
                if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['ul', 'ol'], true)) {
                    $nested .= "\n" . $this->listItems($c, strtolower($c->tagName) === 'ol', $depth + 1);
                } else {
                    $text .= $this->node($c, $depth);
                }
            }
            $text = trim(preg_replace('/\s+/u', ' ', $text));
            if ($text === '' && trim($nested) === '') {
                continue;
            }

            $marker = $ordered ? ($i++) . '.' : '-';
            $lines[] = str_repeat('  ', $depth) . $marker . ' ' . $text . rtrim($nested);
        }

        return implode("\n", $lines);
    }

    private function table(DOMElement $table): string
    {
        $rows = [];
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = str_replace('|', '\\|', $this->inline($cell));
                }
            }
            if ($cells) {
                $rows[] = $cells;
            }
        }
        if (! $rows) {
            return '';
        }

        $width = max(array_map('count', $rows));
        $lines = [];
        foreach ($rows as $n => $cells) {
            $cells = array_pad($cells, $width, '');
            $lines[] = '| ' . implode(' | ', $cells) . ' |';
            if ($n === 0) {
                $lines[] = '|' . str_repeat(' --- |', $width);
            }
        }

        return implode("\n", $lines);
    }

    private function absolute(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $url) || ! $this->baseUrl) {
            return $url;
        }

        return $this->baseUrl . '/' . ltrim($url, '/');
    }
}
