# Pharmacy management

Identity owns authentication and the `pharmacy_memberships` pivot. The Pharmacies domain owns independent fulfillment locations, their lifecycle, private profiles and weekly operating settings. See the [contract decision](../decisions/pharmacy-management-contract.md) for the rationale and deferred decisions.

| Actor | Access |
|---|---|
| Pharmacy owner | Register branches under their own account, edit branch identity and coordinates, submit license evidence, confirm after approval, and appoint or remove managers and staff. An existing owner account or owner membership authorizes branch registration. |
| Branch manager | Manage listings, pickup orders and local prescription reviews for an assigned active branch. Edit operational contact and availability while the branch is pending or active. |
| Branch staff | Create, edit and remove listings for an eligible assigned branch. Read orders and customer contact details, accept or reject pending orders, and record preparation, branch pickup or delivery for the assigned active branch. |
| Platform admin | Review branch profiles and submitted license evidence. Can approve, request a replacement, suspend, or reopen for platform review. |
| Developer | Open any non-archived branch from the platform directory. Manage listings, pickup orders, local prescription requests, team memberships, branch profile and operating settings. View license status, suspend or reopen the branch, and archive it through the platform directory. |
| Guest, unassigned account, or suspended account | New private routes require an authenticated, eligible account and the appropriate role or membership. |

A multi-pharmacy account selects a target with `X-Pharmacy-ID`. The server checks membership on every request. Profile and operations writes recheck the account and membership while holding database locks. Removing membership immediately removes access to the pharmacy while preserving unrelated sessions and assignments.

Developers specify `X-Pharmacy-ID` on operational endpoints that use the dashboard's branch selector. The server checks the developer role and limits every record lookup to that branch. Pending or suspended pharmacies retain order and listing history for developer inspection. Order changes require an active branch, and listing changes require an active, platform-approved branch. Order changes and prescription requests retain their local and testing environment limits. Platform admins review license evidence and owners confirm branches.

| Transition | Effect |
|---|---|
| Owner registration | Starts pending, assigns the caller as owner, and requires a license document. Requests and delivery start disabled. |
| Platform verify | Records approval on a pending or active pharmacy with an actor, time, and private reason. Duplicate approval returns 409. |
| Owner confirm | Moves pending to active. Pharmacies that require license review must receive platform approval first. Public discovery always requires platform approval. |
| Suspend | Clears both current approvals, keeps memberships and history, and blocks staff updates and future request acceptance. |
| Reopen | Returns suspended to pending and discards the previous document. Fresh platform approval and owner confirmation are required. |
| Owner changes identity or coordinates | Clears both approvals, discards prior evidence, and returns the branch to pending with a new evidence requirement. |

The `pharmacy_decisions` table records platform decisions and material edits with foreign keys and a controlled event name. Free-text reasons remain private. PostgreSQL additionally enforces permitted pharmacy states and coordinate validity. API validation checks coordinates on every supported development database.

Weekly windows run in `Africa/Cairo`, using ISO weekdays 1–7. Overnight intervals can cross the week boundary. Windows may touch at their boundaries, and they may not overlap. Closed days have no interval. The eligibility service exposes admin approval, discoverability (active, approved, and not archived), and request acceptance (discoverable, manually accepting requests, and currently within a window).

Stage L can use membership and discoverability rules for listing participation. Stage S can use discoverability for future public results. Stage O can use the request-acceptance rule. Delivery is an operator setting and carries no address coverage or delivery-time promise.

## Dashboard onboarding and settings

1. Sign in as an owner and select **إضافة صيدليتي**. Enter the branch details. Laravel associates the new branch with the signed-in owner.
2. Upload the license in **إعدادات الصيدلية**. A platform admin opens **مراجعة الصيدلية** to approve the branch or request another copy. The owner refreshes the overview and confirms the branch after approval.
3. In **فريق الصيدلية**, choose manager or staff. Assign an existing account by email or send a single-use invitation. The invite can grant only the selected branch membership role.
4. Managers and staff use **الأدوية والعروض** and **طلبات الصيدلية** for their assigned branch. Open **التفاصيل** to view the customer and update the order. After preparation, **خرج للتوصيل** records courier handoff and **تم التوصيل** records delivery. Owners and branch managers use settings for operational contact, Cairo hours, and request and delivery flags.

Evidence accepts PDF, JPEG, and PNG up to 2 MiB. The optional reference is free-form. Only the latest document is kept. Platform admins download it as an attachment, and only assigned owners and platform admins see its summary. The document, reference and owner-facing review note are encrypted. Licenses and review details are excluded from public APIs.
