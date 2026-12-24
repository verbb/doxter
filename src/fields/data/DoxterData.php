<?php
namespace verbb\doxter\fields\data;

use verbb\doxter\Doxter;

use Craft;

use ArrayObject;
use stdClass;
use Throwable;
use WeakMap;

use Twig\Markup;

class DoxterData extends Markup
{
    // Properties
    // =========================================================================

    protected ?string $raw = null;

    private static ?WeakMap $_renders = null;

    private ?stdClass $_key = null;


    // Public Methods
    // =========================================================================

    public function __construct($raw)
    {
        $this->raw = $raw;

        // Elements give templates a clone of the field value on every read, and clones share this key
        $this->_key = new stdClass();

        // Twig's parent stores eager content privately, so implicit consumers are overridden below.
        parent::__construct('', Craft::$app->charset);
    }

    public function __unserialize(array $data): void
    {
        // Values stored by an earlier version have their rendered HTML instead of a key
        $this->__construct($data["\0*\0raw"] ?? null);
    }

    public function __toString(): string
    {
        return (string)$this->getHtml();
    }

    public function count(): int
    {
        // `getCharset()` needs Twig 3.15, which Craft only requires from 5.6
        return mb_strlen((string)$this->getHtml(), Craft::$app->charset);
    }

    public function jsonSerialize(): string
    {
        return (string)$this->getHtml();
    }

    /**
     * Returns the field type text (markdown source)
     *
     * @return string
     */
    public function getRaw(): string
    {
        if ($this->raw === null || $this->raw === '') {
            return '';
        }

        return Doxter::$plugin->getService()->decodeUnicodeEntities($this->raw);
    }

    /**
     * Alias of parse()
     *
     * @param array $options
     *
     * @return Markup
     * @see parse()
     *
     */
    public function getHtml(array $options = []): Markup
    {
        return $this->parse($options);
    }

    public function getToc(array $options = []): array
    {
        return Doxter::$plugin->getService()->parseToc((string)$this->getHtml($options), $options);
    }


    // Protected Methods
    // =========================================================================

    /**
     * Returns the field type html (parsed output)
     *
     * @param array $options Parsing options if any
     *
     * @return Markup
     */
    protected function parse(array $options = []): Markup
    {
        $templateMode = Craft::$app->getView()->getTemplateMode();
        $language = Craft::$app->language;

        // Rendered HTML is kept outside the value, so that two values with the same content are equal
        self::$_renders ??= new WeakMap();
        $renders = self::$_renders[$this->_key] ??= new ArrayObject();

        // Template mode is part of the identity so site-rendered shortcodes never leak into CP output.
        foreach ($renders as $render) {
            if ($render->templateMode === $templateMode && $render->language === $language && $render->options === $options) {
                return $render->html;
            }
        }

        // Publish a neutral value before invoking extensible parsing so the same value cannot re-enter uncached.
        $html = new Markup('', Craft::$app->charset);
        $render = (object)compact('templateMode', 'language', 'options', 'html');
        $renders->append($render);

        try {
            return $render->html = Doxter::$plugin->getService()->parse($this->raw, $options);
        } catch (Throwable $e) {
            $renders->exchangeArray(array_filter($renders->getArrayCopy(), static fn(object $item): bool => $item !== $render));

            throw $e;
        }
    }
}
