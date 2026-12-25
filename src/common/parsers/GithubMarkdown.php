<?php
namespace verbb\doxter\common\parsers;

use cebe\markdown\GithubMarkdown as BaseGithubMarkdown;

/**
 * Fixes output that the library gets wrong. The library finds inline methods by their `@marker` comments.
 */
class GithubMarkdown extends BaseGithubMarkdown
{
    // Constants
    // =========================================================================

    private const QUOTE_WITHOUT_SPACE = '/^>(?=[^ \t=])(?!(?:[-.$]|€|£|¥)?\d)/';


    // Properties
    // =========================================================================

    /**
     * @inheritdoc
     */
    public $keepListStartNumber = true;

    private array $_referenceLabels = [];
    private ?array $_itemTextAfter = null;


    // Protected Methods
    // =========================================================================

    /**
     * Collects the labels of link references before any links are read, as references are often defined at the end.
     */
    protected function prepareMarkers($text): void
    {
        preg_match_all('/^[ >\t]*\[(.+?)\]:/m', $text, $matches);
        $this->_referenceLabels = array_flip(array_map($this->_normalizeLabel(...), $matches[1]));

        parent::prepareMarkers($text);
    }

    /**
     * Ends the paragraph where a table starts, as the library does for headings, lists and quotes.
     */
    protected function consumeParagraph($lines, $current): array
    {
        for ($i = $current + 1; isset($lines[$i]) && ltrim($lines[$i]) !== ''; $i++) {
            if (str_contains($lines[$i + 1] ?? '', '|') && $this->identifyTable($lines[$i], $lines, $i) && !$this->identifyUl($lines[$i + 1])) {
                $lines = array_slice($lines, 0, $i);
            }
        }

        return parent::consumeParagraph($lines, $current);
    }

    protected function identifyHtml($line, $lines, $current): bool
    {
        // HTML element names can't start with a digit
        return !ctype_digit($line[1] ?? '') && parent::identifyHtml($line, $lines, $current);
    }

    /**
     * The library ends an HTML block at the first self-closing tag inside it. Carry on until the block is closed, or there's a blank line before text that isn't indented.
     */
    protected function consumeHtml($lines, $current): array
    {
        [$block, $end] = parent::consumeHtml($lines, $current);

        $next = $this->_nextHtmlLine($lines, $end);

        if ($next === null || str_starts_with($lines[$current], '<!--') || !str_contains($block['content'], '/>')) {
            return [$block, $end];
        }

        $close = $this->_findClosingLine($lines, $current);

        while ($next !== null && $end < $close) {
            while ($end < $next) {
                $block['content'] .= "\n" . $lines[++$end];
            }

            $next = $this->_nextHtmlLine($lines, $end);
        }

        return [$block, $end];
    }

    /**
     * Text after an opening backtick fence can't contain backticks, so a line that does is inline code.
     */
    protected function identifyFencedCode($line): bool
    {
        return parent::identifyFencedCode($line) && !preg_match('/^ *`+[^`]+`/', $line);
    }

    /**
     * Accepts `1)` as well as `1.`, but only when the next item has the next number. Otherwise it's often part of a sentence.
     */
    protected function identifyOl($line, $lines = [], $current = 0): bool
    {
        if (parent::identifyOl($line)) {
            return true;
        }

        if (!preg_match('/^( {0,3})(\d+)\)[ \t]/', $line, $first)) {
            return false;
        }

        // Lines that are indented further belong to the item
        for ($next = $current + 1; preg_match('/^(?: {' . (strlen($first[1]) + 2) . '}|\t)\s*\S/', $lines[$next] ?? ''); $next++);

        return preg_match('/^ {0,3}(\d+)\)[ \t]/', $lines[$next] ?? '', $second) && (int)$second[1] === (int)$first[2] + 1;
    }

