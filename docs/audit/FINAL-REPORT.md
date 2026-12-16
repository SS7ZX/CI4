# CV Maker Security and Readiness Audit

## Status

**Verdict: SIAP STAGING dari sisi repository dan CI lokal. Deploy production tetap menunggu validasi target staging nyata.**

The audit used the current working tree. It was already dirty before the audit branch was created, so unrelated pre-existing changes were preserved and are not attributed to this work. No production service, credential, real user record, live database, paid API, SMTP provider, Jooble endpoint, or Ollama runtime was accessed.

## Summary

- Fixed five recorded findings: one framework dependency advisory, one AI PII sanitization gap, password-change session/remember-token invalidation, missing private cache headers on dashboard responses, and missing per-user AI request limits.
- Fixed cross-tab CSRF token staleness by keeping tokens stable across ordinary submissions and synchronizing explicit token rotations with versioned same-origin messages.
- Fixed an autosave reliability mismatch: when CV data saved but job-score recomputation failed, the client now reports the partial failure without marking the CV dirty or retrying the committed write.
- Hardened Ollama SSRF validation with local/private host resolution and added reserved-IP/public-host/path/credential rejection tests.
- Made `/healthz` database-aware and added PostgreSQL row-locking plus domain constraints for payment/job status races.
- Updated Shield to 1.5.0, PHPUnit to 11.5.58, and compatible npm dependencies; the PHPUnit test command explicitly disables coverage because no coverage driver is installed.
- Checked the homepage and registration page at a 517px viewport: no application horizontal overflow, one H1 per page, and visible controls were labeled. Theme and navigation toggles exposed their updated accessible state; CodeIgniter's development toolbar was excluded from app findings.
- Measured compiled assets: app.css 102,944 bytes, Alpine 55,969, HTMX 52,182, cv-builder.js 22,898, and motion-shell.js 14,170. No speculative bundle changes were made.
- Route/access review and bounded upload/payment review did not verify a missing CV owner check, session route guard, or admin payment guard.
- Added an optional Android notification listener for QRIS reconciliation. Its messages are explicitly treated as untrusted candidates; only a human admin's independent review can mark payment paid and unlock a CV download.
- Current Composer and npm dependency audits report no advisories.
- This changed during the 2026-12-14 revalidation: Composer detected two advisories in `masterminds/html5` 2.11.0. The dependency is now locked to 2.13.0; both dependency audits are clean again.
- No production migration, deployment, backup/restore, or external provider behavior is verified.
- Added a repeatable `composer check` and `npm run check` entry point plus a secretless GitHub Actions workflow for CI/staging candidates.
- Completed the automated staging-readiness gate: unified PHP/frontend checks, route inventory, dependency audits, build, and patch validation.

## Findings

| ID | Severity | Summary | Status |
|---|---|---|---|
| DEP-001 | High | CodeIgniter 4.7.5 was affected by four Composer advisories. | Fixed by updating the lockfile to 4.7.7. |
| AI-001 | Medium | AI story redaction missed several common Indonesian personal-data formats. | Fixed with server/browser regression coverage and explicit best-effort warning copy. |
| SEC-001 | Medium | Password reset/change left other active sessions and reset remember-me tokens usable. | Fixed with per-login credential fingerprints, protected-route invalidation, and reset token purge. |
| SEC-002 | Medium | Authenticated dashboard responses were not consistently marked private/no-store. | Fixed by a route-group after-filter; isolated regression verified. |
| AI-002 | Medium | Repeated valid AI generation/refinement requests had no per-user resource limit. | Fixed with a five-token per-user bucket and localized HTML/SSE feedback. |
| PAY-004 | Medium | MacroDroid notifications and a shared secret cannot authenticate an actual DANA settlement. | Mitigated by a review gate: notifications create candidates only; an admin must confirm against DANA before payment is approved. |

See [FINDINGS.md](./FINDINGS.md) for reproduction evidence, affected paths, and regression commands.

The migration-derived ERD is now rendered as standalone, zoomable SVGs—not Mermaid. The overview and field-level authentication, CV, job-search, and payment diagrams are embedded in [ERD.md](./ERD.md), with keys, cascade behavior, and PostgreSQL/SQLite caveats.

