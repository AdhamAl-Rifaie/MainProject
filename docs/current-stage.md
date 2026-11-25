# AGZAKHANA project status

**Snapshot · 2026-11-24**

**Current position · Stage P, Pharmacy Management, is implemented and tested on the backend. Stage L, Pharmacy Listings, is next.** Stage C provides the canonical catalog schema and APIs. Real catalog data is staged for review, and the local database still needs seed lookups, approved variants, and pilot pharmacies before an end-to-end Listings demo.

## What’s done

| Stage | Delivered |
|---|---|
| F · Foundation | Laravel API and health endpoint, Flutter scaffold, Blade dashboard, and backend test setup for SQLite and PostgreSQL. |
| I · Identity & Access | Sanctum mobile tokens, browser sessions, rate limits, role checks, multi-pharmacy memberships, account suspension, and developer operations with aggregate reporting. |
| C · Canonical Catalog | Categories, dosage forms, exact variants, draft and published states, verified barcode mappings, public published reads, and platform-admin write APIs. |
| P · Pharmacy Management | Platform-admin onboarding, approval, suspension and reopening, private decision history, owner confirmation, staff assignment and revocation, member-scoped profiles, Cairo operating hours, and delivery and request-acceptance settings. |
| M · Import groundwork | Loaded 27,617 records from `eg_drugs.json` into `eg_drug_candidates`. Preserved Arabic text and raw barcode strings, added queryable `uses` and `units` columns, and added a local preview with five labeled placeholder photos. |

**Verification recorded in the ledger** — the Stage P backend suite passed 27 tests on both SQLite and PostgreSQL 18. Pint, route caching, and OpenAPI reference checks passed. Earlier Flutter analysis, three tests, and an Android debug build also passed. [Verification ledger](project-status.md)

## What’s still missing

- **Local demo data.** A read-only check confirmed the Stage P migration is applied in `backend/database/database.sqlite`. It contains 27,617 staged records and zero canonical products, categories, dosage forms, or pharmacies. Seed the catalog lookups, then prepare a small reviewed product batch and a pilot pharmacy. Target-environment deployment is unverified.
- **Catalog review and promotion.** Link each approved source row to a canonical variant with evidence. Confirm exact strength, dosage form, retail pack size, and manufacturer. Review barcode collisions before attaching verified identifiers. Catalog publication and legal orderability are separate approvals. [Catalog gap report](audits/catalog-stage-gap-report.md)
- **Stage L · Pharmacy Listings.** Add a pharmacy-to-canonical-variant link, pharmacy-specific price and listing status, and tenant-scoped listing APIs. Decide how legacy pharmacy-local product records will be reconciled. Use the Stage P membership and participation rules. [Pharmacy domain](domains/pharmacies.md)
- **Stage M · Imports & Matching.** Complete reviewed matching and promotion, bulk ingestion controls, and reconciliation.
- **Stages S, O, and N.** Build discovery and search, the order lifecycle, and private notifications in dependency order.
- **Stage H · Hardening & Pilot.** Verify deployment and CI, test backup and recovery, measure capacity, and obtain the required legal review before real transactions. Stage P dashboard screens and on-device iOS verification are also pending.

## Next milestone

Implement Stage L against synthetic fixtures. In parallel, seed the local lookups and prepare one reviewed product and one approved pharmacy for the first end-to-end demo.

[Detailed project status](project-status.md) · [Backend architecture](architecture.md) · [API contract](api-contract.yaml)
