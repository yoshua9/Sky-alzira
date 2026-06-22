# Agent Logbook

## Agent used
Claude Code (Anthropic CLI), single continuous session, driven from a `CLAUDE.md` at the repo root that fixed the stack, data model conventions, hard rules, and credential handling before any code was written.

## Workflow
- Spec-first: stack and repo scaffolded manually (not agent-generated), then data model, endpoints, and concurrency strategy designed and approved in `docs/spec.md` before any migration.
- Built as small vertical milestones (data model → core transactional endpoints → checkout UI → contracts/receipts → copilot → timeline → packaging), each one demoable before moving on.
- Every open design question resolved as an explicit, logged decision — never left implicit.
- Decisions logged as they happened, not reconstructed afterward.
## Key decisions and corrections

**Lock TTL** — lazy (computed on read), not a scheduled job. Simpler, deterministic to test, sufficient for scope.

**Session** — opaque `X-Session-Token` header, not Laravel cookie sessions. Avoids CORS/Sanctum overhead for a cross-origin SPA.

**Payment scope** — only the €6,000 reservation step is transactional. The rest of the 4-step payment plan is shown as information, not tracked step by step — matches the single `paid` deal state, keeps focus on what's graded.

**"Conditions reviewed" rule** — rejected the agent's first idea (implicit in `status=locking`), since it conflated two different facts. Added an explicit `terms_reviewed_at` field + a 10th tool/endpoint instead, auditable independently of the lock.

**Idempotency** — lookup by `deal_id` (unique per deal). Same key on a succeeded payment replays the cached result; a different key is rejected outright instead of silently succeeding.

**Unique contract/receipt per deal** — a plain unique constraint would have blocked the explicitly-repeatable contract draft. Used a Postgres partial unique index instead, scoped only to the final contract and the receipt.

**Frontend state** — first version cached the full deal in localStorage (a second source of truth that could drift). Corrected: added a `GET /deals/{id}` endpoint, frontend refetches instead of trusting a local cache. Same fix later applied to the copilot's chat history (see below).

**Docs language** — switched all delivered docs to English mid-project; safer when the evaluator's background is unknown.

**Internal vs. deliverable docs** — personal scheduling and a more granular session-by-session task breakdown kept entirely out of the repo. `docs/plan-iteraciones.md` only has the high-level milestones the brief asks for.

## Agent errors and how they were resolved
- Proposed "PHPUnit threads" for the no-double-booking test — not real parallelism, would have passed even with broken locking. Corrected to real concurrent HTTP requests against separate DB connections (dedicated Postgres test DB, multi-worker dev server).
- Left an index missing on a column the spec required querying by — caught in migration review, added.
- `composer install --no-dev` broke the Docker image because a leftover `User::factory()` in the seeder pulled in a dev-only dependency — caught by actually building the image clean, not assumed; the unused factory call was just dead scaffolding and got removed.
- First version of the copilot's "review mode" (pause before consequential actions) lived only as a system-prompt instruction — nothing stopped the model from skipping it. Replaced with a structural backend gate: the loop pauses and waits for an explicit confirmation endpoint before executing the 3 irreversible tools (locking a unit, confirming payment, signing the final contract), regardless of what the model decides to do.
- The copilot's chat panel went blank on a page refresh — the visible transcript wasn't persisted anywhere. The underlying conversation was never actually lost (the backend keeps the real history), so this was a display bug, not a data bug. Fixed with a read endpoint that rebuilds the transcript from the backend on load, including correctly showing a confirmation card as still-pending if the page was reloaded mid-decision.
## Strongest example of agent-driven (not just agent-following) design
In the payment confirmation service, the agent — unprompted — ordered the idempotency check *before* the deal-status precondition check. Reasoning: after a successful payment, the deal is no longer in the "pending payment" state, so checking status first would reject a legitimate retry (a client that never saw the first response) as a generic error instead of replaying the cached success. Validated, not corrected — a case of the agent reasoning past the literal spec.

## Verification approach
Every milestone was verified with real evidence, not just code review: the concurrency guarantee with two genuinely parallel HTTP processes racing for the same database row; the Docker packaging with a clean `docker compose up --build` from scratch, including a second restart to confirm idempotent seeding; the copilot's tool-calling loop and its confirmation gate with real Anthropic API calls (kept deliberately minimal — non-consequential checks were verified via Tinker instead, at zero cost); and the history-reload fix with an actual full-page reload, not just in-app navigation, for both a pending and an already-resolved confirmation card.