<div align="center">

<img src="https://avatars.githubusercontent.com/u/312844111?v=4" width="84" alt="Mahamir">

# MahaLogin | مهالاگین

**Persian login and sign-up for WordPress — email verification, Google sign-in and Kavenegar SMS codes on one right-to-left account page.**

[![Release](https://img.shields.io/github/v/release/mahamir-agency/MahaLogin?label=release)](https://github.com/mahamir-agency/MahaLogin/releases/latest)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)
[![Checks](https://img.shields.io/github/actions/workflow/status/mahamir-agency/MahaLogin/checks.yml?label=checks)](https://github.com/mahamir-agency/MahaLogin/actions)
[![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759B)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)](https://www.php.net/)

English · [فارسی](README.fa.md) &nbsp; | &nbsp; [Download](https://github.com/mahamir-agency/MahaLogin/releases/latest) · [Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md)

</div>

MahaLogin adds one Persian (RTL) account page for signing in, signing up and recovering a password. Users can verify an email address and set a password, continue with Google, or sign in with a one-time SMS code from Kavenegar. The plugin creates a default account page and landing page on activation, adds a floating account button, and keeps every account a native WordPress user.

## Features

| Area | What it does |
| --- | --- |
| Account page | One shortcode (`[mahalogin]`) with tabs for email + password, Google and mobile number. Disabled or unconfigured methods can be shown as unavailable or hidden. |
| Email and password | Registration sends a 20-minute verification link; the user sets a password (at least 12 characters) and signs in with the email address. |
| Google sign-in | OAuth 2.0 Web client with OpenID Connect (`openid email` only), PKCE, one-time state, secure browser cookie and server-side code exchange. An existing account can link Google from the account page. |
| SMS code | Kavenegar VerifyLookup template with the `token` variable. Iranian numbers are normalized to `09xxxxxxxxx`; codes are one-time, tied to the browser session and expire. |
| Password recovery | A 6-digit email code (valid for 10 minutes, at most 5 attempts) lets the user set a new password. Uses the WordPress reset API and closes existing sessions. |
| Account area | Shows email, mobile number and Google link status. Ordinary users can edit their display name. Administrators and other privileged roles use the standard WordPress login. |
| Default pages and layout | Creates an account page (`[mahalogin_login_page]`) and a welcome page (`[mahalogin_landing_page]`). Page layout can be automatic (clean, no sidebar or page title), clean on both pages, or the site theme. |
| Floating button and header link | A floating login/account button on all pages (can be turned off) and the `[mahalogin_account_link]` shortcode for headers, for example in Elementor. |
| Appearance | Choose a logo from the media library, edit titles and labels, toggle the stage motion (reduced-motion settings are respected). |
| Security | HTTPS required for every sign-in method; nonce and origin/referer checks on POST actions; rate limits per IP, account, number and site; locked transitions for identity linking; secret fields are never printed back. |
| Data | Native WordPress users and user meta (`_mahalogin_google`, `_mahalogin_phone`, `_mahalogin_email_verified`). Deactivation and uninstall keep users, pages and settings. |

## Requirements

- WordPress 6.5 or newer
- PHP 8.1 or newer
- HTTPS on the site, with site and admin on the same origin (no mixed HTTP/HTTPS)
- For email: a working `wp_mail()` (SMTP recommended)
- For Google: a Google Cloud OAuth 2.0 Web client (Client ID and secret)
- For SMS: a Kavenegar account, an active API key and an approved VerifyLookup template with the `token` variable

No build step, Composer or npm is needed in the plugin.

## Install

1. Download `MahaLogin-1.3.0.zip` from [Releases](https://github.com/mahamir-agency/MahaLogin/releases/latest) and compare it with `SHA256SUMS.txt`.
2. In WordPress admin, open **Plugins → Add New → Upload Plugin**, choose the ZIP, install and activate it.
3. Open the **مهالاگین** menu and configure the account page, methods and appearance.
4. Exclude the account page (default slug `mahalogin`) and `wp-admin/admin-post.php` from page cache and CDN.
5. Send a test email from the settings and a test SMS from the SMS section. Check delivery before enabling the methods for everyone.

### Google OAuth

- In Google Cloud, create an OAuth client of type **Web application**.
- Copy the **Authorized redirect URI** exactly from the MahaLogin settings.
- While the app is in Testing, add your test account under **Test users**.
- Paste the Client ID and secret, then enable the Google option. The requested scope is `openid email`; Gmail content is not read.

### Kavenegar SMS

- Create and approve a VerifyLookup template with the variable `token`.
- Enter the API key and template name in settings and send a test code.
- Defaults: 6-digit code, 300 seconds TTL, 5 attempts, 60 seconds resend delay. Limits: 100 messages per hour site-wide, 5 per number per hour, 18 per IP per hour.

## Shortcodes

| Shortcode | Purpose |
| --- | --- |
| `[mahalogin]` | The complete account panel (login, register, recovery, account). Optional `heading="h1"`. |
| `[mahalogin_login_page]` | Full-width stage layout for the account page. |
| `[mahalogin_landing_page]` | Welcome layout for the destination page. |
| `[mahalogin_account_link]` | Inline "ورود / ثبت‌نام" or "حساب کاربری" link for headers and menus. |
| `[mahalogin_account_url]`, `[mahalogin_home_url]` | URLs for custom templates. |
| `[mahalogin_brand_title]`, `[mahalogin_welcome_title]` | Editable titles for custom templates. |

## Hooks and constants

| Name | Type | Purpose |
| --- | --- | --- |
| `MAHALOGIN_GOOGLE_SECRET` | Constant | Read the Google Client Secret from `wp-config.php` instead of the database. |
| `MAHALOGIN_SMS_KEY` | Constant | Read the Kavenegar API key from `wp-config.php` instead of the database. |
| `mahalogin_sms_providers` | Filter | Add another SMS provider. An item has a unique key with `label` and a `send` callable `(string $phone, string $code): true\|\WP_Error`. |
| `mahalogin_event` | Action | Fires with `email_failed`, `sms_failed` or `recovery_email_failed` for monitoring. No contact data, passwords or codes are passed. |
| `mahalogin_settings` | Option | All plugin settings, stored from the MahaLogin settings page. |

## Repository layout

```text
mahalogin/                 Plugin source (this folder goes into the installable ZIP)
├─ mahalogin.php           Plugin header, constants, activation hooks, shared helpers
├─ admin.php               Settings screen and test send
├─ security.php            Input, tokens, cookies, origin guard, locks, quotas, phone normalization
├─ flows.php               Email, Google, SMS and logout handlers
├─ recovery.php            Password recovery and profile edit
├─ interface.php           Shortcodes, forms, notices and account views
├─ pages.php               Default pages, floating button and layout selection
├─ providers.php           Kavenegar adapter and provider filter
├─ templates/              Login, landing and clean page layouts
└─ assets/                 CSS, plain JavaScript and logo
tools/build-zip.py         Builds dist/MahaLogin-1.3.0.zip
.github/                   Checks workflow, issue forms and pull request template
```

## Status and limits

- This repository republishes the official **MahaLogin 1.3.0** package that is available for download on [mahamir.com](https://mahamir.com/product/mahalogin/). The mahamir.com site runs a newer internal 1.4.x build that is not part of this release.
- The `checks.yml` workflow runs PHP syntax checks on PHP 8.1–8.4 and builds the ZIP. Sign-in flows need real credentials (Google OAuth, Kavenegar) and a staging site; they are not tested in CI.
- Only the `subscriber` and `customer` roles (ordinary accounts) can sign in through MahaLogin. Administrators, editors and other privileged roles keep the standard WordPress login.
- Only Kavenegar ships as an SMS adapter. Other gateways need a small adapter through the `mahalogin_sms_providers` filter.
- The plugin interface is Persian (RTL). English interface strings are not included in 1.3.0.
- If you rebuild the default pages with Elementor, choose the layout mode that fits your theme.

## Contributing, security and license

Issues and pull requests are welcome in English or Persian. Read [CONTRIBUTING.md](CONTRIBUTING.md) first. Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md) — never paste API keys, OAuth secrets, SMS keys or user data into a public issue.

MahaLogin is free software released under the [GNU General Public License v2.0 or later](LICENSE). The IranYekan font is not included; pages use the site font with Vazirmatn/Tahoma fallback. The Mahamir name and logo are brand assets — see [NOTICE](NOTICE) and the account-wide [assets and signature policy](https://github.com/mahamir-agency/.github/blob/main/ASSETS.md).