    /**
     * Changes `1)` to `1.` for as long as the numbers follow on, as that's all the library's own list code looks for.
     */
    protected function consumeOl($lines, $current): array
    {
        if (!preg_match('/^( {0,3})(\d+)\)/', $lines[$current], $first)) {
            return parent::consumeOl($lines, $current);
        }

        $number = (int)$first[2];

        // Items indented further than this belong to a nested list, or could be a code sample
        $indent = '/^( {0,' . (strlen($first[1]) + 1) . '})';
        $pattern = $indent . '(\d+)\)(?=[ \t])/';

        for ($i = $current; isset($lines[$i]) && (trim($lines[$i]) !== '' || trim($lines[$i + 1] ?? '') !== ''); $i++) {
            $isItem = preg_match($pattern, $lines[$i], $matches);

            if (!$isItem && !preg_match($indent . '\d+\.[ \t]/', $lines[$i])) {
                continue;
            }

            // End the list here, so that every item is shown with the number that was typed
            if (!$isItem || (int)$matches[2] !== $number++) {
                $lines = array_slice($lines, 0, $i);

                break;
            }

            $lines[$i] = preg_replace($pattern, '$1$2.', $lines[$i]);
        }

        [$block, $end] = parent::consumeOl($lines, $current);
        $block['bracket'] = true;

        // This is the last line that was used, which the library's code goes one past when it runs out of lines
        return [$block, min($end, count($lines) - 1)];
    }

    /**
     * Accepts `>text` as well as `> text`, but only at the start of the content or after a blank line, and not for text such as `>5`, `>$50` and `>=18`.
     */
    protected function identifyQuote($line, $lines = [], $current = 0): bool
    {
        if (parent::identifyQuote($line)) {
            return true;
        }

        return isset($lines[$current])
            && trim($lines[$current - 1] ?? '') === ''
            && preg_match(self::QUOTE_WITHOUT_SPACE, $line)
            && $lines !== $this->_itemTextAfter;
    }

    /**
     * The library checks each line of a list item as if it were the first, so keep track of the lines that follow text.
     */
    protected function detectLineType($lines, $current): string
    {
        $type = parent::detectLineType($lines, $current);
        $this->_itemTextAfter = $current === 0 && $type === 'paragraph' ? array_slice($lines, 1) : null;

        return $type;
    }

    protected function parseBlocks($lines): array
    {
        $this->_itemTextAfter = null;
        $blocks = parent::parseBlocks($lines);
        $this->_itemTextAfter = null;

        return $blocks;
    }

    /**
     * Drops the `>` from `>text` lines inside a quote, which the library only does for `> text`. Leaves `>5`, `>$50` and `>=18` alone.
     */
    protected function consumeQuote($lines, $current): array
    {
        for ($i = $current; isset($lines[$i]) && ltrim($lines[$i]) !== ''; $i++) {
            $lines[$i] = preg_replace(self::QUOTE_WITHOUT_SPACE, '> ', $lines[$i]);
        }

        return parent::consumeQuote($lines, $current);
    }

    /**
     * Only outputs the start number when it makes a difference. Nested lists always start at 1, because indenting an item in the editor keeps its old number.
     */
    protected function renderList($block): string
    {
        $start = (int)($block['attr']['start'] ?? 1);
        unset($block['attr']['start']);

        if ($start !== 1 && (isset($block['bracket']) || !in_array('list', array_slice($this->context, 1), true))) {
            $block['attr']['start'] = $start;
        }

        return parent::renderList($block);
    }

    /**
     * Ends the table where another block starts. A line with a pipe is always a row.
     */
    protected function consumeTable($lines, $current): array
    {
        for ($i = $current + 2; isset($lines[$i]) && ltrim($lines[$i]) !== ''; $i++) {
            $line = $lines[$i];

            if (!str_contains($line, '|') && (
                ($line[0] === '#' && $this->identifyHeadline($line, $lines, $i))
                || $this->identifyQuote($line, $lines, $i)
                || $this->identifyFencedCode($line)
                || $this->identifyUl($line)
                || $this->identifyOl($line, $lines, $i)
                || $this->identifyHr($line)
            )) {
                $lines = array_slice($lines, 0, $i);
            }
        }

        return parent::consumeTable($lines, $current);
    }

    /**
     * Reports cell boundaries inside emphasis and strikethrough as well, so matches that cross one can be found.
     *
     * @marker |
     */
    protected function parseTd($markdown): array
    {
        $parents = array_diff(array_slice($this->context, 1), ['parseEmphStrong', 'parseStrike']);

        if (reset($parents) === 'table') {
            return [['tableBoundary'], ($markdown[1] ?? '') === ' ' ? 2 : 1];
        }

        return [['text', $markdown[0]], 1];
    }

