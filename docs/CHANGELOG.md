# Changelog

All notable changes to DPS Net are documented here.

## [2.1.0] — 2026-12-07

### Added
- Client configuration system (`config/client.php` with env var overrides)
- WordPress-style hooks (actions and filters) for extensibility
- Internationalization (i18n) with English fallback
- `lang/en.php` language file
- `app/client_config.php` — config loader with `client_config()`, `config()`, `feature_enabled()`, `edition()` helpers
- `app/hooks.php` — action/filter hook system
- `app/i18n.php` — translation system with dot-notation keys and placeholder replacement
- `.gitignore` for proper version control hygiene
- `docker-compose.yml` for one-liner deployment
- `docs/` — SETUP.md, CUSTOMIZATION.md, ARCHITECTURE.md, CHANGELOG.md

### Changed
- `app/config.php` — APP_NAME, APP_VERSION, APP_EDITION, APP_LOGO, colors, timezone, currency, language, country code, date format, retention, emergency number now read from client config
- `app/bootstrap.php` — loads client_config, hooks, i18n; fires `app_booted` action
- `app/functions.php` — `fmt_date()` uses APP_TIMEZONE and APP_DATE_FORMAT; `fmt_currency()` added with `fmt_kina()` alias; `normalize_target()` and `display_target()` use APP_COUNTRY_CODE; `scam_types()`, `report_channels()`, `partner_orgs()`, `referral_agencies()` read from client config; `scam_type_weight()` reads configurable weights
- `app/security.php` — `ip_hash()` uses configurable salt from client config
- `.env.example` — added client config override variables

### Fixed
- `fputcsv()` calls now pass explicit escape parameter for PHP 8.4+ compatibility
- `display_target()` correctly formats PNG phone numbers
- Unit test fallbacks for functions called in isolation (without full bootstrap)