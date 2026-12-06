# WP Quick Install

A lightweight WordPress admin plugin that adds a dedicated **Plugins → Quick Install** dashboard for installing plugin ZIP archives.

## Features

- **Dedicated admin page:** Open Quick Install directly from the WordPress Plugins menu.
- **Large upload area:** A prominent dropzone designed for drag-and-drop installation.
- **File picker:** Click the dropzone to select a ZIP from your computer.
- **Selected file feedback:** Displays the chosen filename and validates the ZIP extension before enabling installation.
- **Native WordPress installation:** Submits through WordPress' built-in plugin upload endpoint, nonce, capability checks and Plugin_Upgrader. It does not implement a separate installer or bypass WordPress permissions.
- **Capability restricted:** The page and its assets are available only to users with the `upload_plugins` capability.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- A user account with the `upload_plugins` capability

The project workflow checks PHP syntax on PHP 7.4, 8.2 and 8.3, and activation/package installation on WordPress 6.2 and 7.1.5.

## Installation

1. Download `wp-quick-install.zip` from the [latest GitHub Release](https://github.com/mariuszjarota/wp-quick-install/releases/latest).
2. In WordPress, open **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP and activate **WP Quick Install**.
4. Open **Plugins → Quick Install**.
5. Drop a plugin ZIP into the large upload area or click it to choose a file.
6. Click **Install plugin** and continue through WordPress' native installation flow.

## Updates

WP Quick Install is distributed through GitHub Releases. It does not include its own automatic update checker and does not require WP Updater. Users can download a newer release and upload it through WordPress when they want to update this plugin.

## How it works

The dedicated admin page renders a file upload form that submits to WordPress' native `update.php?action=upload-plugin` endpoint. The JavaScript only improves file selection, drag-and-drop feedback and basic extension validation. WordPress remains responsible for authorization, nonce verification, archive handling and plugin installation.

The browser-side `.zip` extension check is a convenience, not a security boundary.

## Development

The repository includes a GitHub Actions workflow at `.github/workflows/release.yml`. It runs PHP syntax checks, starts clean WordPress environments, checks plugin activation, builds the installable ZIP, installs that exact ZIP on clean WordPress versions, and publishes a GitHub Release after all checks pass.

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

GPL-2.0-or-later.
