=== Afojet AuthTick ===
Contributors: afojet
Tags: otp login, passwordless login, whatsapp otp, woocommerce login, user verification
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

OTP login & user verification for WooCommerce: passwordless login and verified signups with one-time codes on WhatsApp or email.

== Description ==

**AuthTick** lets customers log in and create accounts with a one-time code instead of a password. Codes are sent on **WhatsApp** (with the Meta WhatsApp Cloud API or the Afojet WhatsApp API) or by **email**. Every new account has a verified number or email, so fake signups and bots stay out.

= How it works =

1. The customer enters their WhatsApp number or email on My Account.
2. AuthTick sends a 6-digit code through the channel you chose.
3. The customer types or pastes the code and is logged in, or their new account is created.

= Features =

* **Passwordless login** on the WooCommerce My Account page: enter a number or email, get a code, you're in.
* **Verified registration**: the account is created only after the code is checked. Uses WooCommerce's own account creation, emails and hooks.
* **Two WhatsApp providers**:
  * **Meta WhatsApp Cloud API** — your own Meta app, number and authentication template.
  * **Afojet WhatsApp API** — connect your number at afojet.com in a few clicks and paste an API key. No Meta developer app needed.
* **Email codes** — send codes by email only, or let customers choose WhatsApp or email on the login form.
* **Optional Password tab** for existing customers and staff. Administrators keep password login by default.
* **Shortcode** `[afojet_whatsapp_login]` for any page, popup or page builder (`show="login|register|both"`, `layout="split|compact"`).
* **Modern login card**: brand panel with a WhatsApp chat preview, sliding tabs, 6-box code entry with paste and autofill, resend countdown, success animation. Colours, corner roundness, layout and text with a live preview.
* **International phone field** with country flags (bundled, no CDN).
* **Security**: hashed codes, 1–30 minute expiry, 5 attempts per code, 60-second resend wait, limits per number/email and per IP, cache-safe nonces.
* **Send Test** tab shows the provider's exact answer, with fixes for common Meta errors.
* **Private delivery log** (numbers and emails partly hidden, codes never written).
* Works with classic and block themes, Storefront, Astra, Flatsome, Divi, Avada, Elementor. WooCommerce HPOS compatible.

= AuthTick Pro =

