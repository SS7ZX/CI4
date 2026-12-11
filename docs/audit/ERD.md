# Entity Relationship Diagram

Untuk paket UML yang mencakup use case, sequence, state, component, deployment, class, activity, dan ERD logis, lihat [UML-COMPREHENSIVE.md](./UML-COMPREHENSIVE.md).

Visual interaktif dengan tab arsitektur, alur utama, lifecycle, dan ERD ringkas tersedia di [folder visual UML](./uml-visual/). State tampilan canvas disimpan sebagai artefak workspace di folder ini.

## Paket visual UML SVG

- [Use case diagram](./uml-visual/uml/use-case.svg)
- [Arsitektur dan component overview](./uml-visual/uml/overview.svg)
- [Sequence detail: CV, AI, jobs, payment](./uml-visual/uml/sequences.svg)
- [State machine: CV, payment, match, aplikasi](./uml-visual/uml/states.svg)
- [Deployment dan trust boundaries](./uml-visual/uml/deployment.svg)
- [Key class diagram](./uml-visual/uml/classes.svg)

## Scope and source of truth

This ERD describes the logical schema created by the current application migrations and the installed CodeIgniter Shield 1.5.0 migration. It is derived from source, not introspected from a live database. No production or staging database was accessed.

- Database names below are logical names. A configured `DBPrefix` is applied at runtime.
- The PostgreSQL types are shown where the migration supports both PostgreSQL and SQLite. SQLite substitutes include UUIDs stored as `VARCHAR(36)`, JSON/JSONB stored as `TEXT`, booleans stored as integers in several tables, and timestamps stored as `DATETIME`.
- `PK`, `FK`, and `UK` denote primary, foreign, and unique keys. Other indexes and checks are described after the diagram.
- For readability, the diagram omits column lengths, nullability, and default expressions; the migration files listed below are authoritative for those declarations. Physical schema can also differ if a deployment has schema drift.
- Shield-owned tables and fields reflect the dependency's migration and the configured names in `app/Config/Auth.php`.
- Framework migration bookkeeping and filesystem/session/cache data are not application domain tables and are excluded.

## Visual schema diagrams

These are standalone, zoomable SVG diagrams—not Mermaid. The overview groups all 30 tables; the following domain diagrams show every table's fields and mark foreign-key destinations inside the cards. Dashed boxes are context tables whose full fields appear in another diagram.

### System overview

![CV Maker ERD overview: all 30 tables grouped by authentication, CV builder, job search, and payments](./erd/overview.svg)

[Open overview SVG at full size](./erd/overview.svg)

### Authentication and identity

![Authentication schema: Shield users, identities, remember tokens, groups, permissions, and login-attempt records](./erd/authentication.svg)

[Open authentication SVG at full size](./erd/authentication.svg)

### CV builder and content

![CV builder schema: CV master and all profile, content, and section tables with foreign-key relationships](./erd/cv-builder.svg)

[Open CV builder SVG at full size](./erd/cv-builder.svg)

### Job search and application tracking

![Job-search schema: preferences, dictionaries, cache, postings, matches, refresh logs, and application tracking](./erd/jobs.svg)

[Open job-search SVG at full size](./erd/jobs.svg)

### Download payments

![Payment schema: payer, optional reviewer, CV relation, payment fields, and ownership invariant](./erd/payments.svg)

[Open payments SVG at full size](./erd/payments.svg)

`AUTH_LOGINS.user_id` and `AUTH_TOKEN_LOGINS.user_id` are intentionally indexed but do not have foreign keys: Shield retains authentication-attempt records for audit even if an account is deleted. They are therefore not connected as referential relationships in the diagram.

## Keys, constraints, and relationship details

### Application constraints

