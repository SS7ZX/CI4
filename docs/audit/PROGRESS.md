# Audit Progress

## Current state

- Branch: `audit/hardening-20261208`.
- Current phase: bounded local audit and local follow-up hardening complete; dependency, AI PII, AI request-limit, session invalidation, private response-cache, and cross-tab CSRF issues have regression coverage. Production/browser/concurrency checks remain unverified.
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

- PHPStan and PHP-CS-Fixer were absent at baseline and have now been added as development dependencies with local configuration. PHPCS remains unavailable.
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
- A second bounded read-only review of uploads, manual payment, and download gating did not verify an application vulnerability. This is not exhaustive proof of safety.
- Fixed `AI-001`: server-side and browser-preview PII detection now include NIK/long numeric identifiers, common URL forms, Indonesian spoken digit sequences, and `Gang/Gg.` and RT/RW address forms. UI wording explicitly says detection can be incomplete.
- Regression-first evidence: the synthetic privacy test failed before the fix on a NIK value; the browser-preview test failed before the UI update on the same synthetic categories. Both pass after the change. A fake HTTP client also asserts the synthetic values are absent from the local AI payload.
- Targeted `vendor\bin\phpstan analyse app\Services\CvAiSanitizer.php --no-progress --error-format=table`: passed at configured maximum level with no errors.
- Full PHPStan at `level: max` currently reports 6,603 diagnostics across the application in the default analysis run. Using the CodeIgniter test bootstrap reduces this to 3,231 but causes test-environment assumptions in analysis. No generated baseline was accepted because it would conceal a large unreviewed backlog.
- PHP-CS-Fixer dry run reports 223 of 282 app/test PHP files would change under `@auto`; no broad formatting was applied because most changes are unrelated and the worktree was already dirty. PHPCS remains unavailable.
- A redacted regex scan of tracked source and Git history found zero literal-secret candidates. `.env` values were excluded and never printed; this is not equivalent to a dedicated secret scanner.
- Jooble flow inspection is supported by existing fake-provider tests for consent gating, query minimization, and provider error handling. Live Jooble contract remains unverified.
- Added per-login credential fingerprints and a protected-route filter so password reset/change invalidates other sessions on their next dashboard request. Password reset also revokes all remember-me tokens for that user.
- Regression-first evidence: `testPasswordResetInvalidatesOtherAuthenticatedSessions` first reproduced continued access through a second session, then passed after the filter was added. It also checks remember-me token revocation. Password-change coverage now verifies the same stale-session rejection.
- Focused post-change auth suites: 16 tests and 131 assertions pass (`PasswordResetTest.php` and `DashboardAccessTest.php`, `--no-coverage`).
- Verified dashboard pages lacked `private, no-store` after clearing a prior login response's reused test-header state. Added `Cache-Control: private, no-store` to the dashboard group's after-filter and the isolated regression now passes.
- Added repository-grounded privacy data map, threat model, deployment checklist, and operations runbook under `docs/audit/`.
- Final local suite after session/cache changes: 133 PHP tests / 1,049 assertions and 49 JavaScript tests pass. Composer and npm audits are clean. Frontend build passed after the latest JavaScript source update.
- Targeted PHPStan check for `SessionCredentialVersion.php` passes with the CodeIgniter test bootstrap. The global app configuration still has environment/bootstrap-related PHPStan diagnostics; no baseline was generated.
- Fixed the cross-tab CSRF stale-token race: tokens remain stable across ordinary submissions; explicit hash changes receive monotonically increasing session versions; unsafe responses return the current token/version; `BroadcastChannel` updates form fields and CV-builder state; BFCache pages request rather than publish their cached token. Feature and JavaScript tests cover response-token equality, cross-tab updates, stale-version rejection, and BFCache restoration. Actual browser behavior remains unverified.
- Added a shared per-user AI generation/refinement token bucket (capacity five, 60-second refill) after input, consent, and redaction checks. Both regular form and SSE paths return localized rate-limit feedback. A regression proves refinement is denied after five successful generations without calling the generator.
- Re-reviewed payment, job-consent, and PDF flows. Payment approval remains conditional on pending state; proof submission rechecks inside a transaction and has a unique CV constraint. SQLite tests cover the ordinary flow, but true concurrent database races are unverified. Consent revocation transactionally disables search and removes saved matches; an already-started outbound provider request cannot be recalled. PDF renderer keeps remote resources, PHP, and JavaScript disabled.
- Latest complete local suites after these changes: 136 PHP tests / 1,068 assertions and 51 JavaScript tests pass. Asset build and Composer/npm audits pass. The environment has no coverage driver; PHPUnit uses SQLite and fakes.
- Updated CodeIgniter Shield to 1.5.0, PHPUnit to 11.5.58, and semver-compatible npm packages. Composer and npm dependency audits remain clean.
- Fixed the autosave partial-success case: if CV persistence succeeds but job-score recomputation fails, the UI now explains that the CV is saved, clears its dirty state, and does not retry the committed write. Added a focused JavaScript regression.
- Latest complete verification: `composer test` passes 136 tests / 1,126 assertions; all 52 JavaScript tests pass; the production asset build, Composer validation, and dependency audits pass. `composer test` disables coverage because this environment has no coverage driver.
- Manual responsive checks on the homepage and registration page at 517px found no app horizontal overflow, a single H1, and labeled visible controls. Theme and menu toggles updated their accessible state; development-toolbar controls were excluded.
- Measured compiled asset sizes: app.css 102,944 bytes, Alpine 55,969, HTMX 52,182, cv-builder.js 22,898, and motion-shell.js 14,170. No optimization was justified by these local measurements; Lighthouse and field performance remain unverified.

