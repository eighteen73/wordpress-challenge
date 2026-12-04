# Challenge

**Anti-bot protection where your WordPress visitors actually submit.**

Challenge brings one consistent CAPTCHA layer to forms, registration, password-reset requests and guest checkout. Built by [eighteen73](https://eighteen73.co.uk) for agency-managed websites, it keeps provider configuration in one place and verifies supported submissions server-side.

## Why Challenge?

- **Your provider, one setup.** Choose Cap, Cloudflare Turnstile or Google reCAPTCHA v2/v3 for the whole website.
- **Gravity Forms without repetitive setup.** Protect every form automatically, or opt in individual forms with a Challenge field. Includes AJAX, draft saving and resume-link emails.
- **Contact Form 7 support.** Protect every form automatically, or opt in individual forms and choose the widget position with a `[challenge]` form-tag.
- **Built for shared agency infrastructure.** Connect client websites to your self-hosted Cap instance, with separate credentials per site and floating or visible widgets.
- **Beyond the contact form.** Protect native WordPress account journeys, WooCommerce My Account registration/reset requests and guest classic/block checkout.
- **Practical failure handling.** Inline verification errors and logged fallback for qualifying server-side outages help balance protection and availability.

Challenge is focused submission protection, not site-wide bot filtering. Login forms, comments, product reviews and the final password-change step are intentionally outside its current scope.

## Installation

```bash
composer require eighteen73/wordpress-challenge
```

Requires **PHP 8.3+** and **WordPress 6.8+**. Activate Challenge as a normal plugin, then choose your provider in **Settings > Challenge**. Protection starts only once the provider is configured.

## Configuration in code

Any setting can be set in `wp-config.php` or as an environment variable, such as in a Bedrock/Nebula `.env` file, so no CMS setup is needed. A constant takes precedence over an environment variable, and both take precedence over the value saved in **Settings > Challenge**. Overridden controls are disabled in the admin, and their values are never saved to the database. An empty value counts as unset. An invalid value is ignored, the saved setting is used instead, and administrators see a warning.

```php
// wp-config.php
define( 'CHALLENGE_PROVIDER', 'cap' );
define( 'CHALLENGE_CAP_SERVER', 'https://cap.example.com' );
define( 'CHALLENGE_CAP_SITE_KEY', 'your-site-key' );
define( 'CHALLENGE_CAP_SECRET_KEY', 'your-secret-key' );
```

```dotenv
# .env
CHALLENGE_PROVIDER=cap
CHALLENGE_CAP_SERVER=https://cap.example.com
CHALLENGE_CAP_SITE_KEY=your-site-key
CHALLENGE_CAP_SECRET_KEY=your-secret-key
```

| Name | Value |
| --- | --- |
| `CHALLENGE_PROVIDER` | `cap`, `turnstile`, `recaptcha_v2` or `recaptcha_v3` |
| `CHALLENGE_CAP_SERVER` | HTTPS Cap server URL, without the site key, query or fragment |
| `CHALLENGE_CAP_SITE_KEY` / `CHALLENGE_CAP_SECRET_KEY` | Cap site key (site ID, not a URL) and secret key |
| `CHALLENGE_CAP_DISPLAY` | `floating` (default) or `visible` |
| `CHALLENGE_TURNSTILE_SITE_KEY` / `CHALLENGE_TURNSTILE_SECRET_KEY` | Cloudflare Turnstile keys |
| `CHALLENGE_RECAPTCHA_V2_SITE_KEY` / `CHALLENGE_RECAPTCHA_V2_SECRET_KEY` | Google reCAPTCHA v2 keys |
| `CHALLENGE_RECAPTCHA_V3_SITE_KEY` / `CHALLENGE_RECAPTCHA_V3_SECRET_KEY` | Google reCAPTCHA v3 keys |
| `CHALLENGE_RECAPTCHA_V3_THRESHOLD` | Score from `0` to `1` (default `0.5`) |
| `CHALLENGE_GRAVITY_FORMS_ALL` | `true` (default) to protect every Gravity Form, `false` for Challenge-field forms only |
| `CHALLENGE_CONTACT_FORM_7_ALL` | `true` (default) to protect every Contact Form 7 form, `false` for `[challenge]` forms only |

Bedrock/Nebula loads `.env` into the environment, so you don't need to add these to `config/application.php`.

## Documentation

[Read the documentation](https://docs.eighteen73.co.uk/wordpress/plugins/challenge/) for provider setup, supported forms, self-hosted Cap requirements, outage policy and developer hooks.

[Packagist](https://packagist.org/packages/eighteen73/wordpress-challenge) · [Report an issue](https://github.com/eighteen73/wordpress-challenge/issues) · GPL-2.0-or-later
