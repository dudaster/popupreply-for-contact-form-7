=== PopupReply for Contact Form 7 and Elementor Forms ===
Contributors: dudaster
Tags: contact form 7, elementor form, cf7 popup, form popup, success message popup
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show Contact Form 7 and Elementor Pro form response messages in a clean, accessible popup modal.

== Description ==

PopupReply turns standard Contact Form 7 and Elementor Pro form response messages into elegant, accessible modal popups that visitors cannot miss.

By default, both Contact Form 7 and the Elementor Pro Form widget print their response message inside the form, where it is easy to miss, often appears below the fold, and is styled inconsistently by the theme. PopupReply replaces that experience with a clear, modern popup — without writing a single line of code.

**Tested with WordPress 7**

PopupReply has been tested with WordPress 7.1, Contact Form 7 6.2 and Elementor Pro 4.1. It uses no deprecated APIs and is ready for the current WordPress core.

**What it does**

* Displays Contact Form 7 success, validation, error and spam messages in a popup modal.
* Displays Elementor Pro Form widget success and error messages in the same popup.
* Uses the actual message returned by the form plugin — nothing is hardcoded, so it respects whatever you configured in Contact Form 7's *Messages* tab or Elementor's *Custom Messages*.
* Works with the modern Contact Form 7 events: `wpcf7mailsent`, `wpcf7invalid`, `wpcf7mailfailed` and `wpcf7spam`.
* Reuses a single modal for every response type and every form, so there is no markup bloat on the page.
* De-duplicates rapid repeat events, so a single submission never opens the popup twice.

**Elementor Pro forms**

PopupReply also works with the Form widget from Elementor Pro, including forms placed inside Elementor popups. It uses the global settings (style, size, close behaviour and which responses open a popup) and can be switched on or off under **Settings → PopupReply**.

If a form already uses Elementor's own *Popup* or *Redirect* action after submit, PopupReply leaves the success response to that action and only shows its popup for errors.

**No more Colorbox**

Since version 2.0 the plugin no longer uses Colorbox and no longer depends on the Lightbox Plus Colorbox plugin. The modal is built with plain, dependency-free JavaScript — no jQuery, no external libraries and no CDN assets. Everything is served from your own site.

**Accessible by design**

The popup is a proper dialog: `role="dialog"`, `aria-modal`, labelled and described for screen readers, with a focus trap, focus restored to the previously focused element on close, ESC support and an accessible close button. If you turn off every other way to close it, an OK button is shown automatically so the dialog can never trap the user.

**Global settings**

A global settings page under **Settings → PopupReply** lets you control:

* Enable or disable PopupReply site-wide.
* Enable or disable popups for Elementor Pro forms.
* Which responses open a popup — all responses, success only, or errors only.
* Whether the original inline response also stays visible under the form.
* Close behaviour — close button, ESC key, click on the overlay, and optional auto-close with a configurable delay in seconds.
* Popup size — small, medium or large.
* Popup style — Clean, Rounded, Minimal or System.
* Disable the plugin CSS entirely, so you can style the modal yourself.
* Debug mode, which logs popup activity to the browser console.

**Per-form settings (Contact Form 7)**

A **PopupReply** panel inside every Contact Form 7 form editor lets each form override the global behaviour:

* Use global settings, disable PopupReply for that form, enable it only for success messages, or enable it for all responses.
* Custom popup titles for success, error, validation and spam responses.
* A custom success message that replaces the Contact Form 7 message inside the popup.
* A custom CSS class added to the popup for that form only.

**Lightweight and self-contained**

No jQuery, no Colorbox, no external libraries, no CDN requests and no tracking. The plugin stays safely inactive if neither Contact Form 7 nor Elementor Pro is installed and never causes PHP errors.

== Installation ==

1. Install and activate Contact Form 7, Elementor Pro, or both.
2. Install and activate PopupReply for Contact Form 7 and Elementor Forms.
3. Go to **Settings → PopupReply** to configure the global behaviour.
4. Optionally open any Contact Form 7 form and use the **PopupReply** tab for per-form overrides.

== Frequently Asked Questions ==

= Which Elementor forms are supported? =

The Form widget from Elementor Pro. The new Atomic Form from the Elementor 4 editor is still in development at Elementor and is not supported yet.

= My Elementor form already opens an Elementor popup or redirects after submit. Will I get two popups? =

No. When a form uses Elementor's *Popup* or *Redirect* action after submit, PopupReply skips its success popup for that form and only shows errors.

= I updated from 2.0 and Elementor forms do not show a popup. Why? =

On sites updated from an earlier version, Elementor form popups start switched off so nothing changes without your say. Enable **Elementor Pro forms** under **Settings → PopupReply**.

= Does this still need Colorbox or Lightbox Plus? =

No. Those dependencies have been removed completely. The plugin is now self-contained.

= Does it require jQuery? =

No. The modal is built with vanilla JavaScript.

= What happens if neither Contact Form 7 nor Elementor Pro is active? =

The plugin stays safely inactive on the frontend, shows an admin notice, and the settings page remains accessible. It never causes PHP errors.

= Can I disable the popup for a single form? =

For Contact Form 7, yes: open the form in the Contact Form 7 editor, go to the **PopupReply** tab and choose "Disable PopupReply for this form". Elementor forms follow the global settings.

= Can I use my own CSS? =

Yes. You can disable the plugin CSS entirely from the settings page, or add a custom CSS class per Contact Form 7 form.

== Screenshots ==

1. A success response shown in the PopupReply modal.
2. The global settings page under Settings → PopupReply.
3. The PopupReply panel inside the Contact Form 7 form editor.

== Changelog ==

= 2.1.0 =
* New: popups for Elementor Pro Form widget responses, including forms inside Elementor popups.
* New: "Elementor Pro forms" switch under Settings → PopupReply (off on sites updated from 2.0, on for new installs).
* Forms that use Elementor's Popup or Redirect action after submit keep their own success behaviour.
* Renamed to "PopupReply for Contact Form 7 and Elementor Forms".
* Focus now returns to the form's submit button when the popup closes, even if the form disabled it while sending.
* Multi-line error messages keep their line breaks in the popup.

= 2.0.0 =
* Complete rewrite and rebrand to "PopupReply for Contact Form 7".
* Removed the Colorbox and Lightbox Plus Colorbox dependencies.
* Removed the jQuery requirement; the modal is now dependency-free vanilla JavaScript.
* Added an accessible modal dialog with focus trap, ESC, overlay click and auto-close.
* Added support for success, validation, error and spam responses.
* Added a global settings page and per-form settings inside the Contact Form 7 editor.
* No external or CDN assets.
* Tested with WordPress 7.0 and refreshed plugin assets (banner, icon and screenshots).

= 1.0 =
* Initial release (Colorbox-based).

== Upgrade Notice ==

= 2.1.0 =
Adds popups for Elementor Pro forms. On updated sites this starts switched off: enable it under Settings → PopupReply.

= 2.0.0 =
Major rewrite. Colorbox is no longer required. Review Settings → PopupReply after updating.
