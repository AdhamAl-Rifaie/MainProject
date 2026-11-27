# Pharmacy Listings

## Status

Accepted for Stage L.

## Context

Stage C provides exact published catalog variants, while Stage P provides independent pharmacies, memberships, platform approval, and eligibility rules. Stage L needs a separate relationship that does not change either the shared catalog or the legacy pharmacy-local `products` table.

## Decisions

- Listing ownership belongs to the pharmacy: one pharmacy offers or may obtain one exact `catalog_product`.
- The physical database relationship is `pharmacy_products`.
- A listing uses the status values `active` and `inactive`. Active is the only public-facing offer state; inactive preserves the relationship and commercial fields without presenting it as an active offer.
- `price` is required for every listing. It stores an Egyptian pound amount as `decimal(10,2)`. The API exposes the value as a decimal string, consistent with existing decimal resource behavior.
- `local_name` and `local_sku` are optional. They provide pharmacy-local traceability only and must not override catalog identity.
- A listing may reference only a catalog variant whose status is `published` and whose `first_published_at` is set.
- The selected pharmacy must be non-archived, active, and platform-verified before it can manage or create listings. The existing Stage P `PharmacyEligibility::isPubliclyDiscoverable()` rule is reused.
- Listing creation and updates are tenant-scoped using existing `PharmacyAccess` membership resolution and `X-Pharmacy-ID`.
- A listing does not establish physical stock or confirmed availability. It means that the pharmacy offers or may be able to obtain the exact listed variant.
- Existing legacy `products` rows remain unchanged and retain the existing `/api` and `/api/v1/products` routes.
- Legacy rows will not be automatically merged or matched to catalog variants. Reconciliation requires reviewed evidence and a later explicit migration or action.

## Alternatives considered

1. **Reuse the legacy `products` table**
   - Rejected because it is pharmacy-local and is not linked to exact canonical variants.
   - Automatic matching would risk name-only substitutions and would change existing behavior.

2. **Use status values `available`/`unavailable`**
   - Rejected because these imply physical stock and conflict with the marketplace's listing definition.

3. **Allow nullable prices**
   - Rejected because the Stage L API and downstream offer comparisons need one explicit pharmacy-specific price authority.

4. **Use integer minor units**
   - Rejected for this stage because the project already stores commercial prices as Laravel decimal values and no currency/minor-unit convention exists elsewhere.

## Technical impact

- Add a unique `(pharmacy_id, catalog_product_id)` relationship.
- Protect writes with membership, eligibility, published-catalog, and uniqueness rules.
- Preserve legacy product records and routes.
- Public discovery and confirmed stock remain outside Stage L.
