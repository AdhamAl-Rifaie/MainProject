# Stage C pre-implementation audit

## Post-import review

Read-only inspection of the local SQLite database found 27,617 staged records from one source revision. The canonical catalog migration exists in the repository, but this database has no `catalog_products`, `categories`, `dosage_forms`, or `product_barcodes` tables. Staging and the local preview are running independently of the canonical API.

| Stage C requirement | Coverage in the source | Handling |
|---|---|---|
| C-01 Variant identity | 27,617 English names, 27,612 Arabic names, 27,092 company values and 24,689 nonempty ingredient strings. The export has no dedicated structured strength, dosage form, route, or release fields. | Carry over source names and company as review values. Preserve the Arabic name and source ID. Confirm structured identity from evidence before publication. Treat the company field as potentially a distributor. The 16 repeated normalized name groups are review candidates. |
| C-02 Controlled lookups | The source description field contains 2,883 distinct normalized values including blank, and 1,331 rows have a blank value. | Map recurring labels to the existing controlled categories through a reviewed crosswalk. Keep ambiguous labels and dosage forms in review. |
| C-03 Packaging and barcodes | All rows have a units value, including 18,524 with the value `1`. There are 10,900 nonempty barcode strings and 10,851 checksum-valid flags. Among checksum-valid rows, 396 barcode strings occur more than once and affect 812 rows. | Confirm the retail pack quantity and unit separately. Keep raw barcode strings, including leading zeros. Review duplicates as groups and require manufacturer evidence before attaching a verified barcode. Allow a complete reviewed variant to proceed without a barcode. |
| C-04–C-06 Promotion and access | CSV staging, canonical admin operations, and published reads exist in code. There is no reviewed source-to-canonical promotion or durable link between the two records. | Apply the pending migrations in the target environment, then build an admin-only promotion path with a source ID, revision, reviewer, evidence, and canonical product link. Reuse the existing publication checks. |
| C-07–C-08 Rollout evidence | The current import and automated checks cover staging and catalog behavior independently. | Test promotion with a small reviewed batch before expanding. Include retry safety, barcode collisions, category compatibility, preservation of Arabic text, and draft/public visibility. Keep source prices and uses in staging and placeholder images in the preview. |

Choose the evidence source for approval and who can sign off on identities and barcodes. Establish which classification evidence is required for legal orderability separately from catalog publication. Avoid merging rows by name or by a shared barcode.

## Original baseline

On 2026-11-24, the working tree already contained Identity and Pharmacy changes. The Laravel 13.43.0 application boots with the installed vendor tree. Sanctum and the account-active and strict role middleware are wired in `backend/routes/api.php` and `backend/bootstrap/app.php`. The 14-test SQLite baseline passed with 157 assertions, including a real-bearer test of the existing platform-admin route. That route accepted a platform admin and denied guests, customers, pharmacy staff, and developers. The Blade dashboard uses session authentication. It does not provide a catalog admin interface.

| Task | Baseline | Evidence and gap |
|---|---|---|
| C-01 Variant identity | Partial | The Stage C brief distinguishes variants, but `backend/app/Models/Product.php` represents a pharmacy's own name, price, and quantity. There is no canonical identity or publication state in the schema. |
| C-02 Lookup tables | Missing | The migration and model directories have no categories or dosage forms, and `DatabaseSeeder` does not populate them. |
| C-03 Catalog products and barcodes | Missing | `2026_11_22_040637_create_products_table.php` requires a pharmacy and has no shared barcode mapping or variant structure. Existing records lack evidence for a safe canonical backfill. |
| C-04 Domain actions | Missing | `Domain/Listings/Services/ProductService.php` manages pharmacy-local rows. Reuse the layering pattern for the shared catalog. |
| C-05 Public reads | Missing | `routes/api.php` already assigns `/api/v1/products` to authenticated pharmacy-local CRUD. Public catalog reads need a distinct product path to preserve that contract. |
| C-06 Admin writes | Missing | The existing `role:admin` gate was verified with bearer tokens. Catalog write endpoints and validation still need implementation. |
| C-07 Integrity tests | Partial | `RoleAuthorizationTest` and `ProductMassAssignmentTest` cover pharmacy-local products. Catalog-specific tests and PostgreSQL constraint checks are missing at baseline. |
| C-08 Handoff | Missing | `docs/api-contract.yaml` and `docs/architecture.md` describe Identity and pharmacy-local products. Catalog routes and decisions need documentation. |

The [schema decision](../decisions/catalog-identity.md) records the provisional identity contract and explains the table and URL collision. Broader medicine equivalence rules, identifier normalization, and legal orderability remain open.

## Implementation plan

1. Add a migration for the two lookups, canonical variants, and verified identifier mappings. Keep the existing pharmacy-local table and routes in service.
2. Add Catalog models, lookup seeder and synthetic factory, then implement transactional writes and publication filtering in the Catalog domain.
3. Add v1 routes, Form Requests and API Resources. Reuse the verified platform-admin middleware and keep an action-level authorization check.
4. Test variant distinctions, public visibility, admin authorization, seeder retries, PostgreSQL constraints and rollback. Update the API contract, architecture, and progress ledger with actual results.
