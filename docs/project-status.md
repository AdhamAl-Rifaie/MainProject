# Project status

## 2026-11-23 · Identity and access

Implemented developer operations and pharmacy membership access. Developers can add, archive, suspend and reopen pharmacies, manage local staff assignments, suspend and enable accounts, and read aggregate counts. Product records are accessible only to authorized owners and staff at active pharmacies. Developers receive the product count. Pharmacy admins can view their assigned pharmacies. Only an assigned owner can confirm a pending pharmacy.

The migration backfills existing staff, owner and admin assignments into `pharmacy_memberships`. Authorization reads memberships exclusively. Existing pharmacies start pending and require an owner to confirm them. Archiving preserves product records and removes access through the archived pharmacy. Assignments attach to existing accounts, whose ownership should be confirmed through the onboarding process before granting access.

The dashboard at `/login` uses Laravel sessions and CSRF-protected forms. To provision the first developer in a new environment, use `php artisan identity:create-developer` after the migration. Flutter uses the [v1 API](api-contract.yaml) through `--dart-define=API_BASE_URL=https://<backend-host>/api/v1`. The previous `/api` prefix remains available. Customer activity counts use the last five minutes for online and the last 30 days for active. Registration, sign-in and foreground authenticated activity contribute to those estimates.

**Verified** on isolated SQLite and PostgreSQL 18 with PHPUnit. Each run passed 12 tests and 127 assertions, including legacy assignment backfill and product preservation, tenant isolation, owner confirmation, suspension, rate limiting, token expiration and revocation, and browser sign-in. Flutter analysis found no issues, all three Flutter tests passed, and the Android debug APK built.

**Pending** on-device iOS verification and application of the migration to the target environment. Catalog and Listings work should consume the new pharmacy membership and active status rules. Order-specific ownership rules belong with the Orders implementation.

## 2026-11-23 · Backend identity and access refactor

Moved identity, pharmacy, and product workflows into domain folders. Browser and v1 API controllers share pharmacy actions and Form Requests. The pharmacy policy centralizes developer management and owner confirmation. API resources preserve the existing response shapes on `/api` and `/api/v1`. The [backend architecture](architecture.md) maps the new layout.

**Verified** with Laravel Pint, route caching, and PHPUnit on isolated SQLite and PostgreSQL 18. Each database run passed 13 tests and 152 assertions. Regression coverage verifies both API prefixes, invalid pharmacy selection, and owner confirmation retries.

The refactor requires no schema rollout. Catalog and Listings work can use the domain membership and pharmacy status checks. The existing identity migration still needs to be applied to the target environment.

## 2026-11-24 · Stage C — Canonical product catalog

| Task | Status | Evidence |
|---|---|---|
| C-00 Repository audit | Complete | [Catalog gap report](audits/catalog-stage-gap-report.md) and `CatalogAdminDependencyTest` record the baseline and verified platform-admin access. |
| C-01 Variant identity | Complete | [Catalog identity decision](decisions/catalog-identity.md) describes structured attributes, publication, and decisions still needed before automated matching or legal orderability. |
| C-02 Lookups | Complete | The catalog migration and `CatalogLookupSeeder` add typed categories and dosage forms with repeatable generic seed data. A composite foreign key prevents product/category type mismatches. |
| C-03 Products and barcodes | Complete | `2026_11_24_000000_create_canonical_catalog_tables.php` adds `catalog_products` and unique string barcodes with verifier and evidence-source fields. Existing pharmacy-local rows keep their schema and IDs. |
| C-04 Domain | Complete | `backend/app/Domain/Catalog` owns catalog writes and reads. Multi-identifier creation is atomic and a published variant's identity stays fixed. |
| C-05 Public API | Complete | `routes/catalog.php` exposes paginated lookup and published variant reads under `/api/v1`. Canonical products use `/api/v1/catalog/products` to preserve the pharmacy-local contract. |
| C-06 Admin API | Complete | Platform-admin authentication and authorization protect variant creation and updates, and barcode recording. |
| C-07 Tests | Complete | `php vendor/bin/phpunit --do-not-cache-result` passed on isolated SQLite and PostgreSQL 18, each with 20 tests and 249 assertions. Checks include pack-size identity, barcode conflicts and rollback, public visibility, idempotent lookups, and the database category constraint. |
| C-08 Handoff | Complete | [OpenAPI contract](api-contract.yaml), [architecture](architecture.md), and this ledger describe the implementation. Pint, Laravel route caching, and OpenAPI YAML parsing and local-reference checks passed. |

