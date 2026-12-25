# Table of Contents
A _ “bring your own html”_ flat structure to create links to important sections in your document

## How to Use
Table of contents are currently part of the Doxter field API. That means that you won’t be able to take adventage of table of contents unless you’re using the Doxter Field.

To generate a table of contents for your document, use the `toc` method available in your Doxter field.

Here is a quick example of how you could use the generated table of contents for your sidebar.

```twig
{% set tableOfContents = entry.doxterFieldHandle.toc %}

{% set sidebarContent %}
    <ul>
        {% for item in tableOfContents %}
            <li>
                <a href="{{ item.hash }}">{{ item.text }}</a>
            </li>
        {% endfor %}
    </ul>
{% endset %}
```

Only headings with an anchor are included, so the [`addHeaderAnchorsTo`](docs:get-started/configuration#addheaderanchorsto) setting decides which levels appear. If you pass [parsing options](docs:feature-tour/parsing-options) when you render the field, pass the same ones to `toc`, so that the links match the headings on the page:

```twig
{% set options = {
    addHeaderAnchorsTo: ['h2', 'h3', 'h4'],
} %}

{% set tableOfContents = entry.doxterFieldHandle.toc(options) %}

{{ entry.doxterFieldHandle.html(options) }}
```

## TOC Model
Each item in the table of contents is an instance of `TocModel`.

**Public Properties**
- `id (string)`
- `text (string)`
- `level (int)`

**Accessor Methods**
- `getUid (string)`
- `getHash (string)`

