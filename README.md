# WP Quick Install

A lightweight WordPress admin plugin for installing one or many plugin and theme ZIP archives from either Quick Install screen.

## Features

- **Plugins → Quick Install** and **Appearance → Quick Install** both accept plugins and themes.
- Select several ZIP archives at once or drag and drop multiple archives into the upload area.
- Automatically detects each archive independently using its plugin header or theme `style.css` header.
- Mixed batches are supported: plugins use `Plugin_Upgrader`, themes use `Theme_Upgrader`.
- Each archive reports its own result; an invalid archive does not prevent other valid archives from being processed.
- Uses WordPress capabilities and nonce verification; users must have permission for the detected archive type.
- Polish interface strings are included.

## Requirements

- WordPress 7.1.5 or newer (tested up to 7.2)
- PHP 7.4 or newer
- PHP ZipArchive extension

## Installation

Install and activate WP Quick Install, then open **Plugins → Quick Install** or **Appearance → Quick Install**. Choose multiple ZIP files with the file picker or drag several ZIP files into the drop area, then select **Install selected files**.

## How detection works

The installer inspects the ZIP contents. A plugin archive must contain a plugin PHP file with a WordPress plugin header. A theme archive must contain a top-level theme directory with a `style.css` file containing a `Theme Name` header. The screen where files are uploaded does not determine the installation type.

Each recognized archive is sent to the corresponding native WordPress upgrader. The type is never inferred solely from its filename or from the menu where the user started.

## License

GPL-2.0-or-later.