The migration and lookup seeder are ready for a target environment. The seeder can run independently with `php artisan db:seed --class=CatalogLookupSeeder`. Tests created only synthetic data in isolated databases. Catalog approval covers public visibility. Real product eligibility, identifier scheme normalization, and the policy for reconciling legacy pharmacy-local rows remain open. The optional 100K–300K record benchmark was not run.

The backend owner can continue Stage P pharmacy management. Stage L depends on Catalog and Pharmacy Management and will need an agreed way to link existing pharmacy-local records to canonical variants.

The catalog write action now uses Eloquent relationship creation for barcode batches, checks identity changes inside the locked update, and keeps publication validation flat. The full suite passed again on SQLite and PostgreSQL 18 with 20 tests and 249 assertions on each.

## 2026-11-24 · Egyptian Drug Database staging and preview

Imported 27,617 rows into the workspace's local SQLite database from [Egyptian Drug Database by Mahmoud Mohamed](https://github.com/mahmoudfalous/eg-drugs), revision `64660b26950a13289d43107a42e4b075bbb73be5`, under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). CSV was the smallest upstream export and can be streamed while preserving Arabic, leading zeros, and raw source fields. The importer adds stable placeholder assignments and upserts by source ID. Rows absent from a later snapshot remain staged. The source recorded 396 distinct duplicated barcode strings among records flagged checksum-valid, so staging preserves those strings for review.

The `eg_drug_candidates` table is separate from canonical products and verified barcode mappings. Five locally served stock photos are credited in `backend/public/images/catalog-preview/credits.txt`. The local-only `/catalog/import-preview` page labels each photo as a placeholder, shows English and Arabic names, and omits source prices and therapeutic claims.

The staging command now reads the supplied JSON export. Repeat the import from `backend` with `php artisan catalog:stage-eg-drugs ../eg_drugs.json 64660b26950a13289d43107a42e4b075bbb73be5`. The supplied file matches the upstream Git blob at that revision. The database upsert preserves the original JSON objects, including numeric source IDs, Arabic text, and string values for `units`, `uses`, `barcode`, and `company`. Placeholder assignments are stable across runs. The earlier CSV remains in ignored private storage.

The JSON contains the same source fields as the CSV. Existing review requirements still apply to retail pack size, dosage form and strength, manufacturer evidence, and barcode ownership. Reference prices and therapeutic uses remain source metadata. Integration carryover includes verified variant matching, eligibility, and per-product photography.

The staging table exposes `uses` and `units` as dedicated text columns. The migration backfilled all 27,617 local rows, and both columns matched the supplied JSON field for field. Future imports populate both columns directly.

**Verified** with 22 tests and 265 assertions on both SQLite and PostgreSQL 18. Tests cover retry safety, rollback, string preservation, and local-only preview access.

## 2026-11-24 · Stage P — Pharmacy management

| Task | Status | Evidence |
|---|---|---|
| P-00 Audit | Complete | [Pharmacy gap report](audits/pharmacy-stage-gap-report.md) records the Identity dependencies and the 23-test baseline. |
| P-01 Contract | Complete | [Pharmacy management decision](decisions/pharmacy-management-contract.md) defines the separate platform approval and owner confirmation steps, actor boundaries, protected edits, and Cairo schedules. |
| P-02 Schema | Complete | `2026_11_24_030000_add_pharmacy_management_settings.php` adds additive profile and operations fields and the decision history. PostgreSQL enforces status and paired coordinates. |
| P-03 Onboarding | Complete | Platform-admin v1 routes create pending pharmacies and record verification, suspension, and reopening decisions with a private reason. |
| P-04 Membership | Complete | Admin routes use `ManagePharmacyStaff` and the existing Identity pivot. Tests verify repeated assignment and revocation with the same Sanctum token. |
| P-05 Profile | Complete | Private v1 routes provide scoped profile access, phone changes, and platform-admin identity editing. Material identity changes require fresh approvals. |
| P-06 Operations | Complete | Weekly Cairo hours, request and delivery flags, schedule overlap validation, and reusable eligibility rules are implemented. |
| P-07 Authorization and API | Complete | Platform role and scoped membership checks keep verification reasons private. The [OpenAPI contract](api-contract.yaml) documents the new endpoints. Legacy payload and route regression checks passed. |
| P-08 Verification | Complete | `php vendor/bin/phpunit --do-not-cache-result` passed on isolated SQLite (27 tests, 346 assertions) and PostgreSQL 18 (27 tests, 348 assertions). Pint, route caching, OpenAPI YAML parsing, and local reference checks passed. |
| P-09 Handoff | Complete | [Pharmacies domain](domains/pharmacies.md), API contract, and this ledger document the implementation. |

