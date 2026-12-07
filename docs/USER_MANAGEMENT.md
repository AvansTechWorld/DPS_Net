# User Management — DPS Net

DPS Net does not ship an admin UI for provisioning accounts. Identities are
managed in the `sevis_directory` table, which stands in for the real SevisPass
national digital identity integration. This document explains how to add, edit
and deactivate users in the Core edition (SQLite). For Business/Enterprise
editions with an external identity provider, see `docs/ARCHITECTURE.md`.

## Where users live

Table: `sevis_directory`

| Column | Type | Notes |
|---|---|---|
| `national_id` | TEXT (PK) | The identifier the person types at sign-in. Convention: `PNG-ID-XXXX-CTZ` (citizen), `PNG-ID-XXXX-ANL` (analyst), `PNG-ID-XXXX-PTN` (partner). |
| `full_name` | TEXT | Display name. |
| `role` | TEXT | One of `citizen`, `analyst`, `partner`. Enforced by a CHECK constraint. |
| `org` | TEXT (nullable) | Required for `partner` (their organisation name, must match an entry in `partner_orgs()`). NULL for citizens and analysts. |
| `active` | INTEGER | `1` = can sign in, `0` = deactivated. |

## Adding a citizen

```sql
INSERT INTO sevis_directory (national_id, full_name, role, org, active)
VALUES ('PNG-ID-0007-CTZ', 'Grace Mota', 'citizen', NULL, 1);
```

The citizen can then sign in at `verify.php?role=citizen` with `PNG-ID-0007-CTZ`.

## Adding a Triage Officer (analyst)

```sql
INSERT INTO sevis_directory (national_id, full_name, role, org, active)
VALUES ('PNG-ID-2049-ANL', 'John Kila', 'analyst', 'DICT Cyber Coordination', 1);
```

The `org` field is informational for analysts; access is not scoped by it. Use the
same org string as the existing analysts for consistency.

## Adding a Containment Partner

```sql
INSERT INTO sevis_directory (national_id, full_name, role, org, active)
VALUES ('PNG-ID-3397-PTN', 'Linda Tau', 'partner', 'Bank of South Pacific', 1);
```

Important: the `org` value must match one of the entries returned by
`partner_orgs()` in `app/functions.php` (and `config/client.php`), because
escalations are scoped to the partner's organisation in SQL. If you add a new
organisation, add it to `config/client.php` under `partners` and to the
`partner_orgs()` default list.

## Deactivating a user

Never delete a row — audit trails reference the national ID. Instead:

```sql
UPDATE sevis_directory SET active = 0 WHERE national_id = 'PNG-ID-2047-ANL';
```

Deactivated users see the same "not recognised" error as an unknown ID, so
accounts cannot be enumerated.

## Bulk import

For onboarding a batch of users, put the INSERT statements in a file and run:

```bash
sqlite3 storage/dps_net.sqlite < users.sql
```

Or, for a fresh deployment, add the rows to `app/schema.php` in the seed section
so they are created on first run.

## How sign-in works

1. The user enters their National ID at `verify.php?role=...`.
2. `app/auth.php` looks up the ID in `sevis_directory`.
3. If the ID exists, is active, and its role matches the requested portal, a
   session is created. Otherwise a generic "not recognised" error is shown.
4. SevisPass is mocked in this edition — there is no real national identity
   integration. In production, replace the lookup with a call to the SevisPass
   API and provision the local row on first successful authentication.

## Notes

- National IDs are masked everywhere except on the owner's own panel.
- Adding a user does not grant them access to anything beyond their role's portal.
- Partner queries are scoped by `org` in SQL, not in the interface, so a partner
  can never see another organisation's cases even if they tamper with requests.
PHP