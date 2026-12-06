=== WP Quick Install ===
Contributors: mariuszjarota
Tags: plugin installer, theme installer, upload, zip, quick install
Requires at least: 6.2
Tested up to: 7.1.5
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A dedicated drag-and-drop dashboard for installing WordPress plugin and theme ZIP files.

== Description ==

WP Quick Install adds a separate **Quick Install** screen to both the Plugins and Appearance menus.

* **Plugins → Quick Install** installs plugin ZIP archives.
* **Appearance → Quick Install** installs theme ZIP archives.
* Large drag-and-drop area and a standard file picker.
* Displays the selected filename and validates the ZIP extension before submission.
* Uses WordPress' native plugin and theme upload endpoints and their built-in installers.
* Restricts each screen to the appropriate WordPress capability.
* Polish interface strings are provided automatically when the WordPress site language is Polish. All interface strings use the `wp-quick-install` text domain.

== Installation ==

1. Upload the plugin ZIP through Plugins → Add New → Upload Plugin.
2. Activate WP Quick Install.
3. Open Plugins → Quick Install to install a plugin, or Appearance → Quick Install to install a theme.
4. Drop a ZIP archive into the upload area or click it to choose a file.
5. Click the install button and continue through WordPress' native installation flow.

== Frequently Asked Questions ==

= Does this plugin install themes as well as plugins? =

Yes. Use Plugins → Quick Install for plugins and Appearance → Quick Install for themes.

= Does it use the native WordPress installer? =

Yes. Plugin archives are submitted to `update.php?action=upload-plugin` using the `pluginzip` field and `plugin-upload` nonce. Theme archives are submitted to `update.php?action=upload-theme` using the `themezip` field and `theme-upload` nonce. WordPress handles authorization, archive processing and installation.

= Is the ZIP extension check a security feature? =

No. It is a convenience for the user. WordPress performs the actual upload and archive validation.

== Changelog ==

= 1.2.0 =
* Added a dedicated theme installation screen under Appearance.
* Added Polish interface translations.
* Generalized drag-and-drop handling for plugin and theme ZIP uploads.

= 1.1.0 =
* Added a dedicated plugin installation screen under Plugins.
* Added drag-and-drop ZIP selection and a native WordPress upload flow.
