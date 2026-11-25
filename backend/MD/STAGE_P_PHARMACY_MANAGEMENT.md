# AGZAKHANA — Stage P: Pharmacy Management

> **Document type:** Executable implementation brief for an AI coding agent
> **Stage:** P — Pharmacy Management (after Identity & Access; may run alongside Catalog)
> **Stack:** Laravel + PostgreSQL; pharmacy/admin dashboard uses the project's existing web stack
> **Repository authority:** Read root `AGENTS.md` first. This brief is subordinate to `AGENTS.md` and existing confirmed contracts.
> **Starting status:** **Not verified.** This document describes intended behavior, not proof it exists in the repository.

---

## 0. Agent operating instructions — non-negotiable

**Mission:** Audit, plan, and implement the *Pharmacy Management* domain with clear ownership and simple, maintainable Laravel code. Work in **small, reviewable tasks**, preserving the current repository's conventions.

1. **Read first:** `AGENTS.md`, `README.md`, `docs/project-status.md`, architecture documents, API contract, and relevant source/tests. Check `git status` and discover the actual Laravel/PHP versions and authentication setup.
2. **Audit before edits:** Inspect existing pharmacy models, migrations, controllers, policies, user/pharmacy membership, roles, routes, tests, and dashboard dependencies. Record evidence in `docs/audits/pharmacy-stage-gap-report.md`. Do **not** modify application code during **P-00**.
3. **Never assume implementation is complete** because a stage was marked complete in a conversation. Label each requirement **Complete / Partial / Missing / Unverified / Blocked** with file paths and behavior evidence.
4. **Verify dependencies:** Stage P needs working Identity & Access for admin permissions and authenticated pharmacy staff. If Identity is insecure or incomplete, mark dependent tasks **BLOCKED**; do not bypass policy checks to make features work. Catalog does **not** need to be complete to implement Stage P; Listings needs **both** Stage P and Catalog.
5. **Make a short file-by-file plan** before each nontrivial task. Explain business behavior, migrations/API impact, authorization, tests, and unresolved decisions.
6. **Implement only the approved task(s).** A request to audit means **audit only**. A request to implement may proceed in dependency order after presenting the audit/plan, without silently resolving business-critical uncertainties.
7. **Keep it readable:** Thin controllers; validation in Form Requests; authorization in Policies; meaningful business operations in small Actions; shared Services only for truly reusable domain logic; models primarily for state, casts, relationships, and narrow scopes. Avoid generic repositories and architecture ceremony.
8. **Preserve data and contracts:** Never reset production data, run destructive migrations, change Identity's role semantics, alter public API responses, or introduce new dependencies without explicit justification and authorization.
9. **Verify with actual commands and tests.** Report exactly what passed, failed, or could not run. Use PostgreSQL when database-specific behavior must be tested; SQLite is insufficient for verifying PostgreSQL constraints.
10. **Handoff every completed task:** Update `docs/project-status.md`, relevant domain docs and API contract, and give changed files, tests, risks, and next dependencies. Do not edit `AGENTS.md` unless the project owner expressly asks.

### Absolutely out of scope for Stage P

- `pharmacy_products` listings, product prices, catalog matching, barcodes, or CSV imports (Stages **L/C/M**).
- Customer cart, checkout, order transitions, payment collection, delivery drivers, dispatch, or sourcing requests (Stage **O**).
- Customer product search, geo ranking, or availability guarantees (Stage **S**).
- WebSockets, Laravel Reverb, dashboard sound notifications, and order expiration (Stage **N**).
- Self-service public pharmacy signup **unless explicitly approved later**; onboarding is performed by an internal administrator for now.
- A speculative pharmacy-chain/branch hierarchy. Treat each independently registered fulfillment location as one `pharmacy` in the current stage. **Do not merge by geographic proximity.**
- Automatic legal licensing checks or claims of regulatory approval. Human verification is recorded; legal requirements still need review.
- Microservices, additional databases, Kafka, Kubernetes, sharding, new auth systems, generic CRUD generators, or a large permissions framework solely for this stage.

---

## 1. How AGZAKHANA works, and where Stage P fits

