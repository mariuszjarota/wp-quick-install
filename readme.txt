=== WP Quick Install ===
Contributors: mariuszjarota
Tags: installer, upload, plugins, zip, drag-and-drop
Requires at least: 6.2
Tested up to: 7.1.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later

A simpler ZIP uploader on Plugins > Add New. Select a ZIP or drag it into the drop area, then install it using WordPress' native plugin upgrader.

== Description ==

WP Quick Install streamlines the existing WordPress plugin upload workflow.

* Replaces the small upload control with a clear drag-and-drop area.
* Supports choosing a ZIP file or dropping one from your desktop.
* Enables the install button only after a ZIP file is selected.
* Uses WordPress' native upload endpoint, nonce, capability checks and Plugin_Upgrader.
* Supports installing new plugins and uploading an updated ZIP for an existing plugin.

== Compatibility ==

Designed to coexist with WP Updater. It does not register update transient filters, alter plugin headers, change plugin slugs, or intercept private package downloads. WP Updater remains responsible for discovering and installing private GitHub Releases. This plugin only improves the manual ZIP upload interface on the native Add Plugins screen.

For managed private plugins, keep the repository slug equal to the plugin directory and the Author header exactly "Mariusz Jarota", as required by WP Updater.

== Installation ==

1. Upload the wp-quick-install.zip file through Plugins > Add New > Upload Plugin.
2. Activate WP Quick Install.
3. Open Plugins > Add New.
4. Choose a ZIP file or drag it into the upload area and click Install plugin.

== Changelog ==

= 1.0.0 =
* Initial release.
