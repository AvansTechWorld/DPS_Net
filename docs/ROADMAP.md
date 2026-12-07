# DPS Net — Roadmap & Follow-up Ideas

Brainstorm of the most valuable next steps, roughly ordered by impact.
Editions: **Core** (SQLite, single tenant), **Business** (Postgres, API),
**Enterprise** (multi-tenant, SSO, billing).

## Tier 1 — highest leverage (do next)

1. **Multi-tenancy / per-client data isolation.** The client config already
   supports white-label branding, but all clients share one database. Add a
   `tenant_id` column (or schema-per-tenant) and scope every query, so the same
   codebase can serve N clients with isolated data. This is the foundation of
   selling it as SaaS.
2. **Database abstraction layer.** `app/db.php` is SQLite-only. Introduce a
   thin PDO-based DBAL (driver: sqlite|postgres|mysql) reading
   `database.driver/host/name` from client config, so Business/Enterprise
   editions can use managed Postgres without code forks.
3. **Pluggable authentication.** `app/auth.php` only mocks SevisPass. Add an
   auth provider interface with local (national ID), OAuth2 and SAML
   implementations, selected via `auth.provider`. Enterprise clients need SSO.
4. **Admin panel.** There is no UI for managing users, organisations, feature
   flags or retention. Build a small admin portal (role `admin`) covering user
   provisioning (replacing the SQL in `docs/USER_MANAGEMENT.md`), org
   management, and an audit-log viewer.
5. **Notifications.** Email/SMS when a citizen's report changes status, and an
   alert to analysts when a new high-risk target appears. Hooks (`do_action`)
   already exist; add a notification queue and a provider interface.

## Tier 2 — product completeness

6. **REST/JSON API + API keys.** For integrations, mobile apps and partner
   systems. Business/Enterprise. OpenAPI spec + rate limiting per key.
7. **Partner webhooks.** Push escalations to partner systems instead of
   pull-only. Retry queue + delivery log.
8. **Analytics dashboard.** Report trends, top scam types, partner performance,
   geographic heat maps. Useful for clients and for selling.
9. **PWA / offline mode.** The feature flag exists but is unimplemented.
   Citizens in low-connectivity areas need offline report drafting and sync.
10. **i18n expansion.** Only English ships. Add Tok Pisin (and others) on top
    of the existing `lang/{code}.php` system.
11. **Theming UI.** Let clients pick brand colors from an admin screen instead
    of editing `config/client.php` or env vars. Builds on the CSS custom
    property wiring already done.

## Tier 3 — polish & scale

12. **Full-text search** across reports (SQLite FTS5 / Postgres tsvector).
13. **PDF export** in addition to CSV.
14. **Backup/restore UI** wrapping `tools_backup.sh` and `restore_test.sh`.
15. **Monitoring integration** (Sentry / error tracking) beyond
    `monitor_health.php`.
16. **Accessibility audit** to WCAG 2.1 AA, plus screen-reader testing.
17. **Mobile app** (React Native / Flutter) consuming the API.
18. **Billing & licensing** (Stripe, license keys, edition gating, usage
    metering) — required to actually sell it.
19. **Onboarding wizard** for new clients (brand, org, first users).
20. **Performance** — query optimisation, caching, pagination everywhere.

## Cross-cutting

- **Tests:** add integration tests for multi-tenancy and the DBAL once built.
- **Docs:** keep `docs/CUSTOMIZATION.md` and `docs/ARCHITECTURE.md` in sync
  with each feature.
- **Security:** periodic review of CSRF, IDOR scoping, and rate-limit coverage
  as new endpoints are added.
PHP