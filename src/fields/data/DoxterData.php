<?php
namespace verbb\doxter\fields\data;

use verbb\doxter\Doxter;

use Craft;
use craft\base\ElementInterface;
use craft\base\NestedElementInterface;
use craft\db\Query;
use craft\db\Table;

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
    private static ?WeakMap $_sources = null;
    private static array $_localizedOwners = [];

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
     * Returns the ID of the site to use for reference tags that don't name one, or `null` for the current site
     */
    public function getSiteId(): ?int
    {
        [$siteId, $ownerId] = self::$_sources[$this->_key] ?? [null, null];

        return $ownerId === null || self::_isOwnerLocalized($ownerId) ? $siteId : null;
    }

    /**
     * Returns this value, or a copy of it when it was for another element or site
     */
    public function forElement(ElementInterface $element): self
    {
        // The owner is only looked up if it's needed, when the content is rendered
        $source = [$element->siteId, $element instanceof NestedElementInterface ? $element->getOwnerId() : null];

        if ((self::$_sources[$this->_key] ?? null) === $source) {
            return $this;
        }

        $value = clone $this;
        $value->_key = new stdClass();

        // This is kept outside the value, as rendered HTML is, so that two values with the same content are equal
        self::$_sources ??= new WeakMap();
        self::$_sources[$value->_key] = $source;

        return $value;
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
     * Returns whether an element that has others inside it, and any elements it's inside itself, have content for each site
     */
    private static function _isOwnerLocalized(int $ownerId): bool
    {
        if (!isset(self::$_localizedOwners[$ownerId])) {
            // Loading the owner would be slower, and can fail when it isn't in the same site
            $owner = (new Query())
                ->select(['elements.type', 'owners.ownerId'])
                ->from(['elements' => Table::ELEMENTS])
                ->leftJoin(['owners' => Table::ELEMENTS_OWNERS], '[[owners.elementId]] = [[elements.id]]')
                ->where(['elements.id' => $ownerId])
                ->one();

            self::$_localizedOwners[$ownerId] = !$owner
                || ((!is_subclass_of($owner['type'], ElementInterface::class) || $owner['type']::isLocalized())
                    && (!$owner['ownerId'] || self::_isOwnerLocalized((int)$owner['ownerId'])));
        }

        return self::$_localizedOwners[$ownerId];
    }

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
        $currentSiteId = Craft::$app->getSites()->getCurrentSite()->id;

        // Rendered HTML is kept outside the value, so that two values with the same content are equal
        self::$_renders ??= new WeakMap();
        $renders = self::$_renders[$this->_key] ??= new ArrayObject();

        // Template mode is part of the identity so site-rendered shortcodes never leak into CP output.
        foreach ($renders as $render) {
            if ($render->templateMode === $templateMode && $render->language === $language && $render->currentSiteId === $currentSiteId && $render->options === $options) {
                return $render->html;
            }
        }

        // Publish a neutral value before invoking extensible parsing so the same value cannot re-enter uncached.
        $html = new Markup('', Craft::$app->charset);
        $render = (object)compact('templateMode', 'language', 'currentSiteId', 'options', 'html');
        $renders->append($render);

        try {
            return $render->html = Doxter::$plugin->getService()->parse($this->raw, $options + ['siteId' => $this->getSiteId()]);
        } catch (Throwable $e) {
            $renders->exchangeArray(array_filter($renders->getArrayCopy(), static fn(object $item): bool => $item !== $render));

            throw $e;
        }
    }
}
