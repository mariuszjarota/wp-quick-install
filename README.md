# WP Quick Install

A lightweight WordPress admin plugin that adds dedicated **Quick Install** dashboards for installing plugin and theme ZIP archives.

## Features

- **Plugins → Quick Install:** install plugin ZIP files.
- **Appearance → Quick Install:** install theme ZIP files.
- **Large upload area:** drag and drop an archive or click to open the file picker.
- **Selected file feedback:** displays the chosen filename and checks the ZIP extension before enabling installation.
- **Native WordPress installers:** plugin uploads use update.php?action=upload-plugin; theme uploads use update.php?action=upload-theme.
- **Localized interface:** all UI strings use the wp-quick-install text domain. Polish translations are included in the plugin, so both menu entries and screens display **Szybka instalacja** when WordPress is set to Polish.
- **Capability restricted:** plugin installation requires upload_plugins; theme installation requires install_themes.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer

The project workflow checks PHP syntax on PHP 7.4, 8.2 and 8.3, and activation/package installation on WordPress 6.2 and 7.1.5.

## Installation

1. Download wp-quick-install.zip from the latest GitHub Release.
2. In WordPress, open **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP and activate **WP Quick Install**.
4. Open **Plugins → Quick Install** to install plugins, or **Appearance → Quick Install** to install themes.
5. Drop a ZIP archive into the upload area or click it to choose a file.
6. Click the install button and continue through WordPress' native installation flow.

## Localization

The plugin loads translations from its languages directory and includes a Polish string mapping for pl_PL and other Polish locales. The text domain is wp-quick-install.

## Updates

WP Quick Install is distributed through GitHub Releases. It does not include its own automatic update checker and does not require WP Updater.

## How it works

The plugin provides two separate admin screens:
- Plugin uploads submit to WordPress' native update.php?action=upload-plugin endpoint with the pluginzip field and plugin-upload nonce.
- Theme uploads submit to WordPress' native update.php?action=upload-theme endpoint with the themezip field and theme-upload nonce.

The JavaScript only improves file selection, drag-and-drop feedback and basic extension validation. WordPress remains responsible for authorization, nonce verification, archive handling and installation. The browser-side ZIP extension check is not a security boundary.

## Development

The repository includes a GitHub Actions workflow at .github/workflows/release.yml. It runs PHP syntax checks, starts clean WordPress environments, checks plugin activation, builds the installable ZIP, installs that exact ZIP on clean WordPress versions, and publishes a GitHub Release after all checks pass.

## License

GPL-2.0-or-later.
