# Shortcodes

Shortcodes let content editors insert project-specific components without writing their HTML. You map each shortcode name to a site template, and Doxter passes that template the shortcode’s parameters, content and `ShortcodeModel` when the field is rendered.

Inside a shortcode template, read editor-supplied parameters from `shortcode.params` and enclosed content from `shortcode.content`. When several shortcodes share a template, `shortcode.name` is the one the editor typed. Treat every parameter as editor-authored data: escape it for its output context and use an allow-list whenever it selects an HTML element, attribute name or other structural value.

```twig
{% set src = shortcode.params.src ?? '' %}
{% set requestedWrapper = shortcode.params.wrapper ?? null %}
{% set wrapper = requestedWrapper in ['figure', 'div', 'p'] ? requestedWrapper : null %}
```

## What Are Shortcodes?

A shortcode is a compact tag that a developer connects to a Twig template. It can represent an image, video, quotation or another component whose markup should remain in the project’s templates rather than the editor’s content.

## Inline vs Block

Inline tags represent a component without enclosed content. Block tags wrap content that is passed to the shortcode template.

This block tag supplies a quotation and an `author` parameter:

```text
[quote author="Harold Abelson"]
    Programs must be written for people to read, and only incidentally for machines to execute
[/quote]
```

```html
<blockquote>
    <p>
        Programs must be written for people to read, and only incidentally for machines to execute<br>
        -Harold Abelson
    </p>
</blockquote>
```

The `quote` example is illustrative. Create and map a project template for it before using the tag.

A shortcode’s output becomes part of the Markdown around it before that’s parsed. If an inline shortcode’s template starts or ends with a line break, it can split a heading, table row or sentence in two. Most code editors add a line break to the end of a file, so finish the template with a Twig tag or comment, as Twig removes a line break that comes straight after one:

```twig
<i class="icon icon-{{ shortcode.params.name ?? 'star' }}"></i>{# end #}
```

## Image Shortcode

This shortcode creates a fluid image from a plain image source URL or from an asset.

```text
[image src=/path/to/img.jpg class=fluid wrapper=figure/]

- or -

[image src={asset:123:url} class=fluid wrapper=figure/]
```

```html
<figure><img src="/path/to/img.jpg" alt="" class="fluid" /></figure>
```

The editor stores the compact tag, and the mapped template controls the resulting markup. This output comes from the bundled image starter template. It also accepts an `alt` parameter, and `wrapper` can be `figure`, `div` or `p`. Without a `wrapper`, it outputs the image on its own.

## Video Shortcode

The bundled video starter template supports Vimeo and YouTube tags. This example passes a Vimeo video identifier and colour to that template:

```text
[vimeo src=213152344 color=333/]
```

```html
<iframe
    width="560"
    height="315"
    src="https://player.vimeo.com/video/213152344..."
    frameborder="0"
    allowfullscreen>
</iframe>
```

Doxter purifies rendered HTML by default, but shortcode templates should still validate structural choices at their source. If a trusted shortcode template needs an iframe, add narrow allowances through [`purifierConfig`](docs:get-started/configuration#purifierconfig) rather than disabling purification.

## Bio Shortcode

You can combine shortcodes and reference tags to load content for a project-specific component. For example, a `bio` shortcode could accept a user’s ID, which its template can use to fetch the user:

```text
[bio user={user:123:id}/]
```

```html
<div class="card">
    <div class="card-image">
        <figure class="image is-4by3">
            <img src="path/to/cover.jpg" alt="">
        </figure>
    </div>
    
    <div class="card-content">
        <div class="media">
            <div class="media-left">
                <figure class="image is-48x48">
                    <img src="path/to/photo.jpg" alt="">
                </figure>
            </div>
            
            <div class="media-content">
                <p class="title is-4">John Smith</p>
                <p class="subtitle is-6">@johnsmith</p>
            </div>
        </div>

        <div class="content">
            Lorem ipsum dolor sit amet, consectetur adipiscing elit.<br>
            <time datetime="2019-1-1">11:09 PM - 1 Jan 2019</time>
        </div>
    </div>
</div>
```

A parameter can’t contain its own quote mark or a `]`. Reference tags are replaced before shortcodes are read, so `alt="{asset:123:alt}"` stops working if someone adds a double quote to the asset’s alternative text. To use an element’s text, pass its ID as the `bio` example does, and load the text in the template.

The `bio` example does not have a bundled starter template. Create the card template in your project and map the `bio` tag to it.

## Shortcodes Inside a Shortcode

Shortcodes between a block shortcode’s tags stay as text in `shortcode.content`. Use `shortcode.parseContent()` to render them. For example, this template lets editors put an image shortcode inside a `note` shortcode:

```twig
<div class="note">{{ shortcode.parseContent()|raw }}</div>
```

The `raw` filter is needed because the result contains HTML. Doxter still [purifies](docs:get-started/configuration#allowunsafehtml) the finished page content by default.

## Markdown Inside a Shortcode

To let editors use Markdown between a block shortcode’s tags, render the content in the shortcode’s template with Craft’s `md` filter. `parseContent` also renders any shortcodes inside it.

```twig
<div class="note">
    {{ shortcode.parseContent|md('gfm') }}
</div>
```

The page’s own settings for headings, code blocks and typography are applied to the result afterwards. Don’t use the `doxter` filter here, because those settings would be applied twice, which can move headings to the wrong level and repeat the code block snippet.

## Use the Starter Templates

Doxter includes starter templates for audio, image and video shortcodes under the package’s `src/templates/_shortcodes` directory. They are examples and are not exposed automatically as site templates. Copy the templates you want to use into `<project>/templates/_doxter/shortcodes`, then add the corresponding mappings to `<project>/config/doxter.php` as shown below.

After copying, render a page containing one of the mapped tags. The component should appear on the page. If the original shortcode text remains, check that the destination filename matches the mapping and that the template exists under the project’s `templates` directory.

The audio and video templates output iframes, which Doxter removes by default, leaving an empty `doxter-audio` or `doxter-video` element on the page. To allow the players in both templates, add their addresses to [`purifierConfig`](docs:get-started/configuration#purifierconfig) in `<project>/config/doxter.php`:

```php
'purifierConfig' => [
    'HTML.SafeIframe' => true,
    'URI.SafeIframeRegexp' => '%^https://(player\.vimeo\.com/video/|youtube\.com/embed/|w\.soundcloud\.com/player/)%',
],
```

## Add Your Own Shortcodes

To add or replace shortcode mappings, create `<project>/config/doxter.php`. Each key contains one or more shortcode names separated by colons, and each value is a template path relative to the project’s `templates` directory. This example retains the starter mappings and adds the project’s `bio` template:

```php
<?php

return [
    'shortcodes' => [
        'tags' => [
            'audio' => '_doxter/shortcodes/audio',
            'img:image' => '_doxter/shortcodes/image',
            'vimeo:youtube' => '_doxter/shortcodes/video',
            'bio' => '_doxter/shortcodes/bio',
        ],
    ],
];
```
