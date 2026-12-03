# Project status

## 2026-12-03 · Staff order updates and manual delivery status

Staff can accept or reject orders at their assigned active branch and record preparation, pickup or delivery progress. A prepared order can be collected at the branch or marked out for delivery when a courier takes it. Once out for delivery, the order can be marked delivered. The order status and history use the existing schema and appear on the React dashboard and in Flutter tracking after refresh. Branch settings, team tools and prescription reviews use their existing role checks.

Delivery status is entered by the branch after handoff and delivery. The current checkout, address and courier assignment contracts require no changes for this tracking flow.

**Verified** with 68 Laravel tests on isolated SQLite (1,123 assertions), 22 Flutter tests, a React production build, Pint, route caching and OpenAPI checks. Chrome verified staff acceptance through delivery, the in-person pickup option, branch isolation and the restricted staff settings. Flutter tracking tests covered courier handoff and delivery after refresh.

## 2026-12-03 · Owner and staff pharmacy permissions

Owners can manage their branch's listings, orders, team, profile and operating settings. Staff can create, update and remove listings and read the orders placed at their assigned branch. Order status changes, branch settings, team tools and prescription review are restricted on the server. Branch manager permissions are unchanged.

Branch order details show the customer's account ID, name, email and verified phone when available. The React and Blade views use the same branch-scoped order data. The customer-facing order response continues to exclude this private contact object. The change requires no database migration.

**Verified** with 68 Laravel tests on isolated SQLite (1,101 assertions), a React production build, Pint, route caching and OpenAPI checks. Chrome verified a staff listing edit, order contact details, denied staff order updates and cross-branch reads, owner order acceptance and the branch manager view.

## 2026-12-03 · Separate demo sign-ins for each pharmacy

The local SQLite database has 12 branch-specific demo accounts for Delta, Station, Palms and Safwa. Each branch has its own owner, manager and staff sign-in. The manager's `admin` role is stored on the pharmacy membership. Platform administration remains restricted to platform administrators and developers through their respective routes.

