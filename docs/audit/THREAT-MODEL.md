# Threat Model and Architecture Notes

## Scope

This is a repository-grounded, non-exhaustive threat model. The worktree was already modified before this audit. Findings refer to the current working tree, and live infrastructure was not accessed.

## System outline

```text
Browser
  ├─ CodeIgniter 4 routes/controllers and localized PHP views
  ├─ Alpine.js / HTMX / local compiled assets / service worker
  └─ Session cookie + CSRF token
         │
         ├─ PostgreSQL (configured default; environment may override)
         ├─ Local filesystem: sessions, photos, payment images, PDF font/cache files
         ├─ Optional local Ollama endpoint (AI drafting, explicit consent)
         ├─ Optional Jooble API (job-query terms, explicit search consent)
         └─ Optional SMTP (reset and payment notifications)
```

The browser-facing application owns input validation, authentication, authorization, consent gates, and HTML/PDF rendering. CV ownership checks are implemented in application services/controllers. PostgreSQL RLS is enabled for several tables without policies and must not be treated as user-level isolation.

## Assets

- Account credentials, password-reset links, and authenticated sessions.
- CV identity/contact data and career history.
- Private uploaded photos and payment proof images.
- Search preferences, consent state, job matches, application notes/events.
- Admin review capability and the configured static payment QR.
- SMTP, database, Jooble, and Ollama configuration secrets.

## Trust boundaries and actors

- **Unauthenticated internet client:** can reach public metadata and authentication/reset routes; may submit malformed or high-volume requests.
- **Authenticated user:** can modify only owned CV/workflow records through reviewed owner-scoped paths; can provide arbitrary CV text and job preferences.
- **Payment administrator:** can access the admin queue, payment QR management, proofs, and review transitions.
- **Third-party provider:** SMTP and Jooble receive data required by their flows; local Ollama is treated as an external process boundary even when hosted on the same machine/network.
- **Hosting operator:** controls filesystem permissions, process isolation, database credentials/policies, TLS termination, logs, backups, and scheduled commands.

## Main controls observed

- Explicit route definitions; dashboard route group applies Shield session authentication and the credential-version filter.
- Global CSRF protection for unsafe requests; ordinary requests keep a stable session token to avoid cross-tab rotation races. Explicit token changes are versioned server-side and synchronized with same-origin `BroadcastChannel` messages; login/register/reset paths have Shield throttling.
- CV owner scoping and admin checks are present in reviewed service/controller paths.
- Uploaded photos/payment images are size/type/dimension validated, stored outside the public directory, and served through authenticated routes.
- PDF rendering disables remote assets, PHP, and JavaScript and uses a repository-root chroot.
- AI runtime host validation permits local/private hosts only; redirects are disabled, input/output are bounded, and generated text is validated/grounded against user-provided facts.
- Search requires recorded consent, minimizes outbound query fields, uses per-user daily and per-CV cooldown limits, and removes matches on revocation.
- Dashboard responses use `private, no-store`; the service worker only caches static assets and the public offline shell.
- Dependency audits currently report no Composer or npm advisories.

## Findings and residual risk

See [FINDINGS.md](./FINDINGS.md) for issue evidence and status.

- `DEP-001`, `AI-001`, `AI-002`, `SEC-001`, and `SEC-002` are fixed with regression evidence.
- AI generation and summary refinement share a five-token per-user bucket with a 60-second refill window. This does not replace global runtime concurrency, CPU/GPU, memory, or network controls; multiple accounts can each use their own allowance.
- CSRF cross-tab synchronization and stale-version rejection have JavaScript VM regression coverage, but have not been verified in a real browser. BFCache restoration requests the newest known version instead of publishing its cached token.
- Search consent revocation uses database locking to prevent subsequent match persistence, but an already-started outbound provider request cannot be recalled. The outbound query excludes direct identity fields.
- Expired job posting/cache cleanup is implemented as `jobs:cleanup`; whether an operator schedules it is unverified.
- RLS has no row policies. Application authorization and correct database credentials remain critical.
- Live TLS/proxy behavior, PostgreSQL/Supavisor compatibility, SMTP, Jooble, Ollama operational retention, backup/restore, and hosting file isolation are unverified.

## Abuse cases to retain in regression coverage

1. Change/reset a password while another session is active; confirm the stale session is redirected on its next protected request.
2. Read another user's CV, photo, payment proof, job preferences, and application tracker; each request must be denied without exposing existence unnecessarily.
3. Submit malformed image content, oversized dimensions, traversal-like filenames, and unsupported MIME types; no file should become publicly reachable.
4. Revoke job-search consent while a refresh is in flight; no match should persist after revocation commits.
5. Send crafted HTML, URLs, CSS, and long text through CV fields; HTML and PDF output must not execute remote or embedded active content.
6. Submit AI stories containing synthetic identifiers and prompt-injection text; review, consent, validation, and transient-save boundaries must hold.
7. Exercise reset-token expiry, single use, account-enumeration responses, and competing reset requests with local fixtures only.
