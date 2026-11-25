# AGENTS.md — AGZAKHANA Pharmacy Marketplace

> **Purpose:** Persistent instructions for any AI coding agent working in this repository.
> **Placement:** Keep this file at the repository root as `AGENTS.md`.
> **Authority:** Follow these project instructions for every task unless a direct, explicit instruction from the human project owner overrides them. Do not assume earlier agent work is correct without inspecting it.
> **Scope:** The entire repository, including the Laravel backend, Flutter app, pharmacy/admin dashboard, tests, documentation, and infrastructure.

---

## 0. Non-negotiable operating protocol — READ FIRST, EVERY SESSION

**Before changing ANY code, you MUST:**

1. Read this entire `AGENTS.md` and the current repository `README.md`, relevant documentation, and the modules/files involved in the request.
2. Inspect the *actual codebase* and Git status. Do not assume a file, module, migration, framework package, or task is finished merely because it appears in the roadmap.
3. Identify the smallest requested deliverable, its dependencies, and affected contracts. If the request is an audit or planning task, **do not modify application code**.
4. Look for and preserve existing conventions. Recommend a change when an existing pattern is harmful rather than introducing competing patterns silently.
5. Before implementing a nontrivial task, write a brief plan: files expected to change, relevant schema/API impact, tests to add, and risks. If the task is blocked by missing product decisions, state the blocker clearly rather than inventing requirements.
6. Make the smallest coherent change that solves the task. Do not combine unrelated refactors, dependency upgrades, formatting sweeps, or new features.
7. Run the relevant available checks and tests. Clearly report what passed, what failed, and what could not be run. **Never claim tests passed unless they were actually executed.**
8. At task completion, update project progress documentation (see §12), summarize changed files, decisions, risks, test commands/results, and next dependencies. Leave the repository understandable to the next developer or agent.

**Never:**
- Invent implementation status, real pharmacy integrations, verified regulatory classifications, performance numbers, or completed tests.
- Modify unrelated working code; delete data; silently change a public API; or run destructive database operations without explicit authorization.
- Introduce microservices, Kafka, Kubernetes, database sharding, a generic repository layer, or a new framework because it sounds sophisticated.
- Put critical business rules only in a controller, Flutter client, browser timer, queue event, or frontend state.
- Treat a pharmacy listing as confirmed real-time stock.
- Auto-merge medicines solely because their names look similar; never silently substitute strength, dosage form, or pack size.

---

## 1. Project in one paragraph

**AGZAKHANA** is a localized Egyptian pharmacy marketplace. Customers use a **Flutter** mobile app to find exact pharmacy product variants (initially eligible OTC medicines, vitamins/supplements, and cosmetics), discover pharmacies that list them, and submit an order/request to **one chosen pharmacy**. Pharmacy employees work in a **web dashboard** to maintain listings and manually accept, reject, or propose sourcing the requested items. Pharmacies initially use **their own delivery staff** and collect **cash on delivery**. Administrators manually onboard and verify pharmacies. The marketplace starts with **one city**, validates behavior with a pilot, and is designed to grow without premature distributed-system complexity.

### Important product distinctions

- **Listed** means the pharmacy offers or may be able to obtain the product; it does **not** mean physically in stock now.
- **Confirmed** means the pharmacy explicitly committed to supply agreed items/quantities/prices; do not conflate this with a tentative sourcing offer.
- The exact sellable variant matters: brand/name, formulation, strength/concentration, route/release type when applicable, package quantity/size, and verified identifiers.
- A barcode printed by a manufacturer is **not** the same as a pharmacy's own shelf sticker or local SKU.
- Customer search is not medical advice. No automated medicine substitutions or unsafe product equivalence assumptions.

### Current agreed scope and assumptions

| Area | Working decision |
|---|---|
| Team | Three founders/developers; backend owner experienced with Laravel |
| Backend | Laravel (modular monolith), PHP, REST API |
| Database | PostgreSQL; PostGIS when location search is implemented |
| Customer app | Flutter |
| Pharmacy/admin dashboard | Laravel + React/Inertia, unless repo or owner specifies otherwise |
| Authentication | Laravel Sanctum; token-based mobile API and appropriate web sessions |
| Asynchronous work | Laravel queues; Redis/Horizon when needed |
| Real-time pharmacy alerts | Laravel Reverb when order notifications are implemented |
| Storage | Private object storage for uploads, object storage for product images |
| Payment/delivery | Cash on delivery; pharmacy-owned delivery initially |
| Pharmacy onboarding | Manually approved by admin at first |
| Initial products | Only legally eligible OTC items, cosmetics, and permitted supplements; medical/regulatory review required before real transactions |
| Catalog capacity assumption | Up to ~300,000 canonical variants for planning, **not a verified count** |
| Long-term association scale | Potentially hundreds of millions of pharmacy-product rows; benchmark, do not promise throughput |
| Pilot | 5 pharmacies / 100 customer requests, subject to legal review and readiness |

