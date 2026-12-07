=== Agent Ready Toolkit ===
Contributors: intdev
Tags: ai, agents, robots.txt, schema, markdown
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Makes WordPress sites ready for AI agents: robots.txt for AI bots, Agent Skills, Markdown negotiation, Organization schema and a self-check.

== Description ==

Agent Ready Toolkit fills the gaps that page builders and SEO plugins leave when AI agents visit a site. Every section can be turned on and off on its own.

* **robots.txt** – your own Disallow rules, also copied into named AI bot groups (they do not inherit from `User-agent: *`).
* **Security** – Application Passwords unchanged, for administrators only, or off.
* **Agent Skills discovery** – serves `/.well-known/agent-skills/index.json` and `SKILL.md` with an automatic digest.
* **WebMCP** – moves Elementor Pro's WebMCP script first in `<head>`.
* **Performance** – leaner `srcset` and optional removal of block editor global styles.
* **Organization schema** – description, legal name, VAT ID, address, contact point and sameAs. Extends Yoast SEO or Rank Math, or prints its own JSON-LD when neither is active.
* **Markdown content negotiation** – `Accept: text/markdown` is sent on to the page's `.md` version, with `Vary: Accept`.
* **Markdown for a WooCommerce product page** – `/<slug>.md` with published products.
* **Cache exclusions** – `DONOTCACHEPAGE` and no-cache headers for chosen paths.
* **Self-check** – tests robots.txt, llms.txt, Agent Skills, Markdown and the Organization schema live from the settings page.

Elementor Pro, Yoast SEO, Rank Math and WooCommerce are optional. Sections that need a missing plugin are hidden.

== Installation ==

1. Upload the plugin zip under Plugins → Add New → Upload Plugin, or upload the `agent-ready-toolkit` folder to `wp-content/plugins/`.
2. Activate the plugin.
3. Go to Settings → Agent Ready Toolkit, turn on one section at a time, and run the self-check.

== Frequently Asked Questions ==

= Does it need Elementor Pro? =

No. WebMCP (section 4) needs Elementor Pro, and Markdown content negotiation (section 7) needs Markdown versions of pages, for example from Elementor Pro. Everything else works without it.

= Does it need Yoast SEO? =

No. With Yoast SEO or Rank Math the Organization schema is extended. Without them the plugin prints its own Organization JSON-LD on the front page.

= My robots.txt does not change =

There is probably a physical robots.txt file in the web root. The settings page warns about it. Delete it, so WordPress serves the virtual one.

= How do I update without losing settings? =

Replace the plugin folder over FTP. Deleting the plugin in WP admin runs the uninstall routine, which removes the settings.

== Changelog ==

= 1.0.0 =
* First public release.
