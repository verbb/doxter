<?php
namespace verbb\doxter\models;

use verbb\doxter\common\parsers\Shortcode as ShortcodeParser;

use craft\base\Model;
use craft\web\twig\AllowedInSandbox;

class Shortcode extends Model
{
    // Properties
    // =========================================================================

    #[AllowedInSandbox]
    public string $name = '';

    #[AllowedInSandbox]
    public array $params = [];

    #[AllowedInSandbox]
    public string $content = '';


    // Public Methods
    // =========================================================================

    /**
     * Returns a parameter value if one is found
     * Useful when accessing via twig
     *
     * @param string $param
     *
     * @return mixed|null
     */
    public function __get($param)
    {
        return $this->getParam($param);
    }

    public function __isset($param): bool
    {
        return isset($this->params[$param]) || parent::__isset($param);
    }

    /**
     * Twig only reads a property when this says that it exists
     */
    public function canGetProperty($name, $checkVars = true, $checkBehaviors = true): bool
    {
        return !method_exists($this, $name) || parent::canGetProperty($name, $checkVars, $checkBehaviors);
    }

    /**
     * Returns a parsed shortcode parameter value if found or $default value
     *
     * @param string $name
     * @param mixed|null $default
     *
     * @return null|mixed
     */
    #[AllowedInSandbox]
    public function getParam(string $name, mixed $default = null): mixed
    {
        return $this->params[$name] ?? $default;
    }

    /**
     * @return mixed|string
     */
    #[AllowedInSandbox]
    public function parseContent(): mixed
    {
        if ($this->content === '') {
            return '';
        }

        if (mb_stripos($this->content, '[') !== false || mb_stripos($this->content, '{') !== false) {
            return ShortcodeParser::instance()->parse($this->content);
        }

        return $this->content;
    }
}
