# Audit Findings

Findings are based on the current working tree and the commands recorded in `PROGRESS.md`. A package advisory is not, by itself, proof that an affected application code path is reachable.

| ID | Severity | Area | File:line | Description | Evidence | Scenario | Fix | Status | Regression check |
|---|---|---|---|---|---|---|---|---|---|
| DEP-001 | High | Dependencies | `composer.lock:10-11` | The project was locked to `codeigniter4/framework` 4.7.5, which Composer reported as affected by four advisories: cache path traversal, mass-assignment protection bypass in `Model::replace()`, backslash path traversal in `sanitize_filename()`, and SQL injection involving named bind placeholders. Advisory IDs: PKSA-7z8z-2jkp-18gd, PKSA-v7k9-7zmf-6m6x, PKSA-vk35-6dgn-cnb1, and PKSA-src6-3rjb-q9pd. | Baseline `composer audit --no-interaction` returned four advisories; the lockfile initially selected v4.7.5. After updating to v4.7.7, `composer audit --no-interaction` reports no advisories. | An application path using an affected framework behavior with attacker-controlled input could permit unauthorized file deletion, mass assignment, path traversal, or SQL injection. Reachability in the application was not established. | Updated the locked framework version to v4.7.7 within the existing `^4.7` constraint. No application workaround was added. | Fixed | `composer audit --no-interaction`; `composer validate --no-check-publish`; full PHPUnit suite (131 tests, 1,029 assertions) |

## Review result

The bounded read-only security review did not verify an application vulnerability. This is not a claim that the entire application has been exhaustively proven secure. Review scope and the pre-existing dirty worktree are recorded in `PROGRESS.md`.
