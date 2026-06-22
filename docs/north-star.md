# North Star

Sky Alzira is a mini habitacion.com-style reservation flow with an AI-native
copilot woven into the UX — it guides a user from "I want to reserve" to a
paid deal with a generated contract and receipt, executing real actions
instead of just chatting about them.

It matters because the hard part isn't the chat UI: it's the transactional
core underneath — no double-booking, TTL-based locks, idempotent payments,
and a forced step order the backend enforces no matter who's asking.

Single most important design decision: the copilot's tools are thin wrappers
over the exact same Laravel services the REST endpoints call (LockUnit,
ConfirmPayment, GenerateFinalContract...) — never a second, duplicated
implementation. One transactional core, two callers: HTTP and the copilot.
