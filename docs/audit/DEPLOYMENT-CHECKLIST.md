# Deployment Checklist

This checklist is an operational gate, not evidence that a deployment has occurred. No production or staging environment was accessed during this audit.

## Before deployment

- [ ] Confirm the release commit and review the exact staged diff; this repository's worktree was already dirty before the audit.
- [ ] Use PHP 8.2+ and install locked Composer/npm dependencies without committing local environment files.
- [ ] Set the web document root to `public/`; keep `writable/`, `.env`, `vendor/`, and uploaded files outside direct public access.
- [ ] Configure `app.baseURL` to the canonical HTTPS origin. Enable `app.forceGlobalSecureRequests=true` only behind a correctly trusted TLS proxy; verify forwarded-proto handling and redirect behavior in the target environment.
- [ ] Ensure session cookies are `Secure`, `HttpOnly`, and `SameSite=Lax`; configure session storage that is private, durable, and shared across application replicas if the deployment is multi-node.
- [ ] Configure database host, username, password, database, and SSL/TLS through the environment/secret manager. The default configuration requests PostgreSQL SSL mode `require`; confirm the actual provider settings.
- [ ] Use a least-privilege database role. Do not rely on enabled RLS: application migrations define no row policies.
- [ ] Take and verify a restorable database backup before applying migrations. Do not run migration `down` commands on production without an approved recovery plan.
- [ ] Configure writable session, PDF font/cache, photo, and payment-image directories with restrictive filesystem permissions. Keep uploads outside the web root and verify backup/retention policy.
- [ ] Configure SMTP credentials and sender identity; test password reset and payment email delivery with a non-production mailbox.
- [ ] Configure `CV_PAYMENT_ADMIN_EMAILS` with the intended admin identities. Verify there is at least one reachable admin and that admin addresses are protected as secrets/configuration.
- [ ] Configure the static QR and manual proof review process. Confirm the checkout copy explains the invoice amount, expiry, listener state, and manual fallback.
- [ ] Build the container from the release checkout (`docker build -t cv-maker:<release> .`). Deploy it with the platform's persistent volume mounted at `/var/www/html/writable`; uploaded QR images, payment proofs, CV photos, sessions, cache, and logs must not live only in an ephemeral layer.
- [ ] Configure the container's PostgreSQL connection using the provider's recommended Supavisor **transaction-pooler** host/port, TLS mode `require`, and `pConnect=false` (already the application default). Apply migrations from a controlled deployment job. Prefer the provider's direct/session connection for migrations if its transaction-pooler guidance requires it.
- [ ] For more than one app replica, configure a shared Redis cache (`cache.handler=redis`) and shared Redis session store (`session.driver=CodeIgniter\Session\Handlers\RedisHandler`, `session.savePath=redis[s]://...`). The webhook throttler fails closed with `503` if production Redis is configured but not active; do not set `cache.backupHandler=file` to disguise a broken shared store.
- [ ] Set `APP_TRUSTED_PROXY_IPS` to the provider's documented, exact proxy IPs/CIDRs; never trust `*` or an assumed private range. The listener must POST directly to the HTTPS origin, without an HTTP redirect, so the method and secret header are preserved.
- [ ] Inspect the actual production `Content-Security-Policy` header. Form submissions are restricted to `'self'`; localhost form-action exceptions have been removed. The current Alpine/runtime policy still includes `unsafe-eval` and inline-style allowances for existing directives. Do not describe CSP as strict until those allowances are removed or an explicit, tested compatibility exception is approved.
- [ ] Set `CV_PAYMENT_STORAGE_DIR` to an absolute, durable path outside `public/`; the app rejects a path inside its public document root. For replicated deployments, use shared persistent storage or an approved object-storage implementation before expecting files to be available across replicas.
- [ ] Keep `DANA_PAYMENT_ENABLED=false`. The official DANA signed-callback route is still a fail-closed scaffold; official request/signature verification, order creation, idempotency, amount/reference checks, and payment-state transitions are not implemented or sandbox-verified.
- [ ] If operating the optional Android notification listener, create a unique `DANA_MOBILE_WEBHOOK_SECRET` of at least 32 characters in the secret manager; set `QRIS_BASE_AMOUNT` and `QRIS_EXPIRY_MINUTES`; never commit these values. `DANA_PAYMENT_ENABLED` must remain `false`. Treat listener events only as untrusted candidates: a human admin must verify the actual DANA transaction and explicitly approve before PDF download is unlocked.
- [ ] For multiple app replicas, configure a shared cache and throttler store. Listener heartbeat is persisted in the database and expires after 10 minutes; request throttling still requires shared Redis. Test listener-offline/manual fallback, Redis outage (expected webhook `503`), and multi-replica behavior in staging.
- [ ] Test invoice allocation, expiry, webhook retries, duplicate notifications, mismatched amounts, late payments, admin candidate matching/approval, and migration rollback against the target PostgreSQL/Supavisor version before launch. SQLite feature tests do not establish PostgreSQL locking behavior.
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
git diff --check
```

Record the output from the exact release candidate; results from SQLite or a developer workstation are not PostgreSQL/Supavisor or staging/production evidence.

## PostgreSQL / Supavisor migration verification

1. Back up the target database and verify the restore procedure before migration.
2. Apply migrations from one controlled job (never concurrently from each web replica):

   ```powershell
   php spark migrate:status
   php spark migrate --all
   php spark migrate:status
   ```

3. Use `psql` against the same PostgreSQL endpoint to inspect the installed schema and indexes:

   ```sql
   SELECT table_name, column_name, data_type, is_nullable
   FROM information_schema.columns
   WHERE table_schema = 'public'
     AND table_name IN (
       'qris_payment_invoices',
       'dana_notification_logs',
       'dana_listener_status',
       'cv_download_payments'
     )
   ORDER BY table_name, ordinal_position;

   SELECT tablename, indexname, indexdef
   FROM pg_indexes
   WHERE schemaname = 'public'
     AND tablename IN ('qris_payment_invoices', 'dana_notification_logs')
   ORDER BY tablename, indexname;
   ```

4. Confirm nullable unique indexes exist for `active_unique_code`, `active_amount`, and `active_cv_id`. PostgreSQL unique indexes allow multiple `NULL` values by default; the expiry/review paths set these active-slot columns to `NULL` to release them. Check for accidental active-slot duplicates:

   ```sql
   SELECT active_unique_code, count(*)
   FROM public.qris_payment_invoices
   WHERE active_unique_code IS NOT NULL
   GROUP BY active_unique_code
   HAVING count(*) > 1;
   ```

5. In staging, exercise concurrent invoice creation and duplicate webhook delivery through the app connected to the provider's transaction-pooler endpoint. The app uses explicit transactions and `pg_advisory_xact_lock` (transaction-scoped, not session-scoped), and row locks for invoice/log decisions. The advisory lock should disappear at transaction end; do not replace it with `pg_advisory_lock`.
6. Confirm PostgreSQL types include `SMALLINT` codes, `INTEGER` amounts, `BIGINT` log IDs/user IDs, UUID invoice IDs, and `TIMESTAMP WITH TIME ZONE` timestamps. The migration fails if key existing columns have incompatible types.
7. Migrations enable RLS on the reconciliation tables but define no client-facing policies. The app connection must use a trusted backend database role with the needed table rights; never expose these tables via an unrestricted public/anon role. An RLS toggle is not a substitute for application authorization.
8. Never use production `down` migrations as a routine rollback. Roll back by redeploying a known-good application version and restoring data from the approved backup/forward-fix plan. Exercise `down`/re-`up` only on disposable staging data.

## Container, proxy, and live smoke checks

- Verify the built image serves `/healthz` and that the web server document root is `/var/www/html/public`.
- Keep the TLS proxy in front of the container. Configure the framework to trust only the provider's documented proxy addresses. A request to an HTTP webhook URL must not be used as a shortcut; test the final HTTPS URL directly and ensure it returns the endpoint response without `301`/`302`.
- Run the PowerShell webhook smoke-test sequence in [DANA-MOBILE-LISTENER.md](./DANA-MOBILE-LISTENER.md) against staging first. It covers heartbeat, matching candidate, duplicate replay, outgoing intent, unmatched amount, and invalid secret. Use no real customer payment or production webhook secret for tests.
- After any candidate test, verify its invoice remains `reported`, `CvPaymentService::hasPaid()` remains false, and the download remains unavailable until an authorized admin verifies the real DANA Bisnis mutation and approves it.

## End-to-end staging release gate

Run this sequence on the exact release image and staging database. Use synthetic accounts and a merchant-controlled test transaction only; never simulate a customer payment or use a production secret. Capture timestamps, HTTP status codes, invoice IDs, and test outcomes without recording secrets, full payment proofs, or unnecessary personal data.

### A. Deployment and access boundaries

1. Deploy one instance first with a persistent writable volume, TLS, the intended PostgreSQL endpoint, and the staging Redis service if production will use multiple replicas.
2. Verify `/healthz` returns `200` and `{"status":"ok","service":"cv-maker"}`. Verify the app serves assets from `public/`, but does not serve `.env`, `writable/`, `vendor/`, or uploaded proofs by filesystem URL.
3. Request each webhook at its final HTTPS URL directly. Confirm no `301`/`302`, no certificate bypass, and no secret in query strings or response bodies. Confirm ordinary authenticated POST forms still reject a missing/invalid CSRF token.
4. Confirm unauthenticated users and a second ordinary account cannot read another user's checkout, QR, CV, proof, or download; confirm an ordinary account receives `404` from admin payment pages/actions.
5. Upload the staging QR image through the admin page. Confirm it renders only through the authenticated QR route with `Cache-Control: private, no-store`. Upload a synthetic proof; confirm the stored file is outside `public/`, private to admin review, and removed or retained according to the documented rejection/retention policy.

### B. Invoice, notification, and review flow

1. Create a test CV and open checkout. Confirm one invoice is reused for repeated page loads; amount is `QRIS_BASE_AMOUNT + unique_code`, the code is `1..999`, the countdown uses UTC instants and displays WIB, and the manual proof form is available when no proof is already pending.
2. Send a valid, controlled staging notification using the exact invoice amount. Expect `200 candidate_for_review`, invoice `reported`, and one `MATCHED` log. Verify the user sees the explicit message that an administrator must confirm the real transaction.
3. Before admin approval, call the owner download route: it must remain unavailable, and `hasPaid()` must remain false. Attempt approval without the explicit verification field: it must fail. Confirm only an authorized admin with a valid CSRF token can review.
4. Verify the actual transaction in the merchant account, then approve through the admin UI. Confirm the invoice and associated payment become approved, the owner can download, and a different user still cannot.
5. Replay the exact webhook body. Expect a duplicate response and a `DUPLICATE` audit row; do not permit a second state transition. Send an outgoing/promo notification and an invalid package: expect ignored status and no invoice change.
6. Send a wrong amount (including a flat base amount) and a late payment after invoice expiry. Expect `UNMATCHED`; use the admin reconciliation page to link a log to the appropriate invoice, confirm linking only creates a candidate, and repeat the manual verification/approval gate.
7. Test a malformed/oversized payload, missing or incorrect secret, and an unconfigured secret. Expect explicit `400`/`413`, `401`, or `503` as appropriate; verify no secret header or unauthenticated raw message is stored.
8. Stop the Android listener and wait beyond 10 minutes (or use a controlled stale timestamp in staging). Confirm checkout reports offline and manual proof remains usable. Restore heartbeat and verify the indicator recovers across workers/restarts.
9. Exercise bursts below the configured per-IP limit (webhook 120/minute, heartbeat 20/minute); then exceed the limit and expect `429`. Disconnect Redis in staging and confirm production-mode webhook throttling fails closed with `503`, not an unshared local fallback.

### C. Concurrency, recovery, and release evidence

1. From multiple independent requests/workers, create invoices concurrently for different CVs. Confirm active codes/amounts are unique, the same CV reuses its active invoice, and no worker receives a false success after a database error.
2. Expire invoices and confirm `active_unique_code`, `active_amount`, and `active_cv_id` are cleared. Confirm a released code can be allocated again, while an expired/reported invoice cannot be matched as an active invoice.
3. Repeat webhook deliveries concurrently and verify one candidate transition and deterministic duplicate/unmatched logs. Run this against the real staging Supavisor transaction-pooler, not only SQLite.
4. Restart the app and one worker. Confirm heartbeat state survives in PostgreSQL, shared Redis throttling/session state remains consistent, and uploaded files remain available through the persistent/shared storage.
5. Record the release commit/image digest, migration status, SQL schema/index checks, test output, and staging sign-off. Do not mark the release verified if any step was skipped; record the reason and owner.

## Rollback and incident response

- **Application regression:** stop promotion/traffic, redeploy the last known-good image, and keep the database migration compatible with both app versions. Prefer a forward fix; restore a backup only under the approved recovery plan.
- **Migration/type/index failure:** stop the release before serving payment traffic, preserve the migration output, and compare the live schema with the SQL checks above. Do not remove columns or run `down` against production as an ad hoc repair.
- **Listener unavailable or format changed:** stop MacroDroid forwarding while investigating; keep manual proof/review available. Do not broaden parser intent filters or treat heartbeat as proof of payment.
- **Secret exposure:** rotate the webhook secret in the secret manager and MacroDroid, review `INVALID_AUTH`/rate-limit events, and do not disclose the old or replacement value in tickets/logs.
- **Redis outage:** restore the shared store and verify throttle behavior before re-enabling webhook delivery. Do not temporarily switch production throttling to per-container files.
- **Suspected false candidate:** pause approvals, inspect the DANA Bisnis mutation independently, reject unverified candidates, and retain only the minimum audit evidence required by policy.

## After deployment

- [ ] Confirm HTTPS redirects and cookie attributes from the actual public origin.
- [ ] Confirm health endpoint status and generic production error pages; do not expose stack traces or configuration values.
- [ ] Confirm that authenticated dashboard, CV preview, image, payment, and PDF responses are private and non-storable.
- [ ] Confirm an unrelated user cannot access another user's CV, photo, payment proof, job results, or tracker records.
- [ ] Confirm admin-only payment routes reject a normal account.
- [ ] Run one synthetic reset, password change, payment-review, job-consent/revoke, and PDF flow using non-production accounts.
- [ ] If the notification listener is enabled, verify that a candidate alone cannot mark an invoice paid or permit a CV download; verify admin approval is required.
- [ ] Confirm the service worker never caches private responses and that logout/back navigation does not reveal saved personal data.
- [ ] In supported browsers, open two authenticated tabs, perform authentication/session changes in one, and confirm the other receives the newest CSRF token—including after BFCache restoration.
- [ ] Monitor SMTP/provider/database errors without logging credentials, reset tokens, CV stories, or payment-proof contents.
- [ ] Verify automated backups, restore drill, log rotation, cleanup scheduling, and incident contact details.

## Explicitly unverified

`[PERLU KONFIRMASI]` Deployment topology, secret management, PostgreSQL/Supavisor behavior, live migrations, TLS/proxy configuration, backup restoration, scheduled cleanup, SMTP deliverability, Jooble contract, Ollama isolation, production headers, Lighthouse/performance, and operational data retention.
