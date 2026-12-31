# Changelog

All notable changes to MahaLogin are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.4.1] — 2026-11-24

### Changed

- Sign-in and sign-up are Google-only. Email and password login, email verification, Kavenegar SMS codes and the in-plugin password recovery from 1.3 are removed.
- The header account control replaces the old floating account link. It is placed in the Mahamir (WoodMart) header actions automatically and is available to other headers as `[mahalogin_header_account]`.
- Guests get a floating Google button (can be turned off in settings) instead of a generic floating account link. It is hidden on the account page, the destination page and checkout.
- Default pages use a minimal clean template that removes the page title and sidebar but keeps the active theme header and footer. `[mahalogin_login_page]` renders the full account panel as an `h1`.
- Login page heading, brand title and header labels are editable in settings; the default heading is "ورود به مهامیر".
- Account page text and buttons follow the Google-only flow, with `mh_view=register` for sign-up and `mh_return=checkout` / `shop_account` for returning to the shop.

### Added

- WordPress-level login gates for ordinary accounts (`subscriber` and `customer` roles): WordPress password sign-in and password reset are blocked, so these roles use Google only. Administrators, editors and other privileged roles keep the standard WordPress login.
- WordPress and WooCommerce public registration options are switched off by the plugin; guests opening the WooCommerce account page are redirected to the MahaLogin account page.
- Checkout integration: an "ادامه با حساب گوگل" link on classic and block checkout, and a checkout validation error when a guest tries to check out or register.
- WoodMart sidebar login form and its script are removed for guests.
- Account linking from the account page: a signed-in member can connect a Google account; a collision with another account is refused.
- New accounts require a verified Gmail address or a verified Google-hosted domain email. New users get a random `mhl_…` username and the `customer` role when WooCommerce is active, otherwise `subscriber`.
- `[mahalogin_logo]` shortcode for custom templates.
- Google OAuth hardening: PKCE, one-time state tied to an HttpOnly Secure SameSite cookie, server-side code exchange, verified email and stable `sub` checks, rate limit on starting the flow (30 per 10 minutes per IP), and database locks for identity linking.

### Removed

- Kavenegar SMS adapter, the `mahalogin_sms_providers` filter and the `mahalogin_event` action.
- Email/password and registration views, the recovery module, OTP handling and `assets/login.js`, `assets/motion.js`, `templates/login.html` and the old account/shortcut code.
- The `mahalogin_sms_key`, `sms_template`, `provider`, `email` and `sms` settings.

### Notes

- `MAHALOGIN_GOOGLE_SECRET` still keeps the Google Client Secret outside the database. Existing settings, pages and linked accounts are kept on upgrade.
- The plugin folder in this repository is the unchanged 1.4.1 source. The mahamir.com site runs a newer internal 1.4.2 build (member profile fields and username alignment) that is not part of this release.

## [1.3.0] — 2026-11-23

### Added

- Password recovery from the account form: a 6-digit code is sent to the account email (valid for 10 minutes, at most 5 attempts) and the user sets a new password in the same browser. Uses the WordPress reset API and closes existing sessions.
- Display name editing in the account page for ordinary users (subscriber / customer roles).
- Account overview: email address, verified mobile number and Google connection status at a glance.
- "Send test" action in the MahaLogin settings for a real SMS test through Kavenegar VerifyLookup.
- Full-width stage layout for the default account and welcome pages, with a toggleable motion layer that respects reduced-motion settings.
- Clean page template (no sidebar or page title) for the default pages, with automatic, clean or theme layout selection.
- Media-library logo picker and editable titles and labels.
- Default floating account button and the `[mahalogin_account_link]` shortcode for headers and menus.
- Version 1.2 settings: show or hide disabled sign-in methods, custom labels for each tab, SMTP-aware email test.

### Security

- Action handlers verify HTTPS, request method, origin/referer and a nonce.
- Rate limits per IP, account, phone number and site for login, email, recovery and SMS.
- Identity linking and OTP verification run under database locks; codes are stored as HMAC digests and tied to the browser session.
- API keys can be moved out of the database with the `MAHALOGIN_GOOGLE_SECRET` and `MAHALOGIN_SMS_KEY` constants; secret fields are never printed back in the settings form.
- Deactivation and uninstall keep users, pages and settings.

[1.4.1]: https://github.com/mahamir-agency/MahaLogin/releases/tag/v1.4.1
[1.3.0]: https://github.com/mahamir-agency/MahaLogin/releases/tag/v1.3.0
