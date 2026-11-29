# TLDers Domain Name Generator

AI-powered domain name suggestions for WordPress, with live availability checks.

Visitors describe their project and pick a style and extensions. They get name ideas with a one-line reason each, see which domains are available, and can click through to register them with your affiliate link.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.3.0 or newer**.
**Requirements:** WordPress 6.5+, PHP 8.0+.

## How it works
- **AI suggestions (optional):** uses Claude through the Anthropic Messages API. Add an API key and pick the model in **TLDers → Name Generator**: Claude Opus 5.5 (the default), Sonnet 5.5 or Haiku 5.5.
  - Responses are constrained to a JSON schema, and every name is validated again (lowercase, 3–20 characters, no TLD).
  - If a request is declined by a safety check, the API retries automatically on a fallback model (Opus and Sonnet).
  - The plugin calls the API with WordPress's own HTTP functions rather than the PHP SDK. That keeps it free of Composer dependencies, which clash between plugins, and it respects the site's proxy settings.
- **Local generator:** keyword combinations, call-to-action prefixes, brandable suffixes, overlap blends and shortened spellings. It is used when no API key is set, to top up AI results, and as a fallback when the AI is unavailable or a limit is reached.
- **Availability:** RDAP lookups against each registry, in parallel, using the IANA bootstrap file. A "not found" answer means available. Answers are cached for an hour. The first 24 domains are checked straight away; visitors check the rest with a click.

## Cost and abuse controls
- AI searches per visitor per hour (default 5) and per day for the whole site (default 200). After a limit is reached, visitors get local suggestions with a short notice.
- Identical searches are cached for a week, so they don't cost anything.
- Visitors can only check the TLDs you allow.
- General rate limit per visitor per minute.

## API key
Preferably, define the key in `wp-config.php`:

```php
define( 'TLDERS_ANTHROPIC_API_KEY', 'sk-ant-...' );
```

Otherwise, paste it in the settings. The key is never shown again in the page source; leave the field blank to keep the saved key, or enter `-` to remove it.

**Privacy:** with AI enabled, visitor descriptions are sent to Anthropic. The plugin adds a suggested paragraph to **Settings → Privacy**.

## Shortcode
| Example | Shows |
|---|---|
| `[tlders_name_generator]` | The generator with all allowed TLDs offered |
| `[tlders_name_generator tlds="com,io,ai"]` | Offer only these TLDs (they must be in the allowed list) |
| `[tlders_name_generator placeholder="What does your startup do?" button="Find names"]` | Custom texts |

## Register button
Set **Register link** to your registrar's search URL with `{domain}` in it, for example `https://www.namecheap.com/domains/registration/results/?domain={domain}&affid=YOURID`. Available domains then get a Register button marked `rel="sponsored"`.

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Registrar comparison:** several registrars per TLD.
- **Visitor shortlist** with share links.
- **"Email me these names"** lead capture, with opt-in and CSV export.
- **Popular searches report.**

**Hooks** (version 0.2.0):
- `tlders_namegen_domain` filters each domain result. A `registrars` list of `{label, url}` is shown as several links.
- `tlders_namegen_searched` runs after each search.
- The tool fires a `tlders:names` DOM event with the results.

## Your data
Deleting the plugin keeps settings unless **Delete a TLDers plugin's data when the plugin is deleted** is ticked on the TLDers dashboard. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-domain-name-generator/` (the folder must be named `tlders-domain-name-generator`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
