# Audit Progress

## Current state

- Branch: `audit/hardening-20261208`.
- Current phase: Phase 0 complete; Phase 1 dependency finding is next.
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

## Open findings

- `DEP-001` — CodeIgniter framework 4.7.5 is below the security-advisory fixed version 4.7.6.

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
| `npm audit --audit-level=low` | Passed; zero vulnerabilities |
| `npm run build` | Passed |
| `node --test tests/javascript/*.test.cjs` | Passed; 48 tests |
| `php -d extension=php_sqlite3.dll vendor\bin\phpunit --no-coverage` | Passed; 131 tests, 1,029 assertions |
| PHP `-l` across `app/` | Passed; 246 files |
| `php spark routes` | Passed; inventory captured in `ROUTE-MATRIX.md` |
| PHPStan / PHP-CS-Fixer / PHPCS availability check | Unavailable |
| Gitleaks / TruffleHog availability check | Unavailable |

## Next actions

1. Update CodeIgniter to a non-advisory version permitted by the existing `^4.7` constraint.
2. Re-run dependency audit, build, PHP lint, JavaScript tests, and PHPUnit.
3. Begin remaining security and reliability audits using fakes and targeted regression tests.