**Not settled yet:** Which price fields are mandatory; final medicine and cosmetic attributes; the exact pharmacy export format; whether a physical branch needs a separate entity; detailed sourcing/partial-order behavior; actual regulatory permissions. Confirm these at the relevant stage; do not present assumptions as finalized specifications.

---

## 2. End-to-end project pipeline and dependency map

### Planning milestones (conceptually discussed, NOT all implemented)

1. **Requirements & feasibility:** target users, single-city discovery, pharmacy confirmation, initial eligibility, ordering workflow, pilot criteria. **Conceptual planning complete; legal verification remains a launch gate.**
2. **Database architecture:** canonical products, categories, dosage forms, product barcodes, pharmacies, pharmacy listings, users, orders, order items. **Conceptual planning complete; production schema must be validated.**
3. **Product standardization:** exact variants, normalized attributes, manufacturer barcodes, aliases/local names, review of ambiguous matches. **Conceptual planning complete; validate with real data.**

### Implementation roadmap

| ID | Workstream | Core deliverables | Dependencies | Reported status / verification |
|---|---|---|---|---|
| F | Foundation | Laravel project, PostgreSQL, Flutter/dashboard scaffolds, local env, CI, API conventions, health endpoint | None | User reports Sprint 1 done; **agent must verify** |
| I | Identity & Access | Users, Sanctum, pharmacy membership, roles/policies, admin authorization, ownership tests | F | User reports identity/users/roles work started or built; **audit actual implementation** |
| C | Canonical Catalog | Categories, dosage forms, exact products, barcodes, admin management, catalog integrity tests | F | Planned unless repo proves otherwise |
| P | Pharmacy Management | Manual onboarding, verification, staff assignment, profile, operating hours, location | I | Planned unless repo proves otherwise |
| L | Pharmacy Listings | Pharmacy–product relationship, price/listing state, access controls, pagination | C + P | Planned unless repo proves otherwise |
| M | Imports & Matching | CSV staging, barcode matching, manual review, bulk upsert, reconciliation, job recovery | C + L | Planned unless repo proves otherwise |
| S | Discovery & Search | Product search, exact-variant selection, nearby pharmacy listings, pagination and measured indexes | C + L | Planned unless repo proves otherwise |
| O | Orders | Cart-to-order checkout, order items, state machine, idempotency, pharmacist decision, delivery/payment status | I + L | Planned unless repo proves otherwise |
| N | Notifications | Order broadcasts, authorized pharmacy channels, timeouts, reconnect recovery | O | Planned unless repo proves otherwise |
| H | Hardening & Pilot | Security, load tests, monitoring, backups/recovery, legal sign-off, controlled pilot | Relevant features above | Planned unless repo proves otherwise |

**Parallel implementation rules:**
- After **F**: **I** and **C** can proceed in parallel if schema/API contracts are agreed.
- After **I**: **P** can proceed while **C** finishes.
- After **C + P**: implement **L**.
- After **L**: **M**, **S**, and **O** can be built in parallel with clear contracts and separate ownership.
- After **O**: implement **N**; integrate frontend screens against versioned contracts and mock APIs beforehand.
- **H** is not a last-minute phase: test, security, observability and documentation apply throughout; final release gates come at the end.

**Start future sessions by locating the current task in this table and validating its dependency status.** Do not skip dependencies or mark entire phases complete on the strength of a single endpoint.

---

## 3. Required architectural style: SIMPLE, READABLE, MODULAR

**Use a modular monolith.** Module boundaries exist inside one Laravel application and one primary relational database; modules are **not** separate deployed services unless a real, measured requirement justifies that change.

### Responsibilities by layer

