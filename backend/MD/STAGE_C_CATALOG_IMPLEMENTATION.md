# AGZAKHANA — Stage C: Canonical Product Catalog

> **Document type:** Execution brief for a coding agent  
> **Stage:** C — Catalog (next after Foundation and Identity & Access)  
> **Primary backend:** Laravel + PostgreSQL  
> **Status at creation:** Planned; actual repository implementation MUST be inspected  
> **Authority:** The repository's root `AGENTS.md` remains the standing project guide. This document specifies the narrower Catalog-stage tasks. Do not override its security, architecture, testing, or handoff rules.

---

## 0. READ THIS BEFORE TOUCHING CODE

You are working on **AGZAKHANA**, a pharmacy marketplace starting in one Egyptian city. The customer-facing app is Flutter, and the pharmacy/admin dashboard is Laravel + React/Inertia unless the actual repository specifies otherwise. The Laravel backend is a **modular monolith**, not a collection of microservices.

### Mandatory execution protocol

1. **Read the complete repository `AGENTS.md` first**, then `README.md`, `docs/project-status.md`, `docs/architecture.md`, any API contract, and relevant source files.
2. **Inspect the existing code**, migrations, tests, Git status, framework version, and routes. Never assume that the foundation or Identity & Access has passed verification merely because a prior conversation said it was completed.
3. **Audit before implementing.** Create a concise gap matrix (Complete / Partial / Missing / Unverified), with concrete file and symbol references, for all Catalog requirements in this brief. Identify anything already implemented and avoid rewriting it.
4. **Make a file-by-file plan** showing intended changes, schemas/API contracts affected, tests, and dependencies. Implement in small, coherent task units; avoid a single giant change.
5. **Do not silently choose unresolved product rules.** If a rule changes what constitutes an exact medicine variant, barcode ownership, regulatory eligibility, or uniqueness, record the trade-off and request a human decision before implementing that specific rule. Continue with safe, independent work where possible.
6. **Keep code readable and simple.** Thin controllers; Form Requests for input; API Resources for output; focused actions/services for business use cases; small Eloquent models; authorization in policies/middleware; useful tests. No generic repository abstraction per model.
7. **Never invent test results.** Execute the relevant commands when available and report exact pass/fail/blocked outcomes. Use PostgreSQL for Postgres-specific tests; SQLite is not a substitute for checking Postgres constraints or query behavior.
8. **Update `docs/project-status.md` at the end** (and relevant API/architecture docs). Do not alter `AGENTS.md` without explicit authorization. Summarize changes, risks, decisions, and the next tasks.

### Strict boundaries

- **DO NOT** implement customer orders, pharmacy listings, CSV import pipelines, real-time stock, WebSockets, payment, location search, or Flutter UI as part of this stage.
- **DO NOT** connect to or modify real pharmacy databases, import real medical datasets, scrape official product lists, or represent synthetic catalog entries as verified medicines.
- **DO NOT** publish prescription-only medicines as orderable, invent legal approval, infer OTC classification from product names, or automatically substitute medicines.
- **DO NOT** introduce Redis, OpenSearch, sharding, partitioning, Kafka, microservices, or extra framework dependencies without a demonstrated stage requirement.
- **DO NOT** run destructive migrations, delete existing data, rewrite large unrelated modules, change roles, or broaden admin privileges.
- **DO NOT** match different strengths, formulations, routes, release types, or package sizes as the same sellable variant merely because names or barcodes look similar.

---

## 1. Why this stage exists

Create the **single authoritative catalog of exact sellable product variants** shared by all pharmacies. A pharmacy listing (implemented in a later stage) will reference `products.id` rather than duplicating the full product description.

### Agreed domain rules

- A product row represents an **exact variant**, not just a family name. Example: `Brand X, 500 mg, tablets, pack of 24` and `Brand X, 500 mg, tablets, pack of 48` are **different products**.
- Medicines, cosmetics, and permitted supplements can share one `products` table, with a controlled `product_type` value.
- `categories` is a shared lookup table for product classifications such as Pain Relief, Hair Care, Skin Care. It is **not** the same thing as dosage form.
- `dosage_forms` is a lookup for Tablet, Capsule, Syrup, Suspension, etc. It can be `NULL` for cosmetics when irrelevant.
- `product_barcodes` maps **manufacturer/verified product barcodes** to canonical products. A single product may have multiple identifiers. Pharmacy-created price stickers/local SKU codes are **not** global manufacturer barcodes.
- A barcode, product name, image, or category alone **does not prove** equivalence between medicinal products.
- Product images are helpful for recognition but are not proof of identity.
- Initial real-world ordering eligibility remains subject to verified product classification and Egyptian regulatory review; catalog storage and permission to order are separate concepts.