AGZAKHANA is a localized Egyptian pharmacy marketplace. A customer searches for an **exact** eligible product variant in the Flutter app, chooses **one pharmacy** that lists it, and submits a request. The pharmacy reviews and manually confirms or declines the request in its web dashboard. Early fulfillment uses the pharmacy's own delivery personnel and cash on delivery. A product listing does **not** prove current stock.

**Stage P answers:**
- Who is this pharmacy and where is it located?
- Has an internal admin reviewed/approved it for platform participation?
- Which authenticated staff accounts may manage it?
- What contact, operating-hour, delivery-availability, and request-acceptance settings does it have?
- Is the pharmacy permitted to participate in *future* Listings/Orders workflows?

**Stage P does not answer:** Which medicines it sells, what they cost, whether stock is available, or whether an order is confirmed.

### Dependency map

```mermaid
flowchart LR
    F[Foundation] --> I[Identity & Access]
    F --> C[Catalog]
    I --> P[Stage P: Pharmacies]
    P --> L[Listings]
    C --> L
    L --> M[Imports]
    L --> S[Search]
    L --> O[Orders]
    O --> N[Notifications]
```

**Ownership rule:** Identity owns login, user roles, and the authoritative membership/permission contract. Pharmacies owns pharmacy profile and lifecycle. Pharmacies may use the existing membership mechanism but **must not create a second competing role/membership system**.

---

## 2. Stage P business workflow

### A. Administrator onboards a pharmacy

1. Admin signs in through the existing secure Identity system.
2. Admin enters pharmacy name, address/city, business contact, and available identifying/licensing details.
3. Backend validates input and creates a pharmacy as **`pending_verification`** (or the approved equivalent in the existing project).
4. The admin reviews supplied evidence **outside/inside the platform according to the team's actual process**; store only necessary verification metadata safely. Creating a row does not imply legal verification.
5. Authorized admin transitions pharmacy to **`verified`** (or rejects it), recording actor, decision time, and appropriate reason/audit trail.
6. Admin assigns an existing user or safely invites a new user to act for the pharmacy, using **existing Identity capabilities**. Never email or expose a plaintext password. Do not invent new invitation infrastructure if the project already has a safe account setup flow.
7. Staff signs in, sees only the pharmacies they are authorized to manage, and can edit only permitted fields.

### B. Pharmacy staff maintains its profile

1. Authenticated staff opens the dashboard and the backend resolves their active pharmacy **from verified membership**, not a client-provided `pharmacy_id` alone.
2. Staff can view permitted profile fields and update allowed operational data: contact phone, address, opening hours, request-acceptance setting, delivery availability, etc.
3. Backend validates changes, authorizes the **specific operation and target pharmacy**, and records important changes as needed.
4. Staff cannot change `verification_status`, verified-by, platform identifiers, or other admin-only fields.

### C. Pharmacy is suspended or unavailable

1. Authorized admin may suspend an approved pharmacy and record a reason and timestamp.
2. Suspended/unverified pharmacies must be **ineligible for future public discovery and new order acceptance**. Downstream modules must use a documented eligibility rule rather than each inventing one.
3. Existing historical data must be retained. Suspension is **not** deletion.
4. Operational availability is distinct from verification: a verified pharmacy can be closed or temporarily stop accepting requests without losing its verification.

### D. Later module interaction (contract only; do not implement yet)

- **Listings** asks: is this pharmacy verified and authorized to manage listings?
- **Search** asks: is this pharmacy eligible for public results, and what is its location?
- **Orders** asks: can this pharmacy currently receive new requests based on verification, operating hours, and its availability settings?
- **Notifications** uses a verified pharmacy ID and authorized staff membership to send private alerts.

---

## 3. Domain boundary and preferred code shape

The application is **one Laravel modular monolith**. Stage P is a business module, not a microservice.

Suggested organization, **only if compatible with the existing repo**:

```text
app/
  Domain/
    Pharmacies/
      Models/
        Pharmacy.php
        PharmacyOperatingHour.php          # only if schedule needs separate rows
      Actions/
        CreatePharmacy.php
        VerifyPharmacy.php
        RejectPharmacy.php                 # only if required
        SuspendPharmacy.php
        UpdatePharmacyProfile.php
        UpdatePharmacyOperatingHours.php   # only if approved in P-01
        AssignPharmacyStaff.php            # delegates to Identity membership contract
      Services/
        PharmacyEligibility.php            # only if shared eligibility rules justify it
  Http/
    Controllers/Api/V1/Admin/
    Controllers/Api/V1/Pharmacy/
    Requests/
    Resources/
  Policies/
    PharmacyPolicy.php

database/
  migrations/
  factories/
  seeders/

tests/
  Feature/Pharmacies/
  Unit/Pharmacies/

docs/
  domains/pharmacies.md
  audits/pharmacy-stage-gap-report.md
  decisions/
  project-status.md
```

**Design rules:**

- **Controller:** HTTP request → authorization → validated data → one focused action → API Resource. No multi-step business workflows in controller methods.
- **Form Request:** input shape, constraints and request authorization where suitable; never trust the front-end form to protect admin-only fields.
- **Policy:** admin vs. pharmacy staff vs. customer permissions, and per-pharmacy ownership. Return consistent `401`, `403`, or deliberately hidden `404` responses per established API convention.
- **Action:** one meaningful operation such as `VerifyPharmacy`; use transactions when updating several related records atomically.
- **Service:** only for cohesive reusable rules, e.g. computing whether a pharmacy is eligible to receive a request. Do not create `PharmacyService` with every operation or an interface per table.
- **Model:** relationships, casts, and small scopes; do not hide verification/suspension workflows inside observers.
- **Cross-domain access:** use Identity's established membership interface/model or action. Avoid circular imports and duplicate roles.
- **Database:** PostgreSQL constraints/foreign keys enforce core integrity; only add indexes for justified queries.

---

## 4. Data contract to validate before migrations

**P-01 is a decision gate.** Inspect the existing schema first; the names below are illustrative candidates, not instructions to create duplicate columns.

### `pharmacies` (core)

| Field | Why it exists | Rule / caution |
|---|---|---|
| `id` | Stable pharmacy identity | Primary key, use existing ID style |
| `display_name` or `name` | Public-facing pharmacy name | Required; use the existing repo naming convention |
| `legal_name` | Legal/business identity, if needed | Decide whether required after talking to pharmacies |
| `contact_phone` | Operational contact | Validated; protect from needless public exposure |
| `address`, `city`, `governorate` | Delivery/service location | Normalize according to actual pilot locality; no invented address schema |
| `latitude`, `longitude` | Geographic filtering later | Nullable until verified; validate ranges; PostGIS can come in Stage S |
| `verification_status` | Admin-reviewed participation status | Controlled allowed values and documented transitions |
| `verified_at`, `verified_by` | Audit of verification | Nullable; admin-only; user FK where feasible |
| `suspension_reason` / audit record | Why access was restricted | Admin-only; choose minimum necessary storage |
| `accepting_requests` | Manual operational on/off switch | Not a substitute for verification or working hours |
| `delivery_enabled` | Offers own delivery service | Operational flag, not promise for every address |
| `timezone` | Hours interpretation | Default `Africa/Cairo` for initial locality; configurable if needed |
| `created_at`, `updated_at` | Audit and maintenance | Laravel timestamps |

**Important questions requiring a recorded answer before implementation:**

1. Is `pharmacies` one physical store or one chain/business? **Current default: one independent fulfillment location**; defer chain hierarchy until verified with actual chain pharmacies.
2. What license identifier/evidence can the team actually verify? Do not invent a guaranteed-valid format or external validation API.
3. What verification states and transitions are required? Recommended start: `pending_verification`, `verified`, `rejected`, `suspended`. If existing code uses different states, reconcile rather than duplicating.
4. Can staff edit location and legal name after verification, or must that request admin re-review? **Recommended: protect identity-sensitive fields** and require admin approval for material changes.
5. Is price/listing required during onboarding? **No:** that's Stage L.
6. Does profile/API expose exact verification documents or internal notes? **No, by default.** Store privately with restricted access if required at all.

### Pharmacy staff membership

**Inspect Identity first.** Likely shape is `pharmacy_users (pharmacy_id, user_id, role/status)` or an equivalent existing model; **do not recreate** it if it already exists. Ensure a user may be assigned to a pharmacy only by a permitted actor, duplicates are prevented, and staff can be revoked. A customer/ordinary pharmacy employee cannot self-promote or join another pharmacy by changing an ID.