1. **Routes:** Route definitions and middleware only; keep concise and version public APIs under `/api/v1`.
2. **Controllers:** HTTP adaptation only: authorization entry, validated input, invoke one action/service, return API Resource/response. **No large queries, loops over imported rows, or business workflows in controllers.**
3. **Form Requests:** Input validation, sanitization where appropriate, and request-specific authorization; avoid duplicating domain rules here.
4. **Actions / Services:** Business use cases and rules, e.g. `CreatePharmacyListing`, `AcceptOrder`, `MatchImportedProduct`, `RunImportBatch`. Prefer **one readable action per important workflow**, shared small services only where they genuinely help.
5. **Models:** Eloquent relationships, casts, narrow query scopes. **No orchestration, network calls, cross-module side effects, or oversized model classes.**
6. **Queries / persistence:** Eloquent for ordinary CRUD; query builder or focused raw PostgreSQL for measured heavy joins, `COPY`, set-based imports, `UPSERT`, and performance-sensitive queries. Explain non-obvious SQL.
7. **Jobs / listeners:** Transport and background execution; delegate domain logic to actions/services. Jobs must tolerate retries and avoid duplicate side effects.
8. **Policies:** Enforce server-side role, pharmacy membership, and object ownership. Never trust a submitted `pharmacy_id` without verified membership.
9. **API Resources:** Stable, documented response shapes; do not expose model internals or sensitive columns by default.
10. **Tests:** Cover use-case behavior, authorization and invariants, especially failures and concurrency.

### Preferred structure (adapt to existing repo, do not move files wholesale)

```text
app/
  Domain/
    Catalog/
      Actions/
      Services/
      Models/
    Pharmacies/
      Actions/
      Services/
      Models/
    Listings/
      Actions/
      Services/
      Models/
    Imports/
      Actions/
      Services/
    Search/
      Actions/
      Services/
    Orders/
      Actions/
      Services/
      Models/
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
  Policies/
  Jobs/
  Events/
  Listeners/
  Notifications/
database/
  migrations/
  factories/
  seeders/
tests/
  Feature/
  Unit/
  Integration/
docs/
  architecture.md
  api-contract.yaml
  project-status.md
  decisions/
```

**Do not forcibly reorganize an existing functioning repository to match this tree.** Use the existing layout if it provides clear separation and document any deliberate divergence.

### Coding rules — MUST

- Follow the existing project style, Laravel conventions, PSR-12, and configured PHP formatters/static analysis.
- Use descriptive, consistent names: `pharmacyId`, `productId`, `CreateOrder`, `listingStatus`. Avoid vague names such as `data`, `doStuff`, or one-letter domain variables.
- Prefer straightforward functions and **small methods with one clear responsibility**. Extract only when it improves comprehension or testability; avoid meaningless indirection.
- Use dependency injection for meaningful collaborators; favor explicit method signatures and return types where practical.
- Keep data access predictable: avoid N+1 queries, unbounded `get()` on large tables, and massive Eloquent hydration during imports.
- Use database transactions for multi-record atomic changes. Keep transactions short; avoid calling external networks while holding locks.
- Use constraints, foreign keys, and uniqueness rules as the final data-integrity guard, not only validation code.
- Reuse established code; do not duplicate logic or create two competing sources of truth.
- Make errors explicit, actionable, and safe; do not leak secrets, raw SQL errors, tokens, or private customer details.
- Add comments for **why**, not obvious **what**; add short documentation for non-obvious invariants or trade-offs.
- Keep configuration in config/environment, not hard-coded in services or controllers. Never commit real secrets.
- Implement only what is requested plus essential correctness/security. **No speculative overengineering.**

### Coding rules — MUST NOT

- Fat controllers, god services, deeply nested conditionals, model observers with hidden business workflows, or copy/pasted authorization rules.
- One repository/service class per database table **by default**; only introduce interfaces/adapters when they solve a concrete complexity or testing need.
- Large multi-feature pull requests; implicit schema changes; breaking API behavior without a versioned migration path.
- Blindly use `Model::create()` in a loop for 50,000 import rows; loading entire catalogs into PHP memory; using Redis as the authoritative record of orders/listings.
- Add technology purely for popularity or hypothetical future scale.

---

## 4. Domain boundaries and invariants

### Catalog (canonical, shared)
- `products` holds **exact sellable variants**, never a loose medicine name only.
- `categories` and `dosage_forms` are shared lookups. A cosmetic need not have a medicine dosage form.
- `product_barcodes` stores verified manufacturer identifiers mapped to exact variants; barcode strings retain leading zeroes. Missing/conflicting/unverified identifiers go to review.
- One pharmacy's local name, price, or local barcode must not overwrite the shared canonical product.
- Keep original pharmacy names/SKUs available for import traceability.
- Do not silently merge products by spelling similarity; preserve strength, concentration, dose form, pack, and other identity-defining characteristics.

### Pharmacy and listings
- `pharmacies` represents the independent fulfillment entity for now; do not merge locations by proximity.
- `pharmacy_products` relates `pharmacy_id` and `product_id` and stores pharmacy-specific price, original/local name or SKU as needed, and listing state.
- Enforce uniqueness of `(pharmacy_id, product_id)` for active canonical listings unless a real use case demands a different key.
- A listing does **not** guarantee stock; only a pharmacy's explicit order response can establish accepted fulfillment.
- Pharmacy staff access is scoped by verified membership and server-side policies.

