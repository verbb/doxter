# Changelog

## 6.1.0 - 2026-12-28

### Added
- Added a `raw` argument to Doxter fields in GraphQL, which returns the Markdown instead of HTML.

### Changed
- Improved the performance of templates that use a Doxter field more than once, by rendering its content only once.
- Now requires `cebe/markdown` `1.2.0+`.
- The **Enable Spell Checker** field setting now says that it only works in some mobile browsers.
- Typography styles no longer turn text such as `24/7` and `1/2` into fractions, or `(c)`, `(r)` and `(tm)` into ©, ® and ™. Type the symbol itself, such as `½` or `©`, if you rely on this.
- Reference tags in a Doxter field that don’t name a site now use the site of the entry they’re in, and then the current site if there’s nothing to link to there. This fixes links to the wrong language in GraphQL and in templates that output another site’s entries, but can change the language of links in content that’s shared between sites.
- Updated the frontend build toolchain to Vite 8.4.6.

### Fixed
- Fixed text disappearing, or an error being thrown, when typography styles are applied to a very long word, number or web address.
- Fixed code between three backticks on one line, such as ` ```npm install``` `, being removed and the rest of the content being shown as code, and stray backticks around code between two.
- Fixed content not being formatted after a line such as `<18s are $5, >65s are free`, and text being removed after an escaped `\<`.
- Fixed HTML being shown as code after a self-closing tag, such as `<br />` or `<img />`, in content and shortcode templates.
- Fixed Doxter content of `0` not being output.
- Fixed numbered lists always starting at 1 instead of the number typed, such as steps with an image or code block between them.
- Fixed numbered lists typed with a bracket, such as `1)` and `2)` on lines of their own, being shown as one paragraph.
- Fixed table columns being merged when more than one cell in a row has an asterisk or other formatting marker, such as a footnote marker.
- Fixed tables not being recognised directly below a line of text, and headings, lists, quotes and code directly below a table being added to it.
- Fixed links not working when they come straight after text in square brackets, such as `[PDF] [Price list](https://example.com)`.
- Fixed a stray `>` in quotes where only some lines have a space after it.
- Fixed quotes typed without a space after the `>`, such as `>Bring an apron`, not being recognised at the start of a paragraph. Lines that start with a number, such as `>50 people`, stay as they are.
- Fixed hexadecimal character references typed into Doxter fields being converted to characters.
- Fixed some headings having a duplicate or empty anchor ID, and headings that start with a number or non-ASCII letter losing their anchor on Craft 5.10.3 and earlier.
- Fixed the **Container Snippet** setting not applying to code blocks for languages with numbers or symbols in their name, such as `c++` or `html5`.
- Fixed the Rainbow JS code block snippet not providing a language that Rainbow recognises. Select it again if you’re using the old one.
- Fixed typography styles being skipped for a whole field when its content has text such as `R&D;`, or a stray closing tag.
- Fixed typography styles adding accents to words, such as `ne` becoming `né` in French. Words typed without accents, such as `cafe`, now stay as they’re typed.
- Fixed typography styles adding invisible characters to table of contents text, and to email and web addresses copied from the page. Hyphens in those addresses are also kept.
- Fixed phone numbers and other hyphenated numbers being shown in the wrong order on right-to-left sites.
- Fixed typography styles removing the space after a word ending in a slash or underscore, and after an image at the start of a paragraph, list item, heading or table cell.
- Fixed typography styles adding spaces inside a double dash, and between a dash and the punctuation after it.
- Fixed three hyphens becoming an em dash followed by a hyphen with typography styles, instead of one em dash.
- Fixed typography styles using a closing quote mark at the start of quotations after a dash, slash or inverted punctuation mark.
- Fixed the apostrophe in shortened years and in contractions after formatted text, such as `**You**'re`, and a line break being allowed before it in possessives such as `**Ann**'s`.
- Fixed number emoji, such as 1️⃣, showing as a digit and an empty box in Safari.
- Fixed typography hyphenation not working for languages with a region, such as `de-DE`.
- Fixed typography hyphenation not working for `en` and regions such as `en-AU`. `en` and `en-CA` are hyphenated as US English, and other regions as British English.
- Fixed `doxterTypography` ignoring the `addTypographyHyphenation` option and setting, and throwing an error on an empty field.
- Fixed Markdown links and images being replaced by a shortcode when their text started with its name.
- Fixed shortcodes not rendering inside square brackets that started with a lowercase word, or when their name contained numbers, hyphens, underscores or uppercase letters, or was shorter than three characters.
- Fixed Markdown links around a shortcode not rendering.
- Fixed shortcodes with content not rendering properly when their last parameter was an unquoted value ending in a slash.
- Fixed the word “verbatim” being removed from links and other bracketed text that aren’t shortcodes.
- Fixed shortcode parameters not being available directly in a shortcode’s Twig template, such as `shortcode.color` for `shortcode.params.color`.
- Fixed the starter audio and video shortcode templates showing their markup when used on the same line as text, and the starter image template breaking the content after it when used with a wrapper and caption.
- Fixed embedded video players allowed by `purifierConfig` not being able to go fullscreen, by keeping the `allowfullscreen` attribute.
- Fixed reference tags to another element’s Doxter field breaking the paragraph, list, heading or table around them.
- Fixed reference tags not resolving when the element was chosen from another site in the element selector.
- Fixed reference tags for an empty attribute, such as an asset’s alternative text, outputting the element’s URL.
- Fixed code such as `{name: user.name || 'Guest'}` being replaced by the text after `||`. A reference tag’s fallback is no longer used when its element type doesn’t exist.
- Fixed an error when a system message or other sandboxed template output a Doxter field containing a shortcode, or its table of contents.
- Fixed an error when using `length`, `is empty` or `default` on a Doxter field on Craft 5.5 and earlier.
- Fixed the `doxter` filter and function parsing a Doxter field’s content twice and ignoring most options. Options your templates already pass will now apply, including `allowUnsafeHtml`, which turns off purifying for that content.
- Fixed `doxterFile` changing headings and code samples that contained a `---` line, and losing the start of some files without front matter on older versions of `spatie/yaml-front-matter`.
- Fixed shortcodes not being rendered in GraphQL results from GraphiQL, which could then be cached for the public API.
- Fixed emoji in Doxter fields being stored as HTML entities when the database supports them. Existing content updates when the field is next changed, or when its element is resaved.
- Fixed `:empty:` and `:notempty:` queries for blank Doxter fields on Craft 5.8.21 and earlier.
- Fixed text after `<?php`, or after a `<` that isn’t part of an HTML tag, being left out of search. Existing content is included when its element is next saved.
- Fixed required Doxter fields being able to be saved blank.
- Fixed Doxter fields in collapsed Matrix blocks looking empty when the block is expanded.
- Fixed the editor’s cursor going behind the toolbar, or Craft’s headers and footers, when moving through a long field.
- Fixed the sticky toolbar only being positioned for the first Doxter field on a page, and a JavaScript error when that field had no toolbar.
- Fixed the editor losing focus after a reference tag is inserted, and toolbar buttons moving the cursor to the start of the line on phones.
- Fixed **Create Link** and **Insert Image** repeating the whole line when used on an existing link or image. **Create Link** now removes the link.
- Fixed **Insert Image** adding the selected text to the image’s URL instead of its description.
- Fixed the Bold and Italic buttons removing underscores and asterisks from links, reference tags and words in the selected text.
- Fixed turning off bold or italic across several lines leaving asterisks behind.
- Fixed the list and quote buttons adding a second marker to lines that already had one, and the list buttons adding empty items for the blank lines between paragraphs.
- Fixed pressing F11 in the editor opening a broken fullscreen view.
- Fixed the Tab key doing nothing when a field’s **Tab Size** was left blank.
- Fixed Doxter fields having no accessible name, and their label not focusing the editor.
- Fixed a new field’s **Enabled Toolbar Icons** being reset when it failed to save.
- Fixed toolbar icons that were disabled in Doxter 3 being enabled again after upgrading.
- Fixed the plugin settings page not saying when a setting is overridden by `config/doxter.php`.
- Fixed the plugin settings not saving when **Container Snippet** is blank. It’s now optional.

