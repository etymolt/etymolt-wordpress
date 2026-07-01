=== Etymolt Brand Check ===
Contributors: etymolt
Tags: trademark, brand, naming, clearance, verdict
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Brand name verification with cryptographically signed verdicts. Server-side API calls, XSS-safe rendering, no third-party JavaScript.

== Description ==

Etymolt Brand Check turns a name into a clearance signal on your WordPress site. It calls the Etymolt API server-side and renders a color-coded verdict card (PROCEED / PROCEED_STRATEGIC / ABANDON) with a score, top findings, and a signed footer that can be verified at https://www.etymolt.com/verify.

**What it does**

* Adds a shortcode: `[etymolt_check name="Acme" goods="tea and coffee" classes="30,35"]`
* Adds a Gutenberg block ("Etymolt Brand Check") with name, goods, and Nice-class inputs in the sidebar
* Adds an admin tool at Tools -> Etymolt Brand Check so site admins can test names privately
* Stores your API key in `wp_options` and uses it server-side only — the key never reaches the browser

**Honest positioning**

Etymolt scores against a held-out set of 177,880 real USPTO TTAB opposition outcomes. Measured AUC is 0.6315 — better than the class-only baseline of 0.5, and useful as a first-pass triage signal, but well short of a substitute for a trademark attorney. The verdict card carries this disclaimer verbatim on every render:

> Clearance signal, not legal advice. Consult a trademark attorney before adopting a name in commerce.

**Pricing**

$0.25 per verdict against the Etymolt API. Free tier available at https://www.etymolt.com/pricing.

**Verify a verdict**

Every verdict is signed with an Ed25519 key. Paste the verdict ID into https://www.etymolt.com/verify to independently confirm the signature.

== Installation ==

1. Upload the plugin ZIP via Plugins -> Add New -> Upload Plugin, or extract into `/wp-content/plugins/etymolt-brand-check/`.
2. Activate the plugin through the Plugins screen in WordPress.
3. Go to Settings -> Etymolt Brand Check and paste your API key from https://www.etymolt.com/dashboard.
4. Add the shortcode `[etymolt_check name="Your Name"]` to any post or page, or insert the Etymolt Brand Check block.

== Frequently Asked Questions ==

= Does my API key ever reach the browser? =

No. All requests to the Etymolt API run in PHP via `wp_remote_post`. The block editor uses WordPress's ServerSideRender component so the preview also calls PHP, not the browser.

= What are the shortcode attributes? =

* `name` (required) — the name to clear.
* `goods` (optional) — the goods or services description.
* `classes` (optional) — a comma-separated list of Nice classes, e.g. `9,42`.

= Is the verdict trustworthy? =

Etymolt returns a first-pass clearance signal. On 177,880 held-out USPTO TTAB opposition outcomes we measure AUC 0.6315. Use it to narrow a shortlist, not to make the final adoption decision — that is what trademark counsel is for.

= Where do I get an API key? =

https://www.etymolt.com/dashboard

= How do I verify a signed verdict independently? =

Every verdict card links to https://www.etymolt.com/verify and includes the `signature_key_id` used to sign it. The public key is published at `https://www.etymolt.com/.well-known/verdict-public-key.pem`.

== Screenshots ==

1. PROCEED verdict card (green)
2. PROCEED_STRATEGIC verdict card (amber)
3. ABANDON verdict card (red)
4. Settings page — API key entry
5. Tools -> Etymolt Brand Check — private testing form
6. Gutenberg block sidebar controls

== Changelog ==

= 0.1.0 =
* Initial public release.
* Shortcode `[etymolt_check]` with `name`, `goods`, `classes` attributes.
* Gutenberg block "Etymolt Brand Check" with ServerSideRender preview.
* Admin tool page at Tools -> Etymolt Brand Check.
* Settings page under Settings -> Etymolt Brand Check.
* Server-side API client with 3-retry + 10s timeout.
* Uninstall hook cleans up options and transients (single site + multisite).

== Upgrade Notice ==

= 0.1.0 =
Initial release.
