# WP Quick Install

A lightweight WordPress admin plugin that makes the native **Plugins → Add New → Upload Plugin** screen easier to use. Choose a ZIP file or drag it into the upload area, then install it with WordPress' built-in plugin installer.

## Features

- **Drag and drop:** Drop a plugin ZIP directly onto the upload area.
- **File picker:** Click the upload area to choose a ZIP from your computer.
- **ZIP validation:** The interface checks the selected file extension before enabling installation.
- **Native WordPress installation:** The plugin keeps WordPress' own upload form and installation process. It does not implement a separate installer or bypass WordPress permissions.
- **Lightweight:** CSS and JavaScript are loaded only on the Add Plugins admin screen, and only for users who can upload plugins.
- **Keyboard accessible:** The upload area can be focused and activated from the keyboard.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- A user account with the `upload_plugins` capability

The project is tested against WordPress 6.2 and 7.1.5, and PHP 7.4, 8.2 and 8.3 in its GitHub Actions workflow.

## Installation

### Install from a ZIP

1. Download `wp-quick-install.zip` from the [latest GitHub Release](https://github.com/mariuszjarota/wp-quick-install/releases/latest).
2. In WordPress, open **Plugins → Add New → Upload Plugin**.
3. Select the downloaded ZIP and install it.
4. Activate **WP Quick Install**.

### Use the uploader

1. Open **Plugins → Add New → Upload Plugin**.
2. Select a plugin ZIP using the file picker, or drag the ZIP onto the drop area.
3. Once a valid ZIP is selected, click **Install plugin**.
4. Continue through WordPress' normal installation flow.

## Compatibility with WP Updater

WP Quick Install is designed to coexist with [WP Updater](https://github.com/mariuszjarota/wp-updater).

The two plugins have separate responsibilities:

- **WP Quick Install** improves the manual ZIP upload interface on WordPress' native Add Plugins screen.
- **WP Updater** handles update discovery and delivery for managed plugins, including private GitHub Releases.

WP Quick Install does not modify plugin update transients, rewrite plugin headers, change plugin directory names, or intercept GitHub package downloads. It does not replace WP Updater and is not required for its automatic update mechanism.

For repositories managed by WP Updater, continue to follow the metadata and release-asset naming conventions documented by WP Updater.

## How it works

The plugin enhances the existing WordPress upload form on `plugin-install.php`:

- It adds a drop area around the existing file input.
- It accepts files with a `.zip` extension.
- It enables the existing submit control after a valid file is selected.
- It submits through WordPress' existing upload and plugin installation flow.

The extension check is a convenience for the admin interface, not a security boundary. WordPress remains responsible for validating and processing the uploaded archive.

## Development

The repository includes a GitHub Actions workflow at `.github/workflows/release.yml`. It:

1. Runs PHP syntax checks on the supported PHP versions.
2. Starts clean WordPress environments for the supported WordPress versions and checks that the plugin activates.
3. Builds the installable archive with the expected `wp-quick-install/` directory structure.
4. Installs and activates that exact ZIP in clean WordPress environments.
5. Publishes a GitHub Release with the `wp-quick-install.zip` asset after the checks pass.

To test locally, install the plugin in a WordPress development site and open **Plugins → Add New → Upload Plugin**. Test both selecting a ZIP and dragging one into the drop area.

## Project structure

```text
wp-quick-install/
├── assets/
│   ├── quick-install.css
│   └── quick-install.js
├── .github/
│   └── workflows/
│       └── release.yml
├── wp-quick-install.php
├── readme.txt
└── README.md
```

## License

GPL-2.0-or-later. See the plugin source header for details.
