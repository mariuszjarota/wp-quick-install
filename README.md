<div align="center">

<img src="assets/wp-quick-install-icon.svg" alt="WP Quick Install" width="190" />

# WP Quick Install

**Install WordPress plugins and themes in batches — directly from your dashboard.**

[![Build and tests](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/release.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/release.yml)
[![Plugin Check](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/plugin-check.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/plugin-check.yml)
[![ClamAV malware scan](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/malware-scan.yml/badge.svg)](https://github.com/mariuszjarota/wp-quick-install/actions/workflows/malware-scan.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](LICENSE)

</div>

---

## Overview

WP Quick Install adds a dedicated upload screen to WordPress administration. Select one or several plugin or theme ZIP archives, drop them into the uploader, and let WordPress handle installation using its native upgrader APIs.

## Features

- **Batch installation** — install multiple ZIP archives in one operation.
- **Drag and drop** — drop archives into the upload area or choose them from your computer.
- **Automatic archive detection** — identifies plugin and theme packages independently.
- **Mixed batches** — install plugins and themes together; each archive is handled by the matching WordPress upgrader.
- **Per-file results** — see which packages installed successfully and which failed.
- **Permission checks** — verifies the current user's capability for each detected package type.
- **Archive safeguards** — rejects unsafe paths, excessive ZIP entry counts and oversized inspected files.
- **Native WordPress APIs** — uses WordPress upgrader classes rather than a custom installation mechanism.
- **Polish translations** — includes Polish interface translations.

## Security

The repository is checked by **ClamAV** on pushes and pull requests. The scan checks repository files for known malware signatures.

> The ClamAV workflow is a repository/CI malware scan. It does **not** scan ZIP files selected by an administrator at runtime, and it cannot guarantee detection of every threat. Always obtain plugin and theme packages from sources you trust.

Other automated checks include PHP syntax validation, WordPress activation and packaging tests, and the official WordPress Plugin Check action.

## Requirements

| Requirement | Version |
|---|---|
| WordPress | 7.1.5 or newer |
| PHP | 7.4 or newer |
| PHP extension | ZipArchive |

## Installation

1. Download the latest ZIP from [GitHub Releases](https://github.com/mariuszjarota/wp-quick-install/releases).
2. In WordPress, open **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP and activate **WP Quick Install**.
4. Open **Plugins → Quick Install** or **Appearance → Quick Install**.
5. Select or drop one or more ZIP archives and start installation.

## Development checks

GitHub Actions runs these workflows on pushes and pull requests:

- **Build and tests** — PHP syntax checks, WordPress activation tests and release ZIP validation.
- **Plugin Check** — the official WordPress Plugin Check action.
- **ClamAV malware scan** — signature-based malware scan of repository files.

You can also start each workflow manually from the repository's **Actions** tab.

## License

WP Quick Install is free and open-source software licensed under **GNU General Public License v2.0 or later**. See the complete [LICENSE](LICENSE) file.
