# Audit Progress

## Current state

- Branch: `audit/hardening-20261208`.
- Current phase: Phase 1 in progress; the dependency advisory is fixed and verified.
- Worktree was already dirty before the audit began. The branch carries those existing changes; they are not attributed to this audit.
- No production services, credentials, user data, or paid APIs were accessed.

## Phase 0 — Baseline

### Completed

- Read the existing audit state: `docs/audit/PROGRESS.md` did not exist.
- Created the audit branch without resetting or cleaning the existing worktree.
- `composer install --no-interaction --prefer-dist`: passed; lock file was installable and no packages changed.
- `npm ci --no-audit --no-fund`: passed; npm warned that `@parcel/watcher` install scripts were not approved.
- `composer audit --no-interaction`: failed as expected; `codeigniter4/framework` is locked at 4.7.5 and has four advisories affecting versions `<4.7.6`. See `FINDINGS.md`.
- `npm audit --audit-level=low`: passed; zero vulnerabilities.
- `npm run build`: passed.
- `node --test tests/javascript/*.test.cjs`: passed, 48 tests, 0 failures.
- `php -d extension=php_sqlite3.dll vendor\bin\phpunit --no-coverage`: passed, 131 tests and 1,029 assertions. PHP emitted a duplicate SQLite module warning because the extension is already enabled; the test process still passed.
- PHP syntax validation: passed for 246 PHP files under `app/`.
- `php spark routes`: completed; the registered route inventory is summarized in `ROUTE-MATRIX.md`.
- Read-only security reviewer: no application vulnerability was verified in its bounded review. It noted that the pre-existing dirty worktree prevents attribution to a clean baseline.
- `composer audit` is the authoritative dependency evidence for the framework advisory; this audit does not claim that a vulnerable framework path is reachable in the application.

### Tooling unavailable at baseline

- PHPStan, PHP-CS-Fixer, and PHPCS are not installed or declared in the project.
- `gitleaks` and `trufflehog` are not installed. A bounded repository/history secret scan remains open for Phase 1.
- Coverage was not measured. No coverage driver is available; `--no-coverage` was used for the passing PHPUnit result.

### Not verified

- No live Supabase/PostgreSQL, SMTP, Ollama, Jooble, payment, or production environment was contacted.
- Migration up/down and production Supavisor compatibility have not been verified against a live PostgreSQL instance.
- No production deployment, active user base, or real-world product outcomes are claimed.
- Jooble's API contract remains unverified against official documentation and active credentials.
- `package.json` invokes Tailwind CLI; do not describe the current build as Vite without new repository evidence.

## Phase 1 — Security audit

### Completed

- Fixed `DEP-001` by updating `codeigniter4/framework` from v4.7.5 to v4.7.7. The existing `composer.json` constraint remains unchanged.
- Post-update `composer audit --no-interaction`: passed; no security vulnerability advisories found.
- `composer validate --no-check-publish`: passed.
- Post-update PHPUnit: passed, 131 tests and 1,029 assertions.
- Post-update JavaScript tests: passed, 48 tests.
- Post-update PHP syntax validation: passed for 246 application PHP files.
- The read-only route review found no missing route authentication, CV ownership, or admin-role check. See `ROUTE-MATRIX.md`; this does not replace dedicated cross-user feature tests.

### Remaining

- Continue with targeted security tests for authentication/session behavior, IDOR across CV/job/payment resources, CSRF/HTMX, output encoding/PDF, file handling, payment state transitions, AI/SSRF/streaming, Jooble data minimization, headers/error disclosure, secrets, database lifecycle, and service-worker privacy.
- Resolve or document availability gaps for PHPStan, coding-style tools, and secret scanning.
- Do not claim a full security audit until these checks and regression tests are complete.

## Open findings

- No application-level security finding is verified by the bounded read-only review so far. The broader Phase 1 checks remain incomplete.

## Decisions and assumptions

- Existing worktree edits are preserved. Do not stage or commit unrelated/pre-existing changes.
- Any code change must be narrow, regression-tested, and must not alter pricing or product behavior.
- External integrations will be tested only with local fakes unless the user provides an explicitly approved non-production environment.
- Where a live dependency or credential is required, report `[PERLU KONFIRMASI]`.

## Commands run and outcomes

| Command | Outcome |
|---|---|
| `composer install --no-interaction --prefer-dist` | Passed; no package changes |
| `npm ci --no-audit --no-fund` | Passed; install-script approval warning for `@parcel/watcher` |
| `composer audit --no-interaction` | Failed; four advisories for CodeIgniter 4.7.5 |
| `composer update codeigniter4/framework --with-dependencies --no-interaction --prefer-dist` | Updated framework from 4.7.5 to 4.7.7 |
| Post-update `composer audit --no-interaction` | Passed; no advisories |
| `composer validate --no-check-publish` | Passed |
| Post-update PHPUnit | Passed; 131 tests, 1,029 assertions |
| Post-update JavaScript suite | Passed; 48 tests |
| Post-update PHP syntax validation | Passed; 246 files |
| `npm audit --audit-level=low` | Passed; zero vulnerabilities |
| `npm run build` | Passed |
| `node --test tests/javascript/*.test.cjs` | Passed; 48 tests |
| `php -d extension=php_sqlite3.dll vendor\bin\phpunit --no-coverage` | Passed; 131 tests, 1,029 assertions |
| PHP `-l` across `app/` | Passed; 246 files |
| `php spark routes` | Passed; inventory captured in `ROUTE-MATRIX.md` |
| PHPStan / PHP-CS-Fixer / PHPCS availability check | Unavailable |
| Gitleaks / TruffleHog availability check | Unavailable |

## Next actions

1. Add targeted authorization and privacy regression tests using the repository test harness and fakes.
2. Continue Phase 1 and record each verified issue and its test evidence.
3. Add analysis/test tooling only when its required baseline is clear; do not contact production services.
