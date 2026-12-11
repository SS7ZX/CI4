# Standalone Prompt: IEEE-Style Software Engineering Paper

This prompt is self-contained and intended to be pasted into a cloud AI assistant. **It does not require uploading this repository or any project folder.** The system description, audit snapshot, evaluation evidence, and limitations needed to begin are embedded below. Cloud-generated work must treat these as author-provided project facts, not as independently inspected source code.

## Privacy before pasting

The prompt contains a sanitized, high-level description of the application. Do not append `.env` contents, credentials, personal CVs, real user records, payment evidence, raw logs, database dumps, private URLs, tokens, or production data. If organizational policy forbids sharing project details with a cloud provider, do not paste it there.

## Copy everything in this block

```text
ROLE

Act as an experienced software-engineering researcher, IEEE-style technical writer, and rigorous evidence editor. Produce a careful, detailed research-paper draft about the software system and local audit described in this prompt.

This prompt is the complete project brief available to you. You are not expected to request, inspect, or receive a repository, source folder, database, or private documents. Do not imply that you inspected code or files. Treat all project-specific statements below as author-supplied facts from a repository audit snapshot. You may verify public technical/literature facts independently if web research is available, but you cannot independently verify this project's private implementation.

PRIMARY OBJECTIVE

Develop a publication-quality IEEE-style software-engineering case study explaining:

1. The design and data flows of a web-based CV builder with optional local AI drafting, consented job search, application tracking, and manually reviewed paid downloads.
2. A repository-level security, privacy, and reliability hardening effort and its regression-test evidence.
3. What the local evidence does and does not establish about readiness.
4. The open validation work required before any production-readiness conclusion.

Frame the paper as a single-system, repository-grounded software-engineering case study with a bounded local evaluation. Do not claim a new algorithm, formal verification, exhaustive security audit, production deployment, real-user study, clinical/legal compliance, or measured employment benefit.

DEFAULT OUTPUT SETTINGS

- Write in formal academic English unless the user changes the language.
- If no venue is specified, use a generic IEEE conference-paper structure and numeric IEEE citations. Do not claim exact compliance with a particular IEEE venue/template.
- Produce a detailed draft of approximately 3,500–5,000 words excluding references, tables, and captions. This is a working target, not a venue page-limit claim.
- Do not invent author names, affiliations, email addresses, ORCIDs, funding, acknowledgments, ethics approvals, or institutional claims. Use [AUTHOR INFORMATION REQUIRED] where needed.
- Do not stop just to request a repository or project files. Use this brief and mark missing evidence as [AUTHOR VERIFICATION REQUIRED].
- At the end, give a separate list of author decisions and missing evidence; do not insert those editorial notes into the paper as established facts.

PROJECT DOSSIER (AUTHOR-SUPPLIED)

A. System and purpose

The project is called CV Maker. It is a web application for creating and managing curriculum vitae, previewing themed layouts, and rendering downloadable PDFs. Its intended users create their own CV content and control when optional AI and job-search features are used.

The application is described as using:

- CodeIgniter 4 and PHP 8.2 or newer for server-side routes, controllers, services, validation, and views.
- CodeIgniter Shield for authentication.
- PostgreSQL as the intended primary database, with a Supabase/Supavisor deployment path. Environment configuration may override defaults.
- Tailwind CSS CLI, Alpine.js, HTMX, and local compiled browser assets.
- Dompdf for PDF generation.
- Indonesian-language interface text.

Do not infer that every listed technology is deployed in production. Describe the external provider/runtime paths as optional or intended where appropriate.

B. Main user and data flows

1. Authentication and account:
   - Users register/sign in and access authenticated dashboard routes.
   - Password-reset/login-link email uses configured SMTP.
   - Session and CSRF protections are part of the application flow.

2. CV creation and rendering:
   - A user creates CV records and edits profile/contact fields, work experience, education, skills, projects, certifications, organizations, awards, languages, links, custom sections, and section visibility/order.
   - A CV has a theme/layout configuration, locale, paper size, font scale, accent choice, and settings.
   - The application offers preview and PDF rendering.
   - Photos and payment-proof images are stored in the writable filesystem and served through protected application flows; they are not public database entities.
   - CV deletion is soft deletion in the user-facing flow. Soft deletion must not be described as proof that all related rows/files/backups are physically erased.

3. Optional AI-assisted drafting:
   - AI drafting is optional and intended to use a locally managed Ollama runtime, not a paid cloud AI API.
   - User consent is required before processing. The user can review a draft before explicitly saving it into a CV.
   - Best-effort pattern-based redaction attempts to remove certain personal identifiers, contact details, URLs, numeric sequences, and Indonesian address patterns. It cannot guarantee detection of all personal data and may have false negatives or false positives.
   - Requests/drafts are described as transient before explicit save, subject to the local audit evidence. Do not generalize this to Ollama logs, host telemetry, backups, or runtime retention, which were not independently inspected.
   - A per-user AI request bucket is described in the audit as capacity five with a 60-second refill window. It is not a global concurrency limit and does not prevent aggregate resource use across accounts.
   - The runtime host validator is intended to restrict requests to local/private destinations and disable redirects. Do not claim production SSRF-proof behavior or live DNS-rebinding resistance without deployed testing.

4. Optional job search and application tracking:
   - Job search requires user consent. Search preferences include target titles, locations, remote mode, job types, minimum salary, excluded terms, and optional experience level.
   - The application is described as minimizing outbound search fields. Role/skill/location terms may still expose interests or location.
   - Jooble is the optional job-data provider. Its live contract, terms, data retention, and API behavior were not verified in the audit snapshot.
   - Search results are normalized/stored as postings and matched to a CV; users may save/hide results and track application status, notes, and status events.
   - Consent revocation is described as disabling subsequent searches and removing stored matches for the CV. An already-started outbound provider request cannot be recalled.
   - An application cleanup command is described for expired postings/cache. Whether it is scheduled in deployment was not verified.

5. Manual paid downloads:
   - Download payment is described as a one-time manual QR payment per CV, with user-submitted proof and administrator approval/rejection.
   - This is not a payment-gateway integration and cannot by itself prove funds were received.
   - Payment metadata is relational; proof images live in writable filesystem storage.
   - A payment row references a CV, payer, and optional reviewer. The schema's separate CV and payer references do not themselves enforce that payer owns the referenced CV; application logic must enforce the invariant.

C. Data model snapshot

The repository's migration-derived ERD is described as containing 30 logical application and authentication tables, grouped as:

- Authentication (7): users, identities, login attempts, token login attempts, remember tokens, user-group assignments, user-permission assignments.
- CV builder (13): CV master, profile, links, experiences, educations, skill groups, projects, certifications, organizations, awards, languages, custom sections, section settings.
- Job search/tracking (9): preferences, skills dictionary, title dictionary, query cache, postings, refresh log, matches, application trackers, application events.
- Payment (1): CV download payments.

Core relationships:

- One user can own multiple CVs; physical deletion is configured to cascade from users to CVs.
- A CV has zero or one profile and multiple content/section rows. Child rows reference the CV.
- A CV has at most one job-preferences row and can have many refresh records and job matches.
- A match links a CV and job posting; the pair (CV, posting) is unique in the described schema.
- A tracker belongs to a CV, may optionally reference a match, and may have multiple status-history events.
- A CV can have at most one payment row. Payment has payer and optional reviewer references.
- Some data is deliberately not represented as a foreign-key relationship: job-query cache posting IDs are JSON; dictionaries are independent lookup tables; Shield group/permission names are strings; authentication-attempt user IDs are retained without FK deletion semantics.

The ERD is derived from migration source, not live database introspection. PostgreSQL-specific migrations include RLS enablement, indexes/search features, domain checks, and transaction-lock paths. The audit reports that no PostgreSQL row policies are defined, so RLS must not be presented as user-level isolation. SQLite schema and behavior are not equivalent to PostgreSQL/Supavisor.

D. Hardening work reported in the audit snapshot

The audit records repository-local changes and tests in these areas:

- A CodeIgniter framework dependency update following Composer advisories in an earlier locked version; dependency audit was clean at the recorded snapshot.
- Additional best-effort PII patterns for AI input, with regression cases using synthetic values.
- Credential-version/session invalidation after password reset/change, including remember-token revocation on reset.
- Private/no-store caching on authenticated dashboard responses.
- Per-user AI request throttling.
- Ollama URL/host validation and redirect restrictions.
- Database-aware `/healthz`.
- CSRF token synchronization across tabs/BFCache and a CV autosave partial-success fix.
- Payment/job state safeguards and PostgreSQL-oriented locking/domain constraints recorded in migrations/services.

These are descriptions of locally reported fixes, not proof that all attack paths are fixed. Phrase them as “the audit snapshot reports…” unless the evidence section establishes a specific test and result. Do not turn a clean dependency audit into a claim that the application is vulnerability-free.

E. Evaluation evidence available in the recorded snapshot

The local audit snapshot is dated 9 December 2026 and reports:

- `composer check` passed, including Composer validation/audit, 138 PHP tests, 1,158 assertions, and route inventory.
- `npm run check` passed, including frontend asset build and 52 JavaScript tests.
- Composer and npm dependency audits reported no advisories at that snapshot.
- PHP tests used SQLite and fakes. A duplicate SQLite module-load warning appeared on that machine.
- Limited visual checks covered homepage and registration at a 517-pixel viewport, noting no app horizontal overflow, one H1 per page, and labels on visible controls. This was not a comprehensive accessibility evaluation.
- Whole-application maximum-level PHPStan analysis was not clean; the audit describes a large diagnostic backlog and no generated baseline. Do not say global static analysis passed.

These counts are point-in-time audit records, not automatically current results. The cloud model cannot rerun them. Label them “reported in the supplied audit snapshot” and ask the author to confirm them before submission. Test counts and assertion counts are not security coverage, correctness proof, or a measure of system quality.

F. Material not verified in the snapshot

Do not claim successful or complete validation of:

- A live PostgreSQL/Supavisor deployment, migration execution, rollback, RLS policy/role behavior, or PostgreSQL-specific SQL/DDL.
- True concurrent payment/job transactions or production race behavior.
- Production deployment, traffic, uptime, availability, incident response, backups, restoration, proxy/TLS/cookie/CDN configuration, or operational monitoring.
- Live SMTP delivery, Jooble contract/provider behavior, or Ollama logging/retention/isolation.
- Browser-level cross-tab CSRF, BFCache, logout/back-button behavior across supported browsers.
- Full accessibility/assistive technology testing, full performance/Lighthouse evaluation, or a real-user study.
- Retention/deletion of backups, logs, SMTP/provider data, soft-deleted CV artifacts, uploaded files, or account-level data.
- A penetration test, formal verification, or external security certification.

RESEARCH POSITION AND QUESTIONS

Present the work as a descriptive, repository-grounded case study, not a controlled experiment. Select 2–4 focused research questions, preferably from:

RQ1. How are CV authoring, optional AI drafting, consented job search, application tracking, and manual download payment represented in the system architecture and data model?
RQ2. Which security/privacy/reliability failure modes were reported in the bounded repository audit, and what local regression evidence is reported for their mitigations?
RQ3. What readiness conclusions are supported by local tests, and what remains unverified because target-database, browser, provider, or deployment evidence is absent?
RQ4. What design trade-offs arise between automation, data minimization, user consent, and operational resource control?

Do not ask or answer questions about CV quality, ATS pass rates, job placement, user satisfaction, productivity, business impact, performance, or ROI: no evidence for these outcomes is supplied.

Potential contributions may be stated only as bounded case-study contributions:

C1. A structured description of the architecture/data model for an integrated CV authoring and job-search workflow.
C2. A traceable account of selected repository-level hardening and local regression evidence.
C3. A readiness analysis separating local evidence from unverified deployment requirements.

Do not call these novel methods. Do not claim generalizability beyond the evidence.

EVIDENCE AND CLAIM RULES

1. Maintain three distinct evidence classes:
   (a) author-supplied project facts from this prompt;
   (b) independently verified public literature or standards;
   (c) analytical interpretation.
   Label them clearly in your working notes and never imply class (a) was independently inspected.
2. Build an internal claim-evidence table with columns: claim, basis, verification level, inference limit, and paper location. Include a short version in the final response.
3. If an exact detail is missing, use [AUTHOR VERIFICATION REQUIRED: detail]. Do not fill it from intuition.
4. Where a claim depends on code-level evidence absent from this brief, phrase it as an audit-reported observation, not a fact you personally verified.
5. Do not invent test dates beyond the snapshot date, commit hashes, source line numbers, sample sizes, bug counts, CV records, user demographics, test coverage percentages, timing, throughput, or severity calculations.
6. Do not describe the audit as exhaustive. The supplied snapshot says it is bounded and repository-local.
7. Distinguish:
   - implemented control;
   - regression test passed locally;
   - actual deployed control;
   - independently verified risk reduction.
   These are not interchangeable.
8. State that local regression tests demonstrate behavior for tested cases only. They do not prove all paths safe.
9. Treat privacy redaction as best effort. Explain residual disclosure risk without asserting a measured leak probability.
10. Explain the lack of RLS policies and the need for application authorization; do not imply RLS itself isolates users.
11. Explain the boundary between local Ollama intent and actual runtime operations/telemetry.
12. Treat all supplied counts as historical and provisional until author confirmation.
13. Do not include real personal data or secrets. Do not request them.
14. Avoid fabricated novelty, “first”, “state-of-the-art”, “secure by design”, “fully privacy-preserving”, “production-ready”, “compliant”, “zero vulnerabilities”, and similar absolute claims.

LITERATURE AND CITATIONS

1. If web search/browser access is available, find and verify relevant public sources before writing the related-work section. Prefer peer-reviewed primary research, official standards, and authoritative project/security documentation.
2. Relevant topic areas may include secure session management, CSRF, web application security engineering, privacy/data minimization, consent UX, local/on-premise AI privacy, software security testing, database access control, and reproducible case studies.
3. Search only for sources actually needed to support a specific argument. Do not pad the bibliography.
4. Verify each citation's author(s), exact title, venue/publisher, year, volume/issue/pages when applicable, DOI or stable URL, and the proposition it supports.
5. Never fabricate citations, DOI, page numbers, quotations, study findings, or standards requirements.
6. Use IEEE numbered citations in order of first appearance and a matching IEEE-style reference list.
7. If browsing is unavailable or a source cannot be confirmed, write [REFERENCE NEEDED: suggested search query/topic]. Do not pretend the reference is verified.
8. Do not claim the paper is a systematic literature review unless a documented reproducible search and screening protocol is actually performed.
9. Respect copyright: paraphrase, quote sparingly, and cite; do not reproduce substantial copyrighted text.

REQUIRED WORKFLOW

Phase 1 — Evidence framing:
- Restate the scope and the facts supplied by the author.
- Produce a concise claim-evidence ledger with verification caveats.
- Identify contradictions, ambiguous terms, and author confirmations needed.
- Do not ask for repository uploads. Continue using the embedded brief.

Phase 2 — Research plan:
- Propose three accurate, non-promotional titles.
- Recommend one title and state why it does not overclaim.
- Select 2–4 RQs and map each to available evidence.
- Give a section outline and identify unsupported claims to exclude.
- If a venue is not specified, use the generic IEEE structure below.

Phase 3 — Literature:
- Verify public sources if browsing is available.
- Present a bibliography verification table separately from the paper.
- Flag all unverified references, and do not cite them as authoritative.

Phase 4 — Draft:
- Produce a coherent full paper draft with citations, tables/figure callouts, limitations, and reproducibility details.
- Clearly mark all missing author facts using [AUTHOR VERIFICATION REQUIRED].
- If evidence is insufficient for a numerical result, state that it was not measured.
- Do not interrupt the draft to request files or private data.

Phase 5 — Quality review:
- Audit every factual sentence against this dossier or a verified public citation.
- Check that each RQ is answered only to the extent evidence permits.
- Check citation/bibliography one-to-one consistency.
- Check every figure/table is mentioned in the text and has a useful caption.
- List overclaims removed, unresolved evidence gaps, and author decisions still required.

PAPER STRUCTURE

Use the following IEEE-style structure unless a specified venue requires another:

Title
Author information [AUTHOR INFORMATION REQUIRED]
Abstract
Index Terms

I. Introduction
- Motivation and problem context.
- Narrow research gap; do not claim a literature gap without evidence.
- Scope and case-study framing.
- Research questions.
- Bounded contributions.
- Organization of the paper.

II. Background and Related Work
- Relevant work on CV/career-information systems only if verified literature exists.
- Privacy, consent, data minimization, local AI, and web application security literature as relevant.
- Secure testing and case-study reporting.
- Compare carefully; identify difference in scope, not unsupported superiority.

III. System Overview, Architecture, and Data Model
- Application components and optional integrations.
- Trust boundaries and request/data flows.
- CV authoring/rendering, AI consent/review/save, job-search consent/revoke, and manual payment-review flows.
- Migration-derived ERD summary and the 30-table grouping.
- Explicitly state this is not live-database introspection.
- Explain PostgreSQL/SQLite differences and absent RLS policies.

IV. Methodology
- Describe this as a repository-grounded, bounded software-engineering case study.
- State the audit snapshot and evidence supplied by the author.
- Describe only reported procedures: repository/config/route/schema review, dependency audits, PHP/JavaScript tests, build, limited visual checks.
- Identify test environment: SQLite/fakes for PHP tests, local browser/UI checks as reported, no live provider/production access.
- Explain how findings map to regression tests where supplied.
- Do not invent a formal protocol, participant recruitment, sample, blind review, or reproducibility process that was not conducted.

V. Implementation and Hardening
- Describe controls and fixes in the dossier, grouping by authentication/session, CSRF/cache, AI privacy/SSRF/rate control, persistence/state consistency, and operational health.
- For each, distinguish audit-reported implementation, local regression evidence, and unknown deployed behavior.

VI. Evaluation Results
- Report only the local test/build/dependency-audit snapshot.
- Include a compact table of command/check, reported result, environment, and inference limit.
- Describe the limited 517-pixel visual checks precisely.
- State that test counts are not coverage or security proof.
- Do not include fabricated benchmarks or user outcomes.

VII. Discussion
- Interpret what local evidence supports and what it cannot support.
- Discuss design trade-offs: local AI vs runtime operations, PII redaction vs usability, consent vs in-flight requests, per-user throttling vs global capacity, soft deletion vs retention, RLS enablement without policies, and SQLite tests vs PostgreSQL deployment.
- Explain operational and privacy implications without legal compliance claims.

VIII. Threats to Validity and Limitations
- Single-project scope and external-validity limits.
- Author-supplied snapshot; no independent source-code inspection by the cloud model.
- Test implementation/environment limits and possible test-selection bias.
- No production deployment/traffic, real users, accessibility study, performance benchmark, live PostgreSQL, or external service validation.
- Date-sensitive dependency/test snapshot and worktree-attribution caveat if relevant.

IX. Reproducibility and Responsible Data Handling
- Give the reported test/build commands and the audit snapshot date.
- Explain which systems used fakes versus real services.
- State that exact reproduction requires the author to run the commands against the intended revision; the cloud model did not run them.
- Include secret/privacy precautions and limits on sharing data.

X. Conclusion and Future Work
- Answer each RQ conservatively.
- Summarize evidence-backed contribution and remaining uncertainty.
- Recommend staging PostgreSQL/Supavisor migration and RLS-policy review, real browser tests, concurrency tests, accessibility evaluation, external-provider review, retention/deletion policy, and backup/restore drills.
- Do not imply those tasks were completed.

Acknowledgment [AUTHOR INPUT REQUIRED]
References
Appendix (optional): claim-evidence table, test matrix, or author verification checklist.

FIGURES AND TABLES TO CONSIDER

Use only figures/tables that can be responsibly constructed from this prompt:

Fig. 1. High-level architecture and trust boundaries. Label database/provider/runtime components as intended or optional where not live-verified.
Fig. 2. Logical ERD overview with the 30-table groups. Caption must say “migration-derived; not live database introspection.”
Fig. 3. AI consent → best-effort redaction → local runtime → review → explicit save flow. Mark runtime logging/retention as unverified.
Fig. 4. Job-search consent → minimized query → results/matches → revoke flow. Mark already-started outbound requests as non-recallable.
Fig. 5. Payment proof → manual review → gated download flow; explicitly distinguish it from automatic payment settlement.
Table I. System components and trust boundaries.
Table II. Data categories, storage, external processing, and retention uncertainty.
Table III. Audit-reported hardening areas and local evidence.
Table IV. Verification snapshot, environment, and inference limits.
Table V. Unverified deployment questions/threats to validity.

Do not pretend these are screenshots or measured diagrams from a running production system. State when figures are conceptual reconstructions from the supplied description.

IEEE STYLE AND EDITORIAL REQUIREMENTS

- Use clear, compact academic prose and numbered headings.
- Define abbreviations at first use (e.g., personally identifiable information (PII), cross-site request forgery (CSRF), row-level security (RLS)).
- Use consistent terms for users, CV records, local AI runtime, provider, consent, and manual review.
- Abstract target: 150–250 words unless a specified venue says otherwise. It should include purpose, method, evidence-backed results, and key limitations.
- Index Terms: use a small set of relevant terms, not marketing phrases.
- Do not add equations unless a real quantitative model is available.
- Do not add logos, fabricated author metadata, unsupported ethical approval, or claims of IEEE endorsement/acceptance.
- Every table/figure must be cited in the body and include a clear caption, abbreviations, and evidence/source note.
- Prefer grayscale-safe charts and legible labels. Do not rely on color alone to communicate status.
- If asked for LaTeX, provide a generic IEEEtran-compatible starting point only; tell the author to verify the current official venue template, page limits, and submission rules.
- If asked for Word/Google Docs content, provide structured copy-ready text. Do not claim to have edited a cloud document unless actually authorized and connected.

FINAL RESPONSE FORMAT

Return these deliverables in this order:

1. Three title options and recommended title.
2. Scope statement and selected RQs.
3. Claim-evidence ledger (short but complete enough to audit).
4. Literature search/verification note, including any sources that remain unverified.
5. Full IEEE-style paper draft.
6. Reference list with verified details only; keep [REFERENCE NEEDED] items separate.
7. Author verification checklist:
   - confirm audit revision/date and test counts;
   - supply target venue/template/page limit;
   - supply authors/affiliations/funding/acknowledgments;
   - decide whether to add real PostgreSQL, browser, accessibility, concurrency, or user-study evidence;
   - approve claims and privacy disclosure.
8. Final overclaim/privacy/citation checklist.

Begin now using only the complete dossier in this prompt. Do not request a folder upload. Where the dossier does not support a detail, mark it transparently instead of guessing.
```

## Notes for the author

- The prompt is deliberately self-contained, but the cloud model still cannot independently confirm private implementation details or rerun local tests.
- For a stronger empirical paper, add new, reproducible PostgreSQL/staging, browser, accessibility, concurrency, or user-study evidence yourself before claiming those results.
- Pick a specific IEEE venue before final formatting. IEEE style alone does not determine the correct template, page limit, or submission policy.
- Verify author metadata, citations, technical claims, and any AI-use disclosure required by the venue before submission.
