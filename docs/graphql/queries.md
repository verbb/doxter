# Queries

Doxter doesn’t add its own GraphQL queries. A Doxter field adds its value to Craft’s element types, so you query it through Craft’s own queries, such as `entries`, the same way as any other custom field.

## Set Up the Schema

In **GraphQL → Schemas**, edit the schema used by your access token and allow it to read the section that contains your Doxter field. Replace `article_Entry` and `articleBody` below with the generated entry type and field handle from your project. [Craft’s GraphQL documentation](https://craftcms.com/docs/5.x/development/graphql.html) explains schemas, tokens and endpoints.

## Query a Doxter Field

A Doxter field returns a string of HTML, with the plugin’s [parsing options](docs:feature-tour/parsing-options) applied.

```graphql
{
    entries(section: "news", limit: 1) {
        ... on article_Entry {
            articleBody
        }
    }
}
```

```json
{
    "data": {
        "entries": [
            {
                "articleBody": "<p>Our studio is open on <strong>Saturday mornings</strong>.</p>\n"
            }
        ]
    }
}
```

## Query the Markdown

Set the `raw` argument to `true` to get the Markdown as it was typed, such as when your front end renders it. Reference tags and shortcodes are returned as they were typed too.

| Argument | Type | Description |
| --- | --- | --- |
| `raw` | `Boolean` | Whether to return the Markdown instead of HTML. Defaults to `false`. |

```graphql
{
    entries(section: "news", limit: 1) {
        ... on article_Entry {
            articleBody(raw: true)
        }
    }
}
```

```json
{
    "data": {
        "entries": [
            {
                "articleBody": "Our studio is open on **Saturday mornings**."
            }
        ]
    }
}
```

Mutations save Markdown, so use `raw` when you want to change a field’s content and save it back.