### Expected deliverable

A documented, tested Laravel Catalog module supporting admin catalog maintenance and safe, paginated catalog reads. **No actual pharmacy listing functionality in this stage.**

---

## 2. Task map and dependencies

```text
C-00 Repository audit and gap report
       |
       v
C-01 Confirm canonical product identity and schema decisions
       |
       +---------------------+
       v                     v
C-02 Lookup tables       C-03 Products + barcodes schema
       +---------------------+
                  |
                  v
C-04 Models and catalog actions/services
                  |
        +---------+----------+
        v                    v
C-05 Public catalog      C-06 Admin catalog APIs
     read APIs                (requires verified admin auth)
        +---------+----------+
                  |
                  v
C-07 Tests, fixtures, DB correctness checks
                  |
                  v
C-08 API docs, architecture notes, progress handoff
```

**Parallelism:** After C-01 contracts are agreed, lookup/schema work can be divided carefully if migration ownership is explicit. Public API response contract/mocked Flutter screens and dashboard mockups can proceed in parallel, but this stage's agent must not independently change those client applications. Admin endpoints are **blocked until existing Identity & Access admin authorization is verified**, not merely present by name.

---

## 3. Implementation tasks

### C-00 — Inspect existing state (REQUIRED FIRST)

**Work:**

- Discover current Laravel version and conventions; inspect `app`, migrations, route files, test setup, factories, authentication/policies, and API contract.
- Locate any existing Product, Category, DosageForm, Barcode models, migrations, controllers, resources, services/actions, indexes, and tests.
- Verify whether admin roles and protected web/API routes actually work. Check existing Identity & Access audit or tests if present.
- Report: existing behavior, gaps, duplicated/competing implementations, fragile assumptions, and safe implementation order.

**Output:** `docs/audits/catalog-stage-gap-report.md` with evidence paths, status for tasks C-01 to C-08, blockers and suggested next task.

**Do not modify application code during this inspection step.** Once inspection and the plan are complete, continue with safe approved implementation tasks if the current user request authorizes implementation. If the request is audit-only, stop here.

### C-01 — Set the product identity contract

**Work:**

- Document what identifies an exact product variant: canonical name, product type, brand, manufacturer where known, medicinal strength/concentration, dosage form, route/release characteristics if relevant, and package size/count; cosmetic-specific variant attributes may include shade, size, SPF, etc.
- Separate **display text** from **identity-defining structured attributes** where practical. Don't use a single free-text name to infer strength or package information.
- Choose simple, documented initial representations for optional and type-specific attributes. Do not create a forest of speculative tables.
- Define catalog publication/verification states separately from the future pharmacy listing state, and do not conflate `is_active` with verified legal orderability.
- Note any rules that are not yet verified; don't invent Egyptian medicines, barcodes, or regulatory classifications.

**Acceptance:** A short catalog schema decision exists in `docs/decisions/` or the project's established architecture-doc format; fields and unresolved decisions are explicit.

### C-02 — Categories and dosage forms

**Work:**

- Add or refine `categories` (`id`, `name`, `product_type`, appropriate timestamps; `parent_id` only if a verified near-term requirement exists).
- Add or refine `dosage_forms` (`id`, `name`, appropriate timestamps).
- Use controlled values for `product_type` (e.g. `medicine`, `cosmetic`, `supplement`) consistent across products and categories. Don't make spelling variants silently valid.
- Enforce category/product-type compatibility in application validation and, where reasonably supported by the chosen schema, in database constraints. If enforcement is only in code, document that limitation.
- Seed a small set of **generic** sample categories and dosage forms; use idempotent seeders rather than blind inserts.

**Acceptance:** Duplicate or incompatible lookup values are handled deterministically; tests cover normal and invalid cases.

### C-03 — Exact products and verified barcodes

**Work:**

- Add or refine `products` with an indexed ID, name, product type, references to category and nullable dosage form, relevant structured variant attributes, and a controlled publication/verification state.
- Add or refine `product_barcodes` with `id`, `product_id`, `barcode` **stored as string**, verified identifier type/source where needed, and timestamps.
- Preserve leading zeros in barcodes. Do not require a barcode on every product; missing identifiers are possible.
- Add foreign keys, unique barcode constraint for **verified global identifiers**, appropriate checks, and only justified indexes. On barcode conflict, **reject or flag for review**; never silently reassign it to another product.
- Avoid naive uniqueness rules based only on product name or `(name, strength)`. Explain how duplicate candidate detection will work until real pharmacy data supports robust identity keys.
- Keep this schema compatible with future `pharmacy_products` links without creating that table prematurely if it does not exist.
- Use safe, incremental migrations. Never reset a populated database without explicit approval.

