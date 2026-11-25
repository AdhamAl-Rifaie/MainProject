# Identity & Access — Step 1: Repository Audit and Gap Analysis

> **Instructions for the coding agent:** Read this document first, inspect the actual Laravel repository, and produce an evidence-based gap report. **This is an audit-only task. Do not implement or refactor features yet.**

## 1. Project context

We are building an Egyptian pharmacy marketplace with:

- **Customer mobile application:** Flutter, communicating with a Laravel API.
- **Pharmacy dashboard:** Laravel web application (React/Inertia is the proposed approach, but confirm the actual implementation).
- **Admin dashboard:** used by our team to manually onboard and verify pharmacies.
- **Backend:** Laravel.
- **Primary database:** PostgreSQL.
- **Architecture:** modular monolith; production-oriented, but features are built incrementally.

Sprint 1 (project foundation) is believed to be complete. We are now reviewing the **Identity & Access** stage before adding more business features. Some parts may already exist: do not assume they are missing or complete without verifying the repository.

### Identity requirements already agreed upon

1. **Customers** may authenticate and access only their own account and orders.
2. **Pharmacy staff** authenticate to manage only the pharmacy or pharmacies to which they are explicitly assigned.
3. **Pharmacy owners/managers**, if distinguished from staff, may administer their pharmacy's employees and settings subject to defined permissions.
4. **Platform admins** manually create/onboard, verify, suspend, and manage pharmacies during the initial rollout.
5. A pharmacy may eventually have **multiple employees**, and one employee may eventually belong to multiple pharmacies. Avoid designing authorization around a single unconditional `users.pharmacy_id` unless the business decision is documented.
6. The **pharmacy listing** and **ordering** modules are planned next. Identity must support resource ownership and pharmacy isolation even if those features are not yet implemented.
7. Flutter and browser-based dashboards have different authentication requirements. Evaluate what the repository **actually** uses (e.g., Sanctum API tokens vs Sanctum/session cookies) and whether it is appropriate.
8. **Client-supplied roles, pharmacy IDs, or resource IDs must never grant authorization by themselves.**

Do not invent requirements such as mandatory OTP, social login, a full permission-management dashboard, or public pharmacy self-registration unless the repository or project documentation explicitly calls for them. List these as open decisions or future enhancements where applicable.

## 2. Mission

**Your objective:** Determine which Identity & Access capabilities are already implemented correctly, which are incomplete, which are missing, which are insecure, and which design decisions still need agreement.

Produce a report that answers:

- What identity-related code, schema, routes, middleware, policies, and tests exist **today**?
- Does the current implementation fit the agreed pharmacy marketplace access model?
- What is missing to make this stage ready for the next development tasks?
- What should we fix first, and what can wait?
- What decisions require founder approval before implementation?

**Do not infer completion from a filename or installed package. Trace the actual request-to-authorization behavior and confirm it with tests where feasible.**

## 3. Audit boundaries

### Inspect

- `composer.json`, `composer.lock`, Laravel/PHP version, relevant auth packages and starter kits.
- `routes/api.php`, `routes/web.php`, `routes/auth.php` (if present), route registration, route middleware.
- `config/auth.php`, `config/sanctum.php` (if present), `bootstrap/app.php`, relevant session/CORS config.
- User/account/pharmacy-related migrations, tables, constraints, models, casts, and relationships.
- Auth controllers/actions, Form Requests, API Resources, middleware, policies, gates, and permission checks.
- Staff invitation/onboarding flows, password reset flows, account activation/suspension logic, if present.
- Flutter API authentication contract or documentation, and dashboard authentication behavior if these are in the repository.
- Seeders, factories, test suites, and CI relevant to Identity & Access.
- Existing architecture docs and ADRs; note when design docs disagree with code.

### Guardrails

- **Read-only audit:** do not edit application files, migrations, dependencies, or production settings.
- You may run read-only inspection commands, static analysis, and existing tests **only if safe in the available environment**. Do not run destructive migrations, reseed or reset databases, make external network calls, or interact with real accounts.
- Never print, expose, or copy values from `.env`, secrets, API tokens, passwords, or production data. Report **presence/configuration**, not secret contents.
- Do not mark a capability **implemented** merely because Laravel provides it out of the box; verify it is configured, reachable, authorized, and tested.
- If you cannot execute a test or verify runtime behavior, say **Not verified** and explain why.
- Distinguish current requirements, recommended safeguards, and optional future enhancements.

