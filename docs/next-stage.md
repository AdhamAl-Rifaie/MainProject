# Next Development Stage

Stage L and Stage S are implemented, and Stage O has a local pickup workflow. The next work is Stage M reviewed catalog matching, delivery and the remaining order lifecycle. The [current stage](current-stage.md) and [project ledger](project-status.md) record the current rollout and verification.

The remainder of this file is the original Stage L plan retained for reference.

## Historical Stage L plan

## 1. Current Project Status

The Laravel backend has completed Foundation (F), Identity & Access (I), Canonical Catalog (C), and Pharmacy Management (P). Stage P is implemented and has verification evidence for isolated SQLite and PostgreSQL 18. Canonical catalog tables and APIs exist, and Stage M import groundwork has staged 27,617 Egyptian Drug Database records locally, but those records are not yet approved canonical products.

The legacy `/products` contract still represents pharmacy-local records. It is separate from `catalog_products`, and no canonical pharmacy listing table or canonical-variant link currently exists. The target environment and the real catalog data still require rollout/review, while the next backend implementation stage remains Listings.

## 2. Latest Completed Stage

**Stage P — Pharmacy Management**

P-00 through P-09 are recorded as complete in [project-status.md](project-status.md). The implemented P layer includes platform verification and decision history, owner confirmation, staff and membership operations, member-scoped profiles, Cairo operating hours, request/delivery settings, and shared eligibility rules.

## 3. Next Stage

**Stage L — Pharmacy Listings**

This is the next roadmap stage after P. Stage L can now use the completed Catalog and Pharmacy dependencies, but its implementation must not be confused with Catalog publication or discovery/search.

## 4. Stage Objective

Create the authoritative relationship between an active, platform-verified pharmacy and an exact published catalog variant. A listing must retain pharmacy-specific commercial data, a local traceability name/SKU, and an explicit listing state without implying that it guarantees physical stock.

The stage must preserve the existing `/products` contract and legacy rows while adding a separate canonical listing workflow. It must prove tenant isolation, membership authorization, duplicate prevention, publication requirements, and additive migration safety before Stage S discovery or Stage O orders consume listings.

Before implementation, the team must make the following bounded contract decisions:

- The exact listing status values.
- Whether price is required on every listing and the supported currency/precision.
- Whether local name/SKU are optional.
- Whether listings are limited to published catalog variants.
- How a legacy `products` row is marked as migrated, preserved, or retired.

No real-time stock, public nearby search, cart/order, sourcing workflow, or import matching belongs in Stage L.

## 5. Tasks Breakdown

Complete the tasks in this order:

1. **Add an L contract decision**
   - Add a short ADR under `docs/decisions/`.
   - Define `pharmacy_products` ownership and fields, listing status, price authority, published-variant rule, and legacy reconciliation.
   - State that a listing means offering or being able to obtain an exact variant, not confirmed stock.

2. **Add the listing migration**
   - Create an additive `pharmacy_products` table.
   - Link `pharmacy_id` to `pharmacies` and `catalog_product_id` to `catalog_products`.
   - Store pharmacy-specific price, optional original/local name or SKU, listing status, and timestamps.
   - Enforce `(pharmacy_id, catalog_product_id)` uniqueness.
   - Add indexes for management by pharmacy and reverse lookup by catalog product.
   - Add foreign-key restrictions that preserve integrity.

3. **Define listing domain models and relationships**
   - Add a Listings domain model for the listing if it does not fit an existing project convention.
   - Add `pharmacy_listings` or `pharmacy_products` relationships only where they improve use-case clarity.
   - Reuse existing `Pharmacy` and `CatalogProduct` types and casts.
   - Keep the legacy `Product` model and `/products` routes backward-compatible.

4. **Implement listing use-case services/actions**
   - Add focused actions or services for create, update, status change, list, show, and remove.
   - Resolve the target pharmacy through the existing membership/access service.
   - Check that the pharmacy is not archived and is eligible for listing participation under Stage P rules.
   - Check that the catalog variant is published and exists.
   - Keep listing writes inside database transactions where uniqueness or lifecycle rules require locking.

5. **Add request validation**
   - Create separate Form Requests for create and update operations.
   - Validate catalog variant ID, price, optional local name/SKU, and status.
   - Reject cross-pharmacy IDs and unknown catalog variants through domain checks or validation as appropriate.
   - Do not place tenant authorization or business eligibility rules solely in a controller or Request.

6. **Add tenant-scoped API controllers and resources**
   - Add the smallest HTTP vertical slice for an assigned owner, staff, or local admin.
   - Use API Resources to expose only listing fields and stable relationship data.
   - Keep controller methods limited to authorization entry, validated input, one action/service call, and a response.

