# Backend architecture

The backend is a Laravel modular monolith. Browser requests use Laravel sessions and CSRF protection. Mobile clients use Sanctum tokens through `/api/v1`. The `/api` compatibility prefix dispatches to the same controllers. The [API contract](api-contract.yaml) describes the public routes.

| Area | Location | Responsibility |
|---|---|---|
| HTTP | `backend/routes` and `backend/app/Http/Controllers` | Routes declare middleware and handlers. API controllers return JSON. Browser controllers render Blade views and redirect after form submissions. |
| Input and output | `backend/app/Http/Requests` and `backend/app/Http/Resources` | Form Requests validate input shared by browser and API endpoints. Resources select public fields and retain the existing JSON envelopes and pagination. |
| Identity | `backend/app/Domain/Identity` | Account authentication, token issuance and revocation, customer activity, and developer metrics. |
| Pharmacies | `backend/app/Domain/Pharmacies` | Pharmacy lifecycle, staff assignment and suspension, and member-scoped pharmacy lookup. |
| Catalog | `backend/app/Domain/Catalog` | Canonical variants, category and dosage-form lookups, publication state, and verified barcode ownership. |
| Listings | `backend/app/Domain/Listings` | Canonical pharmacy listings link eligible pharmacies to published catalog variants. The legacy pharmacy-local product module remains separate. |
| Authorization | `backend/app/Policies/PharmacyPolicy.php` and domain access checks | Developer operations and owner confirmation use the pharmacy policy. Product operations resolve the actor's pharmacy membership before accessing a product. |
| Persistence | `backend/app/Models` and `backend/database` | Shared Eloquent models remain in their current namespace. Migrations define schema and preserve existing records. |

Browser and API pharmacy writes share the same domain actions. Owner confirmation checks current membership while holding the pharmacy row lock. Staff suspension invalidates active tokens and increments the browser session version in the same transaction. An account's local pharmacy roles come from `pharmacy_memberships`.

The catalog owns `catalog_products`, `categories`, `dosage_forms`, and `product_barcodes`. The category/type foreign key and barcode uniqueness are enforced in the database. Catalog actions enforce publication completeness and lock identity after first publication. Public queries expose only published variants. See the [catalog identity decision](decisions/catalog-identity.md) for the separate table and route used alongside the existing pharmacy-local product contract.

Stage P adds private v1 pharmacy management APIs, platform approval history, weekly Cairo hours, and a shared future-participation rule alongside the existing owner-confirmation workflow. See the [Pharmacies domain](domains/pharmacies.md).

Stage L adds `pharmacy_products`, a tenant-scoped listing relationship between `pharmacies` and `catalog_products`. It stores the EGP price, optional local name/SKU, and active/inactive listing status. Listing writes reuse pharmacy membership and public-discoverability eligibility; they do not imply physical stock or migrate legacy `products` records. See the [listing decision](decisions/pharmacy-listings.md).
