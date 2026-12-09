# Privacy Data Map

## Scope and evidence

This map describes the current repository implementation and local automated tests. No production database, `.env`, provider credentials, real user records, or external service was accessed. It is not a legal assessment or confirmation of a deployed environment's retention settings.

For the full relational schema and database-level relationship constraints, see [ERD.md](./ERD.md).

## Data flows

| Data category | Collected or derived data | Storage and processing | External disclosure | Retention and deletion evidence |
|---|---|---|---|---|
| Account and authentication | Email, username, password hash, identities, login metadata, remember-me tokens | CodeIgniter Shield tables. Passwords are handled through Shield's password-hashing flow. Sessions use the configured local `FileHandler` by default, with a two-hour expiration. | Reset and authentication email content is sent through the configured SMTP service. | Reset identities have a one-hour expiry and are deleted when used or superseded. No application-level account-deletion workflow or production retention schedule was verified. |
| CV and profile | Name, headline, contact details, location, summary, work and education history, skills, projects, links, certifications, awards, languages, section settings, CV layout settings | Relational tables created by `CreateCvTables`; child records reference a CV. Application services scope CV reads and writes to the authenticated user. PostgreSQL RLS is enabled by migrations, but no row policies are defined; RLS is not a per-user control here. | A CV is returned to its owner in HTML/PDF. No public CV-sharing route was found in the route inventory. | CV delete uses a soft-delete path. Hard deletion, backup expiry, and a user-facing data export/deletion workflow were not verified. |
| CV photo | Uploaded image, converted to JPEG, random filename, CV identifier in storage path | Stored beneath `WRITEPATH/uploads/cv-photos`; directories use mode `0700` and files are restricted to `0600`. The path is stored in the CV profile. Reads use an authenticated, owner-scoped controller path. | Included in a rendered CV only when requested by the owner. | Replaced photos are removed by the storage flow; deletion after soft-deleting a CV and automated orphan cleanup were not verified. |
| AI drafting | User story, target role, CV identity fields, draft fields, refinement instruction, additional facts | Browser form flow and server-side sanitizer; generation output remains transient until the user explicitly saves a draft. The configured generator accepts local runtime hosts only and disables redirects. | If enabled and the user consents, sanitized text is sent to the configured Ollama endpoint. The intended default is `http://127.0.0.1:11434`; deployed runtime logging and retention are outside this repository's evidence. No paid AI API was called. | No database persistence before save was verified by feature tests. Sanitization is best-effort, not a guarantee that every identifier is detected. |
| Job search and application tracking | Consent timestamp; selected job titles, locations, job types, salary preference, exclusions; up to three derived skills in search terms; provider job details; match scores; saved/hidden status; application status, notes, and event history | `job_preferences`, `job_postings`, `job_query_cache`, `job_matches`, `job_refresh_log`, `job_application_trackers`, and `job_application_events`. Consent revocation disables future search and removes CV matches in a transaction. | With consent, Jooble receives a query containing role/skills and location. The query builder does not include name, email, or phone. These terms can still reveal a user's interests or location. Jooble contract, server-side retention, and live behavior were not checked. | Posting and cache expirations are configured; `php spark jobs:cleanup` deletes expired records. Confirm this command is scheduled in each deployment. Revocation does not remove shared query-cache entries; they expire under cache retention. |
| Manual payment | CV/payment identifier, amount, status, proof image, timestamps, reviewer ID, optional review note | Payment metadata in `cv_download_payments`; QR and proof images beneath `WRITEPATH/uploads/cv-payments`, with restricted file modes and server-side image validation. Admin routes require an admin email check. | SMTP notifications may send payer/admin email addresses and payment status. A static QR is used; no payment processor API or automatic settlement was verified. | Proof replacement attempts cleanup of the prior file. No payment-proof retention or deletion policy was verified. |
| Operational data | Search refresh counts, errors, request throttling, application logs | CodeIgniter writable paths and database rows. Logs are intended to contain generic provider/payment errors rather than CV text or credentials in the reviewed paths. | None established in source beyond configured SMTP, Jooble, and local Ollama traffic. | Log rotation, database backups, and infrastructure retention are deployment-specific and unverified. |

## User controls and safeguards observed

- CV routes apply authentication and owner-scoped service lookups; payment review routes have an admin guard.
- Unsafe HTTP methods use the global CSRF filter.
- Dashboard responses now receive `Cache-Control: private, no-store`.
- Password reset/change now invalidates other sessions on their next dashboard request and reset purges remember-me tokens. Sessions created before this change will need to sign in again after deployment.
- AI output is a reviewable draft; it is not saved until the user submits the save action.
- Search is disabled until consent is recorded. Revocation blocks subsequent searches and removes that CV's stored matches.
- The service worker caches static assets and the public offline shell, not authenticated dashboard responses.

## Decisions requiring product or operator confirmation

- Define and publish retention periods for accounts, soft-deleted CVs, photos, payment proofs, application notes, logs, backups, and SMTP records.
- Confirm Jooble's contract, data handling terms, and whether role/location/skill queries are acceptable for the intended user population.
- Confirm the Ollama host's access controls, model telemetry, and log retention; local network placement alone does not establish operational privacy.
- Decide whether users need account deletion, CV export, and a documented deletion-request workflow.
- Confirm that database, backup, session, and upload storage are private and encrypted as appropriate in the selected hosting environment.