7. **Register versioned API routes**
   - Add private `/api/v1` listing routes for listing CRUD and listing status changes.
   - Use the existing `X-Pharmacy-ID` convention when an account has multiple memberships.
   - Protect routes with Sanctum and account activity middleware.
   - Do not expose public discovery routes or location queries; those belong to Stage S.

8. **Preserve and document legacy reconciliation**
   - Do not silently copy or merge legacy pharmacy-local product names into canonical listings.
   - Keep existing `/products` records and routes functional.
   - Document whether Stage L creates canonical links for legacy rows manually or in a later reviewed migration.
   - Reconcile by reviewed identity evidence rather than name/brand similarity.

9. **Update API contract and architecture**
   - Document all Stage L routes, payloads, response shapes, status codes, and validation errors in `docs/api-contract.yaml`.
   - Update `docs/architecture.md` from “existing listing access” to the actual Listings module and migration boundaries.

10. **Add focused tests**
    - Cover happy paths, validation failures, authorization/ownership, duplicate listings, publication requirements, pharmacy participation eligibility, and legacy preservation.
    - Run the smallest relevant suite first, then the backend suite on SQLite and PostgreSQL 18 where database semantics allow.

11. **Update project handoff documentation**
    - Record Stage L completion, verification commands/results, migration/API impact, unresolved risks, and the first dependent task only after implementation is complete.

## 6. Implementation Details

### Migration

Add a migration for a canonical listing relationship, such as `pharmacy_products`, with:

- `id`
- `pharmacy_id`
- `catalog_product_id`
- Pharmacy-specific price
- Optional `local_name` and `local_sku`
- Explicit `listing_status`
- `created_at` and `updated_at`

The project must decide whether active listings require a published variant and whether price can be nullable. The approved contract should enforce those rules with validation, database constraints where portable, and focused domain checks. Existing rows in `products` must not be altered silently.

### Models

- Add a Listings model for `pharmacy_products`.
- Add `pharmacy` and `catalogProduct` relationships.
- Add narrow listing scopes for tenant and listing-status queries.
- Keep legacy `App\Models\Product` behavior intact.
- Add catalog/product relationships only if needed for direct listing queries.

### Domain services/actions

The Listings module should contain focused use cases, for example:

- `CreatePharmacyListing`
- `UpdatePharmacyListing`
- `ChangePharmacyListingStatus`
- `RemovePharmacyListing`
- `ListPharmacyListings`

Shared eligibility can use or extend `App\Domain\Pharmacies\Services\PharmacyEligibility`. Authorization must reuse `PharmacyAccess` and existing membership roles. The platform-verified and active pharmacy state must be checked without bypassing soft deletion or suspension.

### Form Requests

Likely additions:

- `StorePharmacyListingRequest`
- `UpdatePharmacyListingRequest`
- `ChangePharmacyListingStatusRequest`

Requests validate field shape and supported status values. Services/actions enforce membership, published-catalog, unique-listing, pharmacy eligibility, and concurrency invariants.

### API Resource

Use a dedicated `PharmacyListingResource` rather than exposing Eloquent internals. It should not claim stock. It may include the canonical variant identity/reference, local name/SKU, price, listing status, and timestamps.

### Controllers and routes

Use a dedicated Listings controller under `app/Http/Controllers/Api/V1/`. A likely route shape is:

- `GET /api/v1/pharmacy/listings`
- `POST /api/v1/pharmacy/listings`
- `GET /api/v1/pharmacy/listings/{listing}`
- `PATCH /api/v1/pharmacy/listings/{listing}`
- `DELETE /api/v1/pharmacy/listings/{listing}`

If status needs a separate write operation, add a `PATCH` status endpoint rather than accepting unbounded lifecycle behavior inside the general update.

Legacy `products` routes remain available under both `/api` and `/api/v1` until explicitly migrated.

### Middleware and authorization

Protect private listing routes with Sanctum and `account.active`. Resolve the pharmacy with `X-Pharmacy-ID` and existing owner/staff/admin membership roles. Recheck the selected pharmacy on every mutation and reject developers or unassigned accounts unless an existing project convention grants a deliberate platform capability.

## 7. Dependencies

- Stage C canonical catalog schema and published variant APIs.
- Stage P pharmacy lifecycle, membership, platform approval, suspension, and eligibility.
- Existing `pharmacy_memberships` migration and account suspension behavior.
- A written L listing contract, especially price/status/local-SKU reconciliation decisions.
- Synthetic fixtures for a published catalog variant and an active, platform-approved pharmacy.

Blocking conditions:

- Do not implement listings against draft-only or unapproved catalog variants.
- Do not treat platform approval or owner confirmation as interchangeable.
- Do not infer a canonical variant from staged Egyptian Drug Database text/barcode data; that is Stage M matching work.
- Do not add public discovery or order behavior to this stage.

## 8. Testing Plan

### Thunder Client/API setup

Use the `/api/v1` prefix and `Authorization: Bearer <token>`.

For an account with multiple memberships, send:

```text
X-Pharmacy-ID: <pharmacy-id>
```

Test both API prefixes only for legacy product compatibility, not as a reason to duplicate listing logic.

### Required cases

- **Happy path:** An assigned owner/staff/local admin adds a published catalog variant with a valid price and local fields.
- **List/show:** Listings are paginated or bounded and include only listings belonging to the selected pharmacy.
- **Update:** The pharmacy can change approved listing fields and status without changing catalog identity.
- **Remove:** The listing is removed through the tenant-scoped endpoint and is no longer visible.
- **Duplicate:** Creating the same catalog variant twice for one pharmacy returns the agreed conflict response.
- **Cross-tenant:** An owner/staff member cannot read or mutate a listing in another pharmacy, even with a valid listing ID.
- **Membership ambiguity:** A multi-pharmacy account omitting `X-Pharmacy-ID` receives the existing selection error; a valid selected membership succeeds.
- **No membership:** A customer or unassigned account receives 403.
- **Suspended/archived/pending pharmacy:** Listing writes are denied while the pharmacy is not eligible.
- **Catalog visibility:** A draft, missing, or unapproved catalog variant cannot be listed.
- **Validation:** Missing required fields, negative price, invalid status, oversized local fields, and unknown IDs return 422 with safe errors.
- **Legacy isolation:** Creating/updating/listing canonical records does not alter or delete legacy `products` rows.
- **Concurrency:** Repeated create requests do not create duplicate `(pharmacy_id, catalog_product_id)` pairs.

### Automated verification

Minimum:

- Laravel feature tests for create/list/show/update/status/delete.
- Authorization tests for tenant isolation and role boundaries.
- Database integrity tests for uniqueness and foreign keys.
- Validation tests for invalid payloads.
- A retry/concurrency test for duplicate listing creation if the implementation can produce simultaneous writes.
- Contract checks for JSON shape and status codes.
- Run Laravel Pint and route cache checks.
- Run the relevant PHPUnit suite on isolated SQLite and PostgreSQL 18.

## 9. Expected Results

After Stage L:

- Canonical, published catalog variants can be linked to eligible pharmacies.
- Each pharmacy has tenant-scoped create/list/read/update/status/remove listing operations.
- Duplicate `(pharmacy_id, catalog_product_id)` listings are blocked.
- The API clearly distinguishes listing availability from confirmed stock.
- Legacy pharmacy-local `/products` records remain usable and are not silently merged or deleted.
- Cross-pharmacy access and duplicate/concurrency behavior are tested.
- The API contract and architecture document the actual Listings implementation.
- Stage S discovery can consume canonical listing data only after Stage L is complete.
- Stage M still owns staged imports and manual matching.
- Stage O can later consume listings through explicit, server-validated contracts.

## 10. Completion Checklist

- [ ] Stage L contract/ADR resolves status, price, local fields, publication, and legacy reconciliation.
- [ ] Additive listing migration is reversible and safe for existing data.
- [ ] Database uniqueness and foreign-key constraints are in place.
- [ ] Listings cannot be attached to draft or missing catalog variants.
- [ ] Listing writes require an eligible, unarchived pharmacy and verified membership.
- [ ] Suspension, pending, archived, and rejected cross-tenant access paths are denied.
- [ ] Listing create/list/show/update/status/delete use-case services are implemented.
- [ ] Listing validation lives in Form Request classes.
- [ ] Controllers perform only HTTP adaptation and response handling.
- [ ] Existing `/products` routes and records remain backward-compatible.
- [ ] No legacy product is silently merged or overwritten.
- [ ] `X-Pharmacy-ID` selection and multi-membership behavior are covered.
- [ ] API Resources hide model internals and do not imply confirmed stock.
- [ ] `/api/v1` listing routes are protected and documented.
- [ ] Legacy reconciliation decisions are documented.
- [ ] Happy-path, validation, authorization, integrity, and concurrency tests pass.
- [ ] SQLite and PostgreSQL verification are reported separately.
- [ ] Pint, route caching, and OpenAPI checks pass.
- [ ] `docs/project-status.md` and architecture/API docs are updated after implementation.
- [ ] No public discovery, location search, orders, imports/matching, notifications, or hardening work was included in Stage L.