The target environment still needs the Stage P migration and its earlier migration dependencies. Existing records require platform review before qualifying under Stage P eligibility. License evidence collection, holiday exceptions, and dashboard UI for the new APIs are deferred. Stage L can use the documented Catalog, membership, and pharmacy eligibility contracts.

## 2026-11-24 · Arabic customer app

The Flutter customer app follows the supplied Ajzakhana design in Arabic RTL. Existing email authentication and published catalog browsing use the Laravel API when configured. Phone verification, prescription preview, pharmacy offers, carts, order confirmation, and tracking are available as local demo flows. The [mobile README](../mobilefrontend/README.md) gives the emulator API configuration and asset credits.

Flutter analysis passed, all six tests passed, and the Android debug APK built successfully. The welcome and home screens were rendered and reviewed at 390 × 844. The local published-catalog endpoint returned HTTP 200. iOS remains unverified on device.

The welcome screen now offers guest access to the Laravel catalog when an API URL is configured. In local development, `--dart-define=ENABLE_STAGED_CATALOG_PREVIEW=true` allows fallback to the local staged preview API when the published catalog is empty. The preview exposes only names, company, and placeholder images. It keeps imported barcodes, therapeutic uses, and prices private.

Connected catalog search sends the final query to Laravel after 500 ms without typing. Laravel filters the database before paginating. The screen keeps the previous results while waiting and displays a spinner beside them once the request has been pending for one second. The offline demo filters its built-in samples locally.

### El Mahalla pharmacy and price preview

Home shows four fictional El Mahalla El Kubra pharmacies by distance and three featured sample products in the demo and in debug builds. Each pharmacy has a bundled illustrative photo, an area, and its own set of product prices. Comparisons use the same product variant and package across offers and sort by price or straight-line distance from a fixed city-center point. The demo cart keeps each listing's unit price and accepts one pharmacy per order.

The preview uses Flutter fixtures. Live pharmacy discovery and offers depend on Stage L listings and Stage S location queries.

**Verified** with `flutter analyze --no-pub` and `flutter test --no-pub` (10 tests passed). Chrome displayed the connected Home and both comparison sorts at a 390 × 844 viewport. All four photo assets loaded with HTTP 200.

## 2026-11-25 · Comparison on every product

Every product detail exposes the comparison action. In debug builds, Laravel catalog products can use the existing fictional pharmacies and stable sample prices to preview both sorts. The screen labels these offers as simulated. The demo cart remains available for the built-in demo products. Catalog comparisons in release builds show an empty state pending the Stage L listings and Stage S location APIs. This change is limited to Flutter.

**Verified** with `flutter analyze --no-pub` and `flutter test --no-pub` (12 tests passed). Coverage includes the connected product entry point, both sort orders, the empty state, and demo checkout. Both sorts were also checked in Chrome from a Laravel staging product.

## 2026-11-27 · Stage L — Pharmacy Listings

Implemented canonical, tenant-scoped pharmacy listings in an additive `pharmacy_products` table. The table links each pharmacy to one published `catalog_products` row, stores a required EGY decimal price, optional local name/SKU, and `active`/`inactive` listing status. A composite unique key prevents duplicate pharmacy/variant pairs. Foreign keys preserve referential integrity and restrict deletion.

The Listings domain owns focused create, update, status, remove, list and show actions. Existing `PharmacyAccess` and `PharmacyEligibility` rules resolve the selected membership and reject suspended, pending, unapproved or soft-deleted pharmacies. Draft or missing catalog variants cannot be listed. Controllers are thin, validation uses Form Requests, and responses use a dedicated `PharmacyListingResource`.

Private `/api/v1/pharmacy/listings` routes support list, create, show, update, status change and delete operations with Sanctum, account activity middleware and `X-Pharmacy-ID` selection. The legacy `products` model and `/api` plus `/api/v1/products` routes remain unchanged. Legacy rows are not automatically matched or migrated to canonical listings.

The contract decision is recorded in [pharmacy listings](decisions/pharmacy-listings.md). The [architecture](architecture.md) and [OpenAPI contract](api-contract.yaml) document the module and endpoints.

**Verified** on isolated SQLite with PHPUnit: 33 tests and 405 assertions passed. The Stage L feature suite passed separately with 6 tests and 49 assertions. Laravel Pint passed for all changed Stage L PHP files. Laravel route caching passed and `route:list` registered all six listing operations. Symfony YAML parsing passed for [api-contract.yaml](api-contract.yaml).

PostgreSQL 18 verification could not be run because `psql` and Docker are unavailable in the current environment. The additive migration was verified through Laravel `RefreshDatabase` in the SQLite suite, but the actual development database file is absent and no migration was applied to it. The migration should be reviewed and applied in the target environment before rollout.
