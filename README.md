# DPS Net v2 — Data Protection Service Network

A scam reporting and containment platform for Papua New Guinea. Citizens report
scams, Triage Officers verify them, and Containment Partners (telcos, banks,
regulators) act on them. Referrals to RPNGC, PNGCERT and the NCSC are tracked
separately, because investigation and containment run in parallel.

Built on PHP 8 and SQLite. No database server, no build step, no dependencies.

---

## 1. What changed from v1

The Task 2 testing report recorded 32 tests, 26 passing and 6 failing, with the
six failures tracing back to two root causes. Both are fixed, and the fixes are
structural rather than patches.

### Root cause 1 — target normalisation (UT-03, UT-05, DB-04)

v1 kept a leading `+` only when the reporter happened to type one, so one real
phone number could occupy two registry rows. Closing one left the other
citizen's report stuck open permanently.

Every target now collapses to a single canonical key:

| Typed by the reporter | Stored key      |
|-----------------------|-----------------|
| `(675) 7000-2222`     | `+67570002222`  |
| `+675 7000 2222`      | `+67570002222`  |
| `67570002222`         | `+67570002222`  |
| `7000 2222`           | `+67570002222`  |

Phone numbers normalise to E.164 with an unconditional `+`. Bare 7 and 8 digit
local numbers get the 675 country code. International prefixes written as `00`
or `011` are stripped. Domains lose their scheme, `www.`, port and path.

The same function called `mb_strtolower()` unconditionally, which is a fatal
error on any PHP build without mbstring. `lower_str()` now falls back to
`strtolower()`, and the test suite proves it by running the function with
mbstring's functions disabled.

### Root cause 2 — file exposure (ST-12, DB-06)

v1 served `config.php`, `schema.sql` and the live SQLite database to anonymous
visitors when run the way its own instructions described. The fix is the
directory layout, not a configuration flag:

```
DPS_Net/
  public_html/     <- the ONLY directory a web server is ever pointed at
  app/             <- config, schema, database layer, auth, views
  storage/         <- dps_net.sqlite, logs, backups
  tests/
```

`schema.sql` became `app/schema.php`, a PHP file returning a string, so it
cannot be disclosed as source even if it were misplaced into a served
directory. `public_html/router.php` makes PHP's built-in server refuse
dot-files, database and log extensions, and traversal attempts. Apache and
Docker configurations deny `/app` and `/storage` outright.

### Also fixed

**DB-08** — the database was only built when a page happened to query it, so
rebuild depended on which page loaded first. `ensure_database_ready()` now runs
in the bootstrap on every request.

---

## 2. Running it

### PHP built-in server

```bash
php -S localhost:8000 -t public_html public_html/router.php
```

Open <http://localhost:8000>. Always pass `router.php` — without it the built-in
server has no request filtering at all.

### XAMPP / Apache

Copy the whole folder into `htdocs`, then point the browser at
`http://localhost/DPS_Net/public_html/`. The root `.htaccess` also forwards
requests from `/DPS_Net/` and denies `/app` and `/storage` if Apache is pointed
at the project root by mistake. Requires `pdo_sqlite`.

### Docker

```bash
docker build -t dpsnet .
docker run -p 8080:80 dpsnet
```

The image sets the document root to `public_html` and denies `/app` and
`/storage` in the vhost. `docker/security.ini` turns off `expose_php` and error
display.

The database builds itself from `app/schema.php` on first request. To reset to
seed data, delete `storage/dps_net.sqlite` and reload any page.

---

## 3. Demo identities

| Portal              | National ID       | Name                          |
|---------------------|-------------------|-------------------------------|
| Public User         | `PNG-ID-0001-CTZ` | Joseph Kaupa                  |
| Public User         | `PNG-ID-0002-CTZ` | Agnes Sine                    |
| Public User         | `PNG-ID-0003-CTZ` | Mary Tovue                    |
| Triage Officer      | `PNG-ID-2045-ANL` | Grace Waigani                 |
| Triage Officer      | `PNG-ID-2046-ANL` | Ben Toligai                   |
| Triage Officer      | `PNG-ID-2047-ANL` | Linda Aihi (deactivated)      |
| Containment Partner | `PNG-ID-3390-PTN` | Peter Aisi, Digicel PNG       |
| Containment Partner | `PNG-ID-3391-PTN` | Michael Kila, Vodafone PNG    |
| Containment Partner | `PNG-ID-3392-PTN` | Ruth Namaliu, Securities Commission of PNG |
| Containment Partner | `PNG-ID-3393-PTN` | Sarah Bogan, BSP Financial Group |
| Containment Partner | `PNG-ID-3394-PTN` | Jonah Wari, NICTA             |

`PNG-ID-2047-ANL` is deliberately deactivated so the inactive-account path can
be demonstrated.

SevisPass is mocked. There is no real national identity integration, SMS
gateway or payment processing here.

---

## 4. End-to-end walkthrough

1. Sign in as a Public User and submit a report. Note the `RPT-` reference.
2. Sign in as a Triage Officer. The report is in the Triage Queue, ordered by
   risk score. Mark it Under Review.
3. Open the Registry. The target now offers Escalate / Refer. Escalate it to a
   partner, and optionally log a referral to RPNGC.
4. Sign in as that partner. The case is in their queue, showing the target and
   reason only — never the reporter's name, ID or report text.