### Remaining validation (not verified in this environment)

- Authenticated-editor/assistive-technology accessibility, browser-level multi-tab CSRF behavior, live PDF rendering/browser output, true concurrent payment requests, AI runtime load/concurrency, provider behavior after an in-flight consent revoke, production proxy/header behavior, and live retention/restore procedures remain unverified.
- Full PHPStan maximum-level analysis and broad formatter cleanup remain outside the bounded change scope; no baseline or mass-format was applied.
- Do not describe this result as an exhaustive audit, production certification, or deployment approval.

## Open findings

- Fixed findings: `DEP-001`, `AI-001`, `AI-002`, `SEC-001`, `SEC-002`. Cross-tab CSRF token synchronization is a separately documented reliability hardening.
- Residuals are listed in `THREAT-MODEL.md` and `DEPLOYMENT-CHECKLIST.md`; no unreviewed full-app vulnerability claim is made.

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
| `node --test tests/javascript/*.test.cjs` | Passed; 49 tests after privacy regression addition |
| `php -d extension=php_sqlite3.dll vendor\bin\phpunit --no-coverage` | Passed; 131 tests, 1,029 assertions |
| Latest `php vendor\bin\phpunit --no-coverage` | Passed; 133 tests, 1,049 assertions |
| Focused auth suites | Passed; 16 tests, 131 assertions |
| Focused dashboard cache-header test | Passed after first reproducing missing `no-store` |
| Latest JavaScript suite | Passed; 49 tests |
| Latest `npm run build` | Passed after versioned CSRF synchronization changes |
| Latest `node --test tests\javascript\*.test.cjs` | Passed; 51 tests |
| Latest `php vendor\bin\phpunit --no-coverage` | Passed; 136 tests, 1,068 assertions |
| `composer update codeigniter4/shield --with-all-dependencies --no-interaction --prefer-dist` | Updated Shield from 1.4.1 to 1.5.0 |
| `composer update phpunit/phpunit --with-all-dependencies --no-interaction --prefer-dist` | Updated PHPUnit from 10.5.66 to 11.5.58 |
| `npm update --no-audit --no-fund` | Updated semver-compatible npm dependencies; install-script approval warning for `@parcel/watcher` |
| `composer test` | Passed; PHPUnit 11.5.58, 136 tests, 1,126 assertions |
| `npm run test:builder` | Passed; 3 autosave tests |
| `node --test tests\javascript\*.test.cjs` | Passed; 52 tests |
| `npm run build` | Passed after autosave client update |
| `composer validate --no-check-publish` | Passed |
| Latest `composer audit` and `npm audit` | Passed; no advisories |
| Focused CSRF and AI workflows | Passed; 20 tests, 170 assertions |
| Focused payment, job-consent, and PDF workflows | Passed; 16 tests, 256 assertions |
| `composer audit --no-interaction` | Passed; no security advisories |
| `npm audit --audit-level=low` | Passed; zero vulnerabilities |
| `git diff --check` | Passed; Git emitted only line-ending normalization warnings |
| Latest dependency audits | `composer audit` and `npm audit` report no advisories |
| Latest AI unit tests | Passed; 15 tests, 47 assertions |
| Latest focused browser PII tests | Passed; 2 tests |
| PHP `-l` across `app/` | Passed; 246 files |
| `php spark routes` | Passed; inventory captured in `ROUTE-MATRIX.md` |
| PHPStan maximum level, whole `app/` | Not clean; 6,603 diagnostics without framework test bootstrap |
| PHPStan maximum level, changed sanitizer | Passed; no errors |
| PHP-CS-Fixer dry run | Not clean; 223 of 282 app/test files would be reformatted; no mass formatting performed |
| Redacted secret regex scan (tracked files and Git history) | Zero literal-secret candidates; `.env` excluded |
| Bounded read-only security reviews | No confirmed upload/payment/access-control issue; one AI PII detection gap fixed |