**Acceptance:** Two distinct pack sizes remain two records; one product may have multiple barcodes; conflicting barcodes cannot silently bind to different products.

### C-04 — Catalog domain code (simple service modules)

**Preferred organization** (adapt to existing repo, do not restructure it wholesale):

```text
app/
  Domain/Catalog/
    Models/              # Product, Category, DosageForm, ProductBarcode
    Actions/             # CreateProduct, UpdateProduct, AddProductBarcode
    Services/            # CatalogQueryService, if genuinely useful
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
  Policies/
database/
  migrations/
  factories/
  seeders/
tests/
  Feature/Catalog/
  Unit/Catalog/
```

**Rules:**

- Controllers: validate/authenticate, call a focused action/service, return an API Resource.
- Actions/services: own meaningful product creation, modification, barcode conflicts, and domain invariants.
- Models: casts, relationships, and small scopes only; no hidden side effects or cross-module workflows.
- Favor Eloquent for normal catalog CRUD. Don't build a generic repository interface or custom ORM.
- Keep methods short and predictable; explicit names; avoid deeply nested `if` statements and over-abstracted helper layers.
- Use transactions for related product and identifier writes when atomicity is required.

**Acceptance:** No catalog business rule exists only in a controller; adding/editing a product is understandable by following a small number of files.

### C-05 — Read-only Catalog API

**Work:** Define and implement the smallest useful contract, consistent with the repository's routing and API conventions:

```text
GET /api/v1/categories
GET /api/v1/dosage-forms
GET /api/v1/products
GET /api/v1/products/{id}
```

- List endpoints use **bounded pagination** and allow basic, safe filters (e.g. type, category); avoid returning the entire catalog.
- Return exact variant attributes with clear field names; never present a generic brand match as a specific medicine variant.
- Public endpoints expose only approved/published catalog records, not draft/unreviewed administrative candidates.
- Add a stable API Resource shape and document error/validation behavior. Don't introduce fuzzy matching, multilingual search infrastructure, or pharmacy availability joins here.

**Acceptance:** Product list is bounded and filterable; product detail returns exact variant identity; draft/unapproved records aren't leaked through public endpoints.

### C-06 — Authorized Catalog admin API

**Dependency gate:** Verified existing admin authentication and authorization. If missing or uncertain, record **BLOCKED**, do not create shortcuts or open routes.

**Work:** Implement only the operations needed for controlled catalog maintenance, using the project's established route style:

```text
POST  /api/v1/admin/products
PATCH /api/v1/admin/products/{id}
POST  /api/v1/admin/products/{id}/barcodes
```

- Admin access is enforced **server-side** with existing roles/policies.
- Use Form Requests for validation, including category/type compatibility, numeric/size fields, and identifier structure.
- Guard sensitive identity fields when products already have downstream references. Define the policy for modifying identity-defining attributes; do not silently mutate an established product into another product.
- Do not expose a public endpoint to automatically create unverified product records from pharmacy free text.
- Avoid destructive hard-deletion endpoints until the reference and audit policy is agreed.

**Acceptance:** Admin operations work; unauthenticated, non-admin, and malformed requests fail appropriately; no permissions are broadened to make tests pass.

### C-07 — Testing, data integrity, performance sanity

**Work:** Add tests using the real project conventions and PostgreSQL where necessary:

- Category and dosage form seeding and validation.
- Creating distinct exact variants and not merging them accidentally.
- Barcode uniqueness, leading zero preservation, multiple identifiers per product, and conflicting barcode rejection.
- Nullable dosage form for cosmetics and compatibility checks for category/type.
- Public reads showing only approved/published records with pagination.
- Admin authorization: unauthenticated / customer / pharmacy-staff cannot alter catalog.
- Validation failures and transaction rollback for failed multi-record writes.
- Factories/fixtures with **clearly synthetic products**, not presented as clinically verified data.

For normal endpoint smoke testing, a small dataset suffices. Add a separate optional measured benchmark for 100K–300K catalog records only when fixtures and environment support it. Do not claim scalability solely because a migration completed.

**Acceptance:** Tests are executed and results recorded; any unrun check is explicitly reported. No data loss or failing current test suite due to the stage.

### C-08 — Docs, contract and handoff

**Work:**

- Update `docs/api-contract.yaml` (or existing API contract source) with actual routes, auth, filters, sample responses, and pagination.
- Update `docs/architecture.md` or focused Catalog docs with confirmed schema/relations, identity rules, and remaining assumptions.
- Update `docs/project-status.md` with **C-00 through C-08** statuses, concrete evidence, test results, and blockers. Do not mark all Catalog tasks complete just because one endpoint works.
- Report which modules are unblocked next: **Pharmacy Management (P, requires Identity)** and later **Listings (L, requires Catalog + Pharmacies)**.

