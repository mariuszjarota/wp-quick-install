# WP Quick Install

A lightweight WordPress admin plugin for installing one or many plugin and theme ZIP archives from either Quick Install screen.

## Features
- Install plugin and theme ZIP files from either Quick Install screen.
- Select multiple ZIP archives or drag and drop them together.
- Detect archive type independently from its WordPress headers.
- Support mixed plugin/theme batches using native WordPress upgraders.
- Report an individual result for each archive.
- Check the current user's capability for the detected archive type.
- Reject unsafe archive paths, excessive ZIP entry counts and oversized inspected files.
- Polish interface strings are included.

## Requirements
- WordPress 7.1.5 or newer (tested up to 7.2)
- PHP 7.4 or newer
- PHP ZipArchive extension

## Installation
Install and activate WP Quick Install, then open **Plugins → Quick Install** or **Appearance → Quick Install**. Choose multiple ZIP files with the file picker or drag several ZIP files into the drop area, then select **Install selected files**.

## License
GPL-2.0-or-later. See [LICENSE](LICENSE).
