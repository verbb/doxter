<?php
namespace verbb\doxter\common\parsers;

use Craft;

use PHP_Typography\PHP_Typography;
use PHP_Typography\Settings;

use DOMText;
use Throwable;

class Typography extends BaseParser
{
    // Properties
    // =========================================================================

    protected static ?BaseParserInterface $_instance = null;

    private ?PHP_Typography $_typographer = null;
    private ?array $_hyphenationLanguages = null;


    // Public Methods
    // =========================================================================

    public function parse(string $source, array $options = []): mixed
    {
        $source = (new SmartQuotes())->transform($source);
        $source = $this->_hideDashes($source);

        // With parser errors ignored, the library drops a `<` that doesn't start a tag. Leave scripts, styles and comments alone.
        $source = preg_replace('/(?:<(script|style|textarea|title)\b.*?<\/\1\s*>|<!--.*?-->)(*SKIP)(*FAIL)|<(?!\/?[a-z]|!|\?)/is', '&lt;', $source) ?? $source;

        $this->_typographer ??= new PHP_Typography();

        $source = $this->_typographer->process_textnodes($source, $this->_applyFixes(...), $this->_getSettings($source, $options));
        $source = $this->_restoreDashes($source);

        // The library lets a line break before a quote mark that follows a tag, even within a word such as `<b>Ann</b>'s`
        $source = preg_replace('/(?<=[^\s>])((?:<[^>]*>)+)<span class="push-(single|double)"><\/span>\x{200B}<span class="pull-\2">([^<]*)<\/span>/u', '$1$3', $source) ?? $source;

        // Safari can't draw an emoji such as 1️⃣ when its digit is in a `<span>` of its own
        $source = preg_replace('/<span class="numbers">(\d+)<\/span>(?=\x{FE0F}?\x{20E3})/u', '$1', $source) ?? $source;

        return $this->_cleanAddresses($source);
    }


    // Private Methods
    // =========================================================================

    private function _getSettings(string $source, array $options): Settings
    {
        $settings = new Settings();

        // An error in the HTML, such as `R&D;` or a stray closing tag, would otherwise skip typography for the whole source
        $settings->set_parser_errors_handler(fn(array $errors): array => $this->_getBlockingErrors($errors, $source));

        // This replaces words from a US English list, which are often right as typed in other languages and in names
        $settings->set_smart_diacritics(false);

        // These also change ordinary text, such as `24/7`, and lists that go from `(a)` to `(c)`
        $settings->set_smart_fractions(false);
        $settings->set_smart_marks(false);

        // A dash with spaces around it separates the numbers in right-to-left text, so `050-1234567` would read as `1234567 – 050`
        if (Craft::$app->getI18n()->getLocaleById(Craft::$app->language)->getOrientation() === 'rtl') {
            $settings->set_smart_dashes(false);
        }

        // Collapsing spaces also removes the one after a trailing slash or underscore, or an image that starts a block. Browsers collapse repeated spaces anyway.
        $settings->set_space_collapse(false);
        $settings->set_hyphenation($options['addTypographyHyphenation'] ?? true);
        $settings->set_hyphenation_language($this->_getHyphenationLanguage(Craft::$app->language));

        return $settings;
    }

    /**
     * Returns the errors where carrying on would lose part of the source, so that it's left as it was.
     */
    private function _getBlockingErrors(array $errors, string $source): array
    {
        // After one of these tags, the rest of the text would be lost or have its HTML shown
        if (preg_match('/<\/?(?:html|head|body|title|textarea|plaintext|xmp|noembed|noframes)\b/i', $source)) {
            return $errors;
        }

        // The parser removes attributes such as `@click`
        if (preg_grep('/attribute name/', $errors)) {
            return $errors;
        }

        // The error is the same for a stray closing tag, and for a tag that a block has closed early
        $tags = preg_filter('/^.*Could not find closing tag for (\S+)$/s', '$1', $errors);

        return $this->_hasBlockInTag($source, $tags) ? $errors : [];
    }