[AuthTick Pro](https://www.afojet.com/product/afojet-authtick-otp-login-user-verification-for-woocommerce) is an add-on that runs on top of this plugin and adds:

* Login box on the classic checkout and the Checkout block
* Contact Form 7: forms are sent only after the number is verified
* More style presets
* Delivery log CSV download
* Priority support from the Afojet team

== Installation ==

1. Install and activate AuthTick from **Plugins → Add New**.
2. Open **AuthTick → Connect** and choose how codes are sent: WhatsApp, email, or both.
3. For WhatsApp, pick a provider and fill in its settings (the **Docs** tab has step-by-step guides).
4. In **WooCommerce → Settings → Accounts & Privacy**, tick "Allow customers to create an account on the My account page" if you want code signups.
5. Use **Send Test** to check delivery, then style the form under **Appearance**.

== Frequently Asked Questions ==

= Do I need a WhatsApp Business API account? =

For WhatsApp codes, yes: either your own Meta WhatsApp Cloud API app or an Afojet WhatsApp API account. Both need an approved **Authentication** message template. If you don't want WhatsApp, choose **Email** in AuthTick → Connect.

= What does it cost to send a code? =

The plugin is free. Meta charges a small fee per authentication message to your WhatsApp Business account. With the Afojet WhatsApp API, Afojet adds a small platform fee per message from your Afojet wallet. Email codes cost nothing extra.

= Can administrators log in with a code? =

Not by default. Administrators keep their password login unless you switch on "Allow administrators to log in with a code".

= Does it work without WooCommerce? =

The shortcode login works on any WordPress site, and new accounts are created as normal WordPress users. The My Account integration needs WooCommerce.

= Can I change the form markup? =

Yes. Copy `templates/login-card.php` to `yourtheme/afojet-whatsapp-otp/login-card.php`.

= What data does AuthTick store? =

Codes are stored only as a hash in a short-lived transient and expire 1–30 minutes after they are sent; wrong tries don't extend that. A verified WhatsApp number is saved on the user's profile (and as the billing phone on new accounts). The optional delivery log is kept in a protected folder in uploads, with numbers and emails partly hidden; codes are never written to it.

= Which numbers can log in with WhatsApp? =

Only numbers verified with a code through AuthTick, for example when the account was created. A phone number typed into billing details is never used to log in. Customers who registered before you installed AuthTick can log in with an email code or their password.

= What if someone signs up with another person's email? =

A WhatsApp sign-up proves the number, not the email. The first time the real owner of that email proves it, with an email code or a password reset, AuthTick removes the WhatsApp link from the account and ends its other sessions.

= Does it work with page caching? =

Yes. If a cached page carries an old security token, the form fetches a fresh one and tries again, so customers don't see "session expired" errors.

= Can I put the login on checkout or verify Contact Form 7 forms? =

Those are part of [AuthTick Pro](https://www.afojet.com/product/afojet-authtick-otp-login-user-verification-for-woocommerce). The free plugin covers My Account and any page through the shortcode.

= Is AuthTick translation ready? =

Yes. All text uses the `afojet-authtick` text domain, so it can be translated on translate.wordpress.org or with Loco Translate.

= What happens when I delete the plugin? =

Deleting AuthTick from Plugins removes its settings, pending codes and the delivery log. User accounts and saved phone numbers stay.

= Codes are not arriving =

Open **AuthTick → Send Test**: it shows the provider's exact error. The most common causes are a template name or language that doesn't match, an expired Meta token, or (for email) a server that can't send mail — install an SMTP plugin.

== External services ==

AuthTick sends one-time codes through the service you choose in **AuthTick → Connect**. Nothing is sent until a visitor asks for a code or you use Send Test.

**Meta WhatsApp Cloud API** (graph.facebook.com) — used when "Meta WhatsApp Cloud API" is the selected provider. When a code is requested, the visitor's phone number, the code and your template name are sent to Meta to deliver the WhatsApp message.
Terms: https://www.whatsapp.com/legal/business-terms — Privacy: https://www.whatsapp.com/legal/privacy-policy

**Afojet WhatsApp API** (www.afojet.com) — used when "Afojet WhatsApp API" is the selected provider. When a code is requested, the visitor's phone number, the code and your template name are sent to Afojet, which delivers the message through Meta's WhatsApp Cloud API on your connected number.
Terms: https://www.afojet.com/terms — Privacy: https://www.afojet.com/privacy

Email codes are sent with your site's own wp_mail() and do not use an outside service unless your SMTP plugin does.

== Third-party libraries ==

* intl-tel-input 29.5.13 (MIT) — https://github.com/jackocnr/intl-tel-input — bundled in `assets/vendor/intl-tel-input`, including its unminified source.

== Screenshots ==

1. Login card on My Account: split layout with brand panel, code by WhatsApp
2. Customers can choose to get the code by email instead
3. Phone field with country flags and search
4. Create account: the account is made only after the code is checked
5. Six-box code entry with paste, autofill and resend countdown
6. Code verified: the customer is logged in
7. The customer lands on their WooCommerce My Account dashboard
8. Mobile view of the login card
9. Connect: choose WhatsApp, email or both, and the WhatsApp provider (Afojet WhatsApp API)
10. Connect: Meta WhatsApp Cloud API settings
11. Login settings: code login, code sign-up, Password tab, admin rule, expiry and redirect
12. Appearance editor with live preview
13. Send Test with the provider's raw answer
14. Private delivery log with numbers and emails partly hidden

== Changelog ==

= 1.0.0 =
* First release on WordPress.org: WhatsApp (Meta Cloud API, Afojet WhatsApp API) and email codes for WooCommerce login and registration.

== Upgrade Notice ==

= 1.0.0 =
First release on WordPress.org.