If the existing Identity module has no membership contract, **mark P-04 blocked**, document the exact missing Identity change, and request authorization to extend Identity instead of inventing a competing `pharmacy_staff` table.

### Operating hours and availability

Use **a simple, documented model** compatible with actual pharmacy schedules.

- For multiple opening windows (e.g. morning/evening shifts), a separate `pharmacy_operating_hours` table with `pharmacy_id`, weekday, start/end time and an explicit overnight rule is reasonable.
- If the pilot only needs a single weekly schedule, don't build a general scheduling engine. Define how closed days, overnight shifts, and timezone handling work; clarify exceptional holidays if needed.
- A manual `accepting_requests` flag is a separate override, not proof that the pharmacy currently has an operator online.
- Don't auto-promise delivery ETA or create a driver/delivery-zone optimizer in Stage P.
- Define an explicit fail-safe if hours have not been configured (recommend **cannot receive new live orders** unless a deliberate admin-approved exception exists).

### Eligibility contract for future modules

Document a reusable rule that distinguishes:

1. **`isVerified`** — admin-approved participation (not legal assurance by itself).
2. **`isPubliclyDiscoverable`** — eligibility for public pharmacy results; at minimum excludes pending/rejected/suspended records.
3. **`canReceiveNewRequests`** — additionally considers manual availability, schedule, and any other explicitly approved restrictions.

Avoid scattering variants of this rule across Controllers, Listings, Search, and Orders. Implement only the portion needed now, and document downstream use clearly.

---

## 5. Work breakdown: ordered tasks, dependencies, acceptance criteria

### P-00 — Existing-state audit (**MUST RUN FIRST, NO CODE CHANGES**)

**Inspect:** identity roles/membership, pharmacy-related classes and migrations, Laravel Sanctum/session auth, routes, policies, factories, tests, admin web UI conventions, and existing docs/API specifications.

**Deliver:** `docs/audits/pharmacy-stage-gap-report.md` containing:

- A table for P-01 through P-09: **Complete / Partial / Missing / Unverified / Blocked**.
- Evidence (file paths and symbols or test names), contradictions, and security risks.
- Confirmed Identity dependencies (admin policies, memberships, permission tests).
- Proposed minimal implementation order and a list of human decisions needing confirmation.

**Stop after the audit if the instruction is audit-only.**

### P-01 — Confirm pharmacy business and schema contract

**Depends on:** P-00; confirmed Identity integration approach.

- Resolve pharmacy identity, verification lifecycle, staff permissions, editable fields, location fields, operating-hours model, and availability settings.
- Decide what admin evidence to record and how to restrict it; do not overcollect licensing documents.
- Write `docs/decisions/pharmacy-management-contract.md` (or established ADR path) with allowed states, transitions, API rules, and deferred decisions.
- Align the contract with current Identity and existing database naming.

**Acceptance:** A human-readable contract exists; unresolved identity/security decisions are explicitly blocked rather than silently guessed.

### P-02 — Core database and models

**Depends on:** P-01.

- Create/refine `pharmacies` migration and Eloquent model **without duplicating existing objects**.
- Add constraints and required foreign keys; use safe defaults and nullable fields only where justified.
- Add operating hours table **only when the contract requires it**.
- Add factory and synthetic test fixtures; don't use invented real license credentials.
- Avoid premature GIS types or unusual indexes without queries to justify them.

**Acceptance:** Migration applies cleanly on PostgreSQL; relationships are correct; database enforces intended nullability/uniqueness; migration does not drop existing data.

### P-03 — Admin onboarding and verification

**Depends on:** P-02 and verified admin authorization.

- Implement focused Actions such as `CreatePharmacy`, `VerifyPharmacy`, `SuspendPharmacy` and, if required, `RejectPharmacy`.
- Admin creates a pending record, reviews it, and performs explicit allowed status transitions.
- Record actor/time and the minimum required reason/audit information.
- Protect verification fields against mass assignment and non-admin modification.
- Add secure admin routes/controllers/Requests/Resources per existing contracts.

**Acceptance:** A non-admin cannot create, verify, suspend, or alter verification fields; invalid transitions fail cleanly; status changes are auditable.

### P-04 — Pharmacy staff assignment and membership

