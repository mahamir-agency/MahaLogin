<div align="center">

<img src="https://avatars.githubusercontent.com/u/312844111?v=4" width="84" alt="Mahamir">

# MahaLogin | مهالاگین

**Google sign-in and sign-up for WordPress — one right-to-left account page for Persian sites, with account linking, display-name editing and WooCommerce-ready login gates.**

[![Release](https://img.shields.io/github/v/release/mahamir-agency/MahaLogin?label=release)](https://github.com/mahamir-agency/MahaLogin/releases/latest)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)
[![Checks](https://img.shields.io/github/actions/workflow/status/mahamir-agency/MahaLogin/checks.yml?label=checks)](https://github.com/mahamir-agency/MahaLogin/actions)
[![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759B)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)](https://www.php.net/)

English · [فارسی](README.fa.md) &nbsp; | &nbsp; [Download](https://github.com/mahamir-agency/MahaLogin/releases/latest) · [Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md)

</div>

MahaLogin adds one Persian (RTL) account page where visitors sign in or sign up with a Google account. Signed-in members see their account details, connect Google if they have not yet, edit their display name and sign out. Since version 1.4, **Google is the only public sign-in method**: email/password login, SMS codes and the in-plugin password recovery from 1.3 are removed, and ordinary WordPress or WooCommerce passwords no longer sign members in. Administrators, editors and other privileged roles keep the standard WordPress login.

## Features

| Area | What it does |
| --- | --- |
| Google-only access | OAuth 2.0 Web client with OpenID Connect (`openid email` only), PKCE, one-time state tied to an HttpOnly Secure SameSite cookie and server-side code exchange. The verified email and the stable Google `sub` are checked on every callback. |
| Sign-up policy | New accounts need a verified Gmail address or a verified Google-hosted domain email (the `hd` claim must match the email domain). Sign-up can be turned off in settings. New users get a random `mhl_…` username and the `customer` role when WooCommerce is active, otherwise `subscriber`. |
| Existing accounts | Members with a linked Google account keep signing in to the same account. A 1.3 account with a verified email can be linked when Google confirms that same email; no second account is created. A collision with another user is refused. |
| Account page | `[mahalogin]` renders the panel. Guest views cover login and sign-up (`mh_view=register`). Signed-in members edit their display name (1–60 characters), see email and Google link state, connect Google, and log out. |
| Site login gates | WordPress password sign-in and password reset are blocked for ordinary accounts (`subscriber`, `customer`). WordPress and WooCommerce public registration options are turned off, and the WoodMart sidebar login form and script are removed for guests. |
| Shop flow | Guests on the WooCommerce account page are sent to the MahaLogin account page. Classic and block checkout show an «ادامه با حساب گوگل» link, and a guest who tries to check out or register is asked to sign in with Google. Login returns to checkout or My Account when it started there. |
| Header account control | A dropdown control (`[mahalogin_header_account]`) is placed in the Mahamir WoodMart header actions automatically (`#mh7-header .mh7-actions`). It shows «مشاهدهٔ حساب» and «خروج از حساب» to members, or a Google sign-in link to guests. Use the shortcode for other headers. |
| Floating Google button | Guests get a floating Google sign-in/sign-up button on front-end pages. It can be turned off in settings and is hidden on the account page, the destination page and checkout. |
| Default pages and layout | Creates the account page (`mahalogin`, `[mahalogin_login_page]`) and the welcome page (`mahalogin-welcome`, `[mahalogin_landing_page]`). Layout modes: automatic (minimal for the default pages), minimal for both selected pages, or the site theme. The minimal template removes the page title and sidebar and keeps the theme header and footer. |
| Appearance | Choose a logo from the media library, edit the brand title, welcome title, login heading (default «ورود به مهامیر») and the header labels for guests and members. |
| Security | HTTPS required; origin check on every POST; nonce for logged-in actions; rate limit on starting Google sign-in (30 per 10 minutes per IP); database locks for identity linking; the Client Secret can live in the `MAHALOGIN_GOOGLE_SECRET` constant and is never printed back. |
| Data | Native WordPress users and user meta (`_mahalogin_google`, `_mahalogin_email_verified`). Deactivation and uninstall keep users, pages and settings. |

## Requirements

- WordPress 6.5 or newer
- PHP 8.1 or newer
- HTTPS on the site, with site and admin on the same origin (no mixed HTTP/HTTPS)
- A Google Cloud OAuth 2.0 Web client (Client ID and secret)
- Optional: WooCommerce for the My Account redirect, checkout link and gate; the WoodMart theme for automatic header placement

No build step, Composer or npm is needed in the plugin.

## Install

1. Download `MahaLogin-1.4.1.zip` from [Releases](https://github.com/mahamir-agency/MahaLogin/releases/latest) and compare it with `SHA256SUMS.txt`.
2. In WordPress admin, open **Plugins → Add New → Upload Plugin**, choose the ZIP, install and activate it. To upgrade from 1.3.x, back up the database and files first, then upload the ZIP and choose **Replace current with uploaded**.
3. Open the **مهالاگین** menu, connect Google and configure the account page, layout and labels.
4. Exclude the account page (default slug `mahalogin`), the WooCommerce account and checkout pages, and `wp-admin/admin-post.php` from page cache and CDN. Clear the WP Rocket and CDN cache after an update.
5. Test sign-up with a new allowed Google account and sign-in with an existing linked account on desktop and mobile. If the Google app is in Testing, add the test account under **Test users**.

### Google OAuth

- In Google Cloud, create an OAuth client of type **Web application**.
- Copy the **Authorized redirect URI** exactly from the MahaLogin settings (`admin-post.php?action=mahalogin_google_callback` on your site).
- Paste the Client ID and secret, then save. The requested scope is `openid email`; Gmail content is not read.
- For an existing WordPress site, the redirect URI and the `MAHALOGIN_GOOGLE_SECRET` constant keep the same values as in 1.3.

## Upgrading from 1.3.x

- Email/password, email verification, Kavenegar SMS codes and the in-plugin password recovery are removed. Users of 1.3 pages and settings stay in place; existing accounts and Google links are kept.
- Members who already linked Google keep signing in to the same account.
- Before upgrading, an old SMS-only account or an account with an unverified email should link Google from a signed-in session of MahaLogin 1.3. After the upgrade a member with an active session can still connect Google from the account page. If the session has expired, support must verify ownership of the old account and email, then prepare that same account for linking. A matching name or phone number is not enough; creating a second account does not move old orders.
- The WordPress and WooCommerce password/login forms are disabled for ordinary accounts by design; staff accounts continue to use `wp-login.php`.

## Shortcodes

| Shortcode | Purpose |
| --- | --- |
| `[mahalogin]` | The complete account panel (Google sign-in/sign-up, account details, display-name edit). Optional `heading="h1"`. |
| `[mahalogin_login_page]` | The account panel as an `h1` for the default account page. |
| `[mahalogin_landing_page]` | Welcome layout for the destination page. |
| `[mahalogin_header_account]` | Header account dropdown (view/profile link, Google sign-in link or logout). |
| `[mahalogin_account_link]` | Inline «ورود / ثبت‌نام» or «حساب کاربری» link for headers and menus. |
| `[mahalogin_account_url]`, `[mahalogin_home_url]` | URLs for custom templates. |
| `[mahalogin_logo]` | The configured or default Mahamir logo image. |
| `[mahalogin_brand_title]`, `[mahalogin_welcome_title]` | Editable titles for custom templates. |

## Hooks and constants

| Name | Type | Purpose |
| --- | --- | --- |
| `MAHALOGIN_GOOGLE_SECRET` | Constant | Read the Google Client Secret from `wp-config.php` instead of the database. |
| `mahalogin_settings` | Option | All plugin settings, stored from the MahaLogin settings page. |
| `mahalogin_cleanup` | Cron event | Daily cleanup of expired identity-lock rows from the options table. |
| `rocket_delay_js_exclusions` | Filter (WP Rocket) | The plugin adds its `header.js` so the header account control runs on time. |

Version 1.4.1 has no custom public filter for adding sign-in providers; Google is the only public method.

## Repository layout

```text
mahalogin/                 Plugin source (this folder goes into the installable ZIP)
├─ mahalogin.php           Plugin header, constants, settings, activation hooks, redirects
├─ admin.php               Settings screen, Google status, account-page creator, user profile note
├─ security.php            Input, tokens, cookies, origin guard, locks, quotas, role check
├─ providers.php           Google OAuth start/callback, account linking and sign-up policy
├─ flows.php               Logout and display-name save handlers
├─ interface.php           Shortcodes, notices, account panel, Google button, brand font
├─ pages.php               Default pages, floating Google button, header link, layout selection
├─ header.php              Header account dropdown, header assets and shortcode
├─ site-login.php          Password/reset gates, WooCommerce and WoodMart integration
├─ templates/              Minimal page template and welcome layout
└─ assets/                 CSS, plain JavaScript, Google mark and Mahamir logo
tools/build-zip.py         Builds dist/MahaLogin-1.4.1.zip
.github/                   Checks workflow, issue forms and pull request template
```

## Status and limits

- This repository publishes the unchanged official **MahaLogin 1.4.1** source. The mahamir.com site runs a newer internal 1.4.2 build (member profile fields and username alignment with the verified Google email) that is not part of this release.
- `checks.yml` runs PHP syntax checks on PHP 8.1–8.4 and builds and verifies the ZIP. The Google OAuth flow needs real Google Cloud credentials and a staging site; it is not tested in CI.
- Only the `subscriber` and `customer` roles (ordinary accounts) use MahaLogin. Administrators, editors and other privileged roles keep the standard WordPress login.
- The WooCommerce account redirect, checkout link and registration gate run only when WooCommerce is active. Automatic header placement targets the WoodMart `#mh7-header .mh7-actions` slot; other themes can use `[mahalogin_header_account]`.
- The interface is Persian (RTL). English interface strings are not included in 1.4.1.

## Contributing, security and license

Issues and pull requests are welcome in English or Persian. Read [CONTRIBUTING.md](CONTRIBUTING.md) first. Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md) — never paste Google Client Secrets, API keys, tokens or user data into a public issue.

MahaLogin is free software released under the [GNU General Public License v2.0 or later](LICENSE). The IranYekan font is not included; when the site has the licensed font face installed, the plugin loads that existing stylesheet and the interface inherits the page font. The Mahamir name and logo are brand assets — see [NOTICE](NOTICE) and the account-wide [assets and signature policy](https://github.com/mahamir-agency/.github/blob/main/ASSETS.md).
