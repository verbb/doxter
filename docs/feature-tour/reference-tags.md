# Reference Tags
No more stale links to other entries because someone changed the slug

Reference tags are similar to **shortcodes** in that they are short snippets that return dynamic content. For reference tags, the content comes from **Craft Elements** such as users, entries, categories, etc.

The Craft docs for [Reference Tags](http://buildwithcraft.com/docs/reference-tags) gives a pretty in-depth explanation of what they are and how to use them.

Doxter adheres to Craft’s parsing rules when processing reference tags and they get parsed before the markdown gets parsed, allowing for some pretty awesome functionality. Text in braces is left as you typed it when it doesn’t start with an element type, so code such as `{name: user.name || 'Guest'}` isn’t changed.

## Multi-Site

A reference tag can name a site, as in `{entry:123@french:url}`. When it doesn’t, a tag in a Doxter field uses the site of the entry or other element that the field belongs to. If the referenced element isn’t in that site, the tag uses the current site. Users and addresses aren’t in a site of their own, so tags in their fields, and in any entries inside them, use the current site. In a string passed to the [`doxter` filter](docs:feature-tour/filters), tags use the current site.