**Depends on:** P-01 + P-02 + verified Identity membership system; may run alongside P-03 after contracts stabilize.

- Reuse current user roles and membership; implement safe assignment/removal of staff to a target pharmacy.
- Establish which actor may manage staff; **default to admin-only onboarding** until verified otherwise.
- Prevent duplicates and unapproved self-assignment/role escalation.
- Use existing credential invitation/reset methods. Never send plaintext passwords.
- Ensure revoked/suspended staff are denied privileged access promptly; identify token/session invalidation requirements based on actual auth implementation.

**Acceptance:** Unauthorized users cannot join or manage another pharmacy; valid staff can access only assigned pharmacy resources; revocation is effective and tested.

### P-05 — Pharmacy profile APIs and edit permissions

**Depends on:** P-02 + P-04 (or verified direct membership authorization).

- Implement self-profile read/update for authorized pharmacy staff.
- Explicitly whitelist editable fields and protect business identifiers, verification state, and admin-only notes.
- Return stable API Resource shapes; do not expose internal evidence or other staff's private details.
- Prefer scoped routes (`/pharmacy/profile`) using authenticated context; avoid arbitrary pharmacy IDs for staff mutations.

**Acceptance:** Authorized staff may update permitted data, cannot change restricted fields, and cannot read/edit another pharmacy's nonpublic profile.

### P-06 — Operating hours and delivery/request settings

**Depends on:** P-02 + P-04 + relevant P-01 decisions; can run alongside P-05 in separate files.

- Store and validate operating hours, weekly schedule, manual request-acceptance setting, and own-delivery availability according to approved minimal contract.
- Implement a focused availability/eligibility calculation if more than one caller needs it; centralize business rules.
- Keep time interpretation explicit for Egypt, including overnight windows if supported.
- Do **not** build order expiry, dispatch, coverage optimization, or notification infrastructure here.

**Acceptance:** Settings can be read and updated by authorized staff; invalid times are rejected; suspended/unverified pharmacies never qualify for new requests; schedule behavior is tested.

### P-07 — API authorization and contract review (continuous, not postponed security)

**Depends on:** APIs from P-03 through P-06.

- Consolidate policy usage and verify all routes are authenticated/authorized as appropriate.
- Ensure public API surfaces only approved, minimal pharmacy information (if public reads are included at all).
- Check mass-assignment protection, error messages, rate limiting per existing policy, and leakage of admin notes or verification evidence.
- Update `docs/api-contract.yaml` or the existing contract file.

**Acceptance:** Route-by-route permission matrix and response shapes are documented and enforced; no cross-pharmacy leakage.

### P-08 — Tests and integration verification (write incrementally)

**Depends on:** features implemented.

- Add tests **alongside** each task, then run an end-to-end Stage P verification suite.
- Test admin-only onboarding, explicit allowed/rejected transitions, staff membership, revocation, ownership, private/public resource exposure, settings, and schedule edge cases.
- Verify PostgreSQL constraints on PostgreSQL. Execute the repo's actual formatter/static analysis/testing commands.
- Include a factory-based flow: admin creates pharmacy → verifies → assigns staff → staff logs in → edits allowed profile → unauthorized user denied → admin suspends → pharmacy becomes ineligible.

**Acceptance:** Relevant tests have actually run and results are recorded; regressions and limitations are visible, not hidden.

### P-09 — Documentation and handoff

**Depends on:** all implemented tasks or clearly documented blockers.

- Update `docs/domains/pharmacies.md` with domain ownership, actions, schema, status transitions, membership permissions, hours/timezone rules, and downstream contracts.
- Update `docs/api-contract.yaml` with real routes/authorization, validation errors, and response samples.
- Update `docs/project-status.md` with **evidence-based status** per P task.
- Give changed files, executed tests/results, security review, unresolved decisions, and next task.

**Acceptance:** A new developer or agent can resume Stage P without reverse-engineering decisions from chat messages.

---

## 6. Suggested initial API surface (confirm against existing routes)

These are **proposed** routes. Do not create duplicates or override existing routes. If the admin/pharmacy dashboard uses Inertia web controllers instead of JSON for some actions, reuse the same Actions/Policies, and document the actual public API separately.

