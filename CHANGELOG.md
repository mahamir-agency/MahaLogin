# Changelog

All notable changes to MahaLogin are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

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

[1.3.0]: https://github.com/mahamir-agency/MahaLogin/releases/tag/v1.3.0
