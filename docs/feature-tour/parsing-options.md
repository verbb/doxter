# Parsing Options
Parsing options control how Doxter turns source text into HTML. Set shared defaults in the plugin configuration, or pass options for one rendering call. Doxter fields don’t have parsing options of their own, so if one field needs different behaviour, pass the options where your template outputs it. A per-call option is also useful when the same content appears in more than one context.

For example, a full article might need linkable headings, while a short preview should omit those anchors. The examples below disable heading anchors and shortcode parsing for the current rendering call.

## Parsing Filter `doxter`

```twig
{% set options = {
    parseShortcodes: false,
    addHeaderAnchors: false
} %}

{{ '# Doxter Rules' | doxter(options) }}
```

## `doxterFieldHandle.html(options)`

```twig
{% set options = {
    parseShortcodes: false,
    addHeaderAnchors: false
} %}

{{ entry.doxterFieldHandle.html(options) }}
```

## Option Reference
| Option | Type | Default | Description
| - | - | - | -
| `codeBlockSnippet` | `string` | `''` | See [Fenced Code Blocks](docs:feature-tour/code-blocks).
| `allowUnsafeHtml` | `boolean` | `false` | Whether to skip HTML purification. Enable this only for developer-controlled content.
| `purifierConfig` | `array` | `['Attr.EnableID' => true, 'Attr.ID.HTML5' => true]` | Configuration passed to Craft’s HTML purifier.
| `addHeaderAnchors` | `boolean` | `true` | Whether to parse headers and add anchors for direct linking.
| `addHeaderAnchorsTo` | `array` | `[h1, h2, h3]` | Which headers to add anchors to if header parsing is enabled.
| `addTypographyStyles` | `boolean` | `true` | Whether [Typography Styles](docs:feature-tour/typography) should be applied.
| `addTypographyHyphenation` | `boolean` | `true` | Whether typography processing also adds hyphenation, using the current site language. Only applies when `addTypographyStyles` is enabled.
| `startingHeaderLevel` | `int` | `1` | The heading level, from `1` to `6`, that a top-level Markdown heading becomes. Lower headings shift by the same amount, so `2` turns `#` into `h2` and `##` into `h3`. Only applies when `addHeaderAnchors` is enabled.
| `parseReferenceTags` | `boolean` | `true` | Whether [Reference Tags](docs:feature-tour/reference-tags) should be parsed.
| `parseShortcodes` | `boolean` | `true` | Whether Doxter supported shortcodes should be parsed.