## 4. Audit checklist

For **every check**, report: **status**, **evidence (file path + line numbers/symbols)**, **risk/impact**, and **next action**.

Use these statuses: `Complete`, `Partial`, `Missing`, `Not applicable`, `Not verified`.

### A. Accounts and identity model

- [ ] User model and user database schema exist and are internally consistent.
- [ ] Unique identifiers are enforced appropriately (for example verified email or normalized phone, depending on chosen login method).
- [ ] Customer account creation and sign-in flows match actual product decisions.
- [ ] Password handling uses Laravel hashing and appropriate validation.
- [ ] Account disabling/suspension is enforced where needed, not merely displayed in the UI.
- [ ] Staff and admin identities are clearly defined and cannot be self-assigned by public requests.
- [ ] Authentication responses avoid leaking sensitive fields.
- [ ] Open decisions about phone vs email authentication, verification, and recovery are documented rather than silently assumed.

### B. Roles and permissions

- [ ] The implementation defines how `customer`, `pharmacy_staff`, `pharmacy_manager/owner` (if required), and `platform_admin` are represented.
- [ ] Distinguishes **global/platform role** from **role within a particular pharmacy**.
- [ ] Pharmacy membership is modeled explicitly (`pharmacy_users` or an equivalent design) when appropriate.
- [ ] Role assignment and changes are restricted to authorized actors.
- [ ] API routes are protected by appropriate authentication and authorization, not only frontend route guards.
- [ ] Policies/gates (or an equivalent authorization layer) enforce access on individual resources.
- [ ] A pharmacy staff member cannot view or modify another pharmacy's protected data by changing an ID (IDOR/cross-tenant access).
- [ ] A customer cannot impersonate a pharmacy employee or platform admin through request payloads.
- [ ] Authorization behavior is defined for users with multiple pharmacy memberships, if the schema supports that.
- [ ] Permissions remain enforceable when operations are invoked from background jobs or internal services.

### C. Authentication flows

- [ ] Flutter/mobile authentication mechanism is identified and suitable for API clients.
- [ ] Web dashboard authentication mechanism is identified and suitable for browser sessions.
- [ ] Sanctum (if present) is configured correctly for the chosen token/session patterns.
- [ ] Login, logout, current-user (`/me` or equivalent), and token/session invalidation work.
- [ ] Password reset/account recovery is implemented or explicitly deferred with a safe onboarding process.
- [ ] Rate limits and abuse controls protect login and recovery endpoints.
- [ ] Session cookies, CSRF protection (for cookie-based auth), CORS, HTTPS assumptions, and token handling are reviewed.
- [ ] Authentication failures return consistent, non-revealing responses.
- [ ] Token revocation and lost/stolen device handling are addressed if API tokens are used.

### D. Pharmacy onboarding and verification

- [ ] Only permitted platform users can create/verify/activate pharmacies during manual onboarding.
- [ ] Verified vs unverified/suspended pharmacies are represented clearly.
- [ ] Staff membership and first credentials are created securely (no shared default passwords or credentials in logs).
- [ ] The code prevents a suspended/unverified pharmacy from performing actions that require active status.
- [ ] Important admin changes have an audit trail or a documented plan to add one before production.
- [ ] Pharmacy membership removal/reassignment rules are clear.
- [ ] Future branch support is not accidentally blocked by ambiguous identifiers; do **not** implement branches now unless required.

### E. Data integrity and application structure

- [ ] Foreign keys, unique constraints, nullability, and indexes reflect identity and membership requirements.
- [ ] Duplicate pharmacy-user memberships and incompatible states are prevented.
- [ ] Models and services do not contain hidden global authorization assumptions.
- [ ] Role checks are centralized enough to audit; there are no conflicting ad hoc role strings throughout controllers.
- [ ] API response and error conventions align with Sprint 1 decisions.
- [ ] Seeded users/roles in nonproduction environments cannot leak insecure credentials into production.

### F. Tests and operational readiness

- [ ] Auth tests cover login/logout and unauthenticated API access.
- [ ] Role/permission tests cover positive and negative cases.
- [ ] Cross-pharmacy isolation tests cover attempts to read, update, or delete another pharmacy's resources.
- [ ] Admin-only pharmacy onboarding/verification is tested.
- [ ] Suspension/revocation scenarios are tested.
- [ ] Tests exercise actual routes and database constraints instead of only mocking controllers.
- [ ] Logging avoids credentials, tokens, and sensitive personal details.
- [ ] CI executes the relevant test suite; failures are visible.

