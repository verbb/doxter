<?php
namespace verbb\doxter\helpers;

use craft\helpers\HtmlPurifier as CraftHtmlPurifier;

class HtmlPurifier extends CraftHtmlPurifier
{
    // Static Methods
    // =========================================================================

    public static function configure($config): void
    {
        parent::configure($config);

        // The purifier only knows this attribute with `HTML.Trusted`, which allows far more. It has no effect unless the project allows iframes.
        $config->getDefinition('HTML', true)?->addAttribute('iframe', 'allowfullscreen', 'Bool#allowfullscreen');
    }
}