## 6.0.11 - 2026-11-05

### Fixed
- Fixed Doxter content of `0` being lost when saved.

## 6.0.10 - 2026-10-22

### Changed
- Updated the frontend build toolchain to Vite 8.3.4.

## 6.0.9 - 2026-10-17

### Fixed
- Fixed helper class references that could fail on case-sensitive filesystems.

## 6.0.8 - 2026-10-15

### Changed
- Updated Craft API usage to avoid deprecated calls.

## 6.0.7 - 2026-10-07

### Changed
- Require Verbb Base 3.0.20 or later so shared control-panel layouts use the current asset bundle namespace. ([verbb-base#3](https://github.com/verbb/verbb-base/issues/3))

## 6.0.6 - 2026-10-05

### Changed
- Updated the required version of `verbb/base` to 3.0.19.
- Replaced the CodeKit asset build with Vite and moved web assets and the Twig extension to `src/web`.
- Doxter now purifies Markdown and typography HTML by default. Sites that intentionally render developer-controlled raw HTML must enable `allowUnsafeHtml` or add narrow `purifierConfig` allowances.
- Improved Doxter field performance by parsing Markdown only when rendered and caching repeated output.
- Improved typography rendering performance by reusing the parser's internal caches.

### Fixed
- Fixed a moderate-severity stored XSS vulnerability.
- Fixed a low-severity stored XSS vulnerability.
- Fixed a low-severity denial-of-service vulnerability.
- Fixed a low-severity path traversal vulnerability.
- Fixed a low-severity information disclosure vulnerability.
- Fixed an error when parsing Markdown files with front matter.
- Fixed programmatically registered shortcodes not invoking their callbacks.
- Fixed shortcode stripping not recognizing configured template tags.
- Fixed before-parse event changes not being applied to subsequent parsing stages.
- Fixed table-of-contents links not matching rendered heading anchors.
- Fixed bundled shortcode paths and documentation to match site template resolution.
- Fixed PHP 8.4 deprecations and errors when normalising non-string field values.
- Fixed bundled shortcode templates using unscoped parameters and arbitrary image wrapper tags.
- Fixed the field editor loading icon and spell-check resources from third-party CDNs.

## 6.0.5 - 2026-09-30

### Changed
- Route plugin settings through the plugin’s authorized settings controller.

## 6.0.4 - 2026-09-14

### Changed
- Updated documentation for clearer, more consistent guidance.
- Clarified optional PHP configuration with focused examples and linkable setting details.

## 6.0.3 - 2026-09-13

### Changed
- Normalize plugin settings.

## 6.0.2 - 2026-05-10

### Fixed
- Fix disabling spellcheck so it also disables native browser spellcheck in the editor.

## 6.0.1 - 2025-07-18

### Changed
- Update English translations.

## 6.0.0 - 2024-05-13

### Changed
- Now requires PHP `8.2.0+`.
- Now requires Craft `5.0.0+`.

## 5.0.7 - 2025-07-18

### Changed
- Update English translations.

## 5.0.6 - 2023-10-25

### Fixed
- Fix sticky toolbar.

## 5.0.5 - 2023-03-15

### Fixed
- Fix incorrect markup for code blocks. (thanks @bencroker).
- Fix selecting no linkable headers. (thanks @bencroker).

## 5.0.4 - 2023-01-06

### Fixed
- Add field normaliser for `enabledToolbarIconNames`, to assist with migrating older Doxter field settings for fields that haven’t been updated recently.
- Fix an error where field settings wouldn’t save when selecting no toolbar icons.

## 5.0.3 - 2023-01-06

### Changed
- Only admins are now allowed to access plugin settings.

### Fixed
- Fix field settings not working correctly when setting toolbar icons

## 5.0.2 - 2022-10-23

### Fixed
- Fix bug in parse options. (thanks @bencroker).

## 5.0.1 - 2022-07-27

### Added
- Add English translations.

### Fixed
- Fix a type error with `parseAttributes()`. (thanks @bencroker).

## 5.0.0 - 2022-07-26

### Changed
- Now requires PHP `8.0.2+`.
- Now requires Craft `4.0.0+`.
- Renamed `verbb\doxter\services\DoxterService` to `verbb\doxter\services\Service`.

### Removed
- Remove `CraftQL` plugin support.

## 4.0.0 - 2022-07-26

> {note} The plugin’s package name has changed to `verbb/doxter`. Doxter will need be updated to 4.0 from a terminal, by running `composer require verbb/doxter && composer remove selvinortiz/doxter`.

### Changed
- Migration to `verbb/doxter`.
- Now requires Craft 3.7+.

## 3.5.0 - 2020-07-15

### Updated
- Updated Doxter to use the same markdown parser used by Craft under the hood

## 3.5.0-beta-2 - 2019-07-20

### Added
- Added `cebe/markdown` as a dependency

### Updated
- Updated the markdown parser abstraction to use `cebe/markdown` under the hood
- Updated the markdown parsing flavor to be **GitHub Flavored Markdown**

### Fixed
- Fixed issue where settings could not be saved if header parsing was disabled
- Fixed several small compatability issues with **Craft 3.4**

### Removed
- Removed Parsedown as a dependency

## 3.5.0-beta - 2019-07-20

### Added
- Added an experimental feature to allow Doxter to parse files

### Updated
- Updated hyphenation config to be set explicitely

## 3.4.9 - 2019-12-30

### Update
- Update Parsedown Extra to latest stable release (0.8.1)

## 3.4.8 - 2019-05-26

### Fixed
- Fixed support for Feed Me imports

## 3.4.7 - 2019-01-11

### Added
- Added support for Table of Contents 🎉

## 3.4.6 - 2019-01-09

### Fixed
- Fixed issue where shortcodes were parsed and (incorrectly) wrapped with `<p>` tags
- Fixes issue where parsing order caused some shortcode attributes to be mangled

## 3.4.5 - 2019-01-09

### Added
- Added an easy way for you to add your own [Shortcodes](https://selvinortiz.com/plugins/doxter/shortcodes) without touching PHP
- Added support for a new `verbatim` attribute in shortcode tags that will display the shortcode _as is_ (think code demos)
- Added support for shortcode tag registration via `config/doxter.php`
- Added logging of unregistered shortcodes and missing shortcode templates

### Updated
- Updated the `ShortcodeModel` class to make it easy for you to work with it in your shortcode templates
- Updated **footnote** support to address issues in a previous version of **Parsedown**
- Updated parsing order to allow Shortcodes to be parsed before Markdown
- Updated typography support with protection against **widows** and **orphans**

### Removed
- Removed support for registering shortcodes using the event system
- Removed all shortcodes originally shipped with Doxter to reduce codebase and let you write your custom markup easily

## 3.4.4 - 2019-01-06

### Added
- Added [Dark Mode] support

### Update
- Updated typography support with better _whitespace_ and _widow_ control

[Dark Mode]: https://github.com/mattgrayisok/craft-dark-mode

## 3.4.3 - 2019-01-05

### Added
- Added a new **Dark Mode**

### Removed
- Removed editor preview support
- Removed full-screen editing support
- Removed README notes related to todos

### Updated
- Updated support for live preview

## 3.4.2 - 2018-12-29

### Added
- Added new icon
- Added new `[esc]` shortcode to escape shortcodes for demo purposes

## 3.4.1 - 2018-12-29

### Removed
- Removed explicit require autoloader call in `Doxter::init()`

## 3.4.0 - 2018-12-29

### Updated
- Updated from MIT to Craft (commercial) license

## 3.4.0-beta-1 - 2018-12-28 [CRITICAL]

### Fixed issue [#22]
- Fixed issue [#22] where Doxter would puke HTML instead of Markdown on secondary sites

### Updated
- Updated the return value of the Doxter field in string context (`__toString()`)

{warning} You must update your templates from `{{ entry.doxterField }}` to `{{ entry.doxterField.getHtml() }}`

[#22]: https://github.com/selvinortiz/craft-plugin-doxter/issues/22

## 3.3.0-beta-3 - 2018-12-20

### Fixed
- Fixed issue where footnotes would not parse properly
- Fixed several issues with the markdown editor

## 3.2.0 - 2018-11-28

### Fixed
- Fixed critical issue where Doxter could cause Twig to load prematurely

### Added
- Added CraftQL support for `text` and `html` fields

## 3.1.10 - 2018-05-24

### Fixed
- Fixed broken code blocks after parsing order was updated

## 3.1.9 - 2018-05-11

### Updated
- Updated version and dependencies

## 3.1.8 - 2018-05-11

### Fixed
- Fixed issue where smart typography did not apply before parsing markdown

## 3.1.7 - 2018-04-18

### Fixed
- Fixed issue where full-screen editing mode would hide editor behind the sidebar

## 3.1.6 - 2018-04-18

### Fixed
- Fixed issue where switching content tabs would not trigger a change
- Fixed issue where an unstable version of the markdown parser was in use

## 3.1.5 - 2018-03-23

### Added
- Added plugins settings
- Added field settings

## 3.1.4 - 2017-07-28

### Fixed
- Fixed issue #11 where asset selector modal would only show images
- Fixed several formatting issues in `README` (Hat tip to Brandon Kelly)

## 3.1.3 - 2017-05-17

### Fixed
- Fixed issue where `value.raw` in the field, could break the dashboard

## 3.1.2 - 2017-05-12

### Removed
- Removes dependency on `FitVids` for responsive video embed shortcode

## 3.1.1 - 2017-04-17

### Fixed
- Fixed issue [#6](https://github.com/selvinortiz/craft-plugin-doxter/issues/6) where parsing prevented the creation of new entries

> {note} Sooner or later you'll do something stupid that seems lazy, like not test if entries can be created when it contains one of your fields. Well, this was pure stupidity and not laziness, I assure you 😂 Sorry everyone!

## 3.1.0 - 2017-04-16

### Added
- Added emoji support as requested on issue [#5](https://github.com/selvinortiz/craft-plugin-doxter/issues/5) 👍
- Added (back) support for reference tag parsing
- Added full documentation as a Wiki

### Fixed
- Fixed full viewport editing while in the Doxter field
- Fixed issue [#4](https://github.com/selvinortiz/craft-plugin-doxter/issues/4) where `entry.doxterField` would render escaped html

### Changed
- Updated codebase to adhere to Craft Coding Standards

## 3.0.8 - 2017-04-11

### Fixed
- Fixed full viewport editing from issue [#2](https://github.com/selvinortiz/craft-plugin-doxter/issues/2)

### Changed
- Updated plugin.(css|js) to use spaces
- Updated plugin.js to include semi-colons where missing

## 3.0.7 - 2017-04-02

### Fixed
- Fixed issue where `hasSettings` is no longer supported

### Changed
- Updated all dependencies to the latest stable version

## 3.0.6 - 2017-02-06

### Fixed
- Fixed critical issue where the Shortcode parser would pee himself if fields were empty

## 3.0.5 - 2017-02-06

### Added
- Added SmartyPants as a dependency for handling typography
- Added back support for **Shortcodes**
- Added back the `doxter()` global to access the public API
- Added a new `DoxterEvent` to notify about parsing events
- Updates plugin icons

## 3.0.4 - 2017-01-03

### Added
- Added prettier icons

### Updated
- Updated the way components were accessed for improved type hinting

### Fixed
- Fixed an issue where the variable class was loaded

## 3.0.3 - 2017-01-02

### Added
- Added cover image and updated icons

## 3.0.1 - 2017-01-02

### Added
- Added changelog and documentation URLs

### Fixed
- Fixed an issue where parsers were not instantiated correctly

## 3.0.0 - 2017-01-02

- Initial (beta) release for Craft 3