**Acceptance:** Another engineer/agent can resume work without guessing the schema, contract, what was verified, or next dependency.

---

## 4. Agreement required before implementation

If the repository has no decision yet, **do not silently invent these as finalized business rules**:

| Question | Safe provisional approach | When to escalate |
|---|---|---|
| Which attributes uniquely distinguish a medicine? | Preserve structured strength, form, pack and related characteristics separately; prevent automatic merges | Before adding a composite uniqueness rule that could wrongly merge products |
| Must all products have a barcode? | No; allow missing barcode with explicit verification status | Before rejecting all barcode-less entries |
| Can category/type combinations differ? | Define one allowed type for each category and validate | If product can genuinely belong to several types/categories |
| Can a pharmacy add an unknown canonical product? | Not in this stage; admin-controlled review later | Before introducing public/pharmacy self-publishing |
| How are OTC and other eligibility statuses established? | Treat as unverified until backed by approved information | Before publishing as legally orderable |
| Are prices and pharmacy-local names part of `products`? | No; future `pharmacy_products` owns pharmacy-specific data | If somebody proposes adding pharmacy price/name columns to catalog |

---

## 5. Parallel-team coordination

| Owner | Can start after | Work allowed during Stage C |
|---|---|---|
| **Backend owner** | C-00 and C-01 | Migrations, actions/services, APIs, tests, documentation |
| **Flutter developer** | Draft C-05 contract | Product listing/detail screens against synthetic mocked API; no own product-identity rules |
| **Dashboard developer** | Draft C-06 contract | Admin catalog UI mocks/forms; integrate only after authorization is verified |

**Single migration owner at a time.** Agree on response shapes and field names before frontend integration. Separate branches/PRs for data model, APIs, and UI where appropriate. Do not have multiple agents independently edit the same migration files or invent different catalog models.

---

## 6. Definition of Done — Stage C

Do **not** report Stage C complete unless all applicable items are satisfied:

- [ ] Existing Catalog implementation was audited; prior code was reused where suitable.
- [ ] Canonical product-identity rules and unresolved attributes are documented.
- [ ] Categories and dosage forms have working schema, validation and tests.
- [ ] Products and manufacturer barcode mappings have safe integrity rules.
- [ ] Exact variants cannot be conflated by a sloppy normalization rule.
- [ ] Read APIs return bounded, stable catalog data; only approved/published entries are public.
- [ ] Admin APIs are protected by **verified** identity/authorization, or marked blocked if not safely implementable.
- [ ] Controllers are thin and domain behavior is in focused actions/services.
- [ ] Tests and checks actually run are listed with results.
- [ ] API contract and project status docs reflect **what truly exists**.
- [ ] No unrelated services, imports, orders or pharmacy listings were introduced.

If authorization is blocked, report the stage as **PARTIAL**, clearly listing dependencies rather than silently skipping the security requirement.

---

## 7. Required agent outputs

### At the beginning

Provide:

```markdown
## Catalog preflight
- Repository state and relevant existing files:
- Dependencies verified (Foundation / Identity):
- Existing Catalog behavior:
- Missing/partial Catalog requirements:
- Open product-identity decisions:
- Proposed first smallest code change:
- Tests that will demonstrate correctness:
```

### At the end of each task / agent session

Use this exact report structure:

```markdown
## Task result
- Task ID / name:
- Status: Complete | Partial | Blocked
- Behavior delivered:
- Files changed:
- Schema / API impact:
- Test commands actually executed and results:
- Remaining risks or decisions:
- Next dependency/task:
```

Maintain `docs/project-status.md` with the same facts. Do not claim success without code and test evidence.

---

## 8. Copy/paste starter prompt for the coding agent

> Read the repository `AGENTS.md` and `STAGE_C_CATALOG_IMPLEMENTATION.md` fully. We are starting **Stage C — Canonical Product Catalog**, after the foundation and Identity work. Inspect the existing Laravel/PostgreSQL project first; verify whether Identity/admin authorization is actually implemented. Complete **C-00**, create the evidence-based gap report and a minimal implementation plan, then proceed through **C-01 onward** in small safe changes that match existing conventions. Do not duplicate existing modules, invent business rules, introduce speculative services, or write business logic inside controllers. Keep code readable with focused actions/services, enforce database integrity, add tests, and update the API contract and project status after every completed task. If a decision could produce medically unsafe product merging or an authorization gap, stop that specific change and flag it. Report the exact files changed and tests run.

**Start with C-00. Then implement the smallest verified Catalog slice.**