- Every CV has one owner (`cvs.user_id -> users.id`); deleting a user cascades to their CVs.
- All CV child tables cascade on CV deletion. `cv_profiles.cv_id` is unique, so a CV can have at most one profile; other CV child rows are one-to-many.
- Each CV has at most one `job_preferences` row.
- `job_matches` enforces uniqueness of `(cv_id, job_posting_id)`. A posting may match many CVs.
- `job_application_trackers.match_id` is nullable and unique: a tracker can be standalone or reference at most one match, and a match can be linked by at most one tracker. Deleting a match sets `match_id` to null; deleting its CV cascades to the tracker.
- Each CV has at most one `cv_download_payments` row. Payment `user_id` and `reviewed_by` reference users; deleting the payer cascades the payment, while deleting the reviewer sets `reviewed_by` to null.
- A payment's `user_id` should be the owner of its `cv_id`, but those two values are not tied together by a composite database constraint. The service layer must continue enforcing that invariant.
- `job_query_cache.posting_ids` is JSON and has no foreign-key relationship to `job_postings`. The skills/title dictionaries are lookup data and are not linked by database foreign keys.
- Group names and permission keys are stored as strings in Shield assignment tables; their definitions live in Shield configuration, not relational lookup tables.

### Unique indexes and PostgreSQL checks

- Shield: `users.username`, `auth_remember_tokens.selector`, and `(auth_identities.type, auth_identities.secret)` are unique.
- The application adds a PostgreSQL partial unique index on normalized email-password secrets (`lower(btrim(secret))` for `type = 'email_password'`).
- Application unique keys: profile and preference `cv_id`; dictionary canonical values; cache `query_hash`; posting `dedupe_hash`; match `(cv_id, job_posting_id)`; tracker `match_id`; payment `cv_id`.
- PostgreSQL-only checks limit payment status to `pending|approved|rejected`, payment amount to non-negative, job-match score to null or 0–100, match status to `new|saved|hidden`, and application status to `not_applied|applied|interviewing|offer|rejected|withdrawn`.
- Indexes also cover common owner, status, expiry, sort-order, category, family, and timestamp lookups. PostgreSQL adds full-text and trigram indexes for job-posting search.

### Security and operational caveats

- PostgreSQL migrations enable Row-Level Security on several Shield and application tables, but this repository defines no row policies. RLS must not be treated as owner isolation; the application authorization and owner-scoped queries remain essential.
- PostgreSQL-only indexes, checks, generated search columns, and `FOR UPDATE` behavior were not exercised against a live PostgreSQL/Supavisor deployment during this audit. SQLite feature tests do not establish production DDL or concurrency behavior.
- `job_postings` and `job_query_cache` are provider/cache data; `job_refresh_log.error` is operational text and should not be used to store CV content, credentials, or raw provider secrets.
- CV deletion is soft deletion (`cvs.deleted_at`) in the application flow. Database cascades apply to physical deletion only; soft deletion alone does not remove child rows, photos, payments, or tracker data.
- Physical photo/payment proof files, sessions, application cache, and static theme files are not database entities. See [PRIVACY-DATA-MAP.md](./PRIVACY-DATA-MAP.md) for their storage and retention notes.

## Migration sources

- Application schema: `app/Database/Migrations/2026-10-16-050000_CreateCvTables.php`
- Job preferences and dictionaries: `app/Database/Migrations/2026-10-19-010000_CreateJobMatchingPreferencesAndDictionaries.php`
- Search cache, postings, refreshes, and matches: `app/Database/Migrations/2026-10-19-020000_CreateJobSearchTables.php`
- Match scoring fields: `app/Database/Migrations/2026-10-19-030000_AddScoresToJobMatches.php`
- Application trackers and events: `app/Database/Migrations/2026-10-19-040000_CreateJobApplicationTracking.php`
- Download payments: `app/Database/Migrations/2026-10-20-010000_CreateCvDownloadPayments.php`
- Normalized authentication email index: `app/Database/Migrations/2026-11-21-092000_NormalizeAndProtectAuthEmails.php`
- PostgreSQL domain checks: `app/Database/Migrations/2026-12-09-030000_AddDomainChecks.php`
- Authentication schema: installed Shield migration `vendor/codeigniter4/shield/src/Database/Migrations/2020-12-28-223112_create_auth_tables.php`