### Ordering
- One order belongs to one customer and one pharmacy; it contains **many order items**. Do not put a single `product_id` on `orders` to represent the whole cart.
- Create an order on submission as **pending confirmation**, not only after delivery. Do not move records between “pending” and “successful” tables.
- Enforce a documented order state machine (`pending_confirmation`, `accepted`, `preparing`, `out_for_delivery`, `delivered`, with `rejected`, `expired`, `canceled` paths). Final transitions and any sourcing/partial-offer states require explicit acceptance criteria.
- Preserve ordered product identity, quantity and agreed price **snapshots**; later catalog/price edits must not alter history.
- Separate order fulfillment state from cash collection/payment state.
- Validate all item IDs, quantities, prices and permissions on the server; never trust Flutter totals.
- Make checkout idempotent and protect concurrent state transitions transactionally.
- Expiration is enforced server-side; a browser timer is display-only.
- Notifications are delivery mechanisms, not the source of truth. Reconnecting dashboards must fetch pending orders from PostgreSQL.

### Imports
- Never treat an uploaded CSV as authoritative without identifying whether it is a **full snapshot** or **delta update**.
- Stage, validate, match, bulk-upsert, report mismatches, and reconcile intentionally. Do not delete listings simply because they are absent from a delta file.
- Use background jobs for large imports, with retry safety and visibility into partial failures.

---

## 5. Database and performance rules

- PostgreSQL is the **system of record**. Design indexes around measured queries; use `EXPLAIN (ANALYZE, BUFFERS)` and `pg_stat_statements` when possible.
- Keep the key access paths efficient: `(pharmacy_id, product_id)` for listing management; `(product_id, pharmacy_id)` for reverse discovery, if queries justify both.
- Indexes accelerate reads but cost writes/storage. Do not add speculative indexes without a workload reason.
- Use bounded pagination; consider keyset pagination for very large, ordered result sets.
- Benchmark realistic synthetic volumes and concurrent read/write patterns before any claim that a system supports 100M–600M relationships.
- No sharding, replicas, partitioning, cache layers, or search cluster **without an explicit, documented need**. These are options, not defaults.
- Write migrations that are reversible when feasible and safe for existing data. Plan backfills for major schema changes.
- When an operation is unexpectedly slow, measure before rewriting frameworks or introducing distributed systems.

---

## 6. API contracts, authentication, and security