The local-only seeder adds one membership per account and checks existing accounts before a retry. It leaves pharmacy approval, order and listing data in place. See the [demo sign-in guide](../backend/MD/DEMO_PICKUP_ORDER_FLOW.md#separate-pharmacy-accounts).

**Verified** all 12 sign-ins over the running dashboard and checked that each account sees one branch and receives a denial for another branch and platform routes. Chrome verified the owner, branch manager and staff views and rejected a direct link to an unassigned branch. The Laravel suite passed 68 tests on isolated SQLite (1,074 assertions). Palms was already pending in the local database and retains its existing approval state.

## 2026-12-03 · Developer pharmacy operations

The React developer workspace opens the platform pharmacy directory on sign-in. Each branch has a management link and an orders shortcut. The developer can switch branches and manage pickup orders, canonical listings, the team, branch details and operating settings. The developer can see license status and use the existing directory actions to suspend, reopen or archive the branch.

Laravel requires an explicit branch on the operational APIs and scopes each order, listing and local prescription request to that branch. Developers can view historical orders and listings for pending or suspended branches. Existing activation, pickup transition, owner confirmation, platform approval and local prescription rules apply. The change requires no database migration.

**Verified** with 66 Laravel tests on isolated SQLite (949 assertions), a React production build, Pint on the changed PHP files, route caching, and OpenAPI parsing and reference checks. Chrome verified developer sign-in, order acceptance, inventory and settings edits, team and license status views, branch suspension, historical reads, and the owner workspace with synthetic data.

## 2026-12-03 · Pharmacy dashboard workspaces

Each pharmacy has a dashboard link under `#pharmacies/{id}/{section}`. The header shows the selected branch name and address, and the switcher loads all branches assigned to the signed-in account. Reloading a page or using browser history restores the branch and its section. Switching branches clears the previous branch's open dialogs and form state. An unassigned branch link shows an access message before any branch data is requested.

Listings, pickup orders, prescription requests, team management, and settings continue to use the selected pharmacy's membership and role. Owners, managers, and staff use their individual sign-ins. Platform and customer pages keep their existing links. No database migration or API change is required.

**Verified** with a React production build and 63 Laravel tests on SQLite (890 assertions). Chrome exercised 25 assigned branches, branch switching and reload, new branch registration, scoped dashboard reads, denied access to an unassigned branch, mobile layout, and the platform and customer views.

## 2026-12-02 · Mobile home and customer order support

Refreshed the Arabic RTL Home from the supplied screen reference. Home includes a cart shortcut, dedicated search, available catalog categories, the active order banner, prescription and order shortcuts, a priced listing rail when nearby offers are available, and a vertical list of nearby pharmacies. Order lists and tracking link to support with the order number. The support destination is supplied through `SUPPORT_EMAIL`.

**Verified** with 22 Flutter tests, targeted Dart analysis, a Flutter web build, and a phone-size Chrome visual check. Laravel's customer routes allow order submission and tracking. Full Flutter analysis reports the pre-existing braces lint in the prescription screen.

## 2026-12-02 · Owner-led branch management

Owners now register branches for their own account, edit branch identity, submit license evidence, and appoint or remove branch managers and staff. An owner can assign an existing account by email or send a role-specific invitation. The selected role is stored on that branch membership. Managers and staff can manage listings and accept or reject pickup orders in their assigned branches. Platform administrators review licenses and participation status. Developer support keeps its dedicated routes.

**Verified** with 63 Laravel tests on SQLite (890 assertions) and PostgreSQL 18 (892 assertions), 19 Flutter tests, a React production build, route caching, and OpenAPI parsing and reference checks. Chrome verified owner registration, manager appointment, platform review, owner confirmation, and inventory and order access under the branch manager account. The invitation role migration is applied to local SQLite. See the [branch workflow](domains/pharmacies.md#dashboard-onboarding-and-settings).

## 2026-12-02 · Stage P dashboard and license review

React now supports pharmacy creation, profile and coordinate changes, owner assignment by email, and branch-level operational settings. Owners and assigned staff can update the branch phone, weekly Cairo hours, request acceptance and delivery availability. Platform admins can submit a collected license document or review the document sent by the branch owner. Eligible admins can request a replacement or approve the current version. New platform-admin onboardings require evidence review before owner confirmation. The additive migration is applied to local SQLite.

**Verified** with 61 Laravel tests on SQLite (849 assertions) and PostgreSQL 18 (851 assertions), all 19 Flutter tests, and a React production build. Chrome completed admin creation and location editing, owner assignment, operating settings, private evidence upload and download, admin approval, and owner confirmation with synthetic data. Laravel Pint on the changed PHP files, route caching, and OpenAPI parsing and references passed. Real-pharmacy onboarding still requires a deployed staging environment. See the [onboarding workflow](domains/pharmacies.md#dashboard-onboarding-and-settings).

## 2026-12-02 · Stage I account recovery and staff onboarding

React and Flutter now offer password reset and email confirmation. The Laravel reset revokes bearer tokens and invalidates previous browser sessions. Branch owners can invite staff by email, remove staff memberships and see team activity. Developers can read that activity for a selected pharmacy. A signed invitation expires after 48 hours and grants staff access to its branch. The two additive migrations have run on local SQLite.

Flutter also supports optional SMS enrollment and phone-plus-password sign-in for verified Egyptian mobile numbers. SMTP delivery, Twilio credentials and the final HTTPS reverse proxy require target environment verification. The local environment uses a log mailer and leaves SMS disabled. See the [rollout guide](domains/identity.md).

**Verified** with 59 Laravel tests on SQLite (784 assertions) and PostgreSQL 18 (786 assertions), including HTTPS cookie flags, CSRF, session invalidation, invitation replay, access isolation and simulated SMS delivery. All 19 Flutter tests passed. React and Flutter web builds passed. Chrome completed recovery, email confirmation, staff onboarding and the team history flow against an isolated Laravel database and local mail transport. OpenAPI parsing and references, Laravel route and view caching, and Pint on the changed PHP files passed. Full Flutter analysis still reports the existing braces lint in the prescription screen.

## 2026-12-02 · OpenAPI contract repair

Fixed the prescription queue response description in the OpenAPI YAML. The full contract now parses, and all 170 local references across its 61 paths resolve. Foundation follow-up remains CI, lint cleanup, and staging deployment verification.

## 2026-11-30 · Prescription requests

The signed-in customer can select an eligible pharmacy, attach a JPEG or PNG prescription photo, and track its review under Orders. The pharmacy dashboard shows requests for the selected branch. An assigned pharmacy member can view the image and record a written response once. Laravel encrypts attachments and review text and scopes access by customer or pharmacy membership.

The local schema migration is applied. Laravel order tests cover upload validation, identical retries, encryption, cross-pharmacy isolation, and returning the review to the submitting customer. A synthetic browser check verified opening the image and submitting the review in the dashboard. The workflow is enabled in local and test environments.

## 2026-11-30 · Live Drug Eye medicine search

Connected Flutter search forwards medicine queries to the Laravel Drug Eye endpoint after the existing typing delay. Laravel submits the upstream form and returns JSON containing medicine names and displayed prices. Flutter shows the source alongside the marketplace catalog results. Tapping a Drug Eye result opens the shared product details screen with its source and fetched price. This integration requires no migration.

**Verified** with 10 Laravel search tests, 15 Flutter tests, and a live Chrome search for Panadol against the rebuilt local Flutter preview. The local backend uses the configured Drug Eye certificate fingerprint. Production availability depends on a valid upstream TLS certificate.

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

## 2026-11-28 · Stage S — Discovery and Search

Completed the live comparison flow for published catalog variants. `GET /api/v1/catalog/products/{catalogProductId}/offers` returns price and public pharmacy information for eligible active listings. Guests can sort by EGP price or straight-line distance, with stable tie-breaks and bounded pagination. The API preserves exact variant identity and the existing catalog search and private listing contracts.

Flutter opens this endpoint for published products and displays a labeled El Mahalla city-center reference. It keeps the local comparison for demo products, the debug preview for staged products and the existing demo cart. Live ordering remains Stage O work.

**Verified** with 36 Laravel tests on SQLite (460 assertions) and PostgreSQL 18 (462 assertions), 13 Flutter tests, Flutter analysis, Pint, Laravel route caching and OpenAPI YAML and reference checks. The application database was left untouched. See the [Stage S implementation and pilot setup](../backend/MD/STAGE_S_DISCOVERY_AND_SEARCH.md).

The rollout needs the existing Stage L migration, published variants and listings at eligible pharmacies. Reviewed catalog matching and the server-side order lifecycle remain the next dependencies.

## 2026-11-28 · Local marketplace demo and pickup orders

Applied the Stage L and pickup-order migrations to local SQLite and ran the local-only marketplace seeder. It created five role accounts, four eligible El Mahalla pharmacies, six published sample variants, 21 active listings and two starter orders. The database retains all 27,617 staged imports.

Flutter now supports pharmacy search, per-pharmacy product browsing, a cart and saved pickup history. Laravel owns checkout validation, item and price snapshots, retries and status history. Assigned members advance pickup orders through the browser dashboard. The demo checkout and dashboard mutations are restricted to local and test environments.

**Verified** on SQLite (38 tests, 508 assertions), PostgreSQL 18 (38 tests, 510 assertions), and Flutter (14 tests and clean analysis). A running local HTTP smoke test searched both directories, compared prices and distances, placed one order across two identical submissions, advanced it through the staff dashboard and retrieved its ready status from the customer API. See the [demo walkthrough](../backend/MD/DEMO_PICKUP_ORDER_FLOW.md).

Stage O now has a local pickup slice. Delivery, broader order handling and notifications remain open.

## 2026-11-28 · Full local medicine search

The Chrome debug preview searches published variants and the entire imported medicine table through one local endpoint. Laravel matches text before paginating and preserves each result's source identity. Imported rows display an awaiting-review label and retain their preview behavior. Published rows still open their own live offers. Home continues to browse the published catalog.

Flutter sends one query after 500 ms of inactivity and keeps previous results while waiting. A spinner appears if the database request takes one second. The preview uses `ENABLE_STAGED_CATALOG_PREVIEW=true` and requires a local Laravel environment.

**Verified** with 40 Laravel tests on SQLite (538 assertions) and PostgreSQL 18 (540 assertions), 15 Flutter tests, Flutter analysis, Pint and OpenAPI checks. The running local API exposed 6 published and 27,617 imported records, with the last page reachable and both English and Arabic test searches returning matches. Typing `panadol` in Chrome sent one successful search request after the pause and displayed the imported results.

## 2026-11-28 · Discovery Home and pharmacy photos

Connected Home has a nearby pharmacy rail and a published product rail. The nearby endpoint returns up to six eligible pharmacies with active offers on published variants. It orders them by straight-line distance from the supplied point. Flutter uses the existing El Mahalla city-center reference and shows each pharmacy's active offer count.

Medicine search opens as a separate route and keeps the 500 ms debounce, pending results, and local imported catalog support. The additive photo migration is applied to the local database and the four demo pharmacies each have a different illustrative photo. Photo URLs work on Home, directory, pharmacy detail and comparison cards. The public photo route serves validated files for eligible pharmacies.

**Verified** with 42 Laravel tests on SQLite (556 assertions) and PostgreSQL 18 (558 assertions), 15 Flutter tests, Flutter analysis and Pint. Chrome loaded all four seeded photos, opened a pharmacy's product page from Home, and made one successful debounced search request for `panadol` from the separate screen.

## 2026-11-28 · React dashboard

The sibling `frontend` project provides a shared Arabic RTL dashboard using React, Tailwind CSS and the mobile app's Cairo typeface and blue palette. The web client uses Laravel session cookies and CSRF protection. The existing mobile token flow remains available.

Owners manage listings and pickup orders for their selected pharmacy and appoint registered accounts as local managers. Staff and local managers manage assigned listings and orders. Platform admins review pharmacies, developers see aggregate counts and manage pharmacies and staff, and customers see their saved orders. Server-side membership checks cover the new owner team and pharmacy order endpoints. The dashboard required no migration.

**Verified** with 45 Laravel tests on both SQLite (599 assertions) and PostgreSQL 18 (601 assertions), a Vite production build, Laravel Pint, route caching and OpenAPI checks. Chrome loaded all five role dashboards and verified the owner's branch inventory, published catalog picker, pending-order action, and manager form. Order changes remain within the existing local pickup workflow. See the [dashboard setup](../frontend/README.md).

## 2026-11-28 · Manual medicine entry

The pharmacy inventory form makes catalog search optional. Staff can use an existing published variant or save a new medicine together with its price and pharmacy SKU. When a search returns no results, the manual form copies the search text into the medicine name. Laravel saves the catalog draft and inactive listing in one transaction and rejects duplicate draft submissions within the same pharmacy. A platform admin must publish the variant through the catalog API before the pharmacy can activate the listing. No migration was required.

**Verified** with 47 Laravel tests on SQLite (637 assertions), targeted Pint, an OpenAPI contract check, a Vite production build and a Chrome check of both form paths using simulated API responses.
