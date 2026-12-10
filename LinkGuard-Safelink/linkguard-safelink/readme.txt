=== LinkGuard Safelink ===
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
License: GPLv2 or later

Protect links behind a timed, multi-step page with optional Cloudflare Turnstile and click tracking.

== Description ==
* Create protected links in LinkGuard > Links, or with the [linkguard] shortcode.
* Optional automatic conversion of external links in post content.
* Configurable timer (3-120s) and up to 5 steps. Timing is enforced on the server with signed tokens.
* The destination URL is never printed in the page HTML; it is only returned after the final step.
* Optional Cloudflare Turnstile human check.
* Click tracking per link.

== Usage ==
[linkguard url="https://example.com/file.zip" text="Download"]
[linkguard id="abc123"]

== Shortener flow ==
1. Visitor hits your shortener (Linkly). It logs the visit and redirects to: https://yoursite.com/?protected_url=DEST&sig=SIGNATURE
2. LinkGuard verifies the signature, creates (or reuses) a protected link and redirects to /go/slug/.
3. Visitor passes N timer pages (Turnstile, ad link on Continue), then lands on the destination.
See LinkGuard > Settings for the exact PHP snippet and a signed-link tester.

== Changelog ==
= 1.5.0 =
* Full-screen ad gate, "Action Required" box, green timer banner and sticky step bar.
* Ad link / ad code rotation, viewable-time timer, editable screen texts.

= 1.4.0 =
* Real blog posts: /go/ now redirects to a random post's normal URL and the timers are injected into that page.
* Top timer, then Continue, then a bottom panel with a click-to-start timer.
* Four ad slots (above/below each timer) and an unskippable banner gate on chosen steps.
* New countdown ring, step dots, buttons and messages.

= 1.3.0 =
* Shortener return flow: ?lg_code=abc (signed) -> all steps -> redirect to your Return URL with signed ?data= proof (one-time, expiring).
* Companion Linkly files provided separately (final page with Start timer, stats).

= 1.2.0 =
* Blog mode: every step shows a random published post with a top timer, "Click to continue", a scroll prompt and a bottom timer.
* Server enforces both phases with signed tokens; posts are not repeated within one visit.

= 1.1.0 =
* Signed intake endpoint for shortener redirects.
* Separate page per step, Turnstile on every step, ad link/script/banner support.
= 1.0.0 =
* Initial release.
