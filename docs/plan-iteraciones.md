# Iteration Plan

## Milestones

1. **Data model + migrations + seeder**
   Depends on: `docs/spec.md` (data model + state machine already decided).
   Why first: everything else — endpoints, frontend, copilot, contracts — reads or writes these tables. Coding against a model that hasn't been migrated/seeded yet means coding blind; this also includes mapping the `sky-alzira.json` dataset's `blocked` status into our `available` state with the deliberate exceptions (a few units left as `locked`/`reserved_paid` for demo variety), per `CLAUDE.md`.

2. **Core transactional backend endpoints (lock, payment, idempotency)**
   Depends on: 1.
   Why next: this is the 25%-of-the-grade piece (no double-booking, TTL locks, idempotent payments, forced step order) and the riskiest part architecturally. Building it right before anything depends on it means the frontend and the copilot can both be built against a backend whose transactional guarantees are already verified by tests, instead of retrofitting locking/idempotency after the fact.

3. **Frontend checkout flow consuming those endpoints**
   Depends on: 2.
   Why next: gives a demonstrable, end-to-end happy path (search → lock → review conditions → pay) early, without yet needing the copilot or document generation. It also exercises the real endpoints from milestone 2 under normal UI usage, surfacing any contract mismatches before more is built on top.

4. **Contract + receipt generation**
   Depends on: 2 (deal must reach `paid`), 3 (checkout flow needs a screen to trigger and display these).
   Why next: contract/receipt generation only makes sense once a deal can actually reach `paid` through the real flow. Slotting it in right after the checkout flow keeps the "deal to paid receipt" path complete before introducing the copilot, which is the more complex and riskier remaining piece.

5. **Copilot tool-calling loop**
   Depends on: 1, 2, 4 — the copilot's tools (`SearchInventory`, `LockUnit`, `ConfirmPayment`, `GenerateFinalContract`, etc.) are thin wrappers over the same services these milestones already built and tested.
   Why next: per `docs/spec.md`, the copilot must reuse the existing transactional services rather than duplicate logic, so it can't be built — or even meaningfully tested — before those services and their underlying flow exist end-to-end. It also depends on `ANTHROPIC_API_KEY` being available; if it isn't, this milestone proceeds behind the `COPILOT_ENABLED` flag with the documented mocked fallback rather than blocking everything after it.

6. **Event timeline**
   Depends on: 2, 4, 5 (the more tool calls/endpoints exist, the more `deal_events` there are to display).
   Why next: the `deal_events` table is written incrementally by every milestone above (each transactional action and each copilot tool call already logs to it per `docs/spec.md`), so the timeline UI is mostly a read-only view assembled once there is enough real event data to make it worth building and demoing.

7. **docker-compose + polish**
   Depends on: all of the above.
   Why last: packaging and polish (README, docker-compose, final pass) are meaningful once the full system — backend, frontend, copilot, timeline — actually works; doing them earlier risks polishing something that still changes shape.

## Chosen order and why

The order follows a single rule: **build the layer that everything else depends on first, and never build on top of an unverified guarantee.** The transactional core (1-2) comes before anything that calls it (3-5), because both the frontend and the copilot are consumers of the same backend contract — verifying that contract once, early, avoids debugging double-booking or idempotency bugs simultaneously across three layers later. Contract/receipt generation (4) sits between the checkout flow and the copilot because it's a consumer of the transactional core like the frontend, but the copilot's tools need it to exist before they can wrap it. The timeline (6) is deliberately late because it's a passive observer of events produced by every earlier milestone — building it sooner would mean building it against incomplete data. Packaging (7) is last because it has no functional dependents; nothing else is blocked on it.
