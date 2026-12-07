# DPS Net — Customization Guide

## Client Configuration

All client-specific settings live in `config/client.php`. Copy `config/client.example.php` to get started.

### Branding

```php
'brand' => [
    'name'           => 'Your Organization Name',
    'long_name'      => 'Your Organization Long Name',
    'tagline'        => 'Your tagline here',
    'logo_url'       => '/assets/your-logo.svg',
    'primary_color'  => '#F97316',   // Hex color
    'accent_color'   => '#2563EB',   // Hex color
    'copyright'      => '© 2026 Your Org. All rights reserved.',
],
```

### Locale

```php
'locale' => [
    'language'      => 'en',           // Language code (must have a lang/{code}.php file)
    'timezone'      => 'Pacific/Port_Moresby',
    'country_code'  => '675',          // Phone country code
    'date_format'   => 'd M Y, H:i',
    'currency_code' => 'PGK',
    'currency_symbol' => 'K',
    'currency_decimals' => 2,
],
```

### Reference Data

Customize scam types, report channels, partner organizations, and referral agencies:

```php
'reference' => [
    'scam_types'        => ['SMS Phishing', 'Mobile Money Fraud', ...],
    'report_channels'   => ['SMS', 'Phone Call', ...],
    'partner_orgs'      => ['Your Telco', 'Your Bank', ...],
    'referral_agencies' => ['Your Police Unit', 'Your CERT', ...],
],
```

### Feature Flags

Enable or disable features per client:

```php
'features' => [
    'offline_mode'     => true,   // PWA offline support
    'pwa'              => true,   // Progressive Web App
    'analyst_export'   => true,   // CSV export for analysts
    'referral'         => true,   // Agency referral workflow
    'partner_portal'   => true,   // Partner containment portal
    'risk_scoring'     => true,   // Risk score calculation
    'community_alerts' => false,  // Community alert broadcasts
    'multi_language'   => false,  // Multi-language support
],
```

### Editions

DPS Net supports three editions from one codebase:

- **Core** (default): SQLite, local auth, basic features
- **Business**: PostgreSQL, OAuth2, advanced analytics
- **Enterprise**: SAML SSO, multi-tenancy, API access, custom branding

Set the edition in config:
```php
'edition' => 'core',  // core | business | enterprise
```

### Environment Variable Overrides

All config values can be overridden via environment variables. See `.env.example` for the full list. This allows deploying the same codebase to multiple clients without editing PHP files.

### Hooks (Extensibility)

DPS Net provides WordPress-style hooks for extending functionality:

```php
// Register an action
add_action('app_booted', function() {
    // Runs after the app boots
});

// Register a filter
add_filter('scam_types', function($types) {
    $types[] = 'New Scam Type';
    return $types;
});
```

### Adding a New Language

1. Create `lang/{code}.php` returning a nested associative array
2. Set `'language' => '{code}'` in client config
3. Enable `multi_language` feature flag

### Theming (CSS)

Colors are defined via CSS custom properties in:
- `public_html/assets/theme-light.css` — light theme
- `public_html/assets/theme-dark.css` — dark theme

To rebrand, update the `--accent` and `--accent-foreground` values in both files, or override via client config (requires additional CSS injection).