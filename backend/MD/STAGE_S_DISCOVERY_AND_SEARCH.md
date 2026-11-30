# Stage S — Discovery and Search

## Scope

Reuse the published catalog search and use the selected catalog variant ID to load pharmacy offers. Each offer shows its listed price in EGP and the pharmacy's public address. Customers can rank offers by lowest price or straight-line distance. A listing represents an offer and fulfillment still requires confirmation.

## Implementation plan

| Area | Work |
|---|---|
| Backend | Add a discovery query, request validation, an API controller and a public offer resource. Reuse Stage C visibility and Stage P eligibility rules. |
| API | Add `GET /api/v1/catalog/products/{catalogProductId}/offers` with bounded pagination, sort order and an optional latitude/longitude pair. |
| Flutter | Look up live offers by canonical ID. Keep the existing offline comparison for demo products and the labeled debug preview for staging products. |
| Verification | Test exact-variant selection, visibility, sorting, pagination, missing coordinates and invalid input. Test loading, retry and sorting in Flutter. |

## Design decisions

- Only active listings of published variants from active, platform-verified, non-archived pharmacies are visible. Private listing metadata and management routes retain their existing access controls.
- Price is the Stage L decimal amount for the exact variant. The endpoint requires both coordinates for distance sorting. An offer with no pharmacy coordinates remains visible and sorts after known distances.
- Flutter uses the fixed El Mahalla city-center point for the first comparison flow and labels the reference. The API supports other valid origins.
- The query filters by catalog ID and active status before sorting. The existing Stage L index supports that lookup. PostgreSQL uses its built-in trigonometric functions, and SQLite uses an equivalent local SQL function backed by PHP. This exact-variant flow needs no new migration. Area-wide radius queries and a PostGIS index are outside this pilot flow.
- Stage M still owns catalog review and import matching. Stage O owns checkout, confirmation and fulfillment.

## Pilot setup

In the intended development environment, apply pending migrations and seed catalog lookups. Publish a reviewed variant, approve two pharmacies with coordinates, and create an active Stage L listing for the same variant at each pharmacy. Give the two listings different prices to exercise both sorts. Use the [API contract](../../docs/api-contract.yaml) for the protected setup operations.

```http
GET /api/v1/catalog/products/42/offers?sort=distance&latitude=30.970632&longitude=31.166902
```

Replace `42` with the published variant ID. A published variant without eligible offers returns an empty page. A draft or missing variant returns `404`.

## Verification

- Laravel PHPUnit passed on isolated SQLite with 36 tests and 460 assertions and on PostgreSQL 18 with 36 tests and 462 assertions. The feature tests cover ranking, page boundaries, public visibility, missing coordinates, validation and isolation from private listing fields.
- Flutter passed 13 tests and analysis. Coverage includes the published-product route, server-driven sorting, a paging retry, discarding stale results after a sort change and preserving demo checkout.
- Laravel Pint, route caching and OpenAPI YAML and reference checks passed. Tests used synthetic fixtures in isolated databases. Production-scale performance and deployment remain unverified.
