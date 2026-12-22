# cleanURLs

Notes for AI assistants working on the Dotclear plugin cleanURLs.

**Read first** the shared conventions of the author's Dotclear modules:
https://raw.githubusercontent.com/JcDenis/gh2da/master/CONVENTIONS.md
(if a web tool refuses the address, use `curl -s` on it from the shell).
The rules below take precedence for this module.

## Module

It removes diacritics and punctuation from URLs.

No admin page. Nothing on the public side.
Blog settings (plugins block): `lowercase` (lower case URLs for new posts only), `core_accents` (`Text::removeDiacritics()`
instead of the plugin table), `chars` (chars replaced by a dash, empty for `CONVERT_FROM_CHARS`).
One maintenance task (`cleanURLsLowercase`) converts URLs of all posts of the current blog to lower case, after a warning step.

Required Dotclear and PHP versions: see `_define.php`.

## Structure

* `src/CleanURLs.php`: main class.
* `src/My.php`: module helpers (`My::id()`, settings, permissions).
* `src/Prepend.php`: loaded on every request: autoload, URL handlers, permission types.
* `src/Backend.php`, `src/BackendBehaviors.php`: blog setting form and save, maintenance task registration.
* `src/Task/LowercaseUrls.php`: maintenance task.
* Behaviors used: `coreBeforePostCreate` (`createPost`, lower case if set), `coreBeforePostUpdate` (`updatePost`, case kept),
  `adminBlogPreferencesFormV2`, `adminBeforeBlogSettingsUpdate`, `dcMaintenanceInit`.

## Pitfalls

* Chars to replace are split with `mb_str_split()`: `str_split()` cuts multibyte chars (« ’) into bytes and breaks other UTF-8 chars.
* Dotclear `Text::tidyURL()` already turns the straight apostrophe into a space; typographic ones (’ ‘) are handled by the plugin.
* `sanitizeChars()` keeps modifier letters (`\p{Lm}`): the default list has `ʼ`, which looks like an apostrophe. The default list is saved as an empty setting.
* Lower case is never applied on update: it would change the address of old posts and break links. Only the maintenance task does it, after a warning.
* `coreBeforePostCreate` runs inside a write lock of the post table: on MySQL no other table can be read there.
  Read settings only if `$blog->settings()->exists(My::id())` (already loaded), never query the database.
* Cleaned URLs are cut to `URL_MAX` (240) characters by `cutUrl()`, at a dash or slash when possible: room is left for the number
  `getPostURL()` adds to a taken URL (column `post_url` is 255). Pages are posts too (type `page`): they are cleaned the same way.
* Maintenance task: `execute()` must set `$this->code` itself, the maintenance page reads the step from the task.
  Step 1 only counts and warns; steps 2+ convert by batches (offset = code - 1), keeping URLs unique with `getPostURL()`.

## Testing

* CI browses the common admin and public pages; extra pages can be listed in `.github/dotclear-test.txt`.
* Test locally with `dotclear-local.php cleanurls --id=cleanURLs` (the clone directory may be lower case).
