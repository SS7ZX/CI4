# Deployment Checklist

This checklist is an operational gate, not evidence that a deployment has occurred. No production or staging environment was accessed during this audit.

## Before deployment

- [ ] Confirm the release commit and review the exact staged diff; this repository's worktree was already dirty before the audit.
- [ ] Use PHP 8.2+ and install locked Composer/npm dependencies without committing local environment files.
- [ ] Set the web document root to `public/`; keep `writable/`, `.env`, `vendor/`, and uploaded files outside direct public access.
- [ ] Configure `app.baseURL` to the canonical HTTPS origin and enable `app.forceGlobalSecureRequests=true` behind a correctly trusted TLS proxy. Verify forwarded-proto handling and redirect behavior in the target environment.
- [ ] Ensure session cookies are `Secure`, `HttpOnly`, and `SameSite=Lax`; configure session storage that is private, durable, and shared across application replicas if the deployment is multi-node.
- [ ] Configure database host, username, password, database, and SSL/TLS through the environment/secret manager. The default configuration requests PostgreSQL SSL mode `require`; confirm the actual provider settings.
- [ ] Use a least-privilege database role. Do not rely on enabled RLS: application migrations define no row policies.
- [ ] Take and verify a restorable database backup before applying migrations. Do not run migration `down` commands on production without an approved recovery plan.
- [ ] Configure writable session, PDF font/cache, photo, and payment-image directories with restrictive filesystem permissions. Keep uploads outside the web root and verify backup/retention policy.
- [ ] Configure SMTP credentials and sender identity; test password reset and payment email delivery with a non-production mailbox.
- [ ] Configure `CV_PAYMENT_ADMIN_EMAILS` with the intended admin identities. Verify there is at least one reachable admin and that admin addresses are protected as secrets/configuration.
- [ ] Configure the static QR and manual review process. Confirm that the product copy clearly communicates manual payment verification; no payment gateway is integrated.
- [ ] If enabling AI, explicitly set `CV_AI_ENABLED`, `CV_AI_OLLAMA_URL`, model and timeout. Use an approved local/private Ollama endpoint, restrict network access to it, and verify its logging/retention policy. The app rejects non-local runtime hosts.
- [ ] Keep Ollama concurrency and resource limits in place. The application uses a per-user bucket with capacity five and a 60-second full-refill period; it does not cap concurrent requests across users.
- [ ] If enabling job search, set the Jooble key in a secret manager, validate the provider contract and permitted query fields, and set a schedule for `php spark jobs:cleanup`.
- [ ] Confirm privacy notices and retention/deletion processes for CVs, photos, payment proofs, tracker notes, backups, logs, SMTP data, Jooble queries, and Ollama inputs.
- [ ] Reauthenticate users after deploying the credential-fingerprint session invalidation change; older active sessions without fingerprints are intentionally rejected from protected dashboard routes.

## Build and verification gate

Before running the environment-specific checks below, use the repository's
unified local/CI entry points:

```powershell
composer check
npm run check
```

Run in CI/staging with synthetic data:

```powershell
composer validate --no-check-publish
composer audit --no-interaction
npm audit --audit-level=low
npm run build
node --test tests\javascript\*.test.cjs
php vendor\bin\phpunit --no-coverage
php spark routes
php spark migrate:status
```

The latest local run observed clean dependency audits, a passing asset build, 52 JavaScript tests, and 138 PHP tests / 1,158 assertions with PHPUnit 11.5. Repository-local results are not staging/production results; run the gate against the release candidate in CI/staging.

## After deployment

- [ ] Confirm HTTPS redirects and cookie attributes from the actual public origin.
- [ ] Confirm health endpoint status and generic production error pages; do not expose stack traces or configuration values.
- [ ] Confirm that authenticated dashboard, CV preview, image, payment, and PDF responses are private and non-storable.
- [ ] Confirm an unrelated user cannot access another user's CV, photo, payment proof, job results, or tracker records.
- [ ] Confirm admin-only payment routes reject a normal account.
- [ ] Run one synthetic reset, password change, payment-review, job-consent/revoke, and PDF flow using non-production accounts.
- [ ] Confirm the service worker never caches private responses and that logout/back navigation does not reveal saved personal data.
- [ ] In supported browsers, open two authenticated tabs, perform authentication/session changes in one, and confirm the other receives the newest CSRF token—including after BFCache restoration.
- [ ] Monitor SMTP/provider/database errors without logging credentials, reset tokens, CV stories, or payment-proof contents.
- [ ] Verify automated backups, restore drill, log rotation, cleanup scheduling, and incident contact details.

## Explicitly unverified

`[PERLU KONFIRMASI]` Deployment topology, secret management, PostgreSQL/Supavisor behavior, live migrations, TLS/proxy configuration, backup restoration, scheduled cleanup, SMTP deliverability, Jooble contract, Ollama isolation, production headers, Lighthouse/performance, and operational data retention.
