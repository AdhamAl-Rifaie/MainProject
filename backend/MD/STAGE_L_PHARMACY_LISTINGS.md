# AGZAKHANA - Stage L: Pharmacy Listings

> **Document type:** Completed-stage implementation handoff
> **Stage:** L - Pharmacy Listings
> **Status:** Implemented
> **Completion date:** 2026-11-27
> **Stack:** Laravel modular monolith, Sanctum, Eloquent, SQLite/PostgreSQL

## 1. Stage Objective

Stage L adds the relationship between an eligible pharmacy and an exact published catalog variant.

The implemented listing represents that a pharmacy offers or may obtain the listed catalog variant. It does not represent confirmed physical stock or a confirmed order fulfillment.

The stage also preserves the existing legacy pharmacy-local `products` model and API routes without automatically merging or migrating them into canonical listings.

## 2. Implemented Features

- Added an additive `pharmacy_products` relationship.
- Linked one pharmacy to one published `catalog_products` variant per listing.
- Added `active` and `inactive` listing statuses.
- Added a required Egyptian-pound price stored at decimal precision `(10,2)`.
- Added optional `local_name` and `local_sku` fields.
- Added tenant-scoped listing CRUD operations.
- Added a separate status-change operation.
- Reused existing pharmacy membership and eligibility rules.
- Added duplicate-listing and cross-tenant protection.
- Preserved legacy `/api/products` and `/api/v1/products` behavior.
- Added an ADR for listing ownership, status, pricing, catalog requirements, and legacy reconciliation.

## 3. Database Changes

### Migration

Created:

- `backend/database/migrations/2026_11_27_135655_create_pharmacy_products_table.php`

The migration creates `pharmacy_products` with:

- `id`
- `pharmacy_id`
- `catalog_product_id`
- `price` as `decimal(10,2)`
- Nullable `local_name`
- Nullable `local_sku`
- `listing_status` as `active` or `inactive`
- Laravel `created_at` and `updated_at` timestamps

### Integrity rules

- `pharmacy_id` references `pharmacies` with restricted deletion.
- `catalog_product_id` references `catalog_products` with restricted deletion.
- Unique constraint on `(pharmacy_id, catalog_product_id)`.
- Index on `(pharmacy_id, listing_status, id)`.
- Index on `(catalog_product_id, listing_status, id)`.
- Safe `down()` method drops only `pharmacy_products`.

No legacy `products` records or the existing `products` table were modified or deleted.

## 4. Models and Relationships

### Created model

- `backend/app/Domain/Listings/Models/PharmacyProduct.php`

The model defines:

- `ACTIVE` and `INACTIVE` status constants.
- Fillable listing fields.
- Decimal price casting.
- Integer casts for pharmacy and catalog identifiers.
- `pharmacy()` relationship.
- `catalogProduct()` relationship.

### Modified relationships

- `Pharmacy::pharmacyProducts()` was added to `backend/app/Models/Pharmacy.php`.
- `CatalogProduct::pharmacyProducts()` was added to `backend/app/Domain/Catalog/Models/CatalogProduct.php`.
- The existing `App\Models\Product` implementation was not modified.

## 5. Business Logic

### Created domain access service

- `backend/app/Domain/Listings/Services/PharmacyListingAccess.php`

It:

- Resolves owner, staff, and local admin roles through `PharmacyAccess`.
- Uses `X-Pharmacy-ID` for accounts assigned to multiple pharmacies.
- Rejects suspended, pending, unapproved, or soft-deleted pharmacies through `PharmacyEligibility`.
- Resolves a listing only within the selected pharmacy.
- Prevents cross-tenant listing access.

### Created listing actions

- `CreatePharmacyListing`
- `UpdatePharmacyListing`
- `ChangePharmacyListingStatus`
- `RemovePharmacyListing`
- `ListPharmacyListings`
- `ShowPharmacyListing`

The create action:

- Requires an existing published catalog variant.
- Requires `status = published`.
- Requires `first_published_at` to be set.
- Uses a database transaction.
- Converts database uniqueness violations into a validation error for `catalog_product_id`.

Update and status actions lock the listing row before changing it. Delete operations are tenant-scoped and use the existing listing lookup.

## 6. Validation Rules

### Store listing

- `catalog_product_id`: required integer, minimum 1, and exists in `catalog_products`.
- `price`: required numeric, zero to two decimal places, minimum 0, maximum 99999999.99.
- `local_name`: optional nullable string, maximum 255 characters.
- `local_sku`: optional nullable string, maximum 255 characters.
- `listing_status` must not be submitted on create.

### Update listing

- `price`: optional, required when supplied, numeric, zero to two decimal places, minimum 0, maximum 99999999.99.
- `local_name`: optional nullable string, maximum 255 characters.
- `local_sku`: optional nullable string, maximum 255 characters.
- Catalog identity, listing status, and pharmacy identity cannot be changed through the general update request.

### Status change

- `listing_status` is required.
- Allowed values are `active` and `inactive`.

All request validation is implemented in dedicated Form Request classes under `backend/app/Http/Requests/Listings/`.

## 7. Authorization and Tenant Isolation

Listing operations require:

- Sanctum authentication.
- The existing `account.active` middleware.
- An eligible owner, pharmacy staff, or local admin membership.
- An active, platform-verified, non-soft-deleted pharmacy.

The existing `X-Pharmacy-ID` header is used when one account belongs to multiple eligible pharmacies.

The implementation rejects:

- Guests.
- Unassigned customers.
- Other roles without the eligible membership.
- Suspended pharmacies.
- Pending pharmacies.
- Pharmacies without platform verification.
- Soft-deleted pharmacies.
- Listings belonging to another pharmacy.

## 8. API Endpoints

All endpoints are registered under `/api/v1/pharmacy/listings` in `backend/routes/pharmacies.php`.

| Method | Endpoint | Implemented operation |
|---|---|---|
| GET | `/api/v1/pharmacy/listings` | Paginated tenant-scoped listing list |
| POST | `/api/v1/pharmacy/listings` | Create a listing for a published catalog variant |
| GET | `/api/v1/pharmacy/listings/{listing}` | Retrieve one tenant-scoped listing |
| PATCH | `/api/v1/pharmacy/listings/{listing}` | Update price and optional local name/SKU |
| PATCH | `/api/v1/pharmacy/listings/{listing}/status` | Change `active` or `inactive` status |
| DELETE | `/api/v1/pharmacy/listings/{listing}` | Delete a tenant-scoped listing |

The listing resource is `backend/app/Http/Resources/Listings/PharmacyListingResource.php`.

Create responses return HTTP `201`. General update and status responses return HTTP `200`. Delete responses return HTTP `200`. Tenant lookup failures use `404`, membership/eligibility failures use `403`, invalid payloads use `422`, and unauthenticated requests use `401`.

## 9. Created and Modified Files

### Created application files

- `backend/database/migrations/2026_11_27_135655_create_pharmacy_products_table.php`
- `backend/app/Domain/Listings/Models/PharmacyProduct.php`
- `backend/app/Domain/Listings/Services/PharmacyListingAccess.php`
- `backend/app/Domain/Listings/Actions/CreatePharmacyListing.php`
- `backend/app/Domain/Listings/Actions/UpdatePharmacyListing.php`
- `backend/app/Domain/Listings/Actions/ChangePharmacyListingStatus.php`
- `backend/app/Domain/Listings/Actions/RemovePharmacyListing.php`
- `backend/app/Domain/Listings/Actions/ListPharmacyListings.php`
- `backend/app/Domain/Listings/Actions/ShowPharmacyListing.php`
- `backend/app/Http/Requests/Listings/StorePharmacyListingRequest.php`
- `backend/app/Http/Requests/Listings/UpdatePharmacyListingRequest.php`
- `backend/app/Http/Requests/Listings/ChangePharmacyListingStatusRequest.php`
- `backend/app/Http/Requests/Listings/ListPharmacyListingsRequest.php`
- `backend/app/Http/Resources/Listings/PharmacyListingResource.php`
- `backend/app/Http/Controllers/Api/V1/PharmacyListingController.php`
- `backend/tests/Feature/Listings/PharmacyListingsTest.php`

### Created documentation

- `docs/decisions/pharmacy-listings.md`

### Modified application files

- `backend/app/Models/Pharmacy.php`
- `backend/app/Domain/Catalog/Models/CatalogProduct.php`
- `backend/routes/pharmacies.php`

### Modified project documentation

- `docs/api-contract.yaml`
- `docs/architecture.md`
- `docs/project-status.md`

## 10. Legacy Compatibility

The existing `App\Models\Product` remains separate from `PharmacyProduct`.

The existing `/api/products` and `/api/v1/products` routes remain available.

Stage L does not:

- Delete or alter legacy products.
- Automatically copy legacy product names into catalog listings.
- Infer canonical catalog identity from names or barcodes.
- Automatically reconcile legacy products.

Legacy reconciliation requires a later reviewed migration or explicit process.

## 11. Tests Performed

The feature test file is `backend/tests/Feature/Listings/PharmacyListingsTest.php`.

Targeted Stage L results:

- 6 tests passed.
- 49 assertions passed.

Full isolated SQLite PHPUnit results:

- 33 tests passed.
- 405 assertions passed.

The test suite covers:

- Listing create, list, retrieve, update, status change, and delete.
- Duplicate prevention.
- Cross-tenant access denial.
- Multi-pharmacy `X-Pharmacy-ID` selection.
- Pending, suspended, unapproved, and soft-deleted pharmacy restrictions.
- Draft and missing catalog variant rejection.
- Validation failures.
- Guest and customer authorization denial.
- Foreign-key integrity.
- Legacy product compatibility.

## 12. Additional Verification

- Laravel Pint passed for the changed Stage L PHP files.
- Laravel route caching passed.
- `route:list` confirmed all six listing routes.
- Symfony YAML parsing passed for `docs/api-contract.yaml`.

## 13. Unverified Item

PostgreSQL 18 verification could not run because `psql` and Docker are unavailable in the current environment.

The migration was exercised through Laravel `RefreshDatabase` in the isolated SQLite test suite. It was not applied to the actual development database because the configured SQLite database file was absent. The migration should be reviewed and applied by the project owner or deployment process in the target environment before rollout.
