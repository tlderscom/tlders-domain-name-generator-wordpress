=== TLDers Domain Name Generator ===
Contributors: tlders
Tags: domain name generator, business name, ai, domain availability, affiliate
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered domain name ideas for your visitors, with live availability checks and a Register button that uses your affiliate link.

== Description ==

* **AI suggestions (optional):** uses the AI provider connected in WordPress (Settings > Connectors, WordPress 7.0+). Every name is checked again (lowercase, 3–20 characters).
* **Local generator:** keyword combinations, prefixes, brandable suffixes and blends. It works without an AI provider and fills in when the AI is unavailable or a limit is reached.
* **Availability:** checked live through each registry's RDAP server, in parallel, with caching.
* **Cost and abuse limits:** AI searches per visitor and per day, a one-week cache for identical searches, and allowed TLDs only.
* **Shortcode** `[tlders_name_generator]` and a block in TLDers Blocks.

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* several registrars per TLD, so visitors compare where to register
* a visitor shortlist with share links
* "Email me these names" with an optional newsletter opt-in, plus a lead list with CSV export
* a popular searches report

= Your data =

Deleting the plugin keeps its settings unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first.

= External services =

On WordPress 7.0 or later with an AI provider connected (Settings > Connectors), the visitor's project description is sent to that provider through the WordPress AI Client to generate names. The plugin has no AI service of its own and stores no API key; see your provider's terms and privacy policy. The plugin adds a suggested paragraph to your privacy policy. To check availability, candidate domain names (never visitor data) are sent to the IANA RDAP bootstrap service (https://data.iana.org) and to the registries' RDAP servers.

== Changelog ==

= 0.2.3 =
* AI suggestions now use the AI provider connected in WordPress (7.0+). The plugin no longer takes an Anthropic API key.
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.2 =
* Fix: unregistered .com and .net domains could show as unknown instead of available.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check.

= 0.2.0 =
* Free vs Pro: Pro feature declarations and hooks for TLDers Pro.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
