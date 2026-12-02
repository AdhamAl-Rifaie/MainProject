# AGZAKHANA project status

**Snapshot · 2026-11-28**

**Current position · Stage S discovery and comparison is implemented.** Stage C provides catalog search, Stage P governs pharmacy eligibility, and Stage L supplies pharmacy-specific offers. Stage M catalog review and promotion remain pending for the imported dataset.

The local database now has a seeded pickup-order demonstration with accounts for all five roles. [Local demo and pickup flow](../backend/MD/DEMO_PICKUP_ORDER_FLOW.md)

## What’s done

| Stage | Delivered |
|---|---|
| F · Foundation | Laravel API and health endpoint, Flutter scaffold, Blade dashboard, and backend test setup for SQLite and PostgreSQL. |
| I · Identity & Access | Sanctum mobile tokens, browser sessions, rate limits, role checks, multi-pharmacy memberships, account suspension, and developer operations with aggregate reporting. |
| C · Canonical Catalog | Categories, dosage forms, exact variants, draft and published states, verified barcode mappings, public published reads, and platform-admin write APIs. |
| P · Pharmacy Management | Platform-admin onboarding, approval, suspension and reopening, private decision history, owner confirmation, staff assignment and revocation, member-scoped profiles, Cairo operating hours, and delivery and request-acceptance settings. |
| L · Pharmacy Listings | Tenant-scoped listing management for published variants, EGP prices, active and inactive states, and duplicate prevention. |
| S · Discovery and Search | Paginated public offers for a published variant, sorted by price or distance. Flutter compares live listings using a labeled El Mahalla pilot reference. |
| M · Import groundwork | Loaded 27,617 records from `eg_drugs.json` into `eg_drug_candidates`. Preserved Arabic text and raw barcode strings, added queryable `uses` and `units` columns, and added a local preview with five labeled placeholder photos. |

**Verification** — see the [project ledger](project-status.md) for database and Flutter results.

## What’s still missing

- **Pilot deployment.** Local SQLite includes the Stage L and pickup migrations, sample variants and active listings. A target environment still needs reviewed catalog data and deployment verification.
- **Catalog review and promotion.** Link each approved source row to a canonical variant with evidence. Confirm exact strength, dosage form, retail pack size, and manufacturer. Review barcode collisions before attaching verified identifiers. Catalog publication and legal orderability are separate approvals. [Catalog gap report](audits/catalog-stage-gap-report.md)
- **Stage M · Imports & Matching.** Complete reviewed matching and promotion, bulk ingestion controls, and reconciliation.
- **Stages O and N.** The local pickup lifecycle and saved tracking are implemented. Delivery and private notifications are pending.
- **Stage H · Hardening & Pilot.** Verify deployment and CI, test backup and recovery, measure capacity, and obtain the required legal review before real transactions. Real-pharmacy onboarding in staging and on-device iOS verification are also pending. The [project ledger](project-status.md) records the Stage P dashboard and local onboarding checks.

## Next milestone

The next dependency work is Stage M catalog matching and the remaining Stage O fulfillment scope.

[Detailed project status](project-status.md) · [Backend architecture](architecture.md) · [API contract](api-contract.yaml)