| Caller | Method | Path | Intent |
|---|---|---|---|
| Admin | `POST` | `/api/v1/admin/pharmacies` | Register pending pharmacy |
| Admin | `GET` | `/api/v1/admin/pharmacies` | Paginated admin list/filter |
| Admin | `GET` | `/api/v1/admin/pharmacies/{pharmacy}` | Internal detail |
| Admin | `POST` | `/api/v1/admin/pharmacies/{pharmacy}/verify` | Verify pharmacy |
| Admin | `POST` | `/api/v1/admin/pharmacies/{pharmacy}/reject` | Reject after review, if contract includes it |
| Admin | `POST` | `/api/v1/admin/pharmacies/{pharmacy}/suspend` | Suspend verified pharmacy |
| Admin | `POST` | `/api/v1/admin/pharmacies/{pharmacy}/staff` | Assign permitted user |
| Admin | `DELETE` | `/api/v1/admin/pharmacies/{pharmacy}/staff/{user}` | Remove/revoke membership |
| Staff | `GET` | `/api/v1/pharmacy/profile` | Read authenticated pharmacy profile |
| Staff | `PATCH` | `/api/v1/pharmacy/profile` | Update permitted profile fields |
| Staff | `GET` | `/api/v1/pharmacy/operations` | Read hours/availability settings |
| Staff | `PATCH` | `/api/v1/pharmacy/operations` | Update hours/availability settings |

**Routing concerns:**

- Define how the system selects an **active pharmacy** when a staff member belongs to multiple pharmacies. If no selection exists, require a verified membership-scoped target rather than choosing silently.
- Public pharmacy browsing is future Stage S; do not leak unverified pharmacy addresses or admin-only records through public endpoints.
- Protect state-changing web routes with CSRF using existing Laravel session conventions; API tokens must use appropriate Sanctum abilities and server-side authorization.
- Document response errors consistently (`401` unauthenticated, `403` unauthorized, `404` not found or intentionally concealed, `422` invalid data, `409` conflict if established by API conventions).

---

## 7. Critical permission matrix

Define finer-grained roles based on **actual Identity implementation**; this is an intended **minimum**, not permission to invent new roles silently.

| Operation | Platform admin | Authorized pharmacy manager/staff | Customer/other pharmacy |
|---|---|---|---|
| Create pharmacy | Yes | No | No |
| Verify / reject / suspend | Yes | No | No |
| Assign / revoke staff | Admin initially | No until explicitly approved | No |
| Read private pharmacy profile | Yes | Only own membership | No |
| Edit business identity / verification | Admin-only | No | No |
| Update permitted contact and hours | Yes | Own pharmacy, if role permits | No |
| Read public approved pharmacy fields | Yes | Yes | Later, only if eligible and deliberately exposed |

**Negative tests are required**: customer tries admin endpoint; Pharmacy A user tries Pharmacy B; suspended staff tries update; revoked member reuses token; staff attempts `verification_status=verified` in PATCH; duplicate assignment; missing membership; staff belongs to two pharmacies but no explicit active target.

---

## 8. Task dependency graph and parallel work

```mermaid
flowchart TD
    A[P-00 Audit: no code edits] --> B[P-01 Business + schema contract]
    B --> C[P-02 Migrations + Models]
    C --> D[P-03 Admin onboarding + verification]
    C --> E[P-04 Staff membership]
    E --> F[P-05 Self-profile]
    E --> G[P-06 Hours + operational settings]
    D --> H[P-07 Contract + security review]
    F --> H
    G --> H
    H --> I[P-08 Integrated tests]
    I --> J[P-09 Docs and handoff]
```

**Real parallelism, after P-01/P-02:**

- **Backend workstream A:** Admin onboarding and verification (P-03).
- **Backend workstream B:** Membership and permissions integration (P-04), if Identity already provides the contract.
- **Backend workstream C:** Pharmacy profile and schedule API implementation (P-05/P-06) once membership contract is stable; separate migrations/routes/file ownership to avoid conflicts.
- **Dashboard developer:** Build admin registration/review and staff profile screens against the approved API mock contract; do not invent state transitions or API fields.
- **Flutter developer:** Continue Catalog/search UI scaffolding with mock data (not a Stage P backend dependency).