## 5. Priority and sequencing

Assign each missing/partial item one of these priorities:

| Priority | Definition | Examples |
|---|---|---|
| **P0 — Blocker** | Security flaw, privilege escalation, broken authentication, or a data-model flaw that blocks the next modules | Cross-pharmacy access, self-assigned admin role, no enforced staff ownership |
| **P1 — Before feature integration** | Required for safe Catalog/Listings/Orders integration | Membership checks, admin onboarding authorization, auth tests, correct token/session scheme |
| **P2 — Before production rollout** | Important reliability/security work that can follow initial integration | Full recovery flow, richer audit logs, more robust session administration |
| **P3 — Future / optional** | Not needed for the current agreed workflow | Social login, full dynamic permissions editor, advanced SSO |

**Dependency guidance:**

1. Confirm user and role model.
2. Confirm global roles versus pharmacy memberships.
3. Confirm authentication for Flutter and dashboard.
4. Confirm authorization policies and ownership checks.
5. Confirm onboarding, verification, and suspension lifecycle.
6. Confirm automated tests and integration contracts.

The Catalog module can proceed independently after the Foundation stage, but **Listings and Orders must not integrate with pharmacy account access until the relevant authorization checks are settled**.

## 6. Required deliverables

Write a report to `docs/audits/identity-access-gap-report.md` (create directories if required **only for this report**). Include these sections:

### 1. Executive summary

- Overall judgment: `Ready`, `Ready with blockers`, or `Not ready` for the next development stage.
- A concise summary of the highest-risk gaps.
- What already works well and should be preserved.

### 2. As-built identity architecture

- Existing auth technologies and guards.
- Existing roles and the scope of each role.
- Existing user↔pharmacy relationships.
- Existing endpoints for authentication, onboarding, and account management.
- Small Mermaid diagram if helpful.

### 3. Evidence-based requirements matrix

Use this table format:

| ID | Requirement | Status | Evidence | Risk | Recommendation | Priority |
|---|---|---|---|---|---|---|
| AUTH-01 | Example: Flutter auth | Partial | `routes/api.php:...` | ... | ... | P1 |

Use real file paths and line references where available. Do not invent evidence.

### 4. Security and authorization findings

Describe any potential privilege escalation, broken object-level authorization, insecure token handling, or missing negative tests. Include safe reproduction steps where possible, but **do not use real credentials or real production data**.

### 5. Open product/architecture decisions

Explicitly separate things requiring founder approval, such as:

- Email, phone number, or both for customer login?
- Separate global admin role and pharmacy-local roles?
- Can one staff member work across several pharmacies?
- How are initial pharmacy staff credentials delivered securely?
- How is a pharmacy switched to active/suspended state?

Recommend sensible defaults based on the current project, but do not implement them as unapproved changes.

### 6. Prioritized implementation tickets

For every recommended ticket, include:

- **Ticket ID and title** (`I-XX`).
- **Priority** (`P0`–`P3`).
- **Dependencies** and whether it can run in parallel with another ticket.
- **Affected areas/files** (expected, not guaranteed).
- **Acceptance criteria** with observable behavior.
- **Tests required**.
- **Complexity** (`S`, `M`, `L`), not a speculative deadline.

Start with the smallest set of P0/P1 tickets needed to unblock Listings and Orders.

### 7. Tests executed and verification limitations

List commands run, relevant results, tests not run, and environmental limitations. Never claim tests passed if they were not executed.

## 7. Final response to the developer

After writing the report, provide a short summary in the chat:

1. **What is already correct** and should not be rewritten.
2. **Top five missing or risky items**, ordered by priority.
3. **The first two tasks to implement**, with reasons and dependencies.
4. **Which tasks can run in parallel** after those prerequisites.
5. **Open questions requiring a product decision**.
6. Link or path to `docs/audits/identity-access-gap-report.md`.

Stop after the audit. **Wait for approval before implementing fixes.**

---

## Definition of Done for this audit

- [ ] Existing code inspected, not just architecture assumptions.
- [ ] Requirements evaluated individually with actual evidence.
- [ ] Complete vs partial vs missing clearly distinguished.
- [ ] Security blockers called out explicitly.
- [ ] Missing tests identified.
- [ ] Next implementation tickets prioritized and dependency-ordered.
- [ ] Unverified claims and unresolved decisions labeled.
- [ ] No application code, data, dependencies, or infrastructure changed.