    /**
     * Whether a paragraph has a block inside one of these tags, such as a link around a card. The block ends the paragraph and the link, which leaves the link empty.
     */
    private function _hasBlockInTag(string $html, array $tags): bool
    {
        $inParagraph = false;
        $open = [];

        preg_match_all('/<(\/?)([a-z][^\s\/>]*)/i', $html, $matches, PREG_SET_ORDER);

        foreach ($matches as [, $slash, $tag]) {
            $tag = strtolower($tag);

            if ($tag === 'p' && $slash) {
                $inParagraph = false;
            } elseif (!$slash && preg_match('/^(?:address|article|aside|blockquote|canvas|details|dialog|div|dl|fieldset|figcaption|figure|footer|form|h[1-6]|header|hgroup|menu|nav|noscript|ol|output|p|pre|section|summary|table|ul)$/', $tag)) {
                if ($inParagraph && array_filter($open)) {
                    return true;
                }

                $inParagraph = $tag === 'p';
                $open = [];
            } elseif ($inParagraph && in_array($tag, $tags, true)) {
                $open[$tag] = max(0, ($open[$tag] ?? 0) + ($slash ? -1 : 1));
            }
        }

        return false;
    }

    private function _getHyphenationLanguage(string $language): string
    {
        // English only has patterns for the US and UK
        if (in_array($language, ['en', 'en-CA'], true)) {
            return 'en-US';
        }

        if (!str_contains($language, '-')) {
            return $language;
        }

        // Fetching the available languages reads every pattern file, so only do it once
        $this->_hyphenationLanguages ??= PHP_Typography::get_hyphenation_languages();

        // Most patterns are only available for part of the code, such as `de` for `de-DE`, or `sr-Cyrl` for `sr-Cyrl-RS`
        for ($parts = explode('-', $language); $parts; array_pop($parts)) {
            $candidate = implode('-', $parts);

            if (isset($this->_hyphenationLanguages[$candidate])) {
                return $candidate;
            }
        }

        return str_starts_with($language, 'en-') ? 'en-GB' : $language;
    }

    private function _applyFixes(DOMText $node, Settings $settings, bool $isTitle): void
    {
        $text = $node->data;

        // The library empties text it can't process, such as a word of 500 letters or digits, or throws an error. Leave that text as it was.
        try {
            $this->_typographer->get_registry()->apply_fixes($node, $settings, $isTitle, false);
        } catch (Throwable $e) {
            Craft::warning('Typography couldn’t be applied to some text: ' . $e->getMessage(), __METHOD__);

            $node->data = $text;
        }

        if ($node->data === '') {
            $node->data = $text;
        }
    }

    /**
     * The library adds thin spaces around dashes. Hides the ones where they'd split a double dash, or separate one from the punctuation after it.
     */
    private function _hideDashes(string $html): string
    {
        return preg_replace([
            '/(?:—|&#8212;){2}/u',
            '/(?:—|&#8212;)(?=[.,;:!?…)\]»]|&#(?:8230|187);|(?:[”’]|&#(?:8221|8217);)(?!\w))/u',
        ], ["\u{2E3A}\u{2060}", "\u{2E3B}\u{2060}"], $html) ?? $html;
    }

    private function _restoreDashes(string $html): string
    {
        $html = strtr($html, ["\u{2E3A}\u{2060}" => '——', "\u{2E3B}\u{2060}" => '—']);

        // En dashes are only spaced when they touch the text on both sides, so these can be fixed afterwards
        return preg_replace('/\x{2009}–\x{2009}(?=[.,;:!?)\]])/u', '–', $html) ?? $html;
    }

    /**
     * Makes sure that email and web addresses are the same as they were typed when they're copied from the page.
     */
    private function _cleanAddresses(string $html): string
    {
        // Some of their hyphens have been swapped for dashes and non-breaking hyphens
        $html = preg_replace_callback('/(?:[^\s<>\p{Han}\p{Hiragana}\p{Katakana}\x{3001}-\x{303F}\x{FF01}-\x{FF65}]++|<\/?span[^>]*+>|\x{2009}–\x{2009})++/u', static function(array $match): string {
            if (!preg_match('/@|:\/\/|www|\.\x{200B}?[a-z]{2,}\x{200B}?\//u', $match[0])) {
                return $match[0];
            }

            // Only dashes between digits come from the library, so leave the ones an author typed
            return preg_replace('/\x{2011}|(?<=\d|\d<\/span>)\x{2009}–\x{2009}(?=(?:<span[^>]*>)?\d)/u', '-', $match[0]) ?? $match[0];
        }, $html) ?? $html;

        // Zero-width spaces let them wrap, but are copied too. Other tags are skipped, as attributes can't contain one.
        // The purifier drops text after a few hundred `<wbr>` that aren't self-closed.
        return preg_replace('/<(?!wbr>)(?:[^>"]|"[^"]*")*+>(*SKIP)(*FAIL)|<wbr>|\x{200B}/u', '<wbr />', $html) ?? $html;
    }
}
