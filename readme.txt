=== WP Quick Install ===
Contributors: mariuszjarota
Tags: installer, upload, plugins, zip, drag-and-drop
Requires at least: 6.2
Tested up to: 7.1.5
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later

A dedicated Quick Install dashboard for installing plugin ZIP files. Drop a ZIP onto the large upload area or click it to choose a file, then install through WordPress' native plugin installer.

== Description ==

WP Quick Install adds a separate **Plugins > Quick Install** page to the WordPress administration area.

* Provides a large drag-and-drop upload area.
* Opens the system file picker when the upload area is clicked.
* Displays the selected ZIP filename and validates its extension before enabling installation.
* Uses WordPress' native upload endpoint, nonce, capability checks and Plugin_Upgrader.
* Does not implement a separate installer or bypass WordPress permissions.

== Compatibility ==

WP Quick Install is a standalone manual ZIP installer. It does not require WP Updater and does not provide automatic update discovery. It does not modify plugin update transients, plugin headers or package downloads.

== Installation ==

1. Upload the wp-quick-install.zip file through Plugins > Add New > Upload Plugin.
2. Activate WP Quick Install.
3. Open Plugins > Quick Install.
4. Drop a plugin ZIP onto the upload area or click it to browse.
5. Click Install plugin and continue through WordPress' native installation flow.

== Changelog ==

= 1.1.0 =
* Added a dedicated Quick Install dashboard under the Plugins menu.
* Added a large ZIP drag-and-drop and file-picker interface.
* Continued using WordPress' native plugin installation flow.
