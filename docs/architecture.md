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
| Discovery | `backend/app/Domain/Search` | Public, paginated offer comparisons for one published catalog variant. |
| Authorization | `backend/app/Policies/PharmacyPolicy.php` and domain access checks | The pharmacy policy governs developer operations and owner confirmation. Listings, pickup orders and pharmacy settings use explicit branch scope for developers and membership scope for other users. Legacy product access uses membership scope. |
| Persistence | `backend/app/Models` and `backend/database` | Shared Eloquent models remain in their current namespace. Migrations define schema and preserve existing records. |

Browser and API pharmacy writes share the same domain actions. Owner confirmation checks current membership while holding the pharmacy row lock. Staff suspension invalidates active tokens and increments the browser session version in the same transaction. An account's local pharmacy roles come from `pharmacy_memberships`.

The catalog owns `catalog_products`, `categories`, `dosage_forms`, and `product_barcodes`. The category/type foreign key and barcode uniqueness are enforced in the database. Catalog actions enforce publication completeness and lock identity after first publication. Public queries expose only published variants. See the [catalog identity decision](decisions/catalog-identity.md) for the separate table and route used alongside the existing pharmacy-local product contract.

Stage P adds private v1 pharmacy management APIs, platform approval history, weekly Cairo hours, and a shared future-participation rule alongside the existing owner-confirmation workflow. See the [Pharmacies domain](domains/pharmacies.md).

Stage L adds `pharmacy_products`, a tenant-scoped listing relationship between `pharmacies` and `catalog_products`. It stores the EGP price, optional local name/SKU, and active/inactive listing status. Listing writes reuse pharmacy membership and public-discoverability eligibility; they do not imply physical stock or migrate legacy `products` records. See the [listing decision](decisions/pharmacy-listings.md).

Stage S reuses catalog search and the Stage L variant/status index. The public offers route joins active listings to eligible pharmacies and ranks exact-variant offers in the database by price or distance from a supplied point. The resource exposes only public pharmacy fields. Flutter uses a labeled El Mahalla pilot reference for published variants and retains local sample offers for demo and staging previews. See the [Stage S implementation](../backend/MD/STAGE_S_DISCOVERY_AND_SEARCH.md).

The pharmacy directory exposes a public search and an active product list per eligible pharmacy. Local pickup checkout lives in `app/Domain/Orders`. It validates the current listing price and pharmacy eligibility, serializes checkout retries and snapshots order items. Customer order history is scoped by account ID. Pharmacy order views show the ordering customer's name, email, account ID and verified phone when available. Owners, managers, staff and developers update order status through a branch-scoped action. A ready order can be completed at the branch or move through courier handoff and delivered status. The dashboard records these delivery steps manually, and both clients display them in tracking history.

Local prescription requests let a customer select an eligible pharmacy and upload one JPEG or PNG. Laravel encrypts the image and review text at rest. The assigned owner, branch managers and developers can retrieve the private image and record a review for the selected pharmacy. The customer can read the review under Orders. Prescription requests do not create checkout items or charges.

The Home feed reuses the offer distance calculation to return the six closest eligible pharmacies with active published offers. Public pharmacy resources expose a nullable photo URL from the pharmacy's `photo_path`. Flutter keeps Home discovery separate from the debounced medicine search route.

The medicine search screen also fetches live Drug Eye reference listings after 500 ms of inactivity for queries of two or more characters. Laravel retains the upstream session across the form GET and POST, parses the results table, and returns medicine names and displayed prices. Flutter labels the source and keeps catalog browsing and offer comparison available when the upstream search fails.

Drug Eye uses normal TLS verification by default. For local development while its certificate is invalid, `DRUG_EYE_LOCAL_CERTIFICATE_SHA256` can be set to the trusted certificate's exact SHA-256 fingerprint in the backend's `.env`. Remove the pin after the provider fixes its certificate. Other environments require a valid upstream certificate.

The React dashboard in `frontend` shares one Arabic shell across account roles. It uses first-party Laravel sessions via the Vite proxy in development and sends the selected pharmacy through `X-Pharmacy-ID`. Routes for pharmacy orders and manager assignments reuse domain actions and enforce membership on the server. Manager appointments affect only the selected pharmacy's membership record.