5. Move the case to Blocked/Suspended. Sign back in as the citizen: the report
   is Closed, with the partner's outcome in its timeline.

To see the grouping fix, submit the same number twice from two accounts, once
with a `+` and once without. Both land on one registry row with a count of 2.

---

## 5. Security posture

| Control | Implementation |
|---|---|
| Document root separation | Config, schema, database and logs outside `public_html` |
| Authentication | SevisPass directory lookup; identical error text whether the ID is unknown or belongs to another role, so IDs cannot be enumerated |
| Session hardening | HttpOnly, SameSite=Lax, Secure over HTTPS, strict mode, 30 min idle and 8 hour absolute timeouts |
| Session fixation | Identifier regenerated on every sign-in |
| CSRF | One-time token on every state change, including sign-out |
| Authorisation | Single `require_role()` gate; refusals logged, not silently redirected |
| IDOR | Partner queries scoped by organisation in the SQL, not the interface |
| Business rules | A target must be Under Review before it can be escalated, enforced server-side |
| SQL injection | Prepared statements throughout, `ATTR_EMULATE_PREPARES` off |
| XSS | Output escaped via `h()`; CSP forbids inline script, so all JS is external |
| Rate limiting | Failed sign-ins and report submissions, in database-backed buckets |
| Headers | CSP, HSTS, nosniff, frame-deny, referrer and permissions policy |
| Data minimisation | National IDs masked everywhere except the owner's own panel |
| Privacy | IP addresses stored only as salted hashes |
| CSV safety | Leading `=`, `+`, `-`, `@` neutralised against formula injection |
| Error handling | No stack traces to visitors; everything logged outside the web root |
| Audit | Append-only report and escalation trails, plus a queryable security event log |

Vulnerability reports: `public_html/.well-known/security.txt`.

---

## 6. Platform capabilities

- Public pre-transaction lookup with no sign-in, showing aggregate counts only
- Risk scoring from corroboration, scam category, reported loss and age, so
  triage is evidence-ordered rather than first-in-first-out
- Registry filtering, status filters and pagination
- CSV evidence export, itself logged as a privileged action
- Analyst overview with 30-day loss totals, oldest untriaged age, and a
  breakdown by scam category
- Separate agency referral track (RPNGC Cybercrime Unit, PNGCERT, NCSC)
- `health.php` JSON endpoint for uptime monitoring and container health checks
- Consistent `RPT-` and `ESC-` references across every screen
- Works without JavaScript; the verification screen is progressive enhancement
- Accessibility: skip link, landmarks, table captions, visible focus rings,
  reduced-motion support
- Retention and privacy notice at `privacy.php`
- `tools_backup.sh` takes a consistent backup with `VACUUM INTO` while running

---

## 7. Testing

```bash
php -S 127.0.0.1:8080 -t public_html public_html/router.php &
php tests/run_tests.php http://127.0.0.1:8080
```

56 tests across four areas. Unit tests call the application's functions
directly; system, database and platform tests run over real HTTP with real
sessions and cookie jars. Results are written to `tests/results.json`, and the
runner exits non-zero if anything fails, so it can gate a build.

Two notes for anyone extending the suite. Always `closeCursor()` after a partial
fetch — an open SQLite statement pins a WAL read snapshot, and verification
reads will silently see pre-update state. And ST-17 deliberately exhausts the
shared per-IP login failure bucket, so it clears it afterwards; without that,
every later sign-in from the same host stays locked out for five minutes.

---

## 7a. Operations: cron jobs, environment variables, CI

Four scheduled scripts, all CLI-only (they refuse to run under a web server):

| Script | Cadence | Purpose |
|---|---|---|
| `app/retention_sweep.php` | daily | Anonymizes reports closed over `RETENTION_MONTHS` ago, scrubs their citizen-authored audit notes, prunes expired rate-limit buckets. Idempotent. |
| `tools_backup.sh` | daily | `VACUUM INTO` a timestamped copy under `storage/backups/`. |
| `deploy/restore_test.sh` | weekly | Restores the latest backup into a scratch instance and runs the full test suite against it — proves the backup actually works, not just that a file exists. |
| `app/log_rotate.php` | daily | Gzips `storage/logs/app-*.log` files older than 7 days, deletes anything older than 30. |
| `app/monitor_health.php` | every few minutes | Hits `health.php`; on failure or unreachability, posts an alert to `MONITORING_WEBHOOK_URL` and logs a `security_events` row. |

See `deploy/crontab.example` for ready-to-use cron lines.

Environment variables are documented in `.env.example`. `DPS_NET_STORAGE` and
`DPS_NET_DEBUG` were already in use; `MONITORING_WEBHOOK_URL` and
`HEALTH_CHECK_URL` are new, for `monitor_health.php`.

CI (`.github/workflows/ci.yml`) boots the app with the same built-in PHP
server the test suite already expects, waits for it to accept connections,
runs `tests/run_tests.php` against it, and fails the build on any failure.
Test results are uploaded as a build artifact either way.

---

## Limitations

DPS Net aggregates citizen reports for review. It does not make legal findings
or determinations of guilt, and appearing in the registry is not a criminal
finding. SevisPass, the SMS gateway and partner system integrations are mocked.
Reports are retained for 24 months after closure.

For emergencies, contact RPNGC on **117**.
