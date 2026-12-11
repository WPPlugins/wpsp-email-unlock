=== WPSP Email Unlock ===
Contributors: wpsmallplugins
Tags: content locker, email, subscribe, lead generation, content upgrade
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lock part of a post or page until a visitor enters their email address. A simple, lightweight content upgrade for growing your list.

== Description ==

**WPSP Email Unlock** hides part of a post or page behind a short email form. When a visitor enters their email address, the hidden content appears — and you keep the address. It's the classic "content upgrade": a checklist, a template, the rest of an article, a download link.

= Features =
* **Block or shortcode** — wrap any blocks in the WPSP Email Unlock block, or use `[wpsp_email_unlock]…[/wpsp_email_unlock]`
* **Hidden until opt-in** — the locked content is not in the page's HTML. It is delivered only after the visitor submits their email
* **Remembers visitors** — a returning visitor sees the content straight away; a token in the browser's local storage is used instead of a cookie
* **Opt-ins list** in the admin area — see who unlocked what, and when
* **Consent checkbox** built in (editable text, can include a link to your privacy policy)
* **Works with page caching** — the form and the content are loaded separately from the cached page
* Customizable heading, message, button label and accent color
* Full WordPress Privacy API support: policy content, data export, and data erasure
* No third-party services, no tracking, nothing sent off your site

= Upgrade to Pro =
**WPSP Email Unlock Pro** adds email-verified unlocking (the visitor must click a link sent to their inbox), Mailchimp sync, an analytics dashboard with CSV export, and a teaser preview with several locker styles.

== Installation ==

1. Upload the `wpsp-email-unlock` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Edit a post or page and add the **WPSP Email Unlock** block around the content you want to lock (or use the `[wpsp_email_unlock]…[/wpsp_email_unlock]` shortcode)
4. Go to **WPSP Email Unlock → Settings** to customize the form

== Frequently Asked Questions ==

= Can visitors see the locked content by viewing the page source? =
No. The locked content is not included in the page. It is fetched from your server only after the visitor submits an email address.

= Does the plugin check that the email address is real? =
The free version checks the format only, so someone can type any address. WPSP Email Unlock Pro sends a verification link and only unlocks once it's clicked.

= Is this a paywall or membership plugin? =
No. WPSP Email Unlock trades content for an email address. It does not take payments or manage member accounts.

= Will search engines see the locked content? =
No — like any gated content, it isn't visible to search engines or to visitors who haven't unlocked it. Content you want indexed should stay outside the locker.

= Does it work with page caching? =
Yes. The cached page contains only the form; the content is requested separately after a visitor unlocks. Very old cached pages may need a refresh before the form works.

= Is this plugin Multisite compatible? =
No, WPSP Email Unlock is designed for single-site use only.

= Where can I get support? =
Ask on the [WordPress.org support forum](https://wordpress.org/support/plugin/wpsp-email-unlock/) — the Support tab in the plugin's own settings links there too. WPSP Email Unlock Pro customers get priority support instead of the forum queue.

== Screenshots ==

1. The email form shown in place of locked content
2. The block in the editor, wrapping the content to lock
3. Settings page — customize the form
4. Opt-ins page — every email collected, and the content it unlocked

== Changelog ==

= 1.4.3 =
* Initial release on WordPress.org.
