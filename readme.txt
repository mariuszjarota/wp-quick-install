=== WP Quick Install ===
Contributors: mariuszjarota
Tags: plugin installer, theme installer, bulk install, upload, zip
Requires at least: 7.1.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Install multiple plugin and theme ZIP files in one operation. Each archive is detected independently and sent to the matching WordPress installer.

== Description ==

Both Quick Install screens accept both plugins and themes. Select or drag multiple ZIP archives; WP Quick Install checks the archive contents for a plugin header or theme style.css header, then calls the matching native WordPress upgrader. Mixed plugin/theme batches are supported and individual results are displayed.

== Installation ==

1. Install and activate WP Quick Install.
2. Open Plugins → Quick Install or Appearance → Quick Install.
3. Select several ZIP archives or drag and drop them together.
4. Click Install selected files and review the per-archive results.

== Frequently Asked Questions ==

= Can I upload themes from Plugins → Quick Install? =
Yes. The installer detects the ZIP contents. The same applies to plugin ZIP files uploaded from Appearance → Quick Install.

= Can I install plugins and themes together? =
Yes. Each archive is independently detected and handled by the matching WordPress upgrader.

= What permissions are needed? =
The account must have the capability required by each detected archive type: upload_plugins for plugins and install_themes for themes.

== Changelog ==

= 1.6.3 =
* Align ZIP validation with WP-Store package security rules.
* Preserve WP-Store ownership and update metadata for matching local ZIP replacements.

= 1.6.2 =
* Preserve WP-Store source ownership and update metadata when replacing an already mapped plugin or theme with a local ZIP.
* Validate local ZIP packages with WP-Store's ZIP security checks when WP-Store is active.
* Keep local ZIP installations unmanaged when no matching WP-Store ownership mapping exists.

= 1.6.1 =
* Fixed updates of already-installed plugins and themes from local ZIP files.
* Kept batch installations inside the WP Quick Install dashboard instead of showing the native upload confirmation screen.

= 1.5.2 =
* Hardened archive inspection against unsafe paths, excessive entry counts and oversized inspected files.
* Fixed per-archive capability checks for mixed batches.
* Updated plugin metadata and documentation.

= 1.5.0 =
* Added multi-file selection and multi-archive drag and drop.
* Added automatic plugin/theme detection and mixed batch installation.
* Added per-archive result reporting.