## Current-session revalidation (2026-12-09)

- The first `composer test` run failed because the CLI PHP process did not load the installed SQLite3 extension; all 70 errors reported that same missing extension, rather than distinct test failures.
- Confirmed `php_sqlite3.dll` is installed. Running PHPUnit with the extension explicitly loaded passed: 136 tests and 1,128 assertions.
- Updated the Composer test script to load SQLite3 for the test process without modifying global `php.ini`. The resulting `composer test` command passed: 136 tests and 1,128 assertions.
- `composer validate --no-check-publish` passed. `git diff --check` passed with only existing Git line-ending normalization warnings.
- The full JavaScript suite passed (52 tests), `npm run build` passed, and Composer/npm audits reported no advisories during this session.
- Corrected the operations runbook's AI quota statement and synchronized the published PHP assertion count. No production service, database, external provider, or credential was accessed.
- Added `.editorconfig`, `.gitattributes`, `.github/workflows/ci.yml`, `composer check`, and `npm run check`.
- The unified `composer check` passed: manifest validation, Composer audit, 136 tests/1,128 assertions, and route inventory.
- The unified `npm run check` passed: production asset build and 52 JavaScript tests.
- Live HTTP browser validation remains blocked on this machine because the active PostgreSQL database configuration requires the `pgsql` PHP extension, while the local PHP runtime provides only PDO SQLite. No database or external provider was changed.
- Added SSRF regression coverage for Ollama: public/reserved hosts, credentialed URLs, and non-root paths are rejected; direct loopback/private addresses and approved local hostnames are allowed.
- `/healthz` now validates database connectivity and returns `503` without PII if the query fails.
- Payment submission/review transactions now use PostgreSQL `FOR UPDATE` locking and pending-status conditional updates.

## Next actions

1. Keep browser, concurrency, live-infrastructure, retention, and restore limitations explicit in the final report and deployment gate.
2. Obtain an explicitly approved non-production target before any live integration validation.

## Current-session closeout (2026-12-09)

- Added [ERD.md](./ERD.md) with a visual overview and standalone field-level SVGs (not Mermaid) covering all 30 logical application and Shield tables, columns, keys, cardinalities, cascades, database checks, and PostgreSQL/SQLite differences. It explicitly distinguishes database-enforced relationships from JSON/config-backed logical associations and records the lack of PostgreSQL RLS policies.
- Re-ran `npm run check`: production asset build and all 52 JavaScript tests passed.
- The first `composer check` exposed an environment-dependent unit test: local `database.default.*` overrides changed the configured PostgreSQL driver to SQLite. The test only intends to assert repository defaults, so it now temporarily removes those known override keys and restores the original process, `$_ENV`, and `$_SERVER` values in `finally`; it does not inspect or output their contents.
- Re-ran `composer check`: Composer validation and audit passed; PHPUnit passed with 138 tests and 1,158 assertions; route inventory completed. PHP still emits a harmless warning that SQLite is already loaded by this machine's PHP configuration.
- `git diff --check` passed; Git emitted only existing line-ending normalization warnings.
- No production/staging database, `.env` contents, credentials, or external provider were accessed. PostgreSQL DDL, RLS policy behavior, migration execution, and concurrent transactions remain unverified against a live PostgreSQL target.

## Current-session revalidation (2026-12-12)

