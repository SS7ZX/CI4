# Route-to-Filter and Authorization Matrix

Generated from the registered CodeIgniter route table and reviewed route/filter configuration in the current working tree. `Routes.php` was already modified before this audit, so this matrix describes the working tree rather than attributing routes to a clean commit.

## Legend

- **Global CSRF**: the global `csrf` before-filter is configured in `app/Config/Filters.php:79-83`. It applies to unsafe HTTP methods; GET routes are not treated as mutation endpoints.
- **Session**: the dashboard route group at `app/Config/Routes.php:34` applies the Shield session filter and the application credential-version filter.
- **AuthRates**: rate limiting is configured for matching login, registration, and password-reset URIs in `app/Config/Filters.php:111-115`.
- **Throttle**: an explicit controller-level rate limit is noted in the ownership/scope column.
- “None found” means no app-level limiter was identified for that route in this pass. It is an inventory result, not a confirmed vulnerability.
- “Proven” ownership/role checks refer to the current handler/service code paths reviewed for the route family. They do not imply database RLS policy enforcement.

## Public and authentication routes

| Method and path | Auth filter | CSRF | Rate limit | Role check | Ownership / scope |
|---|---|---|---|---|---|
| `GET /` | Public | N/A | None found | N/A | Public homepage |
| `GET /robots.txt` | Public | N/A | None found | N/A | Public metadata |
| `GET /sitemap.xml` | Public | N/A | None found | N/A | Public metadata |
| `GET /manifest.webmanifest` | Public | N/A | None found | N/A | Public install manifest |
| `GET /assets/icon.svg` | Public | N/A | None found | N/A | Public icon |
| `GET /offline` | Public | N/A | None found | N/A | Public offline fallback |
| `GET /healthz` | Public | N/A | None found | N/A | Public lightweight health response |
| `POST /webhooks/dana` | Public provider callback | Exempt from global CSRF on this exact path; authenticated by the currently configured HMAC check | None found | N/A | **Official-provider scaffold only**: valid signatures receive `503` because the official event/order/amount contract and payment update flow are not implemented. Keep `DANA_PAYMENT_ENABLED=false`. |
| `POST /api/webhooks/dana-mobile` | Public device callback | Exempt from global CSRF on this exact path; authenticated by `X-Webhook-Secret` | 120 per 60 seconds per IP | N/A | MacroDroid notification becomes a payment candidate or an unmatched/ignored log. It never approves payment or unlocks a CV download. |
| `POST /api/webhooks/dana-mobile/heartbeat` | Public device health ping | Exempt from global CSRF on this exact path; authenticated by `X-Webhook-Secret` | 20 per 60 seconds per IP | N/A | Updates a 10-minute listener-online marker in the configured cache. Share cache across application replicas. |
| `GET /login`, `POST /login` | Public | POST: Global CSRF | AuthRates | N/A | Authentication flow |
| `GET /register`, `POST /register` | Public | POST: Global CSRF | AuthRates | N/A | Account registration |
| `GET /auth/a/show`, `POST /auth/a/handle`, `POST /auth/a/verify` | Shield action flow | POST: Global CSRF | None found | N/A | Session action context, not a CV resource |
| `GET /login/magic-link`, `POST /login/magic-link` | Public | POST: Global CSRF | AuthRates | N/A | Password-reset request flow |
| `GET /password/reset-requested` | Public | N/A | None found | N/A | Generic reset-request confirmation |
| `GET /password/reset/(:segment)`, `POST /password/reset/(:segment)` | Public token flow | POST: Global CSRF | AuthRates | N/A | Reset token is validated by the handler |
| `GET /login/verify-magic-link` | Shield token flow | N/A | None found for this URI | N/A | Token-based authentication |
| `POST /logout` | Current Shield session | Global CSRF | None found | N/A | Acts on current session |

## Dashboard, CV, preview, export, and payment routes

