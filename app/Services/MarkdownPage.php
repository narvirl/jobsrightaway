<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Turns a rendered page into Markdown for AI agents that ask for it (Accept: text/markdown).
 * It keeps the page's main content (headings, text, links, lists and tables) and drops the
 * chrome agents don't need: scripts, icons, forms, ads and sponsored boxes.
 */
class MarkdownPage
{
    /**
     * Elements removed with everything inside them.
     */
    private const DROPPED = [
        '//script', '//style', '//noscript', '//template', '//svg', '//iframe', '//button',
        '//select', '//input', '//textarea', '//datalist', '//img', '//picture', '//video', '//audio',
        '//*[@aria-hidden="true"]', '//*[@hidden]', '//*[contains(concat(" ", normalize-space(@class), " "), " sr-only ")]',
        '//*[@data-ad]', '//*[@data-sponsored-jobs]', '//*[@data-careerjet-jobs]', '//*[@data-toast]',
        // Search filter drawer and "sign in to save" prompts: controls for people, not content.
        '//*[@id="filters-panel"]', '//a[contains(@href, "/login?")]',
    ];

    /**
     * Stands in for list indentation until the end, so trimming stray spaces never removes it.
     */
    private const INDENT = "\x01";

    private const BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'details', 'div', 'dl', 'fieldset', 'figcaption', 'figure',
        'footer', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'section', 'summary', 'table', 'ul',
    ];

    public function fromHtml(string $html, string $fallbackUrl): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);

        $title = $this->text($xpath->query('//title')->item(0));
        $description = $xpath->query('//meta[@name="description"]/@content')->item(0)?->nodeValue;
        $url = $xpath->query('//link[@rel="canonical"]/@href')->item(0)?->nodeValue ?: $fallbackUrl;
        $main = $xpath->query('//main')->item(0) ?? $xpath->query('//body')->item(0);

        foreach (self::DROPPED as $query) {
            foreach (iterator_to_array($xpath->query($query, $main)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $frontMatter = array_filter([
            'title' => $title,
            'description' => $description ? trim($description) : null,
            'url' => $url,
        ]);

        $lines = ['---'];
        foreach ($frontMatter as $key => $value) {
            $lines[] = $key.': '.json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $lines[] = '---';

        $body = $this->tidy($main ? $this->children($main, $url) : '');

        return implode("\n", $lines)."\n\n".str_replace(self::INDENT, '  ', $body)."\n";
    }

    private function children(DOMNode $node, string $baseUrl): string
    {
        $markdown = '';

        foreach ($node->childNodes as $child) {
            $markdown .= $this->node($child, $baseUrl);
        }

        return $markdown;
    }

    private function node(DOMNode $node, string $baseUrl): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return preg_replace('/\s+/u', ' ', $node->nodeValue ?? '');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        return match (true) {
            (bool) preg_match('/^h([1-6])$/', $tag, $level) => "\n\n".str_repeat('#', (int) $level[1]).' '.$this->inline($node, $baseUrl)."\n\n",
            $tag === 'a' => $this->link($node, $baseUrl),
            in_array($tag, ['strong', 'b'], true) => $this->wrap($this->children($node, $baseUrl), '**'),
            in_array($tag, ['em', 'i'], true) => $this->wrap($this->children($node, $baseUrl), '*'),
            $tag === 'code' => $this->wrap($this->children($node, $baseUrl), '`'),
            $tag === 'br' => "\n",
            $tag === 'hr' => "\n\n---\n\n",
            in_array($tag, ['ul', 'ol'], true) => $this->list($node, $baseUrl),
            $tag === 'table' => $this->table($node, $baseUrl),
            $tag === 'dt' => "\n\n**".trim($this->inline($node, $baseUrl)).'**',
            $tag === 'dd' => "\n".trim($this->inline($node, $baseUrl))."\n\n",
            $tag === 'blockquote' => "\n\n> ".trim(str_replace("\n", "\n> ", $this->tidy($this->children($node, $baseUrl))))."\n\n",
            // Spans often sit side by side with no space between them ("Pune" "12"), so keep them apart.
            $tag === 'span' => ' '.$this->children($node, $baseUrl).' ',
            in_array($tag, self::BLOCKS, true) => "\n\n".$this->children($node, $baseUrl)."\n\n",
            default => $this->children($node, $baseUrl),
        };
    }

    private function link(DOMElement $node, string $baseUrl): string
    {
        $label = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace("\n", ' ', $this->children($node, $baseUrl)))));
        $label = $label !== '' ? $label : trim((string) $node->getAttribute('aria-label'));
        $href = trim($node->getAttribute('href'));

        if ($label === '' || $href === '' || str_starts_with($href, '#') || str_starts_with($href, 'javascript:')) {
            return $label;
        }

        return '['.str_replace(['[', ']'], ['\[', '\]'], $label).']('.$this->absolute($href, $baseUrl).')';
    }

    private function list(DOMElement $node, string $baseUrl): string
    {
        $ordered = strtolower($node->tagName) === 'ol';
        $items = [];
        $position = 1;

        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                continue;
            }

            $content = $this->tidy($this->children($child, $baseUrl));

            if ($content === '') {
                continue;
            }

            $marker = $ordered ? ($position++).'. ' : '- ';
            $items[] = $marker.str_replace("\n", "\n".self::INDENT, $content);
        }

        return $items === [] ? '' : "\n\n".implode("\n", $items)."\n\n";
    }

    private function table(DOMElement $node, string $baseUrl): string
    {
        $rows = [];

        foreach ((new DOMXPath($node->ownerDocument))->query('.//tr', $node) as $row) {
            $cells = [];
            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = str_replace('|', '\|', trim(preg_replace('/\s+/u', ' ', $this->inline($cell, $baseUrl))));
                }
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            return '';
        }

        $width = max(array_map('count', $rows));
        $line = fn (array $cells) => '| '.implode(' | ', array_pad($cells, $width, '')).' |';
        $lines = [$line($rows[0]), $line(array_fill(0, $width, '---'))];

        foreach (array_slice($rows, 1) as $cells) {
            $lines[] = $line($cells);
        }

        return "\n\n".implode("\n", $lines)."\n\n";
    }

    /**
     * The element's content on one line, for headings and table cells.
     */
    private function inline(DOMNode $node, string $baseUrl): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->children($node, $baseUrl)));
    }

    private function wrap(string $text, string $marker): string
    {
        $trimmed = trim($text);

        return $trimmed === '' ? $text : $marker.$trimmed.$marker.(str_ends_with($text, ' ') ? ' ' : '');
    }

    private function text(?DOMNode $node): ?string
    {
        $text = $node ? trim(preg_replace('/\s+/u', ' ', $node->textContent)) : '';

        return $text !== '' ? $text : null;
    }

    private function absolute(string $href, string $baseUrl): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $href)) {
            return $href;
        }

        $parts = parse_url($baseUrl);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($href, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$href;
        }

        return $origin.(str_starts_with($href, '/') ? $href : '/'.$href);
    }

    /**
     * Trims every line and leaves at most one blank line between blocks.
     */
    private function tidy(string $markdown): string
    {
        $lines = array_map(fn (string $line) => preg_replace('/ {2,}/', ' ', trim($line, " \t\r")), explode("\n", $markdown));
        $markdown = preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines));

        // A blank line inside a list item would end the list, so keep the item's lines together.
        $markdown = preg_replace("/\n\n(".self::INDENT.'+)/', "\n$1", $markdown);

        return trim($markdown, " \t\r\n");
    }
}