- The worktree was already dirty before this revalidation. Existing feature/audit changes were preserved; no production or staging service, credential, user data, paid provider, or live database was accessed.
- Updated the landing-page navigation with localized anchors for workflow, download cost, and FAQ. The price section now exposes the `#biaya` destination. Browser checks confirmed the desktop cost link and the mobile FAQ link reach their matching sections.
- Audited the Ollama generator's response typing. It now validates string-keyed response records before reading nested fields, rejects malformed structured/stream envelopes through the normal `invalid_response` path, and uses PHP's available `gethostbynamel()` resolver to pin approved hostnames to validated local IPv4 addresses. This runtime exposes no `getaddrinfo()` function.
- Added regression cases for malformed structured and streamed Ollama message envelopes. `CvAiTest` passes with 24 tests and 135 assertions; focused PHPStan analysis of `OllamaCvAiDraftGenerator.php` reports no errors.
- `composer check` passed: manifest validation, Composer audit, 147 PHP tests / 1,231 assertions, and route inventory. One optional live Ollama integration test was skipped because `CV_AI_LIVE_TEST` was not enabled. The local PHP CLI reports a duplicate SQLite module warning; tests still pass.
- `npm run check` passed: production asset build and 53 JavaScript tests. `npm audit --audit-level=low` reported zero vulnerabilities. `git diff --check` passed.
- Whole-application maximum-level PHPStan remains non-clean: this run found 1,000+ diagnostics and the formatter capped output at 1,000. No baseline or broad suppressions were introduced. The focused changed AI generator is clean.
- Live Ollama behavior, PostgreSQL/Supavisor concurrency, production TLS/proxy/cache behavior, real multi-tab browser behavior, provider contracts, backup/restore, retention, and deployment remain unverified.

## Current-session audit (2026-12-14)

- The worktree had additional payment/DANA and browser-notification changes. They were reviewed in place; unrelated files and the untracked zero-byte `database.db` were preserved.
- `composer audit` found two medium advisories affecting locked `masterminds/html5` 2.11.0. Updated the compatible lockfile to 2.13.0; Composer audit is now clean. npm audit is clean.
- DANA's valid-signature callback previously returned HTTP 202 without processing the event. It now returns 503 until the official event/order/amount verification and payment state transition are implemented. The exact callback path is the only CSRF exception. README documents that DANA is a scaffold, must stay disabled, and is not production-ready.
- Fixed `AddDanaPaymentIntegration::down()` so it drops its added columns on SQLite as well as PostgreSQL. Added a feature regression that performs down/check/up on the isolated SQLite test database.
- Moved notification prompt and admin notification strings into `app/Language/id/Payments.php`, escaped into payment page data attributes, and added a JS regression that prevents hardcoded user-facing notification copy.
- Admin notification polling previously derived its count from the UI query capped at 50. It now uses an independent count query; a regression inserts 51 pending rows and verifies `pending_count=51` while the admin queue remains capped at 50.
- Focused `CvPaymentTest`: 7 tests / 42 assertions passed. Final `composer check`: 152 PHP tests / 1,249 assertions passed with one opt-in Ollama test skipped; manifest validation, Composer audit, and route listing passed. `npm run check`: asset build and 54 JavaScript tests passed. `npm audit`: zero advisories. PHP syntax scan: 253 application files valid; `git diff --check` passed.
- Focused PHPStan for `OllamaCvAiDraftGenerator.php` is clean. The combined payment/controller/migration run reports 92 findings due to absent CodeIgniter helper/bootstrap stubs; the whole application PHPStan check remains non-clean and no baseline/suppression was added.
- No live DANA/Ollama, PostgreSQL, staging/production, external provider, or private user data was accessed. DANA protocol compatibility and production DB/deployment behavior remain unverified.

## Current-session payment listener continuation (2026-12-14)

- Fixed the JavaScript polling regression assertion to match the named `statusTimer` interval and its callback; it no longer assumes the removed inline `setInterval` expression.
- Updated the route matrix, deployment checklist, findings, and final report to document the Android listener as a candidate-only source. Admin confirmation against DANA remains required before invoice approval/download access.
- `composer check`: passed, including Composer validation/audit and route inventory; PHPUnit passed with 156 tests / 1,300 assertions, one opt-in Ollama test skipped. PHP CLI emitted a duplicate `sqlite3` module warning.
- `npm run check`: passed with a production asset build and 54 JavaScript tests. `npm audit --audit-level=low` found zero vulnerabilities.
- No production/staging deployment, live DANA/MacroDroid device test, or PostgreSQL/Supavisor concurrency test was performed. Shared-cache operation and migration behavior still require target-environment verification.
