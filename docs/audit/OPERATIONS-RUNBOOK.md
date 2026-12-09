# Operations Runbook

## Local verification

From the repository root in PowerShell:

```powershell
composer validate --no-check-publish
composer audit --no-interaction
npm audit --audit-level=low
npm run build
node --test tests\javascript\*.test.cjs
php vendor\bin\phpunit --no-coverage
php spark routes
```

Use synthetic test fixtures only. Do not point local tests at production credentials or data.

## Optional integrations

### Local AI

- AI is disabled by default.
- Set `CV_AI_ENABLED=true` only when an approved Ollama runtime is reachable.
- The default URL is `http://127.0.0.1:11434`; the generator validates local/private runtime hosts, uses bounded timeouts and output, and disables HTTP redirects.
- Check `/dashboard` for readiness. AI drafts are transient until explicitly saved.
- The PII sanitizer is best-effort. The user must review the data and consent before generation; do not describe the filter as complete anonymization.
- For errors, inspect generic application logs and Ollama health/model availability. Never log CV content, reset tokens, or credentials.

### Job search

- Configure the Jooble key using the environment/secret manager; do not add it to source control.
- Search requires explicit consent. Requests contain selected role/skills and location, not direct identity fields.
- Per-user daily search and per-CV refresh cooldowns are configured in `Config\JobMatching`.
- Consent revocation disables further search and removes the CV's matches. It does not erase the shared query cache immediately.
- Schedule `php spark jobs:cleanup` according to an approved retention policy; the command deletes expired postings/cache data. Verify its exit status and log output.
- Live Jooble contract and credentials were not tested.

### Manual payment

- Configure the static QR and admin email list in environment configuration.
- Proof images are validated and stored beneath `writable/uploads/cv-payments`, outside the public directory.
- Administrators review pending payments in the dashboard and explicitly approve or reject them. Approval is the gate for PDF download.
- Investigate notification failures separately from payment status: review status is committed before the email notification is sent.
- Do not treat the workflow as automatic payment settlement or processor integration.

## User session and password changes

- Sessions use the configured CodeIgniter session driver; `FileHandler` and a two-hour expiration are the repository defaults.
- Login stores a fingerprint derived from the current password hash. Protected dashboard requests compare it against the current account credential.
- Password reset purges remember-me tokens; password reset/change causes other sessions to be rejected on their next dashboard request.
- Deployment of this change intentionally requires old sessions without a fingerprint to sign in again.

## Incident containment

1. Disable the affected optional integration through environment configuration when its credential or endpoint is suspected compromised.
2. Rotate compromised credentials through the provider/secret manager; do not paste them into issues, logs, or this repository.
3. For account compromise, reset the password and verify old dashboard sessions are rejected.
4. Preserve minimal logs and timestamps; avoid collecting CV text, reset URLs, images, or personal identifiers for routine troubleshooting.
5. Review database access, filesystem permissions, and recent application/deployment changes with the hosting operator.
6. Restore data only from a verified backup and an approved recovery procedure. No restore was performed during this audit.

## Operational limits

- AI generation and refinement share a per-user token bucket with a capacity of five requests and a 60-second refill window. This does not cap total concurrent work across users; keep runtime-level concurrency, CPU, and memory controls in place.
- No live service checks, migrations, backup/restore, production TLS, or external-provider calls were performed.
- Retention and deletion procedures need product/operator confirmation.