| Method and path | Auth filter | CSRF | Rate limit | Role check | Ownership / scope |
|---|---|---|---|---|---|
| `GET /dashboard/` | Session | N/A | None found | No role check evidenced | Authenticated user's dashboard |
| `GET /dashboard/cv/ai` | Session | N/A | None found | No role check evidenced | AI flow start; no CV ID in route |
| `POST /dashboard/cv/ai/story` | Session | Global CSRF | None found | No role check evidenced | AI flow; current-user session |
| `POST /dashboard/cv/ai/consent` | Session | Global CSRF | None found | No role check evidenced | AI consent flow |
| `POST /dashboard/cv/ai/live` | Session | Global CSRF | None found | No role check evidenced | AI streaming flow |
| `POST /dashboard/cv/ai/review` | Session | Global CSRF | None found | No role check evidenced | AI draft review flow |
| `POST /dashboard/cv` | Session | Global CSRF | None found | No role check evidenced | Creates a CV for the current user |
| `POST /dashboard/cv/quick` | Session | Global CSRF | None found | No role check evidenced | Quick CV creation for the current user |
| `POST /dashboard/cv/ai/prepare` | Session | Global CSRF | None found | No role check evidenced | AI preparation flow |
| `POST /dashboard/cv/ai/generate` | Session | Global CSRF | None found | No role check evidenced | AI generation flow |
| `POST /dashboard/cv/ai/summary/refine` | Session | Global CSRF | None found | No role check evidenced | AI summary refinement |
| `POST /dashboard/cv/ai/save` | Session | Global CSRF | None found | No role check evidenced | Saves reviewed AI draft |
| `GET /dashboard/cv/(:segment)`, `GET /dashboard/cv/(:segment)/step/(:num)` | Session | N/A | None found | No role check evidenced | CV builder loads are owner-scoped in service code |
| `POST /dashboard/cv/(:segment)/autosave/(:num)` | Session | Global CSRF | 60 per 60 seconds | No role check evidenced | CV builder save checks ownership |
| `POST /dashboard/cv/(:segment)/photo` | Session | Global CSRF | 10 per 60 seconds | No role check evidenced | Photo upload checks CV ownership |
| `GET /dashboard/cv/(:segment)/photo` | Session | N/A | None found | No role check evidenced | Photo retrieval checks CV ownership |
| `POST /dashboard/cv/(:segment)/duplicate` | Session | Global CSRF | None found | No role check evidenced | Duplication is scoped to current user |
| `POST /dashboard/cv/(:segment)/delete` | Session | Global CSRF | None found | No role check evidenced | Deletion is scoped to current user |
| `GET /dashboard/cv/(:segment)/preview` | Session | N/A | None found | No role check evidenced | Renderer loads owner-scoped CV |
| `GET /dashboard/cv/(:segment)/preview/(:segment)` | Session | N/A | None found | No role check evidenced | Theme preview uses owner-scoped CV |
| `GET /dashboard/cv/(:segment)/pages` | Session | N/A | 12 per 60 seconds | No role check evidenced | Page-count operation checks ownership |
| `GET /dashboard/cv/(:segment)/download` | Session | N/A | 5 per 60 seconds | No role check evidenced | Download checks CV ownership and payment state |
| `GET /dashboard/cv/(:segment)/payment` | Session | N/A | None found | No role check evidenced | Checkout is CV-owner scoped |
| `GET /dashboard/cv/(:segment)/payment/status` | Session | N/A | None found | No role check evidenced | Private no-store status response is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/payment/proof` | Session | Global CSRF | 5 per hour | No role check evidenced | Proof submission is CV-owner scoped |
| `GET /dashboard/payments/qr` | Session | N/A | None found | No role check evidenced | QR retrieval for authenticated users |
| `GET /dashboard/payments/admin` | Session | N/A | None found | Admin check in handler | Admin payment queue |
| `GET /dashboard/payments/admin/status` | Session | N/A | None found | Admin check in handler | Private no-store pending count; counts all pending rows separately from the 50-row admin list |
| `POST /dashboard/payments/admin/qr` | Session | Global CSRF | None found | Admin check in handler | Admin QR upload |
| `GET /dashboard/payments/admin/proof/(:segment)` | Session | N/A | None found | Admin check in handler | Admin-only proof retrieval |
| `POST /dashboard/payments/admin/review/(:segment)` | Session | Global CSRF | None found | Admin check in handler | Admin-only approval/rejection |
| `POST /dashboard/payments/admin/invoice/(:segment)/review` | Session | Global CSRF | None found | Admin check in handler | Admin-only confirmation/rejection of a reported invoice candidate |
| `POST /dashboard/payments/admin/notifications/(:num)/match` | Session | Global CSRF | None found | Admin check in handler | Links an unmatched notification to an invoice as a candidate; separate admin confirmation is still required |
| `GET /dashboard/password` | Session | N/A | None found | No role check evidenced | Current user's account |
| `POST /dashboard/password` | Session | Global CSRF | None found | No role check evidenced | Current password required for update |

## Job search and tracker routes

| Method and path | Auth filter | CSRF | Rate limit | Role check | Ownership / scope |
|---|---|---|---|---|---|
| `GET /dashboard/cv/(:segment)/jobs` | Session | N/A | None found | No role check evidenced | CV workflow is owner-scoped |
| `POST /dashboard/cv/(:segment)/jobs/consent` | Session | Global CSRF | None found | No role check evidenced | Grants consent for owner-scoped CV |
| `DELETE /dashboard/cv/(:segment)/jobs/consent` | Session | Global CSRF | None found | No role check evidenced | Revokes consent for owner-scoped CV |
| `POST /dashboard/cv/(:segment)/jobs/consent/revoke` | Session | Global CSRF | None found | No role check evidenced | Form revocation for owner-scoped CV |
| `GET /dashboard/cv/(:segment)/jobs/preferences` | Session | N/A | None found | No role check evidenced | Preferences are CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/preferences` | Session | Global CSRF | None found | No role check evidenced | Preference update is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/refresh` | Session | Global CSRF | Configured refresh/search limits | No role check evidenced | Refresh workflow is CV-owner scoped |
| `GET /dashboard/cv/(:segment)/jobs/results` | Session | N/A | None found | No role check evidenced | Results are CV-owner scoped |
| `GET /dashboard/cv/(:segment)/jobs/match/(:segment)` | Session | N/A | None found | No role check evidenced | Match detail is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/match/(:segment)/save` | Session | Global CSRF | None found | No role check evidenced | Match action is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/match/(:segment)/hide` | Session | Global CSRF | None found | No role check evidenced | Match action is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/match/(:segment)/restore` | Session | Global CSRF | None found | No role check evidenced | Match action is CV-owner scoped |
| `POST /dashboard/cv/(:segment)/jobs/match/(:segment)/application` | Session | Global CSRF | None found | No role check evidenced | Tracker update is CV-owner scoped |
| `GET /dashboard/cv/(:segment)/jobs/applications` | Session | N/A | None found | No role check evidenced | Tracker listing is CV-owner scoped |
| `GET /dashboard/cv/(:segment)/jobs/insights` | Session | N/A | None found | No role check evidenced | Insights are CV-owner scoped |

## Route-level review notes

- All dashboard routes are covered by the Shield session and credential-version filters in the route group.
- Password reset/change alters the stored password hash; a later dashboard request rejects sessions carrying a fingerprint for the previous hash. Remember-me tokens are purged after password reset. Existing pre-deployment sessions without a fingerprint will need to sign in again.
- Global CSRF is configured; POST and DELETE routes are marked accordingly. This matrix does not prove browser-level token rotation or multi-tab behavior.
- Admin payment routes call an admin guard before performing the corresponding action.
- Mobile notification matching is advisory only: even a matching amount leaves the invoice awaiting admin confirmation; the official DANA callback remains an unimplemented, fail-closed scaffold.
- Mobile webhook rate limits and listener heartbeat use the configured cache/throttler stores. Multi-replica deployments need shared stores and staging verification.
- Owner-scoped CV operations use the current user ID and owner-scoped service loads according to the reviewed handler/service paths.
- PostgreSQL RLS is enabled without policies; it is not counted as a user-isolation control.
- The read-only security review did not verify a missing route authentication, owner check, or admin-role check. Detailed proof and live behavior remain subject to regression tests in later phases.
