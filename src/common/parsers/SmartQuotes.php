<?php
namespace verbb\doxter\common\parsers;

use Michelf\SmartyPantsTypographer;

/**
 * Settles the straight quotes and hyphens that the library gets wrong, and leaves the rest to it.
 */
class SmartQuotes extends SmartyPantsTypographer
{
    // Public Methods
    // =========================================================================

    public function educate($t, $prev_token_last_char): string
    {
        // A contraction straight after formatted text, such as `**You**'re`. The library only knows `'s`.
        // Table cells also come straight after each other, so leave quotations such as `'re: your order'` and `'d-day'`.
        if (preg_match('/[\w\x80-\xff]$/', (string)$prev_token_last_char)) {
            $t = preg_replace('/^\'(?=(?:re|ll|ve|d|m|t)\b(?![\':-]))/u', $this->smart_singlequote_close, $t) ?? $t;
        }

        return parent::educate($t, $prev_token_last_char);
    }


    // Protected Methods
    // =========================================================================

    protected function educateDashes($_): string
    {
        // Three hyphens are an em dash too, but the library only replaces the first two
        return parent::educateDashes(preg_replace('/(?<!-)---(?!-)/', '--', $_));
    }

    protected function educateQuotes($_): string
    {
        // These languages don't need spaces around quotations, so a mark that looks like it opens one can close it instead,
        // such as `"/blog/"로`
        if (preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Thai}]/u', $_)) {
            return parent::educateQuotes($_);
        }

        // Quotes that open straight after a typed dash, a slash or an inverted mark. A single one is often an apostrophe,
        // such as `—'til`, so it has to follow another quotation, such as `'on'/'off'`.
        $_ = preg_replace([
            '/(?<=[—–\/¿¡])"(?=\w)/u',
            '/(?<=\'\/)\'(?=\w)(?!\d\ds?\b)/u',
        ], [$this->smart_doublequote_open, $this->smart_singlequote_open], $_) ?? $_;

        // Shortened years such as `'69`, but not a quotation that starts with a number, such as `'12 monkeys'`, or that could
        // close after a tag, such as `'20 *Feet* from Stardom'`
        $_ = preg_replace('/(?<!\w)\'(?=\d\d\b(?!\')(?!(?:[^\']++|(?<=\w)\'(?=\w)|\'n\')*+(?:(?<![\s\'(\[{-])\'(?!\w)|(?<=[\s("—])\z)))/u', $this->smart_singlequote_close, $_) ?? $_;

        return parent::educateQuotes($_);
    }
}
