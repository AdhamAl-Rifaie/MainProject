# Stage P baseline audit

The working tree already contains Identity, Catalog, and the developer pharmacy dashboard. PHP 8.4 and Laravel's installed toolchain are available. The isolated SQLite baseline passed 23 tests and 268 assertions. `RoleAuthorizationTest` and `IdentitySessionTest` cover pharmacy membership, cross-tenant access, revocation, owner confirmation, and browser sessions. `CatalogAdminDependencyTest` verifies the strict platform-admin role using real Sanctum bearer tokens.

| Task | Baseline | Evidence |
|---|---|---|
| P-01 Contract | Partial | `PharmacyLifecycle::confirm` supports owner confirmation and developer management. Stage P adds platform approval without redefining that confirmation. |
| P-02 Model and schema | Partial | `Pharmacy` and the identity migration provide core identity, status, soft deletion, and memberships. Location, hours, operational flags, and platform decision history are missing. |
| P-03 Onboarding | Partial | `routes/api.php` and `routes/web.php` provide developer onboarding and suspension. Platform-admin verification with private decision history is absent. |
| P-04 Membership | Partial | `ManagePharmacyStaff` already assigns, removes, and suspends accounts through the existing pivot. Platform-admin assignment entry points are missing. |
| P-05 Profile | Partial | `PharmacyMembershipController` reads membership-scoped records. Editable private profiles and protected field rules are missing. |
| P-06 Operations | Missing | No schedule, manual availability, delivery flag, or shared future participation rule. |
| P-07 Security | Partial | Strict role middleware, Sanctum, session protection, and membership checks exist. New routes require dedicated policy and exposure checks. |
| P-08 Verification | Partial | Baseline suites passed. Stage P workflows and PostgreSQL behavior still require verification. |
| P-09 Handoff | Partial | Architecture and API contract cover existing Identity and developer workflows. Stage P needs a domain decision, API additions, and progress evidence. |

Implement the additive pharmacy fields and history migration first. Extend the existing lifecycle and staff actions under explicit platform-admin abilities. Add scoped profile and operations actions, weekly hours and eligibility, then verify both databases and document the contract. See the [pharmacy contract decision](../decisions/pharmacy-management-contract.md).
