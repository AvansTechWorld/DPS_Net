# DPS Net — Architecture

## Overview

DPS Net is a PHP-based scam reporting and triage platform designed for Papua New Guinea. It supports three deployment editions from a single codebase.

## Tech Stack

- **Language**: PHP 8.2+
- **Database**: SQLite (Core), PostgreSQL (Business/Enterprise)
- **Frontend**: Server-rendered PHP with vanilla CSS/JS
- **Auth**: Local (national ID) default, OAuth2, SAML (Enterprise)
- **Deployment**: Apache/Nginx, Docker, or PHP built-in server

## Directory Structure

```
├── app/                    # Application code
│   ├── config.php          # Core constants (reads from client config)
│   ├── client_config.php   # Client configuration loader
│   ├── bootstrap.php       # Request bootstrap
│   ├── functions.php       # Helper functions
│   ├── security.php        # Security utilities
│   ├── db.php              # Database abstraction
│   ├── auth.php            # Authentication
│   ├── hooks.php           # Action/filter hook system
│   ├── i18n.php            # Internationalization
│   └── views/              # Shared view templates
├── config/
│   ├── client.example.php  # Client config template
│   └── themes/             # Theme overrides
├── lang/                   # Language files
├── public_html/            # Web root
│   ├── assets/             # CSS, JS, images
│   ├── citizen/            # Citizen portal
│   ├── analyst/            # Analyst portal
│   └── partner/            # Partner portal
├── tests/                  # Regression test suite
├── docs/                   # Documentation
├── deploy/                 # Deployment scripts
└── docker/                 # Docker configuration
```

## Request Lifecycle

1. Request hits `public_html/router.php` (or Apache/Nginx rewrite)
2. `app/bootstrap.php` loads: config → client_config → hooks → i18n → security → db → auth
3. `load_client_config()` merges config/client.php with environment overrides
4. `i18n_init()` loads language files
5. `ensure_database_ready()` creates/migrates SQLite schema
6. `do_action('app_booted')` fires for extensions
7. Route handler executes (citizen/analyst/partner portal)
8. View renders with shared header/footer

## Database Schema

Key tables:
- `reports` — citizen scam reports
- `targets` — normalized scam targets (phone/domain/handle)
- `escalations` — cases escalated to partner organizations
- `escalation_audit` — audit trail for escalations
- `report_audit` — audit trail for reports
- `sevis_directory` — identity verification lookup
- `security_events` — security event log
- `rate_limits` — login rate limiting

## Editions

| Feature | Core | Business | Enterprise |
|---------|------|----------|------------|
| Database | SQLite | PostgreSQL | PostgreSQL |
| Auth | Local (national ID) | OAuth2 | SAML SSO |
| Multi-tenancy | No | No | Yes |
| API Access | No | REST API | Full API |
| Custom Branding | Basic | Full | White-label |
| Support | Community | Email | Dedicated |

## Extensibility

### Hooks

The hook system (`app/hooks.php`) provides:
- `do_action($tag, ...$args)` — fire an action
- `add_action($tag, $callback, $priority)` — register action handler
- `apply_filters($tag, $value, ...$args)` — apply a filter
- `add_filter($tag, $callback, $priority)` — register filter handler

### Client Config

Feature flags and reference data are configurable via `config/client.php` or environment variables, allowing the same codebase to serve multiple clients.

## Security

- CSRF protection on all POST requests
- Session fixation prevention (regeneration on login)
- Rate limiting on authentication
- SQL injection prevention (parameterized queries)
- XSS prevention (output escaping via `h()`)
- CSV formula injection prevention
- IP address hashing in logs
- Security headers (CSP, X-Frame-Options, etc.)