- Flutter talks to a versioned Laravel JSON API. Inertia dashboard routes may call the **same application actions**; avoid duplicating domain logic across web and API endpoints.
- Use consistent status codes, pagination, validation error shapes, and API Resources. Document new/changed endpoints in `docs/api-contract.yaml` (or the repo's existing contract location).
- Use Sanctum in the mode appropriate to the client; secure web sessions with CSRF protection. Never claim the API is safe because the mobile UI hides an action.
- Enforce per-resource and per-pharmacy authorization on **every** modifying and private read endpoint; add tests for cross-pharmacy access.
- Apply rate limiting, least privilege, safe logging, secrets management, and appropriate data retention.
- Do not log patient-sensitive details, authentication tokens, or full prescription content. Prescription ordering is outside the agreed initial scope.
- Regulatory product eligibility and legally permitted online ordering/delivery in Egypt require qualified review **before enabling real transactions**. An AI agent must not invent approval or medicinal classifications.

---

## 7. Testing and acceptance rules

For each implementation task, include **at minimum**:

1. A happy-path test.
2. A validation/invalid-input test.
3. An authorization or ownership test when user-specific/pharmacy-specific data is involved.
4. An integrity/concurrency/retry test for orders, queues, imports, or any multi-step state change.
5. Contract checks if request/response behavior changed.

Prefer Laravel feature tests for HTTP and business workflows, unit tests for pure logic, integration tests for database-specific behaviors. Use PostgreSQL for tests that depend on PostgreSQL semantics; do not silently replace it with SQLite and claim equivalence. Use factories and realistic fixtures, avoid brittle test-order dependencies.

**Definition of done:** code readable and scoped; tests run and reported; authorization and failure paths covered; schema/API docs updated; progress record updated; outstanding risks explicitly documented.

---

## 8. Development order and team coordination

**Recommended ownership** (confirm with humans; do not assume permanently):

- **Backend developer:** Laravel modules, PostgreSQL migrations/indexes, API contracts, permissions, queue jobs, integration tests.
- **Flutter developer:** customer journeys and UI; use mock adapters from agreed API contracts until endpoints are ready.
- **Dashboard developer:** pharmacy/admin UI (React/Inertia); use shared backend actions and existing auth; mock screens as necessary.

**Rules for parallel work:**
- Publish/agree on endpoint and schema contracts **before** independent implementation.
- Assign a single owner to each migration or overlapping file change; coordinate cross-module migrations.
- Keep changes in small, focused branches/PRs and use CI as a merge gate.
- Frontend may proceed with mocks; mocks must be replaced and contract-tested at integration time.
- Do not let a frontend team member independently redefine security roles, business states, or price authority.

---

## 9. How to approach every requested feature

Use the following sequence, in this order:

```text
Understand task and current code
  → verify dependencies and existing tests
  → state design + acceptance criteria
  → inspect schema and API implications
  → implement the smallest vertical slice
  → validate authorization and error cases
  → add/update tests
  → run checks and benchmark if relevant
  → update docs and status
  → report exactly what changed and what remains
```

If the user requests **audit/review only**, stop after inspection and write a gap report; do not implement proposed fixes until asked.

Before choosing an architectural approach, briefly compare with the simplest alternative and explain why the selected approach is warranted. Challenge risky assumptions respectfully and concretely.

---

## 10. Required output format at the end of each agent task

Use this concise report in the final response:

```markdown
## Task result
- Task ID / name:
- Status: Complete | Partial | Blocked
- Summary of behavior delivered:
- Files changed:
- Database or API impact:
- Tests/checks actually run and results:
- Risks / unresolved decisions:
- Next dependent task(s):
```

For audit tasks, provide a prioritized **Complete / Partial / Missing / Unverified** gap report with evidence (paths and relevant symbols); do not guess.

---

## 11. Project progress ledger (verify before editing statuses)

This ledger is a **planning snapshot**, not proof of implementation. On every return, compare against the repository and update only facts supported by code/tests or an explicit human update.

| Workstream | Last known state | Next verification or action |
|---|---|---|
| F — Foundation | Reported completed by project owner | Confirm repository, migrations, CI, test command, and health endpoint |
| I — Identity & Access | Owner reports user/role work implemented | Audit Sanctum, memberships, policies, role escalation, and isolation tests |
| C — Catalog | Conceptual architecture agreed | Inspect for existing migrations; then implement catalog schema and constraints |
| P — Pharmacies | Planned | Verify onboarding, approval and membership requirements |
| L — Listings | Planned | Confirm catalog + pharmacy dependencies |
| M — Imports | Planned | Validate real CSV format and barcodes before committing to matcher |
| S — Search | Planned | Establish initial exact-product and location queries |
| O — Orders | Planned | Finalize order states, server-confirmation rules and price policy |
| N — Notifications | Planned | Implement after persistent order lifecycle |
| H — Hardening/Pilot | Planned, with ongoing quality checks | Test recoverability, data isolation, measured capacity, legal launch gates |

---

## 12. Persistent context and handoff between agent sessions

**Keep the following files in the repo (create only if they do not already exist, preserve existing content):**

- `AGENTS.md` — these enduring rules and the project summary.
- `docs/project-status.md` — **living implementation ledger**: completed task IDs, remaining tasks, blockers, responsible owners, last verified tests and results, and next recommended task.
- `docs/architecture.md` — actual architectural decisions, module boundaries, and data flow diagrams as implemented.
- `docs/api-contract.yaml` — current public endpoint contracts, or the established equivalent in the repository.
- `docs/decisions/` — short Architecture Decision Records for important deviations and trade-offs.

**At the start of every new session:** read `AGENTS.md`, `docs/project-status.md` (if present), and relevant implementation/decision docs. Verify significant claims against current code rather than treating docs as infallible.

**At the end of an implemented task:** update `docs/project-status.md` with date, task ID, summary, verification evidence, unfinished work, and immediate next dependency. Update other docs only where behavior/architecture actually changed. Do **not** rewrite or weaken these instructions automatically; changes to the rules require explicit project-owner approval.

**If context is incomplete:** record uncertainty and ask for the single essential decision only if you truly cannot proceed safely. Otherwise continue with the smallest reversible solution, marking assumptions explicitly.

---

## Final guiding principle

> **Readable, simple, correct, secure code beats clever architecture.** Make responsibilities clear, preserve one source of truth, keep domain behavior inside focused services/actions, verify with tests, and optimize only after measuring. Future developers and agents must be able to understand a feature by reading a small set of predictable files.
