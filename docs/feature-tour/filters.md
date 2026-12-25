# Filters
Use Doxter’s filters when your Markdown comes from a string or a plain text field.

Doxter provides three filters that work without a Doxter field. Use `doxter` and `doxterTypography` on any variable or string in your templates, and `doxterFile` to render a Markdown file from your templates folder. Each one is also available as a function with the same name, such as `doxter(source, options)`.

## Parsing Filter `doxter`
Doxter provides a filter that you can use to parse markdown in plain text fields or any other string that contains valid markdown, regardless of where it comes from.

Doxter purifies the generated HTML by default, removing executable markup and unsafe link schemes while preserving ordinary Markdown output. If a developer-controlled string deliberately contains trusted HTML, you can opt out for that call:

```twig
{{ trustedMarkdown | doxter({ allowUnsafeHtml: true }) }}
```

Do not disable purification for content written by editors, site visitors, or other untrusted sources. Use the [`purifierConfig`](docs:get-started/configuration#purifierconfig) setting when a trusted component needs a narrowly scoped HTML allowance instead.

Craft already provides a markdown filter that you can use it like this:

```twig
{{ '# Markdown Rules' | markdown }}
```

You can also use the shorter version: ` | md`.

Doxter also supports reference tags, linkable headers and shortcodes.

You can use the Doxter filter like this:

```twig
{{ '# Doxter Rules' | doxter }}
```

Because Doxter does more than just parse markdown, you have the ability to pass in an options object.

```twig
{% set options = {
    parseShortcodes: false,
    addHeaderAnchors: false
} %}

{{ '# Doxter Rules' | doxter(options) }}
```

## Rendering a Doxter Field
A Doxter field stores the Markdown alongside access to its parsed output.

Once you create a Doxter field and add it to your section, you’ll be able to get the rendered html like this:

```twig
{{ entry.doxterFieldHandle }}
{# or #}
{{ entry.doxterFieldHandle.html }}
```

If you want to get back exactly what you typed into the editor without modification, you can use:

```twig
{{ entry.doxterFieldHandle.raw }}
```

Use `raw` to check whether a field has any content as well. The field’s value is an object, which some versions of Craft treat as true even when the field is blank.

```twig
{% if entry.doxterFieldHandle.raw %}
    {{ entry.doxterFieldHandle }}
{% endif %}
```

## Typography Filter `doxterTypography`

To process punctuation in an existing string, use the typography filter:

```twig
{{ 'The studio is open -- bring a notebook...' | doxterTypography }}
```

The typography filter follows the same HTML purification policy as the main `doxter` filter. For a developer-controlled string that deliberately contains trusted HTML, you can opt out for that call:

```twig
{{ trustedString | doxterTypography({ allowUnsafeHtml: true }) }}
```

Use the `doxter` filter when you also need Markdown structure such as headings and lists.

## Markdown File Filter `doxterFile`

Use `doxterFile` when Markdown content lives in a file in your project rather than in a field, such as a short policy page kept under version control. Doxter reads files from a `_doxter` folder inside your site's `templates` folder.

For example, create `templates/_doxter/studio-hours.md` with some YAML front matter at the top:

```markdown
---
title: Studio Hours
summary: When the studio is open to visitors.
---
Our studio is open on **Saturday mornings**.
```

Then pass the file's name, without the `.md` extension, to `doxterFile` in a Twig template:

```twig
{% set page = doxterFile('studio-hours') %}

{% if page %}
    <h1>{{ page.title }}</h1>
    {{ page.body }}
{% endif %}
```

`doxterFile` returns each front matter value by its key, along with a `body` key that holds the parsed HTML. The page shows the title from the front matter and the rendered paragraph. You can also write it as a filter, as in `'studio-hours' | doxterFile`, and pass [parsing options](docs:feature-tour/parsing-options) as the second argument, as in `doxterFile('studio-hours', { addHeaderAnchors: false })`.

Put quotes around a date in the front matter, as in `date: '2026-12-24'`. Without them it’s returned as a timestamp for midnight UTC, and Twig’s `date` filter shows the day before in time zones behind UTC.

Use a path such as `guides/setup` to read a file in a subfolder of `_doxter`. When the file doesn't exist, or the path points outside the `_doxter` folder, `doxterFile` returns `null`, so the example above outputs nothing.