## Verification

| Check | Result |
|---|---|
| `npm run build` | Passed after the latest JavaScript changes |
| `node --test tests\javascript\*.test.cjs` | Passed: 52 tests |
| `npm run test:builder` | Passed: 3 focused autosave tests |
| `composer test` (PHPUnit 11.5.58) | Passed: 138 tests, 1,158 assertions after isolating the default-database config test from local environment overrides |
| `npm run build` | Passed after autosave update |
| `composer validate --no-check-publish` | Passed |
| `composer audit --no-interaction` | Passed: no security advisories |
| `npm audit --audit-level=low` | Passed: zero vulnerabilities |
| Targeted PHPStan for `SessionCredentialVersion.php` with CodeIgniter test bootstrap | Passed: no errors |
| PHP syntax for changed auth/filter files | Passed |
| `git diff --check` | Passed; Git emitted only line-ending normalization warnings |
| `composer check` | Available; validates manifest, audits Composer dependencies, runs all PHPUnit tests, and lists routes |
| `npm run check` | Available; builds frontend assets and runs all JavaScript tests |
| GitHub Actions `ci.yml` | Added; PHP 8.2/SQLite and Node 20 setup with dependency, frontend, and application checks |
| `composer check` | Passed; manifest validation, Composer audit, 138 PHP tests/1,158 assertions, and route listing |
| `npm run check` | Passed; frontend build and 52 JavaScript tests |
| PHPStan maximum-level analysis over all of `app/` | Not clean: pre-existing/environment/bootstrap diagnostics remain; no broad baseline was generated |
| PHP-CS-Fixer dry run | Would reformat 223 of 282 app/test PHP files; no mass formatting was applied |

The PHPUnit suite uses SQLite and fakes. It does not validate production PostgreSQL/Supavisor behavior or real concurrent transactions.

## Remaining verification and decisions

- `[PERLU KONFIRMASI]` Real browser multi-tab CSRF synchronization, BFCache, and logout/back-button behavior on target browsers; Node VM tests cover message/version logic only.
- `[PERLU KONFIRMASI]` Live TLS termination, proxy headers, secure cookie attributes, cache/CDN behavior, production error responses, and deployment root isolation.
- `[PERLU KONFIRMASI]` PostgreSQL migrations, RLS policy/role behavior, Supavisor compatibility, concurrency, and backup restoration. Current migrations enable RLS without row policies; application authorization remains essential.
- `[PERLU KONFIRMASI]` SMTP delivery, Jooble API/contract and provider data handling, Ollama model/runtime logging and isolation, and payment operator procedures.
- `[PERLU KONFIRMASI]` AI runtime concurrency/resource limits and abuse monitoring. The application allows a per-user bucket capacity of five generation/refinement requests with continuous refill over 60 seconds; this is not a global concurrency cap.
- `[PERLU KONFIRMASI]` Retention and deletion periods for accounts, soft-deleted CVs, photos, payment proofs, application notes/events, logs, backups, SMTP records, and provider data.
- `[PERLU KONFIRMASI]` Scheduled execution of `php spark jobs:cleanup`, authenticated-editor accessibility and assistive-technology checks, Lighthouse/field performance, and production monitoring.

Use [PRIVACY-DATA-MAP.md](./PRIVACY-DATA-MAP.md), [THREAT-MODEL.md](./THREAT-MODEL.md), [DEPLOYMENT-CHECKLIST.md](./DEPLOYMENT-CHECKLIST.md), and [OPERATIONS-RUNBOOK.md](./OPERATIONS-RUNBOOK.md) for operational follow-up.

## Change handling

No new commit was created. The worktree contains unrelated pre-existing modifications; do not stage whole files without reviewing hunks. The local branch and commits recorded in [PROGRESS.md](./PROGRESS.md) preserve the earlier audit baseline and dependency update.

## Current-session revalidation (2026-12-12)

