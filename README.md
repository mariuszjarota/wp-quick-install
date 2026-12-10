<div align="center">

<img src="assets/wp-quick-install-icon.svg" alt="WP Quick Install" width="190" />

# WP Quick Install

**Install multiple local WordPress plugin and theme ZIP files at once.** Drag and drop your own packages in the WordPress dashboard instead of uploading them one by one.

[![Build and tests](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/release.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/release.yml)
[![Plugin Check](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/plugin-check.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/plugin-check.yml)
[![ClamAV malware scan](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/malware-scan.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/malware-scan.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](LICENSE)

</div>

---

## Key Features

- Install multiple plugin and theme ZIP files in one batch, including replacing existing installations from local ZIP packages. When WP-Store is active, Quick Install uses its ZIP security validation and preserves existing GitHub source ownership and update metadata for matching installed resources.
- Drag and drop files or select them from your computer.
- Mix plugin and theme packages in the same upload.
- Detect package type and use the matching native WordPress upgrader.
- View individual success and failure results.
- Check administrator capabilities before installation.
- Validate archive paths and apply archive size and entry limits.

WP Quick Install works only with ZIP files selected and uploaded from your local device. It does not download packages from remote URLs or external servers.

## WP-Store Compatibility

The repository includes a `wp-store.json` manifest and `assets/icon.svg` so WP-Store can identify the plugin and display its icon in the catalog. Release ZIPs use the required `wp-quick-install/` root directory. When WP-Store already manages an installed plugin or theme, Quick Install preserves that exact source mapping and refreshes its version metadata when replacing it from a local ZIP. A local ZIP with no existing WP-Store mapping is not automatically assigned a GitHub origin.

## Installation

1. Download the plugin ZIP from [GitHub Releases](https://github.com/mariuszjarota/wp-quick-install/releases).
2. In your WordPress dashboard, go to **Plugins → Add New → Upload Plugin**.
3. Choose the downloaded ZIP, click **Install Now**, then activate **WP Quick Install**.

## Usage

1. Open **Plugins → Quick Install** or **Appearance → Quick Install** in the dashboard.
2. Drag and drop one or more local plugin or theme ZIP files, or select them from your device.
3. Start the batch installation and review the result for each package.

## Security & Requirements

- Installation uses WordPress's native `Plugin_Upgrader` and `Theme_Upgrader` APIs.
- The plugin checks the current user's capabilities before installing plugins or themes.
- Archive paths, entry counts and inspected file sizes are validated.
- GitHub Actions runs automated checks, including PHP/WordPress tests, WordPress Plugin Check and ClamAV malware scanning of repository files.
- **ClamAV scans the repository in CI; it does not scan uploaded ZIP files at runtime.** Only install packages from sources you trust.

| Requirement | Minimum version |
|---|---|
| WordPress | 7.1.5 |
| PHP | 7.4 |
| PHP extension | ZipArchive |

## License

Licensed under the **GNU General Public License v2.0 (GPL-2.0)**. See [LICENSE](LICENSE).
