<?php
namespace verbb\doxter\common\parsers;

use cebe\markdown\GithubMarkdown as BaseGithubMarkdown;

/**
 * Fixes output that the library gets wrong. The library finds inline methods by their `@marker` comments.
 */
class GithubMarkdown extends BaseGithubMarkdown
{
    // Protected Methods
    // =========================================================================

    protected function identifyHtml($line, $lines, $current): bool
    {
        // HTML element names can't start with a digit
        return !ctype_digit($line[1] ?? '') && parent::identifyHtml($line, $lines, $current);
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


    // Private Methods
    // =========================================================================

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