- `composer check`: passed; 147 PHP tests, 1,231 assertions, one opt-in local Ollama test skipped. Composer validation, dependency audit, and route listing passed.
- `npm run check`: passed; frontend build and 53 JavaScript tests. `npm audit --audit-level=low`: zero vulnerabilities.
- Focused PHPStan analysis of `OllamaCvAiDraftGenerator.php`: no errors after adding response-shape validation and correcting local-host resolution. Whole-app PHPStan remains non-clean and reports 1,000+ diagnostics in this run; output is capped at 1,000.
- Browser verification confirmed the landing-page workflow/cost/FAQ anchors are available on desktop and in the mobile menu and navigate to their matching sections.
- Malformed structured and streamed Ollama envelopes now fail as controlled `invalid_response` cases, covered by two regressions.
- No live external service or production/staging environment was accessed. This revalidation does not change the report's deployment gate or claim an exhaustive security proof.

## Current-session audit and revalidation (2026-12-14)

- `composer audit` initially found two medium advisories affecting `masterminds/html5` 2.11.0 (PKSA-cnsr-z4mf-dxg5 and PKSA-hwqc-tm2g-7g35). Updated the compatible transitive lock to 2.13.0; Composer audit now reports no advisories. `npm audit --audit-level=low` also reports zero vulnerabilities.
- Reviewed the new DANA payment scaffold. A valid HMAC was previously acknowledged with HTTP 202 even though the endpoint did not validate event/order/amount data, persist an event, or update payment status. It now fails closed with HTTP 503; a synthetic correctly signed callback regression verifies this. The webhook CSRF exception is exact-route only.
- Confirmed and fixed SQLite migration rollback leaving DANA columns behind. The SQLite feature test executes `down()`, checks the columns/event table were removed, then restores the migration.
- Clarified in `README.md` that DANA is not a transaction-ready integration, the HMAC scaffold is not verified against the official protocol, and production credentials must not be enabled.
- Moved the browser-notification action and admin notification copy into the Bahasa Indonesia language file and escaped data attributes; JavaScript consumes localized copy rather than embedding user-facing strings.
- Corrected admin payment polling to count all pending rows independently of the 50-row queue cap; a feature regression verifies 51 pending rows report count 51 while the display queue remains capped at 50.
- `composer check`: passed after all changes; 152 PHP tests / 1,249 assertions, with one opt-in Ollama live test skipped. Manifest validation, Composer audit, and route inventory passed.
- `npm run check`: passed; frontend build and 54 JavaScript tests. `npm audit --audit-level=low` found zero vulnerabilities.
- PHP syntax is valid for all 253 files under `app/`; `git diff --check` passed.
- Focused PHPStan for the Ollama generator is clean. Combined analysis of payment controller/service/migration and AI code still reports 92 diagnostics, mostly framework helper/type/bootstrap limitations. Whole-application maximum-level analysis remains non-clean; do not treat static analysis as a clean production gate.
- No production, staging, PostgreSQL, DANA, or live Ollama target was used; DANA integration remains disabled and unimplemented.

## Current-session payment listener continuation (2026-12-14)

- Implemented unique-amount invoice allocation, expiry, listener heartbeat, bounded notification parsing, replay logging, candidate matching, admin reconciliation, and checkout status polling. Manual proof remains available.
- The notification listener is not payment verification: incoming payloads are not signed by DANA, and the package name is user-supplied. Matches stay in `reported` state; unmatched and late notifications remain reviewable. Admin confirmation is required before download access.
- The pre-existing official-provider callback remains fail-closed and separate from the Android listener. Keep `DANA_PAYMENT_ENABLED=false` unless the official integration is implemented and sandbox-verified.
- `composer check`: passed; 156 PHP tests / 1,300 assertions, with one opt-in Ollama test skipped. Composer manifest validation, Composer audit, and route inventory passed.
- `npm run check`: passed; production asset build and all 54 JavaScript tests. `npm audit --audit-level=low`: zero vulnerabilities.
- The timer test now checks the actual named polling interval and callback form; cleanup behavior is covered in the existing client implementation.
- PostgreSQL/Supavisor concurrency, production cache/throttler sharing, real MacroDroid delivery, DANA transaction matching, staging, and deployment remain unverified. Run the deployment checklist before enabling this pathway.
