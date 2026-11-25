# Pharmacy management

Identity owns authentication and the `pharmacy_memberships` pivot. The Pharmacies domain owns independent fulfillment locations, their lifecycle, private profiles and weekly operating settings. See the [contract decision](../decisions/pharmacy-management-contract.md) for the rationale and deferred decisions.

| Actor | Access |
|---|---|
| Platform admin | Create and list pharmacies, inspect private profiles, maintain identity and coordinates, review platform approval, suspend or reopen, and assign or revoke existing accounts. |
| Assigned owner | Confirm their own pharmacy through the existing confirmation endpoint. |
| Assigned owner, staff or local admin | Read their own private profile and operations. Edit the phone, weekly schedule, and request/delivery flags while pending or active. |
| Developer | Continue using the existing developer routes and dashboard. |
| Guest, unassigned account, or suspended account | New private routes require an authenticated, eligible account and the appropriate role or membership. |

A multi-pharmacy account selects a target with `X-Pharmacy-ID`. The server checks membership on every request. Profile and operations writes recheck the account and membership while holding database locks. Removing membership immediately removes access to the pharmacy while preserving unrelated sessions and assignments.

| Transition | Effect |
|---|---|
| Create | Starts pending with request acceptance and delivery disabled. |
| Platform verify | Records approval on a pending or active pharmacy with an actor, time, and private reason. Duplicate approval returns 409. |
| Owner confirm | Moves pending to active under the existing contract. Future discovery still requires platform approval. |
| Suspend | Clears both current approvals, keeps memberships and history, and blocks staff updates and future request acceptance. |
| Reopen | Returns suspended to pending. Fresh platform approval and owner confirmation are required. |
| Change identity or coordinates | Clears both approvals. Pending and active pharmacies return to pending. Suspended pharmacies remain suspended. |

The `pharmacy_decisions` table records platform decisions and material edits with foreign keys and a controlled event name. Free-text reasons remain private. PostgreSQL additionally enforces permitted pharmacy states and coordinate validity. API validation checks coordinates on every supported development database.

Weekly windows run in `Africa/Cairo`, using ISO weekdays 1–7. Overnight intervals can cross the week boundary. Windows may touch at their boundaries, and they may not overlap. Closed days have no interval. The eligibility service exposes admin approval, discoverability (active, approved, and not archived), and request acceptance (discoverable, manually accepting requests, and currently within a window).

Stage L can use membership and discoverability rules for listing participation. Stage S can use discoverability for future public results. Stage O can use the request-acceptance rule. Delivery is an operator setting and carries no address coverage or delivery-time promise.