**For a single backend developer:** execute P-00 → P-01 → P-02 → P-03/P-04 → P-05/P-06 → P-07/P-08 → P-09. Parallelization means independent tasks, not simultaneously editing the same migration, service, or policy file.

---

## 9. Tests and definition of done

### Minimum feature test cases

- Admin creates pending pharmacy with valid fields; invalid fields fail validation.
- Admin can verify; non-admin cannot verify or change verification metadata.
- Repeating an invalid state transition is rejected (or idempotent only if explicitly specified).
- Admin suspends a verified pharmacy and leaves history intact.
- Admin assigns staff; duplicates are blocked; unauthorized assignment denied.
- Pharmacy A staff reads/updates only their authorized pharmacy; Pharmacy B denied.
- Staff cannot mass-assign status, license verification, other pharmacy IDs, or admin-only fields.
- Revoked or suspended membership loses access according to the documented token/session policy.
- Hours: valid schedule, invalid time, closed day, overnight window if supported, no-hours behavior, and `Africa/Cairo` interpretation.
- Eligibility: unverified/suspended/operationally closed pharmacy isn't eligible for a new order request.
- List routes are paginated and don't expose internal verification evidence or tokens.
- Database foreign keys and status/unique rules behave as expected in PostgreSQL.

### Useful commands (adapt to real repository)

```bash
php artisan route:list
php artisan migrate:status
php artisan test --filter=Pharmacy
vendor/bin/pint --test
```

Use the repository's configured test runner/static analyzer, and do not claim any command passed until it is executed. Do not run `migrate:fresh`, `db:wipe`, or destructive reset commands against existing databases.

### Stage P complete only when

1. Admin onboarding and approval/suspension are implemented and permission-protected.
2. Identity-based staff membership and cross-pharmacy isolation work.
3. Basic pharmacy profile and agreed operating settings are editable by authorized roles.
4. Downstream eligibility and pharmacy identity contracts are documented.
5. Implemented features have relevant automated tests, and test results are reported.
6. API contract, domain README, and progress ledger reflect actual implementation.
7. Blockers and deferred requirements are explicitly recorded; **do not mark complete with unverified authorization or missing security tests**.

---

## 10. Required final report from the agent

Use exactly this summary structure after each task or phase:

```markdown
## Stage P task result
- Task ID / description:
- Status: Complete | Partial | Blocked
- Repository findings (with relevant paths):
- Files changed:
- Schema/API changes:
- Authorization and data-isolation checks:
- Tests/commands actually run and outcomes:
- Risks, unresolved decisions, and deferred work:
- Next unblocked task(s):
```

For the **P-00 audit**, provide the full gap matrix and evidence in `docs/audits/pharmacy-stage-gap-report.md`. If P-00 is the only requested work, stop after the audit and report; don't implement Stage P by assumption.

---

## 11. Copy-paste agent prompts

### Prompt A — Audit only (recommended first)

> Read `AGENTS.md` and `STAGE_P_PHARMACY_MANAGEMENT.md` completely. Do **P-00 only**. Inspect the actual Laravel repo, Identity & Access, roles/memberships, and existing pharmacy code. Write `docs/audits/pharmacy-stage-gap-report.md` with evidence-based Complete/Partial/Missing/Unverified/Blocked statuses for P-01 through P-09, security risks, open decisions, dependencies, and a safe next implementation plan. **Do not modify application code.**

### Prompt B — Implement the next approved unit

> Read `AGENTS.md`, `STAGE_P_PHARMACY_MANAGEMENT.md`, and the latest Pharmacy stage gap report. Implement **only [TASK_ID]** and its necessary tests, using existing Laravel conventions. Before edits, list the specific files/contracts you plan to touch. Keep business logic in focused actions/services and authorization in policies. Run relevant checks; update API/domain docs and `docs/project-status.md` based only on verified outcomes. Report changed files, test results, risks, and next dependencies. Do not start unrelated Stage P tasks.

### Prompt C — Resume later without losing architecture

> Read `AGENTS.md`, `STAGE_P_PHARMACY_MANAGEMENT.md`, `docs/project-status.md`, and the current Git changes. Verify the last completed P task against source code and tests, then identify the smallest unblocked next task. Explain dependencies and proposed files before coding; do not reimplement existing work.
