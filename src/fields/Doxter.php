<?php
namespace verbb\doxter\fields;

use verbb\doxter\web\assets\field\DoxterFieldAsset;
use verbb\doxter\fields\data\DoxterData;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\db\mysql\Schema;
use craft\helpers\Gql;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\web\View;

use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;

class Doxter extends Field
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return 'Doxter';
    }

    public static function icon(): string
    {
        return '@verbb/doxter/icon-mask.svg';
    }

    public static function dbType(): string
    {
        return Schema::TYPE_TEXT;
    }


    // Properties
    // =========================================================================

    public int $tabSize = 2;
    public bool $indentWithTabs = false;
    public bool $enableLineWrapping = true;
    public bool $enableSpellChecker = false;
    public bool $showToolbar = true;
    public array $enabledToolbarIconNames = [];


    // Public Methods
    // =========================================================================

    public function __construct(array $config = [])
    {
        // Config normalization
        if (array_key_exists('darkMode', $config)) {
            unset($config['darkMode']);
        }

        if (array_key_exists('toolbarSettings', $config)) {
            unset($config['toolbarSettings']);
        }

        // A blank or invalid tab size is cast to `0`, so use the default that the field settings show for it
        if (array_key_exists('tabSize', $config) && (int)$config['tabSize'] < 1) {
            unset($config['tabSize']);
        }

        // Normalise older field settings - stored as `[bold => 1, italic => '']` not `[bold]`.
        // Re-saving the field will kick it into gear, but provide a nice transition
        if (array_key_exists('enabledToolbarIconNames', $config)) {
            if (!isset($config['enabledToolbarIconNames'][0])) {
                $config['enabledToolbarIconNames'] = array_keys(array_filter($config['enabledToolbarIconNames']));
            }
        }

        parent::__construct($config);
    }

    public function getSettingsHtml(): ?string
    {
        // A new field that failed validation already has the chosen icons
        if (!$this->id && !$this->hasErrors()) {
            $this->enabledToolbarIconNames = [
                'bold' => true,
                'italic' => true,
                'quote' => true,
                'ordered-list' => true,
                'unordered-list' => true,
                'link' => true,
                'image' => true,
                'doxter-users' => true,
                'doxter-entries' => true,
                'doxter-assets' => true,
                'doxter-tags' => true,
                'preview' => false,
                'fullscreen' => false,
            ];
        }

        return Craft::$app->getView()->renderTemplate('doxter/_field/settings', [
            'field' => $this,
            'toolbarIconOptions' => $this->getToolbarIconOptions(),
        ]);
    }

    public function getContentGqlType(): Type|array
    {
        return [
            'name' => $this->handle,
            'type' => Type::string(),
            'args' => [
                'raw' => [
                    'name' => 'raw',
                    'type' => Type::boolean(),
                    'defaultValue' => false,
                    'description' => 'Whether to return the Markdown as it was typed, instead of HTML.',
                ],
            ],
            'resolve' => function($source, array $arguments, $context, ResolveInfo $resolveInfo) {
                $fieldName = Gql::getFieldNameWithAlias($resolveInfo, $source, $context);
                $value = $source->getFieldValue($fieldName);

                if ($value instanceof DoxterData && ($arguments['raw'] ?? false)) {
                    $value = $value->getRaw();
                }

                // GraphiQL runs in the control panel and the user's language, but shares cached results with the API, so always render for the site
                if ($value instanceof DoxterData) {
                    $view = Craft::$app->getView();
                    $templateMode = $view->getTemplateMode();
                    $language = Craft::$app->language;
                    $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
                    Craft::$app->language = Craft::$app->getSites()->getCurrentSite()->language;

                    try {
                        $value = $value->getHtml();
                    } finally {
                        $view->setTemplateMode($templateMode);
                        Craft::$app->language = $language;
                    }
                }

                return Gql::applyDirectives($source, $resolveInfo, $value);
            },
        ];
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        if (!$value instanceof DoxterData) {
            $value = new DoxterData(StringHelper::toString($value, "\n"));
        }

        // Reference tags use the element's site. Users and other elements that aren't in a site of their own use the current one.
        if ($element?->siteId && $element::isLocalized() && str_contains($value->getRaw(), '{')) {
            return $value->forElement($element);
        }

        return $value;
    }

    public function serializeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        $value = $this->normalizeValue($value, $element)->getRaw();

        // Emoji only need to be stored as entities when the database doesn't support them
        if (!Craft::$app->getDb()->getSupportsMb4()) {
            $value = StringHelper::encodeMb4($value);
        }

        // Store nothing for a blank value, as Craft's own text fields do. Before 5.8.22, `:empty:` only matches `null`.
        return $value === '' ? null : $value;
    }

    public function isValueEmpty(mixed $value, ElementInterface $element): bool
    {
        // The value is always an object, which Craft never treats as empty
        return trim($this->normalizeValue($value, $element)->getRaw()) === '';
    }


    // Protected Methods
    // =========================================================================

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();
        $inputId = Html::id($this->handle);
        $namespacedId = $view->namespaceInputId($inputId);

        $settings = Json::encode($this->settings + ['siteId' => $element?->siteId]);

        $view->registerAssetBundle(DoxterFieldAsset::class);
        $view->registerJs("new Doxter().init('{$namespacedId}', {$settings}).render();");

        return $view->renderTemplate('doxter/_field/input', [
            'id' => $inputId,
            'name' => $this->handle,
            'value' => $value,
            'class' => 'doxter-editor',
            'rows' => 5,
            'spellcheck' => $this->enableSpellChecker ? 'true' : 'false',
        ]);
    }

    protected function searchKeywords(mixed $value, ElementInterface $element): string
    {
        $value = is_string($value) ? $value : $value->getRaw();

        // Craft removes HTML tags from keywords, along with everything after a `<` that's never closed, such as `<?php` or `<5`
        $value = preg_replace('/<(?!\s|\/?[a-z][a-z0-9-]*+(?:[\s\/](?:[^<>"\']|"[^"]*"|\'[^\']*\')*+)?>|!--.*?-->)/is', '< ', $value) ?? $value;

        $keywords = parent::searchKeywords($value, $element);

        return StringHelper::encodeMb4($keywords);
    }


    // Private Methods
    // =========================================================================

    private function getToolbarIconOptions(): array
    {
        return [
            'bold' => 'Bold',
            'italic' => 'Italic',
            'quote' => 'Quote',
            'ordered-list' => 'Ordered List',
            'unordered-list' => 'Unordered List',
            'link' => 'Link',
            'image' => 'Image',
            'doxter-users' => 'User Reference',
            'doxter-entries' => 'Entry Reference',
            'doxter-assets' => 'Assets Reference',
            'doxter-tags' => 'Tag Reference',
        ];
    }
}
