<?php
namespace verbb\doxter\common\parsers;

use Craft;

use Michelf\SmartyPantsTypographer;

use PHP_Typography\PHP_Typography;
use PHP_Typography\Settings;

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
        $source = SmartyPantsTypographer::defaultTransform($source);

        $this->_typographer ??= new PHP_Typography();

        $source = $this->_typographer->process($source, $this->_getSettings($options));

        return $source;
    }


    // Private Methods
    // =========================================================================

    private function _getSettings(array $options): Settings
    {
        $settings = new Settings();

        // This replaces words from a US English list, which are often right as typed in other languages and in names
        $settings->set_smart_diacritics(false);

        // Collapsing spaces also removes the one after a trailing slash or underscore, or an image that starts a block. Browsers collapse repeated spaces anyway.
        $settings->set_space_collapse(false);
        $settings->set_hyphenation($options['addTypographyHyphenation'] ?? true);
        $settings->set_hyphenation_language($this->_getHyphenationLanguage(Craft::$app->language));

        return $settings;
    }

    private function _getHyphenationLanguage(string $language): string
    {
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

        return $language;
    }
}
