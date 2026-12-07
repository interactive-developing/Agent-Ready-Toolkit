# Agent Ready Toolkit

[![CI](https://github.com/interactive-developing/Agent-Ready-Toolkit/actions/workflows/ci.yml/badge.svg)](https://github.com/interactive-developing/Agent-Ready-Toolkit/actions/workflows/ci.yml)

A WordPress plugin that makes sites ready for AI agents. It fills the gaps that page builders and SEO plugins leave: robots.txt rules for AI bots, Agent Skills discovery, Markdown content negotiation, a richer Organization schema and a live self-check. Every section can be turned on and off on its own.

Developed by [Intdev.dk](https://intdev.dk/agent-ready/) (Interactive Developing ApS). Used on teoritid.dk and intdev.dk, which both score 100/100 in Elementor's Agent Ready scanner.

## Sections

| # | Section | What it does | Needs |
|---|---|---|---|
| 1 | robots.txt | Adds your own `Disallow` rules and copies them into named AI bot groups, which do not inherit from `User-agent: *` | Virtual robots.txt |
| 2 | Security | Application Passwords: unchanged, administrators only, or off | – |
| 3 | Agent Skills discovery | Serves `/.well-known/agent-skills/index.json` and `SKILL.md` with an automatic digest | – |
| 4 | WebMCP | Moves Elementor's WebMCP script first in `<head>` | Elementor Pro |
| 5 | Performance | Leaner `srcset` and optional removal of block editor global styles | – |
| 6 | Organization schema | Adds description, legal name, VAT ID, address, contact point and `sameAs` | Works with Yoast SEO, Rank Math or on its own |
| 7 | Markdown content negotiation | `Accept: text/markdown` → 303 to the page's `.md` version, plus `Vary: Accept` | Markdown pages, for example from Elementor Pro |
| 8 | Markdown for a product page | Serves `/<slug>.md` with published products (name, price, link) | WooCommerce |
| 9 | Cache exclusions | `DONOTCACHEPAGE` and no-cache headers for chosen paths | – |

Sections whose requirements are missing are hidden on the settings page. Their stored values are kept.

Settings: **Settings → Agent Ready Toolkit**.

### Organization schema without Yoast

| Active SEO plugin | What the plugin does |
|---|---|
| Yoast SEO | Extends Yoast's Organization node (`wpseo_schema_organization`) |
| Rank Math | Extends Rank Math's Organization node (`rank_math/json_ld`) |
| None, AIOSEO or SEOPress | Prints its own Organization JSON-LD on the front page (name, URL, site icon and your fields) |

With AIOSEO or SEOPress the site may end up with two Organization nodes. The self-check warns about it. Turn off the standalone output with `add_filter( 'artk_schema_standalone', '__return_false' );`.

## Self-check

The settings page has a **Self-check** box that tests robots.txt, llms.txt, Agent Skills (including the digest), Markdown negotiation and the Organization schema live on the site.

The checks run in your browser with `fetch()` as a visitor who is not logged in. The server makes no loopback requests, which can hit process limits (HTTP 508) on shared hosting.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- Optional: Elementor Pro, Yoast SEO, Rank Math, WooCommerce

## Installation

1. Download `agent-ready-toolkit-x.y.z.zip` from [Releases](https://github.com/interactive-developing/Agent-Ready-Toolkit/releases).
2. Go to **Plugins → Add New → Upload Plugin**, and upload the zip. Or upload the `agent-ready-toolkit` folder to `wp-content/plugins/` over FTP.
3. Activate the plugin, and go to **Settings → Agent Ready Toolkit**.
4. Turn on one section at a time, and run the self-check after each change.

> **Note:** Use the release zip. GitHub's "Download ZIP" and `git clone` name the folder `Agent-Ready-Toolkit`. Rename it to `agent-ready-toolkit` before you upload it, or WordPress sees it as a different plugin.

### Updating

Upload the new version over FTP: replace the `wp-content/plugins/agent-ready-toolkit/` folder.

> **Warning:** Do not delete the plugin under Plugins in WP admin to update it. Deleting runs `uninstall.php`, which removes all settings.

## Hooks

| Filter | Use |
|---|---|
| `artk_markdown_available` | Return `true` if another plugin serves `.md` versions of pages, to enable section 7 without Elementor Pro |
| `artk_markdown_url` | Change the `.md` URL for the current page, or return `''` to skip the redirect |
| `artk_organization_extra` | Change the Organization properties the plugin adds |
| `artk_schema_standalone` | Turn the plugin's own Organization JSON-LD on or off |
| `artk_products_markdown_limit` | Number of products on the Markdown product page (default 50) |

## Development

```bash
composer install
composer test   # PHPUnit
composer lint   # PHPCS with WordPress Coding Standards and PHPCompatibilityWP
composer fix    # PHPCBF
```

GitHub Actions runs `php -l` and PHPUnit on PHP 7.4 to 8.3, and PHPCS on every push and pull request.

### Releasing

1. Update `Version` and `ARTK_VERSION` in `agent-ready-toolkit.php`, `Stable tag` in `readme.txt` and `CHANGELOG.md`.
2. Push a tag: `git tag v1.0.0 && git push origin v1.0.0`.
3. The Release workflow builds `agent-ready-toolkit-1.0.0.zip` and attaches it to the GitHub release.

### Translations

English is the source language. A Danish translation is included in `languages/`. Update the template with `wp i18n make-pot . languages/agent-ready-toolkit.pot`, and compile `.po` files with `wp i18n make-mo languages`.

## Security

- The settings page needs `manage_options` and uses the Settings API (nonce and sanitizing).
- Agent Skills and Markdown are sent with `X-Content-Type-Options: nosniff`.
- The plugin opens no endpoints that write data.

Report security issues privately to the email address on [intdev.dk](https://intdev.dk/), not in public issues.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