    /**
     * @marker _
     * @marker *
     */
    protected function parseEmphStrong($text): array
    {
        return $this->_keepWithinCell(parent::parseEmphStrong($text), $text);
    }

    /**
     * @marker ~~
     */
    protected function parseStrike($markdown): array
    {
        return $this->_keepWithinCell(parent::parseStrike($markdown), $markdown);
    }

    /**
     * @marker <
     */
    protected function parseLt($text): array
    {
        $parsed = parent::parseLt($text);

        if ($parsed[0][0] === 'inlineHtml' && !preg_match('/^<(?:\/?[a-z]|!--)/i', $text)) {
            return [['text', '&lt;'], 1];
        }

        return $parsed;
    }

    /**
     * Encodes an escaped `<`, which would otherwise start an element in the published HTML.
     *
     * @marker \
     */
    protected function parseEscape($text): array
    {
        return str_starts_with($text, '\\<') ? [['text', '&lt;'], 2] : parent::parseEscape($text);
    }

    /**
     * Allows inline code between two or more backticks without spaces inside them.
     *
     * @marker `
     */
    protected function parseInlineCode($text): array
    {
        if (preg_match('/^(``+)(?![\s`])(.+?)(?<![\s`])\1(?!`)/s', $text, $matches)) {
            return [['inlineCode', $matches[2]], strlen($matches[0])];
        }

        return parent::parseInlineCode($text);
    }

    /**
     * The library reads `[a] [b](url)` as a reference link. Unless there's a reference with that name, leave the second part to be read as a link.
     */
    protected function parseLinkOrImage($markdown): array|false
    {
        $parts = parent::parseLinkOrImage($markdown);

        if ($parts && $parts[4] !== null && !isset($this->_referenceLabels[$this->_normalizeLabel($parts[4])]) && preg_match('/^(\[((?>[^\]\[]+|(?1))*)\])[ \n]?(?=\[)/', $markdown, $matches)) {
            $next = parent::parseLinkOrImage(substr($markdown, strlen($matches[0])));

            if ($next && $next[4] === null) {
                return [$matches[2], null, null, strlen($matches[1]), strtolower($matches[2])];
            }
        }

        return $parts;
    }


    // Private Methods
    // =========================================================================

    /**
     * Returns the line that closes the HTML block starting at `$current`, or `$current` if it's never closed.
     */
    private function _findClosingLine(array $lines, int $current): int
    {
        if (!preg_match('/^<([a-z0-9]+)/i', $lines[$current], $matches)) {
            return $current;
        }

        $html = implode("\n", array_slice($lines, $current));
        $pattern = '~<!--.*?-->|<(/?)' . $matches[1] . '(?=[\s/>])(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~is';
        $level = 0;

        preg_match_all($pattern, $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($tags as $tag) {
            [$text, $offset] = $tag[0];

            if (str_starts_with($text, '<!--')) {
                continue;
            }

            if (!str_ends_with($text, '/>')) {
                $level += str_starts_with($text, '</') ? -1 : 1;
            }

            if ($level <= 0) {
                return $current + substr_count($html, "\n", 0, $offset + strlen($text));
            }
        }

        return $current;
    }

    /**
     * Returns the next line with text, or `null` when it follows a blank line and isn't indented, as that's where the block ends.
     */
    private function _nextHtmlLine(array $lines, int $current): ?int
    {
        for ($next = $current + 1; trim($lines[$next] ?? '') === ''; $next++) {
            if (!isset($lines[$next])) {
                return null;
            }
        }

        return $next === $current + 1 || preg_match('/^(?: {4}|\t)/', $lines[$next]) ? $next : null;
    }

    private function _normalizeLabel(string $label): string
    {
        return strtolower(preg_replace('/\s+/', ' ', $label));
    }

    private function _keepWithinCell(array $parsed, string $text): array
    {
        [$element] = $parsed;

        if ($element[0] !== 'text' && in_array(['tableBoundary'], $element[1], true)) {
            $length = $element[0] === 'emph' ? 1 : 2;

            return [['text', substr($text, 0, $length)], $length];
        }

        return $parsed;
    }
}
