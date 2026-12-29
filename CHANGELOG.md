
# Changelog

All notable changes to `WP Block Converter` will be documented in this file.

## Unreleased

### Fixed

- Encoded angle brackets in list items, blockquotes, paragraphs split around an image and embed
  URLs now stay encoded when converted, as they already did in other paragraphs.

## 2.1.0

### Changed

- **Paragraphs are now inferred by default.** Top-level runs of text, inline elements and `<br>`
  elements are split into paragraph blocks at blank lines (two or more newlines) and at two or
  more consecutive `<br>` elements. A single newline inside an inferred paragraph becomes a
  `<br>`. See `docs/adr/0003-infer-paragraphs-by-default.md`.
- Bare top-level text is no longer dropped.
- Runs replace the old per-element promotion of top-level inline tags: adjacent inline elements
  and the text beside them now share one paragraph instead of each inline element becoming its
  own paragraph.
- A hand-written `<p>` containing two or more consecutive `<br>` elements is split into several
  paragraph blocks.

### Added

- `inferParagraphs` constructor argument (last, default `true`). Pass `false` to restore the
  2.0.0 output.

## 2.0.0

WordPress is now optional. See [Upgrading from v1.x](README.md#upgrading-from-v1x) for migration
details.

### Changed

- **Breaking:** PHP 8.4 or later is required, and HTML is parsed with `Dom\HTMLDocument` instead
  of `DOMDocument`.
- **Breaking:** `BlockConverter` no longer requires WordPress to be loaded and no longer calls
  `wp_oembed_get()`. Rich embeds come from a static provider table.
- **Breaking:** The `wp_block_converter_*` filters and actions are replaced by optional closure
  constructor parameters (`onBlock`, `onDocumentHtml`, `onSkipMinifyBlock`,
  `onPreSideloadImage`, `onSideloadedImage`, `onSanitizedImageUrl`).
- **Breaking:** Image sideloading is driven by an `ImageUploader` implementation passed as
  `uploader`, replacing the `sideload_images` parameter. `WordPressImageUploader` sideloads into
  the media library. Images are left untouched when no uploader is supplied.
- **Breaking:** Macros use Illuminate's `Macroable` instead of Mantle's. The `macro()` API is the
  same.
- **Breaking:** Classes, methods, properties and variables follow PSR-12 (StudlyCaps and
  camelCase), and the namespace root moved from `Alley\WP\Block_Converter` to
  `Alley\WP\BlockConverter`. `Concerns\Listens_For_Attachments` and `src/helpers.php` were
  removed.
- Block output now matches WordPress's own block formats exactly.
- `srcset` and `sizes` are now removed from converted images.
- `b` and `i` are normalized to `strong` and `em`, and leading and trailing whitespace is fixed.
- Unnecessary paragraph tags are no longer created in child content.
- Development tooling: PHP_CodeSniffer was replaced with Laravel Pint, and the tests were split into standalone and WordPress
  suites that share their coverage.

### Added

- `table` elements are now converted to table blocks.

## 1.8.2

### Changed

- Drop the CLI command added in 1.8.0. It is causing downstream issues that need
  to be resolved before it can be re-added.

## 1.8.1

### Fixed

- Fix issue with CLI command not being registered in some environments.

## 1.8.0

### Added

- Added CLI command to convert posts to blocks.

### Fixed

- Fix issue with double spaces being removed when converting.
- Fix issue with `pre` tags not being converted correctly.

## 1.7.0

### Fixed

- Fix issue where parent images were being sideloaded when `sideload_images` was set to false.
- Fix issue with importing Microsoft Word documents.

## 1.6.0

### Added

- Added `wp_block_converter_pre_sideload_image` hook to allow select images to
  be disabled when sideloading.

### Changed

- Sideloading of images is now opt-in. You can enable it by setting the
  `sideload_images` option to `true` when creating the converter instance.

## 1.5.2

### Fixed

- Fixed issue when converting blockquotes with child text nodes.

## 1.5.1

### Fixed

- Fixed bug where macros can be used to modify/replace any tag.

## 1.5.0

### Added

- Add collection of attachments that are created during the conversion process.
  Two methods now exist on the converter to help:
  - `get_created_attachment_ids()` - Returns the attachment IDs that were created.
  - `assign_parent_to_attachments()` - Assigns a parent post to all attachments.

### Changed

- Nested images are now properly sideloaded and converted to image blocks where
  appropriate. For example, an image inside a figure tag will now be converted
  to an image block. An image within a paragraph tag will be sideloaded but
  won't be converted to an image block.

## 1.4.0

- Drops support for PHP 8.0.
- Fixes issue with `<embed>` elements.

## 1.3.2

- Preserve new lines in embed blocks. They are required for proper front end rendering.
- Fix aspect ratio calculation when height and width are percentages - which fixes TikTok embeds.

## 1.3.1

- Fixes embeds of x.com urls (instead of twitter.com)

## 1.3.0

- Adds macro support to the converter, allowing for custom tags to be added to the
  converter.
- Adds support for `hr` tags.
- Adds support for embeds.

## 1.2.0

- Enhancement: Adds support for non-standard ports in sanitized URLs (e.g.,
  8080).
- Enhancement: Added new filter called `wp_block_converter_sanitized_image_url`
  which allows the image URL for converted images to be filtered before being
  applied.
- Bugfix: Changed the behavior of the `create_or_get_attachment` function to
  throw an exception instead of returning a `WP_Error`, which wasn't being
  handled previously and would result in a crash if a non-string value was
  returned by `upload_image`.
- Bugfix: Ensure `upload_image` returns the image URL.

## 1.1.0

- Expands PHP version support from just 8.0 to include 8.1 and 8.2

## 1.0.0 - 2022-12-19

- Initial release
