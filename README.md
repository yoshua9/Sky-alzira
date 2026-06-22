# Sky Alzira

A mini habitacion.com-style booking flow for the Sky Alzira promotion (20
precommercialization studios in Alzira, Valencia), with an AI-native copilot
designed to guide a user from "I want to reserve" to a paid deal with a
generated contract and receipt.

## Demo (3–5 min)

▶️ **[Watch the walkthrough video](https://drive.google.com/file/d/1r4QRTsQ7jjlA_L-zlJ2VVWVmNtn6_3mE/view?usp=sharing)** (Google Drive)

Covers the reproducible happy path: search → lock unit → review conditions →
pay the reservation → final contract (signature event) → receipt.

## Stack

- **Backend**: Laravel 13 (PHP), API-only — no Blade, no Inertia.
- **Frontend**: Vue 3 + Vite + TypeScript SPA. Vue Router for navigation;
  Pinia only where state genuinely needs to persist across routes (the
  session token and the in-flight deal), not for page-local state like
  filters.
- **Database**: PostgreSQL.
- **Copilot** (milestone 5, not built yet): direct calls to the **Anthropic
  API** (Claude, `/v1/messages`) with tool use, implemented by hand inside a
  Laravel service — no agent framework (no LangGraph/CrewAI/PydanticAI/etc.).
  The tools are thin wrappers over the same backend services the REST
  endpoints already call; see `docs/north-star.md`.

## Quick start (Docker — primary path)

```bash
cp .env.example .env
docker compose up --build
```

- Frontend: http://localhost:5173
- Backend API: http://localhost:8000/api
- Postgres: exposed on host port `5433` (not `5432`), specifically to avoid
  clashing with a Postgres already running on the host. Doesn't affect the
  containers themselves — they talk to each other over the internal Docker
  network regardless.

Migrations and seeding run automatically on every container start (the
seeder is idempotent, so a restart doesn't fail or duplicate data). No manual
`php artisan migrate` step needed.

This works fully without any copilot credentials. To also have the copilot
working under Docker specifically, paste a real key into *this* root `.env`'s
`ANTHROPIC_API_KEY` (not `backend/.env` — see
[Copilot](#copilot-milestone-5) below for why there are two).

## Local development setup

This is how the project was actually built and is the better workflow for
active development (hot reload on both sides, no rebuilding images).

### Backend

```bash
cd backend
cp .env.example .env
composer install
```

Requires a local PostgreSQL instance (developed against Postgres installed
via Homebrew — `brew install postgresql@16 && brew services start postgresql@16`
on macOS). Create a database and role matching `backend/.env`'s
`DB_DATABASE`/`DB_USERNAME`, then:

```bash
php artisan migrate --seed
php artisan serve
```

Backend now runs at `http://127.0.0.1:8000`.

### Frontend

Requires Node 20.19+ or 22.12+ (Vite 8's own minimum — an odd-numbered
non-LTS Node release, e.g. 21.x, will crash on startup). `frontend/.nvmrc`
pins a known-good version; with `nvm` installed, run `nvm use` inside
`frontend/` first.

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Frontend now runs at `http://localhost:5173`, pointed at the backend via
`VITE_API_BASE_URL` in `frontend/.env`.

## Running tests

```bash
cd backend
vendor/bin/phpunit
```

Most of the suite runs the standard way, against an in-memory SQLite database
via Laravel's `RefreshDatabase`. One test does not, and needs a brief
explanation: `tests/Feature/Concurrency/LockUnitConcurrencyTest.php` proves
the no-double-booking guarantee by firing two real, separately-fired HTTP
requests at a genuinely concurrent server — it spins up its own
`php artisan serve` with `PHP_CLI_SERVER_WORKERS=4 --no-reload` against a
dedicated `habitacion_test` Postgres database, because SQLite (connection-isolated)
and a default single-worker dev server can't exercise a real database-level
locking race. It's part of the normal `vendor/bin/phpunit` run — no extra
command needed — but does require a reachable local Postgres (it creates and
migrates `habitacion_test` itself).

## Reproducible happy path

With the stack running (Docker or local dev), open the frontend and:

1. **`/`** — browse the listing; optionally filter by floor, area, price,
   features, or "Solo disponibles".
2. Click a unit with status "Disponible" → **`/units/{unitId}`**, showing the
   calculated payment plan.
3. Click "Reservar esta unidad" → creates the deal, locks the unit, and
   redirects to **`/deals/{dealId}/reservar`**, showing the lock confirmation
   and a live TTL countdown.
4. Click "Continuar a revisar condiciones" → **`/deals/{dealId}/condiciones`**.
   Review the payment plan again, check the acknowledgment box, click
   "Confirmar condiciones".
5. → **`/deals/{dealId}/pagar`**. A payment intent is created automatically;
   click "Simular pago con tarjeta" (sandbox — no real payment form or
   provider).
6. → **`/deals/{dealId}/confirmacion`**. The final contract and the receipt
   are generated and displayed automatically.
7. Click "Ver historial de la reserva" → **`/deals/{dealId}/timeline`**, the
   full event log for this deal in chronological order, with human-readable
   summaries and raw input/output available behind a "Ver detalles técnicos"
   toggle per event.

## Copilot (milestone 5)

Built: a floating button + side panel, alongside (not replacing) the manual
checkout flow above. It calls a manual tool-calling loop against Anthropic's
Messages API — no agent framework — using the same backend services the REST
endpoints call. Locking a unit, confirming payment, and signing the final
contract are gated behind an explicit confirmation card; everything else
(search, unit details, starting a reservation, reviewing conditions,
generating a draft contract, issuing a receipt) executes directly. Every
other milestone (search, reservation, locking, payment, contract/receipt,
timeline) also works fully without a copilot key — this is additive, not a
dependency for the rest of the stack.

- **Provider**: Anthropic (Claude), called directly via the Messages API
  (`/v1/messages`) with tool use. Read from `config('services.anthropic.api_key')`
  in the backend.
- **Feature flag**: `COPILOT_ENABLED` defaults to `false`. Set it to `true`
  once a real key is configured — see below for *which* `.env` file, since
  there are two and they're independent.

### Configuration — two separate `.env` files, both need the real key

`ANTHROPIC_API_KEY` and `COPILOT_ENABLED` exist in **both** root `.env` and
`backend/.env`, and they are not the same file read twice — each only
affects one of the two ways to run this project:

| File | Read by | Affects |
|---|---|---|
| root `.env` | `docker-compose.yml` (`${ANTHROPIC_API_KEY}` shell substitution) | `docker compose up` |
| `backend/.env` | Laravel directly (`php artisan serve`) | Local dev backend |

Pasting a real key into only one of them means the copilot works on *that*
path and stays disabled on the other (harmless — `COPILOT_ENABLED` just
stays `false` there — but easy to mistake for a bug if you're testing both
paths and forgot the second file). To have the copilot work everywhere, copy
the same real key into `ANTHROPIC_API_KEY=` in **both** files and set
`COPILOT_ENABLED=true` in both as well.